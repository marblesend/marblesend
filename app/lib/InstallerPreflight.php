<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Server checks the installer runs BEFORE it asks for any credential: a missing extension or an unwritable folder
 * is far cheaper to learn about on the first screen than after the buyer has typed a license code, database details
 * and an admin password.
 *
 * It works with no config file, no database and no session (the app is not installed yet), so everything it needs
 * is passed in; run() takes a plain array and environment() builds the real one. That keeps each rule testable
 * without a server that actually lacks sodium.
 *
 * Each check has one of four statuses, and they are deliberately not collapsible:
 *  - ok       the requirement is met;
 *  - warn     it will probably work but is untested or risky;
 *  - fail     the install cannot succeed (blocks "Continue");
 *  - unknown  this PHP/host combination cannot answer. NEVER shown or counted as ok.
 *
 * The result only carries message KEYS and parameters; the installer view turns them into text with __().
 */
final class InstallerPreflight
{
    public const OK = 'ok';
    public const WARN = 'warn';
    public const FAIL = 'fail';
    public const UNKNOWN = 'unknown';

    /** Oldest PHP the code runs on (and the one the automated tests use). */
    public const MIN_PHP = '8.2.0';

    /** Newest PHP minor that has been exercised on a real host; anything newer is a warning, not a failure. */
    public const TESTED_PHP_MAX = '8.3';

    /** Needed to install and run. `sodium` verifies the license signature, so without it activation cannot succeed. */
    public const REQUIRED_EXTENSIONS = ['pdo_mysql', 'openssl', 'mbstring', 'json', 'curl', 'simplexml', 'sodium'];

    /** Not needed to install; the one-click updater unpacks releases with it, so its absence is only a warning. */
    public const RECOMMENDED_EXTENSIONS = ['zip'];

    /** Functions the app calls; a host that lists them in disable_functions breaks the matching feature. */
    public const CRITICAL_FUNCTIONS = ['curl_init', 'curl_exec', 'random_bytes', 'hash_hmac'];

    /** Used by the campaign sender; losing them degrades sending speed but does not stop the install. */
    public const OPTIONAL_FUNCTIONS = ['set_time_limit', 'ignore_user_abort'];

    /** Everything curlTransport() calls; if the host disabled any of them the probe is "unknown". */
    private const CURL_FUNCTIONS = ['curl_init', 'curl_setopt_array', 'curl_exec', 'curl_errno', 'curl_getinfo', 'curl_close'];

    private const MIN_MEMORY_BYTES = 128 * 1024 * 1024;
    private const MIN_FREE_DISK_BYTES = 100 * 1024 * 1024;

    /**
     * @param array<string,mixed> $env see environment() for the keys
     *
     * @return list<array{id:string, status:string, message:string, params:array<string,string>}>
     */
    public static function run(array $env): array
    {
        /** @var callable(string):bool $isLoaded */
        $isLoaded = $env['extensionLoaded'];
        $missing = array_values(array_filter(self::REQUIRED_EXTENSIONS, static fn (string $e): bool => !$isLoaded($e)));
        $missingRecommended = array_values(array_filter(self::RECOMMENDED_EXTENSIONS, static fn (string $e): bool => !$isLoaded($e)));

        return [
            self::checkPhpVersion((string) $env['phpVersion']),
            self::checkExtensions($missing, $missingRecommended),
            self::checkFunctions((string) $env['disabledFunctions']),
            self::checkWritable('storage', (bool) $env['storageWritable']),
            self::checkWritable('config', (bool) $env['configWritable']),
            self::checkRewrite($env['apacheModules'] ?? null),
            self::checkMemory((int) $env['memoryLimitBytes']),
            self::checkDisk($env['freeDiskBytes'] ?? null),
            self::checkLayout((bool) $env['appInsideDocroot']),
            self::checkLicenseServer($env['licenseServerProbe'] ?? null, (bool) ($env['licenseServerNeeded'] ?? true)),
        ];
    }

