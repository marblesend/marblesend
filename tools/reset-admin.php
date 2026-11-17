<?php

declare(strict_types=1);

// Emergency admin recovery (CLI only): sets a new admin password, clears any
// login lockouts and ends every existing admin session.
//
//   php tools/reset-admin.php                # prompts for the new password
//   MS_NEW_PASSWORD='...' php tools/reset-admin.php
//
// Needs shell access to the server, which is the whole point: whoever can run
// this already controls the installation. The sign-in page also has "Forgot
// password?" (an emailed one-time link, needs email sending to be set up); that
// route never skips two-factor authentication, this tool does (it turns 2FA off
// so a lost authenticator cannot lock the owner out).

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/bootstrap.php';

use App\Lib\Db;
use App\Lib\Json;
use App\Services\TotpService;

if (!Db::isConfigured()) {
    fwrite(STDERR, "MarbleSend is not installed (no database configured).\n");
    exit(1);
}

$password = getenv('MS_NEW_PASSWORD');
if ($password === false || $password === '') {
    fwrite(STDOUT, 'New admin password (min 12 chars, input is visible): ');
    $password = trim((string) fgets(STDIN));
}

if (mb_strlen($password) < 12) {
    fwrite(STDERR, "Password must be at least 12 characters.\n");
    exit(1);
}

$pdo = Db::pdo();
$raw = $pdo->query("SELECT `value` FROM cm_settings WHERE `key` = 'admin_user'")->fetchColumn();
$admin = is_string($raw) ? Json::decode($raw) : null;

if (!is_array($admin) || !isset($admin['email'])) {
    fwrite(STDERR, "No admin account found.\n");
    exit(1);
}

$admin['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
$admin['session_version'] = (int) ($admin['session_version'] ?? 0) + 1;

$pdo->prepare("UPDATE cm_settings SET `value` = :value WHERE `key` = 'admin_user'")->execute(['value' => Json::encode($admin)]);
$pdo->exec("DELETE FROM cm_rate_limits WHERE rl_key LIKE 'lt\\_%'");
// Recovery: a passkey planted before the reset must not survive it (a schema without the table has nothing to revoke).
try {
    $pdo->exec('DELETE FROM cm_admin_passkeys');
} catch (PDOException $e) {
    if ($e->getCode() !== '42S02') {
        throw $e;
    }
}
$hadTotp = TotpService::isEnabled();
TotpService::reset(); // lost authenticator: the owner must never be locked out of software they own

$message = "Password reset for {$admin['email']}. Lockouts cleared; all existing sessions are now invalid.";
if ($hadTotp) {
    $message .= ' Two-factor authentication was disabled (set it up again in Settings).';
}

fwrite(STDOUT, $message . "\n");
