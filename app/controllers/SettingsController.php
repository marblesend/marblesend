<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Db;
use App\Lib\Edition;
use App\Lib\Json;
use App\Services\AiCreditsService;

final class SettingsController
{
    /**
     * GET /api/settings/system (System Health dashboard).
     *
     * @param array<string,string> $params
     */
    public function system(array $params): void
    {
        $pdo = Db::pdo();

        $lastRunStmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'worker_last_run'");
        $lastRunStmt->execute();
        $lastRunRaw = $lastRunStmt->fetchColumn();
        $lastRun = null;
        $workerActive = false;

        if ($lastRunRaw !== false && $lastRunRaw !== null) {
            $decoded = Json::decode((string) $lastRunRaw);
            if (is_array($decoded) && isset($decoded['at'])) {
                $lastRun = $decoded;
                $lastRunTimestamp = strtotime((string) $decoded['at']);
                // Active if ran within the last 5 minutes (300 seconds)
                $workerActive = (time() - $lastRunTimestamp) <= 300;
            }
        }

        $lastErrorStmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'worker_last_error'");
        $lastErrorStmt->execute();
        $lastErrorRaw = $lastErrorStmt->fetchColumn();
        $lastError = $lastErrorRaw !== false && $lastErrorRaw !== null ? (string) Json::decode((string) $lastErrorRaw) : null;

        $defaultUtmStmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'default_utm'");
        $defaultUtmStmt->execute();
        $defaultUtmRaw = $defaultUtmStmt->fetchColumn();
        $defaultUtm = $defaultUtmRaw !== false && $defaultUtmRaw !== null ? Json::decode((string) $defaultUtmRaw) : [
            'enabled' => true,
            'source' => 'newsletter',
            'medium' => 'email',
        ];

        // PHP_BINARY is the web server's own binary (php-fpm, lsphp, ...), which is usually not the one cron needs; the
        // installer's finish page and this card share the same detection so they never show different lines.
        $phpBinary = PHP_BINARY;
        $candidates = \App\Lib\InstallerCron::candidates(PHP_BINARY, php_ini_loaded_file() ?: null, PHP_VERSION);
        $cron = \App\Lib\InstallerCron::line(
            dirname(__DIR__, 2),
            \App\Lib\InstallerCron::detect($candidates),
            \App\Lib\InstallerCron::bestGuess($candidates),
        );
        $cronCommand = $cron['line'];
        // For hosts without Cron Jobs: an outside web-cron service opens this address every minute. The secret token is part
        // of it, so it is only ever sent to the signed-in administrator (this route needs the admin session).
        $cronToken = (string) \App\Lib\Config::get('CRON_TOKEN', '');
        $cronUrl = $cronToken !== '' ? \App\Lib\InstallerCron::fallbackUrl((string) \App\Lib\Config::get('APP_URL', ''), $cronToken) : '';

        $langStmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'admin_language'");
        $langStmt->execute();
        $langRaw = $langStmt->fetchColumn();
        $language = $langRaw !== false && $langRaw !== null ? (string) Json::decode((string) $langRaw) : 'en';

        $tzStmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'display_timezone'");
        $tzStmt->execute();
        $tzRaw = $tzStmt->fetchColumn();
        $timezone = $tzRaw !== false && $tzRaw !== null ? (string) Json::decode((string) $tzRaw) : 'UTC';

        $themeStmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'theme'");
        $themeStmt->execute();
        $themeRaw = $themeStmt->fetchColumn();
        $theme = $themeRaw !== false && $themeRaw !== null ? (string) Json::decode((string) $themeRaw) : 'system';
        if (!in_array($theme, ['system', 'dark', 'light'], true)) {
            $theme = 'system';
        }

        // The cron line, its web-cron address (which carries the secret token) and the server paths are for the
        // installation's own administrator; a demo is shared with strangers.
        $showServerDetails = !\App\Lib\DemoMode::enabled();

        Json::success([
            'worker_active' => $workerActive,
            'last_run' => $lastRun,
            'last_error' => $showServerDetails ? $lastError : null,
            'default_utm' => $defaultUtm,
            'php_binary' => $showServerDetails ? $phpBinary : '',
            'cron_command' => $showServerDetails ? $cronCommand : '',
            'cron_url' => $showServerDetails ? $cronUrl : '',
            'cron_detected' => $cron['detected'],
            'language' => $language,
            'timezone' => $timezone,
            'theme' => $theme,
        ]);
    }

    /**
     * POST /api/settings/theme.
     *
     * @param array<string,string> $params
     */
    public function updateTheme(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        $theme = trim((string) ($input['theme'] ?? 'system'));

        if (!in_array($theme, ['system', 'dark', 'light'], true)) {
            Json::error('Invalid theme. Allowed values: system, dark, light', 'VALIDATION_ERROR', [], 400);
        }

        $pdo = Db::pdo();
        $stmt = $pdo->prepare(
            "INSERT INTO cm_settings (`key`, `value`) VALUES ('theme', :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
        );
        $stmt->execute(['value' => Json::encode($theme)]);

        Json::success(['theme' => $theme]);
    }

