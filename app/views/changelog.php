<?php
/**
 * Changelog: detailed, buyer-facing release notes (/changelog, session-only).
 *
 * Data comes from GET /api/changelog (cache + bundled notes, never blocks on the vendor) and is refreshed in
 * the background with POST /api/changelog/refresh. Markdown is rendered server-side by MarkdownLite (escape
 * first), so x-html below only ever receives escaped markup. Three list states are separate on purpose:
 * loading, error + retry, and empty. A failed refresh is a notice, never an "empty" list.
 *
 * Expected variables from ChangelogController::index(): $activeNav, $pageTitle, $contentView.
 */
$e = static fn (string $key): string => htmlspecialchars(__($key), ENT_QUOTES, 'UTF-8');
$labels = [
    'update_available' => __('changelog.update_available'),
    'update_security' => __('changelog.update_security'),
    'notice_offline' => __('changelog.notice.offline'),
    'notice_license' => __('changelog.notice.license'),
    'min_php' => __('changelog.min_php'),
    'released' => __('changelog.released'),
    'refreshed' => __('changelog.refreshed'),
    'categories' => [
        'new-features' => __('changelog.category.new_features'),
        'performance' => __('changelog.category.performance'),
        'bug-fixes' => __('changelog.category.bug_fixes'),
        'security' => __('changelog.category.security'),
        'breaking-changes' => __('changelog.category.breaking_changes'),
    ],
];
?>
<style>
    .changelog-prose { font-size: 0.875rem; line-height: 1.65; overflow-wrap: anywhere; }
    .changelog-prose > * + * { margin-top: 0.75rem; }
    .changelog-prose h3, .changelog-prose h4, .changelog-prose h5 { font-weight: 700; margin-top: 1.1rem; }
    .changelog-prose h3 { font-size: 1.05rem; }
    .changelog-prose h4 { font-size: 0.95rem; }
    .changelog-prose h5 { font-size: 0.875rem; opacity: 0.85; }
    .changelog-prose ul, .changelog-prose ol { padding-inline-start: 1.25rem; }
    .changelog-prose ul { list-style: disc; }
    .changelog-prose ol { list-style: decimal; }
    .changelog-prose li + li { margin-top: 0.3rem; }
    .changelog-prose code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.8em; padding: 0.1rem 0.35rem; border-radius: 0.3rem; background: rgba(128, 128, 128, 0.2); }
    .changelog-prose pre { overflow-x: auto; padding: 0.75rem 1rem; border-radius: 0.5rem; background: rgba(128, 128, 128, 0.15); }
    .changelog-prose pre code { padding: 0; background: transparent; }
    .changelog-prose a { color: #adc6ff; text-decoration: underline; }
    html.light .changelog-prose a { color: #005ac2; }
</style>

<div x-data="changelogApp()" x-init="init()" class="flex flex-col gap-6 max-w-4xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold font-display text-on-surface tracking-tight"><?= $e('changelog.title') ?></h1>
            <p class="mt-2 text-sm text-on-surface-variant"><?= $e('changelog.subtitle') ?></p>
        </div>
        <?php $canUpdateNow = \App\Services\ReleaseWatcher::bannerState(true)['can_update'] ?? false; ?>
        <?php /* Server state until the payload arrives, then the payload: a refresh on this page can reveal the button. */ ?>
        <a x-show="data ? data.can_update === true : <?= $canUpdateNow ? 'true' : 'false' ?>" x-cloak
           href="<?= htmlspecialchars(\App\Lib\Url::to('/update'), ENT_QUOTES, 'UTF-8') ?>"
           class="shrink-0 inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-bold text-on-primary shadow-md hover:bg-primary-container"><?= $e('update.cta') ?></a>
        <button type="button" @click="refresh(true)" :disabled="refreshing || loading"
                class="shrink-0 inline-flex items-center justify-center gap-2 rounded-lg border border-outline-variant bg-surface-container-high px-4 py-2 text-sm font-semibold text-on-surface transition-colors hover:bg-surface-bright disabled:cursor-not-allowed disabled:opacity-60">
            <svg class="h-4 w-4" :class="refreshing ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            <span><?= $e('changelog.refresh') ?></span>
        </button>
    </div>

    <template x-if="data">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="rounded-full border border-outline-variant bg-surface-container-highest px-3 py-1 font-semibold text-on-surface-variant">
                <?= $e('changelog.installed_version') ?>: <span class="font-mono text-on-surface" x-text="'v' + data.current_version"></span>
            </span>
            <span x-show="data.latest_version" class="rounded-full border border-outline-variant bg-surface-container-highest px-3 py-1 font-semibold text-on-surface-variant">
                <?= $e('changelog.latest_version') ?>: <span class="font-mono text-on-surface" x-text="'v' + data.latest_version"></span>
            </span>
        </div>
    </template>

    <template x-if="data && data.update_available">
        <div class="rounded-lg border px-4 py-3 text-sm font-semibold"
             :class="data.security_update ? 'border-error/40 bg-error-container/20 text-error' : 'border-primary/30 bg-primary/10 text-primary'"
             role="status" x-text="updateText()"></div>
    </template>

    <template x-if="notice">
        <div class="rounded-lg border border-outline-variant bg-surface-container-high px-4 py-3 text-sm text-on-surface-variant" role="status" x-text="noticeText()"></div>
    </template>

    <template x-if="data && categoriesPresent().length > 1">
        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="<?= $e('changelog.filter.label') ?>">
            <button type="button" @click="filter = ''"
                    :class="filter === '' ? 'border-primary bg-primary/10 text-primary' : 'border-outline-variant bg-surface-container-highest text-on-surface-variant hover:text-on-surface'"
                    class="rounded-full border px-3 py-1 text-xs font-semibold transition-colors"><?= $e('changelog.filter.all') ?></button>
            <template x-for="c in categoriesPresent()" :key="c">
                <button type="button" @click="filter = c"
                        :class="filter === c ? 'border-primary bg-primary/10 text-primary' : 'border-outline-variant bg-surface-container-highest text-on-surface-variant hover:text-on-surface'"
                        class="rounded-full border px-3 py-1 text-xs font-semibold transition-colors" x-text="categoryLabel(c)"></button>
            </template>
        </div>
    </template>

    <template x-if="loading">
        <div class="flex flex-col items-center gap-3 py-16 text-center text-on-surface-variant">
            <svg class="h-8 w-8 animate-spin text-primary" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <p class="text-sm"><?= $e('changelog.loading') ?></p>
        </div>
    </template>

    <template x-if="!loading && loadError">
        <div class="rounded-lg border border-error/40 bg-error-container/20 p-5">
            <p class="font-semibold text-error"><?= $e('changelog.error') ?></p>
            <p class="mt-1 text-sm text-on-surface-variant" x-text="loadError"></p>
            <button type="button" @click="load()" class="mt-4 rounded-lg border border-outline-variant bg-surface-container-high px-4 py-2 text-sm font-semibold text-on-surface hover:bg-surface-bright">
                <?= $e('changelog.retry') ?>
            </button>
        </div>
    </template>

    <template x-if="!loading && !loadError && data && data.releases.length === 0">
        <div class="flex flex-col items-center gap-3 py-16 text-center text-on-surface-variant">
            <svg class="h-12 w-12 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm"><?= $e('changelog.empty') ?></p>
        </div>
    </template>

    <div class="flex flex-col gap-4" x-show="!loading && !loadError && data">
        <template x-for="r in visibleReleases()" :key="r.version">
            <article :id="'v' + r.version" class="rounded-xl border border-outline-variant/60 bg-surface-container p-6 shadow-sm">
                <header class="flex flex-wrap items-center gap-3">
                    <h2 class="text-xl font-bold font-display text-on-surface">
                        <a :href="'#v' + r.version" class="hover:underline" x-text="'v' + r.version"></a>
                    </h2>
                    <span x-show="r.date" class="text-xs text-on-surface-variant" x-text="releasedText(r.date)"></span>
                    <span x-show="r.relation === 'installed'" class="rounded-full border border-secondary/30 bg-secondary/10 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-secondary"><?= $e('changelog.badge.installed') ?></span>
                    <span x-show="r.relation === 'newer'" class="rounded-full border border-primary/30 bg-primary/10 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-primary"><?= $e('changelog.badge.update') ?></span>
                    <span x-show="r.is_security_critical" class="rounded-full border border-error/40 bg-error-container/20 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-error"><?= $e('changelog.badge.security') ?></span>
                    <span x-show="r.breaking" class="rounded-full border border-tertiary/30 bg-tertiary/10 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-tertiary"><?= $e('changelog.badge.breaking') ?></span>
                </header>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <template x-for="c in r.categories" :key="c">
                        <span class="rounded-full border border-outline-variant bg-surface-container-highest px-2.5 py-0.5 text-[11px] font-medium text-on-surface-variant" x-text="categoryLabel(c)"></span>
                    </template>
                    <span x-show="r.min_php_version" class="text-[11px] text-on-surface-variant" x-text="minPhpText(r.min_php_version)"></span>
                </div>

                <div dir="ltr" lang="en" class="changelog-prose mt-4 text-on-surface text-start" x-show="r.summary_html" x-html="r.summary_html"></div>

                <button type="button" @click="toggle(r.version)" :aria-expanded="isOpen(r.version)"
                        class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-primary hover:underline">
                    <svg class="h-4 w-4 transition-transform" :style="isOpen(r.version) ? 'transform: rotate(90deg)' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                    <span x-text="isOpen(r.version) ? <?= htmlspecialchars(json_encode(__('changelog.details.hide'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('changelog.details.show'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>

                <div dir="ltr" lang="en" x-show="isOpen(r.version)" x-cloak class="changelog-prose mt-4 border-t border-outline-variant/60 pt-4 text-on-surface text-start" x-html="r.notes_html"></div>

                <div x-show="isOpen(r.version) && r.sha256" x-cloak class="mt-4 border-t border-outline-variant/60 pt-4">
                    <p class="text-xs font-semibold text-on-surface-variant"><?= $e('changelog.sha256.label') ?></p>
                    <code dir="ltr" class="mt-1 block break-all select-all font-mono text-xs text-on-surface" x-text="r.sha256"></code>
                    <p class="mt-1 text-xs text-on-surface-variant"><?= $e('changelog.sha256.help') ?></p>
                </div>
            </article>
        </template>
    </div>
</div>

<script>
    window.__changelogLabels = <?= json_encode($labels, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function changelogApp() {
        const L = window.__changelogLabels;
        return {
            data: null,
            loading: true,
            loadError: '',
            refreshing: false,
            notice: '',
            filter: '',
            open: {},

            async init() {
                await this.load();
                // Open and scroll to a release linked as /changelog#v1.2.3.
                const hash = window.location.hash;
                if (this.data && /^#v\d+\.\d+\.\d+$/.test(hash)) {
                    this.open[hash.slice(2)] = true;
                    this.$nextTick(() => {
                        const el = document.getElementById(hash.slice(1));
                        if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
                    });
                }
                if (this.data && this.data.stale) {
                    this.refresh(false);
                }
            },

            async load() {
                this.loading = true;
                this.loadError = '';
                try {
                    // Json::success() is not wrapped in an envelope: the response IS the payload.
                    this.setData(await MarbleSend.apiFetch('/api/changelog'));
                    this.markSeen();
                } catch (error) {
                    this.loadError = error.message;
                } finally {
                    this.loading = false;
                }
            },

            async refresh(manual) {
                if (this.refreshing) { return; }
                this.refreshing = true;
                try {
                    const response = await MarbleSend.apiFetch('/api/changelog/refresh', { method: 'POST', body: JSON.stringify({ manual: manual === true }) });
                    this.setData(response);
                    this.notice = response.refresh && !response.refresh.ok ? response.refresh.reason : '';
                    this.markSeen();
                    if (manual && !this.notice) {
                        MarbleSend.toast(L.refreshed, 'success');
                    }
                } catch (error) {
                    this.notice = 'offline';
                } finally {
                    this.refreshing = false;
                }
            },

            setData(payload) {
                this.data = payload;
                // Newest release and anything newer than the installed version start expanded.
                payload.releases.forEach((r, i) => {
                    if (!(r.version in this.open)) { this.open[r.version] = i === 0 || r.relation === 'newer'; }
                });
            },

            markSeen() {
                MarbleSend.apiFetch('/api/changelog/seen', { method: 'POST', body: JSON.stringify({}) })
                    .then(() => { const dot = document.getElementById('changelog-nav-dot'); if (dot) { dot.remove(); } })
                    .catch(() => {});
            },

            visibleReleases() {
                if (!this.data) { return []; }
                return this.filter === '' ? this.data.releases : this.data.releases.filter((r) => r.categories.includes(this.filter));
            },

            categoriesPresent() {
                const seen = new Set();
                this.data.releases.forEach((r) => r.categories.forEach((c) => seen.add(c)));
                return Object.keys(L.categories).filter((c) => seen.has(c));
            },

            categoryLabel(c) { return L.categories[c] || c; },
            isOpen(v) { return !!this.open[v]; },
            toggle(v) { this.open[v] = !this.open[v]; },
            releasedText(date) { return L.released.replace(':date', date); },
            minPhpText(v) { return L.min_php.replace(':version', v); },
            noticeText() { return this.notice === 'license' ? L.notice_license : L.notice_offline; },
            updateText() {
                const t = this.data.security_update ? L.update_security : L.update_available;
                return t.replace(':version', this.data.latest_version);
            },
        };
    }
</script>
