<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Db;
use App\Lib\Edition;
use App\Lib\Json;
use App\Lib\ProHooks;
use PDO;

/**
 * Campaign draft creation + queueing. Template rendering
 * happens per-recipient HERE, at queueing time — the worker just sends
 * bytes already stored in cm_email_queue (Architecture Decision: "Template
 * rendering: Per-penerima saat queueing").
 */
final class CampaignService
{
    public const QUEUE_INSERT_BATCH = 100;
    public const ASYNC_THRESHOLD = 500;

    /** Seconds past `evaluate_after` after which an undelivered A/B sample stops blocking the evaluation. */
    private const AB_SAMPLE_GRACE_SEC = 86400;

    /** A resend or A/B winner due this long before a paused install resumes is cancelled instead of run late. */
    private const PAUSE_STALE_SEC = 86400;

    /**
     * POST /api/campaigns. `utm` is snapshotted into utm_params (migration 0010).
     * Optional auto_resend metadata is stored with the campaign and consumed
     * by runDueResends() after the parent campaign completes.
     *
     * @param array<string,mixed> $input
     * @return array{campaignId: int}
     * @throws \InvalidArgumentException
     * @throws TemplateNotFoundException
     */
    public static function createDraft(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $templateId = isset($input['template_id']) && $input['template_id'] !== '' ? (string) $input['template_id'] : null;
        $customSubject = isset($input['custom_subject']) && $input['custom_subject'] !== '' ? (string) $input['custom_subject'] : null;
        $customMessage = isset($input['custom_message']) && $input['custom_message'] !== '' ? (string) $input['custom_message'] : null;
        $smtpProfileId = (int) ($input['smtp_profile_id'] ?? 0);

        if ($name === '') {
            throw new \InvalidArgumentException('name is required');
        }

        if ($templateId === null && ($customSubject === null || $customMessage === null)) {
            throw new \InvalidArgumentException('either template_id or both custom_subject and custom_message are required');
        }

        if ($smtpProfileId <= 0) {
            throw new \InvalidArgumentException('smtp_profile_id is required');
        }

        $pdo = Db::pdo();
        $templateLabel = 'Custom';

        if ($templateId !== null) {
            $stmt = $pdo->prepare('SELECT name FROM cm_email_templates WHERE id = :id');
            $stmt->execute(['id' => $templateId]);
            $name2 = $stmt->fetchColumn();

            if ($name2 === false) {
                throw new TemplateNotFoundException("Template '{$templateId}' not found");
            }

            $templateLabel = (string) $name2;
        }

        $utmInput = $input['utm'] ?? null;
        $utmParams = null;

        if (is_array($utmInput)) {
            if (($utmInput['enabled'] ?? true) === false) {
                $utmParams = ['enabled' => false];
            } else {
                $defaultUtm = self::getDefaultUtm();
                $utmParams = [
                    'enabled' => true,
                    'source' => !empty($utmInput['source']) ? (string) $utmInput['source'] : ($defaultUtm['source'] ?? 'newsletter'),
                    'medium' => !empty($utmInput['medium']) ? (string) $utmInput['medium'] : ($defaultUtm['medium'] ?? 'email'),
                    'campaign' => !empty($utmInput['campaign']) ? (string) $utmInput['campaign'] : self::slugify($name),
                    'content' => !empty($utmInput['content']) ? (string) $utmInput['content'] : ($templateId ?? 'custom'),
                    'term' => !empty($utmInput['term']) ? (string) $utmInput['term'] : null,
                ];
            }
        } else {
            $defaultUtm = self::getDefaultUtm();
            if (($defaultUtm['enabled'] ?? true) !== false) {
                $utmParams = [
                    'enabled' => true,
                    'source' => $defaultUtm['source'] ?? 'newsletter',
                    'medium' => $defaultUtm['medium'] ?? 'email',
                    'campaign' => self::slugify($name),
                    'content' => $templateId ?? 'custom',
                    'term' => null,
                ];
            }
        }

        $origin = (string) ($input['origin'] ?? 'manual');
        $scheduleId = isset($input['schedule_id']) && (int) $input['schedule_id'] > 0 ? (int) $input['schedule_id'] : null;
        $parentCampaignId = isset($input['parent_campaign_id']) && (int) $input['parent_campaign_id'] > 0 ? (int) $input['parent_campaign_id'] : null;
        $autoResend = self::normalizeAutoResend($input['auto_resend'] ?? null);
        $abTest = self::normalizeAbTest($input['ab_test'] ?? null, $customSubject, $templateId, $pdo);

        $insert = $pdo->prepare(
            'INSERT INTO cm_campaigns (name, template_id, template_label, smtp_profile_id, custom_subject, custom_message, status, origin, schedule_id, parent_campaign_id, auto_resend, utm_params, ab_test)
             VALUES (:name, :template_id, :template_label, :smtp_profile_id, :custom_subject, :custom_message, \'draft\', :origin, :schedule_id, :parent_campaign_id, :auto_resend, :utm_params, :ab_test)',
        );
        $campaignId = Db::transaction(function () use ($insert, $name, $templateId, $templateLabel, $smtpProfileId, $customSubject, $customMessage, $origin, $scheduleId, $parentCampaignId, $autoResend, $utmParams, $abTest, $pdo): int {
            $insert->execute([
                'name' => $name,
                'template_id' => $templateId,
                'template_label' => $templateLabel,
                'smtp_profile_id' => $smtpProfileId,
                'custom_subject' => $customSubject,
                'custom_message' => $customMessage,
                'origin' => $origin,
                'schedule_id' => $scheduleId,
                'parent_campaign_id' => $parentCampaignId,
                'auto_resend' => $autoResend !== null ? Json::encode($autoResend) : null,
                'utm_params' => $utmParams !== null ? Json::encode($utmParams) : null,
                'ab_test' => $abTest !== null ? Json::encode($abTest) : null,
            ]);

            return (int) $pdo->lastInsertId();
        });

        return ['campaignId' => $campaignId];
    }

    /**
     * POST /api/campaigns/:id/send. Resolves the effective recipient set
     * ONCE here (status='active' AND, if skipAlreadyReceived, not already
     * sent this template per cm_email_logs) — a frozen snapshot, not
     * re-evaluated later. <=500 effective recipients: queued fully,
     * synchronously, in batches of 100. >500: NOTHING is queued here — the
     * campaign is persisted `sending`/`queueing_done=0` with the resolved
     * id list snapshotted into segment_filter, and continueQueueing()
     * finishes materializing it across later worker invocations (endpoint
     * response must stay <10s).
     *
     * @param array{contactIds?: int[], filter?: array{tags?: string[], groupIds?: int[], search?: ?string}, skipAlreadyReceived?: bool, skip_already_received?: bool} $recipientSpec
     * @return array{campaignId: int, queuedCount: int, skippedCount: int, status: string}
     * @throws CampaignNotFoundException
     * @throws CampaignNotDraftException
     * @throws NoEffectiveRecipientsException
     * @throws MissingUnsubscribeException while the SES relay is in use and the body lacks the unsubscribe tag
     */
    public static function queueCampaign(int $campaignId, array $recipientSpec): array
    {
        $pdo = Db::pdo();
        $campaign = self::loadCampaign($pdo, $campaignId);

        if ($campaign['status'] !== 'draft') {
            throw new CampaignNotDraftException("Campaign {$campaignId} is not a draft (status: {$campaign['status']})");
        }

        // Through the SES relay every email must be able to carry the unsubscribe link. Checked before
        // anything is resolved or queued so a refusal has no side effects.
        if (SesCompliancePolicy::isEnforced()
            && !TemplateEngine::hasUnsubscribeLink((string) self::resolveTemplate($pdo, $campaign)['html_body'])) {
            throw new MissingUnsubscribeException('This email body has no unsubscribe link placeholder.');
        }

        // The compose UI and API callers send snake_case `skip_already_received`; honour it too — before this
        // it was silently ignored and the default (skip = true) always applied.
        $skipAlreadyReceived = filter_var(
            $recipientSpec['skipAlreadyReceived'] ?? $recipientSpec['skip_already_received'] ?? true,
            FILTER_VALIDATE_BOOLEAN,
        );
        [$rawIds, $effectiveIds] = self::resolveRecipients($pdo, $recipientSpec, $skipAlreadyReceived, $campaign['template_id']);

        if ($effectiveIds === []) {
            throw new NoEffectiveRecipientsException('All selected recipients already received this template, or none matched');
        }

        $skippedCount = count($rawIds) - count($effectiveIds);
        $effectiveCount = count($effectiveIds);

        $rawAb = $campaign['ab_test'] ?? null;
        $ab = is_string($rawAb) ? Json::decode($rawAb) : null;
        // A draft stored while A/B testing was on keeps its settings; where the capability is off nothing would pick the winner,
        // so the campaign goes to everyone as an ordinary one.
        $isAbTest = is_array($ab) && !empty($ab['enabled']) && Edition::can('ab_testing');

        if ($isAbTest && $effectiveCount >= 2) {
            $samplePct = max(10, min(50, (int) ($ab['sample_percentage'] ?? 20)));
            $perVariant = max(1, (int) floor(($effectiveCount * $samplePct) / 200));
            if ($perVariant * 2 > $effectiveCount) {
                $perVariant = (int) floor($effectiveCount / 2);
            }

            $shuffledIds = $effectiveIds;
            shuffle($shuffledIds);

            $variantAIds = array_slice($shuffledIds, 0, $perVariant);
            $variantBIds = array_slice($shuffledIds, $perVariant, $perVariant);
            $remainderIds = array_slice($shuffledIds, $perVariant * 2);

            $template = self::resolveTemplateForSending($pdo, $campaign);
            $subjectA = !empty($ab['variant_a_subject']) ? (string) $ab['variant_a_subject'] : (string) $template['subject'];
            $subjectB = (string) $ab['variant_b_subject'];

            $waitHours = max(1, min(72, (int) ($ab['wait_hours'] ?? 4)));
            // A sample above the synchronous threshold is not rendered and inserted inside this request (50% of a large
            // list is tens of thousands of rows): the worker queues it, and the evaluation clock starts when it is done.
            $deferSample = $perVariant * 2 > self::ASYNC_THRESHOLD;

            $ab['status'] = 'testing';
            $ab['variant_a_subject'] = $subjectA;
            $ab['sample_a_count'] = count($variantAIds);
            $ab['sample_b_count'] = count($variantBIds);
            $ab['remainder_count'] = count($remainderIds);
            $ab['test_started_at'] = gmdate('c');

            if ($deferSample) {
                $ab['evaluate_after'] = '';
                $segmentFilter = [
                    'contactIds' => array_values($remainderIds),
                    'ab_phase' => 'queueing_sample',
                    'ab_sample' => ['A' => array_values($variantAIds), 'B' => array_values($variantBIds)],
                ];
                $queueingDone = 0;
            } else {
                self::insertQueueRows($pdo, $campaign, $variantAIds, $subjectA, 'A');
                self::insertQueueRows($pdo, $campaign, $variantBIds, $subjectB, 'B');
                $ab['evaluate_after'] = gmdate('c', time() + ($waitHours * 3600));
                $segmentFilter = [
                    'contactIds' => array_values($remainderIds),
                    'ab_phase' => ($remainderIds === [] ? 'completed' : 'awaiting_winner'),
                ];
                $queueingDone = $remainderIds === [] ? 1 : 0;
            }

            $update = $pdo->prepare(
                "UPDATE cm_campaigns SET status = 'sending', recipient_count = :count, queueing_done = :queueing_done,
                    segment_filter = :segment_filter, ab_test = :ab_test, sent_at = NOW() WHERE id = :id",
            );
            $update->execute([
                'count' => $effectiveCount,
                'queueing_done' => $queueingDone,
                'segment_filter' => Json::encode($segmentFilter),
                'ab_test' => Json::encode($ab),
                'id' => $campaignId,
            ]);

            return [
                'campaignId' => $campaignId,
                'queuedCount' => $deferSample ? 0 : count($variantAIds) + count($variantBIds),
                'skippedCount' => $skippedCount,
                'status' => 'sending',
            ];
        }

        if ($isAbTest && $effectiveCount < 2) {
            $ab['status'] = 'fallback_single';
            $pdo->prepare('UPDATE cm_campaigns SET ab_test = :ab WHERE id = :id')->execute([
                'ab' => Json::encode($ab),
                'id' => $campaignId,
            ]);
        }

        if ($effectiveCount <= self::ASYNC_THRESHOLD) {
            self::insertQueueRows($pdo, $campaign, $effectiveIds);

            $update = $pdo->prepare(
                "UPDATE cm_campaigns SET status = 'sending', recipient_count = :count, queueing_done = 1, sent_at = NOW() WHERE id = :id",
            );
            $update->execute(['count' => $effectiveCount, 'id' => $campaignId]);

            return ['campaignId' => $campaignId, 'queuedCount' => $effectiveCount, 'skippedCount' => $skippedCount, 'status' => 'sending'];
        }

        // >500: freeze the resolved id set for continueQueueing() to consume incrementally.
        $update = $pdo->prepare(
            "UPDATE cm_campaigns SET status = 'sending', recipient_count = :count, queueing_done = 0,
                segment_filter = :segment_filter, sent_at = NOW() WHERE id = :id",
        );
        $update->execute([
            'count' => $effectiveCount,
            'segment_filter' => Json::encode(['contactIds' => $effectiveIds]),
            'id' => $campaignId,
        ]);

        return ['campaignId' => $campaignId, 'queuedCount' => 0, 'skippedCount' => $skippedCount, 'status' => 'sending'];
    }

    /**
     * Called by WorkerRunner every invocation for every campaign with
     * queueing_done=0. Re-reads the FROZEN id list from segment_filter
     * (never re-evaluates the original filter/tags live: the snapshot IS
     * the target set), excludes contact_ids already materialized into
     * cm_email_queue for this campaign_id (idempotent across invocations:
     * no double-insert if a previous invocation ran out of budget
     * mid-campaign), inserts the remainder up to its time budget.
     */
    public static function continueQueueing(int $budgetSec = 10): void
    {
        $deadline = time() + $budgetSec;
        $pdo = Db::pdo();

        $stmt = $pdo->query("SELECT id FROM cm_campaigns WHERE queueing_done = 0 AND status = 'sending'");
        $campaignIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($campaignIds as $campaignId) {
            if (time() >= $deadline) {
                break;
            }

            self::continueQueueingOneCampaign($pdo, (int) $campaignId, $deadline);
        }
    }

    /**
     * The name of the database lock that lets one run at a time queue a campaign. Locks are shared by every database of the
     * server, so the name carries a short digest of this database's name.
     */
    public static function queueingLockName(PDO $pdo, int $campaignId): string
    {
        $database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

        return 'ms_queueing_' . substr(md5($database), 0, 12) . '_' . $campaignId;
    }

    /**
     * One run at a time per campaign. What is still to be queued is worked out from what the queue table already holds, and the
     * table has no unique key per recipient, so two runs that overlap (a worker that outlived the lifetime of the worker lock,
     * a second worker path, or a run that starts while the database still finishes an INSERT of a killed one) would queue the
     * same recipients twice. The lock belongs to the database session: it is gone when the run ends or its process dies, and a
     * run that finds it taken leaves the campaign to the next one (queueing_done stays 0, as it does when the budget runs out).
     */
    private static function continueQueueingOneCampaign(PDO $pdo, int $campaignId, int $deadline): void
    {
        $lock = self::queueingLockName($pdo, $campaignId);
        $taken = $pdo->prepare('SELECT GET_LOCK(:name, 0)');
        $taken->execute(['name' => $lock]);
        if ((int) $taken->fetchColumn() !== 1) {
            return;
        }

        try {
            self::continueQueueingLocked($pdo, $campaignId, $deadline);
        } finally {
            $release = $pdo->prepare('SELECT RELEASE_LOCK(:name)');
            $release->execute(['name' => $lock]);
            $release->fetchColumn();
        }
    }

    private static function continueQueueingLocked(PDO $pdo, int $campaignId, int $deadline): void
    {
        $campaign = self::loadCampaign($pdo, $campaignId);
        $snapshot = Json::decode((string) ($campaign['segment_filter'] ?? '{}'));
        $targetIds = is_array($snapshot) && is_array($snapshot['contactIds'] ?? null) ? $snapshot['contactIds'] : [];
        $abPhase = is_array($snapshot) ? ($snapshot['ab_phase'] ?? null) : null;

        if ($abPhase === 'queueing_sample' && is_array($snapshot)) {
            self::continueAbSample($pdo, $campaign, $snapshot, $deadline);

            return;
        }

        if ($abPhase === 'awaiting_winner') {
            return;
        }

        if ($targetIds === []) {
            $pdo->prepare('UPDATE cm_campaigns SET queueing_done = 1 WHERE id = :id')->execute(['id' => $campaignId]);

            return;
        }

        $alreadyQueuedStmt = $pdo->prepare('SELECT contact_id FROM cm_email_queue WHERE campaign_id = :id');
        $alreadyQueuedStmt->execute(['id' => $campaignId]);
        $alreadyQueued = array_map('intval', $alreadyQueuedStmt->fetchAll(PDO::FETCH_COLUMN));

        $remaining = array_values(array_diff($targetIds, $alreadyQueued));

        if ($remaining === []) {
            $pdo->prepare('UPDATE cm_campaigns SET queueing_done = 1 WHERE id = :id')->execute(['id' => $campaignId]);

            return;
        }

        $subjectOverride = null;
        $abVariant = null;
        if ($abPhase === 'rolling_out_winner') {
            $rawAb = $campaign['ab_test'];
            $ab = is_string($rawAb) ? Json::decode($rawAb) : [];
            $subjectOverride = (string) ($ab['winning_subject'] ?? '');
            $abVariant = 'winner';
        }

        foreach (array_chunk($remaining, self::QUEUE_INSERT_BATCH) as $chunk) {
            if (time() >= $deadline) {
                return; // queueing_done stays 0: next invocation picks up where this left off
            }

            self::insertQueueRows($pdo, $campaign, $chunk, $subjectOverride, $abVariant);
        }

        $pdo->prepare('UPDATE cm_campaigns SET queueing_done = 1 WHERE id = :id')->execute(['id' => $campaignId]);
    }

    /**
     * Queues the A/B test sample that startCampaign() deferred to the worker. Idempotent and resumable (rows already
     * queued are skipped); the evaluation clock starts only when both variants are fully queued.
     *
     * @param array<string,mixed> $campaign
     * @param array<string,mixed> $snapshot decoded segment_filter
     */
    private static function continueAbSample(PDO $pdo, array $campaign, array $snapshot, int $deadline): void
    {
        $campaignId = (int) $campaign['id'];
        $ab = is_string($campaign['ab_test'] ?? null) ? Json::decode((string) $campaign['ab_test']) : [];
        $ab = is_array($ab) ? $ab : [];
        $sample = is_array($snapshot['ab_sample'] ?? null) ? $snapshot['ab_sample'] : [];

        $queuedStmt = $pdo->prepare('SELECT contact_id FROM cm_email_queue WHERE campaign_id = :id');
        $queuedStmt->execute(['id' => $campaignId]);
        $queued = array_flip(array_map('intval', $queuedStmt->fetchAll(PDO::FETCH_COLUMN)));

        $subjects = [
            'A' => (string) ($ab['variant_a_subject'] ?? ''),
            'B' => (string) ($ab['variant_b_subject'] ?? ''),
        ];
        foreach (['A', 'B'] as $variant) {
            $ids = is_array($sample[$variant] ?? null) ? $sample[$variant] : [];
            $remaining = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => !isset($queued[$id])));
            foreach (array_chunk($remaining, self::QUEUE_INSERT_BATCH) as $chunk) {
                if (time() >= $deadline) {
                    return; // the next invocation continues where this one stopped
                }
                self::insertQueueRows($pdo, $campaign, $chunk, $subjects[$variant], $variant);
            }
        }

