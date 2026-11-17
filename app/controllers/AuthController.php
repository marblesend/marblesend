<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\ClientIp;
use App\Lib\Json;
use App\Lib\ProHooks;
use App\Lib\Url;
use App\Services\PasskeyService;
use App\Services\PasswordResetService;

final class AuthController
{
    /**
     * @param array<string,string> $params
     */
    public function showLogin(array $params): void
    {
        if (isset($_SESSION['admin_email'])) {
            header('Location: ' . Url::to('/dashboard'));

            return;
        }

        Auth::cancelPending2fa(); // "Back to sign in" from the 2FA step lands here

        $csrf = Auth::csrfToken();
        $error = $_SESSION['flash_login_error'] ?? null;
        $notice = $_SESSION['flash_login_notice'] ?? null;
        unset($_SESSION['flash_login_error'], $_SESSION['flash_login_notice']);
        $hasPasskeys = ProHooks::passkeyLoginAvailable();

        require __DIR__ . '/../views/login.php';
    }

    /**
     * "Forgot password?": the request screen. It never says whether the address was right.
     *
     * @param array<string,string> $params
     */
    public function showForgot(array $params): void
    {
        if (isset($_SESSION['admin_email'])) {
            header('Location: ' . Url::to('/dashboard'));

            return;
        }

        $csrf = Auth::csrfToken();
        $status = $_SESSION['flash_forgot_status'] ?? null;
        unset($_SESSION['flash_forgot_status']);

        require __DIR__ . '/../views/login_forgot.php';
    }

    /**
     * @param array<string,string> $params
     */
    public function submitForgot(array $params): void
    {
        if (!Auth::verifyCsrf((string) ($_POST['csrf'] ?? ''))) {
            http_response_code(400);
            echo 'Invalid request. Go back and try again.';

            return;
        }

        $result = PasswordResetService::request(trim((string) ($_POST['email'] ?? '')), ClientIp::get());

        // One answer for every outcome except "too many requests", which says nothing about the address.
        $_SESSION['flash_forgot_status'] = $result['status'] === 'throttled' ? 'throttled' : 'sent';
        header('Location: ' . Url::to('/login/forgot'));
    }

    /**
     * The link from the email. Opening it only shows the form; changing the password is the POST below.
     *
     * @param array<string,string> $params
     */
    public function showReset(array $params): void
    {
        if (isset($_SESSION['admin_email'])) {
            header('Location: ' . Url::to('/dashboard'));

            return;
        }

        $this->resetPageHeaders();
        $token = (string) ($_GET['token'] ?? '');
        $valid = PasswordResetService::preview($token)['ok'];
        $csrf = Auth::csrfToken();
        $error = null;

        require __DIR__ . '/../views/login_reset.php';
    }

    /**
     * @param array<string,string> $params
     */
    public function submitReset(array $params): void
    {
        if (!Auth::verifyCsrf((string) ($_POST['csrf'] ?? ''))) {
            http_response_code(400);
            echo 'Invalid request. Go back and try again.';

            return;
        }

        $this->resetPageHeaders();
        $token = (string) ($_POST['token'] ?? '');
        $result = PasswordResetService::consume($token, (string) ($_POST['password'] ?? ''), (string) ($_POST['password_confirm'] ?? ''));

        if ($result['ok']) {
            // No automatic sign-in: the new password (and the second factor, if any) is used at the normal login.
            $_SESSION['flash_login_notice'] = __('auth.login.reset_done');
            header('Location: ' . Url::to('/login'));

            return;
        }

        $code = $result['error'] ?? 'failed';
        $valid = $code !== 'invalid';
        $error = match ($code) {
            'mismatch' => __('auth.reset.error.mismatch'),
            'too_short' => __('auth.reset.error.too_short'),
            'invalid' => null,
            default => __('auth.reset.error.generic'),
        };
        $csrf = Auth::csrfToken();

        require __DIR__ . '/../views/login_reset.php';
    }

    /** The reset address carries a secret: keep it out of Referer headers and caches. */
    private function resetPageHeaders(): void
    {
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');
    }

