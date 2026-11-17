-- cm_smtp_profiles.
-- Deferred to migration 0012 (Deliverability Checker): dkim_selector.
CREATE TABLE IF NOT EXISTS cm_smtp_profiles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    label VARCHAR(100) NOT NULL,
    host VARCHAR(255) NOT NULL,
    port INT NOT NULL DEFAULT 587,
    secure ENUM('tls', 'ssl', 'none') NOT NULL DEFAULT 'tls',
    username VARCHAR(255) NOT NULL,
    password_enc TEXT NOT NULL,
    from_name VARCHAR(255) NOT NULL,
    from_email VARCHAR(255) NOT NULL,
    rate_limit_sec INT NOT NULL DEFAULT 5,
    daily_send_cap INT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
