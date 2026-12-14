<?php

declare(strict_types=1);

// Migration runner + installer support functions. Shared by two
// callers, both of which must go through the SAME code path (no logic
// duplicated between them):
//   - CLI: `php migrate.php` (re-applies migrations against an existing,
//     already-configured install — e.g. after an update adds a new
//     migration file).
//   - Web installer: public/migrate-web.php `require`s this file for its
//     function definitions, then drives the install wizard.
//
// This file assumes app/bootstrap.php (autoload + I18n + optionally Db, if
// config.php already exists) has ALREADY been required by whichever caller
// invoked it — see the CLI block at the bottom, and public/migrate-web.php.

use App\Lib\Config;
use App\Lib\Db;
use App\Lib\Json;

/**
 * Applies every *.sql file in $migrationsDir in filename order. Each file's
 * own `CREATE TABLE IF NOT EXISTS` (or, for later changes, column-existence
 * checks before ALTER) is the real idempotency guard — this
 * function can safely be called any number of times, including against a
 * database that already has some or all of the tables. `migrations_applied`
 * in cm_settings is a fast-path/audit trail on top of that, not the
 * mechanism itself.
 *
 * Hook convention: a migration file `NNNN_name.sql` may have a
 * sibling `NNNN_name.php` that `return`s a `callable(PDO): void`, run
 * immediately after the .sql file executes. This exists for changes a
 * plain `CREATE TABLE IF NOT EXISTS` can't express portably — e.g. adding
 * a column/index to a table that may already exist without it, across
 * both MySQL 8.0+ and MariaDB 10.6+ (native `ADD COLUMN IF NOT EXISTS`
 * isn't available on MySQL until 8.0.29, so it isn't portable at this
 * project's stated floor) — without relying on untested multi-statement
 * `PDO::exec()` behavior via embedded dynamic SQL. See
 * migrations/0005_create_email_queue.php for the first real use.
 *
 * @return string[] migration numbers applied during THIS call, e.g. ['0001', '0002', ...]
 */
function runMigrations(PDO $pdo, string $migrationsDir): array
{
    $migrationsDir = rtrim($migrationsDir, '/');
    $files = glob($migrationsDir . '/*.sql');

    if ($files === false) {
        throw new RuntimeException("Could not read migrations directory: {$migrationsDir}");
    }

    sort($files);

    $applied = [];

    foreach ($files as $file) {
        $sql = file_get_contents($file);

        if ($sql === false) {
            throw new RuntimeException("Could not read migration file: {$file}");
        }

        $pdo->exec($sql);

        $hookFile = substr($file, 0, -4) . '.php';

        if (is_file($hookFile)) {
            $hook = require $hookFile;

            if (!is_callable($hook)) {
                throw new RuntimeException("Migration hook must return a callable: {$hookFile}");
            }

            $hook($pdo);
        }

        $applied[] = substr(basename($file), 0, 4);
    }

    recordMigrationsApplied($pdo, $applied);

    return $applied;
}

/**
 * @param string[] $numbers
 */
function recordMigrationsApplied(PDO $pdo, array $numbers): void
{
    if ($numbers === []) {
        return;
    }

    try {
        $stmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'migrations_applied'");
        $stmt->execute();
        $row = $stmt->fetch();
        $existing = $row !== false ? Json::decode((string) $row['value']) : [];
        $existing = is_array($existing) ? $existing : [];

        $merged = array_values(array_unique([...$existing, ...$numbers]));
        sort($merged);

        $upsert = $pdo->prepare(
            'INSERT INTO cm_settings (`key`, `value`) VALUES (\'migrations_applied\', :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
        );
        $upsert->execute(['value' => Json::encode($merged)]);
    } catch (\Throwable) {
        // cm_settings doesn't exist yet on a from-scratch first run until
        // migration 0008 creates it (which already happened by the time
        // we get here, in the same call) — this only guards against a
        // partial/subset run against a DB that predates 0008.
    }
}

