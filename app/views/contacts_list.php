<?php
/**
 * Contacts List / Bulk Management.
 * Multi-tag and multi-status filtering, sorting, date ranges, multi-select, and bulk operations (Add Tag, Remove Tag, Suppress, Delete, Export CSV).
 */
?>
<div x-data="contactsList()" class="flex flex-col gap-6 max-w-7xl mx-auto">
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
    <!-- 1. HEADER & BREADCRUMBS                                  -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-on-surface-variant mb-1">
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/contacts'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-primary transition-colors"><?= htmlspecialchars(__('contacts.title'), ENT_QUOTES, 'UTF-8') ?></a>
                <span>/</span>
                <span class="text-on-surface font-semibold"><?= htmlspecialchars(__('contacts_list.ui.management'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="flex items-center gap-2">
                <h1 class="text-3xl font-bold font-display text-on-surface tracking-tight"><?= htmlspecialchars(__('contacts.list.title'), ENT_QUOTES, 'UTF-8') ?></h1>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#contacts-bulk-manage'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </a>
            </div>
            <p class="text-sm text-on-surface-variant max-w-xl"><?= htmlspecialchars(__('contacts_list.ui.organize_your_subscribers_and_manage_you'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/contacts'), ENT_QUOTES, 'UTF-8') ?>"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs md:text-sm font-semibold border border-outline-variant transition-all active:scale-95 shadow-sm">
                <svg class="w-4 h-4 text-outline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span><?= htmlspecialchars(__('contacts.back_to_hub'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
            <button @click="openImportModal()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs md:text-sm font-semibold border border-outline-variant transition-all active:scale-95 shadow-sm">
                <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                <span><?= htmlspecialchars(__('contacts_list.ui.import_contacts'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
            <button @click="openAddModal()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-primary hover:brightness-110 text-on-primary-container text-xs md:text-sm font-bold shadow-md shadow-primary/20 transition-all active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span><?= htmlspecialchars(__('dashboard.new_contact'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 2. 4 BENTO STAT SUMMARY CARDS     -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 rounded-xl bg-surface-container border border-outline-variant/60 flex flex-col justify-between shadow-sm">
            <p class="text-xs font-semibold uppercase text-on-surface-variant tracking-wider mb-1"><?= htmlspecialchars(__('dashboard.stats.total_contacts'), ENT_QUOTES, 'UTF-8') ?></p>
            <div class="flex items-end justify-between mt-2">
                <span class="text-2xl font-bold font-mono text-primary" x-text="counts.total.toLocaleString()">0</span>
            </div>
        </div>
        <div class="p-5 rounded-xl bg-surface-container border border-outline-variant/60 flex flex-col justify-between shadow-sm">
            <p class="text-xs font-semibold uppercase text-on-surface-variant tracking-wider mb-1"><?= htmlspecialchars(__('contacts_list.ui.active_now'), ENT_QUOTES, 'UTF-8') ?></p>
            <div class="flex items-end justify-between mt-2">
                <span class="text-2xl font-bold font-mono text-on-surface" x-text="counts.active.toLocaleString()">0</span>
                <span class="text-on-surface-variant font-mono text-xs bg-outline-variant/20 px-2 py-0.5 rounded-md font-semibold"
                      x-text="counts.total > 0 ? Math.round((counts.active / counts.total) * 100) + '%' : '0%'"></span>
            </div>
        </div>
        <div class="p-5 rounded-xl bg-surface-container border border-outline-variant/60 flex flex-col justify-between shadow-sm">
            <p class="text-xs font-semibold uppercase text-on-surface-variant tracking-wider mb-1"><?= htmlspecialchars(__('contacts.stat.unsubscribed'), ENT_QUOTES, 'UTF-8') ?></p>
            <div class="flex items-end justify-between mt-2">
                <span class="text-2xl font-bold font-mono text-tertiary" x-text="counts.unsubscribed.toLocaleString()">0</span>
                <span class="text-tertiary font-mono text-xs bg-tertiary/10 border border-tertiary/20 px-2 py-0.5 rounded-md font-semibold"
                      x-text="counts.total > 0 ? ((counts.unsubscribed / counts.total) * 100).toFixed(1) + '%' : '0%'"></span>
            </div>
        </div>
        <div class="p-5 rounded-xl bg-surface-container border border-outline-variant/60 flex flex-col justify-between shadow-sm">
            <p class="text-xs font-semibold uppercase text-on-surface-variant tracking-wider mb-1"><?= htmlspecialchars(__('contacts.stat.suppressed'), ENT_QUOTES, 'UTF-8') ?></p>
            <div class="flex items-end justify-between mt-2">
                <span class="text-2xl font-bold font-mono text-error" x-text="counts.suppressed.toLocaleString()">0</span>
                <span class="text-error font-mono text-xs bg-error/10 border border-error/20 px-2 py-0.5 rounded-md font-semibold"
                      x-text="counts.total > 0 ? ((counts.suppressed / counts.total) * 100).toFixed(1) + '%' : '0%'"></span>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 3. BULK ACTION TOOLBAR & FILTERS                        -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div class="p-4 rounded-xl bg-surface-container border transition-all duration-200 shadow-sm"
         :class="selectedIds.length > 0 ? 'border-primary shadow-lg bg-surface-container-high' : 'border-outline-variant/60'">
        <div class="flex flex-col lg:flex-row gap-4 justify-between items-stretch lg:items-center">
            <!-- Selected State & Bulk Buttons -->
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-1.5 px-3 py-1.5 bg-surface-container-low border border-outline-variant rounded-lg text-on-surface-variant text-xs">
                    <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span class="font-semibold text-on-surface"><?= htmlspecialchars(__('contacts_list.ui.bulk_operations'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <div class="h-5 w-px bg-outline-variant hidden sm:block"></div>

                <span class="text-xs font-mono font-bold px-2.5 py-1 rounded bg-surface-container-lowest text-primary border border-primary/30"
                      x-text="selectedIds.length + ' selected'"></span>

                <button @click="openBulkTagModal('add_tag')" :disabled="selectedIds.length === 0"
                        class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant disabled:opacity-40 disabled:cursor-not-allowed transition-all shadow-sm">
                    <?= htmlspecialchars(__('contacts.bulk.add_tag'), ENT_QUOTES, 'UTF-8') ?>
                </button>

                <button @click="openBulkTagModal('remove_tag')" :disabled="selectedIds.length === 0"
                        class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant disabled:opacity-40 disabled:cursor-not-allowed transition-all shadow-sm">
                    <?= htmlspecialchars(__('contacts.bulk.remove_tag'), ENT_QUOTES, 'UTF-8') ?>
                </button>

                <button @click="openBulkGroupModal('add_group')" :disabled="selectedIds.length === 0"
                        class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant disabled:opacity-40 disabled:cursor-not-allowed transition-all shadow-sm">
                    <?= htmlspecialchars(__('contacts.bulk.add_group'), ENT_QUOTES, 'UTF-8') ?>
                </button>

                <button @click="openBulkGroupModal('remove_group')" :disabled="selectedIds.length === 0"
                        class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant disabled:opacity-40 disabled:cursor-not-allowed transition-all shadow-sm">
                    <?= htmlspecialchars(__('contacts.bulk.remove_group'), ENT_QUOTES, 'UTF-8') ?>
                </button>

                <button @click="exportSelectedCsv()" :disabled="selectedIds.length === 0"
                        class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-secondary text-xs font-semibold border border-outline-variant disabled:opacity-40 disabled:cursor-not-allowed transition-all shadow-sm">
                    <?= htmlspecialchars(__('contacts.bulk.export_csv'), ENT_QUOTES, 'UTF-8') ?>
                </button>

                <button @click="openBulkSuppressModal()" :disabled="selectedIds.length === 0"
                        class="px-3 py-1.5 rounded-lg bg-error/10 hover:bg-error/20 text-error text-xs font-semibold border border-error/30 disabled:opacity-40 disabled:cursor-not-allowed transition-all shadow-sm">
                    <?= htmlspecialchars(__('contacts.bulk.suppress'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>

            <!-- Search, Filters & Sorting -->
            <div class="flex flex-wrap items-center gap-2">
                <input type="text" x-model="filter.search" @input.debounce.300ms="applyFilters()"
                       placeholder="<?= htmlspecialchars(__('contacts_list.ui.search_email_name'), ENT_QUOTES, 'UTF-8') ?>"
                       class="px-3 py-1.5 rounded-lg bg-surface-container-low border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none min-w-[150px]">

                <select x-model="filter.status" @change="applyFilters()"
                        class="px-3 py-1.5 rounded-lg bg-surface-container-low border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                    <option value="all"><?= htmlspecialchars(__('contacts.filter.all_statuses'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="active"><?= htmlspecialchars(__('contacts.stat.active'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="pending"><?= htmlspecialchars(__('contacts.stat.pending'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="unsubscribed"><?= htmlspecialchars(__('contacts.stat.unsubscribed'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="suppressed"><?= htmlspecialchars(__('contacts.stat.suppressed'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>

                <select x-model="filter.group" @change="applyFilters()"
                        class="px-3 py-1.5 rounded-lg bg-surface-container-low border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                    <option value=""><?= htmlspecialchars(__('contacts.groups.filter_all'), ENT_QUOTES, 'UTF-8') ?></option>
                    <template x-for="g in groups" :key="g.id">
                        <option :value="g.id" x-text="g.name"></option>
                    </template>
                </select>

                <button type="button" @click="openGroupModal()"
                        class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant transition-all">
                    <?= htmlspecialchars(__('contacts.groups.manage'), ENT_QUOTES, 'UTF-8') ?>
                </button>

                <button type="button" @click="openHousekeepingModal()"
                        class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant transition-all inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span><?= htmlspecialchars(__('contacts.housekeeping.btn'), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if (!\App\Lib\Edition::can('housekeeping')): ?><span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                </button>

                <select x-model="filter.tag" @change="applyFilters()"
                        class="px-3 py-1.5 rounded-lg bg-surface-container-low border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                    <option value="">Filter Tag (All)</option>
                    <template x-for="t in tagsList" :key="t">
                        <option :value="t" x-text="t"></option>
                    </template>
                </select>

                <div class="flex items-center gap-1.5 pl-1">
                    <span class="text-xs text-on-surface-variant font-medium"><?= htmlspecialchars(__('contacts_list.ui.sort'), ENT_QUOTES, 'UTF-8') ?></span>
                    <select x-model="sortBy" @change="applyFilters()"
                            class="px-2.5 py-1.5 rounded-lg bg-surface-container-low border border-outline-variant text-on-surface text-xs font-semibold focus:border-primary focus:outline-none">
                        <option value="recent"><?= htmlspecialchars(__('contacts_list.ui.recently_added'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="name">Name (A-Z)</option>
                        <option value="status"><?= htmlspecialchars(__('campaign_report.table.status'), ENT_QUOTES, 'UTF-8') ?></option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 4. CONTACTS TABLE & PAGINATION        -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div class="rounded-xl bg-surface-container border border-outline-variant/60 overflow-hidden shadow-lg flex flex-col">
        <!-- 3 States: Loading, Error, Content -->
        <template x-if="loading">
            <div class="py-16 text-center text-on-surface-variant flex flex-col items-center gap-3">
                <svg class="animate-spin h-8 w-8 text-primary" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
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

        <template x-if="!loading && !error">
            <div>
                <template x-if="contacts.length === 0">
                    <div class="p-16 text-center text-on-surface-variant flex flex-col items-center gap-3">
                        <svg class="w-12 h-12 opacity-40 text-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('contacts.empty'), ENT_QUOTES, 'UTF-8') ?></h3>
                    </div>
                </template>

                <template x-if="contacts.length > 0">
                    <div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm border-collapse min-w-[800px]">
                                <thead>
                                    <tr class="bg-surface-container-high/70 border-b border-outline-variant/60 text-xs uppercase tracking-wider text-on-surface-variant font-mono">
                                        <th class="w-12 px-4 py-3.5 text-center">
                                            <input type="checkbox" :checked="isAllSelected" @change="toggleSelectAll()"
                                                   class="rounded bg-surface-container-low border-outline-variant text-primary focus:ring-0 cursor-pointer">
                                        </th>
                                        <th class="px-5 py-3.5 font-semibold"><?= htmlspecialchars(__('contacts.field.name'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-5 py-3.5 font-semibold"><?= htmlspecialchars(__('contacts_list.ui.email_address'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-5 py-3.5 font-semibold"><?= htmlspecialchars(__('contacts.groups.title'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-5 py-3.5 font-semibold"><?= htmlspecialchars(__('contacts.field.tags'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-5 py-3.5 font-semibold"><?= htmlspecialchars(__('contacts_list.ui.date_added'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-5 py-3.5 font-semibold"><?= htmlspecialchars(__('campaign_report.table.status'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-5 py-3.5 font-semibold text-end"><?= htmlspecialchars(__('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-outline-variant/30">
                                    <template x-for="c in contacts" :key="c.id">
                                        <tr class="hover:bg-surface-container-high/60 transition-colors cursor-pointer"
                                            :class="selectedIds.includes(c.id) ? 'bg-primary/10' : ''"
                                            @click="toggleRowSelect(c.id)">
                                            <td class="w-12 px-4 py-4 text-center" @click.stop>
                                                <input type="checkbox" :value="c.id" x-model.number="selectedIds"
                                                       class="rounded bg-surface-container-low border-outline-variant text-primary focus:ring-0 cursor-pointer">
                                            </td>
                                            <td class="px-5 py-4 text-on-surface font-medium flex items-center gap-3">
                                                <div class="w-8 h-8 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-bold text-xs shrink-0 shadow-sm">
                                                    <span x-text="getInitials(c.name)"></span>
                                                </div>
                                                <span x-text="c.name || '—'"></span>
                                            </td>
                                            <td class="px-5 py-4 font-mono font-medium text-primary" x-text="c.email"></td>
                                            <td class="px-5 py-4">
                                                <div class="flex flex-wrap gap-1">
                                                    <template x-for="g in (c.groups || [])" :key="g.id">
                                                        <span class="px-2 py-0.5 rounded bg-primary/10 text-primary text-[11px] font-semibold border border-primary/30" x-text="g.name"></span>
                                                    </template>
                                                </div>
                                            </td>
                                            <td class="px-5 py-4">
                                                <div class="flex flex-wrap gap-1">
                                                    <template x-for="t in c.tags" :key="t">
                                                        <span class="px-2 py-0.5 rounded bg-surface-container-highest text-on-surface-variant text-[11px] font-mono border border-outline-variant/40" x-text="t"></span>
                                                    </template>
                                                </div>
                                            </td>
                                            <td class="px-5 py-4 text-xs font-mono text-on-surface-variant" x-text="formatDate(c.created_at)"></td>
                                            <td class="px-5 py-4">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                                      :class="{
                                                          'bg-secondary/15 text-secondary border border-secondary/30': c.status === 'active',
                                                          'bg-tertiary/15 text-tertiary border border-tertiary/30': c.status === 'unsubscribed',
                                                          'bg-error/15 text-error border border-error/30': c.status === 'suppressed'
                                                      }"
                                                      x-text="c.status.toUpperCase()"></span>
                                            </td>
                                            <td class="px-5 py-4 text-end" @click.stop>
                                                <div class="flex items-center justify-end gap-1.5">
                                                    <button type="button" @click="downloadSingleGdpr(c)" class="p-1.5 rounded hover:bg-surface-bright text-on-surface-variant hover:text-primary transition-colors" title="<?= htmlspecialchars(__('contacts_list.ui.export_gdpr_json'), ENT_QUOTES, 'UTF-8') ?>">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                    </button>
                                                    <button type="button" @click="openEditModal(c)" class="p-1.5 rounded hover:bg-surface-bright text-on-surface-variant hover:text-primary transition-colors" title="Edit">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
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
                                Showing <span class="font-mono text-on-surface font-semibold" x-text="((page - 1) * limit) + 1"></span> to <span class="font-mono text-on-surface font-semibold" x-text="Math.min(page * limit, total)"></span> of <span class="font-mono text-on-surface font-semibold" x-text="total"></span> contacts
                            </div>
                            <div class="flex items-center gap-2">
                                <button @click="changePage(page - 1)" :disabled="page <= 1"
                                        class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface font-medium disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                                    Previous
                                </button>
                                <span class="px-2 font-mono text-on-surface font-semibold" x-text="page + ' / ' + totalPages"></span>
                                <button @click="changePage(page + 1)" :disabled="page >= totalPages"
                                        class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface font-medium disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                                    Next
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 5. MODALS: BULK TAG, BULK SUPPRESS, ADD, IMPORT         -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- BULK TAG MODAL -->
    <div x-show="tagModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="tagModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 animate-in fade-in zoom-in-95 duration-200">
            <h3 class="text-lg font-bold text-on-surface"
                x-text="tagAction === 'add_tag' ? <?= htmlspecialchars(json_encode(__('contacts.bulk.tag_modal_title_add'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.bulk.tag_modal_title_remove'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></h3>

            <form @submit.prevent="executeBulkTag()" class="flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.bulk.tag_input_label'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input type="text" x-model="bulkTagInput" required placeholder="<?= htmlspecialchars(__('contacts_list.ui.e_g_saas_vip_newsletter'), ENT_QUOTES, 'UTF-8') ?>"
                           class="px-4 py-2.5 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-outline-variant/40">
                    <button type="button" @click="tagModalOpen = false"
                            class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                        <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="submit" :disabled="bulkSubmitting"
                            class="px-5 py-2 rounded-lg bg-primary hover:brightness-110 text-on-primary-container text-sm font-bold shadow-md">
                        <span x-text="bulkSubmitting ? <?= htmlspecialchars(json_encode(__('contacts_list.msg.applying'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts_list.msg.apply_tag'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- BULK GROUP MODAL -->
    <div x-show="groupBulkOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="groupBulkOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5">
            <h3 class="text-lg font-bold text-on-surface"
                x-text="groupBulkAction === 'add_group' ? <?= htmlspecialchars(json_encode(__('contacts.bulk.add_group'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts.bulk.remove_group'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></h3>
            <form @submit.prevent="executeBulkGroup()" class="flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.groups.pick_one'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <select x-model="groupBulkId" required
                            class="px-3 py-2.5 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                        <option value="" disabled><?= htmlspecialchars(__('contacts.groups.pick_one'), ENT_QUOTES, 'UTF-8') ?></option>
                        <template x-for="g in groups" :key="g.id"><option :value="g.id" x-text="g.name"></option></template>
                    </select>
                    <p x-show="groupsError" x-cloak class="text-xs text-error" x-text="groupsError"></p>
                </div>
                <div class="flex justify-end gap-3 pt-3 border-t border-outline-variant/40">
                    <button type="button" @click="groupBulkOpen = false"
                            class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium"><?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?></button>
                    <button type="submit" :disabled="bulkSubmitting || !groupBulkId"
                            class="px-5 py-2 rounded-lg bg-primary hover:brightness-110 text-on-primary-container text-sm font-bold shadow-md disabled:opacity-50"><?= htmlspecialchars(__('common.save'), ENT_QUOTES, 'UTF-8') ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- BULK SUPPRESS CONFIRMATION MODAL -->
    <div x-show="suppressModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="suppressModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 animate-in fade-in zoom-in-95 duration-200">
            <div class="flex items-center gap-3">
                <div class="p-3 rounded-full bg-error/10 text-error">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('contacts.bulk.suppress_confirm_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('contacts_list.ui.permanent_opt_out_state'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <p class="text-sm text-on-surface leading-relaxed">
                Are you sure you want to suppress <strong class="text-error" x-text="selectedIds.length"></strong> selected contact(s)? Suppressed contacts will never receive any future campaigns.
            </p>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="suppressModalOpen = false"
                        class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                    <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="executeBulkSuppress()" :disabled="bulkSubmitting"
                        class="px-5 py-2 rounded-lg bg-error hover:brightness-110 text-white text-sm font-bold shadow-md">
                    <span x-text="bulkSubmitting ? <?= htmlspecialchars(json_encode(__('contacts_list.msg.suppressing'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts_list.msg.confirm_suppress'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- ADD / EDIT CONTACT MODAL -->
    <div x-show="modalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="modalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 animate-in fade-in zoom-in-95 duration-200">
            <h3 class="text-lg font-bold text-on-surface" x-text="editingId ? <?= htmlspecialchars(json_encode(__('contacts.edit_title'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : 'Add Contact'"></h3>

            <form @submit.prevent="saveContact()" class="flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts_list.ui.email_address_2'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="email" x-model="form.email" :disabled="editingId !== null" required
                           placeholder="alex.doe@example.com"
                           class="px-4 py-2.5 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none disabled:opacity-50">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts_list.ui.full_name'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="text" x-model="form.name" required
                           placeholder="Alex Doe"
                           class="px-4 py-2.5 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                </div>

                <?php $groupPickerModel = 'form.groupIds';
$groupPickerRequired = true;
include __DIR__ . '/partials/group_picker.php'; ?>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.field.tags'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="text" x-model="form.tagsInput" placeholder="Comma separated (e.g. SAAS, VIP)"
                           class="px-4 py-2.5 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-outline-variant/40">
                    <button type="button" @click="modalOpen = false"
                            class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                        <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="submit" :disabled="saving"
                            class="px-5 py-2 rounded-lg bg-primary hover:brightness-110 text-on-primary-container text-sm font-bold shadow-md">
                        <span x-text="saving ? 'Saving...' : <?= htmlspecialchars(json_encode(__('common.save'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- CSV IMPORT MODAL -->
    <div x-show="importModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="importModalOpen = false"
             class="w-full max-w-lg p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 animate-in fade-in zoom-in-95 duration-200">
            <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('contacts_list.ui.import_contacts'), ENT_QUOTES, 'UTF-8') ?></h3>

            <form @submit.prevent="submitImport()" class="flex flex-col gap-4">
                <div class="flex gap-3 p-3.5 bg-tertiary/10 border border-tertiary/30 rounded-xl text-xs text-on-surface">
                    <svg class="w-5 h-5 text-tertiary shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <p class="leading-relaxed"><?= htmlspecialchars(__('contacts_list.ui.import_does_not_trigger_autoresponders_o'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts_list.ui.csv_file'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="file" id="csv-file-input-list" accept=".csv" required
                           class="px-3 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-on-primary-container hover:file:brightness-110 cursor-pointer">
                </div>

                <?php $groupPickerModel = 'importGroupIds';
$groupPickerRequired = false;
include __DIR__ . '/partials/group_picker.php'; ?>
                <p class="text-[11px] text-on-surface-variant -mt-2"><?= htmlspecialchars(__('contacts.groups.import_hint'), ENT_QUOTES, 'UTF-8') ?></p>

                <div class="flex justify-end gap-3 pt-3 border-t border-outline-variant/40">
                    <button type="button" @click="importModalOpen = false"
                            class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                        <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="submit" :disabled="importing"
                            class="px-5 py-2 rounded-lg bg-primary hover:brightness-110 text-on-primary-container text-sm font-bold shadow-md">
                        <span x-text="importing ? <?= htmlspecialchars(json_encode(__('contacts_list.msg.importing'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('contacts_list.msg.upload_import'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function contactsList() {
    return {
        ...msGroupsMixin(),
        <?php if (\App\Lib\Edition::can('housekeeping')): ?>
        ...msHousekeepingMixin(),
        <?php else: ?>
        housekeepingModalOpen: false,
        openHousekeepingModal() { this.housekeepingModalOpen = true; },
        <?php endif; ?>
        groupBulkOpen: false,
        groupBulkAction: 'add_group',
        groupBulkId: '',
        loading: true,
        error: null,
        contacts: [],
        total: 0,
        page: 1,
        limit: 20,
        selectedIds: [],
        filter: {
            search: '',
            status: 'all',
            tag: '',
            group: '',
        },
        sortBy: 'recent',
        counts: {
            active: 0,
            pending: 0,
            unsubscribed: 0,
            suppressed: 0,
            total: 0,
        },
        tagsList: [],
        tagModalOpen: false,
        tagAction: 'add_tag',
        bulkTagInput: '',
        suppressModalOpen: false,
        bulkSubmitting: false,
        modalOpen: false,
        saving: false,
        editingId: null,
        form: { email: '', name: '', tagsInput: '', groupIds: [] },
        importModalOpen: false,
        importGroupIds: [],
        importing: false,

        async init() {
            await Promise.all([
                this.fetchContacts(),
                this.fetchCounts(),
                this.fetchTags(),
                this.fetchGroups(),
            ]);
        },
        get totalPages() {
            return Math.max(1, Math.ceil(this.total / this.limit));
        },
        get isAllSelected() {
            return this.contacts.length > 0 && this.contacts.every(c => this.selectedIds.includes(c.id));
        },
        toggleSelectAll() {
            if (this.isAllSelected) {
                this.selectedIds = [];
            } else {
                this.selectedIds = this.contacts.map(c => c.id);
            }
        },
        toggleRowSelect(id) {
            const idx = this.selectedIds.indexOf(id);
            if (idx === -1) this.selectedIds.push(id);
            else this.selectedIds.splice(idx, 1);
        },
        applyFilters() {
            this.page = 1;
            this.selectedIds = [];
            this.fetchContacts();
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
                let url = '/api/contacts?page=' + this.page + '&limit=' + this.limit + '&sort=' + this.sortBy;
                if (this.filter.search) url += '&search=' + encodeURIComponent(this.filter.search);
                if (this.filter.status && this.filter.status !== 'all') url += '&status=' + encodeURIComponent(this.filter.status);
                if (this.filter.tag) url += '&tag=' + encodeURIComponent(this.filter.tag);
                if (this.filter.group) url += '&group_id=' + encodeURIComponent(this.filter.group);

                const res = await MarbleSend.apiFetch(url);
                this.contacts = Array.isArray(res.data) ? res.data : (Array.isArray(res) ? res : []);
                this.total = typeof res.total === 'number' ? res.total : (this.contacts.length);
            } catch (err) {
                this.error = err.message || <?= json_encode(__('campaigns.errors.load_contacts_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.loading = false;
            }
        },
        openBulkTagModal(action) {
            this.tagAction = action;
            this.bulkTagInput = '';
            this.tagModalOpen = true;
        },
        async executeBulkTag() {
            if (!this.bulkTagInput.trim()) return;
            this.bulkSubmitting = true;
            try {
                const res = await MarbleSend.apiFetch('/api/contacts/bulk', {
                    method: 'POST',
                    body: JSON.stringify({
                        contact_ids: this.selectedIds,
                        action: this.tagAction,
                        payload: { tag: this.bulkTagInput.trim() },
                    }),
                });
                const data = res && res.data !== undefined ? res.data : res;
                MarbleSend.toast(<?= json_encode(__('contacts_list.msg.updated_n'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':count', data.updated || 0));
                this.tagModalOpen = false;
                this.selectedIds = [];
                await Promise.all([this.fetchContacts(), this.fetchTags()]);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts_list.msg.failed_to_execute_bulk_action'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.bulkSubmitting = false;
            }
        },
        openBulkGroupModal(action) {
            this.groupBulkAction = action;
            this.groupBulkId = '';
            this.groupBulkOpen = true;
            if (this.groupsError) this.fetchGroups();
        },
        async executeBulkGroup() {
            if (!this.groupBulkId) return;
            this.bulkSubmitting = true;
            try {
                const res = await MarbleSend.apiFetch('/api/contacts/bulk', {
                    method: 'POST',
                    body: JSON.stringify({
                        contact_ids: this.selectedIds,
                        action: this.groupBulkAction,
                        payload: { group_id: Number(this.groupBulkId) },
                    }),
                });
                const data = res && res.data !== undefined ? res.data : res;
                MarbleSend.toast(<?= json_encode(__('contacts_list.msg.updated_n'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':count', data.updated || 0));
                this.groupBulkOpen = false;
                this.selectedIds = [];
                await Promise.all([this.fetchContacts(), this.fetchGroups()]);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts_list.msg.failed_to_execute_bulk_action'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.bulkSubmitting = false;
            }
        },
        openBulkSuppressModal() {
            this.suppressModalOpen = true;
        },
        async executeBulkSuppress() {
            this.bulkSubmitting = true;
            try {
                const res = await MarbleSend.apiFetch('/api/contacts/bulk', {
                    method: 'POST',
                    body: JSON.stringify({
                        contact_ids: this.selectedIds,
                        action: 'suppress',
                    }),
                });
                const data = res && res.data !== undefined ? res.data : res;
                MarbleSend.toast(<?= json_encode(__('contacts_list.msg.suppressed_n'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':count', data.updated || 0));
                this.suppressModalOpen = false;
                this.selectedIds = [];
                await Promise.all([this.fetchContacts(), this.fetchCounts()]);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('contacts_list.msg.failed_to_suppress_contacts'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.bulkSubmitting = false;
            }
        },
        exportSelectedCsv() {
            const selectedRows = this.contacts.filter(c => this.selectedIds.includes(c.id));
            if (selectedRows.length === 0) return;

            const headers = ['id', 'email', 'name', 'groups', 'tags', 'status', 'created_at'];
            const rows = selectedRows.map(c => [
                c.id,
                c.email,
                c.name || '',
                (c.groups || []).map(g => g.name).join(';'),
                (c.tags || []).join(';'),
                c.status,
                c.created_at,
            ]);
            MarbleSend.downloadCsv(`contacts_export_${Date.now()}.csv`, headers, rows);
        },
        downloadSingleGdpr(contact) {
            window.location.href = MarbleSend.url('/api/contacts/' + contact.id + '/export');
        },
        openAddModal() {
            this.editingId = null;
            this.form = { email: '', name: '', tagsInput: '', groupIds: this.defaultGroupIds() };
            this.modalOpen = true;
            if (this.groupsError) this.fetchGroups();
        },
        openEditModal(contact) {
            this.editingId = contact.id;
            this.form = {
                email: contact.email,
                name: contact.name || '',
                tagsInput: (contact.tags || []).join(', '),
                groupIds: (contact.groups || []).map(g => g.id),
            };
            this.modalOpen = true;
            if (this.groupsError) this.fetchGroups();
        },
        async saveContact() {
            if (!this.form.groupIds || this.form.groupIds.length === 0) {
                MarbleSend.toast(<?= json_encode(__('contacts.groups.required'), JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            this.saving = true;
            try {
                const tags = this.form.tagsInput
                    ? this.form.tagsInput.split(',').map(t => t.trim()).filter(Boolean)
                    : [];

                if (this.editingId) {
                    await MarbleSend.apiFetch('/api/contacts/' + this.editingId, {
                        method: 'PUT',
                        body: JSON.stringify({ name: this.form.name, tags, group_ids: this.form.groupIds }),
                    });
                    MarbleSend.toast(<?= json_encode(__('contacts.msg.contact_updated'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                } else {
                    await MarbleSend.apiFetch('/api/contacts', {
                        method: 'POST',
                        body: JSON.stringify({ email: this.form.email, name: this.form.name, tags, group_ids: this.form.groupIds }),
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
            const fileInput = document.getElementById('csv-file-input-list');
            if (!fileInput || !fileInput.files[0]) {
                MarbleSend.toast(<?= json_encode(__('contacts_list.msg.please_select_a_csv_file'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }

            this.importing = true;
            try {
                const formData = new FormData();
                formData.append('file', fileInput.files[0]);
                formData.append('map_email', 'email');
                formData.append('map_name', 'name');
                formData.append('map_tags', 'tags');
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
        getInitials(name) {
            if (!name) return 'M';
            const parts = name.trim().split(/\s+/);
            if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
            return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
        },
        formatDate(isoStr) {
            if (!isoStr) return '—';
            const d = new Date(isoStr);
            return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
        }
    };
}
</script>
