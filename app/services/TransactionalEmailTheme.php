<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Db;
use App\Lib\Edition;

/**
 * Unified, aesthetic transactional email design system for MarbleSend.
 * Ensures consistent high-end styling, responsive email client compatibility
 * (Gmail, Apple Mail, Outlook, Yahoo), professional copywriting, and official branding.
 */
final class TransactionalEmailTheme
{
    /**
     * Whether the "Powered by MarbleSend" attribution is shown (on the public sign-up pages and in the emails built here).
     * It always is on an edition without `remove_branding`, whatever is stored; with it, the stored choice
     * (`cm_settings['hide_public_branding']`, 'true' or 'false', absent = false) decides. A stored 'true' therefore never
     * hides anything by itself, and it takes effect again if the edition comes back.
     */
    public static function showAttribution(): bool
    {
        if (!Edition::can('remove_branding')) {
            return true;
        }

        try {
            $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'hide_public_branding'");
            $stmt->execute();
            $stored = $stmt->fetchColumn();
        } catch (\Throwable) {
            return true; // when the choice cannot be read, the attribution stays
        }

        return !(is_string($stored) && trim($stored, "\" ") === 'true');
    }

    /**
     * Renders a complete HTML email document with the MarbleSend header, logo, content card, and footer.
     *
     * @param array{
     *   title: string,
     *   preheader?: string,
     *   badge?: array{text: string, color: string, bg: string, border: string},
     *   heading: string,
     *   intro?: string,
     *   contentHtml: string,
     *   footerHtml?: string,
     * } $params
     */
    public static function renderShell(array $params): string
    {
        $title = htmlspecialchars($params['title'], ENT_QUOTES, 'UTF-8');
        $preheader = isset($params['preheader']) && $params['preheader'] !== ''
            ? '<div style="display:none;font-size:1px;color:#090d16;line-height:1px;max-height:0px;max-width:0px;opacity:0;overflow:hidden;">'
                . htmlspecialchars($params['preheader'], ENT_QUOTES, 'UTF-8')
                . '</div>'
            : '';

        $badgeHtml = '';
        if (isset($params['badge'])) {
            $b = $params['badge'];
            $badgeHtml = '<span style="display:inline-block;padding:5px 12px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:'
                . htmlspecialchars($b['color'], ENT_QUOTES, 'UTF-8')
                . ';background-color:'
                . htmlspecialchars($b['bg'], ENT_QUOTES, 'UTF-8')
                . ';border:1px solid '
                . htmlspecialchars($b['border'], ENT_QUOTES, 'UTF-8')
                . ';border-radius:20px;">'
                . htmlspecialchars($b['text'], ENT_QUOTES, 'UTF-8')
                . '</span>';
        }

        $heading = htmlspecialchars($params['heading'], ENT_QUOTES, 'UTF-8');
        $introHtml = isset($params['intro']) && $params['intro'] !== ''
            ? '<p style="margin:0 0 28px 0;font-size:14px;line-height:1.6;color:#94a3b8;">'
                . nl2br(htmlspecialchars($params['intro'], ENT_QUOTES, 'UTF-8'))
                . '</p>'
            : '';

        // The default footer is the attribution; a footer passed in by the caller is its own and is left alone.
        $footerHtml = $params['footerHtml'] ?? (self::showAttribution()
            ? (
                '<p style="margin:0 0 6px 0;font-size:12px;color:#64748b;">'
                . 'Sent from your <a href="' . Edition::ATTRIBUTION_URL . '" style="color:#38bdf8;text-decoration:none;font-weight:500;">MarbleSend</a> instance'
                . '</p>'
                . '<p style="margin:0;font-size:11px;color:#475569;">'
                . 'Self-Hosted Email Marketing Platform • High-Deliverability Architecture'
                . '</p>'
            )
            : '');

        $contentHtml = $params['contentHtml'];
        // The logo is served by this installation: a recipient's mail program asks this site for it, not marblesend.com.
        // Without an absolute APP_URL there is no address a mail program could load, so the header shows the name only.
        $logoUrl = htmlspecialchars(TemplateEngine::logoUrl(), ENT_QUOTES, 'UTF-8');
        $logoImg = $logoUrl === ''
            ? ''
            : '<img src="' . $logoUrl . '" width="34" height="34" alt="MarbleSend" style="display:block;border:0;border-radius:8px;outline:none;" />';

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{$title}</title>
</head>
<body style="margin:0;padding:0;background-color:#090d16;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;color:#f8fafc;">
  {$preheader}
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
                          {$logoImg}
                        </td>
                        <td style="vertical-align:middle;">
                          <span style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:20px;font-weight:700;color:#ffffff;letter-spacing:-0.5px;">MarbleSend</span>
                        </td>
                      </tr>
                    </table>
                  </td>
                  <td align="right" style="vertical-align:middle;">
                    {$badgeHtml}
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <!-- Body Content -->
          <tr>
            <td style="padding:36px 36px 28px 36px;">
              <h1 style="margin:0 0 12px 0;font-size:22px;font-weight:700;color:#ffffff;letter-spacing:-0.4px;line-height:1.3;">{$heading}</h1>
              {$introHtml}
              {$contentHtml}
            </td>
          </tr>
          <!-- Footer -->
          <tr>
            <td style="padding:22px 36px;background-color:#0b1120;border-top:1px solid #1e293b;text-align:center;">
              {$footerHtml}
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }

