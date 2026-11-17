<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Config;
use App\Lib\Db;
use App\Lib\Edition;
use App\Lib\ExposureSelfTest;
use App\Lib\InstallerPreflight;
use App\Lib\Json;

/**
 * "Is this installation secure and ready to send?" for an installed site (Settings → System).
 *
 * The checks come in two kinds so the page does not fire a burst of requests (some hosts rate-limit bursts):
 *  - local checks (PHP, extensions, disk, cron heartbeat, SMTP profile, 2FA, HTTPS, URL routing) read local state only
 *    and run together in one request;
 *  - the two checks that reach out (the exposure test over HTTP, the license-server probe) each run on their own
 *    request, are triggered by the admin, and their last result is kept in cm_settings so opening the page shows it
 *    without running anything.
 *
 * Statuses are those of InstallerPreflight: ok / warn / fail / unknown, and "unknown" (could not check) is never
 * counted as ready. Results carry message KEYS and parameters; localize() turns them into text for the page.
 */
final class SiteHealthService
{
    public const SLOW = ['exposure', 'license_server'];

    /** The worker counts as running when its heartbeat is at most this old (same threshold as the System tab). */
    public const HEARTBEAT_MAX_AGE = 300;

    private const CACHE_KEY = 'site_health_slow';

    /**
     * @param array<string,string> $params
     *
     * @return array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string}
     */
    private static function result(string $id, string $group, string $status, string $message, array $params = [], ?string $action = null): array
    {
        return ['id' => $id, 'group' => $group, 'status' => $status, 'message' => $message, 'params' => $params, 'action' => $action];
    }

    /**
     * @return array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string}
     */
    public static function checkCron(?int $lastRunAt, int $now): array
    {
        if ($lastRunAt === null) {
            return self::result('cron', 'email', InstallerPreflight::WARN, 'sitehealth.cron.never');
        }

        $age = max(0, $now - $lastRunAt);
        if ($age <= self::HEARTBEAT_MAX_AGE) {
            return self::result('cron', 'email', InstallerPreflight::OK, 'sitehealth.cron.ok', ['ago' => self::formatAge($age)]);
        }

        return self::result('cron', 'email', InstallerPreflight::WARN, 'sitehealth.cron.stale', ['ago' => self::formatAge($age)]);
    }

    /**
     * @return array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string}
     */
    public static function checkSmtp(int $profiles): array
    {
        return $profiles > 0
            ? self::result('smtp', 'email', InstallerPreflight::OK, 'sitehealth.smtp.ok', ['count' => (string) $profiles])
            : self::result('smtp', 'email', InstallerPreflight::WARN, 'sitehealth.smtp.none', [], 'smtp');
    }

    /**
     * @return array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string}
     */
    public static function checkTwoFactor(bool $enabled): array
    {
        return $enabled
            ? self::result('twofactor', 'security', InstallerPreflight::OK, 'sitehealth.twofactor.ok')
            : self::result('twofactor', 'security', InstallerPreflight::WARN, 'sitehealth.twofactor.off', [], 'account');
    }

    /**
     * @return array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string}
     */
    public static function checkHttps(bool $requestIsHttps): array
    {
        return $requestIsHttps
            ? self::result('https', 'security', InstallerPreflight::OK, 'sitehealth.https.ok')
            : self::result('https', 'security', InstallerPreflight::WARN, 'sitehealth.https.insecure');
    }

    /**
     * This very request is the proof: when the page was reached through a path that is not the script itself
     * (/api/... served by index.php), URL routing works. A request that names the script (/index.php/...) proves nothing.
     *
     * @return array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string}
     */
    public static function checkRouting(string $requestPath, string $scriptName): array
    {
        $script = basename($scriptName);
        $viaScript = $requestPath === $scriptName || ($script !== '' && str_contains($requestPath, '/' . $script));

        return $viaScript
            ? self::result('rewrite', 'system', InstallerPreflight::UNKNOWN, 'sitehealth.rewrite.unconfirmed')
            : self::result('rewrite', 'system', InstallerPreflight::OK, 'sitehealth.rewrite.confirmed');
    }

    /**
     * @return array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string}
     */
    public static function checkDns(): array
    {
        // Looking up DNS records is slow and can hang on some hosts; the Deliverability tab does it on demand.
        return self::result('dns', 'email', InstallerPreflight::UNKNOWN, 'sitehealth.dns.elsewhere', [], 'deliverability');
    }

    /**
     * Adapts a preflight result (shared with the installer's server check) to this page.
     *
     * @param array{id:string, status:string, message:string, params:array<string,string>} $check
     *
     * @return array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string}
     */
    public static function fromPreflight(array $check): array
    {
        return self::result($check['id'], 'system', $check['status'], $check['message'], $check['params']);
    }

