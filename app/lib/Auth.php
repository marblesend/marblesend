<?php

declare(strict_types=1);

namespace App\Lib;

use PDO;

/**
 * Session/auth for the single admin account. Admin credentials live
 * in cm_settings['admin_user'] ({email, password_hash}) — there is no
 * separate admins table (single-tenant, single-admin app).
 *
 * Login throttle state also lives in cm_settings (new keys), keyed
 * by a hash of the account email / client IP so account and IP throttles
 * are tracked and enforced independently, matching the login-throttle rules ("5x within
 * 15 min per account" + "per-IP rate limit also active" are two separate
 * limits, not merged).
 */
final class Auth
{
    private const THROTTLE_WINDOW_SEC = 900; // 15 minutes
    private const THROTTLE_MAX_FAILS = 5;
    // Account-wide ceiling across ALL source IPs. Much higher than the
    // per-IP / per-(account+IP) limit so one attacker cannot lock the admin
    // out by hammering the login from a single address.
    private const ACCOUNT_MAX_FAILS = 50;
    private const SESSION_IDLE_SEC = 7200;      // 2 h without activity
    private const SESSION_ABSOLUTE_SEC = 43200; // 12 h since login
    private const SESSION_VERSION_RECHECK_SEC = 60;
    private const PENDING_2FA_TTL_SEC = 300;
    private const TOTP_ACCOUNT_MAX_FAILS = 10;

    private static string $appEnv = 'local';

    /** @var array{id: int, name: string, scopes: string[]}|null the API key that authenticated this request, null for a session */
    private static ?array $apiKey = null;

    public static function configure(string $appEnv): void
    {
        self::$appEnv = $appEnv;
    }

    /**
     * Starts the admin session with hardened cookie params. `Secure` is
     * derived (HTTPS request OR APP_ENV=production) rather than hardcoded —
     * hardcoding it to true would silently drop the cookie under the
     * a plain-HTTP `php -S localhost:8080`.
     */
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || self::$appEnv === 'production';

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    /**
     * @return array{success: bool, error?: string, needs_2fa?: bool}
     */
    public static function attemptLogin(string $email, string $password, string $ip): array
    {
        $pdo = Db::pdo();
        $now = time();

        $acctKey = self::throttleKey('acct', strtolower($email));
        $pairKey = self::throttleKey('pair', strtolower($email) . '|' . $ip);
        $ipKey = self::throttleKey('ip', $ip);

        $acctState = self::readThrottleState($acctKey);
        $pairState = self::readThrottleState($pairKey);
        $ipState = self::readThrottleState($ipKey);

        // A demo has one login that everybody is told, so an account-wide lock would let any stranger shut every
        // visitor out; the per-address limits stay.
        $accountWide = !DemoMode::enabled();

        $decisions = [
            self::checkThrottle($accountWide ? $acctState : [], $now),
            self::checkThrottle($pairState, $now),
            self::checkThrottle($ipState, $now),
        ];

        if (in_array(true, array_column($decisions, 'locked'), true)) {
            $remainingSec = max(array_column($decisions, 'remainingSec'));
            $minutes = max(1, (int) ceil($remainingSec / 60));
            error_log(sprintf('[auth] login locked out for %d min (ip hash %s)', $minutes, substr(hash('sha256', $ip), 0, 12)));

            return ['success' => false, 'error' => __n('auth.login.error.locked_out', $minutes, ['count' => $minutes])];
        }

        $admin = self::readAdminUser($pdo);
        $valid = $admin !== null
            && hash_equals(strtolower((string) $admin['email']), strtolower($email))
            && password_verify($password, (string) $admin['password_hash']);

        if (!$valid) {
            $newStates = [
                'pair' => [$pairKey, self::recordFailure($pairState, $now)],
                'ip' => [$ipKey, self::recordFailure($ipState, $now)],
            ];
            if ($accountWide) {
                $newStates = ['account' => [$acctKey, self::recordFailure($acctState, $now, self::THROTTLE_WINDOW_SEC, self::ACCOUNT_MAX_FAILS)]] + $newStates;
            }

            foreach ($newStates as $scope => [$key, $state]) {
                self::writeThrottleState($key, $state);

                // Only the transition into "locked" raises an alert (a locked bucket returns early above, so any
                // locked state produced here is new). The email itself is sent later by the worker, never here.
                if ($state['locked_until'] !== null) {
                    \App\Services\AdminAlertService::markLockout($scope, $ip, $state['locked_until'] - $now);
                }
            }

            return ['success' => false, 'error' => __('auth.login.error.invalid_credentials')];
        }

        self::clearThrottleState($acctKey);
        self::clearThrottleState($pairKey);
        self::clearThrottleState($ipKey);

        if (\App\Services\TotpService::isEnabled()) {
            // Password alone is NOT a login. admin_email stays unset until the second factor passes; the pending
            // state is separate, short-lived and bound to the admin's current session_version.
            $_SESSION['pending_2fa'] = [
                'email' => (string) $admin['email'],
                'at' => $now,
                'sv' => (int) ($admin['session_version'] ?? 0),
            ];

            return ['success' => false, 'needs_2fa' => true];
        }

        return self::completeLogin($admin, $now);
    }

