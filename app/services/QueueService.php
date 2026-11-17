<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\ContactStatus;
use App\Lib\Db;
use App\Lib\Json;
use App\Lib\ProHooks;
use PDO;

/**
 * Pure queue/worker mechanics — claim, lock, retry,
 * recovery, counters, daily cap. No business logic beyond the queue's own
 * state machine; CampaignService/WorkerRunner own everything above this.
 */
final class QueueService
{
    public const WORKER_LOCK_TTL_SEC = 120;
    public const STUCK_THRESHOLD_SEC = 300;
    private const CLAIM_MAX_ATTEMPTS = 50; // defensive bound against a pathological all-inactive-contact queue

    /**
     * Atomic compare-and-swap against cm_settings['worker_lock'] (empirically
     * verified pattern: INSERT..ON DUPLICATE KEY UPDATE with an IF() guarded
     * by the OLD row's locked_at, then re-read to see who actually won).
     */
    public static function acquireWorkerLock(string $invocationId): bool
    {
        // JSON values must be CAST / JSON_UNQUOTE'd before they meet a bound parameter: PDO sends every parameter as a
        // string, and MySQL 8.0 compares a JSON number with a string by TYPE (number < string, always), so the lock
        // looked expired for ever. MariaDB coerces numerically and hid the bug.
        $pdo = Db::pdo();
        $now = time();
        $expiredThreshold = $now - self::WORKER_LOCK_TTL_SEC;
        $newLock = Json::encode(['locked_at' => $now, 'ttl' => self::WORKER_LOCK_TTL_SEC, 'invocation_id' => $invocationId]);

        $stmt = $pdo->prepare(
            "INSERT INTO cm_settings (`key`, `value`) VALUES ('worker_lock', :new_value)
             ON DUPLICATE KEY UPDATE `value` = IF(CAST(JSON_EXTRACT(`value`, '$.locked_at') AS UNSIGNED) < :expired_threshold, VALUES(`value`), `value`)",
        );
        $stmt->execute(['new_value' => $newLock, 'expired_threshold' => $expiredThreshold]);

        $stored = Json::decode((string) $pdo->query("SELECT `value` FROM cm_settings WHERE `key` = 'worker_lock'")->fetchColumn());

        return is_array($stored) && ($stored['invocation_id'] ?? null) === $invocationId;
    }

    public static function releaseWorkerLock(string $invocationId): void
    {
        $stmt = Db::pdo()->prepare(
            "DELETE FROM cm_settings WHERE `key` = 'worker_lock' AND JSON_UNQUOTE(JSON_EXTRACT(`value`, '$.invocation_id')) = :invocation_id",
        );
        $stmt->execute(['invocation_id' => $invocationId]);
    }

    /**
     * Atomic claim: SELECT...FOR UPDATE SKIP LOCKED + UPDATE in one
     * transaction (portable across MySQL 8.0.1+/MariaDB 10.6.0+, this
     * project's stated floor). After claiming, re-checks the contact's
     * CURRENT status — the last-layer suppression guard (a suppressed or
     * unsubscribed contact must never slip past the upstream filter): if the contact is no longer active (e.g. unsubscribed after
     * being queued), the item is marked permanently failed and the next
     * candidate is tried instead, bounded at CLAIM_MAX_ATTEMPTS.
     *
     * @param int[] $excludedSmtpProfileIds capped profiles for THIS
     *        invocation — computed once by the caller before its send loop,
     *        not re-derived per claim (see WorkerRunner).
     * @return array<string,mixed>|null
     */
    public static function claimNextPending(array $excludedSmtpProfileIds = []): ?array
    {
        $pdo = Db::pdo();

        for ($attempt = 0; $attempt < self::CLAIM_MAX_ATTEMPTS; $attempt++) {
            $item = self::claimOneRow($pdo, $excludedSmtpProfileIds);

            if ($item === null) {
                return null; // nothing eligible left
            }

            $statusStmt = $pdo->prepare('SELECT status FROM cm_contacts WHERE id = :id');
            $statusStmt->execute(['id' => $item['contact_id']]);
            $status = $statusStmt->fetchColumn();

            // 'pending' is allowed through too — the ONLY mail ever
            // queued for a pending contact is its own confirm_subscription
            // email (DoubleOptInService); campaigns/schedules/autoresponders
            // all resolve/trigger against status='active' before queueing,
            // so a pending contact never legitimately has anything else
            // sitting in cm_email_queue.
            if ($status === 'active' || $status === 'pending') {
                return $item;
            }

            self::markFailedOrRetry((int) $item['id'], 'Contact no longer active', permanent: true);
        }

        return null;
    }