    /**
     * Exposure outcome of ExposureSelfTest for this page.
     *
     * @param array{result:string, reason:string, exposed:list<string>}|null $outcome null = app/ is outside the document root
     *
     * @return array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string}
     */
    public static function exposureCheck(?array $outcome, string $manualUrl): array
    {
        if ($outcome === null) {
            return self::result('exposure', 'security', InstallerPreflight::OK, 'installer.security.safe_layout');
        }

        return match ($outcome['result']) {
            ExposureSelfTest::SAFE => self::result('exposure', 'security', InstallerPreflight::OK, 'sitehealth.exposure.ok_tested'),
            ExposureSelfTest::EXPOSED => self::result('exposure', 'security', InstallerPreflight::FAIL, 'sitehealth.exposure.exposed', ['folders' => implode(', ', array_map(static fn (string $d): string => $d . '/', $outcome['exposed']))]),
            default => self::result('exposure', 'security', InstallerPreflight::UNKNOWN, 'sitehealth.exposure.unknown', ['url' => $manualUrl]),
        };
    }

    /**
     * @param array{ok:bool, reason:?string, status:?int}|null $probe
     *
     * @return array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string}
     */
    public static function licenseServerCheck(?array $probe, bool $devMode): array
    {
        if ($devMode) {
            return self::result('license_server', 'system', InstallerPreflight::UNKNOWN, 'sitehealth.license_server.dev');
        }

        return self::fromPreflight(InstallerPreflight::checkLicenseServer($probe));
    }

    /**
     * Counts for the header. Only "ok" is ready.
     *
     * @param list<array{status:string}> $checks
     *
     * @return array{ready:int, total:int, attention:int, unknown:int}
     */
    public static function summarize(array $checks): array
    {
        $ready = 0;
        $attention = 0;
        $unknown = 0;
        foreach ($checks as $c) {
            match ($c['status']) {
                InstallerPreflight::OK => $ready++,
                InstallerPreflight::UNKNOWN => $unknown++,
                default => $attention++,
            };
        }

        return ['ready' => $ready, 'total' => count($checks), 'attention' => $attention, 'unknown' => $unknown];
    }

    public static function formatAge(int $seconds): string
    {
        return match (true) {
            $seconds < 120 => $seconds . ' s',
            $seconds < 7200 => intdiv($seconds, 60) . ' min',
            default => intdiv($seconds, 3600) . ' h',
        };
    }

    /**
     * Adds the translated title and text. Needs I18n to be initialised (it is for every admin request).
     *
     * @param array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string} $check
     *
     * @return array<string,mixed>
     */
    public static function localize(array $check): array
    {
        $titleKey = in_array($check['id'], ['exposure', 'cron', 'smtp', 'twofactor', 'https', 'dns'], true)
            ? 'sitehealth.' . $check['id'] . '.title'
            : 'installer.check.' . $check['id'] . '.title';

        return $check + [
            'title' => __($titleKey),
            'text' => __($check['message'], $check['params']),
            'status_label' => __('installer.status.' . $check['status']),
        ];
    }

    // --- Running the checks against the real installation -------------------------------------------------------------

    /**
     * Local checks, run together. Reads only; touches no network and writes nothing.
     *
     * @return list<array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string}>
     */
    public static function localChecks(string $root, string $requestPath, string $scriptName, bool $requestIsHttps): array
    {
        $env = InstallerPreflight::environment(
            realpath($root . '/app') ?: $root . '/app',
            $root . '/storage',
            $root . '/app/config',
            (string) (ExposureSelfTest::documentRoot($_SERVER) ?? ''),
            '',
            false,
        );
        $pre = InstallerPreflight::run($env);

        $wanted = ['php_version', 'extensions', 'functions', 'memory', 'disk', 'writable_storage'];
        $checks = [];
        foreach ($pre as $c) {
            if (in_array($c['id'], $wanted, true)) {
                $checks[] = self::fromPreflight($c);
            }
        }

        $pdo = Db::pdo();
        $heartbeat = self::readSetting($pdo, 'worker_last_run');
        $at = is_array($heartbeat) && isset($heartbeat['at']) ? strtotime((string) $heartbeat['at']) : false;
        $profiles = (int) $pdo->query('SELECT COUNT(*) FROM cm_smtp_profiles')->fetchColumn();

        $checks[] = self::checkRouting($requestPath, $scriptName);
        $checks[] = self::checkCron($at === false ? null : $at, time());
        $checks[] = self::checkSmtp($profiles);
        $checks[] = self::checkTwoFactor(TotpService::isEnabled());
        $checks[] = self::checkHttps($requestIsHttps);
        $checks[] = self::checkDns();

        return $checks;
    }

