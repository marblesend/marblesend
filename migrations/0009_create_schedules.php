<?php

declare(strict_types=1);

// Migration hook for 0009_create_schedules.
// Idempotently adds foreign keys if they don't already exist.

return static function (PDO $pdo): void {
    // Check FK on cm_schedule_occurrences -> cm_schedules(id)
    $fkOccExists = (int) $pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cm_schedule_occurrences' AND CONSTRAINT_NAME = 'fk_occ_schedule'",
    )->fetchColumn() > 0;

    if (!$fkOccExists) {
        try {
            $pdo->exec(
                'ALTER TABLE cm_schedule_occurrences
                 ADD CONSTRAINT fk_occ_schedule FOREIGN KEY (schedule_id) REFERENCES cm_schedules(id) ON DELETE CASCADE',
            );
        } catch (\Throwable) {
            // Ignore if constraint exists with different name or storage engine issue
        }
    }

    // Check FK on cm_campaigns.schedule_id -> cm_schedules(id)
    $fkCampExists = (int) $pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cm_campaigns' AND CONSTRAINT_NAME = 'fk_campaigns_schedule'",
    )->fetchColumn() > 0;

    if (!$fkCampExists) {
        try {
            $pdo->exec(
                'ALTER TABLE cm_campaigns
                 ADD CONSTRAINT fk_campaigns_schedule FOREIGN KEY (schedule_id) REFERENCES cm_schedules(id) ON DELETE SET NULL',
            );
        } catch (\Throwable) {
            // Ignore if constraint exists with different name or storage engine issue
        }
    }
};
