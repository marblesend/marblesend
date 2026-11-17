-- cm_api_keys. id is a UUID (application-generated), not auto-increment.
CREATE TABLE IF NOT EXISTS cm_api_keys (
    id CHAR(36) NOT NULL,
    label VARCHAR(100) NOT NULL,
    key_hash VARCHAR(255) NOT NULL,
    scopes JSON NOT NULL,
    last_used_at TIMESTAMP NULL,
    revoked_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
