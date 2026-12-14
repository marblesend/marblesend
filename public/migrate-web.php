<?php

declare(strict_types=1);

// Web installer: a step-by-step wizard (language, server check, license, database, admin account, encryption key,
// security check) that commits at the end of the last step and then shows a finish page with the cron line.
// Deliberately NOT routed through app/Router.php — it must work before a DB/session/admin account exists, which the
// router's session/api-key guards assume.
//
// The order of steps is enforced HERE, on the server (App\Lib\InstallerWizard), never by the page: every request is
// checked against what this wizard run has actually completed, and the commit re-runs the server check and the
// exposure gate instead of trusting an earlier answer. Wizard state lives in a session kept under storage/ (see
// installerStartSession()) and expires after two hours.
//
// Access: http://<host>/migrate-web.php?setup=1

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../migrate.php';

use App\Lib\Config;
use App\Lib\ExposureSelfTest;
use App\Lib\InstallerCron;
use App\Lib\InstallerPreflight;
use App\Lib\InstallerWizard;
use App\Lib\Url;

if (($_GET['setup'] ?? $_POST['setup'] ?? '') !== '1') {
    http_response_code(404);
    echo 'Not found.';
    exit;
}

installerStartSession();

header('Cache-Control: no-store, max-age=0');
header('Pragma: no-cache');

$root = dirname(__DIR__);
$configPath = $root . '/app/config/config.php';
$now = time();

// Guard: refuse to run again once install is complete. The finish page of this wizard run is the one exception: it
// shows the cron line and the key once more right after the commit.
if (is_file($configPath)) {
    /** @var array<string,mixed> $existingConfig */
    $existingConfig = require $configPath;

    $lockState = installerLockState($existingConfig);

    if ($lockState === 'completed') {
        $finish = $_SESSION['install_result'] ?? null;
        if (is_array($finish) && $now - (int) ($finish['at'] ?? 0) > InstallerWizard::RESULT_TTL_SECONDS) {
            unset($_SESSION['install_result']);
            $finish = null;
        }
        // The browser that just finished the wizard sees its finish page again for a while, whatever it asks for: a second
        // click on "Install", a reload or the back button must not end on an error page instead of the cron line.
        if (is_array($finish)) {
            installerRenderDone($finish);
            exit;
        }

        http_response_code(403);
        installerRenderPage(
            __('installer.title'),
            '<div class="inst-notice inst-notice-bad">' . h(__('installer.error.already_installed')) . '</div>'
            . '<div class="inst-footer"><span></span><a class="inst-btn inst-btn-primary" href="' . h(Url::to('/login')) . '">' . h(__('installer.success.go_to_login')) . '</a></div>',
            'done',
        );
        exit;
    }

    if ($lockState === 'unverifiable') {
        // A working installation exists but its DB is unreachable: never fall through to the wizard, it would
        // replace config.php (and the ENCRYPTION_KEY inside it). See installerLockState().
        http_response_code(503);
        header('Retry-After: 60');
        installerRenderPage(__('installer.title'), '<div class="inst-notice inst-notice-warn">' . h(__('installer.error.locked_unverifiable')) . '</div>', 'done');
        exit;
    }
}

/** @var array<string,mixed> $wizard */
$wizard = &$_SESSION['install_wizard'];
$expired = is_array($wizard) && InstallerWizard::isExpired($wizard, $now);
if (!is_array($wizard) || $expired) {
    session_regenerate_id(true);
    $wizard = InstallerWizard::newState($now);
    if ($expired) {
        $_SESSION['install_flash'] = ['errors' => [['installer.error.session_expired', []]]];
    }
}
$wizard['touched'] = $now;

if (is_string($wizard['lang'])) {
    \App\Lib\I18n::init($wizard['lang']);
}

