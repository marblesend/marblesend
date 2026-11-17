<?php

/**
 * Upsell card for one Pro capability, rendered by the server. Expects `$capability` in scope (a key of
 * Edition::PRO_CAPABILITIES); the texts come from the keys `upsell.<capability>.title|body|point1|point2|point3`.
 * It makes no request: the buttons are plain links. It renders nothing when the capability is available, so a Pro
 * install never shows an upsell.
 */

use App\Lib\Edition;
use App\Lib\Url;

$upsellCapability = (string) ($capability ?? '');
if ($upsellCapability === '' || Edition::can($upsellCapability) || !in_array($upsellCapability, Edition::PRO_CAPABILITIES, true)) {
    return;
}
$upsellEsc = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$upsellTitleId = 'pro-card-title-' . $upsellCapability;
?>
<section class="rounded-xl border border-outline-variant bg-surface-container p-6 sm:p-8 flex flex-col gap-6 max-w-3xl w-full"
         data-pro-card="<?= $upsellEsc($upsellCapability) ?>" aria-labelledby="<?= $upsellEsc($upsellTitleId) ?>">
    <div class="flex items-start gap-4">
        <div class="w-11 h-11 shrink-0 rounded-lg bg-tertiary/10 border border-tertiary/40 text-tertiary flex items-center justify-center" aria-hidden="true">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        </div>
        <div class="min-w-0 flex flex-col gap-2">
            <span class="self-start px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= $upsellEsc(__('edition.badge_pro')) ?></span>
            <h2 id="<?= $upsellEsc($upsellTitleId) ?>" class="text-xl font-bold text-on-surface"><?= $upsellEsc(__('upsell.' . $upsellCapability . '.title')) ?></h2>
            <p class="text-sm text-on-surface-variant"><?= $upsellEsc(__('upsell.' . $upsellCapability . '.body')) ?></p>
        </div>
    </div>
    <ul class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm text-on-surface">
        <?php foreach (['point1', 'point2', 'point3'] as $upsellPoint): ?>
        <li class="flex items-start gap-2 rounded-lg bg-surface-container-low border border-outline-variant/60 px-3 py-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span><?= $upsellEsc(__('upsell.' . $upsellCapability . '.' . $upsellPoint)) ?></span>
        </li>
        <?php endforeach; ?>
    </ul>
    <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
        <a href="<?= $upsellEsc(Edition::UPGRADE_URL) ?>" target="_blank" rel="noopener"
           class="bg-primary hover:bg-primary/90 text-on-primary font-bold px-6 py-2.5 rounded-lg text-sm transition-all shadow-lg shadow-primary/20"><?= $upsellEsc(__('edition.upgrade_cta')) ?></a>
        <a href="<?= $upsellEsc(Url::to('/settings?tab=license')) ?>" class="text-sm font-bold text-primary hover:underline"><?= $upsellEsc(__('edition.activate_key')) ?></a>
        <span class="text-xs text-on-surface-variant"><?= $upsellEsc(__('edition.price_label', ['price' => Edition::PRO_PRICE_LABEL])) ?></span>
    </div>
</section>
