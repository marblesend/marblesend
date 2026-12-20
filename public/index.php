<?php

declare(strict_types=1);

// Front controller — every UI and /api/* request (installer excluded; see
// public/migrate-web.php) enters here.

if (php_sapi_name() === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (is_string($path) && $path !== '/' && is_file(__DIR__ . $path)) {
        return false;
    }
}

// Security headers (CSP, HSTS, framing, nosniff) + HTTPS upgrade are sent by
// App\Lib\SecurityHeaders from app/bootstrap.php for every entrypoint.

require_once __DIR__ . '/../app/bootstrap.php';

// Stateless fast-path delivery for uploaded media assets.
// Bypasses session handling and database queries completely for maximal email client performance.
$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$routePath = is_string($rawPath) ? \App\Lib\Url::stripBasePath($rawPath) : '';
if (str_starts_with($routePath, '/media/')) {
    $filename = basename($routePath);
    if (preg_match('/^media_[a-f0-9]{24,32}\.(jpg|jpeg|png|webp|gif)$/', $filename, $m)) {
        $filePath = dirname(__DIR__) . '/storage/uploads/media/' . $filename;
        if (is_file($filePath)) {
            $ext = strtolower($m[1]);
            $mimeMap = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp',
                'gif' => 'image/gif',
            ];
            $contentType = $mimeMap[$ext];
            $mtime = filemtime($filePath);
            $size = filesize($filePath);
            $etag = '"' . dechex((int) $mtime) . '-' . dechex((int) $size) . '"';

            header('Content-Type: ' . $contentType);
            header('Content-Length: ' . (string) $size);
            header('Cache-Control: public, max-age=31536000, immutable');
            header('ETag: ' . $etag);
            header('X-Content-Type-Options: nosniff');
            header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");

            if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
                http_response_code(304);
                exit;
            }

            readfile($filePath);
            exit;
        }
    }
    http_response_code(404);
    echo 'Image not found';
    exit;
}

