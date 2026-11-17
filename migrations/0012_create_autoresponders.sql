-- Migration: 0012_create_autoresponders.sql
-- Description: Create autoresponder rules table for automated tag-triggered emails

CREATE TABLE IF NOT EXISTS cm_autoresponders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trigger_tag VARCHAR(100) NOT NULL,
    template_id VARCHAR(50) NOT NULL,
    smtp_profile_id INT UNSIGNED NOT NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    sent_count INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_trigger_tag (trigger_tag),
    INDEX idx_enabled (enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
