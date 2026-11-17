-- Migration 0027: Pre-loaded curated email templates library.
-- Seeds high-converting, responsive email templates covering marketing,
-- transactional, system notifications, newsletters, podcasts, and automated RSS.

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
<body style="margin:0;padding:0;background-color:#090d16;font-family:-apple-system,BlinkMacSystemFont,''Segoe UI'',Roboto,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;color:#f8fafc;">
  <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#090d16;padding:48px 16px;">
    <tr>
      <td align="center">
        <!-- Main Card Container -->
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#131b2e;border-radius:18px;border:1px solid #1e293b;overflow:hidden;box-shadow:0 20px 40px -15px rgba(0,0,0,0.5);">
          <!-- Brand Header -->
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
                          <span style="font-family:-apple-system,BlinkMacSystemFont,''Segoe UI'',Roboto,Helvetica,Arial,sans-serif;font-size:20px;font-weight:700;color:#ffffff;letter-spacing:-0.5px;">MarbleSend</span>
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
          <!-- Body Content -->
          <tr>
            <td style="padding:36px 36px 28px 36px;">
              <h1 style="margin:0 0 16px 0;font-size:22px;font-weight:700;color:#ffffff;letter-spacing:-0.4px;line-height:1.3;">Confirm your subscription</h1>
              <p style="margin:0 0 16px 0;font-size:15px;line-height:1.6;color:#f8fafc;">
                Hi {{name}},
              </p>
              <p style="margin:0 0 28px 0;font-size:14px;line-height:1.6;color:#94a3b8;">
                Thank you for signing up! To ensure that you truly want to receive our emails and newsletters, please confirm your subscription by clicking the button below:
              </p>
              
              <!-- Call to Action Button -->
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
          <!-- Footer -->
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

