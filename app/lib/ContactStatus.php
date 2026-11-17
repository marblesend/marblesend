<?php

declare(strict_types=1);

namespace App\Lib;

use InvalidArgumentException;

/**
 * Single state-machine authority for cm_contacts.status. Every write to this column — anywhere in the codebase,
 * public endpoints included — MUST go through this class. There is no
 * parallel `is_unsubscribed`/boolean column; `status` is the only truth.
 */
final class ContactStatus
{
    public const ACTIVE = 'active';
    public const PENDING = 'pending';
    public const UNSUBSCRIBED = 'unsubscribed';
    public const SUPPRESSED = 'suppressed';

    private const ALL = [self::ACTIVE, self::PENDING, self::UNSUBSCRIBED, self::SUPPRESSED];

    /**
     * The one UPDATE statement that ever touches cm_contacts.status.
     * `suppressed_reason` is cleared on every transition except into
     * `suppressed` — a contact can't carry a stale reason after leaving
     * that state.
     */
    public static function transition(int $contactId, string $newStatus, ?string $suppressedReason = null): void
    {
        if (!in_array($newStatus, self::ALL, true)) {
            throw new InvalidArgumentException("Unknown contact status: {$newStatus}");
        }

        $stmt = Db::pdo()->prepare(
            'UPDATE cm_contacts SET status = :status, suppressed_reason = :reason, updated_at = NOW() WHERE id = :id',
        );
        $stmt->execute([
            'status' => $newStatus,
            'reason' => $newStatus === self::SUPPRESSED ? $suppressedReason : null,
            'id' => $contactId,
        ]);
    }

    /**
     * Used by /unsubscribe.php and the manual DELETE /api/contacts/:id
     * (reversible soft-delete).
     */
    public static function unsubscribe(int $contactId): void
    {
        // A suppressed address (hard bounce, complaint) stays suppressed: turning it into a plain "unsubscribed" one would
        // let a later click on a preference link reactivate an address that must not receive mail.
        // One conditional UPDATE instead of read-then-write: the event below must fire once per real change. Without
        // this guard a rule "on contact.unsubscribed -> unsubscribe_contact" re-entered itself for ever (each call
        // re-emitted the event with a fresh recursion depth), and repeated one-click requests queued duplicate webhooks.
        $stmt = Db::pdo()->prepare(
            'UPDATE cm_contacts SET status = :status, suppressed_reason = NULL, updated_at = NOW()
             WHERE id = :id AND status NOT IN (:status_now, :suppressed)',
        );
        $stmt->execute(['status' => self::UNSUBSCRIBED, 'status_now' => self::UNSUBSCRIBED, 'suppressed' => self::SUPPRESSED, 'id' => $contactId]);
        if ($stmt->rowCount() === 0) {
            return;
        }

        self::emitContactEvent('contact.unsubscribed', $contactId);
    }

    /**
     * Hard bounce or 3-consecutive-soft-bounce suppression. Also
     * cancels the contact's other still-pending queue items immediately —
     * the worker's claim-time guard (QueueService::claimNextPending) would
     * eventually force-fail them too, but they should be cancelled
     * as part of the suppression itself, not on the worker's next pass.
     */
    public static function suppress(int $contactId, string $reason): void
    {
        self::transition($contactId, self::SUPPRESSED, $reason);

        Db::pdo()->prepare(
            "UPDATE cm_email_queue SET status = 'failed', error_message = :reason, updated_at = NOW()
             WHERE contact_id = :id AND status = 'pending'",
        )->execute(['id' => $contactId, 'reason' => 'Contact suppressed: ' . $reason]);
        self::emitContactEvent('contact.suppressed', $contactId, ['reason' => $reason]);
    }

    /**
     * Manual un-suppress (false-positive bounce) or a suppressed contact
     * re-subscribing on their own initiative. Resets the
     * soft-bounce counter — a fresh start, not a continuation of the old
     * streak.
     */
    public static function reactivate(int $contactId): void
    {
        self::transition($contactId, self::ACTIVE);
        self::resetSoftBounceCounter($contactId);
    }

    /**
     * New contact from a double-opt-in source — awaiting
     * confirm.php click.
     */
    public static function markPending(int $contactId): void
    {
        self::transition($contactId, self::PENDING);
    }

    public static function resetSoftBounceCounter(int $contactId): void
    {
        Db::pdo()->prepare(
            'UPDATE cm_contacts SET consecutive_soft_bounces = 0, last_soft_bounce_campaign_id = NULL WHERE id = :id',
        )->execute(['id' => $contactId]);
    }

    /**
     * Webhook delivery is deliberately best-effort here: a broken integrator
     * must never roll back a privacy or suppression state transition.
     *
     * @param array<string,mixed> $extra
     */
    private static function emitContactEvent(string $event, int $contactId, array $extra = []): void
    {
        try {
            $stmt = Db::pdo()->prepare('SELECT id, email, name, tags, status, consent_source FROM cm_contacts WHERE id = :id');
            $stmt->execute(['id' => $contactId]);
            $contact = $stmt->fetch();
            if ($contact === false) {
                return;
            }

            $tags = Json::decode((string) ($contact['tags'] ?? '[]'));
            $data = [
                'contact' => [
                    'id' => (int) $contact['id'],
                    'email' => (string) $contact['email'],
                    'name' => (string) ($contact['name'] ?? ''),
                    'tags' => is_array($tags) ? $tags : [],
                    'groups' => ContactGroups::forContacts([$contactId])[$contactId] ?? [],
                    'status' => (string) $contact['status'],
                    'source' => (string) ($contact['consent_source'] ?? 'manual'),
                ],
                ...$extra,
            ];
            ProHooks::enqueueWebhook($event, $data);

            if ($event === 'contact.unsubscribed') {
                try {
                    ProHooks::dispatchRule('contact.unsubscribed', $contactId);
                } catch (\Throwable $e) {
                    error_log('[ContactStatus] automation rule dispatch failed: ' . $e->getMessage());
                }
            }
        } catch (\Throwable $e) {
            error_log('[ContactStatus] webhook enqueue failed: ' . $e->getMessage());
        }
    }
}
