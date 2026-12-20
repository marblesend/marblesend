<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Json;
use App\Services\SystemMailGateway;

/**
 * POST /api/internal/system-mail. Registered as a public route because it authenticates itself with the shared
 * secret (no session, no CSRF); the rules and the refusals live in SystemMailGateway.
 */
final class InternalMailController
{
    /**
     * @param array<string, string> $params
     */
    public function send(array $params): void
    {
        $result = (new SystemMailGateway())->handle(
            Json::readBody(SystemMailGateway::MAX_BODY_BYTES),
            self::header('HTTP_AUTHORIZATION', 'Authorization'),
            self::header('HTTP_X_MARBLESEND_SIGNATURE', 'X-MarbleSend-Signature'),
        );

        if ($result['status'] === 200) {
            Json::success($result['body']);
        }

        $body = $result['body'];
        Json::error((string) ($body['error'] ?? ''), (string) ($body['code'] ?? 'ERROR'), [], $result['status']);
    }

    private static function header(string $serverKey, string $name): ?string
    {
        foreach ([$serverKey, 'REDIRECT_' . $serverKey] as $key) {
            if (isset($_SERVER[$key])) {
                return trim((string) $_SERVER[$key]);
            }
        }
        if (function_exists('apache_request_headers')) {
            foreach (apache_request_headers() as $key => $value) {
                if (strcasecmp((string) $key, $name) === 0) {
                    return trim((string) $value);
                }
            }
        }

        return null;
    }
}
