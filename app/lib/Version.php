<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Installed application version, read from app/version.php (written by
 * tools/release.py). Comparison is SemVer-only: a leading "v" is ignored and
 * anything that is not MAJOR.MINOR.PATCH is treated as invalid rather than
 * guessed at.
 */
final class Version
{
    private const FALLBACK = '0.0.0';

    public static function current(): string
    {
        $data = self::load();

        return $data['version'];
    }

    /**
     * False when app/version.php is missing or corrupt (current() then reports the 0.0.0 fallback). Update
     * notifications must treat that as "unknown": against 0.0.0 EVERY published release looks newer.
     */
    public static function isKnown(): bool
    {
        return self::current() !== self::FALLBACK;
    }

    public static function releasedAt(): string
    {
        return self::load()['released'];
    }

    /**
     * @return int -1, 0 or 1 like version_compare(); null-safe: an invalid
     *             side sorts below any valid one so a garbage remote value
     *             can never look like "an update is available".
     */
    public static function compare(string $a, string $b): int
    {
        $va = self::normalize($a);
        $vb = self::normalize($b);
        if ($va === null && $vb === null) {
            return 0;
        }
        if ($va === null) {
            return -1;
        }
        if ($vb === null) {
            return 1;
        }

        return version_compare($va, $vb);
    }

    public static function isNewer(string $candidate, string $installed): bool
    {
        return self::normalize($candidate) !== null && self::compare($candidate, $installed) > 0;
    }

    /** Returns MAJOR.MINOR.PATCH without a leading "v", or null when not valid SemVer. */
    public static function normalize(string $version): ?string
    {
        $version = ltrim(trim($version), 'vV');

        return preg_match('/^\d+\.\d+\.\d+$/', $version) === 1 ? $version : null;
    }

    /**
     * @return array{version:string,released:string}
     */
    private static function load(): array
    {
        $file = __DIR__ . '/../version.php';
        $data = is_file($file) ? require $file : [];
        $version = is_array($data) && is_string($data['version'] ?? null) ? self::normalize($data['version']) : null;
        $released = is_array($data) && is_string($data['released'] ?? null) ? $data['released'] : '';

        return ['version' => $version ?? self::FALLBACK, 'released' => $released];
    }
}
