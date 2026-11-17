<?php
/**
 * Campaigns List / History / Portfolio.
 * Full paginated history with origin tracking, multi-status & origin filters, multi-select, and CSV export.
 */
?>
<div x-data="campaignsHistory()" class="flex flex-col gap-6 max-w-7xl mx-auto">
    <!-- Header & Navigation Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-on-surface-variant mb-1">
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns'), ENT_QUOTES, 'UTF-8') ?>" class="hover:text-primary transition-colors"><?= htmlspecialchars(__('nav.campaigns'), ENT_QUOTES, 'UTF-8') ?></a>
                <span>/</span>
                <span class="text-white font-medium"><?= htmlspecialchars(__('campaigns.history_ui.portfolio'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="flex items-center gap-2">
                <h1 class="text-3xl font-bold font-display text-white tracking-tight"><?= htmlspecialchars(__('campaigns.history.title'), ENT_QUOTES, 'UTF-8') ?></h1>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns-history'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </a>
            </div>
            <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('campaigns.history_subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="flex items-center gap-3">
            <button @click="exportSelectedCsv()" :disabled="items.length === 0"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant disabled:opacity-40 disabled:cursor-not-allowed transition-colors shadow-sm">
                <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span x-text="selectedIds.length > 0 ? 'Export CSV (' + selectedIds.length + ')' : <?= htmlspecialchars(json_encode(__('campaigns.history.export_all_csv'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
            </button>
            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns'), ENT_QUOTES, 'UTF-8') ?>"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-container text-on-primary text-xs font-bold shadow-lg shadow-primary/20 hover:brightness-110 active:scale-95 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span><?= htmlspecialchars(__('dashboard.new_campaign'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <!-- 4 Bento Stat Summary Cards -->
    <div id="campaigns-history-kpi" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 rounded-2xl bg-surface-container border border-outline-variant/80 shadow-md flex flex-col justify-between">
            <span class="text-xs font-bold uppercase text-on-surface-variant tracking-wider"><?= htmlspecialchars(__('dashboard.stats.total_sent'), ENT_QUOTES, 'UTF-8') ?></span>
            <div class="mt-2">
                <span class="text-2xl font-mono font-bold text-primary" x-text="computedTotalSent.toLocaleString()">0</span>
                <p class="text-[11px] text-secondary font-mono mt-1 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                    <span><?= htmlspecialchars(__('campaigns.history_ui.all_campaigns'), ENT_QUOTES, 'UTF-8') ?></span>
                </p>
            </div>
        </div>

        <div class="p-5 rounded-2xl bg-surface-container border border-outline-variant/80 shadow-md flex flex-col justify-between">
            <span class="text-xs font-bold uppercase text-on-surface-variant tracking-wider"><?= htmlspecialchars(__('campaigns.history_ui.avg_open_rate'), ENT_QUOTES, 'UTF-8') ?></span>
            <div class="mt-2">
                <span class="text-2xl font-mono font-bold text-secondary" x-text="computedAvgOpenRate + '%'">0.0%</span>
                <p class="text-[11px] text-on-surface-variant font-mono mt-1 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span><?= htmlspecialchars(__('campaigns.history_ui.real_subscriber_engagement'), ENT_QUOTES, 'UTF-8') ?></span>
                </p>
            </div>
        </div>

        <div class="p-5 rounded-2xl bg-surface-container border border-outline-variant/80 shadow-md flex flex-col justify-between">
            <span class="text-xs font-bold uppercase text-on-surface-variant tracking-wider"><?= htmlspecialchars(__('campaigns.history_ui.campaigns_count'), ENT_QUOTES, 'UTF-8') ?></span>
            <div class="mt-2">
                <span class="text-2xl font-mono font-bold text-tertiary" x-text="computedTotalCampaigns.toLocaleString()">0</span>
                <p class="text-[11px] text-on-surface-variant font-mono mt-1 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span x-text="<?= htmlspecialchars(json_encode(__('campaigns.history_msg.active_schedules'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', computedActiveSchedules)"></span>
                </p>
            </div>
        </div>

        <div class="p-5 rounded-2xl bg-surface-container border border-outline-variant/80 shadow-md flex flex-col justify-between">
            <span class="text-xs font-bold uppercase text-on-surface-variant tracking-wider"><?= htmlspecialchars(__('campaigns.history_ui.bounce_failed'), ENT_QUOTES, 'UTF-8') ?></span>
            <div class="mt-2">
                <span class="text-2xl font-mono font-bold" :class="computedFailedRate > 2 ? 'text-error' : 'text-on-surface'" x-text="computedFailedRate + '%'">0.0%</span>
                <p class="text-[11px] text-on-surface-variant font-mono mt-1 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <span><?= htmlspecialchars(__('campaigns.history_ui.healthy_sender_deliverability'), ENT_QUOTES, 'UTF-8') ?></span>
                </p>
            </div>
        </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="p-4 rounded-2xl bg-surface-container border border-outline-variant/80 flex flex-col md:flex-row gap-4 justify-between items-stretch md:items-center shadow-md">
        <div class="flex flex-wrap items-center gap-3 flex-1">
            <!-- Search -->
            <div class="relative min-w-[220px] flex-1 max-w-sm">
                <input type="text" x-model="filter.search" @input.debounce.300ms="applyFilters()"
                       placeholder="<?= htmlspecialchars(__('campaigns.history_ui.search_campaign_name_or_template'), ENT_QUOTES, 'UTF-8') ?>"
                       class="w-full pl-9 pr-4 py-2 rounded-xl bg-surface-container-high border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                <svg class="w-4 h-4 absolute left-3 top-2.5 text-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>

            <!-- Status Filter -->
            <select x-model="filter.status" @change="applyFilters()"
                    class="px-3 py-2 rounded-xl bg-surface-container-high border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                <option value="all"><?= htmlspecialchars(__('campaigns.status.all'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="draft"><?= htmlspecialchars(__('campaigns.status.draft'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="sending"><?= htmlspecialchars(__('campaigns.status.sending'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="completed"><?= htmlspecialchars(__('campaigns.status.completed'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="failed"><?= htmlspecialchars(__('campaigns.status.failed'), ENT_QUOTES, 'UTF-8') ?></option>
            </select>

            <!-- Origin Filter -->
            <select x-model="filter.origin" @change="applyFilters()"
                    class="px-3 py-2 rounded-xl bg-surface-container-high border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                <option value="all"><?= htmlspecialchars(__('campaigns.origin.all'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="manual"><?= htmlspecialchars(__('campaigns.origin.manual'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="api"><?= htmlspecialchars(__('campaigns.origin.api'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="schedule"><?= htmlspecialchars(__('campaigns.origin.schedule'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="resend"><?= htmlspecialchars(__('campaigns.origin.resend'), ENT_QUOTES, 'UTF-8') ?></option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <input type="date" x-model="filter.date_from" @change="applyFilters()"
                   class="px-3 py-1.5 rounded-xl bg-surface-container-high border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none"
                   title="<?= htmlspecialchars(__('campaigns.history_ui.from_date'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="text-xs text-on-surface-variant">—</span>
            <input type="date" x-model="filter.date_to" @change="applyFilters()"
                   class="px-3 py-1.5 rounded-xl bg-surface-container-high border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none"
                   title="<?= htmlspecialchars(__('campaigns.history_ui.to_date'), ENT_QUOTES, 'UTF-8') ?>">
            <template x-if="hasActiveFilters">
                <button @click="resetFilters()" class="text-xs text-primary hover:underline ml-2 font-semibold"><?= htmlspecialchars(__('campaigns.reset_btn'), ENT_QUOTES, 'UTF-8') ?></button>
            </template>
        </div>
    </div>

    <!-- 3 States: Loading, Error, Content -->
    <template x-if="loading">
        <div class="py-20 text-center text-on-surface-variant flex flex-col items-center gap-3">
            <svg class="animate-spin h-8 w-8 text-primary" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <p class="text-sm font-mono"><?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </template>

    <template x-if="error">
        <div class="p-6 rounded-2xl bg-error-container/20 border border-error text-on-surface flex items-center justify-between gap-4">
            <div>
                <h3 class="font-bold text-error"><?= htmlspecialchars(__('common.error_generic'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="text-sm text-on-surface-variant" x-text="error"></p>
            </div>
            <button @click="fetchData()" class="px-4 py-2 bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm rounded-xl border border-outline-variant font-medium transition-colors">
                <?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?>
            </button>
        </div>
    </template>

    <template x-if="!loading && !error">
        <div id="campaigns-history-table" class="rounded-2xl bg-surface-container border border-outline-variant/80 overflow-hidden shadow-xl flex flex-col">
            <template x-if="items.length === 0">
                <div class="p-16 text-center text-on-surface-variant flex flex-col items-center gap-3">
                    <svg class="w-12 h-12 opacity-30 text-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    <h3 class="text-base font-bold text-white"><?= htmlspecialchars(__('campaigns.history.empty'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-xs text-on-surface-variant max-w-sm"><?= htmlspecialchars(__('campaigns.history_ui.no_campaigns_match_your_selected_search'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </template>

            <template x-if="items.length > 0">
                <div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface-container-low text-xs uppercase text-on-surface-variant font-mono border-b border-outline-variant/40">
                                <tr>
                                    <th class="w-10 px-6 py-4 text-center">
                                        <input type="checkbox" :checked="isAllSelected" @change="toggleSelectAll()" class="rounded bg-surface-container-high border-outline-variant text-primary focus:ring-0">
                                    </th>
                                    <th class="px-6 py-4 font-semibold"><?= htmlspecialchars(__('campaigns.history_ui.campaign_name'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="px-6 py-4 font-semibold text-center"><?= htmlspecialchars(__('campaign_report.table.status'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="px-6 py-4 font-semibold"><?= htmlspecialchars(__('campaigns.history.col_origin'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="px-6 py-4 font-semibold text-right"><?= htmlspecialchars(__('campaigns.history_ui.recipients_sent'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="px-6 py-4 font-semibold text-right"><?= htmlspecialchars(__('campaign_report.stat.open_rate'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="px-6 py-4 font-semibold text-right"><?= htmlspecialchars(__('campaigns.history_ui.sent_date'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="px-6 py-4 font-semibold text-center"><?= htmlspecialchars(__('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/30 text-xs">
                                <template x-for="c in items" :key="c.id">
                                    <tr class="hover:bg-surface-container-high/60 transition-colors">
                                        <td class="w-10 px-6 py-4 text-center" @click.stop>
                                            <input type="checkbox" :value="c.id" x-model="selectedIds" class="rounded bg-surface-container-high border-outline-variant text-primary focus:ring-0">
                                        </td>
                                        <td class="px-6 py-4 font-semibold text-white">
                                            <a :href="MarbleSend.url('/campaigns/' + c.id + '/report')"
                                               class="hover:text-primary transition-colors block text-sm" x-text="c.name"></a>
                                            <span class="text-[11px] text-on-surface-variant font-mono" x-text="'#' + c.id + ' • ' + (c.template_label || 'Custom')"></span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                                  :class="{
                                                      'bg-secondary/15 text-secondary border border-secondary/30': c.status === 'completed',
                                                      'bg-primary/15 text-primary border border-primary/30 animate-pulse': c.status === 'sending',
                                                      'bg-error/15 text-error border border-error/30': c.status === 'failed',
                                                      'bg-surface-container-highest text-on-surface-variant border border-outline-variant/40': c.status === 'draft'
                                                  }"
                                                  x-text="c.status.toUpperCase()"></span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono uppercase font-bold"
                                                  :class="{
                                                      'bg-primary/10 text-primary border border-primary/20': c.origin === 'manual',
                                                      'bg-secondary/10 text-secondary border border-secondary/20': c.origin === 'api',
                                                      'bg-tertiary/10 text-tertiary border border-tertiary/20': c.origin === 'schedule',
                                                      'bg-surface-container-highest text-on-surface-variant': c.origin === 'resend'
                                                   }"
                                                   x-text="c.origin ? c.origin.toUpperCase() : 'MANUAL'"></span>
                                             <template x-if="c.parent_campaign_id"><a :href="MarbleSend.url('/campaigns/' + c.parent_campaign_id + '/report')" class="block text-[10px] text-primary hover:underline mt-1" x-text="'↩ #' + c.parent_campaign_id"></a></template>
                                         </td>
                                        <td class="px-6 py-4 text-right font-mono text-on-surface">
                                            <span class="text-white font-bold" x-text="c.sent_count"></span> / <span class="text-on-surface-variant" x-text="c.recipient_count"></span>
                                            <template x-if="c.failed_count > 0">
                                                <span class="text-error text-[10px] block" x-text="'(' + c.failed_count + ' failed)'"></span>
                                            </template>
                                        </td>
                                        <td class="px-6 py-4 text-right font-mono">
                                            <template x-if="c.sent_count > 0">
                                                <span class="text-secondary font-semibold" x-text="(c.open_rate || 0) + '%'"></span>
                                            </template>
                                            <template x-if="c.sent_count === 0">
                                                <span class="text-on-surface-variant">—</span>
                                            </template>
                                        </td>
                                        <td class="px-6 py-4 text-right text-[11px] font-mono text-on-surface-variant" x-text="formatDate(c.created_at)"></td>
                                        <td class="px-6 py-4 text-center">
                                            <a :href="MarbleSend.url('/campaigns/' + c.id + '/report')"
                                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-xs font-semibold text-primary border border-outline-variant/60 transition-colors">
                                                <span><?= htmlspecialchars(__('campaigns.history_ui.report'), ENT_QUOTES, 'UTF-8') ?></span>
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </a>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Footer -->
                    <div class="p-4 border-t border-outline-variant/40 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-on-surface-variant">
                        <div>
                            Showing <span class="font-mono text-white font-bold" x-text="((page - 1) * limit) + 1"></span> to <span class="font-mono text-white font-bold" x-text="Math.min(page * limit, total)"></span> of <span class="font-mono text-white font-bold" x-text="total"></span> campaigns
                        </div>
                        <div class="flex items-center gap-2">
                            <button @click="changePage(page - 1)" :disabled="page <= 1"
                                    class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                                Previous
                            </button>
                            <span class="px-2 font-mono text-white" x-text="page + ' / ' + totalPages"></span>
                            <button @click="changePage(page + 1)" :disabled="page >= totalPages"
                                    class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                                Next
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </template>
</div>

<script>
function campaignsHistory() {
    return {
        loading: true,
        error: null,
        items: [],
        total: 0,
        page: 1,
        limit: 15,
        selectedIds: [],
        portfolioStats: null,
        filter: {
            search: '',
            status: 'all',
            origin: 'all',
            date_from: '',
            date_to: '',
        },
        async init() {
            await this.fetchData();
        },
        get totalPages() {
            return Math.max(1, Math.ceil(this.total / this.limit));
        },
        get computedTotalSent() {
            if (this.portfolioStats && this.portfolioStats.total_sent !== undefined) {
                return this.portfolioStats.total_sent;
            }
            return this.items.reduce((acc, i) => acc + (parseInt(i.sent_count, 10) || 0), 0);
        },
        get computedAvgOpenRate() {
            if (this.portfolioStats && this.portfolioStats.avg_open_rate !== undefined) {
                return this.portfolioStats.avg_open_rate;
            }
            const completed = this.items.filter(i => i.sent_count > 0);
            if (completed.length === 0) return 0.0;
            const sum = completed.reduce((acc, i) => acc + (i.open_rate || 0), 0);
            return (sum / completed.length).toFixed(1);
        },
        get computedTotalCampaigns() {
            if (this.portfolioStats && this.portfolioStats.total_campaigns !== undefined) {
                return this.portfolioStats.total_campaigns;
            }
            return this.total;
        },
        get computedFailedRate() {
            if (this.portfolioStats && this.portfolioStats.failed_rate !== undefined) {
                return this.portfolioStats.failed_rate;
            }
            const totalRecipients = this.items.reduce((acc, i) => acc + (parseInt(i.recipient_count, 10) || 0), 0);
            const totalFailed = this.items.reduce((acc, i) => acc + (parseInt(i.failed_count, 10) || 0), 0);
            if (totalRecipients === 0) return 0.0;
            return ((totalFailed / totalRecipients) * 100).toFixed(2);
        },
        get computedActiveSchedules() {
            return (this.portfolioStats && this.portfolioStats.active_schedules_count) || 0;
        },
        get isAllSelected() {
            return this.items.length > 0 && this.items.every(i => this.selectedIds.includes(i.id));
        },
        get hasActiveFilters() {
            return this.filter.search !== '' || this.filter.status !== 'all' || this.filter.origin !== 'all' || this.filter.date_from !== '' || this.filter.date_to !== '';
        },
        toggleSelectAll() {
            if (this.isAllSelected) {
                this.selectedIds = [];
            } else {
                this.selectedIds = this.items.map(i => i.id);
            }
        },
        applyFilters() {
            this.page = 1;
            this.selectedIds = [];
            this.fetchData();
        },
        resetFilters() {
            this.filter.search = '';
            this.filter.status = 'all';
            this.filter.origin = 'all';
            this.filter.date_from = '';
            this.filter.date_to = '';
            this.applyFilters();
        },
        changePage(newPage) {
            if (newPage >= 1 && newPage <= this.totalPages) {
                this.page = newPage;
                this.fetchData();
            }
        },
        async fetchData() {
            this.loading = true;
            this.error = null;
            try {
                let url = '/api/campaigns?page=' + this.page + '&limit=' + this.limit;
                if (this.filter.search) url += '&search=' + encodeURIComponent(this.filter.search);
                if (this.filter.status && this.filter.status !== 'all') url += '&status=' + encodeURIComponent(this.filter.status);
                if (this.filter.origin && this.filter.origin !== 'all') url += '&origin=' + encodeURIComponent(this.filter.origin);
                if (this.filter.date_from) url += '&date_from=' + encodeURIComponent(this.filter.date_from);
                if (this.filter.date_to) url += '&date_to=' + encodeURIComponent(this.filter.date_to);

                const res = await MarbleSend.apiFetch(url);
                this.items = Array.isArray(res.data) ? res.data : (Array.isArray(res) ? res : []);
                this.total = typeof res.total === 'number' ? res.total : (this.items.length);
                this.portfolioStats = res.portfolio_stats || null;
            } catch (err) {
                this.error = err.message || <?= json_encode(__('campaigns.history_msg.failed_to_load_campaigns_history'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.loading = false;
            }
        },
        exportSelectedCsv() {
            const selectedRows = this.selectedIds.length > 0
                ? this.items.filter(i => this.selectedIds.includes(i.id))
                : this.items;

            if (selectedRows.length === 0) return;

            const headers = ['id', 'name', 'template_label', 'status', 'origin', 'recipient_count', 'sent_count', 'failed_count', 'open_rate', 'created_at', 'sent_at'];
            const rows = selectedRows.map(r => [
                r.id,
                r.name || '',
                r.template_label || '',
                r.status,
                r.origin,
                r.recipient_count,
                r.sent_count,
                r.failed_count,
                (r.open_rate || 0) + '%',
                r.created_at,
                r.sent_at || '',
            ]);
            MarbleSend.downloadCsv(`campaigns_portfolio_${Date.now()}.csv`, headers, rows);
        },
        formatDate(isoStr) {
            if (!isoStr) return '—';
            const d = new Date(isoStr);
            return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        }
    };
}
</script>
