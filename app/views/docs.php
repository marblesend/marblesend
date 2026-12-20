<?php
/**
 * MarbleSend Comprehensive Documentation & Component Encyclopedia (/docs).
 *
 * Publicly accessible knowledge base & operational guide for admin users and hosting operators.
 * Features:
 * - Instant Alpine-powered real-time keyword search & category filters.
 * - Deep permalink anchors for every module, subpage, section, table, card, button, and field.
 * - Interactive UI Anatomy & Component Inspector with live tooltips.
 * - Exhaustive element-by-element technical documentation for:
 *   1. Dashboard (/dashboard)
 *   2. Campaigns (/campaigns, /campaigns/history, /campaigns/:id/report)
 *   3. Contacts (/contacts, /contacts/list, Signup Pages, Autoresponders)
 *   4. Templates (/templates, Starter Layouts, AI Generator, Placeholders)
 *   5. Schedules (/schedules, Calendar, Occurrences, RSS-to-Email)
 *   6. Settings (/settings: SMTP, System, Languages, API Keys, Deliverability, AI, License)
 *   7. Deliverability & Anti-Spam Protocols (SPF, DKIM, DMARC, BIMI)
 *   8. Shared Hosting Troubleshooting & Support Reduction FAQ
 */
?>
<div x-data="docsApp()" class="flex flex-col gap-8 max-w-[1440px] mx-auto pb-20">

    <!-- ═══════════════════════════════════════════════════════════════ -->
    <!-- 1. HERO HEADER & INSTANT SEARCH BAR                             -->
    <!-- ═══════════════════════════════════════════════════════════════ -->
    <header class="relative z-20 rounded-2xl bg-gradient-to-br from-surface-container-high via-surface-container to-surface-container-lowest border border-outline-variant p-4 sm:p-8 lg:p-10 shadow-xl">
        <!-- Background Ambient Glows (isolated in overflow-hidden wrapper so floating dropdowns are not clipped) -->
        <div class="absolute inset-0 rounded-2xl overflow-hidden pointer-events-none">
            <div class="absolute -right-16 -top-16 w-80 h-80 bg-primary/10 rounded-full blur-3xl"></div>
            <div class="absolute -left-16 -bottom-16 w-80 h-80 bg-secondary/10 rounded-full blur-3xl"></div>
        </div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="max-w-3xl">
                <div class="flex items-center gap-2.5 mb-3 flex-wrap">
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-bold uppercase tracking-wider bg-primary/15 text-primary border border-primary/30 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                        <?= htmlspecialchars(__('docs.official_guide'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-semibold bg-surface-container-highest text-on-surface-variant border border-outline-variant/60">
                        <?= htmlspecialchars(__('docs.zero_build_arch'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-semibold bg-secondary/15 text-secondary border border-secondary/30">
                        <?= htmlspecialchars(__('docs.shared_hosting_opt'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold font-display text-white tracking-tight leading-tight mb-2">
                    <?= htmlspecialchars(__('docs.title'), ENT_QUOTES, 'UTF-8') ?><?= htmlspecialchars(__('docs.title_suffix'), ENT_QUOTES, 'UTF-8') ?>
                </h1>
                <p class="text-on-surface-variant text-sm sm:text-base leading-relaxed">
                    <?= htmlspecialchars(__('docs.subtitle'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>

            <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3 lg:shrink-0">
                <?php if (\App\Lib\Auth::checkSession()): ?>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/dashboard'), ENT_QUOTES, 'UTF-8') ?>"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-primary hover:bg-primary-container text-on-primary font-bold text-xs sm:text-sm shadow-lg shadow-primary/20 transition-all active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span><?= htmlspecialchars(__('docs.back_to_app'), ENT_QUOTES, 'UTF-8') ?></span>
                </a>
                <?php else: ?>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/login'), ENT_QUOTES, 'UTF-8') ?>"
                   class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-container text-on-primary font-bold text-xs sm:text-sm shadow-lg shadow-primary/20 transition-all active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    <span><?= htmlspecialchars(__('docs.login_cta'), ENT_QUOTES, 'UTF-8') ?></span>
                </a>
                <?php endif; ?>

                <button type="button" @click="copyAnchorLink('overview')"
                        class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-surface-container-high hover:bg-surface-bright text-on-surface font-semibold text-xs border border-outline-variant transition-all">
                    <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    <span><?= htmlspecialchars(__('docs.share_docs'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>

                <!-- Language Selector Dropdown -->
                <div class="relative" x-data="{ openLang: false }">
                    <button type="button" @click="openLang = !openLang"
                            class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-surface-container-high hover:bg-surface-bright text-on-surface font-semibold text-xs border border-outline-variant transition-all w-full sm:w-auto">
                        <svg class="w-4 h-4 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"/>
                        </svg>
                        <span class="truncate max-w-[140px] text-start"><?= htmlspecialchars(\App\Lib\I18n::SUPPORTED_LANGUAGES[\App\Lib\I18n::locale()]['autonym'] ?? \App\Lib\I18n::locale(), ENT_QUOTES, 'UTF-8') ?></span>
                        <svg class="w-3.5 h-3.5 text-on-surface-variant transition-transform duration-200 shrink-0" :class="openLang ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="openLang" @click.outside="openLang = false" x-cloak
                         :style="document.documentElement.dir === 'rtl' ? 'left: 0; right: auto;' : 'right: 0; left: auto;'"
                         class="absolute mt-2 w-64 max-h-[350px] overflow-y-auto rounded-xl bg-surface-container-highest border border-outline-variant shadow-2xl p-1.5 z-50 text-xs custom-scrollbar">
                        <?php foreach (\App\Lib\I18n::SUPPORTED_LANGUAGES as $code => $meta): ?>
                        <a href="?lang=<?= urlencode($code) ?>"
                           class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg <?= \App\Lib\I18n::locale() === $code ? 'bg-primary text-on-primary font-bold shadow-sm' : 'text-on-surface hover:bg-surface-container-high' ?> transition-colors">
                            <span class="truncate"><?= htmlspecialchars($meta['autonym'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="text-[10px] uppercase font-mono font-semibold px-1.5 py-0.5 rounded shrink-0 <?= \App\Lib\I18n::locale() === $code ? 'bg-white/20 text-white' : 'bg-surface-container text-on-surface-variant' ?>"><?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>

        <!-- Real-Time Search Bar -->
        <div class="relative z-10 mt-6 sm:mt-8 pt-6 border-t border-outline-variant/60 flex flex-col gap-4">
            <div class="relative w-full">
                <span class="absolute inset-y-0 left-3.5 z-10 flex items-center text-on-surface-variant pointer-events-none">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text"
                       x-model="searchQuery"
                       @input.debounce.200ms="filterDocs()"
                       placeholder="<?= htmlspecialchars(__('docs.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                       class="w-full bg-surface-container-lowest/80 backdrop-blur-md border border-outline-variant/80 rounded-xl pl-11 pr-10 py-3 text-sm text-on-surface placeholder:text-on-surface-variant/60 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all">
                <button type="button" x-show="searchQuery" @click="searchQuery = ''; filterDocs()"
                        class="absolute inset-y-0 right-3 flex items-center text-on-surface-variant hover:text-white text-sm">
                    ✕
                </button>
            </div>

            <!-- Category Pills -->
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" @click="setCategory('all')"
                        :class="activeCategory === 'all' ? 'bg-primary text-on-primary font-bold' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                    <?= htmlspecialchars(__('docs.cat.all'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="setCategory('dashboard')"
                        :class="activeCategory === 'dashboard' ? 'bg-primary text-on-primary font-bold' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                    <?= htmlspecialchars(__('docs.cat.dashboard'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="setCategory('campaigns')"
                        :class="activeCategory === 'campaigns' ? 'bg-primary text-on-primary font-bold' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                    <?= htmlspecialchars(__('docs.cat.campaigns'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="setCategory('contacts')"
                        :class="activeCategory === 'contacts' ? 'bg-primary text-on-primary font-bold' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                    <?= htmlspecialchars(__('docs.cat.contacts'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="setCategory('templates')"
                        :class="activeCategory === 'templates' ? 'bg-primary text-on-primary font-bold' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                    <?= htmlspecialchars(__('docs.cat.templates'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="setCategory('schedules')"
                        :class="activeCategory === 'schedules' ? 'bg-primary text-on-primary font-bold' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                    <?= htmlspecialchars(__('docs.cat.schedules'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="setCategory('settings')"
                        :class="activeCategory === 'settings' ? 'bg-primary text-on-primary font-bold' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                    <?= htmlspecialchars(__('docs.cat.settings'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="setCategory('forms')"
                        :class="activeCategory === 'forms' ? 'bg-primary text-on-primary font-bold' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                    <?= htmlspecialchars(__('docs.cat.forms'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="setCategory('troubleshooting')"
                        :class="activeCategory === 'troubleshooting' ? 'bg-primary text-on-primary font-bold' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                    <?= htmlspecialchars(__('docs.cat.troubleshooting'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </div>
    </header>

    <!-- ═══════════════════════════════════════════════════════════════ -->
    <!-- 2. MAIN BROWSER: STICKY SUB-NAV (LEFT) + CONTENT PANES (RIGHT)   -->
    <!-- ═══════════════════════════════════════════════════════════════ -->
    <div class="grid grid-cols-12 gap-8 items-start">

        <!-- ───────────────────────────────────────────────────────────── -->
        <!-- LEFT COLUMN: STICKY TOC NAVIGATION (3 Cols on Desktop)        -->
        <!-- ───────────────────────────────────────────────────────────── -->
        <aside class="hidden lg:block lg:col-span-3 sticky top-6 space-y-4">
            <div class="p-4 rounded-2xl bg-surface-container border border-outline-variant shadow-lg max-h-[calc(100vh-3rem)] overflow-y-auto custom-scrollbar">
                <div class="flex items-center justify-between pb-3 mb-3 border-b border-outline-variant/60">
                    <span class="text-xs font-mono uppercase font-bold tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('docs.toc.title'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container-high text-primary font-bold"><?= htmlspecialchars(__('docs.toc.modules_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <nav class="flex flex-col gap-1 text-xs">
                    <!-- Overview -->
                    <div>
                        <a href="#overview"
                           class="px-2.5 py-1.5 rounded-lg text-on-surface-variant hover:text-white hover:bg-surface-container-high font-medium transition-all flex items-center justify-between">
                            <span class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-primary/70"></span>
                                <?= htmlspecialchars(__('docs.toc.arch'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="text-[10px] font-mono text-on-surface-variant/70"><?= htmlspecialchars(__('docs.toc.core_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                        <div class="pl-4 mt-1 space-y-0.5 flex flex-col">
                            <a href="#overview-runtime" class="py-1 text-on-surface-variant hover:text-primary transition-colors"><?= htmlspecialchars(__('docs.toc.arch_runtime'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#overview-security" class="py-1 text-on-surface-variant hover:text-primary transition-colors"><?= htmlspecialchars(__('docs.toc.arch_security'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#overview-database" class="py-1 text-on-surface-variant hover:text-primary transition-colors"><?= htmlspecialchars(__('docs.toc.arch_database'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#overview-crypto" class="py-1 text-on-surface-variant hover:text-primary transition-colors"><?= htmlspecialchars(__('docs.toc.arch_crypto'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#overview-worker" class="py-1 text-on-surface-variant hover:text-primary transition-colors"><?= htmlspecialchars(__('docs.toc.arch_worker'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#overview-specs" class="py-1 text-on-surface-variant hover:text-primary transition-colors"><?= htmlspecialchars(__('docs.toc.arch_specs'), ENT_QUOTES, 'UTF-8') ?></a>
                        </div>
                    </div>

                    <!-- 1. Dashboard -->
                    <div class="mt-2 pt-2 border-t border-outline-variant/30">
                        <a href="#dashboard"
                           class="px-2.5 py-1.5 rounded-lg font-bold text-white hover:bg-surface-container-high flex items-center justify-between transition-all">
                            <span class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.toc.m1'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="text-[10px] font-mono text-on-surface-variant">/dashboard</span>
                        </a>
                        <div class="pl-4 mt-1 space-y-0.5 flex flex-col">
                            <a href="#dashboard-kpi" class="py-1 text-on-surface-variant hover:text-primary transition-colors"><?= htmlspecialchars(__('docs.toc.m1_1'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#dashboard-operations" class="py-1 text-on-surface-variant hover:text-primary transition-colors"><?= htmlspecialchars(__('docs.toc.m1_2'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#dashboard-growth-chart" class="py-1 text-on-surface-variant hover:text-primary transition-colors"><?= htmlspecialchars(__('docs.toc.m1_3'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#dashboard-activity-feed" class="py-1 text-on-surface-variant hover:text-primary transition-colors"><?= htmlspecialchars(__('docs.m1_4.feed_title'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#dashboard-recent-activity" class="py-1 text-on-surface-variant hover:text-primary transition-colors"><?= htmlspecialchars(__('docs.m1_4.table_title'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#dashboard-deliverability-banner" class="py-1 text-on-surface-variant hover:text-primary transition-colors"><?= htmlspecialchars(__('docs.toc.m1_5'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#dashboard-quick-shortcuts" class="py-1 text-on-surface-variant hover:text-primary transition-colors"><?= htmlspecialchars(__('docs.toc.m1_6'), ENT_QUOTES, 'UTF-8') ?></a>
                        </div>
                    </div>

                    <!-- 2. Campaigns -->
                    <div class="mt-2 pt-2 border-t border-outline-variant/30">
                        <a href="#campaigns"
                           class="px-2.5 py-1.5 rounded-lg font-bold text-white hover:bg-surface-container-high flex items-center justify-between transition-all">
                            <span class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.toc.m2'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="text-[10px] font-mono text-on-surface-variant">/campaigns</span>
                        </a>
                        <div class="pl-4 mt-1 space-y-0.5 flex flex-col">
                            <a href="#campaigns-live-monitor" class="py-1 text-on-surface-variant hover:text-secondary transition-colors"><?= htmlspecialchars(__('docs.toc.m2_1'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#campaigns-recipient-selector" class="py-1 text-on-surface-variant hover:text-secondary transition-colors"><?= htmlspecialchars(__('docs.toc.m2_2'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#campaigns-composer" class="py-1 text-on-surface-variant hover:text-secondary transition-colors"><?= htmlspecialchars(__('docs.toc.m2_3'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#campaigns-preflight" class="py-1 text-on-surface-variant hover:text-secondary transition-colors"><?= htmlspecialchars(__('docs.toc.m2_4'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#campaigns-test-send" class="py-1 text-on-surface-variant hover:text-secondary transition-colors"><?= htmlspecialchars(__('docs.toc.m2_5'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#campaigns-utm" class="py-1 text-on-surface-variant hover:text-secondary transition-colors"><?= htmlspecialchars(__('docs.toc.m2_6'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#campaigns-history" class="py-1 text-on-surface-variant hover:text-secondary transition-colors"><?= htmlspecialchars(__('docs.toc.m2_7'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#campaigns-report" class="py-1 text-on-surface-variant hover:text-secondary transition-colors"><?= htmlspecialchars(__('docs.toc.m2_8'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#campaigns-report-geoip" class="pl-2 py-0.5 text-[11px] text-secondary/80 hover:text-secondary transition-colors">↳ <?= htmlspecialchars(__('docs.toc.m2_8_geoip'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#campaigns-ab-split-test" class="py-1 text-on-surface-variant hover:text-secondary transition-colors"><?= htmlspecialchars(__('docs.toc.m2_10'), ENT_QUOTES, 'UTF-8') ?></a>
                        </div>
                    </div>

                    <!-- 3. Contacts -->
                    <div class="mt-2 pt-2 border-t border-outline-variant/30">
                        <a href="#contacts"
                           class="px-2.5 py-1.5 rounded-lg font-bold text-white hover:bg-surface-container-high flex items-center justify-between transition-all">
                            <span class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-tertiary"></span>
                                <?= htmlspecialchars(__('docs.toc.m3'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="text-[10px] font-mono text-on-surface-variant">/contacts</span>
                        </a>
                        <div class="pl-4 mt-1 space-y-0.5 flex flex-col">
                            <a href="#contacts-status-lifecycle" class="py-1 text-on-surface-variant hover:text-tertiary transition-colors"><?= htmlspecialchars(__('docs.toc.m3_1'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#contacts-filters-table" class="py-1 text-on-surface-variant hover:text-tertiary transition-colors"><?= htmlspecialchars(__('docs.toc.m3_2'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#contacts-drawer" class="py-1 text-on-surface-variant hover:text-tertiary transition-colors"><?= htmlspecialchars(__('docs.toc.m3_3'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#contacts-import" class="py-1 text-on-surface-variant hover:text-tertiary transition-colors"><?= htmlspecialchars(__('docs.toc.m3_4'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#contacts-signup-pages" class="py-1 text-on-surface-variant hover:text-tertiary transition-colors"><?= htmlspecialchars(__('docs.toc.m3_5'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#contacts-autoresponders" class="py-1 text-on-surface-variant hover:text-tertiary transition-colors"><?= htmlspecialchars(__('docs.toc.m3_6'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#contacts-bulk-manage" class="py-1 text-on-surface-variant hover:text-tertiary transition-colors"><?= htmlspecialchars(__('docs.toc.m3_7'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#contacts-gdpr" class="py-1 text-on-surface-variant hover:text-tertiary transition-colors"><?= htmlspecialchars(__('docs.toc.m3_8'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#contacts-rules-engine" class="py-1 text-on-surface-variant hover:text-tertiary transition-colors"><?= htmlspecialchars(__('docs.toc.m3_9'), ENT_QUOTES, 'UTF-8') ?></a>
                        </div>
                    </div>

                    <!-- 4. Templates -->
                    <div class="mt-2 pt-2 border-t border-outline-variant/30">
                        <a href="#templates"
                           class="px-2.5 py-1.5 rounded-lg font-bold text-white hover:bg-surface-container-high flex items-center justify-between transition-all">
                            <span class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.toc.m4'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="text-[10px] font-mono text-on-surface-variant">/templates</span>
                        </a>
                        <div class="pl-4 mt-1 space-y-0.5 flex flex-col">
                            <a href="#templates-library" class="py-1 text-on-surface-variant hover:text-[#f59e0b] transition-colors"><?= htmlspecialchars(__('docs.toc.m4_1'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#templates-starter-layouts" class="py-1 text-on-surface-variant hover:text-[#f59e0b] transition-colors"><?= htmlspecialchars(__('docs.toc.m4_2'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#templates-editor" class="py-1 text-on-surface-variant hover:text-[#f59e0b] transition-colors"><?= htmlspecialchars(__('docs.toc.m4_3'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#templates-sandboxed-preview" class="py-1 text-on-surface-variant hover:text-[#f59e0b] transition-colors"><?= htmlspecialchars(__('docs.toc.m4_4'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#templates-placeholders" class="py-1 text-on-surface-variant hover:text-[#f59e0b] transition-colors"><?= htmlspecialchars(__('docs.toc.m4_5'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#templates-test-send" class="py-1 text-on-surface-variant hover:text-[#f59e0b] transition-colors"><?= htmlspecialchars(__('docs.toc.m4_6'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#templates-ai-assistant" class="py-1 text-on-surface-variant hover:text-[#f59e0b] transition-colors"><?= htmlspecialchars(__('docs.toc.m4_7'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#templates-ai-subjects" class="py-1 text-on-surface-variant hover:text-[#f59e0b] transition-colors"><?= htmlspecialchars(__('docs.toc.m4_8'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#templates-news-posts" class="py-1 text-on-surface-variant hover:text-[#f59e0b] transition-colors"><?= htmlspecialchars(__('docs.toc.m4_9'), ENT_QUOTES, 'UTF-8') ?></a>
                        </div>
                    </div>

                    <!-- 5. Schedules -->
                    <div class="mt-2 pt-2 border-t border-outline-variant/30">
                        <a href="#schedules"
                           class="px-2.5 py-1.5 rounded-lg font-bold text-white hover:bg-surface-container-high flex items-center justify-between transition-all">
                            <span class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#ec4899]"></span>
                                <?= htmlspecialchars(__('docs.toc.m5'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="text-[10px] font-mono text-on-surface-variant">/schedules</span>
                        </a>
                        <div class="pl-4 mt-1 space-y-0.5 flex flex-col">
                            <a href="#schedules-calendar-view" class="py-1 text-on-surface-variant hover:text-[#ec4899] transition-colors"><?= htmlspecialchars(__('docs.toc.m5_1'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#schedules-cadence-engine" class="py-1 text-on-surface-variant hover:text-[#ec4899] transition-colors"><?= htmlspecialchars(__('docs.toc.m5_2'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#schedules-rss-automation" class="py-1 text-on-surface-variant hover:text-[#ec4899] transition-colors"><?= htmlspecialchars(__('docs.toc.m5_3'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#schedules-dynamic-audience" class="py-1 text-on-surface-variant hover:text-[#ec4899] transition-colors"><?= htmlspecialchars(__('docs.toc.m5_4'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#schedules-occurrences" class="py-1 text-on-surface-variant hover:text-[#ec4899] transition-colors"><?= htmlspecialchars(__('docs.toc.m5_5'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#schedules-run-now" class="py-1 text-on-surface-variant hover:text-[#ec4899] transition-colors"><?= htmlspecialchars(__('docs.toc.m5_6'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#schedules-worker-locking" class="py-1 text-on-surface-variant hover:text-[#ec4899] transition-colors"><?= htmlspecialchars(__('docs.toc.m5_7'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#schedules-optimization-tips" class="py-1 text-on-surface-variant hover:text-[#ec4899] transition-colors"><?= htmlspecialchars(__('docs.toc.m5_8'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#schedules-news-posts" class="py-1 text-on-surface-variant hover:text-[#ec4899] transition-colors"><?= htmlspecialchars(__('docs.toc.m5_9'), ENT_QUOTES, 'UTF-8') ?></a>
                        </div>
                    </div>

                    <!-- 6. Settings -->
                    <div class="mt-2 pt-2 border-t border-outline-variant/30">
                        <a href="#settings"
                           class="px-2.5 py-1.5 rounded-lg font-bold text-white hover:bg-surface-container-high flex items-center justify-between transition-all">
                            <span class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#8b5cf6]"></span>
                                <?= htmlspecialchars(__('docs.toc.m6'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="text-[10px] font-mono text-on-surface-variant">/settings</span>
                        </a>
                        <div class="pl-4 mt-1 space-y-0.5 flex flex-col">
                            <a href="#settings-smtp-profiles" class="py-1 text-on-surface-variant hover:text-[#8b5cf6] transition-colors"><?= htmlspecialchars(__('docs.toc.m6_1'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-byo-providers" class="pl-2 py-0.5 text-[11px] text-emerald-400 hover:text-white transition-colors">↳ <?= htmlspecialchars(__('docs.toc.m6_1_byo_providers'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-ses-relay" class="pl-2 py-0.5 text-[11px] text-amber-400/80 hover:text-amber-300 transition-colors">↳ <?= htmlspecialchars(__('docs.toc.m6_1_ses'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-ses-rules" class="pl-2 py-0.5 text-[11px] text-amber-400/80 hover:text-amber-300 transition-colors">↳ <?= htmlspecialchars(__('docs.toc.m6_1_rules'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-ses-dkim-guide" class="pl-2 py-0.5 text-[11px] text-cyan-400/80 hover:text-cyan-300 transition-colors">↳ <?= htmlspecialchars(__('docs.toc.m6_1_dkim'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-system-worker" class="py-1 text-on-surface-variant hover:text-[#8b5cf6] transition-colors"><?= htmlspecialchars(__('docs.toc.m6_2'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-account-theme" class="py-1 text-on-surface-variant hover:text-[#8b5cf6] transition-colors"><?= htmlspecialchars(__('docs.toc.m6_3'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-account-2fa" class="pl-2 py-0.5 text-[11px] text-[#8b5cf6]/80 hover:text-[#8b5cf6] transition-colors">↳ <?= htmlspecialchars(__('docs.toc.m6_3_2fa'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-account-turnstile" class="pl-2 py-0.5 text-[11px] text-[#8b5cf6]/80 hover:text-[#8b5cf6] transition-colors">↳ <?= htmlspecialchars(__('docs.toc.m6_3_ts'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-account-passkeys" class="pl-2 py-0.5 text-[11px] text-[#8b5cf6]/80 hover:text-[#8b5cf6] transition-colors">↳ <?= htmlspecialchars(__('docs.toc.m6_3_pk'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-api-keys" class="py-1 text-on-surface-variant hover:text-[#8b5cf6] transition-colors"><?= htmlspecialchars(__('docs.toc.m6_4'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-webhooks" class="py-1 text-on-surface-variant hover:text-[#8b5cf6] transition-colors"><?= htmlspecialchars(__('docs.toc.m6_5'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-deliverability" class="py-1 text-on-surface-variant hover:text-[#8b5cf6] transition-colors"><?= htmlspecialchars(__('docs.toc.m6_6'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-ai-providers" class="py-1 text-on-surface-variant hover:text-[#8b5cf6] transition-colors"><?= htmlspecialchars(__('docs.toc.m6_7'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-ai-default-model" class="pl-2 py-0.5 text-[11px] text-[#8b5cf6]/80 hover:text-[#8b5cf6] transition-colors">↳ <?= htmlspecialchars(__('docs.toc.m6_7_default'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-ai-credits" class="pl-2 py-0.5 text-[11px] text-[#8b5cf6]/80 hover:text-[#8b5cf6] transition-colors">↳ <?= htmlspecialchars(__('docs.toc.m6_7_credits'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-ai-configured-providers" class="pl-2 py-0.5 text-[11px] text-[#8b5cf6]/80 hover:text-[#8b5cf6] transition-colors">↳ <?= htmlspecialchars(__('docs.toc.m6_7_providers'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#settings-license" class="py-1 text-on-surface-variant hover:text-[#8b5cf6] transition-colors"><?= htmlspecialchars(__('docs.toc.m6_8'), ENT_QUOTES, 'UTF-8') ?></a>
                        </div>
                    </div>

                    <!-- 7. FAQ & Troubleshooting -->
                    <div class="mt-2 pt-2 border-t border-outline-variant/30">
                        <a href="#troubleshooting-faq"
                           class="px-2.5 py-1.5 rounded-lg font-bold text-white hover:bg-surface-container-high flex items-center justify-between transition-all">
                            <span class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.toc.faq'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="text-[10px] font-mono text-on-surface-variant"><?= htmlspecialchars(__('docs.toc.support_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                        <div class="pl-4 mt-1 space-y-0.5 flex flex-col">
                            <a href="#faq-dashboard" class="py-1 text-on-surface-variant hover:text-error transition-colors"><?= htmlspecialchars(__('docs.toc.faq_1'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#faq-campaigns" class="py-1 text-on-surface-variant hover:text-error transition-colors"><?= htmlspecialchars(__('docs.toc.faq_2'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#faq-contacts" class="py-1 text-on-surface-variant hover:text-error transition-colors"><?= htmlspecialchars(__('docs.toc.faq_3'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#faq-templates" class="py-1 text-on-surface-variant hover:text-error transition-colors"><?= htmlspecialchars(__('docs.toc.faq_4'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#faq-schedules" class="py-1 text-on-surface-variant hover:text-error transition-colors"><?= htmlspecialchars(__('docs.toc.faq_5'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#faq-settings" class="py-1 text-on-surface-variant hover:text-error transition-colors"><?= htmlspecialchars(__('docs.toc.faq_6'), ENT_QUOTES, 'UTF-8') ?></a>
                        </div>
                    </div>

                    <!-- 8. WordPress & Forms Integration -->
                    <div class="mt-2 pt-2 border-t border-outline-variant/30">
                        <a href="#wordpress-forms"
                           class="px-2.5 py-1.5 rounded-lg font-bold text-white hover:bg-surface-container-high flex items-center justify-between transition-all">
                            <span class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#06b6d4]"></span>
                                <?= htmlspecialchars(__('docs.toc.m8'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="text-[10px] font-mono text-on-surface-variant"><?= htmlspecialchars(__('docs.toc.m8_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                        <div class="pl-4 mt-1 space-y-0.5 flex flex-col">
                            <a href="#forms-prerequisite" class="py-1 text-cyan-400 font-medium hover:underline transition-colors flex items-center gap-1">
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span><?= htmlspecialchars(__('docs.toc.m8_prereq'), ENT_QUOTES, 'UTF-8') ?></span>
                            </a>
                            <a href="#forms-architecture" class="py-1 text-on-surface-variant hover:text-[#06b6d4] transition-colors"><?= htmlspecialchars(__('docs.toc.m8_1'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#forms-queue-resilience" class="py-1 text-on-surface-variant hover:text-[#06b6d4] transition-colors"><?= htmlspecialchars(__('docs.toc.m8_2'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#forms-marblesend" class="py-1 text-on-surface-variant hover:text-[#06b6d4] transition-colors"><?= htmlspecialchars(__('docs.toc.m8_3'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#forms-wpforms" class="py-1 text-on-surface-variant hover:text-[#06b6d4] transition-colors"><?= htmlspecialchars(__('docs.toc.m8_4'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#forms-cf7" class="py-1 text-on-surface-variant hover:text-[#06b6d4] transition-colors"><?= htmlspecialchars(__('docs.toc.m8_5'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#forms-fluent" class="py-1 text-on-surface-variant hover:text-[#06b6d4] transition-colors"><?= htmlspecialchars(__('docs.toc.m8_6'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#forms-formidable" class="py-1 text-on-surface-variant hover:text-[#06b6d4] transition-colors"><?= htmlspecialchars(__('docs.toc.m8_7'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#forms-forminator" class="py-1 text-on-surface-variant hover:text-[#06b6d4] transition-colors"><?= htmlspecialchars(__('docs.toc.m8_8'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#forms-tag-automation" class="py-1 text-on-surface-variant hover:text-[#06b6d4] transition-colors"><?= htmlspecialchars(__('docs.toc.m8_9'), ENT_QUOTES, 'UTF-8') ?></a>
                            <a href="#forms-troubleshooting" class="py-1 text-on-surface-variant hover:text-[#06b6d4] transition-colors"><?= htmlspecialchars(__('docs.toc.m8_10'), ENT_QUOTES, 'UTF-8') ?></a>
                        </div>
                    </div>
                </nav>
            </div>
        </aside>

        <!-- ───────────────────────────────────────────────────────────── -->
        <!-- RIGHT COLUMN: DOCUMENTATION CONTENT PANES (9 Cols on Desktop) -->
        <!-- ───────────────────────────────────────────────────────────── -->
        <div class="col-span-12 lg:col-span-9 space-y-12 min-w-0">

            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- SECTION 0: ARCHITECTURE & ZERO-BUILD FOUNDATION             -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- SECTION 0: ARCHITECTURE & ZERO-BUILD FOUNDATION             -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <section id="overview" class="p-6 sm:p-8 rounded-2xl bg-surface-container border border-outline-variant shadow-lg space-y-8">
                <div class="flex items-center justify-between border-b border-outline-variant/60 pb-5 flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 rounded-xl bg-primary/15 text-primary">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[11px] font-mono font-bold uppercase text-primary tracking-wider"><?= htmlspecialchars(__('docs.toc.core_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 class="text-2xl sm:text-3xl font-bold font-display text-white"><?= htmlspecialchars(__('docs.arch.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="text-xs text-on-surface-variant font-mono mt-0.5"><?= htmlspecialchars(__('docs.arch.sub'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <button type="button" @click="copyAnchorLink('overview')" class="text-xs text-primary font-mono hover:underline">#overview</button>
                </div>

                <p class="text-sm text-on-surface-variant leading-relaxed">
                    <?= htmlspecialchars(__('docs.arch.desc'), ENT_QUOTES, 'UTF-8') ?>
                </p>

                <!-- High-Level Architecture Highlight Cards (4 Cards) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50">
                        <span class="text-[11px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.arch.card1_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                        <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch.card1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                        <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50">
                        <span class="text-[11px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.arch.card2_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                        <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch.card2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                        <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50">
                        <span class="text-[11px] font-mono text-tertiary font-bold uppercase"><?= htmlspecialchars(__('docs.arch.card3_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                        <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch.card3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                        <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50">
                        <span class="text-[11px] font-mono text-[#f59e0b] font-bold uppercase"><?= htmlspecialchars(__('docs.arch.card4_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                        <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch.card4_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                        <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>

                <!-- 0.1 Zero-Build Hosting & Runtime Philosophy -->
                <div id="overview-runtime" class="pt-6 border-t border-outline-variant/40 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.arch_01.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.arch_01.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('overview-runtime')" class="text-xs text-primary font-mono hover:underline shrink-0 ml-3">#overview-runtime</button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-primary/50 transition-colors">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="p-1.5 rounded-lg bg-primary/10 text-primary">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                                    </svg>
                                </span>
                                <h4 class="text-xs font-bold font-mono uppercase tracking-wider text-white"><?= htmlspecialchars(__('docs.arch_01.card1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            </div>
                            <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.arch_01.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-secondary/50 transition-colors">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="p-1.5 rounded-lg bg-secondary/10 text-secondary">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>
                                    </svg>
                                </span>
                                <h4 class="text-xs font-bold font-mono uppercase tracking-wider text-white"><?= htmlspecialchars(__('docs.arch_01.card2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            </div>
                            <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.arch_01.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-tertiary/50 transition-colors">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="p-1.5 rounded-lg bg-tertiary/10 text-tertiary">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                </span>
                                <h4 class="text-xs font-bold font-mono uppercase tracking-wider text-white"><?= htmlspecialchars(__('docs.arch_01.card3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            </div>
                            <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.arch_01.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 0.2 Security Perimeter & Directory Isolation -->
                <div id="overview-security" class="pt-6 border-t border-outline-variant/40 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.arch_02.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.arch_02.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('overview-security')" class="text-xs text-primary font-mono hover:underline shrink-0 ml-3">#overview-security</button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-primary/50 transition-colors">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="p-1.5 rounded-lg bg-primary/10 text-primary">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </span>
                                <h4 class="text-xs font-bold font-mono uppercase tracking-wider text-white"><?= htmlspecialchars(__('docs.arch_02.card1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            </div>
                            <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.arch_02.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-secondary/50 transition-colors">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="p-1.5 rounded-lg bg-secondary/10 text-secondary">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                </span>
                                <h4 class="text-xs font-bold font-mono uppercase tracking-wider text-white"><?= htmlspecialchars(__('docs.arch_02.card2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            </div>
                            <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.arch_02.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-tertiary/50 transition-colors">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="p-1.5 rounded-lg bg-tertiary/10 text-tertiary">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
                                    </svg>
                                </span>
                                <h4 class="text-xs font-bold font-mono uppercase tracking-wider text-white"><?= htmlspecialchars(__('docs.arch_02.card3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            </div>
                            <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.arch_02.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 0.3 Zero-ORM Database & PDO Prepared Statements -->
                <div id="overview-database" class="pt-6 border-t border-outline-variant/40 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.arch_03.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.arch_03.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('overview-database')" class="text-xs text-primary font-mono hover:underline shrink-0 ml-3">#overview-database</button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-primary/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-primary tracking-wider">IMMUNITY</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_03.card1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_03.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-secondary/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-secondary tracking-wider">PERFORMANCE</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_03.card2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_03.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-tertiary/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-tertiary tracking-wider">IDEMPOTENCY</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_03.card3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_03.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-[#f59e0b]/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-[#f59e0b] tracking-wider">SINGLE-TENANT</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_03.card4_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_03.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 0.4 At-Rest Encryption & Cryptographic Standards -->
                <div id="overview-crypto" class="pt-6 border-t border-outline-variant/40 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.arch_04.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.arch_04.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('overview-crypto')" class="text-xs text-primary font-mono hover:underline shrink-0 ml-3">#overview-crypto</button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-primary/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-primary tracking-wider">AES-256-GCM</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_04.card1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_04.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-secondary/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-secondary tracking-wider">RANDOM_BYTES()</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_04.card2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_04.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-tertiary/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-tertiary tracking-wider">SECRETS CATALOG</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_04.card3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_04.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-[#f59e0b]/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-[#f59e0b] tracking-wider">MASTER KEY ISOLATION</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_04.card4_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_04.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-primary/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-primary tracking-wider">SHOWN ONCE</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_04.card5_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_04.card5_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-secondary/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-secondary tracking-wider">SETUP TOKEN</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_04.card6_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_04.card6_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 0.5 Dual-Worker Engine & Concurrency Safety -->
                <div id="overview-worker" class="pt-6 border-t border-outline-variant/40 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.arch_05.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.arch_05.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('overview-worker')" class="text-xs text-primary font-mono hover:underline shrink-0 ml-3">#overview-worker</button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-primary/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-primary tracking-wider">UNIFIED RUNNER</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_05.card1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_05.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-secondary/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-secondary tracking-wider">CLI & WEB-CRON</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_05.card2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_05.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-tertiary/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-tertiary tracking-wider">ATOMIC CLAIM</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_05.card3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_05.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/50 hover:border-[#f59e0b]/50 transition-colors">
                            <span class="text-[10px] font-mono font-bold uppercase text-[#f59e0b] tracking-wider">HEARTBEAT RECOVERY</span>
                            <h4 class="text-sm font-bold text-white mt-1"><?= htmlspecialchars(__('docs.arch_05.card4_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.arch_05.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 0.6 Server Requirements & Hosting Compatibility Matrix -->
                <div id="overview-specs" class="pt-6 border-t border-outline-variant/40 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.arch_06.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.arch_06.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('overview-specs')" class="text-xs text-primary font-mono hover:underline shrink-0 ml-3">#overview-specs</button>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-outline-variant/60">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-surface-container-low font-mono uppercase text-on-surface-variant">
                                <tr>
                                    <th class="p-3.5"><?= htmlspecialchars(__('docs.arch_06.th_component'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="p-3.5"><?= htmlspecialchars(__('docs.arch_06.th_requirement'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="p-3.5"><?= htmlspecialchars(__('docs.arch_06.th_recommended'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="p-3.5"><?= htmlspecialchars(__('docs.arch_06.th_notes'), ENT_QUOTES, 'UTF-8') ?></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/30 text-on-surface">
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.arch_06.r1_comp'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 font-mono text-primary"><?= htmlspecialchars(__('docs.arch_06.r1_req'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 font-mono text-secondary"><?= htmlspecialchars(__('docs.arch_06.r1_rec'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.arch_06.r1_notes'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.arch_06.r2_comp'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 font-mono text-primary"><?= htmlspecialchars(__('docs.arch_06.r2_req'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 font-mono text-secondary"><?= htmlspecialchars(__('docs.arch_06.r2_rec'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.arch_06.r2_notes'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.arch_06.r3_comp'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 font-mono text-primary text-[11px]"><?= htmlspecialchars(__('docs.arch_06.r3_req'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-secondary"><?= htmlspecialchars(__('docs.arch_06.r3_rec'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.arch_06.r3_notes'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.arch_06.r4_comp'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-primary"><?= htmlspecialchars(__('docs.arch_06.r4_req'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-secondary"><?= htmlspecialchars(__('docs.arch_06.r4_rec'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.arch_06.r4_notes'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.arch_06.r5_comp'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 font-mono text-primary"><?= htmlspecialchars(__('docs.arch_06.r5_req'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 font-mono text-secondary"><?= htmlspecialchars(__('docs.arch_06.r5_rec'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.arch_06.r5_notes'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.arch_06.r6_comp'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-primary"><?= htmlspecialchars(__('docs.arch_06.r6_req'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-secondary"><?= htmlspecialchars(__('docs.arch_06.r6_rec'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.arch_06.r6_notes'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Tested Hosting Control Panels Callout -->
                    <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant/60 flex items-start gap-3.5">
                        <div class="p-2 rounded-lg bg-secondary/15 text-secondary shrink-0 mt-0.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-xs font-bold font-mono uppercase tracking-wider text-white"><?= htmlspecialchars(__('docs.arch_06.hosting_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.arch_06.hosting_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- MODULE 1: DASHBOARD OVERVIEW                                -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <section id="dashboard" class="p-6 sm:p-8 rounded-2xl bg-surface-container border border-outline-variant shadow-lg space-y-8">
                <div class="flex items-center justify-between border-b border-outline-variant/60 pb-5 flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 rounded-xl bg-primary/15 text-primary">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[11px] font-mono font-bold uppercase text-primary tracking-wider"><?= htmlspecialchars(__('docs.m1.badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 class="text-2xl sm:text-3xl font-bold font-display text-white"><?= htmlspecialchars(__('docs.m1.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m1.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <button type="button" @click="copyAnchorLink('dashboard')" class="text-xs text-primary font-mono hover:underline">#dashboard</button>
                </div>

                <!-- Interactive UI Inspector for Dashboard (8 Cards) -->
                <div class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/80">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-bold text-white flex items-center gap-2">
                            <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <span><?= htmlspecialchars(__('docs.insp.title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </h3>
                        <span class="text-[11px] font-mono text-on-surface-variant"><?= htmlspecialchars(__('docs.insp.hint'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div @click="inspect('dashboard-sent')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-primary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.insp.sent_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.insp.sent_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.insp.sent_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('dashboard-opened')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-secondary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.insp.opened_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.insp.opened_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.insp.opened_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('dashboard-clicked')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-tertiary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-tertiary font-bold uppercase"><?= htmlspecialchars(__('docs.insp.clicked_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.insp.clicked_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.insp.clicked_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('dashboard-unsubs')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-error cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-error font-bold uppercase"><?= htmlspecialchars(__('docs.insp.unsubs_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.insp.unsubs_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.insp.unsubs_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('dashboard-worker')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-primary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.insp.worker_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.insp.worker_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.insp.worker_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('dashboard-chart')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-secondary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.insp.chart_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.insp.chart_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.insp.chart_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('dashboard-table')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-tertiary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-tertiary font-bold uppercase"><?= htmlspecialchars(__('docs.insp.table_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.insp.table_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.insp.table_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('dashboard-deliverability')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#f59e0b] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#f59e0b] font-bold uppercase"><?= htmlspecialchars(__('docs.insp.banner_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.insp.banner_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.insp.banner_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <!-- Inspector Drawer Detail -->
                    <div x-show="inspectedElement" x-cloak class="mt-4 p-4 rounded-xl bg-surface-container-lowest border border-primary/40 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-primary uppercase font-mono" x-text="inspectedElement?.title"></span>
                            <button type="button" @click="inspectedElement = null" class="text-on-surface-variant hover:text-white">✕</button>
                        </div>
                        <p class="text-on-surface" x-text="inspectedElement?.desc"></p>
                        <div class="pt-2 border-t border-outline-variant/40 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.db_impact'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="font-mono text-white mt-0.5" x-text="inspectedElement?.db"></p>
                            </div>
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.support_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-secondary mt-0.5" x-text="inspectedElement?.tip"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 1.1 KPI Cards Deep Dive -->
                <div id="dashboard-kpi" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m1_1.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('dashboard-kpi')" class="text-xs text-primary font-mono hover:underline">#dashboard-kpi</button>
                    </div>
                    <div class="overflow-x-auto rounded-xl border border-outline-variant/60">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-surface-container-low font-mono uppercase text-on-surface-variant">
                                <tr>
                                    <th class="p-3.5"><?= htmlspecialchars(__('docs.m1_1.th_elem'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="p-3.5"><?= htmlspecialchars(__('docs.m1_1.th_calc'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="p-3.5"><?= htmlspecialchars(__('docs.m1_1.th_mean'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="p-3.5"><?= htmlspecialchars(__('docs.m1_1.th_rat'), ENT_QUOTES, 'UTF-8') ?></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/30 text-on-surface">
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.m1_1.r1_elem'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 font-mono text-on-surface-variant"><?= htmlspecialchars(__('docs.m1_1.r1_calc'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5"><?= htmlspecialchars(__('docs.m1_1.r1_mean'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.m1_1.r1_rat'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.m1_1.r2_elem'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 font-mono text-on-surface-variant"><?= htmlspecialchars(__('docs.m1_1.r2_calc'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5"><?= htmlspecialchars(__('docs.m1_1.r2_mean'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.m1_1.r2_rat'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.m1_1.r3_elem'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 font-mono text-on-surface-variant"><?= htmlspecialchars(__('docs.m1_1.r3_calc'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5"><?= htmlspecialchars(__('docs.m1_1.r3_mean'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.m1_1.r3_rat'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.m1_1.r4_elem'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 font-mono text-on-surface-variant"><?= htmlspecialchars(__('docs.m1_1.r4_calc'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5"><?= htmlspecialchars(__('docs.m1_1.r4_mean'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.m1_1.r4_rat'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- 4 Technical Detail Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-primary flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m1_1.card_sent_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_1.card_sent_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-secondary flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m1_1.card_opened_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_1.card_opened_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-tertiary flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                                <?= htmlspecialchars(__('docs.m1_1.card_clicked_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_1.card_clicked_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-error flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.m1_1.card_unsubs_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_1.card_unsubs_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- 1.2 Operations & Worker Heartbeat -->
                <div id="dashboard-operations" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m1_2.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('dashboard-operations')" class="text-xs text-primary font-mono hover:underline">#dashboard-operations</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m1_2.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-secondary flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                                <?= htmlspecialchars(__('docs.m1_2.active_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_2.active_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-error flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.m1_2.inactive_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_2.inactive_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    </div>

                    <!-- 4 Operational Mechanics Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-white flex items-center gap-2">
                                <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                                <?= htmlspecialchars(__('docs.m1_2.contacts_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_2.contacts_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-white flex items-center gap-2">
                                <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                                <?= htmlspecialchars(__('docs.m1_2.campaigns_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_2.campaigns_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-white flex items-center gap-2">
                                <svg class="w-4 h-4 text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <?= htmlspecialchars(__('docs.m1_2.schedule_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_2.schedule_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-white flex items-center gap-2">
                                <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                <?= htmlspecialchars(__('docs.m1_2.worker_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_2.worker_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- 1.3 Campaign Growth Visualizer -->
                <div id="dashboard-growth-chart" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m1_3.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('dashboard-growth-chart')" class="text-xs text-primary font-mono hover:underline">#dashboard-growth-chart</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m1_3.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <?= htmlspecialchars(__('docs.m1_3.feature1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m1_3.feature1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                                <?= htmlspecialchars(__('docs.m1_3.feature2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m1_3.feature2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <?= htmlspecialchars(__('docs.m1_3.feature3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m1_3.feature3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 1.4 Live Sending & Heartbeat Activity Feed -->
                <div id="dashboard-activity-feed" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m1_4.feed_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('dashboard-activity-feed')" class="text-xs text-primary font-mono hover:underline">#dashboard-activity-feed</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m1_4.feed_desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60 flex flex-col justify-between gap-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-secondary/15 text-secondary border border-secondary/30 w-fit">
                                <?= htmlspecialchars(__('campaigns.status.completed'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed font-mono">
                                status = 'completed'
                            </p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60 flex flex-col justify-between gap-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-primary/15 text-primary border border-primary/30 animate-pulse w-fit">
                                <?= htmlspecialchars(__('campaigns.status.sending'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed font-mono">
                                status = 'sending'
                            </p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60 flex flex-col justify-between gap-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-error/15 text-error border border-error/30 w-fit">
                                <?= htmlspecialchars(__('campaigns.status.failed'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed font-mono">
                                status = 'failed'
                            </p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60 flex flex-col justify-between gap-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-surface-container-highest text-on-surface-variant border border-outline-variant/40 w-fit">
                                <?= htmlspecialchars(__('campaigns.status.draft'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed font-mono">
                                status = 'draft'
                            </p>
                        </div>
                    </div>
                </div>

                <!-- 1.5 Recent Broadcasts & Delivery Audit Table -->
                <div id="dashboard-recent-activity" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m1_4.table_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('dashboard-recent-activity')" class="text-xs text-primary font-mono hover:underline">#dashboard-recent-activity</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m1_4.table_desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m1_4.card1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m1_4.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m1_4.card2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m1_4.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m1_4.card3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m1_4.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 1.6 Deliverability Health Check Banner -->
                <div id="dashboard-deliverability-banner" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m1_5.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('dashboard-deliverability-banner')" class="text-xs text-primary font-mono hover:underline">#dashboard-deliverability-banner</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m1_5.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-secondary flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m1_5.smtp_ready_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_5.smtp_ready_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-error flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.m1_5.smtp_missing_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_5.smtp_missing_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    </div>
                    <div class="pt-1">
                        <a href="#settings-deliverability" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-primary/10 hover:bg-primary/20 text-primary text-xs font-semibold border border-primary/30 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <span><?= htmlspecialchars(__('docs.m1_5.cross_ref_cta'), ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                    </div>
                </div>

                <!-- 1.7 Quick Action Shortcuts & Workflow Automation -->
                <div id="dashboard-quick-shortcuts" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m1_6.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('dashboard-quick-shortcuts')" class="text-xs text-primary font-mono hover:underline">#dashboard-quick-shortcuts</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m1_6.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-white flex items-center gap-2">
                                <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <?= htmlspecialchars(__('docs.m1_6.card1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_6.card1_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant">
                            <h4 class="text-sm font-bold text-white flex items-center gap-2">
                                <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <?= htmlspecialchars(__('docs.m1_6.card2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-xs text-on-surface-variant mt-2 leading-relaxed">
                                <?= htmlspecialchars(__('docs.m1_6.card2_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- MODULE 2: CAMPAIGN MANAGER & ANALYTICS                      -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <section id="campaigns" class="p-6 sm:p-8 rounded-2xl bg-surface-container border border-outline-variant shadow-lg space-y-8">
                <div class="flex items-center justify-between border-b border-outline-variant/60 pb-5 flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 rounded-xl bg-secondary/15 text-secondary">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[11px] font-mono font-bold uppercase text-secondary tracking-wider"><?= htmlspecialchars(__('docs.m2.badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 class="text-2xl sm:text-3xl font-bold font-display text-white"><?= htmlspecialchars(__('docs.m2.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m2.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <button type="button" @click="copyAnchorLink('campaigns')" class="text-xs text-secondary font-mono hover:underline">#campaigns</button>
                </div>

                <!-- Interactive UI Inspector for Campaigns (8 Cards) -->
                <div class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/80">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-bold text-white flex items-center gap-2">
                            <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <span><?= htmlspecialchars(__('docs.cmpinsp.title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </h3>
                        <span class="text-[11px] font-mono text-on-surface-variant"><?= htmlspecialchars(__('docs.cmpinsp.hint'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div @click="inspect('campaigns-monitor')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-secondary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.cmpinsp.mon_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cmpinsp.mon_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cmpinsp.mon_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('campaigns-audience')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-primary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.cmpinsp.aud_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cmpinsp.aud_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cmpinsp.aud_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('campaigns-composer')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#f59e0b] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#f59e0b] font-bold uppercase"><?= htmlspecialchars(__('docs.cmpinsp.comp_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cmpinsp.comp_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cmpinsp.comp_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('campaigns-preflight')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-error cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-error font-bold uppercase"><?= htmlspecialchars(__('docs.cmpinsp.pref_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cmpinsp.pref_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cmpinsp.pref_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('campaigns-testsend')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-secondary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.cmpinsp.test_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cmpinsp.test_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cmpinsp.test_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('campaigns-utm')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-primary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.cmpinsp.utm_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cmpinsp.utm_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cmpinsp.utm_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('campaigns-history')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-tertiary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-tertiary font-bold uppercase"><?= htmlspecialchars(__('docs.cmpinsp.hist_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cmpinsp.hist_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cmpinsp.hist_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('campaigns-report')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#ec4899] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#ec4899] font-bold uppercase"><?= htmlspecialchars(__('docs.cmpinsp.rep_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cmpinsp.rep_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cmpinsp.rep_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <!-- Inspector Drawer Detail -->
                    <div x-show="inspectedElement && inspectedElement.tip" x-cloak class="mt-4 p-4 rounded-xl bg-surface-container-lowest border border-secondary/40 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-secondary uppercase font-mono" x-text="inspectedElement?.title"></span>
                            <button type="button" @click="inspectedElement = null" class="text-on-surface-variant hover:text-white">✕</button>
                        </div>
                        <p class="text-on-surface" x-text="inspectedElement?.desc"></p>
                        <div class="pt-2 border-t border-outline-variant/40 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.db_impact'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="font-mono text-white mt-0.5" x-text="inspectedElement?.db"></p>
                            </div>
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.support_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-secondary mt-0.5" x-text="inspectedElement?.tip"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2.1 Live Campaign Monitor Banner -->
                <div id="campaigns-live-monitor" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m2_1.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('campaigns-live-monitor')" class="text-xs text-primary font-mono hover:underline">#campaigns-live-monitor</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m2_1.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <!-- Static replica of the real banner in app/views/campaigns.php (#campaigns-live-monitor), sample data only -->
                    <div class="bg-surface-container-low border border-outline-variant rounded-xl p-5 overflow-hidden relative shadow-lg" aria-label="<?= htmlspecialchars(__('docs.m2_1.title'), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="flex flex-col lg:flex-row gap-6 relative z-10">
                            <div class="flex-1 space-y-4">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 flex-wrap">
                                        <h4 class="text-xl font-bold text-white tracking-tight">Summer Launch Newsletter</h4>
                                        <span class="flex items-center gap-1.5 px-3 py-0.5 text-xs font-bold rounded-full border uppercase bg-secondary-container/20 text-secondary border-secondary/30">
                                            <svg class="w-3.5 h-3.5 animate-spin-custom" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                            <span><?= htmlspecialchars(__('campaigns.status.sending'), ENT_QUOTES, 'UTF-8') ?></span>
                                        </span>
                                    </div>
                                    <div class="text-left sm:text-right">
                                        <p class="text-2xl sm:text-3xl font-mono font-bold text-primary">74% <span class="text-xs font-normal text-outline font-sans"><?= htmlspecialchars(__('campaigns.monitor.complete_suffix'), ENT_QUOTES, 'UTF-8') ?></span></p>
                                        <p class="text-xs font-mono text-outline"><?= htmlspecialchars(str_replace([':sent', ':total'], ['7,420', '10,000'], __('campaigns.monitor.emails_progress')), ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                </div>
                                <div class="h-3 w-full bg-surface-container-highest rounded-full flex overflow-hidden shadow-inner">
                                    <div class="h-full bg-secondary-container" style="width:74.2%"></div>
                                    <div class="h-full bg-tertiary-container/60" style="width:0.4%"></div>
                                    <div class="h-full bg-error-container" style="width:0.1%"></div>
                                    <div class="h-full bg-outline-variant" style="width:25.3%"></div>
                                </div>
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
                                <div class="bg-surface-container p-3 rounded-lg border border-outline-variant">
                                    <p class="text-[11px] text-outline uppercase tracking-wider font-semibold mb-1"><?= htmlspecialchars(__('campaigns.stat_queued'), ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="text-xl font-mono font-bold text-white">2,528</p>
                                </div>
                                <div class="bg-surface-container p-3 rounded-lg border border-outline-variant">
                                    <p class="text-[11px] text-outline uppercase tracking-wider font-semibold mb-1"><?= htmlspecialchars(__('campaigns.stat_processing'), ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="text-xl font-mono font-bold text-tertiary">40</p>
                                </div>
                                <div class="bg-surface-container p-3 rounded-lg border border-outline-variant">
                                    <p class="text-[11px] text-outline uppercase tracking-wider font-semibold mb-1"><?= htmlspecialchars(__('campaigns.stat_success'), ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="text-xl font-mono font-bold text-secondary">7,420</p>
                                </div>
                                <div class="bg-surface-container p-3 rounded-lg border border-outline-variant">
                                    <p class="text-[11px] text-outline uppercase tracking-wider font-semibold mb-1"><?= htmlspecialchars(__('campaigns.stat_failed'), ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="text-xl font-mono font-bold text-error">12</p>
                                </div>
                                </div>
                            </div>
                            <div class="w-full lg:w-80 bg-surface-container-highest/50 rounded-lg border border-outline-variant p-3.5 flex flex-col justify-between">
                                <div>
                                    <h5 class="text-xs font-bold uppercase tracking-widest text-outline mb-2.5 flex items-center justify-between">
                                        <span><?= htmlspecialchars(__('campaigns.monitor.recent_events_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="text-[10px] text-error font-mono font-normal"><?= htmlspecialchars(__('campaigns.monitor.realtime_status_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </h5>
                                    <div class="space-y-2">
                                    <div class="text-[11px] font-mono py-1.5 border-b border-outline-variant/30 flex items-center justify-between gap-2">
                                        <span class="text-on-surface truncate">ana.wijaya@example.com</span>
                                        <span class="text-[10px] shrink-0 font-semibold px-1.5 py-0.5 rounded text-secondary bg-secondary/10">Delivered</span>
                                    </div>
                                    <div class="text-[11px] font-mono py-1.5 border-b border-outline-variant/30 flex items-center justify-between gap-2">
                                        <span class="text-on-surface truncate">budi.santoso@example.org</span>
                                        <span class="text-[10px] shrink-0 font-semibold px-1.5 py-0.5 rounded text-secondary bg-secondary/10">Delivered</span>
                                    </div>
                                    <div class="text-[11px] font-mono py-1.5 border-b border-outline-variant/30 flex items-center justify-between gap-2">
                                        <span class="text-on-surface truncate">chen.li@example.net</span>
                                        <span class="text-[10px] shrink-0 font-semibold px-1.5 py-0.5 rounded text-error bg-error/10">550 5.1.1 User unknown</span>
                                    </div>
                                    <div class="text-[11px] font-mono py-1.5 border-b border-outline-variant/30 flex items-center justify-between gap-2">
                                        <span class="text-on-surface truncate">dewi.lestari@example.com</span>
                                        <span class="text-[10px] shrink-0 font-semibold px-1.5 py-0.5 rounded text-secondary bg-secondary/10">Delivered</span>
                                    </div>
                                    <div class="text-[11px] font-mono py-1.5 border-b border-outline-variant/30 flex items-center justify-between gap-2">
                                        <span class="text-on-surface truncate">eko.prasetyo@example.org</span>
                                        <span class="text-[10px] shrink-0 font-semibold px-1.5 py-0.5 rounded text-tertiary bg-tertiary/10"><?= htmlspecialchars(__('campaigns.stat_processing'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    </div>
                                </div>
                                <div class="pt-2 mt-2 border-t border-outline-variant/30 flex justify-end">
                                    <span class="text-xs text-primary font-semibold flex items-center gap-1">
                                        <span><?= htmlspecialchars(__('campaigns.monitor.view_full_report_btn'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m2_1.card1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_1.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m2_1.card2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_1.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-primary/10 border border-primary/20 text-xs text-on-surface space-y-1">
                        <span class="font-mono text-[10px] uppercase font-bold text-primary tracking-wider"><?= htmlspecialchars(__('docs.m2_1.badge'), ENT_QUOTES, 'UTF-8') ?> NOTE</span>
                        <p class="text-on-surface-variant"><?= htmlspecialchars(__('docs.m2_1.worker_note'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>

                <!-- 2.2 Recipient Selector & Tag Filters -->
                <div id="campaigns-recipient-selector" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m2_2.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('campaigns-recipient-selector')" class="text-xs text-primary font-mono hover:underline">#campaigns-recipient-selector</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m2_2.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="p-4 rounded-xl bg-secondary/10 border border-secondary/30 text-xs space-y-2">
                        <h4 class="font-bold text-secondary flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <span><?= htmlspecialchars(__('docs.m2_2.guarantee_title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </h4>
                        <p class="text-on-surface-variant leading-relaxed break-words">
                            <?= htmlspecialchars(__('docs.m2_2.guarantee_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_2.card1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_2.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_2.card2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_2.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_2.card3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_2.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_2.card_exclude_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_2.card_exclude_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-4 rounded-xl bg-primary/10 border border-primary/30 text-xs space-y-2">
                        <h4 class="font-bold text-primary"><?= htmlspecialchars(__('docs.m2_2.groups_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.m2_2.groups_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.m2_2.groups_targets'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>

                <!-- 2.3 Campaign Composer & Split Editor Modes -->
                <div id="campaigns-composer" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m2_3.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('campaigns-composer')" class="text-xs text-primary font-mono hover:underline">#campaigns-composer</button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_3.mode1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_3.mode1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_3.mode2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_3.mode2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_3.mode3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_3.mode3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_3.tokens_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_3.tokens_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_3.viewport_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_3.viewport_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_3.cycler_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_3.cycler_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 2.4 The 6-Point Automated Preflight Safety Check -->
                <div id="campaigns-preflight" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m2_4.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('campaigns-preflight')" class="text-xs text-primary font-mono hover:underline">#campaigns-preflight</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m2_4.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="overflow-x-auto rounded-xl border border-outline-variant/60">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-surface-container-low font-mono uppercase text-on-surface-variant">
                                <tr>
                                    <th class="p-3.5"><?= htmlspecialchars(__('docs.m2_4.th_check'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="p-3.5"><?= htmlspecialchars(__('docs.m2_4.th_sev'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="p-3.5"><?= htmlspecialchars(__('docs.m2_4.th_rule'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="p-3.5"><?= htmlspecialchars(__('docs.m2_4.th_cons'), ENT_QUOTES, 'UTF-8') ?></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/30 text-on-surface">
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.m2_4.c1_name'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5"><span class="px-2 py-0.5 rounded bg-error/15 text-error font-mono font-bold"><?= htmlspecialchars(__('docs.m2_4.c1_sev'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="p-3.5"><?= htmlspecialchars(__('docs.m2_4.c1_rule'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.m2_4.c1_cons'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.m2_4.c2_name'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5"><span class="px-2 py-0.5 rounded bg-error/15 text-error font-mono font-bold"><?= htmlspecialchars(__('docs.m2_4.c2_sev'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="p-3.5"><?= htmlspecialchars(__('docs.m2_4.c2_rule'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.m2_4.c2_cons'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.m2_4.c3_name'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5"><span class="px-2 py-0.5 rounded bg-error/15 text-error font-mono font-bold"><?= htmlspecialchars(__('docs.m2_4.c3_sev'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="p-3.5"><?= htmlspecialchars(__('docs.m2_4.c3_rule'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.m2_4.c3_cons'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.m2_4.c4_name'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5"><span class="px-2 py-0.5 rounded bg-error/15 text-error font-mono font-bold"><?= htmlspecialchars(__('docs.m2_4.c4_sev'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="p-3.5"><?= htmlspecialchars(__('docs.m2_4.c4_rule'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.m2_4.c4_cons'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.m2_4.c5_name'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5"><span class="px-2 py-0.5 rounded bg-[#f59e0b]/15 text-[#f59e0b] font-mono font-bold"><?= htmlspecialchars(__('docs.m2_4.c5_sev'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="p-3.5"><?= htmlspecialchars(__('docs.m2_4.c5_rule'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.m2_4.c5_cons'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.m2_4.c6_name'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5"><span class="px-2 py-0.5 rounded bg-primary/15 text-primary font-mono font-bold"><?= htmlspecialchars(__('docs.m2_4.c6_sev'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="p-3.5"><?= htmlspecialchars(__('docs.m2_4.c6_rule'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.m2_4.c6_cons'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.m2_4.c7_name'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5"><span class="px-2 py-0.5 rounded bg-[#f59e0b]/15 text-[#f59e0b] font-mono font-bold"><?= htmlspecialchars(__('docs.m2_4.c7_sev'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="p-3.5"><?= htmlspecialchars(__('docs.m2_4.c7_rule'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.m2_4.c7_cons'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3.5 font-bold text-white"><?= htmlspecialchars(__('docs.m2_4.c8_name'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5"><span class="px-2 py-0.5 rounded bg-error/15 text-error font-mono font-bold"><?= htmlspecialchars(__('docs.m2_4.c8_sev'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="p-3.5"><?= htmlspecialchars(__('docs.m2_4.c8_rule'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 text-on-surface-variant"><?= htmlspecialchars(__('docs.m2_4.c8_cons'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 text-xs space-y-1">
                        <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_4.summary_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.m2_4.summary_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 text-xs space-y-1">
                        <h4 class="font-bold text-primary flex items-center gap-2">
                            <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                            <span><?= htmlspecialchars(__('docs.m2_4.link_scanner_title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </h4>
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.m2_4.link_scanner_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>

                <!-- 2.5 Test Send Diagnostic & Pre-Launch Review Modal -->
                <div id="campaigns-test-send" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m2_5.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('campaigns-test-send')" class="text-xs text-primary font-mono hover:underline">#campaigns-test-send</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m2_5.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_5.card1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_5.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_5.card2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_5.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 2.6 Automated UTM Query Injection & Link Tracking Engine -->
                <div id="campaigns-utm" class="space-y-4">
                    <div id="campaigns-auto-resend" class="pt-0"></div>
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m2_6.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('campaigns-utm')" class="text-xs text-primary font-mono hover:underline">#campaigns-utm</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m2_6.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-[10px] font-mono uppercase text-primary font-bold">PIPELINE 01</span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_6.step1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_6.step1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-[10px] font-mono uppercase text-secondary font-bold">PIPELINE 02</span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_6.step2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_6.step2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-[10px] font-mono uppercase text-[#f59e0b] font-bold">PIPELINE 03</span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_6.step3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_6.step3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 text-xs space-y-1">
                        <h4 class="font-bold text-white flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-[#f59e0b]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span><?= htmlspecialchars(__('docs.m2_6.exempt_title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </h4>
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.m2_6.exempt_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>

                <!-- 2.7 Complete Broadcast History & Portfolio (/campaigns/history) -->
                <div id="campaigns-history" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m2_7.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('campaigns-history')" class="text-xs text-primary font-mono hover:underline">#campaigns-history</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m2_7.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_7.card1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_7.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_7.card2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_7.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_7.card3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_7.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 2.8 Post-Campaign Deep Analytics & Unopened Resend (/campaigns/:id/report) -->
                <div id="campaigns-report" class="space-y-4">
                    <div id="campaigns-report-unopened" class="pt-0"></div>
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m2_8.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('campaigns-report')" class="text-xs text-primary font-mono hover:underline">#campaigns-report</button>
                    </div>
                    <div class="p-3 rounded-xl bg-primary/10 border border-primary/30 text-xs">
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.groups.resend'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m2_8.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase">KPI METRICS</span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_8.kpi_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_8.kpi_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase">TEMPORAL CLUSTERS</span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_8.hourly_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_8.hourly_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="text-[10px] font-mono text-[#ec4899] font-bold uppercase">ENGAGEMENT RECOVERY</span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_8.resend_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_8.resend_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="text-[10px] font-mono text-tertiary font-bold uppercase"><?= htmlspecialchars(__('docs.tags.dynamic_segmentation'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_8.group_create_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_8.group_create_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="text-[10px] font-mono text-[#f59e0b] font-bold uppercase"><?= htmlspecialchars(__('docs.tags.dispatch_control'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_8.cancel_resend_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_8.cancel_resend_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="text-[10px] font-mono text-cyan-400 font-bold uppercase"><?= htmlspecialchars(__('docs.tags.live_telemetry'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_8.telemetry_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_8.telemetry_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div id="campaigns-report-geoip" class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="text-[10px] font-mono text-emerald-400 font-bold uppercase"><?= htmlspecialchars(__('docs.tags.on_premises_geoip'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_8.geoip_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_8.geoip_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="text-[10px] font-mono text-purple-400 font-bold uppercase"><?= htmlspecialchars(__('docs.tags.live_engagement'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_8.stream_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m2_8.stream_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 2.10 Native A/B Split Testing & Automated Winner Rollout (/campaigns) -->
                <div id="campaigns-ab-split-test" class="space-y-4">
                    <div id="campaigns-ab-test" class="pt-0"></div>
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m2_10.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="copyAnchorLink('campaigns-ab-split-test')" class="text-xs text-primary font-mono hover:underline">#campaigns-ab-split-test</button>
                            <span class="text-on-surface-variant/40">|</span>
                            <button type="button" @click="copyAnchorLink('campaigns-ab-test')" class="text-xs text-on-surface-variant/60 font-mono hover:underline">#campaigns-ab-test</button>
                        </div>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m2_10.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <!-- 4-Step Sample-to-Winner Execution Pipeline -->
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3">
                        <div class="space-y-1">
                            <h4 class="text-xs font-bold font-mono uppercase tracking-wider text-secondary flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <span><?= htmlspecialchars(__('docs.m2_10.pipeline_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            </h4>
                            <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m2_10.pipeline_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs pt-1">
                            <div class="p-3.5 rounded-lg bg-surface-container border border-outline-variant/40 space-y-1.5">
                                <span class="text-[10px] font-mono uppercase text-primary font-bold"><?= htmlspecialchars(__('docs.tags.stage_01'), ENT_QUOTES, 'UTF-8') ?></span>
                                <h5 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_10.step1_title'), ENT_QUOTES, 'UTF-8') ?></h5>
                                <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m2_10.step1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-3.5 rounded-lg bg-surface-container border border-outline-variant/40 space-y-1.5">
                                <span class="text-[10px] font-mono uppercase text-secondary font-bold"><?= htmlspecialchars(__('docs.tags.stage_02'), ENT_QUOTES, 'UTF-8') ?></span>
                                <h5 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_10.step2_title'), ENT_QUOTES, 'UTF-8') ?></h5>
                                <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m2_10.step2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-3.5 rounded-lg bg-surface-container border border-outline-variant/40 space-y-1.5">
                                <span class="text-[10px] font-mono uppercase text-tertiary font-bold"><?= htmlspecialchars(__('docs.tags.stage_03'), ENT_QUOTES, 'UTF-8') ?></span>
                                <h5 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_10.step3_title'), ENT_QUOTES, 'UTF-8') ?></h5>
                                <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m2_10.step3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-3.5 rounded-lg bg-surface-container border border-outline-variant/40 space-y-1.5">
                                <span class="text-[10px] font-mono uppercase text-emerald-400 font-bold"><?= htmlspecialchars(__('docs.tags.stage_04'), ENT_QUOTES, 'UTF-8') ?></span>
                                <h5 class="font-bold text-white"><?= htmlspecialchars(__('docs.m2_10.step4_title'), ENT_QUOTES, 'UTF-8') ?></h5>
                                <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m2_10.step4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- 3 Operational Deep Dives Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs pt-1">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-1.5">
                            <span class="text-[10px] font-mono uppercase text-primary font-bold"><?= htmlspecialchars(__('docs.tags.real_time_telemetry'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_10.arena_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m2_10.arena_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-1.5">
                            <span class="text-[10px] font-mono uppercase text-secondary font-bold"><?= htmlspecialchars(__('docs.tags.marketer_command'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_10.override_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m2_10.override_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-1.5">
                            <span class="text-[10px] font-mono uppercase text-tertiary font-bold"><?= htmlspecialchars(__('docs.tags.granular_audit'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h4 class="font-bold text-white mt-1"><?= htmlspecialchars(__('docs.m2_10.filter_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m2_10.filter_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
            </section>

            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- MODULE 3: CONTACTS HUB & GROWTH TOOLS                       -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <section id="contacts" class="p-6 sm:p-8 rounded-2xl bg-surface-container border border-outline-variant shadow-lg space-y-8">
                <div class="flex items-center justify-between border-b border-outline-variant/60 pb-5 flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 rounded-xl bg-tertiary/15 text-tertiary">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[11px] font-mono font-bold uppercase text-tertiary tracking-wider"><?= htmlspecialchars(__('docs.m3.badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 class="text-2xl sm:text-3xl font-bold font-display text-white"><?= htmlspecialchars(__('docs.m3.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m3.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <button type="button" @click="copyAnchorLink('contacts')" class="text-xs text-tertiary font-mono hover:underline">#contacts</button>
                </div>

                <!-- Interactive UI Inspector for Contacts (8 Cards) -->
                <div class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/80">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-bold text-white flex items-center gap-2">
                            <svg class="w-4 h-4 text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <span><?= htmlspecialchars(__('docs.cinsp.title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </h3>
                        <span class="text-[11px] font-mono text-on-surface-variant"><?= htmlspecialchars(__('docs.cinsp.hint'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div @click="inspect('contacts-state')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-tertiary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-tertiary font-bold uppercase"><?= htmlspecialchars(__('docs.cinsp.state_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cinsp.state_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cinsp.state_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('contacts-filters')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-primary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.cinsp.filter_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cinsp.filter_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cinsp.filter_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('contacts-drawer')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-secondary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.cinsp.drawer_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cinsp.drawer_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cinsp.drawer_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('contacts-import')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#f59e0b] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#f59e0b] font-bold uppercase"><?= htmlspecialchars(__('docs.cinsp.import_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cinsp.import_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cinsp.import_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('contacts-signup')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-primary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.cinsp.signup_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cinsp.signup_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cinsp.signup_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('contacts-auto')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-secondary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.cinsp.auto_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cinsp.auto_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cinsp.auto_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('contacts-bulk')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-tertiary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-tertiary font-bold uppercase"><?= htmlspecialchars(__('docs.cinsp.bulk_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cinsp.bulk_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cinsp.bulk_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('contacts-gdpr')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-error cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-error font-bold uppercase"><?= htmlspecialchars(__('docs.cinsp.gdpr_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.cinsp.gdpr_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.cinsp.gdpr_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <!-- Inspector Drawer Detail -->
                    <div x-show="inspectedElement && inspectedElement.tip" x-cloak class="mt-4 p-4 rounded-xl bg-surface-container-lowest border border-tertiary/40 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-tertiary uppercase font-mono" x-text="inspectedElement?.title"></span>
                            <button type="button" @click="inspectedElement = null" class="text-on-surface-variant hover:text-white">✕</button>
                        </div>
                        <p class="text-on-surface" x-text="inspectedElement?.desc"></p>
                        <div class="pt-2 border-t border-outline-variant/40 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.db_impact'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="font-mono text-white mt-0.5" x-text="inspectedElement?.db"></p>
                            </div>
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.support_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-secondary mt-0.5" x-text="inspectedElement?.tip"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3.1 4-State Subscriber State Machine -->
                <div id="contacts-status-lifecycle" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m3_1.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_1.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('contacts-status-lifecycle')" class="text-xs text-tertiary font-mono hover:underline shrink-0 ml-3">#contacts-status-lifecycle</button>
                    </div>

                    <!-- 4 State Badges Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-secondary/40">
                            <span class="px-2 py-0.5 rounded-full bg-secondary/15 text-secondary font-mono font-bold">active</span>
                            <h4 class="text-sm font-bold text-white mt-2"><?= htmlspecialchars(__('docs.m3_1.s1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m3_1.s1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-primary/40">
                            <span class="px-2 py-0.5 rounded-full bg-primary/15 text-primary font-mono font-bold">pending</span>
                            <h4 class="text-sm font-bold text-white mt-2"><?= htmlspecialchars(__('docs.m3_1.s2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m3_1.s2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-tertiary/40">
                            <span class="px-2 py-0.5 rounded-full bg-tertiary/15 text-tertiary font-mono font-bold">unsubscribed</span>
                            <h4 class="text-sm font-bold text-white mt-2"><?= htmlspecialchars(__('docs.m3_1.s3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m3_1.s3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-error/40">
                            <span class="px-2 py-0.5 rounded-full bg-error/15 text-error font-mono font-bold">suppressed</span>
                            <h4 class="text-sm font-bold text-white mt-2"><?= htmlspecialchars(__('docs.m3_1.s4_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m3_1.s4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <!-- State Machine Lifecycle Transition Matrix Table -->
                    <div class="overflow-x-auto rounded-xl border border-outline-variant/60">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-surface-container-high border-b border-outline-variant/60 font-mono text-on-surface-variant uppercase">
                                    <th class="p-3 font-semibold"><?= htmlspecialchars(__('docs.m3_1.th_state'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="p-3 font-semibold"><?= htmlspecialchars(__('docs.m3_1.th_trigger'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="p-3 font-semibold"><?= htmlspecialchars(__('docs.m3_1.th_dest'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="p-3 font-semibold"><?= htmlspecialchars(__('docs.m3_1.th_impact'), ENT_QUOTES, 'UTF-8') ?></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/30 font-sans">
                                <tr>
                                    <td class="p-3 font-mono font-bold text-secondary"><?= htmlspecialchars(__('docs.m3_1.r1_state'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3 text-on-surface"><?= htmlspecialchars(__('docs.m3_1.r1_trigger'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3 font-mono font-bold text-tertiary"><?= htmlspecialchars(__('docs.m3_1.r1_dest'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3 text-on-surface-variant"><?= htmlspecialchars(__('docs.m3_1.r1_impact'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3 font-mono font-bold text-secondary"><?= htmlspecialchars(__('docs.m3_1.r2_state'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3 text-on-surface"><?= htmlspecialchars(__('docs.m3_1.r2_trigger'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3 font-mono font-bold text-error"><?= htmlspecialchars(__('docs.m3_1.r2_dest'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3 text-on-surface-variant"><?= htmlspecialchars(__('docs.m3_1.r2_impact'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3 font-mono font-bold text-primary"><?= htmlspecialchars(__('docs.m3_1.r3_state'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3 text-on-surface"><?= htmlspecialchars(__('docs.m3_1.r3_trigger'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3 font-mono font-bold text-secondary"><?= htmlspecialchars(__('docs.m3_1.r3_dest'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3 text-on-surface-variant"><?= htmlspecialchars(__('docs.m3_1.r3_impact'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <td class="p-3 font-mono font-bold text-error"><?= htmlspecialchars(__('docs.m3_1.r4_state'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3 text-on-surface"><?= htmlspecialchars(__('docs.m3_1.r4_trigger'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3 font-mono font-bold text-secondary"><?= htmlspecialchars(__('docs.m3_1.r4_dest'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3 text-on-surface-variant"><?= htmlspecialchars(__('docs.m3_1.r4_impact'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Single ENUM Architecture Guard Note -->
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 flex items-start gap-3">
                        <svg class="w-5 h-5 text-primary shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div class="space-y-1 text-xs">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_1.note_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.m3_1.note_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 3.2 Real-Time Filters, Search & Table Mechanics -->
                <div id="contacts-filters-table" class="space-y-4 pt-6 border-t border-outline-variant/40">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m3_2.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_2.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('contacts-filters-table')" class="text-xs text-tertiary font-mono hover:underline shrink-0 ml-3">#contacts-filters-table</button>
                    </div>
                    <div class="p-3 rounded-xl bg-primary/10 border border-primary/30 text-xs">
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.groups.contacts_filter'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-tertiary/50 transition-colors">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_2.card1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_2.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-primary/50 transition-colors">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_2.card2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_2.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-secondary/50 transition-colors">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_2.card3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_2.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <!-- Action Shortcuts row -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs pt-1">
                        <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/40">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_2.act1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m3_2.act1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/40">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_2.act2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m3_2.act2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/40">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_2.act3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m3_2.act3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 3.3 Detail Drawer & Legal Consent Audit Telemetry -->
                <div id="contacts-drawer" class="space-y-4 pt-6 border-t border-outline-variant/40">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m3_3.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_3.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('contacts-drawer')" class="text-xs text-tertiary font-mono hover:underline shrink-0 ml-3">#contacts-drawer</button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="p-1.5 rounded-lg bg-primary/10 text-primary inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_3.t1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m3_3.t1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="p-1.5 rounded-lg bg-secondary/10 text-secondary inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_3.t2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m3_3.t2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="p-1.5 rounded-lg bg-tertiary/10 text-tertiary inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_3.t3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m3_3.t3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="p-1.5 rounded-lg bg-error/10 text-error inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_3.t4_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m3_3.t4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 3.4 RFC 4180 CSV Importer & Deduplication Engine -->
                <div id="contacts-import" class="space-y-4 pt-6 border-t border-outline-variant/40">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m3_4.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_4.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('contacts-import')" class="text-xs text-tertiary font-mono hover:underline shrink-0 ml-3">#contacts-import</button>
                    </div>
                    <div class="p-3 rounded-xl bg-primary/10 border border-primary/30 text-xs">
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.groups.import'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <!-- 3 Technical Specs -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_4.spec1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_4.spec1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_4.spec2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_4.spec2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_4.spec3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_4.spec3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <!-- 3 Deduplication Strategies -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs pt-1">
                        <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/40">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_4.opt1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m3_4.opt1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/40">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_4.opt2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m3_4.opt2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/40">
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_4.opt3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m3_4.opt3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 3.5 Hosted Lead Capture Pages & Conversion Funnels -->
                <div id="contacts-signup-pages" class="space-y-4 pt-6 border-t border-outline-variant/40">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m3_5.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_5.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('contacts-signup-pages')" class="text-xs text-tertiary font-mono hover:underline shrink-0 ml-3">#contacts-signup-pages</button>
                    </div>
                    <div class="p-3 rounded-xl bg-primary/10 border border-primary/30 text-xs">
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.groups.signup'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <!-- 4 Bento KPI Metric Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="text-on-surface-variant font-mono uppercase text-[10px]"><?= htmlspecialchars(__('docs.m3_5.bento1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_5.bento1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="text-on-surface-variant font-mono uppercase text-[10px]"><?= htmlspecialchars(__('docs.m3_5.bento2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_5.bento2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="text-on-surface-variant font-mono uppercase text-[10px]"><?= htmlspecialchars(__('docs.m3_5.bento3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_5.bento3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="text-on-surface-variant font-mono uppercase text-[10px]"><?= htmlspecialchars(__('docs.m3_5.bento4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_5.bento4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <!-- Multi-Channel Embed Integration Callout -->
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3">
                        <div>
                            <h4 class="text-xs font-bold font-mono uppercase tracking-wider text-white"><?= htmlspecialchars(__('docs.m3_5.embed_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed"><?= htmlspecialchars(__('docs.m3_5.embed_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs pt-1">
                            <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/40">
                                <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_5.f1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m3_5.f1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/40">
                                <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_5.f2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m3_5.f2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/40">
                                <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_5.f3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m3_5.f3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Subscriber Preference Center Callout -->
                    <div id="contacts-preference-center" class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                        <h4 class="text-xs font-bold font-mono uppercase tracking-wider text-tertiary flex items-center gap-2">
                            <svg class="w-4 h-4 text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                            <span><?= htmlspecialchars(__('docs.m3_5.pref_title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </h4>
                        <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m3_5.pref_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>

                <!-- 3.6 Lifecycle Automation & Multi-Step Sequences -->
                <div id="contacts-autoresponders" class="space-y-4 pt-6 border-t border-outline-variant/40">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m3_6.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_6.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('contacts-autoresponders')" class="text-xs text-tertiary font-mono hover:underline shrink-0 ml-3">#contacts-autoresponders</button>
                    </div>
                    <div class="p-3 rounded-xl bg-primary/10 border border-primary/30 text-xs">
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.groups.autoresponder'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-secondary/50 transition-colors">
                            <span class="p-1.5 rounded-lg bg-secondary/10 text-secondary inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_6.card1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_6.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-primary/50 transition-colors">
                            <span class="p-1.5 rounded-lg bg-primary/10 text-primary inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_6.card2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_6.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-tertiary/50 transition-colors">
                            <span class="p-1.5 rounded-lg bg-tertiary/10 text-tertiary inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_6.card3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_6.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-[#f59e0b]/50 transition-colors">
                            <span class="p-1.5 rounded-lg bg-[#f59e0b]/10 text-[#f59e0b] inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_6.card4_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_6.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <!-- Deep-dive lifecycle automation cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs pt-1">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-1.5">
                            <h4 class="font-bold text-secondary flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m3_6.drips_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m3_6.drips_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-1.5">
                            <h4 class="font-bold text-primary flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m3_6.dates_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m3_6.dates_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-1.5">
                            <h4 class="font-bold text-tertiary flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                                <?= htmlspecialchars(__('docs.m3_6.states_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m3_6.states_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 3.7 Bulk Management & Advanced Segmentation (/contacts/list) -->
                <div id="contacts-bulk-manage" class="space-y-4 pt-6 border-t border-outline-variant/40">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m3_7.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_7.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('contacts-bulk-manage')" class="text-xs text-tertiary font-mono hover:underline shrink-0 ml-3">#contacts-bulk-manage</button>
                    </div>
                    <div class="p-3 rounded-xl bg-primary/10 border border-primary/30 text-xs">
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.groups.bulk'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <!-- 6 Bulk Operations -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="p-1.5 rounded-lg bg-primary/10 text-primary inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_7.op1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_7.op1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="p-1.5 rounded-lg bg-secondary/10 text-secondary inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_7.op2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_7.op2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="p-1.5 rounded-lg bg-tertiary/10 text-tertiary inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_7.op3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_7.op3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="p-1.5 rounded-lg bg-[#f59e0b]/10 text-[#f59e0b] inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_7.op4_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_7.op4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="p-1.5 rounded-lg bg-error/10 text-error inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7a4 4 0 11-8 0 4 4 0 018 0zM9 14a6 6 0 00-6 6v1h12v-1a6 6 0 00-6-6zM21 12h-6"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_7.op5_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_7.op5_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="p-1.5 rounded-lg bg-error/20 text-error inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_7.op6_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_7.op6_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div id="contacts-housekeeping" class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="p-1.5 rounded-lg bg-tertiary/10 text-tertiary inline-block mb-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_7.housekeeping_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_7.housekeeping_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 3.8 GDPR Privacy, Audit Export & Deletion Standards -->
                <div id="contacts-gdpr" class="space-y-4 pt-6 border-t border-outline-variant/40">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m3_8.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_8.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('contacts-gdpr')" class="text-xs text-tertiary font-mono hover:underline shrink-0 ml-3">#contacts-gdpr</button>
                    </div>
                    <div class="p-3 rounded-xl bg-primary/10 border border-primary/30 text-xs">
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.groups.gdpr'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-primary/50 transition-colors">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="p-1.5 rounded-lg bg-primary/10 text-primary">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                </span>
                                <h4 class="text-xs font-bold font-mono uppercase tracking-wider text-white"><?= htmlspecialchars(__('docs.m3_8.c1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            </div>
                            <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m3_8.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-error/50 transition-colors">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="p-1.5 rounded-lg bg-error/10 text-error">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </span>
                                <h4 class="text-xs font-bold font-mono uppercase tracking-wider text-white"><?= htmlspecialchars(__('docs.m3_8.c2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            </div>
                            <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m3_8.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-secondary/50 transition-colors">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="p-1.5 rounded-lg bg-secondary/10 text-secondary">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                </span>
                                <h4 class="text-xs font-bold font-mono uppercase tracking-wider text-white"><?= htmlspecialchars(__('docs.m3_8.c3_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            </div>
                            <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m3_8.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 3.9 Declarative Rules Engine & Trigger Actions -->
                <div id="contacts-rules-engine" class="space-y-4 pt-6 border-t border-outline-variant/40">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m3_9.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_9.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('contacts-rules-engine')" class="text-xs text-tertiary font-mono hover:underline shrink-0 ml-3">#contacts-rules-engine</button>
                    </div>

                    <!-- 4 When/If/Then/Safety Architecture Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-primary/50 transition-colors">
                            <span class="p-1.5 rounded-lg bg-primary/10 text-primary inline-block mb-2 font-mono font-bold text-[10px] uppercase tracking-wider">
                                01. WHEN
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_9.when_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_9.when_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-secondary/50 transition-colors">
                            <span class="p-1.5 rounded-lg bg-secondary/10 text-secondary inline-block mb-2 font-mono font-bold text-[10px] uppercase tracking-wider">
                                02. IF
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_9.if_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_9.if_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-tertiary/50 transition-colors">
                            <span class="p-1.5 rounded-lg bg-tertiary/10 text-tertiary inline-block mb-2 font-mono font-bold text-[10px] uppercase tracking-wider">
                                03. THEN
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_9.then_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_9.then_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 hover:border-error/50 transition-colors">
                            <span class="p-1.5 rounded-lg bg-error/10 text-error inline-block mb-2 font-mono font-bold text-[10px] uppercase tracking-wider">
                                04. CIRCUIT BREAKER
                            </span>
                            <h4 class="font-bold text-white"><?= htmlspecialchars(__('docs.m3_9.safety_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m3_9.safety_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <!-- 4 Operational Deep Dives Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs pt-1">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-1.5">
                            <h4 class="font-bold text-primary flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m3_9.cross_group_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m3_9.cross_group_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-1.5">
                            <h4 class="font-bold text-secondary flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m3_9.scoring_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m3_9.scoring_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-1.5">
                            <h4 class="font-bold text-tertiary flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                                <?= htmlspecialchars(__('docs.m3_9.dry_run_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m3_9.dry_run_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-1.5">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-white"></span>
                                <?= htmlspecialchars(__('docs.m3_9.webhook_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m3_9.webhook_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-1.5 sm:col-span-2">
                            <h4 class="font-bold text-emerald-400 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                <?= htmlspecialchars(__('docs.m3_9.geoip_rules_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m3_9.geoip_rules_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- MODULE 4: TEMPLATES STUDIO & EMAIL DESIGN                   -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <section id="templates" class="p-6 sm:p-8 rounded-2xl bg-surface-container border border-outline-variant shadow-lg space-y-8">
                <div class="flex items-center justify-between border-b border-outline-variant/60 pb-5 flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 rounded-xl bg-[#f59e0b]/15 text-[#f59e0b]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[11px] font-mono font-bold uppercase text-[#f59e0b] tracking-wider"><?= htmlspecialchars(__('docs.m4.badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 class="text-2xl sm:text-3xl font-bold font-display text-white"><?= htmlspecialchars(__('docs.m4.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m4.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <button type="button" @click="copyAnchorLink('templates')" class="text-xs text-[#f59e0b] font-mono hover:underline">#templates</button>
                </div>

                <!-- Interactive UI Inspector for Templates (8 Cards) -->
                <div class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/80">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-bold text-white flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#f59e0b]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <span><?= htmlspecialchars(__('docs.tmpinsp.title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </h3>
                        <span class="text-[11px] font-mono text-on-surface-variant"><?= htmlspecialchars(__('docs.tmpinsp.hint'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div @click="inspect('templates-library')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#f59e0b] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#f59e0b] font-bold uppercase"><?= htmlspecialchars(__('docs.tmpinsp.lib_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.tmpinsp.lib_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.tmpinsp.lib_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('templates-starters')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-primary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.tmpinsp.starters_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.tmpinsp.starters_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.tmpinsp.starters_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('templates-editor')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-secondary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.tmpinsp.editor_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.tmpinsp.editor_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.tmpinsp.editor_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('templates-preview')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-tertiary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-tertiary font-bold uppercase"><?= htmlspecialchars(__('docs.tmpinsp.prev_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.tmpinsp.prev_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.tmpinsp.prev_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('templates-tokens')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#ec4899] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#ec4899] font-bold uppercase"><?= htmlspecialchars(__('docs.tmpinsp.tokens_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.tmpinsp.tokens_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.tmpinsp.tokens_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('templates-testsend')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-primary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.tmpinsp.test_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.tmpinsp.test_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.tmpinsp.test_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('templates-ai-assistant')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#f59e0b] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#f59e0b] font-bold uppercase"><?= htmlspecialchars(__('docs.tmpinsp.ai_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.tmpinsp.ai_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.tmpinsp.ai_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('templates-ai-subjects')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-secondary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.tmpinsp.subj_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.tmpinsp.subj_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.tmpinsp.subj_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('templates-news-posts')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-primary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.tmpinsp.posts_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.tmpinsp.posts_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.tmpinsp.posts_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <!-- Inspector Drawer Detail -->
                    <div x-show="inspectedElement && inspectedElement.tip" x-cloak class="mt-4 p-4 rounded-xl bg-surface-container-lowest border border-[#f59e0b]/40 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-[#f59e0b] uppercase font-mono" x-text="inspectedElement?.title"></span>
                            <button type="button" @click="inspectedElement = null" class="text-on-surface-variant hover:text-white">✕</button>
                        </div>
                        <p class="text-on-surface" x-text="inspectedElement?.desc"></p>
                        <div class="pt-2 border-t border-outline-variant/40 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.db_impact'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="font-mono text-white mt-0.5" x-text="inspectedElement?.db"></p>
                            </div>
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.support_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-[#f59e0b] mt-0.5" x-text="inspectedElement?.tip"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4.1 Template Library, Custom Slugs & Metadata Management -->
                <div id="templates-library" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m4_1.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('templates-library')" class="text-xs text-primary font-mono hover:underline">#templates-library</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m4_1.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m4_1.card1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_1.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m4_1.card2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_1.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m4_1.card3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_1.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                                <?= htmlspecialchars(__('docs.m4_1.card4_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_1.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 text-xs space-y-1">
                        <h4 class="font-bold text-secondary flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-secondary"></span>
                            <?= htmlspecialchars(__('docs.m4_1.duplicate_title'), ENT_QUOTES, 'UTF-8') ?>
                        </h4>
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.m4_1.duplicate_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                        <div id="templates-visual-builder" class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <h4 class="font-bold text-primary flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m4_1.visual_builder_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_1.visual_builder_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 space-y-1">
                                <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m4_1.visual_builder_deep_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant"><?= htmlspecialchars(__('docs.m4_1.visual_builder_deep_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                        <div id="templates-media-library" class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <h4 class="font-bold text-tertiary flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                                <?= htmlspecialchars(__('docs.m4_1.media_library_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_1.media_library_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 space-y-1">
                                <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m4_1.media_library_deep_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant"><?= htmlspecialchars(__('docs.m4_1.media_library_deep_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4.2 8 Tested Table-Based Responsive Starter Layouts -->
                <div id="templates-starter-layouts" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m4_2.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('templates-starter-layouts')" class="text-xs text-primary font-mono hover:underline">#templates-starter-layouts</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m4_2.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="p-3 rounded-lg bg-surface-container-high border border-outline-variant/40">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m4_1.l1_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-[11px] text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m4_1.l1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-container-high border border-outline-variant/40">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m4_1.l2_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-[11px] text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m4_1.l2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-container-high border border-outline-variant/40">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m4_1.l3_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-[11px] text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m4_1.l3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-container-high border border-outline-variant/40">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m4_1.l4_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-[11px] text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m4_1.l4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-container-high border border-outline-variant/40">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m4_1.l5_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-[11px] text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m4_1.l5_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-container-high border border-outline-variant/40">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m4_1.l6_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-[11px] text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m4_1.l6_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-container-high border border-outline-variant/40">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m4_1.l7_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-[11px] text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m4_1.l7_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-container-high border border-outline-variant/40">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m4_1.l8_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-[11px] text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m4_1.l8_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                        <div class="flex items-center gap-2 text-[#f59e0b]">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            <h4 class="font-bold text-white text-xs"><?= htmlspecialchars(__('docs.m4_2.arch_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                        </div>
                        <p class="text-[11px] text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.m4_2.arch_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                </div>

                <!-- 4.3 Raw HTML Code Editor & Clean Formatter -->
                <div id="templates-editor" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m4_3.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('templates-editor')" class="text-xs text-primary font-mono hover:underline">#templates-editor</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m4_3.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m4_3.card1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_3.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m4_3.card2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_3.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.m4_3.card3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_3.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                                <?= htmlspecialchars(__('docs.m4_3.card4_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_3.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 4.4 Sandboxed Multi-Device Responsive Viewports -->
                <div id="templates-sandboxed-preview" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m4_4.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('templates-sandboxed-preview')" class="text-xs text-primary font-mono hover:underline">#templates-sandboxed-preview</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m4_4.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                                <?= htmlspecialchars(__('docs.m4_4.card1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_4.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m4_4.card2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_4.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m4_4.card3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_4.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m4_4.card4_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_4.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 text-xs space-y-1">
                        <h4 class="font-bold text-tertiary flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                            <?= htmlspecialchars(__('docs.m4_4.cycler_title'), ENT_QUOTES, 'UTF-8') ?>
                        </h4>
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.m4_4.cycler_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>

                <!-- 4.5 Dynamic Personalization Tokens & RFC Compliance -->
                <div id="templates-placeholders" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m4_5.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('templates-placeholders')" class="text-xs text-primary font-mono hover:underline">#templates-placeholders</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m4_5.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs font-mono">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-primary font-bold">{{name}}</span>
                            <p class="text-[11px] font-sans text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m4_5.t_name_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-primary font-bold">{{email}}</span>
                            <p class="text-[11px] font-sans text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m4_5.t_email_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-secondary font-bold">{{unsubscribe_link}}</span>
                            <p class="text-[11px] font-sans text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m4_5.t_unsub_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-secondary font-bold">{{preferences_link}}</span>
                            <p class="text-[11px] font-sans text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m4_5.t_pref_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-secondary font-bold">{{preferences_url}}</span>
                            <p class="text-[11px] font-sans text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m4_5.t_prefurl_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-tertiary font-bold">{{confirm_link}}</span>
                            <p class="text-[11px] font-sans text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m4_5.t_conf_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-[#f59e0b] font-bold">{{posts}}</span>
                            <p class="text-[11px] font-sans text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m4_5.t_posts_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-[#f59e0b] font-bold">{{feed_title}}</span>
                            <p class="text-[11px] font-sans text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m4_5.t_feed_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-[#f59e0b] font-bold">{{latest_post_title}}</span>
                            <p class="text-[11px] font-sans text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m4_5.t_post_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-[#f59e0b] font-bold">{{posts_count}}</span>
                            <p class="text-[11px] font-sans text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m4_5.t_count_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-tertiary font-bold">{{news_posts}}</span>
                            <p class="text-[11px] font-sans text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m4_5.t_news_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-tertiary font-bold">{{news_posts_count}}</span>
                            <p class="text-[11px] font-sans text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m4_5.t_newscount_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/50">
                            <span class="text-tertiary font-bold">{{news_latest_post_title}}</span>
                            <p class="text-[11px] font-sans text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m4_5.t_newslatest_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <!-- Legal warning banner -->
                    <div class="p-4 rounded-xl bg-error/10 border border-error/30 flex items-start gap-3">
                        <div class="p-2 rounded-lg bg-error/20 text-error shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-xs font-bold text-error"><?= htmlspecialchars(__('docs.m4_5.legal_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_5.legal_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 4.6 Single Test Send Diagnostic & Pre-Delivery Check -->
                <div id="templates-test-send" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m4_6.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('templates-test-send')" class="text-xs text-primary font-mono hover:underline">#templates-test-send</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m4_6.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m4_6.card1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_6.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m4_6.card2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_6.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m4_6.card3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_6.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                                <?= htmlspecialchars(__('docs.m4_6.card4_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_6.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 4.7 Hooked AI Copywriting Engine BYOK -->
                <div id="templates-ai-assistant" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m4_7.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('templates-ai-assistant')" class="text-xs text-primary font-mono hover:underline">#templates-ai-assistant</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m4_7.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <!-- Crucial Principle: Output Quality Governed by Prompt & Model -->
                    <div class="p-4 rounded-xl bg-primary/10 border border-primary/30 flex items-start gap-3">
                        <div class="p-2 rounded-lg bg-primary/20 text-primary shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-xs font-bold text-primary"><?= htmlspecialchars(__('docs.m4_2.dep_notice_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_2.dep_notice_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <!-- 2 Critical Factors Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2.5">
                            <div class="flex items-center gap-2 text-[#38bdf8]">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <h4 class="font-bold text-white text-xs"><?= htmlspecialchars(__('docs.m4_2.factor1_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            </div>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                <?= htmlspecialchars(__('docs.m4_2.factor1_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>

                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2.5">
                            <div class="flex items-center gap-2 text-secondary">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                <h4 class="font-bold text-white text-xs"><?= htmlspecialchars(__('docs.m4_2.factor2_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            </div>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                <?= htmlspecialchars(__('docs.m4_2.factor2_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    </div>

                    <!-- Built-in System Prompt Guardrails -->
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                        <div class="flex items-center gap-2 text-tertiary">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <h4 class="font-bold text-white text-xs"><?= htmlspecialchars(__('docs.m4_2.guard_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                        </div>
                        <p class="text-[11px] text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.m4_2.guard_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>

                    <!-- AI Assistant Drawer Capabilities & Visual Diff -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m4_7.tab_gen_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_7.tab_gen_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m4_7.tab_edit_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_7.tab_edit_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m4_7.diff_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_7.diff_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <!-- Quick Link to Settings 6.6 for API Keys & Setup -->
                    <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60 flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-2.5">
                            <div class="p-2 rounded-lg bg-primary/10 text-primary shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                </svg>
                            </div>
                            <div class="space-y-0.5">
                                <h4 class="font-bold text-white text-xs"><?= htmlspecialchars(__('docs.m4_2.providers_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                                <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                    <?= htmlspecialchars(__('docs.m4_2.setup_desc'), ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            </div>
                        </div>
                        <a href="#settings-ai-providers" class="px-3 py-1.5 rounded-lg bg-primary/10 border border-primary/30 text-primary hover:bg-primary/20 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors sm:shrink-0 max-w-full">
                            <span><?= htmlspecialchars(__('docs.m6_7.title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>

                <!-- 4.8 Interactive AI Subject Score & Deliverability Inspector -->
                <div id="templates-ai-subjects" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m4_8.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('templates-ai-subjects')" class="text-xs text-primary font-mono hover:underline">#templates-ai-subjects</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m4_8.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m4_8.card1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_8.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m4_8.card2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_8.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.m4_8.card3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_8.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m4_8.card4_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_8.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <div id="templates-news-posts" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m4_9.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('templates-news-posts')" class="text-xs text-primary font-mono hover:underline">#templates-news-posts</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m4_9.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m4_9.card1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m4_9.card2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.m4_9.card3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m4_9.card4_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div id="templates-posts-workspace" class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m4_9.ws_title'), ENT_QUOTES, 'UTF-8') ?></h4><p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.ws_desc'), ENT_QUOTES, 'UTF-8') ?></p></div>
                    <div class="overflow-x-auto rounded-xl border border-outline-variant/60">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-surface-container-low font-mono uppercase text-on-surface-variant"><tr><th class="p-3.5"><?= htmlspecialchars(__('docs.m4_9.th_part'), ENT_QUOTES, 'UTF-8') ?></th><th class="p-3.5"><?= htmlspecialchars(__('docs.m4_9.th_what'), ENT_QUOTES, 'UTF-8') ?></th></tr></thead>
                            <tbody class="divide-y divide-outline-variant/30 text-on-surface">
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m4_9.ws1_t'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.ws1_d'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m4_9.ws2_t'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.ws2_d'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m4_9.ws3_t'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.ws3_d'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m4_9.ws4_t'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.ws4_d'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m4_9.ws5_t'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.ws5_d'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m4_9.ws6_t'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.ws6_d'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div id="templates-posts-markdown" class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m4_9.md_title'), ENT_QUOTES, 'UTF-8') ?></h4><p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.md_desc'), ENT_QUOTES, 'UTF-8') ?></p></div>
                    <div class="overflow-x-auto rounded-xl border border-outline-variant/60">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-surface-container-low font-mono uppercase text-on-surface-variant"><tr><th class="p-3.5"><?= htmlspecialchars(__('docs.m4_9.md_col_syntax'), ENT_QUOTES, 'UTF-8') ?></th><th class="p-3.5"><?= htmlspecialchars(__('docs.m4_9.md_col_result'), ENT_QUOTES, 'UTF-8') ?></th></tr></thead>
                            <tbody class="divide-y divide-outline-variant/30 text-on-surface">
                                <tr><td dir="ltr" class="p-3.5 font-mono text-primary align-top whitespace-nowrap">## Heading<br>### Smaller</td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.md_r1'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td dir="ltr" class="p-3.5 font-mono text-primary align-top whitespace-nowrap">**bold**  *italic*</td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.md_r2'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td dir="ltr" class="p-3.5 font-mono text-primary align-top whitespace-nowrap">[text](https://example.com)</td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.md_r3'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td dir="ltr" class="p-3.5 font-mono text-primary align-top whitespace-nowrap">- item<br>1. item</td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.md_r4'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td dir="ltr" class="p-3.5 font-mono text-primary align-top whitespace-nowrap">&gt; quote</td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.md_r5'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td dir="ltr" class="p-3.5 font-mono text-primary align-top whitespace-nowrap">---</td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.md_r6'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td dir="ltr" class="p-3.5 font-mono text-primary align-top whitespace-nowrap">![alt](https://example.com/a.png)</td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.md_r7'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td dir="ltr" class="p-3.5 font-mono text-primary align-top whitespace-nowrap">(blank line)</td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.md_r8'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td dir="ltr" class="p-3.5 font-mono text-primary align-top whitespace-nowrap">&lt;script&gt;alert(1)&lt;/script&gt;</td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.md_r9'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div id="templates-posts-tokens" class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m4_9.tok_title'), ENT_QUOTES, 'UTF-8') ?></h4><p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.tok_desc'), ENT_QUOTES, 'UTF-8') ?></p></div>
                    <div class="overflow-x-auto rounded-xl border border-outline-variant/60">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-surface-container-low font-mono uppercase text-on-surface-variant"><tr><th class="p-3.5"><?= htmlspecialchars(__('docs.m4_9.tok_col_token'), ENT_QUOTES, 'UTF-8') ?></th><th class="p-3.5"><?= htmlspecialchars(__('docs.m4_9.tok_col_meaning'), ENT_QUOTES, 'UTF-8') ?></th></tr></thead>
                            <tbody class="divide-y divide-outline-variant/30 text-on-surface">
                                <tr><td dir="ltr" class="p-3.5 font-mono text-primary align-top whitespace-nowrap">{{news_posts}}</td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.tok_r1'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td dir="ltr" class="p-3.5 font-mono text-primary align-top whitespace-nowrap">{{news_posts_count}}</td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.tok_r2'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td dir="ltr" class="p-3.5 font-mono text-primary align-top whitespace-nowrap">{{news_latest_post_title}}</td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.tok_r3'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m4_9.rule1_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.rule1_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.m4_9.rule2_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.rule2_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m4_9.rule3_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.rule3_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div id="templates-posts-lifecycle" class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m4_9.life_title'), ENT_QUOTES, 'UTF-8') ?></h4><p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.life_desc'), ENT_QUOTES, 'UTF-8') ?></p></div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-outline"></span>
                                <?= htmlspecialchars(__('docs.m4_9.life1_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.life1_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m4_9.life2_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.life2_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m4_9.life3_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.life3_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.m4_9.life4_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.life4_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div id="templates-posts-safety" class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m4_9.safe_title'), ENT_QUOTES, 'UTF-8') ?></h4><p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.safe_desc'), ENT_QUOTES, 'UTF-8') ?></p></div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m4_9.safe1_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.safe1_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m4_9.safe2_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.safe2_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m4_9.safe3_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.safe3_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.m4_9.safe4_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.safe4_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div id="templates-posts-troubleshooting" class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m4_9.ts_title'), ENT_QUOTES, 'UTF-8') ?></h4></div>
                    <div class="overflow-x-auto rounded-xl border border-outline-variant/60">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-surface-container-low font-mono uppercase text-on-surface-variant"><tr><th class="p-3.5"><?= htmlspecialchars(__('docs.m4_9.th_symptom'), ENT_QUOTES, 'UTF-8') ?></th><th class="p-3.5"><?= htmlspecialchars(__('docs.m4_9.th_fix'), ENT_QUOTES, 'UTF-8') ?></th></tr></thead>
                            <tbody class="divide-y divide-outline-variant/30 text-on-surface">
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m4_9.ts1_s'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.ts1_f'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m4_9.ts2_s'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.ts2_f'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m4_9.ts3_s'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.ts3_f'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m4_9.ts4_s'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m4_9.ts4_f'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- MODULE 5: SCHEDULES & RSS AUTOMATION                        -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <section id="schedules" class="p-6 sm:p-8 rounded-2xl bg-surface-container border border-outline-variant shadow-lg space-y-8">
                <div class="flex items-center justify-between border-b border-outline-variant/60 pb-5 flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 rounded-xl bg-[#ec4899]/15 text-[#ec4899]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[11px] font-mono font-bold uppercase text-[#ec4899] tracking-wider"><?= htmlspecialchars(__('docs.m5.badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 class="text-2xl sm:text-3xl font-bold font-display text-white"><?= htmlspecialchars(__('docs.m5.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m5.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <button type="button" @click="copyAnchorLink('schedules')" class="text-xs text-[#ec4899] font-mono hover:underline">#schedules</button>
                </div>

                <!-- Interactive UI Inspector (8 Components) -->
                <div class="p-5 rounded-2xl bg-surface-container-high border border-outline-variant/80 space-y-4">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-[#ec4899]"></span>
                                <?= htmlspecialchars(__('docs.schinsp.title'), ENT_QUOTES, 'UTF-8') ?>
                            </h3>
                            <p class="text-[11px] text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.schinsp.hint'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container border border-outline-variant text-[#ec4899]">Interactive Inspector</span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div @click="inspect('schedules-calendar')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-primary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.schinsp.cal_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.schinsp.cal_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.schinsp.cal_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('schedules-cadence')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-secondary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.schinsp.cad_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.schinsp.cad_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.schinsp.cad_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('schedules-rss')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-tertiary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-tertiary font-bold uppercase"><?= htmlspecialchars(__('docs.schinsp.rss_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.schinsp.rss_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.schinsp.rss_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('schedules-audience')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#ec4899] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#ec4899] font-bold uppercase"><?= htmlspecialchars(__('docs.schinsp.aud_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.schinsp.aud_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.schinsp.aud_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('schedules-occurrences')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#f59e0b] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#f59e0b] font-bold uppercase"><?= htmlspecialchars(__('docs.schinsp.occ_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.schinsp.occ_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.schinsp.occ_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('schedules-actions')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-primary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.schinsp.act_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.schinsp.act_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.schinsp.act_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('schedules-tips')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-secondary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.schinsp.tip_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.schinsp.tip_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.schinsp.tip_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('schedules-worker')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-tertiary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-tertiary font-bold uppercase"><?= htmlspecialchars(__('docs.schinsp.wrk_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.schinsp.wrk_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.schinsp.wrk_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('schedules-news-posts')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#ec4899] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#ec4899] font-bold uppercase"><?= htmlspecialchars(__('docs.schinsp.news_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.schinsp.news_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.schinsp.news_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <!-- Inspector Drawer Detail -->
                    <div x-show="inspectedElement && inspectedElement.tip" x-cloak class="mt-4 p-4 rounded-xl bg-surface-container-lowest border border-[#ec4899]/40 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-[#ec4899] uppercase font-mono" x-text="inspectedElement?.title"></span>
                            <button type="button" @click="inspectedElement = null" class="text-on-surface-variant hover:text-white">✕</button>
                        </div>
                        <p class="text-on-surface" x-text="inspectedElement?.desc"></p>
                        <div class="pt-2 border-t border-outline-variant/40 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.db_impact'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="font-mono text-white mt-0.5" x-text="inspectedElement?.db"></p>
                            </div>
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.support_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-[#ec4899] mt-0.5" x-text="inspectedElement?.tip"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 5.1 Dual-Mode Operations: Interactive Schedule Manager & Calendar View -->
                <div id="schedules-calendar-view" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m5_1.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('schedules-calendar-view')" class="text-xs text-primary font-mono hover:underline">#schedules-calendar-view</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m5_1.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#ec4899]"></span>
                                <?= htmlspecialchars(__('docs.m5_1.c1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_1.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m5_1.c2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_1.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m5_1.c3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_1.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 5.2 Cadence Engine, Recurrence Rules & UTC Timezone Normalization -->
                <div id="schedules-cadence-engine" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m5_2.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('schedules-cadence-engine')" class="text-xs text-primary font-mono hover:underline">#schedules-cadence-engine</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m5_2.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 text-xs space-y-2">
                        <h4 class="font-bold text-white flex items-center gap-2">
                            <svg class="w-4 h-4 text-primary shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <?= htmlspecialchars(__('docs.m5_2.card_title'), ENT_QUOTES, 'UTF-8') ?>
                        </h4>
                        <p class="text-on-surface-variant leading-relaxed break-words">
                            <?= htmlspecialchars(__('docs.m5_2.card_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m5_2.c1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_2.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m5_2.c2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_2.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                                <?= htmlspecialchars(__('docs.m5_2.c3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_2.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 5.3 Automated RSS & Atom Feed Poller Pipeline -->
                <div id="schedules-rss-automation" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m5_3.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('schedules-rss-automation')" class="text-xs text-primary font-mono hover:underline">#schedules-rss-automation</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m5_3.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m5_3.c1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_3.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m5_3.c2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_3.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m5_3.c3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_3.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 5.4 Dynamic Audience Resolution & Recipient Targeting at Execution Time -->
                <div id="schedules-dynamic-audience" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m5_4.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('schedules-dynamic-audience')" class="text-xs text-primary font-mono hover:underline">#schedules-dynamic-audience</button>
                    </div>
                    <div class="p-3 rounded-xl bg-primary/10 border border-primary/30 text-xs">
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.groups.schedule'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m5_4.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m5_4.c1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_4.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.m5_4.c2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_4.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                                <?= htmlspecialchars(__('docs.m5_4.c3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_4.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 5.5 Occurrence Execution Logs, Run Audits & The Single Catch-Up Policy -->
                <div id="schedules-occurrences" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m5_5.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('schedules-occurrences')" class="text-xs text-primary font-mono hover:underline">#schedules-occurrences</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m5_5.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#ec4899]"></span>
                                <?= htmlspecialchars(__('docs.m5_5.c1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_5.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m5_5.c2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_5.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m5_5.c3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_5.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 5.6 On-Demand Manual Dispatches ("Run Now") & Emergency Overrides -->
                <div id="schedules-run-now" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m5_6.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('schedules-run-now')" class="text-xs text-primary font-mono hover:underline">#schedules-run-now</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m5_6.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m5_6.c1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_6.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m5_6.c2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_6.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                                <?= htmlspecialchars(__('docs.m5_6.c3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_6.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 5.7 Fail-Safe Worker Concurrency, Overlap Prevention & Non-Blocking File Locks -->
                <div id="schedules-worker-locking" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m5_7.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('schedules-worker-locking')" class="text-xs text-primary font-mono hover:underline">#schedules-worker-locking</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m5_7.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.m5_7.c1_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_7.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m5_7.c2_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_7.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m5_7.c3_title'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_7.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 5.8 Shared-Hosting Performance Tuning & The 8 Curated Optimization Tips -->
                <div id="schedules-optimization-tips" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m5_8.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('schedules-optimization-tips')" class="text-xs text-primary font-mono hover:underline">#schedules-optimization-tips</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m5_8.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white text-[11px] block"><?= htmlspecialchars(__('docs.m5_8.t1_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1 text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m5_8.t1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white text-[11px] block"><?= htmlspecialchars(__('docs.m5_8.t2_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1 text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m5_8.t2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white text-[11px] block"><?= htmlspecialchars(__('docs.m5_8.t3_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1 text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m5_8.t3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white text-[11px] block"><?= htmlspecialchars(__('docs.m5_8.t4_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1 text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m5_8.t4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white text-[11px] block"><?= htmlspecialchars(__('docs.m5_8.t5_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1 text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m5_8.t5_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white text-[11px] block"><?= htmlspecialchars(__('docs.m5_8.t6_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1 text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m5_8.t6_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white text-[11px] block"><?= htmlspecialchars(__('docs.m5_8.t7_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1 text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m5_8.t7_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-bold text-white text-[11px] block"><?= htmlspecialchars(__('docs.m5_8.t8_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1 text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m5_8.t8_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>
                <!-- 5.9 News Posts Schedules -->
                <div id="schedules-news-posts" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m5_9.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('schedules-news-posts')" class="text-xs text-primary font-mono hover:underline">#schedules-news-posts</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    <div id="schedules-news-posts-modes" class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m5_9.cmp_title'), ENT_QUOTES, 'UTF-8') ?></h4></div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m5_9.cmp1_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.cmp1_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m5_9.cmp2_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.cmp2_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m5_9.cmp3_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.cmp3_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div id="schedules-news-posts-setup" class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m5_9.setup_title'), ENT_QUOTES, 'UTF-8') ?></h4></div>
                    <ol class="space-y-2 text-xs text-on-surface-variant leading-relaxed">
                        <li class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-high border border-outline-variant/40"><span class="w-5 h-5 rounded-full bg-primary/15 text-primary font-mono font-bold text-[11px] flex items-center justify-center shrink-0">1</span><span class="pt-0.5"><?= htmlspecialchars(__('docs.m5_9.step1'), ENT_QUOTES, 'UTF-8') ?></span></li>
                        <li class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-high border border-outline-variant/40"><span class="w-5 h-5 rounded-full bg-primary/15 text-primary font-mono font-bold text-[11px] flex items-center justify-center shrink-0">2</span><span class="pt-0.5"><?= htmlspecialchars(__('docs.m5_9.step2'), ENT_QUOTES, 'UTF-8') ?></span></li>
                        <li class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-high border border-outline-variant/40"><span class="w-5 h-5 rounded-full bg-primary/15 text-primary font-mono font-bold text-[11px] flex items-center justify-center shrink-0">3</span><span class="pt-0.5"><?= htmlspecialchars(__('docs.m5_9.step3'), ENT_QUOTES, 'UTF-8') ?></span></li>
                        <li class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-high border border-outline-variant/40"><span class="w-5 h-5 rounded-full bg-primary/15 text-primary font-mono font-bold text-[11px] flex items-center justify-center shrink-0">4</span><span class="pt-0.5"><?= htmlspecialchars(__('docs.m5_9.step4'), ENT_QUOTES, 'UTF-8') ?></span></li>
                        <li class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-high border border-outline-variant/40"><span class="w-5 h-5 rounded-full bg-primary/15 text-primary font-mono font-bold text-[11px] flex items-center justify-center shrink-0">5</span><span class="pt-0.5"><?= htmlspecialchars(__('docs.m5_9.step5'), ENT_QUOTES, 'UTF-8') ?></span></li>
                        <li class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-high border border-outline-variant/40"><span class="w-5 h-5 rounded-full bg-primary/15 text-primary font-mono font-bold text-[11px] flex items-center justify-center shrink-0">6</span><span class="pt-0.5"><?= htmlspecialchars(__('docs.m5_9.step6'), ENT_QUOTES, 'UTF-8') ?></span></li>
                    </ol>
                    <div id="schedules-news-posts-eligibility" class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m5_9.elig_title'), ENT_QUOTES, 'UTF-8') ?></h4><p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.elig_desc'), ENT_QUOTES, 'UTF-8') ?></p></div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m5_9.elig1_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.elig1_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m5_9.elig2_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.elig2_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m5_9.elig3_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.elig3_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.m5_9.elig4_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.elig4_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.elig_example'), ENT_QUOTES, 'UTF-8') ?></div>
                    <div id="schedules-news-posts-outcomes" class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m5_9.out_title'), ENT_QUOTES, 'UTF-8') ?></h4><p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.out_desc'), ENT_QUOTES, 'UTF-8') ?></p></div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m5_9.out1_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.out1_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-outline"></span>
                                <?= htmlspecialchars(__('docs.m5_9.out2_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.out2_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
                                <?= htmlspecialchars(__('docs.m5_9.out3_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.out3_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                <?= htmlspecialchars(__('docs.m5_9.out4_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.out4_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div id="schedules-news-posts-actions" class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m5_9.act_title'), ENT_QUOTES, 'UTF-8') ?></h4></div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>
                                <?= htmlspecialchars(__('docs.m5_9.act1_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.act1_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <h4 class="font-bold text-white flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                <?= htmlspecialchars(__('docs.m5_9.act2_t'), ENT_QUOTES, 'UTF-8') ?>
                            </h4>
                            <p class="text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.act2_d'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div id="schedules-news-posts-editing" class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m5_9.edit_title'), ENT_QUOTES, 'UTF-8') ?></h4></div>
                    <ul class="space-y-2 text-xs text-on-surface-variant leading-relaxed">
                        <li class="flex items-start gap-2"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-primary shrink-0"></span><span><?= htmlspecialchars(__('docs.m5_9.edit1'), ENT_QUOTES, 'UTF-8') ?></span></li>
                        <li class="flex items-start gap-2"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-primary shrink-0"></span><span><?= htmlspecialchars(__('docs.m5_9.edit2'), ENT_QUOTES, 'UTF-8') ?></span></li>
                        <li class="flex items-start gap-2"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-primary shrink-0"></span><span><?= htmlspecialchars(__('docs.m5_9.edit3'), ENT_QUOTES, 'UTF-8') ?></span></li>
                        <li class="flex items-start gap-2"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-primary shrink-0"></span><span><?= htmlspecialchars(__('docs.m5_9.edit4'), ENT_QUOTES, 'UTF-8') ?></span></li>
                    </ul>
                    <div class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m5_9.ui_title'), ENT_QUOTES, 'UTF-8') ?></h4></div>
                    <ul class="space-y-2 text-xs text-on-surface-variant leading-relaxed">
                        <li class="flex items-start gap-2"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-secondary shrink-0"></span><span><?= htmlspecialchars(__('docs.m5_9.ui1'), ENT_QUOTES, 'UTF-8') ?></span></li>
                        <li class="flex items-start gap-2"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-secondary shrink-0"></span><span><?= htmlspecialchars(__('docs.m5_9.ui2'), ENT_QUOTES, 'UTF-8') ?></span></li>
                        <li class="flex items-start gap-2"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-secondary shrink-0"></span><span><?= htmlspecialchars(__('docs.m5_9.ui3'), ENT_QUOTES, 'UTF-8') ?></span></li>
                    </ul>
                    <div id="schedules-news-posts-troubleshooting" class="pt-4 border-t border-outline-variant/40 space-y-1"><h4 class="text-sm font-bold text-white"><?= htmlspecialchars(__('docs.m5_9.ts_title'), ENT_QUOTES, 'UTF-8') ?></h4></div>
                    <div class="overflow-x-auto rounded-xl border border-outline-variant/60">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-surface-container-low font-mono uppercase text-on-surface-variant"><tr><th class="p-3.5"><?= htmlspecialchars(__('docs.m4_9.th_symptom'), ENT_QUOTES, 'UTF-8') ?></th><th class="p-3.5"><?= htmlspecialchars(__('docs.m4_9.th_fix'), ENT_QUOTES, 'UTF-8') ?></th></tr></thead>
                            <tbody class="divide-y divide-outline-variant/30 text-on-surface">
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m5_9.ts1_s'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.ts1_f'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m5_9.ts2_s'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.ts2_f'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m5_9.ts3_s'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.ts3_f'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <tr><td class="p-3.5 font-bold text-white align-top"><?= htmlspecialchars(__('docs.m5_9.ts4_s'), ENT_QUOTES, 'UTF-8') ?></td><td class="p-3.5 text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m5_9.ts4_f'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- MODULE 6: SETTINGS & SYSTEM ADMINISTRATION                  -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <section id="settings" class="p-6 sm:p-8 rounded-2xl bg-surface-container border border-outline-variant shadow-lg space-y-8">
                <div class="flex items-center justify-between border-b border-outline-variant/60 pb-5 flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 rounded-xl bg-[#8b5cf6]/15 text-[#8b5cf6]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[11px] font-mono font-bold uppercase text-[#8b5cf6] tracking-wider"><?= htmlspecialchars(__('docs.m6.badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 class="text-2xl sm:text-3xl font-bold font-display text-white"><?= htmlspecialchars(__('docs.m6.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.m6.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <button type="button" @click="copyAnchorLink('settings')" class="text-xs text-[#8b5cf6] font-mono hover:underline">#settings</button>
                </div>

                <!-- Interactive UI Inspector (8 Components) -->
                <div class="p-5 rounded-2xl bg-surface-container-high border border-outline-variant/80 space-y-4">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-[#8b5cf6]"></span>
                                <?= htmlspecialchars(__('docs.setinsp.title'), ENT_QUOTES, 'UTF-8') ?>
                            </h3>
                            <p class="text-[11px] text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.setinsp.hint'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container border border-outline-variant text-[#8b5cf6]">Interactive Inspector</span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div @click="inspect('settings-smtp')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-primary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.setinsp.smtp_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.setinsp.smtp_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.setinsp.smtp_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('settings-worker')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-secondary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.setinsp.wrk_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.setinsp.wrk_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.setinsp.wrk_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('settings-account')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-tertiary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-tertiary font-bold uppercase"><?= htmlspecialchars(__('docs.setinsp.acc_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.setinsp.acc_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.setinsp.acc_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('settings-api')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#8b5cf6] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#8b5cf6] font-bold uppercase"><?= htmlspecialchars(__('docs.setinsp.api_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.setinsp.api_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.setinsp.api_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('settings-webhooks')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#f59e0b] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#f59e0b] font-bold uppercase"><?= htmlspecialchars(__('docs.setinsp.whk_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.setinsp.whk_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.setinsp.whk_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('settings-deliverability')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#ec4899] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#ec4899] font-bold uppercase"><?= htmlspecialchars(__('docs.setinsp.dlv_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.setinsp.dlv_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.setinsp.dlv_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('settings-ai')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-primary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.setinsp.ai_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.setinsp.ai_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.setinsp.ai_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('settings-license')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-secondary cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.setinsp.lic_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.setinsp.lic_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.setinsp.lic_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <!-- Inspector Drawer Detail -->
                    <div x-show="inspectedElement && inspectedElement.tip" x-cloak class="mt-4 p-4 rounded-xl bg-surface-container-lowest border border-[#8b5cf6]/40 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-[#8b5cf6] uppercase font-mono" x-text="inspectedElement?.title"></span>
                            <button type="button" @click="inspectedElement = null" class="text-on-surface-variant hover:text-white">✕</button>
                        </div>
                        <p class="text-on-surface" x-text="inspectedElement?.desc"></p>
                        <div class="pt-2 border-t border-outline-variant/40 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.db_impact'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="font-mono text-white mt-0.5" x-text="inspectedElement?.db"></p>
                            </div>
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.support_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-[#8b5cf6] mt-0.5" x-text="inspectedElement?.tip"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6.1 Dual Delivery Architecture: BYO SMTP & Managed Amazon SES Relay -->
                <div id="settings-smtp-profiles" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m6_1.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('settings-smtp-profiles')" class="text-xs text-primary font-mono hover:underline">#settings-smtp-profiles</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m6_1.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_1.card1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <!-- 6.1.0 BYO SMTP Provider Directory & Hosting Packages Guide -->
                    <div id="settings-byo-providers" x-data="{ smtpTab: 'cloud' }" class="space-y-4 pt-4 border-t border-outline-variant/40">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                                <h4 class="text-sm sm:text-base font-bold text-white"><?= htmlspecialchars(__('docs.m6_1.byo_section_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-emerald-500/15 text-emerald-400 border border-emerald-500/30"><?= htmlspecialchars(__('docs.m6_1.byo_section_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <button type="button" @click="copyAnchorLink('settings-byo-providers')" class="text-xs text-emerald-400 font-mono hover:underline">#settings-byo-providers</button>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.m6_1.byo_section_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <!-- Transparency Callout: Shared Hosting vs Cloud Relay -->
                        <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs text-on-surface space-y-2">
                            <div class="flex items-center gap-2 text-amber-400 font-bold">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span><?= htmlspecialchars(__('docs.m6_1.byo_warning_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed">
                                <?= htmlspecialchars(__('docs.m6_1.byo_warning_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>

                        <!-- Tab Switcher -->
                        <div class="flex items-center gap-2 border-b border-outline-variant/40 pb-2">
                            <button type="button" @click="smtpTab = 'cloud'"
                                    :class="smtpTab === 'cloud' ? 'bg-primary text-on-primary font-bold shadow-sm' : 'text-on-surface-variant hover:text-white hover:bg-surface-container-high'"
                                    class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5">
                                <span><?= htmlspecialchars(__('docs.m6_1.byo_tab_cloud'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="smtpTab = 'hosting'"
                                    :class="smtpTab === 'hosting' ? 'bg-primary text-on-primary font-bold shadow-sm' : 'text-on-surface-variant hover:text-white hover:bg-surface-container-high'"
                                    class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5">
                                <span><?= htmlspecialchars(__('docs.m6_1.byo_tab_shared'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="smtpTab = 'ports'"
                                    :class="smtpTab === 'ports' ? 'bg-primary text-on-primary font-bold shadow-sm' : 'text-on-surface-variant hover:text-white hover:bg-surface-container-high'"
                                    class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5">
                                <span><?= htmlspecialchars(__('docs.m6_1.byo_tab_ports'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                        </div>

                        <!-- TAB 1: DEDICATED CLOUD RELAYS -->
                        <div x-show="smtpTab === 'cloud'" x-cloak class="space-y-4">
                            <p class="text-xs text-on-surface-variant leading-relaxed">
                                <?= htmlspecialchars(__('docs.m6_1.byo_cloud_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <div class="overflow-x-auto rounded-xl border border-outline-variant/60">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-surface-container-high text-on-surface uppercase text-[10px] tracking-wider font-semibold border-b border-outline-variant/60">
                                        <tr>
                                            <th class="p-3"><?= htmlspecialchars(__('docs.m6_1.byo_tbl_provider'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="p-3"><?= htmlspecialchars(__('docs.m6_1.byo_tbl_free'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="p-3"><?= htmlspecialchars(__('docs.m6_1.byo_tbl_pricing'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="p-3"><?= htmlspecialchars(__('docs.m6_1.byo_tbl_config'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="p-3"><?= htmlspecialchars(__('docs.m6_1.byo_tbl_rules'), ENT_QUOTES, 'UTF-8') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-outline-variant/40 bg-surface-container font-mono text-[11px]">
                                        <!-- Amazon SES (Direct BYO) -->
                                        <tr class="hover:bg-surface-container-high/50 transition-colors">
                                            <td class="p-3 font-sans font-bold text-white">
                                                <a href="https://aws.amazon.com/ses/" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline flex items-center gap-1">
                                                    Amazon SES (Direct)
                                                    <svg class="w-3 h-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                </a>
                                            </td>
                                            <td class="p-3 text-on-surface-variant font-sans">Free tier on EC2 only (62k/mo); Otherwise pay-as-you-go</td>
                                            <td class="p-3 text-emerald-400 font-sans font-semibold">$0.10 / 1,000 emails ($1 per 10k)</td>
                                            <td class="p-3 text-on-surface">email-smtp.&lt;region&gt;.amazonaws.com<br><span class="text-primary">Port 587 (TLS)</span> or 465 (SSL)</td>
                                            <td class="p-3 text-on-surface-variant font-sans">Requires AWS account setup, IAM SMTP user credentials, and sandbox exit request.</td>
                                        </tr>
                                        <!-- Brevo (formerly Sendinblue) -->
                                        <tr class="hover:bg-surface-container-high/50 transition-colors">
                                            <td class="p-3 font-sans font-bold text-white">
                                                <a href="https://www.brevo.com/" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline flex items-center gap-1">
                                                    Brevo
                                                    <svg class="w-3 h-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                </a>
                                            </td>
                                            <td class="p-3 text-emerald-400 font-sans font-semibold">300 emails / day (Free forever)</td>
                                            <td class="p-3 text-on-surface font-sans">Starter from ~$9/mo (5k emails) to ~$18/mo (20k emails)</td>
                                            <td class="p-3 text-on-surface">smtp-relay.brevo.com<br><span class="text-primary">Port 587 (TLS)</span></td>
                                            <td class="p-3 text-on-surface-variant font-sans">Free tier resets daily. Great for low-volume testing without entering a credit card.</td>
                                        </tr>
                                        <!-- Mailgun -->
                                        <tr class="hover:bg-surface-container-high/50 transition-colors">
                                            <td class="p-3 font-sans font-bold text-white">
                                                <a href="https://www.mailgun.com/" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline flex items-center gap-1">
                                                    Mailgun (Sinch)
                                                    <svg class="w-3 h-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                </a>
                                            </td>
                                            <td class="p-3 text-on-surface-variant font-sans">Trial (5,000 emails for 30 days)</td>
                                            <td class="p-3 text-on-surface font-sans">Foundation: $35/mo (50,000 emails); Scale: $90/mo</td>
                                            <td class="p-3 text-on-surface">smtp.mailgun.org (or smtp.eu.mailgun.org)<br><span class="text-primary">Port 587 (TLS)</span> or 465 (SSL)</td>
                                            <td class="p-3 text-on-surface-variant font-sans">Robust analytics and deliverability. Supports EU data residency.</td>
                                        </tr>
                                        <!-- SendGrid -->
                                        <tr class="hover:bg-surface-container-high/50 transition-colors">
                                            <td class="p-3 font-sans font-bold text-white">
                                                <a href="https://sendgrid.com/" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline flex items-center gap-1">
                                                    Twilio SendGrid
                                                    <svg class="w-3 h-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                </a>
                                            </td>
                                            <td class="p-3 text-emerald-400 font-sans font-semibold">100 emails / day (Free forever)</td>
                                            <td class="p-3 text-on-surface font-sans">Essentials: ~$19.95/mo (50k emails); Pro: ~$89.95/mo</td>
                                            <td class="p-3 text-on-surface">smtp.sendgrid.net<br><span class="text-primary">Port 587 (TLS)</span> (User: <code class="text-primary">apikey</code>)</td>
                                            <td class="p-3 text-on-surface-variant font-sans">Requires Two-Factor Authentication. Username must literally be <code class="text-primary">apikey</code>.</td>
                                        </tr>
                                        <!-- Postmark -->
                                        <tr class="hover:bg-surface-container-high/50 transition-colors">
                                            <td class="p-3 font-sans font-bold text-white">
                                                <a href="https://postmarkapp.com/" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline flex items-center gap-1">
                                                    Postmark (ActiveCampaign)
                                                    <svg class="w-3 h-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                </a>
                                            </td>
                                            <td class="p-3 text-on-surface-variant font-sans">Free Developer trial: 100 emails/mo</td>
                                            <td class="p-3 text-on-surface font-sans">From $15/mo (10,000 emails), $55/mo (50,000 emails)</td>
                                            <td class="p-3 text-on-surface">smtp.postmarkapp.com<br><span class="text-primary">Port 587 (TLS)</span> or 2525</td>
                                            <td class="p-3 text-on-surface-variant font-sans">Industry-leading transactional speed and strict spam filters. Separate broadcast streams required.</td>
                                        </tr>
                                        <!-- Resend -->
                                        <tr class="hover:bg-surface-container-high/50 transition-colors">
                                            <td class="p-3 font-sans font-bold text-white">
                                                <a href="https://resend.com/" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline flex items-center gap-1">
                                                    Resend
                                                    <svg class="w-3 h-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                </a>
                                            </td>
                                            <td class="p-3 text-emerald-400 font-sans font-semibold">3,000 emails / month (100 / day free)</td>
                                            <td class="p-3 text-on-surface font-sans">Pro: $20/mo (50,000 emails/mo)</td>
                                            <td class="p-3 text-on-surface">smtp.resend.com<br><span class="text-primary">Port 465 (SSL)</span> or 587 (TLS) (User: <code class="text-primary">resend</code>)</td>
                                            <td class="p-3 text-on-surface-variant font-sans">Modern developer experience, clean UI, quick domain verification via DNS.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 2: SHARED HOSTING & BUSINESS EMAIL PACKAGES -->
                        <div x-show="smtpTab === 'hosting'" x-cloak class="space-y-4">
                            <p class="text-xs text-on-surface-variant leading-relaxed">
                                <?= htmlspecialchars(__('docs.m6_1.byo_shared_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <!-- Hostinger Deep Dive Card -->
                            <div class="p-4 rounded-xl bg-surface-container border border-outline-variant/60 space-y-4">
                                <div class="flex items-center justify-between flex-wrap gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-[#673ab7]"></span>
                                        <a href="https://www.hostinger.com/email-hosting" target="_blank" rel="noopener noreferrer" class="text-white font-bold hover:underline flex items-center gap-1.5">
                                            Hostinger Business Email & Email Marketing Packages
                                            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>
                                    </div>
                                    <span class="text-[10px] font-mono text-on-surface-variant bg-surface-container-high px-2 py-0.5 rounded">Host: smtp.hostinger.com | Port 465 (SSL) / 587 (TLS)</span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <!-- Business Mailbox Plans -->
                                    <div class="space-y-2">
                                        <h5 class="text-xs font-bold text-primary uppercase tracking-wider flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                            Business Email Plans (Per Mailbox)
                                        </h5>
                                        <div class="space-y-2 text-xs">
                                            <div class="p-2.5 rounded-lg bg-surface-container-high border border-outline-variant/40">
                                                <div class="flex justify-between items-center font-semibold">
                                                    <span class="text-white">Free Business Email</span>
                                                    <span class="text-emerald-400">Rp0 / mo</span>
                                                </div>
                                                <p class="text-[11px] text-on-surface-variant mt-1 leading-relaxed">
                                                    1 GB storage, 1 forwarding rule, 1 alias, up to 100 mailboxes/domain. Standard webmail & antispam. Strict sending cap (~100-200/day).
                                                </p>
                                            </div>
                                            <div class="p-2.5 rounded-lg bg-surface-container-high border border-outline-variant/40">
                                                <div class="flex justify-between items-center font-semibold">
                                                    <span class="text-white">Starter Business Email</span>
                                                    <span class="text-primary font-mono">Rp7.900 / mo</span>
                                                </div>
                                                <p class="text-[11px] text-on-surface-variant mt-1 leading-relaxed">
                                                    5 GB storage, 5 forwarding rules, 5 aliases, expandable mailbox storage. No mailbox limit per domain.
                                                </p>
                                            </div>
                                            <div class="p-2.5 rounded-lg bg-surface-container-high border border-outline-variant/40">
                                                <div class="flex justify-between items-center font-semibold">
                                                    <span class="text-white">Standard Business Email</span>
                                                    <span class="text-primary font-mono">Rp10.900 / mo</span>
                                                </div>
                                                <p class="text-[11px] text-on-surface-variant mt-1 leading-relaxed">
                                                    20 GB storage, 20 forwarding rules, 10 aliases, AI Kodee mailbox assistant & smart replies.
                                                </p>
                                            </div>
                                            <div class="p-2.5 rounded-lg bg-surface-container-high border border-outline-variant/40">
                                                <div class="flex justify-between items-center font-semibold">
                                                    <span class="text-white">Premium Business Email</span>
                                                    <span class="text-primary font-mono">Rp19.900 / mo</span>
                                                </div>
                                                <p class="text-[11px] text-on-surface-variant mt-1 leading-relaxed">
                                                    50 GB storage, 50 forwarding rules, 30 aliases, full AI suite & priority deliverability.
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Email Marketing Addons -->
                                    <div class="space-y-2">
                                        <h5 class="text-xs font-bold text-amber-400 uppercase tracking-wider flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                                            Hostinger Reach (Email Marketing)
                                        </h5>
                                        <div class="space-y-2 text-xs">
                                            <div class="p-2.5 rounded-lg bg-surface-container-high border border-outline-variant/40">
                                                <div class="flex justify-between items-center font-semibold">
                                                    <span class="text-white">Starter Marketing</span>
                                                    <span class="text-amber-400 font-mono">Rp23.900 / mo</span>
                                                </div>
                                                <p class="text-[11px] text-on-surface-variant mt-1 leading-relaxed">
                                                    100 recipients, 200 emails / month. Suitable for basic transactional testing.
                                                </p>
                                            </div>
                                            <div class="p-2.5 rounded-lg bg-surface-container-high border border-outline-variant/40">
                                                <div class="flex justify-between items-center font-semibold">
                                                    <span class="text-white">Grow Marketing</span>
                                                    <span class="text-amber-400 font-mono">Rp36.900 / mo</span>
                                                </div>
                                                <p class="text-[11px] text-on-surface-variant mt-1 leading-relaxed">
                                                    500 recipients, 500 emails / month, 10 AI credits, remove Reach branding, automations.
                                                </p>
                                            </div>
                                            <div class="p-2.5 rounded-lg bg-surface-container-high border border-outline-variant/40">
                                                <div class="flex justify-between items-center font-semibold">
                                                    <span class="text-white">Pro Marketing</span>
                                                    <span class="text-amber-400 font-mono">Rp54.900 / mo</span>
                                                </div>
                                                <p class="text-[11px] text-on-surface-variant mt-1 leading-relaxed">
                                                    1,000 recipients, 7,000 emails / month, 20 AI credits, custom HTML code, send-time optimization.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Other Shared Hosting Providers Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                                <!-- Namecheap -->
                                <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/60 space-y-2 flex flex-col justify-between">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-white">Namecheap</span>
                                            <span class="text-[10px] font-mono text-primary bg-primary/10 px-1.5 py-0.5 rounded">Jellyfish / cPanel</span>
                                        </div>
                                        <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                            • <strong>cPanel Shared:</strong> Max ~500 emails/hour per cPanel domain.<br>
                                            • <strong>Private Email:</strong> Starter (~$1.24/mo per mailbox, 5GB). Pro (~$2.82/mo, 30GB).<br>
                                            • <strong>SMTP Host:</strong> <code class="text-primary font-mono">mail.privateemail.com</code> (Port 465 SSL or 587 TLS).
                                        </p>
                                    </div>
                                    <a href="https://www.namecheap.com/hosting/email/" target="_blank" rel="noopener noreferrer" class="text-[11px] text-primary hover:underline flex items-center gap-1 pt-1 border-t border-outline-variant/30">
                                        View Namecheap Email <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                </div>

                                <!-- Bluehost -->
                                <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/60 space-y-2 flex flex-col justify-between">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-white">Bluehost</span>
                                            <span class="text-[10px] font-mono text-primary bg-primary/10 px-1.5 py-0.5 rounded">cPanel / M365</span>
                                        </div>
                                        <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                            • <strong>Shared cPanel:</strong> Default cap ~500 emails/hour. Internal mail system may defer large sudden bursts.<br>
                                            • <strong>Professional Email:</strong> Integrated with Microsoft 365 or Google Workspace ($2.99–$9.99/mo).<br>
                                            • <strong>SMTP Host:</strong> <code class="text-primary font-mono">box###.bluehost.com</code> or <code class="text-primary font-mono">mail.yourdomain.com</code> (Port 465 SSL).
                                        </p>
                                    </div>
                                    <a href="https://www.bluehost.com/professional-email" target="_blank" rel="noopener noreferrer" class="text-[11px] text-primary hover:underline flex items-center gap-1 pt-1 border-t border-outline-variant/30">
                                        View Bluehost Email <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                </div>

                                <!-- SiteGround -->
                                <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/60 space-y-2 flex flex-col justify-between">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-white">SiteGround</span>
                                            <span class="text-[10px] font-mono text-primary bg-primary/10 px-1.5 py-0.5 rounded">Site Tools</span>
                                        </div>
                                        <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                            • <strong>Site Tools Mail:</strong> Included in hosting (StartUp, GrowBig, GoGeek).<br>
                                            • <strong>Rate Limits:</strong> ~400 emails/hour on StartUp; up to ~800/hour on GoGeek. Strictly intended for transactional mail.<br>
                                            • <strong>SMTP Host:</strong> <code class="text-primary font-mono">mail.yourdomain.com</code> (Port 465 SSL).
                                        </p>
                                    </div>
                                    <a href="https://www.siteground.com/email-hosting" target="_blank" rel="noopener noreferrer" class="text-[11px] text-primary hover:underline flex items-center gap-1 pt-1 border-t border-outline-variant/30">
                                        View SiteGround Email <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                </div>

                                <!-- DreamHost -->
                                <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/60 space-y-2 flex flex-col justify-between">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-white">DreamHost</span>
                                            <span class="text-[10px] font-mono text-primary bg-primary/10 px-1.5 py-0.5 rounded">Custom Panel</span>
                                        </div>
                                        <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                            • <strong>Paid Business Email:</strong> ~$1.99/mo per mailbox (25GB storage).<br>
                                            • <strong>Strict Outbound Policy:</strong> Maximum 100 recipients per hour. Mass marketing prohibited via shared SMTP.<br>
                                            • <strong>SMTP Host:</strong> <code class="text-primary font-mono">smtp.dreamhost.com</code> (Port 465 SSL or 587 TLS).
                                        </p>
                                    </div>
                                    <a href="https://www.dreamhost.com/products/email/" target="_blank" rel="noopener noreferrer" class="text-[11px] text-primary hover:underline flex items-center gap-1 pt-1 border-t border-outline-variant/30">
                                        View DreamHost Email <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                </div>

                                <!-- HostGator -->
                                <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/60 space-y-2 flex flex-col justify-between">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-white">HostGator</span>
                                            <span class="text-[10px] font-mono text-primary bg-primary/10 px-1.5 py-0.5 rounded">cPanel</span>
                                        </div>
                                        <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                            • <strong>cPanel Limit:</strong> Max 500 emails/hour per domain on shared plans.<br>
                                            • <strong>Workspace Option:</strong> Google Workspace addon ($6–$18/mo).<br>
                                            • <strong>SMTP Host:</strong> <code class="text-primary font-mono">mail.yourdomain.com</code> (Port 465 SSL or 587 TLS).
                                        </p>
                                    </div>
                                    <a href="https://www.hostgator.com/email-hosting" target="_blank" rel="noopener noreferrer" class="text-[11px] text-primary hover:underline flex items-center gap-1 pt-1 border-t border-outline-variant/30">
                                        View HostGator Email <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                </div>

                                <!-- GoDaddy -->
                                <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/60 space-y-2 flex flex-col justify-between">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-white">GoDaddy</span>
                                            <span class="text-[10px] font-mono text-primary bg-primary/10 px-1.5 py-0.5 rounded">Microsoft 365</span>
                                        </div>
                                        <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                            • <strong>M365 Reseller:</strong> Email Essentials from ~$1.99–$5.99/mo (10GB-50GB).<br>
                                            • <strong>SMTP Relay Note:</strong> Direct SMTP AUTH requires enabling Authenticated SMTP in the M365 Admin Portal.<br>
                                            • <strong>SMTP Host:</strong> <code class="text-primary font-mono">smtp.office365.com</code> (Port 587 TLS).
                                        </p>
                                    </div>
                                    <a href="https://www.godaddy.com/email" target="_blank" rel="noopener noreferrer" class="text-[11px] text-primary hover:underline flex items-center gap-1 pt-1 border-t border-outline-variant/30">
                                        View GoDaddy Email <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 3: PORT & ENCRYPTION GUIDE -->
                        <div x-show="smtpTab === 'ports'" x-cloak class="space-y-3">
                            <p class="text-xs text-on-surface-variant leading-relaxed">
                                <?= htmlspecialchars(__('docs.m6_1.byo_ports_desc'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                                <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-white">Port 587 (STARTTLS)</span>
                                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">STANDARD</span>
                                    </div>
                                    <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                        The modern standard for email client-to-relay submission (RFC 6409). Starts in cleartext and immediately upgrades connection to TLS. Supported by almost all cloud relays.
                                    </p>
                                </div>
                                <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-white">Port 465 (SSL / SMTPS)</span>
                                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-primary/15 text-primary border border-primary/30">ENCRYPTED</span>
                                    </div>
                                    <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                        Implicit TLS/SSL wrapper connection (RFC 8314). Required by Hostinger, Namecheap cPanel, and selected enterprise relays. Highly reliable when hosting firewalls restrict 587.
                                    </p>
                                </div>
                                <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-white">Port 25 (Plain / MTA)</span>
                                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-error/15 text-error border border-error/30">BLOCKED</span>
                                    </div>
                                    <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                        Server-to-server MTA routing. Almost universally blocked on cloud hosts (Hostinger, AWS, DigitalOcean, Hetzner, etc.) to combat spam. Do NOT use for outbound SMTP credentials.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 6.1.1 Managed Amazon SES Relay & Custom Sender Domains Sub-Section -->
                    <div id="settings-ses-relay" class="space-y-4 pt-4 border-t border-outline-variant/40">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-primary"></span>
                                <h4 class="text-sm sm:text-base font-bold text-white"><?= htmlspecialchars(__('docs.m6_1.ses_section_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-amber-500/15 text-amber-500 border border-amber-500/30">MANAGED SES</span>
                            </div>
                            <button type="button" @click="copyAnchorLink('settings-ses-relay')" class="text-xs text-amber-400 font-mono hover:underline">#settings-ses-relay</button>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.m6_1.ses_section_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 text-xs">
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-primary shrink-0"></span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_1.card2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-secondary shrink-0"></span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_1.card3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2 flex flex-col justify-between">
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full bg-tertiary shrink-0"></span>
                                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_1.card4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-mono font-bold bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">Easy DKIM</span>
                                    </div>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="pt-2 border-t border-outline-variant/40 flex items-center justify-between">
                                    <a href="#settings-ses-dkim-guide" class="text-[11px] font-mono font-bold text-cyan-400 hover:text-cyan-300 transition-colors inline-flex items-center gap-1">
                                        <span><?= htmlspecialchars(__('docs.m6_1.card4_jump'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </a>
                                    <span class="text-[10px] font-mono text-on-surface-variant">8 Guides</span>
                                </div>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-primary-container shrink-0"></span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_1.card5_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.card5_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-secondary-container shrink-0"></span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_1.card6_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.card6_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- SES Relay sending rules (commitments enforced by the relay) -->
                    <div id="settings-ses-rules" class="space-y-4 pt-4 border-t border-outline-variant/40">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-primary"></span>
                                <h4 class="text-sm sm:text-base font-bold text-white"><?= htmlspecialchars(__('docs.m6_1.rules_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            </div>
                            <button type="button" @click="copyAnchorLink('settings-ses-rules')" class="text-xs text-amber-400 font-mono hover:underline">#settings-ses-rules</button>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.m6_1.rules_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 text-xs">
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-primary shrink-0"></span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_1.rules_c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.rules_c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-secondary shrink-0"></span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_1.rules_c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.rules_c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-tertiary shrink-0"></span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_1.rules_c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.rules_c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-primary-container shrink-0"></span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_1.rules_c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.rules_c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-secondary-container shrink-0"></span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_1.rules_c5_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.rules_c5_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-tertiary-container shrink-0"></span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_1.rules_c6_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.rules_c6_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Easy DKIM Multi-Provider DNS Setup Guide Deep-Dive -->
                    <div id="settings-ses-dkim-guide" x-data="{ dkimTab: 'general' }" class="p-5 sm:p-6 rounded-2xl bg-surface-container-high border border-cyan-500/30 space-y-5">
                        <!-- Guide Header -->
                        <div class="flex items-center justify-between border-b border-outline-variant/60 pb-4 flex-wrap gap-3">
                            <div class="flex items-center gap-3">
                                <div class="p-2.5 rounded-xl bg-cyan-500/15 text-cyan-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                </div>
                                <div>
                                    <span class="text-[10px] font-mono font-bold uppercase text-cyan-400 tracking-wider"><?= htmlspecialchars(__('docs.m6_1.dkim_guide_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <h4 class="text-base sm:text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m6_1.dkim_guide_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                                </div>
                            </div>
                            <button type="button" @click="copyAnchorLink('settings-ses-dkim-guide')" class="text-xs text-cyan-400 font-mono hover:underline">#settings-ses-dkim-guide</button>
                        </div>

                        <p class="text-xs text-on-surface leading-relaxed">
                            <?= htmlspecialchars(__('docs.m6_1.dkim_guide_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <!-- Provider Navigation Pills / Tabs -->
                        <div class="flex flex-wrap gap-1.5 border-b border-outline-variant/40 pb-3">
                            <button type="button" @click="dkimTab = 'general'" :class="dkimTab === 'general' ? 'bg-cyan-500 text-slate-950 font-bold shadow' : 'bg-surface-container hover:bg-surface-container-highest text-on-surface-variant hover:text-white'" class="px-3 py-1.5 rounded-lg text-xs font-mono transition-all">
                                <?= htmlspecialchars(__('docs.m6_1.dkim_tab_general'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                            <button type="button" @click="dkimTab = 'hostinger'" :class="dkimTab === 'hostinger' ? 'bg-cyan-500 text-slate-950 font-bold shadow' : 'bg-surface-container hover:bg-surface-container-highest text-on-surface-variant hover:text-white'" class="px-3 py-1.5 rounded-lg text-xs font-mono transition-all">
                                <?= htmlspecialchars(__('docs.m6_1.dkim_tab_hostinger'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                            <button type="button" @click="dkimTab = 'dreamhost'" :class="dkimTab === 'dreamhost' ? 'bg-cyan-500 text-slate-950 font-bold shadow' : 'bg-surface-container hover:bg-surface-container-highest text-on-surface-variant hover:text-white'" class="px-3 py-1.5 rounded-lg text-xs font-mono transition-all">
                                <?= htmlspecialchars(__('docs.m6_1.dkim_tab_dreamhost'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                            <button type="button" @click="dkimTab = 'namecheap'" :class="dkimTab === 'namecheap' ? 'bg-cyan-500 text-slate-950 font-bold shadow' : 'bg-surface-container hover:bg-surface-container-highest text-on-surface-variant hover:text-white'" class="px-3 py-1.5 rounded-lg text-xs font-mono transition-all">
                                <?= htmlspecialchars(__('docs.m6_1.dkim_tab_namecheap'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                            <button type="button" @click="dkimTab = 'bluehost'" :class="dkimTab === 'bluehost' ? 'bg-cyan-500 text-slate-950 font-bold shadow' : 'bg-surface-container hover:bg-surface-container-highest text-on-surface-variant hover:text-white'" class="px-3 py-1.5 rounded-lg text-xs font-mono transition-all">
                                <?= htmlspecialchars(__('docs.m6_1.dkim_tab_bluehost'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                            <button type="button" @click="dkimTab = 'siteground'" :class="dkimTab === 'siteground' ? 'bg-cyan-500 text-slate-950 font-bold shadow' : 'bg-surface-container hover:bg-surface-container-highest text-on-surface-variant hover:text-white'" class="px-3 py-1.5 rounded-lg text-xs font-mono transition-all">
                                <?= htmlspecialchars(__('docs.m6_1.dkim_tab_siteground'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                            <button type="button" @click="dkimTab = 'hostgator'" :class="dkimTab === 'hostgator' ? 'bg-cyan-500 text-slate-950 font-bold shadow' : 'bg-surface-container hover:bg-surface-container-highest text-on-surface-variant hover:text-white'" class="px-3 py-1.5 rounded-lg text-xs font-mono transition-all">
                                <?= htmlspecialchars(__('docs.m6_1.dkim_tab_hostgator'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                            <button type="button" @click="dkimTab = 'godaddy'" :class="dkimTab === 'godaddy' ? 'bg-cyan-500 text-slate-950 font-bold shadow' : 'bg-surface-container hover:bg-surface-container-highest text-on-surface-variant hover:text-white'" class="px-3 py-1.5 rounded-lg text-xs font-mono transition-all">
                                <?= htmlspecialchars(__('docs.m6_1.dkim_tab_godaddy'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </div>

                        <!-- TAB 1: GENERAL (Universal Rules & Anatomy) -->
                        <div x-show="dkimTab === 'general'" x-cloak class="space-y-4">
                            <div class="space-y-1.5">
                                <h5 class="text-sm font-bold text-white flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                                    <?= htmlspecialchars(__('docs.m6_1.dkim_gen_title'), ENT_QUOTES, 'UTF-8') ?>
                                </h5>
                                <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_gen_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>

                            <!-- 3 CNAME Record Anatomy Mock Table -->
                            <div class="overflow-x-auto rounded-xl border border-outline-variant/60 bg-surface-container-lowest">
                                <table class="w-full text-[11px] font-mono text-left">
                                    <thead class="bg-surface-container border-b border-outline-variant/60 text-on-surface-variant">
                                        <tr>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_type'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_host'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_value'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_ttl'), ENT_QUOTES, 'UTF-8') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-outline-variant/40 text-on-surface">
                                        <tr class="hover:bg-surface-container/50">
                                            <td class="px-3 py-2 text-cyan-400 font-bold">CNAME</td>
                                            <td class="px-3 py-2 text-white">&lt;token1&gt;._domainkey<span class="text-on-surface-variant">.yourdomain.com</span></td>
                                            <td class="px-3 py-2 text-emerald-400">&lt;token1&gt;.dkim.amazonses.com</td>
                                            <td class="px-3 py-2 text-on-surface-variant">300 (or Auto)</td>
                                        </tr>
                                        <tr class="hover:bg-surface-container/50">
                                            <td class="px-3 py-2 text-cyan-400 font-bold">CNAME</td>
                                            <td class="px-3 py-2 text-white">&lt;token2&gt;._domainkey<span class="text-on-surface-variant">.yourdomain.com</span></td>
                                            <td class="px-3 py-2 text-emerald-400">&lt;token2&gt;.dkim.amazonses.com</td>
                                            <td class="px-3 py-2 text-on-surface-variant">300 (or Auto)</td>
                                        </tr>
                                        <tr class="hover:bg-surface-container/50">
                                            <td class="px-3 py-2 text-cyan-400 font-bold">CNAME</td>
                                            <td class="px-3 py-2 text-white">&lt;token3&gt;._domainkey<span class="text-on-surface-variant">.yourdomain.com</span></td>
                                            <td class="px-3 py-2 text-emerald-400">&lt;token3&gt;.dkim.amazonses.com</td>
                                            <td class="px-3 py-2 text-on-surface-variant">300 (or Auto)</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- 3 Golden Rules Grid -->
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-1">
                                <div class="p-3.5 rounded-xl bg-surface-container border border-amber-500/30 space-y-1.5">
                                    <div class="flex items-center gap-2">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">RULE 1</span>
                                        <h6 class="text-xs font-bold text-white"><?= htmlspecialchars(__('docs.m6_1.dkim_gen_rule1_title'), ENT_QUOTES, 'UTF-8') ?></h6>
                                    </div>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed break-words"><?= htmlspecialchars(__('docs.m6_1.dkim_gen_rule1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3.5 rounded-xl bg-surface-container border border-cyan-500/30 space-y-1.5">
                                    <div class="flex items-center gap-2">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">RULE 2</span>
                                        <h6 class="text-xs font-bold text-white"><?= htmlspecialchars(__('docs.m6_1.dkim_gen_rule2_title'), ENT_QUOTES, 'UTF-8') ?></h6>
                                    </div>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed break-words"><?= htmlspecialchars(__('docs.m6_1.dkim_gen_rule2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3.5 rounded-xl bg-surface-container border border-purple-500/30 space-y-1.5">
                                    <div class="flex items-center gap-2">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-purple-500/10 text-purple-400 border border-purple-500/20">RULE 3</span>
                                        <h6 class="text-xs font-bold text-white"><?= htmlspecialchars(__('docs.m6_1.dkim_gen_rule3_title'), ENT_QUOTES, 'UTF-8') ?></h6>
                                    </div>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed break-words"><?= htmlspecialchars(__('docs.m6_1.dkim_gen_rule3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>

                            <!-- CLI Diagnostics Snippet -->
                            <div class="p-3.5 rounded-xl bg-surface-container-lowest border border-outline-variant/60 space-y-1.5">
                                <span class="text-[10px] font-mono text-cyan-400 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_gen_cli_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <pre class="p-2.5 rounded bg-surface-container font-mono text-[11px] text-cyan-300 overflow-x-auto select-all"># Check resolution via dig (macOS / Linux):
dig CNAME &lt;token1&gt;._domainkey.yourdomain.com +short

# Check resolution via nslookup (Windows / PowerShell):
nslookup -type=CNAME &lt;token1&gt;._domainkey.yourdomain.com</pre>
                            </div>
                        </div>

                        <!-- TAB 2: HOSTINGER -->
                        <div x-show="dkimTab === 'hostinger'" x-cloak class="space-y-4">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <h5 class="text-sm font-bold text-white flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                                    <?= htmlspecialchars(__('docs.m6_1.dkim_hos_title'), ENT_QUOTES, 'UTF-8') ?>
                                </h5>
                                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container border border-outline-variant text-cyan-300">hPanel DNS</span>
                            </div>

                            <!-- Nav Path -->
                            <div class="p-3 rounded-lg bg-surface-container-lowest border border-outline-variant/60 flex items-center gap-2 text-xs font-mono text-cyan-300">
                                <svg class="w-4 h-4 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                <span><?= htmlspecialchars(__('docs.m6_1.dkim_hos_nav'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>

                            <!-- Form Field Table -->
                            <div class="overflow-x-auto rounded-xl border border-outline-variant/60 bg-surface-container-lowest">
                                <table class="w-full text-[11px] font-mono text-left">
                                    <thead class="bg-surface-container border-b border-outline-variant/60 text-on-surface-variant">
                                        <tr>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_type'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_host'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_value'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_ttl'), ENT_QUOTES, 'UTF-8') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-outline-variant/40 text-on-surface">
                                        <tr>
                                            <td class="px-3 py-2 text-cyan-400 font-bold">CNAME</td>
                                            <td class="px-3 py-2 text-white">&lt;token&gt;._domainkey <span class="text-xs text-amber-400 font-sans font-normal">(hPanel auto-appends .yourdomain.com)</span></td>
                                            <td class="px-3 py-2 text-emerald-400">&lt;token&gt;.dkim.amazonses.com</td>
                                            <td class="px-3 py-2 text-on-surface-variant">300 (or 14400)</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Steps Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">1</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hos_step1'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">2</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hos_step2'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">3</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hos_step3'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">4</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hos_step4'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">5</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hos_step5'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">6</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hos_step6'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>

                            <!-- Pro-Tip Callout -->
                            <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/30 text-xs text-amber-200 flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span class="leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hos_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>

                        <!-- TAB 3: DREAMHOST -->
                        <div x-show="dkimTab === 'dreamhost'" x-cloak class="space-y-4">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <h5 class="text-sm font-bold text-white flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                                    <?= htmlspecialchars(__('docs.m6_1.dkim_dh_title'), ENT_QUOTES, 'UTF-8') ?>
                                </h5>
                                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container border border-outline-variant text-cyan-300">DreamHost Web Panel</span>
                            </div>

                            <!-- Nav Path -->
                            <div class="p-3 rounded-lg bg-surface-container-lowest border border-outline-variant/60 flex items-center gap-2 text-xs font-mono text-cyan-300">
                                <svg class="w-4 h-4 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                <span><?= htmlspecialchars(__('docs.m6_1.dkim_dh_nav'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>

                            <!-- Form Field Table -->
                            <div class="overflow-x-auto rounded-xl border border-outline-variant/60 bg-surface-container-lowest">
                                <table class="w-full text-[11px] font-mono text-left">
                                    <thead class="bg-surface-container border-b border-outline-variant/60 text-on-surface-variant">
                                        <tr>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_type'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_host'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_value'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_ttl'), ENT_QUOTES, 'UTF-8') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-outline-variant/40 text-on-surface">
                                        <tr>
                                            <td class="px-3 py-2 text-cyan-400 font-bold">CNAME</td>
                                            <td class="px-3 py-2 text-white">&lt;token&gt;._domainkey <span class="text-xs text-amber-400 font-sans font-normal">(DreamHost appends .yourdomain.com)</span></td>
                                            <td class="px-3 py-2 text-emerald-400">&lt;token&gt;.dkim.amazonses.com</td>
                                            <td class="px-3 py-2 text-on-surface-variant">Default</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Steps Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">1</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_dh_step1'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">2</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_dh_step2'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">3</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_dh_step3'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">4</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_dh_step4'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">5</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_dh_step5'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">6</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_dh_step6'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>

                            <!-- Pro-Tip Callout -->
                            <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/30 text-xs text-amber-200 flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span class="leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_dh_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>

                        <!-- TAB 4: NAMECHEAP -->
                        <div x-show="dkimTab === 'namecheap'" x-cloak class="space-y-4">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <h5 class="text-sm font-bold text-white flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                                    <?= htmlspecialchars(__('docs.m6_1.dkim_nc_title'), ENT_QUOTES, 'UTF-8') ?>
                                </h5>
                                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container border border-outline-variant text-cyan-300">Advanced DNS</span>
                            </div>

                            <!-- Nav Path -->
                            <div class="p-3 rounded-lg bg-surface-container-lowest border border-outline-variant/60 flex items-center gap-2 text-xs font-mono text-cyan-300">
                                <svg class="w-4 h-4 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                <span><?= htmlspecialchars(__('docs.m6_1.dkim_nc_nav'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>

                            <!-- Form Field Table -->
                            <div class="overflow-x-auto rounded-xl border border-outline-variant/60 bg-surface-container-lowest">
                                <table class="w-full text-[11px] font-mono text-left">
                                    <thead class="bg-surface-container border-b border-outline-variant/60 text-on-surface-variant">
                                        <tr>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_type'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_host'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_value'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_ttl'), ENT_QUOTES, 'UTF-8') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-outline-variant/40 text-on-surface">
                                        <tr>
                                            <td class="px-3 py-2 text-cyan-400 font-bold">CNAME Record</td>
                                            <td class="px-3 py-2 text-white">&lt;token&gt;._domainkey <span class="text-xs text-amber-400 font-sans font-normal">(never paste root domain here)</span></td>
                                            <td class="px-3 py-2 text-emerald-400">&lt;token&gt;.dkim.amazonses.com</td>
                                            <td class="px-3 py-2 text-on-surface-variant">Automatic (or 1 min)</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Steps Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">1</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_nc_step1'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">2</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_nc_step2'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">3</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_nc_step3'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">4</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_nc_step4'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">5</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_nc_step5'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">6</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_nc_step6'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>

                            <!-- Pro-Tip Callout -->
                            <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/30 text-xs text-amber-200 flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span class="leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_nc_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>

                        <!-- TAB 5: BLUEHOST -->
                        <div x-show="dkimTab === 'bluehost'" x-cloak class="space-y-4">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <h5 class="text-sm font-bold text-white flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                                    <?= htmlspecialchars(__('docs.m6_1.dkim_bh_title'), ENT_QUOTES, 'UTF-8') ?>
                                </h5>
                                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container border border-outline-variant text-cyan-300">Bluehost DNS</span>
                            </div>

                            <!-- Nav Path -->
                            <div class="p-3 rounded-lg bg-surface-container-lowest border border-outline-variant/60 flex items-center gap-2 text-xs font-mono text-cyan-300">
                                <svg class="w-4 h-4 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                <span><?= htmlspecialchars(__('docs.m6_1.dkim_bh_nav'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>

                            <!-- Form Field Table -->
                            <div class="overflow-x-auto rounded-xl border border-outline-variant/60 bg-surface-container-lowest">
                                <table class="w-full text-[11px] font-mono text-left">
                                    <thead class="bg-surface-container border-b border-outline-variant/60 text-on-surface-variant">
                                        <tr>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_type'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_host'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_value'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_ttl'), ENT_QUOTES, 'UTF-8') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-outline-variant/40 text-on-surface">
                                        <tr>
                                            <td class="px-3 py-2 text-cyan-400 font-bold">CNAME</td>
                                            <td class="px-3 py-2 text-white">&lt;token&gt;._domainkey <span class="text-xs text-amber-400 font-sans font-normal">(Bluehost handles suffix automatically)</span></td>
                                            <td class="px-3 py-2 text-emerald-400">&lt;token&gt;.dkim.amazonses.com</td>
                                            <td class="px-3 py-2 text-on-surface-variant">4 Hours (or Default)</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Steps Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">1</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_bh_step1'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">2</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_bh_step2'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">3</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_bh_step3'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">4</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_bh_step4'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">5</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_bh_step5'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">6</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_bh_step6'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>

                            <!-- Pro-Tip Callout -->
                            <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/30 text-xs text-amber-200 flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span class="leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_bh_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>

                        <!-- TAB 6: SITEGROUND -->
                        <div x-show="dkimTab === 'siteground'" x-cloak class="space-y-4">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <h5 class="text-sm font-bold text-white flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                                    <?= htmlspecialchars(__('docs.m6_1.dkim_sg_title'), ENT_QUOTES, 'UTF-8') ?>
                                </h5>
                                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container border border-outline-variant text-cyan-300">Site Tools DNS</span>
                            </div>

                            <!-- Nav Path -->
                            <div class="p-3 rounded-lg bg-surface-container-lowest border border-outline-variant/60 flex items-center gap-2 text-xs font-mono text-cyan-300">
                                <svg class="w-4 h-4 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                <span><?= htmlspecialchars(__('docs.m6_1.dkim_sg_nav'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>

                            <!-- Form Field Table -->
                            <div class="overflow-x-auto rounded-xl border border-outline-variant/60 bg-surface-container-lowest">
                                <table class="w-full text-[11px] font-mono text-left">
                                    <thead class="bg-surface-container border-b border-outline-variant/60 text-on-surface-variant">
                                        <tr>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_type'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_host'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_value'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_ttl'), ENT_QUOTES, 'UTF-8') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-outline-variant/40 text-on-surface">
                                        <tr>
                                            <td class="px-3 py-2 text-cyan-400 font-bold">CNAME</td>
                                            <td class="px-3 py-2 text-white">&lt;token&gt;._domainkey <span class="text-xs text-amber-400 font-sans font-normal">(Site Tools appends .yourdomain.com)</span></td>
                                            <td class="px-3 py-2 text-emerald-400">&lt;token&gt;.dkim.amazonses.com</td>
                                            <td class="px-3 py-2 text-on-surface-variant">1 hour (3600)</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Steps Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">1</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_sg_step1'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">2</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_sg_step2'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">3</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_sg_step3'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">4</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_sg_step4'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">5</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_sg_step5'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">6</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_sg_step6'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>

                            <!-- Pro-Tip Callout -->
                            <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/30 text-xs text-amber-200 flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span class="leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_sg_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>

                        <!-- TAB 7: HOSTGATOR -->
                        <div x-show="dkimTab === 'hostgator'" x-cloak class="space-y-4">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <h5 class="text-sm font-bold text-white flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                                    <?= htmlspecialchars(__('docs.m6_1.dkim_hg_title'), ENT_QUOTES, 'UTF-8') ?>
                                </h5>
                                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container border border-outline-variant text-cyan-300">cPanel Zone Editor</span>
                            </div>

                            <!-- Nav Path -->
                            <div class="p-3 rounded-lg bg-surface-container-lowest border border-outline-variant/60 flex items-center gap-2 text-xs font-mono text-cyan-300">
                                <svg class="w-4 h-4 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                <span><?= htmlspecialchars(__('docs.m6_1.dkim_hg_nav'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>

                            <!-- Form Field Table -->
                            <div class="overflow-x-auto rounded-xl border border-outline-variant/60 bg-surface-container-lowest">
                                <table class="w-full text-[11px] font-mono text-left">
                                    <thead class="bg-surface-container border-b border-outline-variant/60 text-on-surface-variant">
                                        <tr>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_type'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_host'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_value'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_ttl'), ENT_QUOTES, 'UTF-8') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-outline-variant/40 text-on-surface">
                                        <tr>
                                            <td class="px-3 py-2 text-cyan-400 font-bold">CNAME</td>
                                            <td class="px-3 py-2 text-white">&lt;token&gt;._domainkey <span class="text-xs text-amber-400 font-sans font-normal">(cPanel automatically appends dot)</span></td>
                                            <td class="px-3 py-2 text-emerald-400">&lt;token&gt;.dkim.amazonses.com</td>
                                            <td class="px-3 py-2 text-on-surface-variant">14400 (or 3600)</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Steps Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">1</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hg_step1'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">2</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hg_step2'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">3</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hg_step3'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">4</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hg_step4'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">5</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hg_step5'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">6</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hg_step6'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>

                            <!-- Pro-Tip Callout -->
                            <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/30 text-xs text-amber-200 flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span class="leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_hg_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>

                        <!-- TAB 8: GODADDY -->
                        <div x-show="dkimTab === 'godaddy'" x-cloak class="space-y-4">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <h5 class="text-sm font-bold text-white flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                                    <?= htmlspecialchars(__('docs.m6_1.dkim_gd_title'), ENT_QUOTES, 'UTF-8') ?>
                                </h5>
                                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container border border-outline-variant text-cyan-300">GoDaddy DNS</span>
                            </div>

                            <!-- Nav Path -->
                            <div class="p-3 rounded-lg bg-surface-container-lowest border border-outline-variant/60 flex items-center gap-2 text-xs font-mono text-cyan-300">
                                <svg class="w-4 h-4 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                <span><?= htmlspecialchars(__('docs.m6_1.dkim_gd_nav'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>

                            <!-- Form Field Table -->
                            <div class="overflow-x-auto rounded-xl border border-outline-variant/60 bg-surface-container-lowest">
                                <table class="w-full text-[11px] font-mono text-left">
                                    <thead class="bg-surface-container border-b border-outline-variant/60 text-on-surface-variant">
                                        <tr>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_type'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_host'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_value'), ENT_QUOTES, 'UTF-8') ?></th>
                                            <th class="px-3 py-2 uppercase font-bold"><?= htmlspecialchars(__('docs.m6_1.dkim_tbl_ttl'), ENT_QUOTES, 'UTF-8') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-outline-variant/40 text-on-surface">
                                        <tr>
                                            <td class="px-3 py-2 text-cyan-400 font-bold">CNAME</td>
                                            <td class="px-3 py-2 text-white">&lt;token&gt;._domainkey <span class="text-xs text-amber-400 font-sans font-normal">(never include root domain in GoDaddy)</span></td>
                                            <td class="px-3 py-2 text-emerald-400">&lt;token&gt;.dkim.amazonses.com</td>
                                            <td class="px-3 py-2 text-on-surface-variant">1/2 Hour (or Default)</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Steps Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">1</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_gd_step1'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">2</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_gd_step2'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">3</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_gd_step3'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">4</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_gd_step4'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">5</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_gd_step5'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container border border-outline-variant/60 space-y-1">
                                    <span class="w-4 h-4 rounded-full bg-cyan-500/20 text-cyan-400 font-mono text-[10px] font-bold flex items-center justify-center">6</span>
                                    <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_gd_step6'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>

                            <!-- Pro-Tip Callout -->
                            <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/30 text-xs text-amber-200 flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span class="leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_gd_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>

                        <!-- 1-Click Verification & Propagation Note (Always Visible) -->
                        <div class="p-3.5 rounded-xl bg-cyan-500/10 border border-cyan-500/30 text-xs text-cyan-200 flex items-start gap-3">
                            <div class="p-1 rounded-md bg-cyan-500/20 text-cyan-400 shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            </div>
                            <div class="space-y-1">
                                <span class="font-bold text-white font-mono uppercase text-[11px]"><?= htmlspecialchars(__('docs.m6_1.dkim_verify_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-cyan-100/90 leading-relaxed"><?= htmlspecialchars(__('docs.m6_1.dkim_verify_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6.2 Worker Background Heartbeat, 1-Minute Cron & Concurrency Guard -->
                <div id="settings-system-worker" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m6_2.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('settings-system-worker')" class="text-xs text-primary font-mono hover:underline">#settings-system-worker</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m6_2.what'), ENT_QUOTES, 'UTF-8') ?></p>

                    <div class="space-y-3 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m6_2.copy_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m6_2.copy_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>

                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m6_2.hosts_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m6_2.hosts_intro'), ENT_QUOTES, 'UTF-8') ?></p>
                            <?php foreach (\App\Lib\CronGuide::HOSTS as $cronHost) : ?>
                                <details class="rounded-lg bg-surface-container-lowest border border-outline-variant/40 p-3">
                                    <summary class="cursor-pointer select-none font-bold text-white"><?= htmlspecialchars($cronHost['name'], ENT_QUOTES, 'UTF-8') ?></summary>
                                    <div class="mt-2 space-y-2 text-on-surface-variant leading-relaxed">
                                        <?php if ($cronHost['access'] !== null) : ?>
                                            <p><?= htmlspecialchars(__($cronHost['access']), ENT_QUOTES, 'UTF-8') ?></p>
                                        <?php endif; ?>
                                        <?= \App\Lib\CronGuide::list($cronHost['steps'] ?? \App\Lib\CronGuide::CPANEL_STEPS) ?>
                                        <?= \App\Lib\CronGuide::note($cronHost['limit']) ?>
                                    </div>
                                </details>
                            <?php endforeach; ?>
                        </div>

                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m6_2.web_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="text-on-surface-variant leading-relaxed"><?= \App\Lib\CronGuide::list('docs.m6_2.web_steps') ?></div>
                        </div>

                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m6_2.check_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.m6_2.check_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>

                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white"><?= htmlspecialchars(__('docs.m6_2.fix_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="text-on-surface-variant leading-relaxed"><?= \App\Lib\CronGuide::list('docs.m6_2.fix_list', 'list-disc') ?></div>
                        </div>
                    </div>

                    <h4 class="text-sm font-bold text-white pt-2"><?= htmlspecialchars(__('docs.m6_2.tech_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m6_2.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_2.card1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <pre class="p-2.5 rounded bg-surface-container-lowest font-mono text-[11px] text-primary overflow-x-auto select-all">* * * * * php /home/USER/your-folder/worker.php &gt;/dev/null 2&gt;&amp;1</pre>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_2.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_2.card2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <pre class="p-2.5 rounded bg-surface-container-lowest font-mono text-[11px] text-secondary overflow-x-auto select-all">GET https://your-domain.com/cron.php?token=SECURE_TOKEN</pre>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_2.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_2.card3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_2.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_2.card4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_2.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 6.3 Global 23 Locales, RTL Arabic & Admin Security Machine -->
                <div id="settings-account-theme" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m6_3.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('settings-account-theme')" class="text-xs text-primary font-mono hover:underline">#settings-account-theme</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m6_3.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3.card1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3.card2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3.card3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3.card4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <!-- 6.3.1 Two-Factor Authentication (TOTP) & QR Code Setup -->
                    <div id="settings-account-2fa" class="space-y-4 pt-4 border-t border-outline-variant/40">
                        <div class="flex items-center justify-between">
                            <h4 class="text-base font-bold text-white"><?= htmlspecialchars(__('docs.m6_3_2fa.title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <button type="button" @click="copyAnchorLink('settings-account-2fa')" class="text-xs text-primary font-mono hover:underline">#settings-account-2fa</button>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.m6_3_2fa.desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_2fa.c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_2fa.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_2fa.c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_2fa.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_2fa.c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_2fa.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_2fa.c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_2fa.c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_2fa.c5_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_2fa.c5_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_2fa.c6_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_2fa.c6_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- 6.3.2 Signup Protection (Cloudflare Turnstile) -->
                    <div id="settings-account-turnstile" class="space-y-4 pt-4 border-t border-outline-variant/40">
                        <div class="flex items-center justify-between">
                            <h4 class="text-base font-bold text-white"><?= htmlspecialchars(__('docs.m6_3_ts.title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <button type="button" @click="copyAnchorLink('settings-account-turnstile')" class="text-xs text-primary font-mono hover:underline">#settings-account-turnstile</button>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.m6_3_ts.desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-primary/20 text-primary text-[11px] font-bold font-mono">1</span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_ts.s1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_ts.s1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-primary/20 text-primary text-[11px] font-bold font-mono">2</span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_ts.s2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_ts.s2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-primary/20 text-primary text-[11px] font-bold font-mono">3</span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_ts.s3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_ts.s3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-primary/20 text-primary text-[11px] font-bold font-mono">4</span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_ts.s4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_ts.s4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-primary/20 text-primary text-[11px] font-bold font-mono">5</span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_ts.s5_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_ts.s5_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-primary/20 text-primary text-[11px] font-bold font-mono">6</span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_ts.s6_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_ts.s6_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-primary/20 text-primary text-[11px] font-bold font-mono">7</span>
                                    <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_ts.s7_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_ts.s7_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_ts.n1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_ts.n1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_ts.n2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_ts.n2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_ts.n3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_ts.n3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3_ts.n4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3_ts.n4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- 6.3.3 WebAuthn Passkeys & Hardware Security Keys -->
                    <div id="settings-account-passkeys" class="space-y-4 pt-4 border-t border-outline-variant/40">
                        <div class="flex items-center justify-between">
                            <h4 class="text-base font-bold text-white"><?= htmlspecialchars(__('docs.m6_3.passkeys_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <button type="button" @click="copyAnchorLink('settings-account-passkeys')" class="text-xs text-primary font-mono hover:underline">#settings-account-passkeys</button>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.m6_3.passkeys_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 text-xs">
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3.counter_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3.counter_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3.hardware_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3.hardware_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2 sm:col-span-2 lg:col-span-1">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_3.multi_factor_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_3.multi_factor_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6.4 Scoped REST API Keys & Developer Programmatic Access -->
                <div id="settings-api-keys" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m6_4.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('settings-api-keys')" class="text-xs text-primary font-mono hover:underline">#settings-api-keys</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m6_4.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_4.card1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_4.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_4.card2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_4.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_4.card3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_4.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_4.card4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_4.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 6.5 Outbound Event Webhooks & HMAC-SHA256 Cryptographic Delivery -->
                <div id="settings-webhooks" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m6_5.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('settings-webhooks')" class="text-xs text-primary font-mono hover:underline">#settings-webhooks</button>
                    </div>
                    <div class="p-3 rounded-xl bg-primary/10 border border-primary/30 text-xs">
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.groups.webhook'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m6_5.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_5.card1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_5.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_5.card2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_5.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_5.card3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_5.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_5.card4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_5.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 6.6 The 4-Pillar Deliverability Suite (SPF, DKIM, DMARC, BIMI) -->
                <div id="settings-deliverability" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m6_6.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('settings-deliverability')" class="text-xs text-primary font-mono hover:underline">#settings-deliverability</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m6_6.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-mono text-primary font-bold"><?= htmlspecialchars(__('docs.m6_6.card1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m6_6.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-mono text-secondary font-bold"><?= htmlspecialchars(__('docs.m6_6.card2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m6_6.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-mono text-tertiary font-bold"><?= htmlspecialchars(__('docs.m6_6.card3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m6_6.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60">
                            <span class="font-mono text-[#f59e0b] font-bold"><?= htmlspecialchars(__('docs.m6_6.card4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant mt-1"><?= htmlspecialchars(__('docs.m6_6.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- 6.7 Dual-Mode AI Engine: BYOK Providers & MarbleSend AI Credits -->
                <div id="settings-ai-providers" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m6_7.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('settings-ai-providers')" class="text-xs text-primary font-mono hover:underline">#settings-ai-providers</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m6_7.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <!-- Dual-Mode AI Architecture Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 pt-1">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">BYOK</span>
                                <span class="font-bold text-white font-mono text-xs"><?= htmlspecialchars(__('docs.m6_7.dual_byok_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.dual_byok_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-primary/10 text-primary border border-primary/20">METERED</span>
                                <span class="font-bold text-white font-mono text-xs"><?= htmlspecialchars(__('docs.m6_7.dual_credits_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.dual_credits_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">DYNAMIC</span>
                                <span class="font-bold text-white font-mono text-xs"><?= htmlspecialchars(__('docs.m6_7.pricing_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.pricing_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">PRIVACY</span>
                                <span class="font-bold text-white font-mono text-xs"><?= htmlspecialchars(__('docs.m6_7.privacy_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.privacy_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <!-- 6.7.1 Default Model Selection & Execution Routing -->
                    <div id="settings-ai-default-model" class="space-y-4 pt-4 border-t border-outline-variant/40">
                        <div class="flex items-center justify-between">
                            <h4 class="text-base font-bold text-white"><?= htmlspecialchars(__('docs.m6_7.default_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <button type="button" @click="copyAnchorLink('settings-ai-default-model')" class="text-xs text-primary font-mono hover:underline">#settings-ai-default-model</button>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.m6_7.default_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_7.default_c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.default_c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_7.default_c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.default_c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_7.default_c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.default_c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_7.default_c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.default_c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- 6.7.2 MarbleSend AI Credits & Managed Relay Hub -->
                    <div id="settings-ai-credits" class="space-y-4 pt-4 border-t border-outline-variant/40">
                        <div class="flex items-center justify-between">
                            <h4 class="text-base font-bold text-white"><?= htmlspecialchars(__('docs.m6_7.credits_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <button type="button" @click="copyAnchorLink('settings-ai-credits')" class="text-xs text-primary font-mono hover:underline">#settings-ai-credits</button>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.m6_7.credits_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_7.credits_c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.credits_c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_7.credits_c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.credits_c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_7.credits_c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.credits_c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_7.credits_c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.credits_c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- 6.7.3 Configured Providers & BYOK Infrastructure -->
                    <div id="settings-ai-configured-providers" class="space-y-4 pt-4 border-t border-outline-variant/40">
                        <div class="flex items-center justify-between">
                            <h4 class="text-base font-bold text-white"><?= htmlspecialchars(__('docs.m6_7.providers_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <button type="button" @click="copyAnchorLink('settings-ai-configured-providers')" class="text-xs text-primary font-mono hover:underline">#settings-ai-configured-providers</button>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.m6_7.providers_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_7.providers_c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.providers_c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_7.providers_c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.providers_c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_7.providers_c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.providers_c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                                <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_7.providers_c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_7.providers_c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Provider API Key Directory -->
                    <div class="space-y-3 pt-2">
                        <div class="flex items-center gap-2 text-primary">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                            </svg>
                            <h4 class="font-bold text-white text-sm"><?= htmlspecialchars(__('docs.m4_2.providers_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                        </div>
                        <p class="text-[11px] text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.m4_2.providers_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <!-- Provider Cards Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 pt-1">
                            <?php
                            $docAiProviders = [
                                [
                                    'name' => 'OpenAI',
                                    'tag' => 'GPT-4o / o-series',
                                    'tag_class' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
                                    'console_url' => 'https://platform.openai.com',
                                    'console_disp' => 'platform.openai.com',
                                    'base_url' => 'https://api.openai.com/v1',
                                    'format' => 'openai',
                                    'models_url' => 'https://platform.openai.com/docs/models',
                                    'models_disp' => 'platform.openai.com/docs/models',
                                    'steps' => __('docs.m4_2.p_openai_steps'),
                                ],
                                [
                                    'name' => 'Anthropic Claude',
                                    'tag' => 'Claude 3.5 / 3.7 Sonnet',
                                    'tag_class' => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
                                    'console_url' => 'https://console.anthropic.com',
                                    'console_disp' => 'console.anthropic.com',
                                    'base_url' => 'https://api.anthropic.com',
                                    'format' => 'anthropic',
                                    'models_url' => 'https://docs.anthropic.com/en/docs/about-claude/models',
                                    'models_disp' => 'docs.anthropic.com/.../models',
                                    'steps' => __('docs.m4_2.p_anthropic_steps'),
                                ],
                                [
                                    'name' => 'Google Gemini (AI Studio)',
                                    'tag' => 'Gemini 2.0 Flash / Pro',
                                    'tag_class' => 'bg-blue-500/10 text-blue-400 border-blue-500/20',
                                    'console_url' => 'https://aistudio.google.com',
                                    'console_disp' => 'aistudio.google.com',
                                    'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
                                    'format' => 'openai',
                                    'models_url' => 'https://ai.google.dev/gemini-api/docs/models/gemini',
                                    'models_disp' => 'ai.google.dev/.../models',
                                    'steps' => __('docs.m4_2.p_gemini_steps'),
                                ],
                                [
                                    'name' => 'DeepSeek',
                                    'tag' => 'DeepSeek V3 / R1',
                                    'tag_class' => 'bg-cyan-500/10 text-cyan-400 border-cyan-500/20',
                                    'console_url' => 'https://platform.deepseek.com',
                                    'console_disp' => 'platform.deepseek.com',
                                    'base_url' => 'https://api.deepseek.com/v1',
                                    'format' => 'openai',
                                    'models_url' => 'https://api-docs.deepseek.com/quick_start/pricing',
                                    'models_disp' => 'api-docs.deepseek.com/pricing',
                                    'steps' => __('docs.m4_2.p_deepseek_steps'),
                                ],
                                [
                                    'name' => 'Kimi (Moonshot AI)',
                                    'tag' => 'Moonshot v1 / Kimi K3',
                                    'tag_class' => 'bg-purple-500/10 text-purple-400 border-purple-500/20',
                                    'console_url' => 'https://platform.moonshot.cn',
                                    'console_disp' => 'platform.moonshot.cn',
                                    'base_url' => 'https://api.moonshot.ai/v1',
                                    'format' => 'openai',
                                    'models_url' => 'https://platform.moonshot.cn/docs/pricing',
                                    'models_disp' => 'platform.moonshot.cn/docs/pricing',
                                    'steps' => __('docs.m4_2.p_kimi_steps'),
                                ],
                                [
                                    'name' => 'OpenRouter',
                                    'tag' => '100+ Models Aggregator',
                                    'tag_class' => 'bg-indigo-500/10 text-indigo-400 border-indigo-500/20',
                                    'console_url' => 'https://openrouter.ai',
                                    'console_disp' => 'openrouter.ai',
                                    'base_url' => 'https://openrouter.ai/api/v1',
                                    'format' => 'openai',
                                    'models_url' => 'https://openrouter.ai/models',
                                    'models_disp' => 'openrouter.ai/models',
                                    'steps' => __('docs.m4_2.p_openrouter_steps'),
                                ],
                            ];
foreach ($docAiProviders as $prov):
    ?>
                            <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60 flex flex-col justify-between space-y-3">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <h5 class="text-xs font-bold text-white"><?= htmlspecialchars($prov['name'], ENT_QUOTES, 'UTF-8') ?></h5>
                                        <span class="text-[10px] font-medium font-mono px-2 py-0.5 rounded-full border <?= $prov['tag_class'] ?>"><?= htmlspecialchars($prov['tag'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <div class="space-y-1.5 text-[11px]">
                                        <div class="flex items-baseline justify-between gap-2 bg-surface-container-low/60 px-2.5 py-1.5 rounded-lg border border-outline-variant/30">
                                            <span class="text-on-surface-variant font-medium text-[10px] uppercase tracking-wider"><?= htmlspecialchars(__('docs.m4_2.lbl_console'), ENT_QUOTES, 'UTF-8') ?></span>
                                            <a href="<?= htmlspecialchars($prov['console_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline font-mono text-[11px] inline-flex items-center gap-1">
                                                <span><?= htmlspecialchars($prov['console_disp'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                            </a>
                                        </div>
                                        <div class="flex items-baseline justify-between gap-2 bg-surface-container-low/60 px-2.5 py-1.5 rounded-lg border border-outline-variant/30">
                                            <span class="text-on-surface-variant font-medium text-[10px] uppercase tracking-wider"><?= htmlspecialchars(__('docs.m4_2.lbl_base_url'), ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="text-on-surface font-mono text-[11px] break-all text-right select-all" title="<?= htmlspecialchars($prov['base_url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($prov['base_url'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <div class="flex items-baseline justify-between gap-2 bg-surface-container-low/60 px-2.5 py-1.5 rounded-lg border border-outline-variant/30">
                                            <span class="text-on-surface-variant font-medium text-[10px] uppercase tracking-wider"><?= htmlspecialchars(__('docs.m4_2.lbl_format'), ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="font-mono text-[11px] font-semibold text-secondary"><?= htmlspecialchars($prov['format'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <div class="flex items-baseline justify-between gap-2 bg-surface-container-low/60 px-2.5 py-1.5 rounded-lg border border-outline-variant/30">
                                            <span class="text-on-surface-variant font-medium text-[10px] uppercase tracking-wider"><?= htmlspecialchars(__('docs.m4_2.lbl_models'), ENT_QUOTES, 'UTF-8') ?></span>
                                            <a href="<?= htmlspecialchars($prov['models_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="text-secondary hover:underline font-mono text-[11px] inline-flex items-center gap-1 break-all text-right">
                                                <span><?= htmlspecialchars($prov['models_disp'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="pt-2 border-t border-outline-variant/40">
                                    <span class="text-[10px] font-bold text-on-surface uppercase tracking-wider block mb-1"><?= htmlspecialchars(__('docs.m4_2.lbl_how_to'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                        <?= htmlspecialchars($prov['steps'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Local & Other Providers Banner -->
                        <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <div class="flex items-center gap-2 text-tertiary">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                </svg>
                                <h5 class="text-xs font-bold text-white"><?= htmlspecialchars(__('docs.m4_2.p_other_title'), ENT_QUOTES, 'UTF-8') ?></h5>
                            </div>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                <?= htmlspecialchars(__('docs.m4_2.p_other_steps'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    </div>

                    <!-- Step-by-Step Settings Configuration Guide -->
                    <div class="space-y-3 pt-4">
                        <div class="flex items-center gap-2 text-secondary">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <h4 class="font-bold text-white text-sm"><?= htmlspecialchars(__('docs.m4_2.setup_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                        </div>
                        <p class="text-[11px] text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.m4_2.setup_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <!-- 6-Step Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 pt-1">
                            <?php
    $docSetupSteps = [
        ['num' => '1', 't' => 'docs.m4_2.s1_title', 'd' => 'docs.m4_2.s1_desc', 'color' => 'text-primary border-primary/40 bg-primary/10'],
        ['num' => '2', 't' => 'docs.m4_2.s2_title', 'd' => 'docs.m4_2.s2_desc', 'color' => 'text-secondary border-secondary/40 bg-secondary/10'],
        ['num' => '3', 't' => 'docs.m4_2.s3_title', 'd' => 'docs.m4_2.s3_desc', 'color' => 'text-tertiary border-tertiary/40 bg-tertiary/10'],
        ['num' => '4', 't' => 'docs.m4_2.s4_title', 'd' => 'docs.m4_2.s4_desc', 'color' => 'text-emerald-400 border-emerald-500/40 bg-emerald-500/10'],
        ['num' => '5', 't' => 'docs.m4_2.s5_title', 'd' => 'docs.m4_2.s5_desc', 'color' => 'text-cyan-400 border-cyan-500/40 bg-cyan-500/10'],
        ['num' => '6', 't' => 'docs.m4_2.s6_title', 'd' => 'docs.m4_2.s6_desc', 'color' => 'text-purple-400 border-purple-500/40 bg-purple-500/10'],
    ];
foreach ($docSetupSteps as $step):
    ?>
                            <div class="p-3 rounded-xl bg-surface-container-high border border-outline-variant/60 flex flex-col justify-between space-y-2">
                                <div class="space-y-1.5">
                                    <div class="flex items-center gap-2">
                                        <span class="w-5 h-5 rounded-full flex items-center justify-center font-mono font-bold text-xs border <?= $step['color'] ?> shrink-0"><?= $step['num'] ?></span>
                                        <h5 class="text-xs font-bold text-white"><?= htmlspecialchars(__($step['t']), ENT_QUOTES, 'UTF-8') ?></h5>
                                    </div>
                                    <p class="text-[11px] text-on-surface-variant leading-relaxed">
                                        <?= htmlspecialchars(__($step['d']), ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- 6.8 License & Ed25519 Cryptographic Tokens -->
                <div id="settings-license" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.m6_8.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('settings-license')" class="text-xs text-primary font-mono hover:underline">#settings-license</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.m6_8.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_8.card1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_8.card1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_8.card2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_8.card2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_8.card3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_8.card3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_8.card4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_8.card4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_8.card5_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_8.card5_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.m6_8.card6_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.m6_8.card6_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>
            </section>

                        <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- SECTION 7: SUPPORT REDUCTION FAQ & PLAYBOOK                 -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <section id="troubleshooting-faq" class="p-6 sm:p-8 rounded-2xl bg-surface-container border border-outline-variant shadow-lg space-y-8">
                <div class="flex items-center justify-between border-b border-outline-variant/60 pb-5 flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 rounded-xl bg-error/15 text-error">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[11px] font-mono font-bold uppercase text-error tracking-wider"><?= htmlspecialchars(__('docs.faq.badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 class="text-2xl sm:text-3xl font-bold font-display text-white"><?= htmlspecialchars(__('docs.faq.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.faq.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <button type="button" @click="copyAnchorLink('troubleshooting-faq')" class="text-xs text-error font-mono hover:underline">#troubleshooting-faq</button>
                </div>

                <!-- Interactive Category Filter Bar -->
                <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none border-b border-outline-variant/40">
                    <button type="button" @click="faqFilter = 'all'" :class="faqFilter === 'all' ? 'bg-error text-white font-bold shadow-sm' : 'bg-surface-container-high text-on-surface-variant hover:text-white hover:bg-surface-container-highest'" class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                        <?= htmlspecialchars(__('docs.faq.tab_all'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="button" @click="faqFilter = 'dashboard'" :class="faqFilter === 'dashboard' ? 'bg-error text-white font-bold shadow-sm' : 'bg-surface-container-high text-on-surface-variant hover:text-white hover:bg-surface-container-highest'" class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                        <?= htmlspecialchars(__('docs.faq.tab_dashboard'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="button" @click="faqFilter = 'campaigns'" :class="faqFilter === 'campaigns' ? 'bg-error text-white font-bold shadow-sm' : 'bg-surface-container-high text-on-surface-variant hover:text-white hover:bg-surface-container-highest'" class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                        <?= htmlspecialchars(__('docs.faq.tab_campaigns'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="button" @click="faqFilter = 'contacts'" :class="faqFilter === 'contacts' ? 'bg-error text-white font-bold shadow-sm' : 'bg-surface-container-high text-on-surface-variant hover:text-white hover:bg-surface-container-highest'" class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                        <?= htmlspecialchars(__('docs.faq.tab_contacts'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="button" @click="faqFilter = 'templates'" :class="faqFilter === 'templates' ? 'bg-error text-white font-bold shadow-sm' : 'bg-surface-container-high text-on-surface-variant hover:text-white hover:bg-surface-container-highest'" class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                        <?= htmlspecialchars(__('docs.faq.tab_templates'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="button" @click="faqFilter = 'schedules'" :class="faqFilter === 'schedules' ? 'bg-error text-white font-bold shadow-sm' : 'bg-surface-container-high text-on-surface-variant hover:text-white hover:bg-surface-container-highest'" class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                        <?= htmlspecialchars(__('docs.faq.tab_schedules'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="button" @click="faqFilter = 'settings'" :class="faqFilter === 'settings' ? 'bg-error text-white font-bold shadow-sm' : 'bg-surface-container-high text-on-surface-variant hover:text-white hover:bg-surface-container-highest'" class="px-3 py-1.5 rounded-lg text-xs transition-all whitespace-nowrap">
                        <?= htmlspecialchars(__('docs.faq.tab_settings'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>

                <!-- Sub-category faq-dashboard -->
                <div id="faq-dashboard" x-show="faqFilter === 'all' || faqFilter === 'dashboard'" class="space-y-4 pt-1">
                    <div class="flex items-center justify-between border-b border-outline-variant/30 pb-2">
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-primary"></span>
                            <?= htmlspecialchars(__('docs.faq.sec_dashboard'), ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <button type="button" @click="copyAnchorLink('faq-dashboard')" class="text-xs text-on-surface-variant hover:text-white font-mono">#faq-dashboard</button>
                    </div>

                    <div class="space-y-4">
                        <!-- Card 7.1.1 (faq-dash-1) -->
                        <div id="faq-dash-1" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-primary/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-primary/15 text-primary font-mono text-xs font-semibold shrink-0">7.1.1</span>
                                    <span><?= htmlspecialchars(__('docs.faq.dash_q1_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-dash-1')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-dash-1</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.dash_q1_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.dash_q1_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.dash_q1_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                        <!-- Card 7.1.2 (faq-dash-2) -->
                        <div id="faq-dash-2" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-primary/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-primary/15 text-primary font-mono text-xs font-semibold shrink-0">7.1.2</span>
                                    <span><?= htmlspecialchars(__('docs.faq.dash_q2_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-dash-2')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-dash-2</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.dash_q2_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.dash_q2_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.dash_q2_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sub-category faq-campaigns -->
                <div id="faq-campaigns" x-show="faqFilter === 'all' || faqFilter === 'campaigns'" class="space-y-4 pt-1">
                    <div class="flex items-center justify-between border-b border-outline-variant/30 pb-2">
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-secondary"></span>
                            <?= htmlspecialchars(__('docs.faq.sec_campaigns'), ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <button type="button" @click="copyAnchorLink('faq-campaigns')" class="text-xs text-on-surface-variant hover:text-white font-mono">#faq-campaigns</button>
                    </div>

                    <div class="space-y-4">
                        <!-- Card 7.2.1 (faq-cmp-1) -->
                        <div id="faq-cmp-1" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-secondary/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-secondary/15 text-secondary font-mono text-xs font-semibold shrink-0">7.2.1</span>
                                    <span><?= htmlspecialchars(__('docs.faq.cmp_q1_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-cmp-1')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-cmp-1</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cmp_q1_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cmp_q1_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cmp_q1_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                        <!-- Card 7.2.2 (faq-cmp-2) -->
                        <div id="faq-cmp-2" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-secondary/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-secondary/15 text-secondary font-mono text-xs font-semibold shrink-0">7.2.2</span>
                                    <span><?= htmlspecialchars(__('docs.faq.cmp_q2_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-cmp-2')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-cmp-2</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cmp_q2_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cmp_q2_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cmp_q2_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                        <!-- Card 7.2.3 (faq-cmp-3) -->
                        <div id="faq-cmp-3" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-secondary/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-secondary/15 text-secondary font-mono text-xs font-semibold shrink-0">7.2.3</span>
                                    <span><?= htmlspecialchars(__('docs.faq.cmp_q3_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-cmp-3')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-cmp-3</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cmp_q3_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cmp_q3_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cmp_q3_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sub-category faq-contacts -->
                <div id="faq-contacts" x-show="faqFilter === 'all' || faqFilter === 'contacts'" class="space-y-4 pt-1">
                    <div class="flex items-center justify-between border-b border-outline-variant/30 pb-2">
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                            <?= htmlspecialchars(__('docs.faq.sec_contacts'), ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <button type="button" @click="copyAnchorLink('faq-contacts')" class="text-xs text-on-surface-variant hover:text-white font-mono">#faq-contacts</button>
                    </div>

                    <div class="space-y-4">
                        <!-- Card 7.3.1 (faq-cnt-1) -->
                        <div id="faq-cnt-1" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-tertiary/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-tertiary/15 text-tertiary font-mono text-xs font-semibold shrink-0">7.3.1</span>
                                    <span><?= htmlspecialchars(__('docs.faq.cnt_q1_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-cnt-1')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-cnt-1</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cnt_q1_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cnt_q1_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cnt_q1_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                        <!-- Card 7.3.2 (faq-cnt-2) -->
                        <div id="faq-cnt-2" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-tertiary/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-tertiary/15 text-tertiary font-mono text-xs font-semibold shrink-0">7.3.2</span>
                                    <span><?= htmlspecialchars(__('docs.faq.cnt_q2_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-cnt-2')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-cnt-2</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cnt_q2_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cnt_q2_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.cnt_q2_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sub-category faq-templates -->
                <div id="faq-templates" x-show="faqFilter === 'all' || faqFilter === 'templates'" class="space-y-4 pt-1">
                    <div class="flex items-center justify-between border-b border-outline-variant/30 pb-2">
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                            <?= htmlspecialchars(__('docs.faq.sec_templates'), ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <button type="button" @click="copyAnchorLink('faq-templates')" class="text-xs text-on-surface-variant hover:text-white font-mono">#faq-templates</button>
                    </div>

                    <div class="space-y-4">
                        <!-- Card 7.4.1 (faq-tmpl-1) -->
                        <div id="faq-tmpl-1" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-amber-400/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-amber-400/15 text-amber-400 font-mono text-xs font-semibold shrink-0">7.4.1</span>
                                    <span><?= htmlspecialchars(__('docs.faq.tmpl_q1_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-tmpl-1')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-tmpl-1</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.tmpl_q1_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.tmpl_q1_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.tmpl_q1_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                        <!-- Card 7.4.2 (faq-tmpl-2) -->
                        <div id="faq-tmpl-2" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-amber-400/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-amber-400/15 text-amber-400 font-mono text-xs font-semibold shrink-0">7.4.2</span>
                                    <span><?= htmlspecialchars(__('docs.faq.tmpl_q2_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-tmpl-2')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-tmpl-2</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.tmpl_q2_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.tmpl_q2_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.tmpl_q2_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>

                        <div id="faq-tmpl-3" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-amber-400/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-amber-400/15 text-amber-400 font-mono text-xs font-semibold shrink-0">7.4.3</span>
                                    <span><?= htmlspecialchars(__('docs.faq.tmpl_q3_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-tmpl-3')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-tmpl-3</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.tmpl_q3_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.tmpl_q3_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.tmpl_q3_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sub-category faq-schedules -->
                <div id="faq-schedules" x-show="faqFilter === 'all' || faqFilter === 'schedules'" class="space-y-4 pt-1">
                    <div class="flex items-center justify-between border-b border-outline-variant/30 pb-2">
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                            <?= htmlspecialchars(__('docs.faq.sec_schedules'), ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <button type="button" @click="copyAnchorLink('faq-schedules')" class="text-xs text-on-surface-variant hover:text-white font-mono">#faq-schedules</button>
                    </div>

                    <div class="space-y-4">
                        <!-- Card 7.5.1 (faq-sch-1) -->
                        <div id="faq-sch-1" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-emerald-400/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-emerald-400/15 text-emerald-400 font-mono text-xs font-semibold shrink-0">7.5.1</span>
                                    <span><?= htmlspecialchars(__('docs.faq.sch_q1_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-sch-1')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-sch-1</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.sch_q1_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.sch_q1_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.sch_q1_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                        <!-- Card 7.5.2 (faq-sch-2) -->
                        <div id="faq-sch-2" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-emerald-400/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-emerald-400/15 text-emerald-400 font-mono text-xs font-semibold shrink-0">7.5.2</span>
                                    <span><?= htmlspecialchars(__('docs.faq.sch_q2_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-sch-2')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-sch-2</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.sch_q2_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.sch_q2_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.sch_q2_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>

                        <div id="faq-sch-3" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-emerald-400/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-emerald-400/15 text-emerald-400 font-mono text-xs font-semibold shrink-0">7.5.3</span>
                                    <span><?= htmlspecialchars(__('docs.faq.sch_q3_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-sch-3')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-sch-3</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.sch_q3_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.sch_q3_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.sch_q3_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>

                        <div id="faq-sch-4" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-emerald-400/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-emerald-400/15 text-emerald-400 font-mono text-xs font-semibold shrink-0">7.5.4</span>
                                    <span><?= htmlspecialchars(__('docs.faq.sch_q4_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-sch-4')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-sch-4</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.sch_q4_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.sch_q4_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.sch_q4_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sub-category faq-settings -->
                <div id="faq-settings" x-show="faqFilter === 'all' || faqFilter === 'settings'" class="space-y-4 pt-1">
                    <div class="flex items-center justify-between border-b border-outline-variant/30 pb-2">
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#8b5cf6]"></span>
                            <?= htmlspecialchars(__('docs.faq.sec_settings'), ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <button type="button" @click="copyAnchorLink('faq-settings')" class="text-xs text-on-surface-variant hover:text-white font-mono">#faq-settings</button>
                    </div>

                    <div class="space-y-4">
                        <!-- Card 7.6.1 (faq-set-1) -->
                        <div id="faq-set-1" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-[#8b5cf6]/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-[#8b5cf6]/15 text-[#8b5cf6] font-mono text-xs font-semibold shrink-0">7.6.1</span>
                                    <span><?= htmlspecialchars(__('docs.faq.set_q1_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-set-1')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-set-1</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.set_q1_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.set_q1_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.set_q1_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                        <!-- Card 7.6.2 (faq-set-2) -->
                        <div id="faq-set-2" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-[#8b5cf6]/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-[#8b5cf6]/15 text-[#8b5cf6] font-mono text-xs font-semibold shrink-0">7.6.2</span>
                                    <span><?= htmlspecialchars(__('docs.faq.set_q2_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-set-2')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-set-2</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.set_q2_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.set_q2_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.set_q2_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                        <!-- Card 7.6.3 (faq-set-3) -->
                        <div id="faq-set-3" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-[#8b5cf6]/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-[#8b5cf6]/15 text-[#8b5cf6] font-mono text-xs font-semibold shrink-0">7.6.3</span>
                                    <span><?= htmlspecialchars(__('docs.faq.set_q3_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-set-3')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-set-3</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.set_q3_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.set_q3_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.set_q3_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                        <!-- Card 7.6.4 (faq-set-4) -->
                        <div id="faq-set-4" class="p-5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3.5 hover:border-[#8b5cf6]/50 transition-all shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h4 class="text-sm font-bold text-white flex items-start gap-2.5">
                                    <span class="px-2 py-0.5 rounded bg-[#8b5cf6]/15 text-[#8b5cf6] font-mono text-xs font-semibold shrink-0">7.6.4</span>
                                    <span><?= htmlspecialchars(__('docs.faq.set_q4_q'), ENT_QUOTES, 'UTF-8') ?></span>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-set-4')" class="text-[11px] text-on-surface-variant hover:text-white font-mono shrink-0">#faq-set-4</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 pt-1 text-xs">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.set_q4_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.set_q4_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.faq.set_q4_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </section>

            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- MODULE 8: WORDPRESS & THIRD-PARTY FORM INTEGRATIONS         -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <section id="wordpress-forms" class="p-6 sm:p-8 rounded-2xl bg-surface-container border border-outline-variant shadow-lg space-y-8">
                <div class="flex items-center justify-between border-b border-outline-variant/60 pb-5 flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 rounded-xl bg-[#06b6d4]/15 text-[#06b6d4]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[11px] font-mono font-bold uppercase text-[#06b6d4] tracking-wider"><?= htmlspecialchars(__('docs.forms.badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 class="text-2xl sm:text-3xl font-bold font-display text-white"><?= htmlspecialchars(__('docs.forms.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.forms.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <button type="button" @click="copyAnchorLink('wordpress-forms')" class="text-xs text-[#06b6d4] font-mono hover:underline">#wordpress-forms</button>
                </div>

                <!-- Interactive UI Inspector (8 Components) -->
                <div class="p-5 rounded-2xl bg-surface-container-high border border-outline-variant/80 space-y-4">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-[#06b6d4]"></span>
                                <?= htmlspecialchars(__('docs.formsinsp.title'), ENT_QUOTES, 'UTF-8') ?>
                            </h3>
                            <p class="text-[11px] text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.formsinsp.hint'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container border border-outline-variant text-[#06b6d4]">Interactive Inspector</span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        <div @click="inspect('forms-arch')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#06b6d4] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#06b6d4] font-bold uppercase"><?= htmlspecialchars(__('docs.formsinsp.arch_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.formsinsp.arch_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.formsinsp.arch_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('forms-queue')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#06b6d4] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-secondary font-bold uppercase"><?= htmlspecialchars(__('docs.formsinsp.q_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.formsinsp.q_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.formsinsp.q_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('forms-msf')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#06b6d4] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-cyan-400 font-bold uppercase"><?= htmlspecialchars(__('docs.formsinsp.msf_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.formsinsp.msf_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.formsinsp.msf_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('forms-wpforms')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#06b6d4] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-tertiary font-bold uppercase"><?= htmlspecialchars(__('docs.formsinsp.wpf_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.formsinsp.wpf_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.formsinsp.wpf_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('forms-cf7')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#06b6d4] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#f59e0b] font-bold uppercase"><?= htmlspecialchars(__('docs.formsinsp.cf7_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.formsinsp.cf7_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.formsinsp.cf7_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('forms-fluent')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#06b6d4] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#8b5cf6] font-bold uppercase"><?= htmlspecialchars(__('docs.formsinsp.flu_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.formsinsp.flu_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.formsinsp.flu_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('forms-formidable')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#06b6d4] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#ec4899] font-bold uppercase"><?= htmlspecialchars(__('docs.formsinsp.frm_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.formsinsp.frm_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.formsinsp.frm_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('forms-forminator')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#06b6d4] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-primary font-bold uppercase"><?= htmlspecialchars(__('docs.formsinsp.fmt_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.formsinsp.fmt_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.formsinsp.fmt_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div @click="inspect('forms-tag')" class="p-3 rounded-lg bg-surface-container border border-outline-variant/40 hover:border-[#06b6d4] cursor-pointer transition-all">
                            <span class="text-[10px] font-mono text-[#06b6d4] font-bold uppercase"><?= htmlspecialchars(__('docs.formsinsp.tag_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-xs font-bold text-white mt-1"><?= htmlspecialchars(__('docs.formsinsp.tag_card'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('docs.formsinsp.tag_sub'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <!-- Inspector Drawer Detail -->
                    <div x-show="inspectedElement && inspectedElement.tip" x-cloak class="mt-4 p-4 rounded-xl bg-surface-container-lowest border border-[#06b6d4]/40 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-[#06b6d4] uppercase font-mono" x-text="inspectedElement?.title"></span>
                            <button type="button" @click="inspectedElement = null" class="text-on-surface-variant hover:text-white">✕</button>
                        </div>
                        <p class="text-on-surface" x-text="inspectedElement?.desc"></p>
                        <div class="pt-2 border-t border-outline-variant/40 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.db_impact'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="font-mono text-white mt-0.5" x-text="inspectedElement?.db"></p>
                            </div>
                            <div>
                                <span class="text-on-surface-variant font-mono uppercase"><?= htmlspecialchars(__('docs.insp.support_tip'), ENT_QUOTES, 'UTF-8') ?></span>
                                <p class="text-[#06b6d4] mt-0.5" x-text="inspectedElement?.tip"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Prerequisite: Official Companion Plugin Installation -->
                <div id="forms-prerequisite" class="p-5 sm:p-6 rounded-2xl bg-gradient-to-br from-surface-container-high via-surface-container-high/90 to-[#06b6d4]/5 border-2 border-[#06b6d4]/40 shadow-xl space-y-5">
                    <div class="flex items-center justify-between flex-wrap gap-2 pb-3 border-b border-outline-variant/60">
                        <div class="flex items-center gap-2.5">
                            <span class="p-1.5 rounded-lg bg-[#06b6d4]/20 text-[#06b6d4]">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                            </span>
                            <div>
                                <span class="text-[10px] font-mono font-bold uppercase text-[#06b6d4] tracking-wider"><?= htmlspecialchars(__('docs.forms.prereq.badge'), ENT_QUOTES, 'UTF-8') ?></span>
                                <h3 class="text-base sm:text-lg font-bold text-white"><?= htmlspecialchars(__('docs.forms.prereq.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            </div>
                        </div>
                        <button type="button" @click="copyAnchorLink('forms-prerequisite')" class="text-xs text-[#06b6d4] font-mono hover:underline">#forms-prerequisite</button>
                    </div>

                    <p class="text-xs text-on-surface leading-relaxed">
                        <?= htmlspecialchars(__('docs.forms.prereq.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <!-- Official WordPress.org & Manual ZIP Action Row -->
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="https://wordpress.org/plugins/marblesend-forms/" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-xs font-bold transition-colors">
                            <span><?= htmlspecialchars(__('docs.forms.prereq.wporg_btn'), ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                        <a href="https://marblesend.com/download/marblesend-forms.zip" rel="noopener" download
                           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-surface-container hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant transition-colors">
                            <span><?= htmlspecialchars(__('docs.forms.prereq.zip_btn'), ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                    </div>

                    <!-- Explanatory Box: Where Settings Appear in wp-admin vs MarbleSend -->
                    <div class="p-4 rounded-xl bg-surface-container-lowest border border-[#06b6d4]/30 space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#06b6d4]"></span>
                            <h4 class="text-xs font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.prereq.menu_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                        </div>
                        <p class="text-[11px] text-on-surface-variant leading-relaxed">
                            <?= htmlspecialchars(__('docs.forms.prereq.menu_desc'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>

                    <!-- 4-Step Installation & Activation Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/60 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-[#06b6d4]/20 text-[#06b6d4] font-mono text-[11px] font-bold flex items-center justify-center shrink-0">1</span>
                                <h5 class="font-bold text-white text-xs leading-snug"><?= htmlspecialchars(__('docs.forms.prereq.step1_title'), ENT_QUOTES, 'UTF-8') ?></h5>
                            </div>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.prereq.step1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/60 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-[#06b6d4]/20 text-[#06b6d4] font-mono text-[11px] font-bold flex items-center justify-center shrink-0">2</span>
                                <h5 class="font-bold text-white text-xs leading-snug"><?= htmlspecialchars(__('docs.forms.prereq.step2_title'), ENT_QUOTES, 'UTF-8') ?></h5>
                            </div>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.prereq.step2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/60 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-[#06b6d4]/20 text-[#06b6d4] font-mono text-[11px] font-bold flex items-center justify-center shrink-0">3</span>
                                <h5 class="font-bold text-white text-xs leading-snug"><?= htmlspecialchars(__('docs.forms.prereq.step3_title'), ENT_QUOTES, 'UTF-8') ?></h5>
                            </div>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.prereq.step3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/60 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-[#06b6d4]/20 text-[#06b6d4] font-mono text-[11px] font-bold flex items-center justify-center shrink-0">4</span>
                                <h5 class="font-bold text-white text-xs leading-snug"><?= htmlspecialchars(__('docs.forms.prereq.step4_title'), ENT_QUOTES, 'UTF-8') ?></h5>
                            </div>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.prereq.step4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <!-- Important Notice Callout -->
                    <div class="p-3 rounded-lg bg-[#06b6d4]/10 border border-[#06b6d4]/30 text-xs text-cyan-200 flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-[#06b6d4] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="leading-relaxed"><?= htmlspecialchars(__('docs.forms.prereq.notice'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>

                <!-- 8.1 How the plugin talks to MarbleSend -->
                <div id="forms-architecture" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.forms.m8_1.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('forms-architecture')" class="text-xs text-[#06b6d4] font-mono hover:underline">#forms-architecture</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.forms.m8_1.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_1.c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_1.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_1.c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_1.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_1.c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_1.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_1.c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_1.c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-surface-container-lowest border border-outline-variant/60 space-y-1.5">
                        <span class="text-[10px] font-mono text-[#06b6d4] uppercase font-bold">API Ingestion Endpoint (cURL Example)</span>
                        <pre class="p-2.5 rounded bg-surface-container font-mono text-[11px] text-cyan-300 overflow-x-auto select-all">curl -X POST https://your-domain.com/api/contacts \
  -H "Authorization: Bearer ms_live_abc123..." \
  -H "Content-Type: application/json" \
  -d '{"email":"visitor@example.com","name":"John Doe","tags":["newsletter","source:wpforms"]}'</pre>
                        <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('docs.forms.api_groups_note'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>

                <!-- 8.2 Delivery queue and WP-Cron -->
                <div id="forms-queue-resilience" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.forms.m8_2.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('forms-queue-resilience')" class="text-xs text-[#06b6d4] font-mono hover:underline">#forms-queue-resilience</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.forms.m8_2.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_2.c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_2.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_2.c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_2.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_2.c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_2.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_2.c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_2.c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-surface-container-lowest border border-outline-variant/60 space-y-1.5">
                        <span class="text-[10px] font-mono text-secondary uppercase font-bold">Transient Queue Enqueuing Snippet</span>
                        <pre class="p-2.5 rounded bg-surface-container font-mono text-[11px] text-secondary overflow-x-auto select-all">// Non-blocking submission buffer in WordPress
set_transient('marblesend_forms_queue_' . wp_generate_uuid4(), $payload, 3600);
if (!wp_next_scheduled('marblesend_forms_process_queue')) {
    wp_schedule_single_event(time() + 5, 'marblesend_forms_process_queue');
}</pre>
                    </div>
                </div>

                <!-- 8.3 MarbleSend Native Subscription Form (Shortcode, Block & Widget) -->
                <div id="forms-marblesend" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.forms.m8_3.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('forms-marblesend')" class="text-xs text-[#06b6d4] font-mono hover:underline">#forms-marblesend</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.forms.m8_3.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_3.c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_3.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_3.c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_3.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_3.c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_3.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_3.c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_3.c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-surface-container-lowest border border-outline-variant/60 space-y-1.5">
                        <span class="text-[10px] font-mono text-cyan-400 uppercase font-bold">Shortcode & Gutenberg Block Embed Syntax</span>
                        <pre class="p-2.5 rounded bg-surface-container font-mono text-[11px] text-cyan-300 overflow-x-auto select-all"><!-- 1. Shortcode Embed -->
[marblesend_form tags="newsletter,inbound" show_name="1" consent="I agree to receive email updates and accept the privacy policy."]

<!-- 2. Gutenberg Block (block.json) -->
<!-- wp:marblesend/subscribe-form {"tags":"newsletter","showName":true,"consentText":"I agree..."} /-->

<!-- 3. Classic Widget: Appearance -> Widgets -> "MarbleSend Subscribe Form" --></pre>
                    </div>
                </div>

                <!-- 8.4 WPForms Integration Guide (Lite & Pro) -->
                <div id="forms-wpforms" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.forms.m8_4.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('forms-wpforms')" class="text-xs text-[#06b6d4] font-mono hover:underline">#forms-wpforms</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.forms.m8_4.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_4.c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_4.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_4.c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_4.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_4.c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_4.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_4.c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_4.c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-surface-container-lowest border border-outline-variant/60 space-y-1.5">
                        <span class="text-[10px] font-mono text-tertiary uppercase font-bold">WPForms Complete Hook Architecture</span>
                        <pre class="p-2.5 rounded bg-surface-container font-mono text-[11px] text-tertiary overflow-x-auto select-all">add_action('wpforms_process_complete', function($fields, $entry, $form_data, $entry_id) {
    $email = $fields[1]['value'] ?? ''; // Numeric Field ID #1
    $name  = $fields[0]['value'] ?? ''; // Numeric Field ID #0
    MarbleSend_Integration_Base::dispatch('wpforms', $form_data['id'], $email, $name);
}, 10, 4);</pre>
                    </div>
                </div>

                <!-- 8.5 Contact Form 7 (CF7) Integration Guide -->
                <div id="forms-cf7" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.forms.m8_5.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('forms-cf7')" class="text-xs text-[#06b6d4] font-mono hover:underline">#forms-cf7</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.forms.m8_5.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_5.c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_5.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_5.c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_5.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_5.c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_5.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_5.c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_5.c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-surface-container-lowest border border-outline-variant/60 space-y-1.5">
                        <span class="text-[10px] font-mono text-[#f59e0b] uppercase font-bold">Contact Form 7 Mail Sent Hook</span>
                        <pre class="p-2.5 rounded bg-surface-container font-mono text-[11px] text-amber-300 overflow-x-auto select-all">add_action('wpcf7_mail_sent', function($contact_form) {
    $submission = WPCF7_Submission::get_instance();
    $data = $submission ? $submission->get_posted_data() : [];
    $email = $data['your-email'] ?? '';
    $name  = $data['your-name'] ?? '';
    MarbleSend_Integration_Base::dispatch('cf7', $contact_form->id(), $email, $name);
}, 10, 1);</pre>
                    </div>
                </div>

                <!-- 8.6 Fluent Forms Integration Guide (Free & Pro) -->
                <div id="forms-fluent" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.forms.m8_6.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('forms-fluent')" class="text-xs text-[#06b6d4] font-mono hover:underline">#forms-fluent</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.forms.m8_6.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_6.c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_6.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_6.c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_6.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_6.c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_6.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_6.c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_6.c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-surface-container-lowest border border-outline-variant/60 space-y-1.5">
                        <span class="text-[10px] font-mono text-[#8b5cf6] uppercase font-bold">Fluent Forms Insertion Action</span>
                        <pre class="p-2.5 rounded bg-surface-container font-mono text-[11px] text-purple-300 overflow-x-auto select-all">add_action('fluentform/submission_inserted', function($entryId, $formData, $form) {
    $email = $formData['email'] ?? '';
    $name  = is_array($formData['names'] ?? null) ? implode(' ', $formData['names']) : ($formData['first_name'] ?? '');
    MarbleSend_Integration_Base::dispatch('fluentforms', $form->id, $email, $name);
}, 10, 3);</pre>
                    </div>
                </div>

                <!-- 8.7 Formidable Forms Integration Guide (Lite & Pro) -->
                <div id="forms-formidable" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.forms.m8_7.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('forms-formidable')" class="text-xs text-[#06b6d4] font-mono hover:underline">#forms-formidable</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.forms.m8_7.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_7.c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_7.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_7.c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_7.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_7.c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_7.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_7.c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_7.c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-surface-container-lowest border border-outline-variant/60 space-y-1.5">
                        <span class="text-[10px] font-mono text-[#ec4899] uppercase font-bold">Formidable Metas Extraction Hook</span>
                        <pre class="p-2.5 rounded bg-surface-container font-mono text-[11px] text-pink-300 overflow-x-auto select-all">add_action('frm_after_create_entry', function($entryId, $formId) {
    $entry = FrmEntry::getOne($entryId, true);
    $email = $entry->metas[12] ?? $entry->metas['email-address'] ?? '';
    $name  = $entry->metas[11] ?? $entry->metas['full-name'] ?? '';
    MarbleSend_Integration_Base::dispatch('formidable', $formId, $email, $name);
}, 30, 2);</pre>
                    </div>
                </div>

                <!-- 8.8 Forminator Integration Guide (Free & Pro) -->
                <div id="forms-forminator" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.forms.m8_8.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('forms-forminator')" class="text-xs text-[#06b6d4] font-mono hover:underline">#forms-forminator</button>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.forms.m8_8.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_8.c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_8.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_8.c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_8.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_8.c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_8.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_8.c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_8.c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-surface-container-lowest border border-outline-variant/60 space-y-1.5">
                        <span class="text-[10px] font-mono text-primary uppercase font-bold">Forminator Submission Pre-Field Hook</span>
                        <pre class="p-2.5 rounded bg-surface-container font-mono text-[11px] text-cyan-300 overflow-x-auto select-all">add_action('forminator_custom_form_submit_before_set_fields', function($formId, $response, $fieldData) {
    $fields = array_column($fieldData, 'value', 'name');
    $email  = $fields['email-1'] ?? '';
    $name   = $fields['name-1'] ?? '';
    MarbleSend_Integration_Base::dispatch('forminator', $formId, $email, $name);
}, 10, 3);</pre>
                    </div>
                </div>

                <!-- 8.9 Tag Automation, Lead Segments & Autoresponder Sequences -->
                <div id="forms-tag-automation" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.forms.m8_9.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button type="button" @click="copyAnchorLink('forms-tag-automation')" class="text-xs text-[#06b6d4] font-mono hover:underline">#forms-tag-automation</button>
                    </div>
                    <div class="p-3 rounded-xl bg-primary/10 border border-primary/30 text-xs">
                        <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.groups.wpforms'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('docs.forms.m8_9.desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_9.c1_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_9.c1_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_9.c2_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_9.c2_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_9.c3_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_9.c3_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                            <span class="font-bold text-white font-mono"><?= htmlspecialchars(__('docs.forms.m8_9.c4_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('docs.forms.m8_9.c4_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-surface-container-lowest border border-outline-variant/60 space-y-1.5">
                        <span class="text-[10px] font-mono text-[#06b6d4] uppercase font-bold">Autoresponder Tag Structure (JSON Payload)</span>
                        <pre class="p-2.5 rounded bg-surface-container font-mono text-[11px] text-cyan-300 overflow-x-auto select-all">{
  "email": "lead@agency.com",
  "name": "Jane Smith",
  "tags": ["source:wpforms", "ebook-download", "vip-inbound"],
  "consent_source": "api"
}</pre>
                    </div>
                </div>

                <!-- 8.10 Diagnostics & Operational Troubleshooting Playbook -->
                <div id="forms-troubleshooting" class="space-y-6 pt-4 border-t border-outline-variant/40">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('docs.forms.m8_10.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('docs.forms.m8_10.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button" @click="copyAnchorLink('forms-troubleshooting')" class="text-xs text-[#06b6d4] font-mono hover:underline">#forms-troubleshooting</button>
                    </div>

                    <!-- 5 Diagnostic Cards -->
                    <div class="space-y-4">
                        <!-- Q1 -->
                        <div id="faq-forms-1" class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <h4 class="text-sm font-bold text-white flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#06b6d4]"></span>
                                    <?= htmlspecialchars(__('docs.forms.m8_10.q1_q'), ENT_QUOTES, 'UTF-8') ?>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-forms-1')" class="text-[11px] text-[#06b6d4] font-mono hover:underline">#faq-forms-1</button>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs pt-1">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q1_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q1_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q1_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>

                        <!-- Q2 -->
                        <div id="faq-forms-2" class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <h4 class="text-sm font-bold text-white flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#06b6d4]"></span>
                                    <?= htmlspecialchars(__('docs.forms.m8_10.q2_q'), ENT_QUOTES, 'UTF-8') ?>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-forms-2')" class="text-[11px] text-[#06b6d4] font-mono hover:underline">#faq-forms-2</button>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs pt-1">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q2_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q2_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q2_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>

                        <!-- Q3 -->
                        <div id="faq-forms-3" class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <h4 class="text-sm font-bold text-white flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#06b6d4]"></span>
                                    <?= htmlspecialchars(__('docs.forms.m8_10.q3_q'), ENT_QUOTES, 'UTF-8') ?>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-forms-3')" class="text-[11px] text-[#06b6d4] font-mono hover:underline">#faq-forms-3</button>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs pt-1">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q3_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q3_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q3_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>

                        <!-- Q4 -->
                        <div id="faq-forms-4" class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <h4 class="text-sm font-bold text-white flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#06b6d4]"></span>
                                    <?= htmlspecialchars(__('docs.forms.m8_10.q4_q'), ENT_QUOTES, 'UTF-8') ?>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-forms-4')" class="text-[11px] text-[#06b6d4] font-mono hover:underline">#faq-forms-4</button>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs pt-1">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q4_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q4_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q4_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>

                        <!-- Q5 -->
                        <div id="faq-forms-5" class="p-4 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-3">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <h4 class="text-sm font-bold text-white flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#06b6d4]"></span>
                                    <?= htmlspecialchars(__('docs.forms.m8_10.q5_q'), ENT_QUOTES, 'UTF-8') ?>
                                </h4>
                                <button type="button" @click="copyAnchorLink('faq-forms-5')" class="text-[11px] text-[#06b6d4] font-mono hover:underline">#faq-forms-5</button>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs pt-1">
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_cause'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q5_cause'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_diag'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q5_diag'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="p-3 rounded-lg bg-surface-container/70 border border-outline-variant/40 space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><?= htmlspecialchars(__('docs.faq.lbl_fix'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <p class="text-on-surface-variant leading-relaxed break-words"><?= htmlspecialchars(__('docs.forms.m8_10.q5_fix'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </section>

        </div>
    </div>
</div>

<script>
    function docsApp() {
        return {
            searchQuery: '',
            activeCategory: 'all',
            faqFilter: 'all',
            inspectedElement: null,
            inspectorCatalog: {
                'dashboard-sent': {
                    title: <?= json_encode(__('docs.insp.sent_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.insp.sent_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'SELECT COUNT(*) FROM cm_email_logs; + cm_campaigns.sent_count',
                    tip: <?= json_encode(__('docs.insp.sent_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'dashboard-opened': {
                    title: <?= json_encode(__('docs.insp.opened_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.insp.opened_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_email_logs.opened_at, opened_user_agent, opened_ip',
                    tip: <?= json_encode(__('docs.insp.opened_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'dashboard-clicked': {
                    title: <?= json_encode(__('docs.insp.clicked_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.insp.clicked_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_email_logs.clicked_at, cm_email_logs.clicked_url',
                    tip: <?= json_encode(__('docs.insp.clicked_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'dashboard-unsubs': {
                    title: <?= json_encode(__('docs.insp.unsubs_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.insp.unsubs_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: "cm_contacts.status = 'unsubscribed', cm_contacts.unsubscribed_at",
                    tip: <?= json_encode(__('docs.insp.unsubs_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'dashboard-worker': {
                    title: <?= json_encode(__('docs.insp.worker_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.insp.worker_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: "cm_settings WHERE key = 'worker_last_run'",
                    tip: <?= json_encode(__('docs.insp.worker_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'dashboard-chart': {
                    title: <?= json_encode(__('docs.insp.chart_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.insp.chart_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_email_logs GROUP BY DATE(created_at), cm_campaigns.created_at',
                    tip: <?= json_encode(__('docs.insp.chart_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'dashboard-table': {
                    title: <?= json_encode(__('docs.insp.table_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.insp.table_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'SELECT * FROM cm_campaigns ORDER BY id DESC LIMIT 5',
                    tip: <?= json_encode(__('docs.insp.table_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'dashboard-deliverability': {
                    title: <?= json_encode(__('docs.insp.banner_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.insp.banner_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'SELECT COUNT(*) FROM cm_smtp_profiles WHERE is_active = 1',
                    tip: <?= json_encode(__('docs.insp.banner_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'campaigns-monitor': {
                    title: <?= json_encode(__('docs.cmpinsp.mon_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cmpinsp.mon_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'SELECT status, sent_count, total_recipients FROM cm_campaigns WHERE id = ?; cm_email_queue',
                    tip: <?= json_encode(__('docs.cmpinsp.mon_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'campaigns-audience': {
                    title: <?= json_encode(__('docs.cmpinsp.aud_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cmpinsp.aud_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'SELECT id, email, name FROM cm_contacts WHERE status = "active" AND JSON_CONTAINS(tags, ...)',
                    tip: <?= json_encode(__('docs.cmpinsp.aud_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'campaigns-composer': {
                    title: <?= json_encode(__('docs.cmpinsp.comp_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cmpinsp.comp_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_campaigns.html_content, cm_templates.content, cm_templates.subject',
                    tip: <?= json_encode(__('docs.cmpinsp.comp_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'campaigns-preflight': {
                    title: <?= json_encode(__('docs.cmpinsp.pref_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cmpinsp.pref_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_smtp_profiles (from_email, is_active), cm_contacts.status = "active"',
                    tip: <?= json_encode(__('docs.cmpinsp.pref_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'campaigns-testsend': {
                    title: <?= json_encode(__('docs.cmpinsp.test_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cmpinsp.test_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'Single delivery via MailerFactory::create() bypassing cm_email_queue',
                    tip: <?= json_encode(__('docs.cmpinsp.test_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'campaigns-utm': {
                    title: <?= json_encode(__('docs.cmpinsp.utm_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cmpinsp.utm_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'TrackingInjector::inject() -> cm_email_logs (clicked_at, clicked_url, ip_address)',
                    tip: <?= json_encode(__('docs.cmpinsp.utm_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'campaigns-history': {
                    title: <?= json_encode(__('docs.cmpinsp.hist_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cmpinsp.hist_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'SELECT * FROM cm_campaigns ORDER BY id DESC; cm_schedule_occurrences',
                    tip: <?= json_encode(__('docs.cmpinsp.hist_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'campaigns-report': {
                    title: <?= json_encode(__('docs.cmpinsp.rep_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cmpinsp.rep_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_email_logs (opened_at, clicked_at, is_mpp, failed_reason) GROUP BY hour/device',
                    tip: <?= json_encode(__('docs.cmpinsp.rep_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'contacts-state': {
                    title: <?= json_encode(__('docs.cinsp.state_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cinsp.state_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: "cm_contacts.status IN ('active','pending','unsubscribed','suppressed')",
                    tip: <?= json_encode(__('docs.cinsp.state_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'contacts-filters': {
                    title: <?= json_encode(__('docs.cinsp.filter_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cinsp.filter_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'JSON_CONTAINS(cm_contacts.tags, ...) + email/name LIKE %query%',
                    tip: <?= json_encode(__('docs.cinsp.filter_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'contacts-drawer': {
                    title: <?= json_encode(__('docs.cinsp.drawer_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cinsp.drawer_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_contacts.opt_in_time, confirmed_time, ip_address, consecutive_soft_bounces',
                    tip: <?= json_encode(__('docs.cinsp.drawer_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'contacts-import': {
                    title: <?= json_encode(__('docs.cinsp.import_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cinsp.import_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'INSERT INTO cm_contacts ... ON DUPLICATE KEY UPDATE / IGNORE',
                    tip: <?= json_encode(__('docs.cinsp.import_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'contacts-signup': {
                    title: <?= json_encode(__('docs.cinsp.signup_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cinsp.signup_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_signup_pages (slug, views_count, submissions_count, is_double_optin)',
                    tip: <?= json_encode(__('docs.cinsp.signup_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'contacts-auto': {
                    title: <?= json_encode(__('docs.cinsp.auto_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cinsp.auto_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_autoresponders (trigger_tag | trigger_group_id, template_id, smtp_profile_id, enabled)',
                    tip: <?= json_encode(__('docs.cinsp.auto_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'contacts-bulk': {
                    title: <?= json_encode(__('docs.cinsp.bulk_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cinsp.bulk_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'UPDATE cm_contacts SET tags = JSON_ARRAY_APPEND(...) WHERE id IN (...)',
                    tip: <?= json_encode(__('docs.cinsp.bulk_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'contacts-gdpr': {
                    title: <?= json_encode(__('docs.cinsp.gdpr_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.cinsp.gdpr_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'DELETE FROM cm_contacts, cm_email_logs, cm_email_queue WHERE contact_id = ?',
                    tip: <?= json_encode(__('docs.cinsp.gdpr_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                // Module 04: Templates Inspector
                'templates-library': {
                    title: <?= json_encode(__('docs.tmpinsp.lib_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.tmpinsp.lib_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_templates (id, name, slug, content, subject, created_at, updated_at)',
                    tip: <?= json_encode(__('docs.tmpinsp.lib_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'templates-news-posts': {
                    title: <?= json_encode(__('docs.tmpinsp.posts_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.tmpinsp.posts_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_posts (title, subtitle, cover_image_url, body_md, status, ready_at) + PostService::renderMarkdown() (escape-first)',
                    tip: <?= json_encode(__('docs.tmpinsp.posts_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'templates-starters': {
                    title: <?= json_encode(__('docs.tmpinsp.starters_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.tmpinsp.starters_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'app/services/TemplateEngine.php (getStarters(), 8 starter presets)',
                    tip: <?= json_encode(__('docs.tmpinsp.starters_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'templates-editor': {
                    title: <?= json_encode(__('docs.tmpinsp.editor_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.tmpinsp.editor_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_templates.content (raw HTML code), cleanFormat() indentation',
                    tip: <?= json_encode(__('docs.tmpinsp.editor_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'templates-preview': {
                    title: <?= json_encode(__('docs.tmpinsp.prev_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.tmpinsp.prev_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'iframe srcdoc sandbox="allow-same-origin", responsive widths (mobile/tablet/desktop)',
                    tip: <?= json_encode(__('docs.tmpinsp.prev_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'templates-tokens': {
                    title: <?= json_encode(__('docs.tmpinsp.tokens_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.tmpinsp.tokens_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'TemplateEngine::render() tokens: {{name}}, {{email}}, {{unsubscribe_link}}, etc.',
                    tip: <?= json_encode(__('docs.tmpinsp.tokens_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'templates-testsend': {
                    title: <?= json_encode(__('docs.tmpinsp.test_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.tmpinsp.test_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'POST /templates/send-test -> MailerFactory::create() -> SMTP dispatch',
                    tip: <?= json_encode(__('docs.tmpinsp.test_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'templates-ai-assistant': {
                    title: <?= json_encode(__('docs.tmpinsp.ai_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.tmpinsp.ai_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'AiService::call() -> cm_settings.ai_provider, system prompt copywriting',
                    tip: <?= json_encode(__('docs.tmpinsp.ai_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'templates-ai-subjects': {
                    title: <?= json_encode(__('docs.tmpinsp.subj_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.tmpinsp.subj_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'POST /api/ai/review-subject -> AiService::call() (score 1-100, spam/mobile audit)',
                    tip: <?= json_encode(__('docs.tmpinsp.subj_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'schedules-calendar': {
                    title: <?= json_encode(__('docs.schinsp.cal_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.schinsp.cal_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'SELECT id, name, template_id, cadence, next_run_at, status FROM cm_schedules WHERE status != \'archived\'',
                    tip: <?= json_encode(__('docs.schinsp.cal_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'schedules-cadence': {
                    title: <?= json_encode(__('docs.schinsp.cad_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.schinsp.cad_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_schedules.next_run_at (UTC DATETIME), cadence_rules (JSON), SchedulerService::computeNextRun()',
                    tip: <?= json_encode(__('docs.schinsp.cad_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'schedules-rss': {
                    title: <?= json_encode(__('docs.schinsp.rss_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.schinsp.rss_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_schedules.feed_url, last_rss_item_id (VARCHAR 255), RssService::fetchNewArticles()',
                    tip: <?= json_encode(__('docs.schinsp.rss_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'schedules-audience': {
                    title: <?= json_encode(__('docs.schinsp.aud_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.schinsp.aud_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'SELECT id, email, name FROM cm_contacts WHERE status = \'active\' AND (JSON_CONTAINS(...) OR target_all = 1)',
                    tip: <?= json_encode(__('docs.schinsp.aud_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'schedules-occurrences': {
                    title: <?= json_encode(__('docs.schinsp.occ_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.schinsp.occ_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'INSERT INTO cm_schedule_occurrences (schedule_id, run_at, status, sent_count, error_message)',
                    tip: <?= json_encode(__('docs.schinsp.occ_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'schedules-actions': {
                    title: <?= json_encode(__('docs.schinsp.act_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.schinsp.act_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'POST /schedules/{id}/run-now -> CampaignService::compileAndEnqueue() -> cm_email_queue',
                    tip: <?= json_encode(__('docs.schinsp.act_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'schedules-news-posts': {
                    title: <?= json_encode(__('docs.schinsp.news_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.schinsp.news_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_schedules.content_source / post_max_items / posts_since + cm_post_deliveries (UNIQUE schedule_id, post_id) + SchedulerService::evaluateNewsletterPosts()',
                    tip: <?= json_encode(__('docs.schinsp.news_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'schedules-tips': {
                    title: <?= json_encode(__('docs.schinsp.tip_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.schinsp.tip_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'app/views/partials/optimization_tip_card.php (Alpine.js state machine, zero DB overhead)',
                    tip: <?= json_encode(__('docs.schinsp.tip_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'schedules-worker': {
                    title: <?= json_encode(__('docs.schinsp.wrk_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.schinsp.wrk_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'storage/worker.lock (flock LOCK_EX | LOCK_NB) -> worker.php / cron.php',
                    tip: <?= json_encode(__('docs.schinsp.wrk_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'settings-smtp': {
                    title: <?= json_encode(__('docs.setinsp.smtp_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.setinsp.smtp_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_smtp_profiles (custom vs marblesend_ses) + cm_addon_ledger',
                    tip: <?= json_encode(__('docs.setinsp.smtp_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'settings-worker': {
                    title: <?= json_encode(__('docs.setinsp.wrk_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.setinsp.wrk_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'storage/worker.lock (flock LOCK_EX | LOCK_NB) -> cm_settings.worker_last_run',
                    tip: <?= json_encode(__('docs.setinsp.wrk_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'settings-account': {
                    title: <?= json_encode(__('docs.setinsp.acc_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.setinsp.acc_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_settings.admin_user (locale, password_hash) + document.cookie (marblesend_theme)',
                    tip: <?= json_encode(__('docs.setinsp.acc_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'settings-api': {
                    title: <?= json_encode(__('docs.setinsp.api_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.setinsp.api_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'SELECT id, name, key_hash, key_prefix, scopes, last_used_at FROM cm_api_keys',
                    tip: <?= json_encode(__('docs.setinsp.api_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'settings-webhooks': {
                    title: <?= json_encode(__('docs.setinsp.whk_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.setinsp.whk_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'SELECT id, url, events, secret, enabled FROM cm_webhooks -> cm_webhook_deliveries',
                    tip: <?= json_encode(__('docs.setinsp.whk_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'settings-deliverability': {
                    title: <?= json_encode(__('docs.setinsp.dlv_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.setinsp.dlv_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'PHP dns_get_record(TXT) -> SPF, DKIM, DMARC, BIMI + cm_settings.deliverability_cache',
                    tip: <?= json_encode(__('docs.setinsp.dlv_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'settings-ai': {
                    title: <?= json_encode(__('docs.setinsp.ai_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.setinsp.ai_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_settings.ai_provider (BYOK AES-256-GCM) + cm_addon_ledger (MarbleSend Credits proxy)',
                    tip: <?= json_encode(__('docs.setinsp.ai_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'settings-license': {
                    title: <?= json_encode(__('docs.setinsp.lic_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.setinsp.lic_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'cm_settings.license_grant_token -> sodium_crypto_sign_verify_detached() (Ed25519)',
                    tip: <?= json_encode(__('docs.setinsp.lic_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'forms-arch': {
                    title: <?= json_encode(__('docs.formsinsp.arch_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.formsinsp.arch_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'POST /api/contacts (Bearer token ms_...) -> INSERT INTO cm_contacts',
                    tip: <?= json_encode(__('docs.formsinsp.arch_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'forms-queue': {
                    title: <?= json_encode(__('docs.formsinsp.q_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.formsinsp.q_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'WordPress wp_options (_transient_marblesend_forms_queue_*) -> WP-Cron',
                    tip: <?= json_encode(__('docs.formsinsp.q_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'forms-msf': {
                    title: <?= json_encode(__('docs.formsinsp.msf_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.formsinsp.msf_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'Shortcode [marblesend_form] / Block / Widget -> wp_ajax_marblesend_forms_submit',
                    tip: <?= json_encode(__('docs.formsinsp.msf_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'forms-wpforms': {
                    title: <?= json_encode(__('docs.formsinsp.wpf_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.formsinsp.wpf_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'add_action(\'wpforms_process_complete\', ...) -> $fields[id][\'value\']',
                    tip: <?= json_encode(__('docs.formsinsp.wpf_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'forms-cf7': {
                    title: <?= json_encode(__('docs.formsinsp.cf7_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.formsinsp.cf7_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'add_action(\'wpcf7_mail_sent\', ...) -> WPCF7_Submission::get_posted_data()',
                    tip: <?= json_encode(__('docs.formsinsp.cf7_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'forms-fluent': {
                    title: <?= json_encode(__('docs.formsinsp.flu_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.formsinsp.flu_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'add_action(\'fluentform/submission_inserted\', ...) -> $form_data[name_attr]',
                    tip: <?= json_encode(__('docs.formsinsp.flu_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'forms-formidable': {
                    title: <?= json_encode(__('docs.formsinsp.frm_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.formsinsp.frm_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'add_action(\'frm_after_create_entry\', ...) -> FrmEntry::getOne()->metas',
                    tip: <?= json_encode(__('docs.formsinsp.frm_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'forms-forminator': {
                    title: <?= json_encode(__('docs.formsinsp.fmt_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.formsinsp.fmt_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'add_action(\'forminator_custom_form_submit_before_set_fields\', ...) -> $field_data',
                    tip: <?= json_encode(__('docs.formsinsp.fmt_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                },
                'forms-tag': {
                    title: <?= json_encode(__('docs.formsinsp.tag_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    desc: <?= json_encode(__('docs.formsinsp.tag_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    db: 'JSON_ARRAY_APPEND(cm_contacts.tags, ...) -> cm_autoresponders trigger_tag',
                    tip: <?= json_encode(__('docs.formsinsp.tag_tip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                }
            },
            init() {
                // If URL has a hash, smooth scroll to it
                if (window.location.hash) {
                    setTimeout(() => {
                        const target = document.querySelector(window.location.hash);
                        if (target) {
                            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    }, 200);
                }
            },
            inspect(key) {
                this.inspectedElement = this.inspectorCatalog[key] || null;
            },
            setCategory(cat) {
                this.activeCategory = cat;
                if (cat === 'all') {
                    this.searchQuery = '';
                    return;
                }
                let targetId = cat;
                if (cat === 'troubleshooting') {
                    targetId = 'troubleshooting-faq';
                } else if (cat === 'forms') {
                    targetId = 'wordpress-forms';
                }
                const target = document.getElementById(targetId) || document.getElementById(cat);
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            },
            filterDocs() {
                const query = this.searchQuery.toLowerCase().trim();
                if (!query) {
                    document.querySelectorAll('section[id]').forEach(el => el.style.display = '');
                    return;
                }
                document.querySelectorAll('section[id]').forEach(section => {
                    const text = section.innerText.toLowerCase();
                    if (text.includes(query)) {
                        section.style.display = '';
                    } else {
                        section.style.display = 'none';
                    }
                });
            },
            copyAnchorLink(anchorId) {
                const url = window.location.origin + MarbleSend.url('/docs#' + anchorId);
                navigator.clipboard.writeText(url).then(() => {
                    MarbleSend.toast(<?= json_encode(__('docs.link_copied'), JSON_THROW_ON_ERROR) ?>);
                }).catch(() => {
                    MarbleSend.toast('Anchor link copied: #' + anchorId);
                });
            }
        };
    }
</script>
