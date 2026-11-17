-- cm_ai_providers
-- Migration numbered 0013: 0011/0012 were already consumed by
-- cm_signup_pages/cm_autoresponders. Sequential allocation, not a gap.
CREATE TABLE IF NOT EXISTS cm_ai_providers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    base_url VARCHAR(512) NOT NULL,
    api_key_enc TEXT NULL,
    api_format ENUM('openai', 'anthropic') NOT NULL,
    no_auth TINYINT(1) NOT NULL DEFAULT 0,
    allow_private TINYINT(1) NOT NULL DEFAULT 0,
    models JSON NOT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    last_test_result JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ai_providers_is_default (is_default)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