    /**
     * @param array<string,string> $params
     */
    public function submitLogin(array $params): void
    {
        if (!Auth::verifyCsrf((string) ($_POST['csrf'] ?? ''))) {
            http_response_code(400);
            echo 'Invalid request. Go back and try again.';

            return;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $ip = ClientIp::get();

        $result = Auth::attemptLogin($email, $password, $ip);

        if ($result['success']) {
            header('Location: ' . Url::to('/dashboard'));

            return;
        }

        if (!empty($result['needs_2fa'])) {
            header('Location: ' . Url::to('/login/2fa'));

            return;
        }

        $_SESSION['flash_login_error'] = $result['error'];
        header('Location: ' . Url::to('/login'));
    }

    /**
     * @param array<string,string> $params
     */
    public function showTwoFactor(array $params): void
    {
        if (isset($_SESSION['admin_email'])) {
            header('Location: ' . Url::to('/dashboard'));

            return;
        }

        if (!Auth::hasPending2fa()) {
            header('Location: ' . Url::to('/login'));

            return;
        }

        $csrf = Auth::csrfToken();
        $error = $_SESSION['flash_2fa_error'] ?? null;
        unset($_SESSION['flash_2fa_error']);
        $hasPasskeys = ProHooks::passkeyLoginAvailable();

        require __DIR__ . '/../views/login_2fa.php';
    }

    /**
     * @param array<string,string> $params
     */
    public function submitTwoFactor(array $params): void
    {
        if (!Auth::verifyCsrf((string) ($_POST['csrf'] ?? ''))) {
            http_response_code(400);
            echo 'Invalid request. Go back and try again.';

            return;
        }

        if (!Auth::hasPending2fa()) {
            $_SESSION['flash_login_error'] = __('auth.totp.error.expired');
            header('Location: ' . Url::to('/login'));

            return;
        }

        $result = Auth::verifyPending2fa((string) ($_POST['code'] ?? ''), ClientIp::get());

        if ($result['success']) {
            header('Location: ' . Url::to('/dashboard'));

            return;
        }

        if (!empty($result['expired'])) {
            $_SESSION['flash_login_error'] = $result['error'] ?? '';
            header('Location: ' . Url::to('/login'));

            return;
        }

        $_SESSION['flash_2fa_error'] = $result['error'] ?? '';
        header('Location: ' . Url::to('/login/2fa'));
    }

    /**
     * @param array<string,string> $params
     */
    public function logout(array $params): void
    {
        if (Auth::verifyCsrf((string) ($_POST['csrf'] ?? ''))) {
            Auth::logout();
        }

        header('Location: ' . Url::to('/login'));
    }

    /**
     * @param array<string,string> $params
     */
    public function redirectRoot(array $params): void
    {
        header('Location: ' . Url::to(isset($_SESSION['admin_email']) ? '/dashboard' : '/login'));
    }

    /**
     * POST /api/auth/passkey-options
     *
     * @param array<string,string> $params
     */
    public function passkeyOptions(array $params): void
    {
        try {
            $options = PasskeyService::prepareAuthenticationOptions();
            Json::success($options);
        } catch (\Throwable $e) {
            error_log('[passkey] options failed: ' . $e::class . ': ' . $e->getMessage());
            Json::error(__('auth.passkey_failed'), 'PASSKEY_OPTIONS_FAILED', [], 400);
        }
    }

    /**
     * POST /api/auth/passkey-verify
     *
     * @param array<string,string> $params
     */
    public function passkeyVerify(array $params): void
    {
        $ip = ClientIp::get();
        // Before any decoding or verification work: a locked address costs nothing.
        if (Auth::passkeyThrottleLocked($ip)) {
            Json::error(__('auth.passkey_failed'), 'RATE_LIMITED', [], 429);
        }

        $raw = Json::readBody(65536);
        $body = null;
        if ($raw !== null) {
            try {
                $body = Json::decode($raw);
            } catch (\JsonException) {
                $body = null;
            }
        }
        if (!is_array($body)) {
            Auth::recordPasskeyFailure($ip);
            Json::error(__('auth.passkey_failed'), 'INVALID_PAYLOAD', [], 400);
        }

        try {
            PasskeyService::verifyLoginAssertion($body);
            $admin = Auth::getAdminUser();
            if ($admin === null) {
                throw new \RuntimeException('Admin user not configured');
            }

            Auth::completePasskeyLogin($admin);

            Json::success([
                'success' => true,
                'redirect' => Url::to('/dashboard'),
            ]);
        } catch (\Throwable $e) {
            // The exact reason (challenge, origin, signature, counter, unknown key) is for the log, never for the caller.
            Auth::recordPasskeyFailure($ip);
            error_log('[passkey] login rejected: ' . $e::class . ': ' . $e->getMessage());
            Json::error(__('auth.passkey_failed'), 'PASSKEY_AUTH_FAILED', [], 401);
        }
    }
}
