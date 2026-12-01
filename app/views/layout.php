<?php
/**
 * Admin shell: sidebar (6 menu items), dark theme, dir from I18n, toast container.
 * Styled to match the "MarbleSend Admin Dashboard" design system.
 *
 * Expected variables in scope before this file is required:
 * @var string $activeNav one of: dashboard|campaigns|contacts|templates|schedules|settings|feedback
 * @var string $pageTitle
 * @var string $contentView absolute path to the content view to render inside <main>
 */

$navItems = [
    'dashboard' => [
        'url' => \App\Lib\Url::to('/dashboard'),
        'label' => __('nav.dashboard'),
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>',
    ],
    'campaigns' => [
        'url' => \App\Lib\Url::to('/campaigns'),
        'label' => __('nav.campaigns'),
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>',
    ],
    'contacts' => [
        'url' => \App\Lib\Url::to('/contacts'),
        'label' => __('nav.contacts'),
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>',
    ],
    'templates' => [
        'url' => \App\Lib\Url::to('/templates'),
        'label' => __('nav.templates'),
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
    ],
    'schedules' => [
        'url' => \App\Lib\Url::to('/schedules'),
        'label' => __('nav.schedules'),
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
    ],
    'settings' => [
        'url' => \App\Lib\Url::to('/settings'),
        'label' => __('nav.settings'),
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
    ],
];
?>
<?php
// Sidebar entries that lead to a Pro area, with the capability each one needs: the entry stays and shows the PRO badge
// while the edition lacks it (its page then explains the feature instead of running it).
$proNavItems = ['schedules' => 'schedules_rss_posts'];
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
    <meta name="csrf-token" content="<?= htmlspecialchars(\App\Lib\Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | <?= htmlspecialchars(__('common.app_name'), ENT_QUOTES, 'UTF-8') ?></title>
    <style>[x-cloak]{display:none !important}</style>
    <link rel="stylesheet" href="<?= htmlspecialchars(\App\Lib\Url::asset('/assets/app.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(\App\Lib\Url::asset('/assets/theme.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script>
        // Immediate Anti-FOUC Theme Initializer (Light/Dark/System)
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

        // Shared client-side helper for every Alpine view
        window.MarbleSend = {
            basePath: '<?= addslashes(\App\Lib\Url::basePath()) ?>',
            csrfToken: document.querySelector('meta[name="csrf-token"]').content,
            url(path) {
                return this.basePath + path;
            },
            // Starter templates carry {{logo_url}}, which the server fills when it renders an email. A preview built
            // in the browser fills it with this installation's logo, as an absolute address because a srcdoc frame
            // has no base address to resolve a relative one against.
            fillLogoTag(html) {
                const logo = window.location.origin + this.basePath + '/marblesend-icon.png';
                return String(html || '').replace(/\{\{\s*logo_url\s*\}\}/g, logo);
            },
            async apiFetch(path, options = {}) {
                const headers = Object.assign({'X-CSRF-Token': this.csrfToken}, options.headers || {});
                if (!(options.body instanceof FormData) && !headers['Content-Type']) {
                    headers['Content-Type'] = 'application/json';
                }
                const res = await fetch(this.url(path), Object.assign({}, options, {headers}));
                let body = null;
                try {
                    body = await res.json();
                } catch (e) {}
                if (!res.ok) {
                    const err = new Error((body && (body.message || body.error)) || <?= json_encode(__('common.request_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':status', res.status));
                    err.code = body && body.code;
                    err.details = body && body.details;
                    err.status = res.status;
                    throw err;
                }
                return body;
            },
            base64UrlToBuffer(base64Url) {
                const pad = '='.repeat((4 - (base64Url.length % 4)) % 4);
                const base64 = (base64Url + pad).replace(/-/g, '+').replace(/_/g, '/');
                const raw = atob(base64);
                const buf = new Uint8Array(raw.length);
                for (let i = 0; i < raw.length; i++) buf[i] = raw.charCodeAt(i);
                return buf.buffer;
            },
            bufferToBase64Url(buffer) {
                const bytes = new Uint8Array(buffer);
                let binary = '';
                for (let i = 0; i < bytes.byteLength; i++) binary += String.fromCharCode(bytes[i]);
                return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
            },
            // CSV cell: quoted, quotes doubled, and a leading = + - @ (or tab / CR / LF) neutralised with an apostrophe so
            // that a subscriber name cannot run as a spreadsheet formula.
            csvCell(value) {
                let s = value === null || value === undefined ? '' : String(value);
                if (/^[=+\-@\t\r\n]/.test(s)) s = "'" + s;
                return '"' + s.replace(/"/g, '""') + '"';
            },
            // Blob download (a data: URI cut the file at the first '#' in a name). UTF-8 BOM so Excel reads accents.
            downloadCsv(filename, headers, rows) {
                const lines = [headers.map(h => MarbleSend.csvCell(h)).join(',')]
                    .concat(rows.map(r => r.map(c => MarbleSend.csvCell(c)).join(',')));
                const blob = new Blob(['\ufeff' + lines.join('\r\n') + '\r\n'], { type: 'text/csv;charset=utf-8' });
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(url), 1000);
            },
            toast(message, variant = 'success') {
                const container = document.getElementById('toast-container');
                const el = document.createElement('div');
                el.className = 'rounded-lg px-4 py-3 shadow-xl text-sm font-medium transition-all '
                    + (variant === 'error' ? 'bg-error text-on-error' : 'bg-primary text-on-primary font-semibold');
                el.textContent = message;
                container.appendChild(el);
                setTimeout(() => el.remove(), 4000);
            },
            confirm(options) {
                return new Promise((resolve) => {
                    const opts = typeof options === 'string' ? { message: options } : (options || {});
                    const title = opts.title || <?= json_encode(__('common.confirm'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
                    const message = opts.message || '';
                    const confirmText = opts.confirmText || <?= json_encode(__('common.confirm'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
                    const cancelText = opts.cancelText || <?= json_encode(__('common.cancel') ?: 'Cancel', JSON_THROW_ON_ERROR) ?>;
                    const variant = opts.variant || 'danger';

                    const overlay = document.createElement('div');
                    overlay.id = 'marblesend-confirm-dialog';
                    overlay.className = 'fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm';

                    const btnClass = variant === 'danger'
                        ? 'bg-error hover:brightness-110 text-white'
                        : (variant === 'warning'
                            ? 'bg-amber-500 hover:brightness-110 text-black'
                            : 'bg-primary hover:brightness-110 text-on-primary-container');

                    const iconBg = variant === 'danger'
                        ? 'bg-error/15 text-error'
                        : (variant === 'warning' ? 'bg-amber-500/15 text-amber-500' : 'bg-primary/15 text-primary');

                    const iconSvg = variant === 'danger'
                        ? '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>'
                        : (variant === 'warning'
                            ? '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>'
                            : '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>');

                    function esc(str) {
                        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
                    }

                    overlay.innerHTML = `
                        <div class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-4 text-on-surface" role="dialog" aria-modal="true">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl ${iconBg} flex items-center justify-center shrink-0">
                                    ${iconSvg}
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-on-surface">${esc(title)}</h3>
                                </div>
                            </div>
                            <div class="text-xs text-on-surface-variant leading-relaxed">
                                ${esc(message)}
                            </div>
                            <div class="flex justify-end gap-2.5 pt-2 border-t border-outline-variant/40">
                                <button type="button" id="ms-confirm-cancel-btn" class="px-4 py-2 rounded-xl bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant transition-colors">
                                    ${esc(cancelText)}
                                </button>
                                <button type="button" id="ms-confirm-ok-btn" class="px-4 py-2 rounded-xl ${btnClass} text-xs font-bold transition-all shadow-md">
                                    ${esc(confirmText)}
                                </button>
                            </div>
                        </div>
                    `;

                    function cleanup(result) {
                        document.removeEventListener('keydown', onKeyDown);
                        overlay.remove();
                        resolve(result);
                    }

                    function onKeyDown(e) {
                        if (e.key === 'Escape') {
                            e.preventDefault();
                            cleanup(false);
                        }
                    }

                    const cancelBtn = overlay.querySelector('#ms-confirm-cancel-btn');
                    const okBtn = overlay.querySelector('#ms-confirm-ok-btn');
                    if (cancelBtn) cancelBtn.addEventListener('click', () => cleanup(false));
                    if (okBtn) okBtn.addEventListener('click', () => cleanup(true));
                    overlay.addEventListener('click', (e) => {
                        if (e.target === overlay) cleanup(false);
                    });

                    document.addEventListener('keydown', onKeyDown);
                    document.body.appendChild(overlay);
                    if (okBtn) okBtn.focus();
                });
            },
            getTheme() {
                return localStorage.getItem('marblesend_theme') || 'system';
            },
            async setTheme(theme) {
                localStorage.setItem('marblesend_theme', theme);
                document.cookie = 'marblesend_theme=' + encodeURIComponent(theme) + '; path=/; max-age=31536000; SameSite=Lax';
                const isDark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (isDark) {
                    document.documentElement.classList.add('dark');
                    document.documentElement.classList.remove('light');
                } else {
                    document.documentElement.classList.add('light');
                    document.documentElement.classList.remove('dark');
                }
                return this.apiFetch('/api/settings/theme', {
                    method: 'POST',
                    body: JSON.stringify({ theme: theme })
                });
            }
        };
    </script>
</head>
<body class="font-body-md text-on-surface bg-background min-h-screen flex selection:bg-primary selection:text-on-primary"
      x-data="{ mobileNavOpen: false }"
      @keydown.escape.window="if (mobileNavOpen) { mobileNavOpen = false; $refs.menuBtn.focus(); }">

<!-- Mobile navigation backdrop (below the lg breakpoint only) -->
<div x-show="mobileNavOpen" x-cloak
     x-transition:enter="transition-opacity ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     @click="mobileNavOpen = false"
     class="fixed inset-0 z-30 bg-black/50 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>

<!-- Sidebar Navigation. Desktop (lg+): fixed 16rem column. Below lg: the same element is an
     off-canvas drawer sliding in from the start edge (left in LTR, right in RTL); every mobile-only rule is scoped
     with max-lg: so the desktop layout never competes with it. `invisible` while closed keeps the hidden links out
     of the tab order; the hidden state is in static classes so nothing flashes before Alpine loads. -->
<aside id="app-sidebar"
       @click="if ($event.target.closest('a')) mobileNavOpen = false"
       :class="mobileNavOpen && 'max-lg:!visible max-lg:!translate-x-0'"
       class="w-64 shrink-0 bg-surface-container-lowest border-e border-outline-variant flex flex-col p-6 lg:h-screen lg:sticky lg:top-0
              max-lg:fixed max-lg:inset-y-0 max-lg:start-0 max-lg:z-40 max-lg:w-72 max-lg:rounded-e-3xl max-lg:max-w-[85vw] max-lg:overflow-y-auto max-lg:invisible
              max-lg:ltr:-translate-x-full max-lg:rtl:translate-x-full max-lg:shadow-2xl max-lg:transition-[transform,visibility]
              max-lg:duration-300 max-lg:ease-out motion-reduce:transition-none">
    <!-- Brand Header with MarbleSend Brand Logo -->
    <div class="flex items-center gap-3 mb-8 px-2">
        <div class="w-7 h-9 text-primary shrink-0">
            <svg viewBox="0 0 82 118" class="w-full h-full" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                <path d="M 0,16 C 0,7.16 7.16,0 16,0 L 66,0 C 72.5,0 77.5,4.5 79.5,10.5 L 0,44.5 Z" />
                <path d="M 0,53.5 L 33,34.5 V 66 L 82,12 V 102 C 82,110.84 74.84,118 66,118 H 16 C 7.16,118 0,110.84 0,102 Z" />
            </svg>
        </div>
        <h1 class="text-white text-xl font-bold tracking-tight"><?= htmlspecialchars(__('common.app_name'), ENT_QUOTES, 'UTF-8') ?></h1>
        <button type="button" @click="mobileNavOpen = false; $refs.menuBtn.focus()"
                aria-label="<?= htmlspecialchars(__('nav.menu_close'), ENT_QUOTES, 'UTF-8') ?>"
                class="lg:hidden ms-auto inline-flex items-center justify-center w-9 h-9 rounded-xl text-on-surface-variant hover:text-on-surface hover:bg-surface-variant active:scale-95 transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    <!-- Nav List -->
    <nav class="flex flex-col gap-1.5 flex-1" x-ref="nav">
        <?php foreach ($navItems as $key => $item): ?>
            <?php $isActive = $key === $activeNav; ?>
            <a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-sm transition-all <?= $isActive ? 'bg-[#223149] text-white font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-variant hover:text-on-surface font-medium' ?>">
                <svg class="w-5 h-5 shrink-0 <?= $isActive ? 'text-primary' : 'text-on-surface-variant' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <?= $item['icon'] ?>
                </svg>
                <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php if (isset($proNavItems[$key]) && !\App\Lib\Edition::can($proNavItems[$key])): ?>
                <span class="ms-auto px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- User / Admin Footer -->
    <div class="mt-auto pt-4 border-t border-outline-variant/60 flex flex-col gap-2">
        <?php if (\App\Lib\Auth::checkSession() && !\App\Lib\DemoMode::enabled()): ?>
        <?php
        $isChangelogActive = $activeNav === 'changelog';
            // The sidebar must never break a page: a settings read failure just hides the dot.
            try {
                $changelogUnseen = !$isChangelogActive && (new \App\Services\ChangelogService())->hasUnseen();
            } catch (\Throwable) {
                $changelogUnseen = false;
            }
            ?>
        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/changelog'), ENT_QUOTES, 'UTF-8') ?>"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-sm transition-all <?= $isChangelogActive ? 'bg-[#223149] text-white font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-variant hover:text-on-surface font-medium' ?>">
            <svg class="w-5 h-5 shrink-0 <?= $isChangelogActive ? 'text-primary' : 'text-on-surface-variant' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span><?= htmlspecialchars(__('nav.changelog'), ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($changelogUnseen): ?>
                <span id="changelog-nav-dot" role="img" aria-label="<?= htmlspecialchars(__('changelog.unseen'), ENT_QUOTES, 'UTF-8') ?>"
                      title="<?= htmlspecialchars(__('changelog.unseen'), ENT_QUOTES, 'UTF-8') ?>"
                      class="ms-auto w-2 h-2 rounded-full bg-primary"></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>
        <a href="<?= htmlspecialchars(\App\Lib\Url::doc(), ENT_QUOTES, 'UTF-8') ?>"
           target="_blank" rel="noopener noreferrer"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-sm transition-all text-on-surface-variant hover:bg-surface-variant hover:text-on-surface font-medium">
            <svg class="w-5 h-5 shrink-0 text-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            <span class="flex-1"><?= htmlspecialchars(__('nav.docs'), ENT_QUOTES, 'UTF-8') ?></span>
            <svg class="w-3.5 h-3.5 text-on-surface-variant/60 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
            </svg>
        </a>
        <?php $isFeedbackActive = $activeNav === 'feedback'; ?>
        <?php if (!\App\Lib\DemoMode::enabled()): ?>
        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/feedback'), ENT_QUOTES, 'UTF-8') ?>"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-sm transition-all <?= $isFeedbackActive ? 'bg-[#223149] text-white font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-variant hover:text-on-surface font-medium' ?>">
            <svg class="w-5 h-5 shrink-0 <?= $isFeedbackActive ? 'text-primary' : 'text-on-surface-variant' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h8m-8 4h5m8-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span><?= htmlspecialchars(__('nav.feedback'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
        <?php endif; ?>
        <?php if (\App\Lib\Auth::checkSession()): ?>
        <div class="flex items-center gap-3 px-2 py-1.5 rounded-lg">
            <div class="w-8 h-8 rounded-full bg-primary-container/20 border border-primary/30 flex items-center justify-center text-primary font-bold text-xs shrink-0">
                A
            </div>
            <div class="flex flex-col min-w-0 flex-1">
                <span class="text-white text-xs font-bold truncate"><?= htmlspecialchars(__('layout.ui.admin'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="text-on-surface-variant text-[10px] uppercase font-mono"><?= htmlspecialchars(__('layout.ui.admin_role'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <form method="post" action="<?= htmlspecialchars(\App\Lib\Url::to('/logout'), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(\App\Lib\Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" title="<?= htmlspecialchars(__('auth.logout.label'), ENT_QUOTES, 'UTF-8') ?>"
                        class="p-1.5 rounded-lg text-on-surface-variant hover:text-error hover:bg-surface-variant transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                </button>
            </form>
        </div>
        <?php else: ?>
        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/login'), ENT_QUOTES, 'UTF-8') ?>"
           class="flex items-center justify-between px-3 py-2 rounded-lg bg-surface-container-high hover:bg-primary hover:text-white text-on-surface text-xs font-semibold transition-all">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                </svg>
                <span><?= htmlspecialchars(__('auth.login.submit'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <span>→</span>
        </a>
        <?php endif; ?>
    </div>
</aside>

<!-- Content column: mobile top bar (below lg) + the scrollable <main>, which stays the scroll container. -->
<div class="flex-1 min-w-0 flex flex-col h-screen supports-[height:100dvh]:h-dvh">
    <header class="lg:hidden shrink-0 z-20 h-14 px-4 flex items-center gap-3 bg-surface-container-lowest border-b border-outline-variant">
        <button type="button" x-ref="menuBtn"
                @click="mobileNavOpen = !mobileNavOpen; if (mobileNavOpen) $nextTick(() => $refs.nav.querySelector('a')?.focus())"
                :aria-expanded="mobileNavOpen ? 'true' : 'false'" aria-controls="app-sidebar"
                :aria-label="mobileNavOpen ? <?= htmlspecialchars(json_encode(__('nav.menu_close'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('nav.menu_open'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"
                class="inline-flex items-center justify-center w-10 h-10 shrink-0 rounded-xl border border-outline-variant bg-surface-container-high text-on-surface hover:bg-surface-bright active:scale-95 transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
            <svg x-show="!mobileNavOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
            <svg x-show="mobileNavOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-5 h-7 text-primary shrink-0">
                <svg viewBox="0 0 82 118" class="w-full h-full" fill="currentColor" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M 0,16 C 0,7.16 7.16,0 16,0 L 66,0 C 72.5,0 77.5,4.5 79.5,10.5 L 0,44.5 Z" />
                    <path d="M 0,53.5 L 33,34.5 V 66 L 82,12 V 102 C 82,110.84 74.84,118 66,118 H 16 C 7.16,118 0,110.84 0,102 Z" />
                </svg>
            </div>
            <span class="text-white text-base font-bold tracking-tight truncate"><?= htmlspecialchars(__('common.app_name'), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <span class="ms-auto ps-3 text-xs font-semibold text-on-surface-variant truncate max-w-[40%]"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></span>
    </header>

<!-- Main Scrollable Content -->
<main :class="mobileNavOpen && 'max-lg:overflow-hidden'" class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-6 lg:p-8">
    <?php if (\App\Lib\Auth::checkSession()): ?>
    <!-- Global License Banner — soft-lock only
         blocks NEW campaign/schedule/autoresponder creation at the controller
         layer; this is purely an informational nudge, never a UI-level block
         of any kind. Silent (no banner, no fetch error surfaced) whenever
         /api/license/status can't be reached, so a transient network blip
         never nags on every single page load. -->
    <div x-data="licenseBanner()" x-show="variant" x-cloak
         class="mb-6 rounded-xl border px-5 py-4 flex flex-wrap items-center justify-between gap-3"
         :class="variant === 'blocked' ? 'bg-error-container/20 border-error/50' : 'bg-tertiary/10 border-tertiary/20'">
        <div class="flex items-center gap-3">
            <svg class="w-5 h-5 shrink-0" :class="variant === 'blocked' ? 'text-error' : 'text-tertiary'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
            </svg>
            <p class="text-sm" :class="variant === 'blocked' ? 'text-on-surface' : 'text-on-surface-variant'" x-text="message"></p>
        </div>
        <a :href="settingsUrl" class="text-sm font-bold hover:underline shrink-0" :class="variant === 'blocked' ? 'text-error' : 'text-tertiary'">
            <?= htmlspecialchars(__('license.banner.cta'), ENT_QUOTES, 'UTF-8') ?>
        </a>
    </div>
    <?php endif; ?>

    <?php if (\App\Lib\Auth::checkSession() && \App\Lib\Edition::installed() === \App\Lib\Edition::PRO && \App\Lib\Edition::current() === \App\Lib\Edition::COMMUNITY): ?>
    <!-- The Pro files are installed but the license is not active: Pro features run as on the Community edition until it is. -->
    <div id="pro-paused-banner" role="status"
         class="mb-6 rounded-xl border px-5 py-4 flex flex-wrap items-center justify-between gap-3 bg-tertiary/10 border-tertiary/20">
        <p class="text-sm text-on-surface-variant"><?= htmlspecialchars(__('edition.pro_paused_banner'), ENT_QUOTES, 'UTF-8') ?></p>
        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/settings?tab=license'), ENT_QUOTES, 'UTF-8') ?>" class="text-sm font-bold hover:underline shrink-0 text-tertiary">
            <?= htmlspecialchars(__('license.banner.cta'), ENT_QUOTES, 'UTF-8') ?>
        </a>
    </div>
    <?php endif; ?>

    <?php
    // New-release banner (ReleaseWatcher, written by the daily worker check). A SECURITY release shows on every page
    // and cannot be dismissed; an ordinary update shows on the dashboard only and can be dismissed per version.
    // The Changelog page has its own banner. A settings read failure just hides it: the layout must never break a page.
    $updateBanner = null;
if (\App\Lib\Auth::checkSession() && $activeNav !== 'changelog') {
    try {
        $updateBanner = \App\Services\ReleaseWatcher::bannerState();
    } catch (\Throwable) {
        $updateBanner = null;
    }
}
?>
    <?php if ($updateBanner !== null && ($updateBanner['security'] || $activeNav === 'dashboard')): ?>
    <?php
$bannerVersion = $updateBanner['version']; // plain "1.1.0": the text already says "Version"
        // A later major version the license does not cover is not "available" to this install: say what it is instead.
        $bannerText = \App\Services\ReleaseWatcher::majorNotCovered() !== null
            ? __('update.blocked.major_not_covered', ['version' => $bannerVersion])
            : __($updateBanner['security'] ? 'changelog.update_security' : 'changelog.update_available', ['version' => $bannerVersion]);
        ?>
    <div x-data="updateBanner()" x-show="!dismissed" x-cloak id="update-banner" role="status"
         data-version="<?= htmlspecialchars($updateBanner['version'], ENT_QUOTES, 'UTF-8') ?>" data-security="<?= $updateBanner['security'] ? '1' : '0' ?>"
         class="mb-6 rounded-xl border px-5 py-4 flex flex-wrap items-center justify-between gap-3 <?= $updateBanner['security'] ? 'bg-error-container/20 border-error/50' : 'bg-primary/10 border-primary/30' ?>">
        <p class="text-sm font-semibold <?= $updateBanner['security'] ? 'text-error' : 'text-primary' ?>"><?= htmlspecialchars($bannerText, ENT_QUOTES, 'UTF-8') ?></p>
        <div class="flex items-center gap-4 shrink-0">
            <?php if ($updateBanner['can_update']): ?>
            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/update'), ENT_QUOTES, 'UTF-8') ?>"
               class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md"><?= htmlspecialchars(__('update.cta'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php endif; ?>
            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/changelog') . '#v' . $updateBanner['version'], ENT_QUOTES, 'UTF-8') ?>"
               class="text-sm font-bold hover:underline <?= $updateBanner['security'] ? 'text-error' : 'text-primary' ?>"><?= htmlspecialchars(__('changelog.banner.cta'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php if (!$updateBanner['security']): ?>
            <button type="button" @click="dismiss()" aria-label="<?= htmlspecialchars(__('changelog.banner.dismiss'), ENT_QUOTES, 'UTF-8') ?>"
                    class="p-1.5 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-variant transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php
    // "What's new" modal: shown once on the dashboard after an upgrade, listing the releases since the last version the
    // admin was shown (bundled notes only, no network). Never on top of the red security banner, never on other pages.
    // A failure just hides it: the layout must never break a page.
    $whatsNew = null;
if (\App\Lib\Auth::checkSession() && $activeNav === 'dashboard' && !($updateBanner !== null && $updateBanner['security'])) {
    try {
        $whatsNew = (new \App\Services\ChangelogService())->whatsNew();
    } catch (\Throwable) {
        $whatsNew = null;
    }
}
?>
    <?php if ($whatsNew !== null): ?>
    <style>
        #whats-new-modal [data-prose] { font-size: 0.875rem; line-height: 1.6; overflow-wrap: anywhere; }
        #whats-new-modal [data-prose] ul { list-style: disc; padding-inline-start: 1.25rem; }
        #whats-new-modal [data-prose] li + li { margin-top: 0.25rem; }
        #whats-new-modal [data-prose] code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.8em; padding: 0.1rem 0.3rem; border-radius: 0.3rem; background: rgba(128, 128, 128, 0.2); }
    </style>
    <div x-data="whatsNewModal()" x-show="open" x-cloak id="whats-new-modal" @keydown.escape.window="close()"
         class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="close()" role="dialog" aria-modal="true" aria-labelledby="whats-new-title"
             class="w-full max-w-lg p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-4 max-h-[90vh]">
            <div class="flex items-start justify-between gap-3 shrink-0">
                <div>
                    <h3 id="whats-new-title" class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('changelog.whatsnew.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-sm text-on-surface-variant mt-1"><?= htmlspecialchars(__('changelog.whatsnew.subtitle', ['version' => $whatsNew['version']]), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <button type="button" @click="close()" aria-label="<?= htmlspecialchars(__('changelog.banner.dismiss'), ENT_QUOTES, 'UTF-8') ?>"
                        class="p-1.5 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-variant transition-colors shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <div class="flex flex-col gap-4 overflow-y-auto min-h-0 flex-1">
            <?php foreach ($whatsNew['releases'] as $wn): ?>
            <section class="flex flex-col gap-2 border-t border-outline-variant/40 pt-3">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/changelog') . '#v' . $wn['version'], ENT_QUOTES, 'UTF-8') ?>"
                       class="text-sm font-bold text-primary hover:underline">v<?= htmlspecialchars((string) $wn['version'], ENT_QUOTES, 'UTF-8') ?></a>
                    <?php if ($wn['date'] !== ''): ?>
                    <span class="text-xs text-on-surface-variant"><?= htmlspecialchars((string) $wn['date'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                    <?php if ($wn['is_security_critical']): ?>
                    <span class="text-xs font-bold text-error border border-error/50 rounded-full px-2 py-0.5"><?= htmlspecialchars(__('changelog.badge.security'), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                    <?php if ($wn['breaking']): ?>
                    <span class="text-xs font-bold text-error border border-error/50 rounded-full px-2 py-0.5"><?= htmlspecialchars(__('changelog.badge.breaking'), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
                <div dir="ltr" lang="en" data-prose class="text-on-surface-variant"><?= $wn['summary_html'] /* MarkdownLite: escape-first renderer */ ?></div>
            </section>
            <?php endforeach; ?>
            <?php if ($whatsNew['total'] > count($whatsNew['releases'])): ?>
            <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('changelog.whatsnew.more', ['count' => (string) ($whatsNew['total'] - count($whatsNew['releases']))]), ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-3 shrink-0">
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/changelog'), ENT_QUOTES, 'UTF-8') ?>"
                   class="text-sm font-bold text-primary hover:underline"><?= htmlspecialchars(__('changelog.whatsnew.cta'), ENT_QUOTES, 'UTF-8') ?></a>
                <button type="button" x-ref="primary" @click="close()"
                        class="px-4 py-2 rounded-lg bg-primary text-on-primary text-sm font-semibold hover:opacity-90 transition">
                    <?= htmlspecialchars(__('changelog.whatsnew.dismiss'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (\App\Lib\DemoMode::enabled()): ?>
    <div class="bg-tertiary/10 text-tertiary border-b border-tertiary/20 px-4 py-2 text-xs font-medium" role="status" data-demo-banner>
        <?= htmlspecialchars(__('demo.banner', ['hours' => (string) \App\Lib\DemoMode::resetHours()]), ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <?php require $contentView; ?>
</main>
</div>

<script>
    // Dismissal is a per-viewer convenience (localStorage): losing it just shows the banner again.
    function updateBanner() {
        return {
            dismissed: false,
            // $root, not $el: inside an @click handler $el is the BUTTON, which has no data-version.
            // A SECURITY banner can never be dismissed, even if the same version was dismissed earlier
            // while it was an ordinary update (the stored value is simply ignored).
            init() {
                if (this.$root.dataset.security === '1') { this.dismissed = false; return; }
                try { this.dismissed = localStorage.getItem('ms_update_dismissed') === this.$root.dataset.version; } catch (e) {}
            },
            dismiss() {
                this.dismissed = true;
                try { localStorage.setItem('ms_update_dismissed', this.$root.dataset.version); } catch (e) {}
            },
        };
    }

    // Dismissing records the acknowledgement on the server (which decides what "seen" means). If the request fails the
    // modal simply comes back on the next dashboard visit: closing is optimistic and never blocks.
    function whatsNewModal() {
        return {
            open: true,
            init() { this.$nextTick(() => { if (this.$refs.primary) { this.$refs.primary.focus({ preventScroll: true }); } }); },
            close() {
                if (!this.open) { return; }
                this.open = false;
                MarbleSend.apiFetch('/api/changelog/whats-new/ack', { method: 'POST', body: JSON.stringify({}) }).catch(() => {});
            },
        };
    }

    function licenseBanner() {
        return {
            variant: null,
            message: '',
            settingsUrl: <?= json_encode(\App\Lib\Url::to('/settings?tab=license'), JSON_THROW_ON_ERROR) ?>,
            async init() {
                try {
                    const license = await MarbleSend.apiFetch('/api/license/status');
                    if (license.dev_bypass) {
                        return;
                    }
                    // Community files run without a licence: no grace countdown, no "blocked" notice for an install that never had one.
                    if (license.installed_edition === 'community') {
                        return;
                    }
                    // A Pro install that is paused (the license is not active) shows the pause notice rendered above instead.
                    if (license.edition === 'community') {
                        return;
                    }
                    if (license.status === 'active' && license.grace_until) {
                        this.variant = 'grace';
                        // The cause decides the wording: the License Server could not confirm the license, or the automatic
                        // check never ran (cron not running), which is not a license problem. No reason: the generic text.
                        const graceTexts = {
                            failed: <?= json_encode(__('license.banner.grace_failed'), JSON_THROW_ON_ERROR) ?>,
                            not_checked: <?= json_encode(__('license.banner.grace_idle'), JSON_THROW_ON_ERROR) ?>,
                        };
                        this.message = (graceTexts[license.grace_reason] || <?= json_encode(__('license.banner.grace'), JSON_THROW_ON_ERROR) ?>)
                            .replace(':until', new Date(license.grace_until).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }));
                    } else if (license.status !== 'active') {
                        this.variant = 'blocked';
                        this.message = <?= json_encode(__('license.banner.blocked'), JSON_THROW_ON_ERROR) ?>;
                    }
                } catch (e) {
                    // Never nag on a transient network failure — checkIfDue()
                    // in the worker already handles the real recheck schedule.
                }
            },
        };
    }
</script>

<div id="toast-container" class="fixed bottom-6 end-6 flex flex-col gap-2 z-50" aria-live="polite"></div>

<?php if (\App\Lib\Auth::checkSession() && \App\Lib\Edition::isCommunity()): ?>
<?php require __DIR__ . '/partials/pro_upsell_modal.php'; ?>
<?php endif; ?>

<script src="<?= htmlspecialchars(\App\Lib\Url::to('/assets/alpine.min.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>
