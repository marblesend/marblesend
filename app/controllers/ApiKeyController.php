<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Json;
use App\Services\ApiKeyService;

final class ApiKeyController
{
    private ApiKeyService $apiKeyService;

    public function __construct(?ApiKeyService $apiKeyService = null)
    {
        $this->apiKeyService = $apiKeyService ?? new ApiKeyService();
    }

    /**
     * GET /api/verify-key
     * Used by external integrations (WordPress plugin, etc.) to verify API key connectivity and scopes.
     */
    public function verify(): void
    {
        $token = Auth::getBearerToken();
        if ($token === null) {
            Json::error('Unauthorized', 'UNAUTHORIZED', [], 401);
        }

        $authResult = $this->apiKeyService->authenticate($token);
        if (!$authResult['authenticated']) {
            Json::error('Invalid API Key', 'UNAUTHORIZED', [], 401);
        }

        Json::success([
            'ok' => true,
            'appName' => 'MarbleSend',
            'version' => '1.0',
            'scopes' => $authResult['key']['scopes'] ?? [],
        ]);
    }

    /**
     * GET /api/api-keys
     * Admin session only.
     */
    public function list(): void
    {
        Auth::requireSession();
        $keys = $this->apiKeyService->listKeys();

        Json::success(['keys' => $keys]);
    }

    /**
     * POST /api/api-keys
     * Admin session only.
     */
    public function create(): void
    {
        Auth::requireSession();

        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input)) {
            Json::error('Invalid JSON payload', 'INVALID_PAYLOAD', [], 400);
        }

        $name = trim((string) ($input['name'] ?? ''));
        $scopes = is_array($input['scopes'] ?? null) ? $input['scopes'] : [];

        if ($name === '') {
            Json::error('Key name is required', 'VALIDATION_FAILED', [], 422);
        }

        try {
            $created = $this->apiKeyService->createKey($name, $scopes);
            Json::success($created);
        } catch (\InvalidArgumentException $e) {
            Json::error($e->getMessage(), 'VALIDATION_FAILED', [], 422);
        }
    }

    /**
     * DELETE /api/api-keys/:id
     * Admin session only.
     *
     * @param array<string, string> $params
     */
    public function delete(array $params): void
    {
        Auth::requireSession();
        $id = trim((string) ($params['id'] ?? ''));

        if ($id === '') {
            Json::error('Invalid key ID', 'VALIDATION_FAILED', [], 422);
        }

        $this->apiKeyService->revokeKey($id);
        Json::success(['deleted' => true, 'id' => $id]);
    }
}
