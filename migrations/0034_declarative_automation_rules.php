<?php

declare(strict_types=1);

// Migration hook for 0034_declarative_automation_rules: idempotently ensures
// cm_automation_rules and cm_automation_rule_logs tables and indexes exist.

return static function (PDO $pdo): void {
    $tableExists = static function (PDO $pdo, string $table): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table',
        );
        $stmt->execute(['table' => $table]);

        return ((int) $stmt->fetchColumn()) > 0;
    };

    if (!$tableExists($pdo, 'cm_automation_rules')) {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS cm_automation_rules (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(190) NOT NULL,
                description VARCHAR(500) NULL DEFAULT NULL,
                trigger_event VARCHAR(64) NOT NULL,
                trigger_config LONGTEXT NULL DEFAULT NULL,
                condition_match VARCHAR(8) NOT NULL DEFAULT "all",
                conditions LONGTEXT NULL DEFAULT NULL,
                actions LONGTEXT NOT NULL,
                once_per_contact TINYINT(1) NOT NULL DEFAULT 1,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                execution_count INT UNSIGNED NOT NULL DEFAULT 0,
                last_triggered_at DATETIME NULL DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_rules_event_active (trigger_event, is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        );
    }

    if (!$tableExists($pdo, 'cm_automation_rule_logs')) {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS cm_automation_rule_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                rule_id INT UNSIGNED NOT NULL,
                contact_id INT UNSIGNED NOT NULL,
                trigger_event VARCHAR(64) NOT NULL,
                trigger_meta LONGTEXT NULL DEFAULT NULL,
                actions_taken LONGTEXT NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT "success",
                error_message VARCHAR(500) NULL DEFAULT NULL,
                once_claim TINYINT NULL DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_rule_once (rule_id, contact_id, once_claim),
                KEY idx_rule_logs_rule_contact (rule_id, contact_id, status),
                KEY idx_rule_logs_created (created_at),
                KEY idx_rule_logs_contact (contact_id),
                CONSTRAINT fk_ar_rule_logs_rule FOREIGN KEY (rule_id) REFERENCES cm_automation_rules (id) ON DELETE CASCADE,
                CONSTRAINT fk_ar_rule_logs_contact FOREIGN KEY (contact_id) REFERENCES cm_contacts (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        );
    }

    // "Once per contact" is enforced by the database: a claim row carries once_claim = 1 and the unique key lets exactly
    // one process insert it (skipped_once rows use 2, so they are logged once per rule and contact; all other rows are
    // NULL, which a unique key ignores). A table created by an earlier build of this migration is upgraded here.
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

    if (!$columnExists($pdo, 'cm_automation_rule_logs', 'once_claim')) {
        $pdo->exec('ALTER TABLE cm_automation_rule_logs ADD COLUMN once_claim TINYINT NULL DEFAULT NULL AFTER error_message');
    }
    if (!$indexExists($pdo, 'cm_automation_rule_logs', 'uniq_rule_once')) {
        $pdo->exec('ALTER TABLE cm_automation_rule_logs ADD UNIQUE KEY uniq_rule_once (rule_id, contact_id, once_claim)');
    }
};
