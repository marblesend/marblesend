<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\ContactGroups;
use App\Lib\ContactStatus;
use App\Lib\CsvImporter;
use App\Lib\Db;
use App\Lib\DemoMode;
use App\Lib\Json;
use App\Lib\ProHooks;
use App\Lib\RateLimiter;
use App\Services\DoubleOptInService;
use App\Services\SesCompliancePolicy;

final class ContactController
{
    /**
     * POST /api/contacts — upsert. New contacts from a double
     * opt-in source come back 'pending' with a confirmation email
     * already queued; `double_opt_in` overrides the default for this call
     * only. Never affects an existing contact's status
     * (CsvImporter::upsertOne() never downgrades/upgrades on update).
     *
     * Default when `double_opt_in` isn't given (setting
     * `default_double_opt_in`): OFF for a session-authenticated call (the
     * admin manually adding a known contact via the Contacts UI — same
     * treatment as CSV import), but the installation-wide public-form
     * default for an API-key call (an external integration acting on
     * behalf of a public form, e.g. the WordPress plugin).
     *
     * @param array<string,string> $params
     */
    public function upsert(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        $email = trim((string) ($input['email'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));

        if ($name === '') {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => ['name' => 'required']], 400);
        }

        $tags = is_array($input['tags'] ?? null) ? array_map('strval', $input['tags']) : [];
        $customFields = is_array($input['custom_fields'] ?? null) ? $input['custom_fields'] : [];
        $externalRef = isset($input['external_ref']) ? (string) $input['external_ref'] : null;
        $groupIds = $this->parseGroupIds($input, 'group_ids');
        $consentSource = Auth::checkSession() ? 'manual' : 'api';
        if ($consentSource === 'api' && SesCompliancePolicy::isEnforced()
            && !RateLimiter::hit('contacts_api:' . hash('sha256', (string) Auth::getBearerToken()), 120, 60)) {
            Json::error('Too many requests', 'RATE_LIMITED', [], 429);
        }
        $requireOptIn = SesCompliancePolicy::requireOptIn(
            $consentSource,
            array_key_exists('double_opt_in', $input) ? (bool) $input['double_opt_in'] : null,
            DoubleOptInService::defaultDoubleOptIn(),
        );

