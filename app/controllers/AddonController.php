<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\ClientIp;
use App\Lib\Edition;
use App\Lib\Json;
use App\Services\AddonException;
use App\Services\AiCreditsService;
use App\Services\SmtpRelayService;

final class AddonController
{
    /**
     * POST /api/addons/:type/checkout
     * Starts checkout session for the specified add-on (smtp_relay or ai_credits).
     *
     * @param array<string,string> $params
     */
    public function checkout(array $params): void
    {
        if (!$this->verifyCsrf()) {
            $this->jsonError('Invalid CSRF token', 'FORBIDDEN', [], 403);

            return;
        }

        $type = $this->normalizeType($params['type'] ?? '');

        if ($type === null) {
            $this->jsonError('Invalid addon type. Must be smtp or ai.', 'INVALID_TYPE', [], 400);

            return;
        }

        $input = $this->readJsonBody();
        $packageId = isset($input['package_id']) && is_string($input['package_id']) ? $input['package_id'] : null;

        try {
            if ($type === 'smtp_relay') {
                $service = new SmtpRelayService();
                $result = $service->startCheckout($packageId);
            } else {
                $service = new AiCreditsService();
                $result = $service->startCheckout($packageId);
            }

            $this->jsonSuccess($result);
        } catch (AddonException $e) {
            $this->jsonError($e->getMessage(), $e->getErrorCode(), [], $e->getCode());
        } catch (\Throwable $e) {
            error_log('[AddonController] ' . $e::class . ': ' . $e->getMessage());
            $this->jsonError('Something went wrong. Please try again later.', 'ADDON_SERVER_ERROR', [], 502);
        }
    }

    /**
     * GET /api/addons/:type/checkout/:session_id
     * Polls activation status of checkout session.
     *
     * @param array<string,string> $params
     */
    public function pollCheckout(array $params): void
    {
        $type = $this->normalizeType($params['type'] ?? '');
        $checkoutRef = $params['session_id'] ?? '';

        if ($type === null) {
            $this->jsonError('Invalid addon type. Must be smtp or ai.', 'INVALID_TYPE', [], 400);

            return;
        }

        if ($checkoutRef === '') {
            $this->jsonError('Missing session_id.', 'VALIDATION_ERROR', [], 400);

            return;
        }

        try {
            if ($type === 'smtp_relay') {
                $service = new SmtpRelayService();
                $result = $service->pollCheckout($checkoutRef);
            } else {
                $service = new AiCreditsService();
                $result = $service->pollCheckout($checkoutRef);
            }

            $this->jsonSuccess($result);
        } catch (AddonException $e) {
            $this->jsonError($e->getMessage(), $e->getErrorCode(), [], $e->getCode());
        } catch (\Throwable $e) {
            error_log('[AddonController] ' . $e::class . ': ' . $e->getMessage());
            $this->jsonError('Something went wrong. Please try again later.', 'ADDON_SERVER_ERROR', [], 502);
        }
    }

    /**
     * POST /api/addons/:type/claim-starter
     * Claims the advertised free starter credits directly (no payment transaction) — only
     * smtp_relay currently has a starter offer.
     *
     * @param array<string,string> $params
     */
    public function claimStarter(array $params): void
    {
        if (!$this->verifyCsrf()) {
            $this->jsonError('Invalid CSRF token', 'FORBIDDEN', [], 403);

            return;
        }

        // The router already refuses this on a Community edition; the same check here keeps the claim closed (and the
        // License Server uncalled) even if a route is ever wired around the gate.
        if (!Edition::can('starter_credits_free')) {
            $this->jsonError(__('edition.starter_requires_paid_license'), 'STARTER_REQUIRES_PAID_LICENSE', ['capability' => 'starter_credits_free'], 403);

            return;
        }

        $type = $this->normalizeType($params['type'] ?? '');

        if ($type !== 'smtp_relay' && $type !== 'ai_credits') {
            $this->jsonError('This add-on has no free starter credits.', 'INVALID_TYPE', [], 400);

            return;
        }

        try {
            if ($type === 'smtp_relay') {
                $service = new SmtpRelayService();
                $result = $service->claimStarterCredits();
            } else {
                $service = new AiCreditsService();
                $result = $service->claimStarterCredits();
            }
            $this->jsonSuccess(self::publicClaimResult($result));
        } catch (AddonException $e) {
            $this->jsonError($e->getMessage(), $e->getErrorCode(), [], $e->getCode());
        } catch (\Throwable $e) {
            error_log('[AddonController] ' . $e::class . ': ' . $e->getMessage());
            $this->jsonError('Something went wrong. Please try again later.', 'ADDON_SERVER_ERROR', [], 502);
        }
    }