// Not installed yet (no config.php, or a blank DB_HOST): point the visitor at the installer instead of a login page
// that cannot work. The installer is a real file under public/, so it never reaches this front controller.
if (!\App\Lib\InstallState::isConfigured(\App\Lib\Config::all())) {
    $notInstalled = \App\Lib\InstallState::notInstalledResponse(
        (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        \App\Lib\Url::to('/migrate-web.php?setup=1'),
    );
    http_response_code($notInstalled['status']);
    if ($notInstalled['location'] !== null) {
        header('Location: ' . $notInstalled['location']);
    }
    exit;
}

use App\Controllers\AddonController;
use App\Controllers\AiController;
use App\Controllers\ApiKeyController;
use App\Controllers\AuthController;
use App\Controllers\AutomationRuleController;
use App\Controllers\AutoresponderController;
use App\Controllers\CampaignController;
use App\Controllers\ChangelogController;
use App\Controllers\ContactController;
use App\Controllers\DashboardController;
use App\Controllers\DeliverabilityController;
use App\Controllers\DocsController;
use App\Controllers\EncryptionKeyController;
use App\Controllers\FeedbackController;
use App\Controllers\InternalMailController;
use App\Controllers\LicenseController;
use App\Controllers\MediaController;
use App\Controllers\PostController;
use App\Controllers\PublicSubscribeController;
use App\Controllers\ScheduleController;
use App\Controllers\SecuritySettingsController;
use App\Controllers\SettingsController;
use App\Controllers\SignupPageController;
use App\Controllers\SiteHealthController;
use App\Controllers\SmtpProfileController;
use App\Controllers\TemplateController;
use App\Controllers\UpdateController;
use App\Controllers\WebhookController;
use App\Lib\Auth;
use App\Router;

Auth::startSession();

$router = new Router();

// Public auth routes & public subscribe routes
$router->public('GET', '/login', AuthController::class, 'showLogin');
$router->public('POST', '/login', AuthController::class, 'submitLogin');
$router->public('GET', '/login/2fa', AuthController::class, 'showTwoFactor');
$router->public('POST', '/login/2fa', AuthController::class, 'submitTwoFactor');
$router->public('GET', '/login/forgot', AuthController::class, 'showForgot');
$router->public('POST', '/login/forgot', AuthController::class, 'submitForgot');
$router->public('GET', '/login/reset', AuthController::class, 'showReset');
$router->public('POST', '/login/reset', AuthController::class, 'submitReset');
$router->public('POST', '/api/auth/passkey-options', AuthController::class, 'passkeyOptions');
$router->public('POST', '/api/auth/passkey-verify', AuthController::class, 'passkeyVerify');
$router->public('POST', '/api/internal/system-mail', InternalMailController::class, 'send');
$router->session('POST', '/logout', AuthController::class, 'logout');
$router->public('GET', '/', AuthController::class, 'redirectRoot');
$router->public('GET', '/docs', DocsController::class, 'index');
$router->public('GET', '/s/:slug', PublicSubscribeController::class, 'handle');
$router->public('POST', '/s/:slug', PublicSubscribeController::class, 'handle');
$router->public('GET', '/subscribe', PublicSubscribeController::class, 'handle');
$router->public('POST', '/subscribe', PublicSubscribeController::class, 'handle');

// Admin UI routes
$router->session('GET', '/dashboard', DashboardController::class, 'index');
$router->session('GET', '/campaigns', DashboardController::class, 'campaigns');
$router->session('GET', '/campaigns/history', DashboardController::class, 'campaignsHistory');
$router->session('GET', '/campaigns/report', DashboardController::class, 'campaignReport');
$router->session('GET', '/campaigns/:id/report', DashboardController::class, 'campaignReport');
$router->session('GET', '/contacts', DashboardController::class, 'contacts');
$router->session('GET', '/contacts/list', DashboardController::class, 'contactsList');
$router->session('GET', '/templates', DashboardController::class, 'templates');
$router->session('GET', '/schedules', DashboardController::class, 'schedules');
$router->session('GET', '/schedules/list', DashboardController::class, 'schedulesList');
$router->session('GET', '/settings', DashboardController::class, 'settings');
$router->session('GET', '/settings/encryption-key', EncryptionKeyController::class, 'show');
$router->session('GET', '/settings/encryption-key/download', EncryptionKeyController::class, 'download');
$router->session('POST', '/settings/encryption-key', EncryptionKeyController::class, 'confirm');
$router->session('GET', '/feedback', DashboardController::class, 'feedback');

// Updater (reachable only under the maintenance switch: see app/bootstrap.php)
$router->session('GET', '/update', UpdateController::class, 'index');
$router->session('GET', '/api/update/status', UpdateController::class, 'status');
$router->session('POST', '/api/update/confirm', UpdateController::class, 'confirm');
$router->session('POST', '/api/update/prepare', UpdateController::class, 'prepare');
$router->session('POST', '/api/update/apply', UpdateController::class, 'apply');
$router->session('POST', '/api/update/cancel', UpdateController::class, 'cancel');
$router->public('POST', '/api/update/finalize', UpdateController::class, 'finalize');
$router->public('GET', '/api/update/progress', UpdateController::class, 'progress');
$router->public('GET', '/api/update/health', UpdateController::class, 'health');
$router->public('GET', '/api/public/community-proof/:id', LicenseController::class, 'communityProof');

// Changelog (buyer-facing, detailed release notes)
$router->session('GET', '/changelog', ChangelogController::class, 'index');
$router->session('GET', '/api/changelog', ChangelogController::class, 'list');
$router->session('POST', '/api/changelog/refresh', ChangelogController::class, 'refresh');
$router->session('POST', '/api/changelog/seen', ChangelogController::class, 'seen');
$router->session('POST', '/api/changelog/whats-new/ack', ChangelogController::class, 'acknowledgeWhatsNew');
$router->session('GET', '/api/changelog/preferences', ChangelogController::class, 'preferences');
$router->session('POST', '/api/changelog/preferences', ChangelogController::class, 'savePreferences');

// API routes: Verify Key (Headless / WordPress Plugin)
$router->apiKey('GET', '/api/verify-key', ApiKeyController::class, 'verify');
$router->session('GET', '/api/api-keys', ApiKeyController::class, 'list');
$router->session('POST', '/api/api-keys', ApiKeyController::class, 'create');
$router->session('DELETE', '/api/api-keys/:id', ApiKeyController::class, 'delete');

// API routes: Outbound Webhooks
$router->session('GET', '/api/webhook-endpoints', WebhookController::class, 'list');
$router->session('POST', '/api/webhook-endpoints', WebhookController::class, 'create');
$router->session('GET', '/api/webhook-endpoints/:id', WebhookController::class, 'get');
$router->session('PUT', '/api/webhook-endpoints/:id', WebhookController::class, 'update');
$router->session('DELETE', '/api/webhook-endpoints/:id', WebhookController::class, 'delete');
$router->session('POST', '/api/webhook-endpoints/:id/test', WebhookController::class, 'test');
$router->session('GET', '/api/webhook-endpoints/:id/deliveries', WebhookController::class, 'deliveries');

// API routes: Dashboard
$router->session('GET', '/api/dashboard/stats', DashboardController::class, 'stats');
$router->session('GET', '/api/feedback', FeedbackController::class, 'list');
$router->session('POST', '/api/feedback', FeedbackController::class, 'create');
$router->session('GET', '/api/feedback/attachment', FeedbackController::class, 'attachment');
$router->session('GET', '/api/feedback/attachment/:filename', FeedbackController::class, 'attachment');

// API routes: SMTP Profiles
$router->session('GET', '/api/smtp-profiles', SmtpProfileController::class, 'list');
$router->session('POST', '/api/smtp-profiles', SmtpProfileController::class, 'create');
$router->session('PUT', '/api/smtp-profiles/:id', SmtpProfileController::class, 'update');
$router->session('DELETE', '/api/smtp-profiles/:id', SmtpProfileController::class, 'delete');
$router->session('POST', '/api/smtp-profiles/:id/test', SmtpProfileController::class, 'testSend');

// API routes: Add-ons (Metered: Amazon SES Relay & AI Credits)
$router->session('GET', '/api/addons/pricing', AddonController::class, 'pricing');
$router->session('GET', '/api/addons/smtp/identity', AddonController::class, 'getSenderIdentity');
$router->session('PUT', '/api/addons/smtp/identity', AddonController::class, 'saveSenderIdentity');
$router->session('GET', '/api/addons/smtp/identities', AddonController::class, 'getIdentities');
$router->session('POST', '/api/addons/smtp/identities', AddonController::class, 'createIdentity');
$router->session('POST', '/api/addons/smtp/identities/:domain/verify', AddonController::class, 'verifyIdentity');
$router->session('DELETE', '/api/addons/smtp/identities/:domain', AddonController::class, 'deleteIdentity');
$router->session('POST', '/api/addons/:type/checkout', AddonController::class, 'checkout');
$router->session('POST', '/api/addons/:type/claim-starter', AddonController::class, 'claimStarter');
$router->session('GET', '/api/addons/:type/checkout/:session_id', AddonController::class, 'pollCheckout');
$router->session('GET', '/api/addons/:type/balance', AddonController::class, 'balance');
$router->session('GET', '/api/addons/:type/ledger', AddonController::class, 'ledger');

// API routes: Contacts (Dual auth: Session OR Bearer API Key with contacts:write)
// API routes: Contact groups
$router->api('GET', '/api/groups', ContactController::class, 'groupsList', 'contacts:write');
$router->api('POST', '/api/groups', ContactController::class, 'groupCreate', 'contacts:write');
$router->api('PUT', '/api/groups/:id', ContactController::class, 'groupUpdate', 'contacts:write');
$router->api('DELETE', '/api/groups/:id', ContactController::class, 'groupDelete', 'contacts:write');
$router->api('GET', '/api/contacts/tags', ContactController::class, 'tags', 'contacts:write');
$router->api('GET', '/api/contacts/housekeeping', ContactController::class, 'housekeepingPreview', 'contacts:write');
$router->api('POST', '/api/contacts/housekeeping', ContactController::class, 'housekeepingExecute', 'contacts:write');
$router->api('GET', '/api/contacts', ContactController::class, 'list', 'contacts:write');
$router->api('GET', '/api/contacts/:id/export', ContactController::class, 'exportGdpr', 'contacts:write');
$router->api('GET', '/api/contacts/:id', ContactController::class, 'show', 'contacts:write');
$router->api('POST', '/api/contacts', ContactController::class, 'upsert', 'contacts:write');
$router->api('POST', '/api/contacts/import', ContactController::class, 'import', 'contacts:write');
$router->api('POST', '/api/contacts/bulk', ContactController::class, 'bulk', 'contacts:write');
$router->api('PUT', '/api/contacts/:id', ContactController::class, 'update', 'contacts:write');
$router->api('DELETE', '/api/contacts/:id', ContactController::class, 'delete', 'contacts:write');
$router->api('POST', '/api/contacts/:id/unsuppress', ContactController::class, 'unsuppress', 'contacts:write');
$router->api('POST', '/api/contacts/:id/resend-confirmation', ContactController::class, 'resendConfirmation', 'contacts:write');

// API routes: Signup Pages
$router->session('GET', '/api/signup-pages', SignupPageController::class, 'list');
$router->session('POST', '/api/signup-pages', SignupPageController::class, 'create');
$router->session('GET', '/api/signup-pages/:id', SignupPageController::class, 'get');
$router->session('PUT', '/api/signup-pages/:id', SignupPageController::class, 'update');
$router->session('POST', '/api/signup-pages/:id', SignupPageController::class, 'update');
$router->session('DELETE', '/api/signup-pages/:id', SignupPageController::class, 'delete');
$router->session('POST', '/api/signup-pages/:id/toggle-opt-in', SignupPageController::class, 'toggleOptIn');
$router->session('POST', '/api/signup-pages/:id/toggle-status', SignupPageController::class, 'toggleStatus');

// API routes: Autoresponders
$router->session('GET', '/api/autoresponders', AutoresponderController::class, 'list');
$router->session('GET', '/api/autoresponders/options', AutoresponderController::class, 'options');
$router->session('POST', '/api/autoresponders', AutoresponderController::class, 'create');
$router->session('GET', '/api/autoresponders/:id', AutoresponderController::class, 'get');
$router->session('GET', '/api/autoresponders/:id/enrollments', AutoresponderController::class, 'enrollments');
$router->session('POST', '/api/autoresponders/enrollments/:id/status', AutoresponderController::class, 'updateEnrollmentStatus');
$router->session('PUT', '/api/autoresponders/:id', AutoresponderController::class, 'update');
$router->session('POST', '/api/autoresponders/:id', AutoresponderController::class, 'update');
$router->session('POST', '/api/autoresponders/:id/toggle', AutoresponderController::class, 'toggle');
$router->session('DELETE', '/api/autoresponders/:id', AutoresponderController::class, 'delete');

// API routes: Automation Rules (Declarative Rules Engine)
$router->session('GET', '/api/automation-rules', AutomationRuleController::class, 'list');
$router->session('POST', '/api/automation-rules', AutomationRuleController::class, 'create');
$router->session('GET', '/api/automation-rules/logs', AutomationRuleController::class, 'logs');
$router->session('POST', '/api/automation-rules/simulate', AutomationRuleController::class, 'simulate');
$router->session('GET', '/api/automation-rules/:id', AutomationRuleController::class, 'get');
$router->session('GET', '/api/automation-rules/:id/logs', AutomationRuleController::class, 'logs');
$router->session('PUT', '/api/automation-rules/:id', AutomationRuleController::class, 'update');
$router->session('POST', '/api/automation-rules/:id', AutomationRuleController::class, 'update');
$router->session('POST', '/api/automation-rules/:id/toggle', AutomationRuleController::class, 'toggle');
$router->session('DELETE', '/api/automation-rules/:id', AutomationRuleController::class, 'delete');

// API routes: Templates
$router->api('GET', '/api/templates', TemplateController::class, 'list');
$router->api('POST', '/api/templates', TemplateController::class, 'create');
$router->api('GET', '/api/templates/blueprint', TemplateController::class, 'blueprint');
$router->api('POST', '/api/templates/compile-visual', TemplateController::class, 'compileVisual');
$router->api('GET', '/api/templates/:id', TemplateController::class, 'get');
$router->api('POST', '/api/templates/:id/duplicate', TemplateController::class, 'duplicate', 'campaigns:send');
$router->api('PUT', '/api/templates/:id', TemplateController::class, 'update');
$router->api('DELETE', '/api/templates/:id', TemplateController::class, 'delete');
$router->api('POST', '/api/templates/preview', TemplateController::class, 'preview');

// Media Library & Assets
$router->api('GET', '/api/media', MediaController::class, 'list', 'campaigns:send');
$router->api('POST', '/api/media/upload', MediaController::class, 'upload', 'campaigns:send');
$router->api('POST', '/api/media/update-alt', MediaController::class, 'updateAlt', 'campaigns:send');
$router->api('GET', '/api/media/:id/usage', MediaController::class, 'usage', 'campaigns:send');
$router->api('DELETE', '/api/media/:id', MediaController::class, 'delete', 'campaigns:send');
$router->api('POST', '/api/media/:id/delete', MediaController::class, 'delete', 'campaigns:send');

// News Posts (session only, no headless API access)
$router->session('GET', '/api/posts', PostController::class, 'list');
$router->session('POST', '/api/posts', PostController::class, 'create');
$router->session('POST', '/api/posts/preview', PostController::class, 'preview');
$router->session('GET', '/api/posts/:id', PostController::class, 'get');
$router->session('PUT', '/api/posts/:id', PostController::class, 'update');
$router->session('DELETE', '/api/posts/:id', PostController::class, 'delete');

// AI Copywriting (session only, no headless API access)
$router->session('GET', '/api/ai-providers', AiController::class, 'list');
$router->session('POST', '/api/ai-providers', AiController::class, 'create');
$router->session('PUT', '/api/ai-providers/:id', AiController::class, 'update');
$router->session('DELETE', '/api/ai-providers/:id', AiController::class, 'delete');
$router->session('POST', '/api/ai-providers/:id/test', AiController::class, 'test');
$router->session('POST', '/api/ai/generate', AiController::class, 'generate');

// API routes: Campaigns (Dual auth: Session OR Bearer API Key with campaigns:send)
$router->api('GET', '/api/campaigns', CampaignController::class, 'list', 'campaigns:send');
$router->api('POST', '/api/campaigns', CampaignController::class, 'createDraft', 'campaigns:send');
$router->api('POST', '/api/campaigns/:id/send', CampaignController::class, 'send', 'campaigns:send');
$router->api('GET', '/api/campaigns/:id/progress', CampaignController::class, 'progress', 'campaigns:send');
$router->api('GET', '/api/campaigns/:id/report', CampaignController::class, 'report', 'campaigns:send');
$router->api('GET', '/api/campaigns/:id/report/export', CampaignController::class, 'exportReport', 'campaigns:send');
$router->api('POST', '/api/campaigns/:id/report/create-group', CampaignController::class, 'createGroupFromReport', 'campaigns:send');
$router->api('POST', '/api/campaigns/:id/resend', CampaignController::class, 'resend', 'campaigns:send');
$router->api('POST', '/api/campaigns/:id/resend-unopened', CampaignController::class, 'resendUnopened', 'campaigns:send');
$router->api('POST', '/api/campaigns/:id/cancel-resend', CampaignController::class, 'cancelAutoResend', 'campaigns:send');
$router->api('POST', '/api/campaigns/:id/ab-winner', CampaignController::class, 'selectAbWinner', 'campaigns:send');
$router->api('POST', '/api/campaigns/preflight', CampaignController::class, 'preflight', 'campaigns:send');
$router->api('POST', '/api/campaigns/check-links', CampaignController::class, 'checkLinks', 'campaigns:send');
$router->api('POST', '/api/campaigns/test-send', CampaignController::class, 'testSend', 'campaigns:send');

// Deliverability Checker — admin diagnostic only, session-only.
$router->session('GET', '/api/deliverability', DeliverabilityController::class, 'check');

// API routes: Schedules (Dual auth: Session OR Bearer API Key with schedules:manage)
$router->api('GET', '/api/schedules', ScheduleController::class, 'list', 'schedules:manage');
$router->api('POST', '/api/schedules', ScheduleController::class, 'create', 'schedules:manage');
$router->api('GET', '/api/schedules/calendar', ScheduleController::class, 'calendar', 'schedules:manage');
$router->api('POST', '/api/schedules/test-feed', ScheduleController::class, 'testFeed', 'schedules:manage');
$router->api('GET', '/api/schedules/:id/occurrences', ScheduleController::class, 'occurrences', 'schedules:manage');
$router->api('PUT', '/api/schedules/:id', ScheduleController::class, 'update', 'schedules:manage');
$router->api('DELETE', '/api/schedules/:id', ScheduleController::class, 'delete', 'schedules:manage');
$router->api('POST', '/api/schedules/:id/run-now', ScheduleController::class, 'runNow', 'schedules:manage');
$router->api('POST', '/api/schedules/:id/test-digest', ScheduleController::class, 'sendTestDigest', 'schedules:manage');

// API routes: License
$router->session('POST', '/api/license/activate', LicenseController::class, 'activate');
$router->session('GET', '/api/license/status', LicenseController::class, 'status');
$router->session('POST', '/api/license/recheck', LicenseController::class, 'recheck');
$router->session('POST', '/api/license/register-community', LicenseController::class, 'registerCommunity');
$router->session('GET', '/api/license/check-update', LicenseController::class, 'checkForUpdates');
$router->session('GET', '/api/license/refund-status', LicenseController::class, 'refundStatus');
$router->session('POST', '/api/license/refund', LicenseController::class, 'requestRefund');
$router->session('GET', '/api/license/renewal/pricing', LicenseController::class, 'renewalPricing');
$router->session('POST', '/api/license/renewal/checkout', LicenseController::class, 'startRenewal');
$router->session('GET', '/api/license/renewal/checkout/:ref', LicenseController::class, 'pollRenewal');

// API routes: Settings
$router->session('GET', '/api/settings/system', SettingsController::class, 'system');
$router->session('GET', '/api/settings/site-health', SiteHealthController::class, 'get');
$router->session('POST', '/api/settings/site-health/:id', SiteHealthController::class, 'runSlow');
$router->session('POST', '/api/settings/theme', SettingsController::class, 'updateTheme');
$router->session('POST', '/api/settings/default-utm', SettingsController::class, 'saveDefaultUtm');
$router->session('POST', '/api/settings/branding', SettingsController::class, 'updateBranding');
$router->session('POST', '/api/settings/default-ai-model', SettingsController::class, 'saveDefaultAiModel');
$router->session('POST', '/api/settings/language', SettingsController::class, 'updateLanguage');
$router->session('POST', '/api/settings/timezone', SettingsController::class, 'updateTimezone');
$router->session('POST', '/api/settings/change-password', SettingsController::class, 'changePassword');
$router->session('GET', '/api/settings/2fa', SecuritySettingsController::class, 'twoFactorStatus');
$router->session('POST', '/api/settings/2fa/setup', SecuritySettingsController::class, 'twoFactorSetup');
$router->session('POST', '/api/settings/2fa/enable', SecuritySettingsController::class, 'twoFactorEnable');
$router->session('POST', '/api/settings/2fa/disable', SecuritySettingsController::class, 'twoFactorDisable');
$router->session('POST', '/api/settings/2fa/recovery', SecuritySettingsController::class, 'twoFactorRecovery');
$router->session('GET', '/api/settings/turnstile', SecuritySettingsController::class, 'turnstileGet');
$router->session('POST', '/api/settings/turnstile', SecuritySettingsController::class, 'turnstileSave');
$router->session('GET', '/api/security/passkeys', SecuritySettingsController::class, 'passkeysList');
$router->session('POST', '/api/security/passkeys/register-options', SecuritySettingsController::class, 'passkeyRegisterOptions');
$router->session('POST', '/api/security/passkeys/register-verify', SecuritySettingsController::class, 'passkeyRegisterVerify');
$router->session('DELETE', '/api/security/passkeys/:id', SecuritySettingsController::class, 'passkeyDelete');

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'] ?? '/');
