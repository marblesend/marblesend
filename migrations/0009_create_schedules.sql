-- cm_schedules + cm_schedule_occurrences (Newsletter & RSS).
-- Creates schedules and occurrences tables with idempotent definitions.

CREATE TABLE IF NOT EXISTS cm_schedules (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type ENUM('newsletter', 'rss') NOT NULL,
    name VARCHAR(255) NOT NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    template_id VARCHAR(50) NOT NULL,
    smtp_profile_id INT UNSIGNED NOT NULL,
    segment_filter JSON NULL,
    skip_already_received TINYINT(1) NOT NULL DEFAULT 0,
    frequency ENUM('daily', 'weekly', 'monthly') NOT NULL,
    days_of_week JSON NULL,
    day_of_month TINYINT NULL,
    send_time CHAR(5) NOT NULL,
    timezone VARCHAR(64) NOT NULL,
    next_run_at DATETIME NULL,
    last_run_at DATETIME NULL,
    last_result JSON NULL,
    run_now TINYINT(1) NOT NULL DEFAULT 0,
    consecutive_failures INT NOT NULL DEFAULT 0,
    rss_feed_url VARCHAR(1024) NULL,
    rss_max_items INT NOT NULL DEFAULT 10,
    rss_seen_guids JSON NULL,
    utm_params JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_schedules_due (enabled, next_run_at),
    KEY idx_schedules_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cm_schedule_occurrences (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    schedule_id INT UNSIGNED NOT NULL,
    ran_at DATETIME NOT NULL,
    result ENUM('sent', 'skipped', 'failed') NOT NULL,
    detail VARCHAR(500) NULL,
    campaign_id INT UNSIGNED NULL,
    PRIMARY KEY (id),
    KEY idx_occ_schedule (schedule_id, ran_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
