<?php

/**
 * The one-time encryption key page (EncryptionKeyController::show). Wrapped by layout.php; `$encryptionKey` and
 * `$notConfirmed` come from the controller.
 */

$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$encryptionKey = (string) ($encryptionKey ?? '');
?>
<div class="max-w-2xl flex flex-col gap-6" id="encryption-key-notice">
    <p class="text-sm text-on-surface-variant"><?= $e(__('keynotice.intro')) ?></p>
    <?php if (!empty($notConfirmed)) { ?>
        <p class="text-sm text-error" role="alert"><?= $e(__('installer.key.not_confirmed')) ?></p>
    <?php } ?>
    <div class="p-4 rounded-xl bg-surface-container border border-outline-variant/60">
        <p class="text-xs text-on-surface-variant"><?= $e(__('keynotice.label')) ?></p>
        <code class="mt-1 block break-all select-all font-mono text-xs text-on-surface"><?= $e($encryptionKey) ?></code>
    </div>
    <p><a class="text-sm text-primary underline" href="<?= $e(\App\Lib\Url::to(\App\Lib\EncryptionKeyNotice::PATH . '/download')) ?>"><?= $e(__('installer.key.download')) ?></a></p>
    <form method="post" action="<?= $e(\App\Lib\Url::to(\App\Lib\EncryptionKeyNotice::PATH)) ?>" class="flex flex-col gap-4">
        <input type="hidden" name="csrf" value="<?= $e(\App\Lib\Auth::csrfToken()) ?>">
        <label class="flex items-start gap-2 text-sm text-on-surface">
            <input type="checkbox" name="key_saved" value="1" required>
            <span><?= $e(__('installer.key.confirm')) ?></span>
        </label>
        <div>
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-sm font-bold shadow-md"><?= $e(__('keynotice.continue')) ?></button>
        </div>
    </form>
</div>
