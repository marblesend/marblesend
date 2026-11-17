<?php
/**
 * Contacts Management Hub.
 * Tabs: Contacts, Signup Pages, Autoresponders.
 * Contacts Tab: Stat cards, search/filter, table, sticky detail drawer with consent & audit log, GDPR export & delete.
 * Linked to Contacts List (/contacts/list).
 */
?>
<div x-data="contactsHub()" class="flex flex-col gap-6 max-w-7xl mx-auto">
    <?php require __DIR__ . '/partials/contact_groups.php'; ?>
    <?php if (\App\Lib\Edition::can('housekeeping')): ?>
    <?php require __DIR__ . '/partials/contact_housekeeping.php'; ?>
    <?php else: ?>
    <div x-show="housekeepingModalOpen" x-cloak @keydown.escape.window="housekeepingModalOpen = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="housekeepingModalOpen = false" class="relative w-full max-w-3xl max-h-[90vh] overflow-y-auto flex flex-col items-end gap-2">
            <button type="button" @click="housekeepingModalOpen = false" aria-label="<?= htmlspecialchars(__('edition.close'), ENT_QUOTES, 'UTF-8') ?>"
                    class="p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-variant hover:text-on-surface transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <?php $capability = 'housekeeping'; ?>
            <?php require __DIR__ . '/partials/pro_upsell_card.php'; ?>
        </div>
    </div>
    <?php endif; ?>
    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 1. HEADER & ACTION BUTTONS                               -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold font-display text-on-surface tracking-tight"><?= htmlspecialchars(__('contacts.title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="text-sm text-on-surface-variant"><?= htmlspecialchars(__('contacts.ui.manage_your_subscribers_segments_and_gro'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <!-- Link to Contacts List -->
            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/contacts/list'), ENT_QUOTES, 'UTF-8') ?>"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs md:text-sm font-semibold border border-outline-variant transition-all active:scale-95 shadow-sm">
                <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span><?= htmlspecialchars(__('contacts.manage_bulk'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>

            <!-- List Housekeeping Button -->
            <button @click="openHousekeepingModal()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs md:text-sm font-semibold border border-outline-variant transition-all active:scale-95 shadow-sm">
                <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                <span><?= htmlspecialchars(__('contacts.housekeeping.btn'), ENT_QUOTES, 'UTF-8') ?></span>
                <?php if (!\App\Lib\Edition::can('housekeeping')): ?><span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </button>

            <!-- Manage Groups Button -->
            <button @click="openGroupModal()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs md:text-sm font-semibold border border-outline-variant transition-all">
                <svg class="w-4 h-4 text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-4.13a4 4 0 11-8 0 4 4 0 018 0zm6 0a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span><?= htmlspecialchars(__('contacts.groups.manage'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>

            <!-- Import CSV Button -->
            <button @click="openImportModal()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs md:text-sm font-semibold border border-outline-variant transition-all active:scale-95 shadow-sm">
                <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                <span><?= htmlspecialchars(__('contacts.import'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>

            <!-- Add Contact Button -->
            <button @click="openAddModal()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-primary hover:brightness-110 text-white text-xs md:text-sm font-bold shadow-md shadow-primary/20 transition-all active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span><?= htmlspecialchars(__('contacts.add'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>

            <!-- Doc Link -->
            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#contacts-overview'), ENT_QUOTES, 'UTF-8') ?>"
               target="_blank"
               title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
               class="inline-flex items-center p-2.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface-variant hover:text-primary border border-outline-variant transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </a>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 2. TAB NAVIGATION (Contacts | Signup Pages | Autoresponders) -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div class="flex items-center overflow-x-auto border-b border-outline-variant/60">
        <button type="button" @click="activeTab = 'contacts'"
                :class="activeTab === 'contacts' ? 'border-primary text-primary font-bold border-b-2' : 'border-transparent text-on-surface-variant hover:text-on-surface font-medium border-b-2'"
                class="px-5 py-3 text-sm transition-colors flex items-center gap-2 whitespace-nowrap shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            <span><?= htmlspecialchars(__('nav.contacts'), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="text-xs font-mono px-1.5 py-0.5 rounded-full bg-surface-container-highest text-on-surface-variant" x-text="counts.total || 0"></span>
        </button>
        <button type="button" @click="activeTab = 'signup'"
                :class="activeTab === 'signup' ? 'border-primary text-primary font-bold border-b-2' : 'border-transparent text-on-surface-variant hover:text-on-surface font-medium border-b-2'"
                class="px-5 py-3 text-sm transition-colors flex items-center gap-2 whitespace-nowrap shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span><?= htmlspecialchars(__('contacts.ui.signup_pages'), ENT_QUOTES, 'UTF-8') ?></span>
        </button>
        <button type="button" @click="activeTab = 'auto'"
                :class="activeTab === 'auto' ? 'border-primary text-primary font-bold border-b-2' : 'border-transparent text-on-surface-variant hover:text-on-surface font-medium border-b-2'"
                class="px-5 py-3 text-sm transition-colors flex items-center gap-2 whitespace-nowrap shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            <span><?= htmlspecialchars(__('contacts.ui.autoresponders'), ENT_QUOTES, 'UTF-8') ?></span>
            <?php if (!\App\Lib\Edition::can('drip_autoresponders')): ?><span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
        </button>
        <button type="button" @click="activeTab = 'rules'"
                :class="activeTab === 'rules' ? 'border-primary text-primary font-bold border-b-2' : 'border-transparent text-on-surface-variant hover:text-on-surface font-medium border-b-2'"
                class="px-5 py-3 text-sm transition-colors flex items-center gap-2 whitespace-nowrap shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <span><?= htmlspecialchars(__('contacts.rules.tab'), ENT_QUOTES, 'UTF-8') ?></span>
            <?php if (\App\Lib\Edition::can('automation_rules')): ?>
            <span class="text-xs font-mono px-1.5 py-0.5 rounded-full bg-primary/15 text-primary" x-text="rulesStats.active_rules || 0"></span>
            <?php else: ?>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </button>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 3. TAB 1: CONTACTS CONTENT                                -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div x-show="activeTab === 'contacts'" class="space-y-6">
        <!-- Stat Cards -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-xs font-mono uppercase text-on-surface-variant font-bold"><?= htmlspecialchars(__('contacts.ui.subscribers_by_state'), ENT_QUOTES, 'UTF-8') ?></span>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#contacts-status-lifecycle'), ENT_QUOTES, 'UTF-8') ?>"
                   target="_blank"
                   title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                   class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </a>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
            <div class="p-4 rounded-xl bg-surface-container border border-outline-variant/60 flex flex-col justify-between shadow-sm">
                <span class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.stat.active'), ENT_QUOTES, 'UTF-8') ?></span>
                <div class="flex items-baseline justify-between mt-2">
                    <span class="text-2xl font-bold font-mono text-secondary" x-text="counts.active.toLocaleString()">0</span>
                    <span class="text-xs text-secondary bg-secondary/10 px-1.5 py-0.5 rounded font-mono" x-text="counts.total > 0 ? Math.round((counts.active / counts.total) * 100) + '%' : '0%'"></span>
                </div>
            </div>
            <div class="p-4 rounded-xl bg-surface-container border border-outline-variant/60 flex flex-col justify-between shadow-sm">
                <span class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.stat.pending'), ENT_QUOTES, 'UTF-8') ?></span>
                <div class="flex items-baseline justify-between mt-2">
                    <span class="text-2xl font-bold font-mono text-primary" x-text="counts.pending.toLocaleString()">0</span>
                    <span class="text-xs text-primary bg-primary/10 px-1.5 py-0.5 rounded font-mono" x-text="counts.total > 0 ? Math.round((counts.pending / counts.total) * 100) + '%' : '0%'"></span>
                </div>
            </div>
            <div class="p-4 rounded-xl bg-surface-container border border-outline-variant/60 flex flex-col justify-between shadow-sm">
                <span class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.stat.unsubscribed'), ENT_QUOTES, 'UTF-8') ?></span>
                <div class="flex items-baseline justify-between mt-2">
                    <span class="text-2xl font-bold font-mono text-tertiary" x-text="counts.unsubscribed.toLocaleString()">0</span>
                    <span class="text-xs text-tertiary bg-tertiary/10 px-1.5 py-0.5 rounded font-mono" x-text="counts.total > 0 ? Math.round((counts.unsubscribed / counts.total) * 100) + '%' : '0%'"></span>
                </div>
            </div>
            <div class="p-4 rounded-xl bg-surface-container border border-outline-variant/60 flex flex-col justify-between shadow-sm">
                <span class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.stat.suppressed'), ENT_QUOTES, 'UTF-8') ?></span>
                <div class="flex items-baseline justify-between mt-2">
                    <span class="text-2xl font-bold font-mono text-error" x-text="counts.suppressed.toLocaleString()">0</span>
                    <span class="text-xs text-error bg-error/10 px-1.5 py-0.5 rounded font-mono" x-text="counts.total > 0 ? Math.round((counts.suppressed / counts.total) * 100) + '%' : '0%'"></span>
                </div>
            </div>
            <div class="p-4 rounded-xl bg-surface-container border border-outline-variant/60 flex flex-col justify-between shadow-sm">
                <span class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.stat.total'), ENT_QUOTES, 'UTF-8') ?></span>
                <div class="flex items-baseline justify-between mt-2">
                    <span class="text-2xl font-bold font-mono text-primary" x-text="counts.total.toLocaleString()">0</span>
                    <span class="text-xs text-on-surface-variant bg-surface-container-highest px-1.5 py-0.5 rounded font-mono" x-text="tagsList.length + ' tags'"></span>
                </div>
            </div>
        </div>

        <!-- Search & Filter Toolbar -->
        <div id="contacts-filters-table" class="p-4 rounded-xl bg-surface-container border border-outline-variant/60 flex flex-col md:flex-row gap-4 items-stretch md:items-center justify-between shadow-sm">
            <div class="flex flex-wrap items-center gap-3 flex-1">
                <select x-model="filter.group" @change="applyFilters()" class="bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2 text-xs text-on-surface focus:border-primary focus:outline-none">
                    <option value=""><?= htmlspecialchars(__('contacts.groups.filter_all'), ENT_QUOTES, 'UTF-8') ?></option>
                    <template x-for="g in groups" :key="g.id"><option :value="g.id" x-text="g.name"></option></template>
                </select>
                <select x-model="filter.tag" @change="applyFilters()" class="bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2 text-xs text-on-surface focus:border-primary focus:outline-none">
                    <option value="">Filter by Tag (All)</option>
                    <template x-for="t in tagsList" :key="t"><option :value="t" x-text="t"></option></template>
                </select>
                <select x-model="filter.status" @change="applyFilters()" class="bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2 text-xs text-on-surface focus:border-primary focus:outline-none">
                    <option value="all"><?= htmlspecialchars(__('contacts.filter.all_statuses'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="active"><?= htmlspecialchars(__('contacts.stat.active'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="pending"><?= htmlspecialchars(__('contacts.stat.pending'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="unsubscribed"><?= htmlspecialchars(__('contacts.stat.unsubscribed'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="suppressed"><?= htmlspecialchars(__('contacts.stat.suppressed'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
                <div class="relative min-w-[220px] flex-1 max-w-sm">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text" x-model="filter.search" @input.debounce.300ms="applyFilters()" placeholder="<?= htmlspecialchars(__('contacts.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-low border border-outline-variant rounded-lg pl-9 pr-4 py-2 text-xs text-on-surface focus:border-primary focus:outline-none">
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="resetFilters()" class="px-3 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface text-xs font-medium transition-colors"><?= htmlspecialchars(__('campaigns.reset_btn'), ENT_QUOTES, 'UTF-8') ?></button>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#contacts-filters-table'), ENT_QUOTES, 'UTF-8') ?>"
                   target="_blank"
                   title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                   class="inline-flex items-center p-2 rounded-lg text-on-surface-variant/60 hover:text-primary transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </a>
            </div>
        </div>

        <!-- Table and Drawer Layout -->
        <div class="grid grid-cols-12 gap-6 items-start">
            <div :class="selectedContact ? 'col-span-12 lg:col-span-8' : 'col-span-12'" class="rounded-xl bg-surface-container border border-outline-variant/60 overflow-hidden shadow-lg transition-all duration-200 min-w-0 w-full">
                <template x-if="loading">
                    <div class="py-16 text-center text-on-surface-variant flex flex-col items-center gap-3">
                        <svg class="animate-spin h-8 w-8 text-primary" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        <p class="text-sm font-mono"><?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </template>
                <template x-if="error">
                    <div class="p-6 bg-error-container/20 border-b border-error text-on-surface flex items-center justify-between gap-4">
                        <div>
                            <h3 class="font-bold text-error"><?= htmlspecialchars(__('common.error_generic'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-sm text-on-surface-variant" x-text="error"></p>
                        </div>
                        <button @click="fetchContacts()" class="px-4 py-2 bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm rounded-lg border border-outline-variant font-medium transition-colors">
                            <?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    </div>
                </template>
                <template x-if="!loading && !error && contacts.length === 0">
                    <div class="p-16 text-center text-on-surface-variant flex flex-col items-center gap-3">
                        <svg class="w-12 h-12 opacity-40 text-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('contacts.empty'), ENT_QUOTES, 'UTF-8') ?></h3>
                    </div>
                </template>
                <template x-if="!loading && !error && contacts.length > 0">
                    <div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm border-collapse min-w-[580px]">
                                <thead>
                                    <tr class="bg-surface-container-high/70 border-b border-outline-variant/60 text-xs uppercase tracking-wider text-on-surface-variant font-mono">
                                        <th class="px-5 py-3.5 font-semibold"><?= htmlspecialchars(__('contacts.field.email'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-5 py-3.5 font-semibold"><?= htmlspecialchars(__('contacts.field.name'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-5 py-3.5 font-semibold"><?= htmlspecialchars(__('contacts.field.status'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-5 py-3.5 font-semibold"><?= htmlspecialchars(__('contacts.groups.title'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-5 py-3.5 font-semibold"><?= htmlspecialchars(__('contacts.field.tags'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-5 py-3.5 font-semibold text-end"><?= htmlspecialchars(__('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-outline-variant/30">
                                    <template x-for="c in contacts" :key="c.id">
                                        <tr @click="selectContact(c)" :class="selectedContact && selectedContact.id === c.id ? 'bg-primary/10 border-l-2 border-primary' : 'hover:bg-surface-container-high/60'" class="transition-colors cursor-pointer group">
                                            <td class="px-5 py-3.5 font-mono font-medium text-primary text-xs" x-text="c.email"></td>
                                            <td class="px-5 py-3.5 text-on-surface font-medium text-xs" x-text="c.name || '—'"></td>
                                            <td class="px-5 py-3.5">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                                      :class="{
                                                          'bg-secondary/15 text-secondary border border-secondary/30': c.status === 'active',
                                                          'bg-primary/15 text-primary border border-primary/30': c.status === 'pending',
                                                          'bg-tertiary/15 text-tertiary border border-tertiary/30': c.status === 'unsubscribed',
                                                          'bg-error/15 text-error border border-error/30': c.status === 'suppressed'
                                                      }"
                                                      x-text="c.status.toUpperCase()"></span>
                                            </td>
                                            <td class="px-5 py-3.5">
                                                <div class="flex flex-wrap gap-1">
                                                    <template x-for="g in (c.groups || [])" :key="g.id">
                                                        <span class="px-1.5 py-0.5 rounded bg-primary/10 text-primary text-[10px] font-semibold border border-primary/30" x-text="g.name"></span>
                                                    </template>
                                                </div>
                                            </td>
                                            <td class="px-5 py-3.5">
                                                <div class="flex flex-wrap gap-1">
                                                    <template x-for="t in c.tags" :key="t">
                                                        <span class="px-1.5 py-0.5 rounded bg-surface-container-highest text-on-surface-variant text-[10px] font-mono border border-outline-variant/40" x-text="t"></span>
                                                    </template>
                                                </div>
                                            </td>
                                            <td class="px-5 py-3.5 text-end" @click.stop>
                                                <div class="flex items-center justify-end gap-1">
                                                    <button type="button" @click="selectContact(c)" class="p-1 rounded hover:bg-surface-bright text-on-surface-variant hover:text-primary transition-colors" title="<?= htmlspecialchars(__('contacts.ui.view_detail'), ENT_QUOTES, 'UTF-8') ?>">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                    </button>
                                                    <button type="button" @click="openEditModal(c)" class="p-1 rounded hover:bg-surface-bright text-on-surface-variant hover:text-primary transition-colors" title="Edit">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                    </button>
                                                    <button type="button" @click="confirmDelete(c)" class="p-1 rounded hover:bg-error/10 text-on-surface-variant hover:text-error transition-colors" title="Unsubscribe">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Footer -->
                        <div class="p-4 bg-surface-container-high/30 border-t border-outline-variant/40 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-on-surface-variant">
                            <div>
                                Showing <span class="font-mono text-on-surface font-semibold" x-text="((page - 1) * limit) + 1"></span> to <span class="font-mono text-on-surface font-semibold" x-text="Math.min(page * limit, total)"></span> of <span class="font-mono text-on-surface font-semibold" x-text="total"></span> subscribers
                            </div>
                            <div class="flex items-center gap-2">
                                <button @click="changePage(page - 1)" :disabled="page <= 1" class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface font-medium disabled:opacity-40 disabled:cursor-not-allowed transition-colors"><?= htmlspecialchars(__('common.previous'), ENT_QUOTES, 'UTF-8') ?></button>
                                <span class="px-2 font-mono text-on-surface font-semibold" x-text="page + ' / ' + totalPages"></span>
                                <button @click="changePage(page + 1)" :disabled="page >= totalPages" class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface font-medium disabled:opacity-40 disabled:cursor-not-allowed transition-colors"><?= htmlspecialchars(__('common.next'), ENT_QUOTES, 'UTF-8') ?></button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
            
            <!-- Detail Drawer -->
            <div id="contacts-drawer" x-show="selectedContact" class="col-span-12 lg:col-span-4 rounded-xl bg-surface-container border border-outline-variant/60 shadow-xl overflow-hidden shrink-0 lg:sticky lg:top-24 w-full">
                <div class="p-5 border-b border-outline-variant/60 bg-surface-container-high/60 flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <h3 class="font-bold text-base text-on-surface flex items-center gap-2">
                            <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span><?= htmlspecialchars(__('contacts.ui.contact_detail'), ENT_QUOTES, 'UTF-8') ?></span>
                        </h3>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#contacts-drawer'), ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank"
                           title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>
                    <button type="button" @click="selectedContact = null" class="text-on-surface-variant hover:text-on-surface p-1 rounded hover:bg-surface-bright transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="p-6 space-y-6">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-16 h-16 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-bold text-xl mb-3 shadow-md">
                            <span x-text="getInitials(selectedContact ? selectedContact.name : '')"></span>
                        </div>
                        <h4 class="text-lg font-bold text-on-surface" x-text="selectedContact ? selectedContact.name : ''"></h4>
                        <p class="font-mono text-primary text-xs mt-0.5" x-text="selectedContact ? selectedContact.email : ''"></p>
                        <div class="mt-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                  :class="{
                                      'bg-secondary/15 text-secondary border border-secondary/30': selectedContact && selectedContact.status === 'active',
                                      'bg-primary/15 text-primary border border-primary/30': selectedContact && selectedContact.status === 'pending',
                                      'bg-tertiary/15 text-tertiary border border-tertiary/30': selectedContact && selectedContact.status === 'unsubscribed',
                                      'bg-error/15 text-error border border-error/30': selectedContact && selectedContact.status === 'suppressed'
                                  }"
                                  x-text="selectedContact ? selectedContact.status.toUpperCase() : ''"></span>
                        </div>
                        <div class="mt-2 flex flex-wrap justify-center gap-1" x-show="selectedContact && (selectedContact.groups || []).length > 0" x-cloak>
                            <template x-for="g in (selectedContact ? (selectedContact.groups || []) : [])" :key="g.id">
                                <span class="px-1.5 py-0.5 rounded bg-primary/10 text-primary text-[10px] font-semibold border border-primary/30" x-text="g.name"></span>
                            </template>
                        </div>
                    </div>

                    <template x-if="selectedContact && selectedContact.status === 'suppressed'">
                        <div class="p-3 rounded-xl bg-error/10 border border-error/30 text-xs text-error space-y-1">
                            <p class="font-bold"><?= htmlspecialchars(__('contacts.suppressed.reason_label'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p x-text="selectedContact.suppressed_reason || '—'"></p>
                        </div>
                    </template>
                    <template x-if="selectedContact && selectedContact.status === 'pending'">
                        <div class="p-3 rounded-xl bg-primary/10 border border-primary/30 text-xs text-primary">
                            <?= htmlspecialchars(__('contacts.pending.notice'), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </template>

                    <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant/60 space-y-3">
                        <h5 class="text-[11px] uppercase tracking-widest text-on-surface-variant font-bold flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <span><?= htmlspecialchars(__('contacts.audit.title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </h5>
                        <ul class="space-y-2.5 font-mono text-xs divide-y divide-outline-variant/20 pt-1">
                            <li class="flex justify-between items-center pt-1.5">
                                <span class="text-on-surface-variant"><?= htmlspecialchars(__('contacts.audit.source'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-on-surface font-semibold" x-text="contactAudit.source || '—'"></span>
                            </li>
                            <li class="flex justify-between items-center pt-1.5">
                                <span class="text-on-surface-variant"><?= htmlspecialchars(__('contacts.audit.optin_time'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-on-surface" x-text="formatDateTime(contactAudit.opt_in_time)"></span>
                            </li>
                            <li class="flex justify-between items-center pt-1.5">
                                <span class="text-on-surface-variant"><?= htmlspecialchars(__('contacts.audit.confirmed'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-on-surface" x-text="contactAudit.confirmed_time ? formatDateTime(contactAudit.confirmed_time) : <?= htmlspecialchars(json_encode(__('contacts.audit.not_confirmed'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                            </li>
                            <li class="flex justify-between items-center pt-1.5">
                                <span class="text-on-surface-variant"><?= htmlspecialchars(__('contacts.audit.ip'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-on-surface" x-text="contactAudit.ip_address || '—'"></span>
                            </li>
                            <li class="flex justify-between items-center pt-1.5">
                                <span class="text-on-surface-variant"><?= htmlspecialchars(__('contacts.audit.sent'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-primary font-semibold" x-text="(contactAudit.sent_count || 0)"></span>
                            </li>
                            <template x-if="contactAudit.last_opened_at">
                                <li class="flex justify-between items-center pt-1.5">
                                    <span class="text-on-surface-variant"><?= htmlspecialchars(__('contacts.audit.last_opened'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-secondary" x-text="formatDateTime(contactAudit.last_opened_at)"></span>
                                </li>
                            </template>
                            <template x-if="selectedContact && selectedContact.consecutive_soft_bounces > 0">
                                <li class="flex justify-between items-center pt-1.5">
                                    <span class="text-on-surface-variant"><?= htmlspecialchars(__('contacts.audit.soft_bounces'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-error font-semibold" x-text="selectedContact.consecutive_soft_bounces + ' / 3'"></span>
                                </li>
                            </template>
                            <template x-for="(ev, evIndex) in (contactAudit.events || [])" :key="evIndex">
                                <li class="pt-1.5 space-y-0.5">
                                    <div class="flex justify-between items-center gap-2">
                                        <span class="text-secondary font-semibold"><?= htmlspecialchars(__('contacts.audit.event_unsuppressed'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="text-on-surface" x-text="formatDateTime(ev.created_at)"></span>
                                    </div>
                                    <div class="text-on-surface break-words" x-text="ev.reason"></div>
                                    <template x-if="ev.previous_reason">
                                        <div class="text-on-surface-variant break-words"><span><?= htmlspecialchars(__('contacts.audit.was_suppressed_for'), ENT_QUOTES, 'UTF-8') ?></span> <span x-text="ev.previous_reason"></span></div>
                                    </template>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div id="contacts-gdpr" class="pt-4 border-t border-outline-variant/60 space-y-3">
                        <div class="flex items-center justify-between">
                            <h5 class="text-[11px] uppercase tracking-widest text-error font-bold flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-error" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                <span><?= htmlspecialchars(__('contacts.gdpr.title'), ENT_QUOTES, 'UTF-8') ?></span>
                            </h5>
                            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#contacts-gdpr'), ENT_QUOTES, 'UTF-8') ?>"
                               target="_blank"
                               title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                               class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </a>
                        </div>
                        <div class="grid grid-cols-1 gap-2.5">
                            <template x-if="selectedContact && selectedContact.status === 'suppressed'">
                                <button type="button" @click="openUnsuppress(selectedContact)"
                                        class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-secondary/10 hover:bg-secondary/20 border border-secondary/40 text-secondary rounded-lg text-xs font-bold transition-all active:scale-95">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span><?= htmlspecialchars(__('contacts.suppressed.unsuppress'), ENT_QUOTES, 'UTF-8') ?></span>
                                </button>
                            </template>
                            <template x-if="selectedContact && selectedContact.status === 'pending'">
                                <button type="button" @click="resendConfirmationEmail(selectedContact)"
                                        class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-primary/10 hover:bg-primary/20 border border-primary/40 text-primary rounded-lg text-xs font-bold transition-all active:scale-95">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    <span><?= htmlspecialchars(__('contacts.pending.resend'), ENT_QUOTES, 'UTF-8') ?></span>
                                </button>
                            </template>
                            <button type="button" @click="downloadGdprExport(selectedContact)"
                                    class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-surface-container-high hover:bg-surface-bright border border-outline-variant rounded-lg text-on-surface text-xs font-bold transition-all active:scale-95 shadow-sm">
                                <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span><?= htmlspecialchars(__('contacts.gdpr.export'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="confirmDelete(selectedContact)"
                                    class="w-full flex items-center justify-center gap-2 px-4 py-2.5 border border-error/50 hover:bg-error/10 text-error rounded-lg text-xs font-bold transition-all active:scale-95">
                                <svg class="w-4 h-4 text-error" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span><?= htmlspecialchars(__('contacts.gdpr.unsubscribe'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="confirmGdprDelete(selectedContact)"
                                    class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-error/10 hover:bg-error/20 border border-error text-error rounded-lg text-xs font-bold transition-all active:scale-95">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span><?= htmlspecialchars(__('contacts.gdpr.delete_permanent'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 4. TAB 2: SIGNUP PAGES -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div id="contacts-signup-pages" x-show="activeTab === 'signup'" class="space-y-6" x-cloak>
        <!-- Toolbar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-2xl font-bold font-display text-on-surface"><?= htmlspecialchars(__('contacts.ui.signup_pages'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#contacts-signup-pages'), ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank"
                       title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                       class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                </div>
                <p class="text-xs md:text-sm text-on-surface-variant"><?= htmlspecialchars(__('contacts.ui.manage_your_hosted_lead_capture_forms_an'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <button type="button" @click="openSignupPageModal()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-primary hover:brightness-110 text-white font-bold text-xs md:text-sm shadow-lg shadow-primary/20 transition-all active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span><?= htmlspecialchars(__('contacts.ui.new_page'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>

        <!-- Stats Overview (High-density 4 Bento Cards) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- 1. Total Views -->
            <div class="bg-surface-container p-4 rounded-xl border border-outline-variant/60 shadow-sm flex flex-col justify-between">
                <p class="text-on-surface-variant font-mono text-[11px] uppercase tracking-wider mb-1"><?= htmlspecialchars(__('contacts.ui.total_views'), ENT_QUOTES, 'UTF-8') ?></p>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-2xl font-bold font-mono text-on-surface" x-text="formatNumber(signupStats.total_views)">0</span>
                </div>
            </div>

            <!-- 2. Avg. Conversion -->
            <div class="bg-surface-container p-4 rounded-xl border border-outline-variant/60 shadow-sm flex flex-col justify-between">
                <p class="text-on-surface-variant font-mono text-[11px] uppercase tracking-wider mb-1"><?= htmlspecialchars(__('contacts.ui.avg_conversion'), ENT_QUOTES, 'UTF-8') ?></p>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-2xl font-bold font-mono text-on-surface" x-text="signupStats.avg_conversion + '%'">0%</span>
                </div>
            </div>

            <!-- 3. Active Pages -->
            <div class="bg-surface-container p-4 rounded-xl border border-outline-variant/60 shadow-sm flex flex-col justify-between">
                <p class="text-on-surface-variant font-mono text-[11px] uppercase tracking-wider mb-1"><?= htmlspecialchars(__('contacts.ui.active_pages'), ENT_QUOTES, 'UTF-8') ?></p>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-2xl font-bold font-mono text-on-surface" x-text="signupStats.active_pages">0</span>
                    <span class="text-on-surface-variant text-xs font-mono">/ <span x-text="signupStats.total_pages || 20"></span> cap</span>
                </div>
            </div>

            <!-- 4. Last 30 Days Subs -->
            <div class="bg-surface-container p-4 rounded-xl border border-outline-variant/60 shadow-sm flex flex-col justify-between">
                <p class="text-on-surface-variant font-mono text-[11px] uppercase tracking-wider mb-1"><?= htmlspecialchars(__('contacts.ui.last_30_days_subs'), ENT_QUOTES, 'UTF-8') ?></p>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-2xl font-bold font-mono text-on-surface" x-text="signupStats.submissions_30d.toLocaleString()">0</span>
                </div>
            </div>
        </div>

        <!-- Hosted Signup Pages Table -->
        <div class="rounded-xl bg-surface-container border border-outline-variant/60 overflow-hidden shadow-lg">
            <template x-if="signupLoading">
                <div class="py-16 text-center text-on-surface-variant flex flex-col items-center gap-3">
                    <svg class="animate-spin h-8 w-8 text-primary" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    <p class="text-sm font-mono"><?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </template>

            <template x-if="signupError">
                <div class="p-6 bg-error-container/20 border-b border-error text-on-surface flex items-center justify-between gap-4">
                    <div>
                        <h3 class="font-bold text-error"><?= htmlspecialchars(__('common.error_generic'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="text-sm text-on-surface-variant" x-text="signupError"></p>
                    </div>
                    <button @click="fetchSignupPages()" class="px-4 py-2 bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm rounded-lg border border-outline-variant font-medium transition-colors">
                        <?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>
            </template>

            <template x-if="!signupLoading && !signupError && signupPages.length === 0">
                <div class="p-16 text-center text-on-surface-variant flex flex-col items-center gap-3">
                    <svg class="w-12 h-12 opacity-40 text-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('contacts.ui.no_signup_pages_found'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('contacts.ui.create_your_first_public_hosted_signup_l'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </template>

            <template x-if="!signupLoading && !signupError && signupPages.length > 0">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse min-w-[640px]">
                        <thead>
                            <tr class="border-b border-outline-variant/60 bg-surface-container-high/60 font-mono text-xs uppercase tracking-wider text-on-surface-variant">
                                <th class="px-6 py-4 font-semibold"><?= htmlspecialchars(__('templates.field.id'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th class="px-6 py-4 font-semibold"><?= htmlspecialchars(__('posts.field.title'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th class="px-6 py-4 font-semibold"><?= htmlspecialchars(__('contacts.field.tags'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th class="px-6 py-4 font-semibold"><?= htmlspecialchars(__('contacts.ui.opt_in'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th class="px-6 py-4 font-semibold"><?= htmlspecialchars(__('contacts.ui.submissions'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th class="px-6 py-4 font-semibold text-center"><?= htmlspecialchars(__('campaign_report.table.status'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th class="px-6 py-4 font-semibold text-end"><?= htmlspecialchars(__('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/30 text-xs">
                            <template x-for="p in signupPages" :key="p.id">
                                <tr class="hover:bg-surface-container-high/60 transition-colors group">
                                    <!-- Slug -->
                                    <td class="px-6 py-4 font-mono font-bold text-primary">
                                        <span x-text="'/' + p.slug"></span>
                                    </td>
                                    <!-- Title -->
                                    <td class="px-6 py-4 font-medium text-on-surface" x-text="p.title"></td>
                                    <!-- Tags -->
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap gap-1.5">
                                            <template x-for="t in p.tags" :key="t">
                                                <span class="px-2 py-0.5 bg-surface-container-highest text-[11px] rounded text-on-surface-variant border border-outline-variant/50 font-mono" x-text="t"></span>
                                            </template>
                                        </div>
                                    </td>
                                    <!-- Opt-in Switch -->
                                    <td class="px-6 py-4">
                                        <button type="button" @click="toggleOptIn(p)"
                                                style="width: 44px; height: 24px;"
                                                :class="p.double_opt_in ? 'bg-primary' : 'bg-surface-container-highest border border-outline-variant'"
                                                class="relative inline-flex shrink-0 cursor-pointer rounded-full transition-colors duration-200 ease-in-out focus:outline-none items-center p-0.5"
                                                :title="p.double_opt_in ? <?= htmlspecialchars(json_encode(__('contacts.msg.double_opt_in_click_to_change'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.msg.single_opt_in_click_to_change'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>">
                                            <span style="width: 20px; height: 20px;"
                                                  :class="p.double_opt_in ? 'translate-x-5 rtl:-translate-x-5 bg-white' : 'translate-x-0 bg-on-surface-variant/60'"
                                                  class="pointer-events-none inline-block transform rounded-full shadow-sm transition duration-200 ease-in-out"></span>
                                        </button>
                                    </td>
                                    <!-- Submissions -->
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col font-mono">
                                            <span class="font-bold text-on-surface text-sm" x-text="p.submissions_30d.toLocaleString()"></span>
                                            <span class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('contacts.ui.last_30_days'), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </td>
                                    <!-- Status -->
                                    <td class="px-6 py-4 text-center">
                                        <span class="px-3 py-1 text-[11px] font-bold rounded-full border inline-block"
                                              :class="{
                                                  'bg-secondary/15 text-secondary border-secondary/30': p.status === 'active',
                                                  'bg-surface-container-highest text-on-surface-variant border-outline-variant': p.status === 'draft',
                                                  'bg-tertiary/15 text-tertiary border-tertiary/30': p.status === 'paused'
                                              }"
                                              x-text="p.status.charAt(0).toUpperCase() + p.status.slice(1)"></span>
                                    </td>
                                    <!-- Actions -->
                                    <td class="px-6 py-4 text-end">
                                        <div class="flex items-center justify-end gap-2 opacity-80 group-hover:opacity-100 transition-opacity">
                                            <a :href="p.url" target="_blank" class="text-on-surface-variant hover:text-primary flex items-center gap-1 text-[12px] px-2 py-1 rounded hover:bg-surface-bright transition-colors" title="<?= htmlspecialchars(__('contacts.ui.preview_public_page'), ENT_QUOTES, 'UTF-8') ?>">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                <span class="font-mono">preview</span>
                                            </a>
                                             <button type="button" @click="openShareModal(p)" class="p-1.5 text-on-surface-variant hover:text-primary rounded hover:bg-surface-bright transition-colors" title="<?= htmlspecialchars(__('contacts.ui.share_signup_link'), ENT_QUOTES, 'UTF-8') ?>">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                                            </button>
                                            <button type="button" @click="openSignupPageModal(p)" class="p-1.5 text-on-surface-variant hover:text-primary rounded hover:bg-surface-bright transition-colors" title="<?= htmlspecialchars(__('contacts.ui.edit_page'), ENT_QUOTES, 'UTF-8') ?>">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </button>
                                            <button type="button" @click="confirmDeleteSignupPage(p)" class="p-1.5 text-on-surface-variant hover:text-error rounded hover:bg-error/10 transition-colors" title="<?= htmlspecialchars(__('contacts.ui.delete_page'), ENT_QUOTES, 'UTF-8') ?>">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 5. TAB 3: AUTORESPONDERS & LIFECYCLE SEQUENCES        -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <?php if (\App\Lib\Edition::can('drip_autoresponders')): ?>
    <div id="contacts-autoresponders" x-show="activeTab === 'auto'" class="space-y-6" x-cloak>
        <!-- Section Header & Toolbar -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-2xl font-bold text-on-surface"><?= htmlspecialchars(__('contacts.lifecycle.autoresponders_lifecycle_sequences'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#contacts-autoresponders'), ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank"
                       title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                       class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                </div>
                <p class="text-xs md:text-sm text-on-surface-variant mt-1"><?= htmlspecialchars(__('contacts.lifecycle.automate_multi_step_onboarding_drips_tag_g'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <button type="button" @click="openAutoresponderDrawer()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-primary hover:brightness-110 text-white text-xs md:text-sm font-bold shadow-md shadow-primary/20 transition-all active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span><?= htmlspecialchars(__('contacts.lifecycle.new_sequence_rule'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>

        <!-- KPI Ribbon -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="p-4 rounded-xl bg-surface-container border border-outline-variant/60">
                <div class="text-xs font-mono uppercase text-on-surface-variant font-medium"><?= htmlspecialchars(__('contacts.lifecycle.active_sequences'), ENT_QUOTES, 'UTF-8') ?></div>
                <div class="text-2xl font-bold font-mono text-on-surface mt-1" x-text="autoStats.active_sequences || 0"></div>
            </div>
            <div class="p-4 rounded-xl bg-surface-container border border-outline-variant/60">
                <div class="text-xs font-mono uppercase text-on-surface-variant font-medium"><?= htmlspecialchars(__('contacts.lifecycle.in_progress'), ENT_QUOTES, 'UTF-8') ?></div>
                <div class="text-2xl font-bold font-mono text-primary mt-1" x-text="autoStats.active_enrollments || 0"></div>
            </div>
            <div class="p-4 rounded-xl bg-surface-container border border-outline-variant/60">
                <div class="text-xs font-mono uppercase text-on-surface-variant font-medium"><?= htmlspecialchars(__('contacts.lifecycle.completed_journeys'), ENT_QUOTES, 'UTF-8') ?></div>
                <div class="text-2xl font-bold font-mono text-secondary mt-1" x-text="autoStats.completed_enrollments || 0"></div>
            </div>
            <div class="p-4 rounded-xl bg-surface-container border border-outline-variant/60">
                <div class="text-xs font-mono uppercase text-on-surface-variant font-medium"><?= htmlspecialchars(__('contacts.lifecycle.total_emails_sent'), ENT_QUOTES, 'UTF-8') ?></div>
                <div class="text-2xl font-bold font-mono text-tertiary mt-1" x-text="(autoStats.total_sent || 0).toLocaleString()"></div>
            </div>
        </div>

        <!-- Table Container -->
        <div class="bg-surface-container rounded-xl border border-outline-variant/60 overflow-hidden shadow-2xl">
            <!-- Loading State -->
            <div x-show="autoLoading" class="p-12 text-center text-on-surface-variant flex flex-col items-center gap-3">
                <svg class="animate-spin h-8 w-8 text-primary" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                </svg>
                <span class="text-sm"><?= htmlspecialchars(__('contacts.ui.loading_autoresponder_rules'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <!-- Error State -->
            <div x-show="!autoLoading && autoError" class="p-8 text-center" x-cloak>
                <div class="p-4 rounded-xl bg-error/10 border border-error/30 text-error inline-flex flex-col items-center gap-2 max-w-md">
                    <p class="text-sm font-medium" x-text="autoError"></p>
                    <button type="button" @click="fetchAutoresponders()" class="text-xs underline hover:text-white"><?= htmlspecialchars(__('contacts.ui.try_again'), ENT_QUOTES, 'UTF-8') ?></button>
                </div>
            </div>

            <!-- Empty State -->
            <div x-show="!autoLoading && !autoError && autoRules.length === 0" class="p-12 text-center text-on-surface-variant" x-cloak>
                <div class="w-12 h-12 mx-auto rounded-full bg-surface-container-high flex items-center justify-center text-on-surface-variant mb-3">
                    <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </div>
                <p class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('contacts.lifecycle.no_autoresponder_sequences_created_yet'), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="text-xs mt-1 text-on-surface-variant max-w-sm mx-auto"><?= htmlspecialchars(__('contacts.lifecycle.create_a_multi_step_welcome_sequence_or_da'), ENT_QUOTES, 'UTF-8') ?></p>
                <button type="button" @click="openAutoresponderDrawer()"
                        class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary text-white text-xs font-bold shadow-md hover:brightness-110">
                    <span><?= htmlspecialchars(__('contacts.lifecycle.create_your_first_sequence'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            </div>

            <!-- Table with Real Data -->
            <div x-show="!autoLoading && !autoError && autoRules.length > 0" class="overflow-x-auto" x-cloak>
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-surface-container-high border-b border-outline-variant/60 font-mono text-xs uppercase tracking-wider text-on-surface-variant">
                            <th class="px-6 py-4"><?= htmlspecialchars(__('contacts.lifecycle.sequence_trigger'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-4"><?= htmlspecialchars(__('contacts.lifecycle.timeline_steps'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-4"><?= htmlspecialchars(__('contacts.lifecycle.subscribers'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-4"><?= htmlspecialchars(__('dashboard.stats.total_sent'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-4"><?= htmlspecialchars(__('campaign_report.table.status'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-4 text-right"><?= htmlspecialchars(__('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/40">
                        <template x-for="r in autoRules" :key="r.id">
                            <tr class="hover:bg-surface-container-highest transition-colors group">
                                <!-- Sequence / Trigger -->
                                <td class="px-6 py-4">
                                    <div class="font-bold text-on-surface text-sm" x-text="r.name || (r.trigger_type === 'date' ? <?= htmlspecialchars(json_encode(__('contacts.lifecycle.date_named'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':field', r.trigger_date_field) : (r.trigger_group_id ? r.trigger_group_name : r.trigger_tag))"></div>
                                    <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                        <template x-if="r.trigger_type === 'date'">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono bg-tertiary-container/20 text-tertiary border border-tertiary/30">
                                                <span><?= htmlspecialchars(__('contacts.lifecycle.date'), ENT_QUOTES, 'UTF-8') ?> </span><span class="font-bold ml-1" x-text="r.trigger_date_field"></span>
                                                <span class="ml-1 opacity-75" x-text="'(' + (r.trigger_offset_days === 0 ? <?= htmlspecialchars(json_encode(__('contacts.lifecycle.timing_exact'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : (r.trigger_offset_days < 0 ? <?= htmlspecialchars(json_encode(__('contacts.lifecycle.timing_before'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':days', Math.abs(r.trigger_offset_days)) : <?= htmlspecialchars(json_encode(__('contacts.lifecycle.timing_after'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':days', r.trigger_offset_days))) + (r.annual_repeat ? ', ' + <?= htmlspecialchars(json_encode(__('contacts.lifecycle.repeat_yearly'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : ', ' + <?= htmlspecialchars(json_encode(__('contacts.lifecycle.repeat_once'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>) + ')'"></span>
                                            </span>
                                        </template>
                                        <template x-if="r.trigger_type === 'group'">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono bg-primary-container/20 text-primary border border-primary/30">
                                                <span><?= htmlspecialchars(__('contacts.lifecycle.group'), ENT_QUOTES, 'UTF-8') ?> </span><span class="font-bold ml-1" x-text="r.trigger_group_name || 'Group'"></span>
                                            </span>
                                        </template>
                                        <template x-if="r.trigger_type === 'tag'">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono bg-primary-container/20 text-primary border border-primary/30">
                                                <span><?= htmlspecialchars(__('contacts.lifecycle.tag'), ENT_QUOTES, 'UTF-8') ?> </span><span class="font-bold ml-1" x-text="r.trigger_tag"></span>
                                            </span>
                                        </template>
                                    </div>
                                </td>
                                <!-- Timeline & Steps -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-1 flex-wrap">
                                        <template x-for="(s, idx) in (r.steps || [])" :key="s.id || idx">
                                            <div class="inline-flex items-center gap-1">
                                                <span class="px-2 py-0.5 rounded text-[11px] font-mono bg-surface-container-high border border-outline-variant/60 text-on-surface"
                                                      :title="<?= htmlspecialchars(json_encode(__('contacts.lifecycle.step_title'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':step', s.step_order).replace(':name', s.template_name)"
                                                      x-text="'#' + s.step_order + ': ' + (s.delay_value === 0 ? <?= htmlspecialchars(json_encode(__('contacts.lifecycle.immediate'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : ('+' + s.delay_value + (s.delay_unit === 'minutes' ? 'm' : (s.delay_unit === 'hours' ? 'h' : 'd'))))"></span>
                                                <span x-show="idx < r.steps.length - 1" class="text-on-surface-variant/40 text-xs">&rarr;</span>
                                            </div>
                                        </template>
                                    </div>
                                    <p class="text-[11px] text-on-surface-variant font-mono mt-1" x-text="<?= htmlspecialchars(json_encode(__('contacts.lifecycle.steps_via'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', (r.steps ? r.steps.length : 1)).replace(':smtp', r.smtp_name)"></p>
                                </td>
                                <!-- Subscribers / Journey Metrics -->
                                <td class="px-6 py-4">
                                    <div class="font-mono text-xs">
                                        <span class="text-primary font-bold" x-text="r.active_enrollments"></span> in progress
                                    </div>
                                    <div class="text-[11px] text-on-surface-variant font-mono mt-0.5">
                                        <span x-text="r.completed_enrollments"></span> completed
                                    </div>
                                </td>
                                <!-- Total Sent -->
                                <td class="px-6 py-4 font-mono font-bold text-on-surface text-base md:text-lg" x-text="r.sent_count.toLocaleString()"></td>
                                <!-- Status (Toggle Switch) -->
                                <td class="px-6 py-4">
                                    <button type="button" @click="toggleAutoresponder(r)"
                                            style="width: 44px; height: 24px;"
                                            :class="r.enabled ? 'bg-primary' : 'bg-surface-container-highest border border-outline-variant'"
                                            class="relative inline-flex shrink-0 cursor-pointer rounded-full transition-colors duration-200 ease-in-out focus:outline-none items-center p-0.5"
                                            :title="r.enabled ? <?= htmlspecialchars(json_encode(__('contacts.msg.active_click_to_disable'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.msg.disabled_click_to_enable'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>">
                                        <span style="width: 20px; height: 20px;"
                                              :class="r.enabled ? 'translate-x-5 rtl:-translate-x-5 bg-white' : 'translate-x-0 bg-on-surface-variant/60'"
                                              class="pointer-events-none inline-block transform rounded-full shadow-sm transition duration-200 ease-in-out"></span>
                                    </button>
                                </td>
                                <!-- Actions -->
                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end items-center gap-1.5">
                                        <button type="button" @click="openEnrollmentsModal(r)"
                                                class="p-1.5 rounded hover:bg-surface-variant text-on-surface-variant hover:text-secondary transition-colors"
                                                title="<?= htmlspecialchars(__('contacts.lifecycle.view_funnel_subscribers'), ENT_QUOTES, 'UTF-8') ?>">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                        </button>
                                        <button type="button" @click="openAutoresponderDrawer(r)"
                                                class="p-1.5 rounded hover:bg-surface-variant text-on-surface-variant hover:text-primary transition-colors"
                                                title="<?= htmlspecialchars(__('contacts.lifecycle.edit_sequence'), ENT_QUOTES, 'UTF-8') ?>">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>
                                        <button type="button" @click="confirmDeleteAutoresponder(r)"
                                                class="p-1.5 rounded hover:bg-error-container/20 text-on-surface-variant hover:text-error transition-colors"
                                                title="<?= htmlspecialchars(__('contacts.lifecycle.delete_sequence'), ENT_QUOTES, 'UTF-8') ?>">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <!-- Pagination Footer -->
                <div class="px-6 py-4 bg-surface-container-low flex items-center justify-between border-t border-outline-variant/60">
                    <p class="text-on-surface-variant text-xs md:text-sm"
                       x-text="<?= htmlspecialchars(json_encode(__('contacts.lifecycle.showing'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':from', (autoTotal > 0 ? (((autoPage - 1) * autoLimit) + 1) : 0)).replace(':to', Math.min(autoPage * autoLimit, autoTotal)).replace(':total', autoTotal)"></p>
                    <div class="flex gap-2">
                        <button type="button" @click="autoChangePage(autoPage - 1)" :disabled="autoPage <= 1"
                                class="p-1.5 text-on-surface-variant hover:bg-surface-container-high rounded disabled:opacity-30 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <button type="button" @click="autoChangePage(autoPage + 1)" :disabled="autoPage >= autoTotalPages"
                                class="p-1.5 text-on-surface-variant hover:bg-surface-container-high rounded disabled:opacity-30 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div id="contacts-autoresponders" x-show="activeTab === 'auto'" class="space-y-6" x-cloak>
        <?php $capability = 'drip_autoresponders'; ?>
        <?php require __DIR__ . '/partials/pro_upsell_card.php'; ?>
    </div>
    <?php endif; ?>

    <!-- Include Rules Engine Tab & Associated Drawers (v1.13.0) -->
    <?php if (\App\Lib\Edition::can('automation_rules')): ?>
    <?php require __DIR__ . '/partials/automation_rules_tab.php'; ?>
    <?php else: ?>
    <div id="contacts-rules" x-show="activeTab === 'rules'" class="space-y-6" x-cloak>
        <?php $capability = 'automation_rules'; ?>
        <?php require __DIR__ . '/partials/pro_upsell_card.php'; ?>
    </div>
    <?php endif; ?>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 6. MODALS: ADD / EDIT CONTACT                           -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div x-show="modalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="modalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 animate-in fade-in zoom-in-95 duration-200">
            <div class="flex items-center justify-between border-b border-outline-variant/60 pb-3">
                <h3 class="text-lg font-bold text-on-surface" x-text="editingId ? <?= htmlspecialchars(json_encode(__('contacts.edit_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.add'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></h3>
                <button type="button" @click="modalOpen = false" class="text-on-surface-variant hover:text-on-surface p-1 rounded">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form @submit.prevent="saveContact()" class="flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.field.email'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input type="email" x-model="form.email" :disabled="editingId !== null" required
                           placeholder="alex.doe@example.com"
                           class="px-4 py-2.5 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none disabled:opacity-50">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.field.name'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input type="text" x-model="form.name" required
                           placeholder="Alex Doe"
                           class="px-4 py-2.5 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                </div>

                <?php $groupPickerModel = 'form.groupIds';
$groupPickerRequired = true;
include __DIR__ . '/partials/group_picker.php'; ?>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.field.tags'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="text" x-model="form.tagsInput" placeholder="Comma separated (e.g. SAAS, VIP, Lead)"
                           class="px-4 py-2.5 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold uppercase text-on-surface-variant">Custom Fields & Dates (JSON)</label>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="addQuickCustomField('birthday', '1995-05-14')"
                                    class="text-[10px] px-1.5 py-0.5 rounded bg-surface-container-highest text-primary hover:bg-primary/10 font-mono transition-colors"><?= htmlspecialchars(__('contacts.lifecycle.birthday'), ENT_QUOTES, 'UTF-8') ?></button>
                            <button type="button" @click="addQuickCustomField('renewal_date', '2026-12-01')"
                                    class="text-[10px] px-1.5 py-0.5 rounded bg-surface-container-highest text-secondary hover:bg-secondary/10 font-mono transition-colors"><?= htmlspecialchars(__('contacts.lifecycle.renewal_date'), ENT_QUOTES, 'UTF-8') ?></button>
                        </div>
                    </div>
                    <input type="text" x-model="form.customFieldsInput" placeholder='{"birthday": "1995-05-14", "company": "Acme Inc"}'
                           class="px-4 py-2.5 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-xs font-mono focus:border-primary focus:outline-none">
                    <p class="text-[11px] text-on-surface-variant">Used for date and anniversary autoresponders (format: YYYY-MM-DD).</p>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-outline-variant/40">
                    <button type="button" @click="modalOpen = false"
                            class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                        <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="submit" :disabled="saving"
                            class="px-5 py-2 rounded-lg bg-primary hover:brightness-110 text-white text-sm font-bold shadow-md">
                        <span x-text="saving ? 'Saving...' : <?= htmlspecialchars(json_encode(__('common.save'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 7. MODALS: CSV IMPORT                                   -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div id="contacts-import" x-show="importModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="importModalOpen = false"
             class="w-full max-w-lg p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 animate-in fade-in zoom-in-95 duration-200">
            <div class="flex items-center justify-between border-b border-outline-variant/60 pb-3">
                <div class="flex items-center gap-2">
                    <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('contacts.import'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#contacts-import'), ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank"
                       title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                       class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                </div>
                <button type="button" @click="importModalOpen = false" class="text-on-surface-variant hover:text-on-surface p-1 rounded">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form @submit.prevent="submitImport()" class="flex flex-col gap-4">
                <!-- Consent & Opt-In Warning Banner -->
                <div class="flex gap-3 p-3.5 bg-tertiary/10 border border-tertiary/30 rounded-xl text-xs text-on-surface">
                    <svg class="w-5 h-5 text-tertiary shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <p class="leading-relaxed"><?= htmlspecialchars(__('contacts.ui.import_does_not_trigger_autoresponders_o'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.import.file'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input type="file" id="csv-file-input" accept=".csv" required
                           class="px-3 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-white hover:file:brightness-110 cursor-pointer">
                </div>

                <div class="grid grid-cols-3 gap-2 pt-2">
                    <div class="flex flex-col gap-1">
                        <label class="text-[11px] font-semibold text-on-surface-variant"><?= htmlspecialchars(__('contacts.import.map_email'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" x-model="importMap.email"
                               class="px-2.5 py-1.5 rounded bg-surface-container-high border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-[11px] font-semibold text-on-surface-variant"><?= htmlspecialchars(__('contacts.import.map_name'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" x-model="importMap.name"
                               class="px-2.5 py-1.5 rounded bg-surface-container-high border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-[11px] font-semibold text-on-surface-variant"><?= htmlspecialchars(__('contacts.import.map_tags'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" x-model="importMap.tags"
                               class="px-2.5 py-1.5 rounded bg-surface-container-high border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                    </div>
                </div>

                <?php $groupPickerModel = 'importGroupIds';
$groupPickerRequired = false;
include __DIR__ . '/partials/group_picker.php'; ?>
                <p class="text-[11px] text-on-surface-variant -mt-2"><?= htmlspecialchars(__('contacts.groups.import_hint'), ENT_QUOTES, 'UTF-8') ?></p>

                <label class="flex items-start gap-2 text-xs text-on-surface">
                    <input type="checkbox" x-model="importAttest" class="mt-0.5">
                    <span><?= htmlspecialchars(__('contacts.import.attest_label'), ENT_QUOTES, 'UTF-8') ?><span x-show="attestRequired" x-cloak> *</span></span>
                </label>

                <div class="flex justify-end gap-3 pt-3 border-t border-outline-variant/40">
                    <button type="button" @click="importModalOpen = false"
                            class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                        <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="submit" :disabled="importing || (attestRequired && !importAttest)"
                            class="px-5 py-2 rounded-lg bg-primary hover:brightness-110 text-white text-sm font-bold shadow-md disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-text="importing ? 'Importing...' : <?= htmlspecialchars(json_encode(__('contacts.import.submit'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 8. MODALS: UNSUBSCRIBE / DELETE CONFIRMATION           -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div x-show="deleteModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="deleteModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 animate-in fade-in zoom-in-95 duration-200">
            <div class="flex items-center gap-3">
                <div class="p-3 rounded-full bg-error/10 text-error">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('contacts.gdpr.unsubscribe'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('contacts.ui.update_contact_state'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <p class="text-sm text-on-surface leading-relaxed">
                Are you sure you want to unsubscribe <strong class="text-primary" x-text="targetContact ? targetContact.email : ''"></strong>? They will stop receiving future campaigns.
            </p>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="deleteModalOpen = false"
                        class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                    <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="doDelete()" :disabled="deleting"
                        class="px-5 py-2 rounded-lg bg-error hover:brightness-110 text-white text-sm font-bold shadow-md">
                    <span x-text="deleting ? <?= htmlspecialchars(json_encode(__('contacts.msg.processing'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.msg.confirm_unsubscribe'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 8a. MODAL: UN-SUPPRESS (a reason is required and recorded) -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div x-show="unsuppressModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm"
         role="dialog" aria-modal="true" aria-labelledby="unsuppress-title"
         @keydown.escape.window="unsuppressModalOpen = false">
        <div @click.away="unsuppressModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-4">
            <div>
                <h3 id="unsuppress-title" class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('contacts.suppressed.unsuppress_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="text-sm text-on-surface-variant mt-1 break-all" x-text="targetContact ? targetContact.email : ''"></p>
            </div>
            <p class="text-sm text-on-surface leading-relaxed"><?= htmlspecialchars(__('contacts.suppressed.unsuppress_hint'), ENT_QUOTES, 'UTF-8') ?></p>
            <div class="space-y-1.5">
                <label for="unsuppress-reason" class="block text-xs font-bold text-on-surface-variant uppercase tracking-widest"><?= htmlspecialchars(__('contacts.suppressed.unsuppress_reason_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <textarea id="unsuppress-reason" x-model="unsuppressReason" rows="3" maxlength="500"
                          placeholder="<?= htmlspecialchars(__('contacts.suppressed.unsuppress_reason_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                          class="w-full px-3 py-2 rounded-lg bg-surface-container-low border border-outline-variant text-sm text-on-surface focus:outline-none focus:border-primary"></textarea>
                <p x-show="unsuppressError" x-cloak class="text-xs text-error" x-text="unsuppressError"></p>
            </div>
            <div class="flex justify-end gap-3 pt-1">
                <button type="button" @click="unsuppressModalOpen = false"
                        class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                    <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="unsuppressContact()" :disabled="unsuppressing"
                        class="px-5 py-2 rounded-lg bg-secondary hover:brightness-110 text-on-secondary text-sm font-bold shadow-md disabled:opacity-60">
                    <?= htmlspecialchars(__('contacts.suppressed.unsuppress_confirm'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 8b. MODAL: GDPR PERMANENT DELETE (double confirmation) -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div x-show="gdprDeleteModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="gdprDeleteModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-error/50 shadow-2xl flex flex-col gap-5 animate-in fade-in zoom-in-95 duration-200">
            <div class="flex items-center gap-3">
                <div class="p-3 rounded-full bg-error/10 text-error">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-error"><?= htmlspecialchars(__('contacts.gdpr.delete_permanent'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('contacts.gdpr.delete_permanent.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <p class="text-sm text-on-surface leading-relaxed" x-text="getGdprDeleteWarningText()"></p>

            <label class="flex items-start gap-2.5 cursor-pointer text-xs text-on-surface-variant">
                <input type="checkbox" x-model="gdprDeleteConfirmed" class="mt-0.5 rounded bg-surface-container-low border-outline-variant text-error focus:ring-error">
                <span><?= htmlspecialchars(__('contacts.gdpr.delete_permanent.checkbox'), ENT_QUOTES, 'UTF-8') ?></span>
            </label>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="gdprDeleteModalOpen = false; gdprDeleteConfirmed = false"
                        class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                    <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="doGdprDelete()" :disabled="!gdprDeleteConfirmed || gdprDeleting"
                        class="px-5 py-2 rounded-lg bg-error hover:brightness-110 disabled:opacity-40 disabled:cursor-not-allowed text-white text-sm font-bold shadow-md">
                    <span x-text="gdprDeleting ? <?= htmlspecialchars(json_encode(__('common.processing'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.gdpr.delete_permanent.confirm_button'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 9. SLIDE-OVER DRAWER: NEW / EDIT SIGNUP PAGE -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div x-show="signupDrawerOpen" x-cloak class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
        <!-- Backdrop Overlay -->
        <div x-show="signupDrawerOpen"
             x-transition:enter="transition-opacity ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="closeSignupPageModal()"
             class="absolute inset-0 bg-background/80 backdrop-blur-sm"></div>

        <!-- Slide-over Drawer Panel -->
        <div class="fixed inset-y-0 right-0 max-w-full flex pl-10 z-50 pointer-events-auto">
            <div x-show="signupDrawerOpen"
                 x-transition:enter="transform transition ease-in-out duration-300"
                 x-transition:enter-start="translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transform transition ease-in-out duration-300"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="translate-x-full"
                 class="relative w-screen max-w-md md:max-w-lg bg-surface border-s border-outline-variant shadow-2xl flex flex-col justify-between h-full">
                
                <!-- Drawer Header -->
                <div class="p-6 border-b border-outline-variant/60 flex items-center justify-between bg-surface-container-high/30">
                    <div>
                        <h3 class="font-display text-xl font-bold text-on-surface" x-text="signupEditingId ? <?= htmlspecialchars(json_encode(__('contacts.msg.edit_signup_page'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : 'New Signup Page'"></h3>
                        <p class="text-on-surface-variant text-xs mt-0.5"><?= htmlspecialchars(__('contacts.ui.create_a_high_converting_hosted_form'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <button type="button" @click="closeSignupPageModal()" class="p-2 text-on-surface-variant hover:text-on-surface hover:bg-surface-variant rounded-full transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Drawer Scrollable Form -->
                <form @submit.prevent="saveSignupPage()" class="flex-1 overflow-y-auto p-6 sm:p-8 space-y-6">
                    <!-- Slug Field -->
                    <div class="space-y-2">
                        <label class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant font-mono"><?= htmlspecialchars(__('contacts.ui.page_url_slug'), ENT_QUOTES, 'UTF-8') ?></label>
                        <div class="flex rounded-lg border border-outline-variant overflow-hidden bg-surface-container-low focus-within:border-primary transition-colors">
                            <span class="px-3.5 py-2.5 bg-surface-container-highest text-on-surface-variant font-mono text-xs flex items-center border-r border-outline-variant/40 select-none">marblesend.com/s/</span>
                            <input type="text" x-model="signupForm.slug" required placeholder="your-slug"
                                   class="flex-1 bg-transparent px-3 py-2.5 text-on-surface font-mono text-xs focus:outline-none placeholder:text-outline/50">
                        </div>
                        <p class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('contacts.ui.short_descriptive_and_unique_used_in_the'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <!-- Title -->
                    <div class="space-y-2">
                        <label class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant font-mono"><?= htmlspecialchars(__('contacts.ui.title'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" x-model="signupForm.title" required placeholder="<?= htmlspecialchars(__('contacts.ui.e_g_main_newsletter_signup'), ENT_QUOTES, 'UTF-8') ?>"
                               class="w-full bg-surface-container-low border border-outline-variant rounded-lg py-2.5 px-4 text-on-surface text-sm focus:border-primary focus:outline-none">
                    </div>

                    <!-- Description -->
                    <div class="space-y-2">
                        <label class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant font-mono"><?= htmlspecialchars(__('contacts.ui.description'), ENT_QUOTES, 'UTF-8') ?></label>
                        <textarea x-model="signupForm.description" rows="3" placeholder="<?= htmlspecialchars(__('contacts.ui.briefly_explain_what_subscribers_will_ge'), ENT_QUOTES, 'UTF-8') ?>"
                                  class="w-full bg-surface-container-low border border-outline-variant rounded-lg py-2.5 px-4 text-on-surface text-sm focus:border-primary focus:outline-none"></textarea>
                    </div>

                    <!-- Feature Toggles -->
                    <div class="space-y-4 pt-4 border-t border-outline-variant/40">
                        <!-- Show Name Field Toggle -->
                        <div class="flex items-center justify-between p-4 bg-surface-container-low rounded-xl border border-outline-variant/60">
                            <div>
                                <p class="font-medium text-sm text-on-surface"><?= htmlspecialchars(__('contacts.ui.show_name_field'), ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('contacts.ui.collect_first_and_last_name_from_subscri'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <button type="button" @click="signupForm.show_name = !signupForm.show_name"
                                    :class="signupForm.show_name ? 'bg-primary' : 'bg-surface-container-highest border border-outline-variant'"
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full transition-colors duration-200 ease-in-out focus:outline-none items-center p-0.5">
                                <span :class="signupForm.show_name ? 'translate-x-5 rtl:-translate-x-5 bg-white' : 'translate-x-0 bg-on-surface-variant/60'"
                                      class="pointer-events-none inline-block h-5 w-5 transform rounded-full shadow-sm transition duration-200 ease-in-out"></span>
                            </button>
                        </div>

                        <!-- Double Opt-in Toggle -->
                        <div class="flex items-center justify-between p-4 bg-surface-container-low rounded-xl border border-outline-variant/60">
                            <div>
                                <p class="font-medium text-sm text-on-surface"><?= htmlspecialchars(__('contacts.ui.double_opt_in'), ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('contacts.ui.require_email_confirmation_for_higher_li'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <button type="button" @click="signupForm.double_opt_in = !signupForm.double_opt_in"
                                    :class="signupForm.double_opt_in ? 'bg-primary' : 'bg-surface-container-highest border border-outline-variant'"
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full transition-colors duration-200 ease-in-out focus:outline-none items-center p-0.5">
                                <span :class="signupForm.double_opt_in ? 'translate-x-5 rtl:-translate-x-5 bg-white' : 'translate-x-0 bg-on-surface-variant/60'"
                                      class="pointer-events-none inline-block h-5 w-5 transform rounded-full shadow-sm transition duration-200 ease-in-out"></span>
                            </button>
                        </div>
                    </div>

                    <!-- GDPR Consent Text -->
                    <div class="space-y-2">
                        <label class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Consent Text (GDPR)</label>
                        <textarea x-model="signupForm.consent_text" rows="2" placeholder="<?= htmlspecialchars(__('contacts.ui.by_subscribing_you_agree_to_receive_our'), ENT_QUOTES, 'UTF-8') ?>"
                                  class="w-full bg-surface-container-low border border-outline-variant rounded-lg py-2.5 px-4 text-on-surface text-xs focus:border-primary focus:outline-none"></textarea>
                    </div>

                    <!-- Tags -->
                    <div class="space-y-2">
                        <label class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant font-mono"><?= htmlspecialchars(__('contacts.ui.automatic_subscriber_tags'), ENT_QUOTES, 'UTF-8') ?></label>
                        <div class="flex flex-wrap items-center gap-2 p-3 bg-surface-container-low border border-outline-variant rounded-lg min-h-[48px]">
                            <template x-for="(t, idx) in signupForm.tags" :key="idx">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-surface-container-highest text-xs rounded-md border border-outline-variant font-mono text-primary">
                                    <span x-text="t"></span>
                                    <button type="button" @click="removeSignupTag(idx)" class="text-on-surface-variant hover:text-error">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </span>
                            </template>
                            <input type="text" x-model="signupForm.tagInput" @keydown.enter.prevent="addSignupTag()" @keydown.comma.prevent="addSignupTag()"
                                   placeholder="<?= htmlspecialchars(__('contacts.ui.add_tag_and_press_enter'), ENT_QUOTES, 'UTF-8') ?>"
                                   class="flex-1 min-w-[140px] bg-transparent border-none p-1 focus:ring-0 text-on-surface text-xs placeholder:text-on-surface-variant/50">
                        </div>
                    </div>

                    <!-- Groups -->
                    <?php $groupPickerModel = 'signupForm.groupIds';
$groupPickerRequired = false;
include __DIR__ . '/partials/group_picker.php'; ?>
                    <p class="text-[11px] text-on-surface-variant -mt-2"><?= htmlspecialchars(__('contacts.groups.signup_hint'), ENT_QUOTES, 'UTF-8') ?></p>

                    <!-- Status -->
                    <div class="space-y-2">
                        <label class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant font-mono"><?= htmlspecialchars(__('campaign_report.table.status'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select x-model="signupForm.status" class="w-full bg-surface-container-low border border-outline-variant rounded-lg py-2.5 px-4 text-on-surface text-sm focus:border-primary focus:outline-none">
                            <option value="active">Active (Published & Collecting Leads)</option>
                            <option value="draft">Draft (Private)</option>
                            <option value="paused">Paused (Temporarily Closed)</option>
                        </select>
                    </div>

                    <!-- Drawer Footer Buttons -->
                    <div class="pt-6 border-t border-outline-variant/40 flex gap-4">
                        <button type="button" @click="closeSignupPageModal()" class="flex-1 py-3 border border-outline-variant text-on-surface hover:bg-surface-variant transition-colors rounded-lg font-medium text-sm">
                            Cancel
                        </button>
                        <button type="submit" :disabled="signupSaving" class="flex-1 py-3 bg-primary hover:brightness-110 text-white shadow-lg shadow-primary/20 transition-all rounded-lg font-bold text-sm disabled:opacity-50">
                            <span x-text="signupSaving ? <?= htmlspecialchars(json_encode(__('campaigns.save_draft_loading'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.msg.save_page'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 10. MODAL: SHARE LINK                                      -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div x-show="shareModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="shareModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 animate-in fade-in zoom-in-95 duration-200">
            <div class="flex items-center justify-between border-b border-outline-variant/60 pb-3">
                <h3 class="text-lg font-bold text-on-surface flex items-center gap-2">
                    <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    <span><?= htmlspecialchars(__('contacts.ui.share_signup_page'), ENT_QUOTES, 'UTF-8') ?></span>
                </h3>
                <button type="button" @click="shareModalOpen = false" class="text-on-surface-variant hover:text-on-surface p-1 rounded">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="flex flex-col items-center text-center gap-4 py-2">
                <div class="w-full rounded-xl bg-surface-container-low border border-outline-variant p-4 text-center">
                    <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('contacts.ui.use_the_public_link_below_in_your_websit'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <div>
                    <h4 class="font-bold text-on-surface text-base" x-text="sharePage ? sharePage.title : ''"></h4>
                    <p class="font-mono text-xs text-primary mt-1" x-text="sharePage ? sharePage.url : ''"></p>
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" @click="copyToClipboard(sharePage ? sharePage.url : '')"
                        class="flex-1 py-2.5 rounded-lg bg-primary hover:brightness-110 text-white text-xs font-bold transition-all flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    <span><?= htmlspecialchars(__('contacts.ui.copy_link'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
                <a :href="sharePage ? sharePage.url : '#'" target="_blank"
                   class="px-4 py-2.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface text-xs font-semibold transition-colors flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span><?= htmlspecialchars(__('sitehealth.action.open'), ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 11. MODAL: SIGNUP PAGE DELETE CONFIRMATION               -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div x-show="signupDeleteModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="signupDeleteModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 animate-in fade-in zoom-in-95 duration-200">
            <div class="flex items-center gap-3">
                <div class="p-3 rounded-full bg-error/10 text-error">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('contacts.ui.delete_signup_page'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('contacts.ui.permanent_removal'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <p class="text-sm text-on-surface leading-relaxed">
                Are you sure you want to delete <strong class="text-primary" x-text="signupTargetPage ? signupTargetPage.title : ''"></strong> (<span class="font-mono" x-text="signupTargetPage ? '/' + signupTargetPage.slug : ''"></span>)? Existing subscribers collected through this page will remain in your contacts list.
            </p>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="signupDeleteModalOpen = false"
                        class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                    <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="doDeleteSignupPage()" :disabled="signupDeleting"
                        class="px-5 py-2 rounded-lg bg-error hover:brightness-110 text-white text-sm font-bold shadow-md">
                    <span x-text="signupDeleting ? <?= htmlspecialchars(json_encode(__('media.deleting'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.ui.delete_page'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>
    </div>

    <?php if (\App\Lib\Edition::can('drip_autoresponders')): ?>
    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 12. SLIDE-OVER DRAWER: CONFIGURE AUTORESPONDER RULE     -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div x-show="autoresponderDrawerOpen" x-cloak
         class="fixed inset-0 z-50 overflow-hidden"
         aria-labelledby="slide-over-auto-title" role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div x-show="autoresponderDrawerOpen"
             x-transition:enter="ease-in-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in-out duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="autoresponderDrawerOpen = false"
             class="absolute inset-0 bg-background/80 backdrop-blur-sm transition-opacity"></div>

        <div class="fixed inset-y-0 right-0 max-w-full flex pl-10 z-50 pointer-events-auto">
            <div x-show="autoresponderDrawerOpen"
                 x-transition:enter="transform transition ease-in-out duration-300"
                 x-transition:enter-start="translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transform transition ease-in-out duration-300"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="translate-x-full"
                 class="relative w-screen max-w-xl md:max-w-2xl bg-surface-container border-l border-outline-variant/60 shadow-2xl flex flex-col">
                <!-- Header -->
                <div class="p-6 bg-surface-container-high border-b border-outline-variant/60 flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-on-surface" id="slide-over-auto-title"
                            x-text="autoEditingId ? <?= htmlspecialchars(json_encode(__('contacts.lifecycle.edit_title'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.lifecycle.new_title'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></h3>
                        <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('contacts.lifecycle.automate_multi_step_onboarding_drips_or_tr'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <button type="button" @click="autoresponderDrawerOpen = false"
                            class="p-2 rounded-full text-on-surface-variant hover:text-on-surface hover:bg-surface-container-highest transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Body -->
                <form @submit.prevent="saveAutoresponderRule()" class="flex-1 overflow-y-auto p-6 space-y-6 flex flex-col justify-between">
                    <div class="space-y-6">
                        <!-- Sequence Name -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-mono font-semibold uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.sequence_name'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" x-model="autoForm.name" required
                                   placeholder="<?= htmlspecialchars(__('contacts.lifecycle.e_g_vip_customer_onboarding_birthday_treat'), ENT_QUOTES, 'UTF-8') ?>"
                                   class="w-full px-4 py-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none transition-colors">
                        </div>

                        <!-- Trigger Type Segmented Bar (3 Tabs) -->
                        <div class="space-y-2">
                            <label class="block text-xs font-mono font-semibold uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.trigger_event'), ENT_QUOTES, 'UTF-8') ?></label>
                            <div class="grid grid-cols-3 p-1 rounded-lg bg-surface-container-low border border-outline-variant text-xs font-semibold gap-1" role="tablist">
                                <button type="button" role="tab" :aria-selected="autoForm.trigger_type === 'tag'" @click="autoForm.trigger_type = 'tag'"
                                        :class="autoForm.trigger_type === 'tag' ? 'bg-primary text-white shadow' : 'text-on-surface-variant hover:text-on-surface'"
                                        class="py-2 px-1 rounded-md transition-colors text-center">
                                    <?= htmlspecialchars(__('contacts.lifecycle.trigger_tag_added'), ENT_QUOTES, 'UTF-8') ?>
                                </button>
                                <button type="button" role="tab" :aria-selected="autoForm.trigger_type === 'group'" @click="autoForm.trigger_type = 'group'; if (groupsError) fetchGroups()"
                                        :class="autoForm.trigger_type === 'group' ? 'bg-primary text-white shadow' : 'text-on-surface-variant hover:text-on-surface'"
                                        class="py-2 px-1 rounded-md transition-colors text-center">
                                    <?= htmlspecialchars(__('contacts.lifecycle.trigger_group'), ENT_QUOTES, 'UTF-8') ?>
                                </button>
                                <button type="button" role="tab" :aria-selected="autoForm.trigger_type === 'date'" @click="autoForm.trigger_type = 'date'"
                                        :class="autoForm.trigger_type === 'date' ? 'bg-primary text-white shadow' : 'text-on-surface-variant hover:text-on-surface'"
                                        class="py-2 px-1 rounded-md transition-colors text-center">
                                    <?= htmlspecialchars(__('contacts.lifecycle.trigger_date'), ENT_QUOTES, 'UTF-8') ?>
                                </button>
                            </div>
                        </div>

                        <!-- Trigger Group Selection -->
                        <div class="space-y-1.5 p-4 rounded-xl bg-surface-container-low border border-outline-variant/60" x-show="autoForm.trigger_type === 'group'" x-cloak>
                            <label class="block text-xs font-mono font-semibold uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('contacts.groups.pick_one'), ENT_QUOTES, 'UTF-8') ?> *</label>
                            <select x-model="autoForm.trigger_group_id" :required="autoForm.trigger_type === 'group'"
                                    class="w-full px-4 py-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none transition-colors">
                                <option value="" disabled><?= htmlspecialchars(__('contacts.groups.pick_one'), ENT_QUOTES, 'UTF-8') ?></option>
                                <template x-for="g in groups" :key="g.id"><option :value="g.id" x-text="g.name"></option></template>
                            </select>
                            <p class="text-[11px] text-on-surface-variant pt-1"><?= htmlspecialchars(__('contacts.autoresponder.group_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>

                        <!-- Trigger Tag Input -->
                        <div class="space-y-1.5 p-4 rounded-xl bg-surface-container-low border border-outline-variant/60" x-show="autoForm.trigger_type === 'tag'">
                            <label class="block text-xs font-mono font-semibold uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('contacts.ui.trigger_tag'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" x-model="autoForm.trigger_tag" :required="autoForm.trigger_type === 'tag'"
                                   placeholder="<?= htmlspecialchars(__('contacts.lifecycle.e_g_vip_onboarding_lead'), ENT_QUOTES, 'UTF-8') ?>"
                                   class="w-full px-4 py-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none transition-colors">
                            <div class="flex flex-wrap items-center gap-1.5 pt-2" x-show="tagsList.length > 0">
                                <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.suggestions'), ENT_QUOTES, 'UTF-8') ?></span>
                                <template x-for="t in tagsList.slice(0, 5)" :key="t">
                                    <button type="button" @click="autoForm.trigger_tag = t"
                                            class="text-[11px] px-2 py-0.5 rounded-full bg-surface-container-high border border-outline-variant/60 hover:border-primary hover:text-primary transition-colors font-mono"
                                            x-text="t"></button>
                                </template>
                            </div>
                        </div>

                        <!-- Trigger Date & Anniversary Configuration -->
                        <div class="space-y-4 p-4 rounded-xl bg-surface-container-low border border-outline-variant/60" x-show="autoForm.trigger_type === 'date'" x-cloak>
                            <!-- Date Field Key -->
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-mono font-semibold uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.contact_date_attribute'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <span class="text-[11px] text-on-surface-variant">custom_fields key</span>
                                </div>
                                <input type="text" x-model="autoForm.trigger_date_field" :required="autoForm.trigger_type === 'date'"
                                       placeholder="<?= htmlspecialchars(__('contacts.lifecycle.e_g_birthday_anniversary_renewal_date'), ENT_QUOTES, 'UTF-8') ?>"
                                       class="w-full px-4 py-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-sm font-mono focus:border-primary focus:outline-none transition-colors">
                                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                    <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.quick_fill'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <button type="button" @click="autoForm.trigger_date_field = 'birthday'"
                                            class="text-[11px] px-2 py-0.5 rounded bg-surface-container-high border border-outline-variant/60 hover:border-primary hover:text-primary font-mono transition-colors">birthday</button>
                                    <button type="button" @click="autoForm.trigger_date_field = 'anniversary'"
                                            class="text-[11px] px-2 py-0.5 rounded bg-surface-container-high border border-outline-variant/60 hover:border-primary hover:text-primary font-mono transition-colors">anniversary</button>
                                    <button type="button" @click="autoForm.trigger_date_field = 'renewal_date'"
                                            class="text-[11px] px-2 py-0.5 rounded bg-surface-container-high border border-outline-variant/60 hover:border-primary hover:text-primary font-mono transition-colors">renewal_date</button>
                                </div>
                            </div>

                            <!-- Timing Offset & Send Time -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="space-y-1.5">
                                    <label class="block text-xs font-mono font-semibold uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('schedules.tip.cat_timing'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <select x-model="autoForm.trigger_offset_direction"
                                            class="w-full px-3 py-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                                        <option value="exact"><?= htmlspecialchars(__('contacts.lifecycle.on_the_exact_date'), ENT_QUOTES, 'UTF-8') ?></option>
                                        <option value="before"><?= htmlspecialchars(__('contacts.lifecycle.days_before_date'), ENT_QUOTES, 'UTF-8') ?></option>
                                        <option value="after"><?= htmlspecialchars(__('contacts.lifecycle.days_after_date'), ENT_QUOTES, 'UTF-8') ?></option>
                                    </select>
                                </div>
                                <div class="space-y-1.5" x-show="autoForm.trigger_offset_direction !== 'exact'">
                                    <label class="block text-xs font-mono font-semibold uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.number_of_days'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <div class="flex items-center gap-2">
                                        <input type="number" min="1" max="365" x-model.number="autoForm.trigger_offset_num"
                                               class="w-full px-3 py-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-xs font-mono focus:border-primary focus:outline-none">
                                        <span class="text-xs text-on-surface-variant whitespace-nowrap"><?= htmlspecialchars(__('contacts.lifecycle.days'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="space-y-1.5">
                                    <label class="block text-xs font-mono font-semibold uppercase tracking-wider text-on-surface-variant">Send Time (Local)</label>
                                    <input type="time" x-model="autoForm.trigger_send_time" required
                                           class="w-full px-3 py-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-xs font-mono focus:border-primary focus:outline-none">
                                </div>
                                <div class="space-y-1.5">
                                    <label class="block text-xs font-mono font-semibold uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('schedules.form.timezone'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <input type="text" x-model="autoForm.timezone" required
                                           placeholder="<?= htmlspecialchars(__('contacts.lifecycle.e_g_utc_asia_jakarta_america_new_york'), ENT_QUOTES, 'UTF-8') ?>"
                                           class="w-full px-3 py-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-xs font-mono focus:border-primary focus:outline-none">
                                </div>
                            </div>

                            <!-- Annual Repeat Checkbox -->
                            <div class="pt-1">
                                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                    <input type="checkbox" x-model="autoForm.annual_repeat"
                                           class="rounded border-outline-variant text-primary focus:ring-primary h-4 w-4">
                                    <span class="text-xs font-medium text-on-surface">Repeat annually (e.g. Birthday, Yearly Renewal)</span>
                                </label>
                                <p class="text-[11px] text-on-surface-variant ml-6 mt-0.5"><?= htmlspecialchars(__('contacts.lifecycle.evaluated_every_year_matching_month_and_da'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>

                        <!-- Multi-Step Sequence Timeline -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <label class="block text-xs font-mono font-semibold uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.journey_steps'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <span class="text-xs font-mono px-2 py-0.5 rounded-full bg-surface-container-high border border-outline-variant/60 text-primary font-bold"
                                          x-text="(autoForm.steps.length === 1 ? <?= htmlspecialchars(json_encode(__('contacts.lifecycle.count_step'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.lifecycle.count_steps'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>).replace(':count', autoForm.steps.length)"></span>
                                </div>
                                <button type="button" @click="addAutoStep()"
                                        class="inline-flex items-center gap-1.5 text-xs text-primary hover:text-primary/80 font-bold transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                    <span><?= htmlspecialchars(__('contacts.lifecycle.add_step'), ENT_QUOTES, 'UTF-8') ?></span>
                                </button>
                            </div>

                            <!-- Steps Container with Timeline Connector -->
                            <div class="relative ps-6 border-s-2 border-dashed border-outline-variant/80 space-y-4 ms-3 my-2">
                                <template x-for="(s, index) in autoForm.steps" :key="index">
                                    <div class="relative bg-surface-container-low rounded-xl border border-outline-variant/70 p-4 space-y-3.5 shadow-sm transition-all hover:border-primary/50">
                                        <!-- Step Marker Icon on the Timeline -->
                                        <div class="absolute -start-[33px] top-4 w-4 h-4 rounded-full bg-primary border-4 border-surface-container shadow flex items-center justify-center"></div>

                                        <!-- Step Card Header -->
                                        <div class="flex items-center justify-between border-b border-outline-variant/40 pb-2.5">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs font-mono font-bold px-2 py-0.5 rounded bg-primary/10 text-primary border border-primary/20"
                                                      x-text="<?= htmlspecialchars(json_encode(__('contacts.lifecycle.step_n'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':step', index + 1)"></span>
                                                <span class="text-xs text-on-surface-variant"
                                                      x-text="index === 0 ? (autoForm.trigger_type === 'date' ? <?= htmlspecialchars(json_encode(__('contacts.lifecycle.date_event_trigger'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : (s.delay_mode === 'instant' ? <?= htmlspecialchars(json_encode(__('contacts.lifecycle.immediate_delivery'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.lifecycle.delayed_delivery'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>)) : (<?= htmlspecialchars(json_encode(__('contacts.lifecycle.follow_up_email'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>)"></span>
                                            </div>

                                            <div class="flex items-center gap-1">
                                                <button type="button" @click="moveAutoStepUp(index)" :disabled="index === 0"
                                                        class="p-1 rounded text-on-surface-variant hover:text-on-surface disabled:opacity-20 transition-colors"
                                                        title="<?= htmlspecialchars(__('contacts.lifecycle.move_step_up'), ENT_QUOTES, 'UTF-8') ?>">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                                                </button>
                                                <button type="button" @click="moveAutoStepDown(index)" :disabled="index === autoForm.steps.length - 1"
                                                        class="p-1 rounded text-on-surface-variant hover:text-on-surface disabled:opacity-20 transition-colors"
                                                        title="<?= htmlspecialchars(__('contacts.lifecycle.move_step_down'), ENT_QUOTES, 'UTF-8') ?>">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                                </button>
                                                <button type="button" @click="removeAutoStep(index)" :disabled="autoForm.steps.length <= 1"
                                                        class="p-1 rounded text-on-surface-variant hover:text-error disabled:opacity-20 transition-colors ml-1"
                                                        title="<?= htmlspecialchars(__('contacts.lifecycle.remove_step'), ENT_QUOTES, 'UTF-8') ?>">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Delay Settings -->
                                        <div>
                                            <!-- Step 1 (Tag or Group trigger) -->
                                            <div x-show="index === 0 && autoForm.trigger_type !== 'date'" class="space-y-2">
                                                <div class="flex items-center gap-4 text-xs">
                                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                        <input type="radio" :name="'delay_mode_' + index" value="instant" x-model="s.delay_mode"
                                                               class="text-primary focus:ring-primary h-3.5 w-3.5">
                                                        <span class="text-on-surface"><?= htmlspecialchars(__('contacts.lifecycle.deliver_immediately_upon_trigger'), ENT_QUOTES, 'UTF-8') ?></span>
                                                    </label>
                                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                        <input type="radio" :name="'delay_mode_' + index" value="delay" x-model="s.delay_mode"
                                                               class="text-primary focus:ring-primary h-3.5 w-3.5">
                                                        <span class="text-on-surface"><?= htmlspecialchars(__('contacts.lifecycle.wait_before_sending'), ENT_QUOTES, 'UTF-8') ?></span>
                                                    </label>
                                                </div>

                                                <div x-show="s.delay_mode === 'delay'" class="flex items-center gap-2 pt-1" x-cloak>
                                                    <span class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.wait'), ENT_QUOTES, 'UTF-8') ?></span>
                                                    <input type="number" min="1" max="999" x-model.number="s.delay_value"
                                                           class="w-20 px-2.5 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-xs font-mono focus:border-primary focus:outline-none">
                                                    <select x-model="s.delay_unit"
                                                            class="px-2.5 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                                                        <option value="minutes"><?= htmlspecialchars(__('contacts.lifecycle.minutes'), ENT_QUOTES, 'UTF-8') ?></option>
                                                        <option value="hours"><?= htmlspecialchars(__('contacts.lifecycle.hours'), ENT_QUOTES, 'UTF-8') ?></option>
                                                        <option value="days"><?= htmlspecialchars(__('contacts.lifecycle.days_2'), ENT_QUOTES, 'UTF-8') ?></option>
                                                    </select>
                                                    <span class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.after_subscriber_triggers_tag_group'), ENT_QUOTES, 'UTF-8') ?></span>
                                                </div>
                                            </div>

                                            <!-- Step 1 (Date trigger) -->
                                            <div x-show="index === 0 && autoForm.trigger_type === 'date'" class="text-xs text-on-surface-variant">
                                                <span><?= htmlspecialchars(__('contacts.lifecycle.dispatched_on_scheduled_date_time_accordin'), ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>

                                            <!-- Step > 1 (Follow-up delays) -->
                                            <div x-show="index > 0" class="flex items-center flex-wrap gap-2 text-xs">
                                                <span class="text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.wait'), ENT_QUOTES, 'UTF-8') ?></span>
                                                <input type="number" min="1" max="999" x-model.number="s.delay_value"
                                                       class="w-20 px-2.5 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-xs font-mono focus:border-primary focus:outline-none">
                                                <select x-model="s.delay_unit"
                                                        class="px-2.5 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                                                    <option value="minutes"><?= htmlspecialchars(__('contacts.lifecycle.minutes'), ENT_QUOTES, 'UTF-8') ?></option>
                                                    <option value="hours"><?= htmlspecialchars(__('contacts.lifecycle.hours'), ENT_QUOTES, 'UTF-8') ?></option>
                                                    <option value="days"><?= htmlspecialchars(__('contacts.lifecycle.days_2'), ENT_QUOTES, 'UTF-8') ?></option>
                                                </select>
                                                <span class="text-on-surface-variant" x-text="<?= htmlspecialchars(json_encode(__('contacts.lifecycle.after_step_delivered'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':step', index)"></span>
                                            </div>
                                        </div>

                                        <!-- Template & SMTP Inputs -->
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                            <div class="space-y-1">
                                                <label class="block text-[11px] font-mono font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.email_template'), ENT_QUOTES, 'UTF-8') ?></label>
                                                <select x-model="s.template_id" required
                                                        class="w-full px-3 py-2 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none transition-colors">
                                                    <option value="" disabled><?= htmlspecialchars(__('contacts.lifecycle.select_template'), ENT_QUOTES, 'UTF-8') ?></option>
                                                    <template x-for="t in autoOptions.templates" :key="t.id">
                                                        <option :value="t.id" x-text="t.name + ' (' + t.subject + ')'"></option>
                                                    </template>
                                                </select>
                                            </div>
                                            <div class="space-y-1">
                                                <label class="block text-[11px] font-mono font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.smtp_profile'), ENT_QUOTES, 'UTF-8') ?></label>
                                                <select x-model="s.smtp_profile_id" required
                                                        class="w-full px-3 py-2 rounded-lg bg-surface-container-lowest border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none transition-colors">
                                                    <option value="" disabled><?= htmlspecialchars(__('contacts.lifecycle.select_server'), ENT_QUOTES, 'UTF-8') ?></option>
                                                    <template x-for="sm in autoOptions.smtp_profiles" :key="sm.id">
                                                        <option :value="sm.id" x-text="sm.name + ' (' + sm.host + ')'"></option>
                                                    </template>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Add Step Dotted Button -->
                                <button type="button" @click="addAutoStep()"
                                        class="w-full py-3 px-4 rounded-xl border border-dashed border-primary/50 hover:border-primary hover:bg-primary/5 text-primary text-xs font-bold flex items-center justify-center gap-2 transition-all">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                    <span><?= htmlspecialchars(__('contacts.lifecycle.add_another_follow_up_step_to_sequence'), ENT_QUOTES, 'UTF-8') ?></span>
                                </button>
                            </div>
                        </div>

                        <!-- Enable Immediately Toggle -->
                        <div class="flex items-center justify-between p-4 bg-surface-container-low rounded-xl border border-outline-variant/60">
                            <div>
                                <p class="font-medium text-sm text-on-surface"><?= htmlspecialchars(__('contacts.lifecycle.enable_sequence'), ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.the_sequence_will_process_newly_enrolled_s'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <button type="button" @click="autoForm.enabled = !autoForm.enabled"
                                    style="width: 44px; height: 24px;"
                                    :class="autoForm.enabled ? 'bg-primary' : 'bg-surface-container-highest border border-outline-variant'"
                                    class="relative inline-flex shrink-0 cursor-pointer rounded-full transition-colors duration-200 ease-in-out focus:outline-none items-center p-0.5">
                                <span style="width: 20px; height: 20px;"
                                      :class="autoForm.enabled ? 'translate-x-5 rtl:-translate-x-5 bg-white' : 'translate-x-0 bg-on-surface-variant/60'"
                                      class="pointer-events-none inline-block transform rounded-full shadow-sm transition duration-200 ease-in-out"></span>
                            </button>
                        </div>
                    </div>

                    <!-- Footer Buttons -->
                    <div class="pt-6 border-t border-outline-variant/60 flex gap-3">
                        <button type="button" @click="autoresponderDrawerOpen = false"
                                class="flex-1 py-3 px-4 rounded-lg font-bold border border-outline-variant text-on-surface hover:bg-surface-container-highest transition-colors text-sm">
                            <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                        <button type="submit" :disabled="autoSaving"
                                class="flex-1 py-3 px-4 rounded-lg font-bold bg-primary hover:brightness-110 text-white text-sm shadow-lg shadow-primary/20 transition-all active:scale-95">
                            <span x-text="autoSaving ? <?= htmlspecialchars(json_encode(__('contacts.lifecycle.saving'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : (autoEditingId ? <?= htmlspecialchars(json_encode(__('contacts.lifecycle.update_sequence'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.lifecycle.save_sequence'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>)"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 12B. MODAL: FUNNEL & ENROLLED SUBSCRIBERS              -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div x-show="autoEnrollmentsModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm">
        <div @click.away="autoEnrollmentsModalOpen = false"
             class="w-full max-w-4xl max-h-[90vh] p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 animate-in fade-in zoom-in-95 duration-200 overflow-hidden">
            <!-- Modal Header -->
            <div class="flex items-start justify-between border-b border-outline-variant/60 pb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-xl font-bold text-on-surface" x-text="autoEnrollmentsData.rule ? (autoEnrollmentsData.rule.name || <?= htmlspecialchars(json_encode(__('contacts.lifecycle.sequence_n'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':id', autoEnrollmentsData.rule.id)) : <?= htmlspecialchars(json_encode(__('contacts.lifecycle.sequence_funnel'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></h3>
                        <span class="text-xs font-mono uppercase px-2 py-0.5 rounded-full bg-primary/10 text-primary border border-primary/20"
                              x-text="autoEnrollmentsData.rule ? (autoEnrollmentsData.rule.trigger_type || 'tag') : ''"></span>
                    </div>
                    <p class="text-xs text-on-surface-variant mt-1">
                        <?= htmlspecialchars(__('contacts.lifecycle.funnel_desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>
                <button type="button" @click="autoEnrollmentsModalOpen = false" class="text-on-surface-variant hover:text-on-surface p-1.5 rounded-lg hover:bg-surface-container-highest transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Funnel Progression Visualizer -->
            <div x-show="autoEnrollmentsData.funnel.length > 0" class="space-y-2">
                <div class="flex items-center justify-between text-xs font-mono uppercase text-on-surface-variant font-medium">
                    <span><?= htmlspecialchars(__('contacts.lifecycle.funnel_progression_step_drop_off'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span x-text="<?= htmlspecialchars(json_encode(__('contacts.lifecycle.total_enrolled'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', (autoEnrollmentsData.stats.total || 0))"></span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 md:grid-cols-4 gap-3">
                    <template x-for="f in autoEnrollmentsData.funnel" :key="f.step_order">
                        <div class="p-3.5 rounded-xl bg-surface-container-low border border-outline-variant/60 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-mono font-bold text-primary" x-text="<?= htmlspecialchars(json_encode(__('contacts.lifecycle.step_n'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':step', f.step_order)"></span>
                                <span class="text-[11px] font-mono font-bold text-on-surface" x-text="f.conversion_pct + '%'"></span>
                            </div>
                            <div class="text-xs font-medium text-on-surface truncate" :title="f.template_name" x-text="f.template_name"></div>
                            <div class="w-full bg-surface-container-highest rounded-full h-2 overflow-hidden">
                                <div class="bg-primary h-2 rounded-full transition-all duration-500" :style="'width: ' + f.conversion_pct + '%'"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] font-mono text-on-surface-variant">
                                <span><?= htmlspecialchars(__('contacts.lifecycle.delivered'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="font-bold text-on-surface" x-text="(f.sent_count || 0).toLocaleString()"></span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Filter Tabs & Stats Ribbon -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                <div class="flex p-0.5 rounded-lg bg-surface-container-low border border-outline-variant text-xs font-semibold">
                    <button type="button" @click="autoEnrollmentsFilter = 'all'; fetchEnrollments()"
                            :class="autoEnrollmentsFilter === 'all' ? 'bg-primary text-white shadow' : 'text-on-surface-variant hover:text-on-surface'"
                            class="px-3 py-1.5 rounded-md transition-colors">
                        All (<span x-text="autoEnrollmentsData.stats.total || 0"></span>)
                    </button>
                    <button type="button" @click="autoEnrollmentsFilter = 'active'; fetchEnrollments()"
                            :class="autoEnrollmentsFilter === 'active' ? 'bg-primary text-white shadow' : 'text-on-surface-variant hover:text-on-surface'"
                            class="px-3 py-1.5 rounded-md transition-colors">
                        Active (<span x-text="autoEnrollmentsData.stats.active || 0"></span>)
                    </button>
                    <button type="button" @click="autoEnrollmentsFilter = 'completed'; fetchEnrollments()"
                            :class="autoEnrollmentsFilter === 'completed' ? 'bg-primary text-white shadow' : 'text-on-surface-variant hover:text-on-surface'"
                            class="px-3 py-1.5 rounded-md transition-colors">
                        Completed (<span x-text="autoEnrollmentsData.stats.completed || 0"></span>)
                    </button>
                    <button type="button" @click="autoEnrollmentsFilter = 'paused'; fetchEnrollments()"
                            :class="autoEnrollmentsFilter === 'paused' ? 'bg-primary text-white shadow' : 'text-on-surface-variant hover:text-on-surface'"
                            class="px-3 py-1.5 rounded-md transition-colors">
                        Paused (<span x-text="autoEnrollmentsData.stats.paused || 0"></span>)
                    </button>
                    <button type="button" @click="autoEnrollmentsFilter = 'canceled'; fetchEnrollments()"
                            :class="autoEnrollmentsFilter === 'canceled' ? 'bg-primary text-white shadow' : 'text-on-surface-variant hover:text-on-surface'"
                            class="px-3 py-1.5 rounded-md transition-colors">
                        Canceled (<span x-text="autoEnrollmentsData.stats.canceled || 0"></span>)
                    </button>
                </div>

                <button type="button" @click="fetchEnrollments()"
                        class="inline-flex items-center gap-1.5 text-xs text-on-surface-variant hover:text-primary transition-colors">
                    <svg class="w-3.5 h-3.5" :class="autoEnrollmentsLoading ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span><?= htmlspecialchars(__('campaign_report.telemetry.refresh_btn'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            </div>

            <!-- Subscribers Table -->
            <div class="flex-1 overflow-y-auto border border-outline-variant/60 rounded-xl bg-surface-container-low">
                <!-- Loading State -->
                <div x-show="autoEnrollmentsLoading" class="p-8 text-center text-on-surface-variant flex flex-col items-center gap-2">
                    <svg class="w-6 h-6 animate-spin text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span class="text-xs"><?= htmlspecialchars(__('contacts.lifecycle.loading_subscribers'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <!-- Error State -->
                <div x-show="!autoEnrollmentsLoading && autoEnrollmentsError" class="p-8 text-center" x-cloak>
                    <div class="p-4 rounded-xl bg-error/10 border border-error/30 text-error inline-flex flex-col items-center gap-2 max-w-md">
                        <p class="text-sm font-medium" x-text="autoEnrollmentsError"></p>
                        <button type="button" @click="fetchEnrollments()" class="text-xs underline hover:text-white"><?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                </div>

                <!-- Empty State -->
                <div x-show="!autoEnrollmentsLoading && !autoEnrollmentsError && autoEnrollmentsData.enrollments.length === 0" class="p-8 text-center text-on-surface-variant" x-cloak>
                    <p class="text-sm font-medium text-on-surface"><?= htmlspecialchars(__('contacts.lifecycle.no_subscribers_in_this_view'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="text-xs mt-1 text-on-surface-variant"><?= htmlspecialchars(__('contacts.lifecycle.contacts_trigger_enrollment_when_assigned'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <!-- Table Content -->
                <table x-show="!autoEnrollmentsLoading && !autoEnrollmentsError && autoEnrollmentsData.enrollments.length > 0" class="w-full text-left text-xs border-collapse" x-cloak>
                    <thead class="bg-surface-container-high border-b border-outline-variant/60 text-on-surface-variant uppercase font-mono sticky top-0">
                        <tr>
                            <th class="px-4 py-3"><?= htmlspecialchars(__('contacts.lifecycle.subscriber'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-4 py-3"><?= htmlspecialchars(__('contacts.lifecycle.current_step'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-4 py-3"><?= htmlspecialchars(__('contacts.lifecycle.next_due'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-4 py-3"><?= htmlspecialchars(__('campaign_report.table.status'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-4 py-3 text-right"><?= htmlspecialchars(__('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/40">
                        <template x-for="e in autoEnrollmentsData.enrollments" :key="e.id">
                            <tr class="hover:bg-surface-container-high/40 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-on-surface" x-text="e.contact_email"></div>
                                    <div class="text-[11px] text-on-surface-variant" x-text="e.contact_name || <?= htmlspecialchars(json_encode(__('contacts.lifecycle.no_name'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></div>
                                </td>
                                <td class="px-4 py-3 font-mono font-semibold text-on-surface">
                                    <span class="px-2 py-0.5 rounded bg-surface-container-highest border border-outline-variant/50"
                                          x-text="<?= htmlspecialchars(json_encode(__('contacts.lifecycle.step_of'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':current', e.current_step_order).replace(':total', (autoEnrollmentsData.funnel.length || 1))"></span>
                                </td>
                                <td class="px-4 py-3 font-mono text-on-surface-variant text-[11px]" x-text="e.next_due_at || <?= htmlspecialchars(json_encode(__('contacts.lifecycle.none_finished'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full font-mono uppercase text-[10px] font-bold"
                                          :class="{
                                              'bg-primary/10 text-primary border border-primary/20': e.status === 'active',
                                              'bg-secondary/10 text-secondary border border-secondary/20': e.status === 'completed',
                                              'bg-amber-500/10 text-amber-500 border border-amber-500/20': e.status === 'paused',
                                              'bg-error/10 text-error border border-error/20': e.status === 'canceled'
                                          }"
                                          x-text="e.status"></span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Pause button -->
                                        <button type="button" x-show="e.status === 'active'" @click="updateEnrollmentStatus(e.id, 'paused')"
                                                class="px-2 py-1 rounded bg-amber-500/10 hover:bg-surface-container-highest text-amber-500 text-[11px] font-semibold transition-colors"
                                                title="<?= htmlspecialchars(__('contacts.lifecycle.pause_sequence_for_this_contact'), ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(__('contacts.lifecycle.pause'), ENT_QUOTES, 'UTF-8') ?>
                                        </button>
                                        <!-- Resume button -->
                                        <button type="button" x-show="e.status === 'paused'" @click="updateEnrollmentStatus(e.id, 'active')"
                                                class="px-2 py-1 rounded bg-primary/10 hover:bg-primary/20 text-primary text-[11px] font-semibold transition-colors"
                                                title="<?= htmlspecialchars(__('contacts.lifecycle.resume_sequence'), ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(__('contacts.lifecycle.resume'), ENT_QUOTES, 'UTF-8') ?>
                                        </button>
                                        <!-- Cancel button -->
                                        <button type="button" x-show="e.status === 'active' || e.status === 'paused'" @click="updateEnrollmentStatus(e.id, 'canceled')"
                                                class="px-2 py-1 rounded bg-error/10 hover:bg-error/20 text-error text-[11px] font-semibold transition-colors"
                                                title="<?= htmlspecialchars(__('contacts.lifecycle.cancel_sequence_for_this_contact'), ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Modal Footer -->
            <div class="flex justify-end pt-2 border-t border-outline-variant/60">
                <button type="button" @click="autoEnrollmentsModalOpen = false"
                        class="px-5 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-bold transition-colors">
                    <?= htmlspecialchars(__('contacts.lifecycle.close'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 13. MODAL: AUTORESPONDER DELETE CONFIRMATION           -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div x-show="autoDeleteModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="autoDeleteModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 animate-in fade-in zoom-in-95 duration-200">
            <div class="flex items-center gap-3">
                <div class="p-3 rounded-full bg-error/10 text-error">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('contacts.ui.delete_autoresponder_rule'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('contacts.ui.permanent_removal'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <p class="text-sm text-on-surface leading-relaxed">
                Are you sure you want to delete the autoresponder rule for tag <strong class="text-primary font-mono" x-text="autoTargetRule ? (autoTargetRule.trigger_group_id ? autoTargetRule.trigger_group_name : autoTargetRule.trigger_tag) : ''"></strong>? Future contacts with this tag will no longer trigger this automated email.
            </p>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="autoDeleteModalOpen = false"
                        class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                    <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="doDeleteAutoresponder()" :disabled="autoDeleting"
                        class="px-5 py-2 rounded-lg bg-error hover:brightness-110 text-white text-sm font-bold shadow-md">
                    <span x-text="autoDeleting ? <?= htmlspecialchars(json_encode(__('media.deleting'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.rules.delete.confirm'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function contactsHub() {
    return {
        ...msGroupsMixin(),
        <?php if (\App\Lib\Edition::can('housekeeping')): ?>
        ...msHousekeepingMixin(),
        <?php else: ?>
        housekeepingModalOpen: false,
        openHousekeepingModal() { this.housekeepingModalOpen = true; },
        <?php endif; ?>
        <?php if (\App\Lib\Edition::can('automation_rules')): ?>
        ...msAutomationRulesMixin(),
        <?php endif; ?>
        activeTab: 'contacts',
        loading: true,
        error: null,
        contacts: [],
        total: 0,
        page: 1,
        limit: 15,
        counts: {
            active: 0,
            pending: 0,
            unsubscribed: 0,
            suppressed: 0,
            total: 0,
        },
        tagsList: [],
        filter: {
            search: '',
            status: 'all',
            tag: '',
            group: '',
        },
        selectedContact: null,
        contactAudit: {},
        modalOpen: false,
        saving: false,
        editingId: null,
        form: {
            email: '',
            name: '',
            tagsInput: '',
            groupIds: [],
            customFieldsInput: '',
        },
        importGroupIds: [],
        importModalOpen: false,
        importAttest: false,
        attestRequired: <?= json_encode(\App\Services\SesCompliancePolicy::isEnforced(), JSON_THROW_ON_ERROR) ?>,
        importing: false,
        importMap: {
            email: 'email',
            name: 'name',
            tags: 'tags',
        },
        deleteModalOpen: false,
        deleting: false,
        unsuppressModalOpen: false,
        unsuppressReason: '',
        unsuppressError: '',
        unsuppressing: false,
        targetContact: null,
        gdprDeleteModalOpen: false,
        gdprDeleteConfirmed: false,
        gdprDeleting: false,

        // Tab 2: Signup Pages State
        signupPages: [],
        signupStats: {
            total_views: 0,
            avg_conversion: 0,
            active_pages: 0,
            total_pages: 0,
            submissions_30d: 0,
        },
        signupLoading: false,
        signupError: null,
        signupDrawerOpen: false,
        signupEditingId: null,
        signupForm: {
            slug: '',
            title: '',
            description: '',
            show_name: true,
            double_opt_in: true,
            consent_text: 'By subscribing, you agree to receive our marketing emails and acknowledge our privacy policy.',
            tags: ['Growth'],
            groupIds: [],
            status: 'active',
            tagInput: '',
        },
        signupSaving: false,
        shareModalOpen: false,
        sharePage: null,
        signupDeleteModalOpen: false,
        signupTargetPage: null,
        signupDeleting: false,

        // Tab 3: Autoresponders & Lifecycle Sequences State
        autoRules: [],
        autoTotal: 0,
        autoPage: 1,
        autoLimit: 10,
        autoLoading: false,
        autoError: null,
        autoOptions: {
            templates: [],
            smtp_profiles: [],
        },
        autoStats: {
            active_sequences: 0,
            active_enrollments: 0,
            completed_enrollments: 0,
            total_sent: 0,
        },
        autoresponderDrawerOpen: false,
        autoEditingId: null,
        autoMissingRefsWarning: false,
        autoForm: {
            name: '',
            trigger_type: 'tag',
            trigger_group_id: '',
            trigger_tag: '',
            trigger_date_field: 'birthday',
            trigger_offset_direction: 'exact',
            trigger_offset_num: 0,
            trigger_send_time: '09:00',
            timezone: 'UTC',
            annual_repeat: true,
            enabled: true,
            steps: [
                {
                    id: null,
                    step_order: 1,
                    delay_mode: 'instant',
                    delay_value: 0,
                    delay_unit: 'minutes',
                    template_id: '',
                    smtp_profile_id: '',
                }
            ],
        },
        autoSaving: false,
        autoDeleteModalOpen: false,
        autoTargetRule: null,
        autoDeleting: false,

        // Enrollments & Funnel Modal State
        autoEnrollmentsModalOpen: false,
        autoEnrollmentsLoading: false,
        autoEnrollmentsError: '',
        autoEnrollmentsPage: 1,
        autoEnrollmentsLimit: 20,
        autoEnrollmentsFilter: 'all',
        autoEnrollmentsData: {
            rule: null,
            enrollments: [],
            total: 0,
            stats: { total: 0, active: 0, paused: 0, completed: 0, canceled: 0 },
            funnel: [],
        },

        async init() {
            await Promise.all([
                this.fetchContacts(),
                this.fetchCounts(),
                this.fetchTags(),
                this.fetchGroups(),
                this.fetchSignupPages(),
                <?php if (\App\Lib\Edition::can('drip_autoresponders')): ?>
                this.fetchAutoresponders(),
                <?php endif; ?>
                <?php if (\App\Lib\Edition::can('automation_rules')): ?>
                this.loadAutomationRules(),
                <?php endif; ?>
            ]);
            if (this.contacts.length > 0 && !this.selectedContact) {
                await this.selectContact(this.contacts[0]);
            }
        },
        get totalPages() {
            return Math.max(1, Math.ceil(this.total / this.limit));
        },
        applyFilters() {
            this.page = 1;
            this.fetchContacts();
        },
        resetFilters() {
            this.filter.search = '';
            this.filter.status = 'all';
            this.filter.tag = '';
            this.filter.group = '';
            this.applyFilters();
        },
        changePage(newPage) {
            if (newPage >= 1 && newPage <= this.totalPages) {
                this.page = newPage;
                this.fetchContacts();
            }
        },
        async fetchCounts() {
            try {
                const [act, pend, uns, sup] = await Promise.all([
                    MarbleSend.apiFetch('/api/contacts?status=active&limit=1'),
                    MarbleSend.apiFetch('/api/contacts?status=pending&limit=1'),
                    MarbleSend.apiFetch('/api/contacts?status=unsubscribed&limit=1'),
                    MarbleSend.apiFetch('/api/contacts?status=suppressed&limit=1'),
                ]);
                const actData = act && act.data !== undefined ? act.data : act;
                const pendData = pend && pend.data !== undefined ? pend.data : pend;
                const unsData = uns && uns.data !== undefined ? uns.data : uns;
                const supData = sup && sup.data !== undefined ? sup.data : sup;
                this.counts.active = act.total !== undefined ? act.total : (actData.total || 0);
                this.counts.pending = pend.total !== undefined ? pend.total : (pendData.total || 0);
                this.counts.unsubscribed = uns.total !== undefined ? uns.total : (unsData.total || 0);
                this.counts.suppressed = sup.total !== undefined ? sup.total : (supData.total || 0);
                this.counts.total = this.counts.active + this.counts.pending + this.counts.unsubscribed + this.counts.suppressed;
            } catch (e) {}
        },
        async fetchTags() {
            try {
                const res = await MarbleSend.apiFetch('/api/contacts/tags');
                const data = res && res.data !== undefined ? res.data : res;
                this.tagsList = Array.isArray(data.tags) ? data.tags : (Array.isArray(data) ? data : []);
            } catch (e) {}
        },
        async fetchContacts() {
            this.loading = true;
            this.error = null;
            try {
                let url = '/api/contacts?page=' + this.page + '&limit=' + this.limit;
                if (this.filter.search) url += '&search=' + encodeURIComponent(this.filter.search);
                if (this.filter.status && this.filter.status !== 'all') url += '&status=' + encodeURIComponent(this.filter.status);
                if (this.filter.tag) url += '&tag=' + encodeURIComponent(this.filter.tag);
                if (this.filter.group) url += '&group_id=' + encodeURIComponent(this.filter.group);

                const res = await MarbleSend.apiFetch(url);
                this.contacts = Array.isArray(res.data) ? res.data : (Array.isArray(res) ? res : []);
                this.total = typeof res.total === 'number' ? res.total : (this.contacts.length);

                if (this.selectedContact) {
                    const match = this.contacts.find(c => c.id === this.selectedContact.id);
                    if (match) {
                        this.selectedContact = match;
                    }
                }
            } catch (err) {
                this.error = err.message || <?= json_encode(__('campaigns.errors.load_contacts_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.loading = false;
            }
        },
        async selectContact(contact) {
            this.selectedContact = contact;
            try {
                const res = await MarbleSend.apiFetch('/api/contacts/' + contact.id);
                const data = res && res.data !== undefined ? res.data : res;
                this.contactAudit = data.audit || {};
            } catch (e) {
                this.contactAudit = {
                    source: contact.external_ref || 'Website Form',
                    opt_in_time: contact.created_at,
                    confirmed_time: contact.updated_at || contact.created_at,
                    ip_address: (contact.custom_fields && contact.custom_fields.ip) ? contact.custom_fields.ip : '127.0.0.1',
                    sent_count: 0
                };
            }
        },
        downloadGdprExport(contact) {
            if (!contact) return;
            window.location.href = MarbleSend.url('/api/contacts/' + contact.id + '/export');
        },
        openAddModal() {
            this.editingId = null;
            this.form = { email: '', name: '', tagsInput: '', groupIds: this.defaultGroupIds(), customFieldsInput: '' };
            this.modalOpen = true;
            if (this.groupsError) this.fetchGroups();
        },
        openEditModal(contact) {
            this.editingId = contact.id;
            let cfInput = '';
            if (contact.custom_fields && typeof contact.custom_fields === 'object' && Object.keys(contact.custom_fields).length > 0) {
                cfInput = JSON.stringify(contact.custom_fields);
            }
            this.form = {
                email: contact.email,
                name: contact.name || '',
                tagsInput: (contact.tags || []).join(', '),
                groupIds: (contact.groups || []).map(g => g.id),
                customFieldsInput: cfInput,
            };
            this.modalOpen = true;
            if (this.groupsError) this.fetchGroups();
        },
        addQuickCustomField(key, defaultVal) {
            let current = {};
            try {
                if (this.form.customFieldsInput && this.form.customFieldsInput.trim()) {
                    current = JSON.parse(this.form.customFieldsInput.trim());
                }
            } catch (e) {
                current = {};
            }
            current[key] = defaultVal;
            this.form.customFieldsInput = JSON.stringify(current);
        },
        async saveContact() {
            if (!this.form.groupIds || this.form.groupIds.length === 0) {
                MarbleSend.toast(<?= json_encode(__('contacts.groups.required'), JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }

            let customFields = {};
            if (this.form.customFieldsInput && this.form.customFieldsInput.trim()) {
                try {
                    customFields = JSON.parse(this.form.customFieldsInput.trim());
                } catch (e) {
                    MarbleSend.toast(<?= json_encode(__('contacts.toast.custom_fields_json'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                    return;
                }
            }

            this.saving = true;
            try {
                const tags = this.form.tagsInput
                    ? this.form.tagsInput.split(',').map(t => t.trim()).filter(Boolean)
                    : [];

                if (this.editingId) {
                    await MarbleSend.apiFetch('/api/contacts/' + this.editingId, {
                        method: 'PUT',
                        body: JSON.stringify({ name: this.form.name, tags, group_ids: this.form.groupIds, custom_fields: customFields }),
                    });
                    MarbleSend.toast(<?= json_encode(__('contacts.msg.contact_updated'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                } else {
                    await MarbleSend.apiFetch('/api/contacts', {
                        method: 'POST',
                        body: JSON.stringify({ email: this.form.email, name: this.form.name, tags, group_ids: this.form.groupIds, custom_fields: customFields }),
                    });
                    MarbleSend.toast(<?= json_encode(__('contacts.msg.contact_created'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                }
                this.modalOpen = false;
                await Promise.all([this.fetchContacts(), this.fetchCounts(), this.fetchTags(), this.fetchGroups()]);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts.msg.failed_to_save_contact'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.saving = false;
            }
        },
        openImportModal() {
            this.importModalOpen = true;
        },
        async submitImport() {
            const fileInput = document.getElementById('csv-file-input');
            if (!fileInput || !fileInput.files[0]) {
                MarbleSend.toast(<?= json_encode(__('contacts.import.no_file'), JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }

            this.importing = true;
            try {
                const formData = new FormData();
                formData.append('file', fileInput.files[0]);
                formData.append('map_email', this.importMap.email);
                formData.append('map_name', this.importMap.name);
                formData.append('map_tags', this.importMap.tags);
                formData.append('attest', this.importAttest ? '1' : '0');
                if (this.importGroupIds.length > 0) formData.append('group_ids', this.importGroupIds.join(','));

                const res = await MarbleSend.apiFetch('/api/contacts/import', {
                    method: 'POST',
                    body: formData,
                });

                const data = res && res.data !== undefined ? res.data : res;
                const msg = <?= json_encode(__('contacts.msg.import_result'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':inserted', data.inserted || 0).replace(':updated', data.updated || 0).replace(':skipped', data.skipped || 0);
                MarbleSend.toast(msg);
                this.importModalOpen = false;
                this.importGroupIds = [];
                await Promise.all([this.fetchContacts(), this.fetchCounts(), this.fetchTags(), this.fetchGroups()]);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts.msg.failed_to_import_csv'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.importing = false;
            }
        },
        confirmDelete(contact) {
            this.targetContact = contact;
            this.deleteModalOpen = true;
        },
        async doDelete() {
            if (!this.targetContact) return;
            this.deleting = true;
            try {
                await MarbleSend.apiFetch('/api/contacts/' + this.targetContact.id, {
                    method: 'DELETE',
                });
                MarbleSend.toast(<?= json_encode(__('contacts.rules.trigger.unsubscribed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                this.deleteModalOpen = false;
                if (this.selectedContact && this.selectedContact.id === this.targetContact.id) {
                    this.selectedContact.status = 'unsubscribed';
                }
                this.targetContact = null;
                await Promise.all([this.fetchContacts(), this.fetchCounts()]);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts.msg.failed_to_unsubscribe_contact'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.deleting = false;
            }
        },
        openUnsuppress(contact) {
            if (!contact) return;
            this.targetContact = contact;
            this.unsuppressReason = '';
            this.unsuppressError = '';
            this.unsuppressModalOpen = true;
        },
        async unsuppressContact() {
            const contact = this.targetContact;
            if (!contact || this.unsuppressing) return;
            const reason = this.unsuppressReason.trim();
            if (reason.length < 3) {
                this.unsuppressError = <?= json_encode(__('contacts.suppressed.unsuppress_reason_required'), JSON_THROW_ON_ERROR) ?>;
                return;
            }
            this.unsuppressError = '';
            this.unsuppressing = true;
            try {
                await MarbleSend.apiFetch('/api/contacts/' + contact.id + '/unsuppress', { method: 'POST', body: JSON.stringify({ reason }) });
                MarbleSend.toast(<?= json_encode(__('contacts.suppressed.unsuppress_success'), JSON_THROW_ON_ERROR) ?>);
                this.unsuppressModalOpen = false;
                if (this.selectedContact && this.selectedContact.id === contact.id) {
                    this.selectedContact.status = 'active';
                    this.selectedContact.suppressed_reason = null;
                    await this.selectContact(this.selectedContact);
                }
                await Promise.all([this.fetchContacts(), this.fetchCounts()]);
            } catch (err) {
                this.unsuppressError = err.message || <?= json_encode(__('contacts.msg.failed_to_un_suppress_contact'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.unsuppressing = false;
            }
        },
        async resendConfirmationEmail(contact) {
            if (!contact) return;
            try {
                await MarbleSend.apiFetch('/api/contacts/' + contact.id + '/resend-confirmation', { method: 'POST' });
                MarbleSend.toast(<?= json_encode(__('contacts.pending.resend_success'), JSON_THROW_ON_ERROR) ?>);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts.msg.failed_to_resend_confirmation'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            }
        },
        confirmGdprDelete(contact) {
            this.targetContact = contact;
            this.gdprDeleteConfirmed = false;
            this.gdprDeleteModalOpen = true;
        },
        getGdprDeleteWarningText() {
            const email = this.targetContact ? this.targetContact.email : '';
            return <?= json_encode(__('contacts.gdpr.delete_permanent.warning'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>.replace(':email', email);
        },
        async doGdprDelete() {
            if (!this.targetContact || !this.gdprDeleteConfirmed) return;
            this.gdprDeleting = true;
            try {
                await MarbleSend.apiFetch('/api/contacts/' + this.targetContact.id + '?permanent=1', { method: 'DELETE' });
                MarbleSend.toast(<?= json_encode(__('contacts.gdpr.delete_permanent.success'), JSON_THROW_ON_ERROR) ?>);
                this.gdprDeleteModalOpen = false;
                this.gdprDeleteConfirmed = false;
                if (this.selectedContact && this.selectedContact.id === this.targetContact.id) {
                    this.selectedContact = null;
                }
                this.targetContact = null;
                await Promise.all([this.fetchContacts(), this.fetchCounts()]);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts.msg.failed_to_permanently_delete_contact'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.gdprDeleting = false;
            }
        },
        getInitials(name) {
            if (!name) return 'M';
            const parts = name.trim().split(/\s+/);
            if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
            return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
        },
        formatDateTime(isoStr) {
            if (!isoStr) return '—';
            const d = new Date(isoStr);
            if (isNaN(d.getTime())) return isoStr;
            return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) + ', ' +
                   d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
        },

        // ═══════════════════════════════════════════════════════
        // SIGNUP PAGES HANDLERS
        // ═══════════════════════════════════════════════════════
        async fetchSignupPages() {
            this.signupLoading = true;
            this.signupError = null;
            try {
                const res = await MarbleSend.apiFetch('/api/signup-pages');
                const data = res && res.data !== undefined ? res.data : res;
                this.signupPages = Array.isArray(data.pages) ? data.pages : [];
                this.signupStats = data.stats || this.signupStats;
            } catch (err) {
                this.signupError = err.message || <?= json_encode(__('contacts.msg.failed_to_load_signup_pages'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.signupLoading = false;
            }
        },
        openSignupPageModal(page = null) {
            if (page) {
                this.signupEditingId = page.id;
                this.signupForm = {
                    slug: page.slug,
                    title: page.title,
                    description: page.description || '',
                    show_name: page.show_name,
                    double_opt_in: page.double_opt_in,
                    consent_text: page.consent_text || '',
                    tags: Array.isArray(page.tags) ? [...page.tags] : [],
                    groupIds: Array.isArray(page.group_ids) ? page.group_ids.filter(id => this.groups.some(g => g.id === id)) : [],
                    status: page.status || 'active',
                    tagInput: '',
                };
            } else {
                this.signupEditingId = null;
                this.signupForm = {
                    slug: '',
                    title: '',
                    description: '',
                    show_name: true,
                    double_opt_in: true,
                    consent_text: 'By subscribing, you agree to receive our marketing emails and acknowledge our privacy policy.',
                    tags: ['Growth', '2026'],
                    groupIds: [],
                    status: 'active',
                    tagInput: '',
                };
            }
            this.signupDrawerOpen = true;
        },
        closeSignupPageModal() {
            this.signupDrawerOpen = false;
        },
        addSignupTag() {
            const raw = this.signupForm.tagInput.trim();
            if (raw) {
                const pieces = raw.split(',').map(s => s.trim()).filter(Boolean);
                for (const p of pieces) {
                    if (!this.signupForm.tags.includes(p)) {
                        this.signupForm.tags.push(p);
                    }
                }
                this.signupForm.tagInput = '';
            }
        },
        removeSignupTag(idx) {
            this.signupForm.tags.splice(idx, 1);
        },
        async saveSignupPage() {
            this.addSignupTag();
            this.signupSaving = true;
            try {
                const payload = {
                    slug: this.signupForm.slug,
                    title: this.signupForm.title,
                    description: this.signupForm.description,
                    show_name: this.signupForm.show_name,
                    double_opt_in: this.signupForm.double_opt_in,
                    consent_text: this.signupForm.consent_text,
                    tags: this.signupForm.tags,
                    group_ids: this.signupForm.groupIds,
                    status: this.signupForm.status,
                };

                if (this.signupEditingId) {
                    await MarbleSend.apiFetch('/api/signup-pages/' + this.signupEditingId, {
                        method: 'PUT',
                        body: JSON.stringify(payload),
                    });
                    MarbleSend.toast(<?= json_encode(__('contacts.msg.signup_page_updated'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                } else {
                    await MarbleSend.apiFetch('/api/signup-pages', {
                        method: 'POST',
                        body: JSON.stringify(payload),
                    });
                    MarbleSend.toast(<?= json_encode(__('contacts.msg.signup_page_created'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                }
                this.signupDrawerOpen = false;
                await this.fetchSignupPages();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts.msg.failed_to_save_signup_page'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.signupSaving = false;
            }
        },
        async toggleOptIn(page) {
            try {
                await MarbleSend.apiFetch('/api/signup-pages/' + page.id + '/toggle-opt-in', {
                    method: 'POST',
                });
                page.double_opt_in = !page.double_opt_in;
                MarbleSend.toast(<?= json_encode(__('contacts.msg.optin_set'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':mode', page.double_opt_in ? <?= json_encode(__('contacts.msg.mode_double'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?> : <?= json_encode(__('contacts.msg.mode_single'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>));
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts.msg.failed_to_toggle_opt_in'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                await this.fetchSignupPages();
            }
        },
        openShareModal(page) {
            this.sharePage = page;
            this.shareModalOpen = true;
        },
        confirmDeleteSignupPage(page) {
            this.signupTargetPage = page;
            this.signupDeleteModalOpen = true;
        },
        async doDeleteSignupPage() {
            if (!this.signupTargetPage) return;
            this.signupDeleting = true;
            try {
                await MarbleSend.apiFetch('/api/signup-pages/' + this.signupTargetPage.id, {
                    method: 'DELETE',
                });
                MarbleSend.toast(<?= json_encode(__('contacts.msg.signup_page_deleted'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                this.signupDeleteModalOpen = false;
                this.signupTargetPage = null;
                await this.fetchSignupPages();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts.msg.failed_to_delete_page'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.signupDeleting = false;
            }
        },

        // ═══════════════════════════════════════════════════════
        // AUTORESPONDERS & LIFECYCLE SEQUENCES HANDLERS
        // ═══════════════════════════════════════════════════════
        get autoTotalPages() {
            return Math.max(1, Math.ceil(this.autoTotal / this.autoLimit));
        },
        async fetchAutoresponders() {
            this.autoLoading = true;
            this.autoError = null;
            try {
                const res = await MarbleSend.apiFetch('/api/autoresponders?page=' + this.autoPage + '&limit=' + this.autoLimit);
                const data = res && res.data !== undefined ? res.data : res;
                this.autoRules = Array.isArray(data.rules) ? data.rules : [];
                this.autoTotal = typeof data.total === 'number' ? data.total : this.autoRules.length;
                if (data.options) {
                    this.autoOptions = data.options;
                }
                if (data.stats) {
                    this.autoStats = data.stats;
                }
            } catch (err) {
                this.autoError = err.message || <?= json_encode(__('contacts.msg.failed_to_load_autoresponders'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.autoLoading = false;
            }
        },
        autoChangePage(newPage) {
            if (newPage >= 1 && newPage <= this.autoTotalPages) {
                this.autoPage = newPage;
                this.fetchAutoresponders();
            }
        },
        addAutoStep() {
            const nextOrder = this.autoForm.steps.length + 1;
            const defaultTemplate = this.autoOptions.templates.length > 0 ? this.autoOptions.templates[0].id : '';
            const defaultSmtp = this.autoOptions.smtp_profiles.length > 0 ? this.autoOptions.smtp_profiles[0].id : '';
            this.autoForm.steps.push({
                id: null,
                step_order: nextOrder,
                delay_mode: 'delay',
                delay_value: 1,
                delay_unit: 'days',
                template_id: defaultTemplate,
                smtp_profile_id: defaultSmtp,
            });
        },
        removeAutoStep(idx) {
            if (this.autoForm.steps.length <= 1) return;
            this.autoForm.steps.splice(idx, 1);
            this.autoForm.steps.forEach((s, i) => { s.step_order = i + 1; });
        },
        moveAutoStepUp(idx) {
            if (idx <= 0) return;
            const tmp = this.autoForm.steps[idx];
            this.autoForm.steps[idx] = this.autoForm.steps[idx - 1];
            this.autoForm.steps[idx - 1] = tmp;
            this.autoForm.steps.forEach((s, i) => { s.step_order = i + 1; });
        },
        moveAutoStepDown(idx) {
            if (idx >= this.autoForm.steps.length - 1) return;
            const tmp = this.autoForm.steps[idx];
            this.autoForm.steps[idx] = this.autoForm.steps[idx + 1];
            this.autoForm.steps[idx + 1] = tmp;
            this.autoForm.steps.forEach((s, i) => { s.step_order = i + 1; });
        },
        openAutoresponderDrawer(rule = null) {
            const defaultTemplate = this.autoOptions.templates.length > 0 ? this.autoOptions.templates[0].id : '';
            const defaultSmtp = this.autoOptions.smtp_profiles.length > 0 ? this.autoOptions.smtp_profiles[0].id : '';

            if (rule) {
                this.autoEditingId = rule.id;
                const offsetDays = rule.trigger_offset_days !== undefined ? Number(rule.trigger_offset_days) : 0;
                let offsetDir = 'exact';
                let offsetNum = 0;
                if (offsetDays < 0) {
                    offsetDir = 'before';
                    offsetNum = Math.abs(offsetDays);
                } else if (offsetDays > 0) {
                    offsetDir = 'after';
                    offsetNum = offsetDays;
                }

                let steps = [];
                if (Array.isArray(rule.steps) && rule.steps.length > 0) {
                    steps = rule.steps.map((st, i) => ({
                        id: st.id || null,
                        step_order: i + 1,
                        delay_mode: (Number(st.delay_value) === 0 && (st.delay_unit === 'minutes' || !st.delay_unit)) ? 'instant' : 'delay',
                        delay_value: Number(st.delay_value) || 0,
                        delay_unit: st.delay_unit || 'days',
                        template_id: st.template_id || defaultTemplate,
                        smtp_profile_id: st.smtp_profile_id || defaultSmtp,
                    }));
                } else {
                    steps = [{
                        id: null,
                        step_order: 1,
                        delay_mode: 'instant',
                        delay_value: 0,
                        delay_unit: 'minutes',
                        template_id: rule.template_id || defaultTemplate,
                        smtp_profile_id: rule.smtp_profile_id || defaultSmtp,
                    }];
                }

                this.autoForm = {
                    name: rule.name || '',
                    trigger_type: rule.trigger_type || (rule.trigger_group_id ? 'group' : 'tag'),
                    trigger_group_id: rule.trigger_group_id && this.groups.some(g => g.id === rule.trigger_group_id) ? rule.trigger_group_id : '',
                    trigger_tag: rule.trigger_tag || '',
                    trigger_date_field: rule.trigger_date_field || 'birthday',
                    trigger_offset_direction: offsetDir,
                    trigger_offset_num: offsetNum,
                    trigger_send_time: rule.trigger_send_time || '09:00',
                    timezone: rule.timezone || 'UTC',
                    annual_repeat: rule.annual_repeat !== undefined ? Boolean(rule.annual_repeat) : true,
                    enabled: Boolean(rule.enabled),
                    steps: steps,
                };
                this.autoMissingRefsWarning = false;
            } else {
                this.autoEditingId = null;
                this.autoForm = {
                    name: '',
                    trigger_type: 'tag',
                    trigger_group_id: '',
                    trigger_tag: '',
                    trigger_date_field: 'birthday',
                    trigger_offset_direction: 'exact',
                    trigger_offset_num: 0,
                    trigger_send_time: '09:00',
                    timezone: 'UTC',
                    annual_repeat: true,
                    enabled: true,
                    steps: [
                        {
                            id: null,
                            step_order: 1,
                            delay_mode: 'instant',
                            delay_value: 0,
                            delay_unit: 'minutes',
                            template_id: defaultTemplate,
                            smtp_profile_id: defaultSmtp,
                        }
                    ],
                };
                this.autoMissingRefsWarning = false;
            }
            this.autoresponderDrawerOpen = true;
        },
        async saveAutoresponderRule() {
            const triggerType = this.autoForm.trigger_type;
            if (triggerType === 'group' && !this.autoForm.trigger_group_id) {
                MarbleSend.toast(<?= json_encode(__('contacts.groups.required'), JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            if (triggerType === 'tag' && !this.autoForm.trigger_tag.trim()) {
                MarbleSend.toast(<?= json_encode(__('contacts.msg.trigger_tag_is_required'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            if (triggerType === 'date' && !this.autoForm.trigger_date_field.trim()) {
                MarbleSend.toast(<?= json_encode(__('contacts.lifecycle.toast.date_key_required'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }

            if (!this.autoForm.steps || this.autoForm.steps.length === 0) {
                MarbleSend.toast(<?= json_encode(__('contacts.lifecycle.toast.step_required'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }

            for (let i = 0; i < this.autoForm.steps.length; i++) {
                const s = this.autoForm.steps[i];
                if (!s.template_id) {
                    MarbleSend.toast(<?= json_encode(__('contacts.lifecycle.toast.step_template'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':step', i + 1), 'error');
                    return;
                }
                if (!s.smtp_profile_id) {
                    MarbleSend.toast(<?= json_encode(__('contacts.lifecycle.toast.step_smtp'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':step', i + 1), 'error');
                    return;
                }
            }

            let offsetDays = 0;
            if (triggerType === 'date') {
                if (this.autoForm.trigger_offset_direction === 'before') {
                    offsetDays = -Math.abs(Number(this.autoForm.trigger_offset_num) || 0);
                } else if (this.autoForm.trigger_offset_direction === 'after') {
                    offsetDays = Math.abs(Number(this.autoForm.trigger_offset_num) || 0);
                }
            }

            const normalizedSteps = this.autoForm.steps.map((s, idx) => {
                let delayVal = Number(s.delay_value) || 0;
                let delayUnit = s.delay_unit || 'days';
                if (idx === 0 && triggerType !== 'date' && s.delay_mode === 'instant') {
                    delayVal = 0;
                    delayUnit = 'minutes';
                }
                return {
                    id: s.id || null,
                    step_order: idx + 1,
                    delay_value: delayVal,
                    delay_unit: delayUnit,
                    template_id: s.template_id,
                    smtp_profile_id: s.smtp_profile_id,
                };
            });

            this.autoSaving = true;
            try {
                const payload = {
                    name: this.autoForm.name.trim(),
                    trigger_type: triggerType,
                    trigger_tag: triggerType === 'tag' ? this.autoForm.trigger_tag.trim() : '',
                    trigger_group_id: triggerType === 'group' ? Number(this.autoForm.trigger_group_id) : 0,
                    trigger_date_field: triggerType === 'date' ? this.autoForm.trigger_date_field.trim() : null,
                    trigger_offset_days: offsetDays,
                    trigger_send_time: triggerType === 'date' ? this.autoForm.trigger_send_time : '09:00',
                    timezone: this.autoForm.timezone || 'UTC',
                    annual_repeat: this.autoForm.annual_repeat ? 1 : 0,
                    enabled: this.autoForm.enabled,
                    steps: normalizedSteps,
                    template_id: normalizedSteps[0].template_id,
                    smtp_profile_id: normalizedSteps[0].smtp_profile_id,
                };

                if (this.autoEditingId) {
                    await MarbleSend.apiFetch('/api/autoresponders/' + this.autoEditingId, {
                        method: 'PUT',
                        body: JSON.stringify(payload),
                    });
                    MarbleSend.toast(<?= json_encode(__('contacts.lifecycle.toast.updated'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                } else {
                    await MarbleSend.apiFetch('/api/autoresponders', {
                        method: 'POST',
                        body: JSON.stringify(payload),
                    });
                    MarbleSend.toast(<?= json_encode(__('contacts.lifecycle.toast.created'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                }
                this.autoresponderDrawerOpen = false;
                await this.fetchAutoresponders();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts.lifecycle.toast.save_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.autoSaving = false;
            }
        },
        async toggleAutoresponder(rule) {
            try {
                await MarbleSend.apiFetch('/api/autoresponders/' + rule.id + '/toggle', {
                    method: 'POST',
                });
                rule.enabled = !rule.enabled;
                MarbleSend.toast(rule.enabled ? <?= json_encode(__('contacts.lifecycle.toast.enabled'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?> : <?= json_encode(__('contacts.lifecycle.toast.disabled'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts.lifecycle.toast.toggle_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                await this.fetchAutoresponders();
            }
        },
        confirmDeleteAutoresponder(rule) {
            this.autoTargetRule = rule;
            this.autoDeleteModalOpen = true;
        },
        async doDeleteAutoresponder() {
            if (!this.autoTargetRule) return;
            this.autoDeleting = true;
            try {
                await MarbleSend.apiFetch('/api/autoresponders/' + this.autoTargetRule.id, {
                    method: 'DELETE',
                });
                MarbleSend.toast(<?= json_encode(__('contacts.lifecycle.toast.deleted'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                this.autoDeleteModalOpen = false;
                this.autoTargetRule = null;
                await this.fetchAutoresponders();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts.lifecycle.toast.delete_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.autoDeleting = false;
            }
        },
        async openEnrollmentsModal(rule) {
            this.autoEnrollmentsData.rule = rule;
            this.autoEnrollmentsModalOpen = true;
            this.autoEnrollmentsPage = 1;
            this.autoEnrollmentsFilter = 'all';
            await this.fetchEnrollments();
        },
        async fetchEnrollments() {
            if (!this.autoEnrollmentsData.rule) return;
            this.autoEnrollmentsLoading = true;
            this.autoEnrollmentsError = '';
            try {
                const ruleId = this.autoEnrollmentsData.rule.id;
                const statusParam = this.autoEnrollmentsFilter !== 'all' ? `&status=${this.autoEnrollmentsFilter}` : '';
                const url = `/api/autoresponders/${ruleId}/enrollments?page=${this.autoEnrollmentsPage}&limit=${this.autoEnrollmentsLimit}${statusParam}`;
                const res = await MarbleSend.apiFetch(url);
                const data = res && res.data !== undefined ? res.data : res;
                this.autoEnrollmentsData.enrollments = Array.isArray(data.enrollments) ? data.enrollments : [];
                this.autoEnrollmentsData.total = typeof data.total === 'number' ? data.total : this.autoEnrollmentsData.enrollments.length;
                this.autoEnrollmentsData.stats = data.stats || { total: 0, active: 0, paused: 0, completed: 0, canceled: 0 };
                this.autoEnrollmentsData.funnel = Array.isArray(data.funnel) ? data.funnel : [];
            } catch (err) {
                this.autoEnrollmentsError = err.message || <?= json_encode(__('contacts.lifecycle.toast.enrollments_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
                this.autoEnrollmentsData.enrollments = [];
            } finally {
                this.autoEnrollmentsLoading = false;
            }
        },
        async updateEnrollmentStatus(enrollmentId, newStatus) {
            try {
                await MarbleSend.apiFetch('/api/autoresponders/enrollments/' + enrollmentId + '/status', {
                    method: 'POST',
                    body: JSON.stringify({ status: newStatus }),
                });
                MarbleSend.toast(<?= json_encode(__('contacts.lifecycle.toast.journey_status'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':status', newStatus));
                await this.fetchEnrollments();
                await this.fetchAutoresponders();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts.lifecycle.toast.enrollment_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            }
        },
        copyToClipboard(text) {
            if (!text) return;
            navigator.clipboard.writeText(text).then(() => {
                MarbleSend.toast(<?= json_encode(__('contacts.msg.link_copied_to_clipboard'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
            }).catch(() => {
                MarbleSend.toast(<?= json_encode(__('contacts.msg.failed_to_copy'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            });
        },
        formatNumber(num) {
            if (num === null || num === undefined) return '0';
            if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
            if (num >= 1000) return (num / 1000).toFixed(1) + 'k';
            return Number(num).toLocaleString();
        },
    };
}
</script>
