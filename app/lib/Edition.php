<?php

declare(strict_types=1);

namespace App\Lib;

use App\Services\LicenseService;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Edition registry: which files are installed (installed()), which edition
 * is effective for gating (current()), and whether one capability is allowed
 * (can()).
 *
 * installed() is about FILES only: 'community' when app/edition.php returns
 * 'community' or the Pro marker controller is missing, otherwise 'pro'.
 * current() adds the licence: 'pro' only when Pro files are installed AND the
 * install is local/demo or holds a signed grant with a paid tier
 * (LicenseService::isProLicensed()). The tier is never read from unverified
 * stored JSON.
 *
 * Feature gating uses can()/current(); installed() is for decisions about
 * files (for example refusing a downgrade). can() fails closed: an unknown
 * capability is false.
 */
final class Edition
{
    public const COMMUNITY = 'community';
    public const PRO = 'pro';

    public const PRO_PRICE_LABEL = '$59';
    public const UPGRADE_URL = 'https://marblesend.com/';
    public const ATTRIBUTION_URL = 'https://marblesend.com/en/powered-by/';

    /** Capabilities available in both editions. */
    public const COMMUNITY_CAPABILITIES = [
        'contacts_core',
        'groups_tags',
        'csv_import_export',
        'gdpr_export',
        'signup_pages',
        'wp_forms_api',
        'code_editor',
        'visual_builder_core',
        'ai_assistant',
        'broadcast_campaigns',
        'open_click_tracking',
        'addon_ses_relay',
        'addon_ai_credits',
        'totp_2fa',
        'in_app_updater',
    ];

    /** Capabilities that need the Pro edition to be effective. */
    public const PRO_CAPABILITIES = [
        'visual_builder_pro_blocks',
        'visual_theme_customizer',
        'focus_studio',
        'media_library',
        'premium_templates',
        'template_duplicate',
        'contact_preview_cycler',
        'negative_targeting',
        'ab_testing',
        'resend_unopened',
        'link_scanner',
        'preference_center',
        'housekeeping',
        'dynamic_segments',
        'drip_autoresponders',
        'automation_rules',
        'schedules_rss_posts',
        'live_telemetry_geoip',
        'deliverability_checker',
        'passkeys',
        'outbound_webhooks',
        'remove_branding',
        'starter_credits_free',
    ];

    /** File (relative to app/) whose presence marks a tree that ships the Pro code. */
    private const PRO_MARKER_FILE = 'controllers/AutomationRuleController.php';

    /**
     * Routes gated by prefix: the path itself and everything below it.
     * Method is irrelevant.
     *
     * @var array<string,string> path prefix => capability
     */
    private const PREFIX_ROUTES = [
        '/api/automation-rules' => 'automation_rules',
        '/api/autoresponders' => 'drip_autoresponders',
        '/api/schedules' => 'schedules_rss_posts',
        '/api/posts' => 'schedules_rss_posts',
        '/api/media' => 'media_library',
        '/api/webhook-endpoints' => 'outbound_webhooks',
        '/api/security/passkeys' => 'passkeys',
    ];

    /**
     * Routes gated by exact shape. ':name' matches exactly one non-empty path
     * segment.
     *
     * @var list<array{0:list<string>,1:string,2:string}> [methods, pattern, capability]
     */
    private const EXACT_ROUTES = [
        [['POST'], '/api/auth/passkey-options', 'passkeys'],
        [['POST'], '/api/auth/passkey-verify', 'passkeys'],
        [['GET'], '/api/deliverability', 'deliverability_checker'],
        [['GET', 'POST'], '/api/contacts/housekeeping', 'housekeeping'],
        [['POST'], '/api/campaigns/check-links', 'link_scanner'],
        [['POST'], '/api/campaigns/:id/ab-winner', 'ab_testing'],
        [['POST'], '/api/campaigns/:id/resend-unopened', 'resend_unopened'],
        [['POST'], '/api/campaigns/:id/cancel-resend', 'resend_unopened'],
        [['POST'], '/api/campaigns/:id/report/create-group', 'dynamic_segments'],
        [['POST'], '/api/templates/:id/duplicate', 'template_duplicate'],
        [['POST'], '/api/settings/branding', 'remove_branding'],
        [['POST'], '/api/addons/:type/claim-starter', 'starter_credits_free'],
    ];

    private static ?string $installedMemo = null;
    private static ?string $currentMemo = null;

