<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Db;
use App\Lib\Json;

/**
 * Post-purchase feedback for the metered add-ons (SES relay credits / domain slots, AI credits).
 *
 * The checkout itself happens on the vendor-hosted checkout page, so MarbleSend only learns about a
 * finished payment by polling. This class keeps one small `cm_settings` record per checkout so that
 *  - the Settings page can resume polling after a reload / a closed tab (pending());
 *  - the credited purchase is summarised once (finalize()) for the in-app confirmation modal;
 *  - a "credits added" confirmation email is queued exactly once and sent from worker housekeeping
 *    (sendPending()), never inside the polling request — same split as AdminAlertService.
 *
 * Idempotency comes from the caller: finalize() only creates a summary when the add-on ledger row
 * (UNIQUE addon_type + idempotency_key) was genuinely inserted, so two tabs polling the same
 * checkout can never queue two emails. The email is a confirmation of what was credited, not an
 * invoice: the payment provider sends the actual receipt with price and tax.
 */
final class AddonPurchaseNotifier
{
    private const KEY_PREFIX = 'apc_';
    private const RESUME_WINDOW_SEC = 7200;
    private const RETAIN_SEC = 86400;
    private const MAX_EMAIL_ATTEMPTS = 5;
    private const RETRY_AFTER_SEC = 300;

    public static function remember(string $type, string $ref, string $pack): void
    {
        try {
            self::write($ref, [
                'ref' => $ref,
                'type' => $type,
                'pack' => $pack,
                'started_at' => time(),
                'summary' => null,
                'email' => 'none',
                'attempts' => 0,
            ]);
        } catch (\Throwable $e) {
            error_log('[AddonPurchase] could not remember checkout: ' . $e->getMessage());
        }
    }

    /**
     * Checkouts started recently that have not been credited yet, for the page to resume polling.
     *
     * @return list<array{ref: string, type: string}>
     */
    public static function pending(): array
    {
        $out = [];
        foreach (self::all() as $rec) {
            if ($rec['summary'] === null && time() - (int) $rec['started_at'] <= self::RESUME_WINDOW_SEC) {
                $out[] = ['ref' => (string) $rec['ref'], 'type' => (string) $rec['type']];
            }
        }

        return $out;
    }

    /**
     * @return array<string,mixed>|null the stored confirmation summary, if this checkout was credited
     */
    public static function summaryFor(string $ref): ?array
    {
        $rec = self::read($ref);

        return $rec !== null && is_array($rec['summary']) ? $rec['summary'] : null;
    }

