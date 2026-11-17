<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * The address this installation tells the world it lives at (APP_URL, recorded by the installer), reduced to what
 * security checks need. Everything that must not follow a request header (the passkey RP ID and origin, the link in a
 * password-reset mail) builds on this instead of Host / Origin / X-Forwarded-*, which any client can set.
 *
 * https is required; plain http is accepted only for local development (APP_ENV=local).
 */
final class AppOrigin
{
    /**
     * @return array{base: string, origin: string, host: string}|null null when APP_URL is missing or unusable
     */
    public static function resolve(): ?array
    {
        return self::fromUrl((string) Config::get('APP_URL', ''), (string) Config::get('APP_ENV', 'production') === 'local');
    }

    /** APP_URL as configured (trailing slash removed), or null when unusable. */
    public static function baseUrl(): ?string
    {
        return self::resolve()['base'] ?? null;
    }

    /**
     * @return array{base: string, origin: string, host: string}|null
     *         origin = scheme://host[:port], path stripped (a subfolder install such as /campaign is still one origin);
     *         the default port is dropped, the host lower-cased
     */
    public static function fromUrl(string $appUrl, bool $allowPlainHttp): ?array
    {
        $url = rtrim($appUrl, '/');
        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])
            || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        if ($scheme !== 'https' && !($allowPlainHttp && $scheme === 'http')) {
            return null;
        }

        $host = strtolower($parts['host']);
        $port = isset($parts['port']) ? (int) $parts['port'] : null;
        $defaultPort = $scheme === 'https' ? 443 : 80;
        $origin = $scheme . '://' . $host . ($port !== null && $port !== $defaultPort ? ':' . $port : '');

        return ['base' => $url, 'origin' => $origin, 'host' => $host];
    }
}
