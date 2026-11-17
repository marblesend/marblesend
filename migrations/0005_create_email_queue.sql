-- cm_email_queue.
-- CORRECTION: `priority` was originally planned for a later migration, but the
-- worker's claim SQL needs it as core queue mechanics, so the column is created here. It stays 0 for every row
-- until double opt-in sets priority=1 for opt-in confirmation emails —
-- exactly parallel to how cm_contacts.status has existed unused by most
-- logic from the start.
--
-- This file only covers a FRESH install. The already-migrated-DB path
-- (adding `priority` to a cm_email_queue that already exists without it)
-- lives in the sibling 0005_create_email_queue.php hook — see
-- runMigrations() in migrate.php.
CREATE TABLE IF NOT EXISTS cm_email_queue (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    campaign_id INT UNSIGNED NULL,
    contact_id INT UNSIGNED NOT NULL,
    smtp_profile_id INT UNSIGNED NOT NULL,
    priority TINYINT NOT NULL DEFAULT 0,
    to_email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    html_body MEDIUMTEXT NOT NULL,
    status ENUM('pending', 'processing', 'sent', 'failed') NOT NULL DEFAULT 'pending',
    retry_count INT NOT NULL DEFAULT 0,
    max_retries INT NOT NULL DEFAULT 3,
    error_message TEXT NULL,
    processed_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_queue_claim (status, priority, created_at),
    KEY idx_queue_campaign (campaign_id),
    CONSTRAINT fk_queue_campaign FOREIGN KEY (campaign_id) REFERENCES cm_campaigns (id) ON DELETE SET NULL,
    CONSTRAINT fk_queue_contact FOREIGN KEY (contact_id) REFERENCES cm_contacts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
