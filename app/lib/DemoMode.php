<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Optional "demo" operating mode for an installation that is shown to prospective users: one shared login, no
 * outbound email, no vendor calls, and a fixed list of actions that stay available. Everything here is inert
 * unless app/config/config.php sets DEMO_MODE to exactly true; an installation without the key behaves as before.
 *
 * Config keys (all optional besides DEMO_MODE):
 *   DEMO_MODE            bool    turns the mode on
 *   DEMO_RESET_ENABLED   bool    lets the worker wipe and re-seed the data on a schedule (see DemoResetService)
 *   DEMO_RESET_HOURS     int     hours between resets (default 3, 1 to 48)
 *   DEMO_ADMIN_EMAIL     string  login shown on the sign-in page and re-applied on every reset
 *   DEMO_PUBLIC_PASSWORD string  password that goes with it; public by design, never reuse it elsewhere
 *   DEMO_IMPORT_MAX      int     most rows one contact import may carry (default 50)
 *   DEMO_UPDATES_UNTIL   int     unix time until which the in-app update screens stay reachable
 *
 * Route policy: a route is identified by "METHOD pattern", exactly as registered in public/index.php. Everything under
 * /api/ is refused unless it appears in ALLOWED_API, so a route added later is closed until someone decides about it.
 * BLOCKED_API repeats the refused ones on purpose: a test requires every registered /api/ route to be listed in one of
 * the two lists, which turns "forgot to decide" into a failing test rather than an open door.
 */
final class DemoMode
{
    public const DEFAULT_RESET_HOURS = 3;
    public const DEFAULT_IMPORT_MAX = 50;

    /** Error code of the refusal answer; the front end keys its notice on it. */
    public const ERROR_CODE = 'DEMO_MODE';

    /** Page routes that are closed in demo mode (everything else outside /api/ is open). */
    public const BLOCKED_PAGES = [
        'GET /changelog',
        'GET /feedback',
        // The shared demo account has one published password: nobody may reset it.
        'GET /login/forgot',
        'POST /login/forgot',
        'GET /login/reset',
        'POST /login/reset',
    ];

    /**
     * Routes that stay closed unless the update window is open. The license-gated update check is one of them: the
     * installation keeps its own license, and while the window is open the Update screen can learn about a new
     * version the same way any installation does (Settings > License > Check for Updates).
     */
    private const UPDATE_ROUTES = [
        'GET /api/license/check-update',
        'GET /update',
        'GET /api/update/status',
        'POST /api/update/confirm',
        'POST /api/update/prepare',
        'POST /api/update/apply',
        'POST /api/update/cancel',
        'POST /api/update/finalize',
        'GET /api/update/progress',
        'GET /api/update/health',
    ];

