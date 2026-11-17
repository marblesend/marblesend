-- cm_posts + cm_post_deliveries (News Posts): articles authored in /templates → Posts,
-- sent by `newsletter` schedules whose content_source = 'posts' via the {{news_posts}} placeholder.
-- Email-only content (no public page). body_md is raw Markdown, rendered escape-first by PostService.
-- cm_schedules gets content_source / post_max_items / posts_since from the sibling hook .php (portable ALTERs).
-- Every statement is re-runnable (migrate.php re-applies all files on every run).
CREATE TABLE IF NOT EXISTS cm_posts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    subtitle VARCHAR(500) NULL,
    cover_image_url VARCHAR(1024) NULL,
    body_md MEDIUMTEXT NOT NULL,
    status ENUM('draft', 'ready') NOT NULL DEFAULT 'draft',
    ready_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_posts_status_ready (status, ready_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cm_post_deliveries (
    schedule_id INT UNSIGNED NOT NULL,
    post_id INT UNSIGNED NOT NULL,
    campaign_id INT UNSIGNED NULL,
    delivered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (schedule_id, post_id),
    KEY idx_post_deliveries_post (post_id),
    CONSTRAINT fk_post_deliveries_schedule FOREIGN KEY (schedule_id) REFERENCES cm_schedules (id) ON DELETE CASCADE,
    CONSTRAINT fk_post_deliveries_post FOREIGN KEY (post_id) REFERENCES cm_posts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
