<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Crypto;
use App\Lib\Db;
use App\Lib\Json;
use App\Services\AddonException;
use App\Services\AiContextLimitException;
use App\Services\AiCreditsService;
use App\Services\AiProviderException;
use App\Services\AiService;
use App\Services\TemplateEngine;
use PDO;

/**
 * CRUD for cm_ai_providers + Generate/Edit copywriting (the only
 * controller allowed to touch AiService).
 */
final class AiController
{
    /**
     * @param array<string,string> $params
     */
    public function list(array $params): void
    {
        $pdo = Db::pdo();
        $stmt = $pdo->query(
            'SELECT id, name, provider_type, base_url, api_format, no_auth, allow_private, models, is_default, last_test_result
             FROM cm_ai_providers ORDER BY name ASC',
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['provider_type'] = (string) ($row['provider_type'] ?? 'custom');
            $row['no_auth'] = (bool) $row['no_auth'];
            $row['allow_private'] = (bool) $row['allow_private'];
            $row['is_default'] = (bool) $row['is_default'];
            $row['models'] = Json::decode((string) $row['models']);
            $row['last_test_result'] = $row['last_test_result'] !== null ? Json::decode((string) $row['last_test_result']) : null;
        }
        unset($row);

        // Response never includes api_key_enc (audit requirement).
        Json::success(['data' => $rows, 'default_model' => $this->readDefaultAiModel($pdo)]);
    }

