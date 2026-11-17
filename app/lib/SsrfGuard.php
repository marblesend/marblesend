<?php

declare(strict_types=1);

namespace App\Lib;

use InvalidArgumentException;

/**
 * Server-side request forgery guard shared by every outbound fetch (feeds,
 * AI providers, the link scanner, webhooks): URL scheme checks, address
 * resolution, the private/reserved address test and redirect resolution.
 * Callers pin the connection to an address returned by resolvePublicIps()
 * (CURLOPT_RESOLVE) so the address that was validated is the address that is
 * contacted.
 */
final class SsrfGuard
{
    /**
     * Validates a URL against SSRF and unsupported schemes.
     */
    public static function validateUrl(string $url, bool $allowPrivate = false): void
    {
        $parsed = parse_url($url);
        if ($parsed === false || !isset($parsed['scheme'])) {
            throw new InvalidArgumentException("Invalid feed URL: '{$url}'");
        }

        $scheme = strtolower((string) $parsed['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            throw new InvalidArgumentException("Only http and https schemes are allowed for feed URLs (got '{$scheme}')");
        }

        if (!isset($parsed['host'])) {
            throw new InvalidArgumentException("Invalid feed URL: '{$url}' (missing host)");
        }

        $host = (string) $parsed['host'];
        if (!$allowPrivate) {
            self::assertNotPrivateHost($host);
        }
    }

    /**
     * Checks whether a hostname or IP resolves to private, loopback, or reserved IP ranges.
     */
    public static function assertNotPrivateHost(string $host): void
    {
        self::resolvePublicIps($host);
    }

    /**
     * Resolves $host and returns its IPs, throwing if the host is localhost,
     * unresolvable, or resolves to ANY private/reserved address. The caller
     * pins the connection to one of these IPs (CURLOPT_RESOLVE) so the address
     * that was validated is the address that is actually contacted (no DNS
     * rebinding window between check and connect).
     *
     * @return string[]
     */
    public static function resolvePublicIps(string $host): array
    {
        $host = trim($host, '[]');

        if (strtolower($host) === 'localhost') {
            throw new InvalidArgumentException("Host '{$host}' is a loopback address (SSRF guard)");
        }

        $resolvedIps = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : self::lookupAddresses($host);
        self::assertPublicIps($host, $resolvedIps);

        return $resolvedIps;
    }

    /**
     * The A and AAAA records of a host name (no safety judgement; see assertPublicIps()).
     *
     * @return string[]
     */
    public static function lookupAddresses(string $host): array
    {
        $resolvedIps = [];
        $ips = @dns_get_record($host, DNS_A + DNS_AAAA);

        if (is_array($ips) && $ips !== []) {
            foreach ($ips as $record) {
                if (isset($record['ip'])) {
                    $resolvedIps[] = (string) $record['ip'];
                }
                if (isset($record['ipv6'])) {
                    $resolvedIps[] = (string) $record['ipv6'];
                }
            }
        }

        if ($resolvedIps === []) {
            $directIp = gethostbyname($host);
            if ($directIp !== $host) {
                $resolvedIps[] = $directIp;
            }
        }

        return $resolvedIps;
    }

    /**
     * Throws unless there is at least one address and EVERY address is public (one private record among several is
     * enough to reach an internal service, so a mixed answer is refused).
     *
     * @param string[] $ips
     */
    public static function assertPublicIps(string $host, array $ips): void
    {
        if ($ips === []) {
            throw new InvalidArgumentException("Could not resolve host '{$host}'");
        }

        foreach ($ips as $ip) {
            if (self::isPrivateOrReservedIp($ip)) {
                throw new InvalidArgumentException("Host '{$host}' resolves to private/reserved IP '{$ip}' (SSRF guard)");
            }
        }
    }

    public static function isPrivateOrReservedIp(string $ip): bool
    {
        // IPv4-mapped IPv6 (::ffff:a.b.c.d): judge the embedded IPv4 address.
        $packed = @inet_pton($ip);
        if ($packed !== false && strlen($packed) === 16 && str_starts_with($packed, str_repeat("\x00", 10) . "\xff\xff")) {
            $embedded = inet_ntop(substr($packed, 12));

            return $embedded === false || self::isPrivateOrReservedIp($embedded);
        }

        // Other IPv6 forms that carry an IPv4 address, which a NAT64 gateway or a 6to4 relay delivers to: judge the embedded
        // address (NAT64 64:ff9b::/96, 6to4 2002::/16). The local-use NAT64 prefix 64:ff9b:1::/48 and Teredo 2001::/32 are
        // not global addresses and are refused outright.
        if ($packed !== false && strlen($packed) === 16) {
            $embeddedV4 = null;
            if (str_starts_with($packed, "\x00\x64\xff\x9b" . str_repeat("\x00", 8))) {
                $embeddedV4 = substr($packed, 12);
            } elseif (str_starts_with($packed, "\x20\x02")) {
                $embeddedV4 = substr($packed, 2, 4);
            } elseif (str_starts_with($packed, "\x00\x64\xff\x9b\x00\x01") || str_starts_with($packed, "\x20\x01\x00\x00")) {
                return true;
            }
            if ($embeddedV4 !== null) {
                $v4 = inet_ntop($embeddedV4);

                return $v4 === false || self::isPrivateOrReservedIp($v4);
            }
        }

        // FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE returns false if IP is in private/reserved ranges
        $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        if (filter_var($ip, FILTER_VALIDATE_IP, $flags) === false) {
            return true;
        }

        // Additional IPv4 loopback / link-local / broadcast checks
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $long = ip2long($ip);
            if ($long === false) {
                return true;
            }
            // 0.0.0.0/8
            if (($long & 0xFF000000) === 0) {
                return true;
            }
            // 127.0.0.0/8
            if (($long & 0xFF000000) === 0x7F000000) {
                return true;
            }
            // 169.254.0.0/16
            if (($long & 0xFFFF0000) === 0xA9FE0000) {
                return true;
            }
            // 100.64.0.0/10 (carrier-grade NAT), 198.18.0.0/15 (benchmarking), 192.0.0.0/24 (IETF)
            if (($long & 0xFFC00000) === 0x64400000 || ($long & 0xFFFE0000) === 0xC6120000 || ($long & 0xFFFFFF00) === 0xC0000000) {
                return true;
            }
        }

        // IPv6 loopback / unique-local
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $lower = strtolower($ip);
            if ($lower === '::1' || $lower === '::' || str_starts_with($lower, 'fe80:') || str_starts_with($lower, 'fec0:') || str_starts_with($lower, 'fc') || str_starts_with($lower, 'fd')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolves a Location header (absolute, protocol-relative, absolute-path
     * or relative) against the URL that returned it.
     */
    public static function resolveRedirectUrl(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location) === 1) {
            return $location;
        }

        $parts = parse_url($base);
        $origin = strtolower((string) ($parts['scheme'] ?? 'http')) . '://' . (string) ($parts['host'] ?? '')
            . (isset($parts['port']) ? ':' . $parts['port'] : '');

        if (str_starts_with($location, '//')) {
            return strtolower((string) ($parts['scheme'] ?? 'http')) . ':' . $location;
        }

        if (str_starts_with($location, '/')) {
            return $origin . $location;
        }

        $path = (string) ($parts['path'] ?? '/');
        $dir = substr($path, 0, (int) strrpos($path, '/') + 1);

        return $origin . $dir . $location;
    }
}
