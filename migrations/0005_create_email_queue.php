<?php

declare(strict_types=1);

// Migration hook (new convention — see runMigrations() in migrate.php): a
// migration file NNNN_name.sql may have a sibling NNNN_name.php that
// returns a callable(PDO): void, run immediately after the .sql file. This
// exists for changes that a plain `CREATE TABLE IF NOT EXISTS` can't
// express portably: adding a column/index to a table that may ALREADY
// exist without them (this project's stated floor is MySQL 8.0+/MariaDB
// 10.6+ — MariaDB supports `ADD COLUMN IF NOT EXISTS` natively since long
// before 10.6, but MySQL only added it in 8.0.29, so native conditional
// DDL isn't portable across the floor; and PDO::exec() with
// EMULATE_PREPARES=false has never been exercised with multi-statement
// SQL in this project, so embedding PREPARE/EXECUTE dynamic SQL in the
// .sql file itself was deliberately avoided in favor of plain PHP
// conditional logic here).
//
// This specific hook: cm_email_queue.priority + idx_queue_claim were added
// to migration 0005 itself (see that file's header comment) after 0005
// had first been written without it (`priority` was originally planned for
// migration 0012). Any DB migrated before this fix needs the column/index
// added after the fact; a fresh install's CREATE TABLE already has both,
// so this hook is a no-op there.

return static function (PDO $pdo): void {
    $columnExists = (int) $pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cm_email_queue' AND COLUMN_NAME = 'priority'",
    )->fetchColumn() > 0;

    if (!$columnExists) {
        $pdo->exec('ALTER TABLE cm_email_queue ADD COLUMN priority TINYINT NOT NULL DEFAULT 0 AFTER smtp_profile_id');
    }

    $indexHasPriority = (int) $pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cm_email_queue'
           AND INDEX_NAME = 'idx_queue_claim' AND COLUMN_NAME = 'priority'",
    )->fetchColumn() > 0;

    if (!$indexHasPriority) {
        $pdo->exec('ALTER TABLE cm_email_queue DROP INDEX idx_queue_claim, ADD INDEX idx_queue_claim (status, priority, created_at)');
    }
};