    /**
     * @param array<string,string> $params
     */
    public function create(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        $providerType = ($input['provider_type'] ?? '') === 'marblesend_credits' ? 'marblesend_credits' : 'custom';
        $input['provider_type'] = $providerType;

        if ($providerType === 'marblesend_credits') {
            if (trim((string) ($input['name'] ?? '')) === '') {
                $input['name'] = AiCreditsService::DEFAULT_PROVIDER_NAME;
            }
            if (empty($input['models'])) {
                $input['models'] = [['id' => AiCreditsService::DEFAULT_MODEL_ID, 'context_window' => AiCreditsService::DEFAULT_CONTEXT_WINDOW]];
            }
        }

        $errors = $this->validate($input, requireApiKey: ($providerType === 'custom' && empty($input['no_auth'])));

        if ($errors !== []) {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => $errors], 400);
        }

        $baseUrl = null;
        $apiFormat = null;
        $apiKeyEnc = null;
        $noAuth = 0;
        $allowPrivate = 0;

        if ($providerType === 'custom') {
            $baseUrl = AiService::normalizeBaseUrl((string) $input['base_url']);
            $noAuth = !empty($input['no_auth']) ? 1 : 0;
            $allowPrivate = !empty($input['allow_private']) ? 1 : 0;
            $apiFormat = (string) $input['api_format'];

            try {
                AiService::validateBaseUrl($baseUrl, (bool) $allowPrivate);
            } catch (\InvalidArgumentException $e) {
                Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => ['base_url' => $e->getMessage()]], 400);
            }

            $apiKeyEnc = $noAuth ? null : Crypto::encrypt((string) $input['api_key']);
        }

        $pdo = Db::pdo();

        $id = Db::transaction(function () use ($pdo, $input, $providerType, $baseUrl, $apiFormat, $noAuth, $allowPrivate, $apiKeyEnc): int {
            $stmt = $pdo->prepare(
                'INSERT INTO cm_ai_providers (name, provider_type, base_url, api_key_enc, api_format, no_auth, allow_private, models, is_default)
                 VALUES (:name, :provider_type, :base_url, :api_key_enc, :api_format, :no_auth, :allow_private, :models, 0)',
            );
            $stmt->execute([
                'name' => (string) $input['name'],
                'provider_type' => $providerType,
                'base_url' => $baseUrl,
                'api_key_enc' => $apiKeyEnc,
                'api_format' => $apiFormat,
                'no_auth' => $noAuth,
                'allow_private' => $allowPrivate,
                'models' => Json::encode($this->normalizeModels($input['models'])),
            ]);

            return (int) $pdo->lastInsertId();
        });

        Json::success(['id' => $id], 201);
    }

    /**
     * @param array<string,string> $params
     */
    public function update(array $params): void
    {
        $this->requireCsrf();
        $id = (int) $params['id'];
        $input = $this->readJsonBody();

        $pdo = Db::pdo();
        $existing = $this->find($pdo, $id);

        if ($existing === null) {
            Json::error('AI provider not found', 'NOT_FOUND', [], 404);
        }

        $providerType = ($input['provider_type'] ?? $existing['provider_type'] ?? '') === 'marblesend_credits' ? 'marblesend_credits' : 'custom';
        $input['provider_type'] = $providerType;

        $noAuth = !empty($input['no_auth']);
        $hasNewApiKey = !empty($input['api_key']);
        $errors = $this->validate($input, requireApiKey: false);

        if ($providerType === 'custom' && !$noAuth && !$hasNewApiKey && $existing['api_key_enc'] === null) {
            $errors['api_key'] = 'required (this provider has no stored key yet)';
        }

        if ($errors !== []) {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => $errors], 400);
        }

        $baseUrl = null;
        $apiFormat = null;
        $allowPrivate = 0;
        $apiKeyEnc = null;

        if ($providerType === 'custom') {
            $baseUrl = AiService::normalizeBaseUrl((string) $input['base_url']);
            $allowPrivate = !empty($input['allow_private']) ? 1 : 0;
            $apiFormat = (string) $input['api_format'];

            try {
                AiService::validateBaseUrl($baseUrl, (bool) $allowPrivate);
            } catch (\InvalidArgumentException $e) {
                Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => ['base_url' => $e->getMessage()]], 400);
            }

            $apiKeyEnc = $noAuth ? null : ($hasNewApiKey ? Crypto::encrypt((string) $input['api_key']) : $existing['api_key_enc']);
        }

        $newModels = $this->normalizeModels($input['models']);
        $default = $this->readDefaultAiModel($pdo);
        if ($default !== null && $default['provider_id'] === $id) {
            $stillPresent = array_filter($newModels, static fn (array $m) => $m['id'] === $default['model_id']);
            if ($stillPresent === []) {
                Json::error(
                    "Cannot remove model '{$default['model_id']}' — it is the global default. Choose a different default model in Settings first.",
                    'VALIDATION_ERROR',
                    ['fields' => ['models' => 'in use as default_ai_model']],
                    400,
                );
            }
        }

        $stmt = $pdo->prepare(
            'UPDATE cm_ai_providers SET name=:name, provider_type=:provider_type, base_url=:base_url, api_key_enc=:api_key_enc, api_format=:api_format,
                no_auth=:no_auth, allow_private=:allow_private, models=:models
             WHERE id=:id',
        );
        $stmt->execute([
            'name' => (string) $input['name'],
            'provider_type' => $providerType,
            'base_url' => $baseUrl,
            'api_key_enc' => $apiKeyEnc,
            'api_format' => $apiFormat,
            'no_auth' => $noAuth ? 1 : 0,
            'allow_private' => $allowPrivate,
            'models' => Json::encode($newModels),
            'id' => $id,
        ]);

        Json::success(['id' => $id]);
    }

    /**
     * @param array<string,string> $params
     */
    public function delete(array $params): void
    {
        $this->requireCsrf();
        $id = (int) $params['id'];
        $pdo = Db::pdo();

        $existing = $this->find($pdo, $id);
        if ($existing === null) {
            Json::error('AI provider not found', 'NOT_FOUND', [], 404);
        }

        Db::transaction(function () use ($pdo, $id): void {
            $pdo->prepare('DELETE FROM cm_ai_providers WHERE id = :id')->execute(['id' => $id]);

            $default = $this->readDefaultAiModel($pdo);
            if ($default === null || $default['provider_id'] !== $id) {
                return; // deleted provider wasn't the default — nothing to reassign
            }

            $next = $pdo->query('SELECT id, provider_type, models FROM cm_ai_providers ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC);

            if ($next === false) {
                $pdo->exec("DELETE FROM cm_settings WHERE `key` = 'default_ai_model'");

                return;
            }

            $models = Json::decode((string) $next['models']);
            $firstModelId = is_array($models) && isset($models[0]['id']) ? (string) $models[0]['id'] : null;

            if ($firstModelId === null) {
                $pdo->exec("DELETE FROM cm_settings WHERE `key` = 'default_ai_model'");

                return;
            }

            $mode = ($next['provider_type'] ?? '') === 'marblesend_credits' ? 'marblesend' : 'byok';
            SettingsController::syncDefaultAiModel($pdo, (int) $next['id'], $firstModelId, $mode);
        });

        Json::success(['deleted' => true]);
    }

    /**
     * @param array<string,string> $params
     */
    public function test(array $params): void
    {
        $this->requireCsrf();
        $id = (int) $params['id'];
        $pdo = Db::pdo();

        $provider = $this->find($pdo, $id);
        if ($provider === null) {
            Json::error('AI provider not found', 'NOT_FOUND', [], 404);
        }

        $models = Json::decode((string) $provider['models']);
        $firstModelId = is_array($models) && isset($models[0]['id']) ? (string) $models[0]['id'] : null;

        if ($firstModelId === null) {
            $result = ['ok' => false, 'error' => 'This provider has no models configured.'];
        } else {
            $started = microtime(true);
            try {
                if (($provider['provider_type'] ?? '') === 'marblesend_credits') {
                    // The managed relay bills a credit per generation: test it with the read-only balance check,
                    // never with a completion (a connectivity test must not cost the admin anything).
                    $check = (new AiCreditsService())->checkRelay();
                    $result = ['ok' => true, 'latency_ms' => $check['latency_ms'], 'model' => $firstModelId, 'reply' => '', 'balance' => $check['balance'], 'billable' => false];
                } else {
                    $response = AiService::request(
                        $this->providerArrayFor($provider),
                        $firstModelId,
                        'You are a connectivity test endpoint.',
                        'Reply with exactly one word: pong',
                        AiService::TEST_TIMEOUT_SEC,
                    );
                    $latencyMs = (int) round((microtime(true) - $started) * 1000);
                    $result = ['ok' => true, 'latency_ms' => $latencyMs, 'model' => $firstModelId, 'reply' => trim($response['content'])];
                }
            } catch (AddonException $e) {
                $result = ['ok' => false, 'error' => $e->getMessage()];
            } catch (AiProviderException $e) {
                $result = ['ok' => false, 'error' => $e->getMessage()];
            }
        }

        $stmt = $pdo->prepare('UPDATE cm_ai_providers SET last_test_result = :result WHERE id = :id');
        $stmt->execute([
            'result' => Json::encode(array_merge($result, ['tested_at' => gmdate('c')])),
            'id' => $id,
        ]);

        // Always HTTP 200 — a provider failure is a result, not an API error.
        Json::success($result);
    }

    /**
     * POST /api/ai/generate — Generate/Edit copywriting.
     *
     * @param array<string,string> $params
     */
    public function generate(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();
        $mode = (string) ($input['mode'] ?? '');

        if ($mode === 'subjects') {
            $currentHtml = trim((string) ($input['current_html'] ?? ''));
            if ($currentHtml === '') {
                Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => ['current_html' => 'required for mode=subjects']], 400);
            }

            $pdo = Db::pdo();
            [$provider, $modelEntry] = $this->resolveProviderAndModel($pdo, $input);
            $systemPrompt = AiService::buildSystemPrompt()
                . "\n\nOverride the response format for this subjects-only request. Generate exactly five distinct plain-text email subject lines from the supplied HTML body. Return exactly five lines, one subject per line, with no numbering, bullets, quotes, JSON, commentary, or HTML.";
            $userMessage = "Create five subject line options for this email body:\n\n{$currentHtml}";

            try {
                AiService::guardContextWindow($systemPrompt, $userMessage, (int) $modelEntry['context_window']);
            } catch (AiContextLimitException $e) {
                Json::error($e->getMessage(), 'CONTEXT_LIMIT', [], 400);
            }

            try {
                $response = AiService::request($this->providerArrayFor($provider), (string) $modelEntry['id'], $systemPrompt, $userMessage);
            } catch (AddonException $e) {
                Json::error($e->getMessage(), $e->getErrorCode(), [], $e->getCode());
            } catch (AiProviderException $e) {
                Json::error($e->getMessage(), 'AI_PROVIDER_ERROR', [], 502);
            }

            try {
                $subjects = $this->parseSubjectVariants($response['content']);
            } catch (\UnexpectedValueException $e) {
                Json::error($e->getMessage(), 'AI_PROVIDER_ERROR', [], 502);
            }

            Json::success([
                'subjects' => $subjects,
                'model_used' => $modelEntry['id'],
                'tokens' => ['input' => $response['tokens_in'], 'output' => $response['tokens_out']],
            ]);
        }

        if ($mode === 'review_subject') {
            $subject = trim((string) ($input['subject'] ?? ''));
            if ($subject === '') {
                Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => ['subject' => 'required for mode=review_subject']], 400);
            }

            $templateName = trim((string) ($input['template_name'] ?? ''));

            $pdo = Db::pdo();
            [$provider, $modelEntry] = $this->resolveProviderAndModel($pdo, $input);

            $systemPrompt = <<<PROMPT
