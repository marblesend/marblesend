<?php

declare(strict_types=1);

// Migration hook for 0032_lifecycle_automation: idempotently adds lifecycle & date trigger columns
// to cm_autoresponders and backfills single-step rules into cm_autoresponder_steps.

return static function (PDO $pdo): void {
    $columnExists = static function (PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
        );
        $stmt->execute(['table' => $table, 'column' => $column]);

        return ((int) $stmt->fetchColumn()) > 0;
    };

    if (!$columnExists($pdo, 'cm_autoresponders', 'name')) {
        $pdo->exec("ALTER TABLE cm_autoresponders ADD COLUMN name VARCHAR(150) NOT NULL DEFAULT '' AFTER id");
    }

    if (!$columnExists($pdo, 'cm_autoresponders', 'trigger_type')) {
        $pdo->exec("ALTER TABLE cm_autoresponders ADD COLUMN trigger_type ENUM('tag', 'group', 'date') NOT NULL DEFAULT 'tag' AFTER name");
    }

    if (!$columnExists($pdo, 'cm_autoresponders', 'trigger_date_field')) {
        $pdo->exec('ALTER TABLE cm_autoresponders ADD COLUMN trigger_date_field VARCHAR(64) NULL DEFAULT NULL AFTER trigger_group_id');
    }

    if (!$columnExists($pdo, 'cm_autoresponders', 'trigger_offset_days')) {
        $pdo->exec('ALTER TABLE cm_autoresponders ADD COLUMN trigger_offset_days INT NOT NULL DEFAULT 0 AFTER trigger_date_field');
    }

    if (!$columnExists($pdo, 'cm_autoresponders', 'trigger_send_time')) {
        $pdo->exec("ALTER TABLE cm_autoresponders ADD COLUMN trigger_send_time VARCHAR(5) NOT NULL DEFAULT '09:00' AFTER trigger_offset_days");
    }

    if (!$columnExists($pdo, 'cm_autoresponders', 'timezone')) {
        $pdo->exec("ALTER TABLE cm_autoresponders ADD COLUMN timezone VARCHAR(64) NOT NULL DEFAULT 'UTC' AFTER trigger_send_time");
    }

    if (!$columnExists($pdo, 'cm_autoresponders', 'annual_repeat')) {
        $pdo->exec('ALTER TABLE cm_autoresponders ADD COLUMN annual_repeat TINYINT(1) NOT NULL DEFAULT 1 AFTER timezone');
    }

    if (!$columnExists($pdo, 'cm_autoresponders', 'last_date_check_at')) {
        $pdo->exec('ALTER TABLE cm_autoresponders ADD COLUMN last_date_check_at DATE NULL DEFAULT NULL AFTER annual_repeat');
    }

    // Set trigger_type = 'group' for any existing group rules
    // updated_at has ON UPDATE CURRENT_TIMESTAMP: keep it as it was, a relabel is not an edit by the administrator.
    $pdo->exec("UPDATE cm_autoresponders SET trigger_type = 'group', updated_at = updated_at WHERE trigger_group_id IS NOT NULL AND trigger_type = 'tag'");

    // Backfill existing autoresponders into cm_autoresponder_steps as step 1
    $pdo->exec(
        "INSERT INTO cm_autoresponder_steps (autoresponder_id, step_order, template_id, delay_value, delay_unit, sent_count, created_at)
         SELECT r.id, 1, r.template_id, 0, 'minutes', r.sent_count, r.created_at
         FROM cm_autoresponders r
         WHERE NOT EXISTS (
             SELECT 1 FROM cm_autoresponder_steps s WHERE s.autoresponder_id = r.id AND s.step_order = 1
         )",
    );
};
