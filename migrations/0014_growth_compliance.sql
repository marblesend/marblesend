-- Migration 0014: Deliverability & Compliance.
-- New columns on cm_contacts/cm_smtp_profiles are added via the sibling
-- hook (0014_growth_compliance.php) for portability across MySQL 8.0+ /
-- MariaDB 10.6+ (see runMigrations() in migrate.php). This .sql file only
-- carries idempotent seed data:
--   - system template `confirm_subscription`, editable by the admin
--     like any other template — TemplateController guards it from deletion.
--   - `default_double_opt_in` in cm_settings, read by
--     SignupPageService/PublicSubscribeController/ContactController as the
--     fallback when a signup source doesn't specify its own opt-in toggle.
--
-- Numbering note: migrations 0011-0013 were already consumed (signup pages,
-- autoresponders, AI providers), so this lands as 0014. cm_signup_pages/cm_autoresponders
-- already exist from earlier ad-hoc work; cm_webhook_endpoints/deliveries
-- and cm_campaigns.parent_campaign_id/auto_resend (resend features) are
-- deliberately NOT created here — they have their own migration.

INSERT IGNORE INTO cm_email_templates (id, name, subject, html_body) VALUES (
    'confirm_subscription',
    'Confirm Subscription',
    'Please confirm your subscription',
    '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Please confirm your subscription</title>
</head>
<body style="margin:0;padding:0;background-color:#090d16;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;color:#f8fafc;">
  <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#090d16;padding:48px 16px;">
    <tr>
      <td align="center">
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#131b2e;border-radius:18px;border:1px solid #1e293b;overflow:hidden;box-shadow:0 20px 40px -15px rgba(0,0,0,0.5);">
          <tr>
            <td style="padding:28px 36px;background:linear-gradient(180deg, #182238 0%, #131b2e 100%);border-bottom:1px solid #1e293b;">
              <table width="100%" border="0" cellpadding="0" cellspacing="0">
                <tr>
                  <td style="vertical-align:middle;">
                    <table border="0" cellpadding="0" cellspacing="0">
                      <tr>
                        <td style="vertical-align:middle;padding-right:12px;">
                          <img src="https://marblesend.com/marblesend-icon.png" width="34" height="34" alt="MarbleSend" style="display:block;border:0;border-radius:8px;outline:none;" />
                        </td>
                        <td style="vertical-align:middle;">
                          <span style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;font-size:20px;font-weight:700;color:#ffffff;letter-spacing:-0.5px;">MarbleSend</span>
                        </td>
                      </tr>
                    </table>
                  </td>
                  <td align="right" style="vertical-align:middle;">
                    <span style="display:inline-block;padding:5px 12px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:#38bdf8;background-color:rgba(56,189,248,0.12);border:1px solid rgba(56,189,248,0.25);border-radius:20px;">Subscription Confirmation</span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="padding:36px 36px 28px 36px;">
              <h1 style="margin:0 0 16px 0;font-size:22px;font-weight:700;color:#ffffff;letter-spacing:-0.4px;line-height:1.3;">Confirm your subscription</h1>
              <p style="margin:0 0 16px 0;font-size:15px;line-height:1.6;color:#f8fafc;">
                Hi {{name}},
              </p>
              <p style="margin:0 0 28px 0;font-size:14px;line-height:1.6;color:#94a3b8;">
                Thank you for signing up! To ensure that you truly want to receive our emails and newsletters, please confirm your subscription by clicking the button below:
              </p>
              <table width="100%" border="0" cellpadding="0" cellspacing="0" style="margin:24px 0 32px 0;">
                <tr>
                  <td align="center">
                    <a href="{{confirm_link}}" style="display:inline-block;padding:14px 32px;background:linear-gradient(135deg, #005ac2 0%, #2563eb 100%);color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;border-radius:12px;box-shadow:0 10px 20px -5px rgba(0,90,194,0.4);letter-spacing:-0.2px;">Confirm Subscription</a>
                  </td>
                </tr>
              </table>
              <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#0b1120;border-radius:12px;border:1px solid #1e293b;padding:16px;margin-bottom:24px;">
                <tr>
                  <td style="font-size:12px;line-height:1.6;color:#64748b;">
                    If the button above does not work, copy and paste this link into your browser:<br>
                    <a href="{{confirm_link}}" style="color:#38bdf8;text-decoration:underline;word-break:break-all;font-size:11px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;">{{confirm_link}}</a>
                  </td>
                </tr>
              </table>
              <p style="margin:0;font-size:12px;line-height:1.5;color:#64748b;">
                If you did not request this, you can safely ignore this email. You will not be subscribed unless you click the confirmation link above.
              </p>
            </td>
          </tr>
          <tr>
            <td style="padding:22px 36px;background-color:#0b1120;border-top:1px solid #1e293b;text-align:center;">
              <p style="margin:0 0 6px 0;font-size:12px;color:#64748b;">
                Powered by <a href="https://marblesend.com" style="color:#38bdf8;text-decoration:none;font-weight:500;">MarbleSend</a>
              </p>
              <p style="margin:0;font-size:11px;color:#475569;">
                Permission-Based Email Marketing • RFC 8058 &amp; Double Opt-In Compliant
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>'
);

INSERT IGNORE INTO cm_settings (`key`, `value`) VALUES ('default_double_opt_in', 'true');
