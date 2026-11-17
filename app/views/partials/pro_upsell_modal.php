<?php

/**
 * The one upsell modal of the admin shell. Any element with `data-pro-gate="<capability>"` opens it for that
 * capability; nothing is requested from the server (the texts of every capability are embedded once as JSON).
 * Esc or a click on the backdrop closes it and the focus returns to the element that opened it. Rendered only when the
 * effective edition is Community.
 */

use App\Lib\Edition;
use App\Lib\Url;

if (!Edition::isCommunity()) {
    return;
}
$modalTexts = [];
foreach (Edition::PRO_CAPABILITIES as $modalCapability) {
    $modalTexts[$modalCapability] = [
        'title' => __('upsell.' . $modalCapability . '.title'),
        'body' => __('upsell.' . $modalCapability . '.body'),
        'points' => [
            __('upsell.' . $modalCapability . '.point1'),
            __('upsell.' . $modalCapability . '.point2'),
            __('upsell.' . $modalCapability . '.point3'),
        ],
    ];
}
$modalEsc = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
?>
<script type="application/json" id="pro-upsell-data"><?= json_encode($modalTexts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
<div x-data="proUpsellModal()" x-show="open" x-cloak
     @click.document="onDocumentClick($event)" @keydown.escape.window="close()"
     @click.self="close()"
     class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
    <div x-ref="panel" role="dialog" aria-modal="true" :aria-labelledby="'pro-modal-title'" @keydown.tab="trap($event)"
         class="w-full max-w-[560px] max-h-full overflow-y-auto rounded-xl border border-outline-variant bg-surface-container p-6 flex flex-col gap-5 shadow-2xl">
        <div class="flex items-start justify-between gap-4">
            <div class="flex flex-col gap-2 min-w-0">
                <span class="self-start px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= $modalEsc(__('edition.badge_pro')) ?></span>
                <h2 id="pro-modal-title" class="text-lg font-bold text-on-surface" x-text="current.title"></h2>
            </div>
            <button type="button" @click="close()" x-ref="closeBtn" aria-label="<?= $modalEsc(__('edition.close')) ?>"
                    class="shrink-0 p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-variant hover:text-on-surface transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <p class="text-sm text-on-surface-variant" x-text="current.body"></p>
        <ul class="flex flex-col gap-2 text-sm text-on-surface">
            <template x-for="point in current.points" :key="point">
                <li class="flex items-start gap-2">
                    <svg class="w-4 h-4 shrink-0 mt-0.5 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span x-text="point"></span>
                </li>
            </template>
        </ul>
        <div class="flex flex-wrap items-center gap-x-5 gap-y-3 pt-1">
            <a href="<?= $modalEsc(Edition::UPGRADE_URL) ?>" target="_blank" rel="noopener"
               class="bg-primary hover:bg-primary/90 text-on-primary font-bold px-6 py-2.5 rounded-lg text-sm transition-all shadow-lg shadow-primary/20"><?= $modalEsc(__('edition.get_pro')) ?></a>
            <a href="<?= $modalEsc(Url::to('/settings?tab=license')) ?>" class="text-sm font-bold text-primary hover:underline"><?= $modalEsc(__('edition.have_key')) ?></a>
            <span class="text-xs text-on-surface-variant"><?= $modalEsc(__('edition.price_label', ['price' => Edition::PRO_PRICE_LABEL])) ?></span>
        </div>
    </div>
</div>
<script>
    function proUpsellModal() {
        return {
            open: false,
            texts: {},
            current: { title: '', body: '', points: [] },
            trigger: null,
            init() {
                const holder = document.getElementById('pro-upsell-data');
                try { this.texts = holder ? JSON.parse(holder.textContent) : {}; } catch (e) { this.texts = {}; }
            },
            onDocumentClick(event) {
                const target = event.target instanceof Element ? event.target.closest('[data-pro-gate]') : null;
                if (!target) return;
                const capability = target.getAttribute('data-pro-gate');
                if (!this.texts[capability]) return;
                event.preventDefault();
                event.stopPropagation();
                this.trigger = target;
                this.current = this.texts[capability];
                this.open = true;
                this.$nextTick(() => { if (this.$refs.closeBtn) this.$refs.closeBtn.focus(); });
            },
            close() {
                if (!this.open) return;
                this.open = false;
                if (this.trigger && typeof this.trigger.focus === 'function') this.trigger.focus();
                this.trigger = null;
            },
            trap(event) {
                const nodes = Array.from(this.$refs.panel.querySelectorAll('a[href], button:not([disabled])'));
                if (nodes.length === 0) return;
                const first = nodes[0];
                const last = nodes[nodes.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            },
        };
    }
</script>