    /** @var list<string> */
    public const ALLOWED_API = [
        // Dashboard and read-only settings the screens load on open.
        'GET /api/dashboard/stats',
        'GET /api/settings/system',
        'GET /api/license/status',
        'GET /api/smtp-profiles',
        'GET /api/ai-providers',
        'GET /api/api-keys',
        'GET /api/webhook-endpoints',
        'GET /api/settings/2fa',
        'GET /api/settings/turnstile',
        'GET /api/changelog/preferences',
        'POST /api/changelog/seen',
        'POST /api/changelog/whats-new/ack',
        'GET /api/security/passkeys',
        // Display preferences (shared, restored by the next reset).
        'POST /api/settings/theme',
        'POST /api/settings/default-utm',
        'POST /api/settings/language',
        'POST /api/settings/timezone',
        // Contacts and groups.
        'GET /api/groups',
        'POST /api/groups',
        'PUT /api/groups/:id',
        'DELETE /api/groups/:id',
        'GET /api/contacts/tags',
        'GET /api/contacts/housekeeping',
        'POST /api/contacts/housekeeping',
        'GET /api/contacts',
        'GET /api/contacts/:id/export',
        'GET /api/contacts/:id',
        'POST /api/contacts',
        'POST /api/contacts/import',
        'POST /api/contacts/bulk',
        'PUT /api/contacts/:id',
        'DELETE /api/contacts/:id',
        'POST /api/contacts/:id/unsuppress',
        'POST /api/contacts/:id/resend-confirmation',
        // Templates.
        'GET /api/templates',
        'POST /api/templates',
        'GET /api/templates/blueprint',
        'POST /api/templates/compile-visual',
        'GET /api/templates/:id',
        'POST /api/templates/:id/duplicate',
        'PUT /api/templates/:id',
        'DELETE /api/templates/:id',
        'POST /api/templates/preview',
        // Media Library & Assets.
        'GET /api/media',
        'POST /api/media/upload',
        'POST /api/media/update-alt',
        'GET /api/media/:id/usage',
        'DELETE /api/media/:id',
        'POST /api/media/:id/delete',
        // Campaigns.
        'GET /api/campaigns',
        'POST /api/campaigns',
        'POST /api/campaigns/:id/send',
        'GET /api/campaigns/:id/progress',
        'GET /api/campaigns/:id/report',
        'GET /api/campaigns/:id/report/export',
        'POST /api/campaigns/:id/report/create-group',
        'POST /api/campaigns/:id/resend',
        'POST /api/campaigns/:id/resend-unopened',
        'POST /api/campaigns/:id/cancel-resend',
        'POST /api/campaigns/:id/ab-winner',
        'POST /api/campaigns/preflight',
        'POST /api/campaigns/check-links',
        'POST /api/campaigns/test-send',
        // Schedules.
        'GET /api/schedules',
        'POST /api/schedules',
        'GET /api/schedules/calendar',
        'GET /api/schedules/:id/occurrences',
        'PUT /api/schedules/:id',
        'DELETE /api/schedules/:id',
        'POST /api/schedules/:id/run-now',
        'POST /api/schedules/:id/test-digest',
        // Autoresponders.
        'GET /api/autoresponders',
        'GET /api/autoresponders/options',
        'POST /api/autoresponders',
        'GET /api/autoresponders/:id',
        'GET /api/autoresponders/:id/enrollments',
        'POST /api/autoresponders/enrollments/:id/status',
        'PUT /api/autoresponders/:id',
        'POST /api/autoresponders/:id',
        'POST /api/autoresponders/:id/toggle',
        'DELETE /api/autoresponders/:id',
        // Automation rules (Declarative Rules Engine).
        'GET /api/automation-rules',
        'POST /api/automation-rules',
        'GET /api/automation-rules/logs',
        'POST /api/automation-rules/simulate',
        'GET /api/automation-rules/:id',
        'GET /api/automation-rules/:id/logs',
        'PUT /api/automation-rules/:id',
        'POST /api/automation-rules/:id',
        'POST /api/automation-rules/:id/toggle',
        'DELETE /api/automation-rules/:id',
        // News posts.
        'GET /api/posts',
        'POST /api/posts',
        'POST /api/posts/preview',
        'GET /api/posts/:id',
        'PUT /api/posts/:id',
        'DELETE /api/posts/:id',
        // Sign-up pages (kept unpublished; see SignupPageService).
        'GET /api/signup-pages',
        'POST /api/signup-pages',
        'GET /api/signup-pages/:id',
        'PUT /api/signup-pages/:id',
        'POST /api/signup-pages/:id',
        'DELETE /api/signup-pages/:id',
        'POST /api/signup-pages/:id/toggle-opt-in',
    ];

