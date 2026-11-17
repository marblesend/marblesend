<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Config;
use App\Lib\Db;
use App\Lib\ExposureSelfTest;
use App\Lib\Json;
use App\Lib\Maintenance;
use App\Lib\RateLimiter;
use App\Lib\SecurityHeaders;
use App\Lib\Url;
use App\Lib\Version;
use App\Services\QueueService;
use App\Services\TotpService;
use App\Services\UpdateOrchestrator;

/**
 * Endpoints of the in-app updater, all under /api/update/.
 *
 * Session + CSRF (the router enforces both on every POST):
 *   GET  status    what the update page shows
 *   POST confirm   password (and the 2FA code when 2FA is on); opens a short authorization for ONE announced version
 *   POST prepare   download, verify and unpack the release (safe to repeat)
 *   POST apply     replace the files; the site is closed from here until the update is finished
 *   POST cancel    discard a prepared release that was not applied
 *
 * No session (these must keep working while the site is closed, and the maintenance guard in app/bootstrap.php only lets
 * a request reach /api/update/ at all when it carries the bypass token that apply() created):
 *   POST finalize  finish an applied update; the token is the authorization, there is no cookie to forge a request with
 *   GET  progress  where the update stands
 *   GET  health    what version the freshly replaced code believes it runs
 *
 * apply() runs the OLD code after it has replaced the files, so everything the rest of the request needs is loaded
 * before it starts, and its answer is built from codes only.
 */
final class UpdateController
{
    private const CONFIRM_LIMIT = 5;
    private const CONFIRM_WINDOW = 300;
    private const AUTHORIZATION_SECONDS = 900;

    private static ?UpdateOrchestrator $orchestrator = null;

    /** Tests hand in an orchestrator built on a throwaway installation. Never call this from application code. */
    public static function useOrchestrator(?UpdateOrchestrator $orchestrator): void
    {
        self::$orchestrator = $orchestrator;
    }

    private static function orchestrator(): UpdateOrchestrator
    {
        return self::$orchestrator ?? UpdateOrchestrator::forThisInstallation();
    }

    /**
     * GET /update
     *
     * @param array<string,string> $params
     */
    public function index(array $params): void
    {
        $activeNav = 'update';
        $pageTitle = __('update.title');
        $contentView = __DIR__ . '/../views/update.php';

        require __DIR__ . '/../views/layout.php';
    }

    /**
     * @param array<string,string> $params
     */
    public function status(array $params): void
    {
        $status = self::orchestrator()->status();
        $status['authorized'] = self::authorizedVersion() !== null;
        $status['two_factor'] = TotpService::isEnabled();

        Json::success($status);
    }

    /**
     * @param array<string,string> $params
     */
    public function confirm(array $params): void
    {
        if (!RateLimiter::hit('update_confirm', self::CONFIRM_LIMIT, self::CONFIRM_WINDOW)) {
            $this->fail('rate_limited', 429);
        }
        $status = self::orchestrator()->status();
        if (!$status['can_update']) {
            $this->fail((string) ($status['blockers'][0] ?? 'no_update'), 409, ['blockers' => $status['blockers']]);
        }

        $input = $this->body();
        if (!$this->passwordMatches((string) ($input['password'] ?? ''))) {
            $this->fail('bad_password', 422);
        }
        if (TotpService::isEnabled() && !TotpService::verifyCode((string) ($input['code'] ?? ''))) {
            $this->fail('invalid_code', 422);
        }

        $_SESSION['update_auth'] = ['version' => $status['latest']['version'], 'until' => time() + self::AUTHORIZATION_SECONDS];

        // The recovery address and key are shown before anything is changed, so they are in hand if the update is cut off.
        Json::success([
            'authorized' => true,
            'version' => $status['latest']['version'],
            // A demo is shared with strangers, so its recovery key is never put on screen.
            'recovery' => ['url' => $this->absolute('/recover.php'), 'key' => \App\Lib\DemoMode::enabled() ? '' : (string) Config::get('RECOVERY_TOKEN', '')],
        ]);
    }

    /**
     * @param array<string,string> $params
     */
    public function prepare(array $params): void
    {
        $this->requireAuthorization();
        $result = self::orchestrator()->prepare();
        if (!$result['ok']) {
            $this->fail((string) $result['code'], $this->statusFor((string) $result['code']), ['retry_after' => $result['retry_after'] ?? null]);
        }

        Json::success(['prepared' => true, 'version' => $result['version'], 'downloaded' => $result['downloaded']]);
    }