    /**
     * Renders the test email sent when testing an SMTP profile in Settings -> SMTP Profiles.
     *
     * @param array<string,mixed> $profile
     * @return array{subject: string, html: string, text: string}
     */
    public static function renderSmtpTest(array $profile, string $toEmail): array
    {
        $subject = 'MarbleSend: Outbound Mail Delivery Test';
        $profileName = (string) ($profile['name'] ?? 'Default Profile');
        $fromName = (string) ($profile['from_name'] ?? 'MarbleSend');
        $fromEmail = (string) ($profile['from_email'] ?? $toEmail);
        $providerType = (string) ($profile['provider_type'] ?? 'custom');
        $isSes = $providerType === 'marblesend_ses';

        $protocol = $isSes
            ? 'MarbleSend SES Relay API'
            : 'SMTP (' . strtoupper((string) ($profile['encryption'] ?? 'TLS')) . ')';

        $hostPort = $isSes
            ? 'api.marblesend.com (AWS SES Relay)'
            : htmlspecialchars((string) ($profile['host'] ?? 'localhost') . ':' . (string) ($profile['port'] ?? '587'), ENT_QUOTES, 'UTF-8');

        $dateStr = gmdate('D, d M Y H:i:s') . ' UTC';

        $cardHtml = '
          <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#0b1120;border-radius:14px;border:1px solid #1e293b;padding:6px 0;margin-bottom:28px;">
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;">Profile Name</td>
              <td align="right" style="padding:12px 18px;font-size:13px;font-weight:600;color:#f8fafc;">' . htmlspecialchars($profileName, ENT_QUOTES, 'UTF-8') . '</td>
            </tr>
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;border-top:1px solid #141f36;">Sender Identity</td>
              <td align="right" style="padding:12px 18px;font-size:13px;font-weight:600;color:#38bdf8;border-top:1px solid #141f36;">' . htmlspecialchars("{$fromName} <{$fromEmail}>", ENT_QUOTES, 'UTF-8') . '</td>
            </tr>
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;border-top:1px solid #141f36;">Outbound Protocol</td>
              <td align="right" style="padding:12px 18px;font-size:13px;font-weight:600;color:#f8fafc;border-top:1px solid #141f36;">' . htmlspecialchars($protocol, ENT_QUOTES, 'UTF-8') . '</td>
            </tr>
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;border-top:1px solid #141f36;">Mail Server Host</td>
              <td align="right" style="padding:12px 18px;font-size:12px;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;color:#94a3b8;border-top:1px solid #141f36;">' . $hostPort . '</td>
            </tr>
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;border-top:1px solid #141f36;">Handshake Status</td>
              <td align="right" style="padding:12px 18px;font-size:13px;font-weight:700;color:#10b981;border-top:1px solid #141f36;">✓ 250 OK / Authenticated</td>
            </tr>
            <tr>
              <td style="padding:12px 18px;font-size:12px;color:#64748b;border-top:1px solid #141f36;">Verified Timestamp</td>
              <td align="right" style="padding:12px 18px;font-size:12px;color:#94a3b8;border-top:1px solid #141f36;">' . $dateStr . '</td>
            </tr>
          </table>

          <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:rgba(16,185,129,0.06);border-radius:10px;border-left:3px solid #10b981;padding:12px 16px;margin-bottom:8px;">
            <tr>
              <td style="font-size:12px;line-height:1.6;color:#94a3b8;">
                <strong style="color:#f8fafc;">Deliverability Tip:</strong> Check your inbox authentication headers (SPF, DKIM, DMARC) for this test email to ensure full domain alignment before broadcasting to contacts.
              </td>
            </tr>
          </table>';

        $html = self::renderShell([
            'title' => $subject,
            'preheader' => 'Your MarbleSend SMTP configuration has been verified successfully.',
            'badge' => [
                'text' => '✓ SMTP Verified',
                'color' => '#10b981',
                'bg' => 'rgba(16,185,129,0.12)',
                'border' => 'rgba(16,185,129,0.25)',
            ],
            'heading' => 'SMTP Configuration Verified',
            'intro' => 'This automated test email confirms that your MarbleSend instance successfully connected to your mail server, authenticated your credentials, and delivered this message. Your sending pipeline is ready for live campaigns.',
            'contentHtml' => $cardHtml,
        ]);

        $text = "MarbleSend: Outbound Mail Delivery Test\n\n"
            . "SMTP configuration verified successfully.\n\n"
            . "Profile: {$profileName}\n"
            . "Sender: {$fromName} <{$fromEmail}>\n"
            . "Protocol: {$protocol}\n"
            . "Host: {$hostPort}\n"
            . "Status: 250 OK / Authenticated\n"
            . "Timestamp: {$dateStr}\n\n"
            . "Sent from your MarbleSend instance • Self-Hosted Email Marketing Platform";

        return ['subject' => $subject, 'html' => $html, 'text' => $text];
    }

