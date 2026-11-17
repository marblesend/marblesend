-- cm_groups + cm_contact_groups (contact groups: many-to-many membership, explicit —
-- NOT a saved filter). `General` (is_default=1) is the system group: undeletable,
-- holds pre-existing contacts and any contact created without an explicit group.
-- Every statement is re-runnable (migrate.php re-applies all files on every run).
CREATE TABLE IF NOT EXISTS cm_groups (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_groups_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cm_contact_groups (
    contact_id INT UNSIGNED NOT NULL,
    group_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (contact_id, group_id),
    KEY idx_contact_groups_group (group_id),
    CONSTRAINT fk_contact_groups_contact FOREIGN KEY (contact_id) REFERENCES cm_contacts (id) ON DELETE CASCADE,
    CONSTRAINT fk_contact_groups_group FOREIGN KEY (group_id) REFERENCES cm_groups (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO cm_groups (name, is_default)
SELECT 'General', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cm_groups WHERE is_default = 1);

-- Backfill only a database that has no membership AT ALL (the state before groups existed). This file runs again on
-- every migrate.php run and every update: a contact the admin moved out of General, or a subscriber who unticked every
-- list in the preference center, has no membership either and must not be dragged back.
INSERT IGNORE INTO cm_contact_groups (contact_id, group_id)
SELECT c.id, g.id
FROM cm_contacts c
JOIN cm_groups g ON g.is_default = 1
WHERE NOT EXISTS (SELECT 1 FROM cm_contact_groups);