    /**
     * @param array<string,string> $params
     */
    public function apply(array $params): void
    {
        $this->requireAuthorization();
        $input = $this->body();

        // Everything this request still needs after the files have been replaced is loaded now.
        foreach ([Json::class, Config::class, ExposureSelfTest::class, SecurityHeaders::class, Url::class, QueueService::class, Maintenance::class, Auth::class] as $class) {
            class_exists($class);
        }
        $finalizeUrl = $this->absolute('/api/update/finalize');

        $result = self::orchestrator()->apply(($input['backup_confirmed'] ?? false) === true);
        header('Cache-Control: no-store');
        if (!$result['ok']) {
            $this->fail((string) $result['code'], $this->statusFor((string) $result['code']), ['rolled_back' => ($result['rolled_back'] ?? false) === true]);
        }

        // The request that applied the update starts the finishing step itself, so a closed browser tab cannot strand the
        // site; the browser is only asked to do it when this server cannot reach itself.
        $token = (string) $result['bypass_token'];
        $finished = $finalizeUrl === null ? null : UpdateOrchestrator::requestFinalize($finalizeUrl, $token);
        unset($_SESSION['update_auth']);

        $report = $result['report'];
        $report['backup'] = 'storage/' . basename((string) $report['backup']); // where to look, without the server's folder names
        $payload = ['applied' => true, 'report' => $report, 'finalize' => $finished];
        if ($finished === null) {
            $payload['token'] = $token;
        }
        Json::success($payload);
    }

    /**
     * @param array<string,string> $params
     */
    public function finalize(array $params): void
    {
        header('Cache-Control: no-store');
        if (!$this->updating()) {
            Json::error(self::messageFor('not_pending'), 'NOT_PENDING', [], 404);
        }

        $token = (string) ($_SERVER['HTTP_X_MAINTENANCE_BYPASS'] ?? '');
        $result = self::orchestrator()->finalize($token);
        if (($result['ok'] ?? false) !== true) {
            $result['message'] = self::messageFor((string) ($result['code'] ?? ''));
        }
        // The raw detail is for the log, not for the page.
        unset($result['detail']);

        Json::success($result);
    }

    /**
     * @param array<string,string> $params
     */
    public function progress(array $params): void
    {
        header('Cache-Control: no-store');
        if (!$this->updating()) {
            Json::error('Not found.', 'NOT_FOUND', [], 404);
        }

        Json::success(self::orchestrator()->progress());
    }

    /**
     * @param array<string,string> $params
     */
    public function cancel(array $params): void
    {
        $result = self::orchestrator()->cancel();
        if (!$result['ok']) {
            $this->fail((string) $result['code'], 409);
        }
        unset($_SESSION['update_auth']);

        Json::success(['cancelled' => true]);
    }

    /**
     * The finishing step asks the freshly replaced code, in a separate request, whether it can serve: the database
     * answers, the translations load, and which version it believes it is. A separate request matters: it is the only
     * way to see what a web request really runs (opcache can keep the old compiled code), which the request that
     * replaced the files cannot tell about itself.
     *
     * @param array<string,string> $params
     */
    public function health(array $params): void
    {
        $answer = self::healthAnswer(dirname(__DIR__, 2) . '/storage');
        if ($answer['status'] === 404) {
            Json::error('Not found.', 'NOT_FOUND', [], 404);
        }

        Json::success($answer['body'], $answer['status']);
    }

    /**
     * @return array{status:int, body:array<string,mixed>}
     */
    public static function healthAnswer(string $storageDir): array
    {
        if (Maintenance::read(Maintenance::file($storageDir))['state'] === 'off') {
            // Not updating: nothing to report, and the version must not be readable by anyone who asks.
            return ['status' => 404, 'body' => []];
        }

        Db::pdo()->query('SELECT 1');
        $translated = __('auth.login.heading') !== 'auth.login.heading';

        return ['status' => $translated ? 200 : 500, 'body' => ['ok' => $translated, 'version' => Version::current()]];
    }

    private function updating(): bool
    {
        return Maintenance::read(Maintenance::file(self::orchestrator()->storageDir()))['state'] !== 'off';
    }

    /**
     * The version the administrator has authorized for the current login, or null when there is none or it ran out.
     */
    private static function authorizedVersion(): ?string
    {
        $auth = $_SESSION['update_auth'] ?? null;
        if (!is_array($auth) || !is_string($auth['version'] ?? null) || (int) ($auth['until'] ?? 0) < time()) {
            return null;
        }

        return $auth['version'];
    }

