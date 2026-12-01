<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Config;
use App\Lib\Crypto;
use App\Lib\Db;
use App\Lib\Edition;
use App\Lib\Json;
use PDO;
use Throwable;

/**
 * Service for MarbleSend SMTP via Amazon SES (Managed Relay Add-on).
 * Handles checkout, polling activation status, balance tracking, and
 * reserving email relay bandwidth with strict idempotency.
 */
final class SmtpRelayService
{
    public const DEFAULT_MAX_SEND_RATE = 14;
    private const HTTP_TIMEOUT_SEC = 15;
    private const MAX_RESPONSE_BYTES = 1048576; // 1 MB

    private static ?int $cachedMaxSendRate = null;

    /**
     * @param array<string,mixed>|null $mockTransport For testing mock transport responses
     */
    public function __construct(
        private readonly ?array $mockTransport = null,
    ) {
    }

    /**
     * Request body for POST /v1/addon/checkout-session. The server field is `pack` and must be a
     * vendor_pricing item_key from GET /v1/public/pricing (e.g. ses_10k, ai_100). It used to be
     * sent as `package_id` (with non-catalog defaults), which the server rejects with
     * "Field 'pack' is required". No return_url: the server always opens the vendor-hosted
     * checkout page (the payment provider only opens checkout on an approved domain and needs its script on the page).
     *
     * `access_token` is the add-on token this install already holds, if any: after an upgrade from Community to Pro the
     * License Server uses it to move the account bought on Community to the Pro license, so a new pack tops up that
     * account instead of opening a second one whose new token would replace this one.
     *
     * @return array<string,string>
     */
    public static function checkoutBody(string $purchaseCode, string $pack, ?string $accessToken = null): array
    {
        return self::withAccessToken([
            'product' => 'marblesend',
            'addon_type' => 'smtp_relay',
            'purchase_code' => $purchaseCode,
            'pack' => $pack,
        ], $accessToken);
    }

    /**
     * Request body for POST /v1/addon/claim-starter. It carries the held add-on token for the same reason as
     * checkoutBody(): an account bought on Community moves to the Pro license, and the claim is then refused as
     * already active instead of creating a second account (free starter credits are for a new account only).
     *
     * @return array<string,string>
     */
    public static function claimStarterBody(string $purchaseCode, ?string $accessToken = null): array
    {
        return self::withAccessToken([
            'product' => 'marblesend',
            'addon_type' => 'smtp_relay',
            'purchase_code' => $purchaseCode,
        ], $accessToken);
    }

    /**
     * @param array<string,string> $body
     *
     * @return array<string,string>
     */
    private static function withAccessToken(array $body, ?string $accessToken): array
    {
        if ($accessToken !== null && $accessToken !== '') {
            $body['access_token'] = $accessToken;
        }

        return $body;
    }

    /**
     * Starts checkout session for purchasing SMTP Relay credits.
     *
     * @return array{checkout_url: string, checkout_ref: string}
     */
    public function startCheckout(?string $packageId = null): array
    {
        if ($this->mockTransport !== null && isset($this->mockTransport['checkout'])) {
            /** @var array{checkout_url: string, checkout_ref: string} $res */
            $res = $this->mockTransport['checkout'];

            return $res;
        }

        $purchaseCode = $this->purchaseCodeForCheckout();

        $body = self::checkoutBody($purchaseCode, $packageId ?? 'ses_10k', $this->getAccessToken());

        try {
            $response = $this->callRemote('/v1/addon/checkout-session', $body);
            $checkoutUrl = (string) ($response['checkout_url'] ?? '');
            $checkoutRef = (string) ($response['checkout_ref'] ?? '');

            if ($checkoutUrl === '' || $checkoutRef === '') {
                throw new AddonServerException('Invalid checkout response from license server.');
            }

            AddonPurchaseNotifier::remember('smtp', $checkoutRef, $packageId ?? 'ses_10k');

            return [
                'checkout_url' => $checkoutUrl,
                'checkout_ref' => $checkoutRef,
            ];
        } catch (AddonUnreachableException $e) {
            // Only a genuinely unreachable server (curl couldn't connect at all) falls back to a
            // mock checkout in local/dev — never a real HTTP error response (rate limit, invalid
            // pack, license invalid, etc.), which must reach the caller as-is. This used to catch
            // (Throwable), which meant a transient failure like a 429 rate limit was silently
            // treated the same as "server unreachable" and masked behind a fake mock checkout —
            // same class of bug documented at claimStarterCredits() above, just missed here.
            if ($this->isLocalOrMock()) {
                $appUrl = rtrim((string) Config::get('APP_URL', 'http://localhost:8080'), '/');
                $mockRef = 'txn_mock_' . bin2hex(random_bytes(8));

                return [
                    'checkout_url' => $appUrl . '/settings?tab=smtp&mock_checkout=' . $mockRef,
                    'checkout_ref' => $mockRef,
                ];
            }
            throw new AddonServerException('Failed to start checkout: ' . $e->getMessage(), $e);
        }
    }

    /**
     * The purchase code a checkout is made with. An install that holds none (a Community install that never registered)
     * registers for a free Community key first, which is the only time the vendor hears from it before the admin asks to
     * buy; a registration that fails stops the checkout and its code is passed on. In development the old sandbox
     * placeholder stays.
     *
     * @throws AddonException COMMUNITY_RATE_LIMITED (429), DOMAIN_PROOF_FAILED (403) or LICENSE_SERVER_ERROR (502)
     */
    private function purchaseCodeForCheckout(): string
    {
        $license = new LicenseService();
        $stored = $license->getPurchaseCode();
        if ($stored !== null) {
            return $stored;
        }
        if ($this->isLocalOrMock()) {
            return 'sandbox_direct_license';
        }

        try {
            $license->registerCommunityKey();
        } catch (LicenseServerException $e) {
            throw match ($e->serverCode()) {
                'COMMUNITY_RATE_LIMITED' => new AddonException(__('edition.register.rate_limited'), 'COMMUNITY_RATE_LIMITED', 429, $e),
                'DOMAIN_PROOF_FAILED' => new AddonException(__('edition.register.domain_proof_failed'), 'DOMAIN_PROOF_FAILED', 403, $e),
                default => new AddonException('This installation could not be registered with the License Server. Please try again later.', 'LICENSE_SERVER_ERROR', 502, $e),
            };
        }

        return $license->getPurchaseCode()
            ?? throw new AddonException('This installation could not be registered with the License Server. Please try again later.', 'LICENSE_SERVER_ERROR', 502);
    }

