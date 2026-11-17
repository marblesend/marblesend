-- cm_campaigns.
-- schedule_id has no FOREIGN KEY constraint here: cm_schedules does not exist
-- until migration 0009. The constraint is added there once the
-- referenced table exists; the nullable column is created now so later
-- migrations don't need to touch this file again.
-- Deferred to migration 0010 (UTM): utm_params.
-- Deferred to migration 0012 (resend): parent_campaign_id, auto_resend.
CREATE TABLE IF NOT EXISTS cm_campaigns (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    template_id VARCHAR(50) NULL,
    template_label VARCHAR(255) NOT NULL,
    smtp_profile_id INT UNSIGNED NOT NULL,
    custom_subject VARCHAR(255) NULL,
    custom_message MEDIUMTEXT NULL,
    recipient_count INT NOT NULL DEFAULT 0,
    sent_count INT NOT NULL DEFAULT 0,
    failed_count INT NOT NULL DEFAULT 0,
    status ENUM('draft', 'sending', 'completed', 'failed') NOT NULL DEFAULT 'draft',
    segment_filter JSON NULL,
    queueing_done TINYINT(1) NOT NULL DEFAULT 1,
    schedule_id INT UNSIGNED NULL, -- FK to cm_schedules added in migration 0009
    origin ENUM('manual', 'api', 'schedule', 'resend') NOT NULL DEFAULT 'manual',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    KEY idx_campaigns_status (status),
    KEY idx_campaigns_sent (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
