<?php

declare(strict_types=1);

// Migration hook for 0025_create_posts: idempotently adds the News Posts columns to cm_schedules.

return static function (PDO $pdo): void {
    $columnExists = static function (PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
        );
        $stmt->execute(['table' => $table, 'column' => $column]);

        return ((int) $stmt->fetchColumn()) > 0;
    };

    if (!$columnExists($pdo, 'cm_schedules', 'content_source')) {
        $pdo->exec("ALTER TABLE cm_schedules ADD COLUMN content_source ENUM('template', 'posts') NOT NULL DEFAULT 'template' AFTER type");
    }

    if (!$columnExists($pdo, 'cm_schedules', 'post_max_items')) {
        $pdo->exec('ALTER TABLE cm_schedules ADD COLUMN post_max_items INT NOT NULL DEFAULT 1 AFTER rss_max_items');
    }

    if (!$columnExists($pdo, 'cm_schedules', 'posts_since')) {
        $pdo->exec('ALTER TABLE cm_schedules ADD COLUMN posts_since DATETIME NULL AFTER post_max_items');
    }
};