    /**
     * Counts for the summary banner. `canContinue` is false while any check failed; `unknown` never counts as
     * passed, so a host that cannot answer is reported as "could not check", not as healthy.
     *
     * @param list<array{id:string, status:string, message:string, params:array<string,string>}> $checks
     *
     * @return array{fail:int, warn:int, unknown:int, ok:int, canContinue:bool}
     */
    public static function summarize(array $checks): array
    {
        $counts = [self::OK => 0, self::WARN => 0, self::FAIL => 0, self::UNKNOWN => 0];
        foreach ($checks as $check) {
            $counts[$check['status']] = ($counts[$check['status']] ?? 0) + 1;
        }

        return [
            'fail' => $counts[self::FAIL],
            'warn' => $counts[self::WARN],
            'unknown' => $counts[self::UNKNOWN],
            'ok' => $counts[self::OK],
            'canContinue' => $counts[self::FAIL] === 0,
        ];
    }

    /**
     * @return array{id:string, status:string, message:string, params:array<string,string>}
     */
    public static function checkPhpVersion(string $version): array
    {
        if (version_compare($version, self::MIN_PHP, '<')) {
            return self::result('php_version', self::FAIL, 'too_old', ['version' => $version, 'required' => self::MIN_PHP]);
        }

        $minor = implode('.', array_slice(explode('.', $version), 0, 2));
        if (version_compare($minor, self::TESTED_PHP_MAX, '>')) {
            return self::result('php_version', self::WARN, 'untested', ['version' => $version, 'tested' => self::TESTED_PHP_MAX]);
        }

        return self::result('php_version', self::OK, 'ok', ['version' => $version]);
    }

    /**
     * @param list<string> $missing            required extensions that are not loaded
     * @param list<string> $missingRecommended recommended extensions that are not loaded
     *
     * @return array{id:string, status:string, message:string, params:array<string,string>}
     */
    public static function checkExtensions(array $missing, array $missingRecommended = []): array
    {
        if ($missing !== []) {
            // sodium gets its own message: it is the one hosts ship disabled and the one buyers cannot guess.
            $key = in_array('sodium', $missing, true) ? 'missing_sodium' : 'missing';

            return self::result('extensions', self::FAIL, $key, ['list' => implode(', ', $missing)]);
        }

        if ($missingRecommended !== []) {
            return self::result('extensions', self::WARN, 'missing_recommended', ['list' => implode(', ', $missingRecommended)]);
        }

        return self::result('extensions', self::OK, 'ok');
    }

    /**
     * @return array{id:string, status:string, message:string, params:array<string,string>}
     */
    public static function checkFunctions(string $disableFunctionsIni): array
    {
        $disabled = array_map('trim', explode(',', strtolower($disableFunctionsIni)));

        $critical = array_values(array_intersect(self::CRITICAL_FUNCTIONS, $disabled));
        if ($critical !== []) {
            return self::result('functions', self::FAIL, 'critical_disabled', ['list' => implode(', ', $critical)]);
        }

        $optional = array_values(array_intersect(self::OPTIONAL_FUNCTIONS, $disabled));
        if ($optional !== []) {
            return self::result('functions', self::WARN, 'optional_disabled', ['list' => implode(', ', $optional)]);
        }

        return self::result('functions', self::OK, 'ok');
    }

    /**
     * @param string $which 'storage' or 'config'
     *
     * @return array{id:string, status:string, message:string, params:array<string,string>}
     */
    public static function checkWritable(string $which, bool $writable): array
    {
        return $writable
            ? self::result('writable_' . $which, self::OK, 'ok')
            : self::result('writable_' . $which, self::FAIL, 'not_writable');
    }

    /**
     * mod_rewrite can only be read on the Apache module SAPI. Under CGI/FPM/LiteSpeed PHP cannot tell, and that is
     * "unknown", not "ok": the HTTP self-test after install is what actually proves routing works.
     *
     * @param list<string>|null $apacheModules apache_get_modules() or null when unavailable
     *
     * @return array{id:string, status:string, message:string, params:array<string,string>}
     */
    public static function checkRewrite(?array $apacheModules): array
    {
        if ($apacheModules === null) {
            return self::result('rewrite', self::UNKNOWN, 'cannot_detect');
        }

        return in_array('mod_rewrite', $apacheModules, true)
            ? self::result('rewrite', self::OK, 'ok')
            : self::result('rewrite', self::FAIL, 'missing');
    }

