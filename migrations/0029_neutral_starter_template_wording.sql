-- Migration 0029: Neutral wording in the starter email templates.
-- Templates seeded by migration 0027 (versions 1.4.1 to 1.4.3) carried sample text that is wrong once a buyer sends it to
-- their own subscribers: the order receipt named a payment provider and a MarbleSend price, the feedback survey and the
-- password reset linked to pages on marblesend.com that do not exist, and the promotion called the product a lifetime
-- licence. 0027 now seeds neutral text for new installs; this file rewrites the same fragments in rows that already hold
-- the old text.
--
-- Only an exact old fragment is replaced, so everything else in a template, including any edit made in the app, is kept.
-- migrate.php, the installer and the in-app updater re-apply every file on every run; each statement is a no-op once the
-- old fragment is gone. updated_at is set to its own value because the column is stamped by every UPDATE
-- (ON UPDATE CURRENT_TIMESTAMP): a seeded row must stay "never updated" so migration 0022 keeps treating it as untouched.

-- re-run safe: a row that no longer holds the old receipt wording is not matched, so a second run finds nothing to change
UPDATE cm_email_templates
SET html_body = REPLACE(REPLACE(REPLACE(REPLACE(html_body,
        'Payment processed securely by Paddle.com. You can download an official tax invoice PDF at any time.',
        'Thank you for your purchase. Please keep this receipt for your records.'),
        'MarbleSend Email — Lifetime License', 'Example Product — Standard License'),
        '$59.00', '$49.00'),
        'Your lifetime license has been activated and your receipt details', 'Your license has been activated and your receipt details'),
    updated_at = updated_at
WHERE id = 'order_receipt'
  AND (html_body LIKE '%Paddle.com%' OR html_body LIKE '%Lifetime License%' OR html_body LIKE '%lifetime license%');

-- re-run safe: a row whose survey links no longer point at marblesend.com is not matched, so a second run finds nothing to change
UPDATE cm_email_templates
SET html_body = REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(html_body,
        'https://marblesend.com/feedback?score=1', 'https://example.com/feedback?score=1'),
        'https://marblesend.com/feedback?score=2', 'https://example.com/feedback?score=2'),
        'https://marblesend.com/feedback?score=3', 'https://example.com/feedback?score=3'),
        'https://marblesend.com/feedback?score=4', 'https://example.com/feedback?score=4'),
        'https://marblesend.com/feedback?score=5', 'https://example.com/feedback?score=5'),
    updated_at = updated_at
WHERE id = 'customer_feedback_survey'
  AND html_body LIKE '%https://marblesend.com/feedback?score=%';

-- re-run safe: a row whose reset link no longer points at marblesend.com is not matched, so a second run finds nothing to change
UPDATE cm_email_templates
SET html_body = REPLACE(html_body, 'href="https://marblesend.com/login"', 'href="https://example.com/login"'),
    updated_at = updated_at
WHERE id = 'password_reset'
  AND html_body LIKE '%href="https://marblesend.com/login"%';

-- re-run safe: a row that no longer holds the old promotion wording is not matched, so a second run finds nothing to change
UPDATE cm_email_templates
SET html_body = REPLACE(REPLACE(html_body,
        'Valid on all one-time lifetime licenses and add-on packs.', 'Valid on all one-time licenses and add-on packs.'),
        '• Lifetime access with zero recurring monthly subscription fees', '• One-time payment with zero recurring monthly subscription fees'),
    updated_at = updated_at
WHERE id = 'promotional_sale'
  AND (html_body LIKE '%one-time lifetime licenses%' OR html_body LIKE '%Lifetime access with zero%');
