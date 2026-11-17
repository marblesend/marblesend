<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\ContactStatus;
use App\Lib\Db;

/**
 * Feeds the managed SES relay's bounce/complaint feedback into this instance's contact state
 * machine (SES commitments 4 & 5). Runs from WorkerRunner; pull-based so it works on shared
 * hosting cron with no public inbound endpoint.
 *
 * - complaint            → suppressed (permanent)
 * - bounce Permanent     → suppressed (permanent, same as a synchronous hard bounce)
 * - bounce Transient/
 *   Undetermined         → soft bounce via the shared 3-consecutive-different-campaigns rule
 *
 * Idempotent: the cursor is only advanced after a page is fully applied, and every action here is
 * safe to replay. Never touches an unsubscribed/already-suppressed contact.
 */
final class RelayFeedbackService
{
    private const CURSOR_KEY = 'smtp_relay_events_cursor';

    public function __construct(private readonly ?SmtpRelayService $relay = null)
    {
    }

    /**
     * @return int number of events applied
     */
    public function sync(int $maxPages = 5, int $pageSize = 100): int
    {
        $relay = $this->relay ?? new SmtpRelayService();
        $cursor = $this->readCursor();
        $applied = 0;

        for ($page = 0; $page < $maxPages; $page++) {
            $result = $relay->pullEvents($cursor, $pageSize);

            foreach ($result['events'] as $event) {
                $this->apply($event);
                $applied++;
            }

            if ($result['next_after'] > $cursor) {
                $cursor = $result['next_after'];
                $this->writeCursor($cursor);
            }

            if (!$result['has_more']) {
                break;
            }
        }

        return $applied;
    }

    /**
     * @param array{id: int, event_type: string, bounce_type: ?string, recipient: string, provider_message_id: string} $event
     */
    private function apply(array $event): void
    {
        $stmt = Db::pdo()->prepare('SELECT id, status FROM cm_contacts WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => strtolower(trim($event['recipient']))]);
        $contact = $stmt->fetch();

        if ($contact === false) {
            return;
        }

        $contactId = (int) $contact['id'];
        $status = (string) $contact['status'];
        if ($status === ContactStatus::SUPPRESSED || $status === ContactStatus::UNSUBSCRIBED) {
            return; // already excluded from every send path
        }

        if ($event['event_type'] === 'complaint') {
            ContactStatus::suppress($contactId, 'Spam complaint (SES relay feedback)');

            return;
        }

        if ($event['event_type'] !== 'bounce') {
            return;
        }

        if ($event['bounce_type'] === 'Permanent') {
            ContactStatus::suppress($contactId, 'Hard bounce (SES relay feedback)');

            return;
        }

        QueueService::recordAsyncBounce(BounceClassifier::SOFT, $contactId, $this->lastCampaignFor($contactId), 'Soft bounce (SES relay feedback)');
    }

    /** The relay reports no campaign; attribute to the last campaign mail sent to the contact. */
    private function lastCampaignFor(int $contactId): ?int
    {
        $stmt = Db::pdo()->prepare(
            "SELECT campaign_id FROM cm_email_queue WHERE contact_id = :id AND status = 'sent' AND campaign_id IS NOT NULL ORDER BY id DESC LIMIT 1",
        );
        $stmt->execute(['id' => $contactId]);
        $val = $stmt->fetchColumn();

        return $val === false || $val === null ? null : (int) $val;
    }

    private function readCursor(): int
    {
        $stmt = Db::pdo()->prepare('SELECT `value` FROM cm_settings WHERE `key` = :key');
        $stmt->execute(['key' => self::CURSOR_KEY]);
        $val = $stmt->fetchColumn();

        return $val === false ? 0 : max(0, (int) $val);
    }

    private function writeCursor(int $cursor): void
    {
        Db::pdo()->prepare(
            'INSERT INTO cm_settings (`key`, `value`) VALUES (:key, :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
        )->execute(['key' => self::CURSOR_KEY, 'value' => (string) $cursor]);
    }
}
