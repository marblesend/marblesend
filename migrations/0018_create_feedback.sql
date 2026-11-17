-- Migration 0018: Internal admin feedback submissions.
--
-- Feedback is intentionally stored separately from cm_settings so a future
-- admin panel can filter, review, and update records without parsing blobs.
CREATE TABLE IF NOT EXISTS cm_feedback (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type ENUM('request', 'bug', 'testimonial') NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'reviewing', 'resolved', 'archived') NOT NULL DEFAULT 'new',
    submitted_by_email VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_feedback_user_date (submitted_by_email, created_at),
    KEY idx_feedback_admin (type, status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
