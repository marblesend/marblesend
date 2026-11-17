-- cm_email_logs. opened_at/clicked_at are first-touch only
-- (never overwritten after the first non-null write — enforced in
-- application code, not at the schema level).
CREATE TABLE IF NOT EXISTS cm_email_logs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    campaign_id INT UNSIGNED NULL,
    contact_id INT UNSIGNED NOT NULL,
    template_id VARCHAR(50) NULL,
    subject VARCHAR(255) NOT NULL,
    sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    opened_at TIMESTAMP NULL,
    clicked_at TIMESTAMP NULL,
    failed_reason TEXT NULL,
    PRIMARY KEY (id),
    KEY idx_logs_campaign (campaign_id),
    KEY idx_logs_contact_tpl (contact_id, template_id),
    KEY idx_logs_sent (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