    /**
     * Claims the advertised free starter credits (getStarterCredits()) directly from
     * the License Server — no payment transaction involved (a $0 checkout would still need the
     * buyer to complete a checkout page, so the claim is a direct server call). Grants
     * exactly once per license; the access token is returned synchronously, no polling needed.
     *
     * @return array{ok: bool, access_token: string, balance: int}
     *
     * @throws AddonServerException
     */
    public function claimStarterCredits(): array
    {
        if ($this->mockTransport !== null && isset($this->mockTransport['claim_starter'])) {
            /** @var array{ok: bool, access_token: string, balance: int} $res */
            $res = $this->mockTransport['claim_starter'];
            if ($res['ok']) {
                $this->saveAccessToken($res['access_token']);
                $this->updateCachedBalance($res['balance']);
                $this->recordLedger('starter_grant', $res['balance'], $res['balance'], 'Free starter credits claimed');
            }

            return $res;
        }

        $purchaseCode = (new LicenseService())->getPurchaseCode();
        if ($purchaseCode === null) {
            throw new AddonNotActivatedException('MarbleSend must be licensed before claiming free SES Relay credits.');
        }

        $body = self::claimStarterBody($purchaseCode, $this->getAccessToken());

        // No isLocalOrMock() fallback here, deliberately: this call either really activates the
        // add-on or it doesn't — synthesizing a fake success on a real error (unreachable
        // server, license invalid, already claimed) would repeat the exact bug fixed earlier
        // for sendRelayEmail()/createIdentity()/etc. (see AddonUnreachableException). Every error here
        // propagates as-is to the caller.
        $response = $this->callRemote('/v1/addon/claim-starter', $body);
        $accessToken = (string) ($response['access_token'] ?? '');
        $balance = (int) ($response['balance'] ?? 0);

        if ($accessToken === '') {
            throw new AddonServerException('Invalid claim-starter response from license server.');
        }

        $this->saveAccessToken($accessToken);
        $this->updateCachedBalance($balance);
        $this->recordLedger('starter_grant', $balance, $balance, 'Free starter credits claimed');

        return ['ok' => true, 'access_token' => $accessToken, 'balance' => $balance];
    }

    /**
     * Polls the checkout session status. If completed, stores the decrypted access_token
     * and sets initial balance.
     *
     * @return array{status: string, balance?: int}
     */
    public function pollCheckout(string $checkoutRef): array
    {
        if ($this->mockTransport !== null && isset($this->mockTransport['poll'])) {
            /** @var array{status: string, balance?: int, access_token?: string} $mockPoll */
            $mockPoll = $this->mockTransport['poll'];
            if ($mockPoll['status'] === 'completed' && isset($mockPoll['access_token'])) {
                $this->saveAccessToken($mockPoll['access_token']);
                $balance = (int) ($mockPoll['balance'] ?? 10000);
                $this->updateCachedBalance($balance);
                $this->recordLedger('initial_topup_' . $checkoutRef, $balance, $balance, 'Initial credit top-up');
            }

            return ['status' => $mockPoll['status'], 'balance' => $mockPoll['balance'] ?? 0];
        }

        try {
            $response = $this->callRemote('/v1/addon/checkout-session/' . urlencode($checkoutRef), [], method: 'GET');
            $status = (string) ($response['status'] ?? 'pending');

            if ($status === 'completed') {
                if (isset($response['access_token']) && is_string($response['access_token'])) {
                    $this->saveAccessToken($response['access_token']);
                }
                $previous = $this->getCachedBalance() ?? 0;
                // A top-up on an already-active account replies {status:"completed"} WITHOUT balance
                // (only the first activation reveals token + balance). Never treat that as 0.
                $balance = isset($response['balance']) ? (int) $response['balance'] : $this->balance(true)['balance'];
                $this->updateCachedBalance($balance);
                $delta = max(0, $balance - $previous);
                $inserted = $this->recordLedger('topup_' . $checkoutRef, $delta, $balance, 'SMTP relay credit purchase');

                return [
                    'status' => 'completed',
                    'balance' => $balance,
                    'purchase' => AddonPurchaseNotifier::finalize('smtp', $checkoutRef, $inserted, $delta, $balance, fn (): array => $this->getPricing()),
                ];
            }

            return ['status' => 'pending'];
        } catch (AddonUnreachableException $e) {
            // Only a genuinely unreachable server (curl couldn't connect at all) falls back to a
            // mock activation in local/dev — never a real HTTP error response (rate limit, 401,
            // etc.), which must reach the caller as-is instead of being papered over. This used to
            // catch (Throwable), which meant a transient failure (e.g. a 429 rate limit from
            // polling too fast) minted a fake token and OVERWROTE a real, already-working access
            // token with it — same class of bug documented at claimStarterCredits() above, just
            // missed here (confirmed empirically: rapid polling during testing tripped the
            // license server's rate limit and silently corrupted a real dev addon account).
            if ($this->isLocalOrMock()) {
                $mockToken = 'mock_ses_token_' . bin2hex(random_bytes(16));
                $this->saveAccessToken($mockToken);
                $initialBalance = 10000;
                $this->updateCachedBalance($initialBalance);
                $inserted = $this->recordLedger('topup_' . $checkoutRef, $initialBalance, $initialBalance, 'Sandbox SMTP relay credit top-up');

                return [
                    'status' => 'completed',
                    'balance' => $initialBalance,
                    'purchase' => AddonPurchaseNotifier::finalize('smtp', $checkoutRef, $inserted, $initialBalance, $initialBalance, fn (): array => $this->getPricing()),
                ];
            }
            throw new AddonServerException('Failed to poll checkout status: ' . $e->getMessage(), $e);
        }
    }

