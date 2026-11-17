<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * JSON helpers used two ways in this codebase:
 *  - encode()/decode(): the cm_settings.value column (and other JSON columns)
 *    round-trip through here so callers never call json_encode/json_decode
 *    directly and forget error handling.
 *  - error()/success(): the standard API response envelope — used
 *    by API-facing controllers. The envelope
 *    shape is fixed here so later endpoints don't reinvent it.
 */
final class Json
{
    /**
     * @throws \JsonException
     */
    public static function encode(mixed $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @throws \JsonException
     */
    /**
     * The request body, or null when it is larger than $maxBytes. Public endpoints read through this instead of an
     * unbounded php://input so that an oversized payload costs one cheap 4xx instead of memory and parser time.
     */
    public static function readBody(int $maxBytes = 65536): ?string
    {
        $raw = file_get_contents('php://input', false, null, 0, $maxBytes + 1);

        return ($raw === false || strlen($raw) > $maxBytes) ? null : $raw;
    }

    public static function decode(string $json): mixed
    {
        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Standard error envelope: { "error", "code", "details" }.
     * $code is a stable, untranslated UPPER_SNAKE_CASE machine code —
     * $message is the human-readable, translated (__()) string.
     *
     * @param array<string, mixed> $details
     */
    public static function error(string $message, string $code, array $details = [], int $httpStatus = 400): never
    {
        http_response_code($httpStatus);
        header('Content-Type: application/json; charset=utf-8');
        echo self::encode(['error' => $message, 'code' => $code, 'details' => $details]);
        exit;
    }

    /**
     * Success responses are NOT wrapped in an envelope (API examples
     * return the resource/action result directly, e.g. {"ok":true} or a
     * resource object) — this just standardizes headers + status + encoding.
     */
    public static function success(mixed $data, int $httpStatus = 200): never
    {
        http_response_code($httpStatus);
        header('Content-Type: application/json; charset=utf-8');
        echo self::encode($data);
        exit;
    }
}
