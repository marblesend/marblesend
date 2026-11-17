<?php

declare(strict_types=1);

// Open tracking pixel endpoint.
// Always returns a 1x1 transparent GIF with Cache-Control: no-store,
// and records first-touch opened_at and country_code in cm_email_logs if log_id is valid.

require_once __DIR__ . '/../../app/bootstrap.php';

use App\Lib\Db;
use App\Lib\ProHooks;
use App\Lib\TrackingSignature;

$logId = (int) ($_GET['log_id'] ?? $_GET['logId'] ?? 0);

// Unsigned/forged pixel requests still get the GIF but never touch stats.
if ($logId > 0 && TrackingSignature::verify($logId, '', (string) ($_GET['sig'] ?? '')) && Db::isConfigured()) {
    try {
        $countryCode = ProHooks::resolveCountry();
        $stmt = Db::pdo()->prepare(
            'UPDATE cm_email_logs
             SET opened_at = NOW(),
                 country_code = COALESCE(country_code, :country_code)
             WHERE id = :id AND opened_at IS NULL',
        );
        $stmt->execute(['id' => $logId, 'country_code' => $countryCode]);

        if ($stmt->rowCount() > 0) {
            $logStmt = Db::pdo()->prepare('SELECT contact_id, campaign_id FROM cm_email_logs WHERE id = :id LIMIT 1');
            $logStmt->execute(['id' => $logId]);
            $logRow = $logStmt->fetch(\PDO::FETCH_ASSOC);
            if ($logRow && (int) $logRow['contact_id'] > 0) {
                if ($countryCode !== null) {
                    Db::pdo()->prepare('UPDATE cm_contacts SET country_code = COALESCE(country_code, :cc) WHERE id = :cid')
                        ->execute(['cc' => $countryCode, 'cid' => (int) $logRow['contact_id']]);
                }
                ProHooks::dispatchRule('campaign.opened', (int) $logRow['contact_id'], [
                    'campaign_id' => (int) ($logRow['campaign_id'] ?? 0),
                    'log_id' => $logId,
                    'country_code' => $countryCode,
                ]);
            }
        }
    } catch (\Throwable) {
        // Tracking failures must never disrupt the response
    }
}

header('Content-Type: image/gif');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Mon, 01 Jan 1990 00:00:00 GMT');

// 1x1 transparent GIF89a
echo "\x47\x49\x46\x38\x39\x61\x01\x00\x01\x00\x80\x00\x00\xff\xff\xff\x00\x00\x00\x21\xf9\x04\x01\x00\x00\x00\x00\x2c\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02\x44\x01\x00\x3b";
exit(0);