    private const DEADLOCK_MAX_RETRIES = 5;

    /**
     * Empirically confirmed (2-process concurrency integration test):
     * `SELECT ... FOR UPDATE SKIP LOCKED` followed by an `UPDATE` in the
     * same transaction can still occasionally raise InnoDB SQLSTATE 40001
     * ("Deadlock found when trying to get lock; try restarting
     * transaction") under real concurrent claims — SKIP LOCKED avoids
     * *waiting* on a locked row, but doesn't eliminate every deadlock
     * pattern between the SELECT...FOR UPDATE and the subsequent UPDATE.
     * This is an expected, recoverable condition per MySQL/MariaDB's own
     * error text — retried here rather than propagated, exactly as a
     * concurrent SQL client is supposed to.
     *
     * @param int[] $excludedSmtpProfileIds
     * @return array<string,mixed>|null
     */
    private static function claimOneRow(PDO $pdo, array $excludedSmtpProfileIds): ?array
    {
        for ($attempt = 0; $attempt < self::DEADLOCK_MAX_RETRIES; $attempt++) {
            try {
                return Db::transaction(function () use ($pdo, $excludedSmtpProfileIds): ?array {
                    $sql = "SELECT * FROM cm_email_queue WHERE status = 'pending'";
                    $bind = [];

                    if ($excludedSmtpProfileIds !== []) {
                        $placeholders = [];

                        foreach (array_values($excludedSmtpProfileIds) as $i => $id) {
                            $ph = "excl{$i}";
                            $placeholders[] = ":{$ph}";
                            $bind[$ph] = $id;
                        }

                        $sql .= ' AND smtp_profile_id NOT IN (' . implode(',', $placeholders) . ')';
                    }

                    $sql .= ' ORDER BY priority DESC, created_at ASC LIMIT 1 FOR UPDATE SKIP LOCKED';

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($bind);
                    $row = $stmt->fetch();

                    if ($row === false) {
                        return null;
                    }

                    $update = $pdo->prepare("UPDATE cm_email_queue SET status = 'processing', updated_at = NOW() WHERE id = :id");
                    $update->execute(['id' => $row['id']]);

                    return $row;
                });
            } catch (\PDOException $e) {
                if ($e->getCode() !== '40001' || $attempt === self::DEADLOCK_MAX_RETRIES - 1) {
                    throw $e;
                }

                usleep(random_int(10_000, 50_000)); // small jittered backoff before retrying
            }
        }

        return null; // unreachable — the loop always returns or throws
    }

