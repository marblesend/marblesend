<?php

declare(strict_types=1);

// Migration hook for 0024_group_targets: idempotently adds the group-target columns.

return static function (PDO $pdo): void {
    $columnExists = static function (PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
        );
        $stmt->execute(['table' => $table, 'column' => $column]);

        return ((int) $stmt->fetchColumn()) > 0;
    };

    if (!$columnExists($pdo, 'cm_signup_pages', 'group_ids')) {
        $pdo->exec('ALTER TABLE cm_signup_pages ADD COLUMN group_ids JSON NULL AFTER tags');
    }

    if (!$columnExists($pdo, 'cm_autoresponders', 'trigger_group_id')) {
        $pdo->exec('ALTER TABLE cm_autoresponders ADD COLUMN trigger_group_id INT UNSIGNED NULL AFTER trigger_tag');
        $pdo->exec('ALTER TABLE cm_autoresponders ADD KEY idx_trigger_group (trigger_group_id)');
    }
};
