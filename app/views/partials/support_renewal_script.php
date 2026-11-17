<?php

/**
 * Behaviour of the direct-support card (partials/support_renewal.php). Include this ONCE per page,
 * outside any <template>: scripts inside a template are never run.
 *
 * The block asks the install's own API to start the checkout (POST /api/license/renewal/checkout), opens the
 * returned hosted checkout in a new tab, and polls until the payment was applied. Two window events connect it to
 * the page around it:
 *  - ms:update-check (listened to): a "Check for updates" result, so the card follows the support date it reports;
 *  - ms:renewal-complete (dispatched): the refreshed check result after a paid extension, so the page shows it without
 *    a reload.
 * Prices come from the License Server through the install; nothing about the amount is decided here.
 */

declare(strict_types=1);

$renewalFlags = JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$renewalText = [
    'title' => __('settings.license.renewal.title'),
    'body' => __('settings.license.renewal.body'),
    'extend_1' => __('settings.license.renewal.extend_1y'),
    'extend_2' => __('settings.license.renewal.extend_2y'),
    'button' => __('settings.license.renewal.button_price'),
    'note' => __('settings.license.renewal.note'),
    'starting' => __('settings.license.renewal.starting'),
    'waiting' => __('settings.license.renewal.waiting'),
    'open_checkout' => __('settings.license.renewal.open_checkout'),
    'check_now' => __('settings.license.renewal.check_now'),
    'done' => __('settings.license.renewal.done'),
    'done_nodate' => __('settings.license.renewal.done_nodate'),
    'error' => __('settings.license.renewal.error'),
    'retry' => __('settings.license.renewal.retry'),
    'unavailable' => __('settings.license.renewal.unavailable'),
    'unsupported' => __('settings.license.renewal.not_available'),
    'timeout' => __('settings.license.renewal.timeout'),
    'price_changed' => __('settings.license.renewal.price_changed'),
];
?>
<script>
    window.__supportRenewalText = <?= json_encode($renewalText, $renewalFlags) ?>;

    window.supportRenewal = function (initial) {
        const T = window.__supportRenewalText || {};
        const fill = (text, params) => Object.keys(params || {}).reduce((acc, key) => acc.split(':' + key).join(params[key] == null ? '' : String(params[key])), text || '');
        const dateText = (iso) => {
            if (!iso) { return ''; }
            const d = new Date(iso);
            return isNaN(d.getTime()) ? '' : d.toLocaleDateString(undefined, { year: 'numeric', month: 'long', day: 'numeric' });
        };

        return {
            T,
            shown: !!initial,
            until: initial ? initial.until : null,
            offers: [],
            // true once the price list was read (it can then be empty: nothing to buy), false while unknown or unreadable
            offersLoaded: false,
            priceNotice: '',
            // idle | starting | waiting | done | error | unavailable | unsupported | timeout
            phase: 'idle',
            checkoutUrl: '',
            ref: '',
            newUntil: null,
            timer: null,
            startedAt: 0,
            busy: false,

            init() {
                if (this.shown) {
                    this.refreshOffers();
                }
                window.addEventListener('ms:update-check', (e) => this.onCheck(e.detail));
                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden && this.phase === 'waiting') { this.pollNow(); }
                });
            },

            // A check result decides whether the card is shown: it is, exactly when the result carries a support end date.
            // While a payment is being made or just applied the card stays as it is.
            onCheck(result) {
                if (!result || result.error) { return; }
                if (result.support_access_until) {
                    this.shown = true;
                    this.until = result.support_access_until;
                    if (this.offers.length === 0) { this.refreshOffers(); }
                } else if (this.phase !== 'done' && this.phase !== 'waiting') {
                    this.shown = false;
                }
            },

            // Reads the vendor's current price list. A failed read leaves the buttons without a price (the checkout names the
            // price itself); a list that is read but empty means there is nothing to buy right now.
            async loadOffers() {
                try {
                    const res = await MarbleSend.apiFetch('/api/license/renewal/pricing');
                    this.offers = Array.isArray(res.offers) ? res.offers : [];
                    this.offersLoaded = true;
                } catch (e) {
                    this.offers = [];
                    this.offersLoaded = false;
                }
            },

            async refreshOffers() {
                await this.loadOffers();
                if (this.offersLoaded && this.offers.length === 0 && this.phase === 'idle') { this.phase = 'unavailable'; }
            },

            // Only the terms the vendor offers. While the list is unknown, both are shown without a price.
            availableYears() {
                return this.offersLoaded ? this.offers.map((o) => o.years) : [1, 2];
            },

            priceText(years) {
                const offer = this.offers.find((o) => o.years === years);
                if (!offer) { return ''; }
                return '$' + Number(offer.price_usd).toFixed(2).replace(/\.00$/, '');
            },

            buttonLabel(years) {
                const label = years === 2 ? T.extend_2 : T.extend_1;
                const price = this.priceText(years);
                return price ? fill(T.button, { label, price }) : label;
            },

            bodyText() {
                return fill(T.body, { date: dateText(this.until) });
            },

            doneText() {
                const date = dateText(this.newUntil);
                return date ? fill(T.done, { date }) : T.done_nodate;
            },

            busyNow() { return this.phase === 'starting' || this.phase === 'waiting'; },

            async start(years) {
                if (this.busyNow()) { return; }
                this.priceNotice = '';
                const shown = this.priceText(years);
                this.phase = 'starting';
                // Ask for the price once more right now. If it is not the one on the button, show the new one and let the buyer
                // press again: the checkout must never open on a price the buyer has not seen.
                await this.loadOffers();
                if (this.offersLoaded && this.offers.length === 0) { this.phase = 'unavailable'; return; }
                const current = this.priceText(years);
                if (this.offersLoaded && current === '') { this.phase = 'idle'; return; }
                if (shown !== '' && current !== '' && shown !== current) {
                    this.priceNotice = fill(T.price_changed, { price: current });
                    this.phase = 'idle';
                    return;
                }
                try {
                    const res = await MarbleSend.apiFetch('/api/license/renewal/checkout', { method: 'POST', body: JSON.stringify({ years }) });
                    this.checkoutUrl = res.checkout_url;
                    this.ref = res.checkout_ref;
                    window.open(res.checkout_url, '_blank', 'noopener');
                    this.phase = 'waiting';
                    this.startedAt = Date.now();
                    this.schedule();
                } catch (err) {
                    if (err && err.code === 'RENEWAL_UNAVAILABLE') { this.phase = 'unavailable'; }
                    else if (err && err.code === 'RENEWAL_NOT_AVAILABLE') { this.phase = 'unsupported'; }
                    else { this.phase = 'error'; }
                }
            },

            // A card payment on the hosted checkout routinely takes longer than a minute: poll fast at first, slower later,
            // stop after about 30 minutes, and check at once when the buyer comes back to this tab.
            schedule() {
                clearTimeout(this.timer);
                const elapsed = Date.now() - this.startedAt;
                if (elapsed > 30 * 60 * 1000) { this.phase = 'timeout'; return; }
                this.timer = setTimeout(() => this.poll(), elapsed < 120000 ? 3000 : 10000);
            },

            pollNow() {
                clearTimeout(this.timer);
                this.poll();
            },

            async poll() {
                if (this.busy || this.phase !== 'waiting') { return; }
                this.busy = true;
                let completed = null;
                try {
                    const res = await MarbleSend.apiFetch('/api/license/renewal/checkout/' + encodeURIComponent(this.ref));
                    if (res && res.status === 'completed') { completed = res; }
                } catch (e) {
                    // a hiccup while waiting is not an error: keep waiting
                } finally {
                    this.busy = false;
                }
                if (completed) { await this.finish(completed); return; }
                this.schedule();
            },

            async finish(res) {
                clearTimeout(this.timer);
                this.newUntil = res.support_access_until || null;
                if (this.newUntil) { this.until = this.newUntil; }
                this.phase = 'done';
                try {
                    // Same call as "Check for updates": it also refreshes the support date this install keeps.
                    const info = await MarbleSend.apiFetch('/api/license/check-update');
                    window.dispatchEvent(new CustomEvent('ms:renewal-complete', { detail: info }));
                } catch (e) {
                    // the extension is applied either way; the next check shows it
                }
            },
        };
    };
</script>