// Setup token: when the platform sets MARBLESEND_SETUP_TOKEN, nothing of the wizard is shown until the token is typed
// once in the browser's setup session. Without the variable (ordinary hosting) this block does nothing.
$setupToken = InstallerWizard::setupToken(getenv(InstallerWizard::SETUP_TOKEN_ENV));
if ($setupToken !== null && ($wizard['token_ok'] ?? false) !== true) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === 'setup_token') {
        installerCheckCsrf((string) $wizard['csrf']);
        if (InstallerWizard::setupTokenMatches($setupToken, (string) ($_POST['setup_token'] ?? ''))) {
            session_regenerate_id(true);
            $wizard['token_ok'] = true;
        } else {
            usleep(500000); // half a second per wrong guess
            $_SESSION['install_flash'] = ['errors' => [['installer.error.setup_token', []]]];
        }
        header('Location: ' . installerSelfUrl());
        exit;
    }

    $flash = $_SESSION['install_flash'] ?? ['errors' => []];
    unset($_SESSION['install_flash']);
    installerRenderTokenForm((string) $wizard['csrf'], (array) ($flash['errors'] ?? []));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    installerCheckCsrf((string) $wizard['csrf']);

    $step = (string) ($_POST['step'] ?? '');
    $action = (string) ($_POST['action'] ?? 'next');

    if (!InstallerWizard::canEnter($wizard, $step)) {
        $_SESSION['install_flash'] = ['errors' => [['installer.error.step_order', []]]];
        $wizard['step'] = InstallerWizard::firstIncompleteStep($wizard);
    } else {
        $outcome = installerHandleStep($wizard, $step, $action, $root, $now);
        $_SESSION['install_flash'] = ['errors' => $outcome['errors']];
        if ($outcome['done']) {
            header('Location: ' . installerSelfUrl() . '&done=1');
            exit;
        }
    }

    // Post/Redirect/Get: a refresh must never resend a step (above all the commit).
    header('Location: ' . installerSelfUrl());
    exit;
}

if (($_GET['download'] ?? '') === 'key') {
    installerSendKeyDownload($wizard);
    exit;
}

$flash = $_SESSION['install_flash'] ?? ['errors' => []];
unset($_SESSION['install_flash']);

installerRenderStep($wizard, (array) ($flash['errors'] ?? []), $root);

// --- Functions --------------------------------------------------------------
// installerIsDevBypass() lives in migrate.php, not here: it is a pure helper with no HTTP-only side effects, so it
// can be exercised from a plain script. Every function below reads $_POST/$_SESSION or exit()s.

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Wizard state is kept in a session of its own (separate cookie name) under storage/, not in the host's shared
 * temp directory: it holds the database password and the license code between requests. Falls back to the default
 * location when storage/ is not writable (the server check step then reports that).
 */
function installerStartSession(): void
{
    $dir = dirname(__DIR__) . '/storage/sessions';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    if (is_dir($dir) && is_writable($dir)) {
        session_save_path($dir);
        // PHP's own garbage collection ignores custom save paths on some distributions: sweep expired files here.
        InstallerWizard::purgeSessions($dir, InstallerWizard::TTL_SECONDS);
    }

    session_name('marblesend_setup');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => \App\Lib\SecurityHeaders::isHttps(),
    ]);
    session_start();
}

/**
 * URL of this installer as the buyer reached it. Not Url::to() and not SCRIPT_NAME: a host that rewrites
 * /migrate-web.php into public/ reports the rewritten script, and one that ignores the root .htaccess is only
 * reachable as /public/migrate-web.php, so every redirect and link follows the path of the current request. The path
 * is validated against a strict pattern before it is echoed into a Location header.
 */
function installerSelfUrl(): string
{
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (preg_match('#^/[A-Za-z0-9_./-]*$#', $path) !== 1 || str_contains($path, '//') || str_contains($path, '..')) {
        $path = '/migrate-web.php';
    }

    return $path . '?setup=1';
}

function installerCheckCsrf(string $expected): void
{
    $token = (string) ($_POST['csrf'] ?? '');

    if (!hash_equals($expected, $token)) {
        http_response_code(400);
        echo 'Invalid request (CSRF token mismatch). Go back and try again.';
        exit;
    }
}

/**
 * Server checks for the current host. Network probing is skipped in development mode so a developer machine never
 * calls the production license server.
 *
 * @return array{checks:list<array{id:string, status:string, message:string, params:array<string,string>}>, summary:array{fail:int, warn:int, unknown:int, ok:int, canContinue:bool}}
 */
function installerPreflight(string $root): array
{
    $appDir = realpath($root . '/app') ?: $root . '/app';
    $env = InstallerPreflight::environment(
        $appDir,
        $root . '/storage',
        $root . '/app/config',
        (string) (ExposureSelfTest::documentRoot($_SERVER) ?? ''),
        (string) installerBuildConfig([])['LICENSE_SERVER_URL'],
        !installerIsDevBypass(),
    );
    $checks = InstallerPreflight::run($env);

    return ['checks' => $checks, 'summary' => InstallerPreflight::summarize($checks)];
}

/**
 * Decides whether the exposure gate passes for this request, running the HTTP self-test when app/ is inside the
 * document root. Returns the gate ('pass'|'block_exposed'|'block_unknown'|'throttled') plus a short label for the page.
 *
 * @return array{gate:string, inside:bool, result:?string}
 */
