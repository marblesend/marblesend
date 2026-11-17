-- cm_media_assets: uploaded image assets for the built-in Media Asset Manager and Visual Email Builder.
-- Column builder_json on cm_email_templates is added by the sibling hook .php
-- (portable across MySQL 8.0+ / MariaDB 10.6+).
CREATE TABLE IF NOT EXISTS cm_media_assets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    filename VARCHAR(191) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(64) NOT NULL,
    file_size INT UNSIGNED NOT NULL DEFAULT 0,
    width INT UNSIGNED NULL,
    height INT UNSIGNED NULL,
    sha256 VARCHAR(64) NULL,
    alt_text VARCHAR(255) NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_media_filename (filename),
    KEY idx_media_sha256 (sha256),
    KEY idx_media_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
