<?php

/**
 * Settings → System: the switch that hides the "Powered by MarbleSend" attribution. Pro can flip it (POST
 * /api/settings/branding); on an edition without that, it is a disabled switch with the PRO badge that opens the upsell
 * modal. Not included in demo mode. Nothing is requested when the page loads.
 */

use App\Lib\Edition;
use App\Services\TransactionalEmailTheme;

$brandingCanHide = Edition::can('remove_branding');
$brandingHidden = $brandingCanHide && !TransactionalEmailTheme::showAttribution();
$brandingEsc = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
?>
<div id="settings-branding-card" class="p-6 rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4"
     <?php if ($brandingCanHide): ?>x-data="brandingToggle(<?= $brandingHidden ? 'true' : 'false' ?>)"<?php endif; ?>>
    <div class="min-w-0">
        <div class="flex items-center gap-2">
            <h2 class="text-base font-bold text-on-surface" id="settings-branding-label"><?= $brandingEsc(__('edition.branding.title')) ?></h2>
            <?php if (!$brandingCanHide): ?>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= $brandingEsc(__('edition.badge_pro')) ?></span>
            <?php endif; ?>
        </div>
        <p class="text-xs text-on-surface-variant mt-1 max-w-xl"><?= $brandingEsc(__('edition.branding.help')) ?></p>
    </div>
    <?php if ($brandingCanHide): ?>
    <div class="flex items-center gap-3 shrink-0">
        <svg x-show="busy" x-cloak class="animate-spin h-4 w-4 text-primary" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
        <button type="button" role="switch" :aria-checked="hidden ? 'true' : 'false'" aria-labelledby="settings-branding-label" @click="toggle()" :disabled="busy"
                :class="hidden ? 'bg-primary' : 'bg-surface-container-highest border border-outline-variant'"
                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors disabled:opacity-60">
            <span :class="hidden ? 'translate-x-5 rtl:-translate-x-5' : 'translate-x-1 rtl:-translate-x-1'" class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform"></span>
        </button>
    </div>
    <script>
        function brandingToggle(initialHidden) {
            return {
                hidden: initialHidden,
                busy: false,
                async toggle() {
                    if (this.busy) return;
                    const next = !this.hidden;
                    this.busy = true;
                    try {
                        await MarbleSend.apiFetch('/api/settings/branding', { method: 'POST', body: JSON.stringify({ hide_public_branding: next }) });
                        this.hidden = next;
                        MarbleSend.toast(next ? <?= json_encode(__('edition.branding.saved_hidden'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?> : <?= json_encode(__('edition.branding.saved_shown'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                    } catch (err) {
                        // The switch stays where it was.
                        MarbleSend.toast(err.message || <?= json_encode(__('common.error_generic'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                    } finally {
                        this.busy = false;
                    }
                },
            };
        }
    </script>
    <?php else: ?>
    <button type="button" role="switch" aria-checked="false" aria-disabled="true" aria-labelledby="settings-branding-label" data-pro-gate="remove_branding"
            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-surface-container-highest border border-outline-variant opacity-60 cursor-pointer">
        <span class="inline-block h-4 w-4 transform rounded-full bg-white translate-x-1 rtl:-translate-x-1"></span>
    </button>
    <?php endif; ?>
</div>