    /**
     * Dispatches an email via MarbleSend Managed SES Relay (Opsi A Worker API).
     *
     * `$unsubscribeUrl` is mandatory: the relay builds the RFC 8058 List-Unsubscribe headers and the
     * non-removable footer from it (it must be https on a domain bound to this license). The relay
     * also generates the plain-text part, so no body_text is sent from here.
     *
     * @return array{ok: bool, provider_message_id: ?string, credits_remaining: int, sender_mode: string, effective_from: string}
     *
     * @throws InsufficientCreditsException
     * @throws AddonNotActivatedException
     * @throws AddonServerException
     */
    public function sendRelayEmail(
        string $idempotencyKey,
        string $to,
        string $fromEmail,
        string $fromName,
        string $subject,
        string $bodyHtml,
        string $unsubscribeUrl,
        string $senderMode = 'friendly_from',
        ?string $replyTo = null
    ): array {
        $accessToken = $this->getAccessToken() ?? $this->autoActivateLocal();
        if ($accessToken === null) {
            throw new AddonNotActivatedException('MarbleSend SMTP via Amazon SES is not activated. Please purchase credits first.');
        }

        $balance = $this->getCachedBalance();
        if ($balance !== null && $balance < 1) {
            throw new InsufficientCreditsException('MarbleSend SES credits exhausted (' . $balance . ' remaining). Top up in Settings.');
        }

        if ($this->mockTransport !== null && isset($this->mockTransport['send_relay'])) {
            /** @var array<string, mixed> $mockRes */
            $mockRes = $this->mockTransport['send_relay'];
            if (isset($mockRes['ok']) && $mockRes['ok'] === false) {
                $blocked = RelayBlockedException::fromRelayCode((string) ($mockRes['code'] ?? ''));
                if ($blocked !== null) {
                    $this->rememberBlock($blocked->getReason());
                    throw $blocked;
                }
                if (($mockRes['code'] ?? '') === 'IDENTITY_REQUIRED') {
                    $this->saveSetting(self::IDENTITY_COMPLETE_KEY, '0');
                    throw new IdentityRequiredException((string) ($mockRes['aup_url'] ?? ''));
                }
                if (($rejected = UnsubscribeUrlRejectedException::fromRelayAnswer($mockRes)) !== null) {
                    throw $rejected;
                }
                if (($mockRes['code'] ?? '') === 'RECIPIENT_SUPPRESSED') {
                    throw new RecipientSuppressedException((string) ($mockRes['reason'] ?? 'bounce_permanent'));
                }
                if (($mockRes['code'] ?? '') === 'INSUFFICIENT_CREDITS') {
                    $curBal = (int) ($mockRes['balance'] ?? 0);
                    $this->updateCachedBalance($curBal);
                    throw new InsufficientCreditsException('SES relay credits exhausted (balance: ' . $curBal . ').');
                }
                if (($mockRes['code'] ?? '') === 'DOMAIN_NOT_VERIFIED' || preg_match("/Domain '([^']+)' is not verified/i", (string) ($mockRes['error'] ?? ''), $m)) {
                    $unverifiedDomain = isset($mockRes['details']) && is_array($mockRes['details']) && isset($mockRes['details']['domain']) && is_string($mockRes['details']['domain'])
                        ? $mockRes['details']['domain']
                        : (isset($mockRes['domain']) && is_string($mockRes['domain']) ? $mockRes['domain'] : ($m[1] ?? (string) substr(strrchr($fromEmail, '@') ?: '', 1)));
                    throw new AddonServerException($this->formatUnverifiedDomainError($unverifiedDomain));
                }
                throw new AddonServerException((string) ($mockRes['error'] ?? $mockRes['message'] ?? 'SES relay dispatch failed.'));
            }

            if (isset($mockRes['max_send_rate']) && is_numeric($mockRes['max_send_rate'])) {
                $this->updateMaxSendRate((int) $mockRes['max_send_rate']);
            }

            $newBalance = isset($mockRes['credits_remaining']) ? (int) $mockRes['credits_remaining'] : max(0, ($balance ?? $this->getStarterCredits()) - 1);
            $this->updateCachedBalance($newBalance);
            $this->clearBlock();
            $this->recordLedger($idempotencyKey, -1, $newBalance, 'SES relay dispatch to ' . $to);

            return [
                'ok' => true,
                'provider_message_id' => (string) ($mockRes['provider_message_id'] ?? ('mock_msg_' . bin2hex(random_bytes(6)))),
                'credits_remaining' => $newBalance,
                'sender_mode' => (string) ($mockRes['sender_mode'] ?? $senderMode),
                'effective_from' => (string) ($mockRes['effective_from'] ?? $fromEmail),
            ];
        }

        $body = [
            'idempotency_key' => $idempotencyKey,
            'to' => $to,
            'from' => $fromEmail,
            'from_name' => $fromName,
            'subject' => $subject,
            'body' => $bodyHtml,
            'body_html' => $bodyHtml,
            'unsubscribe_url' => $unsubscribeUrl,
            'sender_mode' => $senderMode,
            'reply_to' => $replyTo ?: $fromEmail,
        ];

        try {
            $response = $this->callRemote('/v1/addon/smtp-relay/reserve', $body, headers: ['Authorization: Bearer ' . $accessToken]);

            if (isset($response['ok']) && $response['ok'] === false) {
                $blocked = RelayBlockedException::fromRelayCode((string) ($response['code'] ?? ''));
                if ($blocked !== null) {
                    $this->rememberBlock($blocked->getReason());
                    throw $blocked;
                }
                if (($response['code'] ?? '') === 'IDENTITY_REQUIRED') {
                    $this->saveSetting(self::IDENTITY_COMPLETE_KEY, '0');
                    throw new IdentityRequiredException((string) ($response['aup_url'] ?? ''));
                }
                if (($rejected = UnsubscribeUrlRejectedException::fromRelayAnswer($response)) !== null) {
                    throw $rejected;
                }
                if (($response['code'] ?? '') === 'RECIPIENT_SUPPRESSED') {
                    throw new RecipientSuppressedException((string) ($response['reason'] ?? 'bounce_permanent'));
                }
                if (($response['code'] ?? '') === 'INSUFFICIENT_CREDITS') {
                    $curBal = (int) ($response['balance'] ?? 0);
                    $this->updateCachedBalance($curBal);
                    throw new InsufficientCreditsException('SES relay credits exhausted (balance: ' . $curBal . ').');
                }
                if (($response['code'] ?? '') === 'DOMAIN_NOT_VERIFIED' || preg_match("/Domain '([^']+)' is not verified/i", (string) ($response['error'] ?? ''), $m)) {
                    $unverifiedDomain = isset($response['details']['domain']) && is_string($response['details']['domain'])
                        ? $response['details']['domain']
                        : (isset($response['domain']) && is_string($response['domain']) ? $response['domain'] : ($m[1] ?? (string) substr(strrchr($fromEmail, '@') ?: '', 1)));
                    throw new AddonServerException($this->formatUnverifiedDomainError($unverifiedDomain));
                }
                throw new AddonServerException((string) ($response['error'] ?? $response['message'] ?? 'SES relay dispatch failed.'));
            }

            if (isset($response['max_send_rate']) && is_numeric($response['max_send_rate'])) {
                $this->updateMaxSendRate((int) $response['max_send_rate']);
            }

            $newBalance = (int) ($response['credits_remaining'] ?? max(0, ($balance ?? $this->getStarterCredits()) - 1));
            $this->updateCachedBalance($newBalance);
            $this->clearBlock();
            $this->recordLedger($idempotencyKey, -1, $newBalance, 'SES relay dispatch to ' . $to);

            return [
                'ok' => true,
                'provider_message_id' => (string) ($response['provider_message_id'] ?? ''),
                'credits_remaining' => $newBalance,
                'sender_mode' => (string) ($response['sender_mode'] ?? $senderMode),
                'effective_from' => (string) ($response['effective_from'] ?? $fromEmail),
            ];
        } catch (InsufficientCreditsException $e) {
            throw $e;
        } catch (AddonUnreachableException $e) {
            if ($this->isLocalOrMock()) {
                $this->updateMaxSendRate(self::DEFAULT_MAX_SEND_RATE);
                $newBalance = max(0, ($balance ?? 1000) - 1);
                $this->updateCachedBalance($newBalance);
                $this->recordLedger($idempotencyKey, -1, $newBalance, 'Local mock SES relay dispatch to ' . $to);

                return [
                    'ok' => true,
                    'provider_message_id' => 'mock_ses_' . bin2hex(random_bytes(8)),
                    'credits_remaining' => $newBalance,
                    'sender_mode' => $senderMode,
                    'effective_from' => $senderMode === 'friendly_from' ? 'relay@marblesend.com' : $fromEmail,
                ];
            }
            throw new AddonServerException('Amazon SES relay service unavailable: ' . $e->getMessage(), $e);
        }
        // Any other Throwable (e.g. AddonServerException from a real, reachable server
        // returning a genuine error like an invalid/unactivated access token) propagates
        // as-is — never synthesized into a fake success, in local/mock or otherwise.
    }

