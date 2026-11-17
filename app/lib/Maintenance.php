<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * The "this site is being updated" switch: a small JSON file, storage/maintenance.json.
 *
 * While it exists, app/bootstrap.php answers every web request with 503 and lets the worker do nothing, before any
 * other application code is loaded. That check is written out inline at the top of bootstrap.php, not read from this
 * class, because bootstrap.php and this file are replaced during an update and a request arriving between two
 * renames must never pair one version's guard with another version's class. This class is for turning the switch on
 * and off and for the tests, which also check that it and the inline guard decide the same way.
 *
 * The file is never removed by timeout: a half-applied update must not quietly go back to serving pages. A file that
 * cannot be read or parsed counts as "on". Only the update endpoints let a request through, and only with the bypass
 * token, of which the file keeps just the hash.
 */
final class Maintenance
{
    public const FORMAT = 1;
    public const FILE_NAME = 'maintenance.json';
    public const BYPASS_HEADER = 'X-Maintenance-Bypass';

    /** Seconds after which a switch that is still on is reported as a cut-off update (the inline guard repeats this number). */
    public const STALE_AFTER = 3600;

    /** Paths (anywhere in the URL path) that may be reached with the bypass token. */
    public const BYPASS_PATTERN = '#/api/update(/|$)#';

    public static function file(string $storageDir): string
    {
        return rtrim($storageDir, '/') . '/' . self::FILE_NAME;
    }

    public static function newToken(): string
    {
        return bin2hex(random_bytes(24));
    }

    public static function enable(string $file, string $reason, string $token): bool
    {
        $json = json_encode([
            'format' => self::FORMAT,
            'since' => time(),
            'reason' => $reason,
            'token_sha256' => hash('sha256', $token),
        ], JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return false;
        }
        $tmp = $file . '.tmp';

        return @file_put_contents($tmp, $json, LOCK_EX) !== false && @rename($tmp, $file);
    }

    public static function disable(string $file): bool
    {
        return !is_file($file) || @unlink($file);
    }

    /**
     * @return array{state:'off'|'on'|'corrupt', flag:?array<string,mixed>}
     */
    public static function read(string $file): array
    {
        if (!is_file($file)) {
            return ['state' => 'off', 'flag' => null];
        }
        $raw = @file_get_contents($file);
        $flag = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($flag) || !is_string($flag['token_sha256'] ?? null) || ($flag['format'] ?? null) !== self::FORMAT) {
            return ['state' => 'corrupt', 'flag' => null];
        }

        return ['state' => 'on', 'flag' => $flag];
    }

    /**
     * Whether the switch has been on for so long that an update must have been cut off. Mirrors the inline guard in
     * app/bootstrap.php: the age is the recorded start, or the file's timestamp when the content cannot be read.
     */
    public static function isStale(string $file, int $now): bool
    {
        if (!is_file($file)) {
            return false;
        }
        $state = self::read($file);
        $since = $state['flag'] !== null && is_int($state['flag']['since'] ?? null) ? $state['flag']['since'] : (int) @filemtime($file);

        return $since > 0 && $now - $since > self::STALE_AFTER;
    }

    /**
     * Whether a request is turned away. Mirrors the inline guard in app/bootstrap.php.
     *
     * @param string|null $token the bypass token the request presented, if any
     * @param string      $path  URL path of a web request
     * @param bool        $cli   true for worker.php and other command-line runs, which are never let through
     */
    public static function blocks(string $file, ?string $token, string $path, bool $cli): bool
    {
        $state = self::read($file);
        if ($state['state'] === 'off') {
            return false;
        }
        if ($cli || $state['flag'] === null || $token === null || $token === '') {
            return true;
        }

        return !(preg_match(self::BYPASS_PATTERN, $path) === 1 && hash_equals((string) $state['flag']['token_sha256'], hash('sha256', $token)));
    }
}
