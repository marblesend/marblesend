<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Baseline HTTP security headers + HTTP->HTTPS upgrade for every web
 * entrypoint (front controller AND the standalone public/*.php endpoints —
 * subscribe/confirm/unsubscribe/track/cron/installer), called once from
 * app/bootstrap.php. No-op under CLI.
 *
 * CSP notes: the admin UI is Alpine.js (needs 'unsafe-eval' for x-data
 * expressions) with inline scripts/styles and same-origin assets only, so
 * script/style keep 'unsafe-inline'. The value here is what it CAN pin:
 * no third-party script origins, no plugins, no <base> hijack, forms and
 * framing restricted to same origin. Email previews are <iframe srcdoc>
 * (they inherit this policy), hence https: for images/styles/fonts.
 */
final class SecurityHeaders
{
    public const CSP = "default-src 'self'; "
        . "script-src 'self' 'unsafe-inline' 'unsafe-eval'; "
        . "style-src 'self' 'unsafe-inline' https:; "
        . "img-src 'self' data: https: http:; "
        . "font-src 'self' data: https:; "
        . "media-src 'self' https:; "
        . "connect-src 'self'; "
        . "object-src 'none'; "
        . "base-uri 'self'; "
        . "form-action 'self'; "
        . "frame-ancestors 'self'";

    /**
     * CSP for the one public page that embeds the Turnstile widget (public/subscribe.php). Everywhere else the strict
     * default applies; challenges.cloudflare.com is allowed only for script + frame, and only when Turnstile is on.
     */
    public static function cspWithTurnstile(): string
    {
        return str_replace(
            ["script-src 'self'", "frame-ancestors 'self'"],
            ["script-src 'self' https://challenges.cloudflare.com", "frame-src https://challenges.cloudflare.com; frame-ancestors 'self'"],
            self::CSP,
        );
    }

    /**
     * The same policy as a <meta http-equiv="Content-Security-Policy"> tag for the <head> of every HTML document.
     * Some hosts replace the CSP *header* with their own (Hostinger's HTTP->HTTPS redirect feature swaps it for
     * `upgrade-insecure-requests`); a meta policy lives inside the document, so it survives that, and when both the
     * header and the tag reach the browser it enforces both (the stricter result wins). `frame-ancestors` is
     * dropped because browsers ignore it in a meta element — X-Frame-Options and the header cover framing.
     */
    public static function metaTag(bool $withTurnstile = false): string
    {
        return '<meta http-equiv="Content-Security-Policy" content="'
            . htmlspecialchars(self::metaPolicy($withTurnstile), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function metaPolicy(bool $withTurnstile = false): string
    {
        $policy = $withTurnstile ? self::cspWithTurnstile() : self::CSP;
        $directives = [];
        foreach (explode(';', $policy) as $directive) {
            $directive = trim($directive);
            if ($directive !== '' && !str_starts_with($directive, 'frame-ancestors')) {
                $directives[] = $directive;
            }
        }

        return implode('; ', $directives);
    }

    /**
     * @param array<string,mixed>|null $config parsed app/config/config.php, if installed
     */
    public static function send(?array $config): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        $isHttps = self::isHttps();
        $production = is_array($config) && (string) ($config['APP_ENV'] ?? 'production') !== 'local';

        if (!$isHttps && $production) {
            self::redirectToHttpsIfConfigured($config);
        }

        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header('Content-Security-Policy: ' . self::CSP);

        if ($isHttps) {
            // No includeSubDomains/preload on purpose: the admin may run other
            // HTTP-only subdomains on the same domain.
            header('Strict-Transport-Security: max-age=31536000');
        }
    }

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }

        if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
            return true;
        }

        $cfVisitor = (string) ($_SERVER['HTTP_CF_VISITOR'] ?? '');

        return $cfVisitor !== '' && str_contains($cfVisitor, '"scheme":"https"');
    }

    /**
     * Upgrades GET/HEAD to HTTPS only when APP_URL itself is https:// (so the
     * site is known to serve TLS) and FORCE_HTTPS is not set to false. The
     * target host comes from APP_URL, never from the request Host header.
     *
     * @param array<string,mixed>|null $config
     */
    private static function redirectToHttpsIfConfigured(?array $config): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $appUrl = (string) ($config['APP_URL'] ?? '');

        if (($config['FORCE_HTTPS'] ?? true) === false
            || !in_array($method, ['GET', 'HEAD'], true)
            || !str_starts_with(strtolower($appUrl), 'https://')) {
            return;
        }

        $host = (string) parse_url($appUrl, PHP_URL_HOST);
        $port = parse_url($appUrl, PHP_URL_PORT);
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');

        if ($host === '' || !str_starts_with($uri, '/') || str_starts_with($uri, '//') || preg_match('/[\r\n]/', $uri) === 1) {
            return;
        }

        header('Location: https://' . $host . ($port !== null && $port !== false ? ':' . $port : '') . $uri, true, 301);
        exit;
    }
}
