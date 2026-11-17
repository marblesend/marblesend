-- Migration 0036: composite index for the campaign report join.
-- The index is added by the sibling hook .php (portable across MySQL 8.0+ / MariaDB 10.6+, checked on its own so a
-- run cut short is finished by the next one):
--   cm_email_logs KEY idx_logs_campaign_contact (campaign_id, contact_id)
-- The report matches every queued recipient with its log row on (campaign_id, contact_id). With only single-column
-- indexes, a stale optimizer estimate makes each probe scan the whole campaign (200 recipients took 21 s on a
-- 200,000-row campaign); with this index the lookup is one row whatever the statistics say.
DO 0;
