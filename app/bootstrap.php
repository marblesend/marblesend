<?php

declare(strict_types=1);

// Single point of initialization. Every entrypoint (public/index.php,
// public/migrate-web.php, worker.php, tests/bootstrap.php)
// requires this file first, and only this file.
//
// Must tolerate the pre-install state: app/config/config.php does not exist
// until the installer writes it, so this file (and everything it calls) has
// to work with $config === null.

// Maintenance switch (storage/maintenance.json, written by App\Lib\Maintenance while an update is applied). This is the
// first thing that runs and deliberately uses nothing but built-in functions: this file is replaced during an update,
// so it must not depend on any other application file being the same version. Keep it in step with
// Maintenance::blocks(); a test checks that both decide alike. The page text is plain English because nothing that
// could translate it is loaded yet (the same reason cron.php answers in plain text).
(static function (): void {
    $flagFile = defined('MARBLESEND_MAINTENANCE_FILE') ? (string) MARBLESEND_MAINTENANCE_FILE : __DIR__ . '/../storage/maintenance.json';
    if (!is_file($flagFile)) {
        return;
    }
    $flag = json_decode((string) @file_get_contents($flagFile), true);
    $hash = is_array($flag) && ($flag['format'] ?? null) === 1 && is_string($flag['token_sha256'] ?? null) ? $flag['token_sha256'] : null;
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $token = (string) ($_SERVER['HTTP_X_MAINTENANCE_BYPASS'] ?? '');
    if (PHP_SAPI !== 'cli' && $hash !== null && $token !== '' && preg_match('#/api/update(/|$)#', $path) === 1 && hash_equals($hash, hash('sha256', $token))) {
        return;
    }
    // An update takes well under a minute. A switch that has been on for over an hour means one was cut off. The settings
    // pages cannot say so (they are turned away too), so this page and the cron output do. Same threshold as
    // Maintenance::STALE_AFTER; the age comes from the file's own timestamp when its content cannot be read.
    $since = $hash !== null && is_int($flag['since'] ?? null) ? $flag['since'] : (int) @filemtime($flagFile);
    $stale = $since > 0 && time() - $since > 3600;
    if (PHP_SAPI === 'cli') {
        echo "MarbleSend is being updated; nothing to do.\n";
        if ($stale) {
            echo "This has lasted over an hour, so an update may have been cut off. Open recover.php on the site's address to restore the previous version.\n";
        }
        exit(0);
    }
    http_response_code(503);
    header('Retry-After: 120');
    header('Cache-Control: no-store');
    if (str_contains($path, '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo '{"error":"The application is being updated. Try again in a few minutes.","code":"MAINTENANCE","details":[]}';
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Updating</title>'
            . '<body style="font-family:system-ui,sans-serif;max-width:32rem;margin:15vh auto;padding:0 1rem;color:#222">'
            . '<h1 style="font-size:1.4rem">MarbleSend is being updated</h1><p>This usually takes a minute. Please reload this page shortly.</p>'
            . ($stale ? '<p>This is taking much longer than expected. If you manage this site, open recover.php on this site\'s address to restore the previous version.</p>' : '')
            . '</body>';
    }
    exit;
})();

require_once __DIR__ . '/autoload.php';
require_once __DIR__ . '/lib/functions.php';

use App\Lib\Auth;
use App\Lib\Config;
use App\Lib\Crypto;
use App\Lib\Db;
use App\Lib\I18n;
use App\Lib\SecurityHeaders;

date_default_timezone_set('UTC'); // all server-side timestamps are UTC; display conversion is a view concern (cm_settings['display_timezone'])

$configPath = __DIR__ . '/config/config.php';
/** @var array<string,mixed>|null $config */
$config = is_file($configPath) ? require $configPath : null;

// A config file without the key is production. Only a request before any config.php exists (the setup wizard) keeps 'local'.
$appEnv = is_array($config) ? (string) ($config['APP_ENV'] ?? 'production') : 'local';
// Verbose errors/stack traces only when config.php EXPLICITLY sets APP_ENV=local.
// Anything else — including a missing/typo'd value or a pre-install request —
// is treated as production so a forgotten flag never leaks paths or SQL.
$isLocal = is_array($config) && $appEnv === 'local';

ini_set('display_errors', $isLocal ? '1' : '0');
error_reporting(E_ALL);

if (is_array($config) && ($config['DB_HOST'] ?? '') !== '') {
    Db::configure($config);
}

if (is_array($config)) {
    Config::configure($config);

    if (($config['ENCRYPTION_KEY'] ?? '') !== '') {
        Crypto::configure((string) $config['ENCRYPTION_KEY']);
    }
}

Auth::configure($appEnv);
SecurityHeaders::send(is_array($config) ? $config : null);

// The public pages (the cron trigger, the confirm, subscribe and unsubscribe pages, the tracking pixels) and the public forms of
// the front controller (sign-in, two-factor, password reset, sign-up pages) read their parameters as text, and the handler below
// turns "Array to string conversion" into a 500. A parameter sent as a list (?token[]=x) is therefore treated as missing for
// them, and each gives its ordinary answer for a missing value. The GET reads of the API are treated the same way (see below); every other script and route keeps the lists it may receive.
$scriptName = is_string($_SERVER['SCRIPT_NAME'] ?? null) ? $_SERVER['SCRIPT_NAME'] : '';
$requestPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
$textOnly = false;
foreach (['/cron.php', '/confirm.php', '/unsubscribe.php', '/subscribe.php', '/track/open.php', '/track/click.php'] as $textOnlyScript) {
    if (str_ends_with($scriptName, $textOnlyScript)) {
        $textOnly = true;
        break;
    }
}
if (!$textOnly) {
    $textOnly = preg_match('#/(?:login(?:/(?:2fa|forgot|reset))?|subscribe|s/[^/]+)/?$#', $requestPath) === 1;
}
if ($textOnly) {
    $_GET = array_filter($_GET, 'is_scalar');
    $_POST = array_filter($_POST, 'is_scalar');
    $_REQUEST = array_filter($_REQUEST, 'is_scalar');
} elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && preg_match('#/api/#', $requestPath) === 1) {
    // The reads of the API take their query parameters as text too, so a list is dropped there as well. The one read that really
    // takes lists is the contact list (its multi-value filters); those keep theirs.
    $listKeys = preg_match('#/api/contacts(?:/|$)#', $requestPath) === 1 ? ['status', 'tag', 'exclude_tag', 'group_id', 'exclude_group_id'] : [];
    $dropLists = static fn (array $values): array => array_filter($values, static fn (mixed $value, int|string $key): bool => is_scalar($value) || in_array($key, $listKeys, true), ARRAY_FILTER_USE_BOTH);
    $_GET = $dropLists($_GET);
    $_REQUEST = $dropLists($_REQUEST);
}

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false; // respect @-suppressed errors
    }

    throw new \ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (\Throwable $e) use ($isLocal): void {
    error_log(sprintf('[uncaught] %s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));

    http_response_code(500);

    $isApi = str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/');

    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'error' => $isLocal ? $e->getMessage() : 'Internal server error',
            'code' => 'INTERNAL_ERROR',
            'details' => $isLocal ? ['file' => $e->getFile(), 'line' => $e->getLine()] : [],
        ]);

        return;
    }

    echo $isLocal
        ? '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>'
        : 'Internal server error.';
});

I18n::init();
