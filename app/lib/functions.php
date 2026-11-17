<?php

declare(strict_types=1);

// Global i18n helpers. Deliberately NOT inside the App\Lib namespace and NOT
// autoloaded (PHP only autoloads classes, not plain functions) — required
// explicitly once from bootstrap.php so every view/controller can call
// __()/__n() unqualified, matching the rule that all UI strings go via
// __().

if (!function_exists('__')) {
    /**
     * @param array<string, scalar> $params
     */
    function __(string $key, array $params = []): string
    {
        return \App\Lib\I18n::__($key, $params);
    }
}

if (!function_exists('__n')) {
    /**
     * @param array<string, scalar> $params
     */
    function __n(string $key, int $count, array $params = []): string
    {
        return \App\Lib\I18n::__n($key, $count, $params);
    }
}
