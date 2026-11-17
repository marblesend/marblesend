<?php
/**
 * Group checkbox picker (loading / error+retry / empty / list). Needs $groupPickerModel = Alpine array expression
 * (e.g. 'form.groupIds') and a host component spreading msGroupsMixin() (groups, groupsLoading, groupsError, fetchGroups).
 */
/** @var string $groupPickerModel */
?>
<div class="flex flex-col gap-1.5">
    <label class="text-xs font-semibold uppercase text-on-surface-variant"><?= htmlspecialchars(__('contacts.groups.title'), ENT_QUOTES, 'UTF-8') ?><?= ($groupPickerRequired ?? true) ? ' *' : '' ?></label>
    <div class="rounded-lg bg-surface-container-high border border-outline-variant p-2 max-h-36 overflow-y-auto flex flex-col gap-1">
        <div x-show="groupsLoading" class="text-xs text-on-surface-variant px-1 py-1"><?= htmlspecialchars(__('common.loading'), ENT_QUOTES, 'UTF-8') ?></div>
        <div x-show="!groupsLoading && groupsError" x-cloak class="text-xs text-error px-1 py-1 flex items-center gap-2">
            <span x-text="groupsError"></span>
            <button type="button" @click="fetchGroups()" class="underline"><?= htmlspecialchars(__('common.retry'), ENT_QUOTES, 'UTF-8') ?></button>
        </div>
        <div x-show="!groupsLoading && !groupsError && groups.length === 0" x-cloak class="text-xs text-on-surface-variant px-1 py-1"><?= htmlspecialchars(__('contacts.groups.empty'), ENT_QUOTES, 'UTF-8') ?></div>
        <template x-for="g in (groupsLoading || groupsError ? [] : groups)" :key="g.id">
            <label class="flex items-center gap-2 text-sm text-on-surface px-1 py-0.5 rounded hover:bg-surface-bright cursor-pointer">
                <input type="checkbox" :value="g.id" x-model.number="<?= $groupPickerModel ?>"
                       class="rounded bg-surface-container-low border-outline-variant text-primary focus:ring-0">
                <span class="truncate" x-text="g.name"></span>
            </label>
        </template>
    </div>
</div>
