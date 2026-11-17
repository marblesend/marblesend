<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Db;
use App\Lib\DemoMode;
use App\Lib\InstallerWizard;
use App\Lib\Json;
use App\Lib\ProHooks;
use App\Lib\RateLimiter;

/**
 * "Forgot password" for the single admin account: an emailed, one-time link to choose a new password.
 *
 * Design, in the order the risks were weighed:
 *  - The only trust anchor is the admin's mailbox. Whoever reads it can choose a new password, but two-factor
 *    authentication is NOT touched (admin_totp stays), so the second factor is still asked at the next sign-in.
 *  - The token is 256 random bits, stored only as its SHA-256 (cm_settings['admin_reset']), single use, valid for 60
 *    minutes, tied to the account's session_version (a password change by any other route, including
 *    tools/reset-admin.php, voids it) and capped at 5 wrong guesses. Only one is pending at a time.
 *  - The link is built from APP_URL, never from the Host header of the request, so a forged Host cannot point the
 *    emailed link at another site. Without a usable https APP_URL (outside local development) nothing is sent.
 *  - The request screen answers the same for a right and a wrong address, so it cannot be used to learn the admin
 *    email. It is rate limited per address of the visitor, globally, and to one mail per 10 minutes.
 *  - Opening the link only previews it; only the POST consumes it, so a mail scanner that fetches the link cannot burn it.
 *  - After a reset every session ends (session_version + 1), the login lockouts are cleared, and the admin gets a
 *    "password changed" notice. The visitor is not signed in by the reset.
 *
 * No exit() in here: the controller does the redirects, tests call the methods directly.
 */
final class PasswordResetService
{
    public const KEY = 'admin_reset';
    public const TTL_SEC = 3600;
    public const MAX_TRIES = 5;
    public const MAIL_TIMEOUT_SEC = 15;

    private const IP_LIMIT = 5;
    private const IP_WINDOW_SEC = 900;
    private const GLOBAL_LIMIT = 20;
    private const GLOBAL_WINDOW_SEC = 3600;
    private const SEND_GAP_SEC = 600;
    private const SEND_STATE_KEY = 'pwr_send';

    /**
     * Asks for a reset link. What happened is returned for tests and logs; the screen shows one message for every
     * outcome except 'throttled'.
     *
     * @return array{status: 'demo'|'throttled'|'ignored'|'recently_sent'|'not_configured'|'mail_failed'|'sent'}
     */
    public static function request(string $email, string $ip): array
    {
        if (DemoMode::enabled()) {
            return ['status' => 'demo'];
        }

        // These keys start with pwr_, not lt_: a successful sign-in (or tools/reset-admin.php) clears the lt_ buckets and
        // must not clear the limits of this public form.
        $ipOk = RateLimiter::hit('pwr_ip_' . substr(hash('sha256', $ip), 0, 32), self::IP_LIMIT, self::IP_WINDOW_SEC);
        $globalOk = RateLimiter::hit('pwr_global', self::GLOBAL_LIMIT, self::GLOBAL_WINDOW_SEC);
        if (!$ipOk || !$globalOk) {
            return ['status' => 'throttled'];
        }

        $adminEmail = AdminAlertService::adminEmail();
        $given = strtolower(trim($email));
        if ($adminEmail === null || $given === '' || !hash_equals(strtolower($adminEmail), $given)) {
            return ['status' => 'ignored'];
        }

        $sent = RateLimiter::getState(self::SEND_STATE_KEY);
        if (isset($sent['at']) && time() - (int) $sent['at'] < self::SEND_GAP_SEC) {
            return ['status' => 'recently_sent'];
        }

        $profileId = AdminAlertService::defaultProfileId();
        $base = self::baseUrl();
        if ($profileId === null || $base === null) {
            error_log('[PasswordReset] reset mail not sent: no SMTP profile or no usable https APP_URL');

            return ['status' => 'not_configured'];
        }

        $token = bin2hex(random_bytes(32));
        self::store([
            'hash' => hash('sha256', $token),
            'exp' => time() + self::TTL_SEC,
            'sv' => self::sessionVersion(),
            'tries' => 0,
        ]);

        $rendered = TransactionalEmailTheme::renderPasswordReset([
            'url' => $base . '/login/reset?token=' . $token,
            'minutes' => (string) intdiv(self::TTL_SEC, 60),
        ]);
        $result = MailerFactory::testSendCustom($profileId, $adminEmail, $rendered['subject'], $rendered['html'], self::MAIL_TIMEOUT_SEC);
        if (!$result['success']) {
            self::forget();
            error_log('[PasswordReset] reset mail failed: ' . $result['smtp_error']);

            return ['status' => 'mail_failed'];
        }

        RateLimiter::putState(self::SEND_STATE_KEY, ['at' => time()], self::SEND_GAP_SEC);

        return ['status' => 'sent'];
    }

    /**
     * Whether $token opens a reset right now. Does not use it up.
     *
     * @return array{ok: bool}
     */
    public static function preview(string $token): array
    {
        return ['ok' => self::check($token)];
    }

