<?php

declare(strict_types=1);

// Migration hook for 0010_add_utm (UTM Tracking).
// Adds utm_params JSON column to cm_campaigns if it doesn't already exist.

return static function (PDO $pdo): void {
    $columnExists = (int) $pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cm_campaigns' AND COLUMN_NAME = 'utm_params'",
    )->fetchColumn() > 0;

    if (!$columnExists) {
        $pdo->exec('ALTER TABLE cm_campaigns ADD COLUMN utm_params JSON NULL AFTER origin');
    }
};