    private const IDENTITY_COMPLETE_KEY = 'smtp_relay_identity_complete';
    private const BLOCK_KEY = 'smtp_relay_block';

    private function rememberBlock(string $reason): void
    {
        $this->saveSetting(self::BLOCK_KEY, Json::encode(['reason' => $reason, 'at' => gmdate('Y-m-d H:i:s')]));
    }

    private function clearBlock(): void
    {
        Db::pdo()->prepare('DELETE FROM cm_settings WHERE `key` = :key')->execute(['key' => self::BLOCK_KEY]);
    }

    /**
     * Last account-level refusal from the relay, or null. Display-only (Settings banner): it is
     * cleared by the next successful send or a successful balance refresh, and must never be used
     * to refuse work, or a stale value would block the very send that would clear it.
     *
     * @return array{reason: string, at: string}|null
     */
    public function getBlock(): ?array
    {
        $stmt = Db::pdo()->prepare('SELECT `value` FROM cm_settings WHERE `key` = :key');
        $stmt->execute(['key' => self::BLOCK_KEY]);
        $raw = $stmt->fetchColumn();
        if ($raw === false) {
            return null;
        }
        $decoded = Json::decode((string) $raw);

        return is_array($decoded) && isset($decoded['reason'], $decoded['at'])
            ? ['reason' => (string) $decoded['reason'], 'at' => (string) $decoded['at']]
            : null;
    }


    /**
     * True only when the relay has told us the identity is INCOMPLETE. Unknown (never fetched)
     * counts as "not known incomplete": the relay stays the authoritative gate, this is only an
     * early, friendlier refusal at campaign send.
     */
    public function isIdentityKnownIncomplete(): bool
    {
        $stmt = Db::pdo()->prepare('SELECT `value` FROM cm_settings WHERE `key` = :key');
        $stmt->execute(['key' => self::IDENTITY_COMPLETE_KEY]);

        return $stmt->fetchColumn() === '0';
    }

    /**
     * Reads this account's sender identity + the AUP to accept from the relay, and refreshes the
     * local "complete" cache.
     *
     * @return array{complete: bool, identity: ?array{legal_name: string, address: string, country: string, phone: string}, aup: array{url: string, version: string, accepted_version: ?string, needs_reaccept: bool}}
     *
     * @throws AddonServerException
     * @throws AddonUnreachableException
     */
    public function getIdentity(): array
    {
        if ($this->mockTransport !== null && isset($this->mockTransport['identity_get'])) {
            /** @var array<string, mixed> $response */
            $response = $this->mockTransport['identity_get'];
        } else {
            $accessToken = $this->getAccessToken();
            if ($accessToken === null) {
                throw new AddonNotActivatedException('MarbleSend SMTP via Amazon SES is not activated. Please purchase credits first.');
            }
            $response = $this->callRemote('/v1/addon/smtp-relay/identity', [], method: 'GET', headers: ['Authorization: Bearer ' . $accessToken]);
        }

        $complete = ($response['complete'] ?? false) === true;
        $this->saveSetting(self::IDENTITY_COMPLETE_KEY, $complete ? '1' : '0');

        $identity = null;
        if (is_array($response['identity'] ?? null)) {
            $i = $response['identity'];
            $identity = [
                'legal_name' => (string) ($i['legal_name'] ?? ''),
                'address' => (string) ($i['address'] ?? ''),
                'country' => (string) ($i['country'] ?? ''),
                'phone' => (string) ($i['phone'] ?? ''),
            ];
        }
        $aup = is_array($response['aup'] ?? null) ? $response['aup'] : [];

        return [
            'complete' => $complete,
            'identity' => $identity,
            'aup' => [
                'url' => (string) ($aup['url'] ?? ''),
                'version' => (string) ($aup['version'] ?? ''),
                'accepted_version' => isset($aup['accepted_version']) ? (string) $aup['accepted_version'] : null,
                'needs_reaccept' => ($aup['needs_reaccept'] ?? false) === true,
            ],
        ];
    }

