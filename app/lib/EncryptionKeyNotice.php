<?php

declare(strict_types=1);

namespace App\Lib;

use PDO;

/**
 * The one-time "save your encryption key" page after an installation that never showed the key (a hosting panel's
 * one-click installer runs `php migrate.php --install`, which has no key screen). While the setting is set, every admin
 * page sends the admin to that page; confirming it deletes the setting, and the page then answers with the dashboard,
 * so the key is not shown again from the browser.
 */
final class EncryptionKeyNotice
{
    public const SETTING = 'encryption_key_notice';
    public const PATH = '/settings/encryption-key';

    public static function pending(PDO $pdo): bool
    {
        $stmt = $pdo->prepare('SELECT `value` FROM cm_settings WHERE `key` = :key');
        $stmt->execute(['key' => self::SETTING]);
        $value = $stmt->fetchColumn();

        return is_string($value) && json_decode($value, true) === true;
    }

    public static function clear(PDO $pdo): void
    {
        $pdo->prepare('DELETE FROM cm_settings WHERE `key` = :key')->execute(['key' => self::SETTING]);
    }

    /** Whether a signed-in request for $path should be sent to the notice page while it is pending: pages only. */
    public static function redirectsFrom(string $method, string $path): bool
    {
        return strtoupper($method) === 'GET'
            && !str_starts_with($path, '/api/')
            && $path !== self::PATH
            && !str_starts_with($path, self::PATH . '/');
    }
}