    /**
     * The exposure test against the installed files. Nothing is written: a fixed public file is the control and the
     * private files that always exist (a migration, the config template, the real config.php, the language file) are the
     * targets.
     *
     * @param array<string,mixed> $server $_SERVER
     *
     * @return array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string}
     */
    public static function runExposure(string $root, array $server, bool $devMode): array
    {
        $appDir = realpath($root . '/app') ?: $root . '/app';
        $layout = ExposureSelfTest::layout($appDir, $server);
        if (!$layout['inside']) {
            return self::exposureCheck(null, '');
        }

        $documentRoot = $layout['documentRoot'];
        $baseUrl = ExposureSelfTest::baseUrlFromServer($server, $devMode, \App\Lib\SecurityHeaders::isHttps());
        if ($documentRoot === null || $baseUrl === null) {
            // Without a document root or a usable host nothing can be tested, and that is "could not check", never "safe".
            return self::exposureCheck(['result' => ExposureSelfTest::UNKNOWN, 'reason' => 'host', 'exposed' => []], ($baseUrl ?? 'https://your-domain') . '/app/config/config.example.php');
        }

        $manual = $baseUrl . '/' . ltrim(substr($appDir, strlen($documentRoot)), '/') . '/config/config.example.php';

        $control = $root . '/public/assets/installer.css';
        $fetch = ExposureSelfTest::curlFetch(...);
        $controlUrl = ExposureSelfTest::urlFor($baseUrl, $documentRoot, $control);
        if ($controlUrl !== null) {
            $baseUrl = ExposureSelfTest::preferHttpsIfRedirected($baseUrl, $controlUrl, $fetch);
        }

        $targets = self::exposureTargets($root);

        $outcome = ExposureSelfTest::runKnownFiles($documentRoot, $control, '.inst-body', $targets, $baseUrl, $fetch);

        return self::exposureCheck($outcome, $manual);
    }

    /**
     * Private files that always exist in an installation, each with text only that kind of file contains. A migration
     * is the one file type a server serves as plain text by default, so it is the most telling target; the others cover
     * the config folder (the template, and the real config.php whose source would leak if PHP were not executed).
     * Only files that exist are returned: a list naming files that are not there would "pass" while testing nothing.
     *
     * @return list<array{file:string, marker:string, dir:string}>
     */
    public static function exposureTargets(string $root): array
    {
        $migrations = glob($root . '/migrations/*.sql') ?: [];
        sort($migrations);
        $candidates = [
            ['file' => $migrations[0] ?? '', 'marker' => 'CREATE TABLE', 'dir' => 'migrations'],
            ['file' => $root . '/app/config/config.example.php', 'marker' => 'ENCRYPTION_KEY', 'dir' => 'app/config'],
            ['file' => $root . '/app/config/config.php', 'marker' => 'ENCRYPTION_KEY', 'dir' => 'app/config'],
            // Static files (no PHP handler involved): the only ones that can show a server serving a folder as-is.
            ['file' => $root . '/app/changelog/releases.json', 'marker' => '"version"', 'dir' => 'app'],
            ['file' => $root . '/storage/uploads/index.html', 'marker' => 'Directory access is forbidden', 'dir' => 'storage'],
            ['file' => $root . '/storage/.htaccess', 'marker' => 'Require all denied', 'dir' => 'storage'],
        ];

        return array_values(array_filter($candidates, static fn (array $t): bool => $t['file'] !== '' && is_file($t['file'])));
    }

    /**
     * @return array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string}
     */
    public static function runLicenseServer(bool $devMode): array
    {
        if ($devMode) {
            return self::licenseServerCheck(null, true);
        }

        // Community files make no vendor request on their own, and Site Health is no exception.
        if (Edition::installed() === Edition::COMMUNITY) {
            return self::fromPreflight(InstallerPreflight::checkLicenseServer(null, false));
        }

        $url = (string) Config::get('LICENSE_SERVER_URL', 'https://api.marblesend.com');

        return self::licenseServerCheck(InstallerPreflight::probeLicenseServer($url), false);
    }

    /**
     * Stores the last result of a slow check with its time.
     *
     * @param array{id:string, group:string, status:string, message:string, params:array<string,string>, action:?string} $check
     */
    public static function saveSlow(array $check, int $now): void
    {
        $pdo = Db::pdo();
        $all = self::readSetting($pdo, self::CACHE_KEY);
        $all = is_array($all) ? $all : [];
        $all[$check['id']] = ['check' => $check, 'at' => gmdate('c', $now)];

        $stmt = $pdo->prepare('INSERT INTO cm_settings (`key`, `value`) VALUES (:k, :v) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
        $stmt->execute(['k' => self::CACHE_KEY, 'v' => Json::encode($all)]);
    }

    /**
     * @return array<string,array{check:array<string,mixed>, at:string}>
     */
    public static function loadSlow(): array
    {
        $all = self::readSetting(Db::pdo(), self::CACHE_KEY);
        $out = [];
        foreach (self::SLOW as $id) {
            if (is_array($all[$id] ?? null) && is_array($all[$id]['check'] ?? null) && is_string($all[$id]['at'] ?? null)) {
                $out[$id] = ['check' => $all[$id]['check'], 'at' => $all[$id]['at']];
            }
        }

        return $out;
    }

    private static function readSetting(\PDO $pdo, string $key): mixed
    {
        $stmt = $pdo->prepare('SELECT `value` FROM cm_settings WHERE `key` = :k');
        $stmt->execute(['k' => $key]);
        $raw = $stmt->fetchColumn();

        return $raw === false || $raw === null ? null : Json::decode((string) $raw);
    }
}
