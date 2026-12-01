<?php
/**
 * Campaign Manager.
 *
 * Layout:
 * 1. Live Campaign Monitor Banner — Appears when a broadcast is actively sending or recently queued/completed,
 *    with segmented progress bar, 4-col stat grid, and real-time Recent Events log.
 * 2. 2-Column Split:
 *    - Left Column (2/7): Select Recipients with Tag filter, Search, Select All + count badge, scrollable contact list, pagination.
 *    - Right Column (5/7): Compose Campaign with aesthetic Raw HTML editor & Live Preview (Split / Code / Preview modes,
 *      device viewport toggles, theme-matched background #0b0e15, line gutter, placeholder cheat-sheet, UTM accordion, footer).
 * 3. Campaign History Table at bottom with real metrics and report links.
 */
?>
<style>
    .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #64748b; border-radius: 10px; }
    .glow-blue { box-shadow: 0 0 15px -3px rgba(173, 198, 255, 0.25); }
    .glow-green { box-shadow: 0 0 15px -3px rgba(78, 222, 163, 0.25); }
    
    /* Form controls in Dark Mode */
    html.dark select,
    html.dark input[type="text"],
    html.dark input[type="email"],
    html.dark input[type="number"] {
        background-color: #191b23 !important;
        color: #e1e2ec !important;
        border-color: #424754 !important;
    }
    html.dark select option {
        background-color: #191b23 !important;
        color: #e1e2ec !important;
    }
    html.dark select:focus,
    html.dark input:focus {
        border-color: #adc6ff !important;
        outline: none !important;
        box-shadow: 0 0 0 1px #adc6ff !important;
    }

    /* Form controls in Light Mode */
    html.light select,
    html.light input[type="text"],
    html.light input[type="email"],
    html.light input[type="number"] {
        background-color: #ffffff !important;
        color: #0f172a !important;
        border-color: #cbd5e1 !important;
    }
    html.light select option {
        background-color: #ffffff !important;
        color: #0f172a !important;
    }
    html.light select:focus,
    html.light input:focus {
        border-color: #005ac2 !important;
        outline: none !important;
        box-shadow: 0 0 0 1px #005ac2 !important;
    }
    
    /* Code Editor Specific Styles — Dark Mode */
    html.dark .editor-container-bg {
        background-color: #0b0e15 !important;
        color: #e1e2ec !important;
    }
    html.dark .editor-toolbar-bg {
        background-color: #13161f !important;
        border-color: rgba(66, 71, 84, 0.6) !important;
        color: #8c909f !important;
    }
    html.dark .editor-gutter-dark {
        background-color: #13161f !important;
        color: #8c909f !important;
        border-right: 1px solid #424754 !important;
    }
    html.dark textarea.editor-textarea,
    html.dark .editor-textarea {
        tab-size: 2 !important;
        -moz-tab-size: 2 !important;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace !important;
        background-color: #0b0e15 !important;
        color: #e1e2ec !important;
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
        caret-color: #adc6ff !important;
    }
    html.dark textarea.editor-textarea::selection {
        background-color: #4d8eff !important;
        color: #ffffff !important;
    }

    /* Code Editor Specific Styles — Light Mode */
    html.light .editor-container-bg {
        background-color: #f8fafc !important;
        color: #0f172a !important;
    }
    html.light .editor-toolbar-bg {
        background-color: #f1f5f9 !important;
        border-color: #e2e8f0 !important;
        color: #64748b !important;
    }
    html.light .editor-gutter-dark {
        background-color: #f1f5f9 !important;
        color: #64748b !important;
        border-right: 1px solid #e2e8f0 !important;
    }
    html.light textarea.editor-textarea,
    html.light .editor-textarea {
        tab-size: 2 !important;
        -moz-tab-size: 2 !important;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace !important;
        background-color: #f8fafc !important;
        color: #0f172a !important;
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
        caret-color: #005ac2 !important;
    }
    html.light textarea.editor-textarea::selection {
        background-color: #b9d5ff !important;
        color: #00285d !important;
    }

    @keyframes spin-slow { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
    .animate-spin-custom { animation: spin-slow 2s linear infinite; }
</style>

<div x-data="campaignManager()" class="flex flex-col gap-6 max-w-[1440px] mx-auto">

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- SCREEN HEADER & QUICK ACTIONS                           -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-2xl sm:text-3xl font-bold font-display text-white tracking-tight"><?= htmlspecialchars(__('campaigns.title'), ENT_QUOTES, 'UTF-8') ?></h1>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns'), ENT_QUOTES, 'UTF-8') ?>"
                   target="_blank"
                   title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                   class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </a>
            </div>
            <p class="text-xs sm:text-sm text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('campaigns.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="flex items-center gap-3 flex-wrap">
            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns/report'), ENT_QUOTES, 'UTF-8') ?>"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant hover:border-secondary/50 transition-all shadow-sm">
                <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span><?= htmlspecialchars(__('campaigns.report_analysis_btn'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>

            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns/history'), ENT_QUOTES, 'UTF-8') ?>"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant hover:border-primary/50 transition-all shadow-sm">
                <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span><?= htmlspecialchars(__('campaigns.list_btn'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="px-1.5 py-0.5 rounded-full bg-primary/20 text-primary text-[10px] font-mono font-bold" x-text="recentHistory.length"></span>
            </a>

            <button type="button" @click="resetForm()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-surface-container-high hover:bg-surface-bright text-on-surface-variant hover:text-white text-xs font-semibold border border-outline-variant transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span><?= htmlspecialchars(__('campaigns.reset_btn'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 1. CAMPAIGN MONITOR BANNER (Active & Live Broadcasts)    -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <section id="campaigns-live-monitor"
             x-show="currentMonitor.visible"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-300"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             class="bg-surface-container-low border border-outline-variant rounded-xl p-5 overflow-hidden relative shadow-lg">
            <div class="flex flex-col lg:flex-row gap-6 relative z-10">
                <!-- Left Side: Campaign Progress & 4-Column Stat Grid -->
                <div class="flex-1 space-y-4">
                    <!-- Header: Campaign Name, Status Badge, Completion % -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <h3 class="text-xl font-bold text-white tracking-tight" x-text="currentMonitor.name"></h3>
                            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns-live-monitor'), ENT_QUOTES, 'UTF-8') ?>"
                               target="_blank"
                               title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                               class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </a>
                            <span class="flex items-center gap-1.5 px-3 py-0.5 text-xs font-bold rounded-full border uppercase"
                                  :class="{
                                      'bg-secondary-container/20 text-secondary border-secondary/30': currentMonitor.status === 'sending',
                                      'bg-primary-container/20 text-primary border-primary/30': currentMonitor.status === 'completed',
                                      'bg-error-container/20 text-error border-error/30': currentMonitor.status === 'failed',
                                      'bg-surface-container-highest text-on-surface-variant border-outline-variant': currentMonitor.status === 'idle' || currentMonitor.status === 'draft'
                                  }">
                                <template x-if="currentMonitor.status === 'sending'">
                                    <svg class="w-3.5 h-3.5 animate-spin-custom" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                </template>
                                <template x-if="currentMonitor.status === 'completed'">
                                    <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </template>
                                <span x-text="campaignStatusLabels[currentMonitor.status] || campaignStatusLabels.ready"></span>
                            </span>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-4 text-left sm:text-right">
                            <div>
                                <p class="text-2xl sm:text-3xl font-mono font-bold text-primary">
                                    <span x-text="calcPercent(currentMonitor.counts.sent, currentMonitor.recipientCount)"></span>%
                                    <span class="text-xs font-normal text-outline font-sans"><?= htmlspecialchars(__('campaigns.monitor.complete_suffix'), ENT_QUOTES, 'UTF-8') ?></span>
                                </p>
                                <p class="text-xs font-mono text-outline"
                                   x-text="<?= htmlspecialchars(json_encode(__('campaigns.monitor.emails_progress'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':sent', (currentMonitor.counts.sent || 0).toLocaleString()).replace(':total', (currentMonitor.recipientCount || 0).toLocaleString())"></p>
                            </div>
                            <button type="button" @click="dismissMonitor()" class="text-on-surface-variant/60 hover:text-white transition-colors p-1.5 rounded-lg hover:bg-surface-container-high" title="<?= htmlspecialchars(__('common.cancel') ?: 'Close', ENT_QUOTES, 'UTF-8') ?>">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    <!-- Worker Warning (if cron/worker not running) -->
                    <template x-if="currentMonitor.workerWarning">
                        <div class="p-2.5 rounded-lg bg-error-container/15 border border-error/40 text-error text-xs flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <span><?= htmlspecialchars(__('campaigns.monitor.worker_warning'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </template>

                    <!-- Segmented Progress Bar (h-3 rounded-full flex overflow-hidden) -->
                    <div class="h-3 w-full bg-surface-container-highest rounded-full flex overflow-hidden shadow-inner">
                        <div class="h-full bg-secondary-container transition-all duration-500"
                             :style="'width:' + calcPercent(currentMonitor.counts.sent, currentMonitor.recipientCount) + '%'"
                             :title="<?= htmlspecialchars(json_encode(__('campaigns.monitor.tooltip_sent'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', currentMonitor.counts.sent || 0)"></div>
                        <div class="h-full bg-tertiary-container/60 transition-all duration-500"
                             :style="'width:' + calcPercent(currentMonitor.counts.processing, currentMonitor.recipientCount) + '%'"
                             :title="<?= htmlspecialchars(json_encode(__('campaigns.monitor.tooltip_processing'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', currentMonitor.counts.processing || 0)"></div>
                        <div class="h-full bg-error-container transition-all duration-500"
                             :style="'width:' + calcPercent(currentMonitor.counts.failed, currentMonitor.recipientCount) + '%'"
                             :title="<?= htmlspecialchars(json_encode(__('campaigns.monitor.tooltip_failed'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', currentMonitor.counts.failed || 0)"></div>
                        <div class="h-full bg-outline-variant transition-all duration-500"
                             :style="'width:' + calcPercent(currentMonitor.counts.pending, currentMonitor.recipientCount) + '%'"
                             :title="<?= htmlspecialchars(json_encode(__('campaigns.monitor.tooltip_queued'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', currentMonitor.counts.pending || 0)"></div>
                    </div>

                    <!-- 4-Column Numeric Stat Grid (Queued, Processing, Success, Failed) -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
                        <div class="bg-surface-container p-3 rounded-lg border border-outline-variant">
                            <p class="text-[11px] text-outline uppercase tracking-wider font-semibold mb-1"><?= htmlspecialchars(__('campaigns.stat_queued'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-xl font-mono font-bold text-white" x-text="(currentMonitor.counts.pending || 0).toLocaleString()"></p>
                        </div>
                        <div class="bg-surface-container p-3 rounded-lg border border-outline-variant">
                            <p class="text-[11px] text-outline uppercase tracking-wider font-semibold mb-1"><?= htmlspecialchars(__('campaigns.stat_processing'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-xl font-mono font-bold text-tertiary" x-text="(currentMonitor.counts.processing || 0).toLocaleString()"></p>
                        </div>
                        <div class="bg-surface-container p-3 rounded-lg border border-outline-variant">
                            <p class="text-[11px] text-outline uppercase tracking-wider font-semibold mb-1"><?= htmlspecialchars(__('campaigns.stat_success'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-xl font-mono font-bold text-secondary" x-text="(currentMonitor.counts.sent || 0).toLocaleString()"></p>
                        </div>
                        <div class="bg-surface-container p-3 rounded-lg border border-outline-variant">
                            <p class="text-[11px] text-outline uppercase tracking-wider font-semibold mb-1"><?= htmlspecialchars(__('campaigns.stat_failed'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-xl font-mono font-bold text-error" x-text="(currentMonitor.counts.failed || 0).toLocaleString()"></p>
                        </div>
                    </div>

                    <!-- Live A/B Split Test Status Banner -->
                    <template x-if="currentMonitor.abTest && currentMonitor.abTest.enabled">
                        <div class="p-3 rounded-lg bg-secondary/10 border border-secondary/30 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-secondary/20 text-secondary border border-secondary/30">
                                    <?= htmlspecialchars(__('campaigns.ab_test.badge_active'), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <div class="text-xs text-on-surface">
                                    <span class="font-bold text-secondary" x-text="currentMonitor.abTest.status === 'testing' ? <?= htmlspecialchars(json_encode(__('campaigns.ab_test.status_testing'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : (currentMonitor.abTest.status === 'winner_selected' ? <?= htmlspecialchars(json_encode(__('campaigns.ab_test.status_winner_selected'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : (currentMonitor.abTest.status === 'cancelled_paused_license' ? <?= htmlspecialchars(json_encode(__('campaigns.ab_test.status_cancelled'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaigns.ab_test.status_completed'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>))"></span>
                                    <template x-if="currentMonitor.abTest.winner_variant">
                                        <span class="ml-1 text-on-surface-variant font-medium" x-text="'(' + <?= htmlspecialchars(json_encode(__('campaigns.ab_test.winner_variant_prefix'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':variant', currentMonitor.abTest.winner_variant) + ')'"></span>
                                    </template>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 text-xs font-mono">
                                <template x-if="currentMonitor.abStats && currentMonitor.abStats.variants">
                                    <div class="flex items-center gap-2">
                                        <span class="text-primary font-bold">A: <span x-text="(currentMonitor.abStats.variants.A.openRate * 100).toFixed(1) + '%'"></span></span>
                                        <span class="text-outline-variant">|</span>
                                        <span class="text-secondary font-bold">B: <span x-text="(currentMonitor.abStats.variants.B.openRate * 100).toFixed(1) + '%'"></span></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Right Side: Recent Events Mini Log (Recent Events / Real-time failures) -->
                <div class="w-full lg:w-80 bg-surface-container-highest/50 rounded-lg border border-outline-variant p-3.5 flex flex-col justify-between">
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-widest text-outline mb-2.5 flex items-center justify-between">
                            <span><?= htmlspecialchars(__('campaigns.monitor.recent_events_title'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="text-[10px] text-error font-mono font-normal"><?= htmlspecialchars(__('campaigns.monitor.realtime_status_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                        </h4>
                        <div class="space-y-2 overflow-y-auto custom-scrollbar pr-1 max-h-36">
                            <template x-if="!currentMonitor.recentEvents || currentMonitor.recentEvents.length === 0">
                                <p class="text-xs font-mono text-outline py-3 text-center italic"><?= htmlspecialchars(__('campaigns.monitor.no_events'), ENT_QUOTES, 'UTF-8') ?></p>
                            </template>
                            <template x-for="(ev, idx) in (currentMonitor.recentEvents || [])" :key="idx">
                                <div class="text-[11px] font-mono py-1.5 border-b border-outline-variant/30 flex items-center justify-between gap-2">
                                    <span class="text-on-surface truncate" x-text="ev.toEmail"></span>
                                    <span class="text-[10px] shrink-0 font-semibold px-1.5 py-0.5 rounded"
                                          :class="{
                                              'text-error bg-error/10': ev.status === 'failed' || ev.status === 'bounced',
                                              'text-secondary bg-secondary/10': ev.status === 'sent' || ev.errorMessage === 'Delivered',
                                              'text-tertiary bg-tertiary/10': ev.status === 'processing',
                                              'text-outline bg-surface-container': ev.status === 'pending'
                                          }"
                                          x-text="ev.errorMessage"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <template x-if="currentMonitor.id">
                        <div class="pt-2 mt-2 border-t border-outline-variant/30 flex justify-end">
                            <a :href="MarbleSend.url('/campaigns/' + currentMonitor.id + '/report')"
                               class="text-xs text-primary hover:underline font-semibold flex items-center gap-1">
                                <span><?= htmlspecialchars(__('campaigns.monitor.view_full_report_btn'), ENT_QUOTES, 'UTF-8') ?></span>
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </template>
                </div>
            </div>
        </section>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 2. MAIN SPLIT LAYOUT (2/7 Left, 5/7 Right)       -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div class="grid grid-cols-1 xl:grid-cols-7 gap-6 items-start">

        <!-- ─── LEFT COLUMN: Select Recipients (2/7) ─── -->
        <div id="campaigns-recipient-selector" class="xl:col-span-2 space-y-4 flex flex-col h-full">
            <div class="bg-surface-container p-4 sm:p-5 rounded-xl border border-outline-variant flex flex-col h-full min-h-[640px] shadow-md">
                <!-- Header -->
                <div class="flex items-center justify-between mb-4 border-b border-outline-variant/40 pb-3">
                    <h3 class="font-bold text-base text-white tracking-tight flex items-center gap-2">
                        <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <span><?= htmlspecialchars(__('campaigns.select_recipients'), ENT_QUOTES, 'UTF-8') ?></span>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns-recipient-selector'), ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank"
                           title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </h3>
                    <span class="text-xs font-mono text-outline" x-text="<?= htmlspecialchars(json_encode(__('campaigns.recipients_total_count'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', contactsTotal.toLocaleString())"></span>
                </div>

                <!-- Recipient mode: whole group(s) vs manual pick -->
                <div class="flex p-0.5 mb-3 rounded-lg bg-surface-container-low border border-outline-variant text-xs font-semibold" role="tablist">
                    <button type="button" role="tab" :aria-selected="recipientMode === 'manual'" @click="setRecipientMode('manual')"
                            :class="recipientMode === 'manual' ? 'bg-primary text-on-primary-container shadow' : 'text-on-surface-variant hover:text-on-surface'"
                            class="flex-1 py-1.5 rounded-md transition-colors"><?= htmlspecialchars(__('campaigns.recipients.mode_manual'), ENT_QUOTES, 'UTF-8') ?></button>
                    <button type="button" role="tab" :aria-selected="recipientMode === 'group'" @click="setRecipientMode('group')"
                            :class="recipientMode === 'group' ? 'bg-primary text-on-primary-container shadow' : 'text-on-surface-variant hover:text-on-surface'"
                            class="flex-1 py-1.5 rounded-md transition-colors"><?= htmlspecialchars(__('campaigns.recipients.mode_group'), ENT_QUOTES, 'UTF-8') ?></button>
                </div>

                <!-- Whole-group mode -->
                <div x-show="recipientMode === 'group'" x-cloak class="flex-1 flex flex-col gap-3">
                    <p class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('campaigns.recipients.pick_groups'), ENT_QUOTES, 'UTF-8') ?></p>
                    <div x-show="groupsLoading" class="py-8 text-center text-outline text-xs"><?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?></div>
                    <div x-show="!groupsLoading && groupsError" x-cloak class="py-6 text-center text-xs text-error flex flex-col items-center gap-2">
                        <span x-text="groupsError"></span>
                        <button type="button" @click="loadGroups()" class="px-3 py-1 rounded bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant"><?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                    <div x-show="!groupsLoading && !groupsError && groups.length === 0" x-cloak class="py-8 text-center text-outline text-xs italic"><?= htmlspecialchars(__('contacts.groups.empty'), ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="space-y-1 max-h-[350px] overflow-y-auto custom-scrollbar pr-1">
                        <template x-for="g in (groupsLoading || groupsError ? [] : groups)" :key="g.id">
                            <label class="flex items-center justify-between gap-2 p-2 rounded-lg hover:bg-surface-container-high cursor-pointer">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <input type="checkbox" :value="g.id" x-model.number="selectedGroupIds" @change="refreshGroupTotal()"
                                           class="w-3.5 h-3.5 rounded bg-surface-container-low border-outline-variant text-primary focus:ring-0 shrink-0">
                                    <span class="text-xs font-bold text-white truncate" x-text="g.name"></span>
                                </span>
                                <span class="text-[10px] font-mono text-outline shrink-0" x-text="g.active_count.toLocaleString()"></span>
                            </label>
                        </template>
                    </div>
<?php if (\App\Lib\Edition::can('negative_targeting')): ?>
                    <!-- Exclusions for group mode -->
                    <div class="border border-outline-variant/60 rounded-lg p-2.5 bg-surface-container-low space-y-2">
                        <button type="button" @click="showExclusions = !showExclusions" class="flex items-center justify-between w-full text-xs font-semibold text-on-surface-variant hover:text-on-surface">
                            <span class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-outline" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                <span><?= htmlspecialchars(__('campaigns.recipients.exclude_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span x-show="selectedExcludeGroupIds.length > 0 || selectedExcludeTag" x-cloak class="px-1.5 py-0.2 rounded-full bg-error/20 text-error text-[10px] font-mono font-bold" x-text="(selectedExcludeGroupIds.length + (selectedExcludeTag ? 1 : 0))"></span>
                            </span>
                            <svg class="w-3.5 h-3.5 transform transition-transform" :class="showExclusions ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="showExclusions" x-cloak class="space-y-2 pt-1 border-t border-outline-variant/30">
                            <div>
                                <label class="text-[10px] uppercase font-mono text-outline block mb-1"><?= htmlspecialchars(__('campaigns.recipients.exclude_groups'), ENT_QUOTES, 'UTF-8') ?></label>
                                <div class="space-y-1 max-h-[120px] overflow-y-auto custom-scrollbar">
                                    <template x-for="g in groups" :key="'ex-' + g.id">
                                        <label class="flex items-center justify-between gap-2 p-1.5 rounded hover:bg-surface-container-high cursor-pointer text-xs">
                                            <span class="flex items-center gap-2 min-w-0">
                                                <input type="checkbox" :value="g.id" x-model.number="selectedExcludeGroupIds" @change="refreshGroupTotal()"
                                                       class="w-3 h-3 rounded bg-surface-container border-outline-variant text-error focus:ring-0 shrink-0">
                                                <span class="text-xs text-on-surface truncate" x-text="g.name"></span>
                                            </span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                            <div>
                                <label class="text-[10px] uppercase font-mono text-outline block mb-1"><?= htmlspecialchars(__('campaigns.recipients.exclude_tag'), ENT_QUOTES, 'UTF-8') ?></label>
                                <select x-model="selectedExcludeTag" @change="refreshGroupTotal()"
                                        class="w-full bg-surface-container-lowest border border-outline-variant rounded-lg text-xs py-1.5 px-2.5 text-on-surface focus:border-primary focus:outline-none">
                                    <option value=""><?= htmlspecialchars(__('campaigns.recipients.exclude_tag_placeholder'), ENT_QUOTES, 'UTF-8') ?></option>
                                    <template x-for="t in availableTags" :key="'ex-tag-' + t">
                                        <option :value="t" x-text="t"></option>
                                    </template>
                                </select>
                            </div>
                        </div>
                    </div>
<?php else: ?>
                    <button type="button" data-pro-gate="negative_targeting"
                            class="flex items-center justify-between w-full text-xs font-semibold text-on-surface-variant hover:text-on-surface border border-outline-variant/60 rounded-lg p-2.5 bg-surface-container-low transition-colors">
                        <span><?= htmlspecialchars(__('campaigns.recipients.exclude_title'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
<?php endif; ?>
                    <div class="mt-auto pt-3 border-t border-outline-variant/40 flex items-center justify-between">
                        <span class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('campaigns.recipients.groups_active_total'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="text-xs font-mono text-primary bg-primary-container/10 px-2 py-0.5 rounded-full font-bold" x-text="selectedGroupIds.length === 0 ? '0' : groupTotal.toLocaleString()"></span>
                    </div>
                </div>

                <!-- Controls: Filter Group, Filter Tag, Search, Select All -->
                <div x-show="recipientMode === 'manual'" class="space-y-3 mb-3">
                    <div>
                        <select x-model="selectedGroupFilter" @change="onRecipientFilterChange()"
                                class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-2 px-3 text-on-surface focus:border-primary focus:outline-none transition-colors">
                            <option value=""><?= htmlspecialchars(__('contacts.groups.filter_all'), ENT_QUOTES, 'UTF-8') ?></option>
                            <template x-for="g in groups" :key="g.id">
                                <option :value="g.id" x-text="g.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <select x-model="selectedTag" @change="onRecipientFilterChange()"
                                class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-2 px-3 text-on-surface focus:border-primary focus:outline-none transition-colors">
                            <option value=""><?= htmlspecialchars(__('campaigns.filter_by_tag'), ENT_QUOTES, 'UTF-8') ?></option>
                            <template x-for="t in availableTags" :key="t">
                                <option :value="t" x-text="<?= htmlspecialchars(json_encode(__('campaigns.tag_option_label'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':tag', t)"></option>
                            </template>
                        </select>
                    </div>

<?php if (\App\Lib\Edition::can('negative_targeting')): ?>
                    <!-- Exclude group and tag in manual filter mode -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <select x-model="selectedExcludeGroupFilter" @change="onRecipientFilterChange()"
                                    class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-2 px-3 text-on-surface focus:border-primary focus:outline-none transition-colors">
                                <option value=""><?= htmlspecialchars(__('campaigns.recipients.exclude_group_placeholder'), ENT_QUOTES, 'UTF-8') ?></option>
                                <template x-for="g in groups" :key="'ex-flt-' + g.id">
                                    <option :value="g.id" x-text="<?= htmlspecialchars(json_encode(__('common.exclude_named'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':name', g.name)"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <select x-model="selectedExcludeTag" @change="onRecipientFilterChange()"
                                    class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-2 px-3 text-on-surface focus:border-primary focus:outline-none transition-colors">
                                <option value=""><?= htmlspecialchars(__('campaigns.recipients.exclude_tag_placeholder'), ENT_QUOTES, 'UTF-8') ?></option>
                                <template x-for="t in availableTags" :key="'ex-flt-tag-' + t">
                                    <option :value="t" x-text="<?= htmlspecialchars(json_encode(__('common.exclude_named'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':name', t)"></option>
                                </template>
                            </select>
                        </div>
                    </div>
<?php else: ?>
                    <button type="button" data-pro-gate="negative_targeting"
                            class="flex items-center justify-between w-full text-xs font-semibold text-on-surface-variant hover:text-on-surface border border-outline-variant/60 rounded-lg p-2.5 bg-surface-container-low transition-colors">
                        <span><?= htmlspecialchars(__('campaigns.recipients.exclude_title'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
<?php endif; ?>

                    <div class="relative">
                        <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-outline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" x-model="searchContacts" @input.debounce.300ms="onRecipientFilterChange()"
                               placeholder="<?= htmlspecialchars(__('campaigns.search_contacts'), ENT_QUOTES, 'UTF-8') ?>"
                               class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-2 pl-9 pr-3 text-on-surface focus:border-primary focus:outline-none transition-colors">
                    </div>

                    <!-- Select All Toggle Bar -->
                    <div class="flex items-center justify-between py-2 px-1 border-b border-outline-variant/40">
                        <label class="flex items-center gap-2 cursor-pointer group">
                            <input type="checkbox" :checked="isAllSelected" @change="toggleSelectAllContacts()"
                                   class="w-4 h-4 rounded bg-surface-container-low border-outline-variant text-primary focus:ring-0">
                            <span class="text-xs font-semibold text-on-surface group-hover:text-primary transition-colors"><?= htmlspecialchars(__('campaigns.select_all'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        <span class="text-xs font-mono text-primary bg-primary-container/10 px-2 py-0.5 rounded-full font-bold"
                              x-text="<?= htmlspecialchars(json_encode(__('campaigns.recipients_selected_count'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', selectedContactIds.length.toLocaleString())"></span>
                    </div>
                </div>

                <!-- Scrollable Contact List -->
                <div x-show="recipientMode === 'manual'" class="flex-1 overflow-y-auto custom-scrollbar pr-1 space-y-1 max-h-[350px]">
                    <template x-if="contactsLoading">
                        <div class="py-12 text-center text-outline text-xs">
                            <svg class="animate-spin h-5 w-5 text-primary mx-auto mb-2" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span><?= htmlspecialchars(__('campaigns.loading_contacts'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </template>

                    <template x-if="!contactsLoading && contactsList.length === 0">
                        <div class="py-12 text-center text-outline text-xs italic">
                            <?= htmlspecialchars(__('campaigns.no_active_contacts'), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </template>

                    <template x-if="!contactsLoading">
                        <template x-for="c in contactsList" :key="c.id">
                            <div class="flex items-center justify-between p-2 rounded-lg hover:bg-surface-container-high group transition-colors cursor-pointer"
                                 @click="toggleContactSelect(c.id)">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <input type="checkbox" :value="c.id" :checked="selectedContactIds.includes(c.id)" @click.stop="toggleContactSelect(c.id)"
                                           class="w-3.5 h-3.5 rounded bg-surface-container-low border-outline-variant text-primary focus:ring-0 shrink-0">
                                    <div class="overflow-hidden min-w-0">
                                        <p class="text-xs font-bold text-white truncate" x-text="c.name || <?= htmlspecialchars(json_encode(__('common.unnamed'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></p>
                                        <p class="text-[11px] text-outline truncate font-mono" x-text="c.email"></p>
                                    </div>
                                </div>
                                <span class="text-[9px] uppercase font-bold text-secondary/70 bg-secondary/10 px-1.5 py-0.5 rounded"
                                      x-text="contactStatusLabels[c.status] || c.status"></span>
                            </div>
                        </template>
                    </template>
                </div>

                <!-- Recipient Pagination & Options -->
                <div class="mt-4 pt-3 border-t border-outline-variant/40 space-y-3">
                    <div x-show="recipientMode === 'manual'" class="flex items-center justify-between text-xs text-outline">
                        <button type="button" aria-label="<?= htmlspecialchars(__('common.previous'), ENT_QUOTES, 'UTF-8') ?>" @click="changeContactPage(contactsPage - 1)" :disabled="contactsPage <= 1"
                                class="p-1 rounded hover:bg-surface-container-high disabled:opacity-30 disabled:cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <span class="font-mono text-[11px]" x-text="<?= htmlspecialchars(json_encode(__('campaigns.pagination.page_of'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':current', contactsPage).replace(':total', contactsTotalPages)"></span>
                        <button type="button" aria-label="<?= htmlspecialchars(__('common.next'), ENT_QUOTES, 'UTF-8') ?>" @click="changeContactPage(contactsPage + 1)" :disabled="contactsPage >= contactsTotalPages"
                                class="p-1 rounded hover:bg-surface-container-high disabled:opacity-30 disabled:cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>

                    <label class="flex items-center gap-2 cursor-pointer text-xs text-on-surface-variant pt-2 border-t border-outline-variant/20">
                        <input type="checkbox" x-model="skipAlreadyReceived" class="rounded bg-surface-container-low border-outline-variant text-primary focus:ring-0">
                        <span class="text-[11px] leading-tight"><?= htmlspecialchars(__('campaigns.skip_received'), ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                </div>
            </div>
        </div>

        <!-- ─── RIGHT COLUMN: Compose Campaign (5/7) ─── -->
        <div id="campaigns-composer" class="xl:col-span-5 space-y-4 flex flex-col">
            <div class="bg-surface-container p-5 sm:p-6 rounded-xl border border-outline-variant space-y-5 flex flex-col flex-1 h-full min-h-[640px] shadow-md">

                <!-- Deliverability Warning Banner -->
                <template x-if="deliverabilityWarningDomain">
                    <div class="flex items-start gap-2.5 p-3 rounded-lg bg-error/10 border border-error/30 text-xs text-error">
                        <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span x-text="getDeliverabilityWarningText()"></span>
                    </div>
                </template>

                <!-- Compose Header with Mode Switcher & Save Draft -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-outline-variant/40 pb-4">
                    <div class="flex items-center gap-3">
                        <h3 class="font-bold text-lg text-white tracking-tight flex items-center gap-2">
                            <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            <span><?= htmlspecialchars(__('campaigns.compose_campaign'), ENT_QUOTES, 'UTF-8') ?></span>
                            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns-composer'), ENT_QUOTES, 'UTF-8') ?>"
                               target="_blank"
                               title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                               class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </a>
                        </h3>
                    </div>

                    <div class="flex items-center gap-2">
                        <!-- Mode Tabs: Code, Split, Preview -->
                        <div class="inline-flex p-1 rounded-lg bg-surface-container-lowest border border-outline-variant">
                            <button type="button" @click="editorMode = 'code'"
                                    :class="editorMode === 'code' ? 'bg-surface-container-high text-white font-bold shadow-sm' : 'text-outline hover:text-white'"
                                    class="px-3 py-1 rounded text-xs transition-all flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                                </svg>
                                <span><?= htmlspecialchars(__('campaigns.compose.code_tab'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>

                            <button type="button" @click="editorMode = 'split'"
                                    :class="editorMode === 'split' ? 'bg-surface-container-high text-white font-bold shadow-sm' : 'text-outline hover:text-white'"
                                    class="px-3 py-1 rounded text-xs transition-all hidden md:flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7"/>
                                </svg>
                                <span><?= htmlspecialchars(__('campaigns.compose.split_tab'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>

                            <button type="button" @click="editorMode = 'preview'"
                                    :class="editorMode === 'preview' ? 'bg-surface-container-high text-white font-bold shadow-sm' : 'text-outline hover:text-white'"
                                    class="px-3 py-1 rounded text-xs transition-all flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <span><?= htmlspecialchars(__('campaigns.compose.preview_tab'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                        </div>

                        <button type="button" @click="saveDraft()" :disabled="savingDraft"
                                class="px-3.5 py-1.5 bg-surface-container-high hover:bg-surface-bright border border-outline-variant rounded-lg text-xs font-semibold text-on-surface transition-colors disabled:opacity-50">
                            <span x-text="savingDraft ? <?= htmlspecialchars(json_encode(__('campaigns.save_draft_loading'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaigns.save_draft'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                        </button>
                    </div>
                </div>

                <!-- Template & Subject Line (2-Column Grid) -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-on-surface uppercase tracking-wider">
                            <?= htmlspecialchars(__('campaigns.compose.template'), ENT_QUOTES, 'UTF-8') ?>
                        </label>
                        <select x-model="form.template_id" @change="onTemplateSelect()"
                                class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-2 px-3 text-on-surface focus:border-primary focus:outline-none transition-colors">
                            <option value=""><?= htmlspecialchars(__('campaigns.compose.custom_option'), ENT_QUOTES, 'UTF-8') ?></option>
                            <template x-for="tpl in templates" :key="tpl.id">
                                <option :value="tpl.id" x-text="tpl.name + ' (' + tpl.subject + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-on-surface uppercase tracking-wider">
                            <?= htmlspecialchars(__('campaigns.compose.custom_subject'), ENT_QUOTES, 'UTF-8') ?> <span class="text-error">*</span>
                        </label>
                        <input type="text" x-model="form.custom_subject" required
                               placeholder="<?= htmlspecialchars(__('campaigns.ui.your_exclusive_summer_solstice_access'), ENT_QUOTES, 'UTF-8') ?>"
                               class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-2 px-3 text-on-surface focus:border-primary focus:outline-none transition-colors">
                    </div>
                </div>

                <!-- Campaign Name -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-on-surface uppercase tracking-wider">
                        <?= htmlspecialchars(__('campaigns.compose.name'), ENT_QUOTES, 'UTF-8') ?> <span class="text-error">*</span>
                    </label>
                    <input type="text" x-model="form.name" required
                           placeholder="<?= htmlspecialchars(__('campaigns.ui.summer_solstice_blast_2026'), ENT_QUOTES, 'UTF-8') ?>"
                           class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-2 px-3 text-on-surface focus:border-primary focus:outline-none transition-colors">
                </div>

                <!-- ═══════ RAW HTML CODE EDITOR & LIVE PREVIEW WORKSPACE ═══════ -->
                <div class="flex-1 flex flex-col space-y-2.5">
                    <!-- Workspace Header Toolbar -->
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-on-surface uppercase tracking-wider flex items-center gap-2">
                            <span><?= htmlspecialchars(__('campaigns.compose.custom_body'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="text-[10px] font-mono text-outline uppercase tracking-wider">
                                <span x-show="editorMode === 'code'"><?= htmlspecialchars(__('campaigns.compose.editor_mode_code_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span x-show="editorMode === 'split'"><?= htmlspecialchars(__('campaigns.compose.editor_mode_split_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span x-show="editorMode === 'preview'"><?= htmlspecialchars(__('campaigns.compose.editor_mode_preview_label'), ENT_QUOTES, 'UTF-8') ?></span>
                            </span>
                        </label>

                        <!-- Live Preview Controls (Viewport + Dark/Light Canvas) -->
                        <div class="flex items-center gap-2">
                            <template x-if="editorMode !== 'code'">
                                <div class="flex items-center gap-1.5">
                                    <!-- Canvas Mode (Light / Dark email canvas) -->
                                    <button type="button" @click="previewCanvasDark = !previewCanvasDark"
                                            class="px-2 py-1 rounded text-[11px] font-mono border border-outline-variant/60 text-outline hover:text-white transition-colors"
                                            :title="previewCanvasDark ? <?= htmlspecialchars(json_encode(__('campaigns.compose.canvas_switch_to_light'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaigns.compose.canvas_switch_to_dark'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>">
                                        <span x-text="previewCanvasDark ? <?= htmlspecialchars(json_encode(__('campaigns.compose.canvas_dark_label'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaigns.compose.canvas_light_label'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                                    </button>

                                    <!-- Viewport Switcher -->
                                    <div class="inline-flex p-0.5 rounded-lg bg-surface-container-lowest border border-outline-variant">
                                        <button type="button" @click="previewViewport = 'desktop'"
                                                :class="previewViewport === 'desktop' ? 'bg-surface-container-high text-white font-bold' : 'text-outline hover:text-white'"
                                                class="px-2.5 py-1 rounded text-[11px] transition-all flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                            <span><?= htmlspecialchars(__('campaigns.compose.desktop_view'), ENT_QUOTES, 'UTF-8') ?></span>
                                        </button>
                                        <button type="button" @click="previewViewport = 'mobile'"
                                                :class="previewViewport === 'mobile' ? 'bg-surface-container-high text-white font-bold' : 'text-outline hover:text-white'"
                                                class="px-2.5 py-1 rounded text-[11px] transition-all flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                            <span><?= htmlspecialchars(__('campaigns.compose.mobile_view'), ENT_QUOTES, 'UTF-8') ?> (375px)</span>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Editor & Preview Frame Container (Theme-matched background #0b0e15) -->
                    <div class="flex-1 grid gap-0 rounded-xl overflow-hidden border border-outline-variant shadow-inner"
                         :class="editorMode === 'split' ? 'md:grid-cols-2' : 'grid-cols-1'"
                         style="min-height: 360px;">

                        <!-- ── 1. RAW HTML CODE EDITOR PANE ── -->
                        <div x-show="editorMode === 'code' || editorMode === 'split'"
                             class="bg-surface-container-lowest font-mono text-xs flex flex-col relative overflow-hidden"
                             :class="editorMode === 'split' ? 'border-r border-outline-variant' : ''">
                            
                            <!-- Editor Mini Toolbar -->
                            <div class="px-3 py-1.5 bg-surface-container border-b border-outline-variant/60 flex items-center justify-between text-[11px] text-outline select-none shrink-0">
                                <div class="flex items-center gap-3">
                                    <span class="flex items-center gap-1.5 text-primary font-bold">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                                        <span><?= htmlspecialchars(__('campaigns.compose.html_source_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </span>
                                    <span class="text-outline/40">|</span>
                                    <span x-text="<?= htmlspecialchars(json_encode(__('campaigns.compose.editor_lines_count'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', editorLineCount)"></span>
                                    <span x-text="<?= htmlspecialchars(json_encode(__('campaigns.compose.editor_chars_count'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', (form.custom_message || '').length)"></span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="formatHtml()"
                                            class="hover:text-primary transition-colors text-[10px] px-1.5 py-0.5 rounded bg-surface-container-high hover:bg-surface-bright"
                                            title="<?= htmlspecialchars(__('campaigns.compose.format_tooltip'), ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars(__('campaigns.compose.format_html_btn'), ENT_QUOTES, 'UTF-8') ?>
                                    </button>
                                </div>
                            </div>

                            <!-- Editor Body: Gutter + Textarea -->
                            <div class="flex-1 flex overflow-hidden relative">
                                <!-- Dynamic Line Numbers Gutter -->
                                <div class="w-10 select-none text-right pr-2 pt-3 font-mono text-xs opacity-80 overflow-hidden shrink-0 space-y-0 bg-surface-container border-r border-outline-variant/60"
                                     id="editorGutter" aria-hidden="true">
                                    <template x-for="n in editorLineCount" :key="n">
                                        <div class="leading-[1.625rem] text-[11px]" x-text="n"></div>
                                    </template>
                                </div>

                                <!-- Textarea -->
                                <textarea dir="ltr" x-model="form.custom_message"
                                          @scroll="syncGutterScroll($event)"
                                          @keydown.tab.prevent="insertTab($event)"
                                          placeholder="<div style='font-family: sans-serif;'>&#10;  <h1>Hello {{name}},</h1>&#10;  <p>The wait is over. Our special announcement has arrived.</p>&#10;  <a href='{{offer_url}}'>Shop Now</a>&#10;  <p>Changed your mind? <a href='{{unsubscribe_url}}'>Unsubscribe here</a></p>&#10;</div>"
                                          spellcheck="false"
                                          class="flex-1 p-3 text-xs md:text-sm font-mono focus:outline-none resize-none border-none leading-[1.625rem] custom-scrollbar editor-textarea whitespace-pre"
                                          style="min-height: 300px;"></textarea>
                            </div>
                        </div>

                        <!-- ── 2. LIVE PREVIEW FRAME PANE ── -->
                        <div x-show="editorMode === 'preview' || editorMode === 'split'"
                             class="bg-surface-container-lowest flex flex-col relative overflow-hidden"
                             :class="editorMode === 'split' ? '' : ''">
                            
                            <!-- Browser-Chrome Mockup Header -->
                            <div class="px-3 py-2 bg-surface-container border-b border-outline-variant/60 flex items-center justify-between text-xs text-outline select-none shrink-0">
                                <div class="flex items-center gap-2">
                                    <div class="flex gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-error/70"></span>
                                        <span class="w-2.5 h-2.5 rounded-full bg-tertiary/70"></span>
                                        <span class="w-2.5 h-2.5 rounded-full bg-secondary/70"></span>
                                    </div>
                                    <span class="text-[11px] font-mono text-on-surface font-semibold ml-1"><?= htmlspecialchars(__('campaigns.compose.live_preview_header'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="text-[10px] font-mono text-outline truncate max-w-[200px]"
                                     x-text="<?= htmlspecialchars(json_encode(__('campaigns.compose.subj_prefix'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':subject', form.custom_subject || <?= htmlspecialchars(json_encode(__('campaigns.compose.subject_empty_placeholder'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>)"></div>
                            </div>

                            <!-- Simulated Email Meta Header Bar -->
                            <div class="px-3 py-1.5 bg-surface-container-low border-b border-outline-variant/30 text-[10px] font-mono text-outline space-y-0.5 shrink-0">
                                <div class="truncate">
                                    <span class="text-on-surface-variant font-bold"><?= htmlspecialchars(__('campaigns.compose.preview_from_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-on-surface" x-text="selectedSenderLabel"></span>
                                </div>
                                <div class="flex items-center gap-2 truncate">
                                    <span class="text-on-surface-variant font-bold"><?= htmlspecialchars(__('campaigns.compose.preview_to_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-on-surface truncate" x-text="(livePreviewContact.name ? livePreviewContact.name + ' <' + livePreviewContact.email + '>' : 'Alex Doe <alex.doe@example.com>')"></span>
                                    <div class="inline-flex items-center gap-0.5 shrink-0 ml-1">
                                        <button type="button" @click="cyclePrevRecipient()" class="px-1.5 py-0.2 rounded bg-surface-container border border-outline-variant hover:bg-surface-bright text-[11px]" title="<?= htmlspecialchars(__('templates.preview.prev_subscriber'), ENT_QUOTES, 'UTF-8') ?>">‹</button>
                                        <button type="button" @click="cycleNextRecipient()" class="px-1.5 py-0.2 rounded bg-surface-container border border-outline-variant hover:bg-surface-bright text-[11px]" title="<?= htmlspecialchars(__('templates.preview.next_subscriber'), ENT_QUOTES, 'UTF-8') ?>">›</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Preview Viewport Container -->
                            <div class="flex-1 flex justify-center items-stretch overflow-auto p-4 custom-scrollbar"
                                 :class="previewCanvasDark ? 'bg-surface-container-lowest' : 'bg-surface-container-highest'">
                                
                                <div :class="previewViewport === 'mobile' ? 'w-[375px] max-w-full rounded-2xl border-[6px] border-outline-variant/40 shadow-2xl' : 'w-full'"
                                     class="h-full min-h-[300px] overflow-hidden transition-all duration-300 flex flex-col shadow-md"
                                     :style="previewViewport === 'mobile' ? 'border-radius: 28px;' : 'border-radius: 6px;'">
                                    
                                    <!-- Mobile Device Notch -->
                                    <template x-if="previewViewport === 'mobile'">
                                        <div class="bg-outline-variant/20 flex items-center justify-center py-1.5 shrink-0">
                                            <div class="w-24 h-1.5 rounded-full bg-outline-variant"></div>
                                        </div>
                                    </template>

                                    <!-- Rendered Iframe -->
                                    <iframe :srcdoc="renderedLivePreviewHtml"
                                            sandbox="allow-same-origin"
                                            class="w-full flex-1 min-h-[300px] border-none"
                                            :class="previewCanvasDark ? 'bg-[#191b23]' : 'bg-white'"
                                            title="<?= htmlspecialchars(__('campaigns.compose.live_preview_iframe_title'), ENT_QUOTES, 'UTF-8') ?>"></iframe>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Placeholder Cheat-Sheet -->
                    <div class="p-2.5 rounded-lg bg-surface-container-low border border-outline-variant/60 text-xs font-mono text-outline-variant flex flex-wrap items-center gap-2">
                        <svg class="w-3.5 h-3.5 text-secondary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="text-on-surface font-semibold"><?= htmlspecialchars(__('campaigns.placeholder_cheat_sheet'), ENT_QUOTES, 'UTF-8') ?>:</span>
                        <code class="text-on-surface-variant bg-surface-container-highest px-2 py-0.5 rounded cursor-pointer hover:text-primary hover:bg-surface-bright transition-colors"
                              title="<?= htmlspecialchars(__('campaigns.placeholder_click_to_insert_tooltip'), ENT_QUOTES, 'UTF-8') ?>" @click="insertTag('{{name}}')">{{name}}</code>
                        <code class="text-on-surface-variant bg-surface-container-highest px-2 py-0.5 rounded cursor-pointer hover:text-primary hover:bg-surface-bright transition-colors"
                              title="<?= htmlspecialchars(__('campaigns.placeholder_click_to_insert_tooltip'), ENT_QUOTES, 'UTF-8') ?>" @click="insertTag('{{email}}')">{{email}}</code>
                        <code class="text-on-surface-variant bg-surface-container-highest px-2 py-0.5 rounded cursor-pointer hover:text-secondary hover:bg-surface-bright transition-colors"
                              title="<?= htmlspecialchars(__('campaigns.placeholder_click_to_insert_tooltip'), ENT_QUOTES, 'UTF-8') ?>" @click="insertTag('{{unsubscribe_url}}')">{{unsubscribe_url}}</code>
                        <code class="text-on-surface-variant bg-surface-container-highest px-2 py-0.5 rounded cursor-pointer hover:text-tertiary hover:bg-surface-bright transition-colors"
                              title="<?= htmlspecialchars(__('campaigns.placeholder_click_to_insert_tooltip'), ENT_QUOTES, 'UTF-8') ?>" @click="insertTag('{{offer_url}}')">{{offer_url}}</code>
                        <code class="text-on-surface-variant bg-surface-container-highest px-2 py-0.5 rounded cursor-pointer hover:text-primary hover:bg-surface-bright transition-colors"
                              title="<?= htmlspecialchars(__('campaigns.placeholder_click_to_insert_tooltip'), ENT_QUOTES, 'UTF-8') ?>" @click="insertTag('{{track_pixel}}')">{{track_pixel}}</code>

<?php if (\App\Lib\Edition::can('media_library')): ?>
                        <div class="ml-auto">
                            <button type="button" @click="$dispatch('open-media-library', { onSelect: (asset) => insertMediaImage(asset) })"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-surface-container-high hover:bg-surface-bright text-xs font-semibold text-on-surface-variant hover:text-primary border border-outline-variant/60 transition-colors">
                                <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span><?= htmlspecialchars(__('media.title'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                        </div>
<?php else: ?>
                        <div class="ml-auto">
                            <button type="button" data-pro-gate="media_library"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-surface-container-high hover:bg-surface-bright text-xs font-semibold text-on-surface-variant hover:text-on-surface transition-colors">
                                <span><?= htmlspecialchars(__('media.title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                        </div>
<?php endif; ?>
                    </div>
                </div>

                <!-- ═══════ ACCORDIONS: UTM TRACKING ═══════ -->
                <div class="space-y-2 pt-1">
                    <details id="campaigns-utm" class="border border-outline-variant rounded-lg overflow-hidden group bg-surface-container-low" :open="utmOpen">
                        <summary class="p-3.5 bg-surface-container-low cursor-pointer flex items-center justify-between hover:bg-surface-container-high transition-colors list-none"
                                 @click="utmOpen = !utmOpen">
                            <span class="text-xs font-bold flex items-center gap-2 text-on-surface">
                                <svg class="w-4 h-4 text-outline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                </svg>
                                <span><?= htmlspecialchars(__('campaigns.utm.title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns-utm'), ENT_QUOTES, 'UTF-8') ?>"
                                   target="_blank"
                                   title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                                   class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </a>
                            </span>
                            <div class="flex items-center gap-3" @click.stop>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" x-model="utm.enabled" class="rounded bg-surface-container-low border-outline-variant text-primary focus:ring-0">
                                    <span class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('campaigns.utm.toggle'), ENT_QUOTES, 'UTF-8') ?></span>
                                </label>
                                <svg class="w-4 h-4 text-outline group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </div>
                        </summary>
                        <div x-show="utm.enabled" class="p-4 bg-surface space-y-3 border-t border-outline-variant/30">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[11px] text-outline block mb-1"><?= htmlspecialchars(__('campaigns.utm.source'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <input type="text" x-model="utm.source" placeholder="newsletter"
                                           class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-1.5 px-2.5 text-on-surface focus:border-primary focus:outline-none">
                                </div>
                                <div>
                                    <label class="text-[11px] text-outline block mb-1"><?= htmlspecialchars(__('campaigns.utm.medium'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <input type="text" x-model="utm.medium" placeholder="email"
                                           class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-1.5 px-2.5 text-on-surface focus:border-primary focus:outline-none">
                                </div>
                            </div>
                        </div>
                    </details>
                </div>

<?php if (\App\Lib\Edition::can('resend_unopened')): ?>
                <div id="campaigns-auto-resend" class="p-4 rounded-xl bg-primary/5 border border-primary/20 space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 text-xs font-bold text-on-surface cursor-pointer">
                            <input type="checkbox" x-model="autoResend.enabled" class="rounded text-primary focus:ring-primary">
                            <?= htmlspecialchars(__('campaigns.auto_resend.enable'), ENT_QUOTES, 'UTF-8') ?>
                        </label>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns-auto-resend'), ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank"
                           title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>
                    <div x-show="autoResend.enabled" x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div><label class="block text-[10px] uppercase font-mono text-on-surface-variant mb-1"><?= htmlspecialchars(__('campaigns.auto_resend.after_days'), ENT_QUOTES, 'UTF-8') ?></label><input type="number" min="1" max="14" x-model.number="autoResend.after_days" class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-2 px-2.5 text-on-surface"></div>
                        <div class="sm:col-span-2"><label class="block text-[10px] uppercase font-mono text-on-surface-variant mb-1"><?= htmlspecialchars(__('campaigns.auto_resend.subject'), ENT_QUOTES, 'UTF-8') ?></label><div class="flex gap-2"><input type="text" x-model="autoResend.new_subject" class="flex-1 bg-surface-container-low border border-outline-variant rounded-lg text-xs py-2 px-2.5 text-on-surface"><button type="button" @click="generateSubjectVariants('auto_resend')" :disabled="subjectVariantsLoading || !form.custom_message" class="shrink-0 px-2.5 rounded-lg border border-primary/40 text-primary text-[10px] font-bold disabled:opacity-40"><?= htmlspecialchars(__('campaigns.subject_variants'), ENT_QUOTES, 'UTF-8') ?></button></div></div>
                    </div>
                    <div x-show="subjectVariants.length > 0 && subjectVariantsTarget === 'auto_resend'" x-cloak class="space-y-1.5"><p class="text-[10px] font-semibold text-on-surface-variant"><?= htmlspecialchars(__('campaigns.subject_variants.choose'), ENT_QUOTES, 'UTF-8') ?></p><template x-for="subject in subjectVariants" :key="subject"><button type="button" @click="autoResend.new_subject = subject; subjectVariants = []; subjectVariantsTarget = ''" class="block w-full text-start px-3 py-2 rounded-lg bg-surface-container-low hover:bg-primary/10 text-xs text-on-surface border border-outline-variant" x-text="subject"></button></template></div>
                </div>
<?php else: ?>
                <div id="campaigns-auto-resend" class="p-4 rounded-xl bg-primary/5 border border-primary/20">
                    <button type="button" data-pro-gate="resend_unopened" class="flex items-center justify-between w-full gap-2 text-xs font-bold text-on-surface">
                        <span><?= htmlspecialchars(__('campaigns.auto_resend.enable'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                </div>
<?php endif; ?>

                <!-- ═══════ A/B SUBJECT SPLIT TEST ═══════ -->
<?php if (\App\Lib\Edition::can('ab_testing')): ?>
                <div id="campaigns-ab-test" class="p-4 rounded-xl bg-secondary/5 border border-secondary/20 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <label class="flex items-center gap-2 text-xs font-bold text-on-surface cursor-pointer">
                                <input type="checkbox" x-model="abTest.enabled" class="rounded text-primary focus:ring-primary">
                                <span><?= htmlspecialchars(__('campaigns.ab_test.enable'), ENT_QUOTES, 'UTF-8') ?></span>
                            </label>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-secondary/20 text-secondary"><?= htmlspecialchars(__('campaigns.ab_test.badge_new'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns-ab-split-test'), ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank"
                           title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center text-on-surface-variant/60 hover:text-secondary transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>

                    <div x-show="abTest.enabled" x-cloak class="space-y-4 pt-1">
                        <!-- Variant B Subject Input -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-[10px] uppercase font-mono text-on-surface-variant font-semibold">
                                    <?= htmlspecialchars(__('campaigns.ab_test.variant_b_label'), ENT_QUOTES, 'UTF-8') ?>
                                </label>
                                <span class="text-[10px] font-mono text-secondary font-semibold"><?= htmlspecialchars(__('campaigns.ab_test.challenger_hint'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="flex gap-2">
                                <div class="relative flex-1">
                                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-secondary/20 text-secondary border border-secondary/30">B</span>
                                    </div>
                                    <input type="text" x-model="abTest.variant_b_subject"
                                           placeholder="<?= htmlspecialchars(__('campaigns.ab_test.variant_b_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                           class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-2 pl-9 pr-2.5 text-on-surface focus:border-secondary focus:outline-none">
                                </div>
                                <button type="button" @click="insertTagToVariantB('{{name}}')"
                                        title="<?= htmlspecialchars(__('campaigns.ab_test.insert_name_tooltip'), ENT_QUOTES, 'UTF-8') ?>"
                                        class="shrink-0 px-2.5 py-1.5 rounded-lg border border-outline-variant text-[11px] font-mono text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high transition-colors">
                                    {{name}}
                                </button>
                                <button type="button" @click="generateSubjectVariants('ab_test_b')"
                                        :disabled="subjectVariantsLoading || !form.custom_message"
                                        class="shrink-0 px-3 py-1.5 rounded-lg border border-secondary/40 text-secondary hover:bg-secondary/10 text-xs font-bold transition-all disabled:opacity-40 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    <span><?= htmlspecialchars(__('campaigns.ab_test.ai_suggest_btn'), ENT_QUOTES, 'UTF-8') ?></span>
                                </button>
                            </div>
                        </div>

                        <!-- AI Subject Variants Dropdown for Variant B -->
                        <div x-show="subjectVariantsTarget === 'ab_test_b' && subjectVariants.length > 0" x-cloak class="space-y-1.5 p-3 rounded-lg bg-surface-container-low border border-outline-variant/60">
                            <p class="text-[10px] font-semibold text-secondary uppercase tracking-wider"><?= htmlspecialchars(__('campaigns.subject_variants.choose'), ENT_QUOTES, 'UTF-8') ?></p>
                            <template x-for="subject in subjectVariants" :key="subject">
                                <button type="button" @click="abTest.variant_b_subject = subject; subjectVariants = []; subjectVariantsTarget = ''"
                                        class="block w-full text-start px-3 py-2 rounded-lg bg-surface hover:bg-secondary/10 text-xs text-on-surface border border-outline-variant/40 transition-colors"
                                        x-text="subject"></button>
                            </template>
                        </div>

                        <!-- Interactive 3-Segment Visual Split Bar -->
                        <div class="p-3 rounded-lg bg-surface-container-low border border-outline-variant/60 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-on-surface"><?= htmlspecialchars(__('campaigns.ab_test.distribution_preview'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="font-mono text-[11px] text-on-surface-variant" x-text="getAbAudienceBreakdownText()"></span>
                            </div>

                            <!-- Bar -->
                            <div class="h-4 w-full bg-surface-container-highest rounded-full flex overflow-hidden shadow-inner text-[10px] font-mono font-bold text-white leading-none">
                                <div class="bg-primary flex items-center justify-center transition-all duration-300"
                                     :style="'width:' + (abTest.sample_percentage / 2) + '%'"
                                     :title="<?= htmlspecialchars(json_encode(__('campaigns.ab.variant_a_title'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':percent', abTest.sample_percentage / 2)">
                                    <span x-show="abTest.sample_percentage >= 20" x-text="'A ' + (abTest.sample_percentage / 2) + '%'"></span>
                                </div>
                                <div class="bg-secondary flex items-center justify-center transition-all duration-300"
                                     :style="'width:' + (abTest.sample_percentage / 2) + '%'"
                                     :title="<?= htmlspecialchars(json_encode(__('campaigns.ab.variant_b_title'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':percent', abTest.sample_percentage / 2)">
                                    <span x-show="abTest.sample_percentage >= 20" x-text="'B ' + (abTest.sample_percentage / 2) + '%'"></span>
                                </div>
                                <div class="bg-surface-container-high text-on-surface-variant flex items-center justify-center transition-all duration-300"
                                     :style="'width:' + (100 - abTest.sample_percentage) + '%'"
                                     :title="<?= htmlspecialchars(json_encode(__('campaigns.ab.rollout_title'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':percent', 100 - abTest.sample_percentage)">
                                    <span x-text="'<?= htmlspecialchars(__('campaigns.ab_test.rollout_slice_label'), ENT_QUOTES, 'UTF-8') ?> ' + (100 - abTest.sample_percentage) + '%'"></span>
                                </div>
                            </div>

                            <!-- Legend -->
                            <div class="flex flex-wrap items-center gap-4 text-[11px] font-mono pt-1 text-on-surface-variant">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-primary"></span>
                                    <span><?= htmlspecialchars(__('campaigns.ab_test.variant_a'), ENT_QUOTES, 'UTF-8') ?>: <strong class="text-on-surface" x-text="calcAbSamplePerVariant()"></strong></span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-secondary"></span>
                                    <span><?= htmlspecialchars(__('campaigns.ab_test.variant_b'), ENT_QUOTES, 'UTF-8') ?>: <strong class="text-on-surface" x-text="calcAbSamplePerVariant()"></strong></span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-surface-container-high border border-outline-variant"></span>
                                    <span><?= htmlspecialchars(__('campaigns.ab_test.winner_rollout'), ENT_QUOTES, 'UTF-8') ?>: <strong class="text-on-surface" x-text="calcAbRemainder()"></strong></span>
                                </div>
                            </div>
                        </div>

                        <!-- 3-Column Parameter Selectors -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <!-- 1. Sample Size Slider -->
                            <div>
                                <label class="block text-[10px] uppercase font-mono text-on-surface-variant mb-1 font-semibold flex items-center justify-between">
                                    <span><?= htmlspecialchars(__('campaigns.ab_test.sample_size_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-secondary font-bold" x-text="abTest.sample_percentage + '%'"></span>
                                </label>
                                <input type="range" min="10" max="50" step="10" x-model.number="abTest.sample_percentage"
                                       class="w-full h-2 bg-surface-container-highest rounded-lg cursor-pointer">
                                <div class="flex justify-between text-[10px] font-mono text-outline mt-0.5">
                                    <span>10%</span>
                                    <span>30%</span>
                                    <span>50%</span>
                                </div>
                            </div>

                            <!-- 2. Winning Metric -->
                            <div>
                                <label class="block text-[10px] uppercase font-mono text-on-surface-variant mb-1 font-semibold">
                                    <?= htmlspecialchars(__('campaigns.ab_test.winning_metric_label'), ENT_QUOTES, 'UTF-8') ?>
                                </label>
                                <select x-model="abTest.winning_metric"
                                        class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-2 px-2.5 text-on-surface focus:border-secondary focus:outline-none">
                                    <option value="open_rate"><?= htmlspecialchars(__('campaigns.ab_test.metric_open_rate'), ENT_QUOTES, 'UTF-8') ?></option>
                                    <option value="click_rate"><?= htmlspecialchars(__('campaigns.ab_test.metric_click_rate'), ENT_QUOTES, 'UTF-8') ?></option>
                                </select>
                            </div>

                            <!-- 3. Observation Window -->
                            <div>
                                <label class="block text-[10px] uppercase font-mono text-on-surface-variant mb-1 font-semibold">
                                    <?= htmlspecialchars(__('campaigns.ab_test.wait_hours_label'), ENT_QUOTES, 'UTF-8') ?>
                                </label>
                                <select x-model.number="abTest.wait_hours"
                                        class="w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs py-2 px-2.5 text-on-surface focus:border-secondary focus:outline-none">
                                    <option value="1">1 <?= htmlspecialchars(__('campaigns.ab_test.hour'), ENT_QUOTES, 'UTF-8') ?></option>
                                    <option value="2">2 <?= htmlspecialchars(__('campaigns.ab_test.hours'), ENT_QUOTES, 'UTF-8') ?></option>
                                    <option value="4">4 <?= htmlspecialchars(__('campaigns.ab_test.hours'), ENT_QUOTES, 'UTF-8') ?></option>
                                    <option value="6">6 <?= htmlspecialchars(__('campaigns.ab_test.hours'), ENT_QUOTES, 'UTF-8') ?></option>
                                    <option value="12">12 <?= htmlspecialchars(__('campaigns.ab_test.hours'), ENT_QUOTES, 'UTF-8') ?></option>
                                    <option value="24">24 <?= htmlspecialchars(__('campaigns.ab_test.hours'), ENT_QUOTES, 'UTF-8') ?></option>
                                    <option value="48">48 <?= htmlspecialchars(__('campaigns.ab_test.hours'), ENT_QUOTES, 'UTF-8') ?></option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
<?php else: ?>
                <div id="campaigns-ab-test" class="p-4 rounded-xl bg-secondary/5 border border-secondary/20">
                    <button type="button" data-pro-gate="ab_testing" class="flex items-center justify-between w-full gap-2 text-xs font-bold text-on-surface">
                        <span><?= htmlspecialchars(__('campaigns.ab_test.enable'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                </div>
<?php endif; ?>

                <!-- ═══════ COMPOSE FOOTER ═══════ -->
                <div class="pt-4 border-t border-outline-variant flex flex-col md:flex-row items-center justify-between gap-4">
                    <!-- Sender Profile Selector -->
                    <div class="flex items-center gap-3 w-full md:w-auto">
                        <div class="w-8 h-8 rounded-full bg-primary-container flex items-center justify-center text-on-primary-container text-xs font-bold shrink-0">
                            M
                        </div>
                        <select x-model.number="form.smtp_profile_id" @change="checkDeliverabilityWarning()" required
                                class="min-w-0 flex-1 md:flex-none max-w-full bg-surface-container-low border border-outline-variant rounded-lg text-xs sm:text-sm font-semibold text-on-surface focus:border-primary focus:ring-1 focus:ring-primary cursor-pointer px-3 py-1.5">
                            <option value="0" disabled><?= htmlspecialchars(__('campaigns.compose.select_sender_placeholder'), ENT_QUOTES, 'UTF-8') ?></option>
                            <template x-for="p in smtpProfiles" :key="p.id">
                                <option :value="p.id" x-text="<?= htmlspecialchars(json_encode(__('campaigns.compose.sending_as_option'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':label', p.label).replace(':email', p.from_email)"></option>
                            </template>
                        </select>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center gap-3 w-full md:w-auto">
                        <button type="button" @click="openTestEmailModal()"
                                class="flex-1 md:flex-none border border-outline-variant text-on-surface-variant px-5 py-2.5 rounded-lg text-xs font-bold hover:bg-surface-container-high transition-colors">
                            <?= htmlspecialchars(__('campaigns.send_test'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                        <button type="button" @click="openConfirmSendModal()" :disabled="sending || preflightLoading || effectiveRecipientCount === 0"
                                class="flex-1 md:flex-none bg-primary text-on-primary-container px-6 py-2.5 rounded-lg text-xs font-bold hover:brightness-110 glow-blue active:scale-95 transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-text="sending ? <?= htmlspecialchars(json_encode(__('campaigns.send_campaign_btn_loading'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaigns.send_campaign_btn_with_count'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':label', <?= htmlspecialchars(json_encode(__('campaigns.send_campaign_btn'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>).replace(':count', effectiveRecipientCount.toLocaleString())"></span>
                        </button>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns-preflight'), ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank"
                           title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center p-2 rounded-lg text-on-surface-variant/60 hover:text-primary hover:bg-surface-container-high transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 3. CAMPAIGN HISTORY TABLE         -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <section id="campaigns-history" class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <h3 class="text-xl font-bold text-white tracking-tight"><?= htmlspecialchars(__('campaigns.history.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns-history'), ENT_QUOTES, 'UTF-8') ?>"
                   target="_blank"
                   title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                   class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </a>
            </div>
            <div class="flex items-center gap-2">
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns/history'), ENT_QUOTES, 'UTF-8') ?>"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline">
                    <span><?= htmlspecialchars(__('campaigns.history.view_all'), ENT_QUOTES, 'UTF-8') ?></span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>

        <div class="bg-surface-container rounded-xl border border-outline-variant overflow-hidden shadow-md">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-surface-container-low border-b border-outline-variant text-xs uppercase tracking-wider text-outline font-bold">
                            <th class="px-6 py-4"><?= htmlspecialchars(__('contacts.field.name'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-4"><?= htmlspecialchars(__('campaigns.history.col_origin'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-4"><?= htmlspecialchars(__('campaigns.compose.recipients'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-4"><?= htmlspecialchars(__('campaigns.monitor.sent'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-4"><?= htmlspecialchars(__('campaigns.monitor.failed'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-4"><?= htmlspecialchars(__('campaign_report.table.sent_at'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-4"><?= htmlspecialchars(__('campaign_report.table.status'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/30 text-xs sm:text-sm">
                        <template x-if="recentHistory.length === 0">
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-outline">
                                    <?= htmlspecialchars(__('campaigns.history.empty'), ENT_QUOTES, 'UTF-8') ?>
                                </td>
                            </tr>
                        </template>
                        <template x-for="c in recentHistory" :key="c.id">
                            <tr class="hover:bg-surface-container-high cursor-pointer transition-colors group"
                                @click="window.location.href = MarbleSend.url('/campaigns/' + c.id + '/report')">
                                <td class="px-6 py-4 font-bold text-on-surface">
                                    <div class="text-white text-sm" x-text="c.name"></div>
                                    <div class="text-[11px] text-outline font-mono" x-text="'#' + c.id + ' • ' + (c.template_label || <?= htmlspecialchars(json_encode(__('campaigns.history.custom_template_label'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>)"></div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-[10px] font-mono uppercase font-bold px-2 py-0.5 rounded"
                                          :class="{
                                              'bg-primary/10 text-primary border border-primary/20': c.origin === 'manual',
                                              'bg-secondary/10 text-secondary border border-secondary/20': c.origin === 'api',
                                              'bg-tertiary/10 text-tertiary border border-tertiary/20': c.origin === 'schedule',
                                              'bg-surface-container-highest text-outline': c.origin === 'resend'
                                          }"
                                          x-text="campaignOriginLabels[c.origin] || campaignOriginLabels.manual"></span>
                                </td>
                                <td class="px-6 py-4 font-mono text-white" x-text="(c.recipient_count || 0).toLocaleString()"></td>
                                <td class="px-6 py-4 font-mono text-secondary font-semibold" x-text="(c.sent_count || 0).toLocaleString()"></td>
                                <td class="px-6 py-4 font-mono" :class="c.failed_count > 0 ? 'text-error font-semibold' : 'text-outline'" x-text="(c.failed_count || 0).toLocaleString()"></td>
                                <td class="px-6 py-4 text-outline whitespace-nowrap font-mono text-xs" x-text="formatDate(c.created_at)"></td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border"
                                          :class="{
                                              'bg-secondary-container/10 text-secondary border-secondary/20': c.status === 'completed',
                                              'bg-primary-container/10 text-primary border-primary/20 animate-pulse': c.status === 'sending',
                                              'bg-error-container/10 text-error border-error/20': c.status === 'failed',
                                              'bg-outline-variant/20 text-outline border-outline-variant': c.status === 'draft'
                                          }"
                                          x-text="campaignStatusLabels[c.status] || c.status"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 bg-surface-container-low border-t border-outline-variant flex items-center justify-between">
                <span class="text-xs text-outline" x-text="<?= htmlspecialchars(json_encode(__('campaigns.history.showing_count'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', recentHistory.length)"></span>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns/history'), ENT_QUOTES, 'UTF-8') ?>"
                   class="px-3.5 py-1.5 border border-outline-variant rounded-lg hover:bg-surface-container-high transition-colors text-xs font-semibold text-primary">
                    <?= htmlspecialchars(__('campaigns.history.view_all'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </div>
    </section>

    <!-- ═══════ MODAL 1: Confirm Send Modal ═══════ -->
    <div id="campaigns-confirm-send" x-show="confirmSendOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
        <div @click.away="confirmSendOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5">
            <div class="flex items-center gap-3 border-b border-outline-variant/40 pb-3">
                <div class="p-3 rounded-full bg-primary/10 text-primary">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-lg font-bold text-white"><?= htmlspecialchars(__('campaigns.confirm_send.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns-preflight'), ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank"
                           title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>
                    <p class="text-xs text-outline"><?= htmlspecialchars(__('campaigns.confirm_send.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <div class="space-y-3 text-xs text-on-surface">
                <p class="text-sm leading-relaxed" x-text="<?= htmlspecialchars(json_encode(__('campaigns.confirm_send.message'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':name', form.name)"></p>
                <div class="p-3.5 rounded-xl bg-surface-container-low border border-outline-variant/40 space-y-1.5 font-mono text-[11px]">
                    <div class="flex justify-between">
                        <span class="text-outline"><?= htmlspecialchars(__('campaigns.compose.recipients'), ENT_QUOTES, 'UTF-8') ?>:</span>
                        <span class="text-secondary font-bold" x-text="<?= htmlspecialchars(json_encode(__('campaigns.compose.recipient_count'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', effectiveRecipientCount.toLocaleString())"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-outline"><?= htmlspecialchars(__('campaigns.confirm_send.sender_label'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="text-white" x-text="selectedSenderLabel"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-outline"><?= htmlspecialchars(__('campaigns.confirm_send.utm_label'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="text-primary" x-text="utm.enabled ? <?= htmlspecialchars(json_encode(__('campaigns.confirm_send.utm_enabled_with_source'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':source', utm.source) : <?= htmlspecialchars(json_encode(__('settings.webhooks.disabled'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </div>
                </div>

                <div x-show="preflightWarnings.length > 0" x-cloak
                     class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 space-y-2 max-h-48 overflow-y-auto">
                    <div class="flex items-center justify-between">
                        <p class="font-mono text-[11px] font-bold text-amber-500 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-8.99 4.5h.008v.008h-.008V16.5z"/>
                            </svg>
                            <span x-text="<?= htmlspecialchars(json_encode(__('campaigns.confirm_send.preflight_heading'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> + ' (' + preflightWarnings.length + ')'"></span>
                        </p>
                        <template x-if="preflightWarnings.some(w => w.code === 'MISSING_UNSUBSCRIBE_PLACEHOLDER' || w.code === 'DUMMY_UNSUBSCRIBE_LINK')">
                            <button type="button" @click="autoFixUnsubscribe()"
                                    class="px-2 py-0.5 rounded bg-primary text-on-primary-container text-[10px] font-bold hover:brightness-110 transition-all flex items-center gap-1 shadow-sm">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                <span><?= htmlspecialchars(__('campaigns.preflight.autofix_unsub'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                        </template>
                    </div>
                    <template x-for="w in preflightWarnings" :key="w.code">
                        <div class="text-[11px] leading-snug border-t border-amber-500/20 pt-2 first:border-t-0 first:pt-0">
                            <p class="text-amber-200 font-semibold" x-text="w.message"></p>
                            <p class="text-outline mt-0.5" x-text="w.hint"></p>
                        </div>
                    </template>
                </div>
                <p x-show="!preflightLoading && preflightWarnings.length === 0" x-cloak
                   class="font-mono text-[11px] text-secondary flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span><?= htmlspecialchars(__('campaigns.confirm_send.preflight_clear'), ENT_QUOTES, 'UTF-8') ?></span>
                </p>

<?php if (\App\Lib\Edition::can('link_scanner')): ?>
                <!-- Broken Link Scanner Section -->
                <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60 space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                            <span class="text-xs font-semibold text-on-surface"><?= htmlspecialchars(__('campaigns.preflight.link_scanner_title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <button type="button" @click="scanLinks()" :disabled="linkScanLoading"
                                class="px-2.5 py-1 rounded-lg bg-surface-container hover:bg-surface-bright text-xs text-on-surface border border-outline-variant font-semibold flex items-center gap-1 transition-all">
                            <svg x-show="linkScanLoading" class="w-3 h-3 animate-spin text-primary" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <span x-text="linkScanLoading ? <?= htmlspecialchars(json_encode(__('campaigns.preflight.scanning_links'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaigns.preflight.scan_links_btn'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                        </button>
                    </div>
                    <template x-if="linkScanDone">
                        <div class="space-y-1.5 pt-1 text-xs">
                            <template x-if="linkScanResults.total === 0">
                                <p class="text-on-surface-variant text-[11px] italic"><?= htmlspecialchars(__('campaigns.preflight.no_links_found'), ENT_QUOTES, 'UTF-8') ?></p>
                            </template>
                            <template x-if="linkScanResults.total > 0 && linkScanResults.broken === 0">
                                <p class="text-secondary font-mono text-[11px] flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span x-text="<?= htmlspecialchars(json_encode(__('campaigns.preflight.all_links_ok'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', linkScanResults.total)"></span>
                                </p>
                            </template>
                            <template x-if="linkScanResults.broken > 0">
                                <div class="space-y-1 max-h-32 overflow-y-auto custom-scrollbar">
                                    <template x-for="r in linkScanResults.results" :key="r.url">
                                        <div class="flex items-center justify-between gap-2 p-1.5 rounded bg-surface-container-lowest text-[11px]">
                                            <span class="truncate text-on-surface max-w-[240px]" :title="r.url" x-text="r.url"></span>
                                            <span :class="r.status === 'ok' ? 'text-secondary' : 'text-error font-bold'" class="shrink-0 font-mono text-[10px]" x-text="r.status === 'ok' ? 'OK (200)' : (r.error || r.status)"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
<?php else: ?>
                <!-- Broken Link Scanner Section -->
                <div class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant/60">
                    <button type="button" data-pro-gate="link_scanner" class="flex items-center justify-between w-full gap-2">
                        <span class="text-xs font-semibold text-on-surface"><?= htmlspecialchars(__('campaigns.preflight.link_scanner_title'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                </div>
<?php endif; ?>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="confirmSendOpen = false"
                        class="px-4 py-2 rounded-xl bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold transition-colors">
                    <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="doSend()" :disabled="sending"
                        class="px-5 py-2 rounded-xl bg-primary text-on-primary-container text-xs font-bold shadow-md hover:brightness-110 transition-all">
                    <span x-text="sending ? <?= htmlspecialchars(json_encode(__('campaigns.confirm_send.launching'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaigns.confirm_send.confirm_btn'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- ═══════ MODAL 2: Send Test Email Modal ═══════ -->
    <div id="campaigns-test-send" x-show="testModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
        <div @click.away="testModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-4">
            <div class="flex items-center gap-3 border-b border-outline-variant/40 pb-3">
                <div class="p-2.5 rounded-full bg-secondary/10 text-secondary">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-bold text-white"><?= htmlspecialchars(__('campaigns.test_modal_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns-test-send'), ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank"
                           title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>
                    <p class="text-xs text-outline"><?= htmlspecialchars(__('campaigns.test_modal_subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <div class="space-y-2">
                <label class="text-xs font-semibold text-on-surface"><?= htmlspecialchars(__('campaigns.test_modal_recipient'), ENT_QUOTES, 'UTF-8') ?></label>
                <input type="email" x-model="testEmailAddress" placeholder="you@example.com"
                       class="w-full bg-surface-container-low border border-outline-variant rounded-xl text-xs py-2.5 px-3.5 text-on-surface focus:border-primary focus:outline-none">
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="testModalOpen = false"
                        class="px-4 py-2 rounded-xl bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold transition-colors">
                    <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="doSendTestEmail()" :disabled="sendingTest || !testEmailAddress"
                        class="px-5 py-2 rounded-xl bg-secondary text-on-secondary text-xs font-bold shadow-md transition-all disabled:opacity-50">
                    <span x-text="sendingTest ? <?= htmlspecialchars(json_encode(__('campaigns.test_modal_send_loading'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaigns.test_modal_send'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>
    </div>

</div>

<script>
function campaignManager() {
    return {
        sending: false,
        savingDraft: false,
        sendingTest: false,
        confirmSendOpen: false,
        testModalOpen: false,
        testEmailAddress: '',
        templates: [],
        smtpProfiles: [],
        recentHistory: [],
        pollTimer: null,
        autoDismissTimer: null,
        campaignStatusLabels: <?= json_encode([
            'draft' => __('campaigns.status.draft'),
            'sending' => __('campaigns.status.sending'),
            'completed' => __('campaigns.status.completed'),
            'failed' => __('campaigns.status.failed'),
            'ready' => __('campaigns.monitor.ready_badge'),
        ], JSON_THROW_ON_ERROR) ?>,
        campaignOriginLabels: <?= json_encode([
            'manual' => __('campaigns.origin.manual'),
            'api' => __('campaigns.origin.api'),
            'schedule' => __('campaigns.origin.schedule'),
            'resend' => __('campaigns.origin.resend'),
        ], JSON_THROW_ON_ERROR) ?>,
        contactStatusLabels: <?= json_encode([
            'active' => __('contacts.stat.active'),
            'pending' => __('contacts.stat.pending'),
            'unsubscribed' => __('contacts.stat.unsubscribed'),
            'suppressed' => __('contacts.stat.suppressed'),
        ], JSON_THROW_ON_ERROR) ?>,

        // Current Monitor state (active/sending broadcasts)
        currentMonitor: {
            id: null,
            name: '',
            status: 'idle',
            recipientCount: 0,
            counts: { pending: 0, processing: 0, sent: 0, failed: 0 },
            recentEvents: [],
            workerWarning: false,
            completedAt: null,
            visible: false,
        },

        // Editor & Live Preview Workspace
        editorMode: (window.innerWidth >= 1024) ? 'split' : 'code', // code | split | preview
        previewViewport: 'desktop', // desktop | mobile
        previewCanvasDark: false, // light or dark preview canvas
        livePreviewContactIndex: 0,

        // Recipient Selection state
        contactsList: [],
        contactsTotal: 0,
        contactsPage: 1,
        contactsLimit: 20,
        contactsLoading: false,
        selectedTag: '',
        selectedGroupFilter: '',
        selectedExcludeTag: '',
        selectedExcludeGroupFilter: '',
        recipientMode: 'manual', // 'manual' = pick contacts (default), 'group' = whole group(s)
        groups: [],
        groupsLoading: false,
        groupsError: null,
        selectedGroupIds: [],
        selectedExcludeGroupIds: [],
        groupTotal: 0,
        showExclusions: false,
        searchContacts: '',
        selectedContactIds: [],
        availableTags: [],
        skipAlreadyReceived: true,

        // UTM Settings
        utmOpen: false,
        utm: {
            enabled: true,
            source: 'newsletter',
            medium: 'email',
            campaign: '',
            term: '',
            content: '',
        },
        autoResend: { enabled: false, after_days: 3, new_subject: '' },
        abTest: {
            enabled: false,
            variant_b_subject: '',
            sample_percentage: 20,
            wait_hours: 4,
            winning_metric: 'open_rate',
        },
        subjectVariantsTarget: '',
        aiProviders: [],
        aiProvidersError: null,
        subjectVariants: [],
        subjectVariantsLoading: false,
        preflightWarnings: [],
        preflightLoading: false,
        linkScanLoading: false,
        linkScanDone: false,
        linkScanResults: { results: [], total: 0, broken: 0 },

        // Form
        form: {
            name: '',
            template_id: '',
            custom_subject: '',
            custom_message: '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 24px; color: #222222; line-height: 1.6;">\n  <h1 style="color: #111827; font-size: 24px; font-weight: 700; margin-bottom: 16px;">Hello {{name}},</h1>\n  <p style="font-size: 16px; color: #374151; margin-bottom: 20px;">The wait is over. Our special summer collection and exclusive product announcements have officially arrived.</p>\n  <div style="margin: 28px 0;">\n    <a href="{{offer_url}}" style="background-color: #005ac2; color: #ffffff; padding: 12px 28px; text-decoration: none; border-radius: 8px; font-weight: 600; display: inline-block; font-size: 15px;">Shop Collection Now</a>\n  </div>\n  <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 32px 0 20px;" />\n  <p style="color: #6b7280; font-size: 12px;">You received this email because you subscribed to our updates. Changed your mind? <a href="{{unsubscribe_url}}" style="color: #005ac2; text-decoration: underline;">Unsubscribe here</a>.</p>\n</div>',
            smtp_profile_id: 0,
        },

        async init() {
            await Promise.all([
                this.loadSmtpProfiles(),
                this.loadTemplates(),
                this.loadTags(),
                this.loadGroups(),
                this.loadRecentHistory(),
                this.loadAiProviders(),
            ]);
            await this.fetchContacts();
            await this.refreshMonitorData();
        },


        get editorLineCount() {
            const count = (this.form.custom_message || '').split('\n').length;
            return Math.max(14, count + 2);
        },

        get contactsTotalPages() {
            return Math.max(1, Math.ceil(this.contactsTotal / this.contactsLimit));
        },

        get isAllSelected() {
            return this.contactsList.length > 0 && this.contactsList.every(c => this.selectedContactIds.includes(c.id));
        },

        get effectiveRecipientCount() {
            if (this.recipientMode === 'group') {
                return this.selectedGroupIds.length > 0 ? this.groupTotal : 0;
            }
            return this.selectedContactIds.length > 0 ? this.selectedContactIds.length : this.contactsTotal;
        },

        get selectedSenderLabel() {
            const p = this.smtpProfiles.find(x => x.id === this.form.smtp_profile_id);
            return p ? p.label + ' <' + p.from_email + '>' : <?= json_encode(__('campaigns.compose.default_sender_label'), JSON_THROW_ON_ERROR) ?>;
        },

        get livePreviewContact() {
            if (this.contactsList && this.contactsList.length > 0 && this.livePreviewContactIndex > 0) {
                return this.contactsList[this.livePreviewContactIndex - 1];
            }
            return { name: 'Alex Doe', email: 'alex.doe@example.com' };
        },

        cycleNextRecipient() {
            if (!this.contactsList || this.contactsList.length === 0) return;
            this.livePreviewContactIndex = (this.livePreviewContactIndex + 1) % (this.contactsList.length + 1);
        },

        cyclePrevRecipient() {
            if (!this.contactsList || this.contactsList.length === 0) return;
            this.livePreviewContactIndex = (this.livePreviewContactIndex - 1 + (this.contactsList.length + 1)) % (this.contactsList.length + 1);
        },

        get renderedLivePreviewHtml() {
            let body = this.form.custom_message || '<p style="color: #9ca3af; font-family: sans-serif; padding: 24px; text-align: center;">' + <?= json_encode(__('campaigns.compose.preview_empty_body'), JSON_THROW_ON_ERROR) ?> + '</p>';
            const contact = this.livePreviewContact;
            const nameVal = contact.name || 'Alex Doe';
            const emailVal = contact.email || 'alex.doe@example.com';
            body = body.replace(/\{\{\s*name\s*\}\}/g, nameVal);
            body = body.replace(/\{\{\s*email\s*\}\}/g, emailVal);
            body = body.replace(/\{\{\s*unsubscribe_url\s*\}\}/g, '#unsubscribe');
            body = body.replace(/\{\{\s*unsubscribe_link\s*\}\}/g, '#unsubscribe');
            body = body.replace(/\{\{\s*preferences_url\s*\}\}/g, '#preferences');
            body = body.replace(/\{\{\s*preferences_link\s*\}\}/g, '#preferences');
            body = body.replace(/\{\{\s*offer_url\s*\}\}/g, 'https://example.com/offer');
            body = body.replace(/\{\{\s*track_pixel\s*\}\}/g, '');
            body = MarbleSend.fillLogoTag(body);

            const bgStyle = this.previewCanvasDark ? 'background-color: #191b23; color: #e1e2ec;' : 'background-color: #ffffff; color: #1f2937;';

            return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><style>body { margin: 0; padding: 16px; ' + bgStyle + ' font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; box-sizing: border-box; word-break: break-word; } img { max-width: 100%; height: auto; } a { color: #005ac2; }</style></head><body>' + body + '</body></html>';
        },

        syncGutterScroll(event) {
            const g = document.getElementById('editorGutter');
            if (g) {
                g.scrollTop = event.target.scrollTop;
            }
        },

        insertTab(event) {
            const textarea = event.target;
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const text = this.form.custom_message || '';
            this.form.custom_message = text.substring(0, start) + '  ' + text.substring(end);
            this.$nextTick(() => {
                textarea.selectionStart = textarea.selectionEnd = start + 2;
            });
        },

        formatHtml() {
            let code = this.form.custom_message || '';
            if (!code) return;
            let formatted = '';
            let pad = 0;
            const lines = code.replace(/>\s*</g, '>\n<').split('\n');
            for (let line of lines) {
                line = line.trim();
                if (!line) continue;
                if (line.match(/^<\/\w/)) pad = Math.max(0, pad - 1);
                formatted += '  '.repeat(pad) + line + '\n';
                if (line.match(/^<\w[^>]*[^\/]>$/) && !line.startsWith('<input') && !line.startsWith('<img') && !line.startsWith('<hr') && !line.startsWith('<br')) {
                    pad++;
                }
            }
            this.form.custom_message = formatted.trimEnd();
        },

        async loadSmtpProfiles() {
            try {
                const res = await MarbleSend.apiFetch('/api/smtp-profiles');
                this.smtpProfiles = (res && res.data !== undefined ? res.data : res) || [];
                const def = this.smtpProfiles.find(p => p.is_default);
                if (def) this.form.smtp_profile_id = def.id;
                else if (this.smtpProfiles.length > 0) this.form.smtp_profile_id = this.smtpProfiles[0].id;
                this.checkDeliverabilityWarning();
            } catch (e) {
                MarbleSend.toast(<?= json_encode(__('campaigns.errors.load_smtp_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
            }
        },

        deliverabilityWarningDomain: null,

        async checkDeliverabilityWarning() {
            this.deliverabilityWarningDomain = null;
            // The domain check is a Pro feature: without it the page never asks the server (it would answer 403).
            if (!<?= \App\Lib\Edition::can('deliverability_checker') ? 'true' : 'false' ?>) return;
            const profile = this.smtpProfiles.find(p => p.id === this.form.smtp_profile_id);
            const domain = profile ? (profile.from_email || '').split('@')[1] : null;
            if (!domain) return;

            try {
                const res = await MarbleSend.apiFetch('/api/deliverability?domain=' + encodeURIComponent(domain));
                const data = res && res.data !== undefined ? res.data : res;
                const failed = ['spf', 'dkim', 'dmarc'].some(k => data[k] && data[k].status === 'fail');
                if (failed) this.deliverabilityWarningDomain = domain;
            } catch (e) {
                // Deliverability is session-only; if this fails (e.g. no
                // permission), silently skip the banner rather than block compose.
            }
        },

        getDeliverabilityWarningText() {
            return <?= json_encode(__('campaigns.deliverability_warning'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>.replace(':domain', this.deliverabilityWarningDomain || '');
        },

        async loadTemplates() {
            try {
                const res = await MarbleSend.apiFetch('/api/templates');
                this.templates = (res && res.data !== undefined ? res.data : res) || [];
            } catch (e) {}
        },

        async loadAiProviders() {
            this.aiProvidersError = null;
            try {
                const res = await MarbleSend.apiFetch('/api/ai-providers');
                this.aiProviders = (res && Array.isArray(res.data)) ? res.data : [];
            } catch (e) {
                this.aiProviders = [];
                this.aiProvidersError = e.message || <?= json_encode(__('campaigns.msg.failed_to_load_ai_providers'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            }
        },

        async generateSubjectVariants(target) {
            this.subjectVariantsTarget = target;
            if (!this.form.custom_message || this.aiProviders.length === 0 || this.subjectVariantsLoading) {
                if (this.aiProvidersError) {
                    MarbleSend.toast(<?= json_encode(__('campaigns.errors.load_ai_providers_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
                } else if (this.aiProviders.length === 0) {
                    MarbleSend.toast(<?= json_encode(__('campaigns.errors.no_ai_provider'), JSON_THROW_ON_ERROR) ?>, 'error');
                }
                return;
            }
            this.subjectVariantsLoading = true;
            try {
                const provider = this.aiProviders[0];
                const model = (provider.models || [])[0];
                const res = await MarbleSend.apiFetch('/api/ai/generate', { method: 'POST', body: JSON.stringify({ mode: 'subjects', provider_id: provider.id, model_id: model ? model.id : null, current_html: this.form.custom_message }) });
                this.subjectVariants = res.subjects || [];
                if ((target === 'auto_resend' || target === 'ab_test_b') && this.subjectVariants.length === 0) MarbleSend.toast(<?= json_encode(__('campaigns.errors.no_subject_variants'), JSON_THROW_ON_ERROR) ?>, 'error');
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('campaigns.errors.subject_variants_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.subjectVariantsLoading = false;
            }
        },

        calcAbSamplePerVariant() {
            const total = this.selectedCount > 0 ? this.selectedCount : (this.contactsTotal || 0);
            const pct = Math.max(10, Math.min(50, this.abTest.sample_percentage || 20));
            return Math.max(1, Math.floor((total * pct) / 200)).toLocaleString();
        },
        calcAbRemainder() {
            const total = this.selectedCount > 0 ? this.selectedCount : (this.contactsTotal || 0);
            const pct = Math.max(10, Math.min(50, this.abTest.sample_percentage || 20));
            const perVariant = Math.max(1, Math.floor((total * pct) / 200));
            const remainder = Math.max(0, total - (perVariant * 2));
            return remainder.toLocaleString();
        },
        getAbAudienceBreakdownText() {
            const total = this.selectedCount > 0 ? this.selectedCount : (this.contactsTotal || 0);
            return (<?= json_encode(__('campaigns.recipients_total_count'), JSON_THROW_ON_ERROR) ?>).replace(':count', total.toLocaleString());
        },
        insertTagToVariantB(tag) {
            this.abTest.variant_b_subject = (this.abTest.variant_b_subject ? this.abTest.variant_b_subject + ' ' : '') + tag;
        },

        async loadGroups() {
            this.groupsLoading = true;
            this.groupsError = null;
            try {
                const res = await MarbleSend.apiFetch('/api/groups');
                const data = res && res.data !== undefined ? res.data : res;
                this.groups = Array.isArray(data.groups) ? data.groups : [];
                this.selectedGroupIds = this.selectedGroupIds.filter(id => this.groups.some(g => g.id === id));
            } catch (e) {
                this.groupsError = (e && e.message) || <?= json_encode(__('contacts.groups.load_error'), JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.groupsLoading = false;
            }
        },

        setRecipientMode(mode) {
            this.recipientMode = mode;
            if (mode === 'group') this.refreshGroupTotal();
        },

        // Exact distinct count of ACTIVE contacts in the picked groups (a contact in 2 groups counts once).
        async refreshGroupTotal() {
            if (this.selectedGroupIds.length === 0) {
                this.groupTotal = 0;
                return;
            }
            const requested = this.selectedGroupIds.join(',');
            try {
                let url = '/api/contacts?status=active&limit=1&group_id=' + encodeURIComponent(requested);
                if (this.selectedExcludeGroupIds.length > 0) {
                    url += '&exclude_group_id=' + encodeURIComponent(this.selectedExcludeGroupIds.join(','));
                }
                if (this.selectedExcludeTag) {
                    url += '&exclude_tag=' + encodeURIComponent(this.selectedExcludeTag);
                }
                const res = await MarbleSend.apiFetch(url);
                if (requested === this.selectedGroupIds.join(',')) {
                    this.groupTotal = res.total || 0;
                }
            } catch (e) {
                MarbleSend.toast(<?= json_encode(__('campaigns.errors.load_contacts_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
            }
        },

        async loadTags() {
            try {
                const res = await MarbleSend.apiFetch('/api/contacts/tags');
                this.availableTags = (res && res.tags) ? res.tags : [];
            } catch (e) {}
        },

        async loadRecentHistory() {
            try {
                const res = await MarbleSend.apiFetch('/api/campaigns?limit=5');
                const data = res && res.data !== undefined ? res.data : res;
                this.recentHistory = data.data || data || [];
            } catch (e) {}
        },

        async fetchContacts() {
            this.contactsLoading = true;
            try {
                let url = '/api/contacts?status=active&page=' + this.contactsPage + '&limit=' + this.contactsLimit;
                if (this.selectedTag) url += '&tag=' + encodeURIComponent(this.selectedTag);
                if (this.selectedGroupFilter) url += '&group_id=' + encodeURIComponent(this.selectedGroupFilter);
                if (this.selectedExcludeGroupFilter) url += '&exclude_group_id=' + encodeURIComponent(this.selectedExcludeGroupFilter);
                if (this.selectedExcludeTag) url += '&exclude_tag=' + encodeURIComponent(this.selectedExcludeTag);
                if (this.searchContacts) url += '&search=' + encodeURIComponent(this.searchContacts);

                const res = await MarbleSend.apiFetch(url);
                this.contactsList = res.data || [];
                this.contactsTotal = res.total || 0;

                if (this.selectedContactIds.length === 0 && this.contactsList.length > 0) {
                    this.selectedContactIds = this.contactsList.map(c => c.id);
                }
            } catch (e) {
                MarbleSend.toast(<?= json_encode(__('campaigns.errors.load_contacts_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.contactsLoading = false;
            }
        },

        async onRecipientFilterChange() {
            this.contactsPage = 1;
            await this.fetchContacts();
            this.selectedContactIds = this.contactsList.map(c => c.id);
        },

        async changeContactPage(page) {
            if (page >= 1 && page <= this.contactsTotalPages) {
                this.contactsPage = page;
                await this.fetchContacts();
            }
        },

        toggleContactSelect(id) {
            const idx = this.selectedContactIds.indexOf(id);
            if (idx > -1) {
                this.selectedContactIds.splice(idx, 1);
            } else {
                this.selectedContactIds.push(id);
            }
        },

        toggleSelectAllContacts() {
            if (this.isAllSelected) {
                this.selectedContactIds = [];
            } else {
                this.selectedContactIds = this.contactsList.map(c => c.id);
            }
        },

        onTemplateSelect() {
            if (!this.form.template_id) return;
            const tpl = this.templates.find(t => t.id === this.form.template_id);
            if (tpl) {
                this.form.custom_subject = tpl.subject || '';
                this.form.custom_message = tpl.html_body || '';
                if (!this.form.name) {
                    this.form.name = tpl.name;
                }
            }
        },

        insertTag(tag) {
            this.form.custom_message = (this.form.custom_message || '') + ' ' + tag;
        },

        insertMediaImage(asset) {
            if (!asset || !asset.url) return;
            const fullUrl = asset.url.startsWith('http') ? asset.url : (window.location.origin + asset.url);
            const alt = asset.alt_text || asset.original_name || '';
            const width = asset.width ? ` width="${asset.width}"` : '';
            const imgTag = `<img src="${fullUrl}" alt="${alt}"${width} style="max-width:100%;height:auto;border-radius:8px;display:block;margin:16px 0;" />`;
            this.form.custom_message = (this.form.custom_message || '') + "\n" + imgTag;
            this.refreshLivePreview();
            MarbleSend.toast(<?= json_encode(__('campaigns.toast.image_inserted'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
        },

        openTestEmailModal() {
            this.testModalOpen = true;
        },

        async doSendTestEmail() {
            if (!this.testEmailAddress) return;
            this.sendingTest = true;
            try {
                const res = await MarbleSend.apiFetch('/api/campaigns/test-send', {
                    method: 'POST',
                    body: JSON.stringify({
                        to: this.testEmailAddress,
                        subject: this.form.custom_subject || <?= json_encode(__('campaigns.compose.no_subject_fallback'), JSON_THROW_ON_ERROR) ?>,
                        html: this.form.custom_message || '',
                        smtp_profile_id: this.form.smtp_profile_id,
                    }),
                });
                const data = res && res.data !== undefined ? res.data : res;
                if (data && data.ok === false) {
                    MarbleSend.toast(data.smtp_error || <?= json_encode(__('campaigns.errors.test_email_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
                } else {
                    MarbleSend.toast(<?= json_encode(__('campaigns.test_email_sent_toast'), JSON_THROW_ON_ERROR) ?>.replace(':email', this.testEmailAddress), 'success');
                    this.testModalOpen = false;
                }
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('campaigns.errors.send_test_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.sendingTest = false;
            }
        },

        async openConfirmSendModal() {
            if (!this.form.name) {
                MarbleSend.toast(<?= json_encode(__('campaigns.validation.name_required'), JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            if (!this.form.custom_subject) {
                MarbleSend.toast(<?= json_encode(__('campaigns.validation.subject_required'), JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            if (!this.form.custom_message) {
                MarbleSend.toast(<?= json_encode(__('campaigns.validation.body_required'), JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            if (this.effectiveRecipientCount === 0) {
                MarbleSend.toast(<?= json_encode(__('campaigns.validation.no_recipients'), JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            this.preflightLoading = true;
            this.preflightWarnings = [];
            try {
                const res = await MarbleSend.apiFetch('/api/campaigns/preflight', {
                    method: 'POST',
                    body: JSON.stringify({ subject: this.form.custom_subject, html: this.form.custom_message, locale: document.documentElement.lang || 'en' }),
                });
                this.preflightWarnings = res.warnings || [];
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('campaigns.errors.preflight_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.preflightLoading = false;
                this.confirmSendOpen = true;
            }
        },

        async scanLinks() {
            this.linkScanLoading = true;
            this.linkScanDone = false;
            try {
                const res = await MarbleSend.apiFetch('/api/campaigns/check-links', {
                    method: 'POST',
                    body: JSON.stringify({ html: this.form.custom_message }),
                });
                this.linkScanResults = res || { results: [], total: 0, broken: 0 };
                this.linkScanDone = true;
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('campaigns.toast.scan_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.linkScanLoading = false;
            }
        },

        autoFixUnsubscribe() {
            const unsubRegex = /<a\b[^>]*\bhref\s*=\s*["']\s*(?:#unsubscribe|unsubscribe|\/?unsubscribe(?:\.php)?)[^"'>\s]*\s*["'][^>]*>/i;
            if (unsubRegex.test(this.form.custom_message)) {
                this.form.custom_message = this.form.custom_message.replace(
                    /(<a\b[^>]*\bhref\s*=\s*["'])\s*(?:#unsubscribe|unsubscribe|\/?unsubscribe(?:\.php)?)[^"'>\s]*(\s*["'][^>]*>)/i,
                    '$1{{unsubscribe_url}}$2'
                );
            } else {
                this.form.custom_message += '\n<p style="text-align: center; font-size: 12px; color: #6b7280; margin-top: 24px;"><a href="{{unsubscribe_url}}" style="color: #6b7280; text-decoration: underline;">Unsubscribe</a></p>';
            }
            MarbleSend.toast(<?= json_encode(__('campaigns.preflight.autofix_success'), JSON_THROW_ON_ERROR) ?>, 'success');
            this.openConfirmSendModal();
        },

        async saveDraft() {
            if (!this.form.name) {
                MarbleSend.toast(<?= json_encode(__('campaigns.validation.name_required'), JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            this.savingDraft = true;
            try {
                const payload = {
                    name: this.form.name,
                    template_id: this.form.template_id || null,
                    custom_subject: this.form.custom_subject,
                    custom_message: this.form.custom_message,
                    smtp_profile_id: this.form.smtp_profile_id,
                    utm: this.utm.enabled ? this.utm : { enabled: false },
                    auto_resend: this.autoResend.enabled ? this.autoResend : { enabled: false },
                    ab_test: this.abTest.enabled ? this.abTest : { enabled: false },
                };
                const res = await MarbleSend.apiFetch('/api/campaigns', {
                    method: 'POST',
                    body: JSON.stringify(payload)
                });
                MarbleSend.toast(<?= json_encode(__('campaigns.draft_saved_toast'), JSON_THROW_ON_ERROR) ?>.replace(':id', res.campaignId), 'success');
                await this.loadRecentHistory();
                await this.refreshMonitorData();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('campaigns.errors.save_draft_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.savingDraft = false;
            }
        },

        dismissMonitor() {
            if (this.autoDismissTimer) {
                clearTimeout(this.autoDismissTimer);
                this.autoDismissTimer = null;
            }
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
            this.currentMonitor.visible = false;
            setTimeout(() => {
                if (!this.currentMonitor.visible) {
                    this.currentMonitor.id = null;
                    this.currentMonitor.status = 'idle';
                }
            }, 350);
        },

        async doSend() {
            this.confirmSendOpen = false;
            this.sending = true;
            window.scrollTo({ top: 0, behavior: 'smooth' });

            const groupMode = this.recipientMode === 'group';
            const recipientEst = groupMode
                ? (this.groupTotal || 1)
                : ((this.selectedContactIds.length > 0 && this.selectedContactIds.length < this.contactsTotal)
                    ? this.selectedContactIds.length
                    : (this.contactsTotal || 1));

            if (this.autoDismissTimer) {
                clearTimeout(this.autoDismissTimer);
                this.autoDismissTimer = null;
            }
            this.currentMonitor = {
                id: null,
                name: this.form.name || ('Campaign ' + new Date().toLocaleTimeString()),
                status: 'sending',
                recipientCount: recipientEst,
                counts: { pending: recipientEst, processing: 0, sent: 0, failed: 0 },
                recentEvents: [],
                workerWarning: false,
                completedAt: null,
                visible: true,
            };

            try {
                // 1. Create draft
                const draftPayload = {
                    name: this.form.name,
                    template_id: this.form.template_id || null,
                    custom_subject: this.form.custom_subject,
                    custom_message: this.form.custom_message,
                    smtp_profile_id: this.form.smtp_profile_id,
                    utm: this.utm.enabled ? this.utm : { enabled: false },
                    auto_resend: this.autoResend.enabled ? this.autoResend : { enabled: false },
                    ab_test: this.abTest.enabled ? this.abTest : { enabled: false },
                };

                const draftRes = await MarbleSend.apiFetch('/api/campaigns', {
                    method: 'POST',
                    body: JSON.stringify(draftPayload),
                });

                const campaignId = draftRes.campaignId;

                // 2. Queue and send
                const sendPayload = {
                    skip_already_received: this.skipAlreadyReceived,
                };

                if (groupMode) {
                    // Whole group(s): send the GROUP filter (resolved server-side), never the current page's ids.
                    sendPayload.filter = {
                        groupIds: [...this.selectedGroupIds],
                        ...(this.selectedExcludeGroupIds.length > 0 ? { excludeGroupIds: [...this.selectedExcludeGroupIds] } : {}),
                        ...(this.selectedExcludeTag ? { excludeTags: [this.selectedExcludeTag] } : {}),
                    };
                } else if (this.selectedContactIds.length > 0 && this.selectedContactIds.length < this.contactsTotal) {
                    sendPayload.contactIds = this.selectedContactIds;
                } else {
                    sendPayload.filter = {
                        tags: this.selectedTag ? [this.selectedTag] : [],
                        groupIds: this.selectedGroupFilter ? [Number(this.selectedGroupFilter)] : [],
                        ...(this.selectedExcludeGroupFilter ? { excludeGroupIds: [Number(this.selectedExcludeGroupFilter)] } : {}),
                        ...(this.selectedExcludeTag ? { excludeTags: [this.selectedExcludeTag] } : {}),
                        search: this.searchContacts || null,
                    };
                }

                const sendRes = await MarbleSend.apiFetch('/api/campaigns/' + campaignId + '/send', {
                    method: 'POST',
                    body: JSON.stringify(sendPayload),
                });

                const queuedCount = sendRes.queuedCount ?? sendRes.queued ?? recipientEst;
                const skippedCount = sendRes.skippedCount ?? sendRes.skipped ?? 0;

                this.currentMonitor.id = campaignId;
                this.currentMonitor.name = draftPayload.name || ('Campaign #' + campaignId);
                this.currentMonitor.recipientCount = queuedCount;
                this.currentMonitor.counts.pending = queuedCount;

                MarbleSend.toast(<?= json_encode(__('campaigns.compose.result'), JSON_THROW_ON_ERROR) ?>.replace(':queued', queuedCount).replace(':skipped', skippedCount), 'success');

                this.resetForm();
                await this.loadRecentHistory();
                await this.refreshMonitorData(campaignId);
            } catch (err) {
                this.dismissMonitor();
                MarbleSend.toast(err.message || <?= json_encode(__('campaigns.errors.send_campaign_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.sending = false;
            }
        },

        resetForm() {
            this.form.name = '';
            this.form.template_id = '';
            this.form.custom_subject = '';
            this.form.custom_message = '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 24px; color: #222222; line-height: 1.6;">\n  <h1 style="color: #111827; font-size: 24px; font-weight: 700; margin-bottom: 16px;">Hello {{name}},</h1>\n  <p style="font-size: 16px; color: #374151; margin-bottom: 20px;">The wait is over. Our special summer collection and exclusive product announcements have officially arrived.</p>\n  <div style="margin: 28px 0;">\n    <a href="{{offer_url}}" style="background-color: #005ac2; color: #ffffff; padding: 12px 28px; text-decoration: none; border-radius: 8px; font-weight: 600; display: inline-block; font-size: 15px;">Shop Collection Now</a>\n  </div>\n  <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 32px 0 20px;" />\n  <p style="color: #6b7280; font-size: 12px;">You received this email because you subscribed to our updates. Changed your mind? <a href="{{unsubscribe_url}}" style="color: #005ac2; text-decoration: underline;">Unsubscribe here</a>.</p>\n</div>';
            this.selectedContactIds = this.contactsList.map(c => c.id);
        },

        async refreshMonitorData(targetId = null) {
            try {
                // Find target campaign:
                // 1. targetId passed explicitly (e.g. from doSend)
                // 2. Active monitor that is currently visible
                // 3. Any campaign in recentHistory with status === 'sending'
                let target = null;
                const activeId = targetId || (this.currentMonitor && this.currentMonitor.visible ? this.currentMonitor.id : null);

                if (activeId) {
                    target = this.recentHistory.find(c => c.id == activeId);
                    if (!target) {
                        target = {
                            id: activeId,
                            name: (this.currentMonitor && this.currentMonitor.id == activeId && this.currentMonitor.name)
                                ? this.currentMonitor.name
                                : ('Campaign #' + activeId),
                            status: (this.currentMonitor && this.currentMonitor.id == activeId) ? this.currentMonitor.status : 'sending',
                            recipient_count: (this.currentMonitor && this.currentMonitor.id == activeId) ? this.currentMonitor.recipientCount : 0,
                            sent_count: (this.currentMonitor && this.currentMonitor.id == activeId) ? this.currentMonitor.counts.sent : 0,
                            failed_count: (this.currentMonitor && this.currentMonitor.id == activeId) ? this.currentMonitor.counts.failed : 0,
                        };
                    }
                }

                if (!target) {
                    const activeSending = this.recentHistory.find(c => c.status === 'sending');
                    if (activeSending) {
                        target = activeSending;
                    }
                }

                if (!target) {
                    if (this.currentMonitor.status === 'sending' || this.currentMonitor.visible) {
                        this.dismissMonitor();
                    }
                    return;
                }

                const prog = await MarbleSend.apiFetch('/api/campaigns/' + target.id + '/progress');
                const recipientCount = prog.recipientCount || target.recipient_count || 0;
                const counts = prog.counts || {
                    pending: 0,
                    processing: 0,
                    sent: target.sent_count || 0,
                    failed: target.failed_count || 0,
                };

                let status = prog.status || target.status;
                const pending = counts.pending || 0;
                const processing = counts.processing || 0;
                const sent = counts.sent || 0;
                const failed = counts.failed || 0;
                const totalProcessed = sent + failed;
                const abTest = prog.abTest || target.ab_test || null;
                const isAbTesting = Boolean(abTest && abTest.enabled && abTest.status === 'testing');

                // An active sending task exists only if status is sending AND queue items are pending or processing
                const hasActiveSendTask = (status === 'sending') && (pending > 0 || processing > 0);
                const wasAlreadyVisible = Boolean(this.currentMonitor && this.currentMonitor.visible);
                const isUserInitiated = Boolean(targetId);

                // If monitor was not already visible and not triggered by user send,
                // do not show monitor if there is no active queue sending task.
                if (!wasAlreadyVisible && !isUserInitiated && !hasActiveSendTask) {
                    if (this.currentMonitor.visible) {
                        this.dismissMonitor();
                    }
                    return;
                }

                if (status === 'sending' && pending === 0 && processing === 0 && (totalProcessed >= recipientCount || sent > 0 || failed > 0)) {
                    if (!isAbTesting) {
                        status = sent > 0 ? 'completed' : 'failed';
                    }
                }

                const completedAt = prog.completedAt || target.completed_at || (status === 'completed' ? (target.completed_at || new Date().toISOString()) : null);
                const wasSending = this.currentMonitor.status === 'sending' || target.status === 'sending';

                this.currentMonitor = {
                    id: target.id,
                    name: target.name || ('Campaign #' + target.id),
                    status: status,
                    recipientCount: recipientCount,
                    counts: counts,
                    recentEvents: prog.recentEvents || prog.failedLogs || [],
                    workerWarning: prog.workerWarning || false,
                    completedAt: completedAt,
                    abTest: abTest,
                    abStats: prog.abStats || null,
                    visible: true,
                };

                if (hasActiveSendTask) {
                    if (this.autoDismissTimer) {
                        clearTimeout(this.autoDismissTimer);
                        this.autoDismissTimer = null;
                    }
                    if (!this.pollTimer) {
                        this.pollTimer = setInterval(() => this.refreshMonitorData(), 1500);
                    }
                } else {
                    if (this.pollTimer) {
                        clearInterval(this.pollTimer);
                        this.pollTimer = null;
                    }
                    if (wasSending && (status === 'completed' || status === 'failed')) {
                        await this.loadRecentHistory();
                    }
                    // Auto-dismiss after 5 seconds only if user was actively watching the monitor
                    if (wasAlreadyVisible || isUserInitiated) {
                        if (!this.autoDismissTimer) {
                            this.autoDismissTimer = setTimeout(() => {
                                this.dismissMonitor();
                            }, 5000);
                        }
                    }
                }
            } catch (e) {}
        },

        calcPercent(part, total) {
            if (!total || total <= 0) return 0;
            return Math.min(100, Math.round(((part || 0) / total) * 100));
        },

        isRecent(dateStr) {
            if (!dateStr) return false;
            let normalized = String(dateStr).trim();
            if (!normalized.includes('Z') && !normalized.includes('+') && !normalized.includes('-')) {
                normalized = normalized.replace(' ', 'T') + 'Z';
            }
            const time = new Date(normalized).getTime();
            if (isNaN(time)) return false;
            const diff = Date.now() - time;
            return diff > -60000 && diff < 300000; // 5 minutes window (allowing up to 1m clock drift)
        },

        formatDate(isoStr) {
            if (!isoStr) return '—';
            const d = new Date(isoStr);
            return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) + ' · ' +
                   d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
        }
    };
}
</script>

<?php if (\App\Lib\Edition::can('media_library')): ?>
<?php require __DIR__ . '/partials/media-library-modal.php'; ?>
<?php endif; ?>