    private static ?string $installedOverride = null;
    private static ?string $currentOverride = null;
    private static ?string $appRootOverride = null;

    /**
     * Edition of the installed FILES: 'community' or 'pro'.
     */
    public static function installed(): string
    {
        if (self::$installedOverride !== null) {
            return self::$installedOverride;
        }

        if (self::$installedMemo !== null) {
            return self::$installedMemo;
        }

        return self::$installedMemo = self::detectInstalled();
    }

    /**
     * Effective edition for gating: 'pro' or 'community'.
     */
    public static function current(): string
    {
        if (self::$currentOverride !== null) {
            return self::$currentOverride;
        }

        if (self::$currentMemo !== null) {
            return self::$currentMemo;
        }

        $isPro = self::installed() === self::PRO
            && (LicenseService::isLocalEnv() || DemoMode::enabled() || (new LicenseService())->isProLicensed());

        return self::$currentMemo = $isPro ? self::PRO : self::COMMUNITY;
    }

    public static function can(string $capability): bool
    {
        if (in_array($capability, self::COMMUNITY_CAPABILITIES, true)) {
            return true;
        }

        if (in_array($capability, self::PRO_CAPABILITIES, true)) {
            return self::current() === self::PRO;
        }

        return false;
    }

    public static function isPro(): bool
    {
        return self::current() === self::PRO;
    }

    public static function isCommunity(): bool
    {
        return self::current() === self::COMMUNITY;
    }

    public static function hasProFiles(): bool
    {
        return self::installed() === self::PRO;
    }

    /**
     * Capability a route needs, or null when the route is not gated.
     * $path is the application path as the router sees it (no base path).
     */
    public static function capabilityForRoute(string $method, string $path): ?string
    {
        $method = strtoupper($method);
        if ($method === 'HEAD') {
            // The router serves HEAD through GET routes, so it is gated like GET.
            $method = 'GET';
        }

        $path = (string) parse_url($path, PHP_URL_PATH);
        $path = '/' . trim($path, '/');

        foreach (self::PREFIX_ROUTES as $prefix => $capability) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return $capability;
            }
        }

        $segments = explode('/', $path);
        foreach (self::EXACT_ROUTES as [$methods, $pattern, $capability]) {
            if (in_array($method, $methods, true) && self::matchesPattern($segments, $pattern)) {
                return $capability;
            }
        }

        return null;
    }

    /**
     * Test-only: force the installed and/or effective edition (null = compute
     * normally). Clears the per-request memo. Ignored unless PHPUnit is
     * running, so it can never change behaviour in a real request.
     */
    public static function overrideForTesting(?string $installed, ?string $current): void
    {
        self::$installedMemo = null;
        self::$currentMemo = null;

        if (!self::underPhpUnit()) {
            return;
        }

        self::$installedOverride = $installed;
        self::$currentOverride = $current;
    }

    /**
     * Test-only: read edition.php and the marker file from another directory
     * (null = the real app/ directory). Clears the per-request memo. Ignored
     * unless PHPUnit is running.
     */
    public static function overrideAppRootForTesting(?string $appRoot): void
    {
        self::$installedMemo = null;
        self::$currentMemo = null;

        if (!self::underPhpUnit()) {
            return;
        }

        self::$appRootOverride = $appRoot;
    }

    private static function detectInstalled(): string
    {
        $root = self::$appRootOverride ?? dirname(__DIR__);
        $editionFile = $root . '/edition.php';

        if (is_file($editionFile)) {
            try {
                $declared = (static fn () => require $editionFile)();
            } catch (Throwable) {
                // An unreadable marker never widens access.
                return self::COMMUNITY;
            }

            if ($declared === self::COMMUNITY) {
                return self::COMMUNITY;
            }
        }

        return is_file($root . '/' . self::PRO_MARKER_FILE) ? self::PRO : self::COMMUNITY;
    }

    /**
     * @param list<string> $segments request path split on '/'
     */
    private static function matchesPattern(array $segments, string $pattern): bool
    {
        $patternSegments = explode('/', $pattern);
        if (count($patternSegments) !== count($segments)) {
            return false;
        }

        foreach ($patternSegments as $i => $expected) {
            if ($expected !== '' && $expected[0] === ':') {
                if ($segments[$i] === '') {
                    return false;
                }

                continue;
            }

            if ($segments[$i] !== $expected) {
                return false;
            }
        }

        return true;
    }

    private static function underPhpUnit(): bool
    {
        return class_exists(TestCase::class, false);
    }
}
