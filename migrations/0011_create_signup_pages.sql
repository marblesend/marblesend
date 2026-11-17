-- cm_signup_pages
CREATE TABLE IF NOT EXISTS cm_signup_pages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    show_name TINYINT(1) NOT NULL DEFAULT 1,
    consent_text VARCHAR(500) NULL,
    tags JSON NULL,
    double_opt_in TINYINT(1) NOT NULL DEFAULT 1,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('active', 'draft', 'paused') NOT NULL DEFAULT 'active',
    views_count INT UNSIGNED NOT NULL DEFAULT 0,
    submissions_count INT UNSIGNED NOT NULL DEFAULT 0,
    submissions_30d INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_signup_pages_slug (slug),
    KEY idx_signup_pages_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