    /**
     * Second step of a 2FA login. Codes are throttled on their own buckets (account + IP) because a 6-digit code is
     * brute-forceable if attempts are free.
     *
     * @return array{success: bool, error?: string, expired?: bool}
     */
    public static function verifyPending2fa(string $code, string $ip): array
    {
        $pending = $_SESSION['pending_2fa'] ?? null;
        $now = time();

        if (!is_array($pending) || $now - (int) ($pending['at'] ?? 0) > self::PENDING_2FA_TTL_SEC) {
            unset($_SESSION['pending_2fa']);

            return ['success' => false, 'error' => __('auth.totp.error.expired'), 'expired' => true];
        }

        $admin = self::readAdminUser(Db::pdo());
        if ($admin === null || (int) ($admin['session_version'] ?? 0) !== (int) $pending['sv']
            || !hash_equals(strtolower((string) $admin['email']), strtolower((string) $pending['email']))) {
            unset($_SESSION['pending_2fa']);

            return ['success' => false, 'error' => __('auth.totp.error.expired'), 'expired' => true];
        }

        $acctKey = self::throttleKey('totp_acct', strtolower((string) $admin['email']));
        $ipKey = self::throttleKey('totp_ip', $ip);
        $acctState = self::readThrottleState($acctKey);
        $ipState = self::readThrottleState($ipKey);
        $decisions = [self::checkThrottle($acctState, $now), self::checkThrottle($ipState, $now)];

        if (in_array(true, array_column($decisions, 'locked'), true)) {
            $minutes = max(1, (int) ceil(max(array_column($decisions, 'remainingSec')) / 60));

            return ['success' => false, 'error' => __n('auth.login.error.locked_out', $minutes, ['count' => $minutes])];
        }

        if (!\App\Services\TotpService::verifyCode($code, $now)) {
            $newStates = [
                'totp' => [$acctKey, self::recordFailure($acctState, $now, self::THROTTLE_WINDOW_SEC, self::TOTP_ACCOUNT_MAX_FAILS)],
                'ip' => [$ipKey, self::recordFailure($ipState, $now)],
            ];
            foreach ($newStates as $scope => [$key, $state]) {
                self::writeThrottleState($key, $state);
                if ($state['locked_until'] !== null) {
                    \App\Services\AdminAlertService::markLockout($scope, $ip, $state['locked_until'] - $now);
                }
            }

            return ['success' => false, 'error' => __('auth.totp.error.invalid')];
        }

        self::clearThrottleState($acctKey);
        self::clearThrottleState($ipKey);

        return self::completeLogin($admin, $now);
    }

    public static function hasPending2fa(): bool
    {
        $pending = $_SESSION['pending_2fa'] ?? null;

        return is_array($pending) && time() - (int) ($pending['at'] ?? 0) <= self::PENDING_2FA_TTL_SEC;
    }

    public static function cancelPending2fa(): void
    {
        unset($_SESSION['pending_2fa']);
    }

