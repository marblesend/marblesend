<?php

declare(strict_types=1);

// Emergency exit for an update that was cut off. Open it when every page answers "MarbleSend is being updated" for
// longer than a few minutes.
//
// It is standalone on purpose: it loads nothing but app/lib/Applier.php, because it must work when the rest of the
// application cannot start (or is half old, half new), and it does not go through app/bootstrap.php, whose
// maintenance guard would turn it away. What it does is narrow and safe to repeat: it restores the files of an
// update that was interrupted, from the backup made before that update started, and then opens the site again.
//
//   * An update that stopped halfway (power cut, host limit, closed connection) is restored without a key.
//   * An update whose files were replaced but not finished needs the recovery key from app/config/config.php
//     (RECOVERY_TOKEN), because stopping it is a decision, not a repair.
//   * An update that already finished only has its leftover "being updated" notice cleared.
//
// The page is plain English: nothing that could translate it is loaded.

$root = dirname(__DIR__);
$storage = $root . '/storage';

require_once $root . '/app/lib/Applier.php';

$config = is_file($root . '/app/config/config.php') ? (static function (string $file): array {
    $loaded = require $file;

    return is_array($loaded) ? $loaded : [];
})($root . '/app/config/config.php') : [];
$configured = is_string($config['RECOVERY_TOKEN'] ?? null) ? $config['RECOVERY_TOKEN'] : '';

$applier = new \App\Lib\Applier($root, $storage);
$journal = $applier->journal();
$phase = $journal === null ? 'none' : (string) $journal['phase'];
$flagOn = is_file($storage . '/maintenance.json');

$message = '';
$done = false;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $given = is_string($_POST['key'] ?? null) ? $_POST['key'] : '';
    $abortSwapped = $configured !== '' && $given !== '' && hash_equals($configured, $given);

    if ($phase === 'swapped' && !$abortSwapped) {
        http_response_code(403);
        $message = 'This update is waiting to be finished. Stopping it needs the recovery key (RECOVERY_TOKEN in app/config/config.php).';
    } else {
        $result = $applier->recover($abortSwapped);
        $done = $result['ok'] === true;
        $message = match ($result['state']) {
            'rolled_back' => 'The previous version has been restored and the site is open again.' . (($result['database_may_have_changed'] ?? false) ? ' Some database changes of the update may remain; they are made to work with the previous version.' : ''),
            'finalized', 'none' => 'Nothing needed restoring. The site is open.',
            'rollback_failed' => 'The previous version could not be restored completely. Details: ' . (string) $result['detail'],
            'busy' => 'An update step is still running. Wait a minute and try again.',
            default => 'Nothing was changed.',
        };
        $journal = $applier->journal();
        $phase = $journal === null ? 'none' : (string) $journal['phase'];
        $flagOn = is_file($storage . '/maintenance.json');
    }
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$needsKey = $phase === 'swapped';
?>
<!doctype html>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Recover an interrupted update</title>
<body style="font-family:system-ui,sans-serif;max-width:36rem;margin:10vh auto;padding:0 1rem;color:#222">
<h1 style="font-size:1.4rem">Recover an interrupted update</h1>
<?php if ($message !== '') : ?>
<p style="padding:.75rem 1rem;border-radius:.5rem;background:<?= $done ? '#e8f5e9' : '#fff3e0' ?>"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
<p>Status: <strong><?= htmlspecialchars($phase === 'none' ? 'no update in progress' : str_replace('_', ' ', $phase), ENT_QUOTES, 'UTF-8') ?></strong>;
   the site is <strong><?= $flagOn ? 'closed for the update' : 'open' ?></strong>.</p>
<?php if ($phase !== 'none' && $phase !== 'rolled_back' && $phase !== 'finalized' || $flagOn) : ?>
<form method="post">
<?php if ($needsKey) : ?>
    <p><label>Recovery key<br><input type="password" name="key" autocomplete="off" style="width:100%;padding:.5rem"></label></p>
<?php endif; ?>
    <button type="submit" style="padding:.6rem 1.2rem">Restore the previous version</button>
</form>
<?php endif; ?>
</body>
