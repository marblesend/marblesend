<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Config;
use App\Lib\Db;
use App\Lib\Edition;
use App\Lib\Uuid;

/**
 * Placeholder rendering + wrapHtml. Rendering happens per-recipient
 * — the caller (CampaignService::queueCampaign()) calls this once per
 * contact at queueing time, and the fully-resolved subject/html is what
 * gets stored in cm_email_queue (Architecture Decision: "Template
 * rendering: Per-penerima saat queueing" — the worker just sends bytes,
 * never re-renders).
 */
final class TemplateEngine
{
    private const PLACEHOLDER_PATTERN = '/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/';

    /**
     * @param array{subject: string, html_body: string} $template
     * @param array<string,mixed> $contact must include id, email, name, custom_fields (array)
     * @param array<string,mixed> $extras reserved for RSS placeholders ({{posts}} etc.)
     * @return array{subject: string, html: string, warnings: string[]}
     */
    public static function render(array $template, array $contact, array $extras = []): array
    {
        return self::renderWithUnsubscribeUrl($template, $contact, $extras, self::unsubscribeUrlForContact((int) $contact['id']));
    }

    /**
     * Used by the template preview endpoint (`POST /api/templates/preview`,
     * sample contact), which has no real
     * cm_contacts row to resolve a real unsubscribe token against. Renders
     * with a canned sample contact and a synthetic (non-functional,
     * DB-untouched) unsubscribe URL instead.
     *
     * @param array{subject: string, html_body: string} $template
     * @param array<string,mixed> $extras
     * @return array{subject: string, html: string, warnings: string[]}
     */
    public static function renderSample(array $template, array $extras = []): array
    {
        $sampleContact = [
            'id' => 0,
            'name' => 'John Doe',
            'email' => 'preview@example.com',
            'custom_fields' => ['company' => 'Example Co'],
        ];
        $sampleUnsubscribeUrl = rtrim((string) Config::get('APP_URL', ''), '/') . '/unsubscribe.php?token=preview-sample-token';

        return self::renderWithUnsubscribeUrl($template, $sampleContact, $extras, $sampleUnsubscribeUrl);
    }

    /**
     * @param array{subject: string, html_body: string} $template
     * @param array<string,mixed> $contact
     * @param array<string,mixed> $extras
     * @return array{subject: string, html: string, warnings: string[]}
     */
    private static function renderWithUnsubscribeUrl(array $template, array $contact, array $extras, string $unsubscribeUrl): array
    {
        $warnings = [];

        $resolve = function (string $text) use ($contact, $extras, $unsubscribeUrl, &$warnings): string {
            $replaced = preg_replace_callback(
                self::PLACEHOLDER_PATTERN,
                function (array $m) use ($contact, $extras, $unsubscribeUrl, &$warnings): string {
                    return self::resolvePlaceholder($m[1], $m[0], $contact, $extras, $unsubscribeUrl, $warnings);
                },
                $text,
            );

            return $replaced ?? $text;
        };

        $subject = $resolve((string) $template['subject']);
        $body = (string) $template['html_body'];
        // A body that carries its own unsubscribe link needs no second one in the footer wrapHtml() adds.
        $html = self::wrapHtml($resolve($body), $unsubscribeUrl, !self::hasUnsubscribeLink($body));

        return ['subject' => $subject, 'html' => $html, 'warnings' => array_values(array_unique($warnings))];
    }

    /**
     * @param array<string,mixed> $contact
     * @param array<string,mixed> $extras
     * @param string[] $warnings
     */
    private static function resolvePlaceholder(string $key, string $raw, array $contact, array $extras, string $unsubscribeUrl, array &$warnings): string
    {
        // unsubscribe_link ALWAYS auto-resolves — never read from $contact
        // or $extras even if a caller tried to supply one.
        // `unsubscribe_url` is the name the campaign editor's tag chip and starter templates
        // insert, so it is an alias: otherwise sent mail carried a literal "{{unsubscribe_url}}"
        // as the href of its in-body unsubscribe link.
        if ($key === 'unsubscribe_link' || $key === 'unsubscribe_url') {
            return $unsubscribeUrl;
        }

        // The logo of the starter templates comes from this installation, never from another site: the address is
        // built from APP_URL when the mail is rendered, so a template stays valid after the domain changes.
        // It is escaped for the HTML attribute it sits in, as TransactionalEmailTheme does.
        if ($key === 'logo_url') {
            return htmlspecialchars(self::logoUrl(), ENT_QUOTES, 'UTF-8');
        }

        if ($key === 'preferences_link' || $key === 'preferences_url') {
            return self::preferencesUrlFromUnsubscribeUrl($unsubscribeUrl);
        }

        if ($key === 'name') {
            return (string) ($contact['name'] ?? '');
        }

        if ($key === 'email') {
            return (string) ($contact['email'] ?? '');
        }

        if (str_starts_with($key, 'custom_field.')) {
            $field = substr($key, strlen('custom_field.'));
            $customFields = is_array($contact['custom_fields'] ?? null) ? $contact['custom_fields'] : [];

            // missing custom field -> empty string, not an error
            return isset($customFields[$field]) ? (string) $customFields[$field] : '';
        }

        if (array_key_exists($key, $extras)) {
            return (string) $extras[$key];
        }

        // The news tokens are filled by PostService::renderNewsPlaceholders() before this pass, and only
        // for posts-mode schedules. Anywhere else (a posts template used by a manual campaign, an RSS or a
        // template-only schedule) they must vanish rather than reach the inbox as literal "{{news_posts}}".
        if (in_array($key, ['news_posts', 'news_posts_count', 'news_latest_post_title'], true)) {
            $warnings[] = "news placeholder without a post source: {{{$key}}}";

            return '';
        }

        $warnings[] = "unknown placeholder: {{{$key}}}";

        return $raw; // left as-is
    }

