<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Asks the buyer's own domain whether files inside app/, storage/ and migrations/ can be fetched over HTTP.
 *
 * Why canary files: while the installer runs, app/config/config.php does not exist yet, so requesting it and getting
 * a 404 proves nothing. Instead a file is planted in each protected folder and requested by the URL its position
 * under the document root implies. Each file has TWO random values: a name (which is in the URL) and a secret (which
 * is only in the file's body). Error pages often echo the requested path, so a value that appears in the URL can
 * never be evidence that a file was served.
 *
 * A control file is planted in public/ first and read again after the canaries. If the control cannot be read back
 * (before or after), the URL mapping, the self-request or the host's rate limiting is broken and every "refused"
 * answer would be meaningless, so the result is "unknown" and never "safe".
 *
 * Results (never collapsed):
 *  - exposed  a protected file's secret came back in a response body (whatever the status);
 *  - safe     the control was readable before and after, and every canary was answered 403/404/410 or with a page
 *             that lacks its secret (200/3xx);
 *  - unknown  anything else: control unreadable, 429/401/5xx or any other status, request errors, nothing to plant.
 *
 * Only needed when app/ sits inside the document root; with app/ outside it the filesystem layout already proves
 * the files cannot be reached.
 */
final class ExposureSelfTest
{
    public const SAFE = 'safe';
    public const EXPOSED = 'exposed';
    public const UNKNOWN = 'unknown';

    /** Overall time allowed for one test: eight requests at five seconds each would outlast max_execution_time on many hosts. */
    public const BUDGET_SECONDS = 20.0;

    private const TIMEOUT_SECONDS = 5;
    private const MAX_BODY_BYTES = 65536;
    private const STALE_AFTER_SECONDS = 3600;

    /**
     * Plants the files, makes the requests, removes the files.
     *
     * @param list<string>                                             $protectedDirs absolute directories to plant canaries in
     * @param callable(string):array{errno:int, status:int, body:string} $fetch         performs one GET (no redirects)
     * @param (callable():float)|null                                  $clock         seconds; replaced in tests
     *
     * @return array{result:string, reason:string, exposed:list<string>}
     */
    public static function run(string $documentRoot, string $publicDir, array $protectedDirs, string $baseUrl, callable $fetch, ?callable $clock = null, float $budgetSeconds = self::BUDGET_SECONDS, ?string $sapi = null): array
    {
        if (self::cannotRequestItself($sapi)) {
            return self::outcome(self::UNKNOWN, 'dev_server');
        }
        $fetch = self::withinBudget($fetch, $clock, $budgetSeconds);
        $random = static fn (): string => bin2hex(random_bytes(16));
        $planted = [];

        try {
            self::sweepStale(array_merge([$publicDir], $protectedDirs));

            $controlName = $random();
            $controlSecret = $random();
            $controlFile = rtrim($publicDir, '/') . '/exposure-control-' . $controlName . '.txt';
            if (!self::plant($controlFile, $controlSecret, $planted)) {
                return self::outcome(self::UNKNOWN, 'cannot_plant_control');
            }
            $controlUrl = self::urlFor($baseUrl, $documentRoot, $controlFile);
            if ($controlUrl === null) {
                return self::outcome(self::UNKNOWN, 'control_outside_docroot');
            }

            if (!self::controlReadable($fetch, $controlUrl, $controlSecret)) {
                return self::outcome(self::UNKNOWN, 'control_unreadable');
            }

            /** @var list<array{url:string, secret:string, dir:string}> $canaries */
            $canaries = [];
            foreach ($protectedDirs as $dir) {
                if (!is_dir($dir) || !is_writable($dir)) {
                    continue;
                }
                $name = $random();
                $secret = $random();
                $base = rtrim($dir, '/') . '/exposure-' . $name;
                // .txt shows whether the folder is served statically; the .php one (secret only inside a comment, so
                // it prints nothing when executed) shows whether source would leak if the PHP handler were off.
                $files = [
                    [$base . '.txt', $secret],
                    [$base . '.php', "<?php\n// {$secret}\n"],
                ];
                foreach ($files as [$file, $content]) {
                    if (!self::plant($file, $content, $planted)) {
                        continue;
                    }
                    $url = self::urlFor($baseUrl, $documentRoot, $file);
                    if ($url !== null) {
                        $canaries[] = ['url' => $url, 'secret' => $secret, 'dir' => $dir];
                    }
                }
            }

            if ($canaries === []) {
                return self::outcome(self::UNKNOWN, 'nothing_to_plant');
            }

            $exposed = [];
            $inconclusive = false;
            foreach ($canaries as $canary) {
                $r = $fetch($canary['url']);
                if ($r['errno'] === 0 && str_contains($r['body'], $canary['secret'])) {
                    $exposed[] = basename($canary['dir']);
                } elseif (!self::isNotServed($r['errno'], $r['status'])) {
                    $inconclusive = true;
                }
            }

            if ($exposed !== []) {
                return ['result' => self::EXPOSED, 'reason' => 'served', 'exposed' => array_values(array_unique($exposed))];
            }

            // A host that rate-limits or challenges bursts can answer the control, then refuse everything else for
            // reasons that say nothing about the files. If the control no longer reads, do not trust the refusals.
            if (!$inconclusive && !self::controlReadable($fetch, $controlUrl, $controlSecret)) {
                return self::outcome(self::UNKNOWN, 'control_lost');
            }

            return $inconclusive
                ? self::outcome(self::UNKNOWN, 'request_failed')
                : self::outcome(self::SAFE, 'refused');
        } finally {
            foreach ($planted as $file) {
                @unlink($file);
            }
        }
    }

    /**
     * Same decision as run(), for an installation that already exists, using files that are always there instead of
     * planted ones: nothing is written, so it works when public/ or the private folders are read-only. A fixed file in
     * public/ is the control (it must be readable through the URL mapping, and again after the targets); each target
     * is a private file whose content is known, identified by a marker string that only that file contains.
     *
     * @param list<array{file:string, marker:string, dir:string}>        $targets private files that exist, with a marker found inside each
     * @param callable(string):array{errno:int, status:int, body:string} $fetch   performs one GET (no redirects)
     * @param (callable():float)|null                                  $clock
     *
     * @return array{result:string, reason:string, exposed:list<string>}
     */
    public static function runKnownFiles(string $documentRoot, string $controlFile, string $controlMarker, array $targets, string $baseUrl, callable $fetch, ?callable $clock = null, float $budgetSeconds = self::BUDGET_SECONDS, ?string $sapi = null): array
    {
        if (self::cannotRequestItself($sapi)) {
            return self::outcome(self::UNKNOWN, 'dev_server');
        }
        $fetch = self::withinBudget($fetch, $clock, $budgetSeconds);

        $controlUrl = self::urlFor($baseUrl, $documentRoot, $controlFile);
        if ($controlUrl === null) {
            return self::outcome(self::UNKNOWN, 'control_outside_docroot');
        }
        if (!self::controlReadable($fetch, $controlUrl, $controlMarker)) {
            return self::outcome(self::UNKNOWN, 'control_unreadable');
        }

        $exposed = [];
        $inconclusive = false;
        $tested = 0;
        foreach ($targets as $target) {
            $url = self::urlFor($baseUrl, $documentRoot, $target['file']);
            if ($url === null || !is_file($target['file'])) {
                continue;
            }
            $tested++;
            $r = $fetch($url);
            if ($r['errno'] === 0 && str_contains($r['body'], $target['marker'])) {
                $exposed[] = $target['dir'];
            } elseif (!self::isNotServed($r['errno'], $r['status'])) {
                $inconclusive = true;
            }
        }

        if ($exposed !== []) {
            return ['result' => self::EXPOSED, 'reason' => 'served', 'exposed' => array_values(array_unique($exposed))];
        }
        if ($tested === 0) {
            return self::outcome(self::UNKNOWN, 'nothing_to_test');
        }
        if ($inconclusive) {
            return self::outcome(self::UNKNOWN, 'request_failed');
        }
        if (!self::controlReadable($fetch, $controlUrl, $controlMarker)) {
            return self::outcome(self::UNKNOWN, 'control_lost');
        }

        return self::outcome(self::SAFE, 'refused');
    }

    /**
     * PHP's built-in development server handles one request at a time, so a request to itself can only hang until it
     * times out. Nothing real hosting runs is single-threaded like that.
     */
    private static function cannotRequestItself(?string $sapi): bool
    {
        return ($sapi ?? PHP_SAPI) === 'cli-server';
    }

    /**
     * Wraps $fetch so that once the overall budget is spent every further request answers with a transport error
     * instead of waiting; callers treat that as "could not check".
     *
     * @param callable(string):array{errno:int, status:int, body:string} $fetch
     * @param (callable():float)|null                                  $clock
     *
     * @return callable(string):array{errno:int, status:int, body:string}
     */
    private static function withinBudget(callable $fetch, ?callable $clock, float $budgetSeconds): callable
    {
        $clock ??= static fn (): float => microtime(true);
        $deadline = $clock() + $budgetSeconds;

        return static fn (string $url): array => $clock() > $deadline
            ? ['errno' => 28, 'status' => 0, 'body' => '']
            : $fetch($url);
    }

    /**
     * It performs a network request, so two calls with the same arguments may differ (that is the point of reading
     * the control a second time).
     *
     * @phpstan-impure
     *
     * @param callable(string):array{errno:int, status:int, body:string} $fetch
     */
    private static function controlReadable(callable $fetch, string $url, string $secret): bool
    {
        $r = $fetch($url);

        return $r['errno'] === 0 && $r['status'] === 200 && str_contains($r['body'], $secret);
    }

    /**
     * Is this answer evidence that the file was NOT served (and the secret absent)? 403/404/410 are explicit refusals;
     * a 200 or 3xx page without the secret (a soft-404, a redirect to the home or login page) did not serve the file
     * either. 429, 401, other 4xx, 5xx and transport errors say nothing about the files.
     */
    private static function isNotServed(int $errno, int $status): bool
    {
        if ($errno !== 0) {
            return false;
        }

        return in_array($status, [403, 404, 410], true) || ($status >= 200 && $status < 400);
    }

    /**
     * The document root of this request, or null when it cannot be determined. DOCUMENT_ROOT is used when set;
     * otherwise it is derived from SCRIPT_FILENAME minus SCRIPT_NAME when they agree (some hosts leave DOCUMENT_ROOT
     * empty). realpath('') would silently return the current directory, so an empty value is never passed on.
     *
     * @param array<string,mixed> $server $_SERVER
     */
    public static function documentRoot(array $server): ?string
    {
        $candidates = [trim((string) ($server['DOCUMENT_ROOT'] ?? ''))];

        $filename = (string) ($server['SCRIPT_FILENAME'] ?? '');
        $name = (string) ($server['SCRIPT_NAME'] ?? '');
        if ($filename !== '' && $name !== '' && str_ends_with($filename, $name)) {
            $candidates[] = substr($filename, 0, strlen($filename) - strlen($name));
        }

        foreach ($candidates as $candidate) {
            if ($candidate === '') {
                continue;
            }
            $real = realpath($candidate);
            if ($real !== false && is_dir($real)) {
                return $real;
            }
        }

        return null;
    }

    /**
     * Where app/ sits relative to the document root. An undeterminable document root counts as "inside" with
     * documentRoot = null: the safe reading of an unknown layout is the cautious one, and it must lead to
     * "could not check", never to "safe by layout".
     *
     * @param array<string,mixed> $server $_SERVER
     *
     * @return array{documentRoot:?string, inside:bool}
     */
    public static function layout(string $appDir, array $server): array
    {
        $documentRoot = self::documentRoot($server);

        return [
            'documentRoot' => $documentRoot,
            'inside' => $documentRoot === null || InstallerPreflight::isInside($appDir, $documentRoot),
        ];
    }

    /**
     * Base URL of the host that served THIS request, or null when it cannot be trusted. The Host header is
     * attacker-controlled before install (these endpoints have no login), so only plain hostnames are accepted:
     * no credentials, no IP literals and no `localhost` unless $allowLocal (development).
     *
     * @param array<string,mixed> $server $_SERVER
     * @param bool|null           $https  the app's own HTTPS detection (proxy headers included); null = look at HTTPS only
     */
    public static function baseUrlFromServer(array $server, bool $allowLocal, ?bool $https = null): ?string
    {
        $host = strtolower(trim((string) ($server['HTTP_HOST'] ?? '')));
        if (!self::isAcceptableHost($host, $allowLocal)) {
            return null;
        }

        $https ??= !empty($server['HTTPS']) && strtolower((string) $server['HTTPS']) !== 'off';

        return ($https ? 'https://' : 'http://') . $host;
    }

    public static function isAcceptableHost(string $host, bool $allowLocal): bool
    {
        if ($host === '' || strlen($host) > 260) {
            return false;
        }
        if (preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*(:[0-9]{1,5})?$/', $host) !== 1) {
            return false; // credentials (@), brackets (IPv6), spaces, slashes and anything else fall out here
        }

        $name = explode(':', $host)[0];
        if (preg_match('/^[0-9.]+$/', $name) === 1) {
            return $allowLocal; // IPv4 literal
        }

        return $name !== 'localhost' || $allowLocal;
    }

    /**
     * Allows at most $max attempts per rolling minute; $attempts is the caller's per-session list of timestamps.
     *
     * @param list<int> $attempts
     *
     * @return array{allowed:bool, attempts:list<int>}
     */
    public static function throttle(array $attempts, int $now, int $max = 6): array
    {
        $recent = array_values(array_filter($attempts, static fn (int $t): bool => $t > $now - 60));
        if (count($recent) >= $max) {
            return ['allowed' => false, 'attempts' => $recent];
        }
        $recent[] = $now;

        return ['allowed' => true, 'attempts' => $recent];
    }

    /**
     * Real transport: GET, no redirects, 5 s, body capped at 64 KB. The body is only ever compared to a token.
     *
     * @return array{errno:int, status:int, body:string, location?:string}
     */
    public static function curlFetch(string $url): array
    {
        foreach (['curl_init', 'curl_setopt_array', 'curl_exec', 'curl_errno', 'curl_getinfo', 'curl_close'] as $fn) {
            if (!function_exists($fn)) {
                return ['errno' => 1, 'status' => 0, 'body' => ''];
            }
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return ['errno' => 7, 'status' => 0, 'body' => ''];
        }

        $body = '';
        $location = '';
        curl_setopt_array($ch, [
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$location): int {
                if (stripos($line, 'location:') === 0) {
                    $location = trim(substr($line, 9));
                }

                return strlen($line);
            },
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS,
            CURLOPT_CONNECTTIMEOUT => self::TIMEOUT_SECONDS,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'MarbleSend-installer-selftest',
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > self::MAX_BODY_BYTES) {
                    $body .= substr($chunk, 0, max(0, self::MAX_BODY_BYTES - strlen($body)));

                    return 0; // abort: enough to look for a token
                }
                $body .= $chunk;

                return strlen($chunk);
            },
        ]);
        curl_exec($ch);
        $errno = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($errno === 23 && $status > 0) {
            $errno = 0; // our own abort after the cap
        }

        return ['errno' => $errno, 'status' => $status, 'body' => $body, 'location' => $location];
    }

    /**
     * A site that answers its plain-http address with a redirect to the same host over https cannot be tested at the
     * http address (a redirect is never followed, so the control file would look unreadable). When the control URL is
     * redirected to https on the same host, the https base URL is returned; anything else leaves $baseUrl unchanged.
     *
     * @param callable(string):array{errno:int, status:int, body:string, location?:string} $fetch
     */
    public static function preferHttpsIfRedirected(string $baseUrl, string $controlUrl, callable $fetch): string
    {
        if (!str_starts_with($baseUrl, 'http://')) {
            return $baseUrl;
        }

        $r = $fetch($controlUrl);
        $location = (string) ($r['location'] ?? '');
        $host = (string) parse_url($baseUrl, PHP_URL_HOST);
        if ($r['errno'] === 0 && in_array($r['status'], [301, 302, 307, 308], true)
            && strtolower((string) parse_url($location, PHP_URL_SCHEME)) === 'https'
            && strtolower((string) parse_url($location, PHP_URL_HOST)) === strtolower($host)) {
            $port = parse_url($location, PHP_URL_PORT);

            return 'https://' . $host . ($port !== null ? ':' . $port : '');
        }

        return $baseUrl;
    }

    /**
     * URL of $file derived from where it sits under the document root, or null if it is not under it.
     */
    public static function urlFor(string $baseUrl, string $documentRoot, string $file): ?string
    {
        $root = realpath($documentRoot);
        $real = realpath(dirname($file));
        if ($root === false || $real === false) {
            return null;
        }

        $dir = rtrim($real, '/');
        $rootNorm = rtrim($root, '/');
        if ($dir !== $rootNorm && !str_starts_with($dir . '/', $rootNorm . '/')) {
            return null;
        }

        $relative = ltrim(substr($dir, strlen($rootNorm)) . '/' . basename($file), '/');
        $encoded = implode('/', array_map('rawurlencode', explode('/', $relative)));

        return rtrim($baseUrl, '/') . '/' . $encoded;
    }

    /**
     * @param list<string> $planted collects every file written so the caller can delete it
     */
    private static function plant(string $file, string $content, array &$planted): bool
    {
        if (@file_put_contents($file, $content) === false) {
            return false;
        }
        $planted[] = $file;

        return true;
    }

    /**
     * Removes canaries a crashed earlier run left behind.
     *
     * @param list<string> $dirs
     */
    private static function sweepStale(array $dirs): void
    {
        foreach ($dirs as $dir) {
            foreach (glob(rtrim($dir, '/') . '/exposure-*') ?: [] as $file) {
                if (is_file($file) && filemtime($file) < time() - self::STALE_AFTER_SECONDS) {
                    @unlink($file);
                }
            }
        }
    }

    /**
     * @return array{result:string, reason:string, exposed:list<string>}
     */
    private static function outcome(string $result, string $reason): array
    {
        return ['result' => $result, 'reason' => $reason, 'exposed' => []];
    }
}
