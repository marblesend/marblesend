-- Migration 0024: contact groups as targets (signup pages + autoresponders).
-- Columns are added by the sibling hook .php (portable across MySQL 8.0+ / MariaDB 10.6+):
--   cm_signup_pages.group_ids         JSON NULL         groups a subscriber lands in (NULL/empty = General)
--   cm_autoresponders.trigger_group_id INT UNSIGNED NULL  group-triggered rule (trigger_tag = '' when set)
-- Schedules need no schema change: groups ride inside the existing segment_filter JSON (`groupIds`).
DO 0;