/**
 * True once the installer has finished (cm_settings['install_completed'] is
 * JSON `true`). Tolerant of cm_settings not existing yet — that unambiguously
 * means "not installed".
 */
function installerIsCompleted(PDO $pdo): bool
{
    try {
        $stmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'install_completed'");
        $stmt->execute();
        $row = $stmt->fetch();

        return $row !== false && Json::decode((string) $row['value']) === true;
    } catch (\Throwable) {
        return false;
    }
}

/**
 * The MySQL/MariaDB driver error number behind a failed connection ("SQLSTATE[HY000] [1045] Access denied…"), or
 * null when there is none to read.
 */
function installerDbErrorCode(\Throwable $e): ?int
{
    if ($e instanceof \PDOException && isset($e->errorInfo[1])) {
        return (int) $e->errorInfo[1];
    }

    if (preg_match('/\[(\d{4})\]/', $e->getMessage(), $m) === 1) {
        return (int) $m[1];
    }

    $code = $e->getCode();

    return is_int($code) && $code > 0 ? $code : null;
}

/**
 * Translation key of a fixed, actionable message for a failed installer DB connection. The visitor is not
 * authenticated yet, so the raw PDO message (host, database, user) is never shown — only one of these strings.
 */
function installerDescribeDbError(\Throwable $e): string
{
    return match (installerDbErrorCode($e)) {
        1044, 1045, 1698 => 'installer.error.db_access_denied',
        1049 => 'installer.error.db_unknown_database',
        1130, 2002, 2003, 2005, 2006 => 'installer.error.db_host_unreachable',
        default => 'installer.error.db_connection_failed',
    };
}

/**
 * What the installer guard should do when an app/config/config.php already exists:
 *
 *  - 'open'         no usable configuration, or the DB says the install never completed (safe to (re)run — the
 *                   wizard is idempotent);
 *  - 'completed'    the DB says the install finished: refuse;
 *  - 'unverifiable' the config holds an ENCRYPTION_KEY (a working installation exists) but the DB can't be reached,
 *                   so completion can't be checked. Falling through here would let the wizard overwrite config.php
 *                   with a NEW ENCRYPTION_KEY and every stored SMTP/AI/webhook credential would become unreadable
 *                  , triggered by nothing more than a transient DB outage. Refuse and say why.
 *
 * Pure enough to test without HTTP (the wizard file itself exits on its guard clauses).
 *
 * @param array<string,mixed> $existingConfig
 */
function installerLockState(array $existingConfig): string
{
    if (($existingConfig['DB_HOST'] ?? '') === '') {
        return 'open';
    }

    try {
        Db::reset();
        Db::configure($existingConfig);
        $completed = installerIsCompleted(Db::pdo());
    } catch (\Throwable) {
        Db::reset();

        return trim((string) ($existingConfig['ENCRYPTION_KEY'] ?? '')) !== '' ? 'unverifiable' : 'open';
    }

    return $completed ? 'completed' : 'open';
}

/**
 * Decides whether the installation may continue, given the folder layout and the HTTP exposure self-test
 * (ExposureSelfTest). The self-test only runs when app/ is inside the document root, so $selfTestResult is null
 * when it was not needed.
 *
 *   app/ outside the document root        -> pass            (the layout itself proves the files cannot be served)
 *   inside + self-test says safe          -> pass
 *   inside + self-test says exposed       -> block_exposed
 *   inside + could not check (or missing) -> block_unknown   ("could not check" is never treated as safe)
 *
 * @return 'pass'|'block_exposed'|'block_unknown'
 */
function installerExposureGate(bool $appInsideDocroot, ?string $selfTestResult): string
{
    if (!$appInsideDocroot) {
        return 'pass';
    }

    return match ($selfTestResult) {
        'safe' => 'pass',
        'exposed' => 'block_exposed',
        default => 'block_unknown',
    };
}

