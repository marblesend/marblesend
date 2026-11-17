<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Client IP for rate limiting. Defaults to REMOTE_ADDR (never a spoofable
 * header). Behind a reverse proxy/CDN every visitor otherwise shares the
 * proxy's address, so the admin can opt in by setting TRUSTED_PROXY_HEADER
 * in app/config/config.php to the $_SERVER key their proxy controls, e.g.
 * 'HTTP_CF_CONNECTING_IP' (Cloudflare) or 'HTTP_X_FORWARDED_FOR'.
 * Only enable it when the origin is reachable exclusively through that proxy.
 */
final class ClientIp
{
    public static function get(): string
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $header = Config::get('TRUSTED_PROXY_HEADER', '');

        if (!is_string($header) || $header === '' || preg_match('/^HTTP_[A-Z0-9_]+$/', $header) !== 1) {
            return $remote;
        }

        $value = (string) ($_SERVER[$header] ?? '');
        if ($value === '') {
            return $remote;
        }

        // X-Forwarded-For style lists: the proxy appends, so trust the last hop.
        $parts = array_map('trim', explode(',', $value));
        $candidate = (string) end($parts);

        return filter_var($candidate, FILTER_VALIDATE_IP) !== false ? $candidate : $remote;
    }
}
