<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * The cron line a buyer has to add in the hosting panel. Shared hosts disagree on where the PHP command-line binary
 * lives, and the web server's own binary is usually NOT the one cron needs (php-fpm,
 * lsphp, php-cgi). The candidates below are derived from where this PHP loaded its php.ini and from the usual
 * locations, and only an existing, executable file is ever suggested; when nothing is found the line says plain `php`
 * and the page tells the buyer to ask their host for the path.
 */
final class InstallerCron
{
    /**
     * Candidate command-line binaries, best first.
     *
     * @param string      $phpBinary  PHP_BINARY
     * @param string|null $iniPath    php_ini_loaded_file() or null
     * @param string      $version    PHP_VERSION, used to build versioned paths
     *
     * @return list<string>
     */
    public static function candidates(string $phpBinary, ?string $iniPath, string $version): array
    {
        $list = [];

        // The running binary, when it already is a command-line one.
        if ($phpBinary !== '' && !preg_match('/(fpm|cgi|litespeed|lsphp|apache|httpd)/i', basename($phpBinary))) {
            $list[] = $phpBinary;
        }

        if ($iniPath !== null && $iniPath !== '') {
            // /opt/alt/php83/etc/php.ini -> /opt/alt/php83/usr/bin/php  (CloudLinux alt-php, e.g. Hostinger)
            if (preg_match('#^(/opt/alt/php[0-9]+)/etc/#', $iniPath, $m)) {
                $list[] = $m[1] . '/usr/bin/php';
            }
            // /opt/cpanel/ea-php83/root/etc/php.ini -> /opt/cpanel/ea-php83/root/usr/bin/php
            if (preg_match('#^(/opt/cpanel/ea-php[0-9]+/root)/etc/#', $iniPath, $m)) {
                $list[] = $m[1] . '/usr/bin/php';
            }
        }

        $short = implode('', array_slice(explode('.', $version), 0, 2));
        $list[] = '/opt/alt/php' . $short . '/usr/bin/php';
        $list[] = '/opt/cpanel/ea-php' . $short . '/root/usr/bin/php';
        $list[] = '/usr/local/bin/php';
        $list[] = '/usr/bin/php';

        return array_values(array_unique($list));
    }

    /**
     * First candidate that exists and can be executed, or null. $isUsable is replaced in tests.
     *
     * @param list<string>                   $candidates
     * @param (callable(string):bool)|null   $isUsable
     */
    public static function detect(array $candidates, ?callable $isUsable = null): ?string
    {
        $isUsable ??= static fn (string $path): bool => @is_file($path) && @is_executable($path);

        foreach ($candidates as $path) {
            if ($isUsable($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * The first candidate derived from where this PHP loaded its php.ini (a vendor path such as /opt/alt/phpNN or
     * /opt/cpanel/ea-phpNN), used when none can be verified: under open_basedir is_file() is blocked even for the
     * correct path, so "could not verify" must not throw a derived path away in favour of a bare `php`.
     *
     * @param list<string> $candidates
     */
    public static function bestGuess(array $candidates): ?string
    {
        foreach ($candidates as $path) {
            if (preg_match('#^/opt/(alt|cpanel)/#', $path) === 1) {
                return $path;
            }
        }

        return null;
    }

    /**
     * @param string|null $verifiedPhp an existing, executable binary
     * @param string|null $guess       an unverified but likely path; shown with the "confirm with your host" note
     *
     * @return array{line:string, detected:bool, php:string}
     */
    public static function line(string $root, ?string $verifiedPhp, ?string $guess = null): array
    {
        $php = $verifiedPhp ?? $guess ?? 'php';
        $worker = rtrim($root, '/') . '/worker.php';

        return [
            'line' => '* * * * * ' . self::quote($php) . ' ' . self::quote($worker) . ' >/dev/null 2>&1',
            'detected' => $verifiedPhp !== null,
            'php' => $php,
        ];
    }

    /**
     * URL for hosts without cron access (an external web-cron service opens it every minute).
     */
    public static function fallbackUrl(string $appUrl, string $token): string
    {
        return rtrim($appUrl, '/') . '/cron.php?token=' . rawurlencode($token);
    }

    private static function quote(string $value): string
    {
        return preg_match('#^[A-Za-z0-9_./-]+$#', $value) === 1 ? $value : "'" . str_replace("'", "'\\''", $value) . "'";
    }
}
