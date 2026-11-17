<?php

declare(strict_types=1);

// Migration hook for 0014_growth_compliance.
// Idempotently adds columns to cm_contacts and cm_smtp_profiles that
// pre-date this migration (see the .sql sibling's header comment).

return static function (PDO $pdo): void {
    $columnExists = static function (PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
        );
        $stmt->execute(['table' => $table, 'column' => $column]);

        return ((int) $stmt->fetchColumn()) > 0;
    };

    // cm_contacts: consent log + bounce tracking.
    if (!$columnExists($pdo, 'cm_contacts', 'consent_source')) {
        $pdo->exec("ALTER TABLE cm_contacts ADD COLUMN consent_source VARCHAR(100) NULL AFTER suppressed_reason");
    }

    if (!$columnExists($pdo, 'cm_contacts', 'consent_at')) {
        $pdo->exec('ALTER TABLE cm_contacts ADD COLUMN consent_at DATETIME NULL AFTER consent_source');
    }

    if (!$columnExists($pdo, 'cm_contacts', 'confirmed_at')) {
        $pdo->exec('ALTER TABLE cm_contacts ADD COLUMN confirmed_at DATETIME NULL AFTER consent_at');
    }

    if (!$columnExists($pdo, 'cm_contacts', 'confirm_ip')) {
        $pdo->exec('ALTER TABLE cm_contacts ADD COLUMN confirm_ip VARCHAR(45) NULL AFTER confirmed_at');
    }

    if (!$columnExists($pdo, 'cm_contacts', 'confirm_token')) {
        $pdo->exec('ALTER TABLE cm_contacts ADD COLUMN confirm_token CHAR(36) NULL AFTER confirm_ip');
        $pdo->exec('ALTER TABLE cm_contacts ADD UNIQUE KEY uniq_contacts_confirm_token (confirm_token)');
    }

    if (!$columnExists($pdo, 'cm_contacts', 'confirm_token_expires_at')) {
        $pdo->exec('ALTER TABLE cm_contacts ADD COLUMN confirm_token_expires_at DATETIME NULL AFTER confirm_token');
    }

    // consecutive_soft_bounces / last_soft_bounce_campaign_id: not in the
    // original column table — needed to implement the "3 soft
    // bounces across 3 different campaigns in a row" rule (see
    // BounceClassifier/QueueService::markFailedOrRetry). Not a parallel
    // status flag (the single status state machine's concern) — it's a counter feeding INTO
    // the single `status` transition via ContactStatus, same relationship
    // `retry_count` has to `status` on cm_email_queue.
    if (!$columnExists($pdo, 'cm_contacts', 'consecutive_soft_bounces')) {
        $pdo->exec('ALTER TABLE cm_contacts ADD COLUMN consecutive_soft_bounces TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER confirm_token_expires_at');
    }

    if (!$columnExists($pdo, 'cm_contacts', 'last_soft_bounce_campaign_id')) {
        $pdo->exec('ALTER TABLE cm_contacts ADD COLUMN last_soft_bounce_campaign_id INT UNSIGNED NULL AFTER consecutive_soft_bounces');
    }

    // cm_smtp_profiles: DKIM selector input for the Deliverability Checker.
    if (!$columnExists($pdo, 'cm_smtp_profiles', 'dkim_selector')) {
        $pdo->exec('ALTER TABLE cm_smtp_profiles ADD COLUMN dkim_selector VARCHAR(64) NULL AFTER from_email');
    }
};