function installerSecurityGate(string $root): array
{
    $layout = ExposureSelfTest::layout(realpath($root . '/app') ?: $root . '/app', $_SERVER);
    if (!$layout['inside']) {
        return ['gate' => 'pass', 'inside' => false, 'result' => null];
    }
    if ($layout['documentRoot'] === null) {
        // The server did not tell us where the web root is: nothing can be tested, which is "could not check".
        error_log('[installer] exposure self-test: document root unknown');

        return ['gate' => installerExposureGate(true, 'unknown'), 'inside' => true, 'result' => 'unknown'];
    }

    $result = runExposureSelfTest($layout['documentRoot']);
    if ($result === 'throttled') {
        return ['gate' => 'throttled', 'inside' => true, 'result' => $result];
    }

    return ['gate' => installerExposureGate(true, $result), 'inside' => true, 'result' => $result];
}

/**
 * Runs the exposure self-test for this request's own host and returns 'safe', 'exposed', 'unknown' or 'throttled'.
 * At most six runs per minute per session.
 */
function runExposureSelfTest(string $documentRoot): string
{
    $now = time();
    $limit = ExposureSelfTest::throttle($_SESSION['exposure_attempts'] ?? [], $now);
    $_SESSION['exposure_attempts'] = $limit['attempts'];
    if (!$limit['allowed']) {
        return 'throttled';
    }

    $baseUrl = ExposureSelfTest::baseUrlFromServer($_SERVER, installerIsDevBypass(), \App\Lib\SecurityHeaders::isHttps());
    if ($baseUrl === null) {
        return 'unknown';
    }

    $root = dirname(__DIR__);
    // A site that redirects its plain-http address to https (a TLS-terminating proxy, for instance) is tested over https.
    $probeUrl = ExposureSelfTest::urlFor($baseUrl, $documentRoot, __DIR__ . '/assets/installer.css');
    if ($probeUrl !== null) {
        $baseUrl = ExposureSelfTest::preferHttpsIfRedirected($baseUrl, $probeUrl, ExposureSelfTest::curlFetch(...));
    }

    $outcome = ExposureSelfTest::run(
        $documentRoot,
        __DIR__,
        [$root . '/app/config', $root . '/storage', $root . '/migrations'],
        $baseUrl,
        ExposureSelfTest::curlFetch(...),
    );

    if ($outcome['result'] !== 'safe') {
        error_log('[installer] exposure self-test: ' . $outcome['result'] . ' (' . $outcome['reason'] . ')'
            . ($outcome['exposed'] !== [] ? ' folders=' . implode(',', $outcome['exposed']) : ''));
    }

    return $outcome['result'];
}

/**
 * Applies one POSTed action to the wizard state. Everything a step needs to be allowed to move on is decided here.
 *
 * @param array<string,mixed> $wizard
 *
 * @return array{errors:list<array{0:string, 1:array<string,string>}>, done:bool} done = the installation was committed
 */