    /**
     * Whether an email body contains the per-recipient unsubscribe tag ({{unsubscribe_link}} or its
     * {{unsubscribe_url}} alias). Fragments without <html> are NOT exempt: wrapHtml() would add a
     * footer link to them, but the SES relay rules (and the pre-flight warning) require the author to
     * put the tag in the body explicitly.
     */
    public static function hasUnsubscribeLink(string $bodyHtml): bool
    {
        return preg_match('/\{\{\s*unsubscribe_(?:link|url)\s*\}\}/i', $bodyHtml) === 1;
    }

    /**
     * The placeholders in $text that a send to a contact leaves exactly as written because nothing fills them
     * (for example a misspelt {{offer_url}}). Uses the same rules as rendering, so it cannot drift from them.
     *
     * @return string[] the names as written between the braces, in order of appearance, without repeats
     */
    public static function unknownPlaceholders(string $text): array
    {
        $unknown = [];
        $warnings = [];
        if (preg_match_all(self::PLACEHOLDER_PATTERN, $text, $matches, PREG_SET_ORDER) === false) {
            return [];
        }
        foreach ($matches as $m) {
            if (self::resolvePlaceholder($m[1], $m[0], [], [], '', $warnings) === $m[0]) {
                $unknown[$m[1]] = true;
            }
        }

        return array_keys($unknown);
    }

    /**
     * Wraps a body lacking full <html> structure with a standard
     * header/footer containing the unsubscribe link. A body
     * that already has <html> is returned unchanged. With $footer = false
     * the page structure is added without the footer line (the caller knows
     * the body already carries an unsubscribe link).
     */
    public static function wrapHtml(string $bodyHtml, string $unsubscribeUrl, bool $footer = true): string
    {
        if (stripos($bodyHtml, '<html') !== false) {
            return $bodyHtml;
        }

        $footerHtml = '';
        if ($footer) {
            $appName = htmlspecialchars(__('common.app_name'), ENT_QUOTES, 'UTF-8');
            $unsubscribeLabel = htmlspecialchars(__('email.footer.unsubscribe'), ENT_QUOTES, 'UTF-8');
            $unsubHref = htmlspecialchars($unsubscribeUrl, ENT_QUOTES, 'UTF-8');
            $footerHtml = <<<HTML

                        <hr style="border:none;border-top:1px solid #ddd;margin:24px 0;">
                        <p style="font-size:12px;color:#888;">
                            <a href="{$unsubHref}" style="color:#888;">{$unsubscribeLabel}</a> — {$appName}
                        </p>
                HTML;
        }

        return <<<HTML
            <!DOCTYPE html>
            <html>
            <head><meta charset="utf-8"></head>
            <body style="font-family:sans-serif;color:#111;margin:0;padding:0;">
                <div style="max-width:600px;margin:0 auto;padding:24px;">
                    {$bodyHtml}{$footerHtml}
                </div>
            </body>
            </html>
            HTML;
    }

    /**
     * Lazily creates+persists a UUID token if the contact has none yet;
     * returns the full absolute URL (worker.php runs as CLI, and email
     * clients have no notion of "relative to this domain", so this must be
     * Config::get('APP_URL')-absolute, not App\Lib\Url::to()-relative).
     */
    public static function unsubscribeUrlForContact(int $contactId): string
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare('SELECT unsubscribe_token FROM cm_contacts WHERE id = :id');
        $stmt->execute(['id' => $contactId]);
        $token = $stmt->fetchColumn();

        if ($token === false) {
            throw new \RuntimeException("Contact {$contactId} not found");
        }

        if ($token === null || $token === '') {
            $token = Uuid::v4();
            $update = $pdo->prepare('UPDATE cm_contacts SET unsubscribe_token = :token WHERE id = :id');
            $update->execute(['token' => $token, 'id' => $contactId]);
        }

        $appUrl = rtrim((string) Config::get('APP_URL', ''), '/');

        return $appUrl . '/unsubscribe.php?token=' . urlencode((string) $token);
    }

    /**
     * Address of the logo shipped in this application's public folder, as a recipient's mail program loads it.
     * Built like the unsubscribe address, from APP_URL. Empty when APP_URL is not an absolute http(s) address: a
     * relative address resolves in no mail program, so callers leave the image out (or keep an empty source).
     */
    public static function logoUrl(): string
    {
        $appUrl = rtrim((string) Config::get('APP_URL', ''), '/');
        if (preg_match('#^https?://[^/\s]+#i', $appUrl) !== 1) {
            return '';
        }

        return $appUrl . '/marblesend-icon.png';
    }

    public static function preferencesUrlFromUnsubscribeUrl(string $unsubscribeUrl): string
    {
        if ($unsubscribeUrl === '') {
            return '';
        }
        // Without the preference center the link leads to the plain unsubscribe page of the same recipient.
        if (!Edition::can('preference_center')) {
            return $unsubscribeUrl;
        }
        $separator = str_contains($unsubscribeUrl, '?') ? '&' : '?';

        return $unsubscribeUrl . $separator . 'manage=1';
    }

    public static function preferencesUrlForContact(int $contactId): string
    {
        return self::preferencesUrlFromUnsubscribeUrl(self::unsubscribeUrlForContact($contactId));
    }
}
