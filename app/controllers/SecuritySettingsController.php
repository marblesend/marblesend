<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Db;
use App\Lib\Json;
use App\Lib\RateLimiter;
use App\Services\PasskeyService;
use App\Services\TotpService;
use App\Services\TurnstileService;

/**
 * Settings → Account security: optional TOTP two-factor login and optional Turnstile on the public signup pages.
 * All routes are session-only; CSRF for the POSTs is enforced centrally in Router::dispatch().
 */
final class SecuritySettingsController
{
    private const MAX_ATTEMPTS = 10;
    private const ATTEMPT_WINDOW_SEC = 900;

    /**
     * GET /api/settings/2fa
     */
    public function twoFactorStatus(): void
    {
        Json::success(['enabled' => TotpService::isEnabled(), 'recovery_remaining' => TotpService::recoveryRemaining()]);
    }

    /**
     * POST /api/settings/2fa/setup — generates a pending secret (not active until confirmed).
     */
    public function twoFactorSetup(): void
    {
        if (TotpService::isEnabled()) {
            Json::error('Two-factor authentication is already enabled.', 'CONFLICT', [], 409);
        }

        Json::success(TotpService::beginSetup((string) ($_SESSION['admin_email'] ?? '')));
    }

    /**
     * POST /api/settings/2fa/enable {code}
     */
    public function twoFactorEnable(): void
    {
        $this->throttle();
        $input = $this->body();

        $codes = TotpService::confirmSetup((string) ($input['code'] ?? ''));
        if ($codes === null) {
            Json::error(__('settings.totp.error.invalid_code'), 'INVALID_CODE', [], 422);
        }

        // Sessions that existed before 2FA was switched on must not outlive the change.
        Auth::invalidateOtherSessions();
        Json::success(['enabled' => true, 'recovery_codes' => $codes]);
    }

    /**
     * POST /api/settings/2fa/disable {password, code}
     */
    public function twoFactorDisable(): void
    {
        $this->throttle();
        $input = $this->body();

        if (!$this->passwordMatches((string) ($input['password'] ?? ''))) {
            Json::error(__('settings.totp.error.bad_password'), 'BAD_PASSWORD', [], 422);
        }

        if (!TotpService::verifyCode((string) ($input['code'] ?? ''))) {
            Json::error(__('settings.totp.error.invalid_code'), 'INVALID_CODE', [], 422);
        }

        TotpService::disable();
        Auth::invalidateOtherSessions();
        Json::success(['enabled' => false]);
    }

    /**
     * POST /api/settings/2fa/recovery {code} — replaces all recovery codes (old ones stop working).
     */
    public function twoFactorRecovery(): void
    {
        $this->throttle();
        $input = $this->body();

        $codes = TotpService::regenerateRecovery((string) ($input['code'] ?? ''));
        if ($codes === null) {
            Json::error(__('settings.totp.error.invalid_code'), 'INVALID_CODE', [], 422);
        }

        Json::success(['recovery_codes' => $codes]);
    }

    /**
     * GET /api/settings/turnstile — never returns the secret key.
     */
    public function turnstileGet(): void
    {
        Json::success([
            'enabled' => TurnstileService::isEnabled(),
            'site_key' => TurnstileService::siteKey(),
            'has_secret' => TurnstileService::hasSecret(),
        ]);
    }

    /**
     * POST /api/settings/turnstile {site_key, secret_key} — both empty turns it off; empty secret keeps the stored one.
     */
    public function turnstileSave(): void
    {
        $input = $this->body();
        $siteKey = trim((string) ($input['site_key'] ?? ''));
        $secret = trim((string) ($input['secret_key'] ?? ''));

        if ($siteKey !== '' && preg_match('/^[0-9A-Za-z_-]{8,80}$/', $siteKey) !== 1) {
            Json::error('Invalid site key format.', 'VALIDATION_ERROR', ['field' => 'site_key'], 422);
        }
        if ($secret !== '' && preg_match('/^[0-9A-Za-z_-]{16,200}$/', $secret) !== 1) {
            Json::error('Invalid secret key format.', 'VALIDATION_ERROR', ['field' => 'secret_key'], 422);
        }
        if ($siteKey !== '' && $secret === '' && !TurnstileService::hasSecret()) {
            Json::error('A secret key is required.', 'VALIDATION_ERROR', ['field' => 'secret_key'], 422);
        }
        if ($siteKey === '' && $secret !== '') {
            Json::error('A site key is required.', 'VALIDATION_ERROR', ['field' => 'site_key'], 422);
        }

        TurnstileService::save($siteKey, $secret);
        $this->turnstileGet();
    }

