<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Config;
use App\Lib\ContactGroups;
use App\Lib\ContactStatus;
use App\Lib\Db;
use App\Lib\Json;
use App\Lib\ProHooks;
use App\Lib\Uuid;
use PDO;

/**
 * Double opt-in mechanics: confirmation token lifecycle,
 * queueing the priority=1 confirm_subscription email, confirm.php's actual
 * confirm action, resend, and the pending>30-days housekeeping sweep.
 * cm_contacts.status itself is only ever changed via ContactStatus
 * — this class owns the surrounding consent/token fields.
 */
final class DoubleOptInService
{
    public const TOKEN_TTL_DAYS = 7;
    public const PENDING_MAX_AGE_DAYS = 30;
    public const RESEND_COOLDOWN_MINUTES = 10;

    /**
     * Installation-wide fallback (`default_double_opt_in`) used
     * whenever a signup source doesn't specify its own opt-in choice.
     */
    public static function defaultDoubleOptIn(): bool
    {
        $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'default_double_opt_in'");
        $stmt->execute();
        $raw = $stmt->fetchColumn();

        if ($raw === false) {
            return true;
        }

        return Json::decode((string) $raw) === true;
    }

    /**
     * Renders confirm_subscription and inserts it into cm_email_queue at
     * priority=1 (ahead of ordinary campaign mail) so it
     * arrives within the <2 minute target window. No-op (logged)
     * if the contact isn't 'pending', has no token, the system template
     * was deleted, or no SMTP profile is configured yet.
     */
    public static function queueConfirmation(int $contactId): void
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare(
            "SELECT id, email, name, confirm_token FROM cm_contacts WHERE id = :id AND status = 'pending'",
        );
        $stmt->execute(['id' => $contactId]);
        $contact = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($contact === false || empty($contact['confirm_token'])) {
            return;
        }

        $templateStmt = $pdo->prepare("SELECT subject, html_body FROM cm_email_templates WHERE id = 'confirm_subscription'");
        $templateStmt->execute();
        $template = $templateStmt->fetch(PDO::FETCH_ASSOC);

        if ($template === false || empty($template['html_body'])) {
            $template = [
                'subject' => 'Please confirm your subscription',
                'html_body' => TransactionalEmailTheme::renderDoubleOptInDefault(),
            ];
        }

        $smtpProfileId = self::defaultSmtpProfileId();

        if ($smtpProfileId === null) {
            error_log('[DoubleOptInService] no SMTP profile configured — cannot queue confirmation email');

            return;
        }

        $confirmLink = rtrim((string) Config::get('APP_URL', ''), '/') . '/confirm.php?token=' . urlencode((string) $contact['confirm_token']);

        $contactData = [
            'id' => (int) $contact['id'],
            'email' => (string) $contact['email'],
            'name' => (string) $contact['name'],
            'custom_fields' => [],
        ];

        $rendered = TemplateEngine::render(
            ['subject' => (string) $template['subject'], 'html_body' => (string) $template['html_body']],
            $contactData,
            ['confirm_link' => $confirmLink],
        );

        $insert = $pdo->prepare(
            'INSERT INTO cm_email_queue (campaign_id, contact_id, smtp_profile_id, priority, to_email, subject, html_body, status, created_at)
             VALUES (NULL, :contact_id, :smtp_profile_id, 1, :to_email, :subject, :html_body, \'pending\', NOW())',
        );
        $insert->execute([
            'contact_id' => $contactData['id'],
            'smtp_profile_id' => $smtpProfileId,
            'to_email' => $contactData['email'],
            'subject' => $rendered['subject'],
            'html_body' => $rendered['html'],
        ]);
    }

    /**
     * Restarts the opt-in cycle for an EXISTING contact (edge case:
     * a suppressed contact resubscribing via a double-opt-in signup source
     * is a fresh consent event, not a continuation of the old one). Moves
     * the contact to 'pending' with a new token/expiry and queues the
     * confirmation email — same shape as a brand-new pending contact, just
     * without re-running the INSERT.
     */
    public static function beginOptIn(int $contactId, string $consentSource): void
    {
        Db::pdo()->prepare(
            'UPDATE cm_contacts SET consent_source = :source, consent_at = NOW(), confirm_token = :token, confirm_token_expires_at = :expires WHERE id = :id',
        )->execute([
            'source' => $consentSource,
            'token' => Uuid::v4(),
            'expires' => gmdate('Y-m-d H:i:s', time() + self::TOKEN_TTL_DAYS * 86400),
            'id' => $contactId,
        ]);
        ContactStatus::markPending($contactId);
        self::queueConfirmation($contactId);
    }

    /**
     * Read-only lookup for confirm.php's GET render (Edge Case: GET must
     * never confirm — only a POST click does). Same status/expiry logic as
     * confirm(), without mutating anything.
     *
     * @return array{found: bool, contact_id?: int, state?: 'ready'|'expired'|'already_handled'}
     */
    public static function lookupByToken(string $token): array
    {
        if ($token === '') {
            return ['found' => false];
        }

        $stmt = Db::pdo()->prepare('SELECT id, status, confirm_token_expires_at FROM cm_contacts WHERE confirm_token = :token');
        $stmt->execute(['token' => $token]);
        $contact = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($contact === false) {
            return ['found' => false];
        }

        $contactId = (int) $contact['id'];

        if ($contact['status'] !== 'pending') {
            return ['found' => true, 'contact_id' => $contactId, 'state' => 'already_handled'];
        }

        $expiresAt = $contact['confirm_token_expires_at'];

        if ($expiresAt !== null && strtotime((string) $expiresAt) < time()) {
            return ['found' => true, 'contact_id' => $contactId, 'state' => 'expired'];
        }

        return ['found' => true, 'contact_id' => $contactId, 'state' => 'ready'];
    }

