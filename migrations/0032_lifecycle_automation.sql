-- cm_autoresponder_steps: multi-step drip emails in an autoresponder sequence.
-- cm_autoresponder_enrollments: per-contact progress tracking through a sequence.
-- Extended columns on cm_autoresponders are added by sibling hook .php
CREATE TABLE IF NOT EXISTS cm_autoresponder_steps (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    autoresponder_id INT UNSIGNED NOT NULL,
    step_order INT UNSIGNED NOT NULL DEFAULT 1,
    template_id VARCHAR(50) NOT NULL,
    subject_override VARCHAR(255) NULL DEFAULT NULL,
    delay_value INT UNSIGNED NOT NULL DEFAULT 0,
    delay_unit ENUM('minutes', 'hours', 'days') NOT NULL DEFAULT 'days',
    sent_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_steps_rule_order (autoresponder_id, step_order),
    CONSTRAINT fk_ar_steps_rule FOREIGN KEY (autoresponder_id) REFERENCES cm_autoresponders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cm_autoresponder_enrollments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    autoresponder_id INT UNSIGNED NOT NULL,
    contact_id INT UNSIGNED NOT NULL,
    cycle_year SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    current_step_order INT UNSIGNED NOT NULL DEFAULT 1,
    status ENUM('active', 'completed', 'paused', 'cancelled') NOT NULL DEFAULT 'active',
    enrolled_at DATETIME NOT NULL,
    next_run_at DATETIME NULL DEFAULT NULL,
    last_sent_at DATETIME NULL DEFAULT NULL,
    completed_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_ar_contact_cycle (autoresponder_id, contact_id, cycle_year),
    KEY idx_ar_due (status, next_run_at),
    CONSTRAINT fk_ar_enr_rule FOREIGN KEY (autoresponder_id) REFERENCES cm_autoresponders (id) ON DELETE CASCADE,
    CONSTRAINT fk_ar_enr_contact FOREIGN KEY (contact_id) REFERENCES cm_contacts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
