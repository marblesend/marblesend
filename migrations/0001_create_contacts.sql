-- cm_contacts. `status` is kept in this base migration (rather
-- than deferred like the other columns below) because the single contact
-- status state machine and CampaignService::queueCampaign()'s filtering of
-- non-active contacts need it to exist from the start.
--
-- Deferred to migration 0012 (double opt-in): consent_source,
-- consent_at, confirmed_at, confirm_ip, confirm_token. Do not add them here.
CREATE TABLE IF NOT EXISTS cm_contacts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    external_ref VARCHAR(255) NULL,
    email VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    tags JSON NULL,
    custom_fields JSON NULL,
    status ENUM('active', 'pending', 'unsubscribed', 'suppressed') NOT NULL DEFAULT 'active',
    suppressed_reason VARCHAR(255) NULL,
    unsubscribe_token CHAR(36) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_contacts_email (email),
    UNIQUE KEY uniq_contacts_unsubscribe_token (unsubscribe_token),
    KEY idx_contacts_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
