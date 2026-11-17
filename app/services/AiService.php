<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\SsrfGuard;

/**
 * BYOK AI copywriting client. ALL outbound calls to an admin-configured model provider go through
 * here — controllers/views never fetch a provider endpoint directly, and
 * API keys are only ever decrypted inside this class.
 *
 * Response format contract: since chat-completion APIs return one free-text
 * message and MarbleSend needs subject+html separately, the system prompt
 * (buildSystemPrompt()) instructs the model to reply in exactly this shape:
 *
 *     SUBJECT: <subject line>
 *     ---HTML---
 *     <full HTML body>
 *
 * parseGeneratedContent() parses that shape and falls back to treating the
 * whole reply as the HTML body (keeping the caller-supplied current
 * subject, for edit mode) if a provider ignores the instruction — providers
 * are not required to be perfectly compliant, and a caller should get a
 * usable draft rather than a parse error.
 */
final class AiService
{
    public const CONNECT_TIMEOUT_SEC = 5;
    public const DEFAULT_TIMEOUT_SEC = 60;
    public const TEST_TIMEOUT_SEC = 20;
    public const MAX_RESPONSE_BYTES = 2097152; // 2 MB
    public const CONTEXT_WINDOW_GUARD_RATIO = 0.75;

    public const VALID_PLACEHOLDERS = ['{{name}}', '{{email}}', '{{unsubscribe_link}}'];

    /**
     * Strips a trailing slash and, if the admin already pasted a full
     * endpoint path, strips that too — AiService always appends its own
     * per-format endpoint path.
     */
    public static function normalizeBaseUrl(string $baseUrl): string
    {
        $normalized = rtrim(trim($baseUrl), '/');

        foreach (['/chat/completions', '/v1/messages'] as $knownSuffix) {
            if (str_ends_with($normalized, $knownSuffix)) {
                $normalized = rtrim(substr($normalized, 0, -strlen($knownSuffix)), '/');
                break;
            }
        }

        return $normalized;
    }

    /**
     * SSRF guard shared with RSS/webhook fetches (one mechanism, not duplicated per-feature). Throws InvalidArgumentException.
     */
    public static function validateBaseUrl(string $baseUrl, bool $allowPrivate): void
    {
        SsrfGuard::validateUrl($baseUrl, $allowPrivate);
    }

    /**
     * Cheap heuristic (~4 chars/token) since no tokenizer library is
     * permitted (no new dependencies). Deliberately
     * conservative: used only to guard against silent truncation, never
     * sent to the provider.
     */
    public static function estimateTokens(string $text): int
    {
        return (int) ceil(mb_strlen($text, 'UTF-8') / 4);
    }

    /**
     * @throws AiContextLimitException
     */
    public static function guardContextWindow(string $systemPrompt, string $userMessage, int $contextWindow): void
    {
        $estimated = self::estimateTokens($systemPrompt) + self::estimateTokens($userMessage);
        $limit = (int) floor($contextWindow * self::CONTEXT_WINDOW_GUARD_RATIO);

        if ($estimated > $limit) {
            throw new AiContextLimitException(
                "Content is too large for this model's context window (~{$estimated} estimated tokens vs. a {$limit}-token guard on a {$contextWindow}-token window). Choose a model with a larger context window or shorten the input.",
            );
        }
    }