    /**
     * POST /api/settings/default-utm.
     *
     * @param array<string,string> $params
     */
    public function saveDefaultUtm(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        $enabled = (bool) ($input['enabled'] ?? true);
        $source = trim((string) ($input['source'] ?? 'newsletter'));
        $medium = trim((string) ($input['medium'] ?? 'email'));

        $value = [
            'enabled' => $enabled,
            'source' => $source !== '' ? $source : 'newsletter',
            'medium' => $medium !== '' ? $medium : 'email',
        ];

        $pdo = Db::pdo();
        $stmt = $pdo->prepare(
            "INSERT INTO cm_settings (`key`, `value`) VALUES ('default_utm', :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
        );
        $stmt->execute(['value' => Json::encode($value)]);

        Json::success(['default_utm' => $value]);
    }

    /**
     * POST /api/settings/branding: show or hide the "Powered by MarbleSend" attribution (a Pro choice).
     *
     * @param array<string,string> $params
     */
    public function updateBranding(array $params): void
    {
        $this->requireCsrf();
        if (!Edition::can('remove_branding')) {
            Json::error(__('edition.pro_required'), 'PRO_EDITION_REQUIRED', ['capability' => 'remove_branding'], 403);
        }

        $input = $this->readJsonBody();
        if (!is_bool($input['hide_public_branding'] ?? null)) {
            Json::error('hide_public_branding must be true or false', 'VALIDATION_ERROR', ['field' => 'hide_public_branding'], 400);
        }
        $hide = $input['hide_public_branding'];

        Db::pdo()->prepare(
            "INSERT INTO cm_settings (`key`, `value`) VALUES ('hide_public_branding', :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
        )->execute(['value' => $hide ? 'true' : 'false']);

        Json::success(['hide_public_branding' => $hide]);
    }

    /**
     * POST /api/settings/language.
     *
     * @param array<string,string> $params
     */
    public function updateLanguage(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        $lang = trim((string) ($input['language'] ?? 'en'));

        if ($lang === '') {
            Json::error('language is required', 'VALIDATION_ERROR', [], 400);
        }

        $pdo = Db::pdo();
        $stmt = $pdo->prepare(
            "INSERT INTO cm_settings (`key`, `value`) VALUES ('admin_language', :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
        );
        $stmt->execute(['value' => Json::encode($lang)]);

        Json::success(['language' => $lang]);
    }

    /**
     * POST /api/settings/timezone — sets cm_settings['display_timezone']:
     * the default display timezone and the pre-filled default for newly created schedules
     * (App\Controllers\ScheduleController::getDefaultTimezone()). Does not affect
     * SchedulerService::computeNextRun(), which always uses each schedule's own stored
     * timezone — this is a convenience default, not live schedule-firing math.
     *
     * @param array<string,string> $params
     */
    public function updateTimezone(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        $timezone = trim((string) ($input['timezone'] ?? ''));

        if ($timezone === '' || !in_array($timezone, \DateTimeZone::listIdentifiers(), true)) {
            Json::error('Invalid timezone. Must be a valid IANA timezone identifier.', 'VALIDATION_ERROR', [], 400);
        }

        $pdo = Db::pdo();
        $stmt = $pdo->prepare(
            "INSERT INTO cm_settings (`key`, `value`) VALUES ('display_timezone', :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
        );
        $stmt->execute(['value' => Json::encode($timezone)]);

        Json::success(['timezone' => $timezone]);
    }

