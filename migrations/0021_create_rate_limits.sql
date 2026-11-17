-- Migration 0021: dedicated rate-limit store (M4).
-- Replaces per-IP rows in cm_settings (login throttle + signup limiter) that
-- were never garbage-collected and were updated with a racy read-modify-write.
-- Rows carry their own expiry and are purged by the worker housekeeping.

CREATE TABLE IF NOT EXISTS cm_rate_limits (
    rl_key VARCHAR(80) NOT NULL,
    hits INT UNSIGNED NOT NULL DEFAULT 0,
    window_start INT UNSIGNED NOT NULL,
    state TEXT NULL,
    expires_at INT UNSIGNED NOT NULL,
    PRIMARY KEY (rl_key),
    KEY idx_rate_limits_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- re-run safe: these cm_settings keys are never written any more (the state lives in cm_rate_limits), so a repeat deletes nothing
DELETE FROM cm_settings WHERE `key` LIKE 'lt\_%' OR `key` LIKE 'signup\_rate\_%';
