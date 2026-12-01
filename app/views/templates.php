<?php
/**
 * Templates Manager.
 * Integrated Studio: Library sidebar, HTML code editor, live multi-device sandboxed preview,
 * placeholder token palette, real test email sender, and AI Assist drawer.
 */
?>
<?php $templatesInitialView = ((($_GET['tab'] ?? '') === 'posts') && \App\Lib\Edition::can('schedules_rss_posts')) ? 'posts' : 'templates'; ?>
<div x-data="templatesManager('<?= $templatesInitialView ?>')" class="flex flex-col gap-6 max-w-7xl mx-auto">

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- 1. TOP HEADER & GLOBAL ACTIONS                              -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold font-display text-on-surface tracking-tight flex items-center gap-3">
                <svg class="w-8 h-8 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span><?= htmlspecialchars(__('templates.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
            <p class="text-sm text-on-surface-variant mt-1"><?= htmlspecialchars(__('templates.ui.design_reusable_email_templates_with_per'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <div class="flex items-center gap-3">
            <button type="button" @click="newTemplate()" x-show="view === 'templates'" x-cloak
                    :class="selectedId === null ? 'bg-primary-container text-on-primary ring-2 ring-primary' : 'bg-primary hover:bg-primary-container text-on-primary'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold shadow-md shadow-primary/10 transition-all active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span><?= htmlspecialchars(__('templates.add'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>

            <!-- Doc Link -->
            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#templates'), ENT_QUOTES, 'UTF-8') ?>"
               target="_blank"
               title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
               class="inline-flex items-center p-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface-variant hover:text-primary border border-outline-variant transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </a>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- 1b. VIEW SWITCH: Templates | Posts (News Posts)       -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <div id="templates-view-switch" role="tablist" class="inline-flex self-start items-center gap-1 p-1 rounded-xl bg-surface-container border border-outline-variant/60">
        <button type="button" role="tab" :aria-selected="view === 'templates'" @click="setView('templates')"
                :class="view === 'templates' ? 'bg-surface-bright text-primary font-bold shadow-sm' : 'text-on-surface-variant hover:text-on-surface'"
                class="px-4 py-1.5 rounded-lg text-xs transition-colors">
            <?= htmlspecialchars(__('posts.tab.templates'), ENT_QUOTES, 'UTF-8') ?>
        </button>
<?php if (\App\Lib\Edition::can('schedules_rss_posts')): ?>
        <button type="button" role="tab" :aria-selected="view === 'posts'" @click="setView('posts')"
                :class="view === 'posts' ? 'bg-surface-bright text-primary font-bold shadow-sm' : 'text-on-surface-variant hover:text-on-surface'"
                class="px-4 py-1.5 rounded-lg text-xs transition-colors">
            <?= htmlspecialchars(__('posts.tab.posts'), ENT_QUOTES, 'UTF-8') ?>
        </button>
<?php else: ?>
        <button type="button" role="tab" aria-selected="false" data-pro-gate="schedules_rss_posts"
                class="px-4 py-1.5 rounded-lg text-xs transition-colors text-on-surface-variant hover:text-on-surface inline-flex items-center gap-2">
            <span><?= htmlspecialchars(__('posts.tab.posts'), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
        </button>
<?php endif; ?>
    </div>

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- 2. STUDIO SPLIT WORKSPACE (LIBRARY + EDITOR & PREVIEW)      -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <div x-show="view === 'templates'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        <!-- ───────────────────────────────────────────────────────── -->
        <!-- LEFT PANEL: TEMPLATE LIBRARY (1 Column on Desktop)        -->
        <!-- ───────────────────────────────────────────────────────── -->
        <div id="templates-library" x-show="!focusStudio" class="lg:col-span-1 rounded-2xl bg-surface-container border border-outline-variant/60 overflow-hidden shadow-lg flex flex-col">
            <!-- Library Header Bar -->
            <div class="p-4 border-b border-outline-variant/60 flex items-center justify-between bg-surface-container-low">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-mono font-bold uppercase tracking-widest text-on-surface-variant"><?= htmlspecialchars(__('templates.ui.library'), ENT_QUOTES, 'UTF-8') ?></span>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#templates-library'), ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank"
                       title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                       class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                    <span class="text-xs text-on-surface-variant font-mono" x-text="'(' + filteredTemplates.length + ')'"></span>
                </div>
                <button type="button" @click="newTemplate()"
                        :class="selectedId === null ? 'bg-primary text-on-primary font-bold shadow-sm' : 'text-primary hover:underline font-semibold'"
                        class="text-xs px-2.5 py-1 rounded-lg flex items-center gap-1 transition-all">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span><?= htmlspecialchars(__('feedback.status.new'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            </div>

            <!-- Library Search Filter -->
            <div class="p-3 border-b border-outline-variant/40 bg-surface-container">
                <div class="relative">
                    <input type="text" x-model="searchQuery" placeholder="<?= htmlspecialchars(__('templates.ui.search_templates'), ENT_QUOTES, 'UTF-8') ?>"
                           class="w-full pl-9 pr-7 py-1.5 rounded-lg bg-surface-container-high border border-outline-variant text-xs text-on-surface placeholder:text-on-surface-variant/60 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">
                    <svg class="w-4 h-4 absolute left-2.5 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <button x-show="searchQuery" @click="searchQuery = ''" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-on-surface text-xs">✕</button>
                </div>
            </div>

            <!-- Template List (Scrollable) -->
            <div class="max-h-[640px] overflow-y-auto p-3 space-y-2 custom-scrollbar">

                <!-- Active Draft Indicator Card when New Template is clicked -->
                <template x-if="selectedId === null && !loading">
                    <div class="p-3.5 rounded-xl border-2 border-dashed border-primary/70 bg-primary/10 text-on-surface shadow-sm relative transition-all">
                        <div class="flex items-start justify-between gap-2 mb-1">
                            <h3 class="text-xs font-bold text-primary flex items-center gap-1.5 truncate">
                                <svg class="w-3.5 h-3.5 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                <span x-text="form.name.trim() ? form.name : 'New Template (Draft)'"></span>
                            </h3>
                            <span class="text-[9px] font-mono font-bold uppercase bg-primary text-on-primary px-1.5 py-0.5 rounded shrink-0"><?= htmlspecialchars(__('campaigns.status.draft'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <p class="text-[11px] text-on-surface-variant truncate" x-text="form.subject.trim() ? form.subject : 'No subject yet'"></p>
                        <div class="mt-2 flex items-center justify-between">
                            <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container-highest text-on-surface-variant" x-text="form.id.trim() ? '#' + form.id : '#auto-slug'"></span>
                            <span class="text-[10px] text-primary font-semibold"><?= htmlspecialchars(__('templates.ui.editing_draft'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                </template>

                <!-- 1. Loading State -->
                <template x-if="loading">
                    <div class="py-12 text-center text-on-surface-variant flex flex-col items-center gap-2">
                        <svg class="animate-spin h-6 w-6 text-primary" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <p class="text-xs font-mono"><?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </template>

                <!-- 2. Error State -->
                <template x-if="error">
                    <div class="p-3 rounded-lg bg-error-container/20 border border-error text-xs space-y-2">
                        <p class="font-bold text-error"><?= htmlspecialchars(__('templates.ui.failed_to_load'), ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="text-[11px] text-on-surface-variant" x-text="error"></p>
                        <button type="button" @click="fetchTemplates()" class="px-2.5 py-1 rounded bg-surface-container-high text-on-surface text-[10px] font-bold">
                            <?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    </div>
                </template>

                <!-- 3. Empty State -->
                <template x-if="!loading && !error && filteredTemplates.length === 0 && selectedId !== null">
                    <div class="py-10 px-4 text-center text-on-surface-variant flex flex-col items-center gap-2">
                        <svg class="w-10 h-10 opacity-30 text-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                        </svg>
                        <p class="text-xs font-medium text-on-surface"><?= htmlspecialchars(__('templates.empty'), ENT_QUOTES, 'UTF-8') ?></p>
                        <button type="button" @click="newTemplate()" class="mt-1 px-3 py-1 rounded-lg bg-primary/10 text-primary text-xs font-semibold hover:bg-primary/20">
                            + Create First Template
                        </button>
                    </div>
                </template>

                <!-- 4. Template Cards -->
                <template x-for="t in filteredTemplates" :key="t.id">
                    <div @click="$event.defaultPrevented || selectTemplate(t)"
                         :class="selectedId === t.id
                            ? 'bg-surface-container-high border-primary/50 ring-1 ring-primary/30 shadow-sm'
                            : 'bg-surface-container-low hover:bg-surface-container-high border-outline-variant/30 hover:border-outline-variant/70'"
                         class="group p-3.5 rounded-xl border cursor-pointer transition-all duration-150 relative">
                        <div class="flex items-start justify-between gap-2 mb-1">
                            <h3 :class="selectedId === t.id ? 'text-primary font-bold' : 'text-on-surface font-semibold'"
                                class="text-xs truncate" x-text="t.name"></h3>
                            <span class="text-[10px] font-mono text-on-surface-variant shrink-0" x-text="formatRelativeTime(t.updated_at)"></span>
                        </div>
                        <p class="text-[11px] text-on-surface-variant truncate" x-text="t.subject || '(No subject)'"></p>
                        <div class="mt-2.5 flex items-center justify-between">
                            <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container-highest text-on-surface-variant" x-text="'#' + t.id"></span>
                            <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-all">
<?php if (\App\Lib\Edition::can('template_duplicate')): ?>
                                <button type="button" @click.stop="duplicateTemplate(t)" :disabled="duplicating"
                                        class="p-1 rounded hover:bg-surface-bright text-on-surface-variant hover:text-primary transition-all disabled:opacity-50" title="<?= htmlspecialchars(__('templates.duplicate_btn'), ENT_QUOTES, 'UTF-8') ?>">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                    </svg>
                                </button>
<?php else: ?>
                                <button type="button" @click.prevent data-pro-gate="template_duplicate"
                                        class="px-1 py-0.5 rounded hover:bg-surface-bright text-on-surface-variant transition-all inline-flex items-center gap-1" title="<?= htmlspecialchars(__('templates.duplicate_btn'), ENT_QUOTES, 'UTF-8') ?>">
                                    <span class="sr-only"><?= htmlspecialchars(__('templates.duplicate_btn'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                                </button>
<?php endif; ?>
                                <button type="button" @click.stop="confirmDelete(t)"
                                        class="p-1 rounded hover:bg-error/10 text-on-surface-variant hover:text-error transition-all" title="<?= htmlspecialchars(__('common.delete'), ENT_QUOTES, 'UTF-8') ?>">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- ───────────────────────────────────────────────────────── -->
        <!-- MAIN WORKSPACE: STUDIO EDITOR & PREVIEW                  -->
        <!-- ───────────────────────────────────────────────────────── -->
        <div :class="focusStudio ? 'lg:col-span-3' : 'lg:col-span-2'" class="rounded-2xl bg-surface-container border border-outline-variant/60 shadow-lg flex flex-col relative transition-all duration-200">

            <!-- Workspace Top Action Bar -->
            <div class="px-5 py-3.5 bg-surface-container-low border-b border-outline-variant/60 flex flex-wrap items-center justify-between gap-3 relative z-50 rounded-t-2xl">
                <!-- Left: Status, Mode Switcher, Media Library, Undo/Redo & AI Assist Trigger -->
                <div class="flex items-center gap-2.5 flex-wrap">
                    <span x-show="selectedId === null" class="px-2.5 py-1 rounded-lg bg-primary/10 border border-primary/30 text-primary text-xs font-bold flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span><?= htmlspecialchars(__('templates.ui.new_template'), ENT_QUOTES, 'UTF-8') ?></span>
                    </span>

                    <!-- Mode Switcher: Visual Builder | HTML Code -->
                    <div class="inline-flex items-center p-0.5 rounded-lg bg-surface-container-high border border-outline-variant/70 text-xs font-semibold">
                        <button type="button" @click="switchMode('visual')"
                                :class="editorMode === 'visual' ? 'bg-primary text-on-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface'"
                                class="px-3 py-1 rounded-md transition-all flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                            </svg>
                            <span><?= htmlspecialchars(__('templates.mode.visual'), ENT_QUOTES, 'UTF-8') ?></span>
                        </button>
                        <button type="button" @click="switchMode('code')"
                                :class="editorMode === 'code' ? 'bg-primary text-on-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface'"
                                class="px-3 py-1 rounded-md transition-all flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                            </svg>
                            <span><?= htmlspecialchars(__('templates.mode.code'), ENT_QUOTES, 'UTF-8') ?></span>
                        </button>
                    </div>

<?php if (\App\Lib\Edition::can('focus_studio')): ?>
                    <!-- Focus Studio Toggle Button -->
                    <button type="button" @click="focusStudio = !focusStudio"
                            :class="focusStudio ? 'bg-primary/20 text-primary border-primary/50' : 'bg-surface-container-high text-on-surface-variant border-outline-variant/60'"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg hover:bg-surface-bright border text-xs font-medium transition-all"
                            :title="focusStudio ? '<?= htmlspecialchars(__('templates.mode.exit_focus'), ENT_QUOTES, 'UTF-8') ?>' : '<?= htmlspecialchars(__('templates.mode.focus'), ENT_QUOTES, 'UTF-8') ?>'">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                        </svg>
                        <span x-text="focusStudio ? '<?= htmlspecialchars(__('templates.mode.exit_focus'), ENT_QUOTES, 'UTF-8') ?>' : '<?= htmlspecialchars(__('templates.mode.focus'), ENT_QUOTES, 'UTF-8') ?>'"></span>
                    </button>
<?php else: ?>
                    <!-- Focus Studio (Pro) -->
                    <button type="button" data-pro-gate="focus_studio" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg hover:bg-surface-bright border border-outline-variant/60 bg-surface-container-high text-on-surface-variant text-xs font-medium transition-all">
                        <span><?= htmlspecialchars(__('templates.mode.focus'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
<?php endif; ?>

<?php if (\App\Lib\Edition::can('media_library')): ?>
                    <!-- Media Asset Manager Modal Trigger -->
                    <button type="button" @click="openMediaLibrary()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant/60 text-on-surface text-xs font-medium transition-all"
                            title="<?= htmlspecialchars(__('templates.media.open'), ENT_QUOTES, 'UTF-8') ?>">
                        <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span><?= htmlspecialchars(__('templates.media.open'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
<?php else: ?>
                    <!-- Media Library (Pro) -->
                    <button type="button" data-pro-gate="media_library" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant/60 text-on-surface text-xs font-medium transition-all">
                        <span><?= htmlspecialchars(__('templates.media.open'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
<?php endif; ?>

                    <!-- Undo / Redo in Visual Mode -->
                    <div x-show="editorMode === 'visual'" class="inline-flex items-center gap-1 bg-surface-container-high p-0.5 rounded-lg border border-outline-variant/60">
                        <button type="button" @click="undo()" :disabled="undoStack.length === 0"
                                class="p-1 rounded text-on-surface-variant hover:text-on-surface disabled:opacity-30 disabled:hover:text-on-surface-variant transition-colors"
                                title="<?= htmlspecialchars(__('templates.undo'), ENT_QUOTES, 'UTF-8') ?> (Ctrl+Z)">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a5 5 0 015 5v2m0 0l-4-4m4 4l4-4M3 10l4-4m-4 4l4 4"/>
                            </svg>
                        </button>
                        <button type="button" @click="redo()" :disabled="redoStack.length === 0"
                                class="p-1 rounded text-on-surface-variant hover:text-on-surface disabled:opacity-30 disabled:hover:text-on-surface-variant transition-colors"
                                title="<?= htmlspecialchars(__('templates.redo'), ENT_QUOTES, 'UTF-8') ?> (Ctrl+Y)">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 10H11a5 5 0 00-5 5v2m0 0l4-4m-4 4l-4-4M21 10l-4-4m4 4l-4 4"/>
                            </svg>
                        </button>
                    </div>

                    <!-- No provider configured -> hidden + one-line hint to Settings -->
                    <button type="button" x-show="!aiProvidersLoading && !aiProvidersError && aiProviders.length > 0" @click="openAiPanel()"
                            class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg bg-surface-container-highest hover:bg-primary-container/20 border border-outline-variant/70 text-on-surface text-xs font-semibold transition-all active:scale-95 shadow-sm">
                        <svg class="w-4 h-4 text-primary" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2L14.4 7.6L20 10L14.4 12.4L12 18L9.6 12.4L4 10L9.6 7.6L12 2Z"/>
                        </svg>
                        <span><?= htmlspecialchars(__('templates.ai.title'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                    <span x-show="aiProvidersLoading" class="text-xs text-on-surface-variant font-mono">
                        <?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <template x-if="!aiProvidersLoading && aiProvidersError">
                        <span class="text-xs text-error flex items-center gap-1.5">
                            <?= htmlspecialchars(__('common.error_generic'), ENT_QUOTES, 'UTF-8') ?>
                            <button type="button" @click="loadAiProviders()" class="underline underline-offset-2 hover:text-error-container font-semibold">
                                <?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </span>
                    </template>
                    <a x-show="!aiProvidersLoading && !aiProvidersError && aiProviders.length === 0"
                       href="<?= htmlspecialchars(\App\Lib\Url::to('/settings'), ENT_QUOTES, 'UTF-8') ?>"
                       class="text-xs text-on-surface-variant hover:text-primary underline underline-offset-2">
                        <?= htmlspecialchars(__('templates.ai.hint_no_provider'), ENT_QUOTES, 'UTF-8') ?>
                    </a>

                    <!-- Starter Templates Selector -->
                    <div id="templates-starter-layouts" class="relative z-50" x-data="{ open: false }">
                        <button type="button" @click="open = !open"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant/60 text-on-surface-variant text-xs font-medium">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                            </svg>
                            <span><?= htmlspecialchars(__('templates.starters.label'), ENT_QUOTES, 'UTF-8') ?></span>
                            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#templates-starter-layouts'), ENT_QUOTES, 'UTF-8') ?>"
                               target="_blank"
                               title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                               class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </a>
                            <svg class="w-3 h-3 text-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div x-show="open" @click.away="open = false" x-cloak
                             class="absolute left-0 mt-1.5 w-72 rounded-xl bg-surface-container-high border border-outline-variant shadow-2xl py-1.5 z-50 text-xs max-h-[70vh] overflow-y-auto custom-scrollbar">
                            <button type="button" @click="insertStarter('newsletter'); open = false" class="w-full text-left px-3.5 py-2 hover:bg-surface-bright flex flex-col transition-colors">
                                <span class="font-bold text-on-surface"><?= htmlspecialchars(__('templates.starters.newsletter.name'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('templates.starters.newsletter.desc'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="insertStarter('welcome'); open = false" class="w-full text-left px-3.5 py-2 hover:bg-surface-bright flex flex-col transition-colors">
                                <span class="font-bold text-on-surface"><?= htmlspecialchars(__('templates.starters.welcome.name'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('templates.starters.welcome.desc'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
<?php if (\App\Lib\Edition::can('premium_templates')): ?>
                            <button type="button" @click="insertStarter('product'); open = false" class="w-full text-left px-3.5 py-2 hover:bg-surface-bright flex flex-col transition-colors">
                                <span class="font-bold text-on-surface"><?= htmlspecialchars(__('templates.starters.product.name'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('templates.starters.product.desc'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="insertStarter('offer'); open = false" class="w-full text-left px-3.5 py-2 hover:bg-surface-bright flex flex-col transition-colors">
                                <span class="font-bold text-on-surface"><?= htmlspecialchars(__('templates.starters.offer.name'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('templates.starters.offer.desc'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="insertStarter('event'); open = false" class="w-full text-left px-3.5 py-2 hover:bg-surface-bright flex flex-col transition-colors">
                                <span class="font-bold text-on-surface"><?= htmlspecialchars(__('templates.starters.event.name'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('templates.starters.event.desc'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="insertStarter('digest'); open = false" class="w-full text-left px-3.5 py-2 hover:bg-surface-bright flex flex-col transition-colors">
                                <span class="font-bold text-on-surface"><?= htmlspecialchars(__('templates.starters.digest.name'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('templates.starters.digest.desc'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="insertStarter('news_posts'); open = false" class="w-full text-left px-3.5 py-2 hover:bg-surface-bright flex flex-col transition-colors">
                                <span class="font-bold text-on-surface"><?= htmlspecialchars(__('templates.starters.news_posts.name'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('templates.starters.news_posts.desc'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
<?php else: ?>
                            <button type="button" @click="open = false" data-pro-gate="premium_templates" class="w-full text-left px-3.5 py-2 hover:bg-surface-bright flex items-start justify-between gap-2 transition-colors">
                                <span class="flex flex-col">
                                    <span class="font-bold text-on-surface"><?= htmlspecialchars(__('templates.starters.product.name'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('templates.starters.product.desc'), ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="open = false" data-pro-gate="premium_templates" class="w-full text-left px-3.5 py-2 hover:bg-surface-bright flex items-start justify-between gap-2 transition-colors">
                                <span class="flex flex-col">
                                    <span class="font-bold text-on-surface"><?= htmlspecialchars(__('templates.starters.offer.name'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('templates.starters.offer.desc'), ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="open = false" data-pro-gate="premium_templates" class="w-full text-left px-3.5 py-2 hover:bg-surface-bright flex items-start justify-between gap-2 transition-colors">
                                <span class="flex flex-col">
                                    <span class="font-bold text-on-surface"><?= htmlspecialchars(__('templates.starters.event.name'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('templates.starters.event.desc'), ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="open = false" data-pro-gate="premium_templates" class="w-full text-left px-3.5 py-2 hover:bg-surface-bright flex items-start justify-between gap-2 transition-colors">
                                <span class="flex flex-col">
                                    <span class="font-bold text-on-surface"><?= htmlspecialchars(__('templates.starters.digest.name'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('templates.starters.digest.desc'), ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="open = false" data-pro-gate="premium_templates" class="w-full text-left px-3.5 py-2 hover:bg-surface-bright flex items-start justify-between gap-2 transition-colors">
                                <span class="flex flex-col">
                                    <span class="font-bold text-on-surface"><?= htmlspecialchars(__('templates.starters.news_posts.name'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-[10px] text-on-surface-variant"><?= htmlspecialchars(__('templates.starters.news_posts.desc'), ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
<?php endif; ?>
                            <div class="my-1 border-t border-outline-variant/50"></div>
                            <button type="button" @click="insertStarter('blank'); open = false" class="w-full text-left px-3.5 py-2 hover:bg-surface-bright text-on-surface-variant transition-colors">
                                <span><?= htmlspecialchars(__('templates.starters.blank.name'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Right: Test Send, Delete, Save Template -->
                <div class="flex items-center gap-2">
                    <button type="button" @click="openTestModal()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant/60 text-on-surface text-xs font-medium transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                        <span><?= htmlspecialchars(__('campaigns.send_test'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>

                    <template x-if="selectedId">
                        <button type="button" @click="confirmDeleteCurrent()"
                                class="p-1.5 rounded-lg hover:bg-error/10 text-on-surface-variant hover:text-error border border-outline-variant/40" title="<?= htmlspecialchars(__('templates.ui.delete_template'), ENT_QUOTES, 'UTF-8') ?>">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </button>
                    </template>

                    <button type="button" @click="saveTemplate()" :disabled="saving"
                            class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-xs font-bold shadow-lg shadow-primary/10 transition-all active:scale-95 disabled:opacity-50">
                        <svg x-show="saving" class="animate-spin -ml-1 mr-1 h-3.5 w-3.5 text-on-primary" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <svg x-show="!saving" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                        </svg>
                        <span x-text="saving ? <?= htmlspecialchars(json_encode(__('campaigns.save_draft_loading'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : (selectedId ? <?= htmlspecialchars(json_encode(__('templates.msg.update_template'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('templates.msg.save_template'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>)"></span>
                    </button>
                </div>
            </div>

            <!-- Form Inputs & Split Code/Preview Area -->
            <div class="p-5 flex flex-col gap-5">

                <!-- Metadata Inputs (3 Columns) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 bg-surface-container-low p-4 rounded-xl border border-outline-variant/50">
                    <div class="space-y-1">
                        <label class="text-[10px] font-mono font-bold uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('templates.ui.template_slug_id'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" dir="ltr" id="template-slug-input" x-model="form.id" @input="manualSlug = true" :disabled="selectedId !== null" required placeholder="monthly-newsletter"
                               class="w-full bg-surface-container border border-outline-variant/60 rounded-lg px-3 py-2 text-xs font-mono text-on-surface focus:ring-1 focus:ring-primary focus:border-primary outline-none transition-all disabled:opacity-60">
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-mono font-bold uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('templates.ui.template_name'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" id="template-name-input" x-model="form.name" @input="onNameInput()" required placeholder="<?= htmlspecialchars(__('templates.ui.e_g_monthly_newsletter'), ENT_QUOTES, 'UTF-8') ?>"
                               class="w-full bg-surface-container border border-outline-variant/60 rounded-lg px-3 py-2 text-xs text-on-surface focus:ring-1 focus:ring-primary focus:border-primary outline-none transition-all">
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-mono font-bold uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('templates.ui.subject_line'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" id="template-subject-input" x-model="form.subject" @input.debounce.300ms="refreshPreview()" required placeholder="e.g. Your updates for {{name}} are here..."
                               class="w-full bg-surface-container border border-outline-variant/60 rounded-lg px-3 py-2 text-xs text-on-surface focus:ring-1 focus:ring-primary focus:border-primary outline-none transition-all">
                    </div>
                </div>

                <?php if (!\App\Lib\Edition::can('visual_builder_pro_blocks')): ?>
                <!-- A template saved with Pro blocks or a custom theme opens as HTML; its visual design is kept as saved -->
                <div x-show="proLocked" x-cloak class="px-4 py-2.5 rounded-xl bg-tertiary/10 border border-tertiary/20 text-xs text-on-surface-variant flex items-start gap-2" data-template-pro-note role="status">
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars(__('edition.template_pro_blocks_note'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <?php endif; ?>

                <!-- Editor & Preview Split Panel (2 Columns) -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 min-h-[460px]">

                    <!-- 1a. Visual Drag and Drop Block Builder -->
                    <div id="templates-visual-builder" x-show="editorMode === 'visual'" class="flex flex-col rounded-xl border border-outline-variant/60 overflow-hidden bg-surface-container-low shadow-md min-h-[460px]">
                        <!-- Visual Builder Header Bar -->
                        <div class="bg-surface-container-high px-4 py-2 border-b border-outline-variant/60 flex items-center justify-between text-[11px] font-mono text-on-surface-variant">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-primary flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                                    </svg>
                                    <span><?= htmlspecialchars(__('templates.mode.visual'), ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                                <span class="text-[10px] text-on-surface-variant/60" x-text="(builder && builder.blocks ? builder.blocks.length : 0) + ' blocks'"></span>
                            </div>

                            <div class="flex items-center gap-2">
<?php if (\App\Lib\Edition::can('visual_theme_customizer')): ?>
                                <!-- Global Theme Toggle Button -->
                                <button type="button" @click="showThemeSettings = !showThemeSettings"
                                        :class="showThemeSettings ? 'bg-primary text-on-primary font-bold' : 'bg-surface-container hover:bg-surface-bright text-on-surface'"
                                        class="px-2.5 py-1 rounded text-[10px] flex items-center gap-1.5 transition-all shadow-sm">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4 4 4 0 014-4c.7 0 1.37.18 1.96.5L14 8.44A6 6 0 1118 12l-5.06 5.06c.32.59.5 1.26.5 1.96a4 4 0 01-4 4h-2.46z"/>
                                    </svg>
                                    <span><?= htmlspecialchars(__('templates.theme.title'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <svg class="w-2.5 h-2.5 transform transition-transform" :class="showThemeSettings ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
<?php else: ?>
                                <!-- Theme Settings (Pro) -->
                                <button type="button" data-pro-gate="visual_theme_customizer" class="px-2.5 py-1 rounded text-[10px] flex items-center gap-1.5 transition-all shadow-sm bg-surface-container hover:bg-surface-bright text-on-surface">
                                    <span><?= htmlspecialchars(__('templates.theme.title'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                                </button>
<?php endif; ?>

                            </div>
                        </div>

<?php if (\App\Lib\Edition::can('visual_theme_customizer')): ?>
                        <!-- Global Theme & Preheader Settings Drawer -->
                        <div x-show="showThemeSettings" x-cloak class="p-3.5 bg-surface-container border-b border-outline-variant/60 space-y-3">
                            <template x-if="builder"><div class="space-y-3">
                            <div>
                                <label class="text-[10px] font-mono font-bold uppercase tracking-wider text-on-surface-variant flex items-center gap-1.5 mb-1">
                                    <span><?= htmlspecialchars(__('templates.theme.preheader'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-[9px] lowercase font-normal opacity-70">(snippet shown in inbox next to subject)</span>
                                </label>
                                <input type="text" x-model="builder.theme.preheader" @input.debounce.300ms="onBlockChanged()"
                                       placeholder="<?= htmlspecialchars(__('templates.theme.preheader_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                       class="w-full bg-surface-container-high border border-outline-variant/70 rounded-lg px-3 py-1.5 text-xs text-on-surface focus:outline-none focus:ring-1 focus:ring-primary">
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                                <div>
                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.theme.backdrop'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <div class="flex items-center gap-1.5">
                                        <input type="color" x-model="builder.theme.backdrop_color" @change="onBlockChanged()" class="w-6 h-6 rounded cursor-pointer border-0 bg-transparent p-0">
                                        <input type="text" x-model="builder.theme.backdrop_color" @input.debounce.300ms="onBlockChanged()" class="w-full font-mono text-[11px] bg-surface-container-high border border-outline-variant/60 rounded px-1.5 py-1 text-on-surface">
                                    </div>
                                </div>
                                <div>
                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.theme.card_bg'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <div class="flex items-center gap-1.5">
                                        <input type="color" x-model="builder.theme.card_color" @change="onBlockChanged()" class="w-6 h-6 rounded cursor-pointer border-0 bg-transparent p-0">
                                        <input type="text" x-model="builder.theme.card_color" @input.debounce.300ms="onBlockChanged()" class="w-full font-mono text-[11px] bg-surface-container-high border border-outline-variant/60 rounded px-1.5 py-1 text-on-surface">
                                    </div>
                                </div>
                                <div>
                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.theme.accent'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <div class="flex items-center gap-1.5">
                                        <input type="color" x-model="builder.theme.accent_color" @change="onBlockChanged()" class="w-6 h-6 rounded cursor-pointer border-0 bg-transparent p-0">
                                        <input type="text" x-model="builder.theme.accent_color" @input.debounce.300ms="onBlockChanged()" class="w-full font-mono text-[11px] bg-surface-container-high border border-outline-variant/60 rounded px-1.5 py-1 text-on-surface">
                                    </div>
                                </div>
                                <div>
                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.theme.font'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <select x-model="builder.theme.font_family" @change="onBlockChanged()" class="w-full text-[11px] bg-surface-container-high border border-outline-variant/60 rounded px-1.5 py-1 text-on-surface">
                                        <option value="sans">Sans-serif (Modern)</option>
                                        <option value="serif">Serif (Editorial)</option>
                                        <option value="system"><?= htmlspecialchars(__('templates.builder.system_native'), ENT_QUOTES, 'UTF-8') ?></option>
                                    </select>
                                </div>
                            </div>
                            </div></template>
                        </div>
<?php endif; ?>


                        <!-- 9-Block Quick Add Palette Bar -->
                        <div class="p-2.5 bg-surface-container border-b border-outline-variant/60 flex items-center gap-1.5 overflow-x-auto custom-scrollbar">
                            <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-on-surface-variant shrink-0 mr-1"><?= htmlspecialchars(__('templates.blocks.add'), ENT_QUOTES, 'UTF-8') ?>:</span>
                            <button type="button" @click="addBlock('header')" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-surface-container-high hover:bg-primary/20 hover:text-primary text-[11px] font-medium text-on-surface shrink-0 border border-outline-variant/60 transition-all">
                                <span>🏷️ <?= htmlspecialchars(__('templates.blocks.header'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
<?php if (\App\Lib\Edition::can('visual_builder_pro_blocks')): ?>
                            <button type="button" @click="addBlock('hero')" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-surface-container-high hover:bg-primary/20 hover:text-primary text-[11px] font-medium text-on-surface shrink-0 border border-outline-variant/60 transition-all">
                                <span>🌟 <?= htmlspecialchars(__('templates.blocks.hero'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
<?php else: ?>
                            <button type="button" data-pro-gate="visual_builder_pro_blocks" class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg bg-surface-container-high text-[11px] font-medium text-on-surface-variant shrink-0">
                                <span><?= htmlspecialchars(__('templates.blocks.hero'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
<?php endif; ?>
                            <button type="button" @click="addBlock('heading')" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-surface-container-high hover:bg-primary/20 hover:text-primary text-[11px] font-medium text-on-surface shrink-0 border border-outline-variant/60 transition-all">
                                <span>🔤 <?= htmlspecialchars(__('templates.blocks.heading'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="addBlock('text')" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-surface-container-high hover:bg-primary/20 hover:text-primary text-[11px] font-medium text-on-surface shrink-0 border border-outline-variant/60 transition-all">
                                <span>📝 <?= htmlspecialchars(__('templates.blocks.text'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="addBlock('image')" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-surface-container-high hover:bg-primary/20 hover:text-primary text-[11px] font-medium text-on-surface shrink-0 border border-outline-variant/60 transition-all">
                                <span>🖼️ <?= htmlspecialchars(__('templates.blocks.image'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="addBlock('button')" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-surface-container-high hover:bg-primary/20 hover:text-primary text-[11px] font-medium text-on-surface shrink-0 border border-outline-variant/60 transition-all">
                                <span>🔘 <?= htmlspecialchars(__('templates.blocks.button'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
<?php if (\App\Lib\Edition::can('visual_builder_pro_blocks')): ?>
                            <button type="button" @click="addBlock('columns')" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-surface-container-high hover:bg-primary/20 hover:text-primary text-[11px] font-medium text-on-surface shrink-0 border border-outline-variant/60 transition-all">
                                <span>📰 <?= htmlspecialchars(__('templates.blocks.columns'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
<?php else: ?>
                            <button type="button" data-pro-gate="visual_builder_pro_blocks" class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg bg-surface-container-high text-[11px] font-medium text-on-surface-variant shrink-0">
                                <span><?= htmlspecialchars(__('templates.blocks.columns'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
<?php endif; ?>
                            <button type="button" @click="addBlock('divider')" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-surface-container-high hover:bg-primary/20 hover:text-primary text-[11px] font-medium text-on-surface shrink-0 border border-outline-variant/60 transition-all">
                                <span>➖ <?= htmlspecialchars(__('templates.blocks.divider'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <button type="button" @click="addBlock('footer')" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-surface-container-high hover:bg-primary/20 hover:text-primary text-[11px] font-medium text-on-surface shrink-0 border border-outline-variant/60 transition-all">
                                <span>⚖️ <?= htmlspecialchars(__('templates.blocks.footer'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                        </div>

                        <!-- Canvas Blocks List (Draggable Cards) -->
                        <div class="flex-1 overflow-y-auto max-h-[580px] p-3 space-y-3 custom-scrollbar bg-surface-container-lowest">
                            <!-- Empty Canvas State -->
                            <template x-if="!builder || !builder.blocks || builder.blocks.length === 0">
                                <div class="py-12 px-4 text-center text-on-surface-variant flex flex-col items-center gap-2 border-2 border-dashed border-outline-variant/60 rounded-xl">
                                    <p class="text-xs font-medium"><?= htmlspecialchars(__('templates.builder.your_canvas_is_empty'), ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="text-[11px] text-on-surface-variant/70"><?= htmlspecialchars(__('templates.builder.click_any_block_above_to_start_building_yo'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </template>

                            <!-- Blocks Loop -->
                            <template x-for="(block, bIndex) in (builder ? builder.blocks : [])" :key="block.id || bIndex">
                                <div class="rounded-xl border border-outline-variant/60 bg-surface-container overflow-hidden shadow-sm hover:border-primary/50 transition-all"
                                     draggable="true"
                                     @dragstart="onBlockDragStart($event, bIndex)"
                                     @dragover.prevent="onBlockDragOver($event, bIndex)"
                                     @drop.prevent="onBlockDrop($event, bIndex)"
                                     @dragend="onBlockDragEnd()">

                                    <!-- Block Header -->
                                    <div class="px-3 py-2 bg-surface-container-high/70 border-b border-outline-variant/40 flex items-center justify-between text-xs">
                                        <div class="flex items-center gap-2 cursor-grab active:cursor-grabbing">
                                            <span class="text-on-surface-variant/70 hover:text-on-surface select-none font-bold">⋮⋮</span>
                                            <span class="font-bold text-primary capitalize flex items-center gap-1.5" x-text="getBlockIcon(block.type) + ' ' + (block.type === 'columns' ? <?= htmlspecialchars(json_encode(__('templates.builder.two_columns'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : block.type)"></span>
                                            <span class="text-[10px] font-mono text-on-surface-variant/60" x-text="'#' + (bIndex + 1)"></span>
                                        </div>

                                        <div class="flex items-center gap-1">
                                            <!-- Up -->
                                            <button type="button" @click="moveBlockUp(bIndex)" :disabled="bIndex === 0"
                                                    class="p-1 rounded hover:bg-surface-bright text-on-surface-variant hover:text-on-surface disabled:opacity-20 transition-colors" title="<?= htmlspecialchars(__('templates.builder.move_up'), ENT_QUOTES, 'UTF-8') ?>">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                                            </button>
                                            <!-- Down -->
                                            <button type="button" @click="moveBlockDown(bIndex)" :disabled="bIndex === builder.blocks.length - 1"
                                                    class="p-1 rounded hover:bg-surface-bright text-on-surface-variant hover:text-on-surface disabled:opacity-20 transition-colors" title="<?= htmlspecialchars(__('templates.builder.move_down'), ENT_QUOTES, 'UTF-8') ?>">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                            </button>
                                            <!-- Duplicate -->
                                            <button type="button" @click="duplicateBlock(bIndex)"
                                                    class="p-1 rounded hover:bg-surface-bright text-on-surface-variant hover:text-primary transition-colors" title="<?= htmlspecialchars(__('templates.builder.duplicate_block'), ENT_QUOTES, 'UTF-8') ?>">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                            </button>
                                            <!-- Delete -->
                                            <button type="button" @click="removeBlock(bIndex)"
                                                    class="p-1 rounded hover:bg-error/10 text-on-surface-variant hover:text-error transition-colors" title="<?= htmlspecialchars(__('templates.builder.delete_block'), ENT_QUOTES, 'UTF-8') ?>">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Block Body Controls -->
                                    <div class="p-3 text-xs space-y-2.5">

                                        <!-- TYPE 1: HEADER -->
                                        <template x-if="block.type === 'header'">
                                            <div class="space-y-2">
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.logo_text'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <input type="text" x-model="block.data.logo_text" @input.debounce.300ms="onBlockChanged()" placeholder="<?= htmlspecialchars(__('templates.builder.brand_name'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1.5 text-xs text-on-surface">
                                                    </div>
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.logo_image_url'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <div class="flex items-center gap-1">
                                                            <input type="text" x-model="block.data.logo_url" @input.debounce.300ms="onBlockChanged()" placeholder="https://..." class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1.5 text-xs text-on-surface">
<?php if (\App\Lib\Edition::can('media_library')): ?>
                                                            <button type="button" @click="chooseMediaForBlock(bIndex, 'logo_url')" class="px-2 py-1.5 rounded bg-surface-container-high hover:bg-surface-bright border border-outline-variant/60 text-primary text-[10px] font-bold shrink-0"><?= htmlspecialchars(__('templates.builder.browse'), ENT_QUOTES, 'UTF-8') ?></button>
<?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="grid grid-cols-3 gap-2">
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1">Width (px)</label>
                                                        <input type="number" x-model.number="block.data.logo_width" @input.debounce.300ms="onBlockChanged()" min="40" max="400" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface">
                                                    </div>
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.align'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <select x-model="block.data.align" @change="onBlockChanged()" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface">
                                                            <option value="left"><?= htmlspecialchars(__('templates.builder.left'), ENT_QUOTES, 'UTF-8') ?></option>
                                                            <option value="center"><?= htmlspecialchars(__('templates.builder.center'), ENT_QUOTES, 'UTF-8') ?></option>
                                                            <option value="right"><?= htmlspecialchars(__('templates.builder.right'), ENT_QUOTES, 'UTF-8') ?></option>
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.bg_color'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <input type="color" x-model="block.data.bg_color" @change="onBlockChanged()" class="w-full h-7 rounded cursor-pointer bg-transparent border-0 p-0">
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- TYPE 2: HERO -->
<?php if (\App\Lib\Edition::can('visual_builder_pro_blocks')): ?>
                                        <template x-if="block.type === 'hero'">
                                            <div class="space-y-2">
                                                <div>
                                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.headline'), ENT_QUOTES, 'UTF-8') ?></label>
                                                    <input type="text" x-model="block.data.headline" @input.debounce.300ms="onBlockChanged()" placeholder="<?= htmlspecialchars(__('templates.builder.hero_headline'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1.5 text-xs text-on-surface font-bold">
                                                </div>
                                                <div>
                                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.subhead'), ENT_QUOTES, 'UTF-8') ?></label>
                                                    <textarea x-model="block.data.subhead" @input.debounce.300ms="onBlockChanged()" rows="2" placeholder="<?= htmlspecialchars(__('templates.builder.supporting_text'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1.5 text-xs text-on-surface"></textarea>
                                                </div>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.hero_image_url'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <div class="flex items-center gap-1">
                                                            <input type="text" x-model="block.data.image_url" @input.debounce.300ms="onBlockChanged()" placeholder="https://..." class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1.5 text-xs text-on-surface">
                                                            <button type="button" @click="chooseMediaForBlock(bIndex, 'image_url')" class="px-2 py-1.5 rounded bg-surface-container-high hover:bg-surface-bright border border-outline-variant/60 text-primary text-[10px] font-bold shrink-0"><?= htmlspecialchars(__('templates.builder.browse'), ENT_QUOTES, 'UTF-8') ?></button>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.button_text'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <input type="text" x-model="block.data.button_text" @input.debounce.300ms="onBlockChanged()" placeholder="<?= htmlspecialchars(__('templates.builder.action_button'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1.5 text-xs text-on-surface">
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.button_link_url'), ENT_QUOTES, 'UTF-8') ?></label>
                                                    <input type="text" x-model="block.data.button_url" @input.debounce.300ms="onBlockChanged()" placeholder="https://example.com" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1.5 text-xs text-on-surface">
                                                </div>
                                            </div>
                                        </template>

                                        <!-- TYPE 3: HEADING -->
<?php endif; ?>

                                        <template x-if="block.type === 'heading'">
                                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                                <div class="sm:col-span-2">
                                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.heading_text'), ENT_QUOTES, 'UTF-8') ?></label>
                                                    <input type="text" x-model="block.data.text" @input.debounce.300ms="onBlockChanged()" placeholder="<?= htmlspecialchars(__('templates.builder.heading_text_2'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1.5 text-xs text-on-surface font-semibold">
                                                </div>
                                                <div>
                                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.level_size'), ENT_QUOTES, 'UTF-8') ?></label>
                                                    <select x-model.number="block.data.level" @change="onBlockChanged()" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1.5 text-xs text-on-surface">
                                                        <option value="1">H1 (Large)</option>
                                                        <option value="2">H2 (Medium)</option>
                                                        <option value="3">H3 (Small)</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- TYPE 4: TEXT -->
                                        <template x-if="block.type === 'text'">
                                            <div class="space-y-2">
                                                <div>
                                                    <div class="flex items-center justify-between mb-1">
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant">Paragraph Content (HTML or Plain Text)</label>
                                                        <div class="flex items-center gap-1 text-[10px] text-primary">
                                                            <button type="button" @click="insertTokenIntoBlock(bIndex, '{{first_name}}')" class="hover:underline">{{first_name}}</button>
                                                            <span>•</span>
                                                            <button type="button" @click="insertTokenIntoBlock(bIndex, '{{email}}')" class="hover:underline">{{email}}</button>
                                                        </div>
                                                    </div>
                                                    <textarea x-model="block.data.content" @input.debounce.300ms="onBlockChanged()" rows="4" placeholder="<?= htmlspecialchars(__('templates.builder.write_your_paragraph'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded-lg p-2.5 text-xs text-on-surface font-sans leading-relaxed"></textarea>
                                                </div>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.alignment'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <select x-model="block.data.align" @change="onBlockChanged()" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface">
                                                            <option value="left"><?= htmlspecialchars(__('templates.builder.left'), ENT_QUOTES, 'UTF-8') ?></option>
                                                            <option value="center"><?= htmlspecialchars(__('templates.builder.center'), ENT_QUOTES, 'UTF-8') ?></option>
                                                            <option value="right"><?= htmlspecialchars(__('templates.builder.right'), ENT_QUOTES, 'UTF-8') ?></option>
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1">Font Size (px)</label>
                                                        <input type="number" x-model.number="block.data.font_size" @input.debounce.300ms="onBlockChanged()" min="12" max="28" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface">
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- TYPE 5: IMAGE -->
                                        <template x-if="block.type === 'image'">
                                            <div class="space-y-2">
                                                <div>
                                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.image_url'), ENT_QUOTES, 'UTF-8') ?></label>
                                                    <div class="flex items-center gap-1.5">
                                                        <input type="text" x-model="block.data.url" @input.debounce.300ms="onBlockChanged()" placeholder="https://..." class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1.5 text-xs text-on-surface">
<?php if (\App\Lib\Edition::can('media_library')): ?>
                                                        <button type="button" @click="chooseMediaForBlock(bIndex, 'url')" class="px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright border border-outline-variant/60 text-primary text-xs font-bold shrink-0 flex items-center gap-1">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                            <span><?= htmlspecialchars(__('templates.builder.browse'), ENT_QUOTES, 'UTF-8') ?></span>
                                                        </button>
<?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.alt_text'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <input type="text" x-model="block.data.alt" @input.debounce.300ms="onBlockChanged()" placeholder="Description" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface">
                                                    </div>
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1">Width (px)</label>
                                                        <input type="number" x-model.number="block.data.width" @input.debounce.300ms="onBlockChanged()" min="40" max="600" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface">
                                                    </div>
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.align'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <select x-model="block.data.align" @change="onBlockChanged()" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface">
                                                            <option value="center"><?= htmlspecialchars(__('templates.builder.center'), ENT_QUOTES, 'UTF-8') ?></option>
                                                            <option value="left"><?= htmlspecialchars(__('templates.builder.left'), ENT_QUOTES, 'UTF-8') ?></option>
                                                            <option value="right"><?= htmlspecialchars(__('templates.builder.right'), ENT_QUOTES, 'UTF-8') ?></option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1">Optional Link URL (Clickable)</label>
                                                    <input type="text" x-model="block.data.link_url" @input.debounce.300ms="onBlockChanged()" placeholder="https://..." class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1 text-xs text-on-surface">
                                                </div>
                                            </div>
                                        </template>

                                        <!-- TYPE 6: BUTTON -->
                                        <template x-if="block.type === 'button'">
                                            <div class="space-y-2">
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.button_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <input type="text" x-model="block.data.text" @input.debounce.300ms="onBlockChanged()" placeholder="<?= htmlspecialchars(__('templates.builder.click_here'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1.5 text-xs text-on-surface font-bold">
                                                    </div>
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.target_url'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <input type="text" x-model="block.data.url" @input.debounce.300ms="onBlockChanged()" placeholder="https://..." class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1.5 text-xs text-on-surface">
                                                    </div>
                                                </div>
                                                <div class="grid grid-cols-3 gap-2">
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.bg_color'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <input type="color" x-model="block.data.bg_color" @change="onBlockChanged()" class="w-full h-7 rounded cursor-pointer bg-transparent border-0 p-0">
                                                    </div>
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.text_color'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <input type="color" x-model="block.data.text_color" @change="onBlockChanged()" class="w-full h-7 rounded cursor-pointer bg-transparent border-0 p-0">
                                                    </div>
                                                    <div>
                                                        <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.align'), ENT_QUOTES, 'UTF-8') ?></label>
                                                        <select x-model="block.data.align" @change="onBlockChanged()" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface">
                                                            <option value="center"><?= htmlspecialchars(__('templates.builder.center'), ENT_QUOTES, 'UTF-8') ?></option>
                                                            <option value="left"><?= htmlspecialchars(__('templates.builder.left'), ENT_QUOTES, 'UTF-8') ?></option>
                                                            <option value="right"><?= htmlspecialchars(__('templates.builder.right'), ENT_QUOTES, 'UTF-8') ?></option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- TYPE 7: COLUMNS (2 COLUMNS) -->
<?php if (\App\Lib\Edition::can('visual_builder_pro_blocks')): ?>
                                        <template x-if="block.type === 'columns'">
                                            <div class="space-y-3">
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-2 bg-surface-container-lowest/60 rounded-lg border border-outline-variant/40">
                                                    <!-- Column 1 -->
                                                    <div class="space-y-1.5 border-b sm:border-b-0 sm:border-r border-outline-variant/40 pb-2 sm:pb-0 sm:pr-2">
                                                        <span class="text-[10px] font-mono font-bold uppercase text-primary"><?= htmlspecialchars(__('templates.builder.column_1'), ENT_QUOTES, 'UTF-8') ?></span>
                                                        <input type="text" x-model="block.data.col1_title" @input.debounce.300ms="onBlockChanged()" placeholder="<?= htmlspecialchars(__('templates.builder.col_1_title'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface font-semibold">
                                                        <textarea x-model="block.data.col1_text" @input.debounce.300ms="onBlockChanged()" rows="2" placeholder="<?= htmlspecialchars(__('templates.builder.col_1_text'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface"></textarea>
                                                        <div class="flex items-center gap-1">
                                                            <input type="text" x-model="block.data.col1_image" @input.debounce.300ms="onBlockChanged()" placeholder="<?= htmlspecialchars(__('templates.builder.image_url_2'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-[11px] text-on-surface">
                                                            <button type="button" @click="chooseMediaForBlock(bIndex, 'col1_image')" class="px-2 py-1 rounded bg-surface-container-high hover:bg-surface-bright text-primary text-[10px] font-bold border border-outline-variant/60"><?= htmlspecialchars(__('templates.builder.browse'), ENT_QUOTES, 'UTF-8') ?></button>
                                                        </div>
                                                        <input type="text" x-model="block.data.col1_button_text" @input.debounce.300ms="onBlockChanged()" placeholder="<?= htmlspecialchars(__('templates.builder.button_text'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-[11px] text-on-surface">
                                                        <input type="text" x-model="block.data.col1_button_url" @input.debounce.300ms="onBlockChanged()" placeholder="https://..." class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-[11px] text-on-surface">
                                                    </div>

                                                    <!-- Column 2 -->
                                                    <div class="space-y-1.5 sm:pl-1">
                                                        <span class="text-[10px] font-mono font-bold uppercase text-primary"><?= htmlspecialchars(__('templates.builder.column_2'), ENT_QUOTES, 'UTF-8') ?></span>
                                                        <input type="text" x-model="block.data.col2_title" @input.debounce.300ms="onBlockChanged()" placeholder="<?= htmlspecialchars(__('templates.builder.col_2_title'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface font-semibold">
                                                        <textarea x-model="block.data.col2_text" @input.debounce.300ms="onBlockChanged()" rows="2" placeholder="<?= htmlspecialchars(__('templates.builder.col_2_text'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface"></textarea>
                                                        <div class="flex items-center gap-1">
                                                            <input type="text" x-model="block.data.col2_image" @input.debounce.300ms="onBlockChanged()" placeholder="<?= htmlspecialchars(__('templates.builder.image_url_2'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-[11px] text-on-surface">
                                                            <button type="button" @click="chooseMediaForBlock(bIndex, 'col2_image')" class="px-2 py-1 rounded bg-surface-container-high hover:bg-surface-bright text-primary text-[10px] font-bold border border-outline-variant/60"><?= htmlspecialchars(__('templates.builder.browse'), ENT_QUOTES, 'UTF-8') ?></button>
                                                        </div>
                                                        <input type="text" x-model="block.data.col2_button_text" @input.debounce.300ms="onBlockChanged()" placeholder="<?= htmlspecialchars(__('templates.builder.button_text'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-[11px] text-on-surface">
                                                        <input type="text" x-model="block.data.col2_button_url" @input.debounce.300ms="onBlockChanged()" placeholder="https://..." class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-[11px] text-on-surface">
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- TYPE 8: DIVIDER -->
<?php endif; ?>

                                        <template x-if="block.type === 'divider'">
                                            <div class="grid grid-cols-3 gap-2">
                                                <div>
                                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.style'), ENT_QUOTES, 'UTF-8') ?></label>
                                                    <select x-model="block.data.style" @change="onBlockChanged()" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface">
                                                        <option value="solid"><?= htmlspecialchars(__('templates.builder.solid'), ENT_QUOTES, 'UTF-8') ?></option>
                                                        <option value="dashed"><?= htmlspecialchars(__('templates.builder.dashed'), ENT_QUOTES, 'UTF-8') ?></option>
                                                        <option value="dotted"><?= htmlspecialchars(__('templates.builder.dotted'), ENT_QUOTES, 'UTF-8') ?></option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.color'), ENT_QUOTES, 'UTF-8') ?></label>
                                                    <input type="color" x-model="block.data.color" @change="onBlockChanged()" class="w-full h-7 rounded cursor-pointer bg-transparent border-0 p-0">
                                                </div>
                                                <div>
                                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1">Height (px)</label>
                                                    <input type="number" x-model.number="block.data.height" @input.debounce.300ms="onBlockChanged()" min="8" max="64" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2 py-1 text-xs text-on-surface">
                                                </div>
                                            </div>
                                        </template>

                                        <!-- TYPE 9: FOOTER -->
                                        <template x-if="block.type === 'footer'">
                                            <div class="space-y-2">
                                                <div>
                                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.custom_text_disclaimer'), ENT_QUOTES, 'UTF-8') ?></label>
                                                    <textarea x-model="block.data.custom_text" @input.debounce.300ms="onBlockChanged()" rows="2" placeholder="<?= htmlspecialchars(__('templates.builder.you_received_this_email_because'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1 text-xs text-on-surface"></textarea>
                                                </div>
                                                <div>
                                                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant block mb-1"><?= htmlspecialchars(__('templates.builder.postal_address_organization'), ENT_QUOTES, 'UTF-8') ?></label>
                                                    <input type="text" x-model="block.data.address" @input.debounce.300ms="onBlockChanged()" placeholder="<?= htmlspecialchars(__('templates.builder.company_name_123_street'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container-high border border-outline-variant/60 rounded px-2.5 py-1 text-xs text-on-surface">
                                                </div>
                                                <div class="flex items-center gap-4 text-xs">
                                                    <label class="flex items-center gap-1.5 cursor-pointer">
                                                        <input type="checkbox" x-model="block.data.include_unsubscribe" @change="onBlockChanged()" class="rounded border-outline-variant text-primary focus:ring-primary">
                                                        <span><?= htmlspecialchars(__('templates.builder.include_unsubscribe_link'), ENT_QUOTES, 'UTF-8') ?></span>
                                                    </label>
                                                    <label class="flex items-center gap-1.5 cursor-pointer">
                                                        <input type="checkbox" x-model="block.data.include_preferences" @change="onBlockChanged()" class="rounded border-outline-variant text-primary focus:ring-primary">
                                                        <span><?= htmlspecialchars(__('templates.builder.include_preferences_link'), ENT_QUOTES, 'UTF-8') ?></span>
                                                    </label>
                                                </div>
                                            </div>
                                        </template>

                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- 1b. Left Editor: HTML Code Editor -->
                    <div id="templates-editor" x-show="editorMode === 'code'" class="flex flex-col rounded-xl border border-outline-variant/60 overflow-hidden bg-surface-container-lowest shadow-md">
                        <!-- Code Editor Header Bar -->
                        <div class="bg-surface-container-high px-4 py-2 border-b border-outline-variant/60 flex items-center justify-between text-[11px] font-mono text-on-surface-variant">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-primary"><?= htmlspecialchars(__('templates.ui.html_editor'), ENT_QUOTES, 'UTF-8') ?></span>
                                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#templates-editor'), ENT_QUOTES, 'UTF-8') ?>"
                                   target="_blank"
                                   title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                                   class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </a>
                                <span class="text-[10px] text-on-surface-variant/60">UTF-8</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-[10px]" x-text="'Chars: ' + (form.html_body ? form.html_body.length : 0)"></span>
                                <button type="button" @click="formatHtml()" class="hover:text-primary transition-colors text-[10px] flex items-center gap-1">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                                    </svg>
                                    <span><?= htmlspecialchars(__('templates.ui.clean'), ENT_QUOTES, 'UTF-8') ?></span>
                                </button>
                            </div>
                        </div>

                        <!-- Code Editor Text Area -->
                        <div class="flex-1 flex bg-surface-container-lowest min-h-[380px] relative">
                            <textarea id="template-editor-textarea" dir="ltr"
                                      x-model="form.html_body"
                                      @input.debounce.300ms="refreshPreview()"
                                      @keydown.tab.prevent="insertTab($event)"
                                      placeholder="<!DOCTYPE html><html><body><p>Hello {{name}},</p></body></html>"
                                      spellcheck="false"
                                      class="editor-textarea w-full h-full p-4 font-mono text-xs leading-relaxed border-0 resize-none focus:outline-none focus:ring-0 custom-scrollbar"></textarea>
                        </div>
                    </div>

                    <!-- 2. Right Panel: Live Sandboxed Preview -->
                    <div id="templates-sandboxed-preview" class="flex flex-col rounded-xl border border-outline-variant/60 overflow-hidden bg-surface-container-high shadow-md">
                        <!-- Preview Header Bar with Device Switchers -->
                        <div class="bg-surface-container-high px-4 py-2 border-b border-outline-variant/60 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-mono font-bold uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars(__('campaigns.compose.preview_tab'), ENT_QUOTES, 'UTF-8') ?></span>
                                <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#templates-sandboxed-preview'), ENT_QUOTES, 'UTF-8') ?>"
                                   target="_blank"
                                   title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                                   class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </a>
                                <span class="text-[10px] text-on-surface-variant/60 font-mono truncate max-w-[130px]" x-text="previewSubject || form.subject || '(Subject Preview)'"></span>
                            </div>
                            <div class="flex items-center gap-1 bg-surface-container-lowest p-0.5 rounded-lg border border-outline-variant/40">
                                <button type="button" @click="previewDevice = 'desktop'"
                                        :class="previewDevice === 'desktop' ? 'bg-surface-bright text-primary font-bold' : 'text-on-surface-variant hover:text-on-surface'"
                                        class="p-1 rounded transition-colors" title="<?= htmlspecialchars(__('templates.ui.desktop_view'), ENT_QUOTES, 'UTF-8') ?>">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </button>
                                <button type="button" @click="previewDevice = 'mobile'"
                                        :class="previewDevice === 'mobile' ? 'bg-surface-bright text-primary font-bold' : 'text-on-surface-variant hover:text-on-surface'"
                                        class="p-1 rounded transition-colors" title="<?= htmlspecialchars(__('templates.ui.mobile_view'), ENT_QUOTES, 'UTF-8') ?>">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

<?php if (\App\Lib\Edition::can('contact_preview_cycler')): ?>
                        <!-- Real Subscriber Preview Cycler -->
                        <div class="px-4 py-1.5 bg-surface-container border-b border-outline-variant/40 flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="text-[10px] uppercase font-mono font-bold text-on-surface-variant/70 shrink-0"><?= htmlspecialchars(__('templates.preview.viewing_as'), ENT_QUOTES, 'UTF-8') ?>:</span>
                                <span class="font-semibold text-primary truncate" x-text="previewContact.name ? (previewContact.name + ' <' + previewContact.email + '>') : '<?= htmlspecialchars(__('templates.preview.subscriber_sample'), ENT_QUOTES, 'UTF-8') ?>'"></span>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button" @click="cyclePrevContact()"
                                        title="<?= htmlspecialchars(__('templates.preview.prev_subscriber'), ENT_QUOTES, 'UTF-8') ?>"
                                        class="px-2 py-0.5 rounded bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant transition-all">
                                    ‹
                                </button>
                                <button type="button" @click="cycleNextContact()"
                                        title="<?= htmlspecialchars(__('templates.preview.next_subscriber'), ENT_QUOTES, 'UTF-8') ?>"
                                        class="px-2 py-0.5 rounded bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant transition-all">
                                    ›
                                </button>
                            </div>
                        </div>
<?php else: ?>
                        <!-- Preview as a real subscriber (Pro) -->
                        <div class="px-4 py-1.5 bg-surface-container border-b border-outline-variant/40 flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="text-[10px] uppercase font-mono font-bold text-on-surface-variant/70 shrink-0"><?= htmlspecialchars(__('templates.preview.viewing_as'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="font-semibold text-primary truncate" x-text="previewContact.name ? (previewContact.name + ' <' + previewContact.email + '>') : ''"></span>
                            </div>
                            <button type="button" data-pro-gate="contact_preview_cycler" class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-surface-container-high text-on-surface-variant text-xs font-semibold border border-outline-variant shrink-0">
                                <span><?= htmlspecialchars(__('templates.preview.next_subscriber'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                        </div>
<?php endif; ?>


                        <!-- Preview Warnings if any -->
                        <template x-if="previewWarnings.length > 0">
                            <div class="p-2.5 bg-amber-500/10 border-b border-amber-500/30 text-amber-300 text-xs flex items-start gap-2">
                                <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                <div class="space-y-0.5">
                                    <template x-for="w in previewWarnings" :key="w">
                                        <p x-text="w"></p>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <!-- Sandboxed Iframe Container -->
                        <div class="flex-1 bg-slate-900/40 p-3 overflow-y-auto flex items-center justify-center min-h-[380px]">
                            <div :class="previewDevice === 'mobile' ? 'w-[320px] max-w-full shadow-2xl rounded-2xl border-4 border-slate-700' : 'w-full h-full shadow-lg rounded-lg border border-outline-variant/40'"
                                 class="h-full bg-white overflow-hidden transition-all duration-200 flex flex-col">
                                <iframe :srcdoc="previewHtml"
                                        sandbox="allow-same-origin"
                                        class="w-full h-full min-h-[360px] border-0 bg-white"></iframe>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Token Palette -->
                <div id="templates-placeholders" class="bg-surface-container-low rounded-xl border border-outline-variant/60 px-4 py-3">
                    <div class="flex items-center gap-4 overflow-x-auto custom-scrollbar text-xs">
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="text-[10px] font-mono text-on-surface-variant font-bold uppercase"><?= htmlspecialchars(__('templates.ui.template_tokens'), ENT_QUOTES, 'UTF-8') ?></span>
                            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#templates-placeholders'), ENT_QUOTES, 'UTF-8') ?>"
                               target="_blank"
                               title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                               class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </a>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" @click="insertPlaceholder('{{name}}')"
                                    class="bg-surface-container-high hover:bg-surface-bright text-primary text-[11px] font-mono px-2.5 py-1 rounded-lg border border-outline-variant/60 cursor-pointer hover:border-primary transition-all">
                                {{name}}
                            </button>
                            <button type="button" @click="insertPlaceholder('{{email}}')"
                                    class="bg-surface-container-high hover:bg-surface-bright text-primary text-[11px] font-mono px-2.5 py-1 rounded-lg border border-outline-variant/60 cursor-pointer hover:border-primary transition-all">
                                {{email}}
                            </button>
                            <button type="button" @click="insertPlaceholder('{{unsubscribe_link}}')"
                                    class="bg-surface-container-high hover:bg-surface-bright text-primary text-[11px] font-mono px-2.5 py-1 rounded-lg border border-outline-variant/60 cursor-pointer hover:border-primary transition-all">
                                {{unsubscribe_link}}
                            </button>
                        </div>

                        <div class="w-px h-4 bg-outline-variant shrink-0"></div>

                        <span class="text-[10px] font-mono text-on-surface-variant font-bold uppercase shrink-0"><?= htmlspecialchars(__('templates.ui.rss_feed'), ENT_QUOTES, 'UTF-8') ?></span>
                        <div class="flex items-center gap-1.5 shrink-0">
<?php if (\App\Lib\Edition::can('schedules_rss_posts')): ?>
                            <button type="button" @click="insertPlaceholder('{{posts}}')"
                                    class="bg-surface-container-high hover:bg-surface-bright text-secondary text-[11px] font-mono px-2.5 py-1 rounded-lg border border-outline-variant/60 cursor-pointer hover:border-secondary transition-all">
                                {{posts}}
                            </button>
<?php else: ?>
                            <button type="button" data-pro-gate="schedules_rss_posts" class="bg-surface-container-high text-on-surface-variant text-[11px] font-mono px-2.5 py-1 rounded-lg border border-outline-variant/60 inline-flex items-center gap-1.5">
                                {{posts}}
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
<?php endif; ?>
                            <button type="button" @click="insertPlaceholder('{{feed_title}}')"
                                    class="bg-surface-container-high hover:bg-surface-bright text-secondary text-[11px] font-mono px-2.5 py-1 rounded-lg border border-outline-variant/60 cursor-pointer hover:border-secondary transition-all">
                                {{feed_title}}
                            </button>
                            <button type="button" @click="insertPlaceholder('{{posts_count}}')"
                                    class="bg-surface-container-high hover:bg-surface-bright text-secondary text-[11px] font-mono px-2.5 py-1 rounded-lg border border-outline-variant/60 cursor-pointer hover:border-secondary transition-all">
                                {{posts_count}}
                            </button>
                            <button type="button" @click="insertPlaceholder('{{latest_post_title}}')"
                                    class="bg-surface-container-high hover:bg-surface-bright text-secondary text-[11px] font-mono px-2.5 py-1 rounded-lg border border-outline-variant/60 cursor-pointer hover:border-secondary transition-all">
                                {{latest_post_title}}
                            </button>
                        </div>

                        <div class="w-px h-4 bg-outline-variant shrink-0"></div>

                        <span class="text-[10px] font-mono text-on-surface-variant font-bold uppercase shrink-0"><?= htmlspecialchars(__('posts.tokens.label'), ENT_QUOTES, 'UTF-8') ?></span>
                        <div class="flex items-center gap-1.5 shrink-0">
<?php if (\App\Lib\Edition::can('schedules_rss_posts')): ?>
                            <button type="button" @click="insertPlaceholder('{{news_posts}}')"
                                    class="bg-surface-container-high hover:bg-surface-bright text-tertiary text-[11px] font-mono px-2.5 py-1 rounded-lg border border-outline-variant/60 cursor-pointer">
                                {{news_posts}}
                            </button>
<?php else: ?>
                            <button type="button" data-pro-gate="schedules_rss_posts" class="bg-surface-container-high text-on-surface-variant text-[11px] font-mono px-2.5 py-1 rounded-lg border border-outline-variant/60 inline-flex items-center gap-1.5">
                                {{news_posts}}
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
<?php endif; ?>
<?php if (\App\Lib\Edition::can('schedules_rss_posts')): ?>
                            <button type="button" @click="insertPlaceholder('{{news_posts_count}}')"
                                    class="bg-surface-container-high hover:bg-surface-bright text-tertiary text-[11px] font-mono px-2.5 py-1 rounded-lg border border-outline-variant/60 cursor-pointer">
                                {{news_posts_count}}
                            </button>
<?php else: ?>
                            <button type="button" data-pro-gate="schedules_rss_posts" class="bg-surface-container-high text-on-surface-variant text-[11px] font-mono px-2.5 py-1 rounded-lg border border-outline-variant/60 inline-flex items-center gap-1.5">
                                {{news_posts_count}}
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-tertiary/10 text-tertiary border border-tertiary/40"><?= htmlspecialchars(__('edition.badge_pro'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
<?php endif; ?>
                            <button type="button" @click="insertPlaceholder('{{news_latest_post_title}}')"
                                    class="bg-surface-container-high hover:bg-surface-bright text-tertiary text-[11px] font-mono px-2.5 py-1 rounded-lg border border-outline-variant/60 cursor-pointer">
                                {{news_latest_post_title}}
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- 2b. POSTS WORKSPACE (News Posts)                      -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <?php if (\App\Lib\Edition::can('schedules_rss_posts')): ?>
    <?php include __DIR__ . '/partials/posts_workspace.php'; ?>
    <?php endif; ?>

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- 3. AI ASSIST SLIDE-IN PANEL (Drawer width 420px)            -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <?php include __DIR__ . '/partials/ai_assist_panel.php'; ?>

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- 4. SEND TEST EMAIL MODAL                                    -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <div x-show="testModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm">
        <div id="templates-test-send" @click.away="testModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-4">
            <div class="flex items-center justify-between border-b border-outline-variant/40 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-lg bg-primary/10 text-primary">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5">
                            <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('campaigns.test_modal_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#templates-test-send'), ENT_QUOTES, 'UTF-8') ?>"
                               target="_blank"
                               title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                               class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </a>
                        </div>
                        <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('templates.ui.verify_formatting_and_delivery_before_br'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
                <button type="button" @click="testModalOpen = false" class="text-on-surface-variant hover:text-on-surface">✕</button>
            </div>

            <div class="space-y-3.5">
                <div class="space-y-1">
                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant"><?= htmlspecialchars(__('templates.ui.recipient_email'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="email" x-model="testTo" required placeholder="you@example.com"
                           class="w-full bg-surface-container-high border border-outline-variant/70 rounded-lg px-3.5 py-2 text-xs text-on-surface focus:border-primary focus:outline-none">
                </div>

                <div class="space-y-1">
                    <label class="text-[10px] font-mono font-bold uppercase text-on-surface-variant"><?= htmlspecialchars(__('templates.ui.send_via_smtp_profile'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select x-model="testSmtpId"
                            class="w-full bg-surface-container-high border border-outline-variant/70 rounded-lg px-3.5 py-2 text-xs text-on-surface focus:border-primary focus:outline-none">
                        <template x-for="p in smtpProfiles" :key="p.id">
                            <option :value="p.id" x-text="p.label + (p.is_default ? ' (Default)' : '') + ' — ' + p.host"></option>
                        </template>
                    </select>
                </div>

                <p class="text-[11px] text-on-surface-variant leading-relaxed">
                    Placeholders (e.g. <code class="font-mono text-primary">{{name}}</code>) will be rendered with sample test values.
                </p>
            </div>

            <div class="flex justify-end gap-2.5 pt-3 border-t border-outline-variant/40">
                <button type="button" @click="testModalOpen = false"
                        class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold">
                    <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="sendTestEmail()" :disabled="testSending || !testTo.trim()"
                        class="px-5 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-xs font-bold shadow-md disabled:opacity-50">
                    <span x-text="testSending ? <?= htmlspecialchars(json_encode(__('campaigns.test_modal_send_loading'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('settings.smtp.test.send'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- 5. IN-PAGE DELETE CONFIRMATION MODAL                        -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <div x-show="deleteModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm">
        <div @click.away="deleteModalOpen = false"
             class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-4">
            <div class="flex items-center gap-3">
                <div class="p-3 rounded-full bg-error/10 text-error">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('templates.ui.delete_template'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-xs text-on-surface-variant"><?= htmlspecialchars(__('templates.ui.remove_reusable_template'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <p class="text-xs text-on-surface leading-relaxed">
                Are you sure you want to delete template <strong class="text-primary" x-text="targetTemplate ? targetTemplate.name : ''"></strong>? Past campaigns retain their own snapshot of the subject and content.
            </p>

            <div class="flex justify-end gap-2.5 pt-2">
                <button type="button" @click="deleteModalOpen = false"
                        class="px-4 py-2 rounded-lg bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold">
                    <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="doDelete()" :disabled="deleting"
                        class="px-5 py-2 rounded-lg bg-error hover:brightness-110 text-white text-xs font-bold shadow-md">
                    <span x-text="deleting ? <?= htmlspecialchars(json_encode(__('media.deleting'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('templates.ui.delete_template'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- 6. GLASSMORPHIIC MEDIA ASSET MANAGER MODAL                  -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <?php if (\App\Lib\Edition::can('media_library')): ?>
    <?php require __DIR__ . '/partials/media-library-modal.php'; ?>
    <?php endif; ?>

</div>

<script>
function templatesManager(initialView = 'templates') {
    return {
        // Which workspace is showing — the Templates studio or the News Posts workspace.
        view: initialView === 'posts' ? 'posts' : 'templates',

        loading: true,
        error: null,
        templates: [],
        smtpProfiles: [],
        searchQuery: '',
        selectedId: null,
        manualSlug: false,

        form: {
            id: '',
            name: '',
            subject: '',
            html_body: '',
        },

        previewSubject: '',
        previewHtml: '',
        previewWarnings: [],
        previewDevice: 'desktop',
        previewContact: { id: 0, name: '', email: '' },
        sampleContacts: [],
        sampleContactIndex: 0,
        duplicating: false,
        saving: false,

        // Test Modal
        testModalOpen: false,
        testTo: '',
        testSmtpId: '',
        testSending: false,

        // Delete Modal
        deleteModalOpen: false,
        deleting: false,
        targetTemplate: null,

        // What the edition allows in the editor (the server refuses the rest; this only keeps the screen from offering it).
        canProBlocks: <?= \App\Lib\Edition::can('visual_builder_pro_blocks') ? 'true' : 'false' ?>,
        // A saved template that uses Pro blocks or a custom theme: opened as HTML, saved without touching its design.
        proLocked: false,
        defaultThemeValues: <?= json_encode(\App\Services\EmailCompiler::defaultThemeValues(), JSON_THROW_ON_ERROR) ?>,
        proBlockTypes: <?= json_encode(\App\Services\EmailCompiler::PRO_BLOCK_TYPES, JSON_THROW_ON_ERROR) ?>,
        // Visual Builder & Focus Studio State
        editorMode: 'visual',
        focusStudio: false,
        showThemeSettings: false,
        builder: null,
        undoStack: [],
        redoStack: [],
        draggedBlockIndex: null,

         // AI Assist State
        aiPanelOpen: false,
        aiTab: 'generate',
        aiProviders: [],
        aiProvidersLoading: true,
        aiProvidersError: null,
        aiSelectedProviderId: null,
        aiSelectedModelId: null,
        aiAbortController: null,

        aiGenForm: { purpose: '', audience: '', tone: 'professional', language: 'English', length: 'medium' },
        aiGenerating: false,
        aiGenResult: null,
        aiGenPreviewHtml: '',
        aiGenError: null,

        aiEditInstruction: '',
        aiEditing: false,
        aiEditResult: null,
        aiEditBeforeHtml: '',
        aiEditAfterHtml: '',
         aiEditError: null,
        aiSubjectVariants: [],
        aiSubjectGenerating: false,
        aiSubjectError: null,
        aiSubjectOptions: [],
        aiSubjectLoading: false,
        aiSelectedReviewSubject: null,
        aiReviewResult: null,
        aiReviewLoading: false,
        aiReviewError: null,

        get aiSelectedModel() {
            const p = this.aiProviders.find(p => p.id === this.aiSelectedProviderId);
            if (!p) return null;
            return (p.models || []).find(m => m.id === this.aiSelectedModelId) || null;
        },

        get filteredTemplates() {
            if (!this.searchQuery.trim()) {
                return this.templates;
            }
            const q = this.searchQuery.toLowerCase();
            return this.templates.filter(t =>
                (t.name && t.name.toLowerCase().includes(q)) ||
                (t.subject && t.subject.toLowerCase().includes(q)) ||
                (t.id && t.id.toLowerCase().includes(q))
            );
        },

        setView(next) {
            this.view = next === 'posts' ? 'posts' : 'templates';
            const url = new URL(window.location.href);
            if (this.view === 'posts') {
                url.searchParams.set('tab', 'posts');
            } else {
                url.searchParams.delete('tab');
            }
            window.history.replaceState({}, '', url);
        },

        async init() {
            const urlParams = new URLSearchParams(window.location.search);
            const targetId = urlParams.get('id');
            if (targetId) {
                this.selectedId = targetId;
            }
            window.addEventListener('keydown', (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
                    if (this.editorMode === 'visual') {
                        if (e.shiftKey) {
                            e.preventDefault();
                            this.redo();
                        } else {
                            e.preventDefault();
                            this.undo();
                        }
                    }
                } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'y') {
                    if (this.editorMode === 'visual') {
                        e.preventDefault();
                        this.redo();
                    }
                }
            });
            await this.fetchTemplates();
            await this.loadAiProviders();
        },

        async fetchTemplates() {
            this.loading = true;
            this.error = null;
            try {
                const res = await MarbleSend.apiFetch('/api/templates');
                const data = res && res.data !== undefined ? res.data : res;
                this.templates = Array.isArray(data) ? data : [];
                if (res.smtp_profiles && Array.isArray(res.smtp_profiles)) {
                    this.smtpProfiles = res.smtp_profiles;
                    if (this.smtpProfiles.length > 0 && !this.testSmtpId) {
                        this.testSmtpId = this.smtpProfiles[0].id;
                    }
                }

                // If templates exist and none selected, select the first one
                if (this.templates.length > 0) {
                    if (this.selectedId !== null) {
                        const current = this.templates.find(t => t.id === this.selectedId);
                        if (current) {
                            this.selectTemplate(current);
                        } else {
                            this.selectTemplate(this.templates[0]);
                        }
                    } else {
                        this.selectTemplate(this.templates[0]);
                    }
                } else {
                    this.newTemplate();
                }
            } catch (err) {
                this.error = err.message || <?= json_encode(__('schedules.msg.failed_to_load_templates'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.loading = false;
            }
        },

        selectTemplate(t) {
            this.selectedId = t.id;
            this.manualSlug = true;
            this.form = {
                id: t.id,
                name: t.name,
                subject: t.subject,
                html_body: t.html_body,
            };
            this.undoStack = [];
            this.redoStack = [];
            this.proLocked = false;
            if (t.builder_json) {
                try {
                    this.builder = typeof t.builder_json === 'string' ? JSON.parse(t.builder_json) : t.builder_json;
                    this.editorMode = 'visual';
                    if (this.builderNeedsPro(this.builder)) {
                        this.proLocked = true;
                        this.editorMode = 'code';
                    }
                } catch (e) {
                    this.builder = this.getDefaultBlueprint();
                    this.editorMode = 'code';
                }
            } else {
                this.builder = this.getDefaultBlueprint();
                this.editorMode = 'code';
            }
            this.refreshPreview();
        },

        builderNeedsPro(builder) {
            if (this.canProBlocks || !builder) return false;
            const hasProBlock = (blocks) => (Array.isArray(blocks) ? blocks : []).some((b) => b && (this.proBlockTypes.includes(b.type) || hasProBlock(b.blocks) || hasProBlock(b.children)));
            if (hasProBlock(builder.blocks)) return true;
            const theme = builder.theme || {};
            return Object.keys(this.defaultThemeValues).some((key) => {
                if (theme[key] === undefined || theme[key] === null || theme[key] === '') return false;
                return String(theme[key]).trim().toLowerCase() !== String(this.defaultThemeValues[key]).toLowerCase();
            });
        },

        newTemplate() {
            this.proLocked = false;
            this.selectedId = null;
            this.manualSlug = false;
            this.builder = this.getDefaultBlueprint();
            this.editorMode = 'visual';
            this.undoStack = [];
            this.redoStack = [];
            this.form = {
                id: '',
                name: '',
                subject: '',
                html_body: '',
            };
            this.compileVisualToHtml();
            this.previewSubject = '';
            this.previewWarnings = [];
            this.refreshPreview();

            this.$nextTick(() => {
                const nameInput = document.getElementById('template-name-input');
                if (nameInput) {
                    nameInput.focus();
                    nameInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });

            MarbleSend.toast(<?= json_encode(__('templates.msg.ready_to_create_new_template'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
        },

        onNameInput() {
            if (this.selectedId === null && !this.manualSlug) {
                this.form.id = this.form.name
                    .toLowerCase()
                    .replace(/[^a-z0-9_-]+/g, '-')
                    .replace(/^-+|-+$/g, '')
                    .substring(0, 50);
            }
        },

        async duplicateTemplate(t) {
            if (this.duplicating) return;
            this.duplicating = true;
            try {
                const res = await MarbleSend.apiFetch('/api/templates/' + t.id + '/duplicate', { method: 'POST' });
                const data = res && res.data !== undefined ? res.data : res;
                MarbleSend.toast(<?= json_encode(__('templates.duplicated_success'), JSON_THROW_ON_ERROR) ?>);
                await this.fetchTemplates();
                if (data.id) {
                    const created = this.templates.find(item => String(item.id) === String(data.id));
                    if (created) this.selectTemplate(created);
                }
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('common.error_generic'), JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.duplicating = false;
            }
        },

        async ensureSampleContacts() {
            if (this.sampleContacts.length > 0) return;
            try {
                const res = await MarbleSend.apiFetch('/api/contacts?limit=15&status=active');
                const data = res && res.data !== undefined ? res.data : res;
                this.sampleContacts = Array.isArray(data.contacts) ? data.contacts : (Array.isArray(data) ? data : []);
            } catch (e) {
                this.sampleContacts = [];
            }
        },

        async cycleNextContact() {
            await this.ensureSampleContacts();
            const max = this.sampleContacts.length;
            if (max === 0) return;
            this.sampleContactIndex = (this.sampleContactIndex + 1) % (max + 1);
            this.refreshPreview();
        },

        async cyclePrevContact() {
            await this.ensureSampleContacts();
            const max = this.sampleContacts.length;
            if (max === 0) return;
            this.sampleContactIndex = (this.sampleContactIndex - 1 + (max + 1)) % (max + 1);
            this.refreshPreview();
        },

        async refreshPreview() {
            try {
                const body = {
                    subject: this.form.subject,
                    html_body: this.form.html_body,
                };
                if (this.sampleContactIndex > 0 && this.sampleContacts[this.sampleContactIndex - 1]) {
                    body.contact_id = this.sampleContacts[this.sampleContactIndex - 1].id;
                }
                const res = await MarbleSend.apiFetch('/api/templates/preview', {
                    method: 'POST',
                    body: JSON.stringify(body),
                });
                const data = res && res.data !== undefined ? res.data : res;
                this.previewSubject = data.subject || this.form.subject;
                this.previewHtml = data.html_body || MarbleSend.fillLogoTag(this.form.html_body);
                this.previewWarnings = Array.isArray(data.warnings) ? data.warnings : [];
                this.previewContact = data.contact || { id: 0, name: '', email: '' };
            } catch (e) {
                // Client-side fallback preview
                let sub = this.form.subject || '';
                let body = this.form.html_body || '';
                const contact = (this.sampleContactIndex > 0 && this.sampleContacts[this.sampleContactIndex - 1])
                    ? this.sampleContacts[this.sampleContactIndex - 1]
                    : { name: 'Alex', email: 'alex@example.com' };
                const nameVal = contact.name || 'Alex';
                const emailVal = contact.email || 'alex@example.com';
                sub = sub.replace(/\{\{\s*name\s*\}\}/g, nameVal)
                         .replace(/\{\{\s*email\s*\}\}/g, emailVal);
                body = body.replace(/\{\{\s*name\s*\}\}/g, nameVal)
                           .replace(/\{\{\s*email\s*\}\}/g, emailVal)
                           .replace(/\{\{\s*unsubscribe_link\s*\}\}/g, '#')
                           .replace(/\{\{\s*unsubscribe_url\s*\}\}/g, '#')
                           .replace(/\{\{\s*preferences_link\s*\}\}/g, '#')
                           .replace(/\{\{\s*preferences_url\s*\}\}/g, '#');
                this.previewSubject = sub;
                this.previewHtml = MarbleSend.fillLogoTag(body);
                this.previewContact = { id: contact.id || 0, name: nameVal, email: emailVal };
            }
        },

        insertPlaceholder(placeholder) {
            const textarea = document.getElementById('template-editor-textarea');
            if (!textarea) {
                this.form.html_body += ' ' + placeholder;
                this.refreshPreview();
                return;
            }

            const start = textarea.selectionStart || 0;
            const end = textarea.selectionEnd || 0;
            const text = this.form.html_body || '';

            this.form.html_body = text.substring(0, start) + placeholder + text.substring(end);
            this.refreshPreview();

            this.$nextTick(() => {
                textarea.focus();
                textarea.setSelectionRange(start + placeholder.length, start + placeholder.length);
            });
        },

        insertTab(event) {
            const textarea = event.target;
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            this.form.html_body = this.form.html_body.substring(0, start) + "  " + this.form.html_body.substring(end);
            this.$nextTick(() => {
                textarea.selectionStart = textarea.selectionEnd = start + 2;
            });
        },

        // Wraps a table of content rows in a full, email-safe HTML document
        // (doctype + <html>). Deliberately a *complete* document, not a bare
        // snippet: TemplateEngine::wrapHtml() only auto-wraps bodies lacking
        // an <html> tag, and its wrapper appends its own generic footer +
        // unsubscribe link — a starter that already ships its own designed
        // footer (below) would otherwise end up double-wrapped with two
        // unsubscribe links on send. Shipping a full document here means
        // wrapHtml() leaves it untouched. Table-based layout + inline CSS
        // only (no <style> blocks) — required for real email
        // client compatibility (Outlook in particular), not just this app's
        // own preview iframe.
        emailShell(rowsHtml) {
            return `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="light">
</head>
<body style="margin:0; padding:0; background-color:#eef2f6; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#eef2f6;">
<tr><td align="center" style="padding:32px 16px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px; width:100%; background-color:#ffffff; border-radius:12px; overflow:hidden;">
${rowsHtml}
<tr><td style="padding:20px 32px; background-color:#f8fafc; border-top:1px solid #e6eaf0;">
<p style="margin:0; font-size:11px; line-height:18px; color:#94a3b8; text-align:center;">Sent to {{email}} &bull; <a href="{{unsubscribe_link}}" style="color:#64748b; text-decoration:underline;">Unsubscribe</a></p>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>`;
        },

        // Bulletproof (table-based) CTA button — reused across starters so
        // every button renders as a solid clickable block in Outlook too,
        // not just modern webmail.
        emailButton(label, color) {
            return `<tr><td align="center" style="padding:8px 32px 36px;">
<table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="border-radius:8px; background-color:${color};">
<a href="#" style="display:inline-block; padding:14px 32px; font-size:14px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:8px;">${label}</a>
</td></tr></table>
</td></tr>`;
        },

        blankStarterHtml() {
            return this.emailShell(`<tr><td style="padding:40px 32px 32px;">
<h1 style="margin:0 0 12px; font-size:20px; font-weight:800; color:#0f172a;">Hello {{name}},</h1>
<p style="margin:0; font-size:15px; line-height:24px; color:#334155;">Write your message here.</p>
</td></tr>`);
        },

        insertStarter(type) {
            if (!<?= \App\Lib\Edition::can('premium_templates') ? 'true' : 'false' ?> && !['newsletter', 'welcome', 'blank'].includes(type)) return;
            if (type === 'newsletter') {
                this.form.name = 'Monthly Newsletter';
                this.form.subject = '{{name}}, here are this month\'s 3 biggest wins';
                this.form.html_body = this.emailShell(`<tr><td style="padding:28px 32px; background-color:#111827; text-align:center;">
<p style="margin:0; font-size:11px; letter-spacing:2px; text-transform:uppercase; color:#94a3b8; font-weight:700;">Your Company Newsletter</p>
<h1 style="margin:6px 0 0; font-size:22px; font-weight:800; color:#ffffff;">This Month's Highlights</h1>
</td></tr>
<tr><td style="padding:32px 32px 8px;">
<p style="margin:0 0 16px; font-size:15px; line-height:24px; color:#1e293b;">Hi {{name}},</p>
<p style="margin:0; font-size:15px; line-height:24px; color:#475569;">Here are three quick wins from this month you won't want to miss — plus one update that's already saving customers hours every week.</p>
</td></tr>
<tr><td style="padding:24px 32px 8px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc; border-left:4px solid #3b82f6; border-radius:4px;">
<tr><td style="padding:18px 20px;">
<p style="margin:0 0 10px; font-size:14px; line-height:22px; color:#1e293b;"><strong>🚀 Faster than ever</strong> — replace with your top feature or result this month.</p>
<p style="margin:0 0 10px; font-size:14px; line-height:22px; color:#1e293b;"><strong>📈 New insight</strong> — a stat, milestone, or case study worth bragging about.</p>
<p style="margin:0; font-size:14px; line-height:22px; color:#1e293b;"><strong>🎁 A little something extra</strong> — a tip, resource, or perk for your readers.</p>
</td></tr>
</table>
</td></tr>
${this.emailButton('Read the Full Update', '#2563eb')}`);
            } else if (type === 'welcome') {
                this.form.name = 'Welcome Onboarding';
                this.form.subject = 'Welcome aboard, {{name}}! Here\'s where to start';
                this.form.html_body = this.emailShell(`<tr><td style="padding:40px 32px; background-color:#2563eb; text-align:center;">
<p style="margin:0 0 6px; font-size:32px;">👋</p>
<h1 style="margin:0; font-size:22px; font-weight:800; color:#ffffff;">Welcome aboard, {{name}}!</h1>
</td></tr>
<tr><td style="padding:32px 32px 8px;">
<p style="margin:0; font-size:15px; line-height:24px; color:#334155;">We're genuinely glad you're here. Here's how to get real value out of your first few days:</p>
</td></tr>
<tr><td style="padding:20px 32px 8px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<tr>
<td width="32" valign="top" style="padding:0 12px 18px 0;"><table role="presentation" cellpadding="0" cellspacing="0"><tr><td width="24" height="24" align="center" valign="middle" style="background-color:#eff6ff; color:#2563eb; font-size:12px; font-weight:800; border-radius:12px;">1</td></tr></table></td>
<td valign="top" style="padding:0 0 18px; font-size:14px; line-height:22px; color:#1e293b;"><strong>Explore your dashboard</strong> — see everything in one place, no setup required.</td>
</tr>
<tr>
<td width="32" valign="top" style="padding:0 12px 18px 0;"><table role="presentation" cellpadding="0" cellspacing="0"><tr><td width="24" height="24" align="center" valign="middle" style="background-color:#eff6ff; color:#2563eb; font-size:12px; font-weight:800; border-radius:12px;">2</td></tr></table></td>
<td valign="top" style="padding:0 0 18px; font-size:14px; line-height:22px; color:#1e293b;"><strong>Complete your profile</strong> — takes about 2 minutes, unlocks the rest.</td>
</tr>
<tr>
<td width="32" valign="top" style="padding:0 12px 0 0;"><table role="presentation" cellpadding="0" cellspacing="0"><tr><td width="24" height="24" align="center" valign="middle" style="background-color:#eff6ff; color:#2563eb; font-size:12px; font-weight:800; border-radius:12px;">3</td></tr></table></td>
<td valign="top" style="padding:0; font-size:14px; line-height:22px; color:#1e293b;"><strong>Say hello</strong> — reply to this email, a real person reads every one.</td>
</tr>
</table>
</td></tr>
${this.emailButton('Get Started', '#0f172a')}`);
            } else if (type === 'product') {
                this.form.name = 'Product Announcement';
                this.form.subject = 'New: the feature you\'ve been asking for is here';
                this.form.html_body = this.emailShell(`<tr><td style="padding:36px 32px 8px;">
<table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="background-color:#ecfdf5; color:#059669; font-size:11px; font-weight:800; letter-spacing:1px; padding:4px 10px; border-radius:999px;">NEW</td></tr></table>
</td></tr>
<tr><td style="padding:12px 32px 8px;">
<h1 style="margin:0; font-size:24px; font-weight:800; color:#0f172a; line-height:32px;">Introducing [Feature Name]</h1>
</td></tr>
<tr><td style="padding:8px 32px 8px;">
<p style="margin:0; font-size:15px; line-height:24px; color:#475569;">Hi {{name}}, say goodbye to [the tedious thing your feature replaces]. Now you can get the same result in a couple of clicks.</p>
</td></tr>
<tr><td style="padding:16px 32px 8px;">
<p style="margin:0 0 10px; font-size:14px; line-height:22px; color:#1e293b;">✅ Replace with your first concrete benefit</p>
<p style="margin:0 0 10px; font-size:14px; line-height:22px; color:#1e293b;">✅ Replace with your second concrete benefit</p>
<p style="margin:0; font-size:14px; line-height:22px; color:#1e293b;">✅ Replace with your third concrete benefit</p>
</td></tr>
${this.emailButton('See What’s New', '#2563eb')}
<tr><td align="center" style="padding:0 32px 32px;">
<a href="#" style="font-size:12px; color:#94a3b8; text-decoration:underline;">Read the full changelog</a>
</td></tr>`);
            } else if (type === 'offer') {
                this.form.name = 'Special Offer';
                this.form.subject = '{{name}}, save 20% this week only';
                this.form.html_body = this.emailShell(`<tr><td style="padding:28px 32px; background-color:#7c2d12; text-align:center;">
<p style="margin:0; font-size:11px; letter-spacing:2px; text-transform:uppercase; color:#fed7aa; font-weight:700;">Limited-Time Offer</p>
<h1 style="margin:8px 0 0; font-size:26px; font-weight:800; color:#ffffff;">Save 20% This Week Only</h1>
</td></tr>
<tr><td style="padding:32px 32px 8px;">
<p style="margin:0; font-size:15px; line-height:24px; color:#334155;">Hi {{name}}, as a thank-you for being with us, here's a discount on your next order — no strings attached.</p>
</td></tr>
<tr><td align="center" style="padding:20px 32px 8px;">
<table role="presentation" cellpadding="0" cellspacing="0" style="border:2px dashed #ea580c; border-radius:8px;"><tr><td style="padding:12px 28px; font-size:18px; font-weight:800; letter-spacing:2px; color:#c2410c;">SAVE20</td></tr></table>
</td></tr>
<tr><td align="center" style="padding:4px 32px 8px;">
<p style="margin:0; font-size:12px; color:#94a3b8;">Use this code at checkout. Offer ends Sunday at midnight.</p>
</td></tr>
${this.emailButton('Claim Your Discount', '#ea580c')}`);
            } else if (type === 'event') {
                this.form.name = 'Event Invitation';
                this.form.subject = 'You\'re invited: [Event Name]';
                this.form.html_body = this.emailShell(`<tr><td style="padding:36px 32px; background-color:#111827; text-align:center;">
<p style="margin:0; font-size:11px; letter-spacing:2px; text-transform:uppercase; color:#94a3b8; font-weight:700;">You're Invited</p>
<h1 style="margin:8px 0 0; font-size:24px; font-weight:800; color:#ffffff;">[Event or Webinar Name]</h1>
</td></tr>
<tr><td style="padding:28px 32px 8px;">
<p style="margin:0; font-size:15px; line-height:24px; color:#334155;">Hi {{name}}, join us for a session on [topic] — practical takeaways, no fluff.</p>
</td></tr>
<tr><td style="padding:16px 32px 8px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc; border-radius:8px;">
<tr><td style="padding:16px 20px; font-size:14px; line-height:22px; color:#1e293b;">📅 &nbsp;<strong>Date:</strong> [Day, Month Date]</td></tr>
<tr><td style="padding:0 20px 16px; font-size:14px; line-height:22px; color:#1e293b;">🕒 &nbsp;<strong>Time:</strong> [Time + timezone]</td></tr>
<tr><td style="padding:0 20px 16px; font-size:14px; line-height:22px; color:#1e293b;">📍 &nbsp;<strong>Where:</strong> [Location or video link]</td></tr>
</table>
</td></tr>
${this.emailButton('Reserve Your Spot', '#2563eb')}
<tr><td align="center" style="padding:0 32px 32px;">
<p style="margin:0; font-size:12px; color:#94a3b8;">Can't make it live? Register anyway — we'll send the replay.</p>
</td></tr>`);
            } else if (type === 'digest') {
                this.form.name = 'Blog / RSS Digest';
                this.form.subject = '{{feed_title}}: {{posts_count}} new posts this week';
                this.form.html_body = this.emailShell(`<tr><td style="padding:28px 32px; background-color:#0f172a; text-align:center;">
<p style="margin:0; font-size:11px; letter-spacing:2px; text-transform:uppercase; color:#94a3b8; font-weight:700;">{{feed_title}}</p>
<h1 style="margin:6px 0 0; font-size:20px; font-weight:800; color:#ffffff;">{{posts_count}} New Posts This Week</h1>
</td></tr>
<tr><td style="padding:24px 32px 12px;">
<p style="margin:0; font-size:14px; line-height:22px; color:#475569;">Hi {{name}}, here's what's new since your last visit — starting with <strong>{{latest_post_title}}</strong>.</p>
</td></tr>
<tr><td style="padding:8px 24px 24px; background-color:#0f172a;">
{{posts}}
</td></tr>
<tr><td align="center" style="padding:24px 32px 32px;">
<a href="#" style="font-size:12px; color:#64748b; text-decoration:underline;">Browse the full archive</a>
</td></tr>`);
            } else if (type === 'news_posts') {
                this.form.name = 'News Posts Newsletter';
                this.form.subject = '{{news_latest_post_title}}';
                this.form.html_body = this.emailShell(`<tr><td style="padding:28px 32px; background-color:#0f172a; text-align:center;">
<p style="margin:0; font-size:11px; letter-spacing:2px; text-transform:uppercase; color:#94a3b8; font-weight:700;">Newsletter</p>
</td></tr>
<tr><td style="padding:24px 32px 4px;">
<p style="margin:0; font-size:14px; line-height:22px; color:#475569;">Hi {{name}}, here's the latest from us.</p>
</td></tr>
<tr><td style="padding:20px 32px 28px; color:#0f172a;">
{{news_posts}}
</td></tr>`);
            } else {
                this.form.name = 'Custom Template';
                this.form.subject = 'Hello {{name}}';
                this.form.html_body = this.blankStarterHtml();
            }
            if (this.selectedId === null) {
                this.onNameInput();
            }
            this.refreshPreview();
            MarbleSend.toast(<?= json_encode(__('templates.msg.starter_layout_applied'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
        },

        formatHtml() {
            if (!this.form.html_body) return;
            // Clean basic indentation
            this.form.html_body = this.form.html_body.trim();
            this.refreshPreview();
            MarbleSend.toast('HTML cleaned');
        },

        async saveTemplate() {
            if (!this.form.name.trim()) {
                MarbleSend.toast(<?= json_encode(__('templates.msg.template_name_is_required'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }
            if (!this.form.subject.trim()) {
                MarbleSend.toast(<?= json_encode(__('templates.msg.subject_line_is_required'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }

            // Auto-slug if empty
            if (!this.form.id.trim()) {
                this.onNameInput();
                if (!this.form.id.trim()) {
                    this.form.id = 'template-' + Math.random().toString(36).substring(2, 8);
                }
            }

            if (this.editorMode === 'visual') {
                this.compileVisualToHtml();
            }

            this.saving = true;
            try {
                const builderPayload = (this.editorMode === 'visual' && this.builder) ? this.builder : (this.builder || null);
                if (this.selectedId) {
                    const update = {
                        name: this.form.name,
                        subject: this.form.subject,
                        html_body: this.form.html_body,
                    };
                    // A locked template is saved as HTML only: without builder_json the server leaves its design untouched.
                    if (!this.proLocked) update.builder_json = builderPayload;
                    await MarbleSend.apiFetch('/api/templates/' + this.selectedId, {
                        method: 'PUT',
                        body: JSON.stringify(update),
                    });
                    MarbleSend.toast(<?= json_encode(__('templates.msg.template_updated_successfully'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                } else {
                    const res = await MarbleSend.apiFetch('/api/templates', {
                        method: 'POST',
                        body: JSON.stringify({
                            id: this.form.id,
                            name: this.form.name,
                            subject: this.form.subject,
                            html_body: this.form.html_body,
                            builder_json: builderPayload,
                        }),
                    });
                    const data = res && res.data !== undefined ? res.data : res;
                    this.selectedId = data.id || this.form.id;
                    MarbleSend.toast(<?= json_encode(__('templates.msg.template_created_successfully'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                }

                await this.fetchTemplates();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('templates.msg.failed_to_save_template'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.saving = false;
            }
        },

        getDefaultBlueprint() {
            return {
                theme: {
                    backdrop_color: '#0f172a',
                    card_color: '#ffffff',
                    accent_color: '#4f46e5',
                    text_color: '#334155',
                    font_family: 'sans',
                    preheader: 'Explore our latest updates and announcements.',
                    container_width: 600,
                },
                blocks: [
                    {
                        id: 'b_header',
                        type: 'header',
                        data: { logo_url: '', logo_text: 'MARBLESEND', logo_width: 140, align: 'center', bg_color: '#ffffff', padding_top: 24, padding_bottom: 16 }
                    },
                    {
                        id: 'b_hero',
                        type: 'hero',
                        data: { headline: 'Design Emails That Convert', subhead: 'Visual drag-and-drop creation with bulletproof Outlook compatibility, zero build steps, and automatic dark mode support.', button_text: 'Explore Features', button_url: 'https://example.com', bg_color: '#f8fafc', text_color: '#0f172a', align: 'center', image_url: '' }
                    },
                    {
                        id: 'b_text',
                        type: 'text',
                        data: { content: 'Hello {{first_name}},<br><br>We are excited to share what we have been building. Every email is compiled into a lightweight fluid-hybrid table structure that displays flawlessly across desktop, mobile, and webmail clients.', font_size: 15, line_height: 1.6, color: '#334155', align: 'left' }
                    },
                    {
                        id: 'b_button',
                        type: 'button',
                        data: { text: 'Read Full Story', url: 'https://example.com/story', bg_color: '#4f46e5', text_color: '#ffffff', align: 'center', border_radius: 8, size: 'standard', full_width: false }
                    },
                    {
                        id: 'b_divider',
                        type: 'divider',
                        data: { style: 'solid', color: '#e2e8f0', height: 24 }
                    },
                    {
                        id: 'b_footer',
                        type: 'footer',
                        data: { custom_text: 'You received this email because you subscribed to our newsletter.', address: 'MarbleSend Studio, 123 Tech Avenue', include_unsubscribe: true, include_preferences: true }
                    }
                ].filter((b) => this.canProBlocks || !this.proBlockTypes.includes(b.type))
            };
        },

        pushUndo() {
            if (!this.builder) return;
            this.undoStack.push(JSON.parse(JSON.stringify(this.builder)));
            if (this.undoStack.length > 25) {
                this.undoStack.shift();
            }
            this.redoStack = [];
        },

        undo() {
            if (this.undoStack.length === 0) return;
            this.redoStack.push(JSON.parse(JSON.stringify(this.builder)));
            this.builder = this.undoStack.pop();
            this.onBlockChanged();
            MarbleSend.toast(<?= json_encode(__('templates.builder.toast_undo'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
        },

        redo() {
            if (this.redoStack.length === 0) return;
            this.undoStack.push(JSON.parse(JSON.stringify(this.builder)));
            this.builder = this.redoStack.pop();
            this.onBlockChanged();
            MarbleSend.toast(<?= json_encode(__('templates.builder.toast_redo'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
        },

        switchMode(mode) {
            if (mode === this.editorMode) return;
            if (mode === 'visual' && this.proLocked) {
                MarbleSend.toast(<?= json_encode(__('edition.template_pro_blocks_note'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'info');
                return;
            }
            if (mode === 'code') {
                if (this.editorMode === 'visual') {
                    this.compileVisualToHtml();
                }
                this.editorMode = 'code';
                MarbleSend.toast(<?= json_encode(__('templates.builder.toast_html_mode'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
            } else if (mode === 'visual') {
                if (!this.builder || !this.builder.blocks) {
                    this.builder = this.getDefaultBlueprint();
                    this.compileVisualToHtml();
                }
                this.editorMode = 'visual';
                this.refreshPreview();
                MarbleSend.toast(<?= json_encode(__('templates.builder.toast_visual_mode'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
            }
        },

        onBlockChanged() {
            if (this.editorMode === 'visual') {
                this.compileVisualToHtml();
                this.refreshPreview();
            }
        },

        addBlock(type) {
            if (!this.canProBlocks && this.proBlockTypes.includes(type)) return;
            this.pushUndo();
            if (!this.builder) this.builder = this.getDefaultBlueprint();
            if (!Array.isArray(this.builder.blocks)) this.builder.blocks = [];

            const id = 'b_' + type + '_' + Math.random().toString(36).substring(2, 7);
            let data = {};
            if (type === 'header') {
                data = { logo_url: '', logo_text: 'MARBLESEND', logo_width: 140, align: 'center', bg_color: '#ffffff', padding_top: 24, padding_bottom: 16 };
            } else if (type === 'hero') {
                data = { headline: 'Hero Headline', subhead: 'Supporting headline text goes here...', image_url: '', button_text: 'Get Started', button_url: 'https://example.com', bg_color: '#f8fafc', text_color: '#0f172a', align: 'center' };
            } else if (type === 'heading') {
                data = { text: 'Section Heading', level: 2, align: 'left', color: '#0f172a' };
            } else if (type === 'text') {
                data = { content: 'Write your message here. You can include {{first_name}} and other personal tokens.', font_size: 15, line_height: 1.6, color: '#334155', align: 'left' };
            } else if (type === 'image') {
                data = { url: '', alt: 'Image description', width: 560, align: 'center', link_url: '' };
            } else if (type === 'button') {
                data = { text: 'Call to Action', url: 'https://example.com', bg_color: '#4f46e5', text_color: '#ffffff', align: 'center', border_radius: 8, full_width: false };
            } else if (type === 'columns') {
                data = {
                    col1_title: 'Feature One', col1_text: 'Description of the first feature.', col1_image: '', col1_button_text: 'Learn More', col1_button_url: '#',
                    col2_title: 'Feature Two', col2_text: 'Description of the second feature.', col2_image: '', col2_button_text: 'Learn More', col2_button_url: '#'
                };
            } else if (type === 'divider') {
                data = { style: 'solid', color: '#e2e8f0', height: 24 };
            } else if (type === 'footer') {
                data = { custom_text: 'You received this email because you are a subscriber.', address: 'Your Company, 123 Street', include_unsubscribe: true, include_preferences: true };
            }

            this.builder.blocks.push({ id, type, data });
            this.onBlockChanged();
            MarbleSend.toast(<?= json_encode(__('templates.builder.toast_added'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>.replace(':type', type));
        },

        removeBlock(index) {
            this.pushUndo();
            this.builder.blocks.splice(index, 1);
            this.onBlockChanged();
        },

        duplicateBlock(index) {
            this.pushUndo();
            const clone = JSON.parse(JSON.stringify(this.builder.blocks[index]));
            clone.id = 'b_' + clone.type + '_' + Math.random().toString(36).substring(2, 7);
            this.builder.blocks.splice(index + 1, 0, clone);
            this.onBlockChanged();
            MarbleSend.toast(<?= json_encode(__('templates.builder.toast_duplicated'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
        },

        moveBlockUp(index) {
            if (index <= 0) return;
            this.pushUndo();
            const temp = this.builder.blocks[index];
            this.builder.blocks[index] = this.builder.blocks[index - 1];
            this.builder.blocks[index - 1] = temp;
            this.onBlockChanged();
        },

        moveBlockDown(index) {
            if (index >= this.builder.blocks.length - 1) return;
            this.pushUndo();
            const temp = this.builder.blocks[index];
            this.builder.blocks[index] = this.builder.blocks[index + 1];
            this.builder.blocks[index + 1] = temp;
            this.onBlockChanged();
        },

        chooseMediaForBlock(index, field = 'url') {
            window.dispatchEvent(new CustomEvent('open-media-library', {
                detail: {
                    onSelect: (asset) => {
                        this.pushUndo();
                        const fullUrl = asset.url.startsWith('http') ? asset.url : (window.location.origin + asset.url);
                        this.builder.blocks[index].data[field] = fullUrl;
                        if (field === 'url' && !this.builder.blocks[index].data.alt && asset.alt_text) {
                            this.builder.blocks[index].data.alt = asset.alt_text;
                        }
                        this.onBlockChanged();
                    }
                }
            }));
        },

        openMediaLibrary() {
            window.dispatchEvent(new CustomEvent('open-media-library'));
        },

        insertTokenIntoBlock(index, token) {
            this.pushUndo();
            if (this.builder && this.builder.blocks && this.builder.blocks[index]) {
                const current = this.builder.blocks[index].data.content || '';
                this.builder.blocks[index].data.content = current + ' ' + token;
                this.onBlockChanged();
            }
        },

        getBlockIcon(type) {
            const icons = {
                header: '🏷️',
                hero: '🌟',
                heading: '🔤',
                text: '📝',
                image: '🖼️',
                button: '🔘',
                columns: '📰',
                divider: '➖',
                footer: '⚖️'
            };
            return icons[type] || '📦';
        },

        onBlockDragStart(e, index) {
            this.draggedBlockIndex = index;
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
            }
        },

        onBlockDragOver(e, index) {
            e.preventDefault();
            if (e.dataTransfer) {
                e.dataTransfer.dropEffect = 'move';
            }
        },

        onBlockDrop(e, targetIndex) {
            e.preventDefault();
            if (this.draggedBlockIndex === null || this.draggedBlockIndex === targetIndex) return;
            this.pushUndo();
            const [moved] = this.builder.blocks.splice(this.draggedBlockIndex, 1);
            this.builder.blocks.splice(targetIndex, 0, moved);
            this.draggedBlockIndex = null;
            this.onBlockChanged();
        },

        onBlockDragEnd() {
            this.draggedBlockIndex = null;
        },

        escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        },

        renderBlockClient(b, accent, fontFamily) {
            if (!b || !b.type) return '';
            const d = b.data || {};
            const type = b.type;

            if (type === 'header') {
                const align = d.align || 'center';
                const bg = d.bg_color || '#ffffff';
                const padTop = d.padding_top || 24;
                const padBottom = d.padding_bottom || 16;
                const width = d.logo_width || 140;
                let inner = '';
                if (d.logo_url && d.logo_url.trim()) {
                    inner = `<img src="${this.escapeHtml(d.logo_url)}" alt="${this.escapeHtml(d.logo_text || 'Logo')}" width="${width}" style="width:${width}px;max-width:100%;height:auto;margin:${align === 'center' ? '0 auto' : '0'};display:block;" />`;
                } else if (d.logo_text && d.logo_text.trim()) {
                    inner = `<span style="font-size:20px;font-weight:bold;letter-spacing:1px;color:#0f172a;">${this.escapeHtml(d.logo_text)}</span>`;
                }
                if (!inner) return '';
                return `<!-- Block: Header -->
<tr><td align="${align}" style="padding:${padTop}px 24px ${padBottom}px 24px;background-color:${bg};">
${inner}
</td></tr>`;
            }

            if (type === 'hero') {
                const bg = d.bg_color || '#f8fafc';
                const textCol = d.text_color || '#0f172a';
                const align = d.align || 'center';
                let imgHtml = '';
                if (d.image_url && d.image_url.trim()) {
                    imgHtml = `<p style="margin:0 0 16px 0;"><img src="${this.escapeHtml(d.image_url)}" alt="Hero Image" style="max-width:100%;height:auto;border-radius:8px;display:block;margin:${align === 'center' ? '0 auto' : '0'};" /></p>`;
                }
                let btnHtml = '';
                if (d.button_text && d.button_text.trim()) {
                    btnHtml = `<p style="margin:20px 0 0 0;"><a href="${this.escapeHtml(d.button_url || '#')}" style="display:inline-block;padding:12px 28px;background-color:${accent};color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none;border-radius:8px;">${this.escapeHtml(d.button_text)}</a></p>`;
                }
                return `<!-- Block: Hero -->
<tr><td align="${align}" style="padding:36px 32px;background-color:${bg};color:${textCol};">
${imgHtml}
<h1 style="margin:0 0 10px 0;font-size:26px;font-weight:800;line-height:34px;color:${textCol};">${this.escapeHtml(d.headline || '')}</h1>
<p style="margin:0;font-size:15px;line-height:24px;opacity:0.85;">${this.escapeHtml(d.subhead || '')}</p>
${btnHtml}
</td></tr>`;
            }

            if (type === 'heading') {
                const level = Number(d.level) || 2;
                const size = level === 1 ? '26px' : (level === 2 ? '20px' : '17px');
                const lineH = level === 1 ? '34px' : (level === 2 ? '28px' : '24px');
                const align = d.align || 'left';
                const color = d.color || '#0f172a';
                return `<!-- Block: Heading -->
<tr><td align="${align}" style="padding:16px 32px 8px 32px;">
<h${level} style="margin:0;font-size:${size};line-height:${lineH};font-weight:700;color:${color};text-align:${align};">${this.escapeHtml(d.text || '')}</h${level}>
</td></tr>`;
            }

            if (type === 'text') {
                const align = d.align || 'left';
                const fontSize = d.font_size || 15;
                const color = d.color || '#334155';
                const content = (d.content || '').replace(/\n/g, '<br>');
                return `<!-- Block: Text -->
<tr><td align="${align}" style="padding:8px 32px 16px 32px;font-size:${fontSize}px;line-height:1.6;color:${color};text-align:${align};">
${content}
</td></tr>`;
            }

            if (type === 'image') {
                const align = d.align || 'center';
                const width = d.width ? Math.min(600, Number(d.width)) : 560;
                const url = d.url || '';
                if (!url) return '';
                const img = `<img src="${this.escapeHtml(url)}" alt="${this.escapeHtml(d.alt || 'Image')}" width="${width}" style="width:${width}px;max-width:100%;height:auto;display:block;margin:${align === 'center' ? '0 auto' : '0'};border-radius:8px;" />`;
                const content = (d.link_url && d.link_url.trim()) ? `<a href="${this.escapeHtml(d.link_url)}" style="text-decoration:none;">${img}</a>` : img;
                return `<!-- Block: Image -->
<tr><td align="${align}" style="padding:16px 24px;">
${content}
</td></tr>`;
            }

            if (type === 'button') {
                const align = d.align || 'center';
                const bg = d.bg_color || accent;
                const textCol = d.text_color || '#ffffff';
                const radius = d.border_radius !== undefined ? Number(d.border_radius) : 8;
                const isFull = !!d.full_width;
                const fullStyle = isFull ? 'width:100%;text-align:center;box-sizing:border-box;' : '';
                return `<!-- Block: Button -->
<tr><td align="${align}" style="padding:16px 32px 24px 32px;">
<!--[if mso]>
<v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="${this.escapeHtml(d.url || '#')}" style="height:44px;v-text-anchor:middle;${isFull ? 'width:536px;' : 'width:200px;'}" arcsize="18%" stroke="f" fillcolor="${bg}">
<w:anchorlock/>
<center style="color:${textCol};font-family:sans-serif;font-size:14px;font-weight:bold;">${this.escapeHtml(d.text || 'Click Here')}</center>
</v:roundrect>
<![endif]-->
<!--[if !mso]><!-->
<a href="${this.escapeHtml(d.url || '#')}" style="display:inline-block;padding:12px 28px;background-color:${bg};color:${textCol};font-size:14px;font-weight:700;text-decoration:none;border-radius:${radius}px;${fullStyle}">${this.escapeHtml(d.text || 'Click Here')}</a>
<!--<![endif]-->
</td></tr>`;
            }

            if (type === 'columns') {
                return `<!-- Block: 2 Columns -->
<tr><td style="padding:16px 24px 20px 24px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<tr>
<td class="col-stack" width="48%" valign="top" style="padding:12px;background-color:#f8fafc;border-radius:8px;">
${d.col1_image ? `<img src="${this.escapeHtml(d.col1_image)}" alt="" style="max-width:100%;height:auto;border-radius:6px;display:block;margin-bottom:8px;" />` : ''}
<h3 style="margin:0 0 6px 0;font-size:16px;font-weight:bold;color:#0f172a;">${this.escapeHtml(d.col1_title || '')}</h3>
<p style="margin:0 0 12px 0;font-size:13px;line-height:20px;color:#475569;">${this.escapeHtml(d.col1_text || '')}</p>
${d.col1_button_text ? `<a href="${this.escapeHtml(d.col1_button_url || '#')}" style="display:inline-block;padding:8px 16px;background-color:${accent};color:#ffffff;font-size:12px;font-weight:bold;text-decoration:none;border-radius:6px;">${this.escapeHtml(d.col1_button_text)}</a>` : ''}
</td>
<td width="4%" style="font-size:1px;line-height:1px;">&nbsp;</td>
<td class="col-stack" width="48%" valign="top" style="padding:12px;background-color:#f8fafc;border-radius:8px;">
${d.col2_image ? `<img src="${this.escapeHtml(d.col2_image)}" alt="" style="max-width:100%;height:auto;border-radius:6px;display:block;margin-bottom:8px;" />` : ''}
<h3 style="margin:0 0 6px 0;font-size:16px;font-weight:bold;color:#0f172a;">${this.escapeHtml(d.col2_title || '')}</h3>
<p style="margin:0 0 12px 0;font-size:13px;line-height:20px;color:#475569;">${this.escapeHtml(d.col2_text || '')}</p>
${d.col2_button_text ? `<a href="${this.escapeHtml(d.col2_button_url || '#')}" style="display:inline-block;padding:8px 16px;background-color:${accent};color:#ffffff;font-size:12px;font-weight:bold;text-decoration:none;border-radius:6px;">${this.escapeHtml(d.col2_button_text)}</a>` : ''}
</td>
</tr>
</table>
</td></tr>`;
            }

            if (type === 'divider') {
                const height = d.height || 24;
                const color = d.color || '#e2e8f0';
                const style = d.style || 'solid';
                return `<!-- Block: Divider -->
<tr><td style="padding:${Math.floor(height/2)}px 32px;">
<div style="border-top:1px ${style} ${color};font-size:1px;line-height:1px;height:1px;">&nbsp;</div>
</td></tr>`;
            }

            if (type === 'footer') {
                const custom = d.custom_text || 'You received this email because you subscribed.';
                const address = d.address || '';
                const unsubs = d.include_unsubscribe !== false;
                const prefs = d.include_preferences !== false;
                let links = [];
                if (unsubs) links.push(`<a href="{{unsubscribe_link}}" style="color:#64748b;text-decoration:underline;">Unsubscribe</a>`);
                if (prefs) links.push(`<a href="{{preferences_link}}" style="color:#64748b;text-decoration:underline;">Preferences</a>`);
                return `<!-- Block: Footer -->
<tr><td align="center" style="padding:24px 32px 32px 32px;background-color:#f8fafc;border-top:1px solid #e2e8f0;font-size:11px;line-height:18px;color:#94a3b8;text-align:center;">
<p style="margin:0 0 6px 0;">${this.escapeHtml(custom)}</p>
${address ? `<p style="margin:0 0 6px 0;">${this.escapeHtml(address)}</p>` : ''}
${links.length > 0 ? `<p style="margin:0;">${links.join(' &bull; ')}</p>` : ''}
</td></tr>`;
            }

            return '';
        },

        compileVisualToHtml() {
            if (!this.builder) return '';
            const theme = this.builder.theme || {};
            const backdrop = theme.backdrop_color || '#0f172a';
            const cardColor = theme.card_color || '#ffffff';
            const accent = theme.accent_color || '#4f46e5';
            const textColor = theme.text_color || '#334155';
            const fontFamily = theme.font_family === 'serif'
                ? 'Georgia,Cambria,"Times New Roman",Times,serif'
                : (theme.font_family === 'system'
                    ? '-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif'
                    : 'ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif');
            const preheader = (theme.preheader || '').trim();

            let preheaderSnippet = '';
            if (preheader !== '') {
                const paddingSpaces = '&zwnj;&nbsp;'.repeat(30);
                preheaderSnippet = `<div style="display:none;font-size:1px;color:#ffffff;line-height:1px;max-height:0px;max-width:0px;opacity:0;overflow:hidden;">` +
                    this.escapeHtml(preheader) + paddingSpaces + `</div>`;
            }

            let blocksHtml = '';
            const blocks = Array.isArray(this.builder.blocks) ? this.builder.blocks : [];
            for (const b of blocks) {
                blocksHtml += this.renderBlockClient(b, accent, fontFamily);
            }

            const html = `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="light">
<style>
@media only screen and (max-width: 600px) {
  .email-container { width: 100% !important; max-width: 100% !important; }
  .col-stack { display: block !important; width: 100% !important; max-width: 100% !important; padding-left: 0 !important; padding-right: 0 !important; }
}
</style>
</head>
<body style="margin:0;padding:0;background-color:${backdrop};font-family:${fontFamily};color:${textColor};">
${preheaderSnippet}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:${backdrop};">
<tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" class="email-container" style="max-width:600px;width:100%;background-color:${cardColor};border-radius:12px;overflow:hidden;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">
${blocksHtml}
</table>
</td></tr>
</table>
</body>
</html>`;

            this.form.html_body = html;
            return html;
        },

        openTestModal() {
            this.testModalOpen = true;
        },

        async sendTestEmail() {
            if (!this.testTo.trim()) {
                MarbleSend.toast(<?= json_encode(__('templates.msg.recipient_email_is_required'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                return;
            }

            this.testSending = true;
            try {
                const res = await MarbleSend.apiFetch('/api/campaigns/test-send', {
                    method: 'POST',
                    body: JSON.stringify({
                        to: this.testTo.trim(),
                        smtp_profile_id: this.testSmtpId,
                        subject: this.form.subject,
                        html: this.form.html_body,
                    }),
                });
                const data = res && res.data !== undefined ? res.data : res;
                if (data && data.ok === false) {
                    MarbleSend.toast(data.smtp_error || <?= json_encode(__('campaigns.errors.test_email_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
                } else {
                    MarbleSend.toast('Test email sent to ' + this.testTo);
                    this.testModalOpen = false;
                }
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('campaigns.errors.send_test_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.testSending = false;
            }
        },

        confirmDelete(t) {
            this.targetTemplate = t;
            this.deleteModalOpen = true;
        },

        confirmDeleteCurrent() {
            if (this.selectedId) {
                const current = this.templates.find(t => t.id === this.selectedId);
                if (current) this.confirmDelete(current);
            }
        },

        async doDelete() {
            if (!this.targetTemplate) return;
            this.deleting = true;
            try {
                await MarbleSend.apiFetch('/api/templates/' + this.targetTemplate.id, {
                    method: 'DELETE',
                });
                MarbleSend.toast(<?= json_encode(__('templates.msg.template_deleted'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
                this.deleteModalOpen = false;
                this.targetTemplate = null;
                this.selectedId = null;
                await this.fetchTemplates();
            } catch (err) {
                MarbleSend.toast(err.message || <?= json_encode(__('templates.msg.failed_to_delete_template'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>, 'error');
            } finally {
                this.deleting = false;
            }
        },

        async loadAiProviders() {
            this.aiProvidersLoading = true;
            this.aiProvidersError = null;
            try {
                const res = await MarbleSend.apiFetch('/api/ai-providers');
                this.aiProviders = (res && Array.isArray(res.data)) ? res.data : [];
                const def = res && res.default_model;
                if (def && this.aiProviders.some(p => p.id === def.provider_id)) {
                    this.aiSelectedProviderId = def.provider_id;
                    this.aiSelectedModelId = def.model_id;
                } else if (this.aiProviders.length > 0) {
                    this.aiSelectedProviderId = this.aiProviders[0].id;
                    this.aiSelectedModelId = (this.aiProviders[0].models || [])[0] ? this.aiProviders[0].models[0].id : null;
                }
            } catch (e) {
                this.aiProviders = [];
                this.aiProvidersError = e.message || <?= json_encode(__('campaigns.msg.failed_to_load_ai_providers'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            } finally {
                this.aiProvidersLoading = false;
            }
        },

        onAiProviderChange() {
            const p = this.aiProviders.find(p => p.id === this.aiSelectedProviderId);
            this.aiSelectedModelId = (p && p.models && p.models[0]) ? p.models[0].id : null;
        },

        estimateAiTokens(text) {
            return Math.ceil((text || '').length / 4);
        },

        aiOverContextLimit(text) {
            const model = this.aiSelectedModel;
            if (!model || !model.context_window) return false;
            return this.estimateAiTokens(text) > Math.floor(model.context_window * 0.75);
        },

        openAiPanel() {
            if (this.aiProviders.length === 0) return;
            this.aiTab = 'generate';
            this.aiPanelOpen = true;
        },

        closeAiPanel() {
            if (this.aiAbortController) {
                this.aiAbortController.abort();
                this.aiAbortController = null;
            }
            this.aiGenerating = false;
            this.aiEditing = false;
            this.aiPanelOpen = false;
        },

        formatAiErrorMessage(err) {
            let msg = err.message || <?= json_encode(__('templates.msg.ai_request_failed'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            if (err.code === 'AI_PROVIDER_ERROR' && /timed out|timeout/i.test(msg)) {
                msg += ' ' + '<?= addslashes(__('templates.ai.timeout_suggestion')) ?>';
            }
            return msg;
        },

        async generateAiDraft() {
            if (!this.aiGenForm.purpose.trim() || this.aiGenerating) return;
            this.aiGenError = null;
            this.aiGenResult = null;
            this.aiGenerating = true;
            this.aiAbortController = new AbortController();
            try {
                const res = await MarbleSend.apiFetch('/api/ai/generate', {
                    method: 'POST',
                    signal: this.aiAbortController.signal,
                    body: JSON.stringify({
                        mode: 'generate',
                        provider_id: this.aiSelectedProviderId,
                        model_id: this.aiSelectedModelId,
                        brief: Object.assign({}, this.aiGenForm),
                    }),
                });
                this.aiGenResult = res;
                await this.refreshAiGenPreview();
            } catch (err) {
                if (err.name === 'AbortError') return;
                this.aiGenError = this.formatAiErrorMessage(err);
            } finally {
                this.aiGenerating = false;
                this.aiAbortController = null;
            }
        },

        async generateAiSubjects() {
            if (!this.form.html_body.trim() || this.aiSubjectGenerating || this.aiProviders.length === 0) return;
            this.aiSubjectGenerating = true;
            this.aiSubjectError = null;
            this.aiSubjectVariants = [];
            const provider = this.aiProviders.find(p => p.id === this.aiSelectedProviderId) || this.aiProviders[0];
            const model = (provider.models || []).find(m => m.id === this.aiSelectedModelId) || (provider.models || [])[0];
            try {
                const res = await MarbleSend.apiFetch('/api/ai/generate', { method: 'POST', body: JSON.stringify({ mode: 'subjects', provider_id: provider.id, model_id: model ? model.id : null, current_html: this.form.html_body }) });
                this.aiSubjectVariants = Array.isArray(res.subjects) ? res.subjects : [];
            } catch (err) {
                this.aiSubjectError = this.formatAiErrorMessage(err);
            } finally {
                this.aiSubjectGenerating = false;
            }
        },

        async loadLibrarySubjects() {
            this.aiSubjectLoading = true;
            this.aiSubjectError = null;
            try {
                if (!this.templates || this.templates.length === 0) {
                    await this.fetchTemplates();
                }
                const list = [];
                const seen = new Set();

                // Include current editor subject if present
                if (this.form && this.form.subject && this.form.subject.trim()) {
                    const curSub = this.form.subject.trim();
                    seen.add(curSub);
                    list.push({
                        id: this.form.id || null,
                        name: this.form.name || <?= json_encode(__('templates.ai.edit.untitled_template'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                        subject: curSub,
                        is_current: true,
                    });
                }

                // Add all library templates with subjects
                (this.templates || []).forEach(t => {
                    const sub = (t.subject || '').trim();
                    if (sub && !seen.has(sub)) {
                        seen.add(sub);
                        list.push({
                            id: t.id,
                            name: t.name || <?= json_encode(__('templates.ai.edit.untitled_template'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                            subject: sub,
                            is_current: (this.form && this.form.id && String(this.form.id) === String(t.id)),
                        });
                    }
                });

                this.aiSubjectOptions = list;
            } catch (err) {
                this.aiSubjectError = this.formatAiErrorMessage(err);
            } finally {
                this.aiSubjectLoading = false;
            }
        },

        async reviewSubjectWithAi(item) {
            if (!item || !item.subject || this.aiReviewLoading || this.aiProviders.length === 0) return;
            this.aiSelectedReviewSubject = item;
            this.aiReviewLoading = true;
            this.aiReviewError = null;
            this.aiReviewResult = null;

            const provider = this.aiProviders.find(p => p.id === this.aiSelectedProviderId) || this.aiProviders[0];
            const model = (provider.models || []).find(m => m.id === this.aiSelectedModelId) || (provider.models || [])[0];

            try {
                const res = await MarbleSend.apiFetch('/api/ai/generate', {
                    method: 'POST',
                    body: JSON.stringify({
                        mode: 'review_subject',
                        subject: item.subject,
                        template_name: item.name || '',
                        provider_id: provider.id,
                        model_id: model ? model.id : null,
                    }),
                });
                this.aiReviewResult = res && res.review ? res.review : null;
            } catch (err) {
                this.aiReviewError = this.formatAiErrorMessage(err);
            } finally {
                this.aiReviewLoading = false;
            }
        },

        applySubjectToEditor(newSubject) {
            if (!newSubject) return;
            this.form.subject = newSubject;
            this.refreshPreview();
            MarbleSend.toast(<?= json_encode(__('templates.ai.subjects.applied_toast'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
        },

        async refreshAiGenPreview() {
            if (!this.aiGenResult) return;
            try {
                const res = await MarbleSend.apiFetch('/api/templates/preview', {
                    method: 'POST',
                    body: JSON.stringify({ subject: this.aiGenResult.subject, html_body: this.aiGenResult.html }),
                });
                const data = res && res.data !== undefined ? res.data : res;
                this.aiGenPreviewHtml = data.html_body || MarbleSend.fillLogoTag(this.aiGenResult.html);
            } catch (e) {
                this.aiGenPreviewHtml = MarbleSend.fillLogoTag(this.aiGenResult.html);
            }
        },

        applyAiGenResult() {
            if (!this.aiGenResult) return;
            this.form.subject = this.aiGenResult.subject;
            this.form.html_body = this.aiGenResult.html;
            this.refreshPreview();
            this.discardAiGenResult();
            this.aiPanelOpen = false;
            MarbleSend.toast(<?= json_encode(__('templates.msg.ai_draft_applied_to_editor'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
        },

        discardAiGenResult() {
            this.aiGenResult = null;
            this.aiGenPreviewHtml = '';
            this.aiGenError = null;
        },

        async reviseTemplateWithAi() {
            if (!this.aiEditInstruction.trim() || !this.form.html_body.trim() || this.aiEditing) return;
            this.aiEditError = null;
            this.aiEditResult = null;
            this.aiEditing = true;
            this.aiAbortController = new AbortController();
            try {
                const res = await MarbleSend.apiFetch('/api/ai/generate', {
                    method: 'POST',
                    signal: this.aiAbortController.signal,
                    body: JSON.stringify({
                        mode: 'edit',
                        provider_id: this.aiSelectedProviderId,
                        model_id: this.aiSelectedModelId,
                        current_subject: this.form.subject,
                        current_html: this.form.html_body,
                        instruction: this.aiEditInstruction,
                    }),
                });
                this.aiEditResult = res;
                await this.refreshAiEditPreviews();
            } catch (err) {
                if (err.name === 'AbortError') return;
                this.aiEditError = this.formatAiErrorMessage(err);
            } finally {
                this.aiEditing = false;
                this.aiAbortController = null;
            }
        },

        async refreshAiEditPreviews() {
            if (!this.aiEditResult) return;
            try {
                const [beforeRes, afterRes] = await Promise.all([
                    MarbleSend.apiFetch('/api/templates/preview', { method: 'POST', body: JSON.stringify({ subject: this.form.subject, html_body: this.form.html_body }) }),
                    MarbleSend.apiFetch('/api/templates/preview', { method: 'POST', body: JSON.stringify({ subject: this.aiEditResult.subject, html_body: this.aiEditResult.html }) }),
                ]);
                const beforeData = beforeRes && beforeRes.data !== undefined ? beforeRes.data : beforeRes;
                const afterData = afterRes && afterRes.data !== undefined ? afterRes.data : afterRes;
                this.aiEditBeforeHtml = beforeData.html_body || MarbleSend.fillLogoTag(this.form.html_body);
                this.aiEditAfterHtml = afterData.html_body || MarbleSend.fillLogoTag(this.aiEditResult.html);
            } catch (e) {
                this.aiEditBeforeHtml = MarbleSend.fillLogoTag(this.form.html_body);
                this.aiEditAfterHtml = MarbleSend.fillLogoTag(this.aiEditResult.html);
            }
        },

        applyAiEditResult() {
            if (!this.aiEditResult) return;
            this.form.subject = this.aiEditResult.subject;
            this.form.html_body = this.aiEditResult.html;
            this.refreshPreview();
            this.discardAiEditResult();
            this.aiPanelOpen = false;
            MarbleSend.toast(<?= json_encode(__('templates.msg.ai_revision_applied_to_editor'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>);
        },

        discardAiEditResult() {
            this.aiEditResult = null;
            this.aiEditBeforeHtml = '';
            this.aiEditAfterHtml = '';
            this.aiEditError = null;
        },

        formatRelativeTime(isoStr) {
            if (!isoStr) return 'just now';
            const d = new Date(isoStr);
            if (isNaN(d.getTime())) return isoStr;
            const diffSec = Math.floor((Date.now() - d.getTime()) / 1000);
            if (diffSec < 60) return 'just now';
            if (diffSec < 3600) return Math.floor(diffSec / 60) + 'm ago';
            if (diffSec < 86400) return Math.floor(diffSec / 3600) + 'h ago';
            if (diffSec < 604800) return Math.floor(diffSec / 86400) + 'd ago';
            return Math.floor(diffSec / 604800) + 'w ago';
        }
    };
}
</script>
