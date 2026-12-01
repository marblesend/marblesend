-- Migration 0037: Serve the logo of saved email templates from this installation.
-- Templates created by earlier versions point their logo at a file on marblesend.com, so every mail program that
-- opened such an email asked that site for the picture. The templates now carry the {{logo_url}} tag instead, which
-- is replaced with this installation's own address (APP_URL) when an email is rendered. The logo file itself is
-- public/marblesend-icon.png. Only that exact address is replaced; the rest of a template, including any edit made
-- in the app, is left as it is.
--
-- migrate.php, the installer and the in-app updater re-apply every file on every run. The seeding migrations (0014,
-- 0022, 0027) write the {{logo_url}} tag themselves, so a new installation never holds the old address and a repeated
-- run of 0022 writes the text a seeded row already holds; this file changes the rows that earlier versions stored. The
-- statement is safe to repeat: a row that no longer holds the old address does not match. It sets updated_at to its own
-- value because the column is stamped by every UPDATE (ON UPDATE CURRENT_TIMESTAMP): a seeded row must stay "never
-- updated" so migration 0022 keeps treating it as untouched.
--
-- Copies of an email that were already rendered and waiting in the send queue are not changed.

-- re-run safe: only a row that still holds the old address matches, so a second run finds nothing to change
UPDATE cm_email_templates
SET html_body = REPLACE(html_body, 'https://marblesend.com/marblesend-icon.png', '{{logo_url}}'),
    updated_at = updated_at
WHERE html_body LIKE '%https://marblesend.com/marblesend-icon.png%';