    /**
     * @param callable():array<string,mixed> $pricing lazily fetches the vendor pricing catalog
     * @return array<string,mixed>|null
     */
    public static function finalize(string $type, string $ref, bool $ledgerInserted, int $delta, int $balance, callable $pricing): ?array
    {
        if (!$ledgerInserted) {
            return self::summaryFor($ref);
        }

        try {
            $rec = self::read($ref) ?? [
                'ref' => $ref, 'type' => $type, 'pack' => '', 'started_at' => time(),
                'summary' => null, 'email' => 'none', 'attempts' => 0,
            ];

            $info = null;
            try {
                $info = self::findPack($pricing(), (string) $rec['pack']);
            } catch (\Throwable) {
                // pricing is decoration only — the summary still works from the ledger delta
            }
            $meta = is_array($info['metadata'] ?? null) ? $info['metadata'] : [];

            if (isset($meta['extra_domains'])) {
                $kind = 'domain_slots';
                $added = (int) $meta['extra_domains'];
            } else {
                $kind = 'credits';
                $added = $delta > 0 ? $delta : (int) ($meta['credits'] ?? 0);
            }

            $summary = [
                'type' => $type,
                'kind' => $kind,
                'added' => $added,
                'balance' => $balance,
                'pack_name' => (string) ($info['name'] ?? ''),
                'ref' => $ref,
                'at' => gmdate('Y-m-d H:i:s'),
            ];

            $rec['summary'] = $summary;
            $rec['email'] = 'server_delivered';
            self::write($ref, $rec);

            return $summary;
        } catch (\Throwable $e) {
            error_log('[AddonPurchase] could not record purchase summary: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Worker housekeeping: sends queued confirmations (bounded retries) and prunes old records.
     */
    public static function sendPending(): int
    {
        $sent = 0;
        foreach (self::all() as $rec) {
            $ref = (string) $rec['ref'];
            if (time() - (int) $rec['started_at'] > self::RETAIN_SEC && $rec['email'] !== 'pending') {
                self::delete($ref);
                continue;
            }
            if ($rec['email'] !== 'pending' || !is_array($rec['summary'])) {
                continue;
            }

            if (time() - (int) ($rec['last_attempt'] ?? 0) < self::RETRY_AFTER_SEC) {
                continue;
            }

            $to = AdminAlertService::adminEmail();
            $profileId = self::notificationProfileId();
            if ($to === null || $profileId === null) {
                error_log('[AddonPurchase] confirmation email dropped: no admin email or no SMTP profile configured');
                $rec['email'] = 'failed';
                self::write($ref, $rec);
                continue;
            }

            try {
                $result = MailerFactory::testSendCustom(
                    $profileId,
                    $to,
                    __('addon.receipt.subject'),
                    self::renderEmail($rec['summary']),
                );
            } catch (\Throwable $e) {
                $result = ['success' => false, 'smtp_error' => $e->getMessage()];
            }

            if ($result['success']) {
                $rec['email'] = 'sent';
                ++$sent;
            } else {
                $rec['attempts'] = (int) $rec['attempts'] + 1;
                $rec['last_attempt'] = time();
                error_log('[AddonPurchase] confirmation email failed (attempt ' . $rec['attempts'] . '): ' . $result['smtp_error']);
                if ($rec['attempts'] >= self::MAX_EMAIL_ATTEMPTS) {
                    $rec['email'] = 'failed';
                }
            }
            self::write($ref, $rec);
        }

        return $sent;
    }

    /**
     * Fallback for any locally pending notifications: uses the default SMTP profile.
     */
    private static function notificationProfileId(): ?int
    {
        return AdminAlertService::defaultProfileId();
    }

    /**
     * @param array<string,mixed> $s
     */
    public static function renderEmail(array $s): string
    {
        return TransactionalEmailTheme::renderAddonReceipt($s);
    }

    /**
     * @param array<string,mixed> $pricing
     * @return array<string,mixed>|null
     */
    private static function findPack(array $pricing, string $pack): ?array
    {
        if ($pack === '') {
            return null;
        }
        foreach ($pricing as $value) {
            if (!is_array($value)) {
                continue;
            }
            if (($value['item_key'] ?? null) === $pack) {
                return $value;
            }
            $found = self::findPack($value, $pack);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    private static function key(string $ref): string
    {
        return self::KEY_PREFIX . substr(sha1($ref), 0, 24);
    }

    /**
     * @param array<string,mixed> $rec
     */
    private static function write(string $ref, array $rec): void
    {
        Db::pdo()->prepare(
            'INSERT INTO cm_settings (`key`, `value`) VALUES (:key, :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
        )->execute(['key' => self::key($ref), 'value' => Json::encode($rec)]);
    }

    /**
     * @return array<string,mixed>|null
     */
    private static function read(string $ref): ?array
    {
        $stmt = Db::pdo()->prepare('SELECT `value` FROM cm_settings WHERE `key` = :key');
        $stmt->execute(['key' => self::key($ref)]);
        $raw = $stmt->fetchColumn();

        return is_string($raw) ? self::decode($raw) : null;
    }

    private static function delete(string $ref): void
    {
        Db::pdo()->prepare('DELETE FROM cm_settings WHERE `key` = :key')->execute(['key' => self::key($ref)]);
    }

    /**
     * @return list<array<string,mixed>>
     */
    private static function all(): array
    {
        $out = [];
        try {
            $rows = Db::pdo()->query("SELECT `value` FROM cm_settings WHERE `key` LIKE 'apc\\_%'")->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($rows as $raw) {
                $rec = is_string($raw) ? self::decode($raw) : null;
                if ($rec !== null) {
                    $out[] = $rec;
                }
            }
        } catch (\Throwable $e) {
            error_log('[AddonPurchase] could not list checkouts: ' . $e->getMessage());
        }

        return $out;
    }

    /**
     * @return array<string,mixed>|null
     */
    private static function decode(string $raw): ?array
    {
        try {
            $rec = Json::decode($raw);
        } catch (\JsonException) {
            return null;
        }

        return is_array($rec) && isset($rec['ref'], $rec['type']) ? $rec + ['summary' => null, 'email' => 'none', 'attempts' => 0, 'started_at' => 0, 'pack' => ''] : null;
    }
}