function installerHandleStep(array &$wizard, string $step, string $action, string $root, int $now): array
{
    $errors = [];
    $wizard['step'] = $step;

    if ($action === 'back') {
        $wizard['step'] = InstallerWizard::previous($step) ?? $step;

        return ['errors' => [], 'done' => false];
    }

    switch ($step) {
        case 'language':
            $lang = (string) ($_POST['lang'] ?? '');
            if (!isset(\App\Lib\I18n::SUPPORTED_LANGUAGES[$lang]) || !is_file($root . "/app/lang/{$lang}.php")) {
                return ['errors' => [['installer.error.step_order', []]], 'done' => false];
            }
            $wizard['lang'] = $lang;
            \App\Lib\I18n::init($lang);
            $wizard = InstallerWizard::complete($wizard, 'language');
            $wizard['step'] = 'server';
            break;

        case 'server':
            if ($action === 'recheck') {
                break;
            }
            if (!installerPreflight($root)['summary']['canContinue']) {
                $errors[] = ['installer.error.preflight_failed', []];
                break;
            }
            $wizard = InstallerWizard::complete($wizard, 'server');
            $wizard['step'] = 'license';
            break;

        case 'license':
            $code = trim((string) ($_POST['purchase_code'] ?? ''));
            $errors = InstallerWizard::validateLicense($code, installerIsDevBypass());
            if ($errors !== []) {
                break;
            }
            $wizard['license'] = $code;
            $wizard = InstallerWizard::complete($wizard, 'license');
            $wizard['step'] = 'database';
            break;

        case 'database':
            $checked = InstallerWizard::validateDatabase($_POST);
            $values = $checked['values'];
            // A blank password field means "keep what I typed before" only when nothing else about the connection changed.
            $stored = (array) $wizard['db'];
            if ($values['pass'] === '' && $stored['pass'] !== ''
                && $values['host'] === $stored['host'] && $values['name'] === $stored['name'] && $values['user'] === $stored['user']) {
                $values['pass'] = (string) $stored['pass'];
            }
            $wizard['db'] = $values;
            $errors = $checked['errors'];
            if ($errors !== []) {
                break;
            }

            \App\Lib\Db::reset();
            \App\Lib\Db::configure(['DB_HOST' => $values['host'], 'DB_NAME' => $values['name'], 'DB_USER' => $values['user'], 'DB_PASS' => $values['pass']]);
            try {
                \App\Lib\Db::pdo();
            } catch (\Throwable $e) {
                error_log('[installer] DB connection failed: ' . $e->getMessage());
                $errors[] = [installerDescribeDbError($e), []];
                break;
            } finally {
                \App\Lib\Db::reset();
            }
            $wizard = InstallerWizard::complete($wizard, 'database');
            $wizard['step'] = 'admin';
            break;

        case 'admin':
            $storedAdmin = (array) $wizard['admin'];
            $input = $_POST;
            // Going back and forward without retyping: an unchanged email with both password fields blank keeps the hash.
            if ((string) ($input['admin_password'] ?? '') === '' && (string) ($input['admin_password_confirm'] ?? '') === ''
                && $storedAdmin['hash'] !== '' && trim((string) ($input['admin_email'] ?? '')) === $storedAdmin['email']) {
                $wizard['admin']['timezone'] = in_array((string) ($input['timezone'] ?? ''), \DateTimeZone::listIdentifiers(), true)
                    ? (string) $input['timezone'] : $storedAdmin['timezone'];
                $wizard = InstallerWizard::complete($wizard, 'admin');
                $wizard['step'] = 'key';
                break;
            }
            $checked = InstallerWizard::validateAdmin($input);
            $errors = $checked['errors'];
            $wizard['admin'] = $errors === [] ? $checked['values'] : [
                'email' => $checked['values']['email'], 'hash' => '', 'timezone' => $checked['values']['timezone'],
            ];
            if ($errors !== []) {
                break;
            }
            $wizard = InstallerWizard::complete($wizard, 'admin');
            $wizard['step'] = 'key';
            break;

        case 'key':
            // The key is created once, when the step is first shown, and kept for the whole session: the key the
            // buyer confirmed is the key written to config.php.
            if (!is_string($wizard['key']) || $wizard['key'] === '') {
                $wizard['key'] = InstallerWizard::generateKey();
            }
            if (($_POST['key_saved'] ?? '') !== '1') {
                $errors[] = ['installer.key.not_confirmed', []];
                break;
            }
            $wizard = InstallerWizard::complete($wizard, 'key');
            $wizard['key_saved'] = true;
            $wizard['step'] = 'security';
            break;

        case 'security':
            if ($action === 'check') {
                $gate = installerSecurityGate($root);
                $wizard['security'] = ['gate' => $gate['gate'], 'inside' => $gate['inside'], 'result' => $gate['result'], 'at' => $now];
                if ($gate['gate'] === 'throttled') {
                    $errors[] = ['installer.error.exposure_throttled', []];
                }
                break;
            }

            return installerInstall($wizard, $root, $now);
    }

    return ['errors' => $errors, 'done' => false];
}

/**
 * The commit. Re-checks everything that could have changed since the earlier steps instead of trusting the session.
 *
 * @param array<string,mixed> $wizard
 *
 * @return array{errors:list<array{0:string, 1:array<string,string>}>, done:bool}
 */
