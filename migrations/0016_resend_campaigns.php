<?php

declare(strict_types=1);

return static function (PDO $pdo): void {
    $columnExists = static function (PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
        );
        $stmt->execute(['table' => $table, 'column' => $column]);

        return (int) $stmt->fetchColumn() > 0;
    };

    if (!$columnExists($pdo, 'cm_campaigns', 'parent_campaign_id')) {
        $pdo->exec('ALTER TABLE cm_campaigns ADD COLUMN parent_campaign_id INT UNSIGNED NULL AFTER origin');
    }

    if (!$columnExists($pdo, 'cm_campaigns', 'auto_resend')) {
        $pdo->exec('ALTER TABLE cm_campaigns ADD COLUMN auto_resend JSON NULL AFTER parent_campaign_id');
    }

    $indexStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :index_name',
    );
    $indexStmt->execute(['table' => 'cm_campaigns', 'index_name' => 'idx_campaigns_parent']);

    if ((int) $indexStmt->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE cm_campaigns ADD KEY idx_campaigns_parent (parent_campaign_id)');
    }
};