        $remainder = is_array($snapshot['contactIds'] ?? null) ? $snapshot['contactIds'] : [];
        $waitHours = max(1, min(72, (int) ($ab['wait_hours'] ?? 4)));
        $ab['evaluate_after'] = gmdate('c', time() + ($waitHours * 3600));
        $snapshot['ab_phase'] = $remainder === [] ? 'completed' : 'awaiting_winner';
        unset($snapshot['ab_sample']);

        $pdo->prepare('UPDATE cm_campaigns SET ab_test = :ab, segment_filter = :sf, queueing_done = :done WHERE id = :id')->execute([
            'ab' => Json::encode($ab),
            'sf' => Json::encode($snapshot),
            'done' => $remainder === [] ? 1 : 0,
            'id' => $campaignId,
        ]);
    }

    /**
     * @param array<string,mixed> $campaign
     * @param int[] $contactIds
     */
    private static function insertQueueRows(PDO $pdo, array $campaign, array $contactIds, ?string $subjectOverride = null, ?string $abVariant = null): void
    {
        $template = self::resolveTemplateForSending($pdo, $campaign);
        if ($subjectOverride !== null && $subjectOverride !== '') {
            $template['subject'] = $subjectOverride;
        }

        foreach (array_chunk($contactIds, self::QUEUE_INSERT_BATCH) as $chunk) {
            $rows = [];

            foreach (self::fetchContacts($pdo, $chunk) as $contact) {
                $rendered = TemplateEngine::render($template, $contact);
                $rows[] = [
                    'campaign_id' => $campaign['id'],
                    'contact_id' => $contact['id'],
                    'smtp_profile_id' => $campaign['smtp_profile_id'],
                    'to_email' => $contact['email'],
                    'subject' => $rendered['subject'],
                    'html_body' => $rendered['html'],
                    'ab_variant' => $abVariant,
                ];
            }

            if ($rows === []) {
                continue;
            }

            self::batchInsertQueue($pdo, $rows);
        }
    }

    /**
     * @param array<int, array<string,mixed>> $rows
     */
    private static function batchInsertQueue(PDO $pdo, array $rows): void
    {
        $placeholders = [];
        $values = [];

        foreach ($rows as $i => $row) {
            $placeholders[] = "(:campaign_id{$i}, :contact_id{$i}, :smtp_profile_id{$i}, :to_email{$i}, :subject{$i}, :html_body{$i}, :ab_variant{$i}, 'pending')";
            $values["campaign_id{$i}"] = $row['campaign_id'];
            $values["contact_id{$i}"] = $row['contact_id'];
            $values["smtp_profile_id{$i}"] = $row['smtp_profile_id'];
            $values["to_email{$i}"] = $row['to_email'];
            $values["subject{$i}"] = $row['subject'];
            $values["html_body{$i}"] = $row['html_body'];
            $values["ab_variant{$i}"] = $row['ab_variant'] ?? null;
        }

        $sql = 'INSERT INTO cm_email_queue (campaign_id, contact_id, smtp_profile_id, to_email, subject, html_body, ab_variant, status) VALUES '
            . implode(', ', $placeholders);
        $pdo->prepare($sql)->execute($values);
    }

    /**
     * @param array<string,mixed> $campaign
     * @return array{subject: string, html_body: string}
     */
    private static function resolveTemplate(PDO $pdo, array $campaign): array
    {
        if (!empty($campaign['custom_subject']) || !empty($campaign['custom_message'])) {
            return [
                'subject' => (string) ($campaign['custom_subject'] ?? ''),
                'html_body' => (string) ($campaign['custom_message'] ?? ''),
            ];
        }

        if ($campaign['template_id'] !== null) {
            $stmt = $pdo->prepare('SELECT subject, html_body FROM cm_email_templates WHERE id = :id');
            $stmt->execute(['id' => $campaign['template_id']]);
            $row = $stmt->fetch();

            if ($row !== false) {
                return ['subject' => $row['subject'], 'html_body' => $row['html_body']];
            }
        }

        return ['subject' => (string) ($campaign['custom_subject'] ?? ''), 'html_body' => (string) ($campaign['custom_message'] ?? '')];
    }

    /**
     * The template for a message that is about to be queued. resolveTemplate() falls back to an empty body when the
     * template is gone, which is fine for showing an old report but would put blank messages (just the footer) in the
     * queue for the rest of an audience when a template is deleted between the sample and the winner of an A/B test.
     *
     * @param array<string,mixed> $campaign
     *
     * @return array{subject: string, html_body: string}
     */
    private static function resolveTemplateForSending(PDO $pdo, array $campaign): array
    {
        $template = self::resolveTemplate($pdo, $campaign);

        if ($campaign['template_id'] !== null
            && empty($campaign['custom_subject']) && empty($campaign['custom_message'])
            && trim((string) $template['html_body']) === ''
        ) {
            throw new TemplateNotFoundException("Template '{$campaign['template_id']}' of campaign {$campaign['id']} no longer exists");
        }

        return ['subject' => (string) $template['subject'], 'html_body' => (string) $template['html_body']];
    }

    /**
     * @param int[] $ids
     * @return array<int, array<string,mixed>>
     */
    private static function fetchContacts(PDO $pdo, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        // Every queue insert goes through here, including the A/B winner rollout and the chunked continuation, which work
        // from an id list frozen hours earlier: a contact who unsubscribed or was suppressed since must not be queued.
        $stmt = $pdo->prepare("SELECT id, email, name, custom_fields FROM cm_contacts WHERE id IN ({$placeholders}) AND status = 'active'");
        $stmt->execute(array_values($ids));
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['custom_fields'] = is_string($row['custom_fields']) ? (json_decode($row['custom_fields'], true) ?? []) : [];
        }

        return $rows;
    }

    /**
     * $rawIds is the originally-requested/matched set BEFORE any exclusion
     * (for `contactIds`: the literal input, regardless of status; for
     * `filter`: every contact matching tags/search, regardless of status)
     * — this is what makes `skippedCount = count(rawIds) - count(effectiveIds)`
     * in queueCampaign() actually mean "skipped for any reason" (non-active
     * OR already-received), not just the dedup half of it.
     *
     * @param array{contactIds?: int[], filter?: array<string, mixed>} $recipientSpec
     * @return array{0: int[], 1: int[]} [rawIds, effectiveIds]
     */
    public static function resolveRecipients(PDO $pdo, array $recipientSpec, bool $skipAlreadyReceived, ?string $templateId): array
    {
        if (!empty($recipientSpec['contactIds'])) {
            $rawIds = array_values(array_unique(array_map('intval', $recipientSpec['contactIds'])));
        } else {
            $filter = $recipientSpec['filter'] ?? [];
            $where = [];
            $bind = [];

            if (!empty($filter['tags'])) {
                $tagConditions = [];

                foreach (array_values($filter['tags']) as $i => $tag) {
                    $tagConditions[] = "JSON_CONTAINS(tags, JSON_QUOTE(:tag{$i}))";
                    $bind["tag{$i}"] = $tag;
                }

                $where[] = '(' . implode(' OR ', $tagConditions) . ')';
            }

            // Exclude tags filter (NOT within excludeTags, AND with other conditions)
            $excludeTags = $filter['excludeTags'] ?? $filter['exclude_tags'] ?? null;
            if (!empty($excludeTags)) {
                $exTagList = is_array($excludeTags) ? $excludeTags : [$excludeTags];
                $exTagConditions = [];

                foreach (array_values($exTagList) as $i => $tag) {
                    $tagStr = trim((string) $tag);
                    if ($tagStr !== '') {
                        // COALESCE: `tags` is NULL for a contact without any tag and NOT (NULL) is NULL, which used to
                        // drop every untagged contact from the audience as soon as a tag was excluded.
                        $exTagConditions[] = "COALESCE(JSON_CONTAINS(tags, JSON_QUOTE(:ex_tag{$i})), 0)";
                        $bind["ex_tag{$i}"] = $tagStr;
                    }
                }

                if ($exTagConditions !== []) {
                    $where[] = 'NOT (' . implode(' OR ', $exTagConditions) . ')';
                }
            }

            // Group filter (OR within groups, AND with tags/search). A non-empty groupIds that normalizes
            // to nothing valid must match NO ONE — never silently widen to "everyone".
            if (!empty($filter['groupIds'])) {
                $groupIds = \App\Lib\ContactGroups::normalizeIds($filter['groupIds']);

                if ($groupIds === []) {
                    $where[] = '1 = 0';
                } else {
                    $groupPh = [];

                    foreach ($groupIds as $i => $gid) {
                        $groupPh[] = ":grp{$i}";
                        $bind["grp{$i}"] = $gid;
                    }

                    $where[] = 'EXISTS (SELECT 1 FROM cm_contact_groups cg WHERE cg.contact_id = cm_contacts.id AND cg.group_id IN (' . implode(',', $groupPh) . '))';
                }
            }

            // Exclude groups filter (NOT IN excluded groups)
            $rawExcludeGroupIds = $filter['excludeGroupIds'] ?? $filter['exclude_group_ids'] ?? null;
            if (!empty($rawExcludeGroupIds)) {
                $excludeGroupIds = \App\Lib\ContactGroups::normalizeIds(
                    is_array($rawExcludeGroupIds) ? $rawExcludeGroupIds : [$rawExcludeGroupIds]
                );

                if ($excludeGroupIds !== []) {
                    $exGroupPh = [];

                    foreach ($excludeGroupIds as $i => $gid) {
                        $exGroupPh[] = ":ex_grp{$i}";
                        $bind["ex_grp{$i}"] = $gid;
                    }

                    $where[] = 'NOT EXISTS (SELECT 1 FROM cm_contact_groups cg WHERE cg.contact_id = cm_contacts.id AND cg.group_id IN (' . implode(',', $exGroupPh) . '))';
                }
            }

            if (!empty($filter['search'])) {
                $where[] = '(email LIKE :search_email OR name LIKE :search_name)';
                $bind['search_email'] = '%' . $filter['search'] . '%';
                $bind['search_name'] = '%' . $filter['search'] . '%';
            }

            $sql = 'SELECT id FROM cm_contacts' . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '');
            $stmt = $pdo->prepare($sql);
            $stmt->execute($bind);
            $rawIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        }

        if ($rawIds === []) {
            return [[], []];
        }

        $placeholders = implode(',', array_fill(0, count($rawIds), '?'));
        $activeStmt = $pdo->prepare("SELECT id FROM cm_contacts WHERE id IN ({$placeholders}) AND status = 'active'");
        $activeStmt->execute($rawIds);
        $activeIds = array_map('intval', $activeStmt->fetchAll(PDO::FETCH_COLUMN));

        if (!$skipAlreadyReceived || $templateId === null || $activeIds === []) {
            return [$rawIds, $activeIds];
        }

        $activePlaceholders = implode(',', array_fill(0, count($activeIds), '?'));
        $receivedStmt = $pdo->prepare(
            "SELECT DISTINCT contact_id FROM cm_email_logs WHERE template_id = ? AND contact_id IN ({$activePlaceholders})",
        );
        $receivedStmt->execute([$templateId, ...$activeIds]);
        $alreadyReceived = array_map('intval', $receivedStmt->fetchAll(PDO::FETCH_COLUMN));

        return [$rawIds, array_values(array_diff($activeIds, $alreadyReceived))];
    }

    /**
     * GET /api/campaigns. List with filtering, pagination, and origin tracking.
     *
     * @param array{status?: ?string, origin?: ?string, search?: ?string, date_from?: ?string, date_to?: ?string} $filter
     * @return array{data: array<int, array<string,mixed>>, total: int, page: int, limit: int}
     */
    public static function getCampaignsList(array $filter = [], int $page = 1, int $limit = 10): array
    {
        $pdo = Db::pdo();
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $where = [];
        $bind = [];

        if (!empty($filter['status']) && $filter['status'] !== 'all') {
            $where[] = 'status = :status';
            $bind['status'] = (string) $filter['status'];
        }

        if (!empty($filter['origin']) && $filter['origin'] !== 'all') {
            $where[] = 'origin = :origin';
            $bind['origin'] = (string) $filter['origin'];
        }

        if (!empty($filter['search'])) {
            $where[] = '(name LIKE :search_name OR template_label LIKE :search_tpl)';
            $bind['search_name'] = '%' . $filter['search'] . '%';
            $bind['search_tpl'] = '%' . $filter['search'] . '%';
        }

        if (!empty($filter['date_from'])) {
            $where[] = 'created_at >= :date_from';
            $bind['date_from'] = $filter['date_from'] . ' 00:00:00';
        }

        if (!empty($filter['date_to'])) {
            $where[] = 'created_at <= :date_to';
            $bind['date_to'] = $filter['date_to'] . ' 23:59:59';
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM cm_campaigns' . $whereSql);
        $countStmt->execute($bind);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT c.id, c.name, c.template_id, c.template_label, c.smtp_profile_id, c.recipient_count,
                       c.sent_count, c.failed_count, c.status, c.segment_filter, c.queueing_done,
                       c.schedule_id, c.origin, c.parent_campaign_id, c.auto_resend, c.utm_params, c.ab_test, c.created_at, c.sent_at, c.completed_at,
                       (SELECT COUNT(DISTINCT el.contact_id) FROM cm_email_logs el WHERE el.campaign_id = c.id AND el.opened_at IS NOT NULL) AS opened_count,
                       (SELECT COUNT(DISTINCT el.contact_id) FROM cm_email_logs el WHERE el.campaign_id = c.id AND el.clicked_at IS NOT NULL) AS clicked_count
                FROM cm_campaigns c{$whereSql}
                ORDER BY c.id DESC LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        foreach ($bind as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['smtp_profile_id'] = (int) $row['smtp_profile_id'];
            $row['recipient_count'] = (int) $row['recipient_count'];
            $row['sent_count'] = (int) $row['sent_count'];
            $row['failed_count'] = (int) $row['failed_count'];
            $row['opened_count'] = (int) ($row['opened_count'] ?? 0);
            $row['clicked_count'] = (int) ($row['clicked_count'] ?? 0);
            $row['open_rate'] = $row['sent_count'] > 0 ? round(($row['opened_count'] / $row['sent_count']) * 100, 1) : 0.0;
            $row['click_rate'] = $row['sent_count'] > 0 ? round(($row['clicked_count'] / $row['sent_count']) * 100, 1) : 0.0;
            $row['queueing_done'] = (int) $row['queueing_done'];
            $row['schedule_id'] = $row['schedule_id'] !== null ? (int) $row['schedule_id'] : null;
            $row['parent_campaign_id'] = $row['parent_campaign_id'] !== null ? (int) $row['parent_campaign_id'] : null;
            $row['auto_resend'] = is_string($row['auto_resend']) ? Json::decode($row['auto_resend']) : null;
            $row['utm_params'] = is_string($row['utm_params']) ? Json::decode($row['utm_params']) : null;
            $row['segment_filter'] = is_string($row['segment_filter']) ? Json::decode($row['segment_filter']) : null;
            $row['ab_test'] = is_string($row['ab_test'] ?? null) ? Json::decode($row['ab_test']) : null;
        }

        // Global Portfolio Summary Stats
        $totalPortfolioSent = (int) $pdo->query('SELECT COALESCE(SUM(sent_count), 0) FROM cm_campaigns')->fetchColumn();
        $totalPortfolioFailed = (int) $pdo->query('SELECT COALESCE(SUM(failed_count), 0) FROM cm_campaigns')->fetchColumn();
        $totalPortfolioRecipients = (int) $pdo->query('SELECT COALESCE(SUM(recipient_count), 0) FROM cm_campaigns')->fetchColumn();
        $totalPortfolioCount = (int) $pdo->query('SELECT COUNT(*) FROM cm_campaigns')->fetchColumn();
        $totalPortfolioOpened = (int) $pdo->query('SELECT COUNT(DISTINCT contact_id) FROM cm_email_logs WHERE opened_at IS NOT NULL')->fetchColumn();
        $avgOpenRate = $totalPortfolioSent > 0 ? round(($totalPortfolioOpened / $totalPortfolioSent) * 100, 1) : 0.0;
        $failedRate = $totalPortfolioRecipients > 0 ? round(($totalPortfolioFailed / $totalPortfolioRecipients) * 100, 2) : 0.0;
        $activeSchedulesCount = (int) $pdo->query('SELECT COUNT(*) FROM cm_schedules WHERE enabled = 1')->fetchColumn();

        return [
            'data' => $rows,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'portfolio_stats' => [
                'total_sent' => $totalPortfolioSent,
                'total_campaigns' => $totalPortfolioCount,
                'avg_open_rate' => $avgOpenRate,
                'failed_rate' => $failedRate,
                'active_schedules_count' => $activeSchedulesCount,
            ],
        ];
    }

    /**
     * GET /api/campaigns/:id/progress (Monitor & Monitor Resume).
     *
     * @return array<string,mixed>
     * @throws CampaignNotFoundException
     */
    public static function getProgress(int $campaignId): array
    {
        $pdo = Db::pdo();
        $campaign = self::loadCampaign($pdo, $campaignId);

        $countsStmt = $pdo->prepare(
            "SELECT
                COUNT(*) AS total_queue,
                COALESCE(SUM(status = 'pending'), 0) AS pending,
                COALESCE(SUM(status = 'processing'), 0) AS processing,
                COALESCE(SUM(status = 'sent'), 0) AS sent,
                COALESCE(SUM(status = 'failed'), 0) AS failed
             FROM cm_email_queue WHERE campaign_id = :id",
        );
        $countsStmt->execute(['id' => $campaignId]);
        $countsRow = $countsStmt->fetch() ?: [];

        $totalQueue = (int) ($countsRow['total_queue'] ?? 0);
        if ($totalQueue > 0) {
            $pending = (int) ($countsRow['pending'] ?? 0);
            $processing = (int) ($countsRow['processing'] ?? 0);
            $sent = (int) ($countsRow['sent'] ?? 0);
            $failed = (int) ($countsRow['failed'] ?? 0);
        } else {
            $pending = 0;
            $processing = 0;
            $sent = (int) ($campaign['sent_count'] ?? 0);
            $failed = (int) ($campaign['failed_count'] ?? 0);
        }

        if ($campaign['status'] === 'sending' && (int) ($campaign['queueing_done'] ?? 1) === 1 && $pending === 0 && $processing === 0 && ($totalQueue > 0 || (int) $campaign['recipient_count'] > 0)) {
            QueueService::updateCampaignCounters($campaignId);
            $campaign = self::loadCampaign($pdo, $campaignId);
            $sent = (int) ($campaign['sent_count'] ?? $sent);
            $failed = (int) ($campaign['failed_count'] ?? $failed);
        }

        $failedStmt = $pdo->prepare(
            "SELECT to_email AS toEmail, COALESCE(error_message, 'Unknown error') AS errorMessage, updated_at AS updatedAt
             FROM cm_email_queue
             WHERE campaign_id = :id AND status = 'failed'
             ORDER BY updated_at DESC LIMIT 5",
        );
        $failedStmt->execute(['id' => $campaignId]);
        $failedLogs = $failedStmt->fetchAll();

        // Query real recent events from cm_email_logs joined with cm_contacts
        $eventsStmt = $pdo->prepare(
            "SELECT c.email AS toEmail,
                    CASE
                        WHEN el.failed_reason IS NOT NULL THEN el.failed_reason
                        ELSE 'Delivered'
                    END AS errorMessage,
                    CASE
                        WHEN el.failed_reason IS NOT NULL THEN 'failed'
                        ELSE 'sent'
                    END AS status,
                    el.sent_at AS createdAt
             FROM cm_email_logs el
             JOIN cm_contacts c ON el.contact_id = c.id
             WHERE el.campaign_id = :id
             ORDER BY el.id DESC LIMIT 6",
        );
        $eventsStmt->execute(['id' => $campaignId]);
        $recentEvents = $eventsStmt->fetchAll();

        if (empty($recentEvents)) {
            $queueEventsStmt = $pdo->prepare(
                "SELECT to_email AS toEmail,
                        CASE
                            WHEN status = 'failed' THEN COALESCE(error_message, 'SMTP Error')
                            WHEN status = 'processing' THEN 'Sending...'
                            WHEN status = 'sent' THEN 'Delivered'
                            ELSE 'Queued'
                        END AS errorMessage,
                        status,
                        updated_at AS createdAt
                 FROM cm_email_queue
                 WHERE campaign_id = :id
                 ORDER BY updated_at DESC LIMIT 6",
            );
            $queueEventsStmt->execute(['id' => $campaignId]);
            $recentEvents = $queueEventsStmt->fetchAll();
        }

        $workerLastRunStmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'worker_last_run'");
        $workerLastRunStmt->execute();
        $workerLastRunRaw = $workerLastRunStmt->fetchColumn();
        $workerLastRun = null;

        if ($workerLastRunRaw !== false && $workerLastRunRaw !== null) {
            $decoded = Json::decode((string) $workerLastRunRaw);
            $workerLastRun = is_array($decoded) && isset($decoded['at']) ? (string) $decoded['at'] : null;
        }

        $origin = [
            'type' => (string) ($campaign['origin'] ?? 'manual'),
            'scheduleId' => $campaign['schedule_id'] !== null ? (int) $campaign['schedule_id'] : null,
            'scheduleName' => null,
            'parentCampaignId' => $campaign['parent_campaign_id'] !== null ? (int) $campaign['parent_campaign_id'] : null,
        ];

        $abTest = is_string($campaign['ab_test'] ?? null) ? Json::decode($campaign['ab_test']) : ($campaign['ab_test'] ?? null);
        $abStats = null;
        if (is_array($abTest) && !empty($abTest['enabled'])) {
            $abStats = self::computeAbVariantStats($pdo, $campaignId, $abTest);
        }

        return [
            'id' => (int) $campaign['id'],
            'name' => (string) $campaign['name'],
            'status' => (string) $campaign['status'],
            'recipientCount' => (int) $campaign['recipient_count'],
            'sentCount' => $sent,
            'failedCount' => $failed,
            'completedAt' => $campaign['completed_at'] !== null ? gmdate('Y-m-d\TH:i:s\Z', strtotime((string) $campaign['completed_at'])) : null,
            'counts' => [
                'pending' => $pending,
                'processing' => $processing,
                'sent' => $sent,
                'failed' => $failed,
            ],
            'failedLogs' => $failedLogs,
            'recentEvents' => $recentEvents,
            'origin' => $origin,
            'workerLastRun' => $workerLastRun,
            'abTest' => $abTest,
            'abStats' => $abStats,
        ];
    }

    /**
     * GET /api/campaigns/:id/report (Campaign Report).
     *
     * @param array{status?: ?string, search?: ?string, variant?: ?string, country?: ?string} $filter
     * @return array<string,mixed>
     * @throws CampaignNotFoundException
     */
    public static function getReport(int $campaignId, array $filter = [], int $page = 1, int $limit = 20): array
    {
        $pdo = Db::pdo();
        $campaign = self::loadCampaign($pdo, $campaignId);
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));

        $sentCount = (int) $campaign['sent_count'];
        $failedCount = (int) $campaign['failed_count'];

        // Aggregate open/click counts
        $openStmt = $pdo->prepare(
            'SELECT COUNT(DISTINCT contact_id) FROM cm_email_logs WHERE campaign_id = :id AND opened_at IS NOT NULL',
        );
        $openStmt->execute(['id' => $campaignId]);
        $openedCount = (int) $openStmt->fetchColumn();

        $clickStmt = $pdo->prepare(
            'SELECT COUNT(DISTINCT contact_id) FROM cm_email_logs WHERE campaign_id = :id AND clicked_at IS NOT NULL',
        );
        $clickStmt->execute(['id' => $campaignId]);
        $clickedCount = (int) $clickStmt->fetchColumn();

        $openRate = $sentCount > 0 ? round($openedCount / $sentCount, 3) : null;
        $ctr = $sentCount > 0 ? round($clickedCount / $sentCount, 3) : null;

        $utm = is_string($campaign['utm_params']) ? Json::decode($campaign['utm_params']) : null;
        $abTest = is_string($campaign['ab_test'] ?? null) ? Json::decode($campaign['ab_test']) : ($campaign['ab_test'] ?? null);
        $abStats = null;
        if (is_array($abTest) && !empty($abTest['enabled'])) {
            $abStats = self::computeAbVariantStats($pdo, $campaignId, $abTest);
        }

        // Recipients (cm_email_queue + cm_email_logs) are STREAMED: every poll of the live report (every 3 s while sending)
        // used to load all of them into PHP just to show one page, which exhausts memory at 100k+ recipients. Each row is
        // matched as it passes; only the requested page is kept.
        $statusFilter = !empty($filter['status']) ? (string) $filter['status'] : 'all';
        $variantFilter = !empty($filter['variant']) ? (string) $filter['variant'] : 'all';
        $countryFilter = !empty($filter['country']) ? strtoupper(trim((string) $filter['country'])) : 'all';
        $searchFilter = !empty($filter['search']) ? mb_strtolower(trim((string) $filter['search'])) : '';

        $matches = static function (array $r) use ($statusFilter, $variantFilter, $countryFilter, $searchFilter): bool {
            if ($statusFilter !== 'all' && $r['status'] !== $statusFilter) {
                return false;
            }

            if ($variantFilter !== 'all' && ($r['abVariant'] ?? '') !== $variantFilter) {
                return false;
            }

            if ($countryFilter !== 'all') {
                $rc = strtoupper((string) ($r['countryCode'] ?? ''));
                if ($countryFilter === 'UNKNOWN' && $rc !== '') {
                    return false;
                }
                if ($countryFilter !== 'UNKNOWN' && $rc !== $countryFilter) {
                    return false;
                }
            }

            if ($searchFilter !== '') {
                $emailMatch = str_contains(mb_strtolower((string) $r['email']), $searchFilter);
                $nameMatch = str_contains(mb_strtolower((string) ($r['name'] ?? '')), $searchFilter);
                $countryMatch = str_contains(mb_strtolower((string) ($r['countryName'] ?? '')), $searchFilter);

                if (!$emailMatch && !$nameMatch && !$countryMatch) {
                    return false;
                }
            }

            return true;
        };

        $total = 0;
        $pagedData = [];
        $pageFrom = ($page - 1) * $limit;
        $unfiltered = $statusFilter === 'all' && $variantFilter === 'all' && $countryFilter === 'all' && $searchFilter === '';
        $fastPage = $unfiltered ? self::reportPageFromQueue($pdo, $campaignId, $pageFrom, $limit) : null;
        if ($fastPage !== null) {
            [$total, $pagedData] = $fastPage;
        } else {
            foreach (self::eachReportRecipient($pdo, $campaignId) as $recipient) {
                if (!$matches($recipient)) {
                    continue;
                }
                if ($total >= $pageFrom && $total < $pageFrom + $limit) {
                    $pagedData[] = $recipient;
                }
                ++$total;
            }
        }

        // Campaign Metadata
        $reportTemplate = self::resolveTemplate($pdo, $campaign);
        $campaignData = [
            'id' => (int) $campaign['id'],
            'name' => (string) $campaign['name'],
            'status' => (string) $campaign['status'],
            'origin' => (string) ($campaign['origin'] ?? 'manual'),
            'recipientCount' => (int) $campaign['recipient_count'],
            'sentCount' => $sentCount,
            'failedCount' => $failedCount,
            'sentAt' => $campaign['sent_at'] !== null ? (string) $campaign['sent_at'] : null,
            'createdAt' => (string) $campaign['created_at'],
            'completedAt' => $campaign['completed_at'] !== null ? (string) $campaign['completed_at'] : null,
            'scheduleId' => $campaign['schedule_id'] !== null ? (int) $campaign['schedule_id'] : null,
            'templateLabel' => $campaign['template_label'] !== null ? (string) $campaign['template_label'] : null,
            'parentCampaignId' => $campaign['parent_campaign_id'] !== null ? (int) $campaign['parent_campaign_id'] : null,
            'autoResend' => is_string($campaign['auto_resend']) ? Json::decode($campaign['auto_resend']) : $campaign['auto_resend'],
            'abTest' => $abTest,
            'abStats' => $abStats,
            'subject' => (string) $reportTemplate['subject'],
            'html' => (string) $reportTemplate['html_body'],
        ];

        // Hourly Engagement Curve (from real cm_email_logs)
        $hourlyCounts = [];
        $hourlyClicks = [];
        $hourlyStmt = $pdo->prepare(
            'SELECT HOUR(opened_at) AS hr, COUNT(*) AS cnt FROM cm_email_logs WHERE campaign_id = :id AND opened_at IS NOT NULL GROUP BY HOUR(opened_at)'
        );
        $hourlyStmt->execute(['id' => $campaignId]);
        foreach ($hourlyStmt->fetchAll() as $hrRow) {
            $hourlyCounts[(int) $hrRow['hr']] = (int) $hrRow['cnt'];
        }

        $clickHourlyStmt = $pdo->prepare(
            'SELECT HOUR(clicked_at) AS hr, COUNT(*) AS cnt FROM cm_email_logs WHERE campaign_id = :id AND clicked_at IS NOT NULL GROUP BY HOUR(clicked_at)'
        );
        $clickHourlyStmt->execute(['id' => $campaignId]);
        foreach ($clickHourlyStmt->fetchAll() as $chRow) {
            $hourlyClicks[(int) $chRow['hr']] = (int) $chRow['cnt'];
        }

        $hourlyCurve = [];
        $displayHours = [9, 10, 11, 12, 13, 14, 15, 16, 17];
        $maxOpens = max(1, ...array_values($hourlyCounts ?: [1]));

        foreach ($displayHours as $h) {
            $count = $hourlyCounts[$h] ?? 0;
            $clicks = $hourlyClicks[$h] ?? 0;
            $amPm = $h >= 12 ? 'PM' : 'AM';
            $displayH = $h > 12 ? $h - 12 : $h;
            $label = "{$displayH} {$amPm}";
            $heightPct = $count > 0 ? min(100, max(15, (int) round(($count / $maxOpens) * 100))) : 8;

            $hourlyCurve[] = [
                'hour' => $h,
                'label' => $label,
                'count' => $count,
                'clicks' => $clicks,
                'height_pct' => $heightPct,
            ];
        }

        // Country Breakdown (Aggregated from cm_email_logs)
        $countryStmt = $pdo->prepare(
            'SELECT country_code,
                    COUNT(*) AS total_logs,
                    SUM(opened_at IS NOT NULL) AS opened,
                    SUM(clicked_at IS NOT NULL) AS clicked
             FROM cm_email_logs
             WHERE campaign_id = :id AND (opened_at IS NOT NULL OR clicked_at IS NOT NULL)
             GROUP BY country_code
             ORDER BY opened DESC, clicked DESC'
        );
        $countryStmt->execute(['id' => $campaignId]);
        $countryRows = $countryStmt->fetchAll(PDO::FETCH_ASSOC);
        $totalEngaged = 0;
        foreach ($countryRows as $cr) {
            $totalEngaged += (int) $cr['opened'];
        }
        $countryBreakdown = [];
        foreach ($countryRows as $cr) {
            $rawCc = $cr['country_code'] !== null && $cr['country_code'] !== '' ? strtoupper((string) $cr['country_code']) : null;
            $opened = (int) $cr['opened'];
            $clicked = (int) $cr['clicked'];
            $sharePct = $totalEngaged > 0 ? round(($opened / $totalEngaged) * 100, 1) : 0.0;
            $countryBreakdown[] = [
                'code' => $rawCc ?? 'UNKNOWN',
                'name' => ProHooks::countryName($rawCc),
                'flag' => ProHooks::countryFlag($rawCc),
                'opened' => $opened,
                'clicked' => $clicked,
                'total_engaged' => $opened + $clicked,
                'share_pct' => $sharePct,
            ];
        }

        // Live Engagement Activity Stream (recent 12 opens/clicks)
        $liveStreamStmt = $pdo->prepare(
            "SELECT el.id, el.contact_id, c.email, c.name, el.country_code, el.ab_variant,
                    CASE WHEN el.clicked_at IS NOT NULL THEN 'clicked' ELSE 'opened' END AS event_type,
                    COALESCE(el.clicked_at, el.opened_at) AS event_at
             FROM cm_email_logs el
             LEFT JOIN cm_contacts c ON c.id = el.contact_id
             WHERE el.campaign_id = :id AND (el.opened_at IS NOT NULL OR el.clicked_at IS NOT NULL)
             ORDER BY COALESCE(el.clicked_at, el.opened_at) DESC, el.id DESC
             LIMIT 12"
        );
        $liveStreamStmt->execute(['id' => $campaignId]);
        $liveStreamRows = $liveStreamStmt->fetchAll(PDO::FETCH_ASSOC);
        $liveEvents = [];
        foreach ($liveStreamRows as $ls) {
            $cc = !empty($ls['country_code']) ? strtoupper(trim((string) $ls['country_code'])) : null;
            $liveEvents[] = [
                'id' => (int) $ls['id'],
                'contact_id' => (int) $ls['contact_id'],
                'email' => (string) ($ls['email'] ?? 'Unknown'),
                'name' => (string) ($ls['name'] ?? ''),
                'event_type' => (string) $ls['event_type'],
                'event_at' => (string) $ls['event_at'],
                'country_code' => $cc ?? 'UNKNOWN',
                'country_name' => ProHooks::countryName($cc),
                'country_flag' => ProHooks::countryFlag($cc),
                'ab_variant' => $ls['ab_variant'] !== null ? (string) $ls['ab_variant'] : null,
            ];
        }

        // Campaigns List for Dropdown Switcher
        $campaignsStmt = $pdo->query('SELECT id, name, status, sent_at FROM cm_campaigns ORDER BY id DESC LIMIT 25');
        $campaignsList = $campaignsStmt->fetchAll();
        foreach ($campaignsList as &$cl) {
            $cl['id'] = (int) $cl['id'];
        }
        unset($cl);

        return [
            'campaign' => $campaignData,
            'aggregates' => [
                'sent' => $sentCount,
                'failed' => $failedCount,
                'opened' => $openedCount,
                'clicked' => $clickedCount,
                'openRate' => $openRate,
                'ctr' => $ctr,
            ],
            'utm' => $utm,
            'ab_test' => $abTest,
            'ab_stats' => $abStats,
            'hourly_curve' => $hourlyCurve,
            'country_breakdown' => $countryBreakdown,
            'live_events' => $liveEvents,
            'campaigns_list' => $campaignsList,
            'data' => $pagedData,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
        ];
    }

    /**
     * Creates and queues a campaign targeting active recipients who have not
     * opened the completed parent campaign. The recipient set is resolved at
     * execution time and can never be resent again.
     *
     * `$groupIds` (optional) narrows the non-openers to members of those groups — a resend can only ever
     * go to a subset of the parent's recipients, never beyond it. A non-empty list with no valid id
     * narrows to nobody (fails closed) rather than widening to everyone.
     *
     * @param int[] $groupIds
     * @return array{success: bool, campaign_id: int, recipient_count: int, name: string, status: string}
     * @throws CampaignNotFoundException
     * @throws \RuntimeException
     */
    public static function resendToNonOpeners(int $campaignId, string $newSubject, bool $queueImmediately = true, int $minimumRecipients = 5, array $groupIds = []): array
    {
        $pdo = Db::pdo();
        $campaign = self::loadCampaign($pdo, $campaignId);
        $newSubject = trim($newSubject);

        if ($campaign['status'] !== 'completed') {
            throw new \RuntimeException('The parent campaign must be completed before it can be resent.');
        }
        if (($campaign['origin'] ?? 'manual') === 'resend' || $campaign['parent_campaign_id'] !== null) {
            throw new \RuntimeException('A resend campaign cannot be resent again.');
        }
        if ($newSubject === '') {
            throw new \InvalidArgumentException('A new subject is required.');
        }
        $parentTemplate = self::resolveTemplate($pdo, $campaign);
        if ($newSubject === trim((string) $parentTemplate['subject'])) {
            throw new \InvalidArgumentException('The resend subject must be different from the parent subject.');
        }

        $existingChild = $pdo->prepare('SELECT id FROM cm_campaigns WHERE parent_campaign_id = :id LIMIT 1');
        $existingChild->execute(['id' => $campaignId]);
        if ($existingChild->fetchColumn() !== false) {
            throw new \RuntimeException('This campaign already has a resend.');
        }

        $contactIds = self::findNonOpeners($pdo, $campaignId);
        if ($groupIds !== []) {
            $contactIds = self::restrictToGroups($pdo, $contactIds, $groupIds);
        }
        if (count($contactIds) < $minimumRecipients) {
            throw new \RuntimeException('There are fewer than 5 eligible non-openers for this resend.');
        }

        $templateId = $campaign['template_id'] !== null ? (string) $campaign['template_id'] : null;
        $template = $parentTemplate;
        if ($templateId === null && trim((string) $template['html_body']) === '') {
            $template['html_body'] = '<p>Following up on ' . htmlspecialchars((string) $campaign['name'], ENT_QUOTES, 'UTF-8') . '</p>';
        }
        $utm = is_string($campaign['utm_params']) ? Json::decode($campaign['utm_params']) : null;
        $utm = self::resendUtm(is_array($utm) ? $utm : null);
        $resendName = '[Resend] ' . (string) $campaign['name'];

        $newCampaign = self::createDraft([
            'name' => $resendName,
            'template_id' => $templateId,
            'smtp_profile_id' => (int) $campaign['smtp_profile_id'],
            'custom_subject' => $newSubject,
            'custom_message' => $template['html_body'],
            'origin' => 'resend',
            'parent_campaign_id' => $campaignId,
            'utm' => $utm,
        ]);
        $newId = (int) $newCampaign['campaignId'];

        if ($queueImmediately) {
            $queued = self::queueCampaign($newId, ['contactIds' => $contactIds, 'skipAlreadyReceived' => false]);
            $status = (string) $queued['status'];
        } else {
            $pdo->prepare('UPDATE cm_campaigns SET segment_filter = :filter, recipient_count = :count WHERE id = :id')
                ->execute([
                    'filter' => Json::encode(['contactIds' => $contactIds]),
                    'count' => count($contactIds),
                    'id' => $newId,
                ]);
            $status = 'draft';
        }

        return [
            'success' => true,
            'campaign_id' => $newId,
            'recipient_count' => count($contactIds),
            'name' => $resendName,
            'status' => $status,
        ];
    }

    /**
     * Legacy internal wrapper retained for the existing report test and old
     * admin clients. New callers must provide a subject through resendToNonOpeners().
     *
     * @return array{success: bool, campaign_id: int, recipient_count: int, name: string, status: string}
     */
    public static function resendUnopened(int $campaignId): array
    {
        $campaign = self::getCampaign($campaignId);
        $subject = 'Follow up: ' . (string) $campaign['name'];

        return self::resendToNonOpeners($campaignId, $subject, false, 1);
    }

    /**
     * Runs due automatic resends once per parent campaign. A campaign is
     * claimed by atomically marking its JSON config as executed before work.
     */
    public static function runDueResends(int $budgetSec = 10): int
    {
        $deadline = microtime(true) + max(1, $budgetSec);
        $pdo = Db::pdo();
        $rows = $pdo->query("SELECT * FROM cm_campaigns WHERE status = 'completed' AND auto_resend IS NOT NULL ORDER BY id ASC")
            ->fetchAll(PDO::FETCH_ASSOC);
        $processed = 0;

        foreach ($rows as $campaign) {
            if (microtime(true) >= $deadline) {
                break;
            }

            $config = is_string($campaign['auto_resend']) ? Json::decode($campaign['auto_resend']) : null;
            if (!is_array($config) || empty($config['enabled']) || !empty($config['executed_at'])) {
                continue;
            }

            $afterDays = (int) ($config['after_days'] ?? 0);
            $sentAt = strtotime((string) ($campaign['completed_at'] ?? $campaign['sent_at'] ?? ''));
            if ($afterDays < 1 || $afterDays > 14 || $sentAt === false || $sentAt + ($afterDays * 86400) > time()) {
                continue;
            }

            $config['executed_at'] = gmdate('c');
            $config['execution_status'] = 'processing';
            $claim = $pdo->prepare(
                "UPDATE cm_campaigns SET auto_resend = :config
                 WHERE id = :id AND JSON_EXTRACT(auto_resend, '$.executed_at') IS NULL",
            );
            $claim->execute(['config' => Json::encode($config), 'id' => $campaign['id']]);
            if ($claim->rowCount() !== 1) {
                continue;
            }

            $parentId = (int) $campaign['id'];
            $contactIds = self::findNonOpeners($pdo, $parentId);
            $sent = (int) $campaign['sent_count'];
            $openStmt = $pdo->prepare('SELECT COUNT(DISTINCT contact_id) FROM cm_email_logs WHERE campaign_id = :id AND opened_at IS NOT NULL');
            $openStmt->execute(['id' => $parentId]);
            $opened = (int) $openStmt->fetchColumn();
            $openRate = $sent > 0 ? ($opened / $sent) * 100 : 0;

            if ($openRate >= 80 || count($contactIds) < 5) {
                $config['execution_status'] = $openRate >= 80 ? 'cancelled_high_open_rate' : 'cancelled_too_few_non_openers';
                $pdo->prepare('UPDATE cm_campaigns SET auto_resend = :config WHERE id = :id')
                    ->execute(['config' => Json::encode($config), 'id' => $parentId]);
                $processed++;
                continue;
            }

            try {
                self::resendToNonOpeners($parentId, (string) ($config['new_subject'] ?? ''), true);
                $config['execution_status'] = 'sent';
            } catch (\Throwable $e) {
                $config['execution_status'] = 'failed';
                $config['error'] = $e->getMessage();
            }
            $pdo->prepare('UPDATE cm_campaigns SET auto_resend = :config WHERE id = :id')
                ->execute(['config' => Json::encode($config), 'id' => $parentId]);
            $processed++;
        }

        return $processed;
    }

    /**
     * After a pause of the Pro features, inside the caller's transaction: automatic resends whose due time fell inside the
     * pause and is more than a day before the resume are cancelled (`cancelled_paused_license` in the existing
     * execution status), so a stale "you did not open this" mail never goes out. Younger ones stay and run normally.
     */
    public static function cancelResendsAfterPause(PDO $pdo, int $pausedSince, int $resumeAt): void
    {
        $rows = $pdo->query("SELECT id, auto_resend, completed_at, sent_at FROM cm_campaigns WHERE status = 'completed' AND auto_resend IS NOT NULL FOR UPDATE")
            ->fetchAll(PDO::FETCH_ASSOC);
        $save = $pdo->prepare('UPDATE cm_campaigns SET auto_resend = :config WHERE id = :id');

        foreach ($rows as $campaign) {
            $config = is_string($campaign['auto_resend']) ? Json::decode($campaign['auto_resend']) : null;
            if (!is_array($config) || empty($config['enabled']) || !empty($config['executed_at'])) {
                continue;
            }
            $sentAt = strtotime((string) ($campaign['completed_at'] ?? $campaign['sent_at'] ?? ''));
            $afterDays = (int) ($config['after_days'] ?? 0);
            if ($sentAt === false || $afterDays < 1) {
                continue;
            }
            $dueAt = $sentAt + ($afterDays * 86400);
            if ($dueAt >= $pausedSince && $dueAt < $resumeAt - self::PAUSE_STALE_SEC) {
                $config['executed_at'] = gmdate('c', $resumeAt);
                $config['execution_status'] = 'cancelled_paused_license';
                $save->execute(['config' => Json::encode($config), 'id' => (int) $campaign['id']]);
            }
        }
    }

    /**
     * After a pause of the Pro features, inside the caller's transaction: an A/B test whose winner was due during the pause
     * and more than a day before the resume is cancelled (status `cancelled_paused_license`). The sample already sent
     * stays sent; the rest of the audience is not mailed a stale winner, and the campaign can complete. A younger test
     * is left for runDueAbTests().
     */
    public static function cancelAbTestsAfterPause(PDO $pdo, int $pausedSince, int $resumeAt): void
    {
        $rows = $pdo->query("SELECT id, ab_test FROM cm_campaigns WHERE status = 'sending' AND ab_test IS NOT NULL FOR UPDATE")
            ->fetchAll(PDO::FETCH_ASSOC);
        $save = $pdo->prepare('UPDATE cm_campaigns SET ab_test = :ab, queueing_done = 1 WHERE id = :id');

        foreach ($rows as $campaign) {
            $ab = Json::decode((string) $campaign['ab_test']);
            if (!is_array($ab) || empty($ab['enabled']) || ($ab['status'] ?? '') !== 'testing') {
                continue;
            }
            $dueAt = strtotime((string) ($ab['evaluate_after'] ?? ''));
            if ($dueAt !== false && $dueAt >= $pausedSince && $dueAt < $resumeAt - self::PAUSE_STALE_SEC) {
                $ab['status'] = 'cancelled_paused_license';
                $save->execute(['ab' => Json::encode($ab), 'id' => (int) $campaign['id']]);
            }
        }
    }

    /**
     * Create a new group populated with contacts from a campaign report segment.
     *
     * @return array{group_id: int, name: string, contact_count: int}
     */
    public static function createGroupFromReport(PDO $pdo, int $campaignId, string $segment, string $groupName, ?string $countryCode = null): array
    {
        $groupName = trim($groupName);
        if ($groupName === '' || mb_strlen($groupName) > 100) {
            throw new \InvalidArgumentException('Group name must be between 1 and 100 characters.');
        }

        $check = $pdo->prepare('SELECT id FROM cm_groups WHERE name = :name');
        $check->execute(['name' => $groupName]);
        if ($check->fetchColumn() !== false) {
            throw new \InvalidArgumentException('A group with this name already exists.');
        }

        $bind = ['id' => $campaignId];
        $countrySql = '';
        if ($countryCode !== null && $countryCode !== '' && $countryCode !== 'all') {
            if ($countryCode === 'UNKNOWN') {
                $countrySql = ' AND (country_code IS NULL OR country_code = "")';
            } else {
                $countrySql = ' AND country_code = :cc';
                $bind['cc'] = strtoupper($countryCode);
            }
        }

        $sql = match ($segment) {
            'opened' => "SELECT DISTINCT contact_id FROM cm_email_logs WHERE campaign_id = :id AND opened_at IS NOT NULL{$countrySql}",
            'clicked' => "SELECT DISTINCT contact_id FROM cm_email_logs WHERE campaign_id = :id AND clicked_at IS NOT NULL{$countrySql}",
            'unopened' => "SELECT DISTINCT contact_id FROM cm_email_logs WHERE campaign_id = :id AND opened_at IS NULL AND clicked_at IS NULL AND failed_reason IS NULL{$countrySql}",
            default => throw new \InvalidArgumentException("Invalid segment: {$segment}"),
        };

        $stmt = $pdo->prepare($sql);
        $stmt->execute($bind);
        $contactIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        $insertGroup = $pdo->prepare('INSERT INTO cm_groups (name, is_default, is_public, created_at, updated_at) VALUES (:name, 0, 0, NOW(), NOW())');
        $insertGroup->execute(['name' => $groupName]);
        $groupId = (int) $pdo->lastInsertId();

        if (!empty($contactIds)) {
            $insertMember = $pdo->prepare('INSERT IGNORE INTO cm_contact_groups (contact_id, group_id, created_at) VALUES (:cid, :gid, NOW())');
            foreach ($contactIds as $cid) {
                $insertMember->execute(['cid' => $cid, 'gid' => $groupId]);
            }
        }

        return [
            'group_id' => $groupId,
            'name' => $groupName,
            'contact_count' => count($contactIds),
        ];
    }

    /**
     * Cancel an auto-resend rule scheduled for a campaign before it executes.
     */
    public static function cancelAutoResend(PDO $pdo, int $campaignId): void
    {
        $stmt = $pdo->prepare('SELECT auto_resend FROM cm_campaigns WHERE id = :id');
        $stmt->execute(['id' => $campaignId]);
        $raw = $stmt->fetchColumn();

        if ($raw === false) {
            throw new \RuntimeException('Campaign not found.');
        }

        $config = is_string($raw) ? Json::decode($raw) : null;
        if (!is_array($config) || !empty($config['executed_at'])) {
            throw new \RuntimeException('No pending auto-resend to cancel.');
        }

        $pdo->prepare('UPDATE cm_campaigns SET auto_resend = NULL WHERE id = :id')->execute(['id' => $campaignId]);
    }

    /**
     * @param array<string,mixed>|null $utm
     * @return array<string,mixed>|null
     */
    private static function resendUtm(?array $utm): ?array
    {
        if ($utm === null || (($utm['enabled'] ?? true) === false)) {
            return $utm;
        }

        $content = (string) ($utm['content'] ?? '');
        $utm['content'] = $content === '' ? 'resend' : $content . '-resend';

        return $utm;
    }

    /**
     * @return int[]
     */
    private static function findNonOpeners(PDO $pdo, int $campaignId): array
    {
        $stmt = $pdo->prepare(
            "SELECT DISTINCT l.contact_id
             FROM cm_email_logs l
             INNER JOIN cm_contacts c ON c.id = l.contact_id AND c.status = 'active'
             LEFT JOIN cm_email_queue q ON q.campaign_id = l.campaign_id AND q.contact_id = l.contact_id
             WHERE l.campaign_id = :id AND l.opened_at IS NULL
               AND (q.id IS NULL OR q.status = 'sent')
             ORDER BY l.contact_id ASC",
        );
        $stmt->execute(['id' => $campaignId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * @param int[] $contactIds
     * @param array<int|string,mixed> $groupIds
     * @return int[] the subset of $contactIds that belongs to at least one of $groupIds
     */
    private static function restrictToGroups(PDO $pdo, array $contactIds, array $groupIds): array
    {
        $groupIds = \App\Lib\ContactGroups::normalizeIds($groupIds);

        if ($contactIds === [] || $groupIds === []) {
            return [];
        }

        $contactPh = implode(',', array_fill(0, count($contactIds), '?'));
        $groupPh = implode(',', array_fill(0, count($groupIds), '?'));
        $stmt = $pdo->prepare(
            "SELECT DISTINCT contact_id FROM cm_contact_groups
             WHERE contact_id IN ({$contactPh}) AND group_id IN ({$groupPh}) ORDER BY contact_id ASC",
        );
        $stmt->execute([...$contactIds, ...$groupIds]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return array<string,mixed>|null */
    private static function normalizeAutoResend(mixed $raw): ?array
    {
        if ($raw === null || $raw === false || $raw === '') {
            return null;
        }
        if (!is_array($raw)) {
            throw new \InvalidArgumentException('auto_resend must be an enabled object.');
        }
        if (empty($raw['enabled'])) {
            return null;
        }

        $afterDays = (int) ($raw['after_days'] ?? 0);
        $subject = trim((string) ($raw['new_subject'] ?? ''));
        if ($afterDays < 1 || $afterDays > 14 || $subject === '') {
            throw new \InvalidArgumentException('auto_resend requires after_days from 1 to 14 and a new_subject.');
        }

        return ['enabled' => true, 'after_days' => $afterDays, 'new_subject' => $subject];
    }

    /** @return array<string,mixed>|null */
    public static function normalizeAbTest(mixed $raw, ?string $customSubject, ?string $templateId, PDO $pdo): ?array
    {
        if ($raw === null || $raw === false || $raw === '') {
            return null;
        }
        if (!is_array($raw)) {
            throw new \InvalidArgumentException('ab_test must be an object.');
        }
        if (empty($raw['enabled'])) {
            return null;
        }

        $variantBSubject = trim((string) ($raw['variant_b_subject'] ?? ''));
        if ($variantBSubject === '') {
            throw new \InvalidArgumentException('Variant B subject is required when A/B split testing is enabled.');
        }
        if (mb_strlen($variantBSubject) > 255) {
            throw new \InvalidArgumentException('Variant B subject must not exceed 255 characters.');
        }

        $variantASubject = trim((string) $customSubject);
        if ($variantASubject === '' && $templateId !== null) {
            $stmt = $pdo->prepare('SELECT subject FROM cm_email_templates WHERE id = :id');
            $stmt->execute(['id' => $templateId]);
            $variantASubject = trim((string) ($stmt->fetchColumn() ?: ''));
        }

        if ($variantASubject !== '' && $variantBSubject === $variantASubject) {
            throw new \InvalidArgumentException('Variant B subject must differ from Variant A subject.');
        }

        $samplePct = isset($raw['sample_percentage']) ? (int) $raw['sample_percentage'] : 20;
        $samplePct = max(10, min(50, $samplePct));

        $waitHours = isset($raw['wait_hours']) ? (int) $raw['wait_hours'] : 4;
        $waitHours = max(1, min(72, $waitHours));

        $winningMetric = (string) ($raw['winning_metric'] ?? 'open_rate');
        if (!in_array($winningMetric, ['open_rate', 'click_rate'], true)) {
            $winningMetric = 'open_rate';
        }

        return [
            'enabled' => true,
            'variant_a_subject' => $variantASubject !== '' ? $variantASubject : null,
            'variant_b_subject' => $variantBSubject,
            'sample_percentage' => $samplePct,
            'wait_hours' => $waitHours,
            'winning_metric' => $winningMetric,
            'status' => 'draft',
            'winner_variant' => null,
            'winning_subject' => null,
            'selected_by' => null,
            'sample_a_count' => 0,
            'sample_b_count' => 0,
            'remainder_count' => 0,
            'test_started_at' => null,
            'evaluate_after' => null,
            'winner_selected_at' => null,
        ];
    }

    /**
     * @param array<string,mixed>|null $abConfig
     * @return array<string,mixed>
     */
    public static function computeAbVariantStats(PDO $pdo, int $campaignId, ?array $abConfig = null): array
    {
        $stmt = $pdo->prepare(
            'SELECT ab_variant,
                    COUNT(*) AS total_logs,
                    SUM(failed_reason IS NULL) AS sent,
                    SUM(failed_reason IS NOT NULL) AS failed,
                    SUM(opened_at IS NOT NULL) AS opened,
                    SUM(clicked_at IS NOT NULL) AS clicked
             FROM cm_email_logs
             WHERE campaign_id = :campaign_id
             GROUP BY ab_variant',
        );
        $stmt->execute(['campaign_id' => $campaignId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $variants = [
            'A' => ['sent' => 0, 'failed' => 0, 'opened' => 0, 'clicked' => 0, 'openRate' => 0.0, 'clickRate' => 0.0],
            'B' => ['sent' => 0, 'failed' => 0, 'opened' => 0, 'clicked' => 0, 'openRate' => 0.0, 'clickRate' => 0.0],
            'winner' => ['sent' => 0, 'failed' => 0, 'opened' => 0, 'clicked' => 0, 'openRate' => 0.0, 'clickRate' => 0.0],
        ];

        foreach ($rows as $r) {
            $v = (string) ($r['ab_variant'] ?? '');
            if (isset($variants[$v])) {
                $sent = (int) $r['sent'];
                $opened = (int) $r['opened'];
                $clicked = (int) $r['clicked'];
                $failed = (int) $r['failed'];
                $variants[$v]['sent'] = $sent;
                $variants[$v]['failed'] = $failed;
                $variants[$v]['opened'] = $opened;
                $variants[$v]['clicked'] = $clicked;
                $variants[$v]['openRate'] = $sent > 0 ? round($opened / $sent, 4) : 0.0;
                $variants[$v]['clickRate'] = $sent > 0 ? round($clicked / $sent, 4) : 0.0;
            }
        }

        $metric = $abConfig['winning_metric'] ?? 'open_rate';
        $metricKey = ($metric === 'click_rate') ? 'clickRate' : 'openRate';
        $secKey = ($metric === 'click_rate') ? 'openRate' : 'clickRate';

        $rateA = $variants['A'][$metricKey];
        $rateB = $variants['B'][$metricKey];
        $secA = $variants['A'][$secKey];
        $secB = $variants['B'][$secKey];

        $leading = 'A';
        if ($rateB > $rateA) {
            $leading = 'B';
        } elseif ($rateB === $rateA) {
            if ($secB > $secA) {
                $leading = 'B';
            } else {
                $leading = 'A';
            }
        }

        $winnerRate = ($leading === 'B') ? $rateB : $rateA;
        $loserRate = ($leading === 'B') ? $rateA : $rateB;
        $liftPct = 0.0;
        if ($loserRate > 0.0) {
            $liftPct = round((($winnerRate - $loserRate) / $loserRate) * 100, 1);
        } elseif ($winnerRate > 0.0) {
            $liftPct = round($winnerRate * 100, 1);
        }

        return [
            'metric' => $metric,
            'leading_variant' => $leading,
            'relative_lift_pct' => $liftPct,
            'variants' => $variants,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public static function selectAbWinner(PDO $pdo, int $campaignId, string $choice = 'auto', string $selectedBy = 'auto'): array
    {
        // A manual pick (web request) and the worker's auto evaluation are different processes, and the worker lock
        // only serialises workers. The campaign row is therefore locked FIRST (before anything is read), the campaign is
        // loaded again under that lock, and the test must still be in the 'testing' phase: the second caller waits,
        // finds the winner already chosen and is refused (409 via the controller) instead of queueing the remainder twice.
        $ownTransaction = !$pdo->inTransaction();
        if ($ownTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $lock = $pdo->prepare('SELECT id FROM cm_campaigns WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => $campaignId]);
            if ($lock->fetchColumn() === false) {
                throw new CampaignNotFoundException("Campaign {$campaignId} not found");
            }

            $result = self::applyAbWinner($pdo, $campaignId, $choice, $selectedBy);

            if ($ownTransaction) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($ownTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        QueueService::updateCampaignCounters($campaignId);

        return $result;
    }

    /**
     * Body of selectAbWinner(), run with the campaign row locked inside a transaction.
     *
     * @return array<string,mixed>
     */
    private static function applyAbWinner(PDO $pdo, int $campaignId, string $choice, string $selectedBy): array
    {
        $campaign = self::loadCampaign($pdo, $campaignId);
        $rawAb = $campaign['ab_test'];
        if (!is_string($rawAb) || $rawAb === '') {
            throw new \RuntimeException("Campaign {$campaignId} does not have an A/B test configured.");
        }
        $ab = Json::decode($rawAb);
        if (!is_array($ab) || empty($ab['enabled'])) {
            throw new \RuntimeException("Campaign {$campaignId} A/B test is not enabled.");
        }

        if (($ab['status'] ?? '') !== 'testing') {
            throw new \RuntimeException(
                "Campaign {$campaignId} A/B test is not in its testing phase (status: " . (string) ($ab['status'] ?? 'none') . '); the winner can only be chosen once.',
            );
        }

        if (!in_array($choice, ['auto', 'A', 'B'], true)) {
            throw new \InvalidArgumentException("Invalid winner choice: {$choice}. Must be 'auto', 'A', or 'B'.");
        }

        $pendingSnapshot = Json::decode((string) ($campaign['segment_filter'] ?? '{}'));
        if (is_array($pendingSnapshot) && ($pendingSnapshot['ab_phase'] ?? null) === 'queueing_sample') {
            throw new \RuntimeException("Campaign {$campaignId} A/B sample is still being queued; the winner cannot be chosen yet.");
        }

        $stats = self::computeAbVariantStats($pdo, $campaignId, $ab);

        $winner = $choice;
        if ($winner === 'auto') {
            $winner = (string) ($stats['leading_variant'] ?? 'A');
        }

        $winningSubject = ($winner === 'B')
            ? (string) ($ab['variant_b_subject'] ?? '')
            : (string) ($ab['variant_a_subject'] ?? $campaign['custom_subject'] ?? '');

        $ab['status'] = 'winner_selected';
        $ab['winner_variant'] = $winner;
        $ab['winning_subject'] = $winningSubject;
        $ab['selected_by'] = $selectedBy;
        $ab['winner_selected_at'] = gmdate('c');
        $ab['winner_reason'] = self::abWinnerReason($stats, $choice);

        $snapshot = Json::decode((string) ($campaign['segment_filter'] ?? '{}'));
        $remainderIds = is_array($snapshot) && is_array($snapshot['contactIds'] ?? null) ? $snapshot['contactIds'] : [];

        $alreadyQueuedStmt = $pdo->prepare('SELECT contact_id FROM cm_email_queue WHERE campaign_id = :id');
        $alreadyQueuedStmt->execute(['id' => $campaignId]);
        $alreadyQueued = array_map('intval', $alreadyQueuedStmt->fetchAll(PDO::FETCH_COLUMN));

        $unqueuedRemainder = array_values(array_diff($remainderIds, $alreadyQueued));

        if ($unqueuedRemainder === []) {
            $ab['status'] = 'completed';
            $pdo->prepare('UPDATE cm_campaigns SET custom_subject = :subject, ab_test = :ab, queueing_done = 1 WHERE id = :id')->execute([
                'subject' => $winningSubject,
                'ab' => Json::encode($ab),
                'id' => $campaignId,
            ]);
        } elseif (count($unqueuedRemainder) <= self::ASYNC_THRESHOLD) {
            self::insertQueueRows($pdo, $campaign, $unqueuedRemainder, $winningSubject, 'winner');
            $snapshot['ab_phase'] = 'completed';
            $pdo->prepare('UPDATE cm_campaigns SET custom_subject = :subject, ab_test = :ab, queueing_done = 1, segment_filter = :sf WHERE id = :id')->execute([
                'subject' => $winningSubject,
                'ab' => Json::encode($ab),
                'sf' => Json::encode($snapshot),
                'id' => $campaignId,
            ]);
        } else {
            $snapshot['ab_phase'] = 'rolling_out_winner';
            $firstChunk = array_slice($unqueuedRemainder, 0, self::QUEUE_INSERT_BATCH);
            self::insertQueueRows($pdo, $campaign, $firstChunk, $winningSubject, 'winner');
            $pdo->prepare('UPDATE cm_campaigns SET custom_subject = :subject, ab_test = :ab, queueing_done = 0, segment_filter = :sf WHERE id = :id')->execute([
                'subject' => $winningSubject,
                'ab' => Json::encode($ab),
                'sf' => Json::encode($snapshot),
                'id' => $campaignId,
            ]);
        }

        return [
            'campaignId' => $campaignId,
            'winner' => $winner,
            'winningSubject' => $winningSubject,
            'selectedBy' => $selectedBy,
            'stats' => $stats,
        ];
    }

    /**
     * Why the winner is the winner: 'manual' (the admin chose), 'no_data' (nothing was sent), 'tie' (the variants are
     * indistinguishable, so A is only the default) or 'decisive'.
     *
     * @param array<string,mixed> $stats result of computeAbVariantStats()
     */
    private static function abWinnerReason(array $stats, string $choice): string
    {
        if ($choice !== 'auto') {
            return 'manual';
        }
        $variants = is_array($stats['variants'] ?? null) ? $stats['variants'] : [];
        $a = is_array($variants['A'] ?? null) ? $variants['A'] : [];
        $b = is_array($variants['B'] ?? null) ? $variants['B'] : [];
        if ((int) ($a['sent'] ?? 0) + (int) ($b['sent'] ?? 0) === 0) {
            return 'no_data';
        }
        if ((float) ($a['openRate'] ?? 0) === (float) ($b['openRate'] ?? 0) && (float) ($a['clickRate'] ?? 0) === (float) ($b['clickRate'] ?? 0)) {
            return 'tie';
        }

        return 'decisive';
    }

    public static function runDueAbTests(int $maxCampaigns = 10): int
    {
        $pdo = Db::pdo();
        $now = gmdate('c');

        $stmt = $pdo->prepare(
            "SELECT id, ab_test FROM cm_campaigns
             WHERE status = 'sending' AND ab_test IS NOT NULL
             ORDER BY id",
        );
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $evaluated = 0;
        // Not limited in SQL: campaigns that are still sending but whose test is over would fill a LIMIT and starve a due
        // test behind them. Only campaigns in the sending state are read, and at most $maxCampaigns are evaluated.
        foreach ($rows as $r) {
            if ($evaluated >= $maxCampaigns) {
                break;
            }
            $raw = (string) $r['ab_test'];
            if ($raw === '') {
                continue;
            }
            $ab = Json::decode($raw);
            if (!is_array($ab) || empty($ab['enabled']) || ($ab['status'] ?? '') !== 'testing') {
                continue;
            }
            $evalAfter = (string) ($ab['evaluate_after'] ?? '');
            if ($evalAfter === '' || $evalAfter > $now) {
                continue;
            }

            $cid = (int) $r['id'];

            // Verify sample queue items (A and B) are all sent or failed
            $qStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM cm_email_queue
                 WHERE campaign_id = :id AND ab_variant IN ('A', 'B') AND status IN ('pending', 'processing')",
            );
            $qStmt->execute(['id' => $cid]);
            $pendingCount = (int) $qStmt->fetchColumn();

            // A sample that cannot be delivered (SMTP profile paused, relay down) must not hold the test forever: a day
            // after the evaluation was due, the winner is chosen from what was delivered.
            $overdueSeconds = time() - (int) strtotime($evalAfter);
            if ($pendingCount > 0 && $overdueSeconds < self::AB_SAMPLE_GRACE_SEC) {
                continue;
            }

            try {
                self::selectAbWinner($pdo, $cid, 'auto', 'auto');
                $evaluated++;
            } catch (\Throwable $e) {
                error_log("[CampaignService] runDueAbTests failed for campaign {$cid}: " . $e->getMessage());
            }
        }

        return $evaluated;
    }

    /**
     * @return array<string,mixed>
     * @throws CampaignNotFoundException
     */
    public static function getCampaign(int $campaignId): array
    {
        $pdo = Db::pdo();
        return self::loadCampaign($pdo, $campaignId);
    }

    /**
     * Streams CSV export for a campaign report (text/csv streaming).
     *
     * @param array{status?: ?string, search?: ?string, variant?: ?string, country?: ?string} $filter
     * @param resource|null $output
     * @throws CampaignNotFoundException
     */
    public static function exportReportCsv(int $campaignId, array $filter = [], mixed $output = null): void
    {
        $pdo = Db::pdo();
        $campaign = self::loadCampaign($pdo, $campaignId);

        if ($output === null) {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                throw new \RuntimeException('Unable to open php://output');
            }
            $output = $stream;
        }

        $hasAb = false;
        if (!empty($campaign['ab_test'])) {
            $ab = is_string($campaign['ab_test']) ? Json::decode($campaign['ab_test']) : $campaign['ab_test'];
            $hasAb = is_array($ab) && !empty($ab['enabled']);
        }

        $headers = ['email', 'name', 'status'];
        if ($hasAb) {
            $headers[] = 'variant';
        }
        $headers[] = 'country_code';
        $headers[] = 'country_name';
        $headers[] = 'sent_at';
        $headers[] = 'opened_at';
        $headers[] = 'clicked_at';
        $headers[] = 'failed_reason';
        fputcsv($output, $headers);

        $statusFilter = !empty($filter['status']) ? (string) $filter['status'] : 'all';
        $variantFilter = !empty($filter['variant']) ? (string) $filter['variant'] : 'all';
        $countryFilter = !empty($filter['country']) ? strtoupper(trim((string) $filter['country'])) : 'all';
        $searchFilter = !empty($filter['search']) ? mb_strtolower(trim((string) $filter['search'])) : '';

        foreach (self::eachReportRecipient($pdo, $campaignId) as $r) {
            if ($statusFilter !== 'all' && $r['status'] !== $statusFilter) {
                continue;
            }

            if ($variantFilter !== 'all' && ($r['abVariant'] ?? '') !== $variantFilter) {
                continue;
            }

            if ($countryFilter !== 'all') {
                $rc = strtoupper((string) ($r['countryCode'] ?? ''));
                if ($countryFilter === 'UNKNOWN' && $rc !== '') {
                    continue;
                }
                if ($countryFilter !== 'UNKNOWN' && $rc !== $countryFilter) {
                    continue;
                }
            }

            if ($searchFilter !== '') {
                $emailMatch = str_contains(mb_strtolower((string) $r['email']), $searchFilter);
                $nameMatch = str_contains(mb_strtolower((string) ($r['name'] ?? '')), $searchFilter);
                $countryMatch = str_contains(mb_strtolower((string) ($r['countryName'] ?? '')), $searchFilter);

                if (!$emailMatch && !$nameMatch && !$countryMatch) {
                    continue;
                }
            }

            $row = [
                $r['email'],
                $r['name'] ?? '',
                $r['status'],
            ];
            if ($hasAb) {
                $row[] = $r['abVariant'] ?? '';
            }
            $row[] = $r['countryCode'] ?? '';
            $row[] = $r['countryName'] ?? '';
            $row[] = $r['sentAt'] ?? '';
            $row[] = $r['openedAt'] ?? '';
            $row[] = $r['clickedAt'] ?? '';
            $row[] = $r['failedReason'] ?? '';

            fputcsv($output, \App\Lib\CsvSafe::row($row));
        }
    }

    /**
     * One report row at a time. The cursor is UNBUFFERED (rows are fetched as they are read, not all up front); no other
     * query may run on this connection while the generator is being consumed, and the buffered mode is restored when it ends.
     *
     * @return \Generator<int, array<string,mixed>>
     */
    /** One row per queued recipient with its log row; shared by the full walk and the single-page read. */
    private const REPORT_QUEUE_SQL = "SELECT q.to_email, c.name, q.status AS queue_status, q.error_message, q.ab_variant,
                    l.sent_at, l.opened_at, l.clicked_at, l.failed_reason,
                    COALESCE(l.country_code, c.country_code) AS country_code
             FROM cm_email_queue q
             LEFT JOIN cm_contacts c ON c.id = q.contact_id
             LEFT JOIN cm_email_logs l ON l.campaign_id = q.campaign_id AND l.contact_id = q.contact_id
             WHERE q.campaign_id = :id";

    /**
     * One page of the unfiltered recipient list, read with LIMIT/OFFSET instead of walking every recipient in PHP.
     * Returns null when the queue holds no rows for the campaign (purged queue): the caller then reads the logs.
     *
     * @return array{0: int, 1: list<array<string,mixed>>}|null
     */
    private static function reportPageFromQueue(PDO $pdo, int $campaignId, int $offset, int $limit): ?array
    {
        $count = $pdo->prepare('SELECT COUNT(*) FROM cm_email_queue WHERE campaign_id = :id');
        $count->execute(['id' => $campaignId]);
        $total = (int) $count->fetchColumn();
        if ($total === 0) {
            return null;
        }

        $stmt = $pdo->prepare(self::REPORT_QUEUE_SQL . ' ORDER BY q.id ASC LIMIT ' . max(0, $limit) . ' OFFSET ' . max(0, $offset));
        $stmt->execute(['id' => $campaignId]);
        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rows[] = self::reportRow($row);
        }

        return [$total, $rows];
    }

    private static function eachReportRecipient(PDO $pdo, int $campaignId): \Generator
    {
        $buffered = $pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);

        try {
            yield from self::streamReportRows($pdo, $campaignId);
        } finally {
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);
        }
    }

    /**
     * @return \Generator<int, array<string,mixed>>
     */
    private static function streamReportRows(PDO $pdo, int $campaignId): \Generator
    {
        // First check if queue has rows
        $stmt = $pdo->prepare(self::REPORT_QUEUE_SQL . ' ORDER BY q.id ASC');
        $stmt->execute(['id' => $campaignId]);
        $any = false;
        foreach ($stmt as $row) {
            $any = true;
            yield self::reportRow($row);
        }
        $stmt->closeCursor();

        if (!$any) {
            // Fallback to logs directly (e.g. purged queue)
            $logStmt = $pdo->prepare(
                "SELECT COALESCE(c.email, '') AS to_email, c.name, 'sent' AS queue_status, l.ab_variant,
                        l.failed_reason AS error_message, l.sent_at, l.opened_at, l.clicked_at, l.failed_reason,
                        COALESCE(l.country_code, c.country_code) AS country_code
                 FROM cm_email_logs l
                 LEFT JOIN cm_contacts c ON c.id = l.contact_id
                 WHERE l.campaign_id = :id
                 ORDER BY l.id ASC",
            );
            $logStmt->execute(['id' => $campaignId]);
            foreach ($logStmt as $row) {
                yield self::reportRow($row);
            }
            $logStmt->closeCursor();
        }
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private static function reportRow(array $row): array
    {
        $derivedStatus = self::deriveRecipientStatus(
            $row['queue_status'] ?? null,
            $row['sent_at'] ?? null,
            $row['opened_at'] ?? null,
            $row['clicked_at'] ?? null,
            $row['failed_reason'] ?? null,
            $row['error_message'] ?? null,
        );

        $failedReason = $row['failed_reason'] ?? $row['error_message'] ?? null;
        $rawCc = !empty($row['country_code']) ? strtoupper(trim((string) $row['country_code'])) : null;

        return [
            'email' => (string) $row['to_email'],
            'name' => $row['name'] !== null ? (string) $row['name'] : null,
            'status' => $derivedStatus,
            'abVariant' => $row['ab_variant'] !== null ? (string) $row['ab_variant'] : null,
            'countryCode' => $rawCc ?? '',
            'countryName' => ProHooks::countryName($rawCc),
            'countryFlag' => ProHooks::countryFlag($rawCc),
            'sentAt' => $row['sent_at'] !== null ? (string) $row['sent_at'] : null,
            'openedAt' => $row['opened_at'] !== null ? (string) $row['opened_at'] : null,
            'clickedAt' => $row['clicked_at'] !== null ? (string) $row['clicked_at'] : null,
            'failedReason' => $failedReason,
            'isHardBounce' => $derivedStatus === 'failed' && $failedReason !== null
                && BounceClassifier::isHard($failedReason),
        ];
    }

    private static function deriveRecipientStatus(
        ?string $queueStatus,
        ?string $sentAt,
        ?string $openedAt,
        ?string $clickedAt,
        ?string $failedReason,
        ?string $errorMessage,
    ): string {
        if ($clickedAt !== null && $clickedAt !== '') {
            return 'clicked';
        }

        if ($openedAt !== null && $openedAt !== '') {
            return 'opened';
        }

        if ($queueStatus === 'failed' || ($failedReason !== null && $failedReason !== '')) {
            return 'failed';
        }

        if ($queueStatus === 'sent' || ($sentAt !== null && $sentAt !== '')) {
            return 'sent';
        }

        if ($queueStatus === 'processing') {
            return 'sending';
        }

        return 'queued';
    }

    /**
     * @return array{enabled?: bool, source?: string, medium?: string}
     */
    public static function getDefaultUtm(): array
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'default_utm'");
        $stmt->execute();
        $raw = $stmt->fetchColumn();

        if ($raw !== false && $raw !== null) {
            $decoded = Json::decode((string) $raw);
            if (is_array($decoded)) {
                /** @var array{enabled?: bool, source?: string, medium?: string} $decoded */
                return $decoded;
            }
        }

        return ['enabled' => true, 'source' => 'newsletter', 'medium' => 'email'];
    }

    public static function slugify(string $text): string
    {
        $text = (string) preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = (string) preg_replace('~[^-\w]+~', '', (string) $text);
        $text = trim((string) $text, '-');
        $text = (string) preg_replace('~-+~', '-', (string) $text);
        $text = strtolower((string) $text);

        return $text !== '' ? $text : 'campaign';
    }

    /**
     * @return array<string,mixed>
     * @throws CampaignNotFoundException
     */
    private static function loadCampaign(PDO $pdo, int $campaignId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM cm_campaigns WHERE id = :id');
        $stmt->execute(['id' => $campaignId]);
        $row = $stmt->fetch();

        if ($row === false) {
            throw new CampaignNotFoundException("Campaign {$campaignId} not found");
        }

        return $row;
    }
}