/**
 * Performs the whole installation in the order that keeps a failure harmless: database connection -> migrations ->
 * license activation -> config.php -> admin account and install_completed. Nothing marks the install as complete
 * until the config file exists, so a failure at any point can simply be retried (migrations are idempotent).
 *
 * Activation stays here, not at the license step, because it needs the database and the encryption key and writes
 * the license into cm_settings. A rejected or unreachable license therefore sends the buyer back to the license step
 * with every other answer kept.
 *
 * @param array<string,mixed> $state wizard state (see App\Lib\InstallerWizard): license, db, admin, key, lang
 *
 * @return array{ok:bool, failedStep:?string, error:?array{0:string, 1:array<string,string>}, config:array<string,mixed>}
 */
function installerCommit(array $state, string $root, string $appUrl, bool $devBypass): array
{
    $fail = static fn (?string $step, string $key, array $params = []): array => [
        'ok' => false, 'failedStep' => $step, 'error' => [$key, $params], 'config' => [],
    ];

    $db = (array) ($state['db'] ?? []);
    $admin = (array) ($state['admin'] ?? []);
    $key = (string) ($state['key'] ?? '');
    if ($key === '' || (string) ($admin['hash'] ?? '') === '') {
        return $fail(null, 'installer.error.step_order');
    }

    Db::reset();
    Db::configure([
        'DB_HOST' => (string) ($db['host'] ?? ''),
        'DB_NAME' => (string) ($db['name'] ?? ''),
        'DB_USER' => (string) ($db['user'] ?? ''),
        'DB_PASS' => (string) ($db['pass'] ?? ''),
    ]);

    try {
        $pdo = Db::pdo();
    } catch (\Throwable $e) {
        Db::reset();
        // Server-side only: the raw message names the host and user, so it goes to the log, never to the page.
        error_log('[installer] DB connection failed: ' . $e->getMessage());

        return $fail('database', installerDescribeDbError($e));
    }

    $config = installerBuildConfig([
        'APP_URL' => $appUrl,
        'DB_HOST' => (string) $db['host'],
        'DB_NAME' => (string) $db['name'],
        'DB_USER' => (string) $db['user'],
        'DB_PASS' => (string) $db['pass'],
        'ENCRYPTION_KEY' => $key,
        'CRON_TOKEN' => installerGenerateCronToken(),
        'RECOVERY_TOKEN' => installerGenerateCronToken(),
        'APP_ENV' => $devBypass ? 'local' : 'production',
    ]);

    try {
        runMigrations($pdo, $root . '/migrations');

        // A Community install may finish without a code (the license step let it through): nothing is activated and the
        // installation stays unlicensed. A code that WAS entered is activated exactly as before, in either edition.
        if (\App\Lib\InstallerWizard::activatesAtCommit((string) ($state['license'] ?? ''), $devBypass)) {
            // Configure Config/Crypto from the IN-MEMORY config (not yet on disk) so activate() can reach the
            // License Server and encrypt the license code with the key the buyer just confirmed.
            Config::configure($config);
            \App\Lib\Crypto::configure((string) $config['ENCRYPTION_KEY']);

            try {
                (new \App\Services\LicenseService())->activate((string) $state['license']);
            } catch (\App\Services\LicenseRejectedException|\App\Services\LicenseServerException $e) {
                return $fail('license', 'installer.error.license_activation_failed', ['message' => $e->getMessage()]);
            }
        }

        // Config file BEFORE install_completed: if the write fails the DB still says "not installed" and the
        // buyer can retry instead of being stuck with install_completed=true and no config.
        installerWriteConfigFile($root . '/app/config/config.php', $config);
        installerFinalize(
            $pdo,
            (string) $admin['email'],
            (string) $admin['hash'],
            (string) ($state['lang'] ?? 'en'),
            (string) ($admin['timezone'] ?? 'UTC'),
            ($state['key_notice'] ?? false) === true,
        );
    } catch (\Throwable $e) {
        return $fail(null, 'installer.error.migration_failed', ['message' => $e->getMessage()]);
    }

    return ['ok' => true, 'failedStep' => null, 'error' => null, 'config' => $config];
}

function installerGenerateEncryptionKey(): string
{
    return base64_encode(random_bytes(32));
}