    /**
     * POST /api/settings/default-ai-model — sets cm_settings['default_ai_model']
     * to either MarbleSend AI (curated relay) or a BYOK provider+model.
     *
     * @param array<string,string> $params
     */
    public function saveDefaultAiModel(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        $mode = (string) ($input['mode'] ?? '');
        $pdo = Db::pdo();

        if ($mode === 'marblesend') {
            $stmt = $pdo->query("SELECT id FROM cm_ai_providers WHERE provider_type = 'marblesend_credits' LIMIT 1");
            $marbleProviderId = $stmt->fetchColumn();

            if ($marbleProviderId === false) {
                $insertStmt = $pdo->prepare(
                    "INSERT INTO cm_ai_providers (name, provider_type, base_url, api_key_enc, api_format, no_auth, allow_private, models, is_default)
                     VALUES (:name, 'marblesend_credits', NULL, NULL, 'openai', 1, 0, :models, 1)",
                );
                $models = [['id' => AiCreditsService::DEFAULT_MODEL_ID, 'context_window' => AiCreditsService::DEFAULT_CONTEXT_WINDOW]];
                $insertStmt->execute([
                    'name' => AiCreditsService::DEFAULT_PROVIDER_NAME,
                    'models' => Json::encode($models),
                ]);
                $marbleProviderId = (int) $pdo->lastInsertId();
            } else {
                $marbleProviderId = (int) $marbleProviderId;
            }

            $modelId = AiCreditsService::DEFAULT_MODEL_ID;
            Db::transaction(function () use ($pdo, $marbleProviderId, $modelId): void {
                self::syncDefaultAiModel($pdo, $marbleProviderId, $modelId, 'marblesend');
            });

            Json::success(['mode' => 'marblesend', 'provider_id' => $marbleProviderId, 'model_id' => $modelId]);
        }

        $providerId = (int) ($input['provider_id'] ?? 0);
        $modelId = trim((string) ($input['model_id'] ?? ''));

        if ($providerId <= 0 || $modelId === '') {
            Json::error('provider_id and model_id are required', 'VALIDATION_ERROR', [], 400);
        }

        $stmt = $pdo->prepare('SELECT provider_type, models FROM cm_ai_providers WHERE id = :id');
        $stmt->execute(['id' => $providerId]);
        $providerRow = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($providerRow === false) {
            Json::error('AI provider not found', 'NOT_FOUND', [], 404);
        }

        $models = Json::decode((string) $providerRow['models']);
        $found = is_array($models) && array_filter($models, static fn ($m) => is_array($m) && (string) ($m['id'] ?? '') === $modelId) !== [];

        if (!$found) {
            Json::error("Model '{$modelId}' not found on this provider", 'NOT_FOUND', [], 404);
        }

        $effectiveMode = ($providerRow['provider_type'] === 'marblesend_credits') ? 'marblesend' : 'byok';

        Db::transaction(function () use ($pdo, $providerId, $modelId, $effectiveMode): void {
            self::syncDefaultAiModel($pdo, $providerId, $modelId, $effectiveMode);
        });

        Json::success(['mode' => $effectiveMode, 'provider_id' => $providerId, 'model_id' => $modelId]);
    }

    /**
     * Single-writer helper for cm_settings['default_ai_model'] +
     * cm_ai_providers.is_default — the only place either is ever
     * written. Called from here (explicit admin selection) and from
     * AiController::delete() (reassignment/clearing when the default
     * provider is removed). Caller is responsible for wrapping in a
     * transaction alongside whatever else it's doing in the same unit of work.
     */
    public static function syncDefaultAiModel(\PDO $pdo, int $providerId, string $modelId, string $mode = 'byok'): void
    {
        $stmt = $pdo->prepare(
            "INSERT INTO cm_settings (`key`, `value`) VALUES ('default_ai_model', :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
        );
        $stmt->execute(['value' => Json::encode(['mode' => $mode, 'provider_id' => $providerId, 'model_id' => $modelId])]);

        $pdo->exec('UPDATE cm_ai_providers SET is_default = 0');
        $pdo->prepare('UPDATE cm_ai_providers SET is_default = 1 WHERE id = :id')->execute(['id' => $providerId]);
    }

    /**
     * POST /api/settings/change-password.
     *
     * @param array<string,string> $params
     */
    public function changePassword(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        $currentPassword = (string) ($input['current_password'] ?? '');
        $newPassword = (string) ($input['new_password'] ?? '');

        if ($currentPassword === '' || $newPassword === '') {
            Json::error('Current password and new password are required', 'VALIDATION_ERROR', [], 400);
        }

        if (mb_strlen($newPassword) < 12) {
            Json::error('New password must be at least 12 characters', 'VALIDATION_ERROR', [], 400);
        }

        $pdo = Db::pdo();
        $stmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'admin_user'");
        $stmt->execute();
        $raw = $stmt->fetchColumn();

        if ($raw === false || $raw === null) {
            Json::error('Admin user not found', 'NOT_FOUND', [], 404);
        }

        $adminUser = Json::decode((string) $raw);
        $hash = is_array($adminUser) ? (string) ($adminUser['password_hash'] ?? '') : '';

        if (!password_verify($currentPassword, $hash)) {
            Json::error('Current password is incorrect', 'VALIDATION_ERROR', ['fields' => ['current_password' => 'Incorrect password']], 400);
        }

        $email = is_array($adminUser) ? (string) ($adminUser['email'] ?? '') : '';
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        // Bumping session_version ends every other logged-in session.
        $newVersion = (int) (is_array($adminUser) ? ($adminUser['session_version'] ?? 0) : 0) + 1;

        $update = $pdo->prepare(
            "INSERT INTO cm_settings (`key`, `value`) VALUES ('admin_user', :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
        );
        $update->execute(['value' => Json::encode(['email' => $email, 'password_hash' => $newHash, 'session_version' => $newVersion])]);
        Auth::rotateSessionAfterPasswordChange($newVersion);

        Json::success(['message' => 'Password updated successfully']);
    }

    private function requireCsrf(): void
    {
        if (!Auth::verifyCsrf((string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
            Json::error('Invalid CSRF token', 'FORBIDDEN', [], 403);
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');

        if ($raw === false || $raw === '') {
            return [];
        }

        try {
            $decoded = Json::decode($raw);
        } catch (\JsonException) {
            Json::error('Malformed JSON body', 'VALIDATION_ERROR', [], 400);
        }

        return is_array($decoded) ? $decoded : [];
    }
}
