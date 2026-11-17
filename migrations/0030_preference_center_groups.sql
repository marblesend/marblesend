-- Migration 0030: Preference Center support for contact groups.
-- Columns is_public and description are added by the sibling hook .php
-- (portable across MySQL 8.0+ / MariaDB 10.6+):
--   cm_groups.is_public    TINYINT(1) NOT NULL DEFAULT 0
--   cm_groups.description  VARCHAR(255) NULL
DO 0;
