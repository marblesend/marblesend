<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Config;
use App\Lib\Crypto;
use App\Lib\Db;
use App\Lib\Edition;
use App\Lib\Json;
use Throwable;

/**
 * Service for MarbleSend Credits (AI Credits Add-on).
 * Provides curated, best-in-class models managed by MarbleSend.
 * Handles purchasing AI credits, balance caching, and delegated prompt generation
 * with strict idempotency.
 */
final class AiCreditsService
{
    public const DEFAULT_PROVIDER_NAME = 'MarbleSend AI';
    public const DEFAULT_MODEL_ID = 'default';
    private const NOT_ACTIVATED_MESSAGE = 'MarbleSend AI credits are not activated yet. Claim your free starter credits in Settings → AI Providers (MarbleSend AI Credits card), or buy credits there.';
    public const DEFAULT_CONTEXT_WINDOW = 128000;

    private const HTTP_TIMEOUT_SEC = 60;
    private const MAX_RESPONSE_BYTES = 2097152; // 2 MB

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
            'addon_type' => 'ai_credits',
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
            'addon_type' => 'ai_credits',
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
     * Starts checkout session for purchasing AI Credits.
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

        $body = self::checkoutBody($purchaseCode, $packageId ?? 'ai_100', $this->getAccessToken());

        try {
            $response = $this->callRemote('/v1/addon/checkout-session', $body);
            $checkoutUrl = (string) ($response['checkout_url'] ?? '');
            $checkoutRef = (string) ($response['checkout_ref'] ?? '');

            if ($checkoutUrl === '' || $checkoutRef === '') {
                throw new AddonServerException('Invalid checkout response from license server.');
            }

            AddonPurchaseNotifier::remember('ai', $checkoutRef, $packageId ?? 'ai_100');

            return [
                'checkout_url' => $checkoutUrl,
                'checkout_ref' => $checkoutRef,
            ];
        } catch (AddonUnreachableException $e) {
            // Only a genuinely unreachable server falls back to a mock in local/dev; real HTTP errors
            // (429, invalid pack...) must surface — see SmtpRelayService::startCheckout().
            if ($this->isLocalOrMock()) {
                $appUrl = rtrim((string) Config::get('APP_URL', 'http://localhost:8080'), '/');
                $mockRef = 'txn_ai_mock_' . bin2hex(random_bytes(8));

                return [
                    'checkout_url' => $appUrl . '/settings?tab=ai_providers&mock_checkout=' . $mockRef,
                    'checkout_ref' => $mockRef,
                ];
            }
            throw new AddonServerException('Failed to start AI credits checkout: ' . $e->getMessage(), $e);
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
                $balance = (int) ($mockPoll['balance'] ?? 50);
                $this->updateCachedBalance($balance);
                $this->recordLedger('initial_topup_' . $checkoutRef, $balance, $balance, 'Initial AI credits top-up');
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
                $inserted = $this->recordLedger('topup_' . $checkoutRef, $delta, $balance, 'AI credits purchase');

                return [
                    'status' => 'completed',
                    'balance' => $balance,
                    'purchase' => AddonPurchaseNotifier::finalize('ai', $checkoutRef, $inserted, $delta, $balance, fn (): array => $this->getPricing()),
                ];
            }