    /**
     * @return array<string,mixed>
     */
    /**
     * GET /api/security/passkeys
     */
    public function passkeysList(): void
    {
        Json::success([
            'passkeys' => PasskeyService::listPasskeys(),
        ]);
    }

    /**
     * POST /api/security/passkeys/register-options
     */
    public function passkeyRegisterOptions(): void
    {
        $this->requireRecentLogin();
        $adminEmail = (string) ($_SESSION['admin_email'] ?? '');
        // The single admin record has no display name (email, password_hash, session_version only).
        $adminName = $adminEmail;

        try {
            $options = PasskeyService::prepareRegistrationOptions($adminEmail, $adminName);
            Json::success($options);
        } catch (\Throwable $e) {
            error_log('[passkey] registration options failed: ' . $e::class . ': ' . $e->getMessage());
            Json::error(__('common.error_generic'), 'REGISTRATION_OPTIONS_FAILED', [], 400);
        }
    }

    /**
     * POST /api/security/passkeys/register-verify
     */
    public function passkeyRegisterVerify(): void
    {
        $this->requireRecentLogin();
        $this->throttle();
        $input = $this->body();
        $name = (string) ($input['name'] ?? 'Security Key');

        try {
            $saved = PasskeyService::verifyAndSaveRegistration($input, $name);
            Json::success([
                'success' => true,
                'passkey' => $saved,
            ]);
        } catch (\Throwable $e) {
            error_log('[passkey] registration rejected: ' . $e::class . ': ' . $e->getMessage());
            // The one reason a person can act on: the key has no PIN / biometrics.
            $uv = $e instanceof \InvalidArgumentException && str_starts_with($e->getMessage(), 'User Verification');
            Json::error($uv ? __('settings.passkeys.error_uv') : __('common.error_generic'), 'PASSKEY_REGISTRATION_FAILED', [], 422);
        }
    }

    /**
     * DELETE /api/security/passkeys/:id
     *
     * @param array<string,string> $params
     */
    public function passkeyDelete(array $params): void
    {
        $this->requireRecentLogin();
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            Json::error('Invalid passkey ID.', 'INVALID_ID', [], 400);
        }

        $deleted = PasskeyService::deletePasskey($id);
        Json::success(['success' => $deleted]);
    }

    /**
     * @return array<string, mixed>
     */
    private function body(): array
    {
        $raw = Json::readBody(65536);
        $decoded = $raw === null ? null : json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /** Adding or removing a sign-in method needs a login from the last ten minutes (an attacker with a stolen session would plant a passkey). */
    private function requireRecentLogin(): void
    {
        if (!Auth::recentlyAuthenticated()) {
            Json::error(__('settings.passkeys.reauth_required'), 'REAUTH_REQUIRED', [], 403);
        }
    }

    private function throttle(): void
    {
        if (!RateLimiter::hit('sec_settings_totp', self::MAX_ATTEMPTS, self::ATTEMPT_WINDOW_SEC)) {
            Json::error('Too many attempts. Try again later.', 'RATE_LIMITED', [], 429);
        }
    }

    private function passwordMatches(string $password): bool
    {
        $raw = Db::pdo()->query("SELECT `value` FROM cm_settings WHERE `key` = 'admin_user'")->fetchColumn();
        if (!is_string($raw)) {
            return false;
        }

        try {
            $admin = Json::decode($raw);
        } catch (\JsonException) {
            return false;
        }

        return is_array($admin) && password_verify($password, (string) ($admin['password_hash'] ?? ''));
    }
}
