<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * "Has the installer run?" for the front controller. Deliberately the same test the installer's own guard uses
 * (a config with a non-empty DB_HOST): a developer's pre-seeded config with a blank DB_HOST (installerIsDevBypass())
 * is still "not installed", so the two never disagree.
 *
 * Previously a fresh upload answered `/` with a normal login page, and a buyer who had not yet run the installer
 * had no hint that one existed.
 */
final class InstallState
{
    /**
     * @param array<string,mixed>|null $config parsed app/config/config.php (Config::all(): empty when it does not exist)
     */
    public static function isConfigured(?array $config): bool
    {
        return $config !== null && trim((string) ($config['DB_HOST'] ?? '')) !== '';
    }

    /**
     * What to answer while the app is not installed: GET/HEAD are sent to the installer (the `?setup=1` in the URL
     * is required — without it the installer answers "Not found."), everything else gets 503 because there is no
     * database to act on.
     *
     * @return array{status:int, location:?string}
     */
    public static function notInstalledResponse(string $method, string $installerUrl): array
    {
        if (in_array(strtoupper($method), ['GET', 'HEAD'], true)) {
            return ['status' => 302, 'location' => $installerUrl];
        }

        return ['status' => 503, 'location' => null];
    }
}
