<?php

declare(strict_types=1);

// Migration hook for 0019_add_feedback_attachment.
// Adds attachment_path column to cm_feedback if it doesn't already exist.

return static function (PDO $pdo): void {
    $columnExists = (int) $pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cm_feedback' AND COLUMN_NAME = 'attachment_path'",
    )->fetchColumn() > 0;

    if (!$columnExists) {
        $pdo->exec('ALTER TABLE cm_feedback ADD COLUMN attachment_path VARCHAR(255) NULL AFTER message');
    }
};
