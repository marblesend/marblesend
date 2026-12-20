<?php

declare(strict_types=1);

// Public hosted signup page
// Handles GET /subscribe.php?p=<slug> and POST submissions.

require_once __DIR__ . '/../app/bootstrap.php';

use App\Lib\ClientIp;
use App\Lib\Edition;
use App\Lib\I18n;
use App\Lib\SecurityHeaders;
use App\Lib\Url;
use App\Services\SesCompliancePolicy;
use App\Services\SignupPageService;
use App\Services\TransactionalEmailTheme;
use App\Services\TurnstileService;

$service = new SignupPageService();
$turnstileOn = TurnstileService::isEnabled();
// While the SES relay is in use, public sign-up needs working bot protection (SES commitment 3):
// without configured Turnstile keys the form is withheld rather than left open, and a Turnstile
// outage fails closed instead of accepting unverified submissions.
$sesEnforced = SesCompliancePolicy::isEnforced();
$signupBlocked = $sesEnforced && !$turnstileOn;
if ($turnstileOn) {
    header('Content-Security-Policy: ' . SecurityHeaders::cspWithTurnstile()); // widget script + iframe only on this page
}

$slug = trim((string) ($_GET['p'] ?? $_GET['slug'] ?? ''));
if ($slug === '' && isset($_SERVER['REQUEST_URI'])) {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_string($path) && preg_match('#^/s/([a-z0-9-]+)$#i', $path, $matches)) {
        $slug = $matches[1];
    }
}

if ($slug === '') {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Page Not Found</title></head><body style="font-family:sans-serif;text-align:center;padding:4rem;"><h1>404 — Page Not Found</h1></body></html>';
    exit;
}

$page = $service->getBySlug($slug);
if (!$page || $page['status'] !== 'active') {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Page Not Found</title></head><body style="font-family:sans-serif;text-align:center;padding:4rem;"><h1>404 — Page Not Available</h1><p>This signup page is inactive or does not exist.</p></body></html>';
    exit;
}

$submitted = false;
$error = null;
// The confirmation text must match what recordSubmission() will actually do.
$doubleOptIn = (bool) $page['double_opt_in'] || $sesEnforced;
if ($signupBlocked && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $error = __('public_signup.unavailable');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Honeypot check for bots
    $honeypot = trim((string) ($_POST['website_url_hp'] ?? ''));
    if ($honeypot !== '') {
        // Silently act like it succeeded to fool bots
        $submitted = true;
    } else {
        $clientIp = ClientIp::get() ?: 'unknown';
        if ($signupBlocked) {
            http_response_code(503);
            $error = __('public_signup.unavailable');
        } elseif (!SignupPageService::allowSubmission($clientIp)) {
            http_response_code(429);
            $error = __('public_signup.rate_limited');
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $name = isset($_POST['name']) ? trim((string) $_POST['name']) : null;
        $consent = !empty($page['consent_text']) ? !empty($_POST['consent']) : true;

        if ($error === null && $turnstileOn) {
            $challenge = TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), $clientIp, $sesEnforced);
            if (!$challenge['ok']) {
                http_response_code(400);
                $error = __('public_signup.challenge_failed');
            }
        }

        if ($error !== null) {
            // Keep the generic public response and do not reveal limiter state.
        } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (!empty($page['consent_text']) && !$consent) {
            $error = 'Please check the consent box to proceed.';
        } else {
            if (!SignupPageService::allowEmailSubmission($email)) {
                // Repeated submissions for one address: answer exactly like a
                // success (no confirmation mail is sent, nothing is revealed).
                $submitted = true;
            } else {
                try {
                    $service->recordSubmission((int) $page['id'], $email, $name, $clientIp);
                    $submitted = true;
                } catch (\InvalidArgumentException) {
                    $error = 'Please enter a valid email address.';
                } catch (\Throwable $e) {
                    // Never echo internal exception text (SQL/SMTP details) to a public visitor.
                    error_log('[subscribe] ' . $e::class . ': ' . $e->getMessage());
                    $error = 'Something went wrong. Please try again later.';
                }
            }
        }
    }
} else {
    // Record page view on GET
    $service->recordView($slug);
}

