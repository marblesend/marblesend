-- Migration 0033: Native A/B Split Testing
-- Columns on cm_campaigns, cm_email_queue, cm_email_logs and index are added by sibling hook 0033_ab_split_testing.php
-- (portable across MySQL 8.0+ / MariaDB 10.6+):
--   cm_campaigns.ab_test LONGTEXT NULL
--   cm_email_queue.ab_variant VARCHAR(16) NULL
--   cm_email_logs.ab_variant VARCHAR(16) NULL
--   KEY idx_email_logs_campaign_variant (campaign_id, ab_variant)
DO 0;
