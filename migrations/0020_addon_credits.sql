-- Migration 0020: Metered Add-ons & Dual Providers (SMTP & AI Providers).
-- Supports:
-- 1. Setting SMTP: BYO SMTP ('custom') vs MarbleSend SMTP via Amazon SES ('marblesend_ses')
-- 2. Setting AI Providers: BYOK ('custom') vs MarbleSend Credits ('marblesend_credits')
--
-- Schema changes on cm_smtp_profiles and cm_ai_providers are applied via the
-- sibling hook (0020_addon_credits.php) for portability and idempotency.

CREATE TABLE IF NOT EXISTS cm_addon_ledger (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    addon_type ENUM('smtp_relay', 'ai_credits') NOT NULL,
    idempotency_key VARCHAR(64) NOT NULL,
    credits_delta INT NOT NULL,
    balance_after INT NOT NULL,
    description VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_addon_ledger_key (addon_type, idempotency_key),
    KEY idx_addon_ledger_type_created (addon_type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO cm_settings (`key`, `value`) VALUES 
    ('smtp_relay_access_token_enc', 'null'),
    ('smtp_relay_balance_cached', 'null'),
    ('smtp_relay_balance_updated_at', 'null'),
    ('ai_credits_access_token_enc', 'null'),
    ('ai_credits_balance_cached', 'null'),
    ('ai_credits_balance_updated_at', 'null');