    /**
     * Renders the security alert email when an admin account or IP is locked out.
     *
     * @param array<string,mixed> $pending
     * @return array{subject: string, html: string, text: string}
     */
    public static function renderLockoutAlert(array $pending): array
    {
        $subject = '[Security Alert] MarbleSend: Admin Login Lockout Triggered';
        $ip = (string) ($pending['ip'] ?? 'unknown');
        $scope = (string) ($pending['scope'] ?? 'ip');
        $minutes = (string) ($pending['minutes'] ?? '15');
        $at = (string) ($pending['at'] ?? gmdate('Y-m-d H:i:s'));

        $cardHtml = '
          <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#0b1120;border-radius:14px;border:1px solid #1e293b;padding:6px 0;margin-bottom:28px;">
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;">Incident Type</td>
              <td align="right" style="padding:12px 18px;font-size:13px;font-weight:700;color:#f43f5e;">Login Rate Limit Lockout</td>
            </tr>
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;border-top:1px solid #141f36;">Protected Scope</td>
              <td align="right" style="padding:12px 18px;font-size:13px;font-weight:600;color:#f8fafc;border-top:1px solid #141f36;">' . htmlspecialchars($scope, ENT_QUOTES, 'UTF-8') . ' threshold</td>
            </tr>
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;border-top:1px solid #141f36;">Source Address</td>
              <td align="right" style="padding:12px 18px;font-size:12px;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;color:#38bdf8;border-top:1px solid #141f36;">' . htmlspecialchars($ip, ENT_QUOTES, 'UTF-8') . '</td>
            </tr>
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;border-top:1px solid #141f36;">Lockout Duration</td>
              <td align="right" style="padding:12px 18px;font-size:13px;font-weight:600;color:#f59e0b;border-top:1px solid #141f36;">' . htmlspecialchars($minutes, ENT_QUOTES, 'UTF-8') . ' minutes</td>
            </tr>
            <tr>
              <td style="padding:12px 18px;font-size:12px;color:#64748b;border-top:1px solid #141f36;">Timestamp (UTC)</td>
              <td align="right" style="padding:12px 18px;font-size:12px;color:#94a3b8;border-top:1px solid #141f36;">' . htmlspecialchars($at, ENT_QUOTES, 'UTF-8') . '</td>
            </tr>
          </table>

          <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:rgba(244,63,94,0.08);border-radius:10px;border-left:3px solid #f43f5e;padding:14px 16px;margin-bottom:8px;">
            <tr>
              <td style="font-size:12px;line-height:1.6;color:#cbd5e1;">
                <strong style="color:#ffffff;">What to do next:</strong><br>
                • <strong>If this was you:</strong> Wait for the ' . htmlspecialchars($minutes, ENT_QUOTES, 'UTF-8') . '-minute lockout timer to expire, or SSH into your server and run <code style="background:#1e293b;padding:2px 6px;border-radius:4px;color:#38bdf8;">php tools/reset-admin.php</code>.<br>
                • <strong>If this was not you:</strong> Your instance successfully repelled the brute-force attempt. Ensure your admin password is strong and Two-Factor Authentication (2FA) is enabled.
              </td>
            </tr>
          </table>';

        $html = self::renderShell([
            'title' => $subject,
            'preheader' => 'Security alert: MarbleSend admin login lockout was triggered.',
            'badge' => [
                'text' => '⚠️ Security Alert',
                'color' => '#f43f5e',
                'bg' => 'rgba(244,63,94,0.12)',
                'border' => 'rgba(244,63,94,0.25)',
            ],
            'heading' => 'Unusual Sign-In Activity Detected',
            'intro' => 'MarbleSend has temporarily locked login attempts from an untrusted source after repeated failed authentication attempts exceeded the safety rate limit threshold.',
            'contentHtml' => $cardHtml,
            'footerHtml' => '<p style="margin:0;font-size:11px;color:#64748b;">Automated Security Dispatch • MarbleSend Instance Sentinel</p>',
        ]);

        $text = "MarbleSend Security Alert: Admin Login Lockout\n\n"
            . "Unusual sign-in activity detected.\n\n"
            . "Source IP: {$ip}\n"
            . "Scope: {$scope}\n"
            . "Duration: {$minutes} minutes\n"
            . "Timestamp: {$at}\n\n"
            . "If this was you, wait for the lockout to expire or run 'php tools/reset-admin.php' via SSH.\n"
            . "If this was not you, no action is needed — your instance blocked the attempt.\n\n"
            . "Automated Security Dispatch • MarbleSend Instance Sentinel";

        return ['subject' => $subject, 'html' => $html, 'text' => $text];
    }

