<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Db;
use App\Lib\Json;
use App\Lib\RateLimiter;

/**
 * Security alerts to the single admin. Deliberately split in two so that nothing here can slow down or be
 * amplified through the public, unauthenticated login POST:
 *  - markLockout() runs inside the login request and only writes one small marker row (never sends mail, never throws);
 *  - sendPending() runs in the worker's housekeeping (cron, ~1/min) and sends at most ONE alert per hour through the
 *    default SMTP profile (or the MarbleSend SES relay), NOT through cm_email_queue (that table is per-contact and
 *    contact_id is NOT NULL — an admin alert must never enter the contact/campaign state machine).
 */
final class AdminAlertService
{
    private const PENDING_KEY = 'admin_alert_pending';
    private const LAST_SENT_KEY = 'alert_lockout_last';
    private const MIN_INTERVAL_SEC = 3600;
    private const MAX_ATTEMPTS = 3;

    /**
     * Called on the transition into a login lockout. $scope is 'ip' | 'pair' | 'account'.
     */
    public static function markLockout(string $scope, string $ip, int $lockedForSec): void
    {
        try {
            Db::pdo()->prepare(
                'INSERT IGNORE INTO cm_settings (`key`, `value`) VALUES (:key, :value)',
            )->execute([
                'key' => self::PENDING_KEY,
                'value' => Json::encode([
                    'kind' => 'lockout',
                    'scope' => $scope,
                    'at' => gmdate('Y-m-d H:i:s'),
                    'ip' => self::maskIp($ip),
                    'minutes' => max(1, intdiv($lockedForSec, 60)),
                    'attempts' => 0,
                ]),
            ]);
        } catch (\Throwable $e) {
            error_log('[AdminAlert] could not record lockout marker: ' . $e->getMessage());
        }
    }

    /**
     * Sends the pending alert, if any. Returns true only when an email was actually sent.
     */
    public static function sendPending(): bool
    {
        $pending = self::readPending();
        if ($pending === null) {
            return false;
        }

        // At most one alert per hour: a brute-force run must not turn into a mail flood.
        $last = RateLimiter::getState(self::LAST_SENT_KEY);
        if ($last !== []) {
            self::clearPending();

            return false;
        }

        $to = self::adminEmail();
        $profileId = self::defaultProfileId();
        if ($to === null || $profileId === null) {
            error_log('[AdminAlert] lockout alert dropped: no admin email or no SMTP profile configured');
            self::clearPending();

            return false;
        }

        $rendered = TransactionalEmailTheme::renderLockoutAlert($pending);

        try {
            $result = \App\Services\MailerFactory::testSendCustom($profileId, $to, $rendered['subject'], $rendered['html']);
        } catch (\Throwable $e) {
            $result = ['success' => false, 'smtp_error' => $e->getMessage()];
        }

        if ($result['success']) {
            RateLimiter::putState(self::LAST_SENT_KEY, ['at' => time()], self::MIN_INTERVAL_SEC);
            self::clearPending();

            return true;
        }

        $attempts = (int) $pending['attempts'] + 1;
        error_log('[AdminAlert] lockout alert send failed (attempt ' . $attempts . '): ' . $result['smtp_error']);

        if ($attempts >= self::MAX_ATTEMPTS) {
            self::clearPending();
        } else {
            $pending['attempts'] = $attempts;
            Db::pdo()->prepare('UPDATE cm_settings SET `value` = :value WHERE `key` = :key')
                ->execute(['key' => self::PENDING_KEY, 'value' => Json::encode($pending)]);
        }

        return false;
    }

    /**
     * IPv4 -> a.b.c.x ; IPv6 -> first 3 groups + '::'. Enough for the admin to recognise an address without
     * storing/mailing a full visitor IP.
     */
    public static function maskIp(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $parts = explode('.', $ip);
            $parts[3] = 'x';

            return implode('.', $parts);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            $packed = inet_pton($ip);
            if ($packed !== false) {
                $groups = str_split(bin2hex(substr($packed, 0, 6)), 4);

                return implode(':', $groups) . '::';
            }
        }

        return 'unknown';
    }

    /**
     * @return array{kind: string, scope: string, at: string, ip: string, minutes: int, attempts: int}|null
     */
    private static function readPending(): ?array
    {
        $stmt = Db::pdo()->prepare('SELECT `value` FROM cm_settings WHERE `key` = :key');
        $stmt->execute(['key' => self::PENDING_KEY]);
        $raw = $stmt->fetchColumn();
        if (!is_string($raw) || $raw === '') {
            return null;
        }

        try {
            $decoded = Json::decode($raw);
        } catch (\JsonException) {
            self::clearPending();

            return null;
        }

        if (!is_array($decoded) || !isset($decoded['at'], $decoded['ip'], $decoded['minutes'])) {
            self::clearPending();

            return null;
        }

        return [
            'kind' => (string) ($decoded['kind'] ?? 'lockout'),
            'scope' => (string) ($decoded['scope'] ?? ''),
            'at' => (string) $decoded['at'],
            'ip' => (string) $decoded['ip'],
            'minutes' => (int) $decoded['minutes'],
            'attempts' => (int) ($decoded['attempts'] ?? 0),
        ];
    }

    private static function clearPending(): void
    {
        Db::pdo()->prepare('DELETE FROM cm_settings WHERE `key` = :key')->execute(['key' => self::PENDING_KEY]);
    }

    public static function adminEmail(): ?string
    {
        $raw = Db::pdo()->query("SELECT `value` FROM cm_settings WHERE `key` = 'admin_user'")->fetchColumn();
        if (!is_string($raw)) {
            return null;
        }

        try {
            $admin = Json::decode($raw);
        } catch (\JsonException) {
            return null;
        }

        $email = is_array($admin) ? (string) ($admin['email'] ?? '') : '';

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : null;
    }

    public static function defaultProfileId(): ?int
    {
        $id = Db::pdo()->query('SELECT id FROM cm_smtp_profiles ORDER BY is_default DESC, id ASC LIMIT 1')->fetchColumn();

        return $id === false ? null : (int) $id;
    }
}
