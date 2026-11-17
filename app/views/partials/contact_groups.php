<?php
/**
 * Shared "Manage Groups" modal + Alpine mixin for the two contact screens (contacts.php, contacts_list.php).
 * Include INSIDE the component's root element, before its <script>; the component spreads `...msGroupsMixin()`.
 * Expects the host component to provide `modalOpen`-style state of its own; this partial only adds group state
 * (groups, groupsLoading, groupsError, groupModalOpen, ...) and methods (fetchGroups, createGroup, ...).
 */
$jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR;
$gi18n = [
    'created' => __('contacts.groups.created'),
    'renamed' => __('contacts.groups.renamed'),
    'deleted' => __('contacts.groups.deleted'),
    'loadError' => __('contacts.groups.load_error'),
    'members' => __('contacts.groups.members'),
    'deleteConfirm' => __('contacts.groups.delete_confirm'),
];
?>
<!-- MANAGE GROUPS MODAL -->
<div x-show="groupModalOpen" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
    <div @click.away="groupModalOpen = false"
         class="w-full max-w-md p-6 rounded-2xl bg-surface-container border border-outline-variant shadow-2xl flex flex-col gap-4">
        <div class="flex items-center justify-between border-b border-outline-variant/60 pb-3">
            <h3 class="text-lg font-bold text-on-surface"><?= htmlspecialchars(__('contacts.groups.manage'), ENT_QUOTES, 'UTF-8') ?></h3>
            <button type="button" @click="groupModalOpen = false" class="text-on-surface-variant hover:text-on-surface p-1 rounded">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form @submit.prevent="createGroup()" class="flex flex-col gap-2 p-3 rounded-xl bg-surface-container-high border border-outline-variant/60">
            <div class="flex gap-2">
                <input type="text" x-model="groupName" maxlength="100" required
                       placeholder="<?= htmlspecialchars(__('contacts.groups.new_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                       class="flex-1 px-3 py-1.5 rounded-lg bg-surface-container border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                <button type="submit" :disabled="groupSaving"
                        class="px-4 py-1.5 rounded-lg bg-primary hover:brightness-110 text-on-primary-container text-xs font-bold shadow-md disabled:opacity-50">
                    <?= htmlspecialchars(__('contacts.groups.add'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
            <div class="flex items-center gap-2 pt-1">
                <label class="flex items-center gap-2 cursor-pointer text-xs text-on-surface">
                    <input type="checkbox" x-model="groupIsPublic" class="w-3.5 h-3.5 rounded bg-surface-container border-outline-variant text-primary focus:ring-0">
                    <span><?= htmlspecialchars(__('contacts.groups.is_public_label'), ENT_QUOTES, 'UTF-8') ?></span>
                </label>
            </div>
            <div x-show="groupIsPublic" x-cloak class="pt-0.5">
                <input type="text" x-model="groupDescription" maxlength="255"
                       placeholder="<?= htmlspecialchars(__('contacts.groups.public_description_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                       class="w-full px-2.5 py-1 text-xs rounded bg-surface-container border border-outline-variant text-on-surface focus:border-primary focus:outline-none">
            </div>
        </form>

        <div class="max-h-72 overflow-y-auto flex flex-col gap-1.5">
            <div x-show="groupsLoading" class="text-xs text-on-surface-variant py-4 text-center"><?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?></div>
            <div x-show="!groupsLoading && groupsError" x-cloak class="text-xs text-error py-4 text-center flex flex-col items-center gap-2">
                <span x-text="groupsError"></span>
                <button type="button" @click="fetchGroups()" class="px-3 py-1 rounded bg-surface-container-high hover:bg-surface-bright text-on-surface text-xs font-semibold border border-outline-variant"><?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>
            <div x-show="!groupsLoading && !groupsError && groups.length === 0" x-cloak class="text-xs text-on-surface-variant py-4 text-center"><?= htmlspecialchars(__('contacts.groups.empty'), ENT_QUOTES, 'UTF-8') ?></div>

            <template x-for="g in (groupsLoading || groupsError ? [] : groups)" :key="g.id">
                <div class="flex items-center gap-2 px-3 py-2 rounded-lg bg-surface-container-high border border-outline-variant/50">
                    <template x-if="renameId !== g.id">
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-semibold text-on-surface truncate flex items-center gap-1.5 flex-wrap">
                                <span class="truncate" x-text="g.name"></span>
                                <span x-show="g.is_default" class="text-[10px] px-1.5 py-0.5 rounded bg-primary/15 text-primary border border-primary/30 font-mono"><?= htmlspecialchars(__('contacts.groups.default_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span x-show="g.is_public" class="text-[10px] px-1.5 py-0.5 rounded bg-secondary/15 text-secondary border border-secondary/30 font-mono"><?= htmlspecialchars(__('contacts.groups.public_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div x-show="g.description" class="text-[11px] text-on-surface-variant truncate" x-text="g.description"></div>
                            <div class="text-[11px] text-on-surface-variant font-mono" x-text="gi18n.members.replace(':count', g.contact_count.toLocaleString())"></div>
                        </div>
                    </template>
                    <template x-if="renameId === g.id">
                        <form class="flex-1 flex flex-col gap-2 p-2.5 rounded-lg bg-surface-container border border-outline-variant/60" @submit.prevent="renameGroup(g)">
                            <div class="flex gap-2">
                                <input type="text" x-model="renameName" maxlength="100" required
                                       class="flex-1 min-w-0 px-2 py-1 rounded bg-surface-container-low border border-outline-variant text-on-surface text-sm focus:border-primary focus:outline-none">
                                <button type="submit" class="px-2.5 py-1 rounded bg-primary text-on-primary-container text-xs font-bold"><?= htmlspecialchars(__('common.save'), ENT_QUOTES, 'UTF-8') ?></button>
                                <button type="button" @click="renameId = null" class="px-2 py-1 rounded bg-surface-container border border-outline-variant text-on-surface text-xs"><?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?></button>
                            </div>
                            <div class="flex items-center gap-2 pt-0.5">
                                <label class="flex items-center gap-1.5 cursor-pointer text-xs text-on-surface">
                                    <input type="checkbox" x-model="renameIsPublic" class="w-3.5 h-3.5 rounded bg-surface-container border-outline-variant text-primary focus:ring-0">
                                    <span><?= htmlspecialchars(__('contacts.groups.is_public_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                </label>
                            </div>
                            <div x-show="renameIsPublic" x-cloak class="pt-0.5">
                                <input type="text" x-model="renameDescription" maxlength="255"
                                       placeholder="<?= htmlspecialchars(__('contacts.groups.public_description_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                       class="w-full px-2 py-1 text-xs rounded bg-surface-container-low border border-outline-variant text-on-surface focus:border-primary focus:outline-none">
                            </div>
                        </form>
                    </template>
                    <template x-if="!g.is_default && renameId !== g.id && deleteGroupId !== g.id">
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" @click="renameId = g.id; renameName = g.name; renameIsPublic = Boolean(g.is_public); renameDescription = g.description || ''" class="px-2 py-1 rounded hover:bg-surface-bright text-on-surface-variant hover:text-primary text-xs"><?= htmlspecialchars(__('common.edit'), ENT_QUOTES, 'UTF-8') ?></button>
                            <button type="button" @click="deleteGroupId = g.id" class="px-2 py-1 rounded hover:bg-error/10 text-on-surface-variant hover:text-error text-xs"><?= htmlspecialchars(__('common.delete'), ENT_QUOTES, 'UTF-8') ?></button>
                        </div>
                    </template>
                    <template x-if="deleteGroupId === g.id">
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" @click="deleteGroup(g)" class="px-2 py-1 rounded bg-error text-white text-xs font-bold"><?= htmlspecialchars(__('common.delete'), ENT_QUOTES, 'UTF-8') ?></button>
                            <button type="button" @click="deleteGroupId = null" class="px-2 py-1 rounded bg-surface-container-low text-on-surface text-xs"><?= htmlspecialchars(__('common.cancel'), ENT_QUOTES, 'UTF-8') ?></button>
                        </div>
                    </template>
                </div>
            </template>
            <p x-show="deleteGroupId !== null" x-cloak class="text-[11px] text-on-surface-variant pt-1"
               x-text="gi18n.deleteConfirm.replace(':name', (groups.find(x => x.id === deleteGroupId) || {}).name || '')"></p>
        </div>
    </div>
</div>

<script>
function msGroupsMixin() {
    return {
        groups: [],
        groupsLoading: true,
        groupsError: null,
        groupModalOpen: false,
        groupName: '',
        groupIsPublic: false,
        groupDescription: '',
        groupSaving: false,
        renameId: null,
        renameName: '',
        renameIsPublic: false,
        renameDescription: '',
        deleteGroupId: null,
        gi18n: <?= json_encode($gi18n, $jsonFlags) ?>,

        async fetchGroups() {
            this.groupsLoading = true;
            this.groupsError = null;
            try {
                const res = await MarbleSend.apiFetch('/api/groups');
                const data = res && res.data !== undefined ? res.data : res;
                this.groups = Array.isArray(data.groups) ? data.groups : [];
            } catch (err) {
                this.groupsError = err.message || this.gi18n.loadError;
            } finally {
                this.groupsLoading = false;
            }
        },
        defaultGroupIds() {
            const d = this.groups.find(g => g.is_default);
            return d ? [d.id] : [];
        },
        openGroupModal() {
            this.groupName = '';
            this.groupIsPublic = false;
            this.groupDescription = '';
            this.renameId = null;
            this.renameIsPublic = false;
            this.renameDescription = '';
            this.deleteGroupId = null;
            this.groupModalOpen = true;
            this.fetchGroups();
        },
        async createGroup() {
            const name = this.groupName.trim();
            if (!name) return;
            this.groupSaving = true;
            try {
                await MarbleSend.apiFetch('/api/groups', {
                    method: 'POST',
                    body: JSON.stringify({
                        name,
                        is_public: this.groupIsPublic ? 1 : 0,
                        description: this.groupDescription.trim() || null
                    })
                });
                this.groupName = '';
                this.groupIsPublic = false;
                this.groupDescription = '';
                MarbleSend.toast(this.gi18n.created);
                await this.fetchGroups();
            } catch (err) {
                MarbleSend.toast(err.message || this.gi18n.loadError, 'error');
            } finally {
                this.groupSaving = false;
            }
        },
        async renameGroup(g) {
            const name = this.renameName.trim();
            if (!name) return;
            try {
                await MarbleSend.apiFetch('/api/groups/' + g.id, {
                    method: 'PUT',
                    body: JSON.stringify({
                        name,
                        is_public: this.renameIsPublic ? 1 : 0,
                        description: this.renameDescription.trim() || null
                    })
                });
                this.renameId = null;
                MarbleSend.toast(this.gi18n.renamed);
                await this.fetchGroups();
                if (typeof this.fetchContacts === 'function') this.fetchContacts();
            } catch (err) {
                MarbleSend.toast(err.message || this.gi18n.loadError, 'error');
            }
        },
        async deleteGroup(g) {
            try {
                await MarbleSend.apiFetch('/api/groups/' + g.id, { method: 'DELETE' });
                this.deleteGroupId = null;
                if (this.filter && String(this.filter.group) === String(g.id)) this.filter.group = '';
                MarbleSend.toast(this.gi18n.deleted);
                await this.fetchGroups();
                if (typeof this.fetchContacts === 'function') this.fetchContacts();
            } catch (err) {
                MarbleSend.toast(err.message || this.gi18n.loadError, 'error');
            }
        },
    };
}
</script>