    /** @var list<string> */
    public const BLOCKED_API = [
        'GET /api/verify-key',
        // Account and security: one shared login, so nobody may lock the others out.
        'POST /api/settings/branding',
        'POST /api/settings/change-password',
        'POST /api/settings/2fa/setup',
        'POST /api/settings/2fa/enable',
        'POST /api/settings/2fa/disable',
        'POST /api/settings/2fa/recovery',
        'POST /api/settings/turnstile',
        'POST /api/auth/passkey-options',
        'POST /api/auth/passkey-verify',
        'POST /api/internal/system-mail',
        'POST /api/security/passkeys/register-options',
        'POST /api/security/passkeys/register-verify',
        'DELETE /api/security/passkeys/:id',
        // Credentials, outbound connections and anything that could send mail or spend credit.
        'POST /api/smtp-profiles',
        'PUT /api/smtp-profiles/:id',
        'DELETE /api/smtp-profiles/:id',
        'POST /api/smtp-profiles/:id/test',
        'POST /api/api-keys',
        'DELETE /api/api-keys/:id',
        'GET /api/webhook-endpoints/:id',
        'POST /api/webhook-endpoints',
        'PUT /api/webhook-endpoints/:id',
        'DELETE /api/webhook-endpoints/:id',
        'POST /api/webhook-endpoints/:id/test',
        'GET /api/webhook-endpoints/:id/deliveries',
        'POST /api/ai-providers',
        'PUT /api/ai-providers/:id',
        'DELETE /api/ai-providers/:id',
        'POST /api/ai-providers/:id/test',
        'POST /api/ai/generate',
        'POST /api/settings/default-ai-model',
        'POST /api/schedules/test-feed',
        // Vendor services and licensing.
        'GET /api/addons/pricing',
        'GET /api/addons/smtp/identity',
        'PUT /api/addons/smtp/identity',
        'GET /api/addons/smtp/identities',
        'POST /api/addons/smtp/identities',
        'POST /api/addons/smtp/identities/:domain/verify',
        'DELETE /api/addons/smtp/identities/:domain',
        'POST /api/addons/:type/checkout',
        'POST /api/addons/:type/claim-starter',
        'GET /api/addons/:type/checkout/:session_id',
        'GET /api/addons/:type/balance',
        'GET /api/addons/:type/ledger',
        'POST /api/license/activate',
        'POST /api/license/recheck',
        'POST /api/license/register-community',
        'GET /api/public/community-proof/:id',
        'GET /api/license/refund-status',
        'POST /api/license/refund',
        'GET /api/license/renewal/pricing',
        'POST /api/license/renewal/checkout',
        'GET /api/license/renewal/checkout/:ref',
        // Other.
        'GET /api/changelog',
        'POST /api/changelog/refresh',
        'POST /api/changelog/preferences',
        'GET /api/feedback',
        'POST /api/feedback',
        'GET /api/feedback/attachment',
        'GET /api/feedback/attachment/:filename',
        'GET /api/deliverability',
        'GET /api/settings/site-health',
        'POST /api/settings/site-health/:id',
        'POST /api/signup-pages/:id/toggle-status',
    ];

    public static function enabled(): bool
    {
        return Config::get('DEMO_MODE', false) === true;
    }

    public static function resetEnabled(): bool
    {
        return self::enabled() && Config::get('DEMO_RESET_ENABLED', false) === true;
    }

    public static function resetHours(): int
    {
        $hours = Config::get('DEMO_RESET_HOURS', self::DEFAULT_RESET_HOURS);

        return is_int($hours) ? max(1, min(48, $hours)) : self::DEFAULT_RESET_HOURS;
    }

    public static function adminEmail(): string
    {
        return trim((string) Config::get('DEMO_ADMIN_EMAIL', ''));
    }

    public static function publicPassword(): string
    {
        return (string) Config::get('DEMO_PUBLIC_PASSWORD', '');
    }

    public static function importMax(): int
    {
        $max = Config::get('DEMO_IMPORT_MAX', self::DEFAULT_IMPORT_MAX);

        return is_int($max) && $max > 0 ? $max : self::DEFAULT_IMPORT_MAX;
    }

    public static function updatesOpen(?int $now = null): bool
    {
        $until = Config::get('DEMO_UPDATES_UNTIL', 0);

        return is_int($until) && $until > ($now ?? time());
    }

    /**
     * Decides for the route the router has just matched. $pattern is the registered pattern (":id" style), not the
     * request path, so the answer cannot be steered by what a visitor puts in the URL.
     */
    public static function allowsRoute(string $method, string $pattern, ?int $now = null): bool
    {
        if (!self::enabled()) {
            return true;
        }

        $key = self::routeKey($method, $pattern);

        if (in_array($key, self::UPDATE_ROUTES, true)) {
            return self::updatesOpen($now);
        }

        if (str_starts_with($pattern, '/api/')) {
            return in_array($key, self::ALLOWED_API, true);
        }

        return !in_array($key, self::BLOCKED_PAGES, true);
    }

    public static function routeKey(string $method, string $pattern): string
    {
        $method = strtoupper($method);

        return ($method === 'HEAD' ? 'GET' : $method) . ' ' . $pattern;
    }

    /**
     * Everything a route may be classified as; used by the test that keeps the lists complete.
     *
     * @return list<string>
     */
    public static function classifiedRoutes(): array
    {
        return [...self::ALLOWED_API, ...self::BLOCKED_API, ...self::UPDATE_ROUTES, ...self::BLOCKED_PAGES];
    }
}