    /**
     * The add-on access token is a bearer credential for the vendor relay; it is stored encrypted server-side and
     * has no business in the browser, so it is dropped from what claim-starter answers with.
     *
     * @param array<string,mixed> $result
     *
     * @return array<string,mixed>
     */
    public static function publicClaimResult(array $result): array
    {
        unset($result['access_token']);

        return $result;
    }

    /**
     * GET /api/addons/:type/balance
     * Returns current balance for the add-on.
     *
     * @param array<string,string> $params
     */
    public function balance(array $params): void
    {
        $type = $this->normalizeType($params['type'] ?? '');

        if ($type === null) {
            $this->jsonError('Invalid addon type. Must be smtp or ai.', 'INVALID_TYPE', [], 400);

            return;
        }

        $refresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';

        if ($type === 'smtp_relay') {
            $service = new SmtpRelayService();
            $result = $service->balance($refresh);
        } else {
            $service = new AiCreditsService();
            $result = $service->balance($refresh);
        }

        $result['addon_type'] = $type;
        $this->jsonSuccess($result);
    }

    /**
     * GET /api/addons/:type/ledger
     * Returns local ledger log history.
     *
     * @param array<string,string> $params
     */
    public function ledger(array $params): void
    {
        $type = $this->normalizeType($params['type'] ?? '');

        if ($type === null) {
            $this->jsonError('Invalid addon type. Must be smtp or ai.', 'INVALID_TYPE', [], 400);

            return;
        }

        if ($type === 'smtp_relay') {
            $service = new SmtpRelayService();
            $rows = $service->getRecentLedger(50);
        } else {
            $service = new AiCreditsService();
            $rows = $service->getRecentLedger(50);
        }

        $this->jsonSuccess(['data' => $rows, 'ledger' => $rows]);
    }

    /**
     * GET /api/addons/smtp/identities
     * Lists custom sender domains and DKIM verification status.
     *
     * @param array<string,string> $params
     */
    public function getIdentities(array $params): void
    {
        try {
            $service = new SmtpRelayService();
            $result = $service->getIdentities();
            $this->jsonSuccess($result);
        } catch (AddonException $e) {
            $this->jsonError($e->getMessage(), $e->getErrorCode(), [], $e->getCode());
        } catch (\Throwable $e) {
            error_log('[AddonController] ' . $e::class . ': ' . $e->getMessage());
            $this->jsonError('Something went wrong. Please try again later.', 'ADDON_SERVER_ERROR', [], 502);
        }
    }

    /**
     * GET /api/addons/smtp/identity
     * Sender identity (name, physical address, phone) + the Acceptable Use Policy to accept.
     *
     * @param array<string,string> $params
     */
    public function getSenderIdentity(array $params): void
    {
        try {
            $this->jsonSuccess((new SmtpRelayService())->getIdentity());
        } catch (AddonException $e) {
            $this->jsonError($e->getMessage(), $e->getErrorCode(), [], $e->getCode());
        } catch (\Throwable $e) {
            error_log('[AddonController] ' . $e::class . ': ' . $e->getMessage());
            $this->jsonError('Something went wrong. Please try again later.', 'ADDON_SERVER_ERROR', [], 502);
        }
    }

    /**
     * PUT /api/addons/smtp/identity
     * Saves the sender identity and records the AUP acceptance at the relay (which validates it and
     * prints name + address in every email footer). The acting admin's IP/email are forwarded as
     * unverified evidence.
     *
     * @param array<string,string> $params
     */
    public function saveSenderIdentity(array $params): void
    {
        if (!$this->verifyCsrf()) {
            $this->jsonError('Invalid CSRF token', 'FORBIDDEN', [], 403);

            return;
        }

        $input = $this->readJsonBody();
        if (($input['aup_accepted'] ?? false) !== true) {
            $this->jsonError('The Acceptable Use Policy must be accepted.', 'VALIDATION_ERROR', ['field' => 'aup_accepted'], 400);

            return;
        }

        try {
            (new SmtpRelayService())->saveIdentity(
                [
                    'legal_name' => trim((string) ($input['legal_name'] ?? '')),
                    'address' => trim((string) ($input['address'] ?? '')),
                    'country' => trim((string) ($input['country'] ?? '')),
                    'phone' => trim((string) ($input['phone'] ?? '')),
                ],
                true,
                ClientIp::get(),
                (string) ($_SESSION['admin_email'] ?? ''),
            );
            $this->jsonSuccess((new SmtpRelayService())->getIdentity());
        } catch (AddonException $e) {
            $this->jsonError($e->getMessage(), $e->getErrorCode(), [], $e->getCode());
        } catch (\Throwable $e) {
            error_log('[AddonController] ' . $e::class . ': ' . $e->getMessage());
            $this->jsonError('Something went wrong. Please try again later.', 'ADDON_SERVER_ERROR', [], 502);
        }
    }

