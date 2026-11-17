-- Migration 0035: Realtime Insights, Local GeoIP Country Analytics, and WebAuthn Passkeys.

CREATE TABLE IF NOT EXISTS cm_admin_passkeys (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    credential_id VARBINARY(512) NOT NULL,
    credential_id_b64 VARCHAR(700) NOT NULL,
    public_key_pem TEXT NOT NULL,
    cose_alg INT NOT NULL DEFAULT -7,
    sign_count INT UNSIGNED NOT NULL DEFAULT 0,
    aaguid CHAR(36) NULL DEFAULT NULL,
    transports VARCHAR(255) NULL DEFAULT NULL,
    backup_eligible TINYINT(1) NOT NULL DEFAULT 0,
    backup_state TINYINT(1) NOT NULL DEFAULT 0,
    last_used_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_passkeys_cred_b64 (credential_id_b64(255))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