You are a senior email deliverability specialist and conversion copywriter.
Analyze and review the given email subject line, score its effectiveness (1-100), identify spam risks, evaluate length/mobile preview compatibility, and suggest 3-5 high-converting optimized alternatives.

Reply ONLY with a valid, raw JSON object (no markdown code fences, no extra commentary) matching this schema:
{
  "score": <integer from 1 to 100>,
  "rating": "<one of: Excellent, Good, Average, Needs Improvement>",
  "character_count": <integer>,
  "mobile_friendly": <boolean: true if character_count <= 50, false if > 50>,
  "spam_risk": "<one of: Low, Moderate, High>",
  "analysis": "<2-3 concise sentences analyzing open rate appeal, emotional trigger, curiosity gap, or deliverability impact>",
  "suggestions": [
    {
      "subject": "<optimized alternative>",
      "angle": "<brief style label, e.g. Curiosity Hook, Benefit-Led, Short & Punchy, Urgency, Personalized>"
    }
  ]
}
PROMPT;

            $userMessage = "Subject to review: \"{$subject}\"";
            if ($templateName !== '') {
                $userMessage .= "\nTemplate context: \"{$templateName}\"";
            }

            try {
                AiService::guardContextWindow($systemPrompt, $userMessage, (int) $modelEntry['context_window']);
            } catch (AiContextLimitException $e) {
                Json::error($e->getMessage(), 'CONTEXT_LIMIT', [], 400);
            }

            try {
                $response = AiService::request($this->providerArrayFor($provider), (string) $modelEntry['id'], $systemPrompt, $userMessage);
            } catch (AddonException $e) {
                Json::error($e->getMessage(), $e->getErrorCode(), [], $e->getCode());
            } catch (AiProviderException $e) {
                Json::error($e->getMessage(), 'AI_PROVIDER_ERROR', [], 502);
            }

            $parsedReview = $this->parseSubjectReview($response['content'], $subject);

            Json::success([
                'review' => $parsedReview,
                'model_used' => $modelEntry['id'],
                'tokens' => ['input' => $response['tokens_in'], 'output' => $response['tokens_out']],
            ]);
        }

        if (!in_array($mode, ['generate', 'edit'], true)) {
            Json::error("mode must be 'generate', 'edit', or 'review_subject'", 'VALIDATION_ERROR', ['fields' => ['mode' => 'required, one of: generate, edit, review_subject']], 400);
        }

        $currentSubject = trim((string) ($input['current_subject'] ?? ''));

        if ($mode === 'edit') {
            $currentHtml = trim((string) ($input['current_html'] ?? ''));
            $instruction = trim((string) ($input['instruction'] ?? ''));
            if ($currentHtml === '' || $instruction === '') {
                Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => ['current_html/instruction' => 'both required for mode=edit']], 400);
            }
        } else {
            $brief = is_array($input['brief'] ?? null) ? $input['brief'] : [];
            if (trim((string) ($brief['purpose'] ?? '')) === '') {
                Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => ['brief.purpose' => 'required for mode=generate']], 400);
            }
        }

        $pdo = Db::pdo();
        [$provider, $modelEntry] = $this->resolveProviderAndModel($pdo, $input);

        $systemPrompt = AiService::buildSystemPrompt();
        $userMessage = $mode === 'edit'
            ? $this->buildEditUserMessage($currentSubject, (string) ($input['current_html'] ?? ''), (string) ($input['instruction'] ?? ''))
            : $this->buildGenerateUserMessage(is_array($input['brief'] ?? null) ? $input['brief'] : []);

        try {
            AiService::guardContextWindow($systemPrompt, $userMessage, (int) $modelEntry['context_window']);
        } catch (AiContextLimitException $e) {
            Json::error($e->getMessage(), 'CONTEXT_LIMIT', [], 400);
        }

        try {
            $response = AiService::request($this->providerArrayFor($provider), (string) $modelEntry['id'], $systemPrompt, $userMessage);
        } catch (AddonException $e) {
            Json::error($e->getMessage(), $e->getErrorCode(), [], $e->getCode());
        } catch (AiProviderException $e) {
            Json::error($e->getMessage(), 'AI_PROVIDER_ERROR', [], 502);
        }

        $parsed = AiService::parseGeneratedContent($response['content'], $currentSubject);
        $html = AiService::sanitizeHtml($parsed['html']);
        $rendered = TemplateEngine::renderSample(['subject' => $parsed['subject'], 'html_body' => $html]);

        Json::success([
            'subject' => $parsed['subject'],
            'html' => $html,
            'model_used' => $modelEntry['id'],
            'tokens' => ['input' => $response['tokens_in'], 'output' => $response['tokens_out']],
            'warnings' => $rendered['warnings'],
        ]);
    }

    /**
     * @param array<string,mixed> $brief
     */
    private function buildGenerateUserMessage(array $brief): string
    {
        $purpose = trim((string) ($brief['purpose'] ?? ''));
        $audience = trim((string) ($brief['audience'] ?? 'general subscribers'));
        $tone = trim((string) ($brief['tone'] ?? 'professional'));
        $language = trim((string) ($brief['language'] ?? 'en'));
        $length = trim((string) ($brief['length'] ?? 'medium'));

        return "Write a new marketing/newsletter email.\n"
            . "Purpose: {$purpose}\n"
            . "Audience: {$audience}\n"
            . "Tone: {$tone}\n"
            . "Output language: {$language}\n"
            . "Length: {$length}";
    }

    private function buildEditUserMessage(string $currentSubject, string $currentHtml, string $instruction): string
    {
        return "Revise the email below per the instruction. Keep everything the instruction doesn't ask you to change.\n\n"
            . "Current subject: {$currentSubject}\n\n"
            . "Current HTML body:\n{$currentHtml}\n\n"
            . "Instruction: {$instruction}";
    }

    /**
     * @return string[]
     * @throws \UnexpectedValueException
     */
    private function parseSubjectVariants(string $rawContent): array
    {
        $content = AiService::unwrapCodeFence(trim($rawContent));
        $decoded = json_decode($content, true);
        $candidates = null;

        if (is_array($decoded)) {
            if (array_is_list($decoded)) {
                $candidates = $decoded;
            } elseif (isset($decoded['subjects']) && is_array($decoded['subjects'])) {
                $candidates = $decoded['subjects'];
            }
        }

        if ($candidates === null) {
            $candidates = preg_split('/\r?\n/', $content) ?: [];
        }

        $subjects = [];
        foreach ($candidates as $candidate) {
            if (!is_string($candidate)) {
                continue;
            }

            $candidate = preg_replace('/^\s*(?:[-*\x{2022}]|\d+[.)])\s*/u', '', $candidate) ?? $candidate;
            $candidate = $this->sanitizeSubject($candidate);
            if ($candidate !== '') {
                $subjects[] = $candidate;
            }
        }

        if (count($subjects) < 5) {
            throw new \UnexpectedValueException('AI provider did not return exactly five usable subject variants.');
        }

        return array_slice($subjects, 0, 5);
    }

    private function sanitizeSubject(string $subject): string
    {
        $subject = html_entity_decode($subject, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $subject = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $subject) ?? $subject;
        $subject = strip_tags($subject);
        $subject = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $subject) ?? $subject;
        $subject = preg_replace('/\s+/u', ' ', $subject) ?? $subject;

        return trim($subject);
    }

    /**
     * @return array{
     *   score: int,
     *   rating: string,
     *   character_count: int,
     *   mobile_friendly: bool,
     *   spam_risk: string,
     *   analysis: string,
     *   suggestions: array<int, array{subject: string, angle: string}>
     * }
     */
    private function parseSubjectReview(string $rawContent, string $originalSubject): array
    {
        $content = AiService::unwrapCodeFence(trim($rawContent));
        $decoded = json_decode($content, true);

        $charCount = mb_strlen($originalSubject, 'UTF-8');
        $defaultMobile = $charCount <= 50;

        if (is_array($decoded)) {
            $score = isset($decoded['score']) && is_numeric($decoded['score']) ? max(1, min(100, (int) $decoded['score'])) : 75;
            $rating = isset($decoded['rating']) && is_string($decoded['rating']) ? trim($decoded['rating']) : ($score >= 85 ? 'Excellent' : ($score >= 70 ? 'Good' : 'Average'));
            $spamRisk = isset($decoded['spam_risk']) && is_string($decoded['spam_risk']) ? trim($decoded['spam_risk']) : 'Low';
            $analysis = isset($decoded['analysis']) && is_string($decoded['analysis']) ? trim($decoded['analysis']) : 'Subject evaluated for deliverability and clarity.';
            $mobileFriendly = isset($decoded['mobile_friendly']) ? (bool) $decoded['mobile_friendly'] : $defaultMobile;

            $suggestions = [];
            if (isset($decoded['suggestions']) && is_array($decoded['suggestions'])) {
                foreach ($decoded['suggestions'] as $item) {
                    if (is_array($item) && isset($item['subject']) && is_string($item['subject']) && trim($item['subject']) !== '') {
                        $suggestions[] = [
                            'subject' => $this->sanitizeSubject($item['subject']),
                            'angle' => isset($item['angle']) && is_string($item['angle']) ? trim($item['angle']) : 'Optimized',
                        ];
                    } elseif (is_string($item) && trim($item) !== '') {
                        $suggestions[] = [
                            'subject' => $this->sanitizeSubject($item),
                            'angle' => 'Optimized',
                        ];
                    }
                }
            }

            return [
                'score' => $score,
                'rating' => $rating,
                'character_count' => $charCount,
                'mobile_friendly' => $mobileFriendly,
                'spam_risk' => $spamRisk,
                'analysis' => $analysis,
                'suggestions' => $suggestions,
            ];
        }

        return [
            'score' => 75,
            'rating' => 'Good',
            'character_count' => $charCount,
            'mobile_friendly' => $defaultMobile,
            'spam_risk' => 'Low',
            'analysis' => mb_substr($content, 0, 300, 'UTF-8'),
            'suggestions' => [],
        ];
    }

    /**
     * @param array<string,mixed> $input
     * @return array{0: array<string,mixed>, 1: array{id: string, context_window: int}}
     */
    private function resolveProviderAndModel(PDO $pdo, array $input): array
    {
        $providerId = isset($input['provider_id']) ? (int) $input['provider_id'] : null;
        $modelId = isset($input['model_id']) ? (string) $input['model_id'] : null;

        if ($providerId === null || $modelId === null) {
            $default = $this->readDefaultAiModel($pdo);
            if ($default === null) {
                Json::error('No AI provider/model specified and no default is configured.', 'NOT_FOUND', [], 404);
            }
            $providerId ??= $default['provider_id'];
            $modelId ??= $default['model_id'];
        }

        $provider = $this->find($pdo, $providerId);
        if ($provider === null) {
            Json::error('AI provider not found', 'NOT_FOUND', [], 404);
        }

        $models = Json::decode((string) $provider['models']);
        $modelEntry = null;
        if (is_array($models)) {
            foreach ($models as $m) {
                if (is_array($m) && (string) ($m['id'] ?? '') === $modelId) {
                    $modelEntry = ['id' => (string) $m['id'], 'context_window' => (int) ($m['context_window'] ?? 0)];
                    break;
                }
            }
        }

        if ($modelEntry === null) {
            Json::error("Model '{$modelId}' not found on this provider", 'NOT_FOUND', [], 404);
        }

        return [$provider, $modelEntry];
    }

    /**
     * @param array<string,mixed> $row
     * @return array{provider_type: string, base_url: string, api_format: string, api_key: ?string, no_auth: bool, allow_private: bool}
     */
    private function providerArrayFor(array $row): array
    {
        $noAuth = (bool) ($row['no_auth'] ?? false);
        $providerType = (string) ($row['provider_type'] ?? 'custom');

        return [
            'provider_type' => $providerType,
            'base_url' => (string) ($row['base_url'] ?? ''),
            'api_format' => (string) ($row['api_format'] ?? 'openai'),
            'api_key' => ($noAuth || $providerType === 'marblesend_credits') ? null : Crypto::decrypt((string) ($row['api_key_enc'] ?? '')),
            'no_auth' => $noAuth,
            'allow_private' => (bool) ($row['allow_private'] ?? false),
        ];
    }

    /**
     * @return array{mode: string, provider_id: int, model_id: string}|null
     */
    private function readDefaultAiModel(PDO $pdo): ?array
    {
        $stmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'default_ai_model'");
        $stmt->execute();
        $raw = $stmt->fetchColumn();

        if ($raw === false) {
            return null;
        }

        $decoded = Json::decode((string) $raw);
        if (!is_array($decoded) || !isset($decoded['provider_id'], $decoded['model_id'])) {
            return null;
        }

        $mode = (string) ($decoded['mode'] ?? '');
        if ($mode !== 'marblesend' && $mode !== 'byok') {
            $provStmt = $pdo->prepare('SELECT provider_type FROM cm_ai_providers WHERE id = :id');
            $provStmt->execute(['id' => (int) $decoded['provider_id']]);
            $pType = $provStmt->fetchColumn();
            $mode = ($pType === 'marblesend_credits') ? 'marblesend' : 'byok';
        }

        return [
            'mode' => $mode,
            'provider_id' => (int) $decoded['provider_id'],
            'model_id' => (string) $decoded['model_id'],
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

    /**
     * @param array<string,mixed> $input
     * @return array<string,string>
     */
    private function validate(array $input, bool $requireApiKey): array
    {
        $errors = [];
        $providerType = (string) ($input['provider_type'] ?? 'custom');

        if (trim((string) ($input['name'] ?? '')) === '') {
            $errors['name'] = 'required';
        }

        if ($providerType === 'marblesend_credits') {
            // In marblesend_credits mode, base_url and api_key are managed by MarbleSend service.
        } else {
            $baseUrl = trim((string) ($input['base_url'] ?? ''));
            if ($baseUrl === '' || !preg_match('#^https?://#i', $baseUrl)) {
                $errors['base_url'] = 'must be a valid http(s) URL';
            }

            if (!in_array($input['api_format'] ?? '', ['openai', 'anthropic'], true)) {
                $errors['api_format'] = 'must be one of: openai, anthropic';
            }

            if ($requireApiKey && empty($input['no_auth']) && trim((string) ($input['api_key'] ?? '')) === '') {
                $errors['api_key'] = 'required unless no_auth is set';
            }
        }

        $models = $input['models'] ?? null;
        if (!is_array($models) || $models === []) {
            $errors['models'] = 'at least one model is required';
        } else {
            foreach ($models as $i => $m) {
                if (!is_array($m) || trim((string) ($m['id'] ?? '')) === '') {
                    $errors["models.{$i}.id"] = 'required';
                }
                if (!is_array($m) || (int) ($m['context_window'] ?? 0) <= 0) {
                    $errors["models.{$i}.context_window"] = 'must be > 0';
                }
            }
        }

        return $errors;
    }

    /**
     * @param mixed $models
     * @return array<int, array{id: string, context_window: int}>
     */
    private function normalizeModels(mixed $models): array
    {
        $normalized = [];
        foreach ((array) $models as $m) {
            $normalized[] = [
                'id' => trim((string) $m['id']),
                'context_window' => (int) $m['context_window'],
            ];
        }

        return $normalized;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function find(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM cm_ai_providers WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }
}