    /**
     * @return array{id:string, status:string, message:string, params:array<string,string>}
     */
    public static function checkMemory(int $limitBytes): array
    {
        // -1 = unlimited. 0 or negative from a bad ini value is treated as unlimited as well (PHP does the same).
        if ($limitBytes <= 0 || $limitBytes >= self::MIN_MEMORY_BYTES) {
            return self::result('memory', self::OK, 'ok');
        }

        return self::result('memory', self::WARN, 'low', ['limit' => self::formatBytes($limitBytes)]);
    }

    /**
     * @return array{id:string, status:string, message:string, params:array<string,string>}
     */
    public static function checkDisk(?int $freeBytes): array
    {
        if ($freeBytes === null) {
            return self::result('disk', self::UNKNOWN, 'cannot_detect');
        }

        return $freeBytes >= self::MIN_FREE_DISK_BYTES
            ? self::result('disk', self::OK, 'ok', ['free' => self::formatBytes($freeBytes)])
            : self::result('disk', self::WARN, 'low', ['free' => self::formatBytes($freeBytes)]);
    }

    /**
     * The folder layout is no longer a pass/fail gate: whether internal files are actually reachable is decided by
     * the HTTP self-test, which asks the buyer's own domain. A layout where app/ sits inside the document root is
     * therefore a warning that points at that test.
     *
     * @return array{id:string, status:string, message:string, params:array<string,string>}
     */
    public static function checkLayout(bool $appInsideDocroot): array
    {
        return $appInsideDocroot
            ? self::result('layout', self::WARN, 'inside_docroot')
            : self::result('layout', self::OK, 'ok');
    }

    /**
     * @param array{ok:bool, reason:?string, status:?int}|null $probe result of probeLicenseServer(), or null when
     *                                                                it could not be attempted (no cURL)
     * @param bool $needed false for Community files: the check is then passed without any request
     *
     * @return array{id:string, status:string, message:string, params:array<string,string>}
     */
    public static function checkLicenseServer(?array $probe, bool $needed = true): array
    {
        // A Community installation needs no licence and never contacts the vendor on its own: there is nothing to check,
        // and an unreachable vendor must not stop it from installing.
        if (!$needed) {
            return self::result('license_server', self::OK, 'not_needed');
        }

        if ($probe === null) {
            return self::result('license_server', self::UNKNOWN, 'not_attempted');
        }

        if ($probe['ok']) {
            return self::result('license_server', self::OK, 'ok');
        }

        // Without a reachable license server the install cannot be activated, so this blocks.
        return self::result('license_server', self::FAIL, (string) ($probe['reason'] ?? 'unreachable'), [
            'status' => (string) ($probe['status'] ?? ''),
        ]);
    }

    /**
     * Reads the public key list of the license server: a plain GET that proves DNS, outbound connections and TLS
     * all work from THIS host without sending a license code. Not a phone-home: it is the same host the installer
     * must contact to activate, it is only done during setup, and nothing identifying is sent.
     *
     * @param (callable(string,int):array{errno:int, status:int})|null $transport replaced in tests
     *
     * @return array{ok:bool, reason:?string, status:?int}|null null when cURL is missing
     */
    public static function probeLicenseServer(string $baseUrl, int $timeoutSeconds = 5, ?callable $transport = null): ?array
    {
        if ($transport === null) {
            // PHP 8 removes a function listed in disable_functions entirely (calling it throws), so every cURL
            // function the transport uses is checked up front; this page must survive on exactly those hosts.
            foreach (self::CURL_FUNCTIONS as $fn) {
                if (!function_exists($fn)) {
                    return null;
                }
            }
            $transport = self::curlTransport(...);
        }

        $url = rtrim($baseUrl, '/') . '/v1/.well-known/license-keys';
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return ['ok' => false, 'reason' => 'unreachable', 'status' => null];
        }

        $r = $transport($url, $timeoutSeconds);