function installerInstall(array &$wizard, string $root, int $now): array
{
    $back = static function (string $step, string $key, array $params = []) use (&$wizard): array {
        $wizard['step'] = $step;

        return ['errors' => [[$key, $params]], 'done' => false];
    };

    // Every earlier step must have been completed in this wizard run.
    if (!InstallerWizard::canEnter($wizard, 'security') || empty($wizard['done']['key'])) {
        return $back(InstallerWizard::firstIncompleteStep($wizard), 'installer.error.step_order');
    }

    if (!installerPreflight($root)['summary']['canContinue']) {
        // Reopen the server step (and everything after it): the host changed since the buyer passed it.
        $wizard = InstallerWizard::complete($wizard, 'language');

        return $back('server', 'installer.error.preflight_failed');
    }

    $gate = installerSecurityGate($root);
    $wizard['security'] = ['gate' => $gate['gate'], 'inside' => $gate['inside'], 'result' => $gate['result'], 'at' => $now];
    if ($gate['gate'] === 'throttled') {
        return $back('security', 'installer.error.exposure_throttled');
    }
    if ($gate['gate'] === 'block_exposed') {
        return $back('security', 'installer.error.exposure_open');
    }
    if ($gate['gate'] === 'block_unknown') {
        return $back('security', 'installer.error.exposure_unknown');
    }

    if (!is_writable($root . '/app/config')) {
        return $back('server', 'installer.error.config_not_writable');
    }

    // One installation at a time: a refresh or a second tab must not run migrations or write config.php twice.
    $lock = @fopen($root . '/storage/install.lock', 'c');
    if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
        return $back('security', 'installer.error.install_in_progress');
    }

    try {
        $configPath = $root . '/app/config/config.php';
        if (is_file($configPath)) {
            /** @var array<string,mixed> $existing */
            $existing = require $configPath;
            if (installerLockState($existing) !== 'open') {
                return $back('security', 'installer.error.already_installed');
            }
        }

        // From the path the buyer used (see installerSelfUrl()), not SCRIPT_NAME: behind the root .htaccess rewrite
        // SCRIPT_NAME is /public/migrate-web.php, which would put "/public" into every link the app builds. The scheme
        // follows a TLS-terminating proxy (see InstallerWizard::appUrl()).
        $appUrl = InstallerWizard::appUrl(
            (string) ($_SERVER['HTTP_HOST'] ?? ''),
            installerSelfUrl(),
            \App\Lib\SecurityHeaders::isHttps()
        );

        $result = installerCommit($wizard, $root, $appUrl, installerIsDevBypass());
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }

    if (!$result['ok']) {
        [$key, $params] = $result['error'] ?? ['installer.error.migration_failed', ['message' => '']];

        return $back($result['failedStep'] ?? 'security', $key, $params);
    }

    // The encryption key is deliberately NOT kept: the buyer confirmed it on the key step, and a copy in a session
    // file would sit on disk. Only what the finish page needs, for a few minutes.
    $_SESSION['install_result'] = [
        'at' => $now,
        'cron_token' => (string) $result['config']['CRON_TOKEN'],
        'app_url' => (string) $result['config']['APP_URL'],
        'root' => $root,
        'lang' => (string) $wizard['lang'],
    ];
    $wizard = InstallerWizard::scrub($wizard);
    $wizard['step'] = 'security';

    return ['errors' => [], 'done' => true];
}

/**
 * The key file offered on the key step. Only the key of the wizard run in progress; after the installation the key is
 * no longer kept anywhere the installer can read it.
 *
 * @param array<string,mixed> $wizard
 */
function installerSendKeyDownload(array $wizard): void
{
    $key = is_string($wizard['key'] ?? null) ? $wizard['key'] : '';

    if ($key === '') {
        http_response_code(404);
        echo 'Not found.';

        return;
    }

    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="marblesend-encryption-key.txt"');
    header('X-Content-Type-Options: nosniff');
    echo "MarbleSend encryption key\n\n" . $key . "\n";
}

// --- Rendering --------------------------------------------------------------

/**
 * @param array<string,mixed> $wizard
 * @param list<array{0:string, 1:array<string,string>}> $errors
 */
