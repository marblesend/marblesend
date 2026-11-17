<?php
/**
 * "Forgot password?": asks for the email address of the admin account and sends a one-time reset link to it.
 * The answer is the same whether or not the address is right (no way to learn the admin email from here).
 *
 * @var string $csrf
 * @var string|null $status 'sent' | 'throttled' | null
 */

$initialTheme = $_COOKIE['marblesend_theme'] ?? 'dark';
$initialClass = $initialTheme === 'light' ? 'light' : 'dark';
?>
<!DOCTYPE html>
<html class="<?= htmlspecialchars($initialClass, ENT_QUOTES, 'UTF-8') ?>" lang="<?= htmlspecialchars(\App\Lib\I18n::locale(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= \App\Lib\I18n::isRtl() ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <?= \App\Lib\SecurityHeaders::metaTag() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/marblesend-icon.png">
    <title><?= htmlspecialchars(__('common.app_name'), ENT_QUOTES, 'UTF-8') ?> | <?= htmlspecialchars(__('auth.forgot.title'), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars(\App\Lib\Url::asset('/assets/app.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(\App\Lib\Url::asset('/assets/theme.css'), ENT_QUOTES, 'UTF-8') ?>">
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
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function(e) {
                const cur = localStorage.getItem('marblesend_theme') || 'system';
                if (cur === 'system') {
                    applyTheme('system');
                }
            });
        })();
    </script>
</head>
<body class="font-body-md text-on-surface bg-surface flex items-center justify-center min-h-screen p-stack_md">

<div class="fixed inset-0 -z-10" style="background: radial-gradient(circle at 50% 50%, rgba(17,19,26,1) 0%, rgba(16,19,26,0.8) 100%);"></div>
<div class="fixed top-1/2 start-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-primary/5 rounded-full blur-[120px] pointer-events-none"></div>

<main class="w-full max-w-[400px] bg-surface-container border border-outline-variant rounded-lg p-stack_lg flex flex-col gap-stack_lg relative z-10">
    <div class="flex flex-col items-center gap-stack_sm">
        <div class="w-12 h-16 mb-stack_sm text-primary flex items-center justify-center">
            <svg viewBox="0 0 82 118" class="w-full h-full" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                <path d="M 0,16 C 0,7.16 7.16,0 16,0 L 66,0 C 72.5,0 77.5,4.5 79.5,10.5 L 0,44.5 Z" />
                <path d="M 0,53.5 L 33,34.5 V 66 L 82,12 V 102 C 82,110.84 74.84,118 66,118 H 16 C 7.16,118 0,110.84 0,102 Z" />
            </svg>
        </div>
        <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight"><?= htmlspecialchars(__('common.app_name'), ENT_QUOTES, 'UTF-8') ?></h1>
    </div>

    <form class="flex flex-col gap-6" method="post" action="<?= htmlspecialchars(\App\Lib\Url::to('/login/forgot'), ENT_QUOTES, 'UTF-8') ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

        <h2 class="font-headline-md text-headline-md text-on-surface text-center"><?= htmlspecialchars(__('auth.forgot.title'), ENT_QUOTES, 'UTF-8') ?></h2>

        <?php if ($status === 'sent'): ?>
            <p class="text-on-surface-variant text-sm text-center" role="status" data-forgot-sent><?= htmlspecialchars(__('auth.forgot.sent'), ENT_QUOTES, 'UTF-8') ?></p>
            <p class="text-[11px] text-on-surface-variant text-center"><?= htmlspecialchars(__('auth.forgot.no_email_hint'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <p class="text-on-surface-variant text-sm text-center"><?= htmlspecialchars(__('auth.forgot.intro'), ENT_QUOTES, 'UTF-8') ?></p>

            <div class="flex flex-col gap-2">
                <label class="font-label-mono text-label-mono text-on-surface-variant uppercase" for="email"><?= htmlspecialchars(__('auth.login.email_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <input class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-3 font-label-mono text-label-mono text-on-surface focus:border-primary focus:outline-none"
                       id="email" name="email" type="email" autocomplete="username" autofocus required>
            </div>

            <button class="w-full bg-primary-container hover:bg-primary-container/90 active:scale-[0.98] text-on-primary-container font-headline-md text-headline-md py-3.5 rounded transition-all" type="submit">
                <?= htmlspecialchars(__('auth.forgot.submit'), ENT_QUOTES, 'UTF-8') ?>
            </button>

            <?php if ($status === 'throttled'): ?>
                <div class="min-h-[20px] text-center" role="alert">
                    <p class="font-label-mono text-error text-[12px]"><?= htmlspecialchars(__('auth.forgot.throttled'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <a class="text-center text-xs text-on-surface-variant hover:text-primary underline" href="<?= htmlspecialchars(\App\Lib\Url::to('/login'), ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars(__('auth.totp.cancel'), ENT_QUOTES, 'UTF-8') ?>
        </a>
    </form>
</main>
</body>
</html>