    /**
     * "A new MarbleSend version is available" notice for the install's admin (UpdateNotifier).
     * Everything dynamic is validated upstream (SemVer, ISO date) and still escaped here.
     *
     * @param array{version: string, current: string, security: bool, released: ?string, highlights_html: string, url: string} $p
     * @return array{subject: string, html: string, text: string}
     */
    public static function renderUpdateAvailable(array $p): array
    {
        $esc = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
        $version = $p['version'];
        $security = $p['security'];

        $subject = $security
            ? "[Security] MarbleSend v{$version} security update is available"
            : "MarbleSend v{$version} is available";

        $accent = $security ? '#f43f5e' : '#38bdf8';
        $rows = '
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;">New version</td>
              <td align="right" style="padding:12px 18px;font-size:13px;font-weight:700;color:' . $accent . ';">v' . $esc($version) . '</td>
            </tr>
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;border-top:1px solid #141f36;">Installed</td>
              <td align="right" style="padding:12px 18px;font-size:13px;font-weight:600;color:#f8fafc;border-top:1px solid #141f36;">v' . $esc($p['current']) . '</td>
            </tr>';
        if ($p['released'] !== null && $p['released'] !== '') {
            $rows .= '
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;border-top:1px solid #141f36;">Released</td>
              <td align="right" style="padding:12px 18px;font-size:13px;font-weight:600;color:#f8fafc;border-top:1px solid #141f36;">' . $esc($p['released']) . '</td>
            </tr>';
        }

        $highlights = $p['highlights_html'] !== ''
            ? '<div style="margin:0 0 24px 0;font-size:14px;line-height:1.65;color:#cbd5e1;">'
                . '<p style="margin:0 0 8px 0;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:#94a3b8;">What\'s new</p>'
                . $p['highlights_html'] . '</div>'
            : '';

        $securityNote = $security
            ? '<table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:rgba(244,63,94,0.08);border-radius:10px;border-left:3px solid #f43f5e;margin-bottom:24px;">
                 <tr><td style="padding:14px 16px;font-size:13px;line-height:1.6;color:#cbd5e1;"><strong style="color:#ffffff;">This release includes a security fix.</strong> Update as soon as you can. The release notes explain what changed and how to upgrade.</td></tr>
               </table>'
            : '';

        $button = '<table border="0" cellpadding="0" cellspacing="0" style="margin:0 0 24px 0;"><tr><td>'
            . '<a href="' . $esc($p['url']) . '" style="display:inline-block;padding:14px 32px;background:linear-gradient(135deg, #005ac2 0%, #2563eb 100%);color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;border-radius:12px;">Read the release notes</a>'
            . '</td></tr></table>';

        $card = '<table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#0b1120;border-radius:14px;border:1px solid #1e293b;padding:6px 0;margin-bottom:24px;">' . $rows . '</table>';

        $html = self::renderShell([
            'title' => $subject,
            'preheader' => $security ? "Security update v{$version} is available for your MarbleSend." : "v{$version} is available for your MarbleSend.",
            'badge' => $security
                ? ['text' => 'Security update', 'color' => '#f43f5e', 'bg' => 'rgba(244,63,94,0.12)', 'border' => 'rgba(244,63,94,0.25)']
                : ['text' => 'Update available', 'color' => '#38bdf8', 'bg' => 'rgba(56,189,248,0.12)', 'border' => 'rgba(56,189,248,0.25)'],
            'heading' => "MarbleSend v{$version} is available",
            'intro' => 'A newer version of MarbleSend is available for your installation. Your data and settings are not touched until you choose to update.',
            'contentHtml' => $card . $securityNote . $highlights . $button,
            'footerHtml' => '<p style="margin:0 0 6px 0;font-size:11px;color:#64748b;">You receive this because "Email me about new versions" is on in Settings → License. You can switch it off there at any time.</p>'
                . '<p style="margin:0;font-size:11px;color:#475569;">Automated notice • MarbleSend</p>',
        ]);

        $text = "MarbleSend v{$version} is available" . ($security ? ' (security update)' : '') . "\n\n"
            . "Installed: v{$p['current']}\n"
            . "Release notes: {$p['url']}\n\n"
            . "You receive this because \"Email me about new versions\" is on in Settings > License.\n";

        return ['subject' => $subject, 'html' => $html, 'text' => $text];
    }

