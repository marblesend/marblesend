<?php

/**
 * "Direct support" card with the end date of the support period and the two extension buttons (1 and 2 years).
 *
 * Shown only when a support end date is known: the last update check stored one (ReleaseWatcher::supportUntil()), or a
 * check made on the page reports one. Sales channels without a support end date (Envato, manual keys) never see it.
 * Support never limits updates, and extending it changes nothing about which versions the license covers. Its behaviour
 * lives in partials/support_renewal_script.php, which the including page loads once. Closed in demo mode by the includer.
 *
 * Every list of states is separate on purpose: idle (buttons), starting, waiting, done, and three kinds of failure
 * (try again, not available from this installation yet, this license cannot be extended).
 */

declare(strict_types=1);

$supportUntil = \App\Services\ReleaseWatcher::supportUntil();
$renewalState = $supportUntil === null ? null : ['until' => $supportUntil];
$renewalJson = json_encode($renewalState, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div id="support-renewal" x-data="supportRenewal(<?= htmlspecialchars($renewalJson, ENT_QUOTES, 'UTF-8') ?>)" x-show="shown" <?= $renewalState === null ? 'x-cloak' : '' ?>
     class="bg-surface-container border border-outline-variant rounded-xl overflow-hidden">
    <div class="px-6 md:px-8 py-5 flex flex-col gap-4">
        <template x-if="phase !== 'done'">
            <div class="flex flex-col gap-4">
                <p class="text-sm font-bold text-on-surface" x-text="T.title"></p>
                <p class="text-sm text-on-surface-variant leading-relaxed" x-text="bodyText()"></p>
            </div>
        </template>

        <!-- idle, starting, failed: the two buttons -->
        <template x-if="phase === 'idle' || phase === 'starting' || phase === 'error'">
            <div class="flex flex-col gap-3">
                <div class="flex flex-wrap gap-3">
                    <template x-for="years in availableYears()" :key="years">
                        <button type="button" @click="start(years)" :disabled="phase === 'starting'"
                                class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md disabled:opacity-50 disabled:cursor-not-allowed"
                                x-text="buttonLabel(years)"></button>
                    </template>
                </div>
                <p x-show="phase === 'starting'" class="text-xs text-on-surface-variant" x-text="T.starting"></p>
                <p x-show="priceNotice !== ''" class="text-sm text-on-surface" x-text="priceNotice"></p>
                <p x-show="phase === 'error'" class="text-sm text-error" x-text="T.error"></p>
                <p class="text-xs text-on-surface-variant leading-relaxed" x-text="T.note"></p>
            </div>
        </template>

        <!-- waiting for the payment, or it timed out -->
        <template x-if="phase === 'waiting' || phase === 'timeout'">
            <div class="flex flex-col gap-3">
                <p class="text-sm text-on-surface" x-text="phase === 'waiting' ? T.waiting : T.timeout"></p>
                <div class="flex flex-wrap items-center gap-4">
                    <a :href="checkoutUrl" target="_blank" rel="noopener" class="text-primary text-xs font-bold hover:underline" x-text="T.open_checkout"></a>
                    <button type="button" @click="phase = 'waiting'; startedAt = Date.now(); pollNow()"
                            class="rounded-lg border border-outline-variant bg-surface-container-high px-3 py-1.5 text-xs font-semibold text-on-surface hover:bg-surface-bright" x-text="T.check_now"></button>
                </div>
            </div>
        </template>

        <!-- paid and applied -->
        <template x-if="phase === 'done'">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-on-surface" x-text="doneText()"></p>
            </div>
        </template>

        <!-- cannot be offered from here -->
        <template x-if="phase === 'unavailable' || phase === 'unsupported'">
            <div class="flex flex-col gap-3">
                <p class="text-sm text-on-surface-variant leading-relaxed" x-text="phase === 'unavailable' ? T.unavailable : T.unsupported"></p>
                <div>
                    <button type="button" @click="phase = 'idle'; refreshOffers()"
                            class="rounded-lg border border-outline-variant bg-surface-container-high px-3 py-1.5 text-xs font-semibold text-on-surface hover:bg-surface-bright" x-text="T.retry"></button>
                </div>
            </div>
        </template>
    </div>
</div>
