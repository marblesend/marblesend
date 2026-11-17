-- cm_contact_audit: a short history of deliberate changes an administrator makes to a contact's standing.
-- Today it records un-suppressing a contact: the reason the administrator gave and the reason the contact had been
-- suppressed for (cm_contacts.suppressed_reason is cleared by the change itself). Rows go with the contact when it is
-- deleted. Every statement is re-runnable (migrate.php re-applies all files on every run).
CREATE TABLE IF NOT EXISTS cm_contact_audit (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    contact_id INT UNSIGNED NOT NULL,
    event VARCHAR(32) NOT NULL,
    reason VARCHAR(500) NOT NULL,
    previous_reason VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_contact_audit_contact (contact_id, id),
    CONSTRAINT fk_contact_audit_contact FOREIGN KEY (contact_id) REFERENCES cm_contacts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
