-- Migration 0015: Outbound Webhooks.
-- Secrets are stored only in encrypted form; the service never exposes them.
CREATE TABLE IF NOT EXISTS cm_webhook_endpoints (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    url VARCHAR(1024) NOT NULL,
    events JSON NOT NULL,
    secret_enc TEXT NOT NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    consecutive_failures INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_webhook_endpoints_enabled (enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cm_webhook_deliveries (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    endpoint_id INT UNSIGNED NOT NULL,
    event VARCHAR(50) NOT NULL,
    payload JSON NOT NULL,
    status ENUM('pending', 'delivered', 'failed') NOT NULL DEFAULT 'pending',
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    next_attempt_at DATETIME NULL,
    last_status_code SMALLINT NULL,
    last_latency_ms INT UNSIGNED NULL,
    last_error TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_webhook_deliveries_status_next (status, next_attempt_at),
    KEY idx_webhook_deliveries_endpoint (endpoint_id),
    CONSTRAINT fk_webhook_deliveries_endpoint
        FOREIGN KEY (endpoint_id) REFERENCES cm_webhook_endpoints (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
