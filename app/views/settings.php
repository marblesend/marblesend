<?php
/**
 * Settings.
 * Tabs: SMTP Profiles, System (Worker Health & Default UTM), Language & Account, API/Deliverability/AI/License.
 * In demo mode the cards that depend on routes a demo refuses are left out (see DemoMode): site checks, the managed relay,
 * AI credits, the account and security forms, and the cron addresses.
 */
// What the Community edition includes (used by the quota note); read once, only when the edition shows it.
$communityQuota = !\App\Lib\Edition::can('starter_credits_free') ? (new \App\Services\LicenseService())->getEntitlements() : ['max_smtp_profiles' => 0, 'max_ses_profiles' => 0];
$tabs = [
    'smtp' => __('settings.tab.smtp'),
    'system' => __('settings.tab.system'),
    'account' => __('settings.tab.account'),
    'api_keys' => __('settings.tab.api_keys'),
    'deliverability' => __('settings.tab.deliverability'),
    'ai_providers' => __('settings.tab.ai_providers'),
    'license' => __('settings.tab.license'),
];
?>
<div x-data="settingsManager()" class="flex flex-col gap-6 max-w-5xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold font-display text-white tracking-tight"><?= htmlspecialchars(__('settings.title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="text-sm text-on-surface-variant"><?= htmlspecialchars(__('settings.ui.configure_your_infrastructure_authentica'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-surface-container border border-outline-variant/60">
                <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                <span class="text-xs font-mono font-medium text-secondary"><?= htmlspecialchars(__('settings.ui.all_engines_operational'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <!-- Doc Link -->
            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings'), ENT_QUOTES, 'UTF-8') ?>"
               target="_blank"
               title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
               class="inline-flex items-center p-2 rounded-lg bg-surface-container hover:bg-surface-bright text-on-surface-variant hover:text-primary border border-outline-variant transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </a>
        </div>
    </div>

    <!-- Tab Bar -->
    <div class="flex gap-2 border-b border-outline-variant/60 overflow-x-auto pb-1">
        <?php foreach ($tabs as $key => $label): ?>
            <button @click="activeTab = '<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>'"
                    :class="activeTab === '<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>' ? 'border-primary text-primary font-bold' : 'border-transparent text-on-surface-variant hover:text-on-surface'"
                    class="px-4 py-2 text-sm border-b-2 whitespace-nowrap transition-colors">
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- TAB 1: SMTP PROFILES -->
    <div x-show="activeTab === 'smtp'" id="settings-tab-smtp" class="flex flex-col gap-6">
        <?php if (!\App\Lib\Edition::can('starter_credits_free')): ?>
        <!-- Community: one own SMTP profile and one managed-relay profile; shown once either limit is reached -->
        <div x-show="quotaReached()" x-cloak class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 rounded-xl bg-tertiary/10 border border-tertiary/20" data-quota-note>
            <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('edition.quota_note', ['smtp' => (string) $communityQuota['max_smtp_profiles'], 'ses' => (string) $communityQuota['max_ses_profiles']]), ENT_QUOTES, 'UTF-8') ?></p>
            <a href="<?= htmlspecialchars(\App\Lib\Edition::UPGRADE_URL, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-xs font-bold text-primary hover:underline">
                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                <span><?= htmlspecialchars(__('edition.upgrade_cta'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
        <?php endif; ?>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <p class="text-sm text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.intro'), ENT_QUOTES, 'UTF-8') ?></p>
            <div class="flex items-center gap-2">
                <button @click="openCreateSmtp()"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-semibold shadow-md shadow-primary/10 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span><?= htmlspecialchars(__('settings.smtp.add'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-smtp-profiles'), ENT_QUOTES, 'UTF-8') ?>"
                   target="_blank"
                   title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                   class="inline-flex items-center p-2 rounded-lg bg-surface-container hover:bg-surface-bright text-on-surface-variant hover:text-primary border border-outline-variant transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </a>
            </div>
        </div>

        <template x-if="smtpLoading">
            <div class="py-12 text-center text-on-surface-variant flex flex-col items-center gap-3">
                <svg class="animate-spin h-6 w-6 text-primary" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <p class="text-xs font-mono"><?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </template>

        <template x-if="!smtpLoading && profiles.length === 0">
            <div class="p-12 rounded-xl bg-surface-container border border-outline-variant/60 text-center text-on-surface-variant text-sm">
                <?= htmlspecialchars(__('settings.smtp.empty'), ENT_QUOTES, 'UTF-8') ?>
            </div>
        </template>

        <template x-if="!smtpLoading && profiles.length > 0">
            <div class="rounded-xl bg-surface-container border border-outline-variant/60 overflow-hidden shadow-lg">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface-container-low text-xs uppercase text-on-surface-variant font-mono border-b border-outline-variant/40">
                            <tr>
                                <th class="px-5 py-3 font-medium"><?= htmlspecialchars(__('settings.smtp.field.label'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th class="px-5 py-3 font-medium"><?= htmlspecialchars(__('settings.smtp.field.host'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th class="px-5 py-3 font-medium"><?= htmlspecialchars(__('settings.smtp.field.from'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th class="px-5 py-3 font-medium text-center"><?= htmlspecialchars(__('settings.smtp.field.default'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th class="px-5 py-3 font-medium text-right"><?= htmlspecialchars(__('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/30">
                            <template x-for="p in profiles" :key="p.id">
                                <tr class="hover:bg-surface-container-high/60 transition-colors">
                                    <td class="px-5 py-4 font-semibold text-on-surface">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span x-text="p.label"></span>
                                            <span x-show="p.provider_type === 'marblesend_ses'" class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-500/15 text-amber-500 border border-amber-500/30"><?= htmlspecialchars(__('settings.smtp.badge.ses'), ENT_QUOTES, 'UTF-8') ?></span>
                                            <span x-show="!p.provider_type || p.provider_type === 'custom'" class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-surface-container-highest text-on-surface-variant border border-outline-variant/60"><?= htmlspecialchars(__('settings.smtp.badge.byo'), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-xs">
                                        <template x-if="p.provider_type === 'marblesend_ses'">
                                            <span class="inline-flex items-center gap-1.5 text-amber-500 font-medium">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                                <?= htmlspecialchars(__('settings.smtp.ses.host_label'), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </template>
                                        <template x-if="!p.provider_type || p.provider_type === 'custom'">
                                            <span class="font-mono text-on-surface-variant" x-text="p.host + ':' + p.port + ' (' + p.secure + ')'"></span>
                                        </template>
                                    </td>
                                    <td class="px-5 py-4 text-xs text-on-surface-variant" x-text="(p.from_name ? p.from_name + ' <' : '') + p.from_email + (p.from_name ? '>' : '')"></td>
                                    <td class="px-5 py-4 text-center">
                                        <template x-if="p.is_default">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-secondary/15 text-secondary border border-secondary/30"><?= htmlspecialchars(__('settings.ui.default'), ENT_QUOTES, 'UTF-8') ?></span>
                                        </template>
                                        <template x-if="!p.is_default">
                                            <button type="button" @click="setDefaultSmtp(p)" class="text-xs text-on-surface-variant hover:text-primary underline font-medium">
                                                <?= htmlspecialchars(__('settings.smtp.set_default'), ENT_QUOTES, 'UTF-8') ?>
                                            </button>
                                        </template>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <button @click="openTestModal(p)" class="px-2.5 py-1 rounded bg-surface-container-high hover:bg-surface-bright text-xs font-semibold text-primary border border-outline-variant/60">
                                                <?= htmlspecialchars(__('settings.smtp.test'), ENT_QUOTES, 'UTF-8') ?>
                                            </button>
                                            <button @click="openEditSmtp(p)" class="p-1.5 rounded hover:bg-surface-bright text-on-surface" title="Edit">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </button>
                                            <button @click="confirmDeleteSmtp(p)" class="p-1.5 rounded hover:bg-error/10 text-error" title="Delete">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>

        <?php if (!\App\Lib\DemoMode::enabled()): ?>
        <!-- MARBLESEND SES TEASER (Shown only when NO SES profile exists) -->
        <div x-show="!smtpLoading && !hasSesProfile()" class="p-5 rounded-2xl bg-surface-container/70 border border-outline-variant/60 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-500 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-bold text-on-surface"><?= htmlspecialchars(__('settings.smtp.ses.card_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-amber-500/15 text-amber-500 border border-amber-500/30"><?= htmlspecialchars(__('settings.ui.managed_ses'), ENT_QUOTES, 'UTF-8') ?></span>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-ses-relay'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-amber-500 transition-colors inline-flex items-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>
                    <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('settings.smtp.ses.card_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
            <button type="button" @click="openCreateSesSmtp()" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold shadow-md shadow-amber-500/10 transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span><?= htmlspecialchars(__('settings.ui.enable_marblesend_ses'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>

        <!-- AMAZON SES MANAGED RELAY & CUSTOM SENDER DOMAINS -->
        <div id="settings-ses-relay-card" x-show="isDefaultSesProfile()" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col gap-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-outline-variant/40 pb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-500 shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.smtp.ses.card_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-amber-500/15 text-amber-500 border border-amber-500/30"><?= htmlspecialchars(__('settings.ui.managed_ses'), ENT_QUOTES, 'UTF-8') ?></span>
                            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-ses-relay'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-amber-500 transition-colors inline-flex items-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </a>
                        </div>
                        <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('settings.smtp.ses.card_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="openCreditsModal()" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold shadow-md shadow-amber-500/10 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span><?= htmlspecialchars(__('settings.smtp.ses.topup_btn'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                    <button type="button" @click="fetchAddonBalance('smtp', true)" title="<?= htmlspecialchars(__('settings.ui.refresh_balance'), ENT_QUOTES, 'UTF-8') ?>" class="p-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface-variant border border-outline-variant/60 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </button>
                </div>
            </div>

            <!-- Balance & Modes Overview -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="p-4 rounded-xl bg-surface-container-high/60 border border-outline-variant/40 flex flex-col justify-between gap-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.ses.balance_label'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-bold font-mono text-on-surface" x-text="smtpBalance !== null ? Number(smtpBalance).toLocaleString() : (smtpStarterCredits !== null ? Number(smtpStarterCredits).toLocaleString() : '<?= \App\Lib\Edition::can('starter_credits_free') ? '100' : '0' ?>')"></span>
                        <span class="text-xs text-on-surface-variant font-mono">credits</span>
                    </div>
                    <p class="text-[11px] text-on-surface-variant">1 credit = 1 email relay send</p>
                    <?php if (!\App\Lib\Edition::can('starter_credits_free')): ?>
                    <p class="text-[11px] text-on-surface-variant" data-starter-note><?= htmlspecialchars(__('upsell.starter_note'), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>

                <div class="p-4 rounded-xl bg-surface-container-high/60 border border-outline-variant/40 space-y-1.5">
                    <div class="flex items-center gap-1.5 text-xs font-semibold text-on-surface">
                        <span class="w-2 h-2 rounded-full bg-secondary"></span>
                        <span><?= htmlspecialchars(__('settings.smtp.ses.mode_friendly'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.smtp.ses.mode_friendly_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <div class="p-4 rounded-xl bg-surface-container-high/60 border border-outline-variant/40 space-y-1.5">
                    <div class="flex items-center gap-1.5 text-xs font-semibold text-on-surface">
                        <span class="w-2 h-2 rounded-full bg-primary"></span>
                        <span><?= htmlspecialchars(__('settings.smtp.ses.mode_dkim'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.smtp.ses.mode_dkim_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <?php if (\App\Services\SesCompliancePolicy::isEnforced() && !\App\Services\TurnstileService::isEnabled()): ?>
            <!-- SES relay in use but Turnstile not configured: public sign-up is paused (SES commitment 3) -->
            <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30" role="alert">
                <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.smtp.ses.turnstile_required', ['tab' => __('settings.tab.account')]), ENT_QUOTES, 'UTF-8') ?></p>
                <button type="button"
                        @click="activeTab = 'account'; $nextTick(() => { const c = document.getElementById('settings-turnstile-card'); if (c) c.scrollIntoView({ behavior: 'smooth', block: 'start' }); })"
                        class="mt-3 px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-primary text-xs font-semibold border border-primary/30 transition-colors">
                    <?= htmlspecialchars(__('settings.turnstile.title'), ENT_QUOTES, 'UTF-8') ?> →
                </button>
            </div>
            <?php endif; ?>

            <!-- Account-level relay refusal (suspended / circuit breaker / license / daily cap) -->
            <div x-show="smtpBlock" x-cloak class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 space-y-1" role="alert">
                <h4 class="text-xs font-bold text-amber-400"><?= htmlspecialchars(__('settings.smtp.ses.blocked.title'), ENT_QUOTES, 'UTF-8') ?></h4>
                <p class="text-xs text-on-surface-variant leading-relaxed" x-text="blockMessage()"></p>
            </div>

            <!-- Sender Identity & AUP (SES compliance) -->
            <div class="space-y-3 pt-2" x-show="!identityUnavailable" x-cloak>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-on-surface"><?= htmlspecialchars(__('settings.smtp.ses.identity.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <template x-if="identityComplete === true">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-500/15 text-emerald-400 border border-emerald-500/30"><?= htmlspecialchars(__('settings.smtp.ses.identity.status_complete'), ENT_QUOTES, 'UTF-8') ?></span>
                    </template>
                    <template x-if="identityComplete === false">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-500/15 text-amber-400 border border-amber-500/30"><?= htmlspecialchars(__('settings.smtp.ses.identity.status_incomplete'), ENT_QUOTES, 'UTF-8') ?></span>
                    </template>
                </div>
                <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.smtp.ses.identity.desc'), ENT_QUOTES, 'UTF-8') ?></p>

                <template x-if="loadingIdentity">
                    <div class="py-6 text-center text-on-surface-variant text-xs font-mono"><?= htmlspecialchars(__('settings.smtp.ses.identity.loading'), ENT_QUOTES, 'UTF-8') ?></div>
                </template>

                <template x-if="!loadingIdentity && identityError">
                    <div class="p-4 rounded-xl bg-error-container/20 border border-error text-on-surface flex flex-col sm:flex-row items-center justify-between gap-3">
                        <div>
                            <h4 class="font-bold text-error text-xs"><?= htmlspecialchars(__('common.error_generic'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant" x-text="identityError"></p>
                        </div>
                        <button type="button" @click="loadIdentity()" class="px-3 py-1.5 bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs rounded-lg border border-outline-variant font-medium transition-colors shrink-0"><?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                </template>

                <template x-if="!loadingIdentity && !identityError">
                    <form @submit.prevent="saveSenderIdentity()" class="space-y-3 p-4 rounded-xl bg-surface-container-high/40 border border-outline-variant/40">
                        <template x-if="identityAup.needs_reaccept">
                            <p class="text-xs text-amber-400"><?= htmlspecialchars(__('settings.smtp.ses.identity.reaccept'), ENT_QUOTES, 'UTF-8') ?></p>
                        </template>
                        <div>
                            <label class="block text-xs font-semibold text-on-surface mb-1" for="sid-name"><?= htmlspecialchars(__('settings.smtp.ses.identity.field_name'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input id="sid-name" type="text" x-model="senderIdentity.legal_name" maxlength="100" required
                                   class="w-full px-3 py-2 rounded-lg bg-surface-container-low border border-outline-variant text-xs text-on-surface">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-on-surface mb-1" for="sid-address"><?= htmlspecialchars(__('settings.smtp.ses.identity.field_address'), ENT_QUOTES, 'UTF-8') ?></label>
                            <textarea id="sid-address" x-model="senderIdentity.address" rows="4" maxlength="300" required
                                      class="w-full px-3 py-2 rounded-lg bg-surface-container-low border border-outline-variant text-xs text-on-surface"></textarea>
                            <p class="mt-1 text-[11px] text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.ses.identity.field_address_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-on-surface mb-1" for="sid-country"><?= htmlspecialchars(__('settings.smtp.ses.identity.field_country'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input id="sid-country" type="text" x-model="senderIdentity.country" @input="senderIdentity.country = senderIdentity.country.toUpperCase()" maxlength="2" required
                                       class="w-full px-3 py-2 rounded-lg bg-surface-container-low border border-outline-variant text-xs font-mono text-on-surface">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-on-surface mb-1" for="sid-phone"><?= htmlspecialchars(__('settings.smtp.ses.identity.field_phone'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input id="sid-phone" type="tel" x-model="senderIdentity.phone" maxlength="30" required
                                       class="w-full px-3 py-2 rounded-lg bg-surface-container-low border border-outline-variant text-xs font-mono text-on-surface">
                            </div>
                        </div>
                        <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.smtp.ses.identity.aup_commitments'), ENT_QUOTES, 'UTF-8') ?></p>
                        <label class="flex items-start gap-2 text-xs text-on-surface">
                            <input type="checkbox" x-model="identityAccepted" class="mt-0.5">
                            <span><?= htmlspecialchars(__('settings.smtp.ses.identity.aup_label'), ENT_QUOTES, 'UTF-8') ?> — <a :href="identityAup.url" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline"><?= htmlspecialchars(__('settings.smtp.ses.identity.aup_link'), ENT_QUOTES, 'UTF-8') ?></a></span>
                        </label>
                        <button type="submit" :disabled="savingIdentity || !identityAccepted"
                                class="px-4 py-2 rounded-lg bg-primary text-on-primary text-xs font-semibold transition-colors disabled:opacity-40 disabled:cursor-not-allowed"><?= htmlspecialchars(__('settings.smtp.ses.identity.save_btn'), ENT_QUOTES, 'UTF-8') ?></button>
                    </form>
                </template>
            </div>

            <!-- Custom Domain Identities Section -->
            <div class="space-y-3 pt-2">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-bold text-on-surface"><?= htmlspecialchars(__('settings.smtp.ses.quota_label'), ENT_QUOTES, 'UTF-8') ?> (Easy DKIM)</h3>
                        <span class="px-2 py-0.5 rounded-full text-xs font-mono font-semibold bg-surface-container-high border border-outline-variant/60 text-on-surface"
                              x-text="(customDomainQuota.used_custom_domains || 0) + ' / ' + (customDomainQuota.max_custom_domains || 1) + ' Slots Used'"></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <template x-if="(customDomainQuota.available_slots || 0) <= 0">
                            <button type="button" @click="openSlotModal()" class="px-2.5 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-xs font-semibold text-primary border border-primary/30 transition-colors">
                                <?= htmlspecialchars(__('settings.smtp.ses.upgrade_quota_btn'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </template>
                        <button type="button" @click="addDomainModalOpen = true"
                                :disabled="loadingDomains || !!domainsError || (customDomainQuota.available_slots || 0) <= 0"
                                :title="(customDomainQuota.available_slots || 0) <= 0 ? <?= htmlspecialchars(json_encode(__('settings.smtp.ses.no_slots_tooltip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : ''"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-xs font-semibold text-on-surface border border-outline-variant transition-colors disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-surface-container-high">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span><?= htmlspecialchars(__('settings.smtp.ses.add_domain_btn'), ENT_QUOTES, 'UTF-8') ?></span>
                        </button>
                    </div>
                </div>

                <template x-if="loadingDomains">
                    <div class="py-8 text-center text-on-surface-variant flex flex-col items-center gap-2">
                        <svg class="animate-spin h-5 w-5 text-primary" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span class="text-xs font-mono"><?= htmlspecialchars(__('settings.ui.loading_custom_domains'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </template>

                <template x-if="!loadingDomains && domainsError">
                    <div class="p-4 rounded-xl bg-error-container/20 border border-error text-on-surface flex flex-col sm:flex-row items-center justify-between gap-3">
                        <div>
                            <h4 class="font-bold text-error text-xs"><?= htmlspecialchars(__('common.error_generic'), ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-xs text-on-surface-variant" x-text="domainsError"></p>
                        </div>
                        <button type="button" @click="loadCustomDomains()" class="px-3 py-1.5 bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs rounded-lg border border-outline-variant font-medium transition-colors shrink-0">
                            <?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    </div>
                </template>

                <template x-if="!loadingDomains && !domainsError && customDomains.length === 0">
                    <div class="p-6 rounded-xl bg-surface-container-high/40 border border-outline-variant/40 text-center text-on-surface-variant text-xs leading-relaxed">
                        <?= htmlspecialchars(__('settings.smtp.ses.no_domains'), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </template>

                <template x-if="!loadingDomains && !domainsError && customDomains.length > 0">
                    <div class="rounded-xl bg-surface-container-high/30 border border-outline-variant/50 overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-surface-container-low text-[11px] uppercase text-on-surface-variant font-mono border-b border-outline-variant/40">
                                    <tr>
                                        <th class="px-4 py-2.5 font-medium"><?= htmlspecialchars(__('settings.smtp.ses.domain_table_domain'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-4 py-2.5 font-medium"><?= htmlspecialchars(__('settings.smtp.ses.domain_table_status'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-4 py-2.5 font-medium"><?= htmlspecialchars(__('settings.smtp.ses.domain_table_dns'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th class="px-4 py-2.5 font-medium text-right"><?= htmlspecialchars(__('settings.smtp.ses.domain_table_actions'), ENT_QUOTES, 'UTF-8') ?></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-outline-variant/30">
                                    <template x-for="d in customDomains" :key="d.id || d.domain">
                                        <tr class="hover:bg-surface-container-high/50 transition-colors">
                                            <td class="px-4 py-3 font-semibold font-mono text-on-surface" x-text="d.domain"></td>
                                            <td class="px-4 py-3">
                                                <span x-show="d.status === 'verified'" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                    <?= htmlspecialchars(__('settings.smtp.ses.status_verified'), ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                                <span x-show="d.status !== 'verified'" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-500/15 text-amber-400 border border-amber-500/30">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    <?= htmlspecialchars(__('settings.smtp.ses.status_pending'), ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3">
                                                <button type="button" @click="openDkimModal(d)" class="text-primary hover:underline font-mono text-[11px] inline-flex items-center gap-1">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                    <?= htmlspecialchars(__('settings.smtp.ses.view_dns'), ENT_QUOTES, 'UTF-8') ?>
                                                </button>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <div class="flex items-center justify-end gap-2">
                                                    <button type="button" @click="verifyDomainDkim(d.domain)" :disabled="verifyingDomain === d.domain"
                                                            class="px-2 py-1 rounded bg-surface-container-high hover:bg-surface-bright text-on-surface font-semibold text-[11px] border border-outline-variant/60 transition-colors disabled:opacity-50">
                                                        <span x-text="verifyingDomain === d.domain ? 'Checking…' : <?= htmlspecialchars(json_encode(__('settings.smtp.ses.verify_dns'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                                                    </button>
                                                    <button type="button" @click="confirmDeleteDomain(d.domain)" class="p-1 rounded hover:bg-error/10 text-error transition-colors" title="<?= htmlspecialchars(__('settings.smtp.ses.delete_domain'), ENT_QUOTES, 'UTF-8') ?>">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- TAB 2: SYSTEM HEALTH & DEFAULT UTM -->
    <div x-show="activeTab === 'system'" id="settings-tab-system" class="flex flex-col gap-6">
        <?php if (!\App\Lib\DemoMode::enabled()): ?>
        <!-- Site Health -->
        <div id="settings-site-health-card" class="rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col">
            <div class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-outline-variant/40">
                <div class="flex flex-col gap-1 min-w-0">
                    <h2 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('sitehealth.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('sitehealth.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="text-xs text-on-surface-variant" x-show="siteHealth.at" x-text="siteHealthLastChecked()"></p>
                </div>
                <div class="flex items-center gap-4 shrink-0">
                    <div class="flex flex-col gap-1.5 w-40" x-show="siteHealth.loaded">
                        <span class="text-xs font-semibold text-on-surface" x-text="siteHealthReadyText()"></span>
                        <div class="h-2 rounded-full bg-surface-container-highest overflow-hidden">
                            <div class="h-2 rounded-full bg-secondary transition-all" :style="'width:' + siteHealthPercent() + '%'"></div>
                        </div>
                    </div>
                    <button type="button" @click="runAllSiteHealth()" :disabled="siteHealth.loading"
                            class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant transition-colors whitespace-nowrap disabled:opacity-50">
                        <span x-text="siteHealth.loading ? <?= htmlspecialchars(json_encode(__('sitehealth.running'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('sitehealth.run_all'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </div>

            <!-- Loading -->
            <div x-show="siteHealth.loading && !siteHealth.loaded" class="p-6 flex flex-col gap-3" aria-busy="true">
                <template x-for="n in 5" :key="n"><div class="h-10 rounded-lg bg-surface-container-high animate-pulse"></div></template>
            </div>

            <!-- Error: a failed load is never shown as an empty list; after a failed refresh the previous rows stay below it -->
            <div x-show="siteHealth.error" class="p-6 flex flex-col sm:flex-row sm:items-center gap-3" role="alert">
                <span class="text-sm text-error flex-1"><?= htmlspecialchars(__('sitehealth.load_failed'), ENT_QUOTES, 'UTF-8') ?></span>
                <button type="button" @click="loadSiteHealth()" class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant transition-colors"><?= htmlspecialchars(__('sitehealth.retry'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>

            <!-- Result -->
            <div x-show="siteHealth.loaded" class="flex flex-col">
                <template x-for="group in ['security', 'email', 'system']" :key="group">
                    <div class="flex flex-col" x-show="siteHealthRows(group).length > 0">
                        <div class="px-6 pt-4 pb-2 text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant" x-text="siteHealthGroupLabels[group]"></div>
                        <div class="flex flex-col divide-y divide-outline-variant/30 border-t border-outline-variant/30">
                            <template x-for="row in siteHealthRows(group)" :key="row.id">
                                <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-center gap-3" :data-check="row.id">
                                    <span class="shrink-0 w-32 text-center px-2.5 py-1 rounded-full text-xs font-bold border"
                                          :class="siteHealthStatusClass(row.status)" x-text="row.status_label"></span>
                                    <div class="flex-1 min-w-0 flex flex-col gap-0.5">
                                        <span class="text-sm font-semibold text-on-surface" x-text="row.title"></span>
                                        <template x-if="row.busy"><div class="h-3 w-40 rounded bg-surface-container-high animate-pulse mt-1"></div></template>
                                        <template x-if="!row.busy && row.error"><span class="text-xs text-error" x-text="siteHealthTexts.check_failed"></span></template>
                                        <template x-if="!row.busy && !row.error"><span class="text-xs text-on-surface-variant" x-text="row.text"></span></template>
                                        <span class="text-[11px] text-on-surface-variant/70" x-show="row.at && !row.busy && !row.error" x-text="siteHealthTexts.last_checked.replace(':time', formatDate(row.at))"></span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="button" x-show="row.kind === 'slow'" @click="runSlowCheck(row.id)" :disabled="row.busy"
                                                class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant transition-colors disabled:opacity-50"
                                                x-text="row.error ? siteHealthTexts.retry : siteHealthTexts.run_check"></button>
                                        <button type="button" x-show="row.action && !row.busy" @click="siteHealthGo(row.action)"
                                                class="px-3 py-1.5 rounded-lg bg-primary/15 text-primary text-xs font-semibold border border-primary/30 transition-colors"
                                                x-text="siteHealthTexts.open"></button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
        <?php endif; ?>

        <!-- Worker Heartbeat Status Card -->
        <div id="settings-worker-card" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col gap-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-outline-variant/40 pb-4">
                <div class="flex items-center gap-3">
                    <span class="w-3 h-3 rounded-full" :class="system.worker_active ? 'bg-secondary animate-pulse' : 'bg-error'"></span>
                    <h2 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.system.worker_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-system-worker'), ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank"
                       title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                       class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider"
                      :class="system.worker_active ? 'bg-secondary/15 text-secondary border border-secondary/30' : 'bg-error/15 text-error border border-error/30'"
                      x-text="system.worker_active ? <?= htmlspecialchars(json_encode(__('settings.system.worker_badge_active'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.system.worker_badge_inactive'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
            </div>

            <p class="text-xs text-on-surface-variant"
               x-text="system.worker_active ? <?= htmlspecialchars(json_encode(__('settings.system.worker_active_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.system.worker_inactive_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant/30">
                    <span class="text-[11px] font-semibold uppercase text-on-surface-variant block"><?= htmlspecialchars(__('settings.system.last_heartbeat'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="text-sm font-mono text-on-surface font-bold mt-1 block" x-text="system.last_run ? formatDate(system.last_run.at) : <?= htmlspecialchars(json_encode(__('settings.system.never'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </div>
                <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant/30">
                    <span class="text-[11px] font-semibold uppercase text-on-surface-variant block"><?= htmlspecialchars(__('settings.system.processed_last'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="text-sm font-mono text-on-surface font-bold mt-1 block" x-text="system.last_run ? <?= htmlspecialchars(json_encode(__('settings.system.processed_emails'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', system.last_run.processed || 0) : '—'"></span>
                </div>
                <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant/30">
                    <span class="text-[11px] font-semibold uppercase text-on-surface-variant block"><?= htmlspecialchars(__('settings.system.duration_last'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="text-sm font-mono text-on-surface font-bold mt-1 block" x-text="system.last_run ? (system.last_run.duration_ms || 0) + ' ms' : '—'"></span>
                </div>
            </div>

            <template x-if="system.last_error">
                <div class="p-3 rounded-lg bg-error-container/20 border border-error/50 text-error text-xs flex flex-col gap-1">
                    <span class="font-bold"><?= htmlspecialchars(__('settings.system.last_error'), ENT_QUOTES, 'UTF-8') ?>:</span>
                    <span class="font-mono" x-text="system.last_error"></span>
                </div>
            </template>

            <?php if (!\App\Lib\DemoMode::enabled()): ?>
            <!-- Cron Command Generator Box -->
            <div class="flex flex-col gap-2 pt-2 border-t border-outline-variant/30">
                <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.system.cron_command_title'), ENT_QUOTES, 'UTF-8') ?></label>
                <div class="flex items-center gap-2">
                    <input type="text" readonly :value="system.cron_command"
                           class="flex-1 px-3 py-2 rounded-lg bg-surface-container-lowest border border-outline-variant text-primary font-mono text-xs select-all">
                    <button type="button" @click="copyCron()"
                            class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant transition-colors whitespace-nowrap">
                        <span x-text="copied ? <?= htmlspecialchars(json_encode(__('settings.system.cron_copied'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.system.cron_copy'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
                <p x-show="system.cron_detected === false" class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('installer.done.cron_php_note'), ENT_QUOTES, 'UTF-8') ?></p>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-system-worker'), ENT_QUOTES, 'UTF-8') ?>" target="_blank"
                   class="text-xs font-semibold text-primary hover:underline self-start"><?= htmlspecialchars(__('settings.system.cron_guide'), ENT_QUOTES, 'UTF-8') ?> →</a>
            </div>

            <!-- Web-Cron URL: for hosts without Cron Jobs, or that allow them only every few minutes -->
            <div class="flex flex-col gap-2 pt-2 border-t border-outline-variant/30" x-show="system.cron_url">
                <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.system.cron_url_title'), ENT_QUOTES, 'UTF-8') ?></label>
                <div class="flex items-center gap-2">
                    <input type="text" readonly :value="system.cron_url" dir="ltr"
                           class="flex-1 px-3 py-2 rounded-lg bg-surface-container-lowest border border-outline-variant text-secondary font-mono text-xs select-all">
                    <button type="button" @click="copyCronUrl()"
                            class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant transition-colors whitespace-nowrap">
                        <span x-text="copiedUrl ? <?= htmlspecialchars(json_encode(__('settings.system.cron_copied'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.system.cron_url_copy'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
                <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('settings.system.cron_url_hint'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <?php endif; ?>
        </div>

        <!-- 🎨 Appearance & Theme (Light / Dark / System) -->
        <div id="settings-theme-card" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col gap-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-outline-variant/40 pb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.system.theme_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-account-theme'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>
                    <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('settings.system.theme_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-mono px-2.5 py-1 rounded-md bg-surface-container-high border border-outline-variant text-primary font-semibold capitalize"
                          x-text="<?= htmlspecialchars(json_encode(__('settings.msg.theme_active'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':theme', currentTheme)"></span>
                </div>
            </div>

            <!-- Theme Options 3-Col Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-1">
                <!-- 1. System Preference (Default) -->
                <div @click="changeTheme('system')"
                     :class="currentTheme === 'system' ? 'border-primary ring-2 ring-primary/40 bg-primary/5' : 'border-outline-variant/60 hover:border-outline-variant bg-surface-container-low'"
                     class="p-4 rounded-xl border-2 cursor-pointer transition-all flex flex-col justify-between gap-3 group relative">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-surface-container-highest flex items-center justify-center text-primary group-hover:scale-110 transition-transform">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-on-surface"><?= htmlspecialchars(__('settings.system.theme_system'), ENT_QUOTES, 'UTF-8') ?></h3>
                                <span class="text-[10px] text-primary font-mono font-semibold uppercase"><?= htmlspecialchars(__('settings.ai.providers.default_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>
                        <template x-if="currentTheme === 'system'">
                            <span class="w-2.5 h-2.5 rounded-full bg-primary animate-pulse"></span>
                        </template>
                    </div>
                    <p class="text-[11px] text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('settings.system.theme_system_desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>

                <!-- 2. Dark Theme -->
                <div @click="changeTheme('dark')"
                     :class="currentTheme === 'dark' ? 'border-primary ring-2 ring-primary/40 bg-primary/5' : 'border-outline-variant/60 hover:border-outline-variant bg-surface-container-low'"
                     class="p-4 rounded-xl border-2 cursor-pointer transition-all flex flex-col justify-between gap-3 group relative">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-surface-container-highest flex items-center justify-center text-secondary group-hover:scale-110 transition-transform">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-on-surface"><?= htmlspecialchars(__('settings.system.theme_dark'), ENT_QUOTES, 'UTF-8') ?></h3>
                                <span class="text-[10px] text-on-surface-variant font-mono"><?= htmlspecialchars(__('settings.ui.dark_palette'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>
                        <template x-if="currentTheme === 'dark'">
                            <span class="w-2.5 h-2.5 rounded-full bg-primary animate-pulse"></span>
                        </template>
                    </div>
                    <p class="text-[11px] text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('settings.system.theme_dark_desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>

                <!-- 3. Light Theme -->
                <div @click="changeTheme('light')"
                     :class="currentTheme === 'light' ? 'border-primary ring-2 ring-primary/40 bg-primary/5' : 'border-outline-variant/60 hover:border-outline-variant bg-surface-container-low'"
                     class="p-4 rounded-xl border-2 cursor-pointer transition-all flex flex-col justify-between gap-3 group relative">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-surface-container-highest flex items-center justify-center text-tertiary group-hover:scale-110 transition-transform">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-on-surface"><?= htmlspecialchars(__('settings.system.theme_light'), ENT_QUOTES, 'UTF-8') ?></h3>
                                <span class="text-[10px] text-on-surface-variant font-mono"><?= htmlspecialchars(__('settings.ui.light_palette'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>
                        <template x-if="currentTheme === 'light'">
                            <span class="w-2.5 h-2.5 rounded-full bg-primary animate-pulse"></span>
                        </template>
                    </div>
                    <p class="text-[11px] text-on-surface-variant leading-relaxed">
                        <?= htmlspecialchars(__('settings.system.theme_light_desc'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Application Timezone (display_timezone) -->
        <div id="settings-timezone-card" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col gap-5">
            <div>
                <h2 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.system.timezone_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('settings.system.timezone_desc'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <select x-model="selectedTimezone"
                        class="px-4 py-2.5 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none min-w-[220px]">
                    <template x-for="tz in availableTimezones" :key="tz">
                        <option :value="tz" x-text="tz"></option>
                    </template>
                </select>
                <button type="button" @click="autoDetectTimezone()"
                        class="px-4 py-2.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs md:text-sm font-semibold border border-outline-variant transition-all active:scale-95 whitespace-nowrap">
                    <?= htmlspecialchars(__('settings.system.timezone_auto_detect'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="saveTimezone()" :disabled="savingTimezone"
                        class="px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md transition-colors disabled:opacity-60">
                    <?= htmlspecialchars(__('common.save'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
            <template x-if="timezoneAutoDetectNotice">
                <p class="text-[11px] text-tertiary" x-text="timezoneAutoDetectNotice"></p>
            </template>
        </div>

        <!-- Default UTM Attribution Settings -->
        <div id="settings-utm-card" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col gap-5">
            <div>
                <h2 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.system.utm_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('settings.system.utm_desc'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <form @submit.prevent="saveDefaultUtm()" class="flex flex-col gap-4">
                <label class="inline-flex items-center gap-2 cursor-pointer text-sm text-on-surface">
                    <input type="checkbox" x-model="utmForm.enabled" class="rounded text-primary focus:ring-0">
                    <span><?= htmlspecialchars(__('settings.system.utm_enable'), ENT_QUOTES, 'UTF-8') ?></span>
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.system.utm_source'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" x-model="utmForm.source" required placeholder="newsletter"
                               class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.system.utm_medium'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" x-model="utmForm.medium" required placeholder="email"
                               class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-xs focus:border-primary focus:outline-none">
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" :disabled="savingUtm"
                            class="px-5 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md">
                        <span x-text="savingUtm ? 'Saving...' : <?= htmlspecialchars(json_encode(__('common.save'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </form>
        </div>

        <?php if (!\App\Lib\DemoMode::enabled()): ?>
        <?php require __DIR__ . '/partials/branding_toggle.php'; ?>
        <?php endif; ?>
    </div>

    <!-- TAB 3: LANGUAGE & ACCOUNT -->
    <div x-show="activeTab === 'account'" id="settings-tab-account" class="flex flex-col gap-6">
        <!-- UI Language -->
        <div id="settings-language-card" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col gap-5">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.account.language_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-account-theme'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                </div>
                <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('settings.account.language_desc'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <select x-model="selectedLanguage"
                        class="px-4 py-2.5 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none min-w-[220px]">
                    <?php foreach (\App\Lib\I18n::SUPPORTED_LANGUAGES as $code => $meta): ?>
                        <option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($meta['autonym'] . ' (' . $meta['name'] . ')', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" @click="saveLanguage()"
                        class="px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md transition-colors">
                    <?= htmlspecialchars(__('common.save'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </div>

        <?php if (!\App\Lib\DemoMode::enabled()): ?>
        <!-- Change Password -->
        <div id="settings-password-card" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col gap-5">
            <div>
                <h2 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.account.password_title'), ENT_QUOTES, 'UTF-8') ?></h2>
            </div>

            <form @submit.prevent="changePassword()" class="flex flex-col gap-4 max-w-md">
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.account.current_password'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input type="password" x-model="passForm.current_password" required
                           class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.account.new_password'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input type="password" x-model="passForm.new_password" required minlength="12"
                           class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.account.confirm_password'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input type="password" x-model="passForm.confirm_password" required minlength="12"
                           class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                </div>

                <div class="flex justify-start pt-2">
                    <button type="submit" :disabled="savingPass"
                            class="px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md">
                        <span x-text="savingPass ? 'Updating...' : <?= htmlspecialchars(json_encode(__('common.save'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <?php if (!\App\Lib\DemoMode::enabled()): ?>
        <!-- Two-factor authentication (TOTP) -->
        <div id="settings-2fa-card" x-init="loadTotp()" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col gap-5">
            <div>
                <div class="flex items-center gap-3 flex-wrap">
                    <h2 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.totp.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-account-2fa'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase" :class="totp.enabled ? 'bg-secondary/15 text-secondary' : 'bg-outline/15 text-on-surface-variant'"
                          x-text="totp.enabled ? <?= htmlspecialchars(json_encode(__('settings.totp.status_on'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.totp.status_off'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </div>
                <p class="text-xs text-on-surface-variant mt-1"><?= htmlspecialchars(__('settings.totp.desc'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <!-- OFF: start setup -->
            <div x-show="!totp.enabled && !totp.setup">
                <button type="button" @click="startTotp()" :disabled="totp.busy"
                        class="px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md"><?= htmlspecialchars(__('settings.totp.enable'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>

            <!-- Setup: the QR is drawn locally by App\Lib\QrCode (never sent to a QR service); the text key stays as the manual fallback -->
            <div x-show="!totp.enabled && totp.setup" x-cloak class="flex flex-col gap-4 max-w-xl">
                <template x-if="totp.setup && totp.setup.qr">
                    <div class="flex flex-col sm:flex-row items-start gap-4">
                        <div class="shrink-0 p-2 rounded-xl bg-white shadow-md">
                            <svg role="img" aria-label="<?= htmlspecialchars(__('settings.totp.qr_alt'), ENT_QUOTES, 'UTF-8') ?>"
                                 class="w-44 h-44 block" shape-rendering="crispEdges" xmlns="http://www.w3.org/2000/svg"
                                 x-effect="$el.setAttribute('viewBox', '0 0 ' + totp.setup.qr.size + ' ' + totp.setup.qr.size)">
                                <path :d="totp.setup.qr.path" fill="#000000"/>
                            </svg>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.totp.qr_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </template>
                <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('settings.totp.setup_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.totp.secret_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <code class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm font-mono break-all select-all" x-text="totp.setup ? totp.setup.secret : ''"></code>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.totp.uri_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <code class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface-variant text-[11px] font-mono break-all select-all" x-text="totp.setup ? totp.setup.uri : ''"></code>
                </div>
                <form @submit.prevent="confirmTotp()" class="flex flex-wrap items-end gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.totp.confirm_code'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="7" x-model="totp.code" required
                               class="w-40 px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm font-mono tracking-widest focus:border-primary focus:outline-none">
                    </div>
                    <button type="submit" :disabled="totp.busy" class="px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md"><?= htmlspecialchars(__('settings.totp.confirm'), ENT_QUOTES, 'UTF-8') ?></button>
                </form>
            </div>

            <!-- ON: manage -->
            <div x-show="totp.enabled" x-cloak class="flex flex-col gap-5 max-w-xl">
                <p class="text-xs text-on-surface-variant" x-text="totp.remaining + ' ' + <?= htmlspecialchars(json_encode(__('settings.totp.recovery_remaining'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></p>
                <form @submit.prevent="regenTotp()" class="flex flex-wrap items-end gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.totp.confirm_code'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" autocomplete="off" maxlength="24" x-model="totp.code" required
                               class="w-44 px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm font-mono focus:border-primary focus:outline-none">
                    </div>
                    <button type="submit" :disabled="totp.busy" class="px-4 py-2.5 rounded-lg border border-outline-variant text-on-surface text-sm font-bold hover:bg-surface-container-high"><?= htmlspecialchars(__('settings.totp.regen'), ENT_QUOTES, 'UTF-8') ?></button>
                </form>
                <form @submit.prevent="disableTotp()" class="flex flex-col gap-3 pt-4 border-t border-outline-variant/40">
                    <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('settings.totp.disable_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.totp.password'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="password" autocomplete="current-password" x-model="totp.password" required
                                   class="w-52 px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.totp.confirm_code'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" autocomplete="off" maxlength="24" x-model="totp.disableCode" required
                                   class="w-44 px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm font-mono focus:border-primary focus:outline-none">
                        </div>
                        <button type="submit" :disabled="totp.busy" class="px-4 py-2.5 rounded-lg border border-error/50 text-error text-sm font-bold hover:bg-error/10"><?= htmlspecialchars(__('settings.totp.disable'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                </form>
            </div>

            <!-- Recovery codes: shown once -->
            <div x-show="totp.codes.length" x-cloak class="flex flex-col gap-2 max-w-xl p-4 rounded-xl bg-amber-500/10 border border-amber-500/30">
                <h3 class="text-sm font-bold text-on-surface"><?= htmlspecialchars(__('settings.totp.recovery_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('settings.totp.recovery_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                <ul class="grid grid-cols-2 gap-x-6 gap-y-1 font-mono text-sm text-on-surface select-all">
                    <template x-for="c in totp.codes" :key="c"><li x-text="c"></li></template>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!\App\Lib\DemoMode::enabled()): ?>
        <?php if (\App\Lib\Edition::can('passkeys')): ?>
        <!-- WebAuthn Passkeys -->
        <div id="settings-passkeys-card" x-init="loadPasskeys()" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col gap-5">
            <div>
                <div class="flex items-center gap-3 flex-wrap">
                    <h2 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.passkeys.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-account-passkeys'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                          :class="passkeys.list.length > 0 ? 'bg-secondary/15 text-secondary' : 'bg-outline/15 text-on-surface-variant'"
                          x-text="passkeys.list.length > 0 ? <?= htmlspecialchars(json_encode(__('settings.passkeys.count_active'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', passkeys.list.length) : <?= htmlspecialchars(json_encode(__('settings.passkeys.none'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </div>
                <p class="text-xs text-on-surface-variant mt-1"><?= htmlspecialchars(__('settings.passkeys.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <!-- Passkey Registration Bar -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 max-w-xl">
                <input type="text" x-model="passkeys.newLabel"
                       placeholder="<?= htmlspecialchars(__('settings.passkeys.name_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                       class="flex-1 px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                <button type="button" @click="registerPasskey()" :disabled="passkeys.busy"
                        class="px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md inline-flex items-center justify-center gap-2 disabled:opacity-50">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                    <span x-text="passkeys.busy ? <?= htmlspecialchars(json_encode(__('settings.passkeys.registering'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.passkeys.register_btn'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>

            <!-- Passkeys Table / List -->
            <div class="max-w-xl">
                <template x-if="passkeys.loading">
                    <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant/40 text-xs text-on-surface-variant">
                        <?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </template>

                <template x-if="!passkeys.loading && passkeys.error">
                    <div class="p-4 rounded-xl bg-error/10 border border-error/30 text-error text-xs flex items-center justify-between gap-3">
                        <span x-text="passkeys.error"></span>
                        <button type="button" @click="loadPasskeys()" class="underline hover:text-white"><?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                </template>

                <template x-if="!passkeys.loading && !passkeys.error && passkeys.list.length === 0">
                    <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant/40 text-xs text-on-surface-variant">
                        <?= htmlspecialchars(__('settings.passkeys.empty'), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </template>

                <template x-if="passkeys.list.length > 0">
                    <div class="rounded-xl border border-outline-variant/50 overflow-hidden divide-y divide-outline-variant/30">
                        <template x-for="p in passkeys.list" :key="p.id">
                            <div class="p-3.5 bg-surface-container-low flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="p-2 rounded-lg bg-primary/10 text-primary">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-semibold text-on-surface" x-text="p.name"></span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-surface-container-highest text-on-surface-variant" x-text="p.cose_alg === -7 ? 'ES256' : (p.cose_alg === -8 ? 'EdDSA' : 'RS256')"></span>
                                        </div>
                                        <p class="text-[11px] text-on-surface-variant mt-0.5" x-text="p.last_used_at ? <?= htmlspecialchars(json_encode(__('settings.passkeys.last_used'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':time', p.last_used_at) : <?= htmlspecialchars(json_encode(__('settings.passkeys.never_used'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></p>
                                    </div>
                                </div>
                                <button type="button" @click="deletePasskey(p.id)" :disabled="passkeys.busy"
                                        class="p-2 rounded-lg text-error hover:bg-error/10 transition-colors"
                                        title="<?= htmlspecialchars(__('settings.passkeys.delete_btn'), ENT_QUOTES, 'UTF-8') ?>">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
        <?php else: ?>
        <div id="settings-passkeys-card">
            <?php $capability = 'passkeys'; ?>
            <?php require __DIR__ . '/partials/pro_upsell_card.php'; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <?php if (!\App\Lib\DemoMode::enabled()): ?>
        <!-- Signup protection (Cloudflare Turnstile) -->
        <div id="settings-turnstile-card" x-init="loadTurnstile()" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col gap-5">
            <div>
                <div class="flex items-center gap-3 flex-wrap">
                    <h2 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.turnstile.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-account-turnstile'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase" :class="turnstile.enabled ? 'bg-secondary/15 text-secondary' : 'bg-outline/15 text-on-surface-variant'"
                          x-text="turnstile.enabled ? <?= htmlspecialchars(json_encode(__('settings.turnstile.status_on'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.turnstile.status_off'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </div>
                <p class="text-xs text-on-surface-variant mt-1"><?= htmlspecialchars(__('settings.turnstile.desc'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <form @submit.prevent="saveTurnstile()" class="flex flex-col gap-4 max-w-xl">
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.turnstile.site_key'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="text" autocomplete="off" spellcheck="false" x-model="turnstile.site_key"
                           class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm font-mono focus:border-primary focus:outline-none">
                </div>
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.turnstile.secret_key'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="password" autocomplete="off" spellcheck="false" x-model="turnstile.secret_key"
                           :placeholder="turnstile.has_secret ? <?= htmlspecialchars(json_encode(__('settings.turnstile.secret_placeholder'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : ''"
                           class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm font-mono focus:border-primary focus:outline-none">
                </div>
                <div class="flex justify-start">
                    <button type="submit" :disabled="turnstile.saving" class="px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md"><?= htmlspecialchars(__('common.save'), ENT_QUOTES, 'UTF-8') ?></button>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <!-- TAB 4: API & WEBHOOKS -->
    <div x-show="activeTab === 'api_keys'" id="settings-tab-api" x-cloak class="flex flex-col gap-6">
        <!-- Top Card -->
        <div class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.api_keys.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-api-keys'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                </div>
                <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('settings.api_keys.desc'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <button type="button" @click="openCreateApiKey()"
                    class="px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md inline-flex items-center gap-2 self-start md:self-auto transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <?= htmlspecialchars(__('settings.api_keys.create_button'), ENT_QUOTES, 'UTF-8') ?>
            </button>
        </div>

        <!-- API Keys List Table -->
        <div class="rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b border-outline-variant/60 text-xs uppercase tracking-wider text-on-surface-variant bg-surface-container-high/40">
                            <th class="px-6 py-3 text-start font-semibold"><?= htmlspecialchars(__('settings.api_keys.name'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-3 text-start font-semibold"><?= htmlspecialchars(__('settings.api_keys.key_prefix'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-3 text-start font-semibold"><?= htmlspecialchars(__('settings.api_keys.scopes'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-3 text-start font-semibold"><?= htmlspecialchars(__('settings.api_keys.created_at'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-3 text-start font-semibold"><?= htmlspecialchars(__('settings.api_keys.last_used_at'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-3 text-end font-semibold"><?= htmlspecialchars(__('campaigns.history.col_actions'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/40">
                        <template x-if="apiKeysLoading">
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-on-surface-variant text-sm">
                                    <?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?>
                                </td>
                            </tr>
                        </template>

                        <template x-if="!apiKeysLoading && apiKeys.length === 0">
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-on-surface-variant text-sm">
                                    <?= htmlspecialchars(__('settings.api_keys.empty'), ENT_QUOTES, 'UTF-8') ?>
                                </td>
                            </tr>
                        </template>

                        <template x-for="k in apiKeys" :key="k.id">
                            <tr class="hover:bg-surface-container-high/30 transition-colors">
                                <td class="px-6 py-4 font-medium text-on-surface" x-text="k.name"></td>
                                <td class="px-6 py-4 font-mono text-xs text-primary" x-text="k.prefix"></td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        <template x-for="s in k.scopes" :key="s">
                                            <span class="px-2 py-0.5 rounded text-[11px] font-mono bg-surface-container-high text-on-surface-variant border border-outline-variant/40" x-text="s"></span>
                                        </template>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-xs text-on-surface-variant" x-text="formatDate(k.created_at)"></td>
                                <td class="px-6 py-4 text-xs text-on-surface-variant" x-text="k.last_used_at ? formatDate(k.last_used_at) : <?= htmlspecialchars(json_encode(__('settings.api_keys.never_used'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></td>
                                <td class="px-6 py-4 text-end">
                                    <button type="button" @click="confirmRevokeKey(k)"
                                            class="px-3 py-1.5 rounded-lg text-xs font-semibold text-error hover:bg-error/10 border border-error/20 transition-colors">
                                        <?= htmlspecialchars(__('settings.api_keys.revoke'), ENT_QUOTES, 'UTF-8') ?>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if (\App\Lib\Edition::can('outbound_webhooks')): ?>
    <!-- TAB 5: OUTBOUND WEBHOOKS -->
    <div x-show="activeTab === 'api_keys'" id="settings-tab-webhooks" x-cloak class="flex flex-col gap-6">
        <div class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.webhooks.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-webhooks'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>
                    <p class="text-xs text-on-surface-variant mt-1"><?= htmlspecialchars(__('settings.webhooks.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <button type="button" @click="openWebhookModal()" class="px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md">
                    <?= htmlspecialchars(__('settings.webhooks.add'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
            <div x-show="webhooksLoading" class="py-8 text-center text-on-surface-variant text-sm"><?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?></div>
            <div x-show="!webhooksLoading && webhooksError" class="p-4 rounded-lg bg-error/10 border border-error/30 text-error text-sm" x-text="webhooksError"></div>
            <div x-show="!webhooksLoading && !webhooksError && webhooks.length === 0" class="py-8 text-center text-on-surface-variant text-sm">
                <?= htmlspecialchars(__('settings.webhooks.empty'), ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div x-show="!webhooksLoading && !webhooksError && webhooks.length > 0" class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead class="text-xs uppercase tracking-wider text-on-surface-variant border-b border-outline-variant/60">
                        <tr><th class="px-4 py-3 text-start"><?= htmlspecialchars(__('settings.webhooks.url'), ENT_QUOTES, 'UTF-8') ?></th><th class="px-4 py-3 text-start"><?= htmlspecialchars(__('settings.webhooks.events'), ENT_QUOTES, 'UTF-8') ?></th><th class="px-4 py-3 text-start"><?= htmlspecialchars(__('settings.webhooks.status'), ENT_QUOTES, 'UTF-8') ?></th><th class="px-4 py-3 text-end"><?= htmlspecialchars(__('settings.webhooks.actions'), ENT_QUOTES, 'UTF-8') ?></th></tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/40">
                        <template x-for="hook in webhooks" :key="hook.id">
                            <tr>
                                <td class="px-4 py-4 font-mono text-xs text-on-surface break-all max-w-xs" x-text="hook.url"></td>
                                <td class="px-4 py-4"><div class="flex flex-wrap gap-1"><template x-for="event in hook.events" :key="event"><span class="px-2 py-0.5 rounded bg-primary/10 text-primary border border-primary/20 text-[10px] font-mono" x-text="event"></span></template></div></td>
                                <td class="px-4 py-4"><span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase" :class="hook.enabled ? 'bg-secondary/10 text-secondary' : 'bg-error/10 text-error'" x-text="hook.enabled ? <?= htmlspecialchars(json_encode(__('settings.webhooks.enabled'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.webhooks.disabled'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span><span x-show="hook.consecutive_failures > 0" class="block text-[10px] text-error mt-1" x-text="hook.consecutive_failures + ' failures'"></span></td>
                                <td class="px-4 py-4 text-end whitespace-nowrap"><button type="button" @click="openWebhookModal(hook)" class="text-on-surface-variant hover:text-on-surface text-xs font-semibold me-3"><?= htmlspecialchars(__('common.edit'), ENT_QUOTES, 'UTF-8') ?></button><button type="button" @click="toggleWebhook(hook)" class="text-on-surface-variant hover:text-on-surface text-xs font-semibold me-3" x-text="hook.enabled ? <?= htmlspecialchars(json_encode(__('settings.webhooks.disabled'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.webhooks.enabled'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></button><button type="button" @click="testWebhook(hook)" class="text-primary hover:underline text-xs font-semibold me-3"><?= htmlspecialchars(__('settings.webhooks.test'), ENT_QUOTES, 'UTF-8') ?></button><button type="button" @click="showWebhookDeliveries(hook)" class="text-on-surface-variant hover:text-on-surface text-xs font-semibold me-3"><?= htmlspecialchars(__('settings.webhooks.deliveries'), ENT_QUOTES, 'UTF-8') ?></button><button type="button" @click="deleteWebhook(hook)" class="text-error hover:underline text-xs font-semibold"><?= htmlspecialchars(__('common.delete'), ENT_QUOTES, 'UTF-8') ?></button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
        <template x-if="createdWebhookSecret">
            <div class="p-5 rounded-xl bg-warning/10 border border-warning/30 text-on-surface">
                <p class="font-bold text-warning text-sm"><?= htmlspecialchars(__('settings.webhooks.secret_title'), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="text-xs text-on-surface-variant mt-1"><?= htmlspecialchars(__('settings.webhooks.secret_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                <code class="block mt-3 p-3 rounded-lg bg-surface-container-low font-mono text-xs break-all select-all" x-text="createdWebhookSecret"></code>
                <button type="button" @click="copyWebhookSecret()" class="mt-3 px-3 py-2 rounded-lg bg-warning text-on-warning text-xs font-bold"><?= htmlspecialchars(__('settings.webhooks.copy_secret'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>
        </template>
        <template x-if="selectedWebhookDeliveries !== null">
            <div class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg">
                <div class="flex items-center justify-between mb-4"><h3 class="font-bold text-on-surface"><?= htmlspecialchars(__('settings.webhooks.delivery_title'), ENT_QUOTES, 'UTF-8') ?></h3><button type="button" @click="selectedWebhookDeliveries = null" class="text-on-surface-variant">✕</button></div>
                <div class="overflow-x-auto"><table class="w-full text-xs"><thead><tr class="text-on-surface-variant border-b border-outline-variant"><th class="py-2 text-start"><?= htmlspecialchars(__('settings.ui.event'), ENT_QUOTES, 'UTF-8') ?></th><th class="py-2 text-start"><?= htmlspecialchars(__('campaign_report.table.status'), ENT_QUOTES, 'UTF-8') ?></th><th class="py-2 text-start">HTTP</th><th class="py-2 text-start"><?= htmlspecialchars(__('settings.ui.latency'), ENT_QUOTES, 'UTF-8') ?></th><th class="py-2 text-start"><?= htmlspecialchars(__('settings.ui.attempts'), ENT_QUOTES, 'UTF-8') ?></th></tr></thead><tbody><template x-for="delivery in selectedWebhookDeliveries" :key="delivery.id"><tr class="border-b border-outline-variant/30"><td class="py-2 font-mono" x-text="delivery.event"></td><td class="py-2" x-text="delivery.status"></td><td class="py-2" x-text="delivery.status_code || '—'"></td><td class="py-2" x-text="delivery.latency_ms ? delivery.latency_ms + ' ms' : '—'"></td><td class="py-2" x-text="delivery.attempts"></td></tr></template></tbody></table></div>
            </div>
        </template>
    </div>
    <?php else: ?>
    <!-- TAB 5: OUTBOUND WEBHOOKS (Pro) -->
    <div x-show="activeTab === 'api_keys'" id="settings-tab-webhooks" x-cloak class="flex flex-col gap-6">
        <?php $capability = 'outbound_webhooks'; ?>
        <?php require __DIR__ . '/partials/pro_upsell_card.php'; ?>
    </div>
    <?php endif; ?>

    <!-- TAB: AI PROVIDERS -->
    <div x-show="activeTab === 'ai_providers'" id="settings-tab-ai" x-cloak class="flex flex-col gap-6">
        <div class="p-4 rounded-xl bg-primary/5 border border-primary/20 text-xs text-on-surface-variant leading-relaxed">
            <?= htmlspecialchars(__('settings.ai.byok_notice_dual'), ENT_QUOTES, 'UTF-8') ?>
        </div>

        <!-- Default Model Selection (2 Options: MarbleSend AI vs BYOK) -->
        <div id="settings-ai-default-model-card" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg space-y-4">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.ai.default_model.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-ai-default-model'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                </div>
                <p class="text-xs text-on-surface-variant mt-1"><?= htmlspecialchars(__('settings.ai.default_model.desc'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                <!-- Option 1: MarbleSend AI -->
                <div @click="defaultModelType = 'marblesend'"
                     :class="defaultModelType === 'marblesend' ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-outline-variant bg-surface-container-lowest hover:border-outline'"
                     class="p-4 rounded-xl border cursor-pointer transition-all flex flex-col justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <input type="radio" name="default_model_type" value="marblesend" x-model="defaultModelType" class="text-primary focus:ring-0 mt-0.5">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-sm text-on-surface"><?= htmlspecialchars(__('settings.ai.default_model.opt_marblesend'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-primary/10 text-primary border border-primary/20"><?= htmlspecialchars(__('settings.ai.badge.credits'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.ai.default_model.opt_marblesend_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="pt-2.5 border-t border-outline-variant/40 flex items-center gap-1.5 text-xs text-primary font-medium">
                        <svg class="w-3.5 h-3.5 shrink-0 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span><?= htmlspecialchars(__('settings.ai.default_model.curated_model_label'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>

                <!-- Option 2: BYOK -->
                <div @click="defaultModelType = 'byok'"
                     :class="defaultModelType === 'byok' ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-outline-variant bg-surface-container-lowest hover:border-outline'"
                     class="p-4 rounded-xl border cursor-pointer transition-all flex flex-col justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <input type="radio" name="default_model_type" value="byok" x-model="defaultModelType" class="text-primary focus:ring-0 mt-0.5">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-sm text-on-surface"><?= htmlspecialchars(__('settings.ai.default_model.opt_byok'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-surface-container-highest text-on-surface-variant border border-outline-variant/60"><?= htmlspecialchars(__('settings.ai.badge.byok'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.ai.default_model.opt_byok_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="pt-2.5 border-t border-outline-variant/40 text-xs text-on-surface-variant flex items-center justify-between">
                        <span class="text-on-surface-variant text-[11px] font-mono uppercase">BYOK:</span>
                        <span class="font-medium" x-text="byokProviders().length + ' ' + <?= htmlspecialchars(json_encode(__('settings.ai.default_model.byok_providers_count'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </div>
                </div>
            </div>

            <!-- BYOK Selectors (visible when BYOK is selected) -->
            <div x-show="defaultModelType === 'byok'" x-cloak class="p-4 rounded-xl bg-surface-container-high/40 border border-outline-variant/50 space-y-3">
                <template x-if="byokProviders().length === 0">
                    <div class="text-xs text-on-surface-variant py-2">
                        <?= htmlspecialchars(__('settings.ai.default_model.no_byok_providers'), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </template>
                <template x-if="byokProviders().length > 0">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.ai.default_model.provider_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select x-model.number="defaultAiProviderId" @change="onDefaultAiProviderChange()"
                                    class="w-full bg-surface-container-lowest border border-outline-variant/60 rounded-lg px-3.5 py-2.5 text-xs text-on-surface focus:ring-1 focus:ring-primary outline-none">
                                <template x-for="p in byokProviders()" :key="p.id">
                                    <option :value="p.id" x-text="p.name"></option>
                                </template>
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.ai.default_model.model_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select x-model="defaultAiModelId"
                                    class="w-full bg-surface-container-lowest border border-outline-variant/60 rounded-lg px-3.5 py-2.5 text-xs text-on-surface focus:ring-1 focus:ring-primary outline-none">
                                <template x-if="byokProviders().find(p => p.id === defaultAiProviderId)">
                                    <template x-for="m in byokProviders().find(p => p.id === defaultAiProviderId).models" :key="m.id">
                                        <option :value="m.id" x-text="m.id"></option>
                                    </template>
                                </template>
                            </select>
                        </div>
                    </div>
                </template>
            </div>

            <div class="flex justify-end">
                <button type="button" @click="saveDefaultAiModel()"
                        :disabled="savingDefaultAiModel || (defaultModelType === 'byok' && (!defaultAiProviderId || !defaultAiModelId))"
                        class="px-5 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-xs font-bold shadow-md disabled:opacity-50 transition-colors">
                    <span x-text="savingDefaultAiModel ? <?= htmlspecialchars(json_encode(__('settings.ai.default_model.saving'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.ai.default_model.save'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>

        <?php if (!\App\Lib\DemoMode::enabled()): ?>
        <!-- MarbleSend AI Credits Widget Card (Shown when MarbleSend AI is selected) -->
        <div x-show="defaultModelType === 'marblesend'" id="settings-ai-credits-card" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.ai.credits.card_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-ai-credits'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                </div>
                <p class="text-xs text-on-surface-variant max-w-xl leading-relaxed"><?= htmlspecialchars(__('settings.ai.credits.card_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                <?php if (!\App\Lib\Edition::can('starter_credits_free')): ?>
                <p class="text-[11px] text-on-surface-variant max-w-xl leading-relaxed" data-starter-note><?= htmlspecialchars(__('upsell.starter_note'), ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>
            <div class="flex items-center gap-4 bg-surface-container-high p-3.5 rounded-xl border border-outline-variant/50 self-start sm:self-auto shrink-0">
                <div class="text-right">
                    <div class="flex items-center justify-end gap-1.5 text-[10px] font-mono uppercase text-on-surface-variant">
                        <span><?= htmlspecialchars(__('settings.ai.credits.balance_label'), ENT_QUOTES, 'UTF-8') ?></span>
                        <button type="button" @click="fetchAddonBalance('ai', true)" class="text-primary hover:opacity-75 transition-opacity" title="Refresh">
                            <svg class="w-3 h-3 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        </button>
                    </div>
                    <div class="text-lg font-bold font-mono text-on-surface" x-text="aiBalanceLabel()"></div>
                </div>
                <?php if (\App\Lib\Edition::can('starter_credits_free')): ?>
                <button type="button" x-show="!aiActive" x-cloak @click="claimAiStarter()" :disabled="claimingAi"
                        class="px-4 py-2 rounded-lg bg-secondary text-on-secondary text-xs font-bold shadow-md transition-colors disabled:opacity-50">
                    <span x-text="aiClaimLabel()"></span>
                </button>
                <?php endif; ?>
                <button type="button" @click="startAddonCheckout('ai')" :disabled="startingCheckout === 'ai'"
                        class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-xs font-bold shadow-md transition-colors disabled:opacity-50">
                    <span x-text="startingCheckout === 'ai' ? <?= htmlspecialchars(json_encode(__('settings.ai.credits.topup_loading'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.ai.credits.topup_btn'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Quick Add Presets (Shown when BYOK is selected) -->
        <div x-show="defaultModelType === 'byok' && unconfiguredAiPresets().length > 0" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg space-y-4">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.ai.quickadd.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-ai-configured-providers'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                </div>
                <p class="text-xs text-on-surface-variant mt-1"><?= htmlspecialchars(__('settings.ai.quickadd.desc'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                <template x-for="preset in unconfiguredAiPresets()" :key="preset.key">
                    <button type="button" @click="applyAiProviderPreset(preset)"
                            class="flex flex-col items-start gap-1.5 p-3 rounded-xl border border-outline-variant/60 bg-surface-container-high/40 hover:border-primary hover:bg-primary/5 transition-colors text-start">
                        <span class="font-semibold text-sm text-on-surface" x-text="preset.name"></span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-secondary/10 text-secondary" x-text="preset.api_format"></span>
                    </button>
                </template>
            </div>
        </div>

        <!-- Configured Providers (Shown in both modes) -->
        <div id="settings-ai-configured-providers-card" class="rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg overflow-hidden">
            <div class="px-6 py-5 border-b border-outline-variant/60 flex items-center justify-between bg-surface-container-high/40">
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.ai.providers.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-ai-configured-providers'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                </div>
                <button type="button" @click="openCreateAiProvider()"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <?= htmlspecialchars(__('settings.ai.providers.add'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b border-outline-variant/60 text-xs uppercase tracking-wider text-on-surface-variant bg-surface-container-high/40">
                            <th class="px-6 py-3 text-start font-semibold"><?= htmlspecialchars(__('settings.ai.providers.col_name'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-3 text-start font-semibold"><?= htmlspecialchars(__('settings.ai.providers.col_format'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-3 text-start font-semibold"><?= htmlspecialchars(__('settings.ai.providers.col_base_url'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-3 text-start font-semibold"><?= htmlspecialchars(__('settings.ai.providers.col_models'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-3 text-start font-semibold"><?= htmlspecialchars(__('settings.ai.providers.col_status'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-6 py-3 text-end font-semibold"><?= htmlspecialchars(__('campaigns.history.col_actions'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/40">
                        <template x-if="aiProvidersLoading">
                            <tr><td colspan="6" class="px-6 py-8 text-center text-on-surface-variant text-sm"><?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                        </template>
                        <template x-if="!aiProvidersLoading && aiProviders.length === 0">
                            <tr><td colspan="6" class="px-6 py-12 text-center text-on-surface-variant text-sm"><?= htmlspecialchars(__('settings.ai.providers.empty'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                        </template>
                        <template x-for="p in aiProviders" :key="p.id">
                            <tr class="hover:bg-surface-container-high/30 transition-colors">
                                <td class="px-6 py-4 font-medium text-on-surface">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span x-text="p.name"></span>
                                        <span x-show="p.provider_type === 'marblesend_credits'" class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-primary/10 text-primary border border-primary/20"><?= htmlspecialchars(__('settings.ai.badge.credits'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span x-show="!p.provider_type || p.provider_type === 'custom'" class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-surface-container-highest text-on-surface-variant border border-outline-variant/60"><?= htmlspecialchars(__('settings.ai.badge.byok'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span x-show="p.is_default" class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-secondary/10 text-secondary border border-secondary/20"><?= htmlspecialchars(__('settings.ai.providers.default_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 rounded text-[11px] font-bold uppercase tracking-wider bg-secondary/10 text-secondary" x-text="p.provider_type === 'marblesend_credits' ? 'Proxy' : p.api_format"></span>
                                </td>
                                <td class="px-6 py-4 text-xs">
                                    <span x-show="p.provider_type === 'marblesend_credits'" class="text-primary font-medium"><?= htmlspecialchars(__('settings.ai.credits.managed_host'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span x-show="!p.provider_type || p.provider_type === 'custom'" class="font-mono text-on-surface-variant" x-text="p.base_url"></span>
                                </td>
                                <td class="px-6 py-4 text-on-surface-variant" x-text="(p.models || []).length"></td>
                                <td class="px-6 py-4">
                                    <span x-show="p.last_test_result && p.last_test_result.ok" class="flex items-center gap-1.5 text-secondary text-xs font-medium">
                                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7 7a1 1 0 01-1.4 0l-3-3a1 1 0 111.4-1.4L9 11.6l6.3-6.3a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                                        <?= htmlspecialchars(__('settings.ai.providers.status_tested_ok'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span x-show="p.last_test_result && !p.last_test_result.ok" class="text-error text-xs font-medium"><?= htmlspecialchars(__('settings.ai.providers.status_tested_fail'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span x-show="!p.last_test_result" class="text-on-surface-variant text-xs"><?= htmlspecialchars(__('settings.ai.providers.status_untested'), ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td class="px-6 py-4 text-end">
                                    <div class="flex justify-end gap-1.5">
                                        <button type="button" @click="testAiProviderRow(p)" :disabled="testingAiProviderId === p.id"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-on-surface-variant hover:text-primary border border-outline-variant/60 hover:border-primary transition-colors">
                                            <span x-text="testingAiProviderId === p.id ? <?= htmlspecialchars(json_encode(__('settings.ai.modal.testing'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.ai.modal.test_provider'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                                        </button>
                                        <button type="button" @click="openEditAiProvider(p)"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-on-surface-variant hover:text-on-surface border border-outline-variant/60 transition-colors">
                                            <?= htmlspecialchars(__('common.edit'), ENT_QUOTES, 'UTF-8') ?>
                                        </button>
                                        <button type="button" @click="confirmDeleteAiProvider(p)"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-error hover:bg-error/10 border border-error/20 transition-colors">
                                            <?= htmlspecialchars(__('common.delete'), ENT_QUOTES, 'UTF-8') ?>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if (\App\Lib\Edition::can('deliverability_checker')): ?>
    <!-- TAB: DELIVERABILITY (extended with BIMI + deep analysis) -->
    <div x-show="activeTab === 'deliverability'" id="settings-tab-deliverability" x-cloak class="flex flex-col gap-6">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-2">
                <h2 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('settings.deliverability.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-deliverability'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </a>
            </div>
        </div>
        <div class="p-4 rounded-xl bg-primary/5 border border-primary/20 text-xs text-on-surface-variant leading-relaxed space-y-1.5">
            <p><?= htmlspecialchars(__('settings.deliverability.notice'), ENT_QUOTES, 'UTF-8') ?></p>
            <p class="font-semibold text-on-surface"><?= htmlspecialchars(__('settings.deliverability.notice_scope'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <!-- Setup & Security Guide (educational — SPF/DKIM/DMARC/BIMI explained in depth) -->
        <div class="bg-surface-container border border-outline-variant rounded-xl overflow-hidden">
            <button type="button" @click="deliverabilityGuideOpen = !deliverabilityGuideOpen"
                    class="w-full p-5 flex items-center justify-between gap-3 text-left hover:bg-surface-container-high/40 transition-colors">
                <span class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 shrink-0 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l7 3v5c0 5-3 8.5-7 10-4-1.5-7-5-7-10V6l7-3z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.5l2 2 4.5-5"/></svg>
                    <span class="font-bold text-on-surface text-sm" x-text="deliverabilityGuideOpen ? deliverabilityGuideLabels.hide : deliverabilityGuideLabels.show"></span>
                </span>
                <svg class="w-4 h-4 shrink-0 transition-transform text-on-surface-variant" :class="deliverabilityGuideOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div x-show="deliverabilityGuideOpen" x-cloak class="px-5 pb-6 pt-1 border-t border-outline-variant space-y-6">
                <div>
                    <h3 class="font-bold text-on-surface text-base mb-1.5"><?= htmlspecialchars(__('settings.deliverability.guide.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.deliverability.guide.intro'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <!-- SPF -->
                <div class="pt-4 border-t border-outline-variant/40">
                    <h4 class="font-bold text-on-surface text-sm mb-1.5"><?= htmlspecialchars(__('settings.deliverability.guide.spf.title'), ENT_QUOTES, 'UTF-8') ?></h4>
                    <p class="text-xs text-on-surface-variant leading-relaxed mb-3"><?= htmlspecialchars(__('settings.deliverability.guide.spf.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    <div class="grid gap-2 sm:grid-cols-3">
                        <div class="p-3 rounded-lg bg-error/5 border-l-4 border-error">
                            <p class="text-[11px] font-mono font-bold text-error mb-1"><?= htmlspecialchars(__('settings.deliverability.guide.spf.allow_label'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.deliverability.guide.spf.allow_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3 rounded-lg bg-tertiary/5 border-l-4 border-tertiary">
                            <p class="text-[11px] font-mono font-bold text-tertiary mb-1"><?= htmlspecialchars(__('settings.deliverability.guide.spf.softfail_label'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.deliverability.guide.spf.softfail_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3 rounded-lg bg-secondary/5 border-l-4 border-secondary">
                            <p class="text-[11px] font-mono font-bold text-secondary mb-1"><?= htmlspecialchars(__('settings.deliverability.guide.spf.fail_label'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.deliverability.guide.spf.fail_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- DKIM -->
                <div class="pt-4 border-t border-outline-variant/40">
                    <h4 class="font-bold text-on-surface text-sm mb-1.5"><?= htmlspecialchars(__('settings.deliverability.guide.dkim.title'), ENT_QUOTES, 'UTF-8') ?></h4>
                    <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.deliverability.guide.dkim.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <!-- DMARC -->
                <div class="pt-4 border-t border-outline-variant/40">
                    <h4 class="font-bold text-on-surface text-sm mb-1.5"><?= htmlspecialchars(__('settings.deliverability.guide.dmarc.title'), ENT_QUOTES, 'UTF-8') ?></h4>
                    <p class="text-xs text-on-surface-variant leading-relaxed mb-3"><?= htmlspecialchars(__('settings.deliverability.guide.dmarc.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    <div class="grid gap-2 sm:grid-cols-3">
                        <div class="p-3 rounded-lg bg-tertiary/5 border-l-4 border-tertiary">
                            <p class="text-[11px] font-mono font-bold text-tertiary mb-1"><?= htmlspecialchars(__('settings.deliverability.guide.dmarc.none_label'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.deliverability.guide.dmarc.none_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3 rounded-lg bg-primary/5 border-l-4 border-primary">
                            <p class="text-[11px] font-mono font-bold text-primary mb-1"><?= htmlspecialchars(__('settings.deliverability.guide.dmarc.quarantine_label'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.deliverability.guide.dmarc.quarantine_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="p-3 rounded-lg bg-secondary/5 border-l-4 border-secondary">
                            <p class="text-[11px] font-mono font-bold text-secondary mb-1"><?= htmlspecialchars(__('settings.deliverability.guide.dmarc.reject_label'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.deliverability.guide.dmarc.reject_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <!-- BIMI -->
                <div class="pt-4 border-t border-outline-variant/40">
                    <h4 class="font-bold text-on-surface text-sm mb-1.5"><?= htmlspecialchars(__('settings.deliverability.guide.bimi.title'), ENT_QUOTES, 'UTF-8') ?></h4>
                    <p class="text-xs text-on-surface-variant leading-relaxed mb-3"><?= htmlspecialchars(__('settings.deliverability.guide.bimi.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    <div class="p-3 rounded-lg bg-tertiary/5 border-l-4 border-tertiary mb-2">
                        <p class="text-[11px] text-on-surface leading-relaxed font-semibold"><?= htmlspecialchars(__('settings.deliverability.guide.bimi.requirement'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <p class="text-[11px] text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.deliverability.guide.bimi.vmc_note'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
        </div>

        <template x-if="deliverabilityDomains().length === 0">
            <div class="p-12 rounded-xl bg-surface-container border border-outline-variant/60 text-center text-on-surface-variant text-sm">
                <?= htmlspecialchars(__('settings.deliverability.no_domains'), ENT_QUOTES, 'UTF-8') ?>
            </div>
        </template>

        <template x-for="domain in deliverabilityDomains()" :key="domain">
            <div class="bg-surface-container border border-outline-variant rounded-xl overflow-hidden">
                <div class="p-5 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3 bg-surface-container-high/50">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-bold text-on-surface text-sm"><?= htmlspecialchars(__('settings.deliverability.checker_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-deliverability'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </a>
                        </div>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                            <code class="text-xs font-mono text-primary px-2 py-0.5 bg-primary/10 rounded" x-text="domain"></code>
                        </div>
                        <p class="text-[11px] text-on-surface-variant mt-1.5" x-text="deliverabilityUsedByLabel(domain)"></p>
                    </div>
                    <div class="flex items-center gap-3">
                        <template x-if="deliverabilityResults[domain] && deliverabilityScore(domain)">
                            <div class="text-right">
                                <p class="text-[10px] font-bold uppercase tracking-widest text-on-surface-variant"><?= htmlspecialchars(__('settings.deliverability.score_label'), ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="text-lg font-bold font-mono"
                                   :class="{
                                       'text-secondary': deliverabilityScore(domain).score >= 90,
                                       'text-tertiary': deliverabilityScore(domain).score >= 50 && deliverabilityScore(domain).score < 90,
                                       'text-error': deliverabilityScore(domain).score < 50
                                   }">
                                    <span x-text="deliverabilityScore(domain).score"></span><span class="text-xs">/100</span>
                                </p>
                            </div>
                        </template>
                        <button type="button" @click="runDeliverabilityChecks(domain)" :disabled="deliverabilityLoading[domain]"
                                class="bg-primary hover:brightness-110 disabled:opacity-50 text-white px-4 py-2 rounded-lg font-bold text-xs transition-all flex items-center gap-2">
                            <svg class="w-4 h-4" :class="deliverabilityLoading[domain] ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span><?= htmlspecialchars(__('settings.deliverability.recheck'), ENT_QUOTES, 'UTF-8') ?></span>
                        </button>
                    </div>
                </div>

                <template x-if="!deliverabilityResults[domain] && !deliverabilityLoading[domain]">
                    <div class="p-8 text-center flex flex-col items-center gap-3">
                        <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('settings.deliverability.not_checked_yet'), ENT_QUOTES, 'UTF-8') ?></p>
                        <div class="flex items-center gap-2 w-full max-w-xs">
                            <label class="text-[11px] text-on-surface-variant font-mono shrink-0"><?= htmlspecialchars(__('settings.deliverability.dkim_selector'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" x-model="deliverabilitySelectors[domain]" placeholder="default"
                                   class="flex-1 min-w-0 px-2 py-1 rounded bg-surface-container-lowest border border-outline-variant text-xs font-mono text-on-surface focus:border-primary focus:outline-none">
                        </div>
                        <p class="text-[10px] text-on-surface-variant max-w-xs"><?= htmlspecialchars(__('settings.deliverability.dkim_selector_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                        <button type="button" @click="runDeliverabilityChecks(domain)"
                                class="bg-primary hover:brightness-110 text-white px-4 py-2 rounded-lg font-bold text-xs transition-all">
                            <?= htmlspecialchars(__('settings.deliverability.check_now'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    </div>
                </template>

                <!-- Gated on deliverabilityLoading alone (not also on "no prior results") so
                     a Re-check/Save on an already-checked domain shows this too, instead of
                     silently leaving the old results on screen with no visible feedback that
                     a fresh check is running — user-reported confusion: "Re-check doesn't seem
                     to do anything." -->
                <template x-if="deliverabilityLoading[domain]">
                    <div class="p-6 flex flex-col items-center justify-center gap-3">
                        <div class="flex items-center gap-2 text-xs text-on-surface-variant">
                            <svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span><?= htmlspecialchars(__('settings.deliverability.checking'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>

                        <template x-if="deliverabilityProgress[domain]">
                            <div class="w-full max-w-xs flex flex-col items-center gap-1.5">
                                <p class="text-[11px] text-on-surface-variant font-mono" x-text="deliverabilityCheckingStepLabel(domain)"></p>
                                <div class="w-full h-1.5 bg-surface-container-high rounded-full overflow-hidden">
                                    <div class="h-full bg-primary transition-all duration-300 ease-out"
                                         :style="'width: ' + Math.round((deliverabilityProgress[domain].done / deliverabilityProgress[domain].total) * 100) + '%'"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="deliverabilityResults[domain] && !deliverabilityLoading[domain]">
                    <div class="p-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-on-surface-variant"><?= htmlspecialchars(__('settings.deliverability.score_core_note'), ENT_QUOTES, 'UTF-8') ?></p>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <template x-for="sev in ['critical', 'warning', 'info', 'good']" :key="sev">
                                    <template x-if="deliverabilitySummary(domain) && deliverabilitySummary(domain)[sev] > 0">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                              :class="{
                                                  'bg-error/10 text-error': sev === 'critical',
                                                  'bg-tertiary/10 text-tertiary': sev === 'warning',
                                                  'bg-primary/10 text-primary': sev === 'info',
                                                  'bg-secondary/10 text-secondary': sev === 'good'
                                              }">
                                            <span x-text="deliverabilitySummary(domain)[sev]"></span> <span x-text="deliverabilitySeverityLabel(sev)"></span>
                                        </span>
                                    </template>
                                </template>
                            </div>
                        </div>

                        <!-- Sender-mode caveat banner: shown once here instead of repeating the
                             same 'info' finding inside each of the three check cards below. -->
                        <template x-if="deliverabilityFriendlyFromCaveat(domain)">
                            <div class="flex items-start gap-2 p-3 rounded-lg bg-primary/5 border border-primary/20 text-[11px] leading-relaxed text-on-surface">
                                <svg class="w-4 h-4 shrink-0 text-primary mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span x-text="deliverabilityFriendlyFromCaveat(domain)"></span>
                            </div>
                        </template>

                        <!-- Partial-score banner: an incomplete check (DNS lookup blocked for one
                             signal) must never silently read as a clean, complete score. -->
                        <template x-if="deliverabilityScore(domain) && deliverabilityScore(domain).partial">
                            <div class="flex items-start gap-2 p-3 rounded-lg bg-tertiary/5 border border-tertiary/20 text-[11px] leading-relaxed text-on-surface">
                                <svg class="w-4 h-4 shrink-0 text-tertiary mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span x-text="deliverabilityPartialScoreLabel(domain)"></span>
                            </div>
                        </template>

                        <!-- "Path to 100%": actionable, ordered checklist built from each failing
                             check's `actions` field — only shown while the score isn't perfect. -->
                        <template x-if="deliverabilityScore(domain) && deliverabilityScore(domain).score < 100 && deliverabilityPathToHundred(domain).length > 0">
                            <div class="rounded-xl border border-primary/30 bg-primary/5 overflow-hidden">
                                <div class="px-4 pt-3.5 pb-2.5 border-b border-primary/20">
                                    <h4 class="font-bold text-on-surface text-sm"><?= htmlspecialchars(__('settings.deliverability.path_to_100.title'), ENT_QUOTES, 'UTF-8') ?></h4>
                                    <p class="text-[11px] text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('settings.deliverability.path_to_100.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="divide-y divide-primary/10">
                                    <template x-for="pathItem in deliverabilityPathToHundred(domain)" :key="pathItem.key">
                                        <div class="p-4 flex flex-col gap-2.5">
                                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                                <div class="flex items-center gap-2">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider"
                                                          :class="pathItem.hasCritical ? 'bg-error/10 text-error' : 'bg-tertiary/10 text-tertiary'"
                                                          x-text="pathItem.label"></span>
                                                </div>
                                                <span class="text-[11px] font-mono font-bold text-primary" x-text="deliverabilityPointsLabel(pathItem.points)"></span>
                                            </div>

                                            <template x-for="(action, ai) in pathItem.actions" :key="ai">
                                                <div class="pl-1 space-y-1.5">
                                                    <ol class="list-decimal list-inside space-y-1">
                                                        <template x-for="(step, si) in action.steps" :key="si">
                                                            <li class="text-[11px] text-on-surface leading-relaxed" x-text="step"></li>
                                                        </template>
                                                    </ol>

                                                    <template x-if="action.dns">
                                                        <div class="bg-surface-container-lowest border border-outline-variant rounded overflow-hidden text-[11px] font-mono">
                                                            <div class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 p-2.5">
                                                                <span class="text-on-surface-variant" x-text="deliverabilityDnsLabels.type + ':'"></span>
                                                                <span class="text-on-surface" x-text="action.dns.type"></span>
                                                                <span class="text-on-surface-variant" x-text="deliverabilityDnsLabels.host + ':'"></span>
                                                                <span class="text-on-surface" x-text="action.dns.host"></span>
                                                                <span class="text-on-surface-variant" x-text="deliverabilityDnsLabels.value + ':'"></span>
                                                                <span class="text-primary break-all" x-text="action.dns.value"></span>
                                                            </div>
                                                            <button type="button" @click="copyDeliverabilityRecommendation(action.dns.value)"
                                                                    class="w-full bg-surface-container-high px-3 py-2 text-on-surface hover:text-primary transition-colors border-t border-outline-variant text-[11px] font-bold">
                                                                <?= htmlspecialchars(__('settings.deliverability.copy'), ENT_QUOTES, 'UTF-8') ?>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-for="check in [['spf','SPF (Sender Policy Framework)'],['dkim','DKIM (DomainKeys Identified Mail)'],['dmarc','DMARC']]" :key="check[0]">
                            <div class="flex items-start gap-4 p-4 rounded-lg border transition-colors"
                                 :class="{
                                     'bg-surface-container-low border-outline-variant': deliverabilityResults[domain][check[0]].status === 'pass',
                                     'bg-error/5 border-error/30': deliverabilityResults[domain][check[0]].status === 'fail',
                                     'bg-tertiary/5 border-tertiary/30': deliverabilityResults[domain][check[0]].status === 'unknown'
                                 }">
                                <div class="w-9 h-9 shrink-0 rounded-full flex items-center justify-center"
                                     :class="{
                                         'bg-secondary/10 text-secondary': deliverabilityResults[domain][check[0]].status === 'pass',
                                         'bg-error/10 text-error': deliverabilityResults[domain][check[0]].status === 'fail',
                                         'bg-tertiary/10 text-tertiary': deliverabilityResults[domain][check[0]].status === 'unknown'
                                     }">
                                    <svg x-show="deliverabilityResults[domain][check[0]].status === 'pass'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <svg x-show="deliverabilityResults[domain][check[0]].status === 'fail'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    <svg x-show="deliverabilityResults[domain][check[0]].status === 'unknown'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2 mb-1.5 flex-wrap">
                                        <h4 class="font-bold text-on-surface text-sm" x-text="check[1]"></h4>
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded uppercase tracking-wider"
                                              :class="{
                                                  'bg-secondary/10 text-secondary': deliverabilityResults[domain][check[0]].status === 'pass',
                                                  'bg-error/10 text-error': deliverabilityResults[domain][check[0]].status === 'fail',
                                                  'bg-tertiary/10 text-tertiary': deliverabilityResults[domain][check[0]].status === 'unknown'
                                              }"
                                              x-text="deliverabilityResults[domain][check[0]].status"></span>
                                    </div>

                                    <template x-if="check[0] === 'dkim'">
                                        <div class="flex items-center gap-2 mb-2">
                                            <label class="text-[11px] text-on-surface-variant font-mono shrink-0"><?= htmlspecialchars(__('settings.deliverability.dkim_selector'), ENT_QUOTES, 'UTF-8') ?></label>
                                            <input type="text" x-model="deliverabilitySelectors[domain]" placeholder="default"
                                                   class="flex-1 min-w-0 px-2 py-1 rounded bg-surface-container-lowest border border-outline-variant text-xs font-mono text-on-surface focus:border-primary focus:outline-none">
                                            <button type="button" @click="runDeliverabilityChecks(domain)" class="text-[11px] font-bold text-primary hover:underline shrink-0"><?= htmlspecialchars(__('common.save'), ENT_QUOTES, 'UTF-8') ?></button>
                                        </div>
                                    </template>

                                    <template x-if="deliverabilityResults[domain][check[0]].record">
                                        <div class="bg-surface-container-lowest p-2.5 rounded border border-outline-variant/30 font-mono text-on-surface-variant text-xs overflow-x-auto whitespace-nowrap" x-text="deliverabilityResults[domain][check[0]].record"></div>
                                    </template>

                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1.5 text-[10px] font-mono text-on-surface-variant">
                                        <template x-if="check[0] === 'dkim' && deliverabilityResults[domain][check[0]].status === 'pass' && deliverabilityResults[domain][check[0]].selector">
                                            <span x-text="deliverabilityMetaLine('selector', deliverabilityResults[domain][check[0]].selector)"></span>
                                        </template>
                                        <template x-if="check[0] === 'dmarc' && deliverabilityResults[domain][check[0]].pct !== undefined && deliverabilityResults[domain][check[0]].pct !== null">
                                            <span x-text="deliverabilityMetaLine('enforcement', deliverabilityResults[domain][check[0]].pct)"></span>
                                        </template>
                                        <template x-if="check[0] === 'dmarc' && deliverabilityResults[domain][check[0]].has_rua !== undefined">
                                            <span x-text="deliverabilityResults[domain][check[0]].has_rua ? deliverabilityMetaTemplates.reportsConfigured : deliverabilityMetaTemplates.reportsMissing"></span>
                                        </template>
                                        <template x-if="deliverabilityResults[domain][check[0]].elapsed_ms !== undefined">
                                            <span x-text="deliverabilityMetaLine('elapsed', deliverabilityResults[domain][check[0]].elapsed_ms)"></span>
                                        </template>
                                    </div>

                                    <template x-if="(deliverabilityResults[domain][check[0]].findings || []).length > 0">
                                        <div class="mt-2 space-y-1.5">
                                            <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest"><?= htmlspecialchars(__('settings.deliverability.findings_title'), ENT_QUOTES, 'UTF-8') ?></p>
                                            <template x-for="(f, fi) in deliverabilityResults[domain][check[0]].findings" :key="fi">
                                                <div class="flex items-start gap-2 p-2 rounded border text-[11px] leading-relaxed"
                                                     :class="{
                                                         'bg-error/5 border-error/30 text-on-surface': f.severity === 'critical',
                                                         'bg-tertiary/5 border-tertiary/30 text-on-surface': f.severity === 'warning',
                                                         'bg-primary/5 border-primary/20 text-on-surface': f.severity === 'info',
                                                         'bg-secondary/5 border-secondary/20 text-on-surface': f.severity === 'good'
                                                     }">
                                                    <span class="shrink-0 px-1.5 py-0.5 rounded font-bold uppercase tracking-wider text-[9px] mt-0.5"
                                                          :class="{
                                                              'bg-error/15 text-error': f.severity === 'critical',
                                                              'bg-tertiary/15 text-tertiary': f.severity === 'warning',
                                                              'bg-primary/15 text-primary': f.severity === 'info',
                                                              'bg-secondary/15 text-secondary': f.severity === 'good'
                                                          }"
                                                          x-text="deliverabilitySeverityLabel(f.severity)"></span>
                                                    <span x-text="f.message"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="deliverabilityResults[domain][check[0]].recommendation">
                                        <div class="mt-2 space-y-1.5">
                                            <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest"><?= htmlspecialchars(__('settings.deliverability.recommendation'), ENT_QUOTES, 'UTF-8') ?></p>
                                            <div class="bg-surface-container-lowest border border-outline-variant rounded flex items-center overflow-hidden">
                                                <div class="flex-1 p-2.5 font-mono text-primary text-xs truncate" x-text="deliverabilityResults[domain][check[0]].recommendation"></div>
                                                <button type="button" @click="copyDeliverabilityRecommendation(deliverabilityResults[domain][check[0]].recommendation)"
                                                        class="bg-surface-container-high px-3 py-2.5 text-on-surface hover:text-primary transition-colors border-l border-outline-variant text-[11px] font-bold whitespace-nowrap">
                                                    <?= htmlspecialchars(__('settings.deliverability.copy'), ENT_QUOTES, 'UTF-8') ?>
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <!-- BIMI — bonus card, not part of the core score (see guide above: requires DMARC quarantine/reject to matter) -->
                        <template x-if="deliverabilityResults[domain].bimi">
                            <div class="flex items-start gap-4 p-4 rounded-lg border-2 border-dashed transition-colors"
                                 :class="{
                                     'bg-surface-container-low border-outline-variant': deliverabilityResults[domain].bimi.status === 'pass',
                                     'bg-error/5 border-error/30': deliverabilityResults[domain].bimi.status === 'fail',
                                     'bg-tertiary/5 border-tertiary/30': deliverabilityResults[domain].bimi.status === 'unknown'
                                 }">
                                <div class="w-9 h-9 shrink-0 rounded-full flex items-center justify-center"
                                     :class="{
                                         'bg-secondary/10 text-secondary': deliverabilityResults[domain].bimi.status === 'pass',
                                         'bg-error/10 text-error': deliverabilityResults[domain].bimi.status === 'fail',
                                         'bg-tertiary/10 text-tertiary': deliverabilityResults[domain].bimi.status === 'unknown'
                                     }">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2 mb-1.5 flex-wrap">
                                        <div class="flex items-center gap-2">
                                            <h4 class="font-bold text-on-surface text-sm"><?= htmlspecialchars(__('settings.deliverability.check.bimi_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                                            <span class="px-1.5 py-0.5 text-[9px] font-bold rounded bg-primary/10 text-primary uppercase tracking-wider"><?= htmlspecialchars(__('settings.deliverability.bimi_bonus_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded uppercase tracking-wider"
                                              :class="{
                                                  'bg-secondary/10 text-secondary': deliverabilityResults[domain].bimi.status === 'pass',
                                                  'bg-error/10 text-error': deliverabilityResults[domain].bimi.status === 'fail',
                                                  'bg-tertiary/10 text-tertiary': deliverabilityResults[domain].bimi.status === 'unknown'
                                              }"
                                              x-text="deliverabilityResults[domain].bimi.status"></span>
                                    </div>

                                    <template x-if="deliverabilityResults[domain].bimi.record">
                                        <div class="bg-surface-container-lowest p-2.5 rounded border border-outline-variant/30 font-mono text-on-surface-variant text-xs overflow-x-auto whitespace-nowrap mb-2" x-text="deliverabilityResults[domain].bimi.record"></div>
                                    </template>

                                    <template x-if="deliverabilityResults[domain].bimi.elapsed_ms !== undefined">
                                        <div class="mb-2 text-[10px] font-mono text-on-surface-variant" x-text="deliverabilityMetaLine('elapsed', deliverabilityResults[domain].bimi.elapsed_ms)"></div>
                                    </template>

                                    <template x-if="(deliverabilityResults[domain].bimi.findings || []).length > 0">
                                        <div class="space-y-1.5">
                                            <template x-for="(f, fi) in deliverabilityResults[domain].bimi.findings" :key="fi">
                                                <div class="flex items-start gap-2 p-2 rounded border text-[11px] leading-relaxed"
                                                     :class="{
                                                         'bg-error/5 border-error/30 text-on-surface': f.severity === 'critical',
                                                         'bg-tertiary/5 border-tertiary/30 text-on-surface': f.severity === 'warning',
                                                         'bg-primary/5 border-primary/20 text-on-surface': f.severity === 'info',
                                                         'bg-secondary/5 border-secondary/20 text-on-surface': f.severity === 'good'
                                                     }">
                                                    <span class="shrink-0 px-1.5 py-0.5 rounded font-bold uppercase tracking-wider text-[9px] mt-0.5"
                                                          :class="{
                                                              'bg-error/15 text-error': f.severity === 'critical',
                                                              'bg-tertiary/15 text-tertiary': f.severity === 'warning',
                                                              'bg-primary/15 text-primary': f.severity === 'info',
                                                              'bg-secondary/15 text-secondary': f.severity === 'good'
                                                          }"
                                                          x-text="deliverabilitySeverityLabel(f.severity)"></span>
                                                    <span x-text="f.message"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="deliverabilityResults[domain].bimi.recommendation">
                                        <div class="mt-2 space-y-1.5">
                                            <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest"><?= htmlspecialchars(__('settings.deliverability.recommendation'), ENT_QUOTES, 'UTF-8') ?></p>
                                            <div class="bg-surface-container-lowest border border-outline-variant rounded flex items-center overflow-hidden">
                                                <div class="flex-1 p-2.5 font-mono text-primary text-xs truncate" x-text="deliverabilityResults[domain].bimi.recommendation"></div>
                                                <button type="button" @click="copyDeliverabilityRecommendation(deliverabilityResults[domain].bimi.recommendation)"
                                                        class="bg-surface-container-high px-3 py-2.5 text-on-surface hover:text-primary transition-colors border-l border-outline-variant text-[11px] font-bold whitespace-nowrap">
                                                    <?= htmlspecialchars(__('settings.deliverability.copy'), ENT_QUOTES, 'UTF-8') ?>
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <!-- "Beyond 100%": further-hardening opportunities on checks that
                             already pass (e.g. ~all → -all, p=none → p=quarantine) — these
                             never affect the score, so they're collapsed by default and never
                             read as something still broken. Auto-expanded (via the `open`
                             attribute below) whenever there's at least one, so the silent-pass
                             gaps fixed here (SPF ?all, host-not-covered) are never
                             buried behind an extra click on the very check run that surfaced
                             them for the first time. -->
                        <template x-if="deliverabilityBeyondHundred(domain).length > 0">
                            <details class="rounded-xl border border-outline-variant bg-surface-container-low overflow-hidden" open>
                                <summary class="px-4 py-3 cursor-pointer select-none flex items-center justify-between gap-2 hover:bg-surface-container-high/40 transition-colors">
                                    <div>
                                        <h4 class="font-bold text-on-surface text-sm"><?= htmlspecialchars(__('settings.deliverability.beyond_100.title'), ENT_QUOTES, 'UTF-8') ?></h4>
                                        <p class="text-[11px] text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('settings.deliverability.beyond_100.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                    <svg class="w-4 h-4 shrink-0 text-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </summary>
                                <div class="px-4 pb-4 space-y-1.5">
                                    <template x-for="(beyondItem, bi) in deliverabilityBeyondHundred(domain)" :key="bi">
                                        <div class="flex items-start gap-2 p-2 rounded border text-[11px] leading-relaxed"
                                             :class="{
                                                 'bg-tertiary/5 border-tertiary/30 text-on-surface': beyondItem.severity === 'warning',
                                                 'bg-primary/5 border-primary/20 text-on-surface': beyondItem.severity === 'info'
                                             }">
                                            <span class="shrink-0 px-1.5 py-0.5 rounded font-bold uppercase tracking-wider text-[9px] mt-0.5"
                                                  :class="{
                                                      'bg-tertiary/15 text-tertiary': beyondItem.severity === 'warning',
                                                      'bg-primary/15 text-primary': beyondItem.severity === 'info'
                                                  }"
                                                  x-text="beyondItem.label"></span>
                                            <span x-text="beyondItem.message"></span>
                                        </div>
                                    </template>
                                </div>
                            </details>
                        </template>
                    </div>
                </template>

                <div class="px-5 py-3 bg-surface-container-high/30 border-t border-outline-variant flex items-center gap-2 text-[11px] text-on-surface-variant">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span x-text="deliverabilityResults[domain] ? formatDateTime(deliverabilityResults[domain].checked_at) : ''"></span>
                </div>
            </div>
        </template>
    </div>
    <?php else: ?>
    <!-- TAB: DELIVERABILITY (Pro) -->
    <div x-show="activeTab === 'deliverability'" id="settings-tab-deliverability" x-cloak class="flex flex-col gap-6">
        <?php $capability = 'deliverability_checker'; ?>
        <?php require __DIR__ . '/partials/pro_upsell_card.php'; ?>
    </div>
    <?php endif; ?>

    <!-- TAB: LICENSE -->
    <div x-show="activeTab === 'license'" id="settings-tab-license" x-cloak class="flex flex-col gap-6">
        <!-- 3 States: Loading, Error, Content -->
        <template x-if="licenseLoading">
            <div class="py-20 text-center text-on-surface-variant flex flex-col items-center gap-3">
                <svg class="animate-spin h-8 w-8 text-primary" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <p class="text-sm font-mono"><?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </template>

        <template x-if="!licenseLoading && licenseLoadError">
            <div class="p-6 rounded-xl bg-error-container/20 border border-error text-on-surface flex flex-col sm:flex-row items-center justify-between gap-4">
                <div>
                    <h3 class="font-bold text-error"><?= htmlspecialchars(__('common.error_generic'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-sm text-on-surface-variant" x-text="licenseLoadError"></p>
                </div>
                <button @click="loadLicenseStatus()" class="px-4 py-2 bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm rounded-lg border border-outline-variant font-medium transition-colors shrink-0">
                    <?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </template>

        <template x-if="!licenseLoading && !licenseLoadError">
            <div class="flex flex-col gap-6">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('settings.license.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-license'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-primary transition-colors inline-flex items-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>
                    <p class="text-sm text-on-surface-variant mt-1"><?= htmlspecialchars(__('settings.license.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <span id="settings-edition-badge" class="px-3 py-1 rounded-full text-xs font-bold border border-outline-variant bg-surface-container-high text-on-surface" x-text="editionLabel()"></span>
                </div>

                <div id="settings-upgrade-banner" x-show="license.upgrade_required" x-cloak class="p-4 rounded-xl bg-primary/5 border border-primary/30 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-on-surface"><?= htmlspecialchars(__('edition.license.upgrade_banner'), ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/update'), ENT_QUOTES, 'UTF-8') ?>" class="bg-primary text-on-primary px-4 py-2 rounded-lg font-bold text-sm hover:brightness-110"><?= htmlspecialchars(__('edition.license.upgrade_button'), ENT_QUOTES, 'UTF-8') ?></a>
                </div>

                <?php if (!\App\Lib\DemoMode::enabled() && \App\Lib\Edition::installed() === \App\Lib\Edition::COMMUNITY): ?>
                <div id="settings-cloud-addons-card" x-show="license.installed_edition === 'community'" x-cloak class="p-6 rounded-xl bg-surface-container border border-outline-variant flex flex-col gap-3">
                    <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('edition.connect.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <template x-if="isUnregistered() || license.connect_retry">
                        <div class="flex flex-col gap-3">
                            <p x-show="license.connect_retry" x-cloak role="status" class="text-sm text-on-surface max-w-xl"><?= htmlspecialchars(__('edition.connect.retry'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-sm text-on-surface-variant max-w-xl"><?= htmlspecialchars(__('edition.connect.consent'), ENT_QUOTES, 'UTF-8') ?></p>
                            <div>
                                <button type="button" id="settings-connect-community" @click="connectCommunity()" :disabled="connectingCommunity"
                                        class="bg-primary text-on-primary px-5 py-2.5 rounded-lg font-bold text-sm hover:brightness-110 disabled:opacity-50 inline-flex items-center gap-2">
                                    <svg x-show="connectingCommunity" x-cloak class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                                    <span><?= htmlspecialchars(__('edition.connect.button'), ENT_QUOTES, 'UTF-8') ?></span>
                                </button>
                            </div>
                        </div>
                    </template>
                    <template x-if="!isUnregistered() && !license.connect_retry && license.license_type === 'community'">
                        <p class="text-sm text-on-surface-variant"><?= htmlspecialchars(__('edition.connect.connected'), ENT_QUOTES, 'UTF-8') ?> <code class="font-mono text-on-surface">MS-COMM-****</code></p>
                    </template>
                </div>
                <?php endif; ?>

                <div x-show="license.dev_bypass" class="p-4 rounded-xl bg-primary/5 border border-primary/20 text-xs text-on-surface-variant leading-relaxed">
                    <?= htmlspecialchars(__('settings.license.dev_bypass_notice'), ENT_QUOTES, 'UTF-8') ?>
                </div>

                <div x-show="license.demo" x-cloak class="p-4 rounded-xl bg-primary/5 border border-primary/20 text-xs text-on-surface-variant leading-relaxed">
                    <?= htmlspecialchars(__('demo.license_notice'), ENT_QUOTES, 'UTF-8') ?>
                </div>

                <div class="bg-surface-container border border-outline-variant rounded-xl overflow-hidden">
                    <div class="p-6 md:p-8">
                        <div class="flex items-start justify-between gap-4 mb-6 flex-wrap">
                            <span class="px-3 py-1 rounded-full text-xs font-bold flex items-center gap-1.5 border" :class="licenseBadgeClass()">
                                <svg x-show="licenseBadgeOk()" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <svg x-show="!licenseBadgeOk()" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                                <span x-text="licenseBadgeLabel()"></span>
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-y-4 gap-x-12 mb-2">
                            <div class="flex flex-col gap-1">
                                <span class="text-on-surface-variant text-[11px] uppercase tracking-wider font-semibold"><?= htmlspecialchars(__('settings.license.field.domain'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="font-mono text-primary text-sm" x-text="license.domain || '—'"></span>
                            </div>
                            <div class="flex flex-col gap-1">
                                <span class="text-on-surface-variant text-[11px] uppercase tracking-wider font-semibold"><?= htmlspecialchars(__('settings.license.field.type'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-sm text-on-surface capitalize" x-text="license.license_type || '—'"></span>
                            </div>
                            <div class="flex flex-col gap-1">
                                <span class="text-on-surface-variant text-[11px] uppercase tracking-wider font-semibold"><?= htmlspecialchars(__('settings.license.field.activated'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-sm text-on-surface" x-text="formatDate(license.activated_at)"></span>
                            </div>
                            <div class="flex flex-col gap-1">
                                <span class="text-on-surface-variant text-[11px] uppercase tracking-wider font-semibold"><?= htmlspecialchars(__('settings.license.field.last_verified'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-sm text-on-surface" x-text="formatDate(license.last_verified_at)"></span>
                            </div>
                            <template x-if="license.grace_until">
                                <div class="flex flex-col gap-1">
                                    <span class="text-tertiary text-[11px] uppercase tracking-wider font-semibold"><?= htmlspecialchars(__('settings.license.field.grace_until'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-sm text-tertiary font-semibold" x-text="formatDate(license.grace_until)"></span>
                                </div>
                            </template>
                        </div>

                        <div class="border-t border-outline-variant pt-6 mt-6" x-show="!license.demo">
                            <label class="block text-on-surface-variant text-[11px] uppercase tracking-wider font-semibold mb-2"><?= htmlspecialchars(__('settings.license.purchase_code_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <div class="relative max-w-md">
                                <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-outline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                                <input type="text" x-model.trim="licensePurchaseCode" placeholder="<?= htmlspecialchars(__('settings.license.purchase_code_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                       class="w-full bg-surface-container-lowest border border-outline-variant rounded-lg pl-10 pr-4 py-2.5 font-mono text-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                            </div>
                            <p class="mt-2 text-[11px] text-on-surface-variant italic max-w-md"><?= htmlspecialchars(__('settings.license.purchase_code_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p id="settings-license-key-error" x-show="licenseKeyError" x-cloak role="alert" class="mt-2 text-xs text-error max-w-md" x-text="licenseKeyError"></p>
                        </div>
                    </div>

                    <div class="bg-surface-container-high px-6 md:px-8 py-4 border-t border-outline-variant flex flex-wrap items-center gap-3">
                        <button type="button" @click="activateLicense()" :disabled="activatingLicense || !licensePurchaseCode"
                                class="bg-primary text-on-primary px-5 py-2.5 rounded-lg font-bold text-sm transition-all hover:brightness-110 active:scale-95 disabled:opacity-50">
                            <span x-text="activatingLicense ? <?= htmlspecialchars(json_encode(__('settings.license.activating'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : (license.installed_edition === 'community' ? <?= htmlspecialchars(json_encode(__('edition.license.activate_upgrade'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.license.activate_button'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>)"></span>
                        </button>
                        <button type="button" @click="checkLicenseUpdate()" :disabled="checkingUpdate || !licenseBadgeOk()"
                                :title="licenseBadgeOk() ? '' : <?= htmlspecialchars(json_encode(__('settings.license.update_requires_license'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"
                                class="border border-outline-variant text-on-surface-variant px-5 py-2.5 rounded-lg font-bold text-sm transition-all hover:bg-surface-variant active:scale-95 flex items-center gap-2 disabled:opacity-50">
                            <svg class="w-4 h-4" :class="checkingUpdate ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span x-text="checkingUpdate ? <?= htmlspecialchars(json_encode(__('settings.license.checking_update'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.license.check_update_button'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                        </button>
                        <button type="button" id="settings-license-recheck" @click="recheckLicense()" :disabled="rechecking || !license.activated_at"
                                class="border border-outline-variant text-on-surface-variant px-5 py-2.5 rounded-lg font-bold text-sm transition-all hover:bg-surface-variant active:scale-95 flex items-center gap-2 disabled:opacity-50">
                            <svg class="w-4 h-4" :class="rechecking ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span x-text="rechecking ? <?= htmlspecialchars(json_encode(__('settings.license.checking_update'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.license.recheck_button'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                        </button>
                    </div>

                    <?php if (!\App\Lib\DemoMode::enabled() && \App\Lib\Edition::installed() === \App\Lib\Edition::COMMUNITY): ?>
                    <p id="settings-connect-first" x-show="isUnregistered()" x-cloak class="px-6 md:px-8 pb-4 text-xs text-on-surface-variant"><?= htmlspecialchars(__('update.community.connect_first'), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>

                    <?php if (\App\Services\ReleaseWatcher::bannerState(true)['can_update'] ?? false): ?>
                    <!-- Known from the last stored check, before the admin presses "Check for updates". Once a check result is shown, "Update now" moves into its link row (next to Download and Changelog). -->
                    <div x-show="!updateCheckResult" class="px-6 md:px-8 pb-4" id="settings-update-now">
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/update'), ENT_QUOTES, 'UTF-8') ?>" class="text-primary text-sm font-bold hover:underline"><?= htmlspecialchars(__('update.cta'), ENT_QUOTES, 'UTF-8') ?></a>
                    </div>
                    <?php endif; ?>

                    <template x-if="updateCheckResult">
                        <div class="px-6 md:px-8 py-4 border-t border-outline-variant bg-surface-container-high/40 text-sm flex flex-wrap items-center justify-between gap-3">
                            <p x-show="!updateCheckResult.error" class="text-on-surface" x-text="updateCheckMessage()"></p>
                            <p x-show="updateCheckResult.error" class="text-error" x-text="updateCheckResult.error"></p>
                            <div class="flex gap-4">
                                <a x-show="canUpdateNow()" href="<?= htmlspecialchars(\App\Lib\Url::to('/update'), ENT_QUOTES, 'UTF-8') ?>" id="settings-update-now-row" class="text-primary text-xs font-bold hover:underline"><?= htmlspecialchars(__('update.cta'), ENT_QUOTES, 'UTF-8') ?></a>
                                <a x-show="updateCheckResult.download_url && !updateCheckResult.in_refund_window && !updateCheckResult.installed_is_newer" :href="updateCheckResult.download_url" target="_blank" rel="noopener" class="text-primary text-xs font-bold hover:underline"><?= htmlspecialchars(__('settings.license.update_download'), ENT_QUOTES, 'UTF-8') ?></a>
                                <a x-show="!updateCheckResult.error && updateCheckResult.latest_version" :href="<?= htmlspecialchars(json_encode(\App\Lib\Url::to('/changelog'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> + '#v' + updateCheckResult.latest_version" class="text-primary text-xs font-bold hover:underline"><?= htmlspecialchars(__('settings.license.update_changelog'), ENT_QUOTES, 'UTF-8') ?></a>
                            </div>
                            <p x-show="updateCheckResult.download_url && updateCheckResult.in_refund_window" class="w-full text-xs text-on-surface-variant" x-text="refundDownloadNote()"></p>
                        </div>
                    </template>

                    <!-- Automatic update checks + email (ReleaseWatcher / UpdateNotifier). ON by default; disclosed here. -->
                    <div x-data="updatePreferences()" x-init="load()" class="px-6 md:px-8 py-5 border-t border-outline-variant flex flex-col gap-4">
                        <p class="text-sm font-bold text-on-surface"><?= htmlspecialchars(__('settings.updates.title'), ENT_QUOTES, 'UTF-8') ?></p>

                        <template x-if="error">
                            <div class="rounded-lg border border-error/40 bg-error-container/20 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                                <p class="text-sm text-error"><?= htmlspecialchars(__('settings.updates.error'), ENT_QUOTES, 'UTF-8') ?> <span class="text-on-surface-variant" x-text="error"></span></p>
                                <button type="button" @click="load()" class="rounded-lg border border-outline-variant bg-surface-container-high px-3 py-1.5 text-xs font-semibold text-on-surface hover:bg-surface-bright"><?= htmlspecialchars(__('settings.updates.retry'), ENT_QUOTES, 'UTF-8') ?></button>
                            </div>
                        </template>

                        <label class="flex items-start gap-3" :class="busy ? 'opacity-60' : 'cursor-pointer'">
                            <input type="checkbox" class="mt-0.5 rounded text-primary focus:ring-0" :checked="prefs.auto_check" :disabled="busy || !loaded"
                                   @change="save({ auto_check: $event.target.checked })">
                            <span>
                                <span class="block text-sm font-semibold text-on-surface"><?= htmlspecialchars(__('settings.updates.auto_check'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="block text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.updates.auto_check_help'), ENT_QUOTES, 'UTF-8') ?></span>
                            </span>
                        </label>

                        <label class="flex items-start gap-3" :class="busy || !prefs.auto_check ? 'opacity-60' : 'cursor-pointer'">
                            <input type="checkbox" class="mt-0.5 rounded text-primary focus:ring-0" :checked="prefs.email_notify" :disabled="busy || !loaded || !prefs.auto_check"
                                   @change="save({ email_notify: $event.target.checked })">
                            <span>
                                <span class="block text-sm font-semibold text-on-surface"><?= htmlspecialchars(__('settings.updates.email_notify'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="block text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.updates.email_notify_help'), ENT_QUOTES, 'UTF-8') ?></span>
                            </span>
                        </label>

                        <p class="text-xs text-on-surface-variant" x-show="loaded" x-text="lastCheckText()"></p>
                    </div>
                </div>

                <?php if (!\App\Lib\DemoMode::enabled() && \App\Lib\Edition::installed() !== \App\Lib\Edition::COMMUNITY) {
                    require __DIR__ . '/partials/support_renewal.php';
                } ?>

                <!-- Refund request: only while the refund window is open (or a request already exists). An admin reviews it; nothing is refunded here. -->
                <template x-if="refundCardVisible()">
                    <div class="bg-surface-container border border-outline-variant rounded-xl overflow-hidden">
                        <div class="px-6 md:px-8 py-5 flex flex-col gap-4">
                            <p class="text-sm font-bold text-on-surface"><?= htmlspecialchars(__('settings.license.refund.title'), ENT_QUOTES, 'UTF-8') ?></p>

                            <template x-if="refund.data.request">
                                <div class="flex flex-col gap-2">
                                    <p class="text-sm text-on-surface" x-text="refundStatusText()"></p>
                                    <p x-show="refund.data.request.status === 'rejected' && refund.data.request.rejection_reason" class="text-sm text-on-surface-variant border-l-2 border-outline-variant pl-3 whitespace-pre-line" x-text="refund.data.request.rejection_reason"></p>
                                </div>
                            </template>

                            <template x-if="!refund.data.request && refund.data.eligible">
                                <div class="flex flex-col gap-4">
                                    <p class="text-sm text-on-surface-variant leading-relaxed" x-text="refundIntro()"></p>
                                    <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.license.refund.consequences'), ENT_QUOTES, 'UTF-8') ?></p>
                                    <label class="flex flex-col gap-1.5">
                                        <span class="text-xs font-semibold text-on-surface"><?= htmlspecialchars(__('settings.license.refund.reason_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <textarea x-model="refund.reason" maxlength="300" rows="3" :disabled="refund.submitting"
                                                  placeholder="<?= htmlspecialchars(__('settings.license.refund.reason_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                                  class="w-full rounded-lg border border-outline-variant bg-surface-container-high px-3 py-2 text-sm text-on-surface focus:border-primary focus:ring-0"></textarea>
                                    </label>
                                    <label class="flex items-start gap-3 cursor-pointer">
                                        <input type="checkbox" x-model="refund.confirm" :disabled="refund.submitting" class="mt-0.5 rounded text-primary focus:ring-0">
                                        <span class="text-xs text-on-surface leading-relaxed"><?= htmlspecialchars(__('settings.license.refund.confirm_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </label>
                                    <p x-show="refund.error" class="text-sm text-error" x-text="refund.error"></p>
                                    <div>
                                        <button type="button" @click="submitRefund()" :disabled="!refund.confirm || refund.submitting"
                                                class="px-4 py-2 bg-error/10 hover:bg-error/20 text-error text-sm font-bold rounded-lg border border-error/30 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                                x-text="refund.submitting ? refundSubmittingLabel : refundSubmitLabel"></button>
                                    </div>
                                </div>
                            </template>

                            <template x-if="!refund.data.request && refund.data.code === 'not_supported'">
                                <div class="flex flex-col gap-2">
                                    <p class="text-sm text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.license.refund.email_only'), ENT_QUOTES, 'UTF-8') ?></p>
                                    <p x-show="refund.data.reference" class="font-mono text-xs text-on-surface select-all" x-text="refund.data.reference"></p>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <div class="flex items-start gap-3 p-4 border border-outline-variant/30 rounded-lg bg-surface-container-high/40">
                    <svg class="w-4 h-4 shrink-0 text-outline mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.license.footer_note'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
        </template>

        <!-- WordPress companion plugin links. Plain links, so they stay visible even when the license status cannot be loaded. -->
        <div class="bg-surface-container border border-outline-variant rounded-xl overflow-hidden" id="settings-wp-plugin">
            <div class="px-6 md:px-8 py-5 flex flex-col gap-3">
                <p class="text-sm font-bold text-on-surface"><?= htmlspecialchars(__('settings.license.wp_plugin.title'), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="text-sm text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('settings.license.wp_plugin.desc'), ENT_QUOTES, 'UTF-8') ?></p>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="<?= htmlspecialchars(\App\Lib\Url::pluginWordPressOrg(), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 px-4 py-2 bg-primary hover:bg-primary-container text-on-primary text-sm font-bold rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        <span><?= htmlspecialchars(__('settings.license.wp_plugin.wporg'), ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::pluginDownload(), ENT_QUOTES, 'UTF-8') ?>" rel="noopener" download
                       class="inline-flex items-center gap-2 px-4 py-2 bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-semibold rounded-lg border border-outline-variant transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                        <span><?= htmlspecialchars(__('settings.license.wp_plugin.download'), ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::doc('forms-prerequisite'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="text-primary text-xs font-bold hover:underline"><?= htmlspecialchars(__('settings.license.wp_plugin.guide'), ENT_QUOTES, 'UTF-8') ?></a>
                </div>
            </div>
        </div>
    </div>

    <!-- API KEY GENERATE MODAL -->
    <div x-show="apiKeyModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="apiKeyModalOpen = false"
             class="w-full max-w-lg p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5">
            <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('settings.api_keys.modal_title'), ENT_QUOTES, 'UTF-8') ?></h3>

            <form @submit.prevent="createApiKey()" class="flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.api_keys.name_label'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input type="text" x-model="keyForm.name" required placeholder="<?= htmlspecialchars(__('settings.api_keys.name_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                           class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                </div>

                <div class="flex flex-col gap-2">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.api_keys.scopes_label'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <div class="flex flex-col gap-2 p-3 rounded-lg bg-surface-container-high border border-outline-variant/60 text-xs text-on-surface">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="contacts:write" x-model="keyForm.scopes" class="rounded text-primary focus:ring-primary">
                            <span><?= htmlspecialchars(__('settings.api_keys.scope_contacts'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="campaigns:send" x-model="keyForm.scopes" class="rounded text-primary focus:ring-primary">
                            <span><?= htmlspecialchars(__('settings.api_keys.scope_campaigns'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value="schedules:manage" x-model="keyForm.scopes" class="rounded text-primary focus:ring-primary">
                            <span><?= htmlspecialchars(__('settings.api_keys.scope_schedules'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-outline-variant/60">
                    <button type="button" @click="apiKeyModalOpen = false"
                            class="px-4 py-2 rounded-lg border border-outline-variant text-on-surface text-sm font-semibold hover:bg-surface-container-high">
                        <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="submit" :disabled="creatingKey"
                            class="px-5 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md">
                        <span x-text="creatingKey ? 'Creating...' : <?= htmlspecialchars(json_encode(__('settings.api_keys.modal_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- API KEY CREATED SUCCESS MODAL -->
    <div x-show="keyCreatedModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div class="w-full max-w-lg p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5">
            <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('settings.api_keys.created_modal_title'), ENT_QUOTES, 'UTF-8') ?></h3>

            <div class="p-3.5 rounded-lg bg-amber-500/10 border border-amber-500/30 text-amber-200 text-xs leading-relaxed">
                <p><?= htmlspecialchars(__('settings.api_keys.created_warning'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <div class="flex items-center gap-2">
                    <input type="text" readonly :value="createdKeyData ? createdKeyData.key : ''"
                           class="w-full px-3.5 py-2.5 rounded-lg bg-surface-container-high border border-outline-variant text-primary text-xs font-mono select-all">
                    <button type="button" @click="copyCreatedKey()"
                            class="px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-xs font-bold shrink-0 transition-colors">
                        <span x-text="keyCopied ? <?= htmlspecialchars(json_encode(__('settings.api_keys.copied'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.api_keys.copy'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </div>

            <div class="flex justify-end pt-3 border-t border-outline-variant/60">
                <button type="button" @click="keyCreatedModalOpen = false; createdKeyData = null;"
                        class="px-5 py-2 rounded-lg bg-surface-container-high hover:bg-surface-container-highest text-on-surface text-sm font-semibold border border-outline-variant">
                    <?= htmlspecialchars(__('settings.api_keys.close'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </div>
    </div>

    <!-- REVOKE API KEY CONFIRMATION MODAL -->
    <div x-show="revokeModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="revokeModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-4">
            <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.api_keys.revoke'), ENT_QUOTES, 'UTF-8') ?></h3>
            <p class="text-xs text-on-surface-variant leading-relaxed">
                <?= htmlspecialchars(__('settings.api_keys.revoke_confirm'), ENT_QUOTES, 'UTF-8') ?>
            </p>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="revokeModalOpen = false; targetKey = null;"
                        class="px-4 py-2 rounded-lg border border-outline-variant text-on-surface text-xs font-semibold hover:bg-surface-container-high">
                    <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="doRevokeKey()" :disabled="revokingKey"
                        class="px-4 py-2 rounded-lg bg-error hover:bg-error/90 text-white text-xs font-bold shadow-md">
                    <span x-text="revokingKey ? 'Revoking...' : <?= htmlspecialchars(json_encode(__('settings.api_keys.revoke'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- SMTP ADD/EDIT MODAL -->
    <div x-show="smtpModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="smtpModalOpen = false"
             class="w-full max-w-lg p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 max-h-[90vh] overflow-y-auto">
            <h3 class="text-lg font-bold text-on-surface"
                x-text="editingSmtpId ? <?= htmlspecialchars(json_encode(__('settings.smtp.edit_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.smtp.add'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></h3>

            <form @submit.prevent="saveSmtp()" class="flex flex-col gap-4">
                <!-- Choice Switcher: BYO SMTP vs MarbleSend SES -->
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.type.choice_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <label class="flex flex-col p-3 rounded-xl border cursor-pointer transition-all relative group"
                               :class="(smtpForm.provider_type || 'custom') === 'custom' ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-outline-variant bg-surface-container-high hover:border-outline'">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <input type="radio" value="custom" x-model="smtpForm.provider_type" class="text-primary focus:ring-0">
                                    <span class="text-xs font-bold text-on-surface"><?= htmlspecialchars(__('settings.smtp.type.custom'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <a href="/docs#settings-byo-providers" target="_blank" rel="noopener noreferrer"
                                   @click.stop
                                   class="text-[11px] text-primary hover:underline flex items-center gap-0.5 opacity-90 hover:opacity-100"
                                   title="<?= htmlspecialchars(__('settings.smtp.tooltip.byo_guide'), ENT_QUOTES, 'UTF-8') ?>">
                                    <span><?= htmlspecialchars(__('settings.smtp.tooltip.docs_link'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                            </div>
                            <p class="text-[11px] text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('settings.smtp.type.custom_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-[10px] text-on-surface-variant/70 mt-1 border-t border-outline-variant/30 pt-1 leading-normal"><?= htmlspecialchars(__('settings.smtp.type.custom_hosting_note'), ENT_QUOTES, 'UTF-8') ?></p>
                        </label>
                        <label class="flex flex-col p-3 rounded-xl border cursor-pointer transition-all"
                               :class="smtpForm.provider_type === 'marblesend_ses' ? 'border-amber-500 bg-amber-500/5 ring-1 ring-amber-500' : 'border-outline-variant bg-surface-container-high hover:border-outline'">
                            <div class="flex items-center gap-2">
                                <input type="radio" value="marblesend_ses" x-model="smtpForm.provider_type" @change="onSmtpProviderTypeChange()" class="text-amber-500 focus:ring-0">
                                <span class="text-xs font-bold text-on-surface"><?= htmlspecialchars(__('settings.smtp.type.ses'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="text-[11px] text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('settings.smtp.type.ses_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </label>
                    </div>
                </div>

                <!-- MarbleSend SES Managed Notice & Credit Topup -->
                <div x-show="smtpForm.provider_type === 'marblesend_ses'" class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/20 text-xs text-on-surface space-y-2.5">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div class="space-y-1">
                            <p class="font-semibold text-on-surface"><?= htmlspecialchars(__('settings.smtp.ses.host_label'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-on-surface-variant text-[11px] leading-relaxed"><?= htmlspecialchars(__('settings.smtp.ses.info_banner'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-amber-500/20">
                        <div class="flex items-center gap-2">
                            <span class="text-on-surface-variant text-[11px] font-mono"><?= htmlspecialchars(__('settings.smtp.ses.balance_label'), ENT_QUOTES, 'UTF-8') ?>:</span>
                            <span class="font-bold font-mono text-sm text-on-surface" x-text="smtpBalance !== null ? Number(smtpBalance).toLocaleString() : (smtpStarterCredits !== null ? Number(smtpStarterCredits).toLocaleString() : '—')"></span>
                        </div>
                        <button type="button" @click="startAddonCheckout('smtp')" :disabled="startingCheckout === 'smtp'"
                                class="px-2.5 py-1 rounded bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-sm transition-colors disabled:opacity-50">
                            <span x-text="startingCheckout === 'smtp' ? <?= htmlspecialchars(json_encode(__('settings.smtp.ses.topup_loading'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.smtp.ses.topup_btn'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                        </button>
                    </div>
                </div>

                <!-- Sender Mode Selector for MarbleSend SES -->
                <div x-show="smtpForm.provider_type === 'marblesend_ses'" class="space-y-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.ses.mode_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <label class="flex flex-col p-3 rounded-xl border cursor-pointer transition-all"
                               :class="(smtpForm.sender_mode || 'friendly_from') === 'friendly_from' ? 'border-amber-500 bg-amber-500/5 ring-1 ring-amber-500' : 'border-outline-variant bg-surface-container-high hover:border-outline'">
                            <div class="flex items-center gap-2">
                                <input type="radio" value="friendly_from" x-model="smtpForm.sender_mode" class="text-amber-500 focus:ring-0">
                                <span class="text-xs font-bold text-on-surface"><?= htmlspecialchars(__('settings.smtp.ses.mode_friendly'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="text-[11px] text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('settings.smtp.ses.mode_friendly_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </label>
                        <label class="flex flex-col p-3 rounded-xl border cursor-pointer transition-all"
                               :class="smtpForm.sender_mode === 'dns_verified' ? 'border-amber-500 bg-amber-500/5 ring-1 ring-amber-500' : 'border-outline-variant bg-surface-container-high hover:border-outline'">
                            <div class="flex items-center gap-2">
                                <input type="radio" value="dns_verified" x-model="smtpForm.sender_mode" class="text-amber-500 focus:ring-0">
                                <span class="text-xs font-bold text-on-surface"><?= htmlspecialchars(__('settings.smtp.ses.mode_dkim'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="text-[11px] text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('settings.smtp.ses.mode_dkim_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </label>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.field.label'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input type="text" x-model="smtpForm.label" required placeholder="<?= htmlspecialchars(__('settings.ui.transactional_relay'), ENT_QUOTES, 'UTF-8') ?>"
                           class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                </div>

                <!-- Custom SMTP fields (Hidden when MarbleSend SES) -->
                <div x-show="(smtpForm.provider_type || 'custom') === 'custom'" class="flex flex-col gap-4">
                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2 flex flex-col gap-1.5">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.field.host'), ENT_QUOTES, 'UTF-8') ?> *</label>
                                <a href="/docs#settings-byo-providers" target="_blank" rel="noopener noreferrer"
                                   class="text-[11px] text-primary hover:underline flex items-center gap-0.5"
                                   title="<?= htmlspecialchars(__('settings.smtp.tooltip.host_guide'), ENT_QUOTES, 'UTF-8') ?>">
                                    <span><?= htmlspecialchars(__('settings.smtp.tooltip.docs_link'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                            </div>
                            <input type="text" x-model="smtpForm.host" :required="(smtpForm.provider_type || 'custom') === 'custom'" placeholder="smtp.mailprovider.com"
                                   class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm font-mono focus:border-primary focus:outline-none">
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.field.port'), ENT_QUOTES, 'UTF-8') ?> *</label>
                            <input type="number" x-model.number="smtpForm.port" :required="(smtpForm.provider_type || 'custom') === 'custom'"
                                   class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm font-mono focus:border-primary focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.field.secure'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select x-model="smtpForm.secure"
                                    class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                                <option value="tls">TLS (STARTTLS)</option>
                                <option value="ssl">SSL (SMTPS)</option>
                                <option value="none">None (Plain)</option>
                            </select>
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.field.rate_limit'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" step="0.1" x-model.number="smtpForm.rate_limit_sec"
                                   class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm font-mono focus:border-primary focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.field.username'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" x-model="smtpForm.username"
                                   class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm font-mono focus:border-primary focus:outline-none">
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.field.password'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="password" x-model="smtpForm.password" :placeholder="editingSmtpId ? <?= htmlspecialchars(json_encode(__('settings.msg.password_keep'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : ''"
                                   class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.field.from_name'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" x-model="smtpForm.from_name" placeholder="John Doe"
                               class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.field.from_email'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input type="email" x-model="smtpForm.from_email" required placeholder="newsletter@domain.com"
                               class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                    </div>
                </div>
                <p x-show="smtpForm.provider_type === 'marblesend_ses'" class="text-[11px] text-on-surface-variant -mt-2"><?= htmlspecialchars(__('settings.smtp.ses.from_help'), ENT_QUOTES, 'UTF-8') ?></p>

                <div class="flex items-center justify-between pt-2">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-sm text-on-surface">
                        <input type="checkbox" x-model="smtpForm.is_default" class="rounded text-primary focus:ring-0">
                        <span><?= htmlspecialchars(__('settings.smtp.field.default'), ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-outline-variant/40">
                    <button type="button" @click="smtpModalOpen = false"
                            class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                        <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="submit" :disabled="savingSmtp"
                            class="px-5 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md">
                        <span x-text="savingSmtp ? 'Saving...' : <?= htmlspecialchars(json_encode(__('common.save'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- SMTP TEST MODAL -->
    <div x-show="testModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="testModalOpen = false"
             class="w-full max-w-lg p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5">
            <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('settings.smtp.test'), ENT_QUOTES, 'UTF-8') ?></h3>

            <form @submit.prevent="runSmtpTest()" class="flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.test.to'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input type="email" x-model="testTo" required placeholder="your-email@domain.com"
                           class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                </div>

                <template x-if="testResult">
                    <div class="p-3.5 rounded-lg text-xs leading-relaxed break-words whitespace-pre-line"
                         :class="testResult.success ? 'bg-secondary/15 text-secondary border border-secondary/30' : 'bg-error/15 text-error border border-error/30'">
                        <span x-text="testResult.success ? <?= htmlspecialchars(json_encode(__('settings.smtp.test.success'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : testResult.smtp_error"></span>
                    </div>
                </template>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="testModalOpen = false"
                            class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                        <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="submit" :disabled="testing"
                            class="px-5 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md">
                        <span x-text="testing ? 'Sending...' : <?= htmlspecialchars(json_encode(__('settings.smtp.test.send'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ADD CUSTOM DOMAIN MODAL (& AP-2E Opsi 2) -->
    <div x-show="addDomainModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="addDomainModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.smtp.ses.register_modal_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                <button type="button" @click="addDomainModalOpen = false" class="text-on-surface-variant hover:text-on-surface text-lg font-bold">✕</button>
            </div>

            <p class="text-xs text-on-surface-variant leading-relaxed">
                <?= htmlspecialchars(__('settings.smtp.ses.register_modal_desc'), ENT_QUOTES, 'UTF-8') ?>
            </p>

            <form @submit.prevent="registerCustomDomain()" class="flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.smtp.ses.register_domain_input'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input type="text" x-model="newDomainName" required placeholder="<?= htmlspecialchars(__('settings.smtp.ses.register_domain_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                           class="px-3.5 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface text-sm font-mono focus:border-primary focus:outline-none">
                </div>

                <div class="p-3 rounded-lg bg-surface-container-low border border-outline-variant/40 text-[11px] text-on-surface-variant space-y-1">
                    <div class="flex items-center gap-1.5 font-semibold text-on-surface">
                        <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span><?= htmlspecialchars(__('settings.ui.easy_dkim_setup'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <p><?= htmlspecialchars(__('settings.ui.once_registered_3_cname_dns_records_will'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="addDomainModalOpen = false"
                            class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                        <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="submit" :disabled="registeringDomain"
                            class="px-5 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md transition-colors disabled:opacity-50">
                        <span x-text="registeringDomain ? 'Registering…' : <?= htmlspecialchars(json_encode(__('settings.smtp.ses.register_domain_submit'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ADD-ON PURCHASE CONFIRMATION MODAL -->
    <div x-show="purchaseModalOpen" x-cloak
         class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="purchaseModalOpen = false" role="dialog" aria-modal="true"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-4">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('addon.checkout.done_title'), ENT_QUOTES, 'UTF-8') ?></h3>
            </div>
            <template x-if="purchaseResult">
                <div class="flex flex-col gap-2 text-sm text-on-surface-variant">
                    <p x-show="purchaseResult.pack_name" class="font-semibold text-on-surface" x-text="purchaseResult.pack_name"></p>
                    <p x-show="purchaseResult.kind === 'domain_slots'"
                       x-text="<?= htmlspecialchars(json_encode(__('addon.receipt.added_slots'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', Number(purchaseResult.added).toLocaleString())"></p>
                    <p x-show="purchaseResult.kind !== 'domain_slots'"
                       x-text="<?= htmlspecialchars(json_encode(__('addon.checkout.done_credits'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':count', Number(purchaseResult.added).toLocaleString())"></p>
                    <p x-show="purchaseResult.kind !== 'domain_slots'"
                       x-text="<?= htmlspecialchars(json_encode(__('addon.receipt.balance'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':balance', Number(purchaseResult.balance).toLocaleString())"></p>
                    <p class="text-xs"><?= htmlspecialchars(__('addon.checkout.done_email_note'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </template>
            <div class="flex justify-end">
                <button type="button" @click="purchaseModalOpen = false"
                        class="px-4 py-2 rounded-lg bg-primary text-on-primary text-sm font-semibold hover:opacity-90 transition">
                    <?= htmlspecialchars(__('addon.checkout.done_close'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </div>
    </div>

    <!-- EASY DKIM DNS CONFIGURATION MODAL -->
    <div x-show="dkimModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="dkimModalOpen = false"
             class="w-full max-w-2xl p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-outline-variant/40 pb-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full" :class="activeDkimDomain && activeDkimDomain.status === 'verified' ? 'bg-emerald-400' : 'bg-amber-400 animate-pulse'"></span>
                    <h3 class="text-base font-bold text-on-surface">
                        <span><?= htmlspecialchars(__('settings.smtp.ses.dkim_modal_title'), ENT_QUOTES, 'UTF-8') ?>:</span>
                        <span class="font-mono text-primary ml-1" x-text="activeDkimDomain ? activeDkimDomain.domain : ''"></span>
                    </h3>
                </div>
                <button type="button" @click="dkimModalOpen = false" class="text-on-surface-variant hover:text-on-surface text-lg font-bold">✕</button>
            </div>

            <p class="text-xs text-on-surface-variant leading-relaxed">
                <?= htmlspecialchars(__('settings.smtp.ses.dkim_modal_desc'), ENT_QUOTES, 'UTF-8') ?>
            </p>

            <!-- DNS Records Table -->
            <div class="rounded-xl bg-surface-container-high/40 border border-outline-variant/60 overflow-hidden">
                <table class="w-full text-left text-xs font-mono">
                    <thead class="bg-surface-container-low text-[11px] uppercase text-on-surface-variant border-b border-outline-variant/40">
                        <tr>
                            <th class="px-3 py-2 w-20"><?= htmlspecialchars(__('settings.smtp.ses.dkim_modal_type'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-3 py-2"><?= htmlspecialchars(__('settings.smtp.ses.dkim_modal_name'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th class="px-3 py-2"><?= htmlspecialchars(__('settings.smtp.ses.dkim_modal_value'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/30">
                        <template x-if="activeDkimDomain && activeDkimDomain.dns_records">
                            <template x-for="(rec, idx) in activeDkimDomain.dns_records" :key="idx">
                                <tr class="hover:bg-surface-container-high/60 transition-colors">
                                    <td class="px-3 py-2.5 font-bold text-amber-500" x-text="rec.type"></td>
                                    <td class="px-3 py-2.5 text-on-surface">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="select-all break-all" x-text="rec.name"></span>
                                            <button type="button" @click="copyToClipboard(rec.name, <?= htmlspecialchars(json_encode(__('settings.smtp.ses.dkim_modal_name'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>)"
                                                    title="<?= htmlspecialchars(__('settings.smtp.ses.dkim_modal_copy'), ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars(__('settings.smtp.ses.dkim_modal_name'), ENT_QUOTES, 'UTF-8') ?>"
                                                    class="inline-flex items-center gap-1 px-2 py-1 rounded bg-surface-container hover:bg-surface-bright text-[11px] text-primary font-sans border border-outline-variant transition-colors flex-shrink-0">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                                <span><?= htmlspecialchars(__('settings.smtp.ses.dkim_modal_copy'), ENT_QUOTES, 'UTF-8') ?></span>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="px-3 py-2.5 text-on-surface-variant">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="select-all break-all" x-text="rec.value"></span>
                                            <button type="button" @click="copyToClipboard(rec.value, <?= htmlspecialchars(json_encode(__('settings.smtp.ses.dkim_modal_value'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>)"
                                                    title="<?= htmlspecialchars(__('settings.smtp.ses.dkim_modal_copy'), ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars(__('settings.smtp.ses.dkim_modal_value'), ENT_QUOTES, 'UTF-8') ?>"
                                                    class="inline-flex items-center gap-1 px-2 py-1 rounded bg-surface-container hover:bg-surface-bright text-[11px] text-primary font-sans border border-outline-variant transition-colors flex-shrink-0">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                                <span><?= htmlspecialchars(__('settings.smtp.ses.dkim_modal_copy'), ENT_QUOTES, 'UTF-8') ?></span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2 border-t border-outline-variant/40">
                <span class="text-xs text-on-surface-variant font-mono" x-show="activeDkimDomain && activeDkimDomain.status === 'verified'">
                    ✓ Domain is verified. Ready for direct campaigns.
                </span>
                <span class="text-xs text-amber-400 font-mono" x-show="activeDkimDomain && activeDkimDomain.status !== 'verified'">
                    ⏳ DNS propagation typically takes 5–30 minutes.
                </span>
                <div class="flex items-center gap-2">
                    <button type="button" @click="verifyDomainDkim(activeDkimDomain ? activeDkimDomain.domain : '')" :disabled="verifyingDomain === (activeDkimDomain ? activeDkimDomain.domain : '')"
                            class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-xs font-bold shadow-md transition-colors disabled:opacity-50">
                        <span x-text="verifyingDomain === (activeDkimDomain ? activeDkimDomain.domain : '') ? 'Checking DNS…' : <?= htmlspecialchars(json_encode(__('settings.smtp.ses.verify_dns'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                    <button type="button" @click="dkimModalOpen = false"
                            class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-medium">
                        <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- EMAIL CREDITS TOP-UP MODAL -->
    <div x-show="creditsModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="creditsModalOpen = false"
             class="w-full max-w-3xl p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-outline-variant/40 pb-3">
                <div class="flex items-start gap-2.5 flex-wrap">
                    <div>
                        <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.smtp.ses.credits_modal_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('settings.smtp.ses.credits_modal_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <span class="px-2 py-1 mt-0.5 rounded-lg bg-amber-500/10 border border-amber-500/30 text-[11px] font-mono text-amber-500 whitespace-nowrap"
                          x-text="<?= htmlspecialchars(json_encode(__('settings.smtp.ses.credits_modal_balance_chip'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':balance', smtpBalance !== null ? Number(smtpBalance).toLocaleString() : '—')"></span>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#settings-ses-relay'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>" class="text-on-surface-variant hover:text-amber-500 transition-colors inline-flex items-center mt-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                </div>
                <button type="button" @click="creditsModalOpen = false" class="text-on-surface-variant hover:text-on-surface text-lg font-bold shrink-0">✕</button>
            </div>

            <template x-if="loadingPricing">
                <div class="py-12 text-center text-on-surface-variant flex flex-col items-center gap-3">
                    <svg class="animate-spin h-6 w-6 text-amber-500" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <p class="text-xs font-mono"><?= htmlspecialchars(__('settings.smtp.ses.pricing_loading'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </template>

            <template x-if="!loadingPricing && pricingError">
                <div class="p-4 rounded-xl bg-error-container/20 border border-error text-on-surface flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div>
                        <h4 class="font-bold text-error text-xs"><?= htmlspecialchars(__('common.error_generic'), ENT_QUOTES, 'UTF-8') ?></h4>
                        <p class="text-xs text-on-surface-variant" x-text="pricingError"></p>
                    </div>
                    <button type="button" @click="loadPricing()" class="px-3 py-1.5 bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs rounded-lg border border-outline-variant font-medium transition-colors shrink-0">
                        <?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>
            </template>

            <template x-if="!loadingPricing && !pricingError && creditPackages().length === 0">
                <div class="p-6 rounded-xl bg-surface-container-high/40 border border-outline-variant/40 text-center text-on-surface-variant text-xs leading-relaxed">
                    <?= htmlspecialchars(__('settings.smtp.ses.credits_modal_empty'), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </template>

            <template x-if="!loadingPricing && !pricingError && creditPackages().length > 0">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    <template x-for="pkg in creditPackages()" :key="pkg.item_key">
                        <div class="p-4 rounded-xl bg-surface-container-high/60 border flex flex-col justify-between gap-3 transition-colors"
                             :class="pkg.item_key === bestCreditsKey() ? 'border-amber-500 ring-1 ring-amber-500/40' : 'border-outline-variant/60 hover:border-amber-500/50'">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-amber-500/15 text-amber-500 border border-amber-500/30"><?= htmlspecialchars(__('settings.ui.credit_pack'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span x-show="pkg.item_key === bestCreditsKey()" class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-emerald-500/15 text-emerald-500 border border-emerald-500/30"><?= htmlspecialchars(__('settings.smtp.ses.credits_modal_best_value'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <h4 class="text-lg font-bold text-on-surface" x-text="Number(packageCredits(pkg)).toLocaleString() + ' emails'"></h4>
                                <p class="text-[11px] text-on-surface-variant leading-relaxed" x-text="pkg.description"></p>
                            </div>
                            <div class="space-y-2 pt-2 border-t border-outline-variant/40">
                                <div class="flex items-baseline justify-between font-mono">
                                    <span class="text-base font-bold text-on-surface" x-text="'$' + pkg.price_usd"></span>
                                    <span class="text-[11px] text-on-surface-variant" x-text="'~ Rp ' + Number(pkg.price_idr).toLocaleString()"></span>
                                </div>
                                <p class="text-[10px] text-on-surface-variant font-mono"
                                   x-text="<?= htmlspecialchars(json_encode(__('settings.smtp.ses.credits_modal_per_1k'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':price', (packageCredits(pkg) ? (pkg.price_usd / (packageCredits(pkg) / 1000)) : 0).toFixed(2))"></p>
                                <button type="button" @click="startAddonCheckout('smtp', pkg.item_key)" :disabled="startingCheckout === 'smtp'"
                                        class="w-full py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-md shadow-amber-500/10 transition-colors disabled:opacity-50 text-center">
                                    <span x-text="startingCheckoutKey === pkg.item_key ? <?= htmlspecialchars(json_encode(__('settings.smtp.ses.topup_loading'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.smtp.ses.pricing_buy_btn'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    <!-- ADD DOMAIN SLOT MODAL -->
    <div x-show="slotModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="slotModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-outline-variant/40 pb-3">
                <div>
                    <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('settings.smtp.ses.slot_modal_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-xs text-on-surface-variant mt-0.5"><?= htmlspecialchars(__('settings.smtp.ses.slot_modal_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <button type="button" @click="slotModalOpen = false" class="text-on-surface-variant hover:text-on-surface text-lg font-bold shrink-0">✕</button>
            </div>

            <template x-if="loadingPricing">
                <div class="py-12 text-center text-on-surface-variant flex flex-col items-center gap-3">
                    <svg class="animate-spin h-6 w-6 text-primary" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <p class="text-xs font-mono"><?= htmlspecialchars(__('settings.smtp.ses.pricing_loading'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </template>

            <template x-if="!loadingPricing && pricingError">
                <div class="p-4 rounded-xl bg-error-container/20 border border-error text-on-surface flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div>
                        <h4 class="font-bold text-error text-xs"><?= htmlspecialchars(__('common.error_generic'), ENT_QUOTES, 'UTF-8') ?></h4>
                        <p class="text-xs text-on-surface-variant" x-text="pricingError"></p>
                    </div>
                    <button type="button" @click="loadPricing()" class="px-3 py-1.5 bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs rounded-lg border border-outline-variant font-medium transition-colors shrink-0">
                        <?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>
            </template>

            <template x-if="!loadingPricing && !pricingError && !slotPackage()">
                <div class="p-6 rounded-xl bg-surface-container-high/40 border border-outline-variant/40 text-center text-on-surface-variant text-xs leading-relaxed">
                    <?= htmlspecialchars(__('settings.smtp.ses.slot_modal_empty'), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </template>

            <template x-if="!loadingPricing && !pricingError && slotPackage()">
                <div class="p-5 rounded-xl bg-surface-container-high/60 border border-primary/30 space-y-4">
                    <div class="flex items-center justify-between text-xs font-mono">
                        <span class="text-on-surface-variant"
                              x-text="<?= htmlspecialchars(json_encode(__('settings.smtp.ses.slot_modal_quota_line'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':used', customDomainQuota.used_custom_domains || 0).replace(':max', customDomainQuota.max_custom_domains || 1)"></span>
                        <span class="text-primary font-bold"
                              x-text="<?= htmlspecialchars(json_encode(__('settings.smtp.ses.slot_modal_after_line'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>.replace(':after', (customDomainQuota.max_custom_domains || 1) + 1)"></span>
                    </div>
                    <div class="space-y-1.5 text-[11px] text-on-surface-variant">
                        <p class="font-semibold text-on-surface text-xs"><?= htmlspecialchars(__('settings.smtp.ses.slot_modal_includes_title'), ENT_QUOTES, 'UTF-8') ?></p>
                        <p>✓ <?= htmlspecialchars(__('settings.smtp.ses.slot_modal_includes_1'), ENT_QUOTES, 'UTF-8') ?></p>
                        <p>✓ <?= htmlspecialchars(__('settings.smtp.ses.slot_modal_includes_2'), ENT_QUOTES, 'UTF-8') ?></p>
                        <p>✓ <?= htmlspecialchars(__('settings.smtp.ses.slot_modal_includes_3'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="flex items-baseline justify-between font-mono pt-2 border-t border-outline-variant/40">
                        <span class="text-lg font-bold text-on-surface" x-text="'$' + slotPackage().price_usd"></span>
                        <span class="text-[11px] text-on-surface-variant" x-text="'~ Rp ' + Number(slotPackage().price_idr).toLocaleString()"></span>
                    </div>
                    <button type="button" @click="startAddonCheckout('smtp', slotPackage().item_key)" :disabled="startingCheckout === 'smtp'"
                            class="w-full py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-bold text-xs shadow-md transition-colors disabled:opacity-50">
                        <span x-text="startingCheckoutKey === slotPackage().item_key ? <?= htmlspecialchars(json_encode(__('settings.smtp.ses.topup_loading'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.smtp.ses.pricing_buy_btn'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </template>
        </div>
    </div>

    <!-- SMTP DELETE CONFIRMATION MODAL -->
    <div x-show="deleteSmtpOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="deleteSmtpOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5">
            <div class="flex items-center gap-3">
                <div class="p-3 rounded-full bg-error/10 text-error">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('settings.ui.delete_smtp_profile'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('settings.ui.remove_sending_profile'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <p class="text-sm text-on-surface leading-relaxed">
                Are you sure you want to delete profile <strong class="text-primary" x-text="targetSmtp ? targetSmtp.label : ''"></strong>? This cannot be undone.
            </p>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="deleteSmtpOpen = false"
                        class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                    <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="doDeleteSmtp()" :disabled="deletingSmtp"
                        class="px-5 py-2 rounded-lg bg-error hover:bg-error-container text-on-error text-sm font-bold shadow-md">
                    <span x-text="deletingSmtp ? 'Deleting...' : <?= htmlspecialchars(json_encode(__('common.delete'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- ADD WEBHOOK MODAL -->
    <div x-show="webhookModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="webhookModalOpen = false" class="w-full max-w-lg p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5">
            <div class="flex items-center justify-between"><h3 class="text-lg font-bold text-on-surface" x-text="editingWebhookId ? <?= htmlspecialchars(json_encode(__('settings.webhooks.title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.webhooks.add_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></h3><button type="button" @click="webhookModalOpen = false" class="text-on-surface-variant">✕</button></div>
            <form @submit.prevent="saveWebhook()" class="space-y-4">
                <div><label class="block text-xs font-semibold uppercase text-on-surface-variant mb-1"><?= htmlspecialchars(__('settings.webhooks.url'), ENT_QUOTES, 'UTF-8') ?></label><input type="url" required x-model="webhookForm.url" placeholder="https://example.com/webhooks/marblesend" class="w-full px-3.5 py-2.5 rounded-lg bg-surface-container-low border border-outline-variant text-on-surface text-sm font-mono"></div>
                <div><p class="text-xs font-semibold uppercase text-on-surface-variant mb-2"><?= htmlspecialchars(__('settings.webhooks.events'), ENT_QUOTES, 'UTF-8') ?></p><div class="grid grid-cols-1 sm:grid-cols-2 gap-2"><template x-for="event in webhookEvents" :key="event"><label class="flex items-center gap-2 text-xs text-on-surface"><input type="checkbox" :value="event" x-model="webhookForm.events" class="rounded text-primary"> <span x-text="event"></span></label></template></div></div>
                <label class="flex items-center gap-2 text-sm text-on-surface"><input type="checkbox" x-model="webhookForm.enabled" class="rounded text-primary"> <?= htmlspecialchars(__('settings.webhooks.enabled'), ENT_QUOTES, 'UTF-8') ?></label>
                <div class="flex justify-end gap-3 pt-3 border-t border-outline-variant/40"><button type="button" @click="webhookModalOpen = false" class="px-4 py-2 rounded-lg border border-outline-variant text-on-surface text-sm"><?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?></button><button type="submit" :disabled="webhookSaving" class="px-5 py-2 rounded-lg bg-primary text-on-primary text-sm font-bold"><span x-text="webhookSaving ? <?= htmlspecialchars(json_encode(__('common.loading'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('common.save'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span></button></div>
            </form>
        </div>
    </div>

    <!-- ADD/EDIT AI PROVIDER MODAL -->
    <div x-show="aiProviderModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="aiProviderModalOpen = false"
             class="w-full max-w-2xl rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col max-h-[90vh]">
            <div class="px-6 py-5 border-b border-outline-variant/60 flex items-center justify-between">
                <h3 class="text-lg font-bold text-on-surface" x-text="editingAiProviderId ? <?= htmlspecialchars(json_encode(__('settings.ai.modal.edit_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.ai.modal.add_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></h3>
                <button type="button" @click="aiProviderModalOpen = false" class="text-on-surface-variant hover:text-on-surface">✕</button>
            </div>

            <div class="px-6 py-5 space-y-5 overflow-y-auto">
                <!-- Choice Switcher: BYOK vs MarbleSend Credits -->
                <div class="space-y-1.5">
                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.ai.type.choice_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <label class="flex flex-col p-3 rounded-xl border cursor-pointer transition-all"
                               :class="(aiProviderForm.provider_type || 'custom') === 'custom' ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-outline-variant bg-surface-container-lowest hover:border-outline'">
                            <div class="flex items-center gap-2">
                                <input type="radio" value="custom" x-model="aiProviderForm.provider_type" class="text-primary focus:ring-0">
                                <span class="text-xs font-bold text-on-surface"><?= htmlspecialchars(__('settings.ai.type.byok'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="text-[11px] text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('settings.ai.type.byok_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </label>
                        <label class="flex flex-col p-3 rounded-xl border cursor-pointer transition-all"
                               :class="aiProviderForm.provider_type === 'marblesend_credits' ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-outline-variant bg-surface-container-lowest hover:border-outline'">
                            <div class="flex items-center gap-2">
                                <input type="radio" value="marblesend_credits" x-model="aiProviderForm.provider_type" @change="onAiProviderTypeChange()" class="text-primary focus:ring-0">
                                <span class="text-xs font-bold text-on-surface"><?= htmlspecialchars(__('settings.ai.type.credits'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="text-[11px] text-on-surface-variant mt-1.5 leading-relaxed"><?= htmlspecialchars(__('settings.ai.type.credits_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                        </label>
                    </div>
                </div>

                <!-- Info banner for MarbleSend Credits -->
                <div x-show="aiProviderForm.provider_type === 'marblesend_credits'" class="p-4 rounded-xl bg-primary/5 border border-primary/20 text-xs text-on-surface space-y-2">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-5 h-5 text-primary shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <p class="text-on-surface-variant text-xs leading-relaxed"><?= htmlspecialchars(__('settings.ai.credits.info_banner'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-primary/20">
                        <div class="flex items-center gap-2">
                            <span class="text-on-surface-variant text-[11px] font-mono"><?= htmlspecialchars(__('settings.ai.credits.balance_label'), ENT_QUOTES, 'UTF-8') ?>:</span>
                            <span class="font-bold font-mono text-sm text-on-surface" x-text="aiBalanceLabel()"></span>
                        </div>
                        <button type="button" @click="startAddonCheckout('ai')" :disabled="startingCheckout === 'ai'"
                                class="px-2.5 py-1 rounded bg-primary hover:bg-primary-container text-on-primary font-bold text-xs shadow-sm transition-colors disabled:opacity-50">
                            <span x-text="startingCheckout === 'ai' ? <?= htmlspecialchars(json_encode(__('settings.ai.credits.topup_loading'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.ai.credits.topup_btn'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1" :class="(aiProviderForm.provider_type || 'custom') === 'custom' ? 'md:grid-cols-2 gap-4' : 'gap-4'">
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.ai.modal.name'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input type="text" x-model="aiProviderForm.name" placeholder="<?= htmlspecialchars(__('settings.ai.modal.name_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                               class="w-full bg-surface-container-lowest border border-outline-variant/70 rounded-lg px-3.5 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none">
                    </div>
                    <div class="space-y-1.5" x-show="(aiProviderForm.provider_type || 'custom') === 'custom'">
                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.ai.modal.format'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <div class="flex bg-surface-container-lowest p-1 rounded-lg border border-outline-variant/70">
                            <label class="flex-1 cursor-pointer">
                                <input type="radio" x-model="aiProviderForm.api_format" value="openai" class="hidden peer">
                                <div class="text-center py-1.5 rounded-md peer-checked:bg-primary-container peer-checked:text-on-primary-container text-sm transition-all">OpenAI</div>
                            </label>
                            <label class="flex-1 cursor-pointer">
                                <input type="radio" x-model="aiProviderForm.api_format" value="anthropic" class="hidden peer">
                                <div class="text-center py-1.5 rounded-md peer-checked:bg-primary-container peer-checked:text-on-primary-container text-sm transition-all">Anthropic</div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Custom BYOK specific fields -->
                <div x-show="(aiProviderForm.provider_type || 'custom') === 'custom'" class="space-y-5">
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.ai.modal.base_url'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input type="text" x-model="aiProviderForm.base_url" placeholder="<?= htmlspecialchars(__('settings.ai.modal.base_url_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                               class="w-full font-mono bg-surface-container-lowest border border-outline-variant/70 rounded-lg px-3.5 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none">
                    </div>

                    <div class="space-y-1.5" x-show="!aiProviderForm.no_auth">
                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant"><?= htmlspecialchars(__('settings.ai.modal.api_key'), ENT_QUOTES, 'UTF-8') ?> <span x-show="!editingAiProviderId">*</span></label>
                        <input type="password" x-model="aiProviderForm.api_key"
                               :placeholder="editingAiProviderId ? <?= htmlspecialchars(json_encode(__('settings.ai.modal.api_key_placeholder_unchanged'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : ''"
                               class="w-full bg-surface-container-lowest border border-outline-variant/70 rounded-lg px-3.5 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none">
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" x-model="aiProviderForm.no_auth" class="rounded border-outline-variant bg-surface-container-lowest text-primary focus:ring-primary">
                            <span class="text-sm text-on-surface"><?= htmlspecialchars(__('settings.ai.modal.no_auth'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" x-model="aiProviderForm.allow_private" class="rounded border-outline-variant bg-surface-container-lowest text-primary focus:ring-primary">
                            <span class="text-sm text-on-surface"><?= htmlspecialchars(__('settings.ai.modal.allow_private'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                    </div>
                </div>

                <div class="space-y-3 pt-4 border-t border-outline-variant/60">
                    <h4 class="text-xs font-bold uppercase tracking-widest text-on-surface-variant"><?= htmlspecialchars(__('settings.ai.modal.models_title'), ENT_QUOTES, 'UTF-8') ?></h4>
                    <div class="space-y-2.5">
                        <template x-for="(m, idx) in aiProviderForm.models" :key="idx">
                            <div class="flex items-center gap-2.5">
                                <input type="text" x-model="m.id" placeholder="<?= htmlspecialchars(__('settings.ai.modal.model_id_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                       class="flex-1 bg-surface-container-lowest border border-outline-variant/70 rounded-lg px-3.5 py-2 text-sm text-on-surface focus:ring-1 focus:ring-primary focus:outline-none">
                                <input type="number" x-model.number="m.context_window" placeholder="<?= htmlspecialchars(__('settings.ai.modal.model_context_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                       class="w-40 bg-surface-container-lowest border border-outline-variant/70 rounded-lg px-3.5 py-2 text-sm text-on-surface focus:ring-1 focus:ring-primary focus:outline-none">
                                <button type="button" @click="aiProviderForm.models.splice(idx, 1)" class="text-on-surface-variant hover:text-error p-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </template>
                    </div>
                    <button type="button" @click="aiProviderForm.models.push({id: '', context_window: 128000})"
                            class="text-primary text-sm font-semibold flex items-center gap-1 hover:underline">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <?= htmlspecialchars(__('settings.ai.modal.add_model'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>

                <div x-show="aiProviderTestResult" class="p-3 rounded-lg text-xs font-medium"
                     :class="aiProviderTestResult && aiProviderTestResult.ok ? 'bg-secondary/10 text-secondary border border-secondary/20' : 'bg-error/10 text-error border border-error/20'">
                    <span x-show="aiProviderTestResult && aiProviderTestResult.ok" x-text="aiTestOkMessage()"></span>
                    <span x-show="aiProviderTestResult && !aiProviderTestResult.ok" x-text="aiProviderTestResult ? aiProviderTestResult.error : ''"></span>
                </div>
            </div>

            <div class="px-6 py-5 bg-surface-container-high/50 border-t border-outline-variant/60 flex items-center justify-between">
                <button type="button" @click="testAiProviderInModal()" :disabled="!editingAiProviderId || testingAiProviderInModal"
                        :title="!editingAiProviderId ? <?= htmlspecialchars(json_encode(__('settings.ai.modal.test_requires_save'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : ''"
                        class="px-5 py-2.5 rounded-lg border border-outline-variant text-on-surface hover:bg-surface-variant/30 text-sm font-medium disabled:opacity-40">
                    <span x-text="testingAiProviderInModal ? <?= htmlspecialchars(json_encode(__('settings.ai.modal.testing'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.ai.modal.test_provider'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
                <div class="flex items-center gap-3">
                    <button type="button" @click="aiProviderModalOpen = false" class="text-on-surface-variant px-5 py-2.5 rounded-lg font-medium hover:text-on-surface text-sm">
                        <?= htmlspecialchars(__('settings.ai.modal.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="button" @click="saveAiProvider()" :disabled="savingAiProvider"
                            class="bg-primary text-on-primary px-6 py-2.5 rounded-lg font-bold hover:shadow-lg hover:shadow-primary/20 transition-all text-sm disabled:opacity-50">
                        <span x-text="savingAiProvider ? <?= htmlspecialchars(json_encode(__('settings.ai.modal.saving'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.ai.modal.save'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- DELETE AI PROVIDER CONFIRMATION MODAL -->
    <div x-show="deleteAiProviderOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="deleteAiProviderOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-5">
            <div class="flex items-center gap-3">
                <div class="p-3 rounded-full bg-error/10 text-error">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('settings.ai.delete.title'), ENT_QUOTES, 'UTF-8') ?></h3>
                </div>
            </div>
            <p class="text-sm text-on-surface leading-relaxed" x-text="getAiDeleteConfirmText()"></p>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="deleteAiProviderOpen = false"
                        class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-sm font-medium">
                    <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="doDeleteAiProvider()" :disabled="deletingAiProvider"
                        class="px-5 py-2 rounded-lg bg-error hover:bg-error-container text-on-error text-sm font-bold shadow-md">
                    <span x-text="deletingAiProvider ? <?= htmlspecialchars(json_encode(__('settings.ai.delete.deleting'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.ai.delete.button'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<?php if (!\App\Lib\DemoMode::enabled()) {
    require __DIR__ . '/partials/support_renewal_script.php';
} ?>
<script>
function settingsManager() {
    return {
        // Opens on the tab named in the address (?tab=license), so links from other pages land on the right tab.
        activeTab: (() => {
            const tab = new URLSearchParams(window.location.search).get('tab');
            return <?= json_encode(array_keys($tabs), JSON_THROW_ON_ERROR) ?>.includes(tab) ? tab : 'smtp';
        })(),
        siteHealth: { loaded: false, loading: false, error: false, checks: [], slow: {}, slowIds: [], busy: {}, failed: {}, at: null },
        siteHealthGroupLabels: {
            security: <?= json_encode(__('sitehealth.group.security'), JSON_THROW_ON_ERROR) ?>,
            email: <?= json_encode(__('sitehealth.group.email'), JSON_THROW_ON_ERROR) ?>,
            system: <?= json_encode(__('sitehealth.group.system'), JSON_THROW_ON_ERROR) ?>,
        },
        siteHealthTexts: {
            check_failed: <?= json_encode(__('sitehealth.check_failed'), JSON_THROW_ON_ERROR) ?>,
            last_checked: <?= json_encode(__('sitehealth.last_checked'), JSON_THROW_ON_ERROR) ?>,
            run_check: <?= json_encode(__('sitehealth.run_check'), JSON_THROW_ON_ERROR) ?>,
            not_run: <?= json_encode(__('sitehealth.not_run'), JSON_THROW_ON_ERROR) ?>,
            retry: <?= json_encode(__('sitehealth.retry'), JSON_THROW_ON_ERROR) ?>,
            open: <?= json_encode(__('sitehealth.action.open'), JSON_THROW_ON_ERROR) ?>,
            ready: <?= json_encode(__('sitehealth.ready'), JSON_THROW_ON_ERROR) ?>,
            unknown_label: <?= json_encode(__('installer.status.unknown'), JSON_THROW_ON_ERROR) ?>,
        },
        siteHealthSlowMeta: {
            exposure: { group: 'security', title: <?= json_encode(__('sitehealth.exposure.title'), JSON_THROW_ON_ERROR) ?> },
            license_server: { group: 'system', title: <?= json_encode(__('installer.check.license_server.title'), JSON_THROW_ON_ERROR) ?> },
        },
        smtpLoading: true,
        profiles: [],
        smtpModalOpen: false,
        savingSmtp: false,
        editingSmtpId: null,
        smtpBalance: null,
        smtpBlock: null,
        communityQuota: <?= !\App\Lib\Edition::can('starter_credits_free') ? json_encode(['max_smtp_profiles' => (int) $communityQuota['max_smtp_profiles'], 'max_ses_profiles' => (int) $communityQuota['max_ses_profiles']], JSON_THROW_ON_ERROR) : 'null' ?>,
        quotaReached() {
            if (!this.communityQuota) return false;
            const own = this.profiles.filter((p) => p.provider_type !== 'marblesend_ses').length;
            const relay = this.profiles.filter((p) => p.provider_type === 'marblesend_ses').length;
            return own >= this.communityQuota.max_smtp_profiles || relay >= this.communityQuota.max_ses_profiles;
        },
        starterEnabled: <?= \App\Lib\Edition::can('starter_credits_free') ? 'true' : 'false' ?>,
        smtpStarterCredits: <?= \App\Lib\Edition::can('starter_credits_free') ? (int) ((new \App\Services\SmtpRelayService())->getStarterCredits()) : 'null' ?>,
        aiBalance: null,
        aiActive: <?= (new \App\Services\AiCreditsService())->getAccessToken() !== null ? 'true' : 'false' ?>,
        claimingAi: false,
        aiStarterCredits: <?= \App\Lib\Edition::can('starter_credits_free') ? (int) ((new \App\Services\AiCreditsService())->getStarterCredits()) : 'null' ?>,
        serverDefaultAiModel: <?= \App\Lib\Json::encode((new \App\Services\AiCreditsService())->getDefaultRelayModel()) ?>,
        defaultModelType: 'marblesend',
        startingCheckout: null,
        startingCheckoutKey: null,
        checkoutPolls: {},
        purchaseModalOpen: false,
        purchaseResult: null,
        pendingCheckouts: <?= \App\Lib\Json::encode(\App\Services\AddonPurchaseNotifier::pending()) ?>,
        smtpForm: {
            provider_type: 'custom',
            sender_mode: 'friendly_from',
            label: '',
            host: '',
            port: 587,
            secure: 'tls',
            username: '',
            password: '',
            from_name: '',
            from_email: '',
            rate_limit_sec: 5,
            daily_send_cap: null,
            is_default: false,
        },
        // Sender identity + AUP acceptance (SES compliance)
        senderIdentity: { legal_name: '', address: '', country: '', phone: '' },
        identityAup: { url: '', version: '', needs_reaccept: false },
        identityComplete: null,
        identityAccepted: false,
        identityUnavailable: false,
        loadingIdentity: false,
        identityError: null,
        savingIdentity: false,
        // Custom Sender Domains (SES Opsi 2 DKIM) & Dynamic Pricing
        customDomains: [],
        customDomainQuota: { max_custom_domains: 1, used_custom_domains: 0, available_slots: 1 },
        loadingDomains: false,
        domainsError: null,
        addDomainModalOpen: false,
        newDomainName: '',
        registeringDomain: false,
        dkimModalOpen: false,
        activeDkimDomain: null,
        verifyingDomain: null,
        creditsModalOpen: false,
        slotModalOpen: false,
        pricingError: null,
        loadingPricing: false,
        pricingPackages: { addon_ses: [], addon_ai: [], licenses: [] },
        testModalOpen: false,
        testTargetProfile: null,
        testTo: '',
        testing: false,
        testResult: null,
        deleteSmtpOpen: false,
        deletingSmtp: false,
        targetSmtp: null,

        // System Health
        system: {
            worker_active: false,
            last_run: null,
            last_error: null,
            cron_command: '',
            cron_url: '',
            language: 'en',
            timezone: 'UTC',
        },
        copied: false,
        copiedUrl: false,
        utmForm: {
            enabled: true,
            source: 'newsletter',
            medium: 'email',
        },
        savingUtm: false,

        // Language & Account
        selectedLanguage: 'en',

        // Application Timezone (display_timezone)
        selectedTimezone: 'UTC',
        savingTimezone: false,
        timezoneAutoDetectNotice: '',
        availableTimezones: [
            'UTC', 'Asia/Jakarta', 'Asia/Bangkok', 'Asia/Singapore', 'Asia/Tokyo',
            'Europe/London', 'Europe/Paris', 'Europe/Berlin',
            'America/New_York', 'America/Chicago', 'America/Denver', 'America/Los_Angeles',
            'Australia/Sydney', 'Pacific/Auckland',
        ],
        passForm: {
            current_password: '',
            new_password: '',
            confirm_password: '',
        },
        savingPass: false,
        totp: { enabled: false, remaining: 0, setup: null, code: '', disableCode: '', password: '', codes: [], busy: false },
        passkeys: { list: [], busy: false, newLabel: '', loading: true, error: '' },
        turnstile: { enabled: false, site_key: '', secret_key: '', has_secret: false, saving: false },

        // Theme
        currentTheme: (typeof MarbleSend !== 'undefined' && MarbleSend.getTheme) ? MarbleSend.getTheme() : (localStorage.getItem('marblesend_theme') || 'system'),
        savingTheme: false,

        // License
        license: { status: 'unlicensed', license_type: null, domain: null, activated_at: null, last_verified_at: null, grace_until: null, dev_bypass: false, demo: false },
        licenseLoading: true,
        licenseLoadError: null,
        licensePurchaseCode: '',
        licenseKeyError: '',
        connectingCommunity: false,
        activatingLicense: false,
        checkingUpdate: false,
        rechecking: false,
        updateCheckResult: null,
        refund: { loaded: false, loading: false, data: null, reason: '', confirm: false, submitting: false, error: null },
        refundSubmitLabel: <?= json_encode(__('settings.license.refund.submit'), JSON_THROW_ON_ERROR) ?>,
        refundSubmittingLabel: <?= json_encode(__('settings.license.refund.submitting'), JSON_THROW_ON_ERROR) ?>,
        refundText: {
            submitted: <?= json_encode(__('settings.license.refund.submitted'), JSON_THROW_ON_ERROR) ?>,
            intro: <?= json_encode(__('settings.license.refund.intro'), JSON_THROW_ON_ERROR) ?>,
            pending: <?= json_encode(__('settings.license.refund.status_pending'), JSON_THROW_ON_ERROR) ?>,
            approved: <?= json_encode(__('settings.license.refund.status_approved'), JSON_THROW_ON_ERROR) ?>,
            rejected: <?= json_encode(__('settings.license.refund.status_rejected'), JSON_THROW_ON_ERROR) ?>,
            generic: <?= json_encode(__('settings.license.refund.error_generic'), JSON_THROW_ON_ERROR) ?>,
            already: <?= json_encode(__('settings.license.refund.error_already_requested'), JSON_THROW_ON_ERROR) ?>,
            expired: <?= json_encode(__('settings.license.refund.error_window_expired'), JSON_THROW_ON_ERROR) ?>,
            downloadAfter: <?= json_encode(__('settings.license.update_download_after_refund'), JSON_THROW_ON_ERROR) ?>,
        },
        licenseBadgeLabels: {
            dev: <?= json_encode(__('settings.license.badge.dev'), JSON_THROW_ON_ERROR) ?>,
            active: <?= json_encode(__('settings.license.badge.active'), JSON_THROW_ON_ERROR) ?>,
            grace: <?= json_encode(__('settings.license.badge.grace'), JSON_THROW_ON_ERROR) ?>,
            expired: <?= json_encode(__('settings.license.badge.expired'), JSON_THROW_ON_ERROR) ?>,
            revoked: <?= json_encode(__('settings.license.badge.revoked'), JSON_THROW_ON_ERROR) ?>,
            unlicensed: <?= json_encode(__('settings.license.badge.unlicensed'), JSON_THROW_ON_ERROR) ?>,
        },
        licenseUpdateAvailableTemplate: <?= json_encode(__('settings.license.update_available'), JSON_THROW_ON_ERROR) ?>,
        licenseMajorNotCoveredTemplate: <?= json_encode(__('update.blocked.major_not_covered'), JSON_THROW_ON_ERROR) ?>,
        licenseUpdateNoneTemplate: <?= json_encode(__('settings.license.update_none'), JSON_THROW_ON_ERROR) ?>,

        async loadSmtpProfiles() {
            this.smtpLoading = true;
            try {
                const res = await MarbleSend.apiFetch('/api/smtp-profiles');
                this.profiles = (res && res.data !== undefined ? res.data : res) || [];
            } catch (e) {
                MarbleSend.toast(<?= json_encode(__('campaigns.errors.load_smtp_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.smtpLoading = false;
            }
        },
        async loadSystemSettings() {
            try {
                const res = await MarbleSend.apiFetch('/api/settings/system');
                const data = res && res.data !== undefined ? res.data : res;
                this.system = data;
                this.selectedLanguage = data.language || 'en';
                this.selectedTimezone = data.timezone || 'UTC';
                if (data.theme && !localStorage.getItem('marblesend_theme')) {
                    this.currentTheme = data.theme;
                    MarbleSend.setTheme(data.theme);
                }
                if (data.default_utm) {
                    this.utmForm.enabled = data.default_utm.enabled !== false;
                    this.utmForm.source = data.default_utm.source || 'newsletter';
                    this.utmForm.medium = data.default_utm.medium || 'email';
                }
            } catch (e) {}
        },
        async changeTheme(newTheme) {
            this.currentTheme = newTheme;
            this.savingTheme = true;
            try {
                await MarbleSend.setTheme(newTheme);
                MarbleSend.toast(<?= json_encode(__('settings.system.theme_updated'), JSON_THROW_ON_ERROR) ?>);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_update_theme'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.savingTheme = false;
            }
        },
        hasSesProfile() {
            return Array.isArray(this.profiles) && this.profiles.some(p => p.provider_type === 'marblesend_ses');
        },
        isDefaultSesProfile() {
            if (!Array.isArray(this.profiles) || this.profiles.length === 0) {
                return false;
            }
            const def = this.profiles.find(p => Boolean(p.is_default));
            return Boolean(def && def.provider_type === 'marblesend_ses');
        },
        async setDefaultSmtp(p) {
            try {
                await MarbleSend.apiFetch('/api/smtp-profiles/' + p.id, {
                    method: 'PUT',
                    body: JSON.stringify({
                        label: p.label,
                        provider_type: p.provider_type || 'custom',
                        sender_mode: p.sender_mode || 'friendly_from',
                        host: p.host,
                        port: p.port,
                        secure: p.secure || 'tls',
                        username: p.username,
                        from_name: p.from_name,
                        from_email: p.from_email,
                        rate_limit_sec: p.rate_limit_sec,
                        daily_send_cap: p.daily_send_cap,
                        is_default: true,
                    }),
                });
                MarbleSend.toast(<?= json_encode(__('settings.msg.default_smtp_profile_updated'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                await this.loadSmtpProfiles();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_update_default_smtp_profile'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            }
        },
        openCreateSesSmtp() {
            this.openCreateSmtp();
            this.smtpForm.provider_type = 'marblesend_ses';
            this.smtpForm.label = 'MarbleSend SES';
            this.fetchAddonBalance('smtp');
        },
        openCreateSmtp() {
            this.editingSmtpId = null;
            this.smtpForm = {
                provider_type: 'custom',
                sender_mode: 'friendly_from',
                label: '',
                host: '',
                port: 587,
                secure: 'tls',
                username: '',
                password: '',
                from_name: '',
                from_email: '',
                rate_limit_sec: 5,
                daily_send_cap: null,
                is_default: false,
            };
            this.smtpModalOpen = true;
        },
        openEditSmtp(p) {
            this.editingSmtpId = p.id;
            this.smtpForm = Object.assign({}, p, {
                provider_type: p.provider_type || 'custom',
                sender_mode: p.sender_mode || 'friendly_from',
                password: '',
            });
            if (this.smtpForm.provider_type === 'marblesend_ses') {
                this.fetchAddonBalance('smtp');
            }
            this.smtpModalOpen = true;
        },
        onSmtpProviderTypeChange() {
            if (this.smtpForm.provider_type === 'marblesend_ses') {
                if (!this.smtpForm.label || this.smtpForm.label.trim() === '') {
                    this.smtpForm.label = 'MarbleSend SES';
                }
                this.fetchAddonBalance('smtp');
            }
        },
        async saveSmtp() {
            this.savingSmtp = true;
            const isNewSesProfile = !this.editingSmtpId && this.smtpForm.provider_type === 'marblesend_ses';
            try {
                if (this.editingSmtpId) {
                    await MarbleSend.apiFetch('/api/smtp-profiles/' + this.editingSmtpId, {
                        method: 'PUT',
                        body: JSON.stringify(this.smtpForm),
                    });
                    MarbleSend.toast(<?= json_encode(__('settings.msg.smtp_profile_updated'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                } else {
                    await MarbleSend.apiFetch('/api/smtp-profiles', {
                        method: 'POST',
                        body: JSON.stringify(this.smtpForm),
                    });
                    MarbleSend.toast(<?= json_encode(__('settings.msg.smtp_profile_created'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                }
                this.smtpModalOpen = false;
                await this.loadSmtpProfiles();
                if (isNewSesProfile) {
                    await this.claimStarterCreditsIfNeeded();
                }
            } catch (err) {
                if (err.code === 'QUOTA_EXCEEDED') {
                    MarbleSend.toast((err.message || '') + ' ' + <?= json_encode(__('edition.quota_upgrade'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                    return;
                }
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_save_smtp_profile'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.savingSmtp = false;
            }
        },
        async claimStarterCreditsIfNeeded() {
            // Free starter credits are a Pro entitlement: without it nothing is claimed (the server would answer 403).
            if (!this.starterEnabled) return;
            try {
                const res = await MarbleSend.apiFetch('/api/addons/smtp/claim-starter', { method: 'POST', body: '{}' });
                if (res && res.ok) {
                    this.smtpBalance = res.balance;
                    MarbleSend.toast('<?= addslashes(__('settings.smtp.ses.starter_activated')) ?>'.replace(':credits', res.balance));
                }
            } catch (err) {
                // Already claimed (re-creating the profile after deleting it, etc.) is not
                // worth alarming the user about — just refresh the real balance and move on.
                // Any OTHER failure (license invalid, server unreachable) surfaces honestly:
                // silently pretending success here would repeat the exact "fake activation"
                // bug fixed earlier — the profile row exists, but the add-on genuinely is not.
                if (err.code === 'ADDON_ALREADY_ACTIVE') {
                    await this.fetchAddonBalance('smtp');
                    return;
                }
                MarbleSend.toast('<?= addslashes(__('settings.smtp.ses.starter_claim_failed')) ?>'.replace(':error', err.message || 'unknown error'), 'error');
            }
        },
        openTestModal(p) {
            this.testTargetProfile = p;
            this.testTo = '';
            this.testResult = null;
            this.testModalOpen = true;
        },
        async runSmtpTest() {
            if (!this.testTo) return;
            this.testing = true;
            this.testResult = null;
            try {
                const res = await MarbleSend.apiFetch('/api/smtp-profiles/' + this.testTargetProfile.id + '/test', {
                    method: 'POST',
                    body: JSON.stringify({ to: this.testTo }),
                });
                this.testResult = res && res.data !== undefined ? res.data : res;
            } catch (err) {
                this.testResult = { success: false, smtp_error: err.message };
            } finally {
                this.testing = false;
            }
        },
        confirmDeleteSmtp(p) {
            this.targetSmtp = p;
            this.deleteSmtpOpen = true;
        },
        async doDeleteSmtp() {
            if (!this.targetSmtp) return;
            this.deletingSmtp = true;
            try {
                await MarbleSend.apiFetch('/api/smtp-profiles/' + this.targetSmtp.id, {
                    method: 'DELETE',
                });
                MarbleSend.toast(<?= json_encode(__('settings.msg.smtp_profile_deleted'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                this.deleteSmtpOpen = false;
                this.targetSmtp = null;
                await this.loadSmtpProfiles();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_delete_profile'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.deletingSmtp = false;
            }
        },
        copyCron() {
            navigator.clipboard.writeText(this.system.cron_command);
            this.copied = true;
            setTimeout(() => this.copied = false, 3000);
        },
        copyCronUrl() {
            navigator.clipboard.writeText(this.system.cron_url);
            this.copiedUrl = true;
            setTimeout(() => this.copiedUrl = false, 3000);
        },
        async saveDefaultUtm() {
            this.savingUtm = true;
            try {
                await MarbleSend.apiFetch('/api/settings/default-utm', {
                    method: 'POST',
                    body: JSON.stringify(this.utmForm),
                });
                MarbleSend.toast(<?= json_encode(__('settings.msg.default_utm_settings_saved'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_save_default_utm'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.savingUtm = false;
            }
        },
        async saveLanguage() {
            try {
                await MarbleSend.apiFetch('/api/settings/language', {
                    method: 'POST',
                    body: JSON.stringify({ language: this.selectedLanguage }),
                });
                MarbleSend.toast(<?= json_encode(__('settings.msg.language_updated_reloading'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                setTimeout(() => window.location.reload(), 800);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_update_language'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            }
        },
        autoDetectTimezone() {
            let detected = '';
            try {
                detected = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
            } catch (e) {
                detected = '';
            }
            if (!detected) {
                this.timezoneAutoDetectNotice = <?= json_encode(__('settings.system.timezone_detect_failed'), JSON_THROW_ON_ERROR) ?>;
                return;
            }
            if (!this.availableTimezones.includes(detected)) {
                this.availableTimezones.push(detected);
            }
            this.selectedTimezone = detected;
            this.timezoneAutoDetectNotice = <?= json_encode(__('settings.system.timezone_detected_notice'), JSON_THROW_ON_ERROR) ?>.replace(':tz', detected);
        },
        async saveTimezone() {
            this.savingTimezone = true;
            try {
                await MarbleSend.apiFetch('/api/settings/timezone', {
                    method: 'POST',
                    body: JSON.stringify({ timezone: this.selectedTimezone }),
                });
                this.timezoneAutoDetectNotice = '';
                MarbleSend.toast(<?= json_encode(__('settings.system.timezone_updated'), JSON_THROW_ON_ERROR) ?>);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_update_timezone'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.savingTimezone = false;
            }
        },
        async changePassword() {
            if (this.passForm.new_password !== this.passForm.confirm_password) {
                MarbleSend.toast(<?= json_encode(__('settings.msg.new_passwords_do_not_match'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            this.savingPass = true;
            try {
                await MarbleSend.apiFetch('/api/settings/change-password', {
                    method: 'POST',
                    body: JSON.stringify({
                        current_password: this.passForm.current_password,
                        new_password: this.passForm.new_password,
                    }),
                });
                MarbleSend.toast(<?= json_encode(__('settings.msg.password_updated_successfully'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                this.passForm = { current_password: '', new_password: '', confirm_password: '' };
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_change_password'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.savingPass = false;
            }
        },
        async loadTotp() {
            try {
                const res = await MarbleSend.apiFetch('/api/settings/2fa');
                this.totp.enabled = !!res.enabled;
                this.totp.remaining = res.recovery_remaining || 0;
            } catch (e) {}
        },
        async startTotp() {
            this.totp.busy = true;
            try {
                this.totp.setup = await MarbleSend.apiFetch('/api/settings/2fa/setup', { method: 'POST', body: '{}' });
                this.totp.code = '';
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('campaigns.status.failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.totp.busy = false;
            }
        },
        async confirmTotp() {
            this.totp.busy = true;
            try {
                const res = await MarbleSend.apiFetch('/api/settings/2fa/enable', { method: 'POST', body: JSON.stringify({ code: this.totp.code }) });
                this.totp.codes = res.recovery_codes || [];
                this.totp.enabled = true;
                this.totp.setup = null;
                this.totp.code = '';
                await this.loadTotp();
                MarbleSend.toast(<?= json_encode(__('settings.totp.enabled_ok'), JSON_THROW_ON_ERROR) ?>);
                // Enabling ends other sessions and re-keys this one: pick up the fresh CSRF token.
                const fresh = await fetch(window.location.href, { credentials: 'same-origin' }).then(r => r.text());
                const m = fresh.match(/name="csrf-token" content="([^"]+)"/);
                if (m) { MarbleSend.csrfToken = m[1]; }
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('campaigns.status.failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.totp.busy = false;
            }
        },
        async regenTotp() {
            this.totp.busy = true;
            try {
                const res = await MarbleSend.apiFetch('/api/settings/2fa/recovery', { method: 'POST', body: JSON.stringify({ code: this.totp.code }) });
                this.totp.codes = res.recovery_codes || [];
                this.totp.code = '';
                await this.loadTotp();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('campaigns.status.failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.totp.busy = false;
            }
        },
        async disableTotp() {
            this.totp.busy = true;
            try {
                await MarbleSend.apiFetch('/api/settings/2fa/disable', { method: 'POST', body: JSON.stringify({ password: this.totp.password, code: this.totp.disableCode }) });
                this.totp.enabled = false;
                this.totp.password = '';
                this.totp.disableCode = '';
                this.totp.code = '';
                this.totp.codes = [];
                MarbleSend.toast(<?= json_encode(__('settings.totp.disabled_ok'), JSON_THROW_ON_ERROR) ?>);
                const fresh = await fetch(window.location.href, { credentials: 'same-origin' }).then(r => r.text());
                const m = fresh.match(/name="csrf-token" content="([^"]+)"/);
                if (m) { MarbleSend.csrfToken = m[1]; }
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('campaigns.status.failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.totp.busy = false;
            }
        },
        async loadTurnstile() {
            try {
                const res = await MarbleSend.apiFetch('/api/settings/turnstile');
                this.turnstile.enabled = !!res.enabled;
                this.turnstile.site_key = res.site_key || '';
                this.turnstile.has_secret = !!res.has_secret;
            } catch (e) {}
        },
        async saveTurnstile() {
            this.turnstile.saving = true;
            try {
                const res = await MarbleSend.apiFetch('/api/settings/turnstile', {
                    method: 'POST',
                    body: JSON.stringify({ site_key: this.turnstile.site_key, secret_key: this.turnstile.secret_key }),
                });
                this.turnstile.enabled = !!res.enabled;
                this.turnstile.has_secret = !!res.has_secret;
                this.turnstile.secret_key = '';
                MarbleSend.toast(<?= json_encode(__('settings.turnstile.saved'), JSON_THROW_ON_ERROR) ?>);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('campaigns.status.failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.turnstile.saving = false;
            }
        },
        async loadPasskeys() {
            this.passkeys.loading = true;
            this.passkeys.error = '';
            try {
                const res = await MarbleSend.apiFetch('/api/security/passkeys');
                this.passkeys.list = Array.isArray(res.passkeys) ? res.passkeys : [];
            } catch (e) {
                this.passkeys.error = (e && e.message) || <?= json_encode(__('common.error_generic'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.passkeys.loading = false;
            }
        },
        async registerPasskey() {
            if (!window.PublicKeyCredential) {
                MarbleSend.toast(<?= json_encode(__('auth.passkey_unsupported'), JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            this.passkeys.busy = true;
            try {
                const options = await MarbleSend.apiFetch('/api/security/passkeys/register-options', { method: 'POST', body: '{}' });
                const credOptions = Object.assign({}, options);
                credOptions.challenge = MarbleSend.base64UrlToBuffer(options.challenge);
                credOptions.user = Object.assign({}, options.user);
                credOptions.user.id = MarbleSend.base64UrlToBuffer(options.user.id);
                if (Array.isArray(credOptions.excludeCredentials)) {
                    credOptions.excludeCredentials = credOptions.excludeCredentials.map(c => ({
                        type: c.type,
                        id: MarbleSend.base64UrlToBuffer(c.id),
                    }));
                }
                const cred = await navigator.credentials.create({ publicKey: credOptions });
                if (!cred) throw new Error(<?= json_encode(__('settings.passkeys.creation_cancelled'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);

                const payload = {
                    id: cred.id,
                    rawId: MarbleSend.bufferToBase64Url(cred.rawId),
                    name: this.passkeys.newLabel.trim() || <?= json_encode(__('settings.passkeys.default_label'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>,
                    response: {
                        clientDataJSON: MarbleSend.bufferToBase64Url(cred.response.clientDataJSON),
                        attestationObject: MarbleSend.bufferToBase64Url(cred.response.attestationObject),
                    },
                };
                await MarbleSend.apiFetch('/api/security/passkeys/register-verify', {
                    method: 'POST',
                    body: JSON.stringify(payload),
                });
                this.passkeys.newLabel = '';
                await this.loadPasskeys();
                MarbleSend.toast(<?= json_encode(__('settings.passkeys.registered_toast'), JSON_THROW_ON_ERROR) ?>);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.passkeys.registration_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.passkeys.busy = false;
            }
        },
        async deletePasskey(id) {
            const confirmed = await MarbleSend.confirm({
                title: <?= json_encode(__('settings.passkeys.delete_btn'), JSON_THROW_ON_ERROR) ?>,
                message: <?= json_encode(__('settings.passkeys.delete_confirm'), JSON_THROW_ON_ERROR) ?>,
                confirmText: <?= json_encode(__('common.delete') ?: 'Delete', JSON_THROW_ON_ERROR) ?>,
                cancelText: <?= json_encode(__('common.cancel') ?: 'Cancel', JSON_THROW_ON_ERROR) ?>,
                variant: 'danger',
            });
            if (!confirmed) return;
            this.passkeys.busy = true;
            try {
                await MarbleSend.apiFetch('/api/security/passkeys/' + id, { method: 'DELETE' });
                await this.loadPasskeys();
                MarbleSend.toast(<?= json_encode(__('settings.passkeys.deleted_toast'), JSON_THROW_ON_ERROR) ?>);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.passkeys.action_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.passkeys.busy = false;
            }
        },
        // API Keys
        apiKeys: [],
        apiKeysLoading: false,
        apiKeyModalOpen: false,
        keyCreatedModalOpen: false,
        revokeModalOpen: false,
        creatingKey: false,
        revokingKey: false,
        targetKey: null,
        createdKeyData: null,
        keyCopied: false,
        keyForm: {
            name: '',
            scopes: ['contacts:write', 'campaigns:send', 'schedules:manage'],
        },

        // Outbound Webhooks
        webhooks: [],
        webhooksLoading: false,
        webhooksError: null,
        webhookModalOpen: false,
        editingWebhookId: null,
        webhookSaving: false,
        createdWebhookSecret: null,
        selectedWebhookDeliveries: null,
        webhookEvents: ['contact.subscribed', 'contact.confirmed', 'contact.unsubscribed', 'contact.suppressed', 'contacts.imported', 'campaign.completed'],
        webhookForm: { url: '', events: ['contact.subscribed', 'contact.confirmed', 'contact.unsubscribed', 'contact.suppressed', 'campaign.completed'], enabled: true },

        // AI Providers
        aiProviders: [],
        aiProvidersLoading: false,
        defaultAiProviderId: null,
        defaultAiModelId: null,
        savingDefaultAiModel: false,
        aiProviderModalOpen: false,
        editingAiProviderId: null,
        savingAiProvider: false,
        aiProviderTestResult: null,
        testingAiProviderInModal: false,
        testingAiProviderId: null,
        deleteAiProviderOpen: false,
        deletingAiProvider: false,
        targetAiProvider: null,
        aiProviderForm: {
            provider_type: 'custom',
            name: '',
            base_url: '',
            api_key: '',
            api_format: 'openai',
            no_auth: false,
            allow_private: false,
            models: [{ id: '', context_window: 128000 }],
        },
        aiProviderPresets: [
            { key: 'openai', name: 'OpenAI', api_format: 'openai', base_url: 'https://api.openai.com/v1', models: [
                { id: 'gpt-5.6', context_window: 1050000 },
                { id: 'gpt-5.6-luna', context_window: 1050000 },
            ] },
            { key: 'anthropic', name: 'Anthropic', api_format: 'anthropic', base_url: 'https://api.anthropic.com', models: [
                { id: 'claude-sonnet-5', context_window: 1000000 },
                { id: 'claude-haiku-4-5-20251001', context_window: 200000 },
            ] },
            { key: 'gemini', name: 'Google Gemini', api_format: 'openai', base_url: 'https://generativelanguage.googleapis.com/v1beta/openai', models: [
                { id: 'gemini-3.7-flash', context_window: 1000000 },
                { id: 'gemini-3.5-flash', context_window: 1000000 },
            ] },
            { key: 'deepseek', name: 'DeepSeek', api_format: 'openai', base_url: 'https://api.deepseek.com/v1', models: [
                { id: 'deepseek-v4-flash', context_window: 1000000 },
                { id: 'deepseek-v4-pro', context_window: 1000000 },
            ] },
            { key: 'openrouter', name: 'OpenRouter', api_format: 'openai', base_url: 'https://openrouter.ai/api/v1', models: [
                { id: 'anthropic/claude-sonnet-5', context_window: 1000000 },
                { id: 'openai/gpt-5.6-luna', context_window: 1050000 },
            ] },
            { key: 'kimi', name: 'Kimi (Moonshot AI)', api_format: 'openai', base_url: 'https://api.moonshot.ai/v1', models: [
                { id: 'kimi-k3', context_window: 1000000 },
                { id: 'moonshot-v1-128k', context_window: 128000 },
            ] },
            { key: 'glm', name: 'GLM (Zhipu AI)', api_format: 'openai', base_url: 'https://open.bigmodel.cn/api/paas/v4', models: [
                { id: 'glm-5.3', context_window: 128000 },
                { id: 'glm-4.5-flash', context_window: 96000 },
            ] },
        ],

        async loadSiteHealth() {
            if (<?= \App\Lib\DemoMode::enabled() ? 'true' : 'false' ?>) return; // the card is not shown in demo mode and its route is closed
            if (this.siteHealth.loading) return;
            this.siteHealth.loading = true;
            this.siteHealth.error = false;
            try {
                const res = await MarbleSend.apiFetch('/api/settings/site-health');
                this.siteHealth.checks = Array.isArray(res.checks) ? res.checks : [];
                this.siteHealth.slow = res.slow && !Array.isArray(res.slow) ? res.slow : {};
                this.siteHealth.slowIds = Array.isArray(res.slow_ids) ? res.slow_ids : [];
                this.siteHealth.at = res.at || null;
                this.siteHealth.loaded = true;
            } catch (e) {
                this.siteHealth.error = true;
            } finally {
                this.siteHealth.loading = false;
            }
        },
        async runSlowCheck(id) {
            if (this.siteHealth.busy[id]) return;
            this.siteHealth.busy = { ...this.siteHealth.busy, [id]: true };
            this.siteHealth.failed = { ...this.siteHealth.failed, [id]: false };
            try {
                const res = await MarbleSend.apiFetch('/api/settings/site-health/' + encodeURIComponent(id), { method: 'POST', body: JSON.stringify({}) });
                this.siteHealth.slow = { ...this.siteHealth.slow, [id]: { check: res.check, at: res.at } };
            } catch (e) {
                this.siteHealth.failed = { ...this.siteHealth.failed, [id]: true };
            } finally {
                this.siteHealth.busy = { ...this.siteHealth.busy, [id]: false };
            }
        },
        async runAllSiteHealth() {
            await this.loadSiteHealth();
            if (!this.siteHealth.loaded) return;
            // One request at a time: some hosts rate-limit bursts, and the checks reach out over the network.
            for (const id of this.siteHealth.slowIds) {
                await this.runSlowCheck(id);
            }
        },
        siteHealthRows(group) {
            const rows = this.siteHealth.checks.filter((c) => c.group === group).map((c) => ({ ...c, kind: 'local', busy: false, error: false, at: null }));
            for (const id of this.siteHealth.slowIds) {
                const meta = this.siteHealthSlowMeta[id];
                if (!meta || meta.group !== group) continue;
                const stored = this.siteHealth.slow[id];
                const base = stored && stored.check
                    ? { ...stored.check, at: stored.at }
                    : { id, group, status: 'unknown', status_label: this.siteHealthTexts.unknown_label, title: meta.title, text: this.siteHealthTexts.not_run, action: null, at: null };
                rows.push({ ...base, kind: 'slow', busy: !!this.siteHealth.busy[id], error: !!this.siteHealth.failed[id] });
            }
            return rows;
        },
        siteHealthAllRows() {
            return ['security', 'email', 'system'].flatMap((g) => this.siteHealthRows(g));
        },
        siteHealthReadyText() {
            const rows = this.siteHealthAllRows();
            return this.siteHealthTexts.ready.replace(':ready', rows.filter((r) => r.status === 'ok').length).replace(':total', rows.length);
        },
        siteHealthPercent() {
            const rows = this.siteHealthAllRows();
            return rows.length === 0 ? 0 : Math.round(rows.filter((r) => r.status === 'ok').length * 100 / rows.length);
        },
        siteHealthLastChecked() {
            return this.siteHealthTexts.last_checked.replace(':time', this.formatDate(this.siteHealth.at));
        },
        siteHealthStatusClass(status) {
            // "Could not check" is deliberately neutral grey, never green.
            return ({
                ok: 'bg-secondary/15 text-secondary border-secondary/30',
                warn: 'bg-tertiary/15 text-tertiary border-tertiary/30',
                fail: 'bg-error/15 text-error border-error/30',
            })[status] || 'bg-surface-container-high text-on-surface-variant border-outline-variant';
        },
        siteHealthGo(action) {
            const tab = ({ account: 'account', smtp: 'smtp', deliverability: 'deliverability' })[action];
            if (tab) this.activeTab = tab;
        },
        async init() {
            // A paid extension refreshes the update check: show its result without a reload.
            window.addEventListener('ms:renewal-complete', (e) => { this.updateCheckResult = e.detail; });
            await Promise.all([
                this.loadSmtpProfiles(),
                this.loadCustomDomains(),
                this.loadIdentity(),
                this.loadSystemSettings(),
                this.loadApiKeys(),
                <?php if (\App\Lib\Edition::can('outbound_webhooks')): ?>
                this.loadWebhooks(),
                <?php endif; ?>
                this.loadAiProviders(),
                this.loadLicenseStatus(),
                this.loadRefundStatus(),
                this.fetchAddonBalance('smtp'),
                this.fetchAddonBalance('ai'),
            ]);
            // Site Health loads only when its tab is opened (Settings already makes many requests on load).
            this.$watch('activeTab', (tab) => { if (tab === 'system' && !this.siteHealth.loaded) this.loadSiteHealth(); });
            if (this.activeTab === 'system') this.loadSiteHealth();
            // Resume checkouts whose tab was reloaded/closed before the payment was credited.
            this.pendingCheckouts.forEach((c) => this.pollAddonCheckout(c.type, c.ref));
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') this.recheckAddonCheckouts();
            });
        },
        deliverabilityResults: {},
        deliverabilityLoading: {},
        deliverabilityProgress: {},
        deliverabilitySelectors: {},
        deliverabilityGuideOpen: false,
        deliverabilityCheckingStepTemplate: <?= json_encode(__('settings.deliverability.checking_step'), JSON_THROW_ON_ERROR) ?>,
        deliverabilityUsedByTemplate: <?= json_encode(__('settings.deliverability.used_by'), JSON_THROW_ON_ERROR) ?>,
        deliverabilityMetaTemplates: {
            selector: <?= json_encode(__('settings.deliverability.meta.selector'), JSON_THROW_ON_ERROR) ?>,
            enforcement: <?= json_encode(__('settings.deliverability.meta.enforcement'), JSON_THROW_ON_ERROR) ?>,
            reportsConfigured: <?= json_encode(__('settings.deliverability.meta.reports_configured'), JSON_THROW_ON_ERROR) ?>,
            reportsMissing: <?= json_encode(__('settings.deliverability.meta.reports_missing'), JSON_THROW_ON_ERROR) ?>,
            elapsed: <?= json_encode(__('settings.deliverability.meta.elapsed'), JSON_THROW_ON_ERROR) ?>,
        },
        deliverabilityGuideLabels: {
            show: <?= json_encode(__('settings.deliverability.guide.toggle_show'), JSON_THROW_ON_ERROR) ?>,
            hide: <?= json_encode(__('settings.deliverability.guide.toggle_hide'), JSON_THROW_ON_ERROR) ?>,
        },
        deliverabilitySeverityLabels: {
            critical: <?= json_encode(__('settings.deliverability.severity.critical'), JSON_THROW_ON_ERROR) ?>,
            warning: <?= json_encode(__('settings.deliverability.severity.warning'), JSON_THROW_ON_ERROR) ?>,
            info: <?= json_encode(__('settings.deliverability.severity.info'), JSON_THROW_ON_ERROR) ?>,
            good: <?= json_encode(__('settings.deliverability.severity.good'), JSON_THROW_ON_ERROR) ?>,
        },
        deliverabilitySeverityLabel(severity) {
            return this.deliverabilitySeverityLabels[severity] || severity;
        },
        deliverabilityPointsTemplate: <?= json_encode(__('settings.deliverability.path_to_100.points'), JSON_THROW_ON_ERROR) ?>,
        deliverabilityPartialScoreTemplate: <?= json_encode(__('settings.deliverability.partial_score.banner'), JSON_THROW_ON_ERROR) ?>,
        deliverabilityDnsLabels: {
            type: <?= json_encode(__('settings.deliverability.dns_box.type'), JSON_THROW_ON_ERROR) ?>,
            host: <?= json_encode(__('settings.deliverability.dns_box.host'), JSON_THROW_ON_ERROR) ?>,
            value: <?= json_encode(__('settings.deliverability.dns_box.value'), JSON_THROW_ON_ERROR) ?>,
        },
        // Compared against each finding's `message` to detect the friendly-
        // from caveat without a dedicated flag in the JSON shape — the
        // finding text itself IS the identity here, same string the
        // service emits via friendlyFromCaveatFinding().
        deliverabilityFriendlyFromCaveatText: <?= json_encode(__('settings.deliverability.finding.sender_mode.friendly_from_caveat'), JSON_THROW_ON_ERROR) ?>,
        // Single source of truth for the score weights — shared by
        // deliverabilityScore() (the Score badge) and
        // deliverabilityPointValue() (each Path-to-100% item's point
        // value), so the two can never silently drift apart. Kept in sync
        // manually with DeliverabilityService's score-affecting checks
        // list (spf/dkim/dmarc only; BIMI is a bonus, never part of this).
        deliverabilityScoreWeights: { spf: 34, dkim: 33, dmarc: 33 },
        // The score delta if `key`'s check alone flipped from its current
        // status to 'pass', everything else held fixed — algebraically
        // exact (not an approximation) because deliverabilityScore()'s
        // formula changes only one weighted term per check. Used instead
        // of a hardcoded point value so "Path to 100%" stays correct even
        // when one of the three checks is 'unknown' (excluded from the
        // denominator) rather than silently wrong by a few points.
        deliverabilityPointValue(domain, key) {
            const data = this.deliverabilityResults[domain];
            if (!data) return 0;

            let total = 0;
            for (const k of ['spf', 'dkim', 'dmarc']) {
                const status = data[k] && data[k].status;
                if (!status || status === 'unknown') continue;
                total += this.deliverabilityScoreWeights[k];
            }
            if (total === 0) return 0;

            return Math.round((this.deliverabilityScoreWeights[key] / total) * 100);
        },
        deliverabilityPointsLabel(points) {
            return this.deliverabilityPointsTemplate.replace(':points', String(points));
        },
        // Ordered SPF → DKIM → DMARC (dependency order: DMARC alignment
        // depends on SPF/DKIM already being right) checklist built from
        // each check's `actions` field. Critical-priority items are
        // stable-sorted ahead of warning-only items, preserving SPF→DKIM→
        // DMARC order within each group.
        deliverabilityPathToHundred(domain) {
            const data = this.deliverabilityResults[domain];
            if (!data) return [];

            const order = [['spf', 'SPF'], ['dkim', 'DKIM'], ['dmarc', 'DMARC']];
            const items = [];
            for (const [key, label] of order) {
                const actions = (data[key] && data[key].actions) || [];
                if (actions.length === 0) continue;
                items.push({
                    key,
                    label,
                    points: this.deliverabilityPointValue(domain, key),
                    actions,
                    hasCritical: actions.some(a => a.priority === 'critical'),
                });
            }

            return items
                .map((item, index) => ({ item, index }))
                .sort((a, b) => (b.item.hasCritical - a.item.hasCritical) || (a.index - b.index))
                .map(({ item }) => item);
        },
        // Further-hardening opportunities on checks that already PASS
        // (e.g. ~all → -all, p=none → p=quarantine, the new SPF ?all /
        // host-not-covered warnings) — never counted toward the score, so
        // scoped to spf/dkim/dmarc only (matching Path to 100%'s scope;
        // BIMI keeps its own inline findings on its existing bonus card).
        deliverabilityBeyondHundred(domain) {
            const data = this.deliverabilityResults[domain];
            if (!data) return [];

            const order = [['spf', 'SPF'], ['dkim', 'DKIM'], ['dmarc', 'DMARC']];
            const items = [];
            for (const [key, label] of order) {
                const check = data[key];
                if (!check || check.status !== 'pass') continue;
                for (const f of (check.findings || [])) {
                    if (f.severity === 'warning' || f.severity === 'info') {
                        items.push({ key, label, message: f.message, severity: f.severity });
                    }
                }
            }

            return items;
        },
        // The first friendly-from caveat finding found across spf/dkim/
        // dmarc (identical text on all three when present — see
        // friendlyFromCaveatFinding()) — shown once as a banner instead of
        // three times, one per check card.
        deliverabilityFriendlyFromCaveat(domain) {
            const data = this.deliverabilityResults[domain];
            if (!data) return null;

            for (const key of ['spf', 'dkim', 'dmarc']) {
                const findings = (data[key] && data[key].findings) || [];
                const hit = findings.find(f => f.message === this.deliverabilityFriendlyFromCaveatText);
                if (hit) return hit.message;
            }

            return null;
        },
        deliverabilityPartialScoreLabel(domain) {
            const data = this.deliverabilityResults[domain];
            if (!data) return '';

            let done = 0;
            for (const key of ['spf', 'dkim', 'dmarc']) {
                const status = data[key] && data[key].status;
                if (status && status !== 'unknown') done++;
            }

            return this.deliverabilityPartialScoreTemplate.replace(':done', String(done)).replace(':missing', String(3 - done));
        },
        deliverabilityScore(domain) {
            const data = this.deliverabilityResults[domain];
            if (!data) return null;

            let total = 0;
            let earned = 0;

            for (const key of ['spf', 'dkim', 'dmarc']) {
                const status = data[key] && data[key].status;
                if (!status || status === 'unknown') continue;
                total += this.deliverabilityScoreWeights[key];
                if (status === 'pass') earned += this.deliverabilityScoreWeights[key];
            }

            if (total === 0) return null;

            return { score: Math.round((earned / total) * 100), partial: total < 100 };
        },
        deliverabilityDomains() {
            const domains = this.profiles
                .map(p => (p.from_email || '').split('@')[1])
                .filter(Boolean)
                .map(d => d.toLowerCase());

            return Array.from(new Set(domains));
        },
        // Answers "what exactly is being checked here" concretely: this
        // domain is only ever shown because it's the part after "@" in one
        // (or more) of your SMTP profiles' From address — this ties the
        // abstract domain string back to the specific profile(s) it came
        // from, so it's never left ambiguous with the SMTP server itself.
        deliverabilityUsedByLabel(domain) {
            const matches = this.profiles.filter(p => (p.from_email || '').split('@')[1]?.toLowerCase() === domain);
            if (matches.length === 0) return '';

            const list = matches.map(p => p.label + ' <' + p.from_email + '>').join(', ');

            return this.deliverabilityUsedByTemplate.replace(':profiles', list);
        },
        // Runs SPF/DKIM/DMARC/BIMI as four separate, sequential requests
        // (see DeliverabilityController/DeliverabilityService's `step` param)
        // instead of one atomic call, so "Checking…" can show which signal
        // is genuinely running right now and a real (not simulated)
        // percentage — each step in this loop only advances once its own
        // request has actually completed. A single long request could only
        // fake that with a timer, and shared hosting can't reliably stream
        // progress out of one request anyway.
        async runDeliverabilityChecks(domain) {
            this.deliverabilityLoading = { ...this.deliverabilityLoading, [domain]: true };

            const steps = [['spf', 'SPF'], ['dkim', 'DKIM'], ['dmarc', 'DMARC'], ['bimi', 'BIMI']];
            const total = steps.length;
            let dmarcPolicy = 'unknown';

            this.deliverabilityProgress = { ...this.deliverabilityProgress, [domain]: { done: 0, total, signal: steps[0][1] } };

            try {
                for (let i = 0; i < steps.length; i++) {
                    const [step, signal] = steps[i];
                    this.deliverabilityProgress = { ...this.deliverabilityProgress, [domain]: { done: i, total, signal } };

                    const params = new URLSearchParams({ domain, step });
                    if (step === 'dkim' && this.deliverabilitySelectors[domain]) {
                        params.set('selector', this.deliverabilitySelectors[domain]);
                    }
                    if (step === 'bimi') {
                        params.set('dmarc_policy', dmarcPolicy);
                    }

                    const res = await MarbleSend.apiFetch('/api/deliverability?' + params.toString());
                    const data = res && res.data !== undefined ? res.data : res;

                    if (step === 'dmarc') {
                        dmarcPolicy = data.policy || 'unknown';
                    }
                    if (step === 'dkim' && data.selector) {
                        this.deliverabilitySelectors[domain] = data.selector;
                    }

                    this.deliverabilityProgress = { ...this.deliverabilityProgress, [domain]: { done: i + 1, total, signal } };
                }

                // All four steps just wrote into the same cached blob
                // server-side (DeliverabilityService::checkOne) — read the
                // assembled result back in one cheap cache hit rather than
                // reassembling it client-side from four partial responses.
                const finalRes = await MarbleSend.apiFetch('/api/deliverability?' + new URLSearchParams({ domain }).toString());
                const finalData = finalRes && finalRes.data !== undefined ? finalRes.data : finalRes;
                this.deliverabilityResults = { ...this.deliverabilityResults, [domain]: finalData };
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.deliverability_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':domain', domain), 'error');
            } finally {
                this.deliverabilityLoading = { ...this.deliverabilityLoading, [domain]: false };
                const progress = { ...this.deliverabilityProgress };
                delete progress[domain];
                this.deliverabilityProgress = progress;
            }
        },
        deliverabilityCheckingStepLabel(domain) {
            const p = this.deliverabilityProgress[domain];
            if (!p) return '';

            return this.deliverabilityCheckingStepTemplate
                .replace(':signal', p.signal)
                .replace(':done', String(p.done))
                .replace(':total', String(p.total));
        },
        deliverabilitySummary(domain) {
            const data = this.deliverabilityResults[domain];
            if (!data) return null;

            const counts = { critical: 0, warning: 0, info: 0, good: 0 };
            for (const key of ['spf', 'dkim', 'dmarc', 'bimi']) {
                const findings = (data[key] && data[key].findings) || [];
                for (const f of findings) {
                    if (counts[f.severity] !== undefined) counts[f.severity]++;
                }
            }

            return counts;
        },
        deliverabilityMetaLine(key, value) {
            const template = this.deliverabilityMetaTemplates[key];
            if (!template) return '';

            return template.replace(':selector', value).replace(':pct', value).replace(':ms', value);
        },
        formatDateTime(isoStr) {
            if (!isoStr) return '—';
            const d = new Date(isoStr);
            if (isNaN(d.getTime())) return isoStr;
            return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) + ', ' +
                   d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
        },
        copyDeliverabilityRecommendation(text) {
            if (!text) return;
            navigator.clipboard.writeText(text).then(() => {
                MarbleSend.toast(<?= json_encode(__('settings.deliverability.copied'), JSON_THROW_ON_ERROR) ?>);
            }).catch(() => {
                MarbleSend.toast(<?= json_encode(__('contacts.msg.failed_to_copy'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            });
        },
        async loadApiKeys() {
            this.apiKeysLoading = true;
            try {
                const res = await MarbleSend.apiFetch('/api/api-keys');
                const data = res && res.data !== undefined ? res.data : res;
                this.apiKeys = data.keys || [];
            } catch (e) {
                MarbleSend.toast(<?= json_encode(__('settings.msg.failed_to_load_api_keys'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.apiKeysLoading = false;
            }
        },
        async loadWebhooks() {
            this.webhooksLoading = true;
            this.webhooksError = null;
            try {
                const res = await MarbleSend.apiFetch('/api/webhook-endpoints');
                const data = res && res.data !== undefined ? res.data : res;
                this.webhooks = Array.isArray(data) ? data : [];
            } catch (err) {
                this.webhooksError = err.message || <?= json_encode(__('settings.msg.failed_to_load_webhooks'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.webhooksLoading = false;
            }
        },
        openWebhookModal(hook = null) {
            this.editingWebhookId = hook ? hook.id : null;
            this.webhookForm = hook
                ? { url: hook.url, events: [...hook.events], enabled: !!hook.enabled }
                : { url: '', events: ['contact.subscribed', 'contact.confirmed', 'contact.unsubscribed', 'contact.suppressed', 'campaign.completed'], enabled: true };
            this.createdWebhookSecret = null;
            this.webhookModalOpen = true;
        },
        async saveWebhook() {
            if (!this.webhookForm.url || this.webhookForm.events.length === 0) return;
            this.webhookSaving = true;
            try {
                const endpoint = this.editingWebhookId ? '/api/webhook-endpoints/' + this.editingWebhookId : '/api/webhook-endpoints';
                const res = await MarbleSend.apiFetch(endpoint, { method: this.editingWebhookId ? 'PUT' : 'POST', body: JSON.stringify(this.webhookForm) });
                const data = res && res.data !== undefined ? res.data : res;
                this.createdWebhookSecret = data.secret || null;
                this.webhookModalOpen = false;
                this.editingWebhookId = null;
                await this.loadWebhooks();
                MarbleSend.toast(<?= json_encode(__('settings.msg.webhook_endpoint_created'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_create_webhook_endpoint'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.webhookSaving = false;
            }
        },
        copyWebhookSecret() {
            if (!this.createdWebhookSecret) return;
            navigator.clipboard.writeText(this.createdWebhookSecret);
            MarbleSend.toast(<?= json_encode(__('settings.msg.webhook_secret_copied'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
        },
        async testWebhook(hook) {
            try {
                const result = await MarbleSend.apiFetch('/api/webhook-endpoints/' + hook.id + '/test', { method: 'POST' });
                MarbleSend.toast(result.ok ? <?= json_encode(__('settings.msg.test_webhook_delivered'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?> : (result.error || <?= json_encode(__('settings.msg.test_webhook_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>), result.ok ? 'success' : 'error');
                await this.loadWebhooks();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.test_webhook_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            }
        },
        async toggleWebhook(hook) {
            try {
                await MarbleSend.apiFetch('/api/webhook-endpoints/' + hook.id, { method: 'PUT', body: JSON.stringify({ enabled: !hook.enabled }) });
                await this.loadWebhooks();
                MarbleSend.toast(<?= json_encode(__('settings.msg.webhook_status_updated'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_update_webhook_endpoint'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            }
        },
        async showWebhookDeliveries(hook) {
            try {
                const res = await MarbleSend.apiFetch('/api/webhook-endpoints/' + hook.id + '/deliveries');
                const data = res && res.data !== undefined ? res.data : res;
                this.selectedWebhookDeliveries = Array.isArray(data) ? data : [];
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_load_deliveries'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            }
        },
        async deleteWebhook(hook) {
            const confirmed = await MarbleSend.confirm({
                title: <?= json_encode(__('common.delete') . ' Webhook', JSON_THROW_ON_ERROR) ?>,
                message: <?= json_encode(__('settings.webhook.delete_confirm'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':url', hook.url || ''),
                confirmText: <?= json_encode(__('common.delete'), JSON_THROW_ON_ERROR) ?>,
                cancelText: <?= json_encode(__('common.cancel'), JSON_THROW_ON_ERROR) ?>,
                variant: 'danger',
            });
            if (!confirmed) return;
            try {
                await MarbleSend.apiFetch('/api/webhook-endpoints/' + hook.id, { method: 'DELETE' });
                await this.loadWebhooks();
                MarbleSend.toast(<?= json_encode(__('settings.msg.webhook_endpoint_deleted'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_delete_webhook_endpoint'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            }
        },
        openCreateApiKey() {
            this.keyForm = {
                name: '',
                scopes: ['contacts:write', 'campaigns:send', 'schedules:manage'],
            };
            this.apiKeyModalOpen = true;
        },
        async createApiKey() {
            if (!this.keyForm.name) return;
            if (!this.keyForm.scopes || this.keyForm.scopes.length === 0) {
                MarbleSend.toast(<?= json_encode(__('settings.msg.select_at_least_one_scope'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            this.creatingKey = true;
            try {
                const res = await MarbleSend.apiFetch('/api/api-keys', {
                    method: 'POST',
                    body: JSON.stringify(this.keyForm),
                });
                const data = res && res.data !== undefined ? res.data : res;
                this.createdKeyData = data;
                this.keyCopied = false;
                this.apiKeyModalOpen = false;
                this.keyCreatedModalOpen = true;
                await this.loadApiKeys();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_create_api_key'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.creatingKey = false;
            }
        },
        copyCreatedKey() {
            if (!this.createdKeyData || !this.createdKeyData.key) return;
            navigator.clipboard.writeText(this.createdKeyData.key);
            this.keyCopied = true;
            setTimeout(() => { this.keyCopied = false; }, 3000);
        },
        confirmRevokeKey(k) {
            this.targetKey = k;
            this.revokeModalOpen = true;
        },
        async doRevokeKey() {
            if (!this.targetKey) return;
            this.revokingKey = true;
            try {
                await MarbleSend.apiFetch('/api/api-keys/' + this.targetKey.id, {
                    method: 'DELETE',
                });
                MarbleSend.toast(<?= json_encode(__('settings.msg.api_key_revoked'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                this.revokeModalOpen = false;
                this.targetKey = null;
                await this.loadApiKeys();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_revoke_api_key'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.revokingKey = false;
            }
        },
        formatDate(isoStr) {
            if (!isoStr) return '—';
            const d = new Date(isoStr);
            return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' });
        },

        // --- AI Providers ---
        byokProviders() {
            return (this.aiProviders || []).filter(p => !p.provider_type || p.provider_type === 'custom');
        },
        async loadAiProviders() {
            this.aiProvidersLoading = true;
            try {
                const res = await MarbleSend.apiFetch('/api/ai-providers');
                this.aiProviders = (res && Array.isArray(res.data)) ? res.data : [];
                const def = res && res.default_model;
                const byoks = this.byokProviders();
                if (def) {
                    if (def.mode === 'marblesend') {
                        this.defaultModelType = 'marblesend';
                    } else if (def.mode === 'byok') {
                        this.defaultModelType = 'byok';
                        if (byoks.some(p => p.id === def.provider_id)) {
                            this.defaultAiProviderId = def.provider_id;
                            this.defaultAiModelId = def.model_id;
                        }
                    } else {
                        const p = this.aiProviders.find(p => p.id === def.provider_id);
                        if (p && p.provider_type === 'marblesend_credits') {
                            this.defaultModelType = 'marblesend';
                        } else if (p) {
                            this.defaultModelType = 'byok';
                            this.defaultAiProviderId = def.provider_id;
                            this.defaultAiModelId = def.model_id;
                        }
                    }
                }
                if (!this.defaultAiProviderId && byoks.length > 0) {
                    this.defaultAiProviderId = byoks[0].id;
                    this.defaultAiModelId = (byoks[0].models || [])[0] ? byoks[0].models[0].id : null;
                }
            } catch (e) {
                MarbleSend.toast(<?= json_encode(__('campaigns.msg.failed_to_load_ai_providers'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.aiProvidersLoading = false;
            }
        },
        onDefaultAiProviderChange() {
            const p = this.byokProviders().find(p => p.id === this.defaultAiProviderId);
            this.defaultAiModelId = (p && p.models && p.models[0]) ? p.models[0].id : null;
        },
        async saveDefaultAiModel() {
            if (this.defaultModelType === 'byok' && (!this.defaultAiProviderId || !this.defaultAiModelId)) return;
            this.savingDefaultAiModel = true;
            try {
                const payload = this.defaultModelType === 'marblesend'
                    ? { mode: 'marblesend' }
                    : { mode: 'byok', provider_id: this.defaultAiProviderId, model_id: this.defaultAiModelId };
                await MarbleSend.apiFetch('/api/settings/default-ai-model', {
                    method: 'POST',
                    body: JSON.stringify(payload),
                });
                MarbleSend.toast(<?= json_encode(__('settings.msg.default_ai_model_saved'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                await this.loadAiProviders();
                if (this.defaultModelType === 'marblesend' && !this.aiActive) {
                    await this.claimAiStarter();
                }
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_save_default_ai_model'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.savingDefaultAiModel = false;
            }
        },
        openCreateAiProvider() {
            this.editingAiProviderId = null;
            this.aiProviderForm = {
                provider_type: 'custom',
                name: '', base_url: '', api_key: '', api_format: 'openai',
                no_auth: false, allow_private: false,
                models: [{ id: '', context_window: 128000 }],
            };
            this.aiProviderTestResult = null;
            this.aiProviderModalOpen = true;
        },
        unconfiguredAiPresets() {
            return this.aiProviderPresets.filter(preset => !this.aiProviders.some(p => p.base_url === preset.base_url));
        },
        applyAiProviderPreset(preset) {
            this.editingAiProviderId = null;
            this.aiProviderForm = {
                provider_type: 'custom',
                name: preset.name, base_url: preset.base_url, api_key: '', api_format: preset.api_format,
                no_auth: false, allow_private: false,
                models: preset.models.map(m => ({ id: m.id, context_window: m.context_window })),
            };
            this.aiProviderTestResult = null;
            this.aiProviderModalOpen = true;
        },
        openEditAiProvider(p) {
            this.editingAiProviderId = p.id;
            this.aiProviderForm = {
                provider_type: p.provider_type || 'custom',
                name: p.name, base_url: p.base_url || '', api_key: '', api_format: p.api_format || 'openai',
                no_auth: !!p.no_auth, allow_private: !!p.allow_private,
                models: (p.models || []).map(m => ({ id: m.id, context_window: m.context_window })),
            };
            if (this.aiProviderForm.provider_type === 'marblesend_credits') {
                this.fetchAddonBalance('ai');
            }
            this.aiProviderTestResult = p.last_test_result || null;
            this.aiProviderModalOpen = true;
        },
        onAiProviderTypeChange() {
            if (this.aiProviderForm.provider_type === 'marblesend_credits') {
                if (!this.aiProviderForm.name || this.aiProviderForm.name.trim() === '') {
                    this.aiProviderForm.name = 'MarbleSend AI';
                }
                this.aiProviderForm.models = [{ id: 'default', context_window: 128000 }];
                this.fetchAddonBalance('ai');
            }
        },
        async saveAiProvider() {
            this.savingAiProvider = true;
            try {
                const payload = Object.assign({}, this.aiProviderForm, {
                    models: this.aiProviderForm.models.filter(m => m.id && m.id.trim() !== ''),
                });
                if (this.editingAiProviderId) {
                    await MarbleSend.apiFetch('/api/ai-providers/' + this.editingAiProviderId, {
                        method: 'PUT',
                        body: JSON.stringify(payload),
                    });
                    MarbleSend.toast(<?= json_encode(__('settings.msg.ai_provider_updated'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                } else {
                    await MarbleSend.apiFetch('/api/ai-providers', {
                        method: 'POST',
                        body: JSON.stringify(payload),
                    });
                    MarbleSend.toast(<?= json_encode(__('settings.msg.ai_provider_created'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                }
                this.aiProviderModalOpen = false;
                await this.loadAiProviders();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_save_ai_provider'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.savingAiProvider = false;
            }
        },
        async testAiProviderInModal() {
            if (!this.editingAiProviderId) return;
            this.testingAiProviderInModal = true;
            this.aiProviderTestResult = null;
            try {
                this.aiProviderTestResult = await MarbleSend.apiFetch('/api/ai-providers/' + this.editingAiProviderId + '/test', { method: 'POST' });
            } catch (err) {
                this.aiProviderTestResult = { ok: false, error: err.message };
            } finally {
                this.testingAiProviderInModal = false;
            }
        },
        async testAiProviderRow(p) {
            this.testingAiProviderId = p.id;
            try {
                const result = await MarbleSend.apiFetch('/api/ai-providers/' + p.id + '/test', { method: 'POST' });
                p.last_test_result = result;
            } catch (err) {
                p.last_test_result = { ok: false, error: err.message };
            } finally {
                this.testingAiProviderId = null;
            }
        },
        aiTestOkMessage() {
            if (!this.aiProviderTestResult || !this.aiProviderTestResult.ok) return '';
            if (this.aiProviderTestResult.billable === false) {
                // Managed relay: checked with a read-only balance call, so no credit was used.
                return '<?= addslashes(__('settings.ai.modal.test_ok_relay')) ?>'
                    .replace(':credits', this.aiProviderTestResult.balance !== undefined ? Number(this.aiProviderTestResult.balance).toLocaleString() : '?')
                    .replace(':ms', this.aiProviderTestResult.latency_ms || 0);
            }
            return '<?= addslashes(__('settings.ai.modal.test_ok')) ?>'
                .replace(':model', this.aiProviderTestResult.model || '')
                .replace(':ms', this.aiProviderTestResult.latency_ms || 0);
        },
        confirmDeleteAiProvider(p) {
            this.targetAiProvider = p;
            this.deleteAiProviderOpen = true;
        },
        getAiDeleteConfirmText() {
            return '<?= addslashes(__('settings.ai.delete.confirm')) ?>'
                .replace(':name', this.targetAiProvider ? this.targetAiProvider.name : '');
        },
        async doDeleteAiProvider() {
            if (!this.targetAiProvider) return;
            this.deletingAiProvider = true;
            try {
                await MarbleSend.apiFetch('/api/ai-providers/' + this.targetAiProvider.id, { method: 'DELETE' });
                MarbleSend.toast(<?= json_encode(__('settings.msg.ai_provider_deleted'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                this.deleteAiProviderOpen = false;
                this.targetAiProvider = null;
                await this.loadAiProviders();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_delete_ai_provider'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.deletingAiProvider = false;
            }
        },

        // --- License ---
        async loadLicenseStatus() {
            this.licenseLoading = true;
            this.licenseLoadError = null;
            try {
                this.license = await MarbleSend.apiFetch('/api/license/status');
            } catch (err) {
                this.licenseLoadError = err.message || <?= json_encode(__('settings.msg.failed_to_load_license_status'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.licenseLoading = false;
            }
        },
        licenseBadgeVariant() {
            if (this.license.dev_bypass) return 'dev';
            if (this.license.status === 'active' && this.license.grace_until) return 'grace';
            if (this.license.status === 'active') return 'ok';
            return this.license.status; // 'expired' | 'revoked' | 'unlicensed'
        },
        licenseBadgeOk() {
            return this.licenseBadgeVariant() !== 'expired' && this.licenseBadgeVariant() !== 'revoked' && this.licenseBadgeVariant() !== 'unlicensed';
        },
        licenseBadgeClass() {
            return {
                dev: 'bg-primary/10 text-primary border-primary/20',
                ok: 'bg-secondary/10 text-secondary border-secondary/20',
                grace: 'bg-tertiary/10 text-tertiary border-tertiary/20',
                expired: 'bg-error/10 text-error border-error/20',
                revoked: 'bg-error/10 text-error border-error/20',
                unlicensed: 'bg-error/10 text-error border-error/20',
            }[this.licenseBadgeVariant()];
        },
        licenseBadgeLabel() {
            const variant = this.licenseBadgeVariant();
            if (variant === 'ok') {
                return this.licenseBadgeLabels.active.replace(':type', this.license.license_type || '');
            }
            return this.licenseBadgeLabels[variant] || variant;
        },
        async activateLicense() {
            if (!this.licensePurchaseCode) return;
            this.activatingLicense = true;
            this.licenseKeyError = '';
            try {
                await MarbleSend.apiFetch('/api/license/activate', {
                    method: 'POST',
                    body: JSON.stringify({ purchase_code: this.licensePurchaseCode }),
                });
                this.licensePurchaseCode = '';
                MarbleSend.toast('<?= addslashes(__('settings.license.activate_success')) ?>');
                await this.loadLicenseStatus();
                await this.loadRefundStatus();
            } catch (err) {
                const message = err.message || <?= json_encode(__('settings.msg.failed_to_activate_license'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
                if (err.code === 'LICENSE_INVALID') {
                    this.licenseKeyError = message; // shown under the field
                } else {
                    MarbleSend.toast(message, 'error');
                }
            } finally {
                this.activatingLicense = false;
            }
        },
        editionLabel() {
            // The effective edition: Pro files whose license is not paid behave as Community and are labelled so.
            if (this.license.edition !== 'pro') return <?= json_encode(__('edition.license.badge_community'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            return this.license.license_type === 'extended' ? <?= json_encode(__('edition.license.badge_extended'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?> : <?= json_encode(__('edition.license.badge_pro'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
        },
        // A Community install that holds no licence yet: nothing has been sent to the vendor until the admin presses Connect.
        isUnregistered() {
            return this.license.installed_edition === 'community' && !this.license.activated_at;
        },
        <?php if (!\App\Lib\DemoMode::enabled()) : ?>
        async connectCommunity() {
            if (this.connectingCommunity) return;
            this.connectingCommunity = true;
            try {
                await MarbleSend.apiFetch('/api/license/register-community', { method: 'POST', body: JSON.stringify({}) });
                MarbleSend.toast(<?= json_encode(__('edition.connect.success'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                await this.loadLicenseStatus();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('common.error_generic'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                // The attempt may have left a record (the card then says so and offers Connect again): show it now, not after a reload.
                try { await this.loadLicenseStatus(); } catch (ignored) { /* the toast above is the answer */ }
            } finally {
                this.connectingCommunity = false;
            }
        },
        <?php endif; ?>
        // Asks the License Server now instead of waiting for the worker's next due check. The answer is the fresh status.
        async recheckLicense() {
            if (this.rechecking) return;
            this.rechecking = true;
            try {
                const answer = await MarbleSend.apiFetch('/api/license/recheck', { method: 'POST', body: JSON.stringify({}) });
                this.license = answer;
                if (answer.contacted && answer.licensed) {
                    MarbleSend.toast(<?= json_encode(__('settings.license.recheck_success'), JSON_THROW_ON_ERROR) ?>);
                } else {
                    MarbleSend.toast(<?= json_encode(__('settings.license.recheck_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
                }
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.license.recheck_failed'), JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.rechecking = false;
            }
        },
        async checkLicenseUpdate() {
            this.checkingUpdate = true;
            this.updateCheckResult = null;
            try {
                this.updateCheckResult = await MarbleSend.apiFetch('/api/license/check-update');
                // The direct-support card follows the support date this check reports.
                window.dispatchEvent(new CustomEvent('ms:update-check', { detail: this.updateCheckResult }));
            } catch (err) {
                this.updateCheckResult = { error: err.message || <?= json_encode(__('settings.msg.failed_to_check_for_updates'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?> };
            } finally {
                this.checkingUpdate = false;
            }
        },
        // Refund card. A failed lookup just hides the card; nothing here may break the License tab.
        async loadRefundStatus() {
            this.refund.loading = true;
            try {
                this.refund.data = await MarbleSend.apiFetch('/api/license/refund-status');
            } catch (err) {
                this.refund.data = null;
            } finally {
                this.refund.loaded = true;
                this.refund.loading = false;
            }
        },
        refundCardVisible() {
            const d = this.refund.data;
            if (!d) return false;
            if (d.request) return true;
            return d.window_open === true && (d.eligible === true || d.code === 'not_supported');
        },
        formatRefundDate(iso) {
            if (!iso) return '';
            const d = new Date(iso);
            return isNaN(d.getTime()) ? '' : d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
        },
        refundIntro() {
            return this.refundText.intro.replace(':date', this.formatRefundDate(this.refund.data && this.refund.data.window_ends_at));
        },
        refundStatusText() {
            const r = this.refund.data && this.refund.data.request;
            if (!r) return '';
            if (r.status === 'pending') return this.refundText.pending;
            if (r.status === 'rejected') return this.refundText.rejected;
            return this.refundText.approved;
        },
        refundDownloadNote() {
            const r = this.updateCheckResult;
            return this.refundText.downloadAfter.replace(':date', this.formatRefundDate(r && r.refund_window_ends_at));
        },
        async submitRefund() {
            if (!this.refund.confirm || this.refund.submitting) return;
            this.refund.submitting = true;
            this.refund.error = null;
            try {
                const res = await MarbleSend.apiFetch('/api/license/refund', {
                    method: 'POST',
                    body: JSON.stringify({ reason: this.refund.reason.trim().slice(0, 300) }),
                });
                if (res && res.submitted) {
                    MarbleSend.toast(this.refundText.submitted);
                } else if (res && res.code === 'already_requested') {
                    this.refund.error = this.refundText.already;
                } else if (res && res.code === 'window_expired') {
                    this.refund.error = this.refundText.expired;
                } else {
                    this.refund.error = this.refundText.generic;
                }
                this.refund.reason = '';
                this.refund.confirm = false;
                await this.loadRefundStatus();
            } catch (err) {
                this.refund.error = this.refundText.generic;
            } finally {
                this.refund.submitting = false;
            }
        },
        // "Update now" belongs to a newer release the installed copy may update to by itself (the relay's update policy decides).
        canUpdateNow() {
            const r = this.updateCheckResult;
            if (!r || r.error || r.update_available !== true) return false;
            return r.update_policy === 'external_update' || r.update_policy === 'all';
        },
        updateCheckMessage() {
            if (!this.updateCheckResult || this.updateCheckResult.error) return '';
            const r = this.updateCheckResult;
            // Newer or not is decided by the server with Version (update_available), never by comparing the strings: an
            // install that runs a newer version than the last published release must not be offered the older one.
            if (r.update_available === true) {
                if (r.update_policy === 'major_not_covered') {
                    return this.licenseMajorNotCoveredTemplate.replace(':version', r.latest_version);
                }
                return this.licenseUpdateAvailableTemplate.replace(':version', r.latest_version);
            }
            return this.licenseUpdateNoneTemplate.replace(':version', r.current_version || '');
        },
        async fetchAddonBalance(type, showToast = false) {
            try {
                const url = '/api/addons/' + type + '/balance' + (showToast ? '?refresh=1' : '');
                const res = await MarbleSend.apiFetch(url);
                if (type === 'smtp') {
                    this.smtpBalance = res && res.balance !== undefined ? res.balance : null;
                    this.smtpBlock = (res && res.block) || null;
                    if (res && res.starter_credits !== undefined) {
                        if (this.starterEnabled) this.smtpStarterCredits = res.starter_credits;
                    }
                } else if (type === 'ai') {
                    this.aiBalance = res && res.balance !== undefined ? res.balance : null;
                    if (res && res.starter_credits !== undefined) {
                        if (this.starterEnabled) this.aiStarterCredits = res.starter_credits;
                    }
                    this.aiActive = !!(res && res.is_active);
                }
                if (showToast) {
                    MarbleSend.toast(<?= json_encode(__('settings.msg.balance_refreshed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'success');
                }
            } catch (e) {
                if (showToast) {
                    MarbleSend.toast(<?= json_encode(__('settings.msg.failed_to_refresh_balance'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                }
            }
        },
        aiBalanceLabel() {
            if (!this.aiActive) return '<?= addslashes(__('settings.ai.credits.not_activated')) ?>';
            return this.aiBalance !== null ? Number(this.aiBalance).toLocaleString() : '…';
        },
        aiClaimLabel() {
            if (this.claimingAi) return '<?= addslashes(__('settings.ai.credits.claiming')) ?>';
            return '<?= addslashes(__('settings.ai.credits.claim_btn')) ?>'.replace(':credits', this.aiStarterCredits !== null ? String(this.aiStarterCredits) : '');
        },
        async claimAiStarter() {
            if (this.claimingAi || !this.starterEnabled) return;
            this.claimingAi = true;
            try {
                const res = await MarbleSend.apiFetch('/api/addons/ai/claim-starter', { method: 'POST', body: '{}' });
                if (res && res.ok) {
                    this.aiActive = true;
                    this.aiBalance = res.balance;
                    MarbleSend.toast('<?= addslashes(__('settings.ai.credits.starter_activated')) ?>'.replace(':credits', res.balance));
                }
            } catch (err) {
                if (err.code === 'ADDON_ALREADY_ACTIVE') {
                    // Already claimed (e.g. on another tab): not an error, just refresh the real balance.
                    await this.fetchAddonBalance('ai', true);
                } else {
                    MarbleSend.toast('<?= addslashes(__('settings.ai.credits.claim_failed')) ?>'.replace(':error', err.message || 'unknown error'), 'error');
                }
            } finally {
                this.claimingAi = false;
            }
        },
        async startAddonCheckout(type, packageId = null) {
            this.startingCheckout = type;
            this.startingCheckoutKey = packageId;
            try {
                const body = packageId ? { package_id: packageId } : {};
                const res = await MarbleSend.apiFetch('/api/addons/' + type + '/checkout', {
                    method: 'POST',
                    body: JSON.stringify(body),
                });
                if (res && res.checkout_url) {
                    this.creditsModalOpen = false;
                    this.slotModalOpen = false;
                    window.open(res.checkout_url, '_blank');
                    MarbleSend.toast('<?= addslashes(__('addon.checkout.waiting')) ?>');
                    this.pollAddonCheckout(type, res.checkout_ref);
                }
            } catch (err) {
                MarbleSend.toast(err.message || '<?= addslashes(__('settings.addon.checkout_failed')) ?>', 'error');
            } finally {
                this.startingCheckout = null;
                this.startingCheckoutKey = null;
            }
        },
        // Polls a checkout until the vendor confirms the payment was processed. A card payment on the
        // vendor-hosted checkout page routinely takes longer than a minute, so: fast at first, slower
        // later, stop after ~30 min, one poller per checkout, and an immediate re-check whenever the
        // buyer comes back to this tab (see init()).
        pollAddonCheckout(type, sessionId) {
            if (this.checkoutPolls[sessionId]) return;
            const state = { type, startedAt: Date.now(), timer: null, busy: false };
            this.checkoutPolls[sessionId] = state;
            const schedule = () => {
                const elapsed = Date.now() - state.startedAt;
                if (elapsed > 30 * 60 * 1000) {
                    delete this.checkoutPolls[sessionId];
                    MarbleSend.toast('<?= addslashes(__('addon.checkout.timeout')) ?>', 'info');
                    return;
                }
                state.timer = setTimeout(() => this.checkAddonCheckout(sessionId).then(schedule), elapsed < 120000 ? 3000 : 10000);
            };
            state.schedule = schedule;
            schedule();
        },
        recheckAddonCheckouts() {
            Object.keys(this.checkoutPolls).forEach((ref) => {
                const st = this.checkoutPolls[ref];
                if (st && st.timer) {
                    clearTimeout(st.timer);
                    this.checkAddonCheckout(ref).then(() => { if (this.checkoutPolls[ref]) st.schedule(); });
                }
            });
        },
        async checkAddonCheckout(sessionId) {
            const state = this.checkoutPolls[sessionId];
            if (!state || state.busy) return;
            state.busy = true;
            try {
                const raw = await MarbleSend.apiFetch('/api/addons/' + state.type + '/checkout/' + encodeURIComponent(sessionId));
                const res = raw && raw.data !== undefined ? raw.data : raw;
                if (res && (res.status === 'completed' || res.status === 'paid' || res.status === 'active')) {
                    clearTimeout(state.timer);
                    delete this.checkoutPolls[sessionId];
                    await this.fetchAddonBalance(state.type);
                    if (state.type === 'smtp') {
                        await this.loadCustomDomains();
                    }
                    if (res.purchase) {
                        this.purchaseResult = res.purchase;
                        this.creditsModalOpen = false;
                        this.slotModalOpen = false;
                        this.purchaseModalOpen = true;
                    } else {
                        MarbleSend.toast('<?= addslashes(__('settings.addon.checkout_success')) ?>');
                    }
                }
            } catch (e) {
                // transient (network, 429, 5xx): keep polling on the normal schedule
            } finally {
                state.busy = false;
            }
        },

        blockMessage() {
            const m = <?= json_encode([
                'suspended' => __('settings.smtp.ses.blocked.suspended'),
                'circuit_breaker' => __('settings.smtp.ses.blocked.circuit_breaker'),
                'license_inactive' => __('settings.smtp.ses.blocked.license_inactive'),
                'daily_cap' => __('settings.smtp.ses.blocked.daily_cap'),
            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>;
            return this.smtpBlock ? (m[this.smtpBlock.reason] || '') : '';
        },
        // The AUP exists on marblesend.com in these languages; the relay returns the English URL.
        localizeAup(aup) {
            const available = <?= json_encode(['en', 'id', 'es', 'fr', 'de', 'pt', 'zh', 'ja'], JSON_THROW_ON_ERROR) ?>;
            const locale = <?= json_encode(\App\Lib\I18n::locale(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>;
            if (aup && typeof aup.url === 'string' && available.includes(locale)) {
                return { ...aup, url: aup.url.replace('/en/aup/', '/' + locale + '/aup/') };
            }
            return aup;
        },
        async loadIdentity() {
            this.loadingIdentity = true;
            this.identityError = null;
            try {
                const res = await MarbleSend.apiFetch('/api/addons/smtp/identity');
                const data = (res && res.data !== undefined ? res.data : res) || {};
                this.identityComplete = data.complete === true;
                if (data.identity) {
                    this.senderIdentity = { ...data.identity };
                }
                this.identityAup = this.localizeAup(data.aup || { url: '', version: '', needs_reaccept: false });
                this.identityAccepted = false; // acceptance is explicit on every save
                this.identityUnavailable = false;
            } catch (e) {
                // Add-on not activated yet: nothing to configure, so do not show an error card.
                if (/not activated/i.test((e && e.message) || '')) {
                    this.identityUnavailable = true;
                } else {
                    this.identityError = (e && e.message) || <?= json_encode(__('common.error_generic'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>;
                }
            } finally {
                this.loadingIdentity = false;
            }
        },
        async saveSenderIdentity() {
            if (!this.identityAccepted || this.savingIdentity) return;
            this.savingIdentity = true;
            try {
                await MarbleSend.apiFetch('/api/addons/smtp/identity', {
                    method: 'PUT',
                    body: JSON.stringify({ ...this.senderIdentity, aup_accepted: true }),
                });
                MarbleSend.toast(<?= json_encode(__('settings.smtp.ses.identity.saved'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>, 'success');
                await this.loadIdentity();
            } catch (err) {
                MarbleSend.toast((err && err.message) || <?= json_encode(__('common.error_generic'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.savingIdentity = false;
            }
        },
        // Custom Sender Domains (SES Opsi 2 DKIM) & Dynamic Pricing Methods
        async loadCustomDomains() {
            this.loadingDomains = true;
            this.domainsError = null;
            try {
                const res = await MarbleSend.apiFetch('/api/addons/smtp/identities');
                const data = res && res.data !== undefined ? res.data : res;
                this.customDomains = (data && data.identities) || [];
                this.customDomainQuota = (data && data.quota) || {
                    max_custom_domains: 1,
                    used_custom_domains: this.customDomains.length,
                    available_slots: Math.max(0, 1 - this.customDomains.length),
                };
            } catch (e) {
                this.domainsError = e.message || <?= json_encode(__('settings.msg.failed_to_load_custom_domains'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.loadingDomains = false;
            }
        },
        async registerCustomDomain() {
            const domain = (this.newDomainName || '').trim();
            if (!domain) return;
            if ((this.customDomainQuota.available_slots || 0) <= 0) {
                MarbleSend.toast(<?= json_encode(__('settings.msg.no_custom_domain_slots_available'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            this.registeringDomain = true;
            try {
                const res = await MarbleSend.apiFetch('/api/addons/smtp/identities', {
                    method: 'POST',
                    body: JSON.stringify({ domain }),
                });
                MarbleSend.toast(<?= json_encode(__('settings.msg.domain_registered_please_configure_dkim'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'success');
                this.newDomainName = '';
                this.addDomainModalOpen = false;
                await this.loadCustomDomains();
                const identity = (res && res.data !== undefined ? res.data : res) || null;
                if (identity && identity.dns_records) {
                    this.openDkimModal(identity);
                }
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_register_domain'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.registeringDomain = false;
            }
        },
        openDkimModal(domainObj) {
            this.activeDkimDomain = domainObj;
            this.dkimModalOpen = true;
        },
        async verifyDomainDkim(domain) {
            if (!domain || typeof domain !== 'string' || !domain.trim()) {
                MarbleSend.toast(<?= json_encode(__('settings.msg.domain_name_is_required'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            domain = domain.trim();
            this.verifyingDomain = domain;
            try {
                const res = await MarbleSend.apiFetch('/api/addons/smtp/identities/' + encodeURIComponent(domain) + '/verify', {
                    method: 'POST',
                });
                const data = res && res.data !== undefined ? res.data : res;
                if (data && data.status === 'verified') {
                    MarbleSend.toast(<?= json_encode(__('settings.msg.domain_verified_successfully'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'success');
                } else {
                    MarbleSend.toast(<?= json_encode(__('settings.msg.dkim_records_not_yet_detected_dns_propag'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'info');
                }
                await this.loadCustomDomains();
                if (this.activeDkimDomain && this.activeDkimDomain.domain === domain) {
                    const updated = this.customDomains.find(d => d.domain === domain);
                    if (updated) this.activeDkimDomain = updated;
                }
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.verification_check_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.verifyingDomain = null;
            }
        },
        async confirmDeleteDomain(domain) {
            if (!domain) return;
            const confirmed = await MarbleSend.confirm({
                title: <?= json_encode(__('common.delete') . ' Custom Domain', JSON_THROW_ON_ERROR) ?>,
                message: <?= json_encode(__('settings.sender_domain.delete_confirm'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':domain', domain),
                confirmText: <?= json_encode(__('common.delete'), JSON_THROW_ON_ERROR) ?>,
                cancelText: <?= json_encode(__('common.cancel'), JSON_THROW_ON_ERROR) ?>,
                variant: 'danger',
            });
            if (!confirmed) return;
            try {
                await MarbleSend.apiFetch('/api/addons/smtp/identities/' + encodeURIComponent(domain), {
                    method: 'DELETE',
                });
                MarbleSend.toast(<?= json_encode(__('settings.msg.domain_deleted'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'success');
                if (this.activeDkimDomain && this.activeDkimDomain.domain === domain) {
                    this.dkimModalOpen = false;
                    this.activeDkimDomain = null;
                }
                await this.loadCustomDomains();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('settings.msg.failed_to_delete_domain'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            }
        },
        // Shared fetch for both the credits and the domain-slot modal — each
        // modal opens its own boolean and reads the SAME pricingPackages
        // through creditPackages()/slotPackage() below, so there is one
        // source of truth for the vendor's live package list.
        async loadPricing() {
            this.loadingPricing = true;
            this.pricingError = null;
            try {
                const res = await MarbleSend.apiFetch('/api/addons/pricing');
                const data = res && res.data !== undefined ? res.data : res;
                // The vendor endpoint nests the buyable packages under `pricing` (see
                // the license server's GET /v1/public/pricing and SmtpRelayService::getPricing()'s
                // fallback, both shaped { ok, product, starter_credits, pricing: { addon_ses, addon_ai, licenses } }).
                this.pricingPackages = (data && data.pricing) || data || { addon_ses: [], addon_ai: [], licenses: [] };
                if (res && res.starter_credits !== undefined) {
                    if (this.starterEnabled) this.smtpStarterCredits = res.starter_credits;
                } else if (data && data.starter_credits !== undefined) {
                    if (this.starterEnabled) this.smtpStarterCredits = data.starter_credits;
                }
            } catch (err) {
                this.pricingError = err.message || '<?= addslashes(__('common.error_generic')) ?>';
            } finally {
                this.loadingPricing = false;
            }
        },
        openCreditsModal() {
            this.creditsModalOpen = true;
            this.loadPricing();
        },
        openSlotModal() {
            this.slotModalOpen = true;
            this.loadPricing();
        },
        // addon_ses packages are vendor-controlled/dynamic — never hardcode
        // counts, names, or prices. The vendor's public pricing endpoint
        // (the license server's GET /v1/public/pricing) already excludes
        // ses_starter_credits from this list server-side, so everything left
        // in addon_ses is either a real credit pack or the one domain-slot
        // package — same "not the slot = a credit pack" convention the
        // original single modal used, robust to metadata shape (admins can
        // configure a pack's email count under either metadata.emails, the
        // key the live vendor seed data actually uses — see
        // the license server's pricing migration — or
        // metadata.credits, which SmtpRelayService::getPricing()'s offline
        // fallback uses; packageCredits() below reads either).
        creditPackages() {
            return (this.pricingPackages.addon_ses || [])
                .filter((p) => p.item_key !== 'ses_extra_domain')
                .slice()
                .sort((a, b) => (a.sort_order || 0) - (b.sort_order || 0));
        },
        slotPackage() {
            return (this.pricingPackages.addon_ses || []).find((p) => p.item_key === 'ses_extra_domain') || null;
        },
        packageCredits(pkg) {
            if (!pkg || !pkg.metadata) return 0;
            return Number(pkg.metadata.credits ?? pkg.metadata.emails ?? 0);
        },
        // Computed, not hardcoded to a specific item_key — flags whichever
        // credit pack currently has the lowest cost per 1,000 emails.
        bestCreditsKey() {
            const pkgs = this.creditPackages();
            if (!pkgs.length) return null;
            let best = pkgs[0];
            let bestRate = Infinity;
            pkgs.forEach((p) => {
                const credits = this.packageCredits(p);
                if (credits > 0) {
                    const rate = Number(p.price_usd) / (credits / 1000);
                    if (rate < bestRate) { bestRate = rate; best = p; }
                }
            });
            return best.item_key;
        },
        copyToClipboard(text, label = 'Text') {
            if (navigator && navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => {
                    MarbleSend.toast(label + ' copied to clipboard', 'success');
                }).catch(() => {
                    MarbleSend.toast(<?= json_encode(__('contacts.msg.failed_to_copy'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                });
            } else {
                const el = document.createElement('textarea');
                el.value = text;
                document.body.appendChild(el);
                el.select();
                document.execCommand('copy');
                document.body.removeChild(el);
                MarbleSend.toast(label + ' copied to clipboard', 'success');
            }
        },
    };
}
</script>
<script>
    function updatePreferences() {
        const L = <?= json_encode([
            'last_check' => __('settings.updates.last_check'),
            'never' => __('settings.updates.never_checked'),
            'saved' => __('settings.updates.saved'),
        ], JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        return {
            prefs: { auto_check: true, email_notify: true, last_check: null },
            loaded: false,
            busy: false,
            error: '',

            async load() {
                this.busy = true;
                this.error = '';
                try {
                    // Json::success() is not wrapped in an envelope: the response IS the payload.
                    this.prefs = await MarbleSend.apiFetch('/api/changelog/preferences');
                    this.loaded = true;
                } catch (e) {
                    this.error = e.message;
                } finally {
                    this.busy = false;
                }
            },

            async save(change) {
                this.busy = true;
                this.error = '';
                try {
                    this.prefs = await MarbleSend.apiFetch('/api/changelog/preferences', { method: 'POST', body: JSON.stringify(change) });
                    MarbleSend.toast(L.saved, 'success');
                } catch (e) {
                    this.error = e.message;
                    await this.load(); // put the checkboxes back to what the server really stores
                } finally {
                    this.busy = false;
                }
            },

            lastCheckText() {
                if (!this.prefs.last_check) { return L.never; }
                const d = new Date(this.prefs.last_check);
                return L.last_check.replace(':date', Number.isNaN(d.getTime()) ? this.prefs.last_check : d.toLocaleString());
            },
        };
    }
</script>