    /**
     * POST /api/addons/smtp/identities
     * Registers a custom sender domain for Easy DKIM.
     *
     * @param array<string,string> $params
     */
    public function createIdentity(array $params): void
    {
        if (!$this->verifyCsrf()) {
            $this->jsonError('Invalid CSRF token', 'FORBIDDEN', [], 403);

            return;
        }

        $input = $this->readJsonBody();
        $domain = trim((string) ($input['domain'] ?? ''));

        if ($domain === '' || !str_contains($domain, '.')) {
            $this->jsonError('A valid domain name is required.', 'VALIDATION_ERROR', ['field' => 'domain'], 400);

            return;
        }

        try {
            $service = new SmtpRelayService();
            $result = $service->createIdentity($domain);
            $this->jsonSuccess($result, 201);
        } catch (AddonException $e) {
            $this->jsonError($e->getMessage(), $e->getErrorCode(), [], $e->getCode());
        } catch (\Throwable $e) {
            error_log('[AddonController] ' . $e::class . ': ' . $e->getMessage());
            $this->jsonError('Something went wrong. Please try again later.', 'ADDON_SERVER_ERROR', [], 502);
        }
    }

    /**
     * POST /api/addons/smtp/identities/:domain/verify
     * Checks DKIM verification status of a custom domain.
     *
     * @param array<string,string> $params
     */
    public function verifyIdentity(array $params): void
    {
        if (!$this->verifyCsrf()) {
            $this->jsonError('Invalid CSRF token', 'FORBIDDEN', [], 403);

            return;
        }

        $domain = trim((string) ($params['domain'] ?? ''));

        if ($domain === '') {
            $this->jsonError('Domain is required.', 'VALIDATION_ERROR', [], 400);

            return;
        }

        try {
            $service = new SmtpRelayService();
            $result = $service->verifyIdentity($domain);
            $this->jsonSuccess($result);
        } catch (AddonException $e) {
            $this->jsonError($e->getMessage(), $e->getErrorCode(), [], $e->getCode());
        } catch (\Throwable $e) {
            error_log('[AddonController] ' . $e::class . ': ' . $e->getMessage());
            $this->jsonError('Something went wrong. Please try again later.', 'ADDON_SERVER_ERROR', [], 502);
        }
    }

    /**
     * DELETE /api/addons/smtp/identities/:domain
     * Deletes a custom domain identity and frees 1 slot.
     *
     * @param array<string,string> $params
     */
    public function deleteIdentity(array $params): void
    {
        if (!$this->verifyCsrf()) {
            $this->jsonError('Invalid CSRF token', 'FORBIDDEN', [], 403);

            return;
        }

        $domain = trim((string) ($params['domain'] ?? ''));

        if ($domain === '') {
            $this->jsonError('Domain is required.', 'VALIDATION_ERROR', [], 400);

            return;
        }

        try {
            $service = new SmtpRelayService();
            $result = $service->deleteIdentity($domain);
            $this->jsonSuccess($result);
        } catch (AddonException $e) {
            $this->jsonError($e->getMessage(), $e->getErrorCode(), [], $e->getCode());
        } catch (\Throwable $e) {
            error_log('[AddonController] ' . $e::class . ': ' . $e->getMessage());
            $this->jsonError('Something went wrong. Please try again later.', 'ADDON_SERVER_ERROR', [], 502);
        }
    }

    /**
     * GET /api/addons/pricing
     * Returns vendor dynamic pricing catalog.
     *
     * @param array<string,string> $params
     */
    public function pricing(array $params): void
    {
        try {
            $service = new SmtpRelayService();
            $result = $service->getPricing();
            $this->jsonSuccess($result);
        } catch (\Throwable $e) {
            error_log('[AddonController] ' . $e::class . ': ' . $e->getMessage());
            $this->jsonError('Something went wrong. Please try again later.', 'SERVER_ERROR', [], 500);
        }
    }

    private function normalizeType(string $type): ?string
    {
        return match ($type) {
            'smtp', 'smtp_relay' => 'smtp_relay',
            'ai', 'ai_credits' => 'ai_credits',
            default => null,
        };
    }

    private function verifyCsrf(): bool
    {
        return Auth::verifyCsrf((string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    }

    /**
     * @return array<string,mixed>
     */
    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');

        if ($raw === false || $raw === '') {
            return [];
        }

        try {
            $decoded = Json::decode($raw);
        } catch (\JsonException) {
            $this->jsonError('Malformed JSON body', 'VALIDATION_ERROR', [], 400);

            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param mixed $data
     */
    private function jsonSuccess(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo Json::encode($data);
    }

    /**
     * @param array<string, mixed> $details
     */
    private function jsonError(string $message, string $code, array $details = [], int $status = 400): void
    {
        $status = ($status >= 400 && $status <= 599) ? $status : 400;
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo Json::encode([
            'ok' => false,
            'error' => $code,
            'message' => $message,
            'code' => $code,
            'details' => $details,
        ]);
    }
}
