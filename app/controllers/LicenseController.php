<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Json;
use App\Lib\Version;
use App\Services\LicenseRejectedException;
use App\Services\LicenseServerException;
use App\Services\LicenseService;
use App\Services\ReleaseWatcher;

/**
 * Local /api/license/* endpoints. Session-auth only — no headless API key access, same choice
 * as AiController (this is an admin/install-time concern, not something a
 * WordPress plugin or external integration ever calls).
 */
final class LicenseController
{
    public function __construct(private readonly ?LicenseService $service = null)
    {
    }

    /**
     * @param array<string,string> $params
     */
    public function activate(array $params): void
    {
        $this->requireCsrf();
        $body = $this->readJsonBody();
        $purchaseCode = trim((string) ($body['purchase_code'] ?? ''));

        if ($purchaseCode === '') {
            Json::error('Purchase code is required.', 'VALIDATION_ERROR', [], 400);
        }

        try {
            Json::success($this->licenseService()->activate($purchaseCode));
        } catch (LicenseRejectedException $e) {
            Json::error($e->getMessage(), 'LICENSE_INVALID', [], 409);
        } catch (LicenseServerException $e) {
            Json::error($e->getMessage(), 'LICENSE_SERVER_ERROR', ['reason' => $e->code()], 502);
        } catch (\InvalidArgumentException $e) {
            Json::error($e->getMessage(), 'VALIDATION_ERROR', [], 400);
        }
    }

    /**
     * POST /api/license/register-community — asks the License Server for a free Community key for this install. The
     * server first fetches the one-off nonce from communityProof() on this install's own address, so a registration only
     * succeeds for whoever really runs the application at APP_URL. No body: the address comes from APP_URL.
     *
     * @param array<string,string> $params
     */
    public function registerCommunity(array $params): void
    {
        $this->requireCsrf();

        try {
            Json::success($this->licenseService()->registerCommunityKey());
        } catch (LicenseServerException $e) {
            [$status, $code, $message] = match (true) {
                $e->code() === 'paid_license_stored' => [409, 'CONFLICT', __('edition.register.conflict')],
                $e->serverCode() === 'COMMUNITY_RATE_LIMITED' => [429, 'COMMUNITY_RATE_LIMITED', __('edition.register.rate_limited')],
                $e->serverCode() === 'DOMAIN_PROOF_FAILED' => [403, 'DOMAIN_PROOF_FAILED', __('edition.register.domain_proof_failed')],
                default => [502, 'LICENSE_SERVER_ERROR', $e->getMessage()],
            };
            Json::error($message, $code, ['reason' => $e->code()], $status);
        }
    }

    /**
     * GET /api/public/community-proof/:id — answers the License Server's request during a Community registration with the
     * one-off nonce of the open challenge. Public on purpose (the License Server is not signed in), and every other case,
     * whether the id never existed, ran out or was already used, gets the same generic 404.
     *
     * @param array<string,string> $params
     */
    public function communityProof(array $params): void
    {
        header('Cache-Control: no-store');

        $nonce = $this->licenseService()->communityProofNonce((string) ($params['id'] ?? ''));
        if ($nonce === null) {
            Json::error('Not found', 'NOT_FOUND', [], 404);
        }

        Json::success(['nonce' => $nonce]);
    }

    /**
     * @param array<string,string> $params
     */
    public function status(array $params): void
    {
        Json::success($this->licenseService()->status());
    }

    /**
     * POST /api/license/recheck — verifies the stored license with the License Server now. Always answers 200 with the
     * fresh status plus `contacted` / `licensed`; an unreachable server is a normal outcome here, not an error.
     *
     * @param array<string,string> $params
     */
    public function recheck(array $params): void
    {
        $this->requireCsrf();

        Json::success($this->licenseService()->recheck());
    }

    /**
     * Whether the release the License Server names is newer than the installed copy, decided here with Version (as the
     * banner and ReleaseWatcher do), never by comparing the two strings: an installation may run code that is newer than
     * the last published release (the vendor's own install after a deploy, or a preview tester), and a different version
     * must not be offered as an update. `installed_is_newer` lets the card leave out a download of the older package.
     *
     * @param array<string,mixed> $info
     *
     * @return array{update_available: bool, installed_is_newer: bool}
     */
    public static function updateCheckFlags(string $current, array $info): array
    {
        $latest = is_string($info['latest_version'] ?? null) ? $info['latest_version'] : '';
        // An answer without a valid version (or an install whose own version is unreadable) offers nothing either way.
        $known = Version::normalize($latest) !== null && Version::normalize($current) !== null;

        return [
            'update_available' => $known && Version::isNewer($latest, $current),
            'installed_is_newer' => $known && Version::isNewer($current, $latest),
        ];
    }