            return ['status' => 'pending'];
        } catch (AddonUnreachableException $e) {
            // Never mint a mock token over a real one because of a transient HTTP error (e.g. 429).
            if ($this->isLocalOrMock()) {
                $mockToken = 'mock_ai_token_' . bin2hex(random_bytes(16));
                $this->saveAccessToken($mockToken);
                $initialBalance = 50;
                $this->updateCachedBalance($initialBalance);
                $inserted = $this->recordLedger('topup_' . $checkoutRef, $initialBalance, $initialBalance, 'Sandbox AI credits top-up');

                return [
                    'status' => 'completed',
                    'balance' => $initialBalance,
                    'purchase' => AddonPurchaseNotifier::finalize('ai', $checkoutRef, $inserted, $initialBalance, $initialBalance, fn (): array => $this->getPricing()),
                ];
            }
            throw new AddonServerException('Failed to poll AI checkout status: ' . $e->getMessage(), $e);
        }
    }

    /**
     * Claims the advertised free starter AI credits directly from
     * the License Server — no payment transaction involved. Grants
     * exactly once per license; the access token is returned synchronously.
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
                $this->recordLedger('starter_grant', $res['balance'], $res['balance'], 'Free starter AI credits claimed');
            }

            return $res;
        }

        $purchaseCode = (new LicenseService())->getPurchaseCode();
        if ($purchaseCode === null) {
            throw new AddonNotActivatedException('MarbleSend must be licensed before claiming free AI credits.');
        }

        $body = self::claimStarterBody($purchaseCode, $this->getAccessToken());

        $response = $this->callRemote('/v1/addon/claim-starter', $body);
        $accessToken = (string) ($response['access_token'] ?? '');
        $balance = (int) ($response['balance'] ?? 0);

        if ($accessToken === '') {
            throw new AddonServerException('Invalid claim-starter response from license server.');
        }

        $this->saveAccessToken($accessToken);
        $this->updateCachedBalance($balance);
        $this->recordLedger('starter_grant', $balance, $balance, 'Free starter AI credits claimed');

        return ['ok' => true, 'access_token' => $accessToken, 'balance' => $balance];
    }

    /**
     * Free connectivity check behind "Test Provider" for the managed relay. generate() bills one credit per call, so a
     * connectivity test must never go through it. GET /v1/addon/balance is read-only on the server (it never touches
     * the ledger or the balance), authenticates the add-on token and reports the balance — which answers "reachable,
     * token valid, credits available". It does not run the vendor's upstream model; keeping that healthy is the vendor's
     * job, not something an admin should pay a credit to probe.
     *
     * @return array{balance: int, latency_ms: int}
     *
     * @throws AddonNotActivatedException
     * @throws InsufficientCreditsException
     * @throws AddonException
     */
    public function checkRelay(): array
    {
        $accessToken = $this->getAccessToken() ?? $this->autoActivateLocal();
        if ($accessToken === null) {
            throw new AddonNotActivatedException(self::NOT_ACTIVATED_MESSAGE);
        }

        $started = microtime(true);
        if ($this->mockTransport !== null && isset($this->mockTransport['balance_check'])) {
            /** @var array<string,mixed> $response */
            $response = $this->mockTransport['balance_check'];
        } else {
            $response = $this->callRemote('/v1/addon/balance', [], method: 'GET', headers: ['Authorization: Bearer ' . $accessToken]);
        }
        $latencyMs = (int) round((microtime(true) - $started) * 1000);

        if (!isset($response['balance'])) {
            throw new AddonServerException('Unexpected response from the MarbleSend AI server.');
        }

        $balance = (int) $response['balance'];
        $this->updateCachedBalance($balance);

        if ($balance < 1) {
            throw new InsufficientCreditsException('MarbleSend AI credits exhausted (0 remaining). Top up in Settings → AI Providers.');
        }

        return ['balance' => $balance, 'latency_ms' => $latencyMs];
    }

    /**
     * Executes AI generation via vendor relay, deducting 1 credit atomically with idempotency.
     *
     * @return array{content: string, tokens_in: ?int, tokens_out: ?int}
     *
     * @throws InsufficientCreditsException
     * @throws AddonNotActivatedException
     * @throws AddonServerException
     */
    public function generate(string $systemPrompt, string $userMessage, string $idempotencyKey, string $model = self::DEFAULT_MODEL_ID): array
    {
        $accessToken = $this->getAccessToken() ?? $this->autoActivateLocal();
        if ($accessToken === null) {
            throw new AddonNotActivatedException(self::NOT_ACTIVATED_MESSAGE);
        }

        $balance = $this->getCachedBalance();
        if ($balance !== null && $balance < 1) {
            throw new InsufficientCreditsException('MarbleSend AI credits exhausted (0 remaining). Top up in Settings → AI Providers.');
        }

        if ($this->hasLedgerKey($idempotencyKey)) {
            return [
                'content' => "SUBJECT: Special Offer Just for You\n---HTML---\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\"><tr><td align=\"center\"><p>Hello {{name}}, welcome to our newsletter!</p><p><a href=\"{{unsubscribe_link}}\">Unsubscribe</a></p></td></tr></table>",
                'tokens_in' => 85,
                'tokens_out' => 120,
            ];
        }

        if ($this->mockTransport !== null && isset($this->mockTransport['generate_error'])) {
            throw new AddonServerException((string) $this->mockTransport['generate_error']);
        }

        if ($this->mockTransport !== null && isset($this->mockTransport['generate'])) {
            /** @var array{content: string, tokens_in?: int, tokens_out?: int, balance_remaining?: int} $mockGen */
            $mockGen = $this->mockTransport['generate'];
            $newBalance = isset($mockGen['balance_remaining']) ? (int) $mockGen['balance_remaining'] : max(0, ($balance ?? 10) - 1);
            $this->updateCachedBalance($newBalance);
            $this->recordLedger($idempotencyKey, -1, $newBalance, 'AI generation via MarbleSend Relay (' . $model . ')');

            return [
                'content' => $mockGen['content'],
                'tokens_in' => $mockGen['tokens_in'] ?? 100,
                'tokens_out' => $mockGen['tokens_out'] ?? 250,
            ];
        }

        // Server contract (the license server's add-on generate route): one `prompt` string,
        // model chosen server-side by the vendor's default relay model. Response:
        // {ok, completion, credits_remaining} or {ok:false, code, balance} at HTTP 200.
        $body = [
            'idempotency_key' => $idempotencyKey,
            'prompt' => $systemPrompt . "\n\n---\n\n" . $userMessage,
        ];

        try {
            $response = $this->callRemote('/v1/addon/ai-credits/generate', $body, headers: ['Authorization: Bearer ' . $accessToken]);

            if (($response['ok'] ?? null) === false) {
                $code = (string) ($response['code'] ?? '');
                if (isset($response['balance'])) {
                    $this->updateCachedBalance((int) $response['balance']);
                }
                if ($code === 'INSUFFICIENT_CREDITS') {
                    throw new InsufficientCreditsException('MarbleSend AI credits exhausted (' . (int) ($response['balance'] ?? 0) . ' remaining). Top up in Settings → AI Providers.');
                }
                throw new AddonServerException('AI generation was rejected by the server' . ($code !== '' ? ' (' . $code . ')' : '') . '.');
            }

            $completion = $response['completion'] ?? null;
            if (!is_string($completion) || trim($completion) === '') {
                throw new AddonServerException('AI server returned an empty completion.');
            }

            $newBalance = (int) ($response['credits_remaining'] ?? max(0, ($balance ?? 10) - 1));
            $this->updateCachedBalance($newBalance);
            $this->recordLedger($idempotencyKey, -1, $newBalance, 'AI generation via MarbleSend Relay (' . $model . ')');

            return [
                'content' => $completion,
                'tokens_in' => isset($response['tokens_in']) ? (int) $response['tokens_in'] : null,
                'tokens_out' => isset($response['tokens_out']) ? (int) $response['tokens_out'] : null,
            ];
        } catch (InsufficientCreditsException $e) {
            throw $e;
        } catch (AddonUnreachableException $e) {
            if ($this->isLocalOrMock()) {
                $newBalance = max(0, ($balance ?? 50) - 1);
                $this->updateCachedBalance($newBalance);
                $this->recordLedger($idempotencyKey, -1, $newBalance, 'Local mock AI generation (' . $model . ')');

                $mockContent = "SUBJECT: Special Offer Just for You\n---HTML---\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\"><tr><td align=\"center\"><p>Hello {{name}}, welcome to our newsletter!</p><p><a href=\"{{unsubscribe_link}}\">Unsubscribe</a></p></td></tr></table>";

                return [
                    'content' => $mockContent,
                    'tokens_in' => 85,
                    'tokens_out' => 120,
                ];
            }
            throw new AddonServerException('MarbleSend AI service temporarily unavailable: ' . $e->getMessage(), $e);
        }
        // Any other Throwable (e.g. AddonServerException from a real, reachable server
        // returning a genuine error) propagates as-is — never synthesized into a fake
        // success, in local/mock or otherwise. See SmtpRelayService::sendRelayEmail().
    }

    public function checkBalance(): int
    {
        return $this->getCachedBalance() ?? 0;
    }

    public function hasLedgerKey(string $idempotencyKey): bool
    {
        $stmt = Db::pdo()->prepare(
            'SELECT 1 FROM cm_addon_ledger WHERE addon_type = :type AND idempotency_key = :key LIMIT 1',
        );
        $stmt->execute(['type' => 'ai_credits', 'key' => $idempotencyKey]);

        return $stmt->fetchColumn() !== false;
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
             WHERE addon_type = 'ai_credits'
             ORDER BY id DESC LIMIT {$limit}",
        );
        $stmt->execute();
        /** @var list<array{id: int|string, idempotency_key: string, credits_delta: int|string, balance_after: int|string, description: string, created_at: string}> $rows */
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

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
     * @return array{balance: int, updated_at: ?string, is_active: bool}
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
                }
            } catch (Throwable) {
                // Retain current cached balance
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
                'addon_type' => 'ai_credits',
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
        $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'ai_credits_access_token_enc'");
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
        $this->saveSetting('ai_credits_access_token_enc', Json::encode($encrypted));
    }

    public function getCachedBalance(): ?int
    {
        $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'ai_credits_balance_cached'");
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
        $this->saveSetting('ai_credits_balance_cached', Json::encode($balance));
        $this->saveSetting('ai_credits_balance_updated_at', Json::encode(gmdate('c')));
    }

    public function getCachedBalanceUpdatedAt(): ?string
    {
        $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'ai_credits_balance_updated_at'");
        $stmt->execute();
        $val = $stmt->fetchColumn();

        if ($val === false || $val === null || $val === 'null') {
            return null;
        }

        $decoded = Json::decode((string) $val);

        return is_string($decoded) ? $decoded : null;
    }

    /**
     * Fetches public pricing from vendor license server.
     *
     * @return array<string, mixed>
     */
    public function getPricing(bool $forceRefresh = false): array
    {
        if ($this->mockTransport !== null && isset($this->mockTransport['pricing'])) {
            /** @var array<string, mixed> $res */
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
            'ai_starter_credits' => 10,
            'default_ai_model' => [
                'provider_name' => 'OpenAI',
                'model_id' => 'gpt-4o-mini',
                'display_name' => 'GPT-4o Mini',
                'max_tokens' => 8192,
            ],
            'pricing' => [
                'starter_credits' => 100,
                'ai_starter_credits' => 10,
                'default_ai_model' => [
                    'provider_name' => 'OpenAI',
                    'model_id' => 'gpt-4o-mini',
                    'display_name' => 'GPT-4o Mini',
                    'max_tokens' => 8192,
                ],
                'addon_ai' => [
                    ['item_key' => 'ai_100', 'name' => 'MarbleSend AI 100 Credits', 'description' => '100 AI generation credits', 'price_usd' => 5, 'price_idr' => 75000, 'metadata' => ['credits' => 100], 'sort_order' => 1],
                    ['item_key' => 'ai_500', 'name' => 'MarbleSend AI 500 Credits', 'description' => '500 AI generation credits', 'price_usd' => 20, 'price_idr' => 300000, 'metadata' => ['credits' => 500], 'sort_order' => 2],
                    ['item_key' => 'ai_1000', 'name' => 'MarbleSend AI 1,000 Credits', 'description' => '1,000 AI generation credits', 'price_usd' => 35, 'price_idr' => 525000, 'metadata' => ['credits' => 1000], 'sort_order' => 3],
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
     * Gets the configured starter free credits for AI Credits (default: 10).
     */
    public function getStarterCredits(bool $forceRefresh = false): int
    {
        try {
            $pricing = $this->pricingForPage($forceRefresh);
            if (isset($pricing['ai_starter_credits'])) {
                return (int) $pricing['ai_starter_credits'];
            }
            if (isset($pricing['pricing']['ai_starter_credits'])) {
                return (int) $pricing['pricing']['ai_starter_credits'];
            }
        } catch (Throwable) {
        }

        return 10;
    }

    /**
     * Gets the configured default relay AI model from the License Server.
     *
     * @return array{provider_name: string, model_id: string, display_name: string, max_tokens: int}|null
     */
    public function getDefaultRelayModel(bool $forceRefresh = false): ?array
    {
        try {
            $pricing = $this->pricingForPage($forceRefresh);
            /** @var mixed $model */
            $model = $pricing['default_ai_model'] ?? ($pricing['pricing']['default_ai_model'] ?? null);
            if (is_array($model) && !empty($model['model_id'])) {
                return [
                    'provider_name' => (string) ($model['provider_name'] ?? 'MarbleSend AI'),
                    'model_id' => (string) $model['model_id'],
                    'display_name' => (string) ($model['display_name'] ?? $model['model_id']),
                    'max_tokens' => (int) ($model['max_tokens'] ?? 8192),
                ];
            }
        } catch (Throwable) {
        }

        return null;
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

        $token = 'mock_ai_token_' . bin2hex(random_bytes(16));
        $this->saveAccessToken($token);
        $starter = $this->getStarterCredits();
        $this->updateCachedBalance($starter);
        $this->recordLedger('auto_activate_' . bin2hex(random_bytes(6)), $starter, $starter, 'Auto-activated local/dev starter AI credits');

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
        }

        curl_setopt_array($ch, $opts);
        $execResult = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($execResult === false) {
            throw new AddonUnreachableException('Could not connect to AI addon server: ' . $curlError);
        }

        try {
            $decoded = Json::decode($responseBody);
            $parsed = is_array($decoded) ? $decoded : [];
        } catch (Throwable) {
            $parsed = [];
            if ($statusCode < 400) {
                throw new AddonServerException('Malformed response from AI addon server.');
            }
        }

        self::assertSuccessfulResponse($statusCode, $parsed);

        return $parsed;
    }

    /**
     * Maps an add-on server error response to an exception. A 4xx/5xx body must NEVER be
     * returned as if it were a successful result — generate() would otherwise report empty
     * "content" as success and debit a credit locally (same class of bug as the fake
     * "test email sent" in SmtpRelayService, fixed 18 Sept 2026).
     *
     * @param array<string,mixed> $parsed
     * @throws InsufficientCreditsException
     * @throws AddonServerException
     */
    public static function assertSuccessfulResponse(int $statusCode, array $parsed): void
    {
        if ($statusCode < 400) {
            return;
        }

        $errCode = (string) ($parsed['code'] ?? 'ADDON_ERROR');
        $errMsg = (string) ($parsed['error'] ?? $parsed['message'] ?? ('AI server returned HTTP ' . $statusCode));

        if ($statusCode === 402 || $errCode === 'INSUFFICIENT_CREDITS') {
            throw new InsufficientCreditsException($errMsg !== '' ? $errMsg : 'Insufficient credits on AI server.');
        }

        throw new AddonServerException($errMsg);
    }
}