    /**
     * Builds the internal copywriting system prompt:
     * email-safe HTML rules (table-based layout, inline CSS), the injected
     * list of placeholders the model is allowed to use, and the
     * SUBJECT/---HTML--- response contract this class's parser expects.
     */
    public static function buildSystemPrompt(): string
    {
        $placeholders = implode(', ', self::VALID_PLACEHOLDERS);

        return <<<PROMPT
            You are a senior email copywriter and email-HTML designer embedded in MarbleSend, an email marketing platform. Generate or revise ONE marketing/newsletter email on request, written to be genuinely opened, read, and clicked — not generic filler copy.

            Copywriting rules:
            - Subject line: benefit- or curiosity-led, under ~50 characters, no ALL CAPS, no more than one "!", avoid spammy trigger phrases (e.g. "FREE!!!", "act now", "limited time!!!", excessive $/% signs) — these hurt deliverability.
            - Opening line is the hook: lead with the reader's benefit or problem, never "I hope this email finds you well" or other throat-clearing.
            - Write in short paragraphs and scannable chunks (1–3 sentences each); prefer concrete, specific claims over vague hype ("saves 4 hours a week" beats "revolutionary").
            - Exactly ONE primary call-to-action, stated as a clear action ("Get Started", "Claim Your Discount") — supporting links are secondary and visually smaller.
            - Match the requested tone and length exactly; never pad short-requested copy with filler.
            - If the brief mentions something with no matching placeholder (a product name, a discount code, a date), write it as literal example text the admin can edit — never invent a placeholder for it.

            Design rules (STRICT — modern, aesthetic, lightweight, and 100% email-client compatible):
            - Table-based layout only (<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" ...><tr><td ...>), all styling via inline `style="..."` attributes — no <style> blocks, no external CSS/JS, no <script>, no event handler attributes (onclick, onload, etc.), no javascript: URIs.
            - Responsive single-column container: max-width 600px, centered (`margin: 0 auto;`), with comfortable outer padding (24–32px) and generous line-height (~1.6) so it is readable on mobile without zooming.
            - Aesthetic typography & color harmony:
              * Use modern system font stack: `font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;`.
              * Dark slate body text (`color: #1e293b; font-size: 15px;`) for crisp readability.
              * Sleek background contrast: soft outer canvas (`#f8fafc`), clean white inner container card (`#ffffff`) with subtle border (`border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;`).
              * Tasteful accents: use a vibrant brand accent (such as indigo `#4f46e5`, deep blue `#2563eb`, or emerald `#059669`) for buttons, badges, and highlights.
            - Visual elements & cards:
              * Header / Eyebrow badge: small uppercase category tag or brand pill (e.g., `<span style="display:inline-block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; color:#4f46e5; background-color:#eef2ff; padding:4px 10px; border-radius:9999px; margin-bottom:14px;">...</span>`).
              * Headline: bold, well-proportioned (`font-size: 22-26px; font-weight: 700; color: #0f172a; line-height: 1.3; margin: 0 0 16px;`).
              * Highlight / Callout box: subtle card for key takeaways or quotes (`background-color: #f8fafc; border-left: 4px solid #4f46e5; border-radius: 6px; padding: 16px 20px; margin: 20px 0;`).
              * Bulletproof CTA button: table-based button with rounded corners (`border-radius: 6px;`), padding (12px 28px), solid background color, and a bold link (`<a href="#" style="background-color: #4f46e5; color: #ffffff; padding: 12px 28px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 15px; display: inline-block;">Action Text</a>`), never a raw text hyperlink.
              * No external images — use clean typography, styled callout boxes, dividers, and standard emoji for visual flair, keeping the template ultra-lightweight and fast to load.
            - Do not include <html>, <head>, or <body> tags — output only the inner content that goes inside the email body; MarbleSend wraps it automatically.

            Placeholder rules (STRICT):
            - You may use ONLY these exact placeholders where relevant: {$placeholders}.
            - Intelligently insert relevant placeholders in appropriate sections of the email:
              * Use `{{name}}` naturally in the greeting or salutation (e.g. "Hi {{name}}," or "Hello {{name}}," or "Halo {{name}}," in Indonesian) and in personalized body sentences.
              * Use `{{email}}` when referring to account details, confirmation, or recipient notice if context calls for it.
              * ALWAYS place `{{unsubscribe_link}}` in the footer as a dedicated unsubscribe hyperlink (e.g. `<a href="{{unsubscribe_link}}" style="color: #64748b; text-decoration: underline;">Unsubscribe</a>` or `Berhenti berlangganan`).
            - Never invent a new placeholder (e.g. {{company}}, {{first_name}}, {{discount_code}}) that is not in that list — write literal example copy instead.

            Response format (STRICT — required for automated parsing):
            Reply with EXACTLY this shape and nothing else (no commentary before or after):

            SUBJECT: <the email subject line, plain text, no quotes>
            ---HTML---
            <the full HTML email body>
            PROMPT;
    }

    /**
     * @return array{subject: string, html: string}
     */
    public static function parseGeneratedContent(string $rawContent, string $fallbackSubject = ''): array
    {
        $content = self::unwrapCodeFence(trim($rawContent));

        if (preg_match('/^SUBJECT:\s*(.*?)\r?\n---HTML---\r?\n(.*)$/is', $content, $matches) === 1) {
            $subject = trim($matches[1]);
            $html = self::unwrapCodeFence(trim($matches[2]));

            return ['subject' => $subject !== '' ? $subject : $fallbackSubject, 'html' => $html];
        }

        // Provider didn't follow the format — treat the whole reply as the
        // HTML body rather than failing outright (is a draft the
        // admin reviews before applying; a usable-but-imperfect draft beats
        // a hard error over a formatting slip).
        return ['subject' => $fallbackSubject, 'html' => $content];
    }

    /**
     * Unwraps a single outer ```lang / ``` markdown code fence, if present
     */
    public static function unwrapCodeFence(string $text): string
    {
        $trimmed = trim($text);

        if (preg_match('/^```[a-zA-Z]*\r?\n(.*?)\r?\n```$/s', $trimmed, $matches) === 1) {
            return trim($matches[1]);
        }

        return $trimmed;
    }

    /**
     * Strips <script> blocks, inline event handler attributes, and
     * javascript: URIs from AI-generated HTML before it is ever shown to
     * the admin or applied to the editor (edge case).
     */
    public static function sanitizeHtml(string $html): string
    {
        $sanitized = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
        $sanitized = preg_replace('/\son\w+\s*=\s*"[^"]*"/i', '', $sanitized) ?? $sanitized;
        $sanitized = preg_replace("/\son\w+\s*=\s*'[^']*'/i", '', $sanitized) ?? $sanitized;
        $sanitized = preg_replace('/\son\w+\s*=\s*[^\s>]+/i', '', $sanitized) ?? $sanitized;
        $sanitized = preg_replace('/(href|src)\s*=\s*"\s*javascript:[^"]*"/i', '$1="#"', $sanitized) ?? $sanitized;
        $sanitized = preg_replace('/(href|src)\s*=\s*\'\s*javascript:[^\']*\'/i', '$1="#"', $sanitized) ?? $sanitized;

        return $sanitized;
    }

    /**
     * Sends one completion request to the provider and returns the parsed
     * content + token usage.
     *
     * @param array{base_url?: ?string, api_format?: ?string, api_key?: ?string, no_auth?: bool, allow_private?: bool, provider_type?: string} $provider
     * @return array{content: string, tokens_in: ?int, tokens_out: ?int}
     * @throws AiProviderException
     * @throws AddonException
     */
    public static function request(array $provider, string $modelId, string $systemPrompt, string $userMessage, int $timeoutSec = self::DEFAULT_TIMEOUT_SEC, ?string $idempotencyKey = null): array
    {
        $providerType = $provider['provider_type'] ?? 'custom';

        if ($providerType === 'marblesend_credits') {
            $key = $idempotencyKey ?? bin2hex(random_bytes(16));
            $addonService = new AiCreditsService();
            $effectiveModel = $modelId !== '' ? $modelId : AiCreditsService::DEFAULT_MODEL_ID;

            return $addonService->generate($systemPrompt, $userMessage, $key, $effectiveModel);
        }

        $baseUrl = self::normalizeBaseUrl((string) ($provider['base_url'] ?? ''));

        // Re-validated here (not just at provider-save time) — a base_url
        // that resolved public when saved could resolve to a private
        // address later (DNS rebinding / re-pointed hostname).
        self::validateBaseUrl($baseUrl, (bool) ($provider['allow_private'] ?? false));

        $format = (string) ($provider['api_format'] ?? 'openai');
        $url = $baseUrl . self::endpointPath($format);
        $payload = self::buildPayload($format, $modelId, $systemPrompt, $userMessage);
        $headers = self::buildHeaders($format, !empty($provider['no_auth']) ? null : ($provider['api_key'] ?? null));

        // The address that was just validated is the address that is contacted: without this pin cURL resolves the name
        // again and a hostname that flips to a private address between the two lookups would be reached.
        $resolve = [];
        if (empty($provider['allow_private'])) {
            $parts = parse_url($baseUrl);
            $host = (string) ($parts['host'] ?? '');
            if ($host !== '' && filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) === false) {
                $ip = SsrfGuard::resolvePublicIps($host)[0];
                $port = (int) ($parts['port'] ?? (strtolower((string) ($parts['scheme'] ?? 'https')) === 'https' ? 443 : 80));
                $resolve = ["{$host}:{$port}:" . (str_contains($ip, ':') ? "[{$ip}]" : $ip)];
            }
        }

        $body = self::execute($url, $payload, $headers, $timeoutSec, $resolve);
        $decoded = self::decodeJsonResponse($body);

        return self::parseCompletion($format, $decoded);
    }

