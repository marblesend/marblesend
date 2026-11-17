<?php

declare(strict_types=1);

// Migration hook for 0036_email_logs_campaign_contact_index: idempotently adds (campaign_id, contact_id) to cm_email_logs.

return static function (PDO $pdo): void {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :idx',
    );
    $stmt->execute(['table' => 'cm_email_logs', 'idx' => 'idx_logs_campaign_contact']);

    if (((int) $stmt->fetchColumn()) === 0) {
        $pdo->exec('ALTER TABLE cm_email_logs ADD KEY idx_logs_campaign_contact (campaign_id, contact_id)');
    }
};