        try {
            $result = CsvImporter::upsertOne($email, $name, $tags, $externalRef, $customFields, $consentSource, $requireOptIn, $groupIds);
        } catch (\InvalidArgumentException $e) {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => ['email' => $e->getMessage()]], 400);
        }

        if ($result['created'] && $result['status'] === 'pending') {
            DoubleOptInService::queueConfirmation((int) $result['id']);
        } elseif ($result['created'] && $result['status'] === ContactStatus::ACTIVE) {
            ProHooks::enrollAutoresponder((int) $result['id']);
            ProHooks::dispatchRule('contact.subscribed', (int) $result['id'], ['source' => $consentSource]);
            foreach ($groupIds ?? [] as $gid) {
                ProHooks::dispatchRule('contact.group_added', (int) $result['id'], ['group_id' => $gid]);
            }
            foreach ($tags as $tagStr) {
                ProHooks::dispatchRule('contact.tag_added', (int) $result['id'], ['tag' => $tagStr]);
            }
        }

        $row = Db::pdo()->prepare('SELECT email, name, tags, status FROM cm_contacts WHERE id = :id');
        $row->execute(['id' => $result['id']]);
        $contact = $row->fetch();

        if ($result['created'] && $contact !== false) {
            try {
                $tags = Json::decode((string) ($contact['tags'] ?? '[]'));
                ProHooks::enqueueWebhook('contact.subscribed', [
                    'contact' => [
                        'id' => (int) $result['id'],
                        'email' => (string) $contact['email'],
                        'name' => (string) ($contact['name'] ?? ''),
                        'tags' => is_array($tags) ? $tags : [],
                        'groups' => ContactGroups::forContacts([(int) $result['id']])[(int) $result['id']] ?? [],
                        'status' => (string) $contact['status'],
                        'source' => $consentSource,
                    ],
                ]);
            } catch (\Throwable $e) {
                error_log('[ContactController] webhook enqueue failed: ' . $e->getMessage());
            }
        }

        Json::success([
            'id' => $result['id'],
            'email' => $contact['email'],
            'created' => $result['created'],
            'status' => $contact['status'],
        ], $result['created'] ? 201 : 200);
    }

    /**
     * GET /api/contacts?tag=&status=&search=&date_from=&date_to=&page=1&limit=20
     * Supports multi-value tag and status for Contacts List.
     *
     * @param array<string,string> $params
     */
    public function list(array $params): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int) ($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $where = [];
        $bind = [];

        // Status filter: accepts string or array
        $rawStatus = $_GET['status'] ?? null;
        $statuses = [];

        if (is_array($rawStatus)) {
            $statuses = array_values(array_filter(array_map('strval', $rawStatus), static fn (string $s): bool => $s !== '' && $s !== 'all'));
        } elseif (is_string($rawStatus) && $rawStatus !== '' && $rawStatus !== 'all') {
            $statuses = array_map('trim', explode(',', $rawStatus));
            $statuses = array_values(array_filter($statuses, static fn (string $s): bool => $s !== ''));
        }

        if ($statuses !== []) {
            $statusPlaceholders = [];
            foreach ($statuses as $i => $st) {
                $ph = "status_{$i}";
                $statusPlaceholders[] = ":{$ph}";
                $bind[$ph] = $st;
            }
            $where[] = 'status IN (' . implode(',', $statusPlaceholders) . ')';
        }

        // Tag filter: accepts string or array (OR within tags)
        $rawTag = $_GET['tag'] ?? null;
        $tags = [];

        if (is_array($rawTag)) {
            $tags = array_values(array_filter(array_map('strval', $rawTag), static fn (string $t): bool => $t !== '' && $t !== 'all'));
        } elseif (is_string($rawTag) && $rawTag !== '' && $rawTag !== 'all') {
            $tags = array_map('trim', explode(',', $rawTag));
            $tags = array_values(array_filter($tags, static fn (string $t): bool => $t !== ''));
        }

        if ($tags !== []) {
            $tagConditions = [];
            foreach ($tags as $i => $tg) {
                $ph = "tag_{$i}";
                $tagConditions[] = "JSON_CONTAINS(tags, JSON_QUOTE(:{$ph}))";
                $bind[$ph] = $tg;
            }
            $where[] = '(' . implode(' OR ', $tagConditions) . ')';
        }

        // Exclude Tag filter: accepts string or array
        $rawExTag = $_GET['exclude_tag'] ?? null;
        $exTags = [];

        if (is_array($rawExTag)) {
            $exTags = array_values(array_filter(array_map('strval', $rawExTag), static fn (string $t): bool => $t !== '' && $t !== 'all'));
        } elseif (is_string($rawExTag) && $rawExTag !== '' && $rawExTag !== 'all') {
            $exTags = array_map('trim', explode(',', $rawExTag));
            $exTags = array_values(array_filter($exTags, static fn (string $t): bool => $t !== ''));
        }

        if ($exTags !== []) {
            $exTagConditions = [];
            foreach ($exTags as $i => $tg) {
                $ph = "ex_tag_{$i}";
                // COALESCE: `tags` is NULL for a contact that never had a tag, and NOT (NULL) is NULL, which dropped
                // every untagged contact from the result when a tag was excluded.
                $exTagConditions[] = "COALESCE(JSON_CONTAINS(tags, JSON_QUOTE(:{$ph})), 0)";
                $bind[$ph] = $tg;
            }
            $where[] = 'NOT (' . implode(' OR ', $exTagConditions) . ')';
        }

        // Group filter: accepts group_id as scalar, comma list or array (OR within groups)
        $rawGroup = $_GET['group_id'] ?? null;
        $groupFilter = ContactGroups::normalizeIds(
            is_array($rawGroup) ? $rawGroup : (is_string($rawGroup) && $rawGroup !== '' ? array_map('trim', explode(',', $rawGroup)) : []),
        );

        if ($groupFilter !== []) {
            $groupPh = [];
            foreach ($groupFilter as $i => $gid) {
                $groupPh[] = ":group_{$i}";
                $bind["group_{$i}"] = $gid;
            }
            $where[] = 'EXISTS (SELECT 1 FROM cm_contact_groups cg WHERE cg.contact_id = cm_contacts.id AND cg.group_id IN (' . implode(',', $groupPh) . '))';
        }

        // Exclude Group filter: accepts exclude_group_id as scalar, comma list or array
        $rawExGroup = $_GET['exclude_group_id'] ?? null;
        $exGroupFilter = ContactGroups::normalizeIds(
            is_array($rawExGroup) ? $rawExGroup : (is_string($rawExGroup) && $rawExGroup !== '' ? array_map('trim', explode(',', $rawExGroup)) : []),
        );

        if ($exGroupFilter !== []) {
            $exGroupPh = [];
            foreach ($exGroupFilter as $i => $gid) {
                $exGroupPh[] = ":ex_group_{$i}";
                $bind["ex_group_{$i}"] = $gid;
            }
            $where[] = 'NOT EXISTS (SELECT 1 FROM cm_contact_groups cg WHERE cg.contact_id = cm_contacts.id AND cg.group_id IN (' . implode(',', $exGroupPh) . '))';
        }

        $dateFrom = $_GET['date_from'] ?? null;
        if (is_string($dateFrom) && $dateFrom !== '') {
            $where[] = 'created_at >= :date_from';
            $bind['date_from'] = $dateFrom . ' 00:00:00';
        }

        $dateTo = $_GET['date_to'] ?? null;
        if (is_string($dateTo) && $dateTo !== '') {
            $where[] = 'created_at <= :date_to';
            $bind['date_to'] = $dateTo . ' 23:59:59';
        }

        $search = $_GET['search'] ?? null;

        if (is_string($search) && $search !== '') {
            $where[] = '(email LIKE :search_email OR name LIKE :search_name)';
            $bind['search_email'] = '%' . $search . '%';
            $bind['search_name'] = '%' . $search . '%';
        }

        $sort = (string) ($_GET['sort'] ?? 'recent');
        $orderSql = match ($sort) {
            'name' => 'ORDER BY name ASC, email ASC',
            'status' => 'ORDER BY status ASC, created_at DESC',
            default => 'ORDER BY created_at DESC',
        };

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
        $pdo = Db::pdo();

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM cm_contacts {$whereSql}");
        $countStmt->execute($bind);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT id, external_ref, email, name, tags, custom_fields, status, suppressed_reason, created_at, updated_at
             FROM cm_contacts {$whereSql}
             {$orderSql} LIMIT {$limit} OFFSET {$offset}",
        );
        $stmt->execute($bind);
        $rows = $stmt->fetchAll();

        $groupsByContact = ContactGroups::forContacts(array_map(static fn (array $r): int => (int) $r['id'], $rows), $pdo);

        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['tags'] = json_decode((string) $row['tags'], true) ?? [];
            $row['custom_fields'] = json_decode((string) ($row['custom_fields'] ?? '{}'), true) ?? [];
            $row['groups'] = $groupsByContact[$row['id']] ?? [];
        }
        unset($row);

        Json::success(['data' => $rows, 'total' => $total, 'page' => $page, 'limit' => $limit]);
    }

    /**
     * GET /api/contacts/:id — detail & consent audit info for Detail Drawer.
     *
     * @param array<string,string> $params
     */
    public function show(array $params): void
    {
        $id = (int) $params['id'];
        $pdo = Db::pdo();
        $stmt = $pdo->prepare(
            'SELECT id, external_ref, email, name, tags, custom_fields, status, suppressed_reason,
                    consecutive_soft_bounces, consent_source, consent_at, confirmed_at, confirm_ip,
                    created_at, updated_at
             FROM cm_contacts WHERE id = :id',
        );
        $stmt->execute(['id' => $id]);
        $contact = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($contact === false) {
            Json::error('Contact not found', 'NOT_FOUND', [], 404);
        }

        $contact['id'] = (int) $contact['id'];
        $contact['tags'] = json_decode((string) $contact['tags'], true) ?? [];
        $contact['custom_fields'] = json_decode((string) ($contact['custom_fields'] ?? '{}'), true) ?? [];
        $contact['consecutive_soft_bounces'] = (int) $contact['consecutive_soft_bounces'];
        $contact['groups'] = ContactGroups::forContacts([$id], $pdo)[$id] ?? [];

        // Get email logs stats for this contact
        $logsStmt = $pdo->prepare('SELECT COUNT(*) as sent_count, MAX(sent_at) as last_sent_at, MAX(opened_at) as last_opened_at, MAX(clicked_at) as last_clicked_at FROM cm_email_logs WHERE contact_id = :id');
        $logsStmt->execute(['id' => $id]);
        $logsMeta = $logsStmt->fetch(\PDO::FETCH_ASSOC) ?: [];

        // Consent log — real columns, not a heuristic guess from external_ref.
        $contact['audit'] = [
            'source' => $contact['consent_source'] ?? 'manual',
            'opt_in_time' => $contact['consent_at'] ?? $contact['created_at'],
            'confirmed_time' => $contact['confirmed_at'],
            'ip_address' => $contact['confirm_ip'],
            'sent_count' => (int) ($logsMeta['sent_count'] ?? 0),
            'last_sent_at' => $logsMeta['last_sent_at'] ?? null,
            'last_opened_at' => $logsMeta['last_opened_at'] ?? null,
            'last_clicked_at' => $logsMeta['last_clicked_at'] ?? null,
            'events' => $this->auditEvents($id, $pdo),
        ];

        Json::success($contact);
    }

    /**
     * GET /api/contacts/:id/export — export all contact data + email event logs in JSON (GDPR compliance).
     *
     * @param array<string,string> $params
     */
    public function exportGdpr(array $params): void
    {
        $id = (int) $params['id'];
        $pdo = Db::pdo();
        $stmt = $pdo->prepare(
            'SELECT id, external_ref, email, name, tags, custom_fields, status, suppressed_reason,
                    consecutive_soft_bounces, consent_source, consent_at, confirmed_at, confirm_ip,
                    country_code, created_at, updated_at
             FROM cm_contacts WHERE id = :id',
        );
        $stmt->execute(['id' => $id]);
        $contact = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($contact === false) {
            Json::error('Contact not found', 'NOT_FOUND', [], 404);
        }

        $contact['id'] = (int) $contact['id'];
        $contact['tags'] = json_decode((string) $contact['tags'], true) ?? [];
        $contact['custom_fields'] = json_decode((string) ($contact['custom_fields'] ?? '{}'), true) ?? [];
        $contact['groups'] = ContactGroups::forContacts([$id], $pdo)[$id] ?? [];

        $logsStmt = $pdo->prepare('SELECT id, campaign_id, template_id, subject, ab_variant, country_code, sent_at, opened_at, clicked_at, failed_reason FROM cm_email_logs WHERE contact_id = :id ORDER BY sent_at DESC');
        $logsStmt->execute(['id' => $id]);
        $logs = $logsStmt->fetchAll(\PDO::FETCH_ASSOC);

        $enrolStmt = $pdo->prepare(
            'SELECT e.autoresponder_id, a.name AS autoresponder_name, e.cycle_year, e.current_step_order, e.status,
                    e.enrolled_at, e.next_run_at, e.last_sent_at, e.completed_at
             FROM cm_autoresponder_enrollments e
             LEFT JOIN cm_autoresponders a ON a.id = e.autoresponder_id
             WHERE e.contact_id = :id ORDER BY e.enrolled_at DESC, e.id DESC',
        );
        $enrolStmt->execute(['id' => $id]);
        $enrolments = $enrolStmt->fetchAll(\PDO::FETCH_ASSOC);

        $runsStmt = $pdo->prepare(
            'SELECT l.rule_id, r.name AS rule_name, l.trigger_event, l.trigger_meta, l.actions_taken, l.status, l.created_at
             FROM cm_automation_rule_logs l
             LEFT JOIN cm_automation_rules r ON r.id = l.rule_id
             WHERE l.contact_id = :id ORDER BY l.id DESC',
        );
        $runsStmt->execute(['id' => $id]);
        $runs = $runsStmt->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($runs as &$run) {
            $run['trigger_meta'] = json_decode((string) ($run['trigger_meta'] ?? ''), true);
            $run['actions_taken'] = json_decode((string) ($run['actions_taken'] ?? ''), true) ?? [];
        }
        unset($run);

        $exportData = [
            'export_format' => 'marblesend_gdpr_v1',
            'exported_at' => gmdate('c'),
            'contact' => $contact,
            'email_history' => $logs,
            'autoresponder_enrollments' => $enrolments,
            'automation_rule_runs' => $runs,
            'standing_history' => $this->auditEvents($id, $pdo, null),
        ];

        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="contact_' . $id . '_gdpr_export.json"');
        echo Json::encode($exportData);
    }

    /**
     * POST /api/contacts/bulk — bulk actions.
     * Body: { contact_ids: [1, 2], action: "add_tag|remove_tag|suppress", payload: { tag: "..." } }
     *
     * @param array<string,string> $params
     */
    public function bulk(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        $contactIds = $input['contact_ids'] ?? null;

        if (!is_array($contactIds) || $contactIds === []) {
            Json::error('contact_ids array is required and cannot be empty', 'VALIDATION_ERROR', [], 400);
        }

        $contactIds = array_values(array_unique(array_map('intval', $contactIds)));

        if (count($contactIds) > 500) {
            Json::error('Maximum 500 contact_ids allowed per bulk request', 'VALIDATION_ERROR', [], 400);
        }

        $action = (string) ($input['action'] ?? '');
        $allowedActions = ['add_tag', 'remove_tag', 'add_group', 'remove_group', 'suppress', 'delete'];

        if (!in_array($action, $allowedActions, true)) {
            Json::error("Invalid action '{$action}'. Allowed: " . implode(', ', $allowedActions), 'VALIDATION_ERROR', [], 400);
        }

        $payload = is_array($input['payload'] ?? null) ? $input['payload'] : [];
        $tag = trim((string) ($payload['tag'] ?? ''));

        if (($action === 'add_tag' || $action === 'remove_tag') && $tag === '') {
            Json::error('payload.tag is required for tag actions', 'VALIDATION_ERROR', [], 400);
        }

        $groupId = (int) ($payload['group_id'] ?? 0);

        if (($action === 'add_group' || $action === 'remove_group')
            && ($groupId <= 0 || ContactGroups::existingIds([$groupId]) === [])) {
            Json::error('payload.group_id must be an existing group', 'VALIDATION_ERROR', [], 400);
        }

        $pdo = Db::pdo();
        $updated = 0;
        $failed = [];

        // Check which IDs actually exist
        $placeholders = implode(',', array_fill(0, count($contactIds), '?'));
        $stmt = $pdo->prepare("SELECT id, tags, status FROM cm_contacts WHERE id IN ({$placeholders})");
        $stmt->execute($contactIds);
        $existing = $stmt->fetchAll(\PDO::FETCH_UNIQUE | \PDO::FETCH_ASSOC);

        foreach ($contactIds as $id) {
            if (!isset($existing[$id])) {
                $failed[] = ['id' => $id, 'reason' => 'Contact not found'];
                continue;
            }

            $currentTags = is_string($existing[$id]['tags']) ? (json_decode($existing[$id]['tags'], true) ?? []) : [];

            if ($action === 'suppress') {
                ContactStatus::suppress($id, 'Manually suppressed (bulk action)');
                $updated++;
            } elseif ($action === 'delete') {
                ContactStatus::unsubscribe($id);
                $updated++;
            } elseif ($action === 'add_tag') {
                if (!in_array($tag, $currentTags, true)) {
                    $currentTags[] = $tag;
                    $updateStmt = $pdo->prepare('UPDATE cm_contacts SET tags = :tags, updated_at = NOW() WHERE id = :id');
                    $updateStmt->execute(['tags' => Json::encode($currentTags), 'id' => $id]);
                }
                if ($existing[$id]['status'] === ContactStatus::ACTIVE) {
                    ProHooks::enrollAutoresponder($id);
                }
                ProHooks::dispatchRule('contact.tag_added', $id, ['tag' => $tag]);
                $updated++;
            } elseif ($action === 'add_group') {
                ContactGroups::add($id, [$groupId], $pdo);
                if ($existing[$id]['status'] === ContactStatus::ACTIVE) {
                    ProHooks::enrollAutoresponder($id);
                }
                ProHooks::dispatchRule('contact.group_added', $id, ['group_id' => $groupId]);
                $updated++;
            } elseif ($action === 'remove_group') {
                ContactGroups::remove($id, $groupId, $pdo);
                ProHooks::dispatchRule('contact.group_removed', $id, ['group_id' => $groupId]);
                $updated++;
            } elseif ($action === 'remove_tag') {
                $newTags = array_values(array_filter($currentTags, static fn (string $t): bool => $t !== $tag));
                $updateStmt = $pdo->prepare('UPDATE cm_contacts SET tags = :tags, updated_at = NOW() WHERE id = :id');
                $updateStmt->execute(['tags' => Json::encode($newTags), 'id' => $id]);
                ProHooks::dispatchRule('contact.tag_removed', $id, ['tag' => $tag]);
                $updated++;
            }
        }

        Json::success(['updated' => $updated, 'failed' => $failed]);
    }

    /**
     * Data rows in an uploaded CSV (header excluded). A file too large to be a sample counts as over any limit.
     */
    private static function importRowCount(string $path): int
    {
        $size = @filesize($path);
        if ($size === false || $size > 262144) {
            return PHP_INT_MAX;
        }

        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        return $lines === false ? PHP_INT_MAX : max(0, count($lines) - 1);
    }

    /**
     * POST /api/contacts/import — multipart: file, map_email, map_name, map_tags.
     *
     * @param array<string,string> $params
     */
    public function import(array $params): void
    {
        $this->requireCsrf();

        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            Json::error('No file uploaded', 'VALIDATION_ERROR', [], 400);
        }

        if (DemoMode::enabled() && self::importRowCount((string) $_FILES['file']['tmp_name']) > DemoMode::importMax()) {
            // A shared demo must not become a place where people park real address lists.
            Json::error(__('demo.import_limit', ['max' => DemoMode::importMax()]), DemoMode::ERROR_CODE, [], 403);
        }

        $columnMap = ['email' => (string) ($_POST['map_email'] ?? 'email')];

        if (!empty($_POST['map_name'])) {
            $columnMap['name'] = (string) $_POST['map_name'];
        }

        if (!empty($_POST['map_tags'])) {
            $columnMap['tags'] = (string) $_POST['map_tags'];
        }

        // While the SES relay is in use, the admin must attest that the list is permission-based.
        if (SesCompliancePolicy::isEnforced() && (string) ($_POST['attest'] ?? '') !== '1') {
            Json::error(__('contacts.import.attest_required'), 'ATTESTATION_REQUIRED', [], 400);
        }

        try {
            // consent_source/consent_at are recorded for new contacts either way.
            $importGroupIds = null;

            if (isset($_POST['group_ids']) && (string) $_POST['group_ids'] !== '') {
                $importGroupIds = ContactGroups::existingIds(ContactGroups::normalizeIds(array_map('trim', explode(',', (string) $_POST['group_ids']))));

                if ($importGroupIds === []) {
                    Json::error('group_ids must reference existing groups', 'VALIDATION_ERROR', [], 400);
                }
            }

            $result = CsvImporter::import($_FILES['file']['tmp_name'], $columnMap, 'import', $importGroupIds);
        } catch (\InvalidArgumentException $e) {
            Json::error($e->getMessage(), 'VALIDATION_ERROR', [], 400);
        }

        try {
            ProHooks::enqueueWebhook('contacts.imported', [
                'count' => (int) $result['inserted'] + (int) $result['updated'],
            ]);
        } catch (\Throwable $e) {
            error_log('[ContactController] import webhook enqueue failed: ' . $e->getMessage());
        }

        Json::success($result);
    }

    /**
     * PUT /api/contacts/:id — update profile fields/tags.
     *
     * @param array<string,string> $params
     */
    public function update(array $params): void
    {
        $this->requireCsrf();
        $id = (int) $params['id'];
        $input = $this->readJsonBody();

        $pdo = Db::pdo();
        $stmt = $pdo->prepare('SELECT * FROM cm_contacts WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $existing = $stmt->fetch();

        if ($existing === false) {
            Json::error('Contact not found', 'NOT_FOUND', [], 404);
        }

        $oldTags = is_string($existing['tags']) ? (json_decode($existing['tags'], true) ?? []) : [];
        $oldGroups = array_column(ContactGroups::forContacts([$id], $pdo)[$id] ?? [], 'id');

        $name = isset($input['name']) ? trim((string) $input['name']) : (string) $existing['name'];
        $tags = isset($input['tags']) && is_array($input['tags']) ? array_map('strval', $input['tags']) : $oldTags;
        $customFields = isset($input['custom_fields']) && is_array($input['custom_fields']) ? $input['custom_fields'] : json_decode((string) $existing['custom_fields'], true) ?? [];

        $update = $pdo->prepare('UPDATE cm_contacts SET name = :name, tags = :tags, custom_fields = :custom_fields WHERE id = :id');
        $update->execute([
            'name' => $name,
            'tags' => Json::encode($tags),
            'custom_fields' => Json::encode($customFields),
            'id' => $id,
        ]);

        $groupIds = $this->parseGroupIds($input, 'group_ids');

        if ($groupIds !== null) {
            ContactGroups::replace($id, $groupIds, $pdo);

            $addedGroups = array_diff($groupIds, $oldGroups);
            $removedGroups = array_diff($oldGroups, $groupIds);
            foreach ($addedGroups as $gid) {
                ProHooks::dispatchRule('contact.group_added', $id, ['group_id' => (int) $gid]);
            }
            foreach ($removedGroups as $gid) {
                ProHooks::dispatchRule('contact.group_removed', $id, ['group_id' => (int) $gid]);
            }
        }

        $addedTags = array_diff($tags, $oldTags);
        $removedTags = array_diff($oldTags, $tags);
        foreach ($addedTags as $t) {
            ProHooks::dispatchRule('contact.tag_added', $id, ['tag' => $t]);
        }
        foreach ($removedTags as $t) {
            ProHooks::dispatchRule('contact.tag_removed', $id, ['tag' => $t]);
        }

        if ($existing['status'] === ContactStatus::ACTIVE) {
            ProHooks::enrollAutoresponder($id);
        }

        Json::success(['id' => $id]);
    }

    /**
     * DELETE /api/contacts/:id — soft: status='unsubscribed' (state
     * machine, reversible — never a hard delete/row removal here;
     * permanent GDPR delete, ?permanent=1 — hard-deletes the row +
     * its email logs (queue rows cascade via FK), with no reversal.
     *
     * @param array<string,string> $params
     */
    public function delete(array $params): void
    {
        $this->requireCsrf();
        $id = (int) $params['id'];

        if (($_GET['permanent'] ?? '') === '1') {
            $pdo = Db::pdo();
            $exists = $pdo->prepare('SELECT 1 FROM cm_contacts WHERE id = :id');
            $exists->execute(['id' => $id]);

            if ($exists->fetchColumn() === false) {
                Json::error('Contact not found', 'NOT_FOUND', [], 404);
            }

            $pdo->prepare('DELETE FROM cm_email_logs WHERE contact_id = :id')->execute(['id' => $id]);
            $pdo->prepare('DELETE FROM cm_contacts WHERE id = :id')->execute(['id' => $id]);

            Json::success(['id' => $id, 'deleted' => true]);
        }

        ContactStatus::unsubscribe($id);

        Json::success(['id' => $id, 'status' => 'unsubscribed']);
    }

    /**
     * POST /api/contacts/:id/unsuppress — manual un-suppress (false
     * positive) · session. Body: { "reason": "3-500 characters" }. A suppressed address is one that bounced for good or
     * complained, so lifting it needs a stated reason, which is kept with the reason it was suppressed for.
     *
     * @param array<string,string> $params
     */
    public function unsuppress(array $params): void
    {
        $this->requireCsrf();
        $id = (int) $params['id'];

        $given = $this->readJsonBody()['reason'] ?? null;
        $reason = is_string($given) ? trim((string) preg_replace('/\s+/u', ' ', $given)) : '';
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 500) {
            Json::error('A reason of 3 to 500 characters is required to un-suppress a contact', 'VALIDATION_ERROR', ['field' => 'reason'], 422);
        }

        $pdo = Db::pdo();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("SELECT suppressed_reason FROM cm_contacts WHERE id = :id AND status = 'suppressed' FOR UPDATE");
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);

            if ($row === false) {
                $pdo->rollBack();
                Json::error('Contact not found or not currently suppressed', 'NOT_FOUND', [], 404);
            }

            ContactStatus::reactivate($id);
            $pdo->prepare('INSERT INTO cm_contact_audit (contact_id, event, reason, previous_reason) VALUES (:id, :event, :reason, :previous)')
                ->execute(['id' => $id, 'event' => 'unsuppressed', 'reason' => $reason, 'previous' => $row['suppressed_reason'] ?? null]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        Json::success(['id' => $id, 'status' => 'active']);
    }

    /**
     * The newest recorded changes to a contact's standing (see POST /api/contacts/:id/unsuppress), newest first.
     *
     * @return list<array{event:string, reason:string, previous_reason:?string, created_at:string}>
     */
    private function auditEvents(int $contactId, \PDO $pdo, ?int $limit = 20): array
    {
        $stmt = $pdo->prepare(
            'SELECT event, reason, previous_reason, created_at FROM cm_contact_audit WHERE contact_id = :id ORDER BY id DESC'
            . ($limit === null ? '' : ' LIMIT ' . $limit),
        );
        $stmt->execute(['id' => $contactId]);

        /** @var list<array{event:string, reason:string, previous_reason:?string, created_at:string}> $rows */
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return $rows;
    }

    /**
     * POST /api/contacts/:id/resend-confirmation — resend the double
     * opt-in confirmation email, rate limited 1/10min/contact.
     *
     * @param array<string,string> $params
     */
    public function resendConfirmation(array $params): void
    {
        $this->requireCsrf();
        $id = (int) $params['id'];

        $result = DoubleOptInService::resend($id);

        if (!$result['ok']) {
            $reason = $result['reason'] ?? 'unknown';
            $code = $reason === 'rate_limited' ? 429 : 400;
            Json::error("Could not resend confirmation: {$reason}", 'VALIDATION_ERROR', ['reason' => $reason], $code);
        }

        Json::success(['id' => $id, 'resent' => true]);
    }

    /**
     * GET /api/contacts/tags — distinct tags list across all contacts (for tag filter dropdowns).
     *
     * @param array<string,string> $params
     */
    public function tags(array $params): void
    {
        $pdo = Db::pdo();
        $stmt = $pdo->query('SELECT tags FROM cm_contacts WHERE tags IS NOT NULL');
        $rows = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        $tagSet = [];
        foreach ($rows as $json) {
            if (!is_string($json) || $json === '') {
                continue;
            }
            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                foreach ($decoded as $t) {
                    if (is_string($t) && trim($t) !== '') {
                        $tagSet[trim($t)] = true;
                    }
                }
            }
        }

        $allTags = array_keys($tagSet);
        sort($allTags, SORT_NATURAL | SORT_FLAG_CASE);

        self::jsonResponse(['tags' => $allTags]);
    }

    /**
     * @param array<string,mixed> $payload
     */
    private static function jsonResponse(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo Json::encode($payload);
    }

    private function requireCsrf(): void
    {
        if (!Auth::verifyCsrf((string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
            Json::error('Invalid CSRF token', 'FORBIDDEN', [], 403);
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');

        if ($raw === false || $raw === '') {
            return [];
        }

        try {
            $decoded = Json::decode($raw);
        } catch (\JsonException) {
            Json::error('Malformed JSON body', 'VALIDATION_ERROR', [], 400);
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Reads an optional group id list from the body. Absent key → null (caller applies its default);
     * present but empty/unknown ids → 400 so a typo never silently lands a contact in General.
     *
     * @param array<string,mixed> $input
     * @return int[]|null
     */
    private function parseGroupIds(array $input, string $key): ?array
    {
        if (!array_key_exists($key, $input)) {
            return null;
        }

        $ids = ContactGroups::existingIds(ContactGroups::normalizeIds($input[$key]));

        if ($ids === []) {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => [$key => 'at least one existing group is required']], 400);
        }

        return $ids;
    }

    /**
     * GET /api/groups — every group with member counts (`contact_count` = all members, `active_count` = status 'active').
     *
     * @param array<string,string> $params
     */
    public function groupsList(array $params): void
    {
        $rows = Db::pdo()->query(
            "SELECT g.id, g.name, g.is_default, g.is_public, g.description, g.created_at,
                    COUNT(cg.contact_id) AS contact_count,
                    COALESCE(SUM(c.status = 'active'), 0) AS active_count
             FROM cm_groups g
             LEFT JOIN cm_contact_groups cg ON cg.group_id = g.id
             LEFT JOIN cm_contacts c ON c.id = cg.contact_id
             GROUP BY g.id, g.name, g.is_default, g.is_public, g.description, g.created_at
             ORDER BY g.is_default DESC, g.name ASC",
        )->fetchAll();

        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['is_default'] = (bool) $row['is_default'];
            $row['is_public'] = (bool) ($row['is_public'] ?? 0);
            $row['description'] = $row['description'] !== null ? (string) $row['description'] : null;
            $row['contact_count'] = (int) $row['contact_count'];
            $row['active_count'] = (int) $row['active_count'];
        }
        unset($row);

        Json::success(['groups' => $rows]);
    }

    /**
     * POST /api/groups — body { name, is_public?, description? }.
     *
     * @param array<string,string> $params
     */
    public function groupCreate(array $params): void
    {
        $this->requireCsrf();
        $body = $this->readJsonBody();
        $name = $this->validGroupName($body);
        $pdo = Db::pdo();

        if ($this->groupNameTaken($pdo, $name, 0)) {
            Json::error('Group name already exists', 'VALIDATION_ERROR', ['fields' => ['name' => 'duplicate']], 409);
        }

        $isPublic = !empty($body['is_public']) ? 1 : 0;
        $description = isset($body['description']) && is_string($body['description']) ? trim($body['description']) : null;
        if ($description !== null && mb_strlen($description, 'UTF-8') > 255) {
            $description = mb_substr($description, 0, 255, 'UTF-8');
        }
        if ($description === '') {
            $description = null;
        }

        $pdo->prepare('INSERT INTO cm_groups (name, is_public, description) VALUES (:name, :is_public, :description)')
            ->execute(['name' => $name, 'is_public' => $isPublic, 'description' => $description]);

        Json::success(['id' => (int) $pdo->lastInsertId(), 'name' => $name, 'is_public' => (bool) $isPublic, 'description' => $description], 201);
    }

    /**
     * PUT /api/groups/:id — rename or update public preference status.
     *
     * @param array<string,string> $params
     */
    public function groupUpdate(array $params): void
    {
        $this->requireCsrf();
        $id = (int) $params['id'];
        $body = $this->readJsonBody();
        $pdo = Db::pdo();
        $group = $this->findGroup($pdo, $id);

        $isDefault = (int) $group['is_default'] === 1;
        $name = (string) $group['name'];

        if (array_key_exists('name', $body)) {
            if ($isDefault && trim((string) $body['name']) !== $name) {
                Json::error('The default group cannot be renamed', 'VALIDATION_ERROR', [], 400);
            }
            if (!$isDefault) {
                $name = $this->validGroupName($body);
                if ($this->groupNameTaken($pdo, $name, $id)) {
                    Json::error('Group name already exists', 'VALIDATION_ERROR', ['fields' => ['name' => 'duplicate']], 409);
                }
            }
        }

        $isPublic = array_key_exists('is_public', $body) ? (!empty($body['is_public']) ? 1 : 0) : (int) ($group['is_public'] ?? 0);
        $description = array_key_exists('description', $body)
            ? (is_string($body['description']) ? trim($body['description']) : null)
            : ($group['description'] ?? null);

        if ($description !== null && mb_strlen($description, 'UTF-8') > 255) {
            $description = mb_substr($description, 0, 255, 'UTF-8');
        }
        if ($description === '') {
            $description = null;
        }

        $pdo->prepare('UPDATE cm_groups SET name = :name, is_public = :is_public, description = :description WHERE id = :id')
            ->execute(['name' => $name, 'is_public' => $isPublic, 'description' => $description, 'id' => $id]);

        Json::success(['id' => $id, 'name' => $name, 'is_public' => (bool) $isPublic, 'description' => $description]);
    }

    /**
     * DELETE /api/groups/:id — removes the group and its memberships only (never contacts);
     * contacts left without a group return to the default group.
     *
     * @param array<string,string> $params
     */
    public function groupDelete(array $params): void
    {
        $this->requireCsrf();
        $id = (int) $params['id'];
        $pdo = Db::pdo();
        $group = $this->findGroup($pdo, $id);

        if ((int) $group['is_default'] === 1) {
            Json::error('The default group cannot be deleted', 'VALIDATION_ERROR', [], 400);
        }

        ContactGroups::delete($id, $pdo);

        Json::success(['id' => $id]);
    }

    /**
     * @param array<string,mixed> $input
     */
    private function validGroupName(array $input): string
    {
        $name = trim((string) ($input['name'] ?? ''));

        if ($name === '' || mb_strlen($name) > 100) {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => ['name' => 'required, max 100 chars']], 400);
        }

        return $name;
    }

    private function groupNameTaken(\PDO $pdo, string $name, int $exceptId): bool
    {
        $stmt = $pdo->prepare('SELECT 1 FROM cm_groups WHERE name = :name AND id <> :id LIMIT 1');
        $stmt->execute(['name' => $name, 'id' => $exceptId]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @return array<string,mixed>
     */
    private function findGroup(\PDO $pdo, int $id): array
    {
        $stmt = $pdo->prepare('SELECT id, name, is_default FROM cm_groups WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $group = $stmt->fetch();

        if ($group === false) {
            Json::error('Group not found', 'NOT_FOUND', [], 404);
        }

        return $group;
    }

    /**
     * GET /api/contacts/housekeeping
     *
     * @param array<string,string> $params
     */
    public function housekeepingPreview(array $params): void
    {
        $unconfirmedDays = max(1, min(365, (int) ($_GET['unconfirmed_days'] ?? 14)));
        $inactiveDays = max(1, min(730, (int) ($_GET['inactive_days'] ?? 180)));
        $minSent = max(1, min(100, (int) ($_GET['min_sent'] ?? 3)));

        $preview = ProHooks::housekeepingPreview($unconfirmedDays, $inactiveDays, $minSent);
        if ($preview === null) {
            Json::error(__('edition.pro_required'), 'PRO_EDITION_REQUIRED', ['capability' => 'housekeeping'], 403);
        }

        Json::success($preview);
    }

    /**
     * POST /api/contacts/housekeeping
     *
     * @param array<string,string> $params
     */
    public function housekeepingExecute(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        $target = trim((string) ($input['target'] ?? ''));
        if (!in_array($target, ['purge_unconfirmed', 'clean_inactive'], true)) {
            Json::error('Invalid housekeeping target', 'VALIDATION_ERROR', ['target' => 'Must be purge_unconfirmed or clean_inactive'], 400);
        }

        $days = max(1, min(730, (int) ($input['days'] ?? ($target === 'purge_unconfirmed' ? 14 : 180))));
        $minSent = max(1, min(100, (int) ($input['min_sent'] ?? 3)));
        $inactiveAction = trim((string) ($input['inactive_action'] ?? 'unsubscribe'));
        if (!in_array($inactiveAction, ['unsubscribe', 'reengage_group'], true)) {
            Json::error('Invalid inactive action', 'VALIDATION_ERROR', ['inactive_action' => 'Must be unsubscribe or reengage_group'], 400);
        }

        $reengageGroupId = isset($input['reengage_group_id']) ? (int) $input['reengage_group_id'] : null;

        try {
            $res = ProHooks::housekeepingExecute($target, $days, $minSent, $inactiveAction, $reengageGroupId);
            if ($res === null) {
                Json::error(__('edition.pro_required'), 'PRO_EDITION_REQUIRED', ['capability' => 'housekeeping'], 403);
            }
            Json::success($res);
        } catch (\InvalidArgumentException $e) {
            // Our own validation messages: safe to show.
            Json::error($e->getMessage(), 'VALIDATION_ERROR', [], 400);
        } catch (\Throwable $e) {
            // Anything else may carry SQL or paths: log it, answer generically.
            error_log('[ContactController] housekeeping failed: ' . $e::class . ': ' . $e->getMessage());
            Json::error('Housekeeping failed. See the server log for details.', 'HOUSEKEEPING_ERROR', [], 500);
        }
    }
}