    private static function endpointPath(string $format): string
    {
        return match ($format) {
            'openai' => '/chat/completions',
            'anthropic' => '/v1/messages',
            default => throw new \InvalidArgumentException("Unknown api_format: {$format}"),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private static function buildPayload(string $format, string $modelId, string $systemPrompt, string $userMessage): array
    {
        return match ($format) {
            'openai' => [
                'model' => $modelId,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userMessage],
                ],
            ],
            'anthropic' => [
                'model' => $modelId,
                'max_tokens' => 4096,
                'system' => $systemPrompt,
                'messages' => [
                    ['role' => 'user', 'content' => $userMessage],
                ],
            ],
            default => throw new \InvalidArgumentException("Unknown api_format: {$format}"),
        };
    }

    /**
     * @return string[]
     */
    private static function buildHeaders(string $format, ?string $apiKey): array
    {
        $headers = ['Content-Type: application/json'];

        if ($format === 'anthropic') {
            $headers[] = 'anthropic-version: 2023-06-01';
            if ($apiKey !== null) {
                $headers[] = 'x-api-key: ' . $apiKey;
            }

            return $headers;
        }

        if ($apiKey !== null) {
            $headers[] = 'Authorization: Bearer ' . $apiKey;
        }

        return $headers;
    }

    /**
     * @param array<string, mixed> $payload
     * @param string[] $headers
     * @param string[] $resolve CURLOPT_RESOLVE entries (host:port:address) pinning the connection to the validated address
     * @throws AiProviderException
     */
    private static function execute(string $url, array $payload, array $headers, int $timeoutSec, array $resolve = []): string
    {
        $ch = curl_init();
        if ($ch === false) {
            throw new AiProviderException('Failed to initialize cURL');
        }

        $responseBody = '';
        $maxBytes = self::MAX_RESPONSE_BYTES;

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false, // no redirects — avoids SSRF bypass via a redirecting endpoint
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT_SEC,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_RESOLVE => $resolve,
            CURLOPT_USERAGENT => 'MarbleSend/1.0 (+https://marblesend.com)',
            CURLOPT_WRITEFUNCTION => static function ($ch, string $data) use (&$responseBody, $maxBytes): int {
                $len = strlen($data);
                if (strlen($responseBody) + $len > $maxBytes) {
                    $remaining = $maxBytes - strlen($responseBody);
                    if ($remaining > 0) {
                        $responseBody .= substr($data, 0, $remaining);
                    }

                    return -1;
                }
                $responseBody .= $data;

                return $len;
            },
        ]);

        $execResult = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($execResult === false && $responseBody === '') {
            throw new AiProviderException("Request to AI provider failed: {$curlError}");
        }

        if ($httpCode >= 400) {
            throw new AiProviderException(self::extractProviderErrorMessage($responseBody, $httpCode));
        }

        return $responseBody;
    }

    /**
     * Provider error bodies are typically `{"error": {"message": "..."}}`
     * (OpenAI-style) or `{"error": {"type": "...", "message": "..."}}`
     * (Anthropic-style) — both surfaced verbatim.
     */
    private static function extractProviderErrorMessage(string $body, int $httpCode): string
    {
        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
            if (is_array($decoded) && isset($decoded['error']['message']) && is_string($decoded['error']['message'])) {
                return "HTTP {$httpCode}: " . $decoded['error']['message'];
            }
        } catch (\JsonException) {
            // fall through to raw body below
        }

        $excerpt = mb_substr(trim($body), 0, 500, 'UTF-8');

        return "HTTP {$httpCode}: " . ($excerpt !== '' ? $excerpt : '(empty response body)');
    }

    /**
     * @return array<string, mixed>
     * @throws AiProviderException
     */
    private static function decodeJsonResponse(string $body): array
    {
        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new AiProviderException('AI provider returned a malformed (non-JSON) response: ' . $e->getMessage());
        }

        if (!is_array($decoded)) {
            throw new AiProviderException('AI provider returned an unexpected response shape.');
        }

        return $decoded;
    }

    /**
     * @param array<string, mixed> $decoded
     * @return array{content: string, tokens_in: ?int, tokens_out: ?int}
     * @throws AiProviderException
     */
    private static function parseCompletion(string $format, array $decoded): array
    {
        if ($format === 'anthropic') {
            $blocks = $decoded['content'] ?? null;
            $text = '';
            if (is_array($blocks)) {
                foreach ($blocks as $block) {
                    if (is_array($block) && ($block['type'] ?? null) === 'text' && is_string($block['text'] ?? null)) {
                        $text .= $block['text'];
                    }
                }
            }

            if ($text === '') {
                throw new AiProviderException('AI provider response did not contain any text content.');
            }

            $usage = is_array($decoded['usage'] ?? null) ? $decoded['usage'] : [];

            return [
                'content' => $text,
                'tokens_in' => isset($usage['input_tokens']) ? (int) $usage['input_tokens'] : null,
                'tokens_out' => isset($usage['output_tokens']) ? (int) $usage['output_tokens'] : null,
            ];
        }

        $content = $decoded['choices'][0]['message']['content'] ?? null;
        if (!is_string($content) || $content === '') {
            throw new AiProviderException('AI provider response did not contain any message content.');
        }

        $usage = is_array($decoded['usage'] ?? null) ? $decoded['usage'] : [];

        return [
            'content' => $content,
            'tokens_in' => isset($usage['prompt_tokens']) ? (int) $usage['prompt_tokens'] : null,
            'tokens_out' => isset($usage['completion_tokens']) ? (int) $usage['completion_tokens'] : null,
        ];
    }
}