    /**
     * Saves the sender identity and records the AUP acceptance at the relay. `client_ip`/
     * `client_admin` are the acting admin's own details, forwarded as unverified evidence.
     *
     * @param array{legal_name: string, address: string, country: string, phone: string} $identity
     *
     * @throws AddonServerException  (400 VALIDATION_ERROR messages from the relay are passed through)
     * @throws AddonUnreachableException
     */
    public function saveIdentity(array $identity, bool $aupAccepted, string $clientIp, string $clientAdmin): void
    {
        $body = $identity + [
            'aup_accepted' => $aupAccepted,
            'client_ip' => $clientIp,
            'client_admin' => $clientAdmin,
        ];

        if ($this->mockTransport !== null && isset($this->mockTransport['identity_put'])) {
            /** @var array<string, mixed> $mock */
            $mock = $this->mockTransport['identity_put'];
            if (($mock['ok'] ?? true) === false) {
                throw new AddonServerException((string) ($mock['error'] ?? 'Identity rejected.'));
            }
        } else {
            $accessToken = $this->getAccessToken();
            if ($accessToken === null) {
                throw new AddonNotActivatedException('MarbleSend SMTP via Amazon SES is not activated. Please purchase credits first.');
            }
            $this->callRemote('/v1/addon/smtp-relay/identity', $body, method: 'PUT', headers: ['Authorization: Bearer ' . $accessToken]);
        }

        $this->saveSetting(self::IDENTITY_COMPLETE_KEY, '1');
    }

    /**
     * Pulls SES bounce/complaint feedback for this account from the relay (cursor = last event id
     * already processed). Returns an empty page when the add-on is not activated. Read-only.
     *
     * @return array{events: list<array{id: int, event_type: string, bounce_type: ?string, recipient: string, provider_message_id: string}>, next_after: int, has_more: bool}
     *
     * @throws AddonServerException
     * @throws AddonUnreachableException
     */
    public function pullEvents(int $after, int $limit = 100): array
    {
        $empty = ['events' => [], 'next_after' => $after, 'has_more' => false];

        if ($this->mockTransport !== null && isset($this->mockTransport['events'])) {
            /** @var array<string, mixed> $mock */
            $mock = $this->mockTransport['events'];
            $response = $mock;
        } else {
            $accessToken = $this->getAccessToken();
            if ($accessToken === null) {
                return $empty;
            }
            $response = $this->callRemote(
                '/v1/addon/smtp-relay/events?after=' . $after . '&limit=' . max(1, min(200, $limit)),
                [],
                method: 'GET',
                headers: ['Authorization: Bearer ' . $accessToken],
            );
        }

        $events = [];
        foreach (is_array($response['events'] ?? null) ? $response['events'] : [] as $e) {
            if (!is_array($e) || !isset($e['id'], $e['event_type'], $e['recipient'])) {
                continue;
            }
            $events[] = [
                'id' => (int) $e['id'],
                'event_type' => (string) $e['event_type'],
                'bounce_type' => isset($e['bounce_type']) ? (string) $e['bounce_type'] : null,
                'recipient' => (string) $e['recipient'],
                'provider_message_id' => (string) ($e['provider_message_id'] ?? ''),
            ];
        }

        return [
            'events' => $events,
            'next_after' => (int) ($response['next_after'] ?? $after),
            'has_more' => (bool) ($response['has_more'] ?? false),
        ];
    }

    public function checkBalance(): int
    {
        return $this->getCachedBalance() ?? 0;
    }