function installerRenderStep(array $wizard, array $errors, string $root): void
{
    $step = (string) $wizard['step'];
    if (!InstallerWizard::canEnter($wizard, $step)) {
        $step = InstallerWizard::firstIncompleteStep($wizard);
    }

    $errorHtml = '';
    if ($errors !== []) {
        $items = '';
        foreach ($errors as [$key, $params]) {
            $items .= '<li>' . h(__((string) $key, (array) $params)) . '</li>';
        }
        $errorHtml = '<ul class="inst-notice inst-notice-bad" role="alert">' . $items . '</ul>';
    }

    $csrf = h((string) $wizard['csrf']);
    $form = static fn (string $inner): string => '<form method="post" action="' . h(installerSelfUrl()) . '" class="inst-form" autocomplete="off">'
        . '<input type="hidden" name="setup" value="1"><input type="hidden" name="step" value="' . h($step) . '">'
        . '<input type="hidden" name="csrf" value="' . $csrf . '">' . $inner . '</form>';

    $buttons = static function (bool $back, string $primaryLabel, string $primaryAction = 'next', bool $disabled = false, string $extra = ''): string {
        $b = $back ? '<button type="submit" name="action" value="back" class="inst-btn inst-btn-ghost" formnovalidate>' . h(__('installer.nav.back')) . '</button>' : '<span></span>';

        return '<div class="inst-footer">' . $b . '<span class="inst-footer-end">' . $extra
            . '<button type="submit" name="action" value="' . h($primaryAction) . '" class="inst-btn inst-btn-primary"' . ($disabled ? ' disabled' : '')
            . ($primaryAction === 'install' ? ' data-busy="' . h(__('installer.install.busy')) . '"' : '') . '>' . h($primaryLabel) . '</button></span></div>';
    };

    $field = static function (string $name, string $labelKey, string $value = '', string $type = 'text', string $extra = ''): string {
        return '<label class="inst-field"><span>' . h(__($labelKey)) . '</span>'
            . '<input type="' . h($type) . '" name="' . h($name) . '" value="' . h($value) . '" ' . $extra . '></label>';
    };

    $body = '';
    $heading = '';
    $intro = '';

    switch ($step) {
        case 'language':
            $heading = __('installer.step1.heading');
            $options = '';
            foreach (\App\Lib\I18n::SUPPORTED_LANGUAGES as $locale => $meta) {
                $selected = $locale === ($wizard['lang'] ?? 'en') ? ' selected' : '';
                $options .= '<option value="' . h((string) $locale) . '"' . $selected . '>' . h($meta['autonym'] . ' (' . $meta['name'] . ')') . '</option>';
            }
            $body = $form('<label class="inst-field"><span>' . h(__('installer.step1.language_label')) . '</span><select name="lang">' . $options . '</select></label>'
                . $buttons(false, __('installer.step1.continue')));
            break;

        case 'server':
            $pre = installerPreflight($root);
            $heading = __('installer.server.heading');
            $intro = __('installer.server.intro');
            $s = $pre['summary'];
            $summary = $s['fail'] + $s['warn'] + $s['unknown'] === 0
                ? '<div class="inst-notice inst-notice-ok">' . h(__('installer.server.all_ok')) . '</div>'
                : '<div class="inst-notice ' . ($s['fail'] > 0 ? 'inst-notice-bad' : 'inst-notice-warn') . '">'
                    . h(__('installer.server.summary', ['fail' => (string) $s['fail'], 'warn' => (string) $s['warn'], 'unknown' => (string) $s['unknown']])) . '</div>';
            $rows = '';
            foreach ($pre['checks'] as $c) {
                $rows .= '<li class="inst-check inst-check-' . h($c['status']) . '"><span class="inst-pill inst-pill-' . h($c['status']) . '">' . h(__('installer.status.' . $c['status'])) . '</span>'
                    . '<div class="inst-check-text"><strong>' . h(__('installer.check.' . $c['id'] . '.title')) . '</strong>'
                    . '<span>' . h(__($c['message'], $c['params'])) . '</span></div></li>';
            }
            $body = $form($summary . '<ul class="inst-checks">' . $rows . '</ul>'
                . $buttons(true, __('installer.step1.continue'), 'next', !$s['canContinue'], '<button type="submit" name="action" value="recheck" class="inst-btn inst-btn-ghost" formnovalidate>' . h(__('installer.nav.recheck')) . '</button>'));
            break;

        case 'license':
            // The Community files need no license: the field is optional and the text says so.
            $community = \App\Lib\Edition::installed() === \App\Lib\Edition::COMMUNITY;
            $heading = __($community ? 'installer.license.heading_community' : 'installer.license.heading');
            $intro = __($community ? 'installer.license.intro_community' : 'installer.license.intro');
            $inner = installerIsDevBypass()
                ? '<p class="inst-notice inst-notice-warn">' . h(__('installer.step2.dev_bypass_notice')) . '</p>'
                : $field('purchase_code', $community ? 'installer.step2.purchase_code_optional' : 'installer.step2.purchase_code', (string) $wizard['license'], 'text', 'maxlength="200" autocomplete="off" spellcheck="false"' . ($community ? '' : ' required'));
            $body = $form($inner . $buttons(true, __('installer.step1.continue')));
            break;

        case 'database':
            $heading = __('installer.database.heading');
            $intro = __('installer.database.intro');
            $db = (array) $wizard['db'];
            $body = $form(
                $field('db_host', 'installer.step2.db_host', (string) $db['host'], 'text', 'required')
                . $field('db_name', 'installer.step2.db_name', (string) $db['name'], 'text', 'required')
                . $field('db_user', 'installer.step2.db_user', (string) $db['user'], 'text', 'required')
                . $field('db_pass', 'installer.step2.db_pass', '', 'password', 'autocomplete="new-password"')
                . $buttons(true, __('installer.database.test_and_continue')),
            );
            break;

        case 'admin':
            $heading = __('installer.admin.heading');
            $intro = __('installer.admin.intro');
            $admin = (array) $wizard['admin'];
            $tzCurrent = (string) ($admin['timezone'] ?? 'UTC');
            $tzOptions = '';
            foreach (\DateTimeZone::listIdentifiers() as $tz) {
                $tzOptions .= '<option value="' . h($tz) . '"' . ($tz === $tzCurrent ? ' selected' : '') . '>' . h($tz) . '</option>';
            }
            $body = $form(
                $field('admin_email', 'installer.step2.admin_email', (string) $admin['email'], 'email', 'required')
                . $field('admin_password', 'installer.step2.admin_password', '', 'password', 'minlength="12" autocomplete="new-password"')
                . $field('admin_password_confirm', 'installer.step2.admin_password_confirm', '', 'password', 'minlength="12" autocomplete="new-password"')
                . '<label class="inst-field"><span>' . h(__('installer.step2.timezone')) . '</span><select name="timezone">' . $tzOptions . '</select></label>'
                . $buttons(true, __('installer.step1.continue')),
            );
            break;

        case 'key':
            // Generated now (and kept) so the buyer sees the key BEFORE anything is installed.
            if (!is_string($wizard['key']) || $wizard['key'] === '') {
                $_SESSION['install_wizard']['key'] = InstallerWizard::generateKey();
                $wizard['key'] = $_SESSION['install_wizard']['key'];
            }
            $heading = __('installer.success.key_heading');
            $intro = __('installer.success.key_warning');
            $body = $form(
                '<div class="inst-key"><input type="text" readonly value="' . h((string) $wizard['key']) . '" dir="ltr" id="inst-key" aria-label="' . h(__('installer.success.key_heading')) . '">'
                . '<button type="button" class="inst-btn inst-btn-ghost" data-copy="#inst-key" data-copied="' . h(__('installer.key.copied')) . '">' . h(__('installer.key.copy')) . '</button>'
                . '<a class="inst-btn inst-btn-ghost" href="' . h(installerSelfUrl() . '&download=key') . '">' . h(__('installer.key.download')) . '</a></div>'
                . '<label class="inst-check-confirm"><input type="checkbox" name="key_saved" value="1" data-gate="#inst-key-next"><span>' . h(__('installer.key.confirm')) . '</span></label>'
                . str_replace('class="inst-btn inst-btn-primary"', 'class="inst-btn inst-btn-primary" id="inst-key-next"', $buttons(true, __('installer.step1.continue'))),
            );
            break;

        case 'security':
            $heading = __('installer.security.heading');
            $intro = __('installer.security.intro');
            $sec = is_array($wizard['security'] ?? null) ? $wizard['security'] : null;
            $inside = ExposureSelfTest::layout(realpath($root . '/app') ?: $root . '/app', $_SERVER)['inside'];
            if (!$inside) {
                $status = '<div class="inst-notice inst-notice-ok">' . h(__('installer.security.safe_layout')) . '</div>';
                $canInstall = true;
                $primary = $buttons(true, __('installer.step2.submit'), 'install');
            } else {
                $canInstall = $sec !== null && ($sec['gate'] ?? '') === 'pass';
                if ($sec === null) {
                    $status = '<div class="inst-notice inst-notice-warn">' . h(__('installer.security.not_run')) . '</div>';
                } elseif ($sec['gate'] === 'pass') {
                    $status = '<div class="inst-notice inst-notice-ok">' . h(__('installer.security.safe_tested')) . '</div>';
                } else {
                    $msg = ['block_exposed' => 'installer.error.exposure_open', 'block_unknown' => 'installer.error.exposure_unknown', 'throttled' => 'installer.error.exposure_throttled'][(string) $sec['gate']] ?? 'installer.error.exposure_unknown';
                    $status = '<div class="inst-notice inst-notice-bad">' . h(__($msg)) . '</div>';
                }
                $check = '<button type="submit" name="action" value="check" class="inst-btn inst-btn-ghost" formnovalidate>' . h(__($sec === null ? 'installer.security.run' : 'installer.nav.recheck')) . '</button>';
                $primary = $buttons(true, __('installer.step2.submit'), 'install', !$canInstall, $check);
            }
            $body = $form($status . $primary);
            break;
    }

    installerRenderPage(__('installer.title'), installerCard($heading, $intro, $errorHtml . $body), $step);
}