INSERT IGNORE INTO cm_email_templates (id, name, subject, html_body) VALUES (
    'welcome_onboarding',
    'Welcome Onboarding',
    'Welcome to the community, {{name}}!',
    '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Welcome to MarbleSend</title>
</head>
<body style="margin:0;padding:0;background-color:#090d16;font-family:-apple-system,BlinkMacSystemFont,''Segoe UI'',Roboto,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;color:#f8fafc;">
  <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#090d16;padding:48px 16px;">
    <tr>
      <td align="center">
        <!-- Main Card Container -->
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="max-width:580px;background-color:#131b2e;border-radius:18px;border:1px solid #1e293b;overflow:hidden;box-shadow:0 20px 40px -15px rgba(0,0,0,0.5);">
          <!-- Brand Header -->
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
                          <span style="font-family:-apple-system,BlinkMacSystemFont,''Segoe UI'',Roboto,Helvetica,Arial,sans-serif;font-size:20px;font-weight:700;color:#ffffff;letter-spacing:-0.5px;">MarbleSend</span>
                        </td>
                      </tr>
                    </table>
                  </td>
                  <td align="right" style="vertical-align:middle;">
                    <span style="display:inline-block;padding:5px 12px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:#38bdf8;background-color:rgba(56,189,248,0.12);border:1px solid rgba(56,189,248,0.25);border-radius:20px;">Welcome Onboarding</span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <!-- Body Content -->
          <tr>
            <td style="padding:36px 36px 28px 36px;">
              <h1 style="margin:0 0 16px 0;font-size:22px;font-weight:700;color:#ffffff;letter-spacing:-0.4px;line-height:1.3;">Welcome aboard, {{name}}! 👋</h1>
              <p style="margin:0 0 16px 0;font-size:15px;line-height:1.6;color:#f8fafc;">
                Hi {{name}},
              </p>
              <p style="margin:0 0 24px 0;font-size:14px;line-height:1.6;color:#94a3b8;">
                We are thrilled to welcome you to our community! Whether you are here to grow your audience, automate your broadcasts, or master self-hosted delivery, we are committed to helping you succeed.
              </p>

              <!-- Step 1 -->
              <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#0b1120;border:1px solid #1e293b;border-radius:12px;padding:16px;margin-bottom:12px;">
                <tr>
                  <td width="36" style="vertical-align:top;padding-right:12px;">
                    <span style="display:inline-block;width:28px;height:28px;line-height:28px;text-align:center;background-color:rgba(56,189,248,0.15);color:#38bdf8;font-weight:700;border-radius:8px;font-size:13px;">1</span>
                  </td>
                  <td style="vertical-align:top;">
                    <strong style="color:#ffffff;font-size:14px;display:block;margin-bottom:4px;">Set Up Your Sender Profile</strong>
                    <span style="color:#94a3b8;font-size:13px;line-height:1.5;">Connect your Amazon SES or custom SMTP credentials and verify your sending domain for maximum inbox deliverability.</span>
                  </td>
                </tr>
              </table>

              <!-- Step 2 -->
              <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#0b1120;border:1px solid #1e293b;border-radius:12px;padding:16px;margin-bottom:12px;">
                <tr>
                  <td width="36" style="vertical-align:top;padding-right:12px;">
                    <span style="display:inline-block;width:28px;height:28px;line-height:28px;text-align:center;background-color:rgba(56,189,248,0.15);color:#38bdf8;font-weight:700;border-radius:8px;font-size:13px;">2</span>
                  </td>
                  <td style="vertical-align:top;">
                    <strong style="color:#ffffff;font-size:14px;display:block;margin-bottom:4px;">Import Your Subscribers</strong>
                    <span style="color:#94a3b8;font-size:13px;line-height:1.5;">Bring your contacts via CSV import, double opt-in sign-up forms, or our high-speed REST API.</span>
                  </td>
                </tr>
              </table>

              <!-- Step 3 -->
              <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#0b1120;border:1px solid #1e293b;border-radius:12px;padding:16px;margin-bottom:24px;">
                <tr>
                  <td width="36" style="vertical-align:top;padding-right:12px;">
                    <span style="display:inline-block;width:28px;height:28px;line-height:28px;text-align:center;background-color:rgba(56,189,248,0.15);color:#38bdf8;font-weight:700;border-radius:8px;font-size:13px;">3</span>
                  </td>
                  <td style="vertical-align:top;">
                    <strong style="color:#ffffff;font-size:14px;display:block;margin-bottom:4px;">Send Your First Campaign</strong>
                    <span style="color:#94a3b8;font-size:13px;line-height:1.5;">Choose a responsive template, test live rendering across desktop and mobile, and schedule your launch.</span>
                  </td>
                </tr>
              </table>

              <!-- Call to Action Button -->
              <table width="100%" border="0" cellpadding="0" cellspacing="0" style="margin:28px 0;">
                <tr>
                  <td align="center">
                    <a href="https://marblesend.com" style="display:inline-block;padding:14px 32px;background:linear-gradient(135deg, #005ac2 0%, #2563eb 100%);color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;border-radius:12px;box-shadow:0 10px 20px -5px rgba(0,90,194,0.4);letter-spacing:-0.2px;">Go to Your Dashboard</a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <!-- Footer -->
          <tr>
            <td style="padding:24px 36px;background-color:#0b1120;border-top:1px solid #1e293b;text-align:center;">
              <p style="margin:0 0 8px 0;font-size:12px;line-height:1.6;color:#64748b;">
                You are receiving this email as part of your account with <strong style="color:#94a3b8;">MarbleSend</strong>.
              </p>
              <p style="margin:0;font-size:11px;color:#475569;">
                <a href="{{unsubscribe_url}}" style="color:#38bdf8;text-decoration:underline;">Unsubscribe</a> • <a href="https://marblesend.com" style="color:#64748b;text-decoration:none;">Privacy Policy</a> • Double Opt-In &amp; RFC 8058 Compliant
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

INSERT IGNORE INTO cm_email_templates (id, name, subject, html_body) VALUES (
    'weekly_digest',
    'Weekly Curated Digest',
    'The Weekly Roundup: Top 3 insights for {{name}} 💡',
    '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Weekly Digest</title>
</head>
<body style="margin:0;padding:0;background-color:#090d16;font-family:-apple-system,BlinkMacSystemFont,''Segoe UI'',Roboto,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;color:#f8fafc;">
  <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#090d16;padding:48px 16px;">
    <tr>
      <td align="center">
        <!-- Main Card Container -->
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="max-width:580px;background-color:#131b2e;border-radius:18px;border:1px solid #1e293b;overflow:hidden;box-shadow:0 20px 40px -15px rgba(0,0,0,0.5);">
          <!-- Brand Header -->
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
                          <span style="font-family:-apple-system,BlinkMacSystemFont,''Segoe UI'',Roboto,Helvetica,Arial,sans-serif;font-size:20px;font-weight:700;color:#ffffff;letter-spacing:-0.5px;">MarbleSend</span>
                        </td>
                      </tr>
                    </table>
                  </td>
                  <td align="right" style="vertical-align:middle;">
                    <span style="display:inline-block;padding:5px 12px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:#38bdf8;background-color:rgba(56,189,248,0.12);border:1px solid rgba(56,189,248,0.25);border-radius:20px;">Weekly Roundup • Issue #48</span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <!-- Body Content -->
          <tr>
            <td style="padding:36px 36px 28px 36px;">
              <h1 style="margin:0 0 16px 0;font-size:22px;font-weight:700;color:#ffffff;letter-spacing:-0.4px;line-height:1.3;">Curated ideas &amp; strategies for this week 💡</h1>
              <p style="margin:0 0 16px 0;font-size:15px;line-height:1.6;color:#f8fafc;">
                Hi {{name}},
              </p>
              <p style="margin:0 0 24px 0;font-size:14px;line-height:1.6;color:#94a3b8;">
                Here are three handpicked stories, experiments, and high-impact frameworks to level up your email marketing strategy this week:
              </p>

              <!-- Story 1 -->
              <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#0b1120;border:1px solid #1e293b;border-radius:12px;padding:18px;margin-bottom:14px;">
                <tr>
                  <td>
                    <span style="font-size:11px;font-weight:700;color:#38bdf8;text-transform:uppercase;letter-spacing:0.5px;">Deliverability Insight</span>
                    <h3 style="margin:6px 0 6px 0;font-size:16px;color:#ffffff;font-weight:700;"><a href="https://marblesend.com" style="color:#ffffff;text-decoration:none;">Why One-Click Unsubscribe (RFC 8058) Protects Your Domain</a></h3>
                    <p style="margin:0;font-size:13px;line-height:1.5;color:#94a3b8;">Major mailbox providers now enforce RFC 8058. Discover how automated headers keep your messages landing squarely in the Primary Inbox.</p>
                  </td>
                </tr>
              </table>

              <!-- Story 2 -->
              <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#0b1120;border:1px solid #1e293b;border-radius:12px;padding:18px;margin-bottom:14px;">
                <tr>
                  <td>
                    <span style="font-size:11px;font-weight:700;color:#38bdf8;text-transform:uppercase;letter-spacing:0.5px;">Copywriting Framework</span>
                    <h3 style="margin:6px 0 6px 0;font-size:16px;color:#ffffff;font-weight:700;"><a href="https://marblesend.com" style="color:#ffffff;text-decoration:none;">The 3-Sentence Welcome Hook That Converts 40% Better</a></h3>
                    <p style="margin:0;font-size:13px;line-height:1.5;color:#94a3b8;">How to introduce yourself clearly, set expectations, and drive immediate reader engagement on day one.</p>
                  </td>
                </tr>
              </table>

              <!-- Story 3 -->
              <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#0b1120;border:1px solid #1e293b;border-radius:12px;padding:18px;margin-bottom:20px;">
                <tr>
                  <td>
                    <span style="font-size:11px;font-weight:700;color:#38bdf8;text-transform:uppercase;letter-spacing:0.5px;">Tool Spotlight</span>
                    <h3 style="margin:6px 0 6px 0;font-size:16px;color:#ffffff;font-weight:700;"><a href="https://marblesend.com" style="color:#ffffff;text-decoration:none;">Automated RSS-to-Email Schedulers Without Bloat</a></h3>
                    <p style="margin:0;font-size:13px;line-height:1.5;color:#94a3b8;">Syncing your blog feed directly into scheduled newsletters with zero manual copy-pasting.</p>
                  </td>
                </tr>
              </table>

              <!-- Call to Action Button -->
              <table width="100%" border="0" cellpadding="0" cellspacing="0" style="margin:28px 0;">
                <tr>
                  <td align="center">
                    <a href="https://marblesend.com" style="display:inline-block;padding:14px 32px;background:linear-gradient(135deg, #005ac2 0%, #2563eb 100%);color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;border-radius:12px;box-shadow:0 10px 20px -5px rgba(0,90,194,0.4);letter-spacing:-0.2px;">Read All Articles Online</a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <!-- Footer -->
          <tr>
            <td style="padding:24px 36px;background-color:#0b1120;border-top:1px solid #1e293b;text-align:center;">
              <p style="margin:0 0 8px 0;font-size:12px;line-height:1.6;color:#64748b;">
                You are receiving this email as part of your account with <strong style="color:#94a3b8;">MarbleSend</strong>.
              </p>
              <p style="margin:0;font-size:11px;color:#475569;">
                <a href="{{unsubscribe_url}}" style="color:#38bdf8;text-decoration:underline;">Unsubscribe</a> • <a href="https://marblesend.com" style="color:#64748b;text-decoration:none;">Privacy Policy</a> • Double Opt-In &amp; RFC 8058 Compliant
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

INSERT IGNORE INTO cm_email_templates (id, name, subject, html_body) VALUES (
    'broadcast_announcement',
    'Community Broadcast & Founder Update',
    'An important personal update for {{name}}',
    '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Founder Announcement</title>
</head>
<body style="margin:0;padding:0;background-color:#090d16;font-family:-apple-system,BlinkMacSystemFont,''Segoe UI'',Roboto,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;color:#f8fafc;">
  <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#090d16;padding:48px 16px;">
    <tr>
      <td align="center">
        <!-- Main Card Container -->
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="max-width:580px;background-color:#131b2e;border-radius:18px;border:1px solid #1e293b;overflow:hidden;box-shadow:0 20px 40px -15px rgba(0,0,0,0.5);">
          <!-- Brand Header -->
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
                          <span style="font-family:-apple-system,BlinkMacSystemFont,''Segoe UI'',Roboto,Helvetica,Arial,sans-serif;font-size:20px;font-weight:700;color:#ffffff;letter-spacing:-0.5px;">MarbleSend</span>
                        </td>
                      </tr>
                    </table>
                  </td>
                  <td align="right" style="vertical-align:middle;">
                    <span style="display:inline-block;padding:5px 12px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:#38bdf8;background-color:rgba(56,189,248,0.12);border:1px solid rgba(56,189,248,0.25);border-radius:20px;">Community Announcement</span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <!-- Body Content -->
          <tr>
            <td style="padding:36px 36px 28px 36px;">
              <h1 style="margin:0 0 16px 0;font-size:22px;font-weight:700;color:#ffffff;letter-spacing:-0.4px;line-height:1.3;">A Personal Note From Our Team</h1>
              <p style="margin:0 0 16px 0;font-size:15px;line-height:1.6;color:#f8fafc;">
                Hi {{name}},
              </p>
              <p style="margin:0 0 16px 0;font-size:15px;line-height:1.7;color:#f8fafc;">
                I wanted to take a brief moment today to share a personal update on our journey, where we are heading, and how our mission to provide true data sovereignty in email marketing is evolving.
              </p>
              <p style="margin:0 0 16px 0;font-size:14px;line-height:1.7;color:#94a3b8;">
                Over the past year, we have seen cloud SaaS providers continuously hike subscription prices while placing arbitrary caps on how many contacts you are allowed to own. We built MarbleSend on a very simple premise: <strong style="color:#ffffff;">you should own your audience, your database, and your infrastructure forever.</strong>
              </p>
              <p style="margin:0 0 20px 0;font-size:14px;line-height:1.7;color:#94a3b8;">
                If there is any feature, provider integration, or workflow you would love to see added next, please hit reply directly to this message. Every single note lands straight in my inbox.
              </p>
              <p style="margin:0;font-size:14px;line-height:1.6;color:#ffffff;font-weight:600;">
                Warm regards,<br>
                <span style="color:#38bdf8;">The MarbleSend Founders</span>
              </p>

              <!-- Call to Action Button -->
              <table width="100%" border="0" cellpadding="0" cellspacing="0" style="margin:28px 0;">
                <tr>
                  <td align="center">
                    <a href="https://marblesend.com" style="display:inline-block;padding:14px 32px;background:linear-gradient(135deg, #005ac2 0%, #2563eb 100%);color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;border-radius:12px;box-shadow:0 10px 20px -5px rgba(0,90,194,0.4);letter-spacing:-0.2px;">Join The Community Discussion</a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <!-- Footer -->
          <tr>
            <td style="padding:24px 36px;background-color:#0b1120;border-top:1px solid #1e293b;text-align:center;">
              <p style="margin:0 0 8px 0;font-size:12px;line-height:1.6;color:#64748b;">
                You are receiving this email as part of your account with <strong style="color:#94a3b8;">MarbleSend</strong>.
              </p>
              <p style="margin:0;font-size:11px;color:#475569;">
                <a href="{{unsubscribe_url}}" style="color:#38bdf8;text-decoration:underline;">Unsubscribe</a> • <a href="https://marblesend.com" style="color:#64748b;text-decoration:none;">Privacy Policy</a> • Double Opt-In &amp; RFC 8058 Compliant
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

