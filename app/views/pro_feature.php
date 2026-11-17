<?php

/**
 * Full page shown in place of a Pro screen when the edition does not have it. The admin shell (layout.php) wraps it;
 * `$capability` names the feature and the card carries the text. Nothing here calls the server.
 */

$capability = (string) ($capability ?? '');
?>
<div class="flex flex-col gap-6" data-pro-feature="<?= htmlspecialchars($capability, ENT_QUOTES, 'UTF-8') ?>">
    <p class="text-sm text-on-surface-variant"><?= htmlspecialchars(__('edition.pro_required'), ENT_QUOTES, 'UTF-8') ?></p>
    <?php require __DIR__ . '/partials/pro_upsell_card.php'; ?>
</div>