    /**
     * Sets the new password.
     *
     * @return array{ok: bool, error?: 'invalid'|'mismatch'|'too_short'|'failed'}
     */
    public static function consume(string $token, string $newPassword, string $confirmation): array
    {
        if (!self::check($token)) {
            return ['ok' => false, 'error' => 'invalid'];
        }
        if ($newPassword !== $confirmation) {
            return ['ok' => false, 'error' => 'mismatch'];
        }
        if (mb_strlen($newPassword) < InstallerWizard::MIN_PASSWORD_LENGTH) {
            return ['ok' => false, 'error' => 'too_short'];
        }

        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            // The delete is the lock: of two requests carrying the same token only one removes the row.
            $deleted = $pdo->prepare('DELETE FROM cm_settings WHERE `key` = :key');
            $deleted->execute(['key' => self::KEY]);
            if ($deleted->rowCount() !== 1) {
                $pdo->rollBack();

                return ['ok' => false, 'error' => 'invalid'];
            }

            $stmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'admin_user' FOR UPDATE");
            $stmt->execute();
            $raw = $stmt->fetchColumn();
            $admin = is_string($raw) ? Json::decode($raw) : null;
            if (!is_array($admin) || !isset($admin['email'])) {
                $pdo->rollBack();

                return ['ok' => false, 'error' => 'failed'];
            }

            // Read-modify-write: any other key of the account stays (the admin_totp row is a separate setting and is not touched).
            $admin['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
            $admin['session_version'] = (int) ($admin['session_version'] ?? 0) + 1;
            $pdo->prepare("UPDATE cm_settings SET `value` = :value WHERE `key` = 'admin_user'")->execute(['value' => Json::encode($admin)]);
            $pdo->exec("DELETE FROM cm_rate_limits WHERE rl_key LIKE 'lt\\_%'");
            // Recovery means the account may have been taken over: a passkey planted before the reset must not survive it.
            ProHooks::revokePasskeys();
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[PasswordReset] could not change the password: ' . $e->getMessage());

            return ['ok' => false, 'error' => 'failed'];
        }

        self::notifyChanged((string) $admin['email']);

        return ['ok' => true];
    }

    /** True when a reset is pending. For screens that say so, and for tests. */
    public static function hasPending(): bool
    {
        return self::read() !== null;
    }

    /**
     * @return array{hash: string, exp: int, sv: int, tries: int}|null
     */
    private static function read(): ?array
    {
        $stmt = Db::pdo()->prepare('SELECT `value` FROM cm_settings WHERE `key` = :key');
        $stmt->execute(['key' => self::KEY]);
        $raw = $stmt->fetchColumn();
        if (!is_string($raw)) {
            return null;
        }
        try {
            $decoded = Json::decode($raw);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($decoded) || !is_string($decoded['hash'] ?? null) || !is_int($decoded['exp'] ?? null)) {
            return null;
        }

        return [
            'hash' => $decoded['hash'],
            'exp' => $decoded['exp'],
            'sv' => (int) ($decoded['sv'] ?? 0),
            'tries' => (int) ($decoded['tries'] ?? 0),
        ];
    }

    /**
     * @param array{hash: string, exp: int, sv: int, tries: int} $record
     */
    private static function store(array $record): void
    {
        Db::pdo()->prepare(
            'INSERT INTO cm_settings (`key`, `value`) VALUES (:key, :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
        )->execute(['key' => self::KEY, 'value' => Json::encode($record)]);
    }

    private static function forget(): void
    {
        Db::pdo()->prepare('DELETE FROM cm_settings WHERE `key` = :key')->execute(['key' => self::KEY]);
    }

    /**
     * Whether the token matches the pending reset and it may still be used. A wrong token counts against the cap.
     */
    private static function check(string $token): bool
    {
        if (preg_match('/^[0-9a-f]{64}$/', $token) !== 1) {
            return false;
        }
        $record = self::read();
        if ($record === null) {
            return false;
        }
        if ($record['exp'] < time() || $record['tries'] >= self::MAX_TRIES || $record['sv'] !== self::sessionVersion()) {
            return false;
        }
        if (!hash_equals($record['hash'], hash('sha256', $token))) {
            $record['tries']++;
            self::store($record);

            return false;
        }

        return true;
    }

    private static function sessionVersion(): int
    {
        $raw = Db::pdo()->query("SELECT `value` FROM cm_settings WHERE `key` = 'admin_user'")->fetchColumn();
        if (!is_string($raw)) {
            return 0;
        }
        try {
            $admin = Json::decode($raw);
        } catch (\JsonException) {
            return 0;
        }

        return is_array($admin) ? (int) ($admin['session_version'] ?? 0) : 0;
    }

    /**
     * The address the emailed link starts with: APP_URL (what the installer recorded), https unless this is local
     * development. Null when it is missing or unusable.
     */
    private static function baseUrl(): ?string
    {
        return \App\Lib\AppOrigin::baseUrl();
    }

    /**
     * Tells the admin that the password was changed (best effort: the change stands whether or not the mail goes).
     */
    private static function notifyChanged(string $adminEmail): void
    {
        try {
            $profileId = AdminAlertService::defaultProfileId();
            if ($profileId === null || filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) {
                return;
            }
            $rendered = TransactionalEmailTheme::renderPasswordChanged([
                'at' => gmdate('Y-m-d H:i:s'),
            ]);
            MailerFactory::testSendCustom($profileId, $adminEmail, $rendered['subject'], $rendered['html'], self::MAIL_TIMEOUT_SEC);
        } catch (\Throwable $e) {
            error_log('[PasswordReset] change notice not sent: ' . $e->getMessage());
        }
    }
}