    /**
     * The "choose a new password" mail (PasswordResetService). The link is also printed as plain text: the plain-text
     * part of the message is made by stripping tags, which would otherwise drop the address.
     *
     * @param array{url: string, minutes: string} $p
     * @return array{subject: string, html: string, text: string}
     */
    public static function renderPasswordReset(array $p): array
    {
        $esc = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
        $subject = 'MarbleSend: reset your admin password';

        $button = '<table border="0" cellpadding="0" cellspacing="0" style="margin:0 0 20px 0;"><tr><td>'
            . '<a href="' . $esc($p['url']) . '" style="display:inline-block;padding:14px 32px;background:linear-gradient(135deg, #005ac2 0%, #2563eb 100%);color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;border-radius:12px;">Choose a new password</a>'
            . '</td></tr></table>'
            . '<p style="margin:0 0 6px 0;font-size:12px;color:#94a3b8;">If the button does not work, copy this address into your browser:</p>'
            . '<p style="margin:0 0 24px 0;font-size:12px;line-height:1.5;color:#38bdf8;word-break:break-all;">' . $esc($p['url']) . '</p>'
            . '<table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:rgba(245,158,11,0.08);border-radius:10px;border-left:3px solid #f59e0b;"><tr>'
            . '<td style="padding:14px 16px;font-size:12px;line-height:1.6;color:#cbd5e1;">'
            . 'The link works once and expires in ' . $esc($p['minutes']) . ' minutes. If you did not ask for it, ignore this message: your password stays as it is. Two-factor authentication, if you use it, is still asked at sign-in.'
            . '</td></tr></table>';

        $html = self::renderShell([
            'title' => $subject,
            'preheader' => 'A link to choose a new MarbleSend admin password.',
            'badge' => ['text' => 'Password reset', 'color' => '#38bdf8', 'bg' => 'rgba(56,189,248,0.12)', 'border' => 'rgba(56,189,248,0.25)'],
            'heading' => 'Reset your admin password',
            'intro' => 'Someone asked to reset the admin password of this MarbleSend installation. Use the button below to choose a new one.',
            'contentHtml' => $button,
            'footerHtml' => '<p style="margin:0;font-size:11px;color:#64748b;">Automated security message • MarbleSend</p>',
        ]);

        $text = "Reset your MarbleSend admin password\n\n"
            . "Someone asked to reset the admin password of this installation. Open this address to choose a new one:\n\n"
            . $p['url'] . "\n\n"
            . 'The link works once and expires in ' . $p['minutes'] . " minutes. If you did not ask for it, ignore this message: your password stays as it is.\n"
            . "Two-factor authentication, if you use it, is still asked at sign-in.\n";

        return ['subject' => $subject, 'html' => $html, 'text' => $text];
    }

