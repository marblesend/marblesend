<?php

declare(strict_types=1);

// Migration hook for 0033_ab_split_testing: idempotently adds A/B split testing
// metadata columns to cm_campaigns, cm_email_queue, cm_email_logs and index.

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
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :index',
        );
        $stmt->execute(['table' => $table, 'index' => $index]);

        return ((int) $stmt->fetchColumn()) > 0;
    };

    if (!$columnExists($pdo, 'cm_campaigns', 'ab_test')) {
        $pdo->exec('ALTER TABLE cm_campaigns ADD COLUMN ab_test LONGTEXT NULL DEFAULT NULL AFTER auto_resend');
    }

    if (!$columnExists($pdo, 'cm_email_queue', 'ab_variant')) {
        $pdo->exec('ALTER TABLE cm_email_queue ADD COLUMN ab_variant VARCHAR(16) NULL DEFAULT NULL AFTER html_body');
    }

    if (!$columnExists($pdo, 'cm_email_logs', 'ab_variant')) {
        $pdo->exec('ALTER TABLE cm_email_logs ADD COLUMN ab_variant VARCHAR(16) NULL DEFAULT NULL AFTER subject');
    }

    if (!$indexExists($pdo, 'cm_email_logs', 'idx_email_logs_campaign_variant')) {
        $pdo->exec('CREATE INDEX idx_email_logs_campaign_variant ON cm_email_logs (campaign_id, ab_variant)');
    }
};
