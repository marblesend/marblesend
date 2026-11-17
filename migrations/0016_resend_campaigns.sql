-- Migration 0016: Resend campaign metadata.
-- Existing campaign rows remain unchanged; the sibling hook adds columns
-- portably when the table predates this migration.

-- Keeps the rolling signup-page metric refreshable instead of treating the
-- denormalized submissions_30d counter as permanent historical truth.
CREATE TABLE IF NOT EXISTS cm_signup_submissions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    signup_page_id INT UNSIGNED NOT NULL,
    contact_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_signup_submissions_page_date (signup_page_id, created_at),
    CONSTRAINT fk_signup_submissions_page FOREIGN KEY (signup_page_id)
        REFERENCES cm_signup_pages (id) ON DELETE CASCADE,
    CONSTRAINT fk_signup_submissions_contact FOREIGN KEY (contact_id)
        REFERENCES cm_contacts (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