    /**
     * Sent after the admin password was changed through the reset link, to the same address.
     *
     * @param array{at: string} $p
     * @return array{subject: string, html: string, text: string}
     */
    public static function renderPasswordChanged(array $p): array
    {
        $esc = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
        $subject = 'MarbleSend: your admin password was changed';

        $content = '<table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:rgba(244,63,94,0.08);border-radius:10px;border-left:3px solid #f43f5e;"><tr>'
            . '<td style="padding:14px 16px;font-size:13px;line-height:1.6;color:#cbd5e1;">'
            . '<strong style="color:#ffffff;">If this was not you</strong>, someone with access to this mailbox changed the password. Sign in and review your Settings, turn on two-factor authentication, or run <code style="background:#1e293b;padding:2px 6px;border-radius:4px;color:#38bdf8;">php tools/reset-admin.php</code> on the server.'
            . '</td></tr></table>';

        $html = self::renderShell([
            'title' => $subject,
            'preheader' => 'The MarbleSend admin password was changed.',
            'badge' => ['text' => 'Security notice', 'color' => '#f59e0b', 'bg' => 'rgba(245,158,11,0.12)', 'border' => 'rgba(245,158,11,0.25)'],
            'heading' => 'Your admin password was changed',
            'intro' => 'The admin password of this MarbleSend installation was changed at ' . $esc($p['at']) . ' (UTC) through the "Forgot password" link. Every open session was signed out.',
            'contentHtml' => $content,
            'footerHtml' => '<p style="margin:0;font-size:11px;color:#64748b;">Automated security message • MarbleSend</p>',
        ]);

        $text = "Your MarbleSend admin password was changed\n\n"
            . 'The admin password was changed at ' . $p['at'] . " (UTC) through the \"Forgot password\" link. Every open session was signed out.\n\n"
            . "If this was not you, someone with access to this mailbox changed it. Sign in and review your Settings, turn on two-factor authentication, or run 'php tools/reset-admin.php' on the server.\n";

        return ['subject' => $subject, 'html' => $html, 'text' => $text];
    }