    /**
     * @return list<array{id: int, idempotency_key: string, credits_delta: int, balance_after: int, description: string, created_at: string}>
     */
    public function getRecentLedger(int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = Db::pdo()->prepare(
            "SELECT id, idempotency_key, credits_delta, balance_after, description, created_at
             FROM cm_addon_ledger
             WHERE addon_type = 'smtp_relay'
             ORDER BY id DESC LIMIT {$limit}",
        );
        $stmt->execute();
        /** @var list<array{id: int|string, idempotency_key: string, credits_delta: int|string, balance_after: int|string, description: string, created_at: string}> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'id' => (int) $row['id'],
                'idempotency_key' => (string) $row['idempotency_key'],
                'credits_delta' => (int) $row['credits_delta'],
                'balance_after' => (int) $row['balance_after'],
                'description' => (string) $row['description'],
                'created_at' => (string) $row['created_at'],
            ];
        }

        return $result;
    }

    /**
     * Returns the current balance information.
     *
     * @return array{balance: int, starter_credits: int, updated_at: ?string, is_active: bool, max_send_rate: int, block: array{reason: string, at: string}|null}
     */
    public function balance(bool $refreshRemote = false): array
    {
        $accessToken = $this->getAccessToken();
        $isActive = ($accessToken !== null);

        if ($refreshRemote && $isActive) {
            try {
                $response = $this->callRemote('/v1/addon/balance', [], method: 'GET', headers: ['Authorization: Bearer ' . $accessToken]);
                if (isset($response['balance'])) {
                    $this->updateCachedBalance((int) $response['balance']);
                    // The relay only answers balance for an ACTIVE account, so a suspension is over;
                    // if another block still applies, the next send records it again.
                    $this->clearBlock();
                }
                if (isset($response['max_send_rate']) && is_numeric($response['max_send_rate'])) {
                    $this->updateMaxSendRate((int) $response['max_send_rate']);
                }
            } catch (Throwable) {
                // Keep current cached balance on refresh error
            }
        }

        $cached = $this->getCachedBalance();
        $updatedAt = $this->getCachedBalanceUpdatedAt();
        $starter = $this->getStarterCredits($refreshRemote);

        return [
            // Before the add-on account exists the page shows the starter credits the install will receive. An edition
            // that receives none (Community, or a paused Pro) has nothing until it buys a pack, so it shows 0.
            'balance' => $cached ?? (Edition::can('starter_credits_free') ? $starter : 0),
            'starter_credits' => $starter,
            'updated_at' => $updatedAt,
            'is_active' => $isActive,
            'max_send_rate' => $this->getMaxSendRate(),
            'block' => $this->getBlock(),
        ];
    }

    public function recordLedger(string $idempotencyKey, int $delta, int $balanceAfter, string $description): bool
    {
        try {
            $stmt = Db::pdo()->prepare(
                'INSERT IGNORE INTO cm_addon_ledger (addon_type, idempotency_key, credits_delta, balance_after, description)
                 VALUES (:addon_type, :idempotency_key, :credits_delta, :balance_after, :description)',
            );
            $stmt->execute([
                'addon_type' => 'smtp_relay',
                'idempotency_key' => $idempotencyKey,
                'credits_delta' => $delta,
                'balance_after' => $balanceAfter,
                'description' => $description,
            ]);

            // INSERT IGNORE: 0 rows = this idempotency key was already recorded (a repeat poll).
            return $stmt->rowCount() === 1;
        } catch (Throwable) {
            // Ignore duplicate insert errors for idempotency
            return false;
        }
    }

    public function getAccessToken(): ?string
    {
        $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'smtp_relay_access_token_enc'");
        $stmt->execute();
        $val = $stmt->fetchColumn();

        if ($val === false || $val === null || $val === 'null') {
            return null;
        }

        $decoded = Json::decode((string) $val);
        if (!is_string($decoded) || $decoded === '') {
            return null;
        }

        try {
            return Crypto::decrypt($decoded);
        } catch (Throwable) {
            return null;
        }
    }

    public function saveAccessToken(string $plainToken): void
    {
        $encrypted = Crypto::encrypt($plainToken);
        $this->saveSetting('smtp_relay_access_token_enc', Json::encode($encrypted));
    }

    public function getCachedBalance(): ?int
    {
        $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'smtp_relay_balance_cached'");
        $stmt->execute();
        $val = $stmt->fetchColumn();

        if ($val === false || $val === null || $val === 'null') {
            return null;
        }

        $decoded = Json::decode((string) $val);

        return is_numeric($decoded) ? (int) $decoded : null;
    }

    public function updateCachedBalance(int $balance): void
    {
        $this->saveSetting('smtp_relay_balance_cached', Json::encode($balance));
        $this->saveSetting('smtp_relay_balance_updated_at', Json::encode(gmdate('c')));
    }

    public function getMaxSendRate(): int
    {
        if (self::$cachedMaxSendRate !== null) {
            return self::$cachedMaxSendRate;
        }

        $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'smtp_relay_max_send_rate'");
        $stmt->execute();
        $val = $stmt->fetchColumn();

        if ($val === false || $val === null || $val === 'null') {
            return self::$cachedMaxSendRate = self::DEFAULT_MAX_SEND_RATE;
        }

        $decoded = Json::decode((string) $val);

        return self::$cachedMaxSendRate = (is_numeric($decoded) && (int) $decoded > 0)
            ? (int) $decoded
            : self::DEFAULT_MAX_SEND_RATE;
    }

    public function updateMaxSendRate(int $rate): void
    {
        if ($rate > 0) {
            self::$cachedMaxSendRate = $rate;
            $this->saveSetting('smtp_relay_max_send_rate', Json::encode($rate));
        }
    }

    public static function resetMaxSendRateCache(): void
    {
        self::$cachedMaxSendRate = null;
    }

    /**
     * Lists custom sender domains and quota usage.
     *
     * @return array{ok: bool, quota: array{max_custom_domains: int, used_custom_domains: int, available_slots: int}, identities: list<array<string,mixed>>}
     */
    public function getIdentities(): array
    {
        if ($this->mockTransport !== null && isset($this->mockTransport['identities'])) {
            /** @var array{ok: bool, quota: array{max_custom_domains: int, used_custom_domains: int, available_slots: int}, identities: list<array<string,mixed>>} $res */
            $res = $this->mockTransport['identities'];

            return $res;
        }

        $accessToken = $this->getAccessToken();
        if ($accessToken === null) {
            return [
                'ok' => true,
                'quota' => ['max_custom_domains' => 1, 'used_custom_domains' => 0, 'available_slots' => 1],
                'identities' => [],
            ];
        }

        try {
            return $this->callRemote('/v1/addon/smtp-relay/identities', [], method: 'GET', headers: ['Authorization: Bearer ' . $accessToken]);
        } catch (AddonUnreachableException $e) {
            if ($this->isLocalOrMock()) {
                return [
                    'ok' => true,
                    'quota' => ['max_custom_domains' => 1, 'used_custom_domains' => 0, 'available_slots' => 1],
                    'identities' => [],
                ];
            }
            throw new AddonServerException('Failed to fetch sender identities: ' . $e->getMessage(), $e);
        }
    }

    /**
     * Registers a new custom sender domain for Easy DKIM.
     *
     * @return array{ok: bool, domain: string, status: string, dns_records: list<array{type: string, name: string, value: string, ttl: int}>}
     */
    public function createIdentity(string $domain): array
    {
        if ($this->mockTransport !== null && isset($this->mockTransport['create_identity'])) {
            /** @var array{ok: bool, domain: string, status: string, dns_records: list<array{type: string, name: string, value: string, ttl: int}>} $res */
            $res = $this->mockTransport['create_identity'];

            return $res;
        }

        $accessToken = $this->getAccessToken() ?? $this->autoActivateLocal();
        if ($accessToken === null) {
            throw new AddonNotActivatedException('Amazon SES relay is not activated. Please purchase credits first.');
        }

        try {
            return $this->callRemote('/v1/addon/smtp-relay/identities', ['domain' => $domain], method: 'POST', headers: ['Authorization: Bearer ' . $accessToken]);
        } catch (AddonUnreachableException $e) {
            if ($this->isLocalOrMock()) {
                $cleanDomain = strtolower(trim($domain));
                $token1 = substr(bin2hex(random_bytes(12)), 0, 24);
                $token2 = substr(bin2hex(random_bytes(12)), 0, 24);
                $token3 = substr(bin2hex(random_bytes(12)), 0, 24);

                return [
                    'ok' => true,
                    'domain' => $cleanDomain,
                    'status' => 'pending',
                    'dns_records' => [
                        ['type' => 'CNAME', 'name' => "{$token1}._domainkey.{$cleanDomain}", 'value' => "{$token1}.dkim.amazonses.com", 'ttl' => 3600],
                        ['type' => 'CNAME', 'name' => "{$token2}._domainkey.{$cleanDomain}", 'value' => "{$token2}.dkim.amazonses.com", 'ttl' => 3600],
                        ['type' => 'CNAME', 'name' => "{$token3}._domainkey.{$cleanDomain}", 'value' => "{$token3}.dkim.amazonses.com", 'ttl' => 3600],
                    ],
                ];
            }
            throw new AddonServerException('Failed to register domain identity: ' . $e->getMessage(), $e);
        }
    }

    /**
     * Verifies DKIM status of a custom domain with AWS SES.
     *
     * @return array{ok: bool, domain: string, status: string, message: string}
     */
    public function verifyIdentity(string $domain): array
    {
        if ($this->mockTransport !== null && isset($this->mockTransport['verify_identity'])) {
            /** @var array{ok: bool, domain: string, status: string, message: string} $res */
            $res = $this->mockTransport['verify_identity'];

            return $res;
        }

        $accessToken = $this->getAccessToken() ?? $this->autoActivateLocal();
        if ($accessToken === null) {
            throw new AddonNotActivatedException('Amazon SES relay is not activated.');
        }

        try {
            return $this->callRemote('/v1/addon/smtp-relay/identities/' . urlencode($domain) . '/verify', [], method: 'POST', headers: ['Authorization: Bearer ' . $accessToken]);
        } catch (AddonUnreachableException $e) {
            if ($this->isLocalOrMock()) {
                return [
                    'ok' => true,
                    'domain' => $domain,
                    'status' => 'verified',
                    'message' => 'Domain verified successfully in mock/local environment.',
                ];
            }
            throw new AddonServerException('Failed to verify domain identity: ' . $e->getMessage(), $e);
        }
    }

    /**
     * Deletes a custom domain identity and releases 1 slot.
     *
     * @return array{ok: bool, deleted: bool, domain: string, message: string}
     */
    public function deleteIdentity(string $domain): array
    {
        if ($this->mockTransport !== null && isset($this->mockTransport['delete_identity'])) {
            /** @var array{ok: bool, deleted: bool, domain: string, message: string} $res */
            $res = $this->mockTransport['delete_identity'];

            return $res;
        }

        $accessToken = $this->getAccessToken();
        if ($accessToken === null) {
            throw new AddonNotActivatedException('Amazon SES relay is not activated.');
        }

        try {
            return $this->callRemote('/v1/addon/smtp-relay/identities/' . urlencode($domain), [], method: 'DELETE', headers: ['Authorization: Bearer ' . $accessToken]);
        } catch (AddonUnreachableException $e) {
            if ($this->isLocalOrMock()) {
                return [
                    'ok' => true,
                    'deleted' => true,
                    'domain' => $domain,
                    'message' => 'Domain identity deleted successfully in mock/local environment.',
                ];
            }
            throw new AddonServerException('Failed to delete domain identity: ' . $e->getMessage(), $e);
        }
    }

    /**
     * Fetches public pricing from vendor license server.
     *
     * @return array{ok: bool, product: string, starter_credits?: int, pricing: array<string, mixed>}
     */
    public function getPricing(bool $forceRefresh = false): array
    {
        if ($this->mockTransport !== null && isset($this->mockTransport['pricing'])) {
            /** @var array{ok: bool, product: string, starter_credits?: int, pricing: array<string, mixed>} $res */
            $res = $this->mockTransport['pricing'];

            return $res;
        }

        if (!$forceRefresh) {
            $cached = $this->getCachedPricing();
            if ($cached !== null) {
                return $cached;
            }
        }

        try {
            $pricing = $this->callRemote('/v1/public/pricing?product=marblesend', [], method: 'GET');
            if (isset($pricing['ok']) && $pricing['ok'] === true) {
                $this->saveCachedPricing($pricing);

                return $pricing;
            }
        } catch (Throwable) {
            // Fallback dynamic pricing structure
        }

        return [
            'ok' => true,
            'product' => 'marblesend',
            'starter_credits' => 100,
            'pricing' => [
                'starter_credits' => 100,
                'addon_ses' => [
                    ['item_key' => 'ses_10k', 'name' => 'Amazon SES Relay 10k Credits', 'description' => '10,000 email dispatches via managed Amazon SES relay', 'price_usd' => 5, 'price_idr' => 75000, 'metadata' => ['credits' => 10000], 'sort_order' => 1],
                    ['item_key' => 'ses_50k', 'name' => 'Amazon SES Relay 50k Credits', 'description' => '50,000 email dispatches via managed Amazon SES relay', 'price_usd' => 20, 'price_idr' => 300000, 'metadata' => ['credits' => 50000], 'sort_order' => 2],
                    ['item_key' => 'ses_100k', 'name' => 'Amazon SES Relay 100k Credits', 'description' => '100,000 email dispatches via managed Amazon SES relay', 'price_usd' => 35, 'price_idr' => 525000, 'metadata' => ['credits' => 100000], 'sort_order' => 3],
                    ['item_key' => 'ses_250k', 'name' => 'Amazon SES Relay 250k Credits (Bulk)', 'description' => '250,000 email dispatches via managed Amazon SES relay for high-volume senders', 'price_usd' => 75, 'price_idr' => 1125000, 'metadata' => ['credits' => 250000], 'sort_order' => 4],
                    ['item_key' => 'ses_extra_domain', 'name' => 'Amazon SES Extra Custom Domain Slot', 'description' => '1 additional verified custom sender domain slot', 'price_usd' => 15, 'price_idr' => 225000, 'metadata' => ['extra_domains' => 1], 'sort_order' => 5],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getCachedPricing(): ?array
    {
        $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'vendor_pricing_cached'");
        $stmt->execute();
        $val = $stmt->fetchColumn();
        if ($val === false || $val === null || $val === 'null') {
            return null;
        }

        $stmtT = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'vendor_pricing_cached_at'");
        $stmtT->execute();
        $timeVal = $stmtT->fetchColumn();
        if ($timeVal !== false && $timeVal !== null && $timeVal !== 'null') {
            $ts = strtotime((string) Json::decode((string) $timeVal));
            if ($ts !== false && (time() - $ts) > 300) {
                return null;
            }
        }

        $decoded = Json::decode((string) $val);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array<string, mixed> $pricing
     */
    public function saveCachedPricing(array $pricing): void
    {
        $this->saveSetting('vendor_pricing_cached', Json::encode($pricing));
        $this->saveSetting('vendor_pricing_cached_at', Json::encode(gmdate('c')));
    }

    /**
     * Gets the configured starter free credits for Amazon SES Relay (default: 100).
     */
    public function getStarterCredits(bool $forceRefresh = false): int
    {
        try {
            $pricing = $this->pricingForPage($forceRefresh);
            if (isset($pricing['starter_credits'])) {
                return (int) $pricing['starter_credits'];
            }
            if (isset($pricing['pricing']['starter_credits'])) {
                return (int) $pricing['pricing']['starter_credits'];
            }
        } catch (Throwable) {
        }

        return 100;
    }

    public function getCachedBalanceUpdatedAt(): ?string
    {
        $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'smtp_relay_balance_updated_at'");
        $stmt->execute();
        $val = $stmt->fetchColumn();

        if ($val === false || $val === null || $val === 'null') {
            return null;
        }

        $decoded = Json::decode((string) $val);

        return is_string($decoded) ? $decoded : null;
    }

    /**
     * Pricing for the Settings page, which every admin load renders. An unregistered Community install has not asked the
     * vendor for anything, so it reads only the cache here; the admin's own actions (Buy, claim) go through getPricing().
     *
     * @return array<string, mixed>
     */
    private function pricingForPage(bool $forceRefresh): array
    {
        if ((new LicenseService())->isUnregisteredCommunity()) {
            return $this->getCachedPricing() ?? [];
        }

        return $this->getPricing($forceRefresh);
    }

    private function saveSetting(string $key, string $value): void
    {
        $stmt = Db::pdo()->prepare(
            'INSERT INTO cm_settings (`key`, `value`) VALUES (:key, :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
        );
        $stmt->execute(['key' => $key, 'value' => $value]);
    }

    private function isLocalOrMock(): bool
    {
        $baseUrl = rtrim((string) Config::get('LICENSE_SERVER_URL', ''), '/');
        $env = (string) Config::get('APP_ENV', 'production');

        return $baseUrl === '' || $env === 'local';
    }

    /**
     * Silently provisions a mock access token + starter credit balance in local/dev
     * environments only. Vendor's `/v1/addon/checkout-session` (and the payment webhook
     * top-up branch) are not implemented yet — outside local/mock, this returns null and
     * the caller throws AddonNotActivatedException, since there is no real activation path
     * to fall back to (a genuine purchase via startCheckout()/pollCheckout() is required).
     */
    private function autoActivateLocal(): ?string
    {
        if (!$this->isLocalOrMock()) {
            return null;
        }

        $token = 'mock_ses_token_' . bin2hex(random_bytes(16));
        $this->saveAccessToken($token);
        $starter = $this->getStarterCredits();
        $this->updateCachedBalance($starter);
        $this->recordLedger('auto_activate_' . bin2hex(random_bytes(6)), $starter, $starter, 'Auto-activated local/dev starter credits');

        return $token;
    }

    /**
     * @param array<string,mixed> $body
     * @param string[] $headers
     * @return array<string,mixed>
     */
    private function callRemote(string $path, array $body, string $method = 'POST', array $headers = []): array
    {
        $baseUrl = rtrim((string) Config::get('LICENSE_SERVER_URL', ''), '/');
        if ($baseUrl === '') {
            throw new AddonServerException('LICENSE_SERVER_URL is not configured.');
        }

        $ch = curl_init();
        if ($ch === false) {
            throw new AddonServerException('Failed to initialize cURL.');
        }

        $responseBody = '';
        $defaultHeaders = ['Content-Type: application/json', 'Accept: application/json'];
        $allHeaders = array_merge($defaultHeaders, $headers);

        $opts = [
            CURLOPT_URL => $baseUrl . $path,
            CURLOPT_HTTPHEADER => $allHeaders,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_CONNECTTIMEOUT => self::HTTP_TIMEOUT_SEC,
            CURLOPT_TIMEOUT => self::HTTP_TIMEOUT_SEC,
            CURLOPT_USERAGENT => 'MarbleSend/1.0 (+https://marblesend.com)',
            CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$responseBody): int {
                if (strlen($responseBody) + strlen($chunk) > self::MAX_RESPONSE_BYTES) {
                    return -1;
                }
                $responseBody .= $chunk;

                return strlen($chunk);
            },
        ];

        if ($method === 'POST') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = Json::encode($body);
        } elseif ($method === 'PUT') {
            $opts[CURLOPT_CUSTOMREQUEST] = 'PUT';
            $opts[CURLOPT_POSTFIELDS] = Json::encode($body);
        } elseif ($method === 'DELETE') {
            $opts[CURLOPT_CUSTOMREQUEST] = 'DELETE';
            if (!empty($body)) {
                $opts[CURLOPT_POSTFIELDS] = Json::encode($body);
            }
        } elseif ($method === 'GET') {
            $opts[CURLOPT_HTTPGET] = true;
        }

        curl_setopt_array($ch, $opts);
        $execResult = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($execResult === false) {
            throw new AddonUnreachableException('Could not connect to addon server: ' . $curlError);
        }

        try {
            $decoded = Json::decode($responseBody);
            $parsed = is_array($decoded) ? $decoded : [];
        } catch (Throwable) {
            $parsed = [];
        }

        if ($statusCode === 402) {
            throw new InsufficientCreditsException('Insufficient credits on server.');
        }

        if ($statusCode >= 400) {
            $errCode = (string) ($parsed['code'] ?? 'ADDON_ERROR');
            $detailMsg = isset($parsed['details']) && is_array($parsed['details']) && isset($parsed['details']['message']) && is_string($parsed['details']['message'])
                ? $parsed['details']['message']
                : '';
            $errMsg = (string) ($parsed['error'] ?? $parsed['message'] ?? ('Add-on server returned HTTP ' . $statusCode));
            if ($errCode === 'INSUFFICIENT_CREDITS') {
                throw new InsufficientCreditsException($errMsg);
            }
            $blocked = RelayBlockedException::fromRelayCode($errCode);
            if ($blocked !== null) {
                $this->rememberBlock($blocked->getReason());
                throw $blocked;
            }
            if (($rejected = UnsubscribeUrlRejectedException::fromRelayAnswer($parsed)) !== null) {
                throw $rejected;
            }
            if ($errCode === 'DOMAIN_NOT_VERIFIED' || preg_match("/Domain '([^']+)' is not verified/i", $errMsg, $m)) {
                $unverifiedDomain = isset($parsed['details']) && is_array($parsed['details']) && isset($parsed['details']['domain']) && is_string($parsed['details']['domain'])
                    ? $parsed['details']['domain']
                    : (isset($parsed['domain']) && is_string($parsed['domain']) ? $parsed['domain'] : ($m[1] ?? ''));
                throw new AddonServerException($this->formatUnverifiedDomainError($unverifiedDomain));
            }
            if ($detailMsg !== '' && !str_contains($errMsg, $detailMsg)) {
                $errMsg .= ' (' . $detailMsg . ')';
            }
            throw new AddonServerException($errMsg);
        }

        return $parsed;
    }

    /**
     * Format a user-friendly, actionable error message when sending from an unverified custom domain in SES.
     */
    public function formatUnverifiedDomainError(string $domain): string
    {
        $domain = trim($domain);
        if ($domain === '') {
            $domain = 'your-domain.com';
        }

        return __('settings.smtp.ses.error.domain_not_verified', ['domain' => $domain]);
    }
}