/**
 * The one screen shown before the wizard when a setup token is configured. The token itself is never echoed back.
 *
 * @param list<array{0:string,1:array<string,mixed>}> $errors
 */
function installerRenderTokenForm(string $csrf, array $errors): void
{
    $errorHtml = '';
    foreach ($errors as [$key, $params]) {
        $errorHtml .= '<li>' . h(__((string) $key, (array) $params)) . '</li>';
    }
    if ($errorHtml !== '') {
        $errorHtml = '<ul class="inst-notice inst-notice-bad" role="alert">' . $errorHtml . '</ul>';
    }

    $body = $errorHtml . '<form method="post" action="' . h(installerSelfUrl()) . '" class="inst-form" autocomplete="off">'
        . '<input type="hidden" name="setup" value="1"><input type="hidden" name="step" value="setup_token">'
        . '<input type="hidden" name="csrf" value="' . h($csrf) . '">'
        . '<label class="inst-field"><span>' . h(__('installer.token.label')) . '</span>'
        . '<input type="password" name="setup_token" required autofocus autocomplete="off" spellcheck="false"></label>'
        . '<div class="inst-footer"><span></span><span class="inst-footer-end"><button type="submit" class="inst-btn inst-btn-primary">'
        . h(__('installer.token.continue')) . '</button></span></div></form>';

    installerRenderPage(
        __('installer.title'),
        installerCard(__('installer.token.heading'), __('installer.token.intro', ['variable' => InstallerWizard::SETUP_TOKEN_ENV]), $body),
        'language',
    );
}

