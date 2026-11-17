<?php
/**
 * Dashboard Overview.
 * Pure read-only aggregation view of existing metrics across contacts, campaigns, schedules, and worker health.
 */
?>
<div x-data="dashboardOverview()" class="flex flex-col gap-8 max-w-7xl mx-auto">
    <!-- Header & Quick Actions -->
    <div id="dashboard-overview" class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <h1 class="text-white text-3xl md:text-4xl font-bold tracking-tight font-display"><?= htmlspecialchars(__('dashboard.title'), ENT_QUOTES, 'UTF-8') ?></h1>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#dashboard'), ENT_QUOTES, 'UTF-8') ?>"
                   target="_blank"
                   title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                   class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </a>
            </div>
            <p class="text-on-surface-variant text-sm md:text-base"><?= htmlspecialchars(__('dashboard.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/contacts'), ENT_QUOTES, 'UTF-8') ?>"
               class="px-4 py-2.5 rounded-lg border border-outline-variant hover:border-outline text-on-surface text-sm font-medium hover:bg-surface-variant transition-colors flex items-center gap-2">
                <svg class="w-4 h-4 text-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                </svg>
                <span><?= htmlspecialchars(__('dashboard.new_contact'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns'), ENT_QUOTES, 'UTF-8') ?>"
               class="px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold flex items-center gap-2 shadow-lg shadow-primary/20 hover:opacity-95 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span><?= htmlspecialchars(__('dashboard.new_campaign'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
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
        <div class="p-6 rounded-xl bg-error-container/20 border border-error text-on-surface flex flex-col sm:flex-row items-center justify-between gap-4">
            <div>
                <h3 class="font-bold text-error"><?= htmlspecialchars(__('common.error_generic'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="text-sm text-on-surface-variant" x-text="error"></p>
            </div>
            <button @click="fetchStats(selectedPeriod)" class="px-4 py-2 bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm rounded-lg border border-outline-variant font-medium transition-colors">
                <?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?>
            </button>
        </div>
    </template>

    <template x-if="!loading && !error">
        <div class="flex flex-col gap-8">
            <!-- SECTION 1: Email Performance KPI Cards (Sent, Opened, Clicked, Unsubs) -->
            <div id="dashboard-kpi" class="flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant font-mono"><?= htmlspecialchars(__('dashboard.sections.performance'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#dashboard-kpi'), ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank"
                           title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Card 1: Sent -->
                    <div class="bg-surface-container p-6 rounded-xl border border-outline-variant hover:border-primary/50 transition-all group flex flex-col justify-between gap-3 relative overflow-hidden">
                        <div class="flex items-center justify-between text-on-surface-variant">
                            <span class="text-xs font-semibold uppercase tracking-wider"><?= htmlspecialchars(__('dashboard.stats.sent'), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="p-2 rounded-lg bg-surface-container-high text-primary group-hover:bg-primary/15 transition-colors">
                                <svg class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <p class="text-white text-3xl font-mono font-bold leading-none" x-text="stats.total_sent.toLocaleString()">0</p>
                            <div class="flex items-center gap-1.5 mt-2 text-xs text-on-surface-variant">
                                <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span x-text="stats.sent_this_month.toLocaleString() + ' <?= htmlspecialchars(__('dashboard.stats.sent_month', ['count' => '']), ENT_QUOTES, 'UTF-8') ?>'.replace(':count', '')"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: Opened -->
                    <div class="bg-surface-container p-6 rounded-xl border border-outline-variant hover:border-secondary/50 transition-all group flex flex-col justify-between gap-3 relative overflow-hidden">
                        <div class="flex items-center justify-between text-on-surface-variant">
                            <span class="text-xs font-semibold uppercase tracking-wider"><?= htmlspecialchars(__('dashboard.stats.opened'), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold font-mono bg-secondary/15 text-secondary border border-secondary/30"
                                      x-text="stats.open_rate + '% ' + <?= htmlspecialchars(json_encode(__('dashboard.stats.open_rate'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                                <div class="p-2 rounded-lg bg-surface-container-high text-secondary group-hover:bg-secondary/15 transition-colors">
                                    <svg class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div>
                            <p class="text-white text-3xl font-mono font-bold leading-none" x-text="stats.total_opened.toLocaleString()">0</p>
                            <div class="flex items-center gap-1.5 mt-2 text-xs text-on-surface-variant">
                                <svg class="w-3.5 h-3.5 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span x-text="stats.total_opened.toLocaleString() + ' <?= htmlspecialchars(__('dashboard.stats.unique_opens', ['count' => '']), ENT_QUOTES, 'UTF-8') ?>'.replace(':count', '')"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: Clicked -->
                    <div class="bg-surface-container p-6 rounded-xl border border-outline-variant hover:border-tertiary/50 transition-all group flex flex-col justify-between gap-3 relative overflow-hidden">
                        <div class="flex items-center justify-between text-on-surface-variant">
                            <span class="text-xs font-semibold uppercase tracking-wider"><?= htmlspecialchars(__('dashboard.stats.clicked'), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold font-mono bg-tertiary/15 text-tertiary border border-tertiary/30"
                                      x-text="stats.click_rate + '% CTR'"></span>
                                <div class="p-2 rounded-lg bg-surface-container-high text-tertiary group-hover:bg-tertiary/15 transition-colors">
                                    <svg class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div>
                            <p class="text-white text-3xl font-mono font-bold leading-none" x-text="stats.total_clicked.toLocaleString()">0</p>
                            <div class="flex items-center gap-1.5 mt-2 text-xs text-on-surface-variant">
                                <svg class="w-3.5 h-3.5 text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                </svg>
                                <span x-text="stats.total_clicked.toLocaleString() + ' <?= htmlspecialchars(__('dashboard.stats.unique_clicks', ['count' => '']), ENT_QUOTES, 'UTF-8') ?>'.replace(':count', '')"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Card 4: Unsubs -->
                    <div class="bg-surface-container p-6 rounded-xl border border-outline-variant hover:border-error/50 transition-all group flex flex-col justify-between gap-3 relative overflow-hidden">
                        <div class="flex items-center justify-between text-on-surface-variant">
                            <span class="text-xs font-semibold uppercase tracking-wider"><?= htmlspecialchars(__('dashboard.stats.unsubs'), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold font-mono bg-error/15 text-error border border-error/30"
                                      x-text="stats.unsub_rate + '% ' + <?= htmlspecialchars(json_encode(__('dashboard.stats.unsub_rate'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                                <div class="p-2 rounded-lg bg-surface-container-high text-error group-hover:bg-error/15 transition-colors">
                                    <svg class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 7a4 4 0 11-8 0 4 4 0 018 0zM9 14a6 6 0 00-6 6v1h12v-1a6 6 0 00-6-6zM21 12h-6"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div>
                            <p class="text-white text-3xl font-mono font-bold leading-none" x-text="stats.unsubscribed_contacts.toLocaleString()">0</p>
                            <div class="flex items-center gap-1.5 mt-2 text-xs text-on-surface-variant">
                                <span x-text="stats.unsubscribed_contacts.toLocaleString() + ' <?= htmlspecialchars(__('dashboard.stats.unsub_audience'), ENT_QUOTES, 'UTF-8') ?>'"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 2: Audience & Operations Overview Cards -->
            <div id="dashboard-operations" class="flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant font-mono"><?= htmlspecialchars(__('dashboard.sections.operations'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#dashboard-operations'), ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank"
                           title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Card 1: Active Contacts -->
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/contacts'), ENT_QUOTES, 'UTF-8') ?>"
                       class="bg-surface-container p-6 rounded-xl border border-outline-variant flex flex-col justify-between gap-3 hover:border-primary/50 transition-all group">
                        <div class="flex items-center justify-between text-on-surface-variant">
                            <span class="text-xs font-semibold uppercase tracking-wider"><?= htmlspecialchars(__('dashboard.stats.active_contacts'), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="p-2 rounded-lg bg-surface-container-high group-hover:bg-primary/15 transition-colors">
                                <svg class="w-5 h-5 text-primary group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <p class="text-white text-3xl font-mono font-bold leading-none" x-text="stats.active_contacts.toLocaleString()">0</p>
                            <div class="flex items-center gap-1 mt-2 text-xs text-on-surface-variant">
                                <span x-text="'/ ' + stats.total_contacts.toLocaleString() + ' <?= htmlspecialchars(__('dashboard.stats.total_contacts'), ENT_QUOTES, 'UTF-8') ?>'"></span>
                            </div>
                        </div>
                    </a>

                    <!-- Card 2: Campaigns Month -->
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns/history'), ENT_QUOTES, 'UTF-8') ?>"
                       class="bg-surface-container p-6 rounded-xl border border-outline-variant flex flex-col justify-between gap-3 hover:border-primary/50 transition-all group">
                        <div class="flex items-center justify-between text-on-surface-variant">
                            <span class="text-xs font-semibold uppercase tracking-wider"><?= htmlspecialchars(__('dashboard.stats.campaigns_month'), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="p-2 rounded-lg bg-surface-container-high group-hover:bg-secondary/15 transition-colors">
                                <svg class="w-5 h-5 text-secondary group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <p class="text-white text-3xl font-mono font-bold leading-none" x-text="stats.campaigns_this_month.toLocaleString()">0</p>
                            <div class="flex items-center gap-1 mt-2 text-secondary text-xs font-medium">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span x-text="stats.total_campaigns + ' total'"></span>
                            </div>
                        </div>
                    </a>

                    <!-- Card 3: Next Schedule -->
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/schedules'), ENT_QUOTES, 'UTF-8') ?>"
                       class="bg-surface-container p-6 rounded-xl border border-outline-variant flex flex-col justify-between gap-3 hover:border-primary/50 transition-all group">
                        <div class="flex items-center justify-between text-on-surface-variant">
                            <span class="text-xs font-semibold uppercase tracking-wider"><?= htmlspecialchars(__('dashboard.stats.next_schedule'), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="p-2 rounded-lg bg-surface-container-high group-hover:bg-tertiary/15 transition-colors">
                                <svg class="w-5 h-5 text-tertiary group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <template x-if="stats.next_schedule">
                                <div>
                                    <p class="text-white text-base font-bold truncate leading-tight mb-1" x-text="stats.next_schedule.name"></p>
                                    <span class="text-xs font-mono text-tertiary truncate block" x-text="formatDate(stats.next_schedule.next_run_at)"></span>
                                </div>
                            </template>
                            <template x-if="!stats.next_schedule">
                                <div>
                                    <p class="text-white text-lg font-mono font-medium leading-none mb-1">—</p>
                                    <span class="text-xs text-on-surface-variant italic"><?= htmlspecialchars(__('dashboard.stats.no_schedule'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </template>
                        </div>
                    </a>

                    <!-- Card 4: Worker Status -->
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/settings'), ENT_QUOTES, 'UTF-8') ?>"
                       class="bg-surface-container p-6 rounded-xl border border-outline-variant flex flex-col justify-between gap-3 hover:border-primary/50 transition-all group">
                        <div class="flex items-center justify-between text-on-surface-variant">
                            <span class="text-xs font-semibold uppercase tracking-wider"><?= htmlspecialchars(__('dashboard.stats.worker_status'), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="p-2 rounded-lg bg-surface-container-high group-hover:bg-primary/15 transition-colors">
                                <svg class="w-5 h-5" :class="stats.worker_active ? 'text-secondary' : 'text-error'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full" :class="stats.worker_active ? 'bg-secondary animate-pulse' : 'bg-error'"></span>
                                <span class="text-2xl font-bold font-mono" :class="stats.worker_active ? 'text-secondary' : 'text-error'"
                                      x-text="stats.worker_active ? <?= htmlspecialchars(json_encode(__('dashboard.stats.worker_active'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('dashboard.stats.worker_inactive'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                            </div>
                            <span class="text-xs text-on-surface-variant mt-2 block" x-text="stats.worker_active ? <?= htmlspecialchars(json_encode(__('dashboard.msg.cron_active_every_minute'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('dashboard.msg.cron_not_detected'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                        </div>
                    </a>
                </div>
            </div>

            <!-- SECTION 3: Middle Area (Campaign Growth Visualizer + Recent Activity) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left: Dynamic Real Campaign Sending Volume Visualizer (Col-span 2) -->
                <div id="dashboard-growth-chart" class="lg:col-span-2 bg-surface-container rounded-xl border border-outline-variant p-6 flex flex-col justify-between relative overflow-hidden">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6 relative z-10">
                        <div class="flex items-center gap-2.5">
                            <div class="p-2 rounded-lg bg-primary/10 text-primary">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                                </svg>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-white font-bold text-lg leading-tight"><?= htmlspecialchars(__('dashboard.campaign_growth'), ENT_QUOTES, 'UTF-8') ?></h3>
                                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#dashboard-growth-chart'), ENT_QUOTES, 'UTF-8') ?>"
                                       target="_blank"
                                       title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                                       class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </a>
                                </div>
                                <p class="text-xs text-on-surface-variant font-mono mt-0.5"
                                   x-text="stats.chart.total_sent + ' <?= htmlspecialchars(__('dashboard.chart.sent'), ENT_QUOTES, 'UTF-8') ?> · ' + stats.chart.total_opened + ' <?= htmlspecialchars(__('dashboard.chart.opened'), ENT_QUOTES, 'UTF-8') ?>'"></p>
                            </div>
                        </div>
                        <select x-model="selectedPeriod" @change="changePeriod()"
                                class="bg-surface-container-high text-on-surface text-xs rounded-lg border border-outline-variant py-1.5 px-3 focus:outline-none focus:border-primary">
                            <option value="7d"><?= htmlspecialchars(__('dashboard.growth_timeframe.7d'), ENT_QUOTES, 'UTF-8') ?></option>
                            <option value="30d"><?= htmlspecialchars(__('dashboard.growth_timeframe.30d'), ENT_QUOTES, 'UTF-8') ?></option>
                            <option value="90d"><?= htmlspecialchars(__('dashboard.growth_timeframe.90d'), ENT_QUOTES, 'UTF-8') ?></option>
                            <option value="ytd"><?= htmlspecialchars(__('dashboard.growth_timeframe.ytd'), ENT_QUOTES, 'UTF-8') ?></option>
                        </select>
                    </div>

                    <!-- Dynamic Real Visual Growth Bars -->
                    <div class="h-56 w-full flex items-end justify-between px-2 gap-1.5 sm:gap-2 my-4 relative">
                        <!-- Horizontal Grid Lines -->
                        <div class="absolute inset-0 flex flex-col justify-between pointer-events-none opacity-15">
                            <div class="border-b border-outline-variant w-full"></div>
                            <div class="border-b border-outline-variant w-full"></div>
                            <div class="border-b border-outline-variant w-full"></div>
                            <div class="border-b border-outline-variant w-full"></div>
                        </div>

                        <!-- Empty state if 0 emails in timeframe -->
                        <template x-if="stats.chart.total_sent === 0">
                            <div class="absolute inset-0 flex flex-col items-center justify-center text-center z-10">
                                <svg class="w-8 h-8 text-on-surface-variant/40 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                </svg>
                                <p class="text-xs text-on-surface-variant font-mono"><?= htmlspecialchars(__('dashboard.chart.no_data'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </template>

                        <!-- Dynamic bars per point -->
                        <template x-for="(pt, idx) in stats.chart.points" :key="pt.date + idx">
                            <div class="flex-1 bg-primary/20 hover:bg-primary/50 rounded-t transition-all duration-300 group relative flex flex-col justify-end"
                                 :style="'height: ' + (pt.sent > 0 ? pt.height_pct : 4) + '%'">
                                <!-- Interactive Hover Tooltip -->
                                <div class="opacity-0 group-hover:opacity-100 pointer-events-none absolute -top-14 left-1/2 -translate-x-1/2 bg-surface-container-highest border border-outline-variant px-2.5 py-1.5 rounded-lg shadow-xl text-[11px] font-mono text-white transition-opacity whitespace-nowrap z-30 flex flex-col items-center">
                                    <span class="font-bold" x-text="pt.label"></span>
                                    <span class="text-primary" x-text="<?= htmlspecialchars(json_encode(__('dashboard.msg.sent_opened'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':sent', pt.sent).replace(':opened', pt.opened)"></span>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Timeline Markers dynamically showing start, mid, end -->
                    <div class="flex justify-between text-[11px] font-mono text-on-surface-variant uppercase tracking-widest pt-4 border-t border-outline-variant/50">
                        <span x-text="stats.chart.points.length > 0 ? stats.chart.points[0].label : 'START'"></span>
                        <span x-text="stats.chart.points.length > 1 ? stats.chart.points[Math.floor(stats.chart.points.length / 2)].label : ''"></span>
                        <span x-text="stats.chart.points.length > 0 ? stats.chart.points[stats.chart.points.length - 1].label : 'NOW'"></span>
                    </div>
                </div>

                <!-- Right: Recent Activity Feed (Col-span 1) -->
                <div id="dashboard-activity-feed" class="lg:col-span-1 bg-surface-container rounded-xl border border-outline-variant p-6 flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-2">
                            <h3 class="text-white font-bold text-lg"><?= htmlspecialchars(__('dashboard.recent_activity'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#dashboard-activity-feed'), ENT_QUOTES, 'UTF-8') ?>"
                               target="_blank"
                               title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                               class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </a>
                        </div>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns/history'), ENT_QUOTES, 'UTF-8') ?>"
                           class="text-xs text-primary font-semibold hover:underline"><?= htmlspecialchars(__('dashboard.view_all_campaigns'), ENT_QUOTES, 'UTF-8') ?></a>
                    </div>

                    <div class="flex flex-col gap-4 flex-1 justify-center">
                        <template x-if="stats.recent_campaigns.length === 0">
                            <div class="py-8 text-center text-xs text-on-surface-variant italic">
                                <?= htmlspecialchars(__('dashboard.empty_state.text'), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </template>

                        <template x-for="c in stats.recent_campaigns.slice(0, 4)" :key="c.id">
                            <div @click="window.location.href = MarbleSend.url('/campaigns/' + c.id + '/report')"
                                 class="flex items-start gap-3.5 p-2 rounded-lg hover:bg-surface-container-high transition-colors cursor-pointer group">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center shrink-0"
                                     :class="{
                                         'bg-secondary/15 text-secondary': c.status === 'completed',
                                         'bg-primary/15 text-primary animate-pulse': c.status === 'sending',
                                         'bg-error/15 text-error': c.status === 'failed',
                                         'bg-surface-variant text-on-surface-variant': c.status === 'draft'
                                     }">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                    </svg>
                                </div>
                                <div class="flex flex-col overflow-hidden min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-white group-hover:text-primary transition-colors truncate" x-text="c.name"></p>
                                    <p class="text-xs text-on-surface-variant truncate"
                                       x-text="(c.opened_count > 0 ? <?= htmlspecialchars(json_encode(__('dashboard.msg.sent_open_rate'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':sent', c.sent_count).replace(':rate', c.open_rate) : <?= htmlspecialchars(json_encode(__('dashboard.msg.sent_only'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':sent', c.sent_count)) + formatDate(c.created_at)"></p>
                                </div>
                            </div>
                        </template>

                        <!-- System Heartbeat Activity Item -->
                        <div class="flex items-start gap-3.5 p-2 rounded-lg bg-surface-container-low/50">
                            <div class="w-8 h-8 rounded-full bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                            </div>
                            <div class="flex flex-col overflow-hidden min-w-0">
                                <p class="text-sm font-semibold text-white truncate"><?= htmlspecialchars(__('dashboard.stats.worker_status'), ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="text-xs text-on-surface-variant truncate" x-text="stats.worker_active ? <?= htmlspecialchars(json_encode(__('dashboard.msg.cron_active_every_minute'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('dashboard.msg.cron_not_detected'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 4: Deliverability Health Banner -->
            <div id="dashboard-deliverability-banner" class="p-5 rounded-xl bg-surface-container border border-outline-variant/60 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="p-2.5 rounded-lg bg-primary/10 text-primary shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="text-sm font-semibold text-white"><?= htmlspecialchars(__('dashboard.deliverability.title'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-full"
                                  :class="stats.smtp_count > 0 ? 'bg-secondary/15 text-secondary border border-secondary/30' : 'bg-error/15 text-error border border-error/30'"
                                  x-text="stats.smtp_count > 0 ? stats.smtp_count + ' SMTP Ready' : 'SMTP Missing'"></span>
                            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#dashboard-deliverability-banner'), ENT_QUOTES, 'UTF-8') ?>"
                               target="_blank"
                               title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                               class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </a>
                        </div>
                        <p class="text-xs text-on-surface-variant mt-0.5"
                           x-text="stats.smtp_count > 0 ? <?= htmlspecialchars(json_encode(__('dashboard.deliverability.configured', ['count' => '']), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', stats.smtp_count) : <?= htmlspecialchars(json_encode(__('dashboard.deliverability.unconfigured'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></p>
                    </div>
                </div>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/settings'), ENT_QUOTES, 'UTF-8') ?>"
                   class="text-xs text-primary font-semibold hover:underline whitespace-nowrap flex items-center gap-1">
                    <span><?= htmlspecialchars(__('dashboard.deliverability.link'), ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            </div>

            <!-- SECTION 5: Recent Activity / Campaign History -->
            <div id="dashboard-recent-activity" class="rounded-xl bg-surface-container border border-outline-variant overflow-hidden">
                <div class="p-5 border-b border-outline-variant/60 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-white"><?= htmlspecialchars(__('dashboard.recent_activity'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#dashboard-recent-activity'), ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank"
                           title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns/history'), ENT_QUOTES, 'UTF-8') ?>"
                       class="text-xs text-primary font-semibold hover:underline">
                        <?= htmlspecialchars(__('dashboard.view_all_campaigns'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </div>

                <template x-if="stats.recent_campaigns.length === 0">
                    <div class="p-12 text-center flex flex-col items-center gap-3">
                        <div class="p-3.5 rounded-full bg-surface-container-high text-on-surface-variant mb-1">
                            <svg class="w-8 h-8 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <h3 class="text-base font-bold text-white"><?= htmlspecialchars(__('dashboard.empty_state.heading'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="text-sm text-on-surface-variant max-w-sm"><?= htmlspecialchars(__('dashboard.empty_state.text'), ENT_QUOTES, 'UTF-8') ?></p>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns'), ENT_QUOTES, 'UTF-8') ?>"
                           class="mt-2 px-4 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-semibold text-sm shadow-md transition-colors">
                            <?= htmlspecialchars(__('dashboard.empty_state.cta'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </div>
                </template>

                <template x-if="stats.recent_campaigns.length > 0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface-container-low text-xs uppercase text-on-surface-variant font-mono">
                                <tr>
                                    <th class="px-5 py-3.5 font-medium"><?= htmlspecialchars(__('campaign_report.misc.campaign'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="px-5 py-3.5 font-medium"><?= htmlspecialchars(__('campaign_report.table.status'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="px-5 py-3.5 font-medium"><?= htmlspecialchars(__('campaigns.history.col_origin'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="px-5 py-3.5 font-medium text-right"><?= htmlspecialchars(__('dashboard.ui.recipients_sent'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="px-5 py-3.5 font-medium text-right"><?= htmlspecialchars(__('schedules.tip.cat_engagement'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th class="px-5 py-3.5 font-medium text-right"><?= htmlspecialchars(__('dashboard.ui.date'), ENT_QUOTES, 'UTF-8') ?></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/30">
                                <template x-for="c in stats.recent_campaigns" :key="c.id">
                                    <tr @click="window.location.href = MarbleSend.url('/campaigns/' + c.id + '/report')"
                                        class="hover:bg-surface-container-high/60 cursor-pointer transition-colors">
                                        <td class="px-5 py-4 font-medium text-on-surface">
                                            <span class="hover:text-primary transition-colors text-white font-medium block truncate max-w-xs" x-text="c.name"></span>
                                        </td>
                                        <td class="px-5 py-4">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                                  :class="{
                                                      'bg-secondary/15 text-secondary border border-secondary/30': c.status === 'completed',
                                                      'bg-primary/15 text-primary border border-primary/30 animate-pulse': c.status === 'sending',
                                                      'bg-error/15 text-error border border-error/30': c.status === 'failed',
                                                      'bg-surface-container-highest text-on-surface-variant': c.status === 'draft'
                                                  }"
                                                  x-text="c.status.toUpperCase()"></span>
                                        </td>
                                        <td class="px-5 py-4 text-xs font-mono text-on-surface-variant" x-text="c.origin.toUpperCase()"></td>
                                        <td class="px-5 py-4 text-right font-mono text-on-surface">
                                            <span x-text="c.sent_count"></span> / <span class="text-on-surface-variant" x-text="c.recipient_count"></span>
                                        </td>
                                        <td class="px-5 py-4 text-right font-mono text-xs">
                                            <template x-if="c.sent_count > 0">
                                                <span class="text-secondary font-semibold" x-text="c.open_rate + '% open'"></span>
                                            </template>
                                            <template x-if="c.sent_count === 0">
                                                <span class="text-on-surface-variant">—</span>
                                            </template>
                                        </td>
                                        <td class="px-5 py-4 text-right text-xs font-mono text-on-surface-variant" x-text="formatDate(c.created_at)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </template>
            </div>

            <!-- SECTION 6: Automation & Audience Quick Highlights -->
            <div id="dashboard-quick-shortcuts" class="flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant font-mono"><?= htmlspecialchars(__('dashboard.sections.shortcuts'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#dashboard-quick-shortcuts'), ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank"
                           title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Highlight 1: Automation Flow -->
                <div class="group relative bg-surface-container-high p-6 rounded-2xl border border-outline-variant overflow-hidden hover:border-primary/50 transition-all flex flex-col justify-between">
                    <div class="relative z-10">
                        <div class="flex items-center gap-2.5 text-primary mb-3">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <h3 class="text-white text-lg font-bold"><?= htmlspecialchars(__('dashboard.automate_flow.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        </div>
                        <p class="text-on-surface-variant text-sm max-w-sm mb-5 leading-relaxed"><?= htmlspecialchars(__('dashboard.automate_flow.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/schedules'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center gap-2 bg-surface-bright hover:bg-white hover:text-black text-white px-4 py-2 rounded-lg font-semibold text-xs transition-colors border border-outline-variant">
                            <span><?= htmlspecialchars(__('dashboard.automate_flow.cta'), ENT_QUOTES, 'UTF-8') ?></span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                    <div class="absolute -right-8 -bottom-8 opacity-5 group-hover:opacity-10 text-primary transition-opacity pointer-events-none">
                        <svg class="w-44 h-44" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>

                <!-- Highlight 2: Audience & Contacts -->
                <div class="group relative bg-surface-container-high p-6 rounded-2xl border border-outline-variant overflow-hidden hover:border-secondary/50 transition-all flex flex-col justify-between">
                    <div class="relative z-10">
                        <div class="flex items-center gap-2.5 text-secondary mb-3">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <h3 class="text-white text-lg font-bold"><?= htmlspecialchars(__('dashboard.audience_growth.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        </div>
                        <p class="text-on-surface-variant text-sm max-w-sm mb-5 leading-relaxed"><?= htmlspecialchars(__('dashboard.audience_growth.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/contacts'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center gap-2 bg-surface-bright hover:bg-secondary hover:text-on-secondary text-white px-4 py-2 rounded-lg font-semibold text-xs transition-colors border border-outline-variant">
                            <span><?= htmlspecialchars(__('dashboard.audience_growth.cta'), ENT_QUOTES, 'UTF-8') ?></span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                    <div class="absolute -right-8 -bottom-8 opacity-5 group-hover:opacity-10 text-secondary transition-opacity pointer-events-none">
                        <svg class="w-44 h-44" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </template>
</div>

<script>
function dashboardOverview() {
    return {
        loading: true,
        error: null,
        selectedPeriod: '30d',
        stats: {
            active_contacts: 0,
            total_contacts: 0,
            unsubscribed_contacts: 0,
            suppressed_contacts: 0,
            total_sent: 0,
            sent_this_month: 0,
            total_opened: 0,
            total_clicked: 0,
            open_rate: 0.0,
            click_rate: 0.0,
            unsub_rate: 0.0,
            campaigns_this_month: 0,
            total_campaigns: 0,
            next_schedule: null,
            worker_active: false,
            worker_last_run: null,
            smtp_count: 0,
            has_default_smtp: false,
            recent_campaigns: [],
            chart: {
                period: '30d',
                max_sent: 0,
                total_sent: 0,
                total_opened: 0,
                points: []
            }
        },
        async init() {
            await this.fetchStats(this.selectedPeriod);
        },
        async fetchStats(period = '30d') {
            this.loading = true;
            this.error = null;
            try {
                const res = await MarbleSend.apiFetch('/api/dashboard/stats?period=' + encodeURIComponent(period));
                this.stats = res && res.data !== undefined ? res.data : res;
            } catch (err) {
                this.error = err.message || <?= json_encode(__('dashboard.msg.failed_to_load_dashboard_data'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.loading = false;
            }
        },
        async changePeriod() {
            await this.fetchStats(this.selectedPeriod);
        },
        formatDate(isoStr) {
            if (!isoStr) return '—';
            const d = new Date(isoStr);
            return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
        }
    };
}
</script>


