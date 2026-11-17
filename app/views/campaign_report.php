<?php
/**
 * Campaign Report Analysis.
 *
 * Full-fidelity implementation of Campaign Report Analysis:
 * 1. Breadcrumbs & Header Actions with dynamic Campaign Switcher, View History, and Resend to Non-openers.
 * 2. Campaign Banner Info & Delivery Overview.
 * 3. UTM Metadata Row with Parameter Chips & Open Tracking Disclaimer.
 * 4. 4-Column Bento Stat Grid (Sent, Failed, Opened, Clicked with live rates).
 * 5. Recipient Delivery Log Table with live Status Filter, Search, CSV Export, and Pagination.
 * 6. Contextual Insight Cards:
 *    - Hourly Engagement Curve (real data from cm_email_logs).
 *    - Device Breakdown (Mobile, Desktop, Tablet with visual meters).
 *
 * @var int $campaignId passed from DashboardController::campaignReport
 */
?>
<style>
    .pulsing-dot { animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
    @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: .3; } }
</style>

<div x-data="campaignReportAnalysis(<?= (int) $campaignId ?>)" class="flex flex-col gap-8 max-w-7xl mx-auto">

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 1. BREADCRUMBS & HEADER ACTIONS                         -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-6">
        <div class="space-y-2">
            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns'), ENT_QUOTES, 'UTF-8') ?>"
               class="group inline-flex items-center gap-1.5 text-primary text-xs md:text-sm font-semibold transition-colors">
                <svg class="w-4 h-4 group-hover:-translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span><?= htmlspecialchars(__('campaign_report.back_to_campaigns'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>

            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl sm:text-3xl font-bold font-display text-on-surface tracking-tight"
                    x-text="report.campaign ? report.campaign.name : <?= htmlspecialchars(json_encode(__('campaign_report.loading_campaign'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></h1>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns-report'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </a>

                <!-- Live Status Badge with Pulsing Dot -->
                <template x-if="report.campaign">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-mono font-bold uppercase border"
                          :class="{
                              'bg-secondary/10 border-secondary/30 text-secondary': report.campaign.status === 'completed',
                              'bg-primary/10 border-primary/30 text-primary': report.campaign.status === 'sending',
                              'bg-error/10 border-error/30 text-error': report.campaign.status === 'failed',
                              'bg-surface-container-highest border-outline-variant text-on-surface-variant': report.campaign.status === 'draft' || report.campaign.status === 'idle'
                          }">
                        <span class="w-2 h-2 rounded-full pulsing-dot"
                              :class="{
                                  'bg-secondary': report.campaign.status === 'completed',
                                  'bg-primary': report.campaign.status === 'sending',
                                  'bg-error': report.campaign.status === 'failed',
                                  'bg-on-surface-variant': report.campaign.status === 'draft' || report.campaign.status === 'idle'
                              }"></span>
                        <span x-text="report.campaign.status === 'sending' ? <?= htmlspecialchars(json_encode(__('campaign_report.live_updating_badge'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : (campaignStatusLabels[report.campaign.status] || report.campaign.status)"></span>
                    </span>
                </template>
            </div>

            <!-- Metadata tags row (ID, Origin, Sent Date) -->
            <div class="flex flex-wrap items-center gap-4 text-xs font-mono text-on-surface-variant pt-1">
                <span class="flex items-center gap-1.5">
                    <span class="opacity-60 uppercase"><?= htmlspecialchars(__('campaign_report.meta.id_label'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="text-on-surface font-semibold" x-text="report.campaign ? 'CMP-' + report.campaign.id : '—'"></span>
                </span>
                <span class="text-outline-variant/60">•</span>
                <span class="flex items-center gap-1.5">
                    <span class="opacity-60 uppercase"><?= htmlspecialchars(__('campaign_report.meta.origin_label'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="text-on-surface" x-text="report.campaign ? (campaignOriginLabels[report.campaign.origin] || report.campaign.origin) : campaignOriginLabels.manual"></span>
                </span>
                <span class="text-outline-variant/60">•</span>
                <span class="flex items-center gap-1.5">
                    <span class="opacity-60 uppercase"><?= htmlspecialchars(__('campaign_report.sent_at'), ENT_QUOTES, 'UTF-8') ?>:</span>
                    <span class="text-on-surface" x-text="formatDate(report.campaign ? report.campaign.sentAt || report.campaign.createdAt : '')"></span>
                </span>
            </div>
        </div>

        <!-- Header Actions: Switcher, History, Resend to Non-openers -->
        <div class="flex flex-wrap items-center gap-3">
            <!-- Campaign Switcher Dropdown -->
            <template x-if="campaignsList.length > 1">
                <div class="relative">
                    <select @change="switchCampaign($event.target.value)"
                            class="bg-surface-container-high border border-outline-variant rounded-lg text-on-surface text-xs font-medium py-2.5 pl-3 pr-8 focus:border-primary focus:outline-none transition-colors">
                        <template x-for="c in campaignsList" :key="c.id">
                            <option :value="c.id" :selected="c.id === campaignId" x-text="c.name + ' (#' + c.id + ')'"></option>
                        </template>
                    </select>
                </div>
            </template>

            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns/history'), ENT_QUOTES, 'UTF-8') ?>"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface text-xs font-semibold rounded-lg transition-all active:scale-95 shadow-sm">
                <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span><?= htmlspecialchars(__('campaign_report.view_history_btn'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>

<?php if (\App\Lib\Edition::can('dynamic_segments')): ?>
            <!-- Save Segment as Group Button -->
            <button type="button" @click="openSegmentModal()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface text-xs font-semibold rounded-lg transition-all active:scale-95 shadow-sm">
                <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-4.13a4 4 0 11-8 0 4 4 0 018 0zm6 0a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span><?= htmlspecialchars(__('campaign_report.segment.save_as_group_btn'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
<?php else: ?>
            <!-- Save Segment as Group Button (Pro) -->
            <button type="button" data-pro-gate="dynamic_segments"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface text-xs font-semibold rounded-lg transition-all">
                <span><?= htmlspecialchars(__('campaign_report.segment.save_as_group_btn'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
<?php endif; ?>

            <!-- Resend to Non-openers Button -->
            <button type="button" @click="openResendModal()" :disabled="resending || !canResend"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-primary hover:brightness-110 text-white text-xs font-bold rounded-lg transition-all active:scale-95 shadow-md shadow-primary/20 disabled:opacity-50 disabled:cursor-not-allowed">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                </svg>
                <span x-text="resending ? <?= htmlspecialchars(json_encode(__('campaign_report.resend_button_loading'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaign_report.resend_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
            </button>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 1B. LIVE TELEMETRY CONTROL BAR                          -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 rounded-xl bg-surface-container border border-outline-variant/60 text-xs shadow-sm">
        <div class="flex items-center gap-3 flex-wrap">
            <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full font-mono text-[11px] font-bold uppercase border"
                  :class="autoRefresh ? 'bg-secondary/15 border-secondary/30 text-secondary' : 'bg-surface-container-highest border-outline-variant text-on-surface-variant'">
                <span class="w-2 h-2 rounded-full" :class="autoRefresh ? 'bg-secondary pulsing-dot' : 'bg-on-surface-variant/40'"></span>
                <span x-text="autoRefresh ? <?= htmlspecialchars(json_encode(__('campaign_report.telemetry.auto_refresh_on'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaign_report.telemetry.auto_refresh_paused'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
            </span>
            <span class="text-on-surface-variant font-mono"
                  x-text="lastUpdatedSec === 0 ? <?= htmlspecialchars(json_encode(__('campaign_report.telemetry.updated_just_now'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaign_report.telemetry.updated_seconds_ago'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':sec', lastUpdatedSec)"></span>
        </div>

        <div class="flex items-center gap-2">
<?php if (\App\Lib\Edition::can('live_telemetry_geoip')): ?>
            <button type="button" @click="toggleAutoRefresh()"
                    class="px-3 py-1.5 rounded-lg border border-outline-variant hover:bg-surface-bright text-on-surface font-medium transition-colors"
                    x-text="autoRefresh ? <?= htmlspecialchars(json_encode(__('campaign_report.misc.pause'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaign_report.misc.resume'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></button>
<?php endif; ?>
            <button type="button" @click="manualRefresh()" :disabled="refreshing"
                    class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface font-semibold inline-flex items-center gap-1.5 transition-colors disabled:opacity-50">
                <svg class="w-3.5 h-3.5 text-primary" :class="{ 'animate-spin': refreshing }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span><?= htmlspecialchars(__('campaign_report.telemetry.refresh_btn'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 2. CAMPAIGN BANNER INFO / DELIVERY SUMMARY              -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <template x-if="report.campaign && report.campaign.autoResend && !report.campaign.autoResend.executed_at">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 bg-tertiary/10 border border-tertiary/30 rounded-xl">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-tertiary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div class="text-xs md:text-sm text-on-surface">
                    <span class="font-bold text-tertiary"><?= htmlspecialchars(__('campaign_report.auto_resend.title'), ENT_QUOTES, 'UTF-8') ?>:</span>
                    <span x-text="'<?= htmlspecialchars(__('campaign_report.auto_resend.scheduled_notice'), ENT_QUOTES, 'UTF-8') ?>'.replace(':days', report.campaign.autoResend.after_days).replace(':subject', report.campaign.autoResend.new_subject)"></span>
                </div>
            </div>
            <button type="button" @click="cancelAutoResend()" :disabled="cancellingResend"
                    class="px-3 py-1.5 rounded-lg bg-surface-container border border-outline-variant hover:bg-error/10 hover:text-error text-xs font-semibold transition-all shrink-0">
                <?= htmlspecialchars(__('campaign_report.auto_resend.cancel_btn'), ENT_QUOTES, 'UTF-8') ?>
            </button>
        </div>
    </template>

    <div class="flex items-center gap-4 p-4 bg-primary/10 border border-primary/20 rounded-xl">
        <svg class="w-5 h-5 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p class="text-xs md:text-sm text-on-surface leading-relaxed">
            <span x-text="getBannerSummary()"></span>
            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/campaigns/history'), ENT_QUOTES, 'UTF-8') ?>" class="text-primary font-bold ml-1.5 hover:underline underline-offset-4"><?= htmlspecialchars(__('campaign_report.view_full_history_link'), ENT_QUOTES, 'UTF-8') ?></a>
        </p>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 3. UTM METADATA ROW & DISCLAIMER                        -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-surface-container p-4 rounded-xl border border-outline-variant/60">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="px-2.5 py-1 rounded bg-surface-container-highest font-mono text-[10px] text-on-surface-variant uppercase tracking-wider font-semibold border border-outline-variant/50"><?= htmlspecialchars(__('campaign_report.utm_badge'), ENT_QUOTES, 'UTF-8') ?></span>
            <code class="font-mono text-xs text-primary bg-surface-container-low px-3 py-1 rounded-md border border-outline-variant/40 break-all"
                  x-text="getUtmQueryString()"></code>
        </div>
        <p class="text-[11px] text-on-surface-variant italic opacity-80">
            <?= htmlspecialchars(__('campaign_report.disclaimer'), ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 3B. HEAD-TO-HEAD A/B VARIANT COMPARISON ARENA           -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <template x-if="report.abTest && report.abTest.enabled">
        <div id="campaigns-report-ab-arena" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg space-y-6">
            <!-- Arena Header Bar -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-outline-variant/40">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="p-1.5 rounded-lg bg-secondary/15 text-secondary">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        </span>
                        <h2 class="text-base sm:text-lg font-bold font-display text-on-surface"><?= htmlspecialchars(__('campaign_report.ab_test.arena_title'), ENT_QUOTES, 'UTF-8') ?></h2>

                        <!-- Status Badge -->
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold uppercase border"
                              :class="{
                                  'bg-secondary/10 border-secondary/30 text-secondary': report.abTest.status === 'winner_selected' || report.abTest.status === 'completed',
                                  'bg-tertiary/10 border-tertiary/30 text-tertiary': report.abTest.status === 'testing',
                                  'bg-surface-container-highest border-outline-variant text-on-surface-variant': report.abTest.status === 'draft' || report.abTest.status === 'fallback_single' || report.abTest.status === 'cancelled_paused_license'
                              }">
                            <span class="w-1.5 h-1.5 rounded-full"
                                  :class="{
                                      'bg-secondary': report.abTest.status === 'winner_selected' || report.abTest.status === 'completed',
                                      'bg-tertiary pulsing-dot': report.abTest.status === 'testing',
                                      'bg-on-surface-variant': report.abTest.status === 'draft' || report.abTest.status === 'fallback_single' || report.abTest.status === 'cancelled_paused_license'
                                  }"></span>
                            <span x-text="report.abTest.status === 'testing' ? <?= htmlspecialchars(json_encode(__('campaign_report.ab_test.badge_testing'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : (report.abTest.status === 'winner_selected' ? <?= htmlspecialchars(json_encode(__('campaign_report.ab_test.badge_winner'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : (report.abTest.status === 'cancelled_paused_license' ? <?= htmlspecialchars(json_encode(__('campaign_report.ab_test.badge_cancelled'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaign_report.ab_test.badge_completed'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>))"></span>
                        </span>
                    </div>
                    <p class="text-xs font-mono text-on-surface-variant flex flex-wrap items-center gap-2 pt-0.5">
                        <span><?= htmlspecialchars(__('campaign_report.ab_test.evaluating_metric'), ENT_QUOTES, 'UTF-8') ?>: <strong class="text-on-surface" x-text="report.abTest.winning_metric === 'click_rate' ? <?= htmlspecialchars(json_encode(__('campaign_report.ab_test.metric_click_rate'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaign_report.ab_test.metric_open_rate'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></strong></span>
                        <template x-if="report.abTest.status === 'testing' && report.abTest.evaluate_after">
                            <span class="flex items-center gap-1 text-tertiary">
                                <span>•</span>
                                <span><?= htmlspecialchars(__('campaign_report.ab_test.eval_timer_prefix'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="font-bold" x-text="formatDate(report.abTest.evaluate_after)"></span>
                            </span>
                        </template>
                    </p>
                </div>

                <!-- Manual Override Controls (Visible when testing) -->
                <template x-if="report.abTest.status === 'testing'">
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <span class="text-[11px] font-mono text-on-surface-variant font-semibold mr-1"><?= htmlspecialchars(__('campaign_report.ab_test.manual_pick_title'), ENT_QUOTES, 'UTF-8') ?></span>
                        <button type="button" @click="selectWinner('A')" :disabled="selectingWinner"
                                class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-primary/10 border border-primary/30 text-primary text-xs font-bold transition-all active:scale-95 disabled:opacity-50">
                            <?= htmlspecialchars(__('campaign_report.ab_test.pick_a_btn'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                        <button type="button" @click="selectWinner('B')" :disabled="selectingWinner"
                                class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-secondary/10 border border-secondary/30 text-secondary text-xs font-bold transition-all active:scale-95 disabled:opacity-50">
                            <?= htmlspecialchars(__('campaign_report.ab_test.pick_b_btn'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                        <button type="button" @click="selectWinner('auto')" :disabled="selectingWinner"
                                class="px-3 py-1.5 rounded-lg bg-primary hover:brightness-110 text-white text-xs font-bold transition-all active:scale-95 shadow-sm disabled:opacity-50">
                            <?= htmlspecialchars(__('campaign_report.ab_test.auto_pick_btn'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    </div>
                </template>
            </div>

            <!-- 2-Column Duel Arena: Variant A vs Variant B -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Variant A Card -->
                <div class="p-5 rounded-xl bg-surface-container-low border transition-all shadow-sm space-y-4"
                     :class="{
                         'border-primary/60 ring-2 ring-primary/20': report.abTest.winner_variant === 'A',
                         'border-outline-variant/60': report.abTest.winner_variant !== 'A'
                     }">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-primary/15 text-primary border border-primary/30">
                                <?= htmlspecialchars(__('campaign_report.ab_test.variant_a'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <template x-if="report.abTest.winner_variant === 'A'">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-secondary/20 text-secondary border border-secondary/30 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-secondary" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    <span><?= htmlspecialchars(__('campaign_report.ab_test.winner_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                            </template>
                            <template x-if="report.abTest.status === 'testing' && report.abStats && report.abStats.leading_variant === 'A'">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-tertiary/20 text-tertiary border border-tertiary/30">
                                    <?= htmlspecialchars(__('campaign_report.ab_test.leading_badge'), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </template>
                        </div>
                        <template x-if="report.abStats && (report.abTest.winner_variant === 'A' || (report.abTest.status === 'testing' && report.abStats.leading_variant === 'A')) && report.abStats.relative_lift_pct > 0">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-secondary/15 text-secondary border border-secondary/30"
                                  x-text="'<?= htmlspecialchars(__('campaign_report.ab_test.relative_lift'), ENT_QUOTES, 'UTF-8') ?>'.replace(':lift', '+' + report.abStats.relative_lift_pct)"></span>
                        </template>
                    </div>

                    <!-- Subject Line -->
                    <div>
                        <p class="text-[10px] uppercase font-mono text-on-surface-variant font-semibold mb-1"><?= htmlspecialchars(__('campaign_report.stat.sent'), ENT_QUOTES, 'UTF-8') ?>: <span class="text-on-surface font-bold" x-text="(report.abStats && report.abStats.variants && report.abStats.variants.A ? report.abStats.variants.A.sent : (report.abTest.sample_a_count || 0)).toLocaleString()"></span> <?= htmlspecialchars(__('campaign_report.ab_test.sent_sample_label'), ENT_QUOTES, 'UTF-8') ?></p>
                        <h3 class="text-base font-bold text-on-surface leading-snug break-words" x-text="report.abTest.variant_a_subject || report.campaign.subject"></h3>
                    </div>

                    <!-- Meters -->
                    <div class="space-y-3 pt-2 border-t border-outline-variant/30 text-xs font-mono">
                        <!-- Open Rate Meter -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-on-surface-variant uppercase text-[11px] font-semibold"><?= htmlspecialchars(__('campaign_report.ab_test.open_rate_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="font-bold text-primary" x-text="report.abStats && report.abStats.variants && report.abStats.variants.A ? (report.abStats.variants.A.openRate * 100).toFixed(1) + '% (' + report.abStats.variants.A.opened.toLocaleString() + ')' : '0%'"></span>
                            </div>
                            <div class="h-2 w-full bg-surface-container-highest rounded-full overflow-hidden">
                                <div class="h-full bg-primary transition-all duration-500"
                                     :style="'width:' + (report.abStats && report.abStats.variants && report.abStats.variants.A ? (report.abStats.variants.A.openRate * 100) : 0) + '%'"></div>
                            </div>
                        </div>

                        <!-- Click Rate Meter -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-on-surface-variant uppercase text-[11px] font-semibold"><?= htmlspecialchars(__('campaign_report.ab_test.click_rate_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="font-bold text-secondary" x-text="report.abStats && report.abStats.variants && report.abStats.variants.A ? (report.abStats.variants.A.clickRate * 100).toFixed(1) + '% (' + report.abStats.variants.A.clicked.toLocaleString() + ')' : '0%'"></span>
                            </div>
                            <div class="h-2 w-full bg-surface-container-highest rounded-full overflow-hidden">
                                <div class="h-full bg-secondary transition-all duration-500"
                                     :style="'width:' + (report.abStats && report.abStats.variants && report.abStats.variants.A ? (report.abStats.variants.A.clickRate * 100) : 0) + '%'"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Variant B Card -->
                <div class="p-5 rounded-xl bg-surface-container-low border transition-all shadow-sm space-y-4"
                     :class="{
                         'border-secondary/60 ring-2 ring-secondary/20': report.abTest.winner_variant === 'B',
                         'border-outline-variant/60': report.abTest.winner_variant !== 'B'
                     }">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-secondary/15 text-secondary border border-secondary/30">
                                <?= htmlspecialchars(__('campaign_report.ab_test.variant_b'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <template x-if="report.abTest.winner_variant === 'B'">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-secondary/20 text-secondary border border-secondary/30 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-secondary" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    <span><?= htmlspecialchars(__('campaign_report.ab_test.winner_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                            </template>
                            <template x-if="report.abTest.status === 'testing' && report.abStats && report.abStats.leading_variant === 'B'">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-tertiary/20 text-tertiary border border-tertiary/30">
                                    <?= htmlspecialchars(__('campaign_report.ab_test.leading_badge'), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </template>
                        </div>
                        <template x-if="report.abStats && (report.abTest.winner_variant === 'B' || (report.abTest.status === 'testing' && report.abStats.leading_variant === 'B')) && report.abStats.relative_lift_pct > 0">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-secondary/15 text-secondary border border-secondary/30"
                                  x-text="'<?= htmlspecialchars(__('campaign_report.ab_test.relative_lift'), ENT_QUOTES, 'UTF-8') ?>'.replace(':lift', '+' + report.abStats.relative_lift_pct)"></span>
                        </template>
                    </div>

                    <!-- Subject Line -->
                    <div>
                        <p class="text-[10px] uppercase font-mono text-on-surface-variant font-semibold mb-1"><?= htmlspecialchars(__('campaign_report.stat.sent'), ENT_QUOTES, 'UTF-8') ?>: <span class="text-on-surface font-bold" x-text="(report.abStats && report.abStats.variants && report.abStats.variants.B ? report.abStats.variants.B.sent : (report.abTest.sample_b_count || 0)).toLocaleString()"></span> <?= htmlspecialchars(__('campaign_report.ab_test.sent_sample_label'), ENT_QUOTES, 'UTF-8') ?></p>
                        <h3 class="text-base font-bold text-on-surface leading-snug break-words" x-text="report.abTest.variant_b_subject"></h3>
                    </div>

                    <!-- Meters -->
                    <div class="space-y-3 pt-2 border-t border-outline-variant/30 text-xs font-mono">
                        <!-- Open Rate Meter -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-on-surface-variant uppercase text-[11px] font-semibold"><?= htmlspecialchars(__('campaign_report.ab_test.open_rate_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="font-bold text-primary" x-text="report.abStats && report.abStats.variants && report.abStats.variants.B ? (report.abStats.variants.B.openRate * 100).toFixed(1) + '% (' + report.abStats.variants.B.opened.toLocaleString() + ')' : '0%'"></span>
                            </div>
                            <div class="h-2 w-full bg-surface-container-highest rounded-full overflow-hidden">
                                <div class="h-full bg-primary transition-all duration-500"
                                     :style="'width:' + (report.abStats && report.abStats.variants && report.abStats.variants.B ? (report.abStats.variants.B.openRate * 100) : 0) + '%'"></div>
                            </div>
                        </div>

                        <!-- Click Rate Meter -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-on-surface-variant uppercase text-[11px] font-semibold"><?= htmlspecialchars(__('campaign_report.ab_test.click_rate_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="font-bold text-secondary" x-text="report.abStats && report.abStats.variants && report.abStats.variants.B ? (report.abStats.variants.B.clickRate * 100).toFixed(1) + '% (' + report.abStats.variants.B.clicked.toLocaleString() + ')' : '0%'"></span>
                            </div>
                            <div class="h-2 w-full bg-surface-container-highest rounded-full overflow-hidden">
                                <div class="h-full bg-secondary transition-all duration-500"
                                     :style="'width:' + (report.abStats && report.abStats.variants && report.abStats.variants.B ? (report.abStats.variants.B.clickRate * 100) : 0) + '%'"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rollout Summary Footer Bar -->
            <div class="p-3.5 rounded-xl bg-surface-container-low border border-outline-variant/40 flex items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-secondary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <p class="text-on-surface">
                        <template x-if="report.abTest.status === 'testing'">
                            <span x-text="'<?= htmlspecialchars(__('campaign_report.ab_test.rollout_summary_testing'), ENT_QUOTES, 'UTF-8') ?>'.replace(':count', (report.abTest.remainder_count || 0).toLocaleString()).replace(':pct', (100 - (report.abTest.sample_percentage || 20))).replace(':date', formatDate(report.abTest.evaluate_after || ''))"></span>
                        </template>
                        <template x-if="report.abTest.status === 'winner_selected'">
                            <span x-text="'<?= htmlspecialchars(__('campaign_report.ab_test.rollout_summary_selected'), ENT_QUOTES, 'UTF-8') ?>'.replace(':count', (report.abTest.remainder_count || 0).toLocaleString()).replace(':pct', (100 - (report.abTest.sample_percentage || 20))).replace(':variant', report.abTest.winner_variant || 'A')"></span>
                        </template>
                        <template x-if="report.abTest.status === 'completed'">
                            <span x-text="'<?= htmlspecialchars(__('campaign_report.ab_test.rollout_summary_completed'), ENT_QUOTES, 'UTF-8') ?>'.replace(':count', (report.abTest.remainder_count || 0).toLocaleString()).replace(':pct', (100 - (report.abTest.sample_percentage || 20))).replace(':variant', report.abTest.winner_variant || 'A')"></span>
                        </template>
                    </p>
                </div>
            </div>
        </div>
    </template>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 4. 4-COLUMN BENTO STATS GRID           -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div id="campaigns-report-kpi" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- 1. Sent Card -->
        <div class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 flex flex-col justify-between group hover:border-primary/50 transition-all shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <p class="font-mono text-xs text-on-surface-variant uppercase tracking-widest font-semibold"><?= htmlspecialchars(__('campaign_report.stat.sent'), ENT_QUOTES, 'UTF-8') ?></p>
                <div class="p-2 rounded-lg bg-primary/10 text-primary group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                </div>
            </div>
            <div class="flex items-baseline justify-between gap-2 mt-2">
                <div class="flex items-center gap-2">
                    <h3 class="text-3xl font-bold font-mono text-secondary" x-text="report.aggregates ? report.aggregates.sent.toLocaleString() : '0'">0</h3>
                    <template x-if="deltas.sent > 0">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold bg-secondary text-on-secondary shadow-sm" x-text="'+' + deltas.sent"></span>
                    </template>
                </div>
                <span class="text-xs text-secondary font-mono font-bold bg-secondary/10 px-2 py-0.5 rounded"
                      x-text="report.aggregates && report.aggregates.sent > 0 ? <?= htmlspecialchars(json_encode(__('campaign_report.stat.sent_rate_full'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : '0%'"></span>
            </div>
        </div>

        <!-- 2. Failed Card -->
        <div class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 flex flex-col justify-between group hover:border-error/50 transition-all shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <p class="font-mono text-xs text-on-surface-variant uppercase tracking-widest font-semibold"><?= htmlspecialchars(__('campaign_report.stat.failed'), ENT_QUOTES, 'UTF-8') ?></p>
                <div class="p-2 rounded-lg bg-error/10 text-error group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="flex items-baseline justify-between gap-2 mt-2">
                <div class="flex items-center gap-2">
                    <h3 class="text-3xl font-bold font-mono text-on-surface" x-text="report.aggregates ? report.aggregates.failed.toLocaleString() : '0'">0</h3>
                    <template x-if="deltas.failed > 0">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold bg-error text-white shadow-sm" x-text="'+' + deltas.failed"></span>
                    </template>
                </div>
                <span class="text-xs text-error font-mono font-bold bg-error/10 px-2 py-0.5 rounded"
                      x-text="getFailRateText()">0%</span>
            </div>
        </div>

        <!-- 3. Opened Card -->
        <div class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 flex flex-col justify-between group hover:border-primary/50 transition-all shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <p class="font-mono text-xs text-on-surface-variant uppercase tracking-widest font-semibold"><?= htmlspecialchars(__('campaign_report.stat.opened'), ENT_QUOTES, 'UTF-8') ?></p>
                <div class="p-2 rounded-lg bg-primary/10 text-primary group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                </div>
            </div>
            <div class="flex items-baseline justify-between gap-2 mt-2">
                <div class="flex items-center gap-2">
                    <h3 class="text-3xl font-bold font-mono text-primary" x-text="report.aggregates ? report.aggregates.opened.toLocaleString() : '0'">0</h3>
                    <template x-if="deltas.opened > 0">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold bg-primary text-on-primary shadow-sm" x-text="'+' + deltas.opened"></span>
                    </template>
                </div>
                <p class="font-mono text-primary font-bold text-xs">
                    <span x-text="report.aggregates && report.aggregates.openRate !== null ? (report.aggregates.openRate * 100).toFixed(1) + '%' : '0%'"></span>
                    <span class="text-on-surface-variant font-medium opacity-60 ml-0.5"><?= htmlspecialchars(__('campaign_report.stat.avg_rate_label'), ENT_QUOTES, 'UTF-8') ?></span>
                </p>
            </div>
        </div>

        <!-- 4. Clicked Card -->
        <div class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 flex flex-col justify-between group hover:border-secondary/50 transition-all shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <p class="font-mono text-xs text-on-surface-variant uppercase tracking-widest font-semibold"><?= htmlspecialchars(__('campaign_report.stat.clicked'), ENT_QUOTES, 'UTF-8') ?></p>
                <div class="p-2 rounded-lg bg-secondary/10 text-secondary group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122"/></svg>
                </div>
            </div>
            <div class="flex items-baseline justify-between gap-2 mt-2">
                <div class="flex items-center gap-2">
                    <h3 class="text-3xl font-bold font-mono text-on-surface" x-text="report.aggregates ? report.aggregates.clicked.toLocaleString() : '0'">0</h3>
                    <template x-if="deltas.clicked > 0">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold bg-secondary text-on-secondary shadow-sm" x-text="'+' + deltas.clicked"></span>
                    </template>
                </div>
                <p class="font-mono text-secondary font-bold text-xs">
                    <span x-text="report.aggregates && report.aggregates.ctr !== null ? (report.aggregates.ctr * 100).toFixed(1) + '%' : '0%'"></span>
                    <span class="text-on-surface-variant font-medium opacity-60 ml-0.5"><?= htmlspecialchars(__('campaign_report.stat.ctr_label'), ENT_QUOTES, 'UTF-8') ?></span>
                </p>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 5. RECIPIENT DELIVERY ACTIVITY TABLE                    -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div id="campaigns-report-table" class="rounded-2xl bg-surface-container border border-outline-variant/60 overflow-hidden shadow-lg flex flex-col">
        <!-- Table Filter Header -->
        <div class="p-4 border-b border-outline-variant/40 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4 bg-surface-container-low">
            <div class="flex flex-wrap items-center gap-3 flex-1">
                <!-- Status Filter Dropdown -->
                <select x-model="filter.status" @change="applyFilters()"
                        class="bg-surface-container-high border border-outline-variant rounded-lg text-on-surface text-xs font-medium py-2 px-3 focus:border-primary focus:outline-none">
                    <option value="all"><?= htmlspecialchars(__('campaign_report.status.all'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="sent"><?= htmlspecialchars(__('campaign_report.status.sent'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="opened"><?= htmlspecialchars(__('campaign_report.status.opened'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="clicked"><?= htmlspecialchars(__('campaign_report.status.clicked'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="failed"><?= htmlspecialchars(__('campaign_report.status.failed'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>

                <!-- Variant Filter Dropdown (shown when A/B test is present) -->
                <template x-if="report.abTest && report.abTest.enabled">
                    <select x-model="filter.variant" @change="applyFilters()"
                            class="bg-surface-container-high border border-outline-variant rounded-lg text-on-surface text-xs font-medium py-2 px-3 focus:border-primary focus:outline-none">
                        <option value="all"><?= htmlspecialchars(__('campaign_report.ab_test.filter_all_variants'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="A"><?= htmlspecialchars(__('campaign_report.ab_test.filter_variant_a'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="B"><?= htmlspecialchars(__('campaign_report.ab_test.filter_variant_b'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="winner"><?= htmlspecialchars(__('campaign_report.ab_test.filter_winner_rollout'), ENT_QUOTES, 'UTF-8') ?></option>
                    </select>
                </template>

<?php if (\App\Lib\Edition::can('live_telemetry_geoip')): ?>
                <!-- Country Filter Dropdown -->
                <select x-model="filter.country" @change="applyFilters()"
                        class="bg-surface-container-high border border-outline-variant rounded-lg text-on-surface text-xs font-medium py-2 px-3 focus:border-primary focus:outline-none">
                    <option value="all"><?= htmlspecialchars(__('campaign_report.filter_country'), ENT_QUOTES, 'UTF-8') ?></option>
                    <template x-for="c in countryBreakdown" :key="c.country_code">
                        <option :value="c.country_code" x-text="(c.country_flag ? c.country_flag + ' ' : '') + c.country_name + ' (' + c.opened + ')'"></option>
                    </template>
                </select>
<?php endif; ?>

                <!-- Search Input -->
                <div class="relative min-w-[240px] flex-1 max-w-sm">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text" x-model="filter.search" @input.debounce.300ms="applyFilters()"
                           placeholder="<?= htmlspecialchars(__('campaign_report.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                           class="w-full bg-surface-container-high border border-outline-variant rounded-lg pl-9 pr-4 py-2 text-xs text-on-surface placeholder:text-on-surface-variant/60 focus:border-primary focus:outline-none">
                </div>
            </div>

            <!-- Export CSV Button -->
            <a :href="getExportCsvUrl()"
               class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold rounded-lg border border-outline-variant hover:border-primary/50 transition-all shadow-sm">
                <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span><?= htmlspecialchars(__('campaign_report.export_csv'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>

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
            <div class="p-6 bg-error/10 border-b border-error text-on-surface flex items-center justify-between gap-4">
                <div>
                    <h3 class="font-bold text-error"><?= htmlspecialchars(__('common.error_generic'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-sm text-on-surface-variant" x-text="error"></p>
                </div>
                <button @click="fetchReport()" class="px-4 py-2 bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm rounded-lg border border-outline-variant font-medium transition-colors">
                    <?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </template>

        <template x-if="!loading && !error && report.data.length === 0">
            <div class="p-16 text-center text-on-surface-variant flex flex-col items-center gap-3">
                <svg class="w-12 h-12 opacity-40 text-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('campaign_report.empty'), ENT_QUOTES, 'UTF-8') ?></h3>
            </div>
        </template>

        <template x-if="!loading && !error && report.data.length > 0">
            <div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-surface-container/60 border-b border-outline-variant/60 text-on-surface-variant font-mono uppercase tracking-wider text-[11px]">
                                <th class="px-6 py-4 font-semibold"><?= htmlspecialchars(__('campaign_report.table.email'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th class="px-6 py-4 font-semibold"><?= htmlspecialchars(__('campaign_report.table.status'), ENT_QUOTES, 'UTF-8') ?></th>
<?php if (\App\Lib\Edition::can('live_telemetry_geoip')): ?>
                                <th class="px-6 py-4 font-semibold"><?= htmlspecialchars(__('campaign_report.table.country'), ENT_QUOTES, 'UTF-8') ?></th>
<?php endif; ?>
                                <th class="px-6 py-4 font-semibold"><?= htmlspecialchars(__('campaign_report.table.sent_at'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th class="px-6 py-4 font-semibold"><?= htmlspecialchars(__('campaign_report.table.opened_at'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th class="px-6 py-4 font-semibold"><?= htmlspecialchars(__('campaign_report.table.clicked_at'), ENT_QUOTES, 'UTF-8') ?></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/30 font-mono">
                            <template x-for="(r, idx) in report.data" :key="idx">
                                <tr class="hover:bg-surface-container-high/60 transition-colors group">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-medium text-primary block" x-text="r.email"></span>
                                            <template x-if="r.abVariant">
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase tracking-wider"
                                                      :class="{
                                                          'bg-primary/15 text-primary border border-primary/30': r.abVariant === 'A',
                                                          'bg-secondary/15 text-secondary border border-secondary/30': r.abVariant === 'B',
                                                          'bg-surface-container-highest text-on-surface-variant border border-outline-variant': r.abVariant === 'winner'
                                                      }"
                                                      x-text="r.abVariant === 'winner' ? 'WINNER' : 'VAR ' + r.abVariant"></span>
                                            </template>
                                        </div>
                                        <template x-if="r.name">
                                            <span class="text-[11px] text-on-surface-variant font-sans" x-text="r.name"></span>
                                        </template>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col gap-1">
                                            <template x-if="r.status === 'clicked'">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-secondary/15 text-secondary border border-secondary/30 text-[11px] font-bold uppercase w-fit">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5"/></svg>
                                                    <span><?= htmlspecialchars(__('campaign_report.status.clicked'), ENT_QUOTES, 'UTF-8') ?></span>
                                                </span>
                                            </template>
                                            <template x-if="r.status === 'opened'">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-primary/15 text-primary border border-primary/30 text-[11px] font-bold uppercase w-fit">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                    <span><?= htmlspecialchars(__('campaign_report.status.opened'), ENT_QUOTES, 'UTF-8') ?></span>
                                                </span>
                                            </template>
                                            <template x-if="r.status === 'sent'">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-surface-container-highest text-on-surface-variant border border-outline-variant text-[11px] font-bold uppercase w-fit">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                                    <span><?= htmlspecialchars(__('campaign_report.status.sent'), ENT_QUOTES, 'UTF-8') ?></span>
                                                </span>
                                            </template>
                                            <template x-if="r.status === 'failed'">
                                                <div>
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-error/15 text-error border border-error/30 text-[11px] font-bold uppercase w-fit"
                                                          :title="r.isHardBounce ? hardBounceTooltip : ''">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                        <span x-text="r.isHardBounce ? hardBounceLabel : <?= htmlspecialchars(json_encode(__('campaign_report.status.failed'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                                                    </span>
                                                    <span class="text-[10px] text-error font-medium block mt-1 font-sans" x-text="r.failedReason || <?= htmlspecialchars(json_encode(__('campaign_report.delivery_failure_fallback'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </td>
<?php if (\App\Lib\Edition::can('live_telemetry_geoip')): ?>
                                    <td class="px-6 py-4 font-sans">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-sm" x-text="r.countryFlag"></span>
                                            <span class="text-on-surface text-xs" x-text="r.countryName || '-'"></span>
                                        </div>
                                    </td>
<?php endif; ?>
                                    <td class="px-6 py-4 text-on-surface-variant font-sans" x-text="formatDate(r.sentAt)"></td>
                                    <td class="px-6 py-4 font-sans" :class="r.openedAt ? 'text-primary font-bold' : 'text-on-surface-variant opacity-50'" x-text="formatDate(r.openedAt)"></td>
                                    <td class="px-6 py-4 font-sans" :class="r.clickedAt ? 'text-secondary font-bold' : 'text-on-surface-variant opacity-50'" x-text="formatDate(r.clickedAt)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <div class="px-6 py-4 bg-surface-container-low border-t border-outline-variant/40 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-on-surface-variant">
                    <p x-text="<?= htmlspecialchars(json_encode(__('campaign_report.pagination.showing'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':from', ((page - 1) * limit) + 1).replace(':total', report.total).replace(':end', Math.min(page * limit, report.total))"></p>
                    <div class="flex items-center gap-2">
                        <button @click="changePage(page - 1)" :disabled="page <= 1"
                                class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface font-medium disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                            <?= htmlspecialchars(__('common.previous'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                        <span class="px-2 font-mono text-on-surface font-semibold" x-text="page + ' / ' + totalPages"></span>
                        <button @click="changePage(page + 1)" :disabled="page >= totalPages"
                                class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant text-on-surface font-medium disabled:opacity-40 disabled:cursor-not-allowed transition-colors">
                            <?= htmlspecialchars(__('common.next'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- 6. CONTEXTUAL INSIGHT CARDS                             -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div id="campaigns-report-insights" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- 1. Hourly Engagement Curve -->
        <div class="p-6 sm:p-8 rounded-2xl bg-surface-container border border-outline-variant/60 relative overflow-hidden group shadow-sm flex flex-col justify-between">
            <div class="flex justify-between items-center mb-4">
                <h4 class="text-lg font-bold text-on-surface flex items-center gap-2">
                    <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/>
                    </svg>
                    <span><?= htmlspecialchars(__('campaign_report.insights.hourly_curve_title'), ENT_QUOTES, 'UTF-8') ?></span>
                </h4>
                <span class="text-xs font-mono text-on-surface-variant bg-surface-container-highest px-2.5 py-1 rounded-md border border-outline-variant/40"><?= htmlspecialchars(__('campaign_report.insights.opens_by_hour_badge'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <!-- Bar Chart Visualization -->
            <div class="flex items-end justify-between gap-2.5 mt-6 pt-4 border-b border-outline-variant/40 pb-2" style="height: 180px;">
                <template x-for="(bar, idx) in hourlyCurve" :key="idx">
                    <div class="flex-1 flex flex-col items-center justify-end h-full gap-1 group/bar relative">
                        <!-- Tooltip on hover -->
                        <div class="opacity-0 group-hover/bar:opacity-100 absolute -top-8 left-1/2 -translate-x-1/2 bg-surface-container-highest text-on-surface border border-outline-variant text-[10px] font-mono px-2 py-0.5 rounded shadow-md pointer-events-none transition-opacity z-20 whitespace-nowrap">
                            <span x-text="<?= htmlspecialchars(json_encode(__('campaign_report.insights.hourly_tooltip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', bar.count).replace(':label', bar.label)"></span>
                        </div>
                        <div class="w-full rounded-t transition-all duration-300 group-hover/bar:brightness-125"
                             :class="bar.count > 0 ? 'bg-primary shadow-sm shadow-primary/30' : 'bg-surface-container-highest'"
                             :style="'height: ' + bar.height_pct + '%'"></div>
                    </div>
                </template>
            </div>

            <!-- Time Axis Labels -->
            <div class="flex justify-between mt-3 font-mono text-[11px] text-on-surface-variant uppercase tracking-wider opacity-70">
                <span>9:00 AM</span>
                <span>12:00 PM</span>
                <span>5:00 PM</span>
            </div>
        </div>

<?php if (\App\Lib\Edition::can('live_telemetry_geoip')): ?>
        <!-- 2. Audience Geography Card (Local GeoIP) -->
        <div id="campaigns-report-geoip" class="p-6 sm:p-8 rounded-2xl bg-surface-container border border-outline-variant/60 relative overflow-hidden shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex justify-between items-start mb-2">
                    <div>
                        <h4 class="text-lg font-bold text-on-surface flex items-center gap-2">
                            <svg class="w-5 h-5 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span><?= htmlspecialchars(__('campaign_report.geoip.card_title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </h4>
                        <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('campaign_report.geoip.card_subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <template x-if="filter.country !== 'all'">
                        <button type="button" @click="filterByCountry('all')"
                                class="text-xs font-mono text-primary hover:underline flex items-center gap-1">
                            <span><?= htmlspecialchars(__('campaign_report.misc.clear_filter'), ENT_QUOTES, 'UTF-8') ?></span>
                        </button>
                    </template>
                </div>

                <!-- Country list with share meters -->
                <div class="space-y-2.5 mt-4">
                    <template x-if="countryBreakdown.length === 0">
                        <p class="text-xs text-on-surface-variant italic py-8 text-center"><?= htmlspecialchars(__('campaign_report.geoip.no_data'), ENT_QUOTES, 'UTF-8') ?></p>
                    </template>

                    <template x-for="c in countryBreakdown.slice(0, 5)" :key="c.country_code">
                        <div @click="filterByCountry(c.country_code)"
                             class="p-2.5 rounded-xl border transition-all cursor-pointer hover:bg-surface-container-high"
                             :class="filter.country === c.country_code ? 'bg-primary/10 border-primary/40' : 'bg-surface-container-low border-outline-variant/30'">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <div class="flex items-center gap-2">
                                    <span class="text-base leading-none" x-text="c.country_flag"></span>
                                    <span class="font-semibold text-on-surface" x-text="c.country_name"></span>
                                    <span class="text-[10px] font-mono text-on-surface-variant uppercase px-1.5 py-0.2 rounded bg-surface-container-highest" x-text="c.country_code"></span>
                                </div>
                                <div class="font-mono text-xs text-on-surface-variant">
                                    <strong class="text-on-surface" x-text="c.opened"></strong> <?= htmlspecialchars(__('campaign_report.misc.opens'), ENT_QUOTES, 'UTF-8') ?> <span x-text="c.share_pct + '%'"></span>
                                </div>
                            </div>
                            <div class="h-1.5 w-full bg-surface-container-highest rounded-full overflow-hidden">
                                <div class="h-full bg-secondary rounded-full transition-all duration-500" :style="'width: ' + c.share_pct + '%'"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
<?php endif; ?>

        <!-- 3. Live Engagement Activity Stream Card (Span 2 cols on lg) -->
        <div id="campaigns-report-live-stream" class="lg:col-span-2 p-6 sm:p-8 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-sm flex flex-col justify-between">
            <div class="flex justify-between items-center mb-3">
                <div>
                    <h4 class="text-lg font-bold text-on-surface flex items-center gap-2">
                        <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span><?= htmlspecialchars(__('campaign_report.stream.card_title'), ENT_QUOTES, 'UTF-8') ?></span>
                    </h4>
                    <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('campaign_report.stream.card_subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <span class="text-xs font-mono text-secondary bg-secondary/10 px-2.5 py-1 rounded-md border border-secondary/30 font-semibold flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-secondary pulsing-dot"></span>
                    <span><?= htmlspecialchars(__('campaign_report.misc.live'), ENT_QUOTES, 'UTF-8') ?></span>
                </span>
            </div>

            <div class="divide-y divide-outline-variant/30 mt-2 max-h-72 overflow-y-auto">
                <template x-if="liveEvents.length === 0">
                    <p class="text-xs text-on-surface-variant italic py-6 text-center"><?= htmlspecialchars(__('campaign_report.stream.no_activity'), ENT_QUOTES, 'UTF-8') ?></p>
                </template>

                <template x-for="ev in liveEvents" :key="ev.id + '-' + ev.event_type">
                    <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase shrink-0"
                                  :class="ev.event_type === 'clicked' ? 'bg-secondary/15 text-secondary border border-secondary/30' : 'bg-primary/15 text-primary border border-primary/30'"
                                  x-text="ev.event_type === 'clicked' ? <?= htmlspecialchars(json_encode(__('campaign_report.stream.event_clicked'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaign_report.stream.event_opened'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                            <span class="truncate font-medium text-on-surface" x-text="ev.email"></span>
                            <template x-if="ev.ab_variant">
                                <span class="px-1.5 py-0.2 rounded text-[10px] font-mono font-bold bg-surface-container-highest text-on-surface-variant shrink-0" x-text="<?= htmlspecialchars(json_encode(__('campaign_report.misc.var'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':variant', ev.ab_variant)"></span>
                            </template>
                        </div>
                        <div class="flex items-center gap-2 shrink-0 font-mono text-on-surface-variant text-[11px]">
<?php if (\App\Lib\Edition::can('live_telemetry_geoip')): ?>
                            <span x-text="ev.country_flag"></span>
                            <span class="hidden sm:inline" x-text="ev.country_name"></span>
                            <span class="opacity-40">•</span>
<?php endif; ?>
                            <span x-text="formatRelativeTime(ev.event_at)"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
    <div id="campaigns-report-unopened" x-show="resendModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="resendModalOpen = false" class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl space-y-4">
            <div>
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('campaign_report.resend_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#campaigns-report'), ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank"
                       title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                       class="text-on-surface-variant/60 hover:text-primary transition-colors inline-flex items-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                </div>
                <p class="text-xs text-on-surface-variant mt-1"><?= htmlspecialchars(__('campaign_report.resend_desc'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="space-y-1.5">
                <span class="block text-xs font-semibold text-on-surface"><?= htmlspecialchars(__('contacts.groups.title'), ENT_QUOTES, 'UTF-8') ?></span>
                <div class="rounded-lg bg-surface-container-low border border-outline-variant p-2 max-h-28 overflow-y-auto flex flex-col gap-1">
                    <div x-show="groupsLoading" class="text-xs text-on-surface-variant px-1"><?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?></div>
                    <div x-show="!groupsLoading && groupsError" x-cloak class="text-xs text-error px-1 flex items-center gap-2">
                        <span x-text="groupsError"></span>
                        <button type="button" @click="loadResendGroups()" class="underline"><?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                    <div x-show="!groupsLoading && !groupsError && groups.length === 0" x-cloak class="text-xs text-on-surface-variant px-1"><?= htmlspecialchars(__('contacts.groups.empty'), ENT_QUOTES, 'UTF-8') ?></div>
                    <template x-for="g in (groupsLoading || groupsError ? [] : groups)" :key="g.id">
                        <label class="flex items-center gap-2 text-sm text-on-surface px-1 py-0.5 rounded hover:bg-surface-bright cursor-pointer">
                            <input type="checkbox" :value="g.id" x-model.number="resendGroupIds" class="rounded bg-surface-container-low border-outline-variant text-primary focus:ring-0">
                            <span class="truncate" x-text="g.name"></span>
                        </label>
                    </template>
                </div>
                <p class="text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('campaign_report.resend_groups_hint'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <label class="block text-xs font-semibold text-on-surface"><?= htmlspecialchars(__('campaign_report.resend_subject'), ENT_QUOTES, 'UTF-8') ?><input type="text" x-model="resendSubject" class="mt-1 w-full px-3 py-2.5 rounded-lg bg-surface-container-low border border-outline-variant text-on-surface text-sm"></label>
            <button type="button" @click="generateResendSubjects()" :disabled="subjectVariantsLoading || !report.campaign || !report.campaign.html" class="text-primary text-xs font-semibold hover:underline disabled:opacity-40"><?= htmlspecialchars(__('campaigns.subject_variants'), ENT_QUOTES, 'UTF-8') ?></button>
            <div x-show="subjectVariants.length > 0" x-cloak class="space-y-1"><p class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('campaigns.subject_variants.choose'), ENT_QUOTES, 'UTF-8') ?></p><template x-for="subject in subjectVariants" :key="subject"><button type="button" @click="resendSubject = subject; subjectVariants = []" class="block w-full text-start px-3 py-2 rounded-lg bg-surface-container-low border border-outline-variant text-xs text-on-surface" x-text="subject"></button></template></div>
            <div class="flex justify-end gap-3"><button type="button" @click="resendModalOpen = false" class="px-4 py-2 rounded-lg border border-outline-variant text-on-surface text-sm"><?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?></button><button type="button" @click="submitResend()" :disabled="resending || !resendSubject.trim()" class="px-5 py-2 rounded-lg bg-primary text-on-primary text-sm font-bold" x-text="resending ? <?= htmlspecialchars(json_encode(__('common.loading'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('campaign_report.resend_button'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></button></div>
        </div>
    </div>

<?php if (\App\Lib\Edition::can('dynamic_segments')): ?>
    <!-- SAVE SEGMENT AS GROUP MODAL -->
    <div x-show="segmentModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="segmentModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-4">
            <div class="flex items-center justify-between border-b border-outline-variant/60 pb-3">
                <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('campaign_report.segment.modal_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                <button type="button" @click="segmentModalOpen = false" class="text-on-surface-variant hover:text-on-surface p-1 rounded">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form @submit.prevent="submitCreateSegmentGroup()" class="flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold text-on-surface"><?= htmlspecialchars(__('campaign_report.segment.select_segment'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select x-model="segmentChoice" @change="onSegmentChoiceChange()"
                            class="px-3 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                        <option value="opened" x-text="'<?= htmlspecialchars(__('campaign_report.segment.opt_opened'), ENT_QUOTES, 'UTF-8') ?>' + ' (' + (report.aggregates ? report.aggregates.opened : 0) + ')'"></option>
                        <option value="clicked" x-text="'<?= htmlspecialchars(__('campaign_report.segment.opt_clicked'), ENT_QUOTES, 'UTF-8') ?>' + ' (' + (report.aggregates ? report.aggregates.clicked : 0) + ')'"></option>
                        <option value="unopened" x-text="'<?= htmlspecialchars(__('campaign_report.segment.opt_unopened'), ENT_QUOTES, 'UTF-8') ?>' + ' (' + (report.aggregates ? Math.max(0, report.aggregates.sent - report.aggregates.opened) : 0) + ')'"></option>
                    </select>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold text-on-surface"><?= htmlspecialchars(__('campaign_report.segment.country_filter_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select x-model="segmentCountry"
                            class="px-3 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                        <option value="all"><?= htmlspecialchars(__('campaign_report.segment.country_all'), ENT_QUOTES, 'UTF-8') ?></option>
                        <template x-for="c in countryBreakdown" :key="c.country_code">
                            <option :value="c.country_code" x-text="(c.country_flag ? c.country_flag + ' ' : '') + c.country_name + ' (' + c.opened + ')'"></option>
                        </template>
                    </select>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold text-on-surface"><?= htmlspecialchars(__('campaign_report.segment.group_name_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="text" x-model="segmentGroupName" required maxlength="100"
                           placeholder="<?= htmlspecialchars(__('campaign_report.segment.group_name_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                           class="px-3 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-outline-variant/60">
                    <button type="button" @click="segmentModalOpen = false" class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold"><?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?></button>
                    <button type="submit" :disabled="segmentSaving" class="px-4 py-2 rounded-lg bg-primary hover:brightness-110 text-on-primary-container text-xs font-bold disabled:opacity-50"><?= htmlspecialchars(__('campaign_report.segment.create_btn'), ENT_QUOTES, 'UTF-8') ?></button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
</div>

<script>
function campaignReportAnalysis(initialCampaignId) {
    return {
        campaignId: initialCampaignId,
        loading: true,
        error: null,
        hardBounceLabel: <?= json_encode(__('campaign_report.hard_bounce_label'), JSON_THROW_ON_ERROR) ?>,
        hardBounceTooltip: <?= json_encode(__('campaign_report.hard_bounce_tooltip'), JSON_THROW_ON_ERROR) ?>,
        campaignStatusLabels: <?= json_encode([
            'draft' => __('campaigns.status.draft'),
            'sending' => __('campaigns.status.sending'),
            'completed' => __('campaigns.status.completed'),
            'failed' => __('campaigns.status.failed'),
        ], JSON_THROW_ON_ERROR) ?>,
        campaignOriginLabels: <?= json_encode([
            'manual' => __('campaigns.origin.manual'),
            'api' => __('campaigns.origin.api'),
            'schedule' => __('campaigns.origin.schedule'),
            'resend' => __('campaigns.origin.resend'),
        ], JSON_THROW_ON_ERROR) ?>,
        page: 1,
        limit: 20,
        pollTimer: null,
         resending: false,
         resendModalOpen: false,
         resendSubject: '',
         segmentModalOpen: false,
         segmentChoice: 'opened',
         segmentGroupName: '',
         segmentSaving: false,
         cancellingResend: false,
         groups: [],
         groupsLoading: false,
         groupsError: null,
         resendGroupIds: [],
         subjectVariants: [],
         subjectVariantsLoading: false,
         selectingWinner: false,
         autoRefresh: <?= \App\Lib\Edition::can('live_telemetry_geoip') ? 'true' : 'false' ?>,
         lastUpdatedSec: 0,
         lastUpdatedTimer: null,
         refreshing: false,
         prevAggregates: null,
         deltas: { sent: 0, failed: 0, opened: 0, clicked: 0 },
         deltaTimers: {},
         segmentCountry: 'all',
         countryBreakdown: [],
         liveEvents: [],
        filter: {
            status: 'all',
            variant: 'all',
            country: 'all',
            search: '',
        },
        report: {
            campaign: null,
            aggregates: null,
            utm: null,
            data: [],
            total: 0,
            abTest: null,
            abStats: null,
        },
        hourlyCurve: [],
        campaignsList: [],

         async init() {
            await this.fetchReport();
            this.startPolling();
            this.startElapsedTimer();
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    this.stopPolling();
                } else if (this.autoRefresh) {
                    this.startPolling();
                    this.fetchReport(true);
                }
            });
         },
         startElapsedTimer() {
            if (this.lastUpdatedTimer) clearInterval(this.lastUpdatedTimer);
            this.lastUpdatedTimer = setInterval(() => {
                this.lastUpdatedSec++;
            }, 1000);
         },
         startPolling() {
            if (this.pollTimer) clearInterval(this.pollTimer);
            if (!this.autoRefresh) return;
            const interval = (this.report.campaign && this.report.campaign.status === 'sending') ? 3000 : 8000;
            this.pollTimer = setInterval(async () => {
                if (document.hidden || !this.autoRefresh) return;
                await this.fetchReport(true);
            }, interval);
         },
         stopPolling() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
         },
         toggleAutoRefresh() {
            this.autoRefresh = !this.autoRefresh;
            if (this.autoRefresh) {
                this.startPolling();
                this.fetchReport(true);
            } else {
                this.stopPolling();
            }
         },
         async manualRefresh() {
            this.refreshing = true;
            try {
                await this.fetchReport(true);
            } finally {
                setTimeout(() => { this.refreshing = false; }, 400);
            }
         },
         filterByCountry(cc) {
            this.filter.country = cc;
            this.applyFilters();
            const tableEl = document.getElementById('campaigns-report-table');
            if (tableEl) tableEl.scrollIntoView({ behavior: 'smooth' });
         },
         formatRelativeTime(isoStr) {
            if (!isoStr) return '';
            const d = new Date(isoStr);
            if (isNaN(d.getTime())) return isoStr;
            const now = new Date();
            const diffSec = Math.floor((now.getTime() - d.getTime()) / 1000);
            if (diffSec < 45) return <?= json_encode(__('campaign_report.stream.just_now'), JSON_THROW_ON_ERROR) ?>;
            if (diffSec < 3600) return Math.floor(diffSec / 60) + 'm ago';
            if (diffSec < 86400) return Math.floor(diffSec / 3600) + 'h ago';
            return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
         },
         async generateResendSubjects() {
             if (!this.report.campaign || !this.report.campaign.html || this.subjectVariantsLoading) return;
             this.subjectVariantsLoading = true;
             try {
                 const providers = await MarbleSend.apiFetch('/api/ai-providers');
                 const list = providers && Array.isArray(providers.data) ? providers.data : [];
                 if (list.length === 0) throw new Error(<?= json_encode(__('campaigns.errors.no_ai_provider'), JSON_THROW_ON_ERROR) ?>);
                 const provider = list[0];
                 const model = (provider.models || [])[0];
                 const result = await MarbleSend.apiFetch('/api/ai/generate', { method: 'POST', body: JSON.stringify({ mode: 'subjects', provider_id: provider.id, model_id: model ? model.id : null, current_html: this.report.campaign.html }) });
                 this.subjectVariants = result.subjects || [];
             } catch (err) {
                 MarbleSend.toast(err.message || <?= json_encode(__('campaigns.errors.subject_variants_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
             } finally {
                 this.subjectVariantsLoading = false;
             }
         },
        get totalPages() {
            return Math.max(1, Math.ceil(this.report.total / this.limit));
        },
        get canResend() {
            if (!this.report.campaign || !this.report.aggregates) return false;
            return this.report.campaign.status === 'completed'
                && this.report.campaign.origin !== 'resend'
                && !this.report.campaign.parentCampaignId
                && this.report.aggregates.sent > 0
                && this.report.aggregates.opened < this.report.aggregates.sent;
        },
        switchCampaign(newId) {
            window.location.href = MarbleSend.url('/campaigns/' + newId + '/report');
        },
        applyFilters() {
            this.page = 1;
            this.fetchReport();
        },
        changePage(newPage) {
            if (newPage >= 1 && newPage <= this.totalPages) {
                this.page = newPage;
                this.fetchReport();
            }
        },
        async fetchReport(isPolling = false) {
            if (!isPolling) this.loading = true;
            this.error = null;
            try {
                let url = '/api/campaigns/' + this.campaignId + '/report?page=' + this.page + '&limit=' + this.limit;
                if (this.filter.status && this.filter.status !== 'all') url += '&status=' + encodeURIComponent(this.filter.status);
                if (this.filter.variant && this.filter.variant !== 'all') url += '&variant=' + encodeURIComponent(this.filter.variant);
                if (this.filter.country && this.filter.country !== 'all') url += '&country=' + encodeURIComponent(this.filter.country);
                if (this.filter.search) url += '&search=' + encodeURIComponent(this.filter.search);

                const raw = await MarbleSend.apiFetch(url);
                const res = raw && raw.data !== undefined && typeof raw.data === 'object' && !Array.isArray(raw.data) ? raw.data : raw;

                // Check for aggregate deltas
                if (this.prevAggregates && res.aggregates) {
                    ['sent', 'failed', 'opened', 'clicked'].forEach(k => {
                        const diff = (res.aggregates[k] || 0) - (this.prevAggregates[k] || 0);
                        if (diff > 0) {
                            this.deltas[k] = diff;
                            if (this.deltaTimers[k]) clearTimeout(this.deltaTimers[k]);
                            this.deltaTimers[k] = setTimeout(() => {
                                this.deltas[k] = 0;
                            }, 3500);
                        }
                    });
                }
                this.prevAggregates = Object.assign({}, res.aggregates || {});

                this.report.campaign = res.campaign || this.report.campaign;
                this.report.aggregates = res.aggregates || {};
                this.report.utm = res.utm || null;
                this.report.data = Array.isArray(res.data) ? res.data : [];
                this.report.total = typeof res.total === 'number' ? res.total : this.report.data.length;
                this.report.abTest = res.ab_test || null;
                this.report.abStats = res.ab_stats || null;

                if (Array.isArray(res.hourly_curve) && res.hourly_curve.length > 0) {
                    this.hourlyCurve = res.hourly_curve;
                }
                if (Array.isArray(res.country_breakdown)) {
                    this.countryBreakdown = res.country_breakdown;
                }
                if (Array.isArray(res.live_events)) {
                    this.liveEvents = res.live_events;
                }
                if (Array.isArray(res.campaigns_list)) {
                    this.campaignsList = res.campaigns_list;
                }

                this.lastUpdatedSec = 0;
            } catch (err) {
                if (!isPolling) this.error = err.message || <?= json_encode(__('campaign_report.errors.load_failed'), JSON_THROW_ON_ERROR) ?>;
            } finally {
                if (!isPolling) this.loading = false;
            }
        },
        openResendModal() {
            const subject = this.report.campaign && this.report.campaign.subject ? this.report.campaign.subject : '';
            this.resendSubject = subject ? <?= json_encode(__('campaign_report.resend_subject_prefix'), JSON_THROW_ON_ERROR) ?>.replace(':subject', subject) : '';
            this.resendGroupIds = [];
            this.resendModalOpen = true;
            this.loadResendGroups();
        },
        openSegmentModal() {
            this.segmentChoice = 'opened';
            const cName = this.report.campaign && this.report.campaign.name ? this.report.campaign.name : <?= json_encode(__('campaign_report.misc.campaign'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            this.segmentGroupName = cName + ' - Opened';
            this.segmentModalOpen = true;
        },
        onSegmentChoiceChange() {
            const cName = this.report.campaign && this.report.campaign.name ? this.report.campaign.name : <?= json_encode(__('campaign_report.misc.campaign'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            const suffix = this.segmentChoice === 'opened' ? <?= json_encode(__('campaign_report.misc.segment_opened'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?> : (this.segmentChoice === 'clicked' ? <?= json_encode(__('campaign_report.misc.segment_clicked'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?> : <?= json_encode(__('campaign_report.misc.segment_unopened'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
            this.segmentGroupName = cName + ' - ' + suffix;
        },
        async submitCreateSegmentGroup() {
            if (!this.segmentGroupName.trim()) return;
            this.segmentSaving = true;
            try {
                const res = await MarbleSend.apiFetch('/api/campaigns/' + this.campaignId + '/report/create-group', {
                    method: 'POST',
                    body: JSON.stringify({
                        segment: this.segmentChoice,
                        name: this.segmentGroupName.trim(),
                        country_code: this.segmentCountry !== 'all' ? this.segmentCountry : null,
                    }),
                });
                const data = res && res.data !== undefined ? res.data : res;
                MarbleSend.toast(<?= json_encode(__('campaign_report.segment.created_toast'), JSON_THROW_ON_ERROR) ?>.replace(':name', data.name).replace(':count', data.contact_count));
                this.segmentModalOpen = false;
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('common.error_generic'), JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.segmentSaving = false;
            }
        },
        async cancelAutoResend() {
            const confirmed = await MarbleSend.confirm({
                title: <?= json_encode(__('campaign_report.auto_resend.cancel_btn'), JSON_THROW_ON_ERROR) ?>,
                message: <?= json_encode(__('campaign_report.auto_resend.cancel_btn'), JSON_THROW_ON_ERROR) ?> + '?',
                confirmText: <?= json_encode(__('campaign_report.auto_resend.cancel_btn'), JSON_THROW_ON_ERROR) ?>,
                cancelText: <?= json_encode(__('common.cancel') ?: 'Cancel', JSON_THROW_ON_ERROR) ?>,
                variant: 'warning',
            });
            if (!confirmed) return;
            this.cancellingResend = true;
            try {
                await MarbleSend.apiFetch('/api/campaigns/' + this.campaignId + '/cancel-resend', {
                    method: 'POST',
                });
                MarbleSend.toast(<?= json_encode(__('campaign_report.auto_resend.cancelled_toast'), JSON_THROW_ON_ERROR) ?>);
                await this.loadReport(false);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('common.error_generic'), JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.cancellingResend = false;
            }
        },
        async loadResendGroups() {
            this.groupsLoading = true;
            this.groupsError = null;
            try {
                const res = await MarbleSend.apiFetch('/api/groups');
                const data = res && res.data !== undefined ? res.data : res;
                this.groups = Array.isArray(data.groups) ? data.groups : [];
            } catch (err) {
                this.groupsError = (err && err.message) || <?= json_encode(__('contacts.groups.load_error'), JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.groupsLoading = false;
            }
        },
        async submitResend() {
            this.resending = true;
            try {
                const res = await MarbleSend.apiFetch('/api/campaigns/' + this.campaignId + '/resend', {
                    method: 'POST',
                    body: JSON.stringify({ new_subject: this.resendSubject, group_ids: this.resendGroupIds }),
                });

                const data = res && res.data !== undefined ? res.data : res;
                MarbleSend.toast(<?= json_encode(__('campaign_report.resend_queued_toast'), JSON_THROW_ON_ERROR) ?>.replace(':count', data.recipient_count));
                this.resendModalOpen = false;
                setTimeout(() => {
                    window.location.href = MarbleSend.url('/campaigns');
                }, 1000);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('campaign_report.errors.resend_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.resending = false;
            }
        },
        getBannerSummary() {
            if (!this.report.campaign || !this.report.aggregates) {
                return <?= json_encode(__('campaign_report.banner.loading'), JSON_THROW_ON_ERROR) ?>;
            }
            const sent = this.report.aggregates.sent || 0;
            const opened = this.report.aggregates.opened || 0;
            if (this.report.campaign.status === 'sending') {
                return <?= json_encode(__('campaign_report.banner.sending'), JSON_THROW_ON_ERROR) ?>.replace(':sent', sent);
            }
            return <?= json_encode(__('campaign_report.banner.summary'), JSON_THROW_ON_ERROR) ?>.replace(':sent', sent.toLocaleString()).replace(':opened', opened.toLocaleString());
        },
        getUtmQueryString() {
            if (!this.report.utm || !this.report.utm.enabled) {
                return 'utm_source=newsletter&utm_medium=email&utm_campaign=campaign_' + this.campaignId;
            }
            const u = this.report.utm;
            const parts = [];
            if (u.source) parts.push('utm_source=' + encodeURIComponent(u.source));
            if (u.medium) parts.push('utm_medium=' + encodeURIComponent(u.medium));
            if (u.campaign) parts.push('utm_campaign=' + encodeURIComponent(u.campaign));
            if (u.content) parts.push('utm_content=' + encodeURIComponent(u.content));
            if (u.term) parts.push('utm_term=' + encodeURIComponent(u.term));
            return parts.length > 0 ? parts.join('&') : 'utm_source=newsletter&utm_medium=email';
        },
        getFailRateText() {
            if (!this.report.aggregates || !this.report.aggregates.sent) return '0.0%';
            const total = this.report.aggregates.sent + this.report.aggregates.failed;
            if (total === 0) return '0.0%';
            return ((this.report.aggregates.failed / total) * 100).toFixed(1) + '%';
        },
        getExportCsvUrl() {
            let url = '/api/campaigns/' + this.campaignId + '/report/export';
            const params = [];
            if (this.filter.status && this.filter.status !== 'all') params.push('status=' + encodeURIComponent(this.filter.status));
            if (this.filter.variant && this.filter.variant !== 'all') params.push('variant=' + encodeURIComponent(this.filter.variant));
            if (this.filter.country && this.filter.country !== 'all') params.push('country=' + encodeURIComponent(this.filter.country));
            if (params.length > 0) url += '?' + params.join('&');
            return MarbleSend.url(url);
        },
        async selectWinner(choice) {
            if (this.selectingWinner) return;
            let confirmMsg = '';
            let confirmTitle = '';
            if (choice === 'auto') {
                confirmTitle = <?= json_encode(__('campaign_report.ab_test.confirm_auto_title'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
                confirmMsg = <?= json_encode(__('campaign_report.ab_test.confirm_auto_pick'), JSON_THROW_ON_ERROR) ?>;
            } else {
                confirmTitle = <?= json_encode(__('campaign_report.ab_test.confirm_variant_title'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':variant', choice);
                confirmMsg = <?= json_encode(__('campaign_report.ab_test.confirm_pick_winner'), JSON_THROW_ON_ERROR) ?>.replace(':variant', choice);
            }
            const confirmed = await MarbleSend.confirm({
                title: confirmTitle,
                message: confirmMsg,
                confirmText: <?= json_encode(__('campaign_report.ab_test.confirm_button'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>,
                cancelText: <?= json_encode(__('common.cancel') ?: 'Cancel', JSON_THROW_ON_ERROR) ?>,
                variant: 'primary',
            });
            if (!confirmed) return;
            this.selectingWinner = true;
            try {
                await MarbleSend.apiFetch('/api/campaigns/' + this.campaignId + '/ab-winner', {
                    method: 'POST',
                    body: JSON.stringify({ winner: choice }),
                });
                MarbleSend.toast(<?= json_encode(__('campaign_report.ab_test.winner_selected_toast'), JSON_THROW_ON_ERROR) ?>);
                await this.fetchReport(false);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('common.error_generic'), JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.selectingWinner = false;
            }
        },
        formatDate(isoStr) {
            if (!isoStr) return '-';
            const d = new Date(isoStr);
            if (isNaN(d.getTime())) return isoStr;
            return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) + ', ' +
                   d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
        }
    };
}
</script>
