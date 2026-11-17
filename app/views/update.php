<?php
/**
 * Update page (/update, session-only): replaces the program files with the announced release.
 *
 * The page walks through four steps (confirm, download and check, install, finish). Everything it knows comes from
 * GET /api/update/status; the steps are the POST /api/update/* calls. Three list-like states are separate on purpose:
 * loading, error + retry, and "nothing to update" (empty). While the files are replaced the site answers with a
 * "being updated" page, so this page keeps the token it is handed and asks for the outcome itself.
 *
 * Expected variables from UpdateController::index(): $activeNav, $pageTitle, $contentView.
 */
$e = static fn (string $key, array $params = []): string => htmlspecialchars(__($key, $params), ENT_QUOTES, 'UTF-8');
$flags = JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$labels = [
    'ready_title' => __('update.ready.title'),
    'ready_installed' => __('update.ready.installed'),
    'done_text' => __('update.done.text'),
    'done_counts' => __('update.done.counts'),
    'requirement_extension' => __('update.blocked.environment_missing_extension'),
    'lost' => __('update.lost.text'),
    'timeout' => __('update.error.taken_back'),
    'generic' => __('update.error.generic'),
    'upgrade_title' => __('update.edition.title'),
];
$changelogUrl = \App\Lib\Url::to('/changelog');
$recoverUrl = \App\Lib\Url::to('/recover.php');
$dashboardUrl = \App\Lib\Url::to('/dashboard');
$inputClass = 'w-full bg-surface-container-lowest border border-outline-variant/70 rounded-lg px-3.5 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none';
$primaryButton = 'px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md disabled:opacity-50 disabled:cursor-not-allowed';
$secondaryButton = 'rounded-lg border border-outline-variant bg-surface-container-high px-4 py-2 text-sm font-semibold text-on-surface hover:bg-surface-bright disabled:cursor-not-allowed disabled:opacity-60';
?>
<div x-data="updatePage()" x-init="init()" class="flex flex-col gap-6 max-w-4xl mx-auto">
    <div>
        <h1 class="text-3xl font-bold font-display text-on-surface tracking-tight"><?= $e('update.title') ?></h1>
        <p class="mt-2 text-sm text-on-surface-variant"><?= $e('update.subtitle') ?></p>
    </div>

    <!-- loading -->
    <template x-if="phase === 'loading'">
        <div class="flex flex-col items-center gap-3 py-16 text-center text-on-surface-variant">
            <svg class="h-8 w-8 animate-spin text-primary" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <p class="text-sm"><?= $e('update.loading') ?></p>
        </div>
    </template>

    <!-- error + retry -->
    <template x-if="phase === 'error'">
        <div class="rounded-lg border border-error/40 bg-error-container/20 p-5">
            <p class="font-semibold text-error"><?= $e('update.error.load') ?></p>
            <p class="mt-1 text-sm text-on-surface-variant" x-text="loadError"></p>
            <button type="button" @click="load()" class="mt-4 <?= $secondaryButton ?>"><?= $e('update.retry') ?></button>
        </div>
    </template>

    <!-- empty: nothing to update -->
    <template x-if="phase === 'uptodate'">
        <div class="flex flex-col items-center gap-3 py-16 text-center text-on-surface-variant">
            <svg class="h-12 w-12 text-primary opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-base font-semibold text-on-surface" x-show="!status.community_unregistered"><?= $e('update.up_to_date.title') ?></p>
            <p class="text-sm" x-text="upToDateText()"></p>
            <div class="mt-2 flex flex-wrap justify-center gap-3">
                <?php if (!\App\Lib\DemoMode::enabled()): ?>
                <button type="button" x-show="status.community_unregistered" x-cloak @click="connectCommunity()" :disabled="checking" class="<?= $primaryButton ?>"><?= $e('edition.connect.button') ?></button>
                <?php endif; ?>
                <button type="button" x-show="!status.community_unregistered" @click="checkAgain()" :disabled="checking" class="<?= $secondaryButton ?>">
                    <span x-text="checking ? <?= htmlspecialchars(json_encode(__('update.checking'), $flags), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('update.check_again'), $flags), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
                <a href="<?= htmlspecialchars($changelogUrl, ENT_QUOTES, 'UTF-8') ?>" class="<?= $secondaryButton ?>"><?= $e('update.view_changelog') ?></a>
            </div>
        </div>
    </template>

    <!-- an update exists but cannot be installed from here -->
    <template x-if="phase === 'blocked'">
        <section class="rounded-xl border border-outline-variant/60 bg-surface-container p-6 flex flex-col gap-4">
            <h2 class="text-lg font-bold font-display text-on-surface" x-text="readyTitle()"></h2>
            <p class="text-sm font-semibold text-on-surface"><?= $e('update.blocked.title') ?></p>
            <template x-for="b in status.blockers" :key="b">
                <div class="rounded-lg border border-outline-variant bg-surface-container-high px-4 py-3 text-sm text-on-surface-variant">
                    <p x-text="blockerText(b)"></p>
                    <template x-if="b === 'recovery_key_missing'">
                        <code dir="ltr" class="mt-3 block break-all select-all rounded-lg bg-surface-container-lowest px-3 py-2 font-mono text-xs text-on-surface" x-text="suggestedLine"></code>
                    </template>
                    <template x-if="b === 'unfinished_update'">
                        <a href="<?= htmlspecialchars($recoverUrl, ENT_QUOTES, 'UTF-8') ?>" class="mt-3 inline-block text-sm font-bold text-primary hover:underline"><?= $e('update.blocked.recovery_link') ?></a>
                    </template>
                </div>
            </template>
            <a href="<?= htmlspecialchars($changelogUrl, ENT_QUOTES, 'UTF-8') ?>" class="text-sm font-bold text-primary hover:underline"><?= $e('update.view_changelog') ?></a>
        </section>
    </template>

    <!-- ready / working -->
    <template x-if="phase === 'ready' || phase === 'working'">
        <div class="grid gap-4 md:grid-cols-2">
            <section class="rounded-xl border border-outline-variant/60 bg-surface-container p-6 flex flex-col gap-4">
                <div>
                    <h2 class="text-lg font-bold font-display text-on-surface" x-text="readyTitle()"></h2>
                    <p class="mt-1 text-xs text-on-surface-variant" x-text="installedText()"></p>
                </div>
                <p x-show="status.latest.security" class="rounded-lg border border-error/40 bg-error-container/20 px-3 py-2 text-sm font-semibold text-error"><?= $e('update.ready.security') ?></p>
                <a href="<?= htmlspecialchars($changelogUrl, ENT_QUOTES, 'UTF-8') ?>" :href="'<?= htmlspecialchars($changelogUrl, ENT_QUOTES, 'UTF-8') ?>#v' + status.latest.version"
                   class="text-sm font-bold text-primary hover:underline"><?= $e('update.ready.notes') ?></a>
                <div>
                    <p class="text-sm font-bold text-on-surface"><?= $e('update.what_happens.title') ?></p>
                    <ol class="mt-2 list-decimal ps-5 text-sm text-on-surface-variant flex flex-col gap-2">
                        <li><?= $e('update.what_happens.1') ?></li>
                        <li><?= $e('update.what_happens.2') ?></li>
                        <li><?= $e('update.what_happens.3') ?></li>
                        <li><?= $e('update.what_happens.4') ?></li>
                    </ol>
                </div>
            </section>

            <section class="rounded-xl border border-outline-variant/60 bg-surface-container p-6 flex flex-col gap-5" aria-live="polite">
                <ol class="flex flex-col gap-3">
                    <template x-for="(s, i) in steps" :key="s.id">
                        <li class="flex items-center gap-3">
                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full text-xs font-bold"
                                  :class="stepIndex() > i ? 'bg-secondary/20 text-secondary' : (stepIndex() === i ? 'bg-primary text-on-primary' : 'bg-surface-container-highest text-on-surface-variant')"
                                  x-text="stepIndex() > i ? '✓' : i + 1"></span>
                            <span class="text-sm" :class="stepIndex() === i ? 'font-semibold text-on-surface' : 'text-on-surface-variant'" x-text="s.label"></span>
                        </li>
                    </template>
                </ol>

                <p x-show="error" class="rounded-lg border border-error/40 bg-error-container/20 px-3 py-2 text-sm text-error" role="alert" x-text="error"></p>

                <!-- step 1: confirm -->
                <form x-show="step === 'confirm'" @submit.prevent="confirm()" class="flex flex-col gap-3">
                    <input type="text" autocomplete="username" hidden aria-hidden="true">
                    <label class="flex flex-col gap-1 text-sm font-semibold text-on-surface">
                        <span><?= $e('update.confirm.password') ?></span>
                        <input type="password" x-model="password" required autocomplete="current-password" class="<?= $inputClass ?>">
                    </label>
                    <label x-show="status.two_factor" class="flex flex-col gap-1 text-sm font-semibold text-on-surface">
                        <span><?= $e('update.confirm.code') ?></span>
                        <input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="24" x-model="code" :required="status.two_factor" class="<?= $inputClass ?>">
                    </label>
                    <button type="submit" :disabled="busy" class="self-start <?= $primaryButton ?>"><?= $e('update.confirm.button') ?></button>
                </form>

                <!-- step 2: download and check -->
                <div x-show="step === 'prepare'" class="flex flex-col gap-3">
                    <button type="button" @click="prepare()" :disabled="busy" class="self-start <?= $primaryButton ?>">
                        <span x-text="busy ? <?= htmlspecialchars(json_encode(__('update.prepare.working'), $flags), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('update.prepare.button'), $flags), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>
                </div>

                <!-- step 3: install -->
                <div x-show="step === 'apply'" class="flex flex-col gap-4">
                    <div class="rounded-lg border border-outline-variant bg-surface-container-high p-4 text-sm text-on-surface-variant flex flex-col gap-2">
                        <p class="font-bold text-on-surface"><?= $e('update.recovery.title') ?></p>
                        <p><?= $e('update.recovery.text') ?></p>
                        <p class="text-xs font-semibold text-on-surface"><?= $e('update.recovery.url') ?></p>
                        <code dir="ltr" class="block break-all select-all rounded bg-surface-container-lowest px-2 py-1 font-mono text-xs text-on-surface" x-text="recovery.url"></code>
                        <p class="text-xs font-semibold text-on-surface"><?= $e('update.recovery.key') ?></p>
                        <code dir="ltr" class="block break-all select-all rounded bg-surface-container-lowest px-2 py-1 font-mono text-xs text-on-surface" x-text="recovery.key"></code>
                    </div>
                    <div x-show="needsBackup()" class="rounded-lg border border-tertiary/40 bg-tertiary/10 p-4 text-sm text-on-surface flex flex-col gap-3">
                        <p><?= $e('update.backup.warning') ?></p>
                        <label class="flex items-start gap-2 font-semibold">
                            <input type="checkbox" x-model="backupConfirmed" class="mt-0.5 rounded text-primary focus:ring-0">
                            <span><?= $e('update.backup.confirm') ?></span>
                        </label>
                    </div>
                    <button type="button" @click="apply()" :disabled="busy || (needsBackup() && !backupConfirmed)" class="self-start <?= $primaryButton ?>"><?= $e('update.apply.button') ?></button>
                </div>

                <!-- step 4: finishing -->
                <div x-show="step === 'finish'" class="flex items-start gap-3 text-sm text-on-surface-variant">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 animate-spin text-primary" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <p x-text="finishingText"></p>
                </div>

                <button type="button" x-show="step === 'prepare' || step === 'apply'" @click="cancel()" :disabled="busy" class="self-start text-xs font-semibold text-on-surface-variant hover:text-on-surface hover:underline"><?= $e('update.cancel') ?></button>
            </section>
        </div>
    </template>

    <!-- finished -->
    <template x-if="phase === 'done'">
        <section class="rounded-xl border border-secondary/40 bg-secondary/10 p-6 flex flex-col gap-4" role="status">
            <h2 class="text-lg font-bold font-display text-on-surface"><?= $e('update.done.title') ?></h2>
            <p class="text-sm text-on-surface" x-text="doneText()"></p>
            <p x-show="report" class="text-sm text-on-surface-variant" x-text="countsText()"></p>
            <div x-show="report && report.modified_count > 0" class="rounded-lg border border-outline-variant bg-surface-container-high p-4 text-sm text-on-surface-variant flex flex-col gap-2">
                <p class="font-semibold text-on-surface" x-text="modifiedText()"></p>
                <ul dir="ltr" class="list-disc ps-5 font-mono text-xs break-all">
                    <template x-for="f in (report ? report.modified : [])" :key="f"><li x-text="f"></li></template>
                </ul>
            </div>
            <p x-show="warnings.length > 0" class="text-sm text-on-surface-variant"><?= $e('update.done.warnings') ?></p>
            <a href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>" class="self-start <?= $primaryButton ?>"><?= $e('update.done.open') ?></a>
        </section>
    </template>

    <!-- not installed -->
    <template x-if="phase === 'failed'">
        <section class="rounded-xl border border-error/40 bg-error-container/20 p-6 flex flex-col gap-3" role="alert">
            <h2 class="text-lg font-bold font-display text-error"><?= $e('update.failed.title') ?></h2>
            <p class="text-sm text-on-surface" x-text="failure.message"></p>
            <p x-show="failure.rolledBack" class="text-sm font-semibold text-on-surface"><?= $e('update.failed.rolled_back') ?></p>
            <p x-show="failure.rolledBack === false" class="text-sm font-semibold text-error"><?= $e('update.failed.not_restored') ?></p>
            <p x-show="failure.databaseChanged" class="text-sm text-on-surface-variant"><?= $e('update.failed.db_changed') ?></p>
            <div class="flex flex-wrap gap-3">
                <button type="button" x-show="failure.rolledBack !== false" @click="load()" class="<?= $secondaryButton ?>"><?= $e('update.failed.try_again') ?></button>
                <a x-show="failure.rolledBack === false" href="<?= htmlspecialchars($recoverUrl, ENT_QUOTES, 'UTF-8') ?>" class="<?= $primaryButton ?>"><?= $e('update.blocked.recovery_link') ?></a>
            </div>
        </section>
    </template>

    <!-- the answer to apply never arrived -->
    <template x-if="phase === 'lost'">
        <section class="rounded-xl border border-tertiary/40 bg-tertiary/10 p-6 flex flex-col gap-3" role="alert">
            <p class="text-sm text-on-surface" x-text="lostText"></p>
            <a href="<?= htmlspecialchars($recoverUrl, ENT_QUOTES, 'UTF-8') ?>" class="self-start text-sm font-bold text-primary hover:underline"><?= $e('update.blocked.recovery_link') ?></a>
        </section>
    </template>

    <div class="rounded-lg border border-outline-variant bg-surface-container-high p-4 text-xs text-on-surface-variant" x-show="status && status.last && phase !== 'done'">
        <p class="font-semibold text-on-surface" x-text="lastText()"></p>
    </div>