    /**
     * Ends every OTHER admin session (and re-keys this one) — used when 2FA is switched on or off, so a session
     * that existed before the change cannot outlive it.
     */
    public static function invalidateOtherSessions(): void
    {
        $pdo = Db::pdo();
        $admin = self::readAdminUser($pdo);
        if ($admin === null) {
            return;
        }

        $admin['session_version'] = (int) ($admin['session_version'] ?? 0) + 1;
        $pdo->prepare("UPDATE cm_settings SET `value` = :value WHERE `key` = 'admin_user'")->execute(['value' => Json::encode($admin)]);
        self::rotateSessionAfterPasswordChange((int) $admin['session_version']);
    }

    /**
     * @param array{email: string, password_hash: string, session_version?: int} $admin
     * @return array{success: bool}
     */
    private static function completeLogin(array $admin, int $now): array
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        unset($_SESSION['pending_2fa']);
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        $_SESSION['login_at'] = $now;
        $_SESSION['last_seen'] = $now;
        $_SESSION['sv'] = (int) ($admin['session_version'] ?? 0);
        $_SESSION['sv_checked_at'] = $now;

        return ['success' => true];
    }

    /**
     * @param array{email: string, password_hash: string, session_version?: int} $admin
     * @return array{success: bool}
     */
    public static function completePasskeyLogin(array $admin, ?int $now = null): array
    {
        self::startSession();
        $now ??= time();
        $ip = ClientIp::get();
        // The SAME buckets attemptLogin() uses ('acct', 'pair', 'ip'); the keys cleared here used to be ones nothing wrote.
        self::clearThrottleState(self::throttleKey('acct', strtolower((string) $admin['email'])));
        self::clearThrottleState(self::throttleKey('pair', strtolower((string) $admin['email']) . '|' . $ip));
        self::clearThrottleState(self::throttleKey('ip', $ip));

        return self::completeLogin($admin, $now);
    }

    /**
     * Passkey attempts count in the per-address bucket of the password login, so the two methods cannot be used to
     * multiply the number of guesses.
     */
    public static function passkeyThrottleLocked(string $ip, ?int $now = null): bool
    {
        return (bool) (self::checkThrottle(self::readThrottleState(self::throttleKey('ip', $ip)), $now ?? time())['locked']);
    }

    public static function recordPasskeyFailure(string $ip, ?int $now = null): void
    {
        $now ??= time();
        $key = self::throttleKey('ip', $ip);
        $state = self::recordFailure(self::readThrottleState($key), $now);
        self::writeThrottleState($key, $state);
        if ($state['locked_until'] !== null) {
            \App\Services\AdminAlertService::markLockout('ip', $ip, $state['locked_until'] - $now);
        }
    }

    /**
     * True when the administrator signed in within the last $maxAgeSec seconds. Adding or removing a sign-in method is
     * the step an attacker with a hijacked session would take to keep access, so it asks for a fresh login.
     */
    public static function recentlyAuthenticated(int $maxAgeSec = 600): bool
    {
        $at = (int) ($_SESSION['login_at'] ?? 0);

        return $at > 0 && time() - $at <= $maxAgeSec;
    }

    /**
     * Read the configured admin user.
     *
     * @return array{email: string, password_hash: string, session_version?: int}|null
     */
    public static function getAdminUser(): ?array
    {
        return self::readAdminUser(Db::pdo());
    }

    public static function checkSession(): bool
    {
        if (!isset($_SESSION['admin_email'])) {
            return false;
        }

        // Sessions created before timeouts/versioning existed carry no
        // login_at; they are still valid (a session id cannot be forged).
        if (!isset($_SESSION['login_at'])) {
            return true;
        }

        $now = time();
        $lastSeen = (int) ($_SESSION['last_seen'] ?? $_SESSION['login_at']);

        if ($now - $lastSeen > self::SESSION_IDLE_SEC || $now - (int) $_SESSION['login_at'] > self::SESSION_ABSOLUTE_SEC) {
            self::dropAdminSession();

            return false;
        }

        // A password change bumps session_version, which ends every other
        // session. Checked against the DB at most once a minute per session.
        if ($now - (int) ($_SESSION['sv_checked_at'] ?? 0) >= self::SESSION_VERSION_RECHECK_SEC) {
            if (self::currentSessionVersion() !== (int) ($_SESSION['sv'] ?? 0)) {
                self::dropAdminSession();

                return false;
            }

            $_SESSION['sv_checked_at'] = $now;
        }

        $_SESSION['last_seen'] = $now;

        return true;
    }

    /**
     * Called after a password change: ends every other session of the admin
     * and re-keys the current one.
     */
    public static function rotateSessionAfterPasswordChange(int $newVersion): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        $_SESSION['sv'] = $newVersion;
        $_SESSION['sv_checked_at'] = time();
    }

    private static function dropAdminSession(): void
    {
        unset($_SESSION['admin_email'], $_SESSION['login_at'], $_SESSION['last_seen'], $_SESSION['sv'], $_SESSION['sv_checked_at']);
    }

    private static function currentSessionVersion(): int
    {
        try {
            $admin = self::readAdminUser(Db::pdo());

            return (int) ($admin['session_version'] ?? 0);
        } catch (\Throwable) {
            return -1; // fail closed: cannot prove the session is current
        }
    }

    public static function requireSession(): void
    {
        if (!self::checkSession()) {
            header('Location: ' . Url::to('/login'));
            exit;
        }
    }

    public static function getBearerToken(): ?string
    {
        $header = null;
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $header = trim((string) $_SERVER['HTTP_AUTHORIZATION']);
        } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $header = trim((string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
        } elseif (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            if (isset($headers['Authorization'])) {
                $header = trim((string) $headers['Authorization']);
            } elseif (isset($headers['authorization'])) {
                $header = trim((string) $headers['authorization']);
            }
        }

        if ($header !== null && preg_match('/^Bearer\s+(ms_live_[a-zA-Z0-9]+)$/i', $header, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    /**
     * @return array{id: int, name: string, scopes: string[]}
     */
    public static function requireApiKey(?string $requiredScope = null): array
    {
        self::$apiKey = null;
        $token = self::getBearerToken();
        if ($token === null) {
            Json::error('Unauthorized', 'UNAUTHORIZED', [], 401);
        }

        $authResult = (new \App\Services\ApiKeyService())->authenticate($token, $requiredScope);
        if (!$authResult['authenticated']) {
            Json::error('Invalid API Key', 'UNAUTHORIZED', [], 401);
        }

        if (!empty($authResult['forbidden'])) {
            Json::error('Forbidden: insufficient scope', 'FORBIDDEN', ['required_scope' => $requiredScope], 403);
        }

        self::$apiKey = $authResult['key'] ?? ['id' => 0, 'name' => '', 'scopes' => []];

        return self::$apiKey;
    }

    /**
     * Whether the CURRENT request may use $scope: an administrator signed in with a session always may; a request
     * authenticated by an API key only if the key carries the scope. For actions inside a route that is open to every
     * key but needs more for one of its options (for example previewing with a real contact).
     */
    public static function callerHasScope(string $scope): bool
    {
        return self::$apiKey === null || in_array($scope, self::$apiKey['scopes'], true);
    }

    /**
     * @return array{id: int, name: string, scopes: string[]}|null
     */
    public static function requireApiOrSession(?string $requiredScope = null): ?array
    {
        if (self::checkSession()) {
            self::$apiKey = null;

            return null;
        }

        return self::requireApiKey($requiredScope);
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();
    }

    public static function csrfToken(): string
    {
        if (!isset($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf'];
    }

    public static function verifyCsrf(string $token): bool
    {
        // A logged-in browser session is always held to the session token; a
        // Bearer header must never relax that (it would only make a session
        // request skip CSRF). Bearer clients have no ambient cookie to abuse,
        // so a *valid* API key is the only case that bypasses it.
        if (!self::checkSession()) {
            $bearer = self::getBearerToken();
            if ($bearer !== null && (new \App\Services\ApiKeyService())->authenticate($bearer)['authenticated']) {
                return true;
            }
        }

        return isset($_SESSION['csrf']) && is_string($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    /**
     * Central CSRF gate, called by Router for every state-changing request
     * made with the admin session cookie (session() routes and the session
     * branch of api() routes). Token comes from X-CSRF-Token (apiFetch) or a
     * `csrf`/`_csrf` form field. Bearer-authenticated requests carry no
     * session and are not subject to it.
     */
    public static function enforceCsrf(string $method): void
    {
        if (in_array(strtoupper($method), ['GET', 'HEAD', 'OPTIONS'], true) || !self::checkSession()) {
            return;
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf'] ?? $_POST['_csrf'] ?? '';

        if (is_string($token) && self::verifyCsrf($token)) {
            return;
        }

        if (str_contains((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/api/')) {
            Json::error('Invalid CSRF token', 'FORBIDDEN', [], 403);
        }

        http_response_code(403);
        echo 'Invalid request. Go back and try again.';
        exit;
    }

    /**
     * Pure function, no time()/DB access — takes $now as a parameter so it
     * can be unit tested without sleeping or mocking global time.
     *
     * @param array{fails?: int, first_fail_at?: int, locked_until?: int|null} $state
     * @return array{locked: bool, remainingSec: int}
     */
    public static function checkThrottle(array $state, int $now, int $windowSec = self::THROTTLE_WINDOW_SEC, int $maxFails = self::THROTTLE_MAX_FAILS): array
    {
        $lockedUntil = $state['locked_until'] ?? null;

        if ($lockedUntil !== null && $now < $lockedUntil) {
            return ['locked' => true, 'remainingSec' => $lockedUntil - $now];
        }

        return ['locked' => false, 'remainingSec' => 0];
    }

    /**
     * Pure function, no time()/DB access.
     *
     * @param array{fails?: int, first_fail_at?: int, locked_until?: int|null} $state
     * @return array{fails: int, first_fail_at: int, locked_until: int|null}
     */
    public static function recordFailure(array $state, int $now, int $windowSec = self::THROTTLE_WINDOW_SEC, int $maxFails = self::THROTTLE_MAX_FAILS): array
    {
        $firstFailAt = $state['first_fail_at'] ?? null;
        $withinWindow = $firstFailAt !== null && ($now - $firstFailAt) < $windowSec;

        $fails = $withinWindow ? ($state['fails'] ?? 0) + 1 : 1;
        $firstFailAt = $withinWindow ? $firstFailAt : $now;
        $lockedUntil = $fails >= $maxFails ? $now + $windowSec : null;

        return ['fails' => $fails, 'first_fail_at' => $firstFailAt, 'locked_until' => $lockedUntil];
    }

    /**
     * cm_settings.key is VARCHAR(64) (migration 0008) — a full
     * sha256 hex digest (64 chars) plus any prefix would overflow it, so
     * this truncates to 32 hex chars (128 bits, still effectively
     * collision-proof for this low-stakes use: a collision would only ever
     * merge two throttle buckets, never a security bypass).
     */
    private static function throttleKey(string $kind, string $identifier): string
    {
        return "lt_{$kind}_" . substr(hash('sha256', $identifier), 0, 32);
    }

    /**
     * @return array{fails?: int, first_fail_at?: int, locked_until?: int|null}
     */
    private static function readThrottleState(string $key): array
    {
        /** @var array{fails?: int, first_fail_at?: int, locked_until?: int|null} */
        return RateLimiter::getState($key);
    }

    /**
     * @param array{fails: int, first_fail_at: int, locked_until: int|null} $state
     */
    private static function writeThrottleState(string $key, array $state): void
    {
        // Rows expire on their own (and are purged by the worker), so the
        // table never accumulates one permanent row per distinct IP.
        RateLimiter::putState($key, $state, self::THROTTLE_WINDOW_SEC * 2);
    }

    private static function clearThrottleState(string $key): void
    {
        RateLimiter::clear($key);
    }

    /**
     * @return array{email: string, password_hash: string, session_version?: int}|null
     */
    private static function readAdminUser(PDO $pdo): ?array
    {
        $stmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'admin_user'");
        $stmt->execute();
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        $decoded = Json::decode((string) $row['value']);

        return is_array($decoded) && isset($decoded['email'], $decoded['password_hash']) ? $decoded : null;
    }
}
