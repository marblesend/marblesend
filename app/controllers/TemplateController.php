<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Config;
use App\Lib\Db;
use App\Lib\Edition;
use App\Lib\Json;
use App\Lib\ProHooks;
use App\Services\EmailCompiler;
use App\Services\TemplateEngine;
use PDO;

final class TemplateController
{
    /**
     * @param array<string,string> $params
     */
    public function list(array $params): void
    {
        $pdo = Db::pdo();
        $stmt = $pdo->query('SELECT id, name, subject, html_body, builder_json, updated_at FROM cm_email_templates ORDER BY updated_at DESC, name ASC');
        $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $smtpStmt = $pdo->query('SELECT id, label, host, from_name, from_email, is_default FROM cm_smtp_profiles ORDER BY is_default DESC, label ASC');
        $smtpProfiles = $smtpStmt->fetchAll(PDO::FETCH_ASSOC);

        Json::success([
            'data' => $templates,
            'smtp_profiles' => $smtpProfiles,
        ]);
    }

    /**
     * @param array<string,string> $params
     */
    public function get(array $params): void
    {
        $id = $params['id'];
        $stmt = Db::pdo()->prepare('SELECT id, name, subject, html_body, builder_json, updated_at FROM cm_email_templates WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($template === false) {
            Json::error('Template not found', 'NOT_FOUND', [], 404);
        }

        Json::success(['data' => $template]);
    }

    /**
     * @param array<string,string> $params
     */
    public function create(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        $id = trim((string) ($input['id'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));
        $subject = trim((string) ($input['subject'] ?? ''));
        $htmlBody = (string) ($input['html_body'] ?? '');
        $builderJsonInput = $input['builder_json'] ?? null;
        $builderJsonStr = null;

        // Refused before anything is compiled or saved.
        $this->requireEditionForBuilder($builderJsonInput);

        $appUrl = rtrim((string) Config::get('APP_URL', ''), '/');
        if ($builderJsonInput !== null && $builderJsonInput !== '') {
            if (is_array($builderJsonInput)) {
                $builderJsonStr = json_encode($builderJsonInput, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                if ($htmlBody === '') {
                    $compiler = new EmailCompiler();
                    $compiled = $compiler->compile($builderJsonInput, $appUrl);
                    $htmlBody = $compiled['html'];
                }
            } elseif (is_string($builderJsonInput)) {
                $builderJsonStr = $builderJsonInput;
                if ($htmlBody === '') {
                    $decoded = json_decode($builderJsonInput, true);
                    if (is_array($decoded)) {
                        $compiler = new EmailCompiler();
                        $compiled = $compiler->compile($decoded, $appUrl);
                        $htmlBody = $compiled['html'];
                    }
                }
            }
        }

        // Auto-generate ID from name if blank
        if ($id === '' && $name !== '') {
            $id = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-'));
            if ($id === '') {
                $id = 'template-' . bin2hex(random_bytes(3));
            }
        }

        $errors = [];

        if (!preg_match('/^[a-z0-9_-]{1,50}$/', $id)) {
            $errors['id'] = 'must be [a-z0-9_-]{1,50}';
        }

        if ($name === '') {
            $errors['name'] = 'required';
        }

        if ($subject === '') {
            $errors['subject'] = 'required';
        }

        if ($errors !== []) {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => $errors], 400);
        }

        $pdo = Db::pdo();
        $exists = $pdo->prepare('SELECT 1 FROM cm_email_templates WHERE id = :id');
        $exists->execute(['id' => $id]);

        if ($exists->fetchColumn() !== false) {
            Json::error('Template slug already exists', 'CONFLICT', [], 409);
        }

        $stmt = $pdo->prepare('INSERT INTO cm_email_templates (id, name, subject, html_body, builder_json) VALUES (:id, :name, :subject, :html_body, :builder_json)');
        $stmt->execute([
            'id' => $id,
            'name' => $name,
            'subject' => $subject,
            'html_body' => $htmlBody,
            'builder_json' => $builderJsonStr,
        ]);

        Json::success(['id' => $id, 'name' => $name, 'subject' => $subject, 'html_body' => $htmlBody, 'builder_json' => $builderJsonStr], 201);
    }

