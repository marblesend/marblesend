<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Config;
use App\Lib\TrackingSignature;

/**
 * URL manipulation and tracking injection for email HTML.
 * Order is strictly: UTM -> pixel -> click-rewrite.
 */
final class TrackingInjector
{
    /**
     * Injects UTM parameters, open tracking pixel, and click tracking rewrites in strict order.
     *
     * @param array<string,mixed>|null $utmParams
     */
    public static function inject(string $html, int $logId, ?array $utmParams = null, ?string $appUrl = null): string
    {
        $baseAppUrl = self::resolveAppUrl($appUrl);

        if ($utmParams !== null && ($utmParams['enabled'] ?? true)) {
            $html = self::injectUtm($html, $utmParams, $baseAppUrl);
        }

        if ($logId > 0) {
            $html = self::injectPixel($html, $logId, $baseAppUrl);
            $html = self::rewriteLinks($html, $logId, $baseAppUrl);
        }

        return $html;
    }

    /**
     * Mode utmOnly (test-send): appends UTM parameters to links without tracking.
     *
     * @param array<string,mixed> $utmParams
     */
    public static function injectUtm(string $html, array $utmParams, ?string $appUrl = null): string
    {
        if (isset($utmParams['enabled']) && $utmParams['enabled'] === false) {
            return $html;
        }

        $baseAppUrl = self::resolveAppUrl($appUrl);

        $utmFields = self::normalizeUtmParams($utmParams);

        if ($utmFields === []) {
            return $html;
        }

        return (string) preg_replace_callback(
            '/(<a\b[^>]*\bhref\s*=\s*["\'])([^"\']+)(["\'][^>]*>)/i',
            static function (array $matches) use ($utmFields, $baseAppUrl): string {
                $prefix = $matches[1];
                $url = $matches[2];
                $suffix = $matches[3];

                if (!self::isAttributableHttpUrl($url, $baseAppUrl)) {
                    return $matches[0];
                }

                $newUrl = self::appendUtmToUrl($url, $utmFields);

                return $prefix . htmlspecialchars($newUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $suffix;
            },
            $html,
        );
    }

    /**
     * Injects 1x1 transparent open tracking pixel before </body> or at the end.
     */
    public static function injectPixel(string $html, int $logId, ?string $appUrl = null): string
    {
        if ($logId <= 0) {
            return $html;
        }

        $baseAppUrl = self::resolveAppUrl($appUrl);
        $pixelUrl = rtrim($baseAppUrl, '/') . '/track/open.php?log_id=' . $logId;
        $openSig = TrackingSignature::sign($logId);
        if ($openSig !== '') {
            $pixelUrl .= '&sig=' . $openSig;
        }
        $pixelTag = '<img src="' . htmlspecialchars($pixelUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" width="1" height="1" alt="" style="display:none;width:1px;height:1px;max-height:0px;max-width:0px;opacity:0;overflow:hidden;" />';

        if (stripos($html, '</body>') !== false) {
            return (string) preg_replace('/<\/body>/i', $pixelTag . '</body>', $html, 1);
        }

        return $html . $pixelTag;
    }

    /**
     * Rewrites http(s) links in <a> tags to pass through click.php.
     */
    public static function rewriteLinks(string $html, int $logId, ?string $appUrl = null): string
    {
        if ($logId <= 0) {
            return $html;
        }

        $baseAppUrl = self::resolveAppUrl($appUrl);
        $clickBaseUrl = rtrim($baseAppUrl, '/') . '/track/click.php';

        return (string) preg_replace_callback(
            '/(<a\b[^>]*\bhref\s*=\s*["\'])([^"\']+)(["\'][^>]*>)/i',
            static function (array $matches) use ($logId, $clickBaseUrl, $baseAppUrl): string {
                $prefix = $matches[1];
                $url = html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $suffix = $matches[3];

                if (!self::isClickTrackableUrl($url, $baseAppUrl)) {
                    return $matches[0];
                }

                $trackUrl = $clickBaseUrl . '?log_id=' . $logId . '&url=' . rawurlencode($url);
                $clickSig = TrackingSignature::sign($logId, $url);
                if ($clickSig !== '') {
                    $trackUrl .= '&sig=' . $clickSig;
                }

                return $prefix . htmlspecialchars($trackUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $suffix;
            },
            $html,
        );
    }

    /**
     * Appends UTM parameters to a single URL string, respecting existing utm_* parameters and fragments.
     *
     * @param array<string,string> $utmFields
     */
    public static function appendUtmToUrl(string $url, array $utmFields): string
    {
        $decodedUrl = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Extract fragment
        $fragment = '';
        $fragmentPos = strpos($decodedUrl, '#');

        if ($fragmentPos !== false) {
            $fragment = substr($decodedUrl, $fragmentPos);
            $decodedUrl = substr($decodedUrl, 0, $fragmentPos);
        }

        // Extract query string
        $queryPos = strpos($decodedUrl, '?');
        $baseUrl = $decodedUrl;
        $existingParams = [];

        if ($queryPos !== false) {
            $baseUrl = substr($decodedUrl, 0, $queryPos);
            $queryString = substr($decodedUrl, $queryPos + 1);

            if ($queryString !== '') {
                parse_str($queryString, $existingParams);
            }
        }

        // Merge UTM fields only if not already present in the link
        $paramsToAdd = [];

        foreach ($utmFields as $key => $val) {
            if (!isset($existingParams[$key]) && $val !== '') {
                $paramsToAdd[$key] = $val;
            }
        }

        if ($paramsToAdd === []) {
            return $url; // nothing new to add
        }

        $mergedParams = array_merge($existingParams, $paramsToAdd);
        $newQuery = http_build_query($mergedParams, '', '&', PHP_QUERY_RFC3986);

        return $baseUrl . ($newQuery !== '' ? '?' . $newQuery : '') . $fragment;
    }

    /**
     * @param array<string,mixed> $utmParams
     * @return array<string,string>
     */
    private static function normalizeUtmParams(array $utmParams): array
    {
        $fields = [
            'utm_source' => (string) ($utmParams['source'] ?? $utmParams['utm_source'] ?? ''),
            'utm_medium' => (string) ($utmParams['medium'] ?? $utmParams['utm_medium'] ?? ''),
            'utm_campaign' => (string) ($utmParams['campaign'] ?? $utmParams['utm_campaign'] ?? ''),
            'utm_term' => (string) ($utmParams['term'] ?? $utmParams['utm_term'] ?? ''),
            'utm_content' => (string) ($utmParams['content'] ?? $utmParams['utm_content'] ?? ''),
        ];

        return array_filter($fields, static fn (string $v): bool => trim($v) !== '');
    }

    private static function isAttributableHttpUrl(string $rawUrl, string $appUrl): bool
    {
        $url = html_entity_decode(trim($rawUrl), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
            return false;
        }

        // Skip internal tracking or unsubscribe links
        if (self::isInternalSystemUrl($url, $appUrl)) {
            return false;
        }

        return true;
    }

    private static function isClickTrackableUrl(string $rawUrl, string $appUrl): bool
    {
        $url = html_entity_decode(trim($rawUrl), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
            return false;
        }

        // Don't double track or rewrite internal system URLs
        if (self::isInternalSystemUrl($url, $appUrl)) {
            return false;
        }

        return true;
    }

    private static function isInternalSystemUrl(string $url, string $appUrl): bool
    {
        $appHost = (string) parse_url($appUrl, PHP_URL_HOST);
        $urlHost = (string) parse_url($url, PHP_URL_HOST);

        if ($appHost !== '' && strcasecmp($appHost, $urlHost) === 0) {
            $path = (string) parse_url($url, PHP_URL_PATH);

            if (str_contains($path, '/unsubscribe.php')
                || str_contains($path, '/track/open.php')
                || str_contains($path, '/track/click.php')) {
                return true;
            }
        }

        return str_contains($url, '/track/click.php') || str_contains($url, '/track/open.php') || str_contains($url, '/unsubscribe.php');
    }

    private static function resolveAppUrl(?string $appUrl): string
    {
        if ($appUrl !== null && $appUrl !== '') {
            return rtrim($appUrl, '/');
        }

        $configUrl = Config::get('APP_URL');

        if (is_string($configUrl) && $configUrl !== '') {
            return rtrim($configUrl, '/');
        }

        return 'http://localhost:8081';
    }
}