function installerGenerateCronToken(): string
{
    return bin2hex(random_bytes(32));
}

/**
 * True only when a config.php ALREADY existed before
 * this wizard run and explicitly set APP_ENV=local (app/bootstrap.php's
 * Config::configure() already ran against it — see that file — regardless
 * of whether DB_HOST is blank, which is what lets a developer drop in a
 * config.php with a blank DB_HOST ahead of running the wizard). This is a
 * developer pre-seeding a config file, not something the wizard itself
 * offers as a checkbox/toggle: a one-click "skip license activation"
 * control in the shipped installer would be a bypass available to every
 * buyer on the default install path, not just developers, which is a
 * materially different risk than a developer editing a config file the
 * buyer never sees documented.
 */
function installerIsDevBypass(): bool
{
    return Config::get('APP_ENV', 'production') === 'local';
}

/**
 * @param array<string,string> $overrides
 * @return array<string,string>
 */
function installerBuildConfig(array $overrides): array
{
    $defaults = [
        'APP_URL' => '',
        'DB_HOST' => '',
        'DB_NAME' => '',
        'DB_USER' => '',
        'DB_PASS' => '',
        'ENCRYPTION_KEY' => '',
        'CRON_TOKEN' => '',
        'RECOVERY_TOKEN' => '',
        'APP_ENV' => 'production',
        // Vendor-fixed, not buyer-supplied — analogous to the
        // Ed25519 public key pinned in LicenseService.php: the vendor bakes
        // this in once before distributing, buyers never see or configure
        // it. Not a secret (config.example.php), but this IS a
        // distribution-affecting value: whatever is hardcoded here ships
        // to every buyer's install.
        // Buyer-facing API host (split from the vendor admin host). Installs sold before the split keep the old admin. host,
        // which the License Server continues to serve while LEGACY_V1_ON_ADMIN_HOST is on.
        'LICENSE_SERVER_URL' => 'https://api.marblesend.com',
    ];

    return [...$defaults, ...$overrides];
}

/**
 * @param array<string,string> $config
 */
function installerWriteConfigFile(string $configPath, array $config): void
{
    $php = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n";

    if (file_put_contents($configPath, $php, LOCK_EX) === false) {
        throw new RuntimeException("Could not write config file: {$configPath}");
    }

    chmod($configPath, 0640);

    // A host with opcache would keep serving the previous (or missing) version of this file for a few seconds, and the
    // very next request - the finish page - must already see the installation as complete.
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate($configPath, true);
    }
}

function installerFinalize(
    PDO $pdo,
    string $adminEmail,
    string $adminPasswordHash,
    string $language,
    string $timezone,
    bool $keyNoticePending = false,
): void {
    $rows = [
        'admin_user' => ['email' => $adminEmail, 'password_hash' => $adminPasswordHash],
        'admin_language' => $language,
        'display_timezone' => $timezone,
        'worker_deadline_sec' => 55,
    ];
    if ($keyNoticePending) {
        // Installed without the wizard's key screen: the first admin login shows the key once (EncryptionKeyNotice).
        $rows[\App\Lib\EncryptionKeyNotice::SETTING] = true;
    }
    $rows['install_completed'] = true;

    $upsert = $pdo->prepare(
        'INSERT INTO cm_settings (`key`, `value`) VALUES (:setting_key, :setting_value)
         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
    );

    foreach ($rows as $key => $value) {
        $upsert->execute(['setting_key' => $key, 'setting_value' => Json::encode($value)]);
    }
}

/**
 * Installs without the browser wizard, for hosting panels that collect the details in their own form (one-click
 * installers). Same checks and the same commit as the wizard (InstallerWizard validators, installerCommit()); the
 * encryption key is generated here and shown once at the first admin login instead of on the wizard's key screen.
 *
 * $input: app_url (https), db_host, db_name, db_user, db_pass, admin_email, admin_password, and optionally language
 * (default en), timezone (default UTC) and license (a Community install may leave it empty).
 *
 * @param array<string,mixed> $input
 *
 * @return array{ok:bool, error:?array{0:string, 1:array<string,string>}}
 */