    /**
     * @param array<string,string> $params
     */
    public function update(array $params): void
    {
        $this->requireCsrf();
        $id = $params['id'];
        $input = $this->readJsonBody();

        $pdo = Db::pdo();
        $exists = $pdo->prepare('SELECT 1 FROM cm_email_templates WHERE id = :id');
        $exists->execute(['id' => $id]);

        if ($exists->fetchColumn() === false) {
            Json::error('Template not found', 'NOT_FOUND', [], 404);
        }

        $name = trim((string) ($input['name'] ?? ''));
        $subject = trim((string) ($input['subject'] ?? ''));
        $htmlBody = (string) ($input['html_body'] ?? '');

        if ($name === '' || $subject === '') {
            Json::error('Template name and subject are required', 'VALIDATION_ERROR', [], 400);
        }

        $hasBuilderJson = array_key_exists('builder_json', $input);
        if ($hasBuilderJson) {
            $builderInput = $input['builder_json'];
            $this->requireEditionForBuilder($builderInput);
            $builderJsonStr = null;
            $appUrl = rtrim((string) Config::get('APP_URL', ''), '/');
            if (is_array($builderInput)) {
                $builderJsonStr = json_encode($builderInput, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                if ($htmlBody === '' || !empty($input['compile_builder'])) {
                    $compiler = new EmailCompiler();
                    $compiled = $compiler->compile($builderInput, $appUrl);
                    $htmlBody = $compiled['html'];
                }
            } elseif (is_string($builderInput) && trim($builderInput) !== '') {
                $builderJsonStr = $builderInput;
                if ($htmlBody === '' || !empty($input['compile_builder'])) {
                    $decoded = json_decode($builderInput, true);
                    if (is_array($decoded)) {
                        $compiler = new EmailCompiler();
                        $compiled = $compiler->compile($decoded, $appUrl);
                        $htmlBody = $compiled['html'];
                    }
                }
            }

            $stmt = $pdo->prepare('UPDATE cm_email_templates SET name = :name, subject = :subject, html_body = :html_body, builder_json = :builder_json WHERE id = :id');
            $stmt->execute([
                'name' => $name,
                'subject' => $subject,
                'html_body' => $htmlBody,
                'builder_json' => $builderJsonStr,
                'id' => $id,
            ]);

            Json::success(['id' => $id, 'name' => $name, 'subject' => $subject, 'html_body' => $htmlBody, 'builder_json' => $builderJsonStr]);
        } else {
            $stmt = $pdo->prepare('UPDATE cm_email_templates SET name = :name, subject = :subject, html_body = :html_body WHERE id = :id');
            $stmt->execute([
                'name' => $name,
                'subject' => $subject,
                'html_body' => $htmlBody,
                'id' => $id,
            ]);

            Json::success(['id' => $id, 'name' => $name, 'subject' => $subject, 'html_body' => $htmlBody]);
        }
    }

    /**
     * @param array<string,string> $params
     */
    public function delete(array $params): void
    {
        $this->requireCsrf();
        $id = $params['id'];

        if ($id === 'confirm_subscription') {
            Json::error(__('templates.error.cannot_delete_system'), 'FORBIDDEN', [], 400);
        }

        $pdo = Db::pdo();

        if ($this->isTemplateInUse($pdo, $id)) {
            Json::error(__('templates.error.in_use'), 'CONFLICT', [], 409);
        }

        $stmt = $pdo->prepare('DELETE FROM cm_email_templates WHERE id = :id');
        $stmt->execute(['id' => $id]);

        Json::success(['deleted' => $stmt->rowCount() > 0]);
    }

    /**
     * POST /api/templates/:id/duplicate
     *
     * @param array<string,string> $params
     */
    public function duplicate(array $params): void
    {
        $this->requireCsrf();
        $id = $params['id'];
        $pdo = Db::pdo();

        $stmt = $pdo->prepare('SELECT name, subject, html_body, builder_json FROM cm_email_templates WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($template === false) {
            Json::error('Template not found', 'NOT_FOUND', [], 404);
        }

        $copySuffix = __('templates.duplicate_suffix');
        $newName = (string) $template['name'] . ' ' . $copySuffix;
        if (mb_strlen($newName) > 100) {
            $newName = mb_substr((string) $template['name'], 0, 100 - mb_strlen($copySuffix) - 1) . ' ' . $copySuffix;
        }

        $baseSlug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) $template['name']), '-'));
        if ($baseSlug === '') {
            $baseSlug = 'template';
        }
        $baseSlug = mb_substr($baseSlug, 0, 40) . '-copy';
        $newId = $baseSlug;
        $counter = 1;
        $checkStmt = $pdo->prepare('SELECT 1 FROM cm_email_templates WHERE id = :id');
        while (true) {
            $checkStmt->execute(['id' => $newId]);
            if ($checkStmt->fetchColumn() === false) {
                break;
            }
            $newId = mb_substr($baseSlug, 0, 44) . '-' . $counter;
            $counter++;
        }

        $insert = $pdo->prepare(
            'INSERT INTO cm_email_templates (id, name, subject, html_body, builder_json, updated_at) VALUES (:id, :name, :subject, :html_body, :builder_json, NOW())'
        );
        $insert->execute([
            'id' => $newId,
            'name' => $newName,
            'subject' => $template['subject'],
            'html_body' => $template['html_body'],
            'builder_json' => $template['builder_json'] ?? null,
        ]);

        Json::success([
            'id' => $newId,
            'name' => $newName,
            'subject' => $template['subject'],
            'html_body' => $template['html_body'],
            'builder_json' => $template['builder_json'] ?? null,
        ]);
    }

    /**
     * POST /api/templates/compile-visual
     *
     * @param array<string,string> $params
     */
    public function compileVisual(array $params): void
    {
        $input = $this->readJsonBody();
        $builderJson = $input['builder_json'] ?? null;
        if (!is_array($builderJson)) {
            Json::error('Invalid builder JSON', 'VALIDATION_ERROR', [], 400);
        }
        $this->requireEditionForBuilder($builderJson);

        $compiler = new EmailCompiler();
        $appUrl = rtrim((string) Config::get('APP_URL', ''), '/');
        $compiled = $compiler->compile($builderJson, $appUrl);

        Json::success($compiled);
    }

    /**
     * GET /api/templates/blueprint
     *
     * @param array<string,string> $params
     */
    public function blueprint(array $params): void
    {
        Json::success(['data' => EmailCompiler::getDefaultBlueprint()]);
    }

    /**
     * Refuses a document the edition cannot use: a hero or columns block, or a theme value that differs from the default.
     * Checked on every path that compiles or saves one (compile-visual, create, update) and always before anything is
     * written. The compiler itself still sanitises every value in every edition; this only adds refusals.
     *
     * @param mixed $builderJson the `builder_json` of the request: an array, a JSON string, or empty
     */
    private function requireEditionForBuilder(mixed $builderJson): void
    {
        if (is_string($builderJson)) {
            $builderJson = trim($builderJson) === '' ? null : json_decode($builderJson, true);
        }
        if (!is_array($builderJson)) {
            return;
        }

        if (!Edition::can('visual_builder_pro_blocks') && EmailCompiler::proBlockTypesIn(is_array($builderJson['blocks'] ?? null) ? $builderJson['blocks'] : []) !== []) {
            Json::error(__('edition.pro_required'), 'PRO_EDITION_REQUIRED', ['capability' => 'visual_builder_pro_blocks'], 403);
        }

        if (!Edition::can('visual_theme_customizer') && is_array($builderJson['theme'] ?? null) && EmailCompiler::customisedThemeKeys($builderJson['theme']) !== []) {
            Json::error(__('edition.pro_required'), 'PRO_EDITION_REQUIRED', ['capability' => 'visual_theme_customizer'], 403);
        }
    }

    private function isTemplateInUse(PDO $pdo, string $id): bool
    {
        $autoStmt = $pdo->prepare('SELECT COUNT(*) FROM cm_autoresponders WHERE template_id = :id');
        $autoStmt->execute(['id' => $id]);
        if ((int) $autoStmt->fetchColumn() > 0) {
            return true;
        }

        // Later steps of a drip sequence reference their template only through cm_autoresponder_steps (no foreign key).
        $stepStmt = $pdo->prepare('SELECT COUNT(*) FROM cm_autoresponder_steps WHERE template_id = :id');
        $stepStmt->execute(['id' => $id]);
        if ((int) $stepStmt->fetchColumn() > 0) {
            return true;
        }

        $schedStmt = $pdo->prepare('SELECT COUNT(*) FROM cm_schedules WHERE template_id = :id');
        $schedStmt->execute(['id' => $id]);
        if ((int) $schedStmt->fetchColumn() > 0) {
            return true;
        }

        // A campaign that is still sending reads its template again for every batch it queues and for the rest of the
        // audience once an A/B test has a winner; deleting the template in between would leave those messages blank.
        $sendingStmt = $pdo->prepare("SELECT COUNT(*) FROM cm_campaigns WHERE template_id = :id AND status = 'sending'");
        $sendingStmt->execute(['id' => $id]);

        return (int) $sendingStmt->fetchColumn() > 0;
    }

    /**
     * POST /api/templates/preview — renders against a sample contact or a chosen subscriber.
     *
     * @param array<string,string> $params
     */
    public function preview(array $params): void
    {
        $input = $this->readJsonBody();

        $subject = (string) ($input['subject'] ?? '');
        $htmlBody = (string) ($input['html_body'] ?? '');
        $contactId = isset($input['contact_id']) ? (int) $input['contact_id'] : null;

        $extras = self::sampleExtras();

        if ($contactId !== null && $contactId > 0) {
            if (!Edition::can('contact_preview_cycler')) {
                Json::error(__('edition.pro_required'), 'PRO_EDITION_REQUIRED', ['capability' => 'contact_preview_cycler'], 403);
            }

            // A real contact exposes its name, email and (in the rendered links) its unsubscribe token: reading contacts is
            // what the contacts:write scope is for, so a key without it may only preview with the sample contact.
            if (!\App\Lib\Auth::callerHasScope('contacts:write')) {
                Json::error('Forbidden: insufficient scope', 'FORBIDDEN', ['required_scope' => 'contacts:write'], 403);
            }

            $stmt = Db::pdo()->prepare('SELECT id, email, name, tags, custom_fields, unsubscribe_token FROM cm_contacts WHERE id = :id');
            $stmt->execute(['id' => $contactId]);
            $contact = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($contact !== false) {
                $result = TemplateEngine::render(['subject' => $subject, 'html_body' => $htmlBody], $contact, $extras);
                Json::success([
                    'subject' => $result['subject'],
                    'html_body' => $result['html'],
                    'warnings' => $result['warnings'],
                    'contact' => [
                        'id' => (int) $contact['id'],
                        'name' => (string) ($contact['name'] ?? ''),
                        'email' => (string) $contact['email'],
                    ],
                ]);
            }
        }

        $result = TemplateEngine::renderSample(['subject' => $subject, 'html_body' => $htmlBody], $extras);

        Json::success([
            'subject' => $result['subject'],
            'html_body' => $result['html'],
            'warnings' => $result['warnings'],
            'contact' => [
                'id' => 0,
                'name' => 'Alex (Sample)',
                'email' => 'alex@example.com',
            ],
        ]);
    }

    /**
     * Sample values for every placeholder set that is resolved OUTSIDE TemplateEngine's own table, so the
     * editor/preview never flags a valid token as "unknown placeholder". Shared with PostController::preview().
     *
     * @return array<string,string>
     */
    public static function sampleExtras(): array
    {
        // RSS digest templates use a second, independent placeholder set
        // (the feed placeholder renderer, resolved separately at real send time).
        // Same for {{confirm_link}} (DoubleOptInService) and the news tokens
        // (the news placeholder renderer). A template that does not reference a key is unaffected.
        $sampleItems = [
            [
                'title' => 'Sample Article Title',
                'url' => 'https://example.com/sample-article',
                'published_at' => date('c'),
                'guid' => 'preview-sample-guid',
                'excerpt' => 'This is a sample excerpt shown only for template preview.',
            ],
        ];
        $samplePosts = [
            [
                'title' => 'Sample News Post',
                'subtitle' => 'A short subtitle for the preview',
                'cover_image_url' => '',
                'body_md' => "This is a **sample post** shown only for template preview.\n\n- First point\n- Second point",
            ],
        ];

        return [
            'posts' => ProHooks::renderFeedPostsBlock($sampleItems),
            'posts_count' => (string) count($sampleItems),
            'feed_title' => 'Sample Feed',
            'latest_post_title' => $sampleItems[0]['title'],
            'confirm_link' => rtrim((string) Config::get('APP_URL', ''), '/') . '/confirm.php?token=preview-sample-token',
            'news_posts' => ProHooks::renderNewsPostsBlock($samplePosts),
            'news_posts_count' => (string) count($samplePosts),
            'news_latest_post_title' => $samplePosts[0]['title'],
        ];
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
}
