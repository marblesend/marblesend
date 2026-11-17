-- Migration 0010: UTM Tracking.
-- Adds utm_params JSON column to cm_campaigns (handled via sibling hook .php
-- for portability across MySQL 8.0+ / MariaDB 10.6+) and seeds default_utm in cm_settings.

INSERT IGNORE INTO cm_settings (`key`, `value`)
VALUES ('default_utm', '{"enabled":true,"source":"newsletter","medium":"email"}');