    private function requireAuthorization(): void
    {
        $authorized = self::authorizedVersion();
        $latest = self::orchestrator()->status()['latest']['version'] ?? null;
        if ($authorized === null || $latest !== $authorized) {
            $this->fail('confirmation_required', 403);
        }
    }

    /**
     * Which translated sentence tells the administrator about a failure code. Many codes share one sentence: the
     * administrator needs to know what to do next, not which internal check stopped.
     */
    private const MESSAGE_GROUPS = [
        'bad_password' => 'bad_password', 'invalid_code' => 'invalid_code', 'rate_limited' => 'rate_limited',
        'confirmation_required' => 'confirmation_required', 'backup_unconfirmed' => 'backup_unconfirmed',
        'not_prepared' => 'not_prepared', 'not_pending' => 'not_pending', 'daily_limit' => 'daily_limit',
        'busy' => 'busy', 'busy_worker' => 'busy', 'unfinished_update' => 'busy',
        'major_not_covered' => 'major_not_covered',
        'downgrade_not_allowed' => 'downgrade',
        'license' => 'network', 'network' => 'network', 'server_error' => 'network', 'not_found' => 'network', 'refused' => 'network',
        'link_expired' => 'network', 'no_download' => 'network', 'bad_url' => 'network',
        'hash_mismatch' => 'verification', 'size_mismatch' => 'verification', 'too_large' => 'verification', 'not_a_zip' => 'verification',
        'no_manifest' => 'verification', 'bad_signature' => 'verification', 'bad_manifest' => 'verification', 'entry_mismatch' => 'verification',
        'unsafe_entry' => 'verification', 'bomb' => 'verification', 'unsigned_release' => 'verification', 'unknown_key' => 'verification',
        'stale_staging' => 'verification', 'unsafe_target' => 'verification',
        'disk_space' => 'space', 'storage_not_writable' => 'space', 'targets_not_writable' => 'permissions', 'plan_refused' => 'permissions', 'bad_root' => 'permissions',
        'php_too_old' => 'requirements', 'missing_extension' => 'requirements', 'environment_missing_extension' => 'requirements',
        'apply_failed_rolled_back' => 'taken_back', 'version_file_mismatch' => 'taken_back', 'stale_code' => 'taken_back', 'health_failed' => 'taken_back',
        'cannot_verify' => 'taken_back', 'migration_failed' => 'taken_back', 'finalize_failed' => 'taken_back', 'rollback_failed' => 'taken_back',
        'db_unreachable' => 'taken_back',
    ];

    /**
     * The translated sentence for a failure code (never reveals paths or internals).
     */
    public static function messageFor(string $code): string
    {
        return __('update.error.' . (self::MESSAGE_GROUPS[$code] ?? 'generic'));
    }

    /**
     * @param array<string,mixed> $details
     */
    private function fail(string $code, int $status, array $details = []): never
    {
        Json::error(self::messageFor($code), strtoupper($code), $details, $status);
    }

    private function statusFor(string $code): int
    {
        return match (true) {
            $code === 'daily_limit' => 429,
            in_array($code, ['busy', 'busy_worker', 'unfinished_update', 'update_policy', 'major_not_covered', 'downgrade_not_allowed', 'no_update', 'recovery_key_missing', 'backup_unconfirmed', 'not_prepared', 'disk_space', 'storage_not_writable', 'targets_not_writable', 'plan_refused'], true) || str_starts_with($code, 'environment_') => 409,
            in_array($code, ['license', 'network', 'server_error', 'link_expired', 'not_found', 'refused'], true) => 502,
            default => 500,
        };
    }

    /**
     * An address on this very site, from the request being served (not from the editable APP_URL setting), or null.
     */
    private function absolute(string $path): ?string
    {
        $base = ExposureSelfTest::baseUrlFromServer($_SERVER, Config::get('APP_ENV', 'production') === 'local', SecurityHeaders::isHttps());

        return $base === null ? null : $base . Url::to($path);
    }

    /**
     * @return array<string,mixed>
     */
    private function body(): array
    {
        $decoded = json_decode((string) file_get_contents('php://input'), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function passwordMatches(string $password): bool
    {
        $raw = Db::pdo()->query("SELECT `value` FROM cm_settings WHERE `key` = 'admin_user'")->fetchColumn();
        if (!is_string($raw)) {
            return false;
        }
        try {
            $admin = Json::decode($raw);
        } catch (\JsonException) {
            return false;
        }

        return is_array($admin) && password_verify($password, (string) ($admin['password_hash'] ?? ''));
    }
}
