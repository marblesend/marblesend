<?php
/**
 * AI Assist slide-in panel.
 * Included from app/views/templates.php inside its `x-data="templatesManager()"`
 * root — shares that Alpine scope (aiPanelOpen/aiTab/aiProviders/... state,
 * defined in templates.php's <script> block), not a standalone component.
 * Panel visibility itself is gated in templates.php's trigger button
 * (x-show="aiProviders.length > 0") — no provider -> hidden +
 * one-line hint to Settings.
 */
?>
<div x-show="aiPanelOpen" x-cloak
     class="fixed inset-0 z-50 overflow-hidden" aria-labelledby="slide-over-ai-title" role="dialog" aria-modal="true">
    <div x-show="aiPanelOpen"
         x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @click="closeAiPanel()"
         class="fixed inset-0 bg-black/70 backdrop-blur-sm transition-opacity"></div>

    <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
        <div id="templates-ai-assistant" x-show="aiPanelOpen"
             x-transition:enter="transform transition ease-in-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transform transition ease-in-out duration-300" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
             class="w-screen max-w-md bg-surface-container border-l border-outline-variant shadow-2xl flex flex-col">

            <div class="p-4 flex items-center justify-between border-b border-outline-variant/60 bg-surface-container-high">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-primary" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2L14.4 7.6L20 10L14.4 12.4L12 18L9.6 12.4L4 10L9.6 7.6L12 2Z"/>
                    </svg>
                    <h2 id="slide-over-ai-title" class="text-base font-bold text-on-surface"><?= htmlspecialchars(__('templates.ai.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#templates-ai-assistant'), ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank"
                       title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                       class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </a>
                </div>
                <button type="button" @click="closeAiPanel()" class="text-on-surface-variant hover:text-on-surface p-1 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

             <!-- Tabs: Generate / Edit / Subject Options -->
            <div class="flex border-b border-outline-variant/60 text-xs font-bold">
                <button type="button" @click="aiTab = 'generate'"
                        :class="aiTab === 'generate' ? 'text-primary border-b-2 border-primary bg-surface-container-highest/40' : 'text-on-surface-variant hover:bg-surface-container-high'"
                        class="flex-1 py-3 transition-colors text-center">
                    <?= htmlspecialchars(__('templates.ai.tab_generate'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="aiTab = 'edit'"
                        :class="aiTab === 'edit' ? 'text-primary border-b-2 border-primary bg-surface-container-highest/40' : 'text-on-surface-variant hover:bg-surface-container-high'"
                        class="flex-1 py-3 transition-colors text-center">
                    <?= htmlspecialchars(__('templates.ai.tab_edit'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button type="button" @click="aiTab = 'subjects'; if (aiSubjectOptions.length === 0) { loadLibrarySubjects(); }"
                        :class="aiTab === 'subjects' ? 'text-primary border-b-2 border-primary bg-surface-container-highest/40' : 'text-on-surface-variant hover:bg-surface-container-high'"
                        class="flex-1 py-3 transition-colors text-center">
                    <?= htmlspecialchars(__('templates.ai.tab_subjects'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 space-y-5 custom-scrollbar">

                <!-- Model Configuration (shared by both tabs) -->
                <div class="space-y-1.5">
                    <label class="text-[10px] font-mono text-on-surface-variant font-bold uppercase"><?= htmlspecialchars(__('templates.ai.model_config'), ENT_QUOTES, 'UTF-8') ?></label>
                    <div class="grid grid-cols-2 gap-2">
                        <select x-model.number="aiSelectedProviderId" @change="onAiProviderChange()"
                                class="bg-surface-container-lowest border border-outline-variant/60 rounded-lg p-2 text-xs text-on-surface focus:ring-1 focus:ring-primary outline-none">
                            <template x-for="p in aiProviders" :key="p.id">
                                <option :value="p.id" x-text="p.name"></option>
                            </template>
                        </select>
                        <div class="relative">
                            <select x-model="aiSelectedModelId"
                                    class="w-full bg-surface-container-lowest border border-outline-variant/60 rounded-lg p-2 pr-14 text-xs text-on-surface focus:ring-1 focus:ring-primary outline-none">
                                <template x-if="aiProviders.find(p => p.id === aiSelectedProviderId)">
                                    <template x-for="m in aiProviders.find(p => p.id === aiSelectedProviderId).models" :key="m.id">
                                        <option :value="m.id" x-text="m.id"></option>
                                    </template>
                                </template>
                            </select>
                            <span x-show="aiSelectedModel" class="absolute right-2 top-1/2 -translate-y-1/2 text-[9px] bg-outline-variant/60 px-1.5 py-0.5 rounded text-on-surface-variant"
                                  x-text="aiSelectedModel ? Math.round(aiSelectedModel.context_window / 1000) + 'k' : ''"></span>
                        </div>
                    </div>
                </div>

                <!-- Tab 1: Generate -->
                <div x-show="aiTab === 'generate'" class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-mono text-on-surface-variant font-bold uppercase"><?= htmlspecialchars(__('templates.ai.gen.purpose'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <textarea x-model="aiGenForm.purpose" rows="3"
                                  placeholder="<?= htmlspecialchars(__('templates.ai.gen.purpose_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                  class="w-full bg-surface-container-lowest border border-outline-variant/60 rounded-lg p-3 text-xs text-on-surface placeholder:text-on-surface-variant/50 focus:ring-1 focus:ring-primary outline-none resize-none"></textarea>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[10px] font-mono text-on-surface-variant font-bold uppercase"><?= htmlspecialchars(__('templates.ai.gen.audience'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" x-model="aiGenForm.audience" placeholder="<?= htmlspecialchars(__('templates.ai.gen.audience_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                               class="w-full bg-surface-container-lowest border border-outline-variant/60 rounded-lg p-2.5 text-xs text-on-surface placeholder:text-on-surface-variant/50 focus:ring-1 focus:ring-primary outline-none">
                    </div>

                    <div class="grid grid-cols-3 gap-2.5">
                        <div class="space-y-1">
                            <label class="text-[10px] font-mono text-on-surface-variant font-bold uppercase"><?= htmlspecialchars(__('templates.ai.gen.tone'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select x-model="aiGenForm.tone" class="w-full bg-surface-container-lowest border border-outline-variant/60 rounded-lg p-2 text-xs text-on-surface focus:ring-1 focus:ring-primary outline-none">
                                <option value="professional"><?= htmlspecialchars(__('templates.ai.tone.professional'), ENT_QUOTES, 'UTF-8') ?></option>
                                <option value="friendly"><?= htmlspecialchars(__('templates.ai.tone.friendly'), ENT_QUOTES, 'UTF-8') ?></option>
                                <option value="urgent"><?= htmlspecialchars(__('templates.ai.tone.urgent'), ENT_QUOTES, 'UTF-8') ?></option>
                                <option value="casual"><?= htmlspecialchars(__('templates.ai.tone.casual'), ENT_QUOTES, 'UTF-8') ?></option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-mono text-on-surface-variant font-bold uppercase"><?= htmlspecialchars(__('templates.ai.gen.length'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select x-model="aiGenForm.length" class="w-full bg-surface-container-lowest border border-outline-variant/60 rounded-lg p-2 text-xs text-on-surface focus:ring-1 focus:ring-primary outline-none">
                                <option value="short"><?= htmlspecialchars(__('templates.ai.length.short'), ENT_QUOTES, 'UTF-8') ?></option>
                                <option value="medium"><?= htmlspecialchars(__('templates.ai.length.medium'), ENT_QUOTES, 'UTF-8') ?></option>
                                <option value="long"><?= htmlspecialchars(__('templates.ai.length.long'), ENT_QUOTES, 'UTF-8') ?></option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-mono text-on-surface-variant font-bold uppercase"><?= htmlspecialchars(__('templates.ai.gen.language'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" x-model="aiGenForm.language" list="ai-language-suggestions"
                                   class="w-full bg-surface-container-lowest border border-outline-variant/60 rounded-lg p-2 text-xs text-on-surface focus:ring-1 focus:ring-primary outline-none">
                            <datalist id="ai-language-suggestions">
                                <option value="English"></option>
                                <option value="Indonesian"></option>
                                <option value="Spanish"></option>
                                <option value="French"></option>
                                <option value="German"></option>
                                <option value="Japanese"></option>
                            </datalist>
                        </div>
                    </div>

                    <p x-show="aiOverContextLimit(aiGenForm.purpose + ' ' + aiGenForm.audience)" class="text-[11px] text-error leading-relaxed">
                        <?= htmlspecialchars(__('templates.ai.context_limit_warning'), ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <button type="button" @click="generateAiDraft()"
                            :disabled="aiGenerating || !aiGenForm.purpose.trim() || aiOverContextLimit(aiGenForm.purpose + ' ' + aiGenForm.audience)"
                            class="w-full bg-primary hover:bg-primary-container text-on-primary font-bold py-2.5 rounded-lg flex items-center justify-center gap-2 shadow-lg shadow-primary/20 transition-all active:scale-[0.98] disabled:opacity-50 text-xs">
                        <svg x-show="aiGenerating" class="animate-spin -ml-1 mr-2 h-4 w-4 text-on-primary" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <svg x-show="!aiGenerating" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <span x-text="aiGenerating ? <?= htmlspecialchars(json_encode(__('templates.ai.generating'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('templates.ai.gen.submit'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>

                    <button type="button" x-show="aiGenerating" @click="closeAiPanel()"
                            class="w-full py-2 rounded-lg border border-outline-variant text-on-surface-variant hover:text-on-surface text-xs font-semibold">
                        <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </button>

                    <p x-show="aiGenError" x-text="aiGenError" class="text-[11px] text-error leading-relaxed whitespace-pre-wrap"></p>

                    <template x-if="aiGenResult">
                        <div class="pt-4 border-t border-outline-variant/60 space-y-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-[11px] font-mono font-bold text-on-surface uppercase"><?= htmlspecialchars(__('templates.ai.draft_ready'), ENT_QUOTES, 'UTF-8') ?></h3>
                                <span x-show="aiGenResult.tokens && aiGenResult.tokens.input !== null" class="text-[10px] font-mono text-primary bg-primary/10 px-2 py-0.5 rounded border border-primary/20"
                                      x-text="(aiGenResult.tokens.input || 0) + ' in / ' + (aiGenResult.tokens.output || 0) + ' out'"></span>
                            </div>

                            <div class="space-y-1">
                                <p class="text-[10px] font-bold text-primary"><?= htmlspecialchars(__('templates.field.subject'), ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="text-xs font-semibold text-on-surface" x-text="aiGenResult.subject"></p>
                            </div>

                            <template x-for="w in aiGenResult.warnings" :key="w">
                                <p class="text-[10px] text-warning" x-text="'⚠ ' + w"></p>
                            </template>

                            <iframe :srcdoc="aiGenPreviewHtml" sandbox="allow-same-origin" class="w-full h-40 border border-primary/30 rounded-lg bg-white"></iframe>

                            <div class="flex gap-2">
                                <button type="button" @click="discardAiGenResult()"
                                        class="flex-1 py-2 rounded-lg border border-outline-variant text-on-surface-variant hover:text-error hover:border-error text-xs font-semibold transition-colors">
                                    <?= htmlspecialchars(__('templates.ai.discard'), ENT_QUOTES, 'UTF-8') ?>
                                </button>
                                <button type="button" @click="applyAiGenResult()"
                                        class="flex-1 py-2 bg-primary hover:bg-primary-container text-on-primary text-xs font-bold rounded-lg transition-all shadow-md">
                                    <?= htmlspecialchars(__('templates.ai.apply'), ENT_QUOTES, 'UTF-8') ?>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Tab 2: Edit -->
                <div x-show="aiTab === 'edit'" class="space-y-4">
                    <!-- Currently editing template info card -->
                    <div class="p-3.5 rounded-xl bg-surface-container-low border border-outline-variant flex items-center justify-between gap-3 shadow-sm">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 mb-1">
                                <span class="w-2 h-2 rounded-full bg-primary shrink-0"></span>
                                <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-primary"><?= htmlspecialchars(__('templates.ai.edit.current_template'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <h4 class="text-xs font-bold text-on-surface truncate" x-text="form.name || form.subject || <?= htmlspecialchars(json_encode(__('templates.ai.edit.untitled_template'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></h4>
                            <p x-show="form.subject && form.name" class="text-[11px] text-on-surface-variant truncate mt-0.5" x-text="<?= htmlspecialchars(json_encode(__('templates.field.subject'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> + ': ' + form.subject"></p>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span x-show="form.id" class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-variant text-on-surface border border-outline-variant" x-text="'ID: ' + form.id"></span>
                            <span class="text-[10px] text-on-surface-variant font-mono" x-text="form.html_body ? (form.html_body.length > 1024 ? (form.html_body.length / 1024).toFixed(1) + ' KB' : form.html_body.length + ' B') : 'Empty'"></span>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[10px] font-mono text-on-surface-variant font-bold uppercase"><?= htmlspecialchars(__('templates.ai.edit.instruction'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <textarea x-model="aiEditInstruction" rows="3"
                                  placeholder="<?= htmlspecialchars(__('templates.ai.edit.instruction_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                  class="w-full bg-surface-container-lowest border border-outline-variant/60 rounded-lg p-3 text-xs text-on-surface placeholder:text-on-surface-variant/50 focus:ring-1 focus:ring-primary outline-none resize-none"></textarea>
                    </div>

                    <p x-show="aiOverContextLimit(form.html_body + ' ' + aiEditInstruction)" class="text-[11px] text-error leading-relaxed">
                        <?= htmlspecialchars(__('templates.ai.context_limit_warning'), ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <button type="button" @click="reviseTemplateWithAi()"
                            :disabled="aiEditing || !aiEditInstruction.trim() || !form.html_body.trim() || aiOverContextLimit(form.html_body + ' ' + aiEditInstruction)"
                            class="w-full bg-primary hover:bg-primary-container text-on-primary font-bold py-2.5 rounded-lg flex items-center justify-center gap-2 shadow-lg shadow-primary/20 transition-all active:scale-[0.98] disabled:opacity-50 text-xs">
                        <svg x-show="aiEditing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-on-primary" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span x-text="aiEditing ? <?= htmlspecialchars(json_encode(__('templates.ai.generating'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('templates.ai.edit.submit'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                    </button>

                    <button type="button" x-show="aiEditing" @click="closeAiPanel()"
                            class="w-full py-2 rounded-lg border border-outline-variant text-on-surface-variant hover:text-on-surface text-xs font-semibold">
                        <?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                    </button>

                    <p x-show="!form.html_body.trim()" class="text-[11px] text-on-surface-variant italic"><?= htmlspecialchars(__('templates.ai.edit.no_content'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p x-show="aiEditError" x-text="aiEditError" class="text-[11px] text-error leading-relaxed whitespace-pre-wrap"></p>

                    <template x-if="aiEditResult">
                        <div class="pt-4 border-t border-outline-variant/60 space-y-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-[11px] font-mono font-bold text-on-surface uppercase"><?= htmlspecialchars(__('templates.ai.revision_ready'), ENT_QUOTES, 'UTF-8') ?></h3>
                                <span x-show="aiEditResult.tokens && aiEditResult.tokens.input !== null" class="text-[10px] font-mono text-primary bg-primary/10 px-2 py-0.5 rounded border border-primary/20"
                                      x-text="(aiEditResult.tokens.input || 0) + ' in / ' + (aiEditResult.tokens.output || 0) + ' out'"></span>
                            </div>

                            <div class="space-y-1">
                                <p class="text-[10px] font-bold text-primary"><?= htmlspecialchars(__('templates.field.subject'), ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="text-xs text-on-surface-variant line-through" x-text="form.subject"></p>
                                <p class="text-xs font-semibold text-on-surface" x-text="aiEditResult.subject"></p>
                            </div>

                            <template x-for="w in aiEditResult.warnings" :key="w">
                                <p class="text-[10px] text-warning" x-text="'⚠ ' + w"></p>
                            </template>

                            <div class="grid grid-cols-2 gap-2">
                                <div class="space-y-1">
                                    <span class="text-[9px] text-on-surface-variant italic"><?= htmlspecialchars(__('templates.ai.before'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <iframe :srcdoc="aiEditBeforeHtml" sandbox="allow-same-origin" class="w-full h-40 border border-outline-variant rounded-lg bg-white opacity-75"></iframe>
                                </div>
                                <div class="space-y-1">
                                    <span class="text-[9px] text-primary font-bold"><?= htmlspecialchars(__('templates.ai.after'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <iframe :srcdoc="aiEditAfterHtml" sandbox="allow-same-origin" class="w-full h-40 border border-primary/50 rounded-lg bg-white"></iframe>
                                </div>
                            </div>

                            <div class="flex gap-2">
                                <button type="button" @click="discardAiEditResult()"
                                        class="flex-1 py-2 rounded-lg border border-outline-variant text-on-surface-variant hover:text-error hover:border-error text-xs font-semibold transition-colors">
                                    <?= htmlspecialchars(__('templates.ai.discard'), ENT_QUOTES, 'UTF-8') ?>
                                </button>
                                <button type="button" @click="applyAiEditResult()"
                                        class="flex-1 py-2 bg-primary hover:bg-primary-container text-on-primary text-xs font-bold rounded-lg transition-all shadow-md">
                                    <?= htmlspecialchars(__('templates.ai.apply'), ENT_QUOTES, 'UTF-8') ?>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Tab 3: Subject Options & AI Review -->
                <div id="templates-ai-subjects" x-show="aiTab === 'subjects'" class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs text-on-surface-variant leading-relaxed"><?= htmlspecialchars(__('templates.ai.subjects.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
                        <a href="<?= htmlspecialchars(\App\Lib\Url::to('/docs#templates-ai-subjects'), ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank"
                           title="<?= htmlspecialchars(__('docs.tooltip.view_doc'), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex items-center text-on-surface-variant/60 hover:text-primary transition-colors shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </a>
                    </div>

                    <!-- Load / Refresh Header Bar -->
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-mono text-on-surface-variant font-bold uppercase" x-text="aiSubjectOptions.length > 0 ? aiSubjectOptions.length + ' Subjects' : 'Templates Library'"></span>
                        <button type="button" @click="loadLibrarySubjects()" :disabled="aiSubjectLoading"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-bright text-primary border border-outline-variant text-xs font-semibold transition-all">
                            <svg x-show="aiSubjectLoading" class="animate-spin h-3.5 w-3.5 text-primary" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <svg x-show="!aiSubjectLoading" class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span x-text="aiSubjectOptions.length > 0 ? <?= htmlspecialchars(json_encode(__('templates.ai.subjects.refresh_btn'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars(json_encode(__('templates.ai.subjects.load_btn'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') ?>"></span>
                        </button>
                    </div>

                    <p x-show="aiSubjectError" x-text="aiSubjectError" class="text-[11px] text-error leading-relaxed"></p>

                    <!-- Empty State -->
                    <template x-if="aiSubjectOptions.length === 0 && !aiSubjectLoading && !aiSubjectError">
                        <div class="p-6 rounded-xl border border-dashed border-outline-variant text-center space-y-3 bg-surface-container-lowest">
                            <div class="w-10 h-10 rounded-full bg-primary/10 text-primary mx-auto flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                </svg>
                            </div>
                            <p class="text-xs text-on-surface-variant max-w-xs mx-auto"><?= htmlspecialchars(__('templates.ai.subjects.empty'), ENT_QUOTES, 'UTF-8') ?></p>
                            <button type="button" @click="loadLibrarySubjects()"
                                    class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-xs font-bold shadow transition-all">
                                <?= htmlspecialchars(__('templates.ai.subjects.load_btn'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </div>
                    </template>

                    <!-- Subjects List -->
                    <template x-if="aiSubjectOptions.length > 0">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-mono font-bold uppercase text-on-surface-variant"><?= htmlspecialchars(__('templates.ai.subjects.click_to_review'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-[10px] text-on-surface-variant/70" x-text="aiSubjectOptions.length + ' available'"></span>
                            </div>

                            <div class="space-y-2 max-h-56 overflow-y-auto custom-scrollbar pr-1">
                                <template x-for="item in aiSubjectOptions" :key="item.subject + (item.id || '')">
                                    <div @click="reviewSubjectWithAi(item)"
                                         :class="aiSelectedReviewSubject && aiSelectedReviewSubject.subject === item.subject ? 'border-primary bg-primary/10 ring-1 ring-primary' : 'border-outline-variant bg-surface-container-low hover:border-primary hover:bg-surface-variant'"
                                         class="p-3 rounded-xl border cursor-pointer transition-all flex flex-col gap-1 text-start group shadow-sm">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="text-xs font-semibold text-on-surface leading-snug group-hover:text-primary transition-colors" x-text="item.subject"></p>
                                            <span x-show="item.is_current" class="px-1.5 py-0.5 rounded text-[9px] font-mono bg-primary/20 text-primary shrink-0">Current</span>
                                        </div>
                                        <div class="flex items-center justify-between text-[10px] text-on-surface-variant">
                                            <span class="truncate" x-text="item.name ? 'Template: ' + item.name : ''"></span>
                                            <span class="font-mono text-[9px] shrink-0 text-primary group-hover:underline flex items-center gap-1">
                                                <span>Review</span>
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            </span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- AI Review Loading State -->
                    <div x-show="aiReviewLoading" class="p-4 rounded-xl border border-primary/40 bg-surface-container-low text-center space-y-2.5 shadow-sm">
                        <div class="inline-flex items-center justify-center p-2 rounded-full bg-primary/10 text-primary">
                            <svg class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                        </div>
                        <p class="text-xs font-semibold text-on-surface"><?= htmlspecialchars(__('templates.ai.subjects.reviewing'), ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="text-[11px] text-on-surface-variant truncate" x-text="aiSelectedReviewSubject ? '“' + aiSelectedReviewSubject.subject + '”' : ''"></p>
                    </div>

                    <p x-show="aiReviewError" x-text="aiReviewError" class="text-[11px] text-error leading-relaxed whitespace-pre-wrap"></p>

                    <!-- AI Review Result Section -->
                    <template x-if="aiReviewResult && !aiReviewLoading">
                        <div class="pt-4 border-t border-outline-variant space-y-4">
                            <!-- Review Header & Score -->
                            <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant space-y-3.5 shadow-sm">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                                            <span class="text-[10px] font-mono font-bold uppercase text-primary tracking-wider"><?= htmlspecialchars(__('templates.ai.subjects.review_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="text-[10px] px-2 py-0.5 rounded font-bold border"
                                                  :class="aiReviewResult.score >= 80 ? 'bg-secondary/10 text-secondary border-secondary/30' : (aiReviewResult.score >= 60 ? 'bg-tertiary/10 text-tertiary border-tertiary/30' : 'bg-error/10 text-error border-error/30')"
                                                  x-text="aiReviewResult.rating || (aiReviewResult.score + '/100')"></span>
                                        </div>
                                        <p class="text-xs font-bold text-on-surface leading-snug" x-text="aiSelectedReviewSubject ? aiSelectedReviewSubject.subject : ''"></p>
                                    </div>
                                    <div class="flex flex-col items-center justify-center px-3 py-1.5 rounded-xl shrink-0 border shadow-sm"
                                         :class="aiReviewResult.score >= 80 ? 'bg-secondary/10 border-secondary/30 text-secondary' : (aiReviewResult.score >= 60 ? 'bg-tertiary/10 border-tertiary/30 text-tertiary' : 'bg-error/10 border-error/30 text-error')">
                                        <span class="text-lg font-black leading-none font-mono" x-text="aiReviewResult.score"></span>
                                        <span class="text-[9px] font-mono font-bold uppercase tracking-wider opacity-80 mt-0.5">Score</span>
                                    </div>
                                </div>

                                <!-- Metric Badges -->
                                <div class="flex flex-wrap items-center gap-1.5 text-[10px]">
                                    <span class="px-2 py-0.5 rounded bg-surface-variant border border-outline-variant text-on-surface font-mono"
                                          x-text="aiReviewResult.character_count + ' Chars'"></span>
                                    <span class="px-2 py-0.5 rounded font-semibold border"
                                          :class="aiReviewResult.mobile_friendly ? 'bg-secondary/10 text-secondary border-secondary/30' : 'bg-tertiary/10 text-tertiary border-tertiary/30'"
                                          x-text="aiReviewResult.mobile_friendly ? 'Mobile-Friendly' : 'May Truncate'"></span>
                                    <span class="px-2 py-0.5 rounded font-semibold border"
                                          :class="aiReviewResult.spam_risk === 'Low' ? 'bg-secondary/10 text-secondary border-secondary/30' : (aiReviewResult.spam_risk === 'Moderate' ? 'bg-tertiary/10 text-tertiary border-tertiary/30' : 'bg-error/10 text-error border-error/30')"
                                          x-text="'Spam: ' + (aiReviewResult.spam_risk || 'Low')"></span>
                                </div>

                                <!-- Analysis Text -->
                                <div class="pt-2.5 border-t border-outline-variant">
                                    <p class="text-xs text-on-surface leading-relaxed font-normal" x-text="aiReviewResult.analysis"></p>
                                </div>

                                <button type="button" @click="applySubjectToEditor(aiSelectedReviewSubject.subject)"
                                        class="w-full py-2 px-3 rounded-lg bg-surface-container hover:bg-surface-container-high border border-outline-variant hover:border-primary text-on-surface hover:text-primary text-xs font-semibold transition-all flex items-center justify-center gap-1.5 shadow-sm">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span><?= htmlspecialchars(__('templates.ai.subjects.apply_original'), ENT_QUOTES, 'UTF-8') ?></span>
                                </button>
                            </div>

                            <!-- Optimized Suggestions -->
                            <template x-if="aiReviewResult.suggestions && aiReviewResult.suggestions.length > 0">
                                <div class="space-y-2.5">
                                    <h4 class="text-[10px] font-mono font-bold uppercase text-primary tracking-wider"><?= htmlspecialchars(__('templates.ai.subjects.optimized_variants'), ENT_QUOTES, 'UTF-8') ?></h4>
                                    <div class="space-y-2">
                                        <template x-for="(sug, sIdx) in aiReviewResult.suggestions" :key="sIdx">
                                            <div class="p-3.5 rounded-xl bg-surface-container-low border border-outline-variant hover:border-primary transition-all space-y-2 shadow-sm">
                                                <div class="flex items-start justify-between gap-2">
                                                    <p class="text-xs font-bold text-on-surface leading-snug" x-text="sug.subject"></p>
                                                    <span x-show="sug.angle" class="px-2 py-0.5 rounded text-[9px] font-mono bg-surface-variant text-primary border border-outline-variant shrink-0" x-text="sug.angle"></span>
                                                </div>
                                                <div class="flex items-center justify-between text-[10px] text-on-surface-variant pt-2 border-t border-outline-variant">
                                                    <span class="font-mono text-[9px]" x-text="sug.subject.length + ' chars'"></span>
                                                    <button type="button" @click="applySubjectToEditor(sug.subject)"
                                                            class="px-2.5 py-1.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-bold text-xs shadow transition-all flex items-center gap-1">
                                                        <span><?= htmlspecialchars(__('templates.ai.subjects.apply_variant'), ENT_QUOTES, 'UTF-8') ?></span>
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>