    /**
     * @param array<string,string> $params
     */
    public function checkForUpdates(array $params): void
    {
        try {
            $current = Version::current();
            $info = $this->licenseService()->checkForUpdates($current);

            // Feed the banner / sidebar dot / email logic from this same answer (no second network call for the
            // check itself): otherwise Settings could say "update available" while the dashboard stays silent for
            // up to a day, until the worker's next daily check.
            try {
                (new ReleaseWatcher(static fn (): array => $info))->checkNow();
            } catch (\Throwable $e) {
                error_log('[LicenseController] could not record the update check: ' . $e->getMessage());
            }

            Json::success(['current_version' => $current, ...$info, ...self::updateCheckFlags($current, $info)]);
        } catch (LicenseServerException $e) {
            $status = $e->code() === 'license_required' ? 403 : 502;
            $code = $e->code() === 'license_required' ? 'LICENSE_REQUIRED' : 'LICENSE_SERVER_ERROR';
            Json::error($e->getMessage(), $code, ['reason' => $e->code()], $status);
        }
    }

    /**
     * GET /api/license/refund-status — read-only. A relay that predates the endpoint or an unreachable server answers 502 and
     * the screen simply shows no refund card.
     *
     * @param array<string,string> $params
     */
    public function refundStatus(array $params): void
    {
        try {
            Json::success($this->licenseService()->refundStatus());
        } catch (LicenseServerException $e) {
            Json::error($e->getMessage(), 'LICENSE_SERVER_ERROR', ['reason' => $e->code()], 502);
        }
    }

    /**
     * POST /api/license/refund — asks for a refund (reviewed by the vendor, nothing is refunded here).
     * Body: { "reason": "..." } (optional).
     *
     * @param array<string,string> $params
     */
    public function requestRefund(array $params): void
    {
        $this->requireCsrf();
        $body = $this->readJsonBody();
        $reason = is_string($body['reason'] ?? null) ? $body['reason'] : '';

        try {
            Json::success($this->licenseService()->requestRefund($reason));
        } catch (LicenseServerException $e) {
            $status = $e->code() === 'license_required' ? 403 : 502;
            $code = $e->code() === 'license_required' ? 'LICENSE_REQUIRED' : 'LICENSE_SERVER_ERROR';
            Json::error($e->getMessage(), $code, ['reason' => $e->code()], $status);
        }
    }

    /**
     * GET /api/license/renewal/pricing — what extending the direct support period costs (1 and 2 years). An
     * unreachable License Server answers an empty list; the buttons then simply show no price.
     *
     * @param array<string,string> $params
     */
    public function renewalPricing(array $params): void
    {
        Json::success(['offers' => $this->licenseService()->renewalPricing()]);
    }

    /**
     * POST /api/license/renewal/checkout — starts the checkout that extends the direct support period (it never changes which updates the license covers).
     * Body: { "years": 1 | 2 }. The License Server chooses the payment provider and the price; this only relays the
     * hosted checkout address the browser then opens.
     *
     * @param array<string,string> $params
     */
    public function startRenewal(array $params): void
    {
        $this->requireCsrf();
        $body = $this->readJsonBody();
        $years = is_int($body['years'] ?? null) ? $body['years'] : (int) ($body['years'] ?? 0);

        if (!in_array($years, LicenseService::RENEWAL_YEARS, true)) {
            Json::error('Choose 1 or 2 years.', 'VALIDATION_ERROR', ['field' => 'years'], 400);
        }

        try {
            Json::success($this->licenseService()->startRenewalCheckout($years));
        } catch (LicenseServerException $e) {
            [$status, $code] = match ($e->code()) {
                'license_required' => [403, 'LICENSE_REQUIRED'],
                'renewal_not_available' => [409, 'RENEWAL_NOT_AVAILABLE'],
                'unavailable' => [503, 'RENEWAL_UNAVAILABLE'],
                default => [502, 'LICENSE_SERVER_ERROR'],
            };
            Json::error($e->getMessage(), $code, ['reason' => $e->code()], $status);
        }
    }

    /**
     * GET /api/license/renewal/checkout/:ref — whether the renewal checkout was paid and applied. Once it was, the
     * License screen can check for updates again.
     *
     * @param array<string,string> $params
     */
    public function pollRenewal(array $params): void
    {
        try {
            Json::success($this->licenseService()->pollRenewalCheckout((string) ($params['ref'] ?? '')));
        } catch (LicenseServerException $e) {
            Json::error($e->getMessage(), 'LICENSE_SERVER_ERROR', ['reason' => $e->code()], 502);
        }
    }

    private function licenseService(): LicenseService
    {
        return $this->service ?? new LicenseService();
    }

    private function requireCsrf(): void
    {
        if (!Auth::verifyCsrf((string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
            Json::error('Invalid CSRF token', 'FORBIDDEN', [], 403);
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        try {
            $decoded = Json::decode($raw);
        } catch (\JsonException) {
            Json::error('Malformed JSON body', 'VALIDATION_ERROR', [], 400);
        }

        return is_array($decoded) ? $decoded : [];
    }
}