        return self::interpretCurlResult($r['errno'], $r['status']);
    }

    /**
     * Maps a cURL errno plus HTTP status to one reason a buyer can act on (hosting firewall vs. DNS vs. certificate).
     *
     * @return array{ok:bool, reason:?string, status:?int}
     */
    public static function interpretCurlResult(int $errno, int $httpStatus): array
    {
        if ($errno === 0) {
            return $httpStatus >= 200 && $httpStatus < 300
                ? ['ok' => true, 'reason' => null, 'status' => $httpStatus]
                : ['ok' => false, 'reason' => 'http_status', 'status' => $httpStatus];
        }

        $reason = match (true) {
            in_array($errno, [6], true) => 'dns',
            in_array($errno, [28], true) => 'timeout',
            in_array($errno, [35, 51, 58, 59, 60, 77, 83, 90], true) => 'tls',
            default => 'unreachable',
        };

        return ['ok' => false, 'reason' => $reason, 'status' => null];
    }

    /**
     * Builds the real environment for the installer from the running PHP.
     *
     * @param string $appDir     realpath of app/
     * @param string $documentRoot DOCUMENT_ROOT as the web server reports it
     * @param string $licenseServerUrl LICENSE_SERVER_URL default from the config template
     *
     * @return array<string,mixed>
     */
    public static function environment(string $appDir, string $storageDir, string $configDir, string $documentRoot, string $licenseServerUrl, bool $probeNetwork = true): array
    {
        // disk_free_space can be disabled by the host; that is "unknown", not a crash.
        $free = function_exists('disk_free_space') ? @disk_free_space($storageDir) : false;

        // Community files install without any contact with the vendor, so the probe is not even attempted.
        $licenseServerNeeded = Edition::installed() !== Edition::COMMUNITY;

        return [
            'phpVersion' => PHP_VERSION,
            'extensionLoaded' => static fn (string $name): bool => extension_loaded($name),
            'disabledFunctions' => (string) ini_get('disable_functions'),
            'storageWritable' => is_dir($storageDir) && is_writable($storageDir),
            'configWritable' => is_dir($configDir) && is_writable($configDir),
            'apacheModules' => function_exists('apache_get_modules') ? apache_get_modules() : null,
            'memoryLimitBytes' => self::parseBytes((string) ini_get('memory_limit')),
            'freeDiskBytes' => $free === false ? null : (int) $free,
            'appInsideDocroot' => self::isInside($appDir, $documentRoot),
            'licenseServerNeeded' => $licenseServerNeeded,
            'licenseServerProbe' => $probeNetwork && $licenseServerNeeded ? self::probeLicenseServer($licenseServerUrl) : null,
        ];
    }

    /**
     * True when $path lies inside $root. Both are resolved first; an unresolvable root counts as "inside" because
     * the safe reading of an unknown layout is the cautious one.
     */
    public static function isInside(string $path, string $root): bool
    {
        // realpath('') is the current directory, which would turn "unknown" into a confident answer.
        if (trim($root) === '' || trim($path) === '') {
            return true;
        }
        $realPath = realpath($path);
        $realRoot = realpath($root);
        if ($realPath === false || $realRoot === false) {
            return true;
        }

        return $realPath === $realRoot || str_starts_with($realPath, rtrim($realRoot, '/') . '/');
    }

    /** "256M", "1G", "512K", "-1" or plain bytes -> bytes (-1 stays -1). */
    public static function parseBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }

        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }

    /**
     * @return array{errno:int, status:int}
     */
    private static function curlTransport(string $url, int $timeoutSeconds): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            return ['errno' => 7, 'status' => 0];
        }

        $received = 0;
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => $timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => $timeoutSeconds,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            // The body is irrelevant: count and discard it, stop after 64 KB so a hostile answer cannot fill memory.
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$received): int {
                $received += strlen($chunk);

                return $received > 65536 ? 0 : strlen($chunk);
            },
        ]);
        curl_exec($ch);
        $errno = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        // A write abort (errno 23) after a 2xx status means the server answered; that is a success for this probe.
        if ($errno === 23 && $status >= 200 && $status < 300) {
            $errno = 0;
        }

        return ['errno' => $errno, 'status' => $status];
    }

    /**
     * @param array<string,string> $params
     *
     * @return array{id:string, status:string, message:string, params:array<string,string>}
     */
    private static function result(string $id, string $status, string $variant, array $params = []): array
    {
        return [
            'id' => $id,
            'status' => $status,
            'message' => 'installer.check.' . $id . '.' . $variant,
            'params' => $params,
        ];
    }

    private static function formatBytes(int $bytes): string
    {
        return $bytes >= 1024 * 1024 * 1024
            ? round($bytes / (1024 * 1024 * 1024), 1) . ' GB'
            : round($bytes / (1024 * 1024)) . ' MB';
    }
}
