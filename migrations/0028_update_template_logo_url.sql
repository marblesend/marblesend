-- Migration 0028: Point the logo in saved email templates to marblesend-icon.png.
-- Templates seeded by earlier versions (the confirmation email and the starter library) load their logo from
-- https://marblesend.com/apple-touch-icon.png, a file name that is no longer served. Only that exact address is
-- replaced; the rest of a template, including any edit made in the app, is left as it is.
--
-- migrate.php, the installer and the in-app updater re-apply every file on every run. The statement below is safe to
-- repeat, and it sets updated_at to its own value because the column is stamped by every UPDATE
-- (ON UPDATE CURRENT_TIMESTAMP): a seeded row must stay "never updated" so migration 0022 keeps treating it as untouched.

-- re-run safe: only a row that still holds the old logo address matches, so a second run finds nothing to change
UPDATE cm_email_templates
SET html_body = REPLACE(html_body, 'https://marblesend.com/apple-touch-icon.png', 'https://marblesend.com/marblesend-icon.png'),
    updated_at = updated_at
WHERE html_body LIKE '%https://marblesend.com/apple-touch-icon.png%';
