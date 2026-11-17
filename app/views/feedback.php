<?php

$feedbackTabs = [
    [
        'key' => 'request',
        'label' => __('feedback.tab.request'),
        'description' => __('feedback.description.request'),
        'subjectPlaceholder' => __('feedback.form.subject_placeholder.request'),
        'messagePlaceholder' => __('feedback.form.message_placeholder.request'),
    ],
    [
        'key' => 'bug',
        'label' => __('feedback.tab.bug'),
        'description' => __('feedback.description.bug'),
        'subjectPlaceholder' => __('feedback.form.subject_placeholder.bug'),
        'messagePlaceholder' => __('feedback.form.message_placeholder.bug'),
    ],
    [
        'key' => 'testimonial',
        'label' => __('feedback.tab.testimonial'),
        'description' => __('feedback.description.testimonial'),
        'subjectPlaceholder' => __('feedback.form.subject_placeholder.testimonial'),
        'messagePlaceholder' => __('feedback.form.message_placeholder.testimonial'),
    ],
];

$feedbackStatusLabels = [
    'new' => __('feedback.status.new'),
    'reviewing' => __('feedback.status.reviewing'),
    'resolved' => __('feedback.status.resolved'),
    'archived' => __('feedback.status.archived'),
];
?>
<div x-data="feedbackApp()" class="flex flex-col gap-6 max-w-6xl mx-auto">
    <div>
        <h1 class="text-3xl font-bold font-display text-on-surface tracking-tight">
            <?= htmlspecialchars(__('feedback.title'), ENT_QUOTES, 'UTF-8') ?>
        </h1>
        <p class="mt-2 text-sm text-on-surface-variant">
            <?= htmlspecialchars(__('feedback.subtitle'), ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>

    <div class="flex items-center gap-1 overflow-x-auto border-b border-outline-variant/60" role="tablist">
        <template x-for="tab in tabs" :key="tab.key">
            <button type="button" role="tab" @click="selectTab(tab.key)"
                    :aria-selected="activeTab === tab.key"
                    :class="activeTab === tab.key ? 'border-primary text-primary font-bold' : 'border-transparent text-on-surface-variant hover:text-on-surface font-medium'"
                    class="shrink-0 border-b-2 px-5 py-3 text-sm transition-colors"
                    x-text="tab.label"></button>
        </template>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)]">
        <section class="rounded-xl border border-outline-variant/60 bg-surface-container p-6 shadow-sm">
            <div class="mb-6">
                <h2 class="text-lg font-bold text-on-surface" x-text="activeTabData().label"></h2>
                <p class="mt-1 text-sm leading-6 text-on-surface-variant" x-text="activeTabData().description"></p>
            </div>

            <form @submit.prevent="submit()" class="flex flex-col gap-5" enctype="multipart/form-data">
                <div>
                    <label for="feedback-subject" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        <?= htmlspecialchars(__('feedback.form.subject'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <input id="feedback-subject" type="text" x-model="form.subject" maxlength="255" required
                           :placeholder="activeTabData().subjectPlaceholder"
                           class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-4 py-3 text-sm text-on-surface placeholder:text-on-surface-variant/60 focus:border-primary focus:outline-none">
                    <p x-show="fieldErrors.subject" x-text="fieldErrors.subject" class="mt-2 text-xs text-error"></p>
                </div>

                <div>
                    <label for="feedback-message" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                        <?= htmlspecialchars(__('feedback.form.message'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <textarea id="feedback-message" x-model="form.message" maxlength="10000" required rows="7"
                              :placeholder="activeTabData().messagePlaceholder"
                              class="w-full resize-y rounded-lg border border-outline-variant bg-surface-container-low px-4 py-3 text-sm leading-6 text-on-surface placeholder:text-on-surface-variant/60 focus:border-primary focus:outline-none"></textarea>
                    <div class="mt-2 flex items-center justify-between gap-3">
                        <p x-show="fieldErrors.message" x-text="fieldErrors.message" class="text-xs text-error"></p>
                        <span class="ms-auto text-[11px] font-mono text-on-surface-variant" x-text="form.message.length + '/10000'"></span>
                    </div>
                </div>

                <!-- Attachment Upload for Bugs Report (max 1MB) -->
                <div x-show="activeTab === 'bug'" class="flex flex-col gap-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            <?= htmlspecialchars(__('feedback.form.attachment_bug'), ENT_QUOTES, 'UTF-8') ?>
                        </label>
                        <span class="text-[11px] font-mono text-on-surface-variant"><?= htmlspecialchars(__('feedback.ui.max_1_mb'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <p class="text-xs text-on-surface-variant/80">
                        <?= htmlspecialchars(__('feedback.form.attachment_hint_bug'), ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <input type="file" id="attachment-input-bug" x-ref="bugFileInput" accept="image/jpeg,image/png,image/webp"
                           @change="handleFileSelect($event)" class="hidden">

                    <template x-if="!attachmentFile">
                        <div @click="$refs.bugFileInput.click()"
                             @dragover.prevent="dragOver = true"
                             @dragleave.prevent="dragOver = false"
                             @drop.prevent="handleDrop($event)"
                             :class="dragOver ? 'border-primary bg-primary/5' : 'border-outline-variant bg-surface-container-low/60 hover:bg-surface-container-high/60'"
                             class="cursor-pointer rounded-lg border-2 border-dashed p-4 text-center transition-all">
                            <svg class="mx-auto h-7 w-7 text-on-surface-variant/70" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <p class="mt-2 text-xs font-medium text-on-surface">
                                <?= htmlspecialchars(__('feedback.form.attachment_drag'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p class="mt-1 text-[11px] text-on-surface-variant">PNG, JPG, WebP (&le; 1MB)</p>
                        </div>
                    </template>

                    <template x-if="attachmentFile">
                        <div class="flex items-center gap-3 rounded-lg border border-outline-variant bg-surface-container-high/50 p-3">
                            <img :src="attachmentPreview" alt="<?= htmlspecialchars(__('feedback.ui.screenshot_preview'), ENT_QUOTES, 'UTF-8') ?>" class="h-14 w-14 rounded-lg object-cover border border-outline-variant shrink-0">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-on-surface" x-text="attachmentFile.name"></p>
                                <p class="text-[11px] font-mono text-on-surface-variant" x-text="formatSize(attachmentFile.size)"></p>
                            </div>
                            <button type="button" @click="clearAttachment()"
                                    class="rounded-lg p-2 text-error hover:bg-error-container/20 transition-colors"
                                    title="<?= htmlspecialchars(__('feedback.form.attachment_remove'), ENT_QUOTES, 'UTF-8') ?>">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </template>

                    <p x-show="fieldErrors.attachment" x-text="fieldErrors.attachment" class="mt-1 text-xs text-error"></p>
                </div>

                <!-- Attachment Upload for Testimonial (max 2MB profile picture) -->
                <div x-show="activeTab === 'testimonial'" class="flex flex-col gap-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                            <?= htmlspecialchars(__('feedback.form.attachment_testimonial'), ENT_QUOTES, 'UTF-8') ?>
                        </label>
                        <span class="text-[11px] font-mono text-on-surface-variant"><?= htmlspecialchars(__('feedback.ui.max_2_mb'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <p class="text-xs text-on-surface-variant/80">
                        <?= htmlspecialchars(__('feedback.form.attachment_hint_testimonial'), ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <input type="file" id="attachment-input-testimonial" x-ref="testimonialFileInput" accept="image/jpeg,image/png,image/webp"
                           @change="handleFileSelect($event)" class="hidden">

                    <template x-if="!attachmentFile">
                        <div @click="$refs.testimonialFileInput.click()"
                             @dragover.prevent="dragOver = true"
                             @dragleave.prevent="dragOver = false"
                             @drop.prevent="handleDrop($event)"
                             :class="dragOver ? 'border-primary bg-primary/5' : 'border-outline-variant bg-surface-container-low/60 hover:bg-surface-container-high/60'"
                             class="group cursor-pointer rounded-lg border-2 border-dashed p-4 text-center transition-all">
                            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-surface-container-high border-2 border-dashed border-outline-variant group-hover:border-primary/60 transition-colors">
                                <svg class="h-7 w-7 text-on-surface-variant/70 group-hover:text-primary transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            </div>
                            <p class="mt-2 text-xs font-medium text-on-surface">
                                <?= htmlspecialchars(__('feedback.form.attachment_drag'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p class="mt-1 text-[11px] text-on-surface-variant">PNG, JPG, WebP (&le; 2MB)</p>
                        </div>
                    </template>

                    <template x-if="attachmentFile">
                        <div class="flex items-center gap-3 rounded-lg border border-outline-variant bg-surface-container-high/50 p-3">
                            <img :src="attachmentPreview" alt="<?= htmlspecialchars(__('feedback.ui.profile_avatar_preview'), ENT_QUOTES, 'UTF-8') ?>" class="h-14 w-14 rounded-full object-cover border-2 border-primary/30 shadow-sm shrink-0">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-on-surface" x-text="attachmentFile.name"></p>
                                <p class="text-[11px] font-mono text-on-surface-variant" x-text="formatSize(attachmentFile.size)"></p>
                            </div>
                            <button type="button" @click="clearAttachment()"
                                    class="rounded-lg p-2 text-error hover:bg-error-container/20 transition-colors"
                                    title="<?= htmlspecialchars(__('feedback.form.attachment_remove'), ENT_QUOTES, 'UTF-8') ?>">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </template>

                    <p x-show="fieldErrors.attachment" x-text="fieldErrors.attachment" class="mt-1 text-xs text-error"></p>
                </div>

                <div x-show="formError" x-cloak class="rounded-lg border border-error/40 bg-error-container/20 px-4 py-3 text-sm text-error" x-text="formError"></div>

                <button type="submit" :disabled="submitting"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-bold text-on-primary shadow-md shadow-primary/20 transition-all hover:brightness-110 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60">
                    <svg x-show="submitting" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span x-text="submitting ? loadingLabel : submitLabel"></span>
                </button>
            </form>
        </section>

        <section class="rounded-xl border border-outline-variant/60 bg-surface-container p-6 shadow-sm">
            <div class="mb-5 flex items-center justify-between gap-4">
                <h2 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('feedback.history'), ENT_QUOTES, 'UTF-8') ?></h2>
                <button type="button" @click="loadHistory()" :disabled="loading"
                        class="rounded-lg border border-outline-variant bg-surface-container-high px-3 py-2 text-xs font-semibold text-on-surface transition-colors hover:bg-surface-bright disabled:cursor-not-allowed disabled:opacity-60">
                    <?= htmlspecialchars(__('feedback.history.retry'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>

            <template x-if="loading">
                <div class="flex flex-col items-center gap-3 py-16 text-center text-on-surface-variant">
                    <svg class="h-8 w-8 animate-spin text-primary" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <p class="text-sm"><?= htmlspecialchars(__('feedback.history.loading'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </template>

            <template x-if="!loading && historyError">
                <div class="rounded-lg border border-error/40 bg-error-container/20 p-5">
                    <p class="font-semibold text-error"><?= htmlspecialchars(__('feedback.history.error'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="mt-1 text-sm text-on-surface-variant" x-text="historyError"></p>
                    <button type="button" @click="loadHistory()" class="mt-4 rounded-lg border border-outline-variant bg-surface-container-high px-4 py-2 text-sm font-semibold text-on-surface hover:bg-surface-bright">
                        <?= htmlspecialchars(__('feedback.history.retry'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>
            </template>

            <template x-if="!loading && !historyError && historyForActiveTab().length === 0">
                <div class="flex flex-col items-center gap-3 py-16 text-center text-on-surface-variant">
                    <svg class="h-12 w-12 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 10h8m-8 4h5m8-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="text-sm"><?= htmlspecialchars(__('feedback.history.empty'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </template>

            <template x-if="!loading && !historyError && historyForActiveTab().length > 0">
                <div class="flex flex-col gap-3">
                    <template x-for="item in historyForActiveTab()" :key="item.id">
                        <article class="rounded-lg border border-outline-variant/60 bg-surface-container-high/40 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0 flex-1">
                                    <!-- Testimonial avatar if present -->
                                    <template x-if="item.type === 'testimonial' && item.attachment_path">
                                        <button type="button" @click="openLightbox(item.attachment_path, item.subject)"
                                                class="group shrink-0 focus:outline-none focus:ring-2 focus:ring-primary rounded-full mt-0.5"
                                                title="<?= htmlspecialchars(__('feedback.form.attachment_view'), ENT_QUOTES, 'UTF-8') ?>">
                                            <img :src="attachmentUrl(item.attachment_path)" :alt="item.subject"
                                                 class="h-11 w-11 rounded-full object-cover border-2 border-primary/30 shadow-sm transition-transform group-hover:scale-105">
                                        </button>
                                    </template>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="break-words font-semibold text-on-surface" x-text="item.subject"></h3>
                                        <time class="mt-1 block text-[11px] font-mono text-on-surface-variant" x-text="formatDate(item.created_at)"></time>
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-full border px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wide"
                                      :class="statusClass(item.status)"
                                      x-text="statusLabels[item.status] || item.status"></span>
                            </div>
                            <p class="mt-4 whitespace-pre-wrap break-words text-sm leading-6 text-on-surface-variant" x-text="item.message"></p>

                            <!-- Bug screenshot thumbnail if present -->
                            <template x-if="item.type === 'bug' && item.attachment_path">
                                <div class="mt-4 pt-3 border-t border-outline-variant/40 flex items-center gap-3">
                                    <button type="button" @click="openLightbox(item.attachment_path, item.subject)"
                                            class="group relative block overflow-hidden rounded-lg border border-outline-variant hover:border-primary transition-colors focus:outline-none focus:ring-2 focus:ring-primary shrink-0">
                                        <img :src="attachmentUrl(item.attachment_path)" :alt="item.subject"
                                             class="h-16 w-24 object-cover transition-transform group-hover:scale-105">
                                        <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                            <svg class="h-4 w-4 text-white drop-shadow" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7"/>
                                            </svg>
                                        </div>
                                    </button>
                                    <div class="text-xs text-on-surface-variant">
                                        <span class="font-semibold text-on-surface flex items-center gap-1">
                                            <svg class="h-3.5 w-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <?= htmlspecialchars(__('feedback.form.attachment_attached'), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <button type="button" @click="openLightbox(item.attachment_path, item.subject)" class="mt-1 text-primary hover:underline font-semibold inline-flex items-center gap-1">
                                            <?= htmlspecialchars(__('feedback.form.attachment_view'), ENT_QUOTES, 'UTF-8') ?> &rarr;
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </article>
                    </template>
                </div>
            </template>
        </section>
    </div>

    <!-- Lightbox Modal for Attachment Viewing -->
    <div x-show="lightboxOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-background/80 backdrop-blur-sm transition-all"
         @click.self="closeLightbox()"
         @keydown.escape.window="closeLightbox()">
        <div class="relative max-w-4xl w-full bg-surface-container rounded-2xl border border-outline-variant p-4 shadow-2xl flex flex-col animate-in fade-in zoom-in-95 duration-150">
            <div class="flex items-center justify-between pb-3 border-b border-outline-variant/60">
                <span class="text-sm font-bold text-on-surface truncate max-w-md" x-text="lightboxTitle"></span>
                <div class="flex items-center gap-2">
                    <a :href="lightboxUrl" target="_blank" rel="noopener noreferrer"
                       class="rounded-lg border border-outline-variant bg-surface-container-high px-3 py-1.5 text-xs font-semibold text-on-surface hover:bg-surface-bright transition-colors">
                        <?= htmlspecialchars(__('feedback.form.attachment_view'), ENT_QUOTES, 'UTF-8') ?> &#8599;
                    </a>
                    <button type="button" @click="closeLightbox()"
                            class="rounded-lg p-1.5 text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors"
                            aria-label="Close">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="mt-3 flex items-center justify-center min-h-[220px] max-h-[75vh] overflow-auto bg-surface-container-lowest/60 rounded-xl p-2">
                <img :src="lightboxUrl" :alt="lightboxTitle" class="max-h-[70vh] max-w-full rounded-lg object-contain">
            </div>
        </div>
    </div>
</div>

<script>
    function feedbackApp() {
        return {
            activeTab: 'request',
            tabs: <?= json_encode($feedbackTabs, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
            statusLabels: <?= json_encode($feedbackStatusLabels, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
            history: [],
            loading: false,
            historyError: '',
            submitting: false,
            formError: '',
            fieldErrors: {},
            attachmentFile: null,
            attachmentPreview: '',
            dragOver: false,
            lightboxOpen: false,
            lightboxUrl: '',
            lightboxTitle: '',
            form: {
                type: 'request',
                subject: '',
                message: '',
            },
            submitLabel: <?= json_encode(__('feedback.form.submit'), JSON_THROW_ON_ERROR) ?>,
            loadingLabel: <?= json_encode(__('common.loading'), JSON_THROW_ON_ERROR) ?>,
            successMessage: <?= json_encode(__('feedback.success'), JSON_THROW_ON_ERROR) ?>,
            bugTooLargeMessage: <?= json_encode(__('feedback.validation.attachment_too_large_bug'), JSON_THROW_ON_ERROR) ?>,
            testimonialTooLargeMessage: <?= json_encode(__('feedback.validation.attachment_too_large_testimonial'), JSON_THROW_ON_ERROR) ?>,
            invalidTypeMessage: <?= json_encode(__('feedback.validation.attachment_invalid_type'), JSON_THROW_ON_ERROR) ?>,
            async init() {
                await this.loadHistory();
            },
            activeTabData() {
                return this.tabs.find((tab) => tab.key === this.activeTab) || this.tabs[0];
            },
            selectTab(tab) {
                if (this.activeTab !== tab) {
                    this.clearAttachment();
                }
                this.activeTab = tab;
                this.form.type = tab;
                this.formError = '';
                this.fieldErrors = {};
            },
            historyForActiveTab() {
                return this.history.filter((item) => item.type === this.activeTab);
            },
            attachmentUrl(filename) {
                return MarbleSend.url('/api/feedback/attachment?file=' + encodeURIComponent(filename));
            },
            handleFileSelect(event) {
                const file = event.target.files && event.target.files[0];
                if (file) {
                    this.validateAndSetFile(file);
                }
            },
            handleDrop(event) {
                this.dragOver = false;
                const file = event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files[0];
                if (file) {
                    this.validateAndSetFile(file);
                }
            },
            validateAndSetFile(file) {
                delete this.fieldErrors.attachment;

                const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    this.fieldErrors.attachment = this.invalidTypeMessage;
                    this.clearAttachment();
                    return;
                }

                const maxSize = this.activeTab === 'bug' ? 1048576 : 2097152;
                if (file.size > maxSize) {
                    this.fieldErrors.attachment = this.activeTab === 'bug'
                        ? this.bugTooLargeMessage
                        : this.testimonialTooLargeMessage;
                    this.clearAttachment();
                    return;
                }

                if (this.attachmentPreview) {
                    URL.revokeObjectURL(this.attachmentPreview);
                }

                this.attachmentFile = file;
                this.attachmentPreview = URL.createObjectURL(file);
            },
            clearAttachment() {
                if (this.attachmentPreview) {
                    URL.revokeObjectURL(this.attachmentPreview);
                }
                this.attachmentFile = null;
                this.attachmentPreview = '';
                if (this.$refs.bugFileInput) {
                    this.$refs.bugFileInput.value = '';
                }
                if (this.$refs.testimonialFileInput) {
                    this.$refs.testimonialFileInput.value = '';
                }
            },
            formatSize(bytes) {
                if (!bytes || bytes <= 0) return '0 B';
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
                return (bytes / 1048576).toFixed(2) + ' MB';
            },
            openLightbox(filename, title) {
                this.lightboxUrl = this.attachmentUrl(filename);
                this.lightboxTitle = title || '';
                this.lightboxOpen = true;
            },
            closeLightbox() {
                this.lightboxOpen = false;
                this.lightboxUrl = '';
                this.lightboxTitle = '';
            },
            async loadHistory() {
                this.loading = true;
                this.historyError = '';
                try {
                    const response = await MarbleSend.apiFetch('/api/feedback');
                    this.history = Array.isArray(response.data) ? response.data : [];
                } catch (error) {
                    this.historyError = error.message;
                } finally {
                    this.loading = false;
                }
            },
            async submit() {
                this.submitting = true;
                this.formError = '';
                this.fieldErrors = {};
                try {
                    const formData = new FormData();
                    formData.append('type', this.form.type);
                    formData.append('subject', this.form.subject);
                    formData.append('message', this.form.message);
                    if (this.attachmentFile && (this.activeTab === 'bug' || this.activeTab === 'testimonial')) {
                        formData.append('attachment', this.attachmentFile);
                    }

                    const response = await MarbleSend.apiFetch('/api/feedback', {
                        method: 'POST',
                        body: formData,
                    });
                    if (response.data) {
                        this.history.unshift(response.data);
                    }
                    this.form.subject = '';
                    this.form.message = '';
                    this.clearAttachment();
                    MarbleSend.toast(this.successMessage);
                } catch (error) {
                    this.formError = error.message;
                    this.fieldErrors = error.details && error.details.fields ? error.details.fields : {};
                } finally {
                    this.submitting = false;
                }
            },
            formatDate(value) {
                const normalized = String(value || '').replace(' ', 'T') + 'Z';
                const date = new Date(normalized);
                return Number.isNaN(date.getTime()) ? value : date.toLocaleString();
            },
            statusClass(status) {
                return {
                    'new': 'border-primary/30 bg-primary/10 text-primary',
                    'reviewing': 'border-tertiary/30 bg-tertiary/10 text-tertiary',
                    'resolved': 'border-secondary/30 bg-secondary/10 text-secondary',
                    'archived': 'border-outline-variant bg-surface-container-highest text-on-surface-variant',
                }[status] || 'border-outline-variant text-on-surface-variant';
            },
        };
    }
</script>
