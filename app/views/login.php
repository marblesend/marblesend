<?php
/**
 * Login ("Mission Control" dark theme). Visual tokens live in
 * tailwind.config.js; web fonts, icon fonts and remote images were replaced by
 * system fonts + inline SVG (see the tailwind.config.js header comment).
 * "Forgot password?" starts the emailed reset link (hidden in demo mode, whose one shared password nobody may
 * change). There is no "Request access" link: this is a single-admin app with no signup.
 *
 * @var string $csrf
 * @var string|null $error
 * @var string|null $notice one-time message, e.g. after a password reset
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
    <title><?= htmlspecialchars(__('common.app_name'), ENT_QUOTES, 'UTF-8') ?> | <?= htmlspecialchars(__('auth.login.heading'), ENT_QUOTES, 'UTF-8') ?></title>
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

    <form class="flex flex-col gap-6" method="post" action="<?= htmlspecialchars(\App\Lib\Url::to('/login'), ENT_QUOTES, 'UTF-8') ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

        <div class="flex flex-col gap-2">
            <label class="font-label-mono text-label-mono text-on-surface-variant uppercase" for="email"><?= htmlspecialchars(__('auth.login.email_label'), ENT_QUOTES, 'UTF-8') ?></label>
            <div class="relative">
                <svg class="absolute start-3 top-1/2 -translate-y-1/2 w-5 h-5 text-outline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path d="M4 6h16v12H4z" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M4 7l8 6 8-6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <input class="w-full bg-surface-container-lowest border border-outline-variant rounded ps-10 pe-3 py-3 font-label-mono text-label-mono text-on-surface placeholder:text-outline/50 input-focus-ring focus:border-primary-container transition-all" id="email" name="email" type="email" autocomplete="username" required>
            </div>
        </div>

        <div class="flex flex-col gap-2">
            <label class="font-label-mono text-label-mono text-on-surface-variant uppercase" for="password"><?= htmlspecialchars(__('auth.login.password_label'), ENT_QUOTES, 'UTF-8') ?></label>
            <div class="relative">
                <svg class="absolute start-3 top-1/2 -translate-y-1/2 w-5 h-5 text-outline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <rect x="5" y="11" width="14" height="9" rx="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M8 11V8a4 4 0 0 1 8 0v3" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <input class="w-full bg-surface-container-lowest border border-outline-variant rounded ps-10 pe-3 py-3 font-label-mono text-label-mono text-on-surface placeholder:text-outline/50 input-focus-ring focus:border-primary-container transition-all" id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
        </div>

        <?php if (!\App\Lib\DemoMode::enabled()): ?>
            <a class="text-end text-xs text-on-surface-variant hover:text-primary underline -mt-3" href="<?= htmlspecialchars(\App\Lib\Url::to('/login/forgot'), ENT_QUOTES, 'UTF-8') ?>" data-forgot-link>
                <?= htmlspecialchars(__('auth.login.forgot_link'), ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endif; ?>

        <button class="w-full bg-primary-container hover:bg-primary-container/90 active:scale-[0.98] text-on-primary-container font-headline-md text-headline-md py-3.5 rounded transition-all flex items-center justify-center gap-2" type="submit">
            <?= htmlspecialchars(__('auth.login.submit'), ENT_QUOTES, 'UTF-8') ?>
            <svg class="w-[18px] h-[18px] rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </button>

        <?php if (isset($notice) && $notice !== null): ?>
            <div class="text-center" role="status" data-login-notice>
                <p class="font-label-mono text-primary text-[12px]"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="min-h-[20px] text-center" role="alert">
                <p class="font-label-mono text-error text-[12px] flex items-center justify-center gap-1">
                    <svg class="w-[14px] h-[14px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M12 8v5M12 16h.01" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
        <?php endif; ?>
    </form>

    <?php if (!empty($hasPasskeys) && \App\Lib\Edition::can('passkeys')): ?>
        <div class="flex items-center gap-3">
            <div class="h-px bg-outline-variant/60 flex-1"></div>
            <span class="text-[11px] uppercase font-mono text-on-surface-variant font-semibold tracking-wider"><?= htmlspecialchars(__('auth.passkey_or'), ENT_QUOTES, 'UTF-8') ?></span>
            <div class="h-px bg-outline-variant/60 flex-1"></div>
        </div>

        <button type="button" id="passkey-btn" onclick="loginWithPasskey()"
                class="w-full bg-surface-container-high hover:bg-surface-bright active:scale-[0.98] border border-outline-variant text-on-surface font-headline-md text-headline-md py-3 rounded transition-all flex items-center justify-center gap-2.5 shadow-sm">
            <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
            <span id="passkey-btn-text"><?= htmlspecialchars(__('auth.passkey_button'), ENT_QUOTES, 'UTF-8') ?></span>
        </button>
        <p id="passkey-error" class="hidden font-label-mono text-error text-[12px] text-center"></p>
    <?php endif; ?>

    <?php if (\App\Lib\DemoMode::enabled() && \App\Lib\DemoMode::adminEmail() !== ''): ?>
        <div class="rounded-lg border border-outline-variant bg-surface-container-high p-4 text-sm text-on-surface-variant flex flex-col gap-2" data-demo-login>
            <p class="font-semibold text-on-surface"><?= htmlspecialchars(__('demo.login.title'), ENT_QUOTES, 'UTF-8') ?></p>
            <p><?= htmlspecialchars(__('demo.login.email'), ENT_QUOTES, 'UTF-8') ?>: <code class="font-mono text-on-surface select-all"><?= htmlspecialchars(\App\Lib\DemoMode::adminEmail(), ENT_QUOTES, 'UTF-8') ?></code></p>
            <p><?= htmlspecialchars(__('demo.login.password'), ENT_QUOTES, 'UTF-8') ?>: <code class="font-mono text-on-surface select-all"><?= htmlspecialchars(\App\Lib\DemoMode::publicPassword(), ENT_QUOTES, 'UTF-8') ?></code></p>
            <p class="text-xs"><?= htmlspecialchars(__('demo.login.note', ['hours' => (string) \App\Lib\DemoMode::resetHours()]), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    <?php endif; ?>
</main>
<?php if (!empty($hasPasskeys) && \App\Lib\Edition::can('passkeys')): ?>
<script>
function base64UrlToBuffer(base64Url) {
    const pad = '='.repeat((4 - (base64Url.length % 4)) % 4);
    const base64 = (base64Url + pad).replace(/-/g, '+').replace(/_/g, '/');
    const raw = atob(base64);
    const buf = new Uint8Array(raw.length);
    for (let i = 0; i < raw.length; i++) buf[i] = raw.charCodeAt(i);
    return buf.buffer;
}
function bufferToBase64Url(buffer) {
    const bytes = new Uint8Array(buffer);
    let binary = '';
    for (let i = 0; i < bytes.byteLength; i++) binary += String.fromCharCode(bytes[i]);
    return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}
async function loginWithPasskey() {
    const errEl = document.getElementById('passkey-error');
    if (!window.PublicKeyCredential) {
        if (errEl) {
            errEl.textContent = <?= json_encode(__('auth.passkey_unsupported'), JSON_THROW_ON_ERROR) ?>;
            errEl.classList.remove('hidden');
        }
        return;
    }
    const btn = document.getElementById('passkey-btn');
    const btnText = document.getElementById('passkey-btn-text');
    if (errEl) {
        errEl.classList.add('hidden');
        errEl.textContent = '';
    }
    btn.disabled = true;
    const originalText = btnText.textContent;
    btnText.textContent = <?= json_encode(__('auth.passkey_waiting'), JSON_THROW_ON_ERROR) ?>;

    try {
        const optRes = await fetch('<?= \App\Lib\Url::to('/api/auth/passkey-options') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: '{}',
        });
        const optJson = await optRes.json();
        if (!optRes.ok || !optJson.data) throw new Error((optJson && optJson.message) || <?= json_encode(__('auth.passkey_options_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
        const opts = optJson.data;

        const requestOptions = {
            challenge: base64UrlToBuffer(opts.challenge),
            rpId: opts.rpId,
            timeout: opts.timeout || 60000,
            userVerification: opts.userVerification || 'preferred',
        };
        if (Array.isArray(opts.allowCredentials)) {
            requestOptions.allowCredentials = opts.allowCredentials.map(c => ({
                type: c.type,
                id: base64UrlToBuffer(c.id),
            }));
        }

        const cred = await navigator.credentials.get({ publicKey: requestOptions });
        if (!cred) throw new Error(<?= json_encode(__('auth.passkey_cancelled'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);

        const payload = {
            id: cred.id,
            rawId: bufferToBase64Url(cred.rawId),
            response: {
                clientDataJSON: bufferToBase64Url(cred.response.clientDataJSON),
                authenticatorData: bufferToBase64Url(cred.response.authenticatorData),
                signature: bufferToBase64Url(cred.response.signature),
                userHandle: cred.response.userHandle ? bufferToBase64Url(cred.response.userHandle) : null,
            },
        };

        const verifyRes = await fetch('<?= \App\Lib\Url::to('/api/auth/passkey-verify') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const verifyJson = await verifyRes.json();
        if (!verifyRes.ok || !verifyJson.data || !verifyJson.data.success) {
            throw new Error((verifyJson && verifyJson.message) || <?= json_encode(__('auth.passkey_failed'), JSON_THROW_ON_ERROR) ?>);
        }

        window.location.href = verifyJson.data.redirect || '<?= \App\Lib\Url::to('/dashboard') ?>';
    } catch (err) {
        errEl.textContent = err.message || <?= json_encode(__('auth.passkey_failed'), JSON_THROW_ON_ERROR) ?>;
        errEl.classList.remove('hidden');
    } finally {
        btn.disabled = false;
        btnText.textContent = originalText;
    }
}
</script>
<?php endif; ?>
</body>
</html>
