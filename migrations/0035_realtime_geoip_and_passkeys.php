<?php

declare(strict_types=1);

// Migration hook for 0035_realtime_geoip_and_passkeys:
// 1. Creates cm_admin_passkeys table for FIDO2 WebAuthn credentials.
// 2. Adds country_code to cm_email_logs and cm_contacts with indexes for sub-millisecond aggregations.

return static function (PDO $pdo): void {
    $tableExists = static function (PDO $pdo, string $table): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table',
        );
        $stmt->execute(['table' => $table]);

        return ((int) $stmt->fetchColumn()) > 0;
    };

    $columnExists = static function (PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
        );
        $stmt->execute(['table' => $table, 'column' => $column]);

        return ((int) $stmt->fetchColumn()) > 0;
    };

    if (!$tableExists($pdo, 'cm_admin_passkeys')) {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS cm_admin_passkeys (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(120) NOT NULL,
                credential_id VARBINARY(512) NOT NULL,
                credential_id_b64 VARCHAR(700) NOT NULL,
                public_key_pem TEXT NOT NULL,
                cose_alg INT NOT NULL DEFAULT -7,
                sign_count INT UNSIGNED NOT NULL DEFAULT 0,
                aaguid CHAR(36) NULL DEFAULT NULL,
                transports VARCHAR(255) NULL DEFAULT NULL,
                backup_eligible TINYINT(1) NOT NULL DEFAULT 0,
                backup_state TINYINT(1) NOT NULL DEFAULT 0,
                last_used_at DATETIME NULL DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_passkeys_cred_b64 (credential_id_b64(255))
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        );
    }

    $indexExists = static function (PDO $pdo, string $table, string $index): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :idx',
        );
        $stmt->execute(['table' => $table, 'idx' => $index]);

        return ((int) $stmt->fetchColumn()) > 0;
    };

    // Column and index are checked separately and a failure is not swallowed: on a large cm_email_logs the hosting can
    // cut a run short between the two, and the next run must finish the job (or fail loudly again), not skip the index.
    if (!$columnExists($pdo, 'cm_email_logs', 'country_code')) {
        $pdo->exec('ALTER TABLE cm_email_logs ADD COLUMN country_code CHAR(2) NULL DEFAULT NULL AFTER failed_reason');
    }
    if (!$indexExists($pdo, 'cm_email_logs', 'idx_logs_campaign_country')) {
        $pdo->exec('ALTER TABLE cm_email_logs ADD KEY idx_logs_campaign_country (campaign_id, country_code)');
    }

    if (!$columnExists($pdo, 'cm_contacts', 'country_code')) {
        $pdo->exec('ALTER TABLE cm_contacts ADD COLUMN country_code CHAR(2) NULL DEFAULT NULL AFTER custom_fields');
    }
    if (!$indexExists($pdo, 'cm_contacts', 'idx_contacts_country')) {
        $pdo->exec('ALTER TABLE cm_contacts ADD KEY idx_contacts_country (country_code)');
    }
};