function installerCard(string $heading, string $intro, string $bodyHtml): string
{
    return '<section class="inst-card"><h1>' . h($heading) . '</h1>'
        . ($intro !== '' ? '<p class="inst-intro">' . h($intro) . '</p>' : '') . $bodyHtml . '</section>';
}

/**
 * @param array<string,string> $result
 */
function installerRenderDone(array $result): void
{
    if (isset($result['lang']) && $result['lang'] !== '') {
        \App\Lib\I18n::init($result['lang']);
    }

    $candidates = InstallerCron::candidates(PHP_BINARY, php_ini_loaded_file() ?: null, PHP_VERSION);
    $cron = InstallerCron::line((string) $result['root'], InstallerCron::detect($candidates), InstallerCron::bestGuess($candidates));
    $fallback = InstallerCron::fallbackUrl((string) $result['app_url'], (string) $result['cron_token']);

    $html = '<section class="inst-card"><h1 class="inst-ok">' . h(__('installer.success.heading')) . '</h1>'
        . '<p class="inst-intro">' . h(__('installer.success.body')) . '</p>'
        . '<h2>' . h(__('installer.done.cron_heading')) . '</h2><p class="inst-intro">' . h(__('installer.done.cron_intro')) . '</p>'
        . '<div class="inst-key"><input type="text" readonly value="' . h($cron['line']) . '" dir="ltr" id="inst-cron" aria-label="' . h(__('installer.done.cron_heading')) . '">'
        . '<button type="button" class="inst-btn inst-btn-ghost" data-copy="#inst-cron" data-copied="' . h(__('installer.key.copied')) . '">' . h(__('installer.key.copy')) . '</button></div>'
        . ($cron['detected'] ? '' : '<p class="inst-note">' . h(__('installer.done.cron_php_note')) . '</p>')
        . '<p class="inst-note">' . h(__('installer.done.cron_fallback')) . '</p>'
        . '<div class="inst-key"><input type="text" readonly value="' . h($fallback) . '" dir="ltr" id="inst-cron-url"></div>'
        . '<p class="inst-note">' . h(__('installer.done.cron_check')) . '</p>'
        . '<div class="inst-footer"><span></span><a class="inst-btn inst-btn-primary" href="' . h(Url::to('/login')) . '">' . h(__('installer.success.go_to_login')) . '</a></div></section>';

    installerRenderPage(__('installer.title'), $html, 'done');
}

/**
 * Stepper + page shell. $current is a wizard step id or 'done'.
 */
function installerRenderPage(string $title, string $bodyHtml, string $current): void
{
    $dir = \App\Lib\I18n::isRtl() ? 'rtl' : 'ltr';
    $locale = h(\App\Lib\I18n::locale());
    $cspMeta = \App\Lib\SecurityHeaders::metaTag();
    $css = h(Url::asset('/assets/installer.css'));
    $js = h(Url::asset('/assets/installer.js'));

    $steps = [...InstallerWizard::STEPS, 'done'];
    $index = array_search($current, $steps, true);
    $index = $index === false ? 0 : $index;
    $items = '';
    foreach ($steps as $i => $name) {
        $state = $i < $index ? 'done' : ($i === $index ? 'current' : 'todo');
        $label = $name === 'done' ? __('installer.stepper.finish') : __('installer.stepper.' . $name);
        $items .= '<li class="inst-step inst-step-' . $state . '"' . ($state === 'current' ? ' aria-current="step"' : '') . '>'
            . '<span class="inst-step-dot">' . ($state === 'done' ? '✓' : (string) ($i + 1)) . '</span><span class="inst-step-label">' . h($label) . '</span></li>';
    }
    $counter = h(__('installer.step.counter', ['current' => (string) ($index + 1), 'total' => (string) count($steps)]));
    $safeTitle = h($title);

    echo <<<HTML
        <!DOCTYPE html>
        <html lang="{$locale}" dir="{$dir}">
        <head>
            <meta charset="utf-8">
            {$cspMeta}
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <meta name="robots" content="noindex, nofollow">
            <title>{$safeTitle}</title>
            <link rel="stylesheet" href="{$css}">
        </head>
        <body class="inst-body">
            <header class="inst-header"><span class="inst-brand">MarbleSend</span><span class="inst-counter">{$counter}</span></header>
            <ol class="inst-stepper">{$items}</ol>
            <main class="inst-main">{$bodyHtml}</main>
            <script src="{$js}" defer></script>
        </body>
        </html>
        HTML;
}
