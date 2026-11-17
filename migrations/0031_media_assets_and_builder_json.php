<?php

declare(strict_types=1);

// Migration hook for 0031_media_assets_and_builder_json: idempotently adds builder_json column to cm_email_templates.

return static function (PDO $pdo): void {
    $columnExists = static function (PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
        );
        $stmt->execute(['table' => $table, 'column' => $column]);

        return ((int) $stmt->fetchColumn()) > 0;
    };

    if (!$columnExists($pdo, 'cm_email_templates', 'builder_json')) {
        $pdo->exec('ALTER TABLE cm_email_templates ADD COLUMN builder_json MEDIUMTEXT NULL AFTER html_body');
    }
};