    /**
     * Creates an initial cm_email_logs row before sending to obtain a logId
     * for TrackingInjector.
     *
     * @param array<string,mixed> $item
     */
    public static function createEmailLog(array $item): int
    {
        $pdo = Db::pdo();
        $templateId = null;

        if ($item['campaign_id'] !== null) {
            $campaignStmt = $pdo->prepare('SELECT template_id FROM cm_campaigns WHERE id = :id');
            $campaignStmt->execute(['id' => $item['campaign_id']]);
            $templateId = $campaignStmt->fetchColumn() ?: null;
        } else {
            $templateId = self::resolveStandaloneTemplateId($item);
        }

        $abVariant = !empty($item['ab_variant']) ? (string) $item['ab_variant'] : null;

        $logStmt = $pdo->prepare(
            'INSERT INTO cm_email_logs (campaign_id, contact_id, template_id, subject, ab_variant, sent_at)
             VALUES (:campaign_id, :contact_id, :template_id, :subject, :ab_variant, NOW())',
        );
        $logStmt->execute([
            'campaign_id' => $item['campaign_id'],
            'contact_id' => $item['contact_id'],
            'template_id' => $templateId,
            'subject' => $item['subject'],
            'ab_variant' => $abVariant,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Marks the queue item sent. If a logId was pre-created via createEmailLog(),
     * no duplicate log row is inserted.
     */
    public static function markSent(int $queueItemId, ?int $logId = null): void
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare('SELECT * FROM cm_email_queue WHERE id = :id');
        $stmt->execute(['id' => $queueItemId]);
        $item = $stmt->fetch();

        if ($item === false) {
            return;
        }

        $update = $pdo->prepare("UPDATE cm_email_queue SET status = 'sent', processed_at = NOW() WHERE id = :id");
        $update->execute(['id' => $queueItemId]);

        // A successful send breaks any soft-bounce streak — the
        // contact clearly has a working mailbox again.
        ContactStatus::resetSoftBounceCounter((int) $item['contact_id']);

        if ($logId === null) {
            $templateId = null;

            if ($item['campaign_id'] !== null) {
                $campaignStmt = $pdo->prepare('SELECT template_id FROM cm_campaigns WHERE id = :id');
                $campaignStmt->execute(['id' => $item['campaign_id']]);
                $templateId = $campaignStmt->fetchColumn() ?: null;
            } else {
                $templateId = self::resolveStandaloneTemplateId($item);
            }

            $abVariant = !empty($item['ab_variant']) ? (string) $item['ab_variant'] : null;

            $logStmt = $pdo->prepare(
                'INSERT INTO cm_email_logs (campaign_id, contact_id, template_id, subject, ab_variant, sent_at) VALUES (:campaign_id, :contact_id, :template_id, :subject, :ab_variant, NOW())',
            );
            $logStmt->execute([
                'campaign_id' => $item['campaign_id'],
                'contact_id' => $item['contact_id'],
                'template_id' => $templateId,
                'subject' => $item['subject'],
                'ab_variant' => $abVariant,
            ]);
        }

        self::incrementDailySentCounter((int) $item['smtp_profile_id']);
    }

    /**
     * Standalone queue items (confirmation/autoresponder) do not carry a
     * campaign id. Resolve their source template by rendering candidate
     * templates for the same contact, so email_logs.template_id remains the
     * canonical autoresponder dedup key without adding a parallel queue flag.
     *
     * @param array<string,mixed> $item
     */
    private static function resolveStandaloneTemplateId(array $item): ?string
    {
        $pdo = Db::pdo();
        $contactStmt = $pdo->prepare('SELECT id, email, name, custom_fields FROM cm_contacts WHERE id = :id');
        $contactStmt->execute(['id' => $item['contact_id']]);
        $contact = $contactStmt->fetch(PDO::FETCH_ASSOC);
        if ($contact === false) {
            return null;
        }

        $contactData = [
            'id' => (int) $contact['id'],
            'email' => (string) $contact['email'],
            'name' => (string) ($contact['name'] ?? ''),
            'custom_fields' => is_string($contact['custom_fields'] ?? null)
                ? (Json::decode((string) $contact['custom_fields']) ?: [])
                : [],
        ];
        $templates = $pdo->query('SELECT id, subject, html_body FROM cm_email_templates')->fetchAll(PDO::FETCH_ASSOC);

        foreach ($templates as $template) {
            $rendered = TemplateEngine::render($template, $contactData);
            if ($rendered['subject'] === $item['subject'] && $rendered['html'] === $item['html_body']) {
                return (string) $template['id'];
            }
        }

        return null;
    }

    private const SOFT_BOUNCE_SUPPRESS_THRESHOLD = 3;

    /**
     * Puts a claimed item back to 'pending' WITHOUT consuming a retry — for conditions that are not
     * a delivery failure and that the admin can fix (sender identity missing at the SES relay).
     * Contrast markFailedOrRetry(), which counts every call towards max_retries.
     */
    public static function releaseUnsent(int $queueItemId, string $reason, ?int $logId = null): void
    {
        $pdo = Db::pdo();
        $pdo->prepare(
            "UPDATE cm_email_queue SET status = 'pending', error_message = :reason, updated_at = NOW() WHERE id = :id AND status = 'processing'",
        )->execute(['id' => $queueItemId, 'reason' => $reason]);

        if ($logId !== null) {
            $pdo->prepare('DELETE FROM cm_email_logs WHERE id = :id')->execute(['id' => $logId]);
        }
    }

    /**
     * @param bool $isBounce Only true at the ONE call site that represents
     *        an actual SMTP send failure (WorkerRunner::sendOne's generic
     *        catch) — the "contact no longer active" and "SMTP profile not
     *        found" permanent-failure paths are config/state issues, not
     *        bounces, and must never reach BounceClassifier.
     */
    public static function markFailedOrRetry(int $queueItemId, string $errorMessage, bool $permanent = false, ?int $logId = null, bool $isBounce = false): void
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare('SELECT retry_count, max_retries, contact_id, campaign_id FROM cm_email_queue WHERE id = :id');
        $stmt->execute(['id' => $queueItemId]);
        $row = $stmt->fetch();

        if ($row === false) {
            return;
        }

        $retryCount = (int) $row['retry_count'] + 1;
        $shouldFailPermanently = $permanent || $retryCount >= (int) $row['max_retries'];

        $bounceType = $isBounce ? BounceClassifier::classify($errorMessage) : null;

        if ($bounceType === BounceClassifier::HARD) {
            $shouldFailPermanently = true;
        }

        $update = $pdo->prepare(
            'UPDATE cm_email_queue SET status = :status, retry_count = :retry_count, error_message = :error_message, updated_at = NOW() WHERE id = :id',
        );
        $update->execute([
            'status' => $shouldFailPermanently ? 'failed' : 'pending',
            'retry_count' => $retryCount,
            'error_message' => $errorMessage,
            'id' => $queueItemId,
        ]);

        if ($logId !== null) {
            if ($shouldFailPermanently) {
                $pdo->prepare('UPDATE cm_email_logs SET failed_reason = :err WHERE id = :id')->execute([
                    'err' => $errorMessage,
                    'id' => $logId,
                ]);
            } else {
                $pdo->prepare('DELETE FROM cm_email_logs WHERE id = :id')->execute(['id' => $logId]);
            }
        }

        if ($bounceType !== null && $shouldFailPermanently) {
            self::applyBounceOutcome($bounceType, (int) $row['contact_id'], $row['campaign_id'] !== null ? (int) $row['campaign_id'] : null, $errorMessage);
        }
    }

    /**
     * Entry point for bounces learned AFTER the send call returned (SES relay feedback pulled by
     * RelayFeedbackService) — same rules as a synchronous bounce, single implementation.
     */
    public static function recordAsyncBounce(string $bounceType, int $contactId, ?int $campaignId, string $message): void
    {
        self::applyBounceOutcome($bounceType, $contactId, $campaignId, $message);
    }

    /**
     * Hard bounce → suppress immediately, regardless of remaining retries.
     * Soft bounce → only counts toward the 3-consecutive-
     * different-campaigns rule once its queue item has exhausted retries
     * (the caller already confirmed $shouldFailPermanently); autoresponder/
     * confirmation mail (campaign_id NULL) never counts toward it.
     */
    private static function applyBounceOutcome(string $bounceType, int $contactId, ?int $campaignId, string $errorMessage): void
    {
        if ($bounceType === BounceClassifier::HARD) {
            ContactStatus::suppress($contactId, $errorMessage);

            return;
        }

        if ($campaignId === null) {
            return;
        }

        $pdo = Db::pdo();
        $stmt = $pdo->prepare('SELECT consecutive_soft_bounces, last_soft_bounce_campaign_id FROM cm_contacts WHERE id = :id');
        $stmt->execute(['id' => $contactId]);
        $contact = $stmt->fetch();

        if ($contact === false || (int) $contact['last_soft_bounce_campaign_id'] === $campaignId) {
            return; // already counted for this campaign, or contact vanished
        }

        $newCount = (int) $contact['consecutive_soft_bounces'] + 1;

        if ($newCount >= self::SOFT_BOUNCE_SUPPRESS_THRESHOLD) {
            ContactStatus::suppress($contactId, "3 consecutive soft bounces (latest: {$errorMessage})");

            return;
        }

        $pdo->prepare('UPDATE cm_contacts SET consecutive_soft_bounces = :count, last_soft_bounce_campaign_id = :campaign_id WHERE id = :id')
            ->execute(['count' => $newCount, 'campaign_id' => $campaignId, 'id' => $contactId]);
    }

    /**
     * Recovers items stuck in 'processing' (a worker crashed mid-send)
     * whose updated_at is older than STUCK_THRESHOLD_SEC. Returns pending
     * (retry_count+1) or permanently failed if retries are exhausted —
     * same logic as markFailedOrRetry(), reused here.
     */
    public static function recoverStuck(): int
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare(
            "SELECT id FROM cm_email_queue WHERE status = 'processing' AND updated_at < :threshold",
        );
        $stmt->execute(['threshold' => gmdate('Y-m-d H:i:s', time() - self::STUCK_THRESHOLD_SEC)]);
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($ids as $id) {
            self::markFailedOrRetry((int) $id, 'Recovered from stuck processing state');
        }

        return count($ids);
    }

