<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Db;
use App\Lib\Json;
use App\Lib\MarkdownLite;
use App\Lib\Version;
use PDO;

/**
 * "A new MarbleSend version is available" email to the install's own admin.
 *
 * Same split as AdminAlertService / AddonPurchaseNotifier: ReleaseWatcher only QUEUES a record (one
 * cm_settings row per version); sending happens from worker housekeeping (sendPending()), through the
 * admin's default SMTP profile, never inside a web request. The vendor never needs the buyer's address,
 * which is why this reaches Envato buyers too.
 *
 * Idempotency: the row key is `release_email_<version>` and queue() uses INSERT IGNORE, so two worker paths
 * (cron + external ping) can race and still produce exactly one record, hence one email, per version.
 * A record is only ever 'pending' -> 'sent' | 'failed' | 'skipped'; it is never re-queued.
 */
final class UpdateNotifier
{
    private const KEY_PREFIX = 'release_email_';
    private const MAX_ATTEMPTS = 5;
    private const RETRY_AFTER_SEC = 300;
    private const RETAIN_SEC = 15552000; // 180 days

    /** @return bool true only when this call created the record (i.e. the email is newly queued) */
    public static function queue(string $version, bool $security): bool
    {
        $normalized = Version::normalize($version);
        if ($normalized === null) {
            return false;
        }

        $stmt = Db::pdo()->prepare('INSERT IGNORE INTO cm_settings (`key`, `value`) VALUES (:key, :value)');
        $stmt->execute([
            'key' => self::KEY_PREFIX . $normalized,
            'value' => Json::encode([
                'version' => $normalized,
                'security' => $security,
                'state' => 'pending',
                'attempts' => 0,
                'queued_at' => time(),
                'last_attempt' => 0,
            ]),
        ]);

        return $stmt->rowCount() === 1;
    }

    /** @return int emails sent in this call */
    public static function sendPending(): int
    {
        $sent = 0;
        foreach (self::records() as $key => $rec) {
            if ($rec['state'] !== 'pending') {
                if (time() - (int) $rec['queued_at'] > self::RETAIN_SEC) {
                    Db::pdo()->prepare('DELETE FROM cm_settings WHERE `key` = :key')->execute(['key' => $key]);
                }
                continue;
            }

            // The admin updated, or switched the emails off, after the record was queued: nothing to say.
            if (!ReleaseWatcher::emailEnabled() || !Version::isKnown() || !Version::isNewer((string) $rec['version'], Version::current())) {
                $rec['state'] = 'skipped';
                self::write($key, $rec);
                continue;
            }

            // The release is a later major version than the license covers: the install cannot take it, so announcing it
            // would only mislead. The Update and Changelog screens say so instead.
            $notCovered = ReleaseWatcher::majorNotCovered();
            if ($notCovered !== null && Version::normalize((string) $rec['version']) === $notCovered['version']) {
                $rec['state'] = 'skipped';
                self::write($key, $rec);
                continue;
            }

            if (time() - (int) $rec['last_attempt'] < self::RETRY_AFTER_SEC) {
                continue;
            }

            $to = AdminAlertService::adminEmail();
            $profileId = AdminAlertService::defaultProfileId();
            if ($to === null || $profileId === null) {
                error_log('[UpdateNotifier] update email dropped: no admin email or no SMTP profile configured');
                $rec['state'] = 'failed';
                self::write($key, $rec);
                continue;
            }

            $rendered = TransactionalEmailTheme::renderUpdateAvailable([
                'version' => (string) $rec['version'],
                'current' => Version::current(),
                'security' => $rec['security'] === true,
                'released' => self::releasedOn((string) $rec['version']),
                'highlights_html' => self::highlightsHtml((string) $rec['version']),
                'url' => rtrim((string) \App\Lib\Config::get('APP_URL', ''), '/') . '/changelog#v' . $rec['version'],
            ]);

            try {
                $result = MailerFactory::testSendCustom($profileId, $to, $rendered['subject'], $rendered['html']);
            } catch (\Throwable $e) {
                $result = ['success' => false, 'smtp_error' => $e->getMessage()];
            }

            if ($result['success']) {
                $rec['state'] = 'sent';
                ++$sent;
            } else {
                $rec['attempts'] = (int) $rec['attempts'] + 1;
                $rec['last_attempt'] = time();
                error_log('[UpdateNotifier] update email failed (attempt ' . $rec['attempts'] . '): ' . $result['smtp_error']);
                if ($rec['attempts'] >= self::MAX_ATTEMPTS) {
                    $rec['state'] = 'failed';
                }
            }
            self::write($key, $rec);
        }

        return $sent;
    }

    /**
     * @return array<string, array<string,mixed>> keyed by cm_settings key; malformed rows are ignored
     */
    private static function records(): array
    {
        $stmt = Db::pdo()->prepare('SELECT `key`, `value` FROM cm_settings WHERE `key` LIKE :prefix');
        $stmt->execute(['prefix' => 'release\\_email\\_%']);

        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            try {
                $rec = Json::decode((string) $row['value']);
            } catch (\JsonException) {
                continue;
            }
            if (is_array($rec) && is_string($rec['version'] ?? null) && Version::normalize($rec['version']) !== null && is_string($rec['state'] ?? null)) {
                $rec['attempts'] = (int) ($rec['attempts'] ?? 0);
                $rec['queued_at'] = (int) ($rec['queued_at'] ?? 0);
                $rec['last_attempt'] = (int) ($rec['last_attempt'] ?? 0);
                $out[(string) $row['key']] = $rec;
            }
        }

        return $out;
    }

    /**
     * @param array<string,mixed> $rec
     */
    private static function write(string $key, array $rec): void
    {
        Db::pdo()->prepare('UPDATE cm_settings SET `value` = :value WHERE `key` = :key')
            ->execute(['key' => $key, 'value' => Json::encode($rec)]);
    }

    private static function releasedOn(string $version): ?string
    {
        foreach (self::releases() as $release) {
            if ($release['version'] === $version && $release['date'] !== '') {
                return (string) $release['date'];
            }
        }

        return null;
    }

    /** The release's short public summary (bullets only) as already-escaped HTML, or '' when no notes are cached. */
    private static function highlightsHtml(string $version): string
    {
        foreach (self::releases() as $release) {
            if ($release['version'] === $version) {
                // Drop the "### Highlights in vX" heading: the email has its own heading.
                $markdown = (string) preg_replace('/^#{1,6}\s.*$/m', '', (string) $release['public_summary_markdown']);

                return MarkdownLite::toHtml($markdown);
            }
        }

        return '';
    }

    /**
     * @return list<array<string,mixed>>
     */
    private static function releases(): array
    {
        try {
            return (new ChangelogService())->releases();
        } catch (\Throwable) {
            return [];
        }
    }
}
