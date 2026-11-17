<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\ContactGroups;
use App\Lib\ContactStatus;
use App\Lib\CsvImporter;
use App\Lib\Db;
use App\Lib\Json;
use App\Lib\ProHooks;
use App\Lib\RateLimiter;
use App\Lib\Url;
use InvalidArgumentException;
use PDO;

final class SignupPageService
{
    public const SUBMISSION_RATE_LIMIT = 5;
    public const SUBMISSION_RATE_WINDOW_SEC = 60;

    public const EMAIL_RATE_LIMIT = 2;
    public const EMAIL_RATE_WINDOW_SEC = 3600;

    /**
     * Per-IP limiter (atomic counter in cm_rate_limits). The key is a hash of
     * the IP, so raw visitor addresses are never stored.
     */
    public static function allowSubmission(string $ip): bool
    {
        return RateLimiter::hit(
            'signup_ip_' . substr(hash('sha256', $ip), 0, 32),
            self::SUBMISSION_RATE_LIMIT,
            self::SUBMISSION_RATE_WINDOW_SEC,
        );
    }

    /**
     * Per-address limiter: stops the signup form being used to mail
     * confirmation requests to a third party over and over from many IPs.
     * Callers must NOT reveal a refusal to the visitor (no address probing);
     * they answer as if the submission succeeded and simply skip the send.
     */
    public static function allowEmailSubmission(string $email): bool
    {
        return RateLimiter::hit(
            'signup_em_' . substr(hash('sha256', strtolower(trim($email))), 0, 32),
            self::EMAIL_RATE_LIMIT,
            self::EMAIL_RATE_WINDOW_SEC,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function list(): array
    {
        $pdo = Db::pdo();
        $stmt = $pdo->query(
            'SELECT id, slug, title, description, show_name, consent_text, tags, group_ids, double_opt_in, enabled, status,
                    views_count, submissions_count, submissions_30d, created_at, updated_at
             FROM cm_signup_pages
             ORDER BY created_at DESC'
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $pages = [];
        foreach ($rows as $row) {
            $tags = [];
            if (!empty($row['tags'])) {
                $decoded = is_string($row['tags']) ? Json::decode($row['tags']) : $row['tags'];
                $tags = is_array($decoded) ? $decoded : [];
            }

            $views = (int) $row['views_count'];
            $subs = (int) $row['submissions_count'];
            $rate = $views > 0 ? round(($subs / $views) * 100, 1) : 0.0;

            $pages[] = [
                'id' => (int) $row['id'],
                'slug' => (string) $row['slug'],
                'title' => (string) $row['title'],
                'description' => $row['description'] !== null ? (string) $row['description'] : '',
                'show_name' => (bool) $row['show_name'],
                'consent_text' => $row['consent_text'] !== null ? (string) $row['consent_text'] : '',
                'tags' => $tags,
                'group_ids' => self::decodeGroupIds($row['group_ids'] ?? null),
                'double_opt_in' => (bool) $row['double_opt_in'],
                'enabled' => (bool) $row['enabled'],
                'status' => (string) $row['status'],
                'views_count' => $views,
                'submissions_count' => $subs,
                'submissions_30d' => (int) $row['submissions_30d'],
                'conversion_rate' => $rate,
                'url' => Url::to('/s/' . $row['slug']),
                'subscribe_url' => Url::to('/subscribe.php?p=' . $row['slug']),
                'created_at' => (string) $row['created_at'],
                'updated_at' => $row['updated_at'] !== null ? (string) $row['updated_at'] : null,
            ];
        }

        return [
            'pages' => $pages,
            'stats' => $this->getStats(),
        ];
    }

    /**
     * @return array{total_views: int, avg_conversion: float, active_pages: int, total_pages: int, submissions_30d: int}
     */
    public function getStats(): array
    {
        $pdo = Db::pdo();
        $stmt = $pdo->query(
            'SELECT 
                COALESCE(SUM(views_count), 0) AS total_views,
                COALESCE(SUM(submissions_count), 0) AS total_submissions,
                COALESCE(SUM(submissions_30d), 0) AS total_subs_30d,
                COUNT(id) AS total_pages,
                COALESCE(SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END), 0) AS active_pages
             FROM cm_signup_pages'
        );
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $views = (int) ($row['total_views'] ?? 0);
        $subs = (int) ($row['total_submissions'] ?? 0);
        $avgConv = $views > 0 ? round(($subs / $views) * 100, 1) : 0.0;

        return [
            'total_views' => $views,
            'avg_conversion' => $avgConv,
            'active_pages' => (int) ($row['active_pages'] ?? 0),
            'total_pages' => (int) ($row['total_pages'] ?? 0),
            'submissions_30d' => (int) ($row['total_subs_30d'] ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare(
            'SELECT id, slug, title, description, show_name, consent_text, tags, group_ids, double_opt_in, enabled, status,
                    views_count, submissions_count, submissions_30d, created_at, updated_at
             FROM cm_signup_pages
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $tags = [];
        if (!empty($row['tags'])) {
            $decoded = is_string($row['tags']) ? Json::decode($row['tags']) : $row['tags'];
            $tags = is_array($decoded) ? $decoded : [];
        }

        $views = (int) $row['views_count'];
        $subs = (int) $row['submissions_count'];

        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'title' => (string) $row['title'],
            'description' => $row['description'] !== null ? (string) $row['description'] : '',
            'show_name' => (bool) $row['show_name'],
            'consent_text' => $row['consent_text'] !== null ? (string) $row['consent_text'] : '',
            'tags' => $tags,
                'group_ids' => self::decodeGroupIds($row['group_ids'] ?? null),
            'double_opt_in' => (bool) $row['double_opt_in'],
            'enabled' => (bool) $row['enabled'],
            'status' => (string) $row['status'],
            'views_count' => $views,
            'submissions_count' => $subs,
            'submissions_30d' => (int) $row['submissions_30d'],
            'conversion_rate' => $views > 0 ? round(($subs / $views) * 100, 1) : 0.0,
            'url' => Url::to('/s/' . $row['slug']),
            'subscribe_url' => Url::to('/subscribe.php?p=' . $row['slug']),
            'created_at' => (string) $row['created_at'],
            'updated_at' => $row['updated_at'] !== null ? (string) $row['updated_at'] : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getBySlug(string $slug): ?array
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare(
            'SELECT id, slug, title, description, show_name, consent_text, tags, group_ids, double_opt_in, enabled, status,
                    views_count, submissions_count, submissions_30d, created_at, updated_at
             FROM cm_signup_pages
             WHERE slug = :slug'
        );
        $stmt->execute(['slug' => strtolower(trim($slug))]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $tags = [];
        if (!empty($row['tags'])) {
            $decoded = is_string($row['tags']) ? Json::decode($row['tags']) : $row['tags'];
            $tags = is_array($decoded) ? $decoded : [];
        }

        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'title' => (string) $row['title'],
            'description' => $row['description'] !== null ? (string) $row['description'] : '',
            'show_name' => (bool) $row['show_name'],
            'consent_text' => $row['consent_text'] !== null ? (string) $row['consent_text'] : '',
            'tags' => $tags,
                'group_ids' => self::decodeGroupIds($row['group_ids'] ?? null),
            'double_opt_in' => (bool) $row['double_opt_in'],
            'enabled' => (bool) $row['enabled'],
            'status' => (string) $row['status'],
            'views_count' => (int) $row['views_count'],
            'submissions_count' => (int) $row['submissions_count'],
            'submissions_30d' => (int) $row['submissions_30d'],
            'created_at' => (string) $row['created_at'],
            'updated_at' => $row['updated_at'] !== null ? (string) $row['updated_at'] : null,
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function create(array $data): array
    {
        $slug = $this->validateSlug((string) ($data['slug'] ?? ''));
        $title = trim((string) ($data['title'] ?? ''));

        if ($title === '') {
            throw new InvalidArgumentException('Title is required.');
        }

        $pdo = Db::pdo();
        // Check slug uniqueness
        $stmt = $pdo->prepare('SELECT id FROM cm_signup_pages WHERE slug = :slug');
        $stmt->execute(['slug' => $slug]);
        if ($stmt->fetch()) {
            throw new InvalidArgumentException('Slug is already taken. Please choose another.');
        }

        $description = trim((string) ($data['description'] ?? ''));
        $showName = isset($data['show_name']) ? (bool) $data['show_name'] : true;
        $consentText = trim((string) ($data['consent_text'] ?? ''));
        $tags = is_array($data['tags'] ?? null) ? array_values(array_unique(array_filter(array_map('strval', $data['tags'])))) : [];
        $groupIds = ContactGroups::existingIds(ContactGroups::normalizeIds($data['group_ids'] ?? []));
        $doubleOptIn = (isset($data['double_opt_in']) ? (bool) $data['double_opt_in'] : true) || SesCompliancePolicy::isEnforced();
        $statusRaw = (string) ($data['status'] ?? 'active');
        $status = in_array($statusRaw, ['active', 'draft', 'paused'], true) ? $statusRaw : 'active';
        if (\App\Lib\DemoMode::enabled()) {
            $status = 'draft'; // a public form on a shared demo would collect strangers' addresses
        }
        $enabled = $status === 'active' ? 1 : 0;

        $insert = $pdo->prepare(
            'INSERT INTO cm_signup_pages (slug, title, description, show_name, consent_text, tags, group_ids, double_opt_in, enabled, status, created_at)
             VALUES (:slug, :title, :description, :show_name, :consent_text, :tags, :group_ids, :double_opt_in, :enabled, :status, NOW())'
        );
        $insert->execute([
            'slug' => $slug,
            'title' => $title,
            'description' => $description !== '' ? $description : null,
            'show_name' => $showName ? 1 : 0,
            'consent_text' => $consentText !== '' ? $consentText : null,
            'tags' => Json::encode($tags),
            'group_ids' => Json::encode($groupIds),
            'double_opt_in' => $doubleOptIn ? 1 : 0,
            'enabled' => $enabled,
            'status' => $status,
        ]);

        $id = (int) $pdo->lastInsertId();

        return (array) $this->getById($id);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function update(int $id, array $data): array
    {
        $existing = $this->getById($id);
        if (!$existing) {
            throw new InvalidArgumentException("Signup page with ID {$id} not found.");
        }

        $pdo = Db::pdo();

        $slug = isset($data['slug']) ? $this->validateSlug((string) $data['slug']) : $existing['slug'];
        if ($slug !== $existing['slug']) {
            $stmt = $pdo->prepare('SELECT id FROM cm_signup_pages WHERE slug = :slug AND id != :id');
            $stmt->execute(['slug' => $slug, 'id' => $id]);
            if ($stmt->fetch()) {
                throw new InvalidArgumentException('Slug is already taken. Please choose another.');
            }
        }

        $title = isset($data['title']) ? trim((string) $data['title']) : $existing['title'];
        if ($title === '') {
            throw new InvalidArgumentException('Title is required.');
        }

        $description = isset($data['description']) ? trim((string) $data['description']) : $existing['description'];
        $showName = isset($data['show_name']) ? (bool) $data['show_name'] : $existing['show_name'];
        $consentText = isset($data['consent_text']) ? trim((string) $data['consent_text']) : $existing['consent_text'];
        $tags = isset($data['tags']) && is_array($data['tags'])
            ? array_values(array_unique(array_filter(array_map('strval', $data['tags']))))
            : $existing['tags'];
        $groupIds = array_key_exists('group_ids', $data)
            ? ContactGroups::existingIds(ContactGroups::normalizeIds($data['group_ids']))
            : $existing['group_ids'];
        $doubleOptIn = (isset($data['double_opt_in']) ? (bool) $data['double_opt_in'] : $existing['double_opt_in']) || SesCompliancePolicy::isEnforced();
        $status = isset($data['status']) && in_array($data['status'], ['active', 'draft', 'paused'], true)
            ? (string) $data['status']
            : $existing['status'];
        if (\App\Lib\DemoMode::enabled()) {
            $status = 'draft'; // a public form on a shared demo would collect strangers' addresses
        }
        $enabled = $status === 'active' ? 1 : 0;

        $update = $pdo->prepare(
            'UPDATE cm_signup_pages
             SET slug = :slug, title = :title, description = :description, show_name = :show_name,
                 consent_text = :consent_text, tags = :tags, group_ids = :group_ids, double_opt_in = :double_opt_in,
                 enabled = :enabled, status = :status
             WHERE id = :id'
        );
        $update->execute([
            'slug' => $slug,
            'title' => $title,
            'description' => $description !== '' ? $description : null,
            'show_name' => $showName ? 1 : 0,
            'consent_text' => $consentText !== '' ? $consentText : null,
            'tags' => Json::encode($tags),
            'group_ids' => Json::encode($groupIds),
            'double_opt_in' => $doubleOptIn ? 1 : 0,
            'enabled' => $enabled,
            'status' => $status,
            'id' => $id,
        ]);

        return (array) $this->getById($id);
    }

    /**
     * @return array<string, mixed>
     */
    public function toggleOptIn(int $id): array
    {
        $existing = $this->getById($id);
        if (!$existing) {
            throw new InvalidArgumentException("Signup page with ID {$id} not found.");
        }

        $newOptIn = !$existing['double_opt_in'];
        $pdo = Db::pdo();
        $stmt = $pdo->prepare('UPDATE cm_signup_pages SET double_opt_in = :opt WHERE id = :id');
        $stmt->execute(['opt' => $newOptIn ? 1 : 0, 'id' => $id]);

        return (array) $this->getById($id);
    }

    /**
     * @return array<string, mixed>
     */
    public function toggleStatus(int $id): array
    {
        $existing = $this->getById($id);
        if (!$existing) {
            throw new InvalidArgumentException("Signup page with ID {$id} not found.");
        }

        $newStatus = $existing['status'] === 'active' ? 'draft' : 'active';
        $enabled = $newStatus === 'active' ? 1 : 0;
        $pdo = Db::pdo();
        $stmt = $pdo->prepare('UPDATE cm_signup_pages SET status = :st, enabled = :en WHERE id = :id');
        $stmt->execute(['st' => $newStatus, 'en' => $enabled, 'id' => $id]);

        return (array) $this->getById($id);
    }

    public function delete(int $id): bool
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare('DELETE FROM cm_signup_pages WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function recordView(string $slug): void
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare('UPDATE cm_signup_pages SET views_count = views_count + 1 WHERE slug = :slug');
        $stmt->execute(['slug' => strtolower(trim($slug))]);
    }

    /**
     * @return array{success: bool, contact_id: int, is_new: bool, double_opt_in: bool, email: string}
     */
    public function recordSubmission(int $pageId, string $email, ?string $name, ?string $ip = null): array
    {
        $page = $this->getById($pageId);
        if (!$page || $page['status'] !== 'active') {
            throw new InvalidArgumentException('Signup page is not active or available.');
        }

        $email = strtolower(trim($email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Please provide a valid email address.');
        }

        $name = trim((string) ($name ?? ''));
        $tags = is_array($page['tags']) ? $page['tags'] : [];
        $consentSource = 'signup:' . $page['slug'];
        // While the SES relay is in use, a page can never be single opt-in (SES commitment 3).
        $requireOptIn = (bool) $page['double_opt_in'] || SesCompliancePolicy::isEnforced();

        // Upsert contact. consentSource/requireOptIn only affect the
        // NEW-contact path — upsertOne never touches status on update
        // (edge case: an existing active contact resubmitting is
        // never downgraded, only tags/name merge).
        $upsertResult = CsvImporter::upsertOne(
            $email,
            $name !== '' ? $name : 'Subscriber',
            $tags,
            consentSource: $consentSource,
            requireOptIn: $requireOptIn,
            // Groups deleted since the page was saved drop out; none left = General (null-safe default).
            groupIds: ContactGroups::existingIds(is_array($page['group_ids'] ?? null) ? $page['group_ids'] : []) ?: null,
        );
        $contactId = (int) $upsertResult['id'];

        // Increment submissions count
        $pdo = Db::pdo();
        $stmt = $pdo->prepare(
            'UPDATE cm_signup_pages
             SET submissions_count = submissions_count + 1, submissions_30d = submissions_30d + 1
             WHERE id = :id'
        );
        $stmt->execute(['id' => $pageId]);

        $pdo->prepare(
            'INSERT INTO cm_signup_submissions (signup_page_id, contact_id) VALUES (:page_id, :contact_id)',
        )->execute(['page_id' => $pageId, 'contact_id' => $contactId]);

        if ($upsertResult['created']) {
            if ($upsertResult['status'] === 'pending') {
                DoubleOptInService::queueConfirmation($contactId);
            } else {
                // Single opt-in: contact is 'active' immediately.
                ProHooks::enrollAutoresponder($contactId);
            }
        } elseif ($upsertResult['status'] === ContactStatus::SUPPRESSED) {
            // Suppression (hard bounce, complaint, repeated soft bounces) is permanent from the
            // public side: a form submission — which anyone can make for any address — must never
            // lift it. Only the account owner can, explicitly, via ContactController::unsuppress().
            // The visitor sees the same generic success as any other submission (no enumeration).
        } elseif ($upsertResult['status'] === ContactStatus::UNSUBSCRIBED) {
            // Resubscribing is an explicit fresh consent event for an unsubscribed contact. A
            // double-opt-in page starts a new confirmation cycle; a single-opt-in page reactivates
            // immediately.
            if ($requireOptIn) {
                DoubleOptInService::beginOptIn($contactId, $consentSource);
            } else {
                ContactStatus::reactivate($contactId);
                $pdo->prepare('UPDATE cm_contacts SET consent_source = :source, consent_at = NOW() WHERE id = :id')
                    ->execute(['source' => $consentSource, 'id' => $contactId]);
                ProHooks::enrollAutoresponder($contactId);
            }
        }

        $contactStmt = $pdo->prepare('SELECT id, email, name, tags, status, consent_source FROM cm_contacts WHERE id = :id');
        $contactStmt->execute(['id' => $contactId]);
        $contact = $contactStmt->fetch(PDO::FETCH_ASSOC);
        if ($contact !== false) {
            $decodedTags = Json::decode((string) ($contact['tags'] ?? '[]'));
            try {
                ProHooks::enqueueWebhook('contact.subscribed', [
                    'contact' => [
                        'id' => (int) $contact['id'],
                        'email' => (string) $contact['email'],
                        'name' => (string) ($contact['name'] ?? ''),
                        'tags' => is_array($decodedTags) ? $decodedTags : [],
                        'groups' => ContactGroups::forContacts([$contactId])[$contactId] ?? [],
                        'status' => (string) $contact['status'],
                        'source' => (string) ($contact['consent_source'] ?? $consentSource),
                    ],
                ]);
            } catch (\Throwable $e) {
                error_log('[SignupPageService] webhook enqueue failed: ' . $e->getMessage());
            }
        }

        return [
            'success' => true,
            'contact_id' => $upsertResult['id'],
            'is_new' => $upsertResult['created'],
            'double_opt_in' => (bool) $page['double_opt_in'],
            'email' => $email,
        ];
    }

    private function validateSlug(string $raw): string
    {
        $slug = strtolower(trim($raw));
        $slug = ltrim($slug, '/');

        if (!preg_match('/^[a-z0-9-]{3,50}$/', $slug)) {
            throw new InvalidArgumentException('Slug must be between 3 and 50 lowercase letters, numbers, and hyphens.');
        }

        return $slug;
    }

    public static function refreshSubmissionCounters(int $days = 30): void
    {
        $days = max(1, min(3650, $days));
        $stmt = Db::pdo()->prepare(
            'UPDATE cm_signup_pages p
             SET submissions_30d = (
                 SELECT COUNT(*) FROM cm_signup_submissions s
                 WHERE s.signup_page_id = p.id
                   AND s.created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $days . ' DAY)
             )',
        );
        $stmt->execute();
    }

    /**
     * @return int[]
     */
    private static function decodeGroupIds(mixed $raw): array
    {
        if (is_string($raw) && $raw !== '') {
            $raw = Json::decode($raw);
        }

        return ContactGroups::normalizeIds(is_array($raw) ? $raw : []);
    }
}
