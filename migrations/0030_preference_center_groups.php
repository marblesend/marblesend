<?php

declare(strict_types=1);

// Migration hook for 0030_preference_center_groups: idempotently adds is_public and description columns to cm_groups.

return static function (PDO $pdo): void {
    $columnExists = static function (PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
        );
        $stmt->execute(['table' => $table, 'column' => $column]);

        return ((int) $stmt->fetchColumn()) > 0;
    };

    $indexExists = static function (PDO $pdo, string $table, string $index): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :idx',
        );
        $stmt->execute(['table' => $table, 'idx' => $index]);

        return ((int) $stmt->fetchColumn()) > 0;
    };

    if (!$columnExists($pdo, 'cm_groups', 'is_public')) {
        $pdo->exec('ALTER TABLE cm_groups ADD COLUMN is_public TINYINT(1) NOT NULL DEFAULT 0 AFTER is_default');
    }

    // Checked on its own: a run cut short between the column and the index must be finished by the next run.
    if (!$indexExists($pdo, 'cm_groups', 'idx_groups_is_public')) {
        $pdo->exec('ALTER TABLE cm_groups ADD KEY idx_groups_is_public (is_public)');
    }

    if (!$columnExists($pdo, 'cm_groups', 'description')) {
        $pdo->exec('ALTER TABLE cm_groups ADD COLUMN description VARCHAR(255) NULL AFTER is_public');
    }
};
