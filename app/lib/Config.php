<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Static holder for config.php values that code outside an HTTP request
 * context needs (worker.php runs as CLI — no $_SERVER['SCRIPT_NAME'] for
 * Url::to() to derive a base path from — and an email body needs an
 * *absolute* APP_URL-based link, not a request-relative one). Same pattern
 * as Db::configure()/Auth::configure(), called from bootstrap.php.
 */
final class Config
{
    /** @var array<string, mixed> */
    private static array $values = [];

    /**
     * @param array<string, mixed> $config
     */
    public static function configure(array $config): void
    {
        self::$values = $config;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::$values[$key] ?? $default;
    }

    /**
     * Test-only: snapshot the full current config so a test can temporarily
     * override a few keys (e.g. LICENSE_SERVER_URL) via configure() and
     * restore everything afterward, without process isolation letting the
     * override leak into unrelated tests that run later in the same run.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return self::$values;
    }
}
