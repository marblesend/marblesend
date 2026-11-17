<?php

declare(strict_types=1);

// Migration hook for 0020_addon_credits.
// Idempotently adds provider_type and alters required columns on cm_smtp_profiles and cm_ai_providers.

return static function (PDO $pdo): void {
    $columnExists = static function (PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
        );
        $stmt->execute(['table' => $table, 'column' => $column]);

        return ((int) $stmt->fetchColumn()) > 0;
    };

    // 1. cm_smtp_profiles: add provider_type and sender_mode if missing, make host/port/username/password_enc nullable
    if (!$columnExists($pdo, 'cm_smtp_profiles', 'provider_type')) {
        $pdo->exec("ALTER TABLE cm_smtp_profiles ADD COLUMN provider_type ENUM('custom', 'marblesend_ses') NOT NULL DEFAULT 'custom' AFTER label");
    }
    if (!$columnExists($pdo, 'cm_smtp_profiles', 'sender_mode')) {
        $pdo->exec("ALTER TABLE cm_smtp_profiles ADD COLUMN sender_mode ENUM('friendly_from', 'dns_verified') NOT NULL DEFAULT 'friendly_from' AFTER provider_type");
    }

    // Make SMTP credential columns nullable for managed relay (marblesend_ses)
    $pdo->exec('ALTER TABLE cm_smtp_profiles MODIFY COLUMN host VARCHAR(255) NULL');
    $pdo->exec('ALTER TABLE cm_smtp_profiles MODIFY COLUMN port INT NULL DEFAULT 587');
    $pdo->exec('ALTER TABLE cm_smtp_profiles MODIFY COLUMN username VARCHAR(255) NULL');
    $pdo->exec('ALTER TABLE cm_smtp_profiles MODIFY COLUMN password_enc TEXT NULL');

    // 2. cm_ai_providers: add provider_type if missing, make base_url/api_format nullable
    if (!$columnExists($pdo, 'cm_ai_providers', 'provider_type')) {
        $pdo->exec("ALTER TABLE cm_ai_providers ADD COLUMN provider_type ENUM('custom', 'marblesend_credits') NOT NULL DEFAULT 'custom' AFTER name");
    }

    $pdo->exec('ALTER TABLE cm_ai_providers MODIFY COLUMN base_url VARCHAR(512) NULL');
    $pdo->exec("ALTER TABLE cm_ai_providers MODIFY COLUMN api_format ENUM('openai', 'anthropic') NULL");
};