    /**
     * Recomputes cm_campaigns counters from the queue's actual state.
     * 'completed' is gated on queueing_done=1 AND pending+processing=0 —
     * NOT just the latter, which would false-fire while a >500-recipient
     * campaign is still being materialized by continueQueueing().
     */
    public static function updateCampaignCounters(?int $campaignId): void
    {
        if ($campaignId === null) {
            return;
        }

        $pdo = Db::pdo();
        $counts = $pdo->prepare(
            "SELECT
                SUM(status = 'sent') AS sent,
                SUM(status = 'failed') AS failed,
                SUM(status IN ('pending', 'processing')) AS outstanding
             FROM cm_email_queue WHERE campaign_id = :campaign_id",
        );
        $counts->execute(['campaign_id' => $campaignId]);
        $row = $counts->fetch();

        $campaignStmt = $pdo->prepare('SELECT queueing_done, status, name, recipient_count, completed_at FROM cm_campaigns WHERE id = :id');
        $campaignStmt->execute(['id' => $campaignId]);
        $campaign = $campaignStmt->fetch(PDO::FETCH_ASSOC);
        if ($campaign === false) {
            return;
        }
        $queueingDone = (int) $campaign['queueing_done'] === 1;
        $wasCompleted = $campaign['status'] === 'completed';

        $sent = (int) ($row['sent'] ?? 0);
        $failed = (int) ($row['failed'] ?? 0);
        $outstanding = (int) ($row['outstanding'] ?? 0);
        $isComplete = $queueingDone && $outstanding === 0;

        $completedAtClause = ($isComplete && $campaign['completed_at'] === null) ? ', completed_at = NOW()' : '';
        $update = $pdo->prepare(
            "UPDATE cm_campaigns SET sent_count = :sent, failed_count = :failed, status = :status{$completedAtClause}
             WHERE id = :id",
        );
        $update->execute([
            'sent' => $sent,
            'failed' => $failed,
            'status' => $isComplete ? 'completed' : 'sending',
            'id' => $campaignId,
        ]);

        if ($isComplete) {
            $abStmt = $pdo->prepare('SELECT ab_test FROM cm_campaigns WHERE id = :id');
            $abStmt->execute(['id' => $campaignId]);
            $rawAb = $abStmt->fetchColumn();
            if (is_string($rawAb) && $rawAb !== '') {
                $ab = json_decode($rawAb, true);
                if (is_array($ab) && ($ab['status'] ?? '') === 'winner_selected') {
                    $ab['status'] = 'completed';
                    $upAb = $pdo->prepare('UPDATE cm_campaigns SET ab_test = :ab WHERE id = :id');
                    $upAb->execute(['ab' => json_encode($ab), 'id' => $campaignId]);
                }
            }
        }

        if ($isComplete && !$wasCompleted) {
            try {
                ProHooks::enqueueWebhook('campaign.completed', [
                    'campaignId' => $campaignId,
                    'name' => (string) $campaign['name'],
                    'sent' => (int) $row['sent'],
                    'failed' => (int) $row['failed'],
                ]);
            } catch (\Throwable $e) {
                error_log('[QueueService] campaign webhook enqueue failed: ' . $e->getMessage());
            }
        }
    }