$themeCookie = $_COOKIE['marblesend_theme'] ?? 'dark';
$initialClass = $themeCookie === 'light' ? 'light' : 'dark';
?>
<!DOCTYPE html>
<html class="<?= htmlspecialchars($initialClass, ENT_QUOTES, 'UTF-8') ?>" lang="<?= htmlspecialchars(I18n::locale(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="utf-8">
    <?= SecurityHeaders::metaTag($turnstileOn) ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/marblesend-icon.png">
    <title><?= htmlspecialchars($page['title'], ENT_QUOTES, 'UTF-8') ?> | MarbleSend</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(Url::asset('/assets/app.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(Url::asset('/assets/theme.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script>
        (function() {
            const stored = localStorage.getItem('marblesend_theme') || 'system';
            function applyTheme(t) {
                const isDark = t === 'dark' || (t === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (isDark) {
                    document.documentElement.classList.add('dark');
                    document.documentElement.classList.remove('light');
                } else {
                    document.documentElement.classList.add('light');
                    document.documentElement.classList.remove('dark');
                }
            }
            applyTheme(stored);
        })();
    </script>
</head>
<body class="bg-background text-on-surface min-h-screen flex items-center justify-center p-4 selection:bg-primary selection:text-on-primary">

<div class="fixed inset-0 -z-10" style="background: radial-gradient(circle at 50% 50%, rgba(17,19,26,1) 0%, rgba(16,19,26,0.85) 100%);"></div>
<div class="fixed top-1/2 start-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] bg-primary/10 rounded-full blur-[100px] pointer-events-none"></div>

<main class="w-full max-w-md bg-surface-container border border-outline-variant/60 rounded-2xl p-6 sm:p-8 shadow-2xl relative z-10">
    <div class="flex flex-col items-center text-center mb-6">
        <div class="w-12 h-12 rounded-xl bg-primary/10 border border-primary/30 flex items-center justify-center text-primary mb-4 shadow-sm">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
        </div>
        <h1 class="text-2xl font-bold font-display text-on-surface"><?= htmlspecialchars($page['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($page['description'])): ?>
            <p class="text-sm text-on-surface-variant mt-2 whitespace-pre-line"><?= htmlspecialchars($page['description'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </div>

    <?php if ($submitted): ?>
        <div class="p-6 rounded-xl bg-secondary/10 border border-secondary/30 text-center flex flex-col items-center gap-3 animate-in fade-in">
            <div class="w-12 h-12 rounded-full bg-secondary/20 text-secondary flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <h2 class="text-lg font-bold text-on-surface">
                <?= $doubleOptIn ? 'Almost there! Check your email.' : 'You are subscribed!' ?>
            </h2>
            <p class="text-xs text-on-surface-variant">
                <?= $doubleOptIn
                    ? 'We sent a confirmation link to your email address. Please click it to confirm your subscription.'
                    : 'Thank you for joining. You will receive updates directly to your inbox.' ?>
            </p>
        </div>
    <?php else: ?>
        <?php if ($error !== null): ?>
            <div class="mb-4 p-3 rounded-lg bg-error/10 border border-error/30 text-error text-xs font-medium flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$signupBlocked): ?>
        <form method="post" action="<?= htmlspecialchars(Url::to('/s/' . $page['slug']), ENT_QUOTES, 'UTF-8') ?>" class="flex flex-col gap-4">
            <!-- Bot honeypot field -->
            <input type="text" name="website_url_hp" style="display:none !important;" tabindex="-1" autocomplete="off">

            <?php if (!empty($page['show_name'])): ?>
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase font-mono text-on-surface-variant" for="name">Your Name</label>
                    <input type="text" id="name" name="name" placeholder="Alex Rivera"
                           class="w-full px-4 py-3 rounded-lg bg-surface-container-low border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none transition-colors">
                </div>
            <?php endif; ?>

            <div class="flex flex-col gap-1.5">
                <label class="text-xs font-semibold uppercase font-mono text-on-surface-variant" for="email">Email Address *</label>
                <input type="email" id="email" name="email" required placeholder="alex@example.com"
                       class="w-full px-4 py-3 rounded-lg bg-surface-container-low border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none transition-colors">
            </div>

            <?php if (!empty($page['consent_text'])): ?>
                <label class="flex items-start gap-2.5 cursor-pointer text-xs text-on-surface-variant mt-1">
                    <input type="checkbox" name="consent" required class="mt-0.5 rounded bg-surface-container-low border-outline-variant text-primary focus:ring-primary">
                    <span><?= htmlspecialchars($page['consent_text'], ENT_QUOTES, 'UTF-8') ?></span>
                </label>
            <?php endif; ?>

            <?php if ($turnstileOn): ?>
                <div class="cf-turnstile" data-sitekey="<?= htmlspecialchars(TurnstileService::siteKey(), ENT_QUOTES, 'UTF-8') ?>" data-theme="auto"></div>
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            <?php endif; ?>

            <button type="submit"
                    class="w-full mt-2 py-3.5 px-6 rounded-lg bg-primary hover:brightness-110 active:scale-[0.98] text-white font-bold text-sm shadow-lg shadow-primary/20 transition-all flex items-center justify-center gap-2">
                <span>Subscribe</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </button>
        </form>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (TransactionalEmailTheme::showAttribution()): ?>
    <footer class="mt-8 pt-4 border-t border-outline-variant/40 text-center">
        <p class="text-[11px] text-on-surface-variant font-mono">
            <?= str_replace(':brand', '<a href="' . Edition::ATTRIBUTION_URL . '" target="_blank" rel="noopener" class="text-primary font-bold hover:underline">MarbleSend</a>', htmlspecialchars(__('edition.powered_by'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?>
        </p>
    </footer>
    <?php endif; ?>
</main>

</body>
</html>
