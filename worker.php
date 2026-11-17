<?php

declare(strict_types=1);

// CLI entrypoint for cron: `* * * * * php worker.php`. No
// business logic lives here — everything delegates to
// App\Services\WorkerRunner::runOnce(), the SAME code path
// public/cron.php uses. Contains zero forbidden functions
// (forbidden functions: exec/shell_exec/system/passthru/eval) — there is nothing
// here to audit for that beyond this file itself.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo 'worker.php is CLI-only. Use public/cron.php for the web-trigger fallback.';
    exit(1);
}

require_once __DIR__ . '/app/bootstrap.php';

use App\Services\WorkerRunner;

$result = WorkerRunner::runOnce();

printf(
    "worker.php: processed=%d schedulesRun=%d duration=%.2fs\n",
    $result['processed'],
    $result['schedulesRun'],
    $result['durationSec'],
);

exit(0);