    /**
     * Reads cm_settings['daily_sent_<YYYYMMDD>_<profileId>'] (UTC date) —
     * the designed mechanism for this, not a derived COUNT(*) query
     * (which would need a new index on cm_email_queue to stay cheap once
     * it accumulates real history, since no housekeeping/cleanup of old
     * queue rows exists yet).
     */
    public static function dailyCapReached(int $smtpProfileId): bool
    {
        $pdo = Db::pdo();
        $capStmt = $pdo->prepare('SELECT daily_send_cap FROM cm_smtp_profiles WHERE id = :id');
        $capStmt->execute(['id' => $smtpProfileId]);
        $cap = $capStmt->fetchColumn();

        if ($cap === false || $cap === null) {
            return false; // no cap set — never reached
        }

        $key = self::dailySentCounterKey($smtpProfileId);
        $countStmt = $pdo->prepare('SELECT `value` FROM cm_settings WHERE `key` = :key');
        $countStmt->execute(['key' => $key]);
        $sentToday = $countStmt->fetchColumn();

        return $sentToday !== false && (int) Json::decode((string) $sentToday) >= (int) $cap;
    }

    private static function incrementDailySentCounter(int $smtpProfileId): void
    {
        $key = self::dailySentCounterKey($smtpProfileId);
        $stmt = Db::pdo()->prepare(
            // `value` is a JSON column. `value + 1` is arithmetic, and MySQL 8.0 refuses to store its numeric result in a
            // JSON column (error 3140), so from the second send of the day every email of a profile failed there.
            // Casting through an integer and back to text keeps a valid JSON number on MySQL 8.0 and MariaDB alike.
            "INSERT INTO cm_settings (`key`, `value`) VALUES (:key, '1')
             ON DUPLICATE KEY UPDATE `value` = CAST(CAST(`value` AS UNSIGNED) + 1 AS CHAR)",
        );
        $stmt->execute(['key' => $key]);
    }

    private static function dailySentCounterKey(int $smtpProfileId): string
    {
        return 'daily_sent_' . gmdate('Ymd') . '_' . $smtpProfileId;
    }

    public static function pruneSentQueue(int $days = 90, int $limit = 500): int
    {
        $pdo = Db::pdo();
        $threshold = gmdate('Y-m-d H:i:s', time() - ($days * 86400));
        $stmt = $pdo->prepare(
            'DELETE FROM cm_email_queue WHERE status = "sent" AND updated_at < :threshold LIMIT ' . (int) $limit
        );
        $stmt->execute(['threshold' => $threshold]);

        return $stmt->rowCount();
    }
}
