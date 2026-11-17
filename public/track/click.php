<?php

declare(strict_types=1);

// Click tracking redirect endpoint.
// Records clicked_at (and opened_at) first-touch timestamp, resolves country_code,
// then redirects to the target URL.

require_once __DIR__ . '/../../app/bootstrap.php';

use App\Lib\Db;
use App\Lib\ProHooks;
use App\Lib\TrackingSignature;

$logId = (int) ($_GET['log_id'] ?? $_GET['logId'] ?? 0);
$targetUrl = trim((string) ($_GET['url'] ?? ''));
$signature = (string) ($_GET['sig'] ?? '');

// Only redirect to destinations this installation itself signed into an
// email. An unsigned/forged link would otherwise be an open redirect on the
// customer's own domain (phishing) and let anyone forge click stats.
$schemeOk = str_starts_with($targetUrl, 'http://') || str_starts_with($targetUrl, 'https://');
$hasControlChars = preg_match('/[\x00-\x1F\x7F]/', $targetUrl) === 1;

if ($logId <= 0 || !$schemeOk || $hasControlChars || !TrackingSignature::verify($logId, $targetUrl, $signature)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Invalid link.';
    exit(0);
}

if (Db::isConfigured()) {
    try {
        $countryCode = ProHooks::resolveCountry();
        $stmt = Db::pdo()->prepare(
            'UPDATE cm_email_logs
             SET clicked_at = CASE WHEN clicked_at IS NULL THEN NOW() ELSE clicked_at END,
                 opened_at = CASE WHEN opened_at IS NULL THEN NOW() ELSE opened_at END,
                 country_code = COALESCE(country_code, :country_code)
             WHERE id = :id',
        );
        $stmt->execute(['id' => $logId, 'country_code' => $countryCode]);

        // Dispatch declarative automation rules for campaign.link_clicked
        try {
            $logStmt = Db::pdo()->prepare('SELECT contact_id, campaign_id FROM cm_email_logs WHERE id = :id LIMIT 1');
            $logStmt->execute(['id' => $logId]);
            $logRow = $logStmt->fetch(\PDO::FETCH_ASSOC);
            if ($logRow && (int) $logRow['contact_id'] > 0) {
                if ($countryCode !== null) {
                    Db::pdo()->prepare('UPDATE cm_contacts SET country_code = COALESCE(country_code, :cc) WHERE id = :cid')
                        ->execute(['cc' => $countryCode, 'cid' => (int) $logRow['contact_id']]);
                }
                ProHooks::dispatchRule('campaign.link_clicked', (int) $logRow['contact_id'], [
                    'url' => $targetUrl,
                    'campaign_id' => (int) ($logRow['campaign_id'] ?? 0),
                    'log_id' => $logId,
                    'country_code' => $countryCode,
                ]);
            }
        } catch (\Throwable) {
            // Automation failures must never disrupt user redirect
        }
    } catch (\Throwable) {
        // Failures in DB must not prevent user from reaching their destination
    }
}

header('Location: ' . $targetUrl, true, 302);
exit(0);
