-- cm_automation_rules: declarative cross-group and event-driven automation rules.
-- cm_automation_rule_logs: execution audit logs with contact and action history.

CREATE TABLE IF NOT EXISTS cm_automation_rules (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(190) NOT NULL,
    description VARCHAR(500) NULL DEFAULT NULL,
    trigger_event VARCHAR(64) NOT NULL,
    trigger_config LONGTEXT NULL DEFAULT NULL,
    condition_match VARCHAR(8) NOT NULL DEFAULT 'all',
    conditions LONGTEXT NULL DEFAULT NULL,
    actions LONGTEXT NOT NULL,
    once_per_contact TINYINT(1) NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    execution_count INT UNSIGNED NOT NULL DEFAULT 0,
    last_triggered_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_rules_event_active (trigger_event, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cm_automation_rule_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    rule_id INT UNSIGNED NOT NULL,
    contact_id INT UNSIGNED NOT NULL,
    trigger_event VARCHAR(64) NOT NULL,
    trigger_meta LONGTEXT NULL DEFAULT NULL,
    actions_taken LONGTEXT NOT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'success',
    error_message VARCHAR(500) NULL DEFAULT NULL,
    once_claim TINYINT NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_rule_once (rule_id, contact_id, once_claim),
    KEY idx_rule_logs_rule_contact (rule_id, contact_id, status),
    KEY idx_rule_logs_created (created_at),
    KEY idx_rule_logs_contact (contact_id),
    CONSTRAINT fk_ar_rule_logs_rule FOREIGN KEY (rule_id) REFERENCES cm_automation_rules (id) ON DELETE CASCADE,
    CONSTRAINT fk_ar_rule_logs_contact FOREIGN KEY (contact_id) REFERENCES cm_contacts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