function installerHeadless(array $input, string $root): array
{
    $fail = static fn (string $key, array $params = []): array => ['ok' => false, 'error' => [$key, $params]];

    $configPath = $root . '/app/config/config.php';
    if (is_file($configPath)) {
        /** @var array<string,mixed> $existing */
        $existing = require $configPath;
        if (installerLockState($existing) !== 'open') {
            return $fail('installer.error.already_installed');
        }
    }

    $appUrl = rtrim(trim((string) ($input['app_url'] ?? '')), '/');
    if (\App\Lib\AppOrigin::fromUrl($appUrl, false) === null) {
        return $fail('installer.error.headless_app_url');
    }

    $language = (string) ($input['language'] ?? 'en');
    if (!isset(\App\Lib\I18n::SUPPORTED_LANGUAGES[$language])) {
        $language = 'en';
    }

    $license = trim((string) ($input['license'] ?? ''));
    $errors = \App\Lib\InstallerWizard::validateLicense($license, false);
    $db = \App\Lib\InstallerWizard::validateDatabase($input);
    $password = (string) ($input['admin_password'] ?? '');
    $admin = \App\Lib\InstallerWizard::validateAdmin([
        'admin_email' => (string) ($input['admin_email'] ?? ''),
        'admin_password' => $password,
        'admin_password_confirm' => $password,
        'timezone' => (string) ($input['timezone'] ?? 'UTC'),
    ]);
    $errors = [...$errors, ...$db['errors'], ...$admin['errors']];
    if ($errors !== []) {
        return ['ok' => false, 'error' => $errors[0]];
    }

    @mkdir($root . '/storage', 0775, true);
    $lock = @fopen($root . '/storage/install.lock', 'c');
    if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
        return $fail('installer.error.install_in_progress');
    }

    try {
        $result = installerCommit([
            'lang' => $language,
            'license' => $license,
            'db' => $db['values'],
            'admin' => $admin['values'],
            'key' => \App\Lib\InstallerWizard::generateKey(),
            'key_notice' => true,
        ], $root, $appUrl, false);
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }

    return $result['ok'] ? ['ok' => true, 'error' => null] : ['ok' => false, 'error' => $result['error']];
}

// --- CLI entrypoint -----------------------------------------------------
// Only runs when this file is executed directly (`php migrate.php`), not
// when required by public/migrate-web.php or tests.
if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    require_once __DIR__ . '/app/bootstrap.php';

    // `php migrate.php --install < details.json`: the headless install. The details come on stdin, never as arguments,
    // so no password shows in the process list. Prints one JSON line; the encryption key is never printed.
    if (in_array('--install', $argv, true)) {
        $input = json_decode((string) stream_get_contents(STDIN), true);
        if (!is_array($input)) {
            fwrite(STDERR, "migrate.php --install: expected a JSON object on stdin.\n");
            exit(2);
        }
        $result = installerHeadless($input, __DIR__);
        $error = $result['error'];
        echo json_encode([
            'ok' => $result['ok'],
            'error' => $error === null ? null : $error[0],
            'message' => $error === null ? null : __($error[0], $error[1]),
        ], JSON_UNESCAPED_SLASHES) . "\n";
        exit($result['ok'] ? 0 : 1);
    }

    if (!Db::isConfigured()) {
        fwrite(STDERR, "migrate.php: app/config/config.php not found or incomplete. Run the installer first (public/migrate-web.php).\n");
        exit(1);
    }

    try {
        $applied = runMigrations(Db::pdo(), __DIR__ . '/migrations');
        echo $applied === []
            ? "No new migrations to apply — already up to date.\n"
            : 'Applied: ' . implode(', ', $applied) . "\n";
        exit(0);
    } catch (\Throwable $e) {
        fwrite(STDERR, 'migrate.php: migration failed: ' . $e->getMessage() . "\n");
        exit(1);
    }
}