    /**
     * Renders the add-on purchase receipt email in MarbleSend client fallback.
     *
     * @param array<string,mixed> $s
     */
    public static function renderAddonReceipt(array $s): string
    {
        $added = number_format((int) ($s['added'] ?? 0));
        $kind = (string) ($s['kind'] ?? 'credits');
        $isSlots = $kind === 'domain_slots';
        $packName = (string) ($s['pack_name'] ?? '');
        $addonType = (string) ($s['type'] ?? 'smtp');
        $addonLabel = $addonType === 'ai' ? 'AI' : 'email';
        $balance = isset($s['balance']) ? number_format((int) $s['balance']) : null;
        $ref = (string) ($s['ref'] ?? '');
        $at = (string) ($s['at'] ?? gmdate('Y-m-d H:i:s'));

        $cardHtml = '
          <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#0b1120;border-radius:14px;border:1px solid #1e293b;padding:6px 0;margin-bottom:28px;">
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;">Package</td>
              <td align="right" style="padding:12px 18px;font-size:13px;font-weight:600;color:#f8fafc;">' . htmlspecialchars($packName, ENT_QUOTES, 'UTF-8') . '</td>
            </tr>
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;border-top:1px solid #141f36;">Credited</td>
              <td align="right" style="padding:12px 18px;font-size:14px;font-weight:700;color:#10b981;border-top:1px solid #141f36;">'
                . ($isSlots ? "+{$added} Domain Slot" : "+{$added} {$addonLabel} Credits") . '
              </td>
            </tr>'
            . ($balance !== null ? '
            <tr>
              <td style="padding:12px 18px;font-size:13px;color:#94a3b8;border-top:1px solid #141f36;">' . ($isSlots ? 'Available Slots' : 'New Balance') . '</td>
              <td align="right" style="padding:12px 18px;font-size:13px;font-weight:600;color:#38bdf8;border-top:1px solid #141f36;">'
                . ($isSlots ? $balance : "{$balance} credits") . '
              </td>
            </tr>' : '') . '
            <tr>
              <td style="padding:12px 18px;font-size:12px;color:#64748b;border-top:1px solid #141f36;">Reference ID</td>
              <td align="right" style="padding:12px 18px;font-size:11px;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;color:#94a3b8;border-top:1px solid #141f36;">' . htmlspecialchars($ref, ENT_QUOTES, 'UTF-8') . '</td>
            </tr>
            <tr>
              <td style="padding:12px 18px;font-size:12px;color:#64748b;border-top:1px solid #141f36;">Credited At</td>
              <td align="right" style="padding:12px 18px;font-size:12px;color:#94a3b8;border-top:1px solid #141f36;">' . htmlspecialchars($at, ENT_QUOTES, 'UTF-8') . '</td>
            </tr>
          </table>

          <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:rgba(30,41,59,0.5);border-radius:10px;border-left:3px solid #38bdf8;padding:12px 16px;margin-bottom:8px;">
            <tr>
              <td style="font-size:12px;line-height:1.6;color:#94a3b8;">
                This message confirms what was added to your account. Your payment provider sends the official receipt with the tax and payment breakdown.
              </td>
            </tr>
          </table>';

        return self::renderShell([
            'title' => 'MarbleSend: your purchase was credited',
            'preheader' => 'Your payment was received and your MarbleSend balance has been credited.',
            'badge' => [
                'text' => '✓ Payment Received',
                'color' => '#10b981',
                'bg' => 'rgba(16,185,129,0.12)',
                'border' => 'rgba(16,185,129,0.25)',
            ],
            'heading' => 'Your purchase has been credited',
            'intro' => 'Your payment was received and the purchase has been successfully applied to your MarbleSend account.',
            'contentHtml' => $cardHtml,
        ]);
    }

    /**
     * Renders the default double opt-in subscription confirmation email.
     */
    public static function renderDoubleOptInDefault(string $confirmLink = '{{confirm_link}}', string $name = '{{name}}'): string
    {
        $poweredBy = self::showAttribution()
            ? '<p style="margin:0 0 6px 0;font-size:12px;color:#64748b;">Powered by <a href="' . Edition::ATTRIBUTION_URL . '" style="color:#38bdf8;text-decoration:none;font-weight:500;">MarbleSend</a></p>'
            : '';

        return '<!DOCTYPE html>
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
                          <img src="{{logo_url}}" width="34" height="34" alt="MarbleSend" style="display:block;border:0;border-radius:8px;outline:none;" />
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
          <!-- Body Content -->
          <tr>
            <td style="padding:36px 36px 28px 36px;">
              <h1 style="margin:0 0 16px 0;font-size:22px;font-weight:700;color:#ffffff;letter-spacing:-0.4px;line-height:1.3;">Confirm your subscription</h1>
              <p style="margin:0 0 16px 0;font-size:15px;line-height:1.6;color:#f8fafc;">
                Hi ' . $name . ',
              </p>
              <p style="margin:0 0 28px 0;font-size:14px;line-height:1.6;color:#94a3b8;">
                Thank you for signing up! To ensure that you truly want to receive our emails and newsletters, please confirm your subscription by clicking the button below:
              </p>
              
              <!-- Call to Action Button -->
              <table width="100%" border="0" cellpadding="0" cellspacing="0" style="margin:24px 0 32px 0;">
                <tr>
                  <td align="center">
                    <a href="' . $confirmLink . '" style="display:inline-block;padding:14px 32px;background:linear-gradient(135deg, #005ac2 0%, #2563eb 100%);color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;border-radius:12px;box-shadow:0 10px 20px -5px rgba(0,90,194,0.4);letter-spacing:-0.2px;">Confirm Subscription</a>
                  </td>
                </tr>
              </table>

              <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#0b1120;border-radius:12px;border:1px solid #1e293b;padding:16px;margin-bottom:24px;">
                <tr>
                  <td style="font-size:12px;line-height:1.6;color:#64748b;">
                    If the button above does not work, copy and paste this link into your browser:<br>
                    <a href="' . $confirmLink . '" style="color:#38bdf8;text-decoration:underline;word-break:break-all;font-size:11px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;">' . $confirmLink . '</a>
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
              ' . $poweredBy . '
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
</html>';
    }
}