    /**
     * The confirm.php POST action. One-time use: the token is cleared on
     * success so a replayed POST can't re-confirm (it'll report
     * 'already_handled' instead — harmless).
     *
     * @return array{ok: bool, reason?: string, contact_id?: int}
     */
    public static function confirm(string $token, string $ip): array
    {
        if ($token === '') {
            return ['ok' => false, 'reason' => 'not_found'];
        }

        $pdo = Db::pdo();
        $stmt = $pdo->prepare('SELECT id, status, confirm_token_expires_at FROM cm_contacts WHERE confirm_token = :token');
        $stmt->execute(['token' => $token]);
        $contact = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($contact === false) {
            return ['ok' => false, 'reason' => 'not_found'];
        }

        $contactId = (int) $contact['id'];

        if ($contact['status'] !== 'pending') {
            return ['ok' => false, 'reason' => 'already_handled', 'contact_id' => $contactId];
        }

        $expiresAt = $contact['confirm_token_expires_at'];

        if ($expiresAt !== null && strtotime((string) $expiresAt) < time()) {
            return ['ok' => false, 'reason' => 'expired', 'contact_id' => $contactId];
        }

        ContactStatus::transition($contactId, ContactStatus::ACTIVE);
        $pdo->prepare(
            'UPDATE cm_contacts SET confirmed_at = NOW(), confirm_ip = :ip, confirm_token = NULL, confirm_token_expires_at = NULL WHERE id = :id',
        )->execute(['ip' => $ip, 'id' => $contactId]);

        ProHooks::enrollAutoresponder($contactId);
        ProHooks::dispatchRule('contact.subscribed', $contactId, ['source' => 'double_opt_in']);
        self::emitConfirmedEvent($contactId);

        return ['ok' => true, 'contact_id' => $contactId];
    }

    private static function emitConfirmedEvent(int $contactId): void
    {
        try {
            $stmt = Db::pdo()->prepare('SELECT id, email, name, tags, status, consent_source FROM cm_contacts WHERE id = :id');
            $stmt->execute(['id' => $contactId]);
            $contact = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($contact === false) {
                return;
            }

            $tags = Json::decode((string) ($contact['tags'] ?? '[]'));
            ProHooks::enqueueWebhook('contact.confirmed', [
                'contact' => [
                    'id' => (int) $contact['id'],
                    'email' => (string) $contact['email'],
                    'name' => (string) ($contact['name'] ?? ''),
                    'tags' => is_array($tags) ? $tags : [],
                    'groups' => ContactGroups::forContacts([$contactId])[$contactId] ?? [],
                    'status' => (string) $contact['status'],
                    'source' => (string) ($contact['consent_source'] ?? 'unknown'),
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('[DoubleOptInService] webhook enqueue failed: ' . $e->getMessage());
        }
    }

    /**
     * @return array{ok: bool, reason?: string}
     */
    public static function resend(int $contactId): array
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare("SELECT id FROM cm_contacts WHERE id = :id AND status = 'pending'");
        $stmt->execute(['id' => $contactId]);

        if ($stmt->fetchColumn() === false) {
            return ['ok' => false, 'reason' => 'not_pending'];
        }

        // A 'pending' contact can only ever have the confirmation email
        // queued for it (campaigns/schedules/autoresponders all filter
        // status='active') — so any recent queue row for this contact IS
        // a recent confirmation send, no subject matching needed.
        $cooldownStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM cm_email_queue WHERE contact_id = :id AND created_at > :since',
        );
        $cooldownStmt->execute([
            'id' => $contactId,
            'since' => gmdate('Y-m-d H:i:s', time() - self::RESEND_COOLDOWN_MINUTES * 60),
        ]);

        if ((int) $cooldownStmt->fetchColumn() > 0) {
            return ['ok' => false, 'reason' => 'rate_limited'];
        }

        $pdo->prepare('UPDATE cm_contacts SET confirm_token = :token, confirm_token_expires_at = :expires WHERE id = :id')->execute([
            'token' => Uuid::v4(),
            'expires' => gmdate('Y-m-d H:i:s', time() + self::TOKEN_TTL_DAYS * 86400),
            'id' => $contactId,
        ]);

        self::queueConfirmation($contactId);

        return ['ok' => true];
    }

    /**
     * Housekeeping: contacts stuck 'pending'
     * for more than 30 days without confirming are erased (data
     * minimization), including their email logs — mirrors the GDPR
     * permanent-delete path's scope, minus needing the double-confirmation
     * UI step since this is an automated sweep of contacts nobody has
     * actually engaged with yet.
     */
    public static function pruneStalePending(int $days = self::PENDING_MAX_AGE_DAYS): int
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare("SELECT id FROM cm_contacts WHERE status = 'pending' AND consent_at < :threshold");
        $stmt->execute(['threshold' => gmdate('Y-m-d H:i:s', time() - $days * 86400)]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        if ($ids === []) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $pdo->prepare("DELETE FROM cm_email_logs WHERE contact_id IN ({$placeholders})")->execute($ids);
        $pdo->prepare("DELETE FROM cm_contacts WHERE id IN ({$placeholders})")->execute($ids);

        return count($ids);
    }

    private static function defaultSmtpProfileId(): ?int
    {
        $id = Db::pdo()->query('SELECT id FROM cm_smtp_profiles ORDER BY is_default DESC, id ASC LIMIT 1')->fetchColumn();

        return $id !== false ? (int) $id : null;
    }
}