</div>

<script>
    window.__updateLabels = <?= json_encode($labels, $flags) ?>;
    window.__updateText = <?= json_encode([
        'blocked' => [
            'update_policy' => __('update.blocked.update_policy'),
            'major_not_covered' => __('update.blocked.major_not_covered'),
            'recovery_key_missing' => __('update.blocked.recovery_key_missing'),
            'environment_disabled' => __('update.blocked.environment_disabled'),
            'environment_missing_extension' => __('update.blocked.environment_missing_extension'),
            'unfinished_update' => __('update.blocked.unfinished_update'),
            'downgrade_not_allowed' => __('update.blocked.downgrade_not_allowed'),
        ],
        'edition' => [
            'manual_upgrade' => __('update.edition.manual_upgrade'),
            'pro_release_pending' => __('update.blocked.pro_release_pending'),
            'connect_first' => __('update.community.connect_first'),
            'connect_failed' => __('edition.register.domain_proof_failed'),
        ],
        'steps' => [
            'confirm' => __('update.step.confirm'),
            'prepare' => __('update.step.prepare'),
            'apply' => __('update.step.apply'),
            'finish' => __('update.step.finish'),
        ],
        'finishing' => __('update.finishing'),
        'applying' => __('update.apply.working'),
        'up_to_date' => __('update.up_to_date.text'),
        'modified' => __('update.done.modified'),
        'last' => [
            'success' => __('update.last.success'),
            'rolled_back' => __('update.last.rolled_back'),
            'rollback_failed' => __('update.last.rollback_failed'),
        ],
    ], $flags) ?>;

    function updatePage() {
        const L = window.__updateLabels;
        const T = window.__updateText;
        const fill = (template, values) => Object.keys(values).reduce((s, k) => s.split(':' + k).join(values[k]), template);

        return {
            phase: 'loading',
            loadError: '',
            status: null,
            step: 'confirm',
            busy: false,
            checking: false,
            error: '',
            password: '',
            code: '',
            backupConfirmed: false,
            recovery: { url: '', key: '' },
            report: null,
            warnings: [],
            failure: { message: '', rolledBack: null, databaseChanged: false },
            finishingText: '',
            lostText: '',
            suggestedLine: '',
            steps: [
                { id: 'confirm', label: T.steps.confirm },
                { id: 'prepare', label: T.steps.prepare },
                { id: 'apply', label: T.steps.apply },
                { id: 'finish', label: T.steps.finish },
            ],

            init() {
                const bytes = new Uint8Array(32);
                window.crypto.getRandomValues(bytes);
                const key = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
                this.suggestedLine = "'RECOVERY_TOKEN' => '" + key + "',";
                return this.load();
            },

            async load() {
                this.phase = 'loading';
                this.loadError = '';
                this.error = '';
                try {
                    this.status = await MarbleSend.apiFetch('/api/update/status');
                } catch (e) {
                    this.loadError = e.message;
                    this.phase = 'error';
                    return;
                }
                if (!this.status.update_available) { this.phase = 'uptodate'; return; }
                if (!this.status.can_update) { this.phase = 'blocked'; return; }
                this.step = 'confirm';
                this.backupConfirmed = false;
                this.phase = 'ready';
            },

            async checkAgain() {
                this.checking = true;
                try { await MarbleSend.apiFetch('/api/license/check-update'); } catch (e) { /* the status below says what is known */ }
                this.checking = false;
                await this.load();
            },

            stepIndex() { return ['confirm', 'prepare', 'apply', 'finish'].indexOf(this.step); },
            readyTitle() { return this.status.edition_upgrade ? L.upgrade_title : fill(L.ready_title, { version: this.status.latest ? this.status.latest.version : '' }); },
            installedText() { return fill(L.ready_installed, { version: this.status.installed }); },
            upToDateText() {
                if (this.status.community_unregistered) { return T.edition.connect_first; }
                if (this.status.pro_release_pending) { return T.edition.pro_release_pending; }
                return fill(T.up_to_date, { version: this.status.installed });
            },
            // Connect is the admin's own act; until then this page has asked the vendor nothing.
            async connectCommunity() {
                this.checking = true;
                try { await MarbleSend.apiFetch('/api/license/register-community', { method: 'POST', body: JSON.stringify({}) }); } catch (e) { MarbleSend.toast(e.message || T.edition.connect_failed, 'error'); }
                this.checking = false;
                await this.load();
            },
            needsBackup() { return !!(this.status && this.status.staged && this.status.staged.migrations.length > 0); },

            blockerText(code) {
                if (code === 'update_policy' && this.status.edition_upgrade) { return T.edition.manual_upgrade; }
                if (code === 'update_policy') { return fill(T.blocked.update_policy, { version: this.status.latest.version }); }
                if (code === 'major_not_covered') { return fill(T.blocked.major_not_covered, { version: this.status.latest.version }); }
                if (code === 'environment_missing_extension') { return fill(T.blocked.environment_missing_extension, { name: this.status.environment ? this.status.environment.detail : '' }); }
                return T.blocked[code] || T.blocked[code.replace(/^environment_/, 'environment_')] || L.generic;
            },

            lastText() {
                const l = this.status && this.status.last;
                if (!l) { return ''; }
                return fill(T.last[l.outcome] || T.last.rolled_back, { version: l.to, date: String(l.at || '').slice(0, 10) });
            },

            async confirm() {
                await this.run(async () => {
                    const r = await MarbleSend.apiFetch('/api/update/confirm', { method: 'POST', body: JSON.stringify({ password: this.password, code: this.code }) });
                    this.password = '';
                    this.code = '';
                    this.recovery = r.recovery;
                    this.step = this.status.staged ? 'apply' : 'prepare';
                });
            },

            async prepare() {
                await this.run(async () => {
                    await MarbleSend.apiFetch('/api/update/prepare', { method: 'POST', body: JSON.stringify({}) });
                    this.status = await MarbleSend.apiFetch('/api/update/status');
                    this.step = 'apply';
                });
            },

            async cancel() {
                await this.run(async () => {
                    await MarbleSend.apiFetch('/api/update/cancel', { method: 'POST', body: JSON.stringify({}) });
                    await this.load();
                });
            },

            async apply() {
                this.error = '';
                this.busy = true;
                this.step = 'finish';
                this.finishingText = T.applying;
                let response;
                try {
                    response = await MarbleSend.apiFetch('/api/update/apply', { method: 'POST', body: JSON.stringify({ backup_confirmed: this.backupConfirmed }) });
                } catch (e) {
                    this.busy = false;
                    if (e.status === undefined) {
                        // No answer at all: the connection broke while the site was being closed. Nothing more can be known here.
                        this.lostText = L.lost;
                        this.phase = 'lost';
                        return;
                    }
                    this.step = 'apply';
                    this.error = e.message;
                    if (e.details && e.details.rolled_back === false) { this.fail(e.message, false, false); }
                    return;
                }
                this.report = response.report;
                if (response.finalize) { this.handleFinal(response.finalize); return; }
                await this.finishHere(response.token);
            },

            // The server could not ask itself to finish; this page does, with the token it was handed.
            async finishHere(token) {
                this.finishingText = T.finishing;
                const raw = async (method, path) => {
                    const res = await fetch(MarbleSend.url(path), { method, headers: { 'X-Maintenance-Bypass': token, 'Content-Type': 'application/json' }, body: method === 'POST' ? '{}' : undefined });
                    let body = null;
                    try { body = await res.json(); } catch (e) { /* not JSON */ }
                    return { status: res.status, body };
                };
                try {
                    const first = await raw('POST', '/api/update/finalize');
                    if (first.body && first.body.code !== 'busy') { this.handleFinal(first.body); return; }
                    for (let i = 0; i < 120; i++) {
                        await new Promise((r) => setTimeout(r, 2000));
                        const p = await raw('GET', '/api/update/progress');
                        if (p.status === 404) { break; }
                        if (p.body && p.body.phase === 'finalized') { break; }
                        if (p.body && (p.body.phase === 'rolled_back' || p.body.phase === 'rollback_failed')) {
                            this.fail(L.timeout, p.body.phase === 'rolled_back', false);
                            return;
                        }
                    }
                    await this.confirmOutcome();
                } catch (e) {
                    this.lostText = L.lost;
                    this.phase = 'lost';
                }
            },

            // The site is open again: whatever is installed now is the outcome.
            async confirmOutcome() {
                const target = this.status.latest.version;
                try {
                    const now = await MarbleSend.apiFetch('/api/update/status');
                    if (now.installed === target) { this.phase = 'done'; return; }
                    this.fail(L.timeout, true, false);
                } catch (e) {
                    this.lostText = L.lost;
                    this.phase = 'lost';
                }
            },

            handleFinal(result) {
                if (result.ok) {
                    this.warnings = result.warnings || [];
                    this.phase = 'done';
                    return;
                }
                this.fail(result.message || L.generic, result.rolled_back === true ? true : (result.rolled_back === false ? false : null), result.database_may_have_changed === true);
            },

            fail(message, rolledBack, databaseChanged) {
                this.failure = { message, rolledBack, databaseChanged };
                this.phase = 'failed';
            },

            async run(work) {
                this.error = '';
                this.busy = true;
                try { await work(); } catch (e) { this.error = e.message; } finally { this.busy = false; }
            },

            doneText() { return fill(L.done_text, { version: this.status && this.status.latest ? this.status.latest.version : '' }); },
            countsText() {
                const r = this.report;
                return r ? fill(L.done_counts, { created: r.created, replaced: r.replaced, removed: r.removed }) : '';
            },
            modifiedText() { return this.report ? fill(T.modified, { count: this.report.modified_count, path: this.report.backup }) : ''; },
        };
    }
</script>
