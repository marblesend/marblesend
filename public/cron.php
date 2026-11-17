<?php

declare(strict_types=1);

// Web-trigger fallback for hosts without a cron-job panel menu:
// an external ping service (cron-job.org, UptimeRobot, ...) hits
// `?token=<CRON_TOKEN>` every 1-5 minutes. Calls the SAME
// WorkerRunner::runOnce() as worker.php — a shorter default
// deadline (25s vs. worker.php's 55s) since this path is triggered over
// HTTP, where shared hosts are often stricter about request duration than
// they are about cron job duration. The worker lock makes it safe for both
// paths to be active/triggered concurrently.
//
// Not routed through App\Router — same treatment as public/migrate-web.php,
// must work independent of session/app routing.

require_once __DIR__ . '/../app/bootstrap.php';

use App\Lib\Config;
use App\Services\WorkerRunner;

$expectedToken = (string) Config::get('CRON_TOKEN', '');
$providedToken = (string) ($_GET['token'] ?? '');

if ($expectedToken === '' || !hash_equals($expectedToken, $providedToken)) {
    http_response_code(401);
    echo 'Invalid or missing token.';
    exit;
}

$result = WorkerRunner::runOnce(25);

header('Content-Type: text/plain; charset=utf-8');
printf(
    "processed=%d schedulesRun=%d duration=%.2fs\n",
    $result['processed'],
    $result['schedulesRun'],
    $result['durationSec'],
);
