-- cm_settings. Generic key/value store — `key` is a reserved
-- word in MySQL/MariaDB, must always be backticked. `value` is JSON, so
-- even scalars (true, 55, "en") must be json_encode()'d by callers (see
-- App\Lib\Json). No seed rows here — the installer writes admin_user,
-- admin_language, display_timezone, worker_deadline_sec, migrations_applied,
-- and install_completed at install time (migrate.php).
CREATE TABLE IF NOT EXISTS cm_settings (
    `key` VARCHAR(64) NOT NULL,
    `value` JSON NOT NULL,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
