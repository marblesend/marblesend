<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Config;
use App\Lib\Crypto;
use App\Lib\Db;
use App\Lib\DemoMode;
use App\Lib\Edition;
use App\Lib\I18n;
use App\Lib\Json;
use App\Lib\Version;
use PDO;
use Throwable;

/**
 * Licensing / update-gating, verified against the vendor-operated
 * License Server (a separate service) via a signed License Grant Token (LGT) — NOT a
 * local HMAC over the whole stored blob.
 *
 * Why a signed token: an HMAC keyed by
 * ENCRYPTION_KEY protects against tampering by someone who does NOT have
 * that key. It provides zero protection against
 * the buyer editing their own DB — because the buyer's install
 * also holds ENCRYPTION_KEY. An LGT is signed by the License Server's
 * private Ed25519 key, which never leaves that service; this install only
 * ever holds the public key, so a locally-forged "active" status cannot
 * produce a signature that verifies.
 *
 * LGT wire format (as issued by the License Server):
 * `base64url(payload_json) . "." . base64url(raw_64_byte_signature)`. This
 * is NOT a generic JWT — no header segment, no "alg" field. The signature
 * covers the raw UTF-8 bytes of the base64url-decoded payload segment
 * EXACTLY as the server serialized them; re-serializing the decoded payload
 * with json_encode() before verifying would almost certainly produce
 * different bytes (key order, escaping) and make every real token fail
 * verification. Always verify signature-over-raw-bytes first, decode second.
 *
 * cm_settings['license'] shape (JSON, read/written only by this class):
 *   purchase_code_enc      string   AES-256-GCM (Crypto), decrypted only to
 *                                   build outgoing requests.
 *   domain                 string   normalized domain this was activated for.
 *   server_status           string|null  last explicit status word the server
 *                                   returned: active|invalid|revoked|lapsed|
 *                                   domain_mismatch, or null before first
 *                                   contact.
 *   grant                  string|null  current LGT string. Only ever
 *                                   non-null when server_status === 'active'
 *                                   (mirrors the remote contract: grant is
 *                                   always null for any other status).
 *   last_valid_issued_at   string|null  ISO8601 issued_at of the last grant
 *                                   that passed signature + anti-rollback
 *                                   checks — kept even after a later revoke
 *                                   so a captured pre-revoke LGT can't be
 *                                   replayed later.
 *   tier                   string|null
 *   activated_at           string|null  first successful activate() call.
 *   last_verified_at       string|null  last contact that got an explicit
 *                                   (non-network-error) response.
 *   last_error             string|null  last transport/protocol failure
 *                                   message, cleared on the next explicit
 *                                   response. Diagnostic only — never gates
 *                                   isLicensed().
 *
 * Grace period math: computed from the LGT's OWN
 * server-issued valid_until timestamp plus license_grace_days, never from
 * "time since we last successfully checked" — the latter can be reset
 * indefinitely by an attacker winding the local clock back before each
 * check. now > valid_until but <= valid_until+grace -> still licensed
 * (state 'grace', banner). now > valid_until+grace -> soft-locked (state
 * 'expired'). An explicit non-active response from the server (revoked/
 * invalid/lapsed/domain_mismatch) soft-locks immediately with no grace
 * period at all — grace only covers the "couldn't reach the server"
 * case, not "the server said no".
 */
final class LicenseService
{
    private const PRODUCT = 'marblesend';

    /**
     * Values of the update policy. 'manual_only', 'external_update' and 'all' come from the vendor's per-channel policy (the
     * license server's check-update answer). 'major_not_covered' is decided here, in checkForUpdates(): the newest release
     * is a later major version than the installed one and the vendor offers no automatic update for it.
     */
    private const UPDATE_POLICIES = ['manual_only', 'external_update', 'all', 'major_not_covered'];

    /** Terms (in years) a license's direct support period can be extended by. */
    public const RENEWAL_YEARS = [1, 2];

    /** The longer timeout for creating a hosted checkout: the License Server calls the payment provider before it answers. */
    private const CHECKOUT_TIMEOUT_SEC = 15;

    /** What the license server may answer to a refund request or a refund status question; anything else reads as 'unknown'. */
    private const REFUND_CODES = ['ok', 'not_supported', 'not_active', 'domain_mismatch', 'no_payment', 'window_expired', 'already_requested', 'license_not_found'];
    private const REFUND_REQUEST_STATUSES = ['pending', 'approved', 'rejected', 'succeeded'];
    private const REFUND_REASON_MAX = 300;

    /**
     * Pinned trust anchors (pin at
     * least one known kid in the client build, never trust
     * /.well-known/license-keys as the sole source). Values are the full
     * SPKI DER, base64-encoded, as registered in the License Server's D1
     * (44 bytes: 12-byte fixed Ed25519 SPKI header + 32-byte raw public
     * key) — the last 32 bytes are what sodium_crypto_sign_verify_detached()
     * needs. This is the production key for kid 2026-11-lgt-2 (the License
     * Server's current signing key) — safe to hardcode: it is a public key,
     * distributing it is the entire point.
     *
     * The previous key (kid 2026-09-lgt-1) was retired on purpose and is no
     * longer pinned: a grant that names it answers 'unknown_kid', is not
     * applied, and the install keeps the last grant it verified. A later
     * rotation that has to keep still-valid grants verifying adds the new kid
     * here and keeps the old one for one release, then drops it.
     */
    private const PINNED_SIGNING_KEYS = [
        '2026-11-lgt-2' => 'MCowBQYDK2VwAyEAB1XLEwQlGtyLVzJRJNDrBTW/G8EcUw/aaNU9qJXJvpM=',
    ];

    private const DEFAULT_GRACE_DAYS = 30;
    private const DEFAULT_RECHECK_DAYS = 7;
    /** The free Community licence is re-checked monthly; its grant is issued for the same span plus the usual day of slack. */
    private const COMMUNITY_RECHECK_DAYS = 30;
    /** How long the one-off challenge of a Community registration can be answered (seconds). */
    private const COMMUNITY_PROOF_TTL_SEC = 600;
    private const HTTP_TIMEOUT_SEC = 8;
    private const MAX_RESPONSE_BYTES = 65536;
    // Release notes carry the technical notes of every published release (~10 KB each), so they get a larger cap.
    private const RELEASE_NOTES_MAX_BYTES = 1048576;

    /** @var array<string,string>|null test-only override, see setPinnedKeysForTesting() */
    private static ?array $pinnedKeysOverride = null;

    /**
     * True only when APP_ENV is exactly 'local' — the single dev bypass, per
     * config.example.php's APP_ENV comment. A missing key, a typo or any other
     * word ('Production', 'prod', 'staging', '') is production, the same way
     * every other reader of APP_ENV treats it, so a forgotten or mistyped value
     * never opens the bypass. Centralized here so every call site (worker
     * checkLicense(), soft-lock guards, this class' own methods) gets the same
     * answer instead of re-deriving it.
     */
    public static function isLocalEnv(): bool
    {
        return (string) Config::get('APP_ENV', 'production') === 'local';
    }

    /**
     * Pure, local, no-network. This is what every soft-lock guard and the
     * worker's send-gating calls. Fails CLOSED on any ambiguity — a missing
     * sodium extension, a malformed stored blob, or an unrecognized grant
     * all mean "not licensed", never "assume fine".
     */
    public function isLicensed(): bool
    {
        // Demo mode stands in for a license: the installation is shown as active without holding one.
        if (self::isLocalEnv() || DemoMode::enabled()) {
            return true;
        }

        $computed = $this->computeState();

        // The free Community licence never lapses: its grant running out (grace, expired, relay out of reach) restricts nothing.
        return in_array($computed['state'], ['active', 'grace'], true) || self::holdsCommunityGrant($computed);
    }

    /**
     * True on a Community install that holds no stored licence. Such an install has not asked the vendor for anything yet,
     * so nothing may be sent to the vendor's host on its own (worker, dashboard, page loads): the first request is the
     * admin's own action (connect, buy, activate, check for updates). Pro files are never affected.
     */
    public function isUnregisteredCommunity(): bool
    {
        if (Edition::installed() !== Edition::COMMUNITY) {
            return false;
        }

        $license = $this->readLicense();

        return $license === null || $license['purchase_code_enc'] === null;
    }

    /**
     * True only when a signed grant that passes verifyGrant() carries a paid
     * tier ('regular' or 'extended') and the licence state is 'active' or
     * 'grace'. The tier comes from the verified grant payload alone, never
     * from the plain JSON wrapper in cm_settings, and the local/demo
     * bypasses of isLicensed() do not apply here.
     */
    public function isProLicensed(): bool
    {
        $computed = $this->computeState();

        if (!in_array($computed['state'], ['active', 'grace'], true)) {
            return false;
        }

        return in_array($computed['grant_payload']['tier'] ?? null, ['regular', 'extended'], true);
    }

    /**
     * Returns this install's own decrypted purchase code/license key, or null if it has never
     * been activated. Same decrypt pattern already used internally by verify()/
     * checkForUpdates() — the only public accessor for it, since readLicense() is private.
     * Callers that need a purchase_code for an outbound call (e.g. add-on checkout/claim
     * endpoints) must use this, never isLicensed() (a plain bool — array-accessing it is a
     * silent no-op in PHP, not an error, which is how this went unnoticed for so long).
     */
    public function getPurchaseCode(): ?string
    {
        $license = $this->readLicense();
        if ($license === null || $license['purchase_code_enc'] === null) {
            return null;
        }

        try {
            return Crypto::decrypt((string) $license['purchase_code_enc']);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Returns the verified entitlements dictionary from the signed License Grant Token (LGT).
     * Includes profile and sender limits: max_smtp_profiles, max_ses_profiles, extra_smtp_slots, etc.
     * In local development mode, generous defaults are returned (except on a Community edition, see below).
     *
     * @return array<string,mixed>
     */
    public function getEntitlements(): array
    {
        // Community: one own SMTP profile and one managed-relay profile, whatever the stored licence says and also in
        // development mode. Only creating another profile is refused (SmtpProfileController); profiles that already exist
        // keep working.
        if (Edition::current() === Edition::COMMUNITY) {
            return [
                'max_smtp_profiles' => 1,
                'max_ses_profiles' => 1,
            ];
        }

        if (self::isLocalEnv() || DemoMode::enabled()) {
            return [
                'max_smtp_profiles' => 999,
                'max_ses_profiles' => 999,
            ];
        }

        $computed = $this->computeState();
        $payload = $computed['grant_payload'] ?? null;
        $entitlements = $payload['entitlements'] ?? null;

        if (is_array($entitlements)) {
            return $entitlements;
        }

        // Safe fallback based on tier if entitlements dictionary is absent
        $license = $this->readLicense();
        $tier = (string) ($license['tier'] ?? 'regular');
        if ($tier === 'extended') {
            return [
                'max_smtp_profiles' => 10,
                'max_ses_profiles' => 5,
            ];
        }

        return [
            'max_smtp_profiles' => 2,
            'max_ses_profiles' => 1,
        ];
    }

    /**
     * Local /api/license/status projection.
     * The documented enum is only "active|expired|revoked" — it does
     * not anticipate a pre-activation install, so 'unlicensed' here is a
     * pragmatic fourth value for that case rather than forcing it into one
     * of the three (documented here, not silently invented).
     *
     * @return array<string,mixed>
     */
    public function status(): array
    {
        $license = $this->readLicense();
        $computed = $this->computeState();
        $community = self::holdsCommunityGrant($computed);

        $publicStatus = match (true) {
            self::isLocalEnv(), DemoMode::enabled() => 'active',
            $computed['state'] === 'active', $computed['state'] === 'grace' => 'active',
            // A Community grant that ran out is still an active Community licence (see isLicensed()).
            $community => 'active',
            $computed['state'] === 'expired' => 'expired',
            $computed['state'] === 'unlicensed' => 'unlicensed',
            default => 'revoked', // invalid / lapsed / domain_mismatch / signature failure
        };

        $licenseType = DemoMode::enabled() ? 'demo' : ($license['tier'] ?? null);
        $installed = Edition::installed();

        return [
            'status' => $publicStatus,
            // The effective edition and what is on disk. A paid key over Community files reports upgrade_required: the
            // key is fine, the files are not Pro's (the upgrade package replaces them).
            'edition' => Edition::current(),
            'installed_edition' => $installed,
            'has_pro_files' => Edition::hasProFiles(),
            'upgrade_required' => $installed === Edition::COMMUNITY && in_array($licenseType, ['regular', 'extended'], true),
            'license_type' => $licenseType,
            // A Community install whose last Connect did not complete: the License Server was reached and the attempt is on
            // record (so the install may still check for updates), but no usable licence came out of it. The screen offers
            // Connect again. Not for a paid key (that is not a Community registration) and not for a licence that is active.
            'connect_retry' => $installed === Edition::COMMUNITY
                && !DemoMode::enabled()
                && ($license['activated_at'] ?? null) !== null
                && !in_array($licenseType, ['regular', 'extended'], true)
                && $publicStatus !== 'active',
            'domain' => $license['domain'] ?? null,
            'activated_at' => $license['activated_at'] ?? null,
            'last_verified_at' => $license['last_verified_at'] ?? null,
            // A demo's own grant is never refreshed (its worker skips the license check) and lapses into the grace period for
            // good, but a demo is reported as active regardless: no countdown and no "verification pending" for its visitors.
            // A Community licence has no grace period to count down either.
            'grace_until' => (DemoMode::enabled() || $community) ? null : $computed['grace_until'],
            // null unless the install is inside its grace period (then 'failed' or 'not_checked', see graceReason()).
            'grace_reason' => (!DemoMode::enabled() && !$community && $computed['state'] === 'grace') ? $this->graceReason($license) : null,
            // Not in the base response shape — added so the Settings →
            // License UI can show an explicit "development mode"
            // notice instead of a bare "Active" with blank domain/dates,
            // which would otherwise look like a bug rather than the
            // deliberate isLocalEnv() bypass above.
            'dev_bypass' => self::isLocalEnv(),
            'demo' => DemoMode::enabled(),
        ];
    }

    /**
     * Activates against the License Server. Domain rebinding (releasing a
     * previously-bound domain) happens server-side — this call always sends
     * the CURRENT install's own domain.
     *
     * @throws LicenseRejectedException the server explicitly rejected the
     *         purchase code (bad/used/wrong-item) — maps to local 409.
     * @throws LicenseServerException transport/protocol failure (network,
     *         non-200, unknown product, malformed body) — maps to local 502.
     *         This is the one call site allowed to hard-fail (the
     *         only endpoint that blocks completion, and only at install
     *         time / explicit re-activation).
     * @return array<string,mixed> the status() projection after activation.
     */
    public function activate(string $purchaseCode): array
    {
        $purchaseCode = trim($purchaseCode);
        if ($purchaseCode === '') {
            throw new \InvalidArgumentException('Purchase code is required.');
        }

        $domain = $this->currentDomain();
        $response = $this->callRemote('/v1/license/activate', [
            'product' => self::PRODUCT,
            'purchase_code' => $purchaseCode,
            'domain' => $domain,
        ]);

        if ($response['valid'] !== true) {
            throw new LicenseRejectedException((string) ($response['message'] ?? 'This purchase code is not valid.'));
        }

        $outcome = $this->applyServerResponse($response, $domain, $purchaseCode, isActivation: true);
        if ($outcome !== 'active') {
            // The server said the activation succeeded, but what it sent us
            // doesn't check out locally (bad signature, an unrecognized
            // signing key, or a non-sensical issued_at). Unlike verify()
            // this is a fresh activation with no prior state to fall back
            // on — silently reporting "activated" while status() actually
            // reads unlicensed would be worse than surfacing the failure.
            throw new LicenseServerException(
                'The License Server issued a credential that could not be verified on this install. Please try again, or contact support if this persists.',
                'unverifiable_grant',
            );
        }

        return $this->status();
    }

    /**
     * Registers this install for a free Community key. The License Server proves the install controls its address before
     * it issues anything: it fetches a one-off nonce from this install's own public address
     * (GET /api/public/community-proof/:id, see communityProofNonce()) and compares its SHA-256 with the one sent here.
     * The issued key is stored encrypted next to its signed grant, and the challenge is removed. A paid licence on file is
     * never replaced: nothing is sent to the License Server then.
     *
     * @throws LicenseServerException 'paid_license_stored' (nothing was sent); the License Server's own refusals keep their
     *         server code (COMMUNITY_RATE_LIMITED, DOMAIN_PROOF_FAILED); otherwise the usual transport reasons.
     * @return array<string,mixed> the status() projection after registration.
     */
    public function registerCommunityKey(): array
    {
        $stored = $this->readLicense();
        if (in_array($stored['tier'] ?? null, ['regular', 'extended'], true)) {
            throw new LicenseServerException('A paid license is already stored on this install.', 'paid_license_stored');
        }

        $appUrl = (string) Config::get('APP_URL', '');
        $domain = $this->currentDomain();
        if ($domain === '' || $appUrl === '') {
            throw new LicenseServerException('APP_URL is not configured.', 'not_configured');
        }

        $challenge = [
            'id' => bin2hex(random_bytes(16)),
            'nonce' => bin2hex(random_bytes(32)),
            'expires_at' => time() + self::COMMUNITY_PROOF_TTL_SEC,
        ];
        Db::pdo()->prepare(
            "INSERT INTO cm_settings (`key`, `value`) VALUES ('community_proof', :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
        )->execute(['value' => Json::encode($challenge)]);

        $response = $this->callRemote('/v1/license/register-community', [
            'product' => self::PRODUCT,
            // As configured, not normalized: the server proves control of the address it is given and requires the same host here.
            'domain' => $this->configuredHost(),
            'app_url' => $appUrl,
            'challenge_id' => $challenge['id'],
            'nonce_sha256' => hash('sha256', $challenge['nonce']),
        ], self::MAX_RESPONSE_BYTES, self::CHECKOUT_TIMEOUT_SEC);

        $code = $response['purchase_code'] ?? null;
        if (($response['valid'] ?? null) !== true || !is_string($code) || trim($code) === '') {
            throw new LicenseServerException(
                (string) ($response['message'] ?? 'The License Server did not issue a Community key.'),
                'registration_refused',
            );
        }

        if ($this->applyServerResponse($response, $domain, $code, isActivation: true) !== 'active') {
            throw new LicenseServerException(
                'The License Server issued a credential that could not be verified on this install. Please try again, or contact support if this persists.',
                'unverifiable_grant',
            );
        }

        // The challenge is single-use: it is gone as soon as the registration worked. The re-check clock starts now.
        Db::pdo()->exec("DELETE FROM cm_settings WHERE `key` = 'community_proof'");
        $this->touchLastCheck();

        return $this->status();
    }

    /**
     * The nonce of the open registration challenge $id, or null for anything else (unknown, expired, already used). The
     * caller answers the same generic 404 for every null, so the answer never says whether an id ever existed.
     */
    public function communityProofNonce(string $id): ?string
    {
        $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'community_proof'");
        $stmt->execute();
        $row = $stmt->fetchColumn();
        if (!is_string($row)) {
            return null;
        }

        try {
            $challenge = Json::decode($row);
        } catch (\JsonException) {
            return null;
        }

        if (!is_array($challenge) || !is_string($challenge['id'] ?? null) || !is_string($challenge['nonce'] ?? null) || !is_int($challenge['expires_at'] ?? null)) {
            return null;
        }

        // Compared in constant time whatever the length of the id that was asked for.
        if (!hash_equals($challenge['id'], $id) || time() >= $challenge['expires_at']) {
            return null;
        }

        return $challenge['nonce'];
    }

    /**
     * Re-verifies the stored license. Called by worker.php's checkLicense()
     * step on a license_recheck_days cadence, and available for an
     * admin-triggered "Re-check now" action. Deliberately never throws for
     * a transport failure — the worker must tolerate this step failing
     * without crashing the run (Known Pitfall: cron can be force-killed,
     * and a licensing hiccup must never take the send queue down with it).
     * A network failure leaves the stored grant untouched and lets the
     * grace-period math in computeState() carry the install through it.
     *
     * @return array{contacted: bool, licensed: bool}
     */
    public function verify(): array
    {
        $this->touchLastCheck();

        $license = $this->readLicense();
        if ($license === null || $license['purchase_code_enc'] === null) {
            return ['contacted' => false, 'licensed' => $this->isLicensed()];
        }

        try {
            $purchaseCode = Crypto::decrypt((string) $license['purchase_code_enc']);
            $domain = (string) $license['domain'];
            $response = $this->callRemote('/v1/license/verify', [
                'product' => self::PRODUCT,
                'purchase_code' => $purchaseCode,
                'domain' => $domain,
            ]);
        } catch (Throwable $e) {
            $this->recordLastError($e->getMessage());

            return ['contacted' => false, 'licensed' => $this->isLicensed()];
        }

        $this->applyServerResponse($response, (string) $license['domain'], null, isActivation: false);

        return ['contacted' => true, 'licensed' => $this->isLicensed()];
    }

    /**
     * Admin-triggered "Re-check now": asks the License Server right away instead of waiting for the worker's
     * next due check. Same call as verify(); the answer adds what the screen needs to tell "the server confirmed
     * the license" apart from "the server could not be reached or did not confirm" (the stored grant is
     * untouched on a transport failure, so the badge alone would not change).
     *
     * @return array<string,mixed> status() plus `contacted` and `licensed`
     */
    public function recheck(): array
    {
        $result = $this->verify();

        return $this->status() + ['contacted' => $result['contacted'], 'licensed' => $result['licensed']];
    }

    /**
     * Worker step: calls verify() only when due —
     * internal date-check against license_last_check + license_recheck_days
     * (default 7), never a network call on every single worker invocation
     * (cron runs this every minute; checkLicense() only acts
     * when a re-check is due, not on every invocation).
     * A never-activated install (no purchase_code_enc yet) has nothing to
     * verify and is skipped entirely, without even touching
     * license_last_check — there is no point tracking a recheck cadence
     * for a license that was never activated in the first place.
     *
     * Deliberately never throws — WorkerRunner must be able to call this
     * unconditionally without risking the send loop below it. verify()
     * itself already swallows transport failures; this method's own DB
     * reads are the only other failure surface, left uncaught so a genuine
     * DB outage surfaces the same way every other worker step's DB access
     * already would (WorkerRunner is responsible for not letting this one
     * step's failure abort the whole invocation, same as runHousekeeping()).
     */
    public function checkIfDue(): void
    {
        if (DemoMode::enabled()) {
            return; // a demo holds no license, so there is nothing to re-check with the License Server
        }

        if (self::isLocalEnv()) {
            // Unlike isLicensed(), this bypass is load-bearing here, not
            // just a convenience: LICENSE_SERVER_URL is filled in even in
            // the dev config.php, so without this check a dev install with
            // a license activated (the Settings UI makes that
            // possible) would have every cron tick silently place a real
            // network call to the live, production License Server every
            // license_recheck_days. verify() itself is NOT guarded this
            // way — a deliberate admin-triggered "Re-check now" call (or a
            // test) must still be able to reach the server on purpose.
            return;
        }

        $license = $this->readLicense();
        if ($license === null || $license['purchase_code_enc'] === null) {
            return;
        }

        if ($this->isDueForRecheck()) {
            $this->verify();
        }
    }

    /**
     * @throws LicenseServerException when not licensed (mapped by the
     *         controller to 403 LICENSE_REQUIRED) or on transport failure.
     * @return array<string,mixed>
     */
    public function checkForUpdates(string $currentVersion): array
    {
        if (!$this->isLicensed()) {
            throw new LicenseServerException('License is not active. Update download access is denied.', 'license_required');
        }

        $license = $this->readLicense();
        if ($license === null || $license['purchase_code_enc'] === null) {
            throw new LicenseServerException('License is not active. Update download access is denied.', 'license_required');
        }

        $response = $this->callRemote('/v1/license/check-update', [
            'product' => self::PRODUCT,
            'purchase_code' => Crypto::decrypt((string) $license['purchase_code_enc']),
            'current_version' => $currentVersion,
            // What the FILES are: it only decides whether a Pro release of the installed version counts as an edition upgrade.
            'installed_edition' => Edition::installed(),
        ]);

        if ($response['valid'] !== true) {
            throw new LicenseServerException((string) ($response['message'] ?? 'License is not active. Update download access is denied.'), 'license_required');
        }

        $minPhp = $response['min_php_version'] ?? null;
        $publishedAt = $response['published_at'] ?? null;
        $policy = $response['update_policy'] ?? null;
        // Anything but a known policy means "manual download only": the safe reading when the server is odd.
        $policy = is_string($policy) && in_array($policy, self::UPDATE_POLICIES, true) ? $policy : 'manual_only';
        // Every release of the major version line the license covers is a normal update. A later major (2.x after 1.x) is a
        // different product version: unless the vendor offers it as an automatic update, say so instead of "download it".
        if (!in_array($policy, ['external_update', 'all'], true) && self::isLaterMajor((string) ($response['latest_version'] ?? ''), $currentVersion)) {
            $policy = 'major_not_covered';
        }

        // has_update is deliberately NOT forwarded: callers compare versions themselves (App\Lib\Version).
        return [
            'latest_version' => $response['latest_version'] ?? null,
            'download_url' => $response['download_url'] ?? null,
            'changelog_url' => $response['changelog_url'] ?? null,
            'is_security_critical' => ($response['is_security_critical'] ?? false) === true,
            // When the license's direct support period ends (null: no end date, or a License Server that does not say). It is
            // never a limit on updates: every release of the covered major version is free.
            'support_access_until' => self::isoOrNull($response['support_access_until'] ?? null),
            'min_php_version' => is_string($minPhp) ? $minPhp : null,
            'published_at' => is_string($publishedAt) ? $publishedAt : null,
            'update_policy' => $policy,
            // The edition of the offered release; null when the server does not say (read as Pro by the callers).
            'edition' => in_array($response['edition'] ?? null, [Edition::PRO, Edition::COMMUNITY], true) ? $response['edition'] : null,
            // Integrity fields for the in-app updater. Wrongly shaped values become null, never a partial guess.
            'zip_sha256' => self::matching($response['zip_sha256'] ?? null, '/^[0-9a-f]{64}$/'),
            'manifest_sha256' => self::matching($response['manifest_sha256'] ?? null, '/^[0-9a-f]{64}$/'),
            'manifest_sig' => self::matching($response['manifest_sig'] ?? null, '/^[A-Za-z0-9_-]{86}$/'),
            'release_kid' => self::matching($response['release_kid'] ?? null, '/^[A-Za-z0-9._-]{1,32}$/'),
            // While the refund window is open the Settings screen hides its manual "Download" link (the one-click updater and
            // install.php are not affected: they use download_url themselves). Absent or odd values read as "not in the window".
            'in_refund_window' => ($response['in_refund_window'] ?? false) === true,
            'refund_window_ends_at' => self::isoOrNull($response['refund_window_ends_at'] ?? null),
        ];
    }

    /** True when $latest is a valid version whose major number is higher than the installed version's. */
    private static function isLaterMajor(string $latest, string $installed): bool
    {
        $a = Version::normalize($latest);
        $b = Version::normalize($installed);

        return $a !== null && $b !== null && (int) explode('.', $a)[0] > (int) explode('.', $b)[0];
    }

    /**
     * The renewal offers (extend the direct support period by 1 or 2 years) with their current prices, from the
     * License Server's public price list. Empty when the server lists none or cannot be reached: the buttons then show
     * no price and the checkout names it.
     *
     * @return list<array{years:int,months:int,price_usd:float}>
     */
    public function renewalPricing(): array
    {
        if ($this->isUnregisteredCommunity()) {
            return []; // nothing to renew, and no request to the vendor before the admin has acted
        }

        try {
            // The time parameter keeps any shared cache between here and the License Server from serving an old price: the
            // price on the button must be the one the vendor has set right now.
            $response = $this->callRemote('/v1/public/pricing?product=' . self::PRODUCT . '&category=renewal&_=' . time(), [], 262144, self::HTTP_TIMEOUT_SEC, 'GET');
        } catch (LicenseServerException) {
            return [];
        }

        $offers = [];
        foreach (is_array($response['items'] ?? null) ? $response['items'] : [] as $item) {
            if (!is_array($item) || ($item['category'] ?? null) !== 'renewal') {
                continue;
            }
            $months = (int) ($item['update_months'] ?? 0);
            $price = $item['price_usd'] ?? null;
            if ($months <= 0 || $months % 12 !== 0 || !in_array($months / 12, self::RENEWAL_YEARS, true) || !is_numeric($price) || (float) $price <= 0) {
                continue;
            }
            $offers[$months] = ['years' => intdiv($months, 12), 'months' => $months, 'price_usd' => round((float) $price, 2)];
        }
        ksort($offers);

        return array_values($offers);
    }

    /**
     * Starts the checkout that extends this license's update and support period by $years (1 or 2). The License
     * Server picks the payment provider, prices the term itself and answers with the hosted checkout address;
     * nothing about the price comes from this install.
     *
     * @throws LicenseServerException 'license_required' without an active license; 'renewal_not_available' when the
     *         license cannot be extended (no update period, or not sold through a payment provider); 'unavailable' when
     *         the License Server does not offer renewals (yet); otherwise the usual transport reasons.
     * @return array{checkout_url:string,checkout_ref:string}
     */
    public function startRenewalCheckout(int $years): array
    {
        if (!in_array($years, self::RENEWAL_YEARS, true)) {
            throw new LicenseServerException('Unsupported renewal term.', 'request_error');
        }
        if (!$this->isLicensed()) {
            throw new LicenseServerException('License is not active.', 'license_required');
        }
        $purchaseCode = $this->getPurchaseCode();
        if ($purchaseCode === null) {
            throw new LicenseServerException('License is not active.', 'license_required');
        }

        try {
            $response = $this->callRemote('/v1/renewal/checkout-session', [
                'product' => self::PRODUCT,
                'purchase_code' => $purchaseCode,
                'term_years' => $years,
            ], self::MAX_RESPONSE_BYTES, self::CHECKOUT_TIMEOUT_SEC);
        } catch (LicenseServerException $e) {
            if ($e->serverCode() === 'RENEWAL_NOT_AVAILABLE') {
                throw new LicenseServerException($e->getMessage(), 'renewal_not_available', $e->httpStatus(), $e->serverCode());
            }
            if ($e->httpStatus() === 404 && $e->serverCode() !== 'UNKNOWN_PRODUCT') {
                // A License Server that predates renewals answers its generic 404.
                throw new LicenseServerException($e->getMessage(), 'unavailable', $e->httpStatus(), $e->serverCode());
            }
            throw $e;
        }

        $url = $response['checkout_url'] ?? null;
        $ref = $response['checkout_ref'] ?? null;
        if (!is_string($url) || !str_starts_with($url, 'https://') || !is_string($ref) || preg_match('/^[A-Za-z0-9_-]{8,80}$/', $ref) !== 1) {
            throw new LicenseServerException('License Server returned an unusable checkout.', 'malformed_response');
        }

        return ['checkout_url' => $url, 'checkout_ref' => $ref];
    }

    /**
     * Whether the renewal checkout $ref has been paid and applied. When it has, the stored grant is refreshed so the new
     * end date is known here too.
     *
     * @throws LicenseServerException on transport failure or a non-2xx answer
     * @return array{status:string,support_access_until:?string}
     */
    public function pollRenewalCheckout(string $ref): array
    {
        if (preg_match('/^[A-Za-z0-9_-]{8,80}$/', $ref) !== 1) {
            throw new LicenseServerException('Unknown checkout.', 'request_error');
        }

        $response = $this->callRemote('/v1/renewal/checkout-session/' . $ref, [], self::MAX_RESPONSE_BYTES, self::HTTP_TIMEOUT_SEC, 'GET');
        $completed = ($response['status'] ?? null) === 'completed';

        if ($completed) {
            // Best effort: the signed grant carries the new end date; a failed verify() keeps the stored grant.
            $this->verify();
        }

        return [
            'status' => $completed ? 'completed' : 'pending',
            // The license server names this field update_access_until (installed copies of earlier versions read that name).
            'support_access_until' => $completed ? self::isoOrNull($response['update_access_until'] ?? null) : null,
        ];
    }

    /**
     * What the Settings > License screen needs to decide whether to offer a refund request: the refund window, whether this
     * install can ask, and the state of a request already made. Never throws for "nothing to show" (never activated).
     *
     * @throws LicenseServerException on transport failure or a non-2xx answer (e.g. a relay that predates the endpoint)
     * @return array<string,mixed>
     */
    public function refundStatus(): array
    {
        $purchaseCode = $this->getPurchaseCode();
        if ($purchaseCode === null) {
            return self::refundProjection([]);
        }

        return self::refundProjection($this->callRemote('/v1/license/refund-status', [
            'product' => self::PRODUCT,
            'purchase_code' => $purchaseCode,
            'domain' => $this->currentDomain(),
        ]));
    }

    /**
     * Sends a refund request for an admin to review (nothing is refunded here). The reason is optional.
     *
     * @throws LicenseServerException not licensed on this install, or transport failure / non-2xx answer
     * @return array{submitted: bool, code: string, request: array<string,mixed>|null}
     */
    public function requestRefund(string $reason): array
    {
        $purchaseCode = $this->getPurchaseCode();
        if ($purchaseCode === null) {
            throw new LicenseServerException('License is not active.', 'license_required');
        }

        $body = [
            'product' => self::PRODUCT,
            'purchase_code' => $purchaseCode,
            'domain' => $this->currentDomain(),
            'locale' => I18n::locale(),
        ];
        $reason = trim($reason);
        if ($reason !== '') {
            $body['reason'] = mb_substr($reason, 0, self::REFUND_REASON_MAX);
        }

        $response = $this->callRemote('/v1/license/refund', $body);

        return [
            'submitted' => ($response['submitted'] ?? false) === true,
            'code' => self::refundCode($response['code'] ?? null),
            'request' => self::refundRequest($response['request'] ?? null),
        ];
    }

    /**
     * @param array<string,mixed> $response
     * @return array<string,mixed>
     */
    private static function refundProjection(array $response): array
    {
        $amount = $response['amount_cents'] ?? null;

        return [
            'window_open' => ($response['window_open'] ?? false) === true,
            'window_ends_at' => self::isoOrNull($response['window_ends_at'] ?? null),
            'eligible' => ($response['eligible'] ?? false) === true,
            'code' => self::refundCode($response['code'] ?? null),
            'amount_cents' => is_int($amount) && $amount >= 0 ? $amount : null,
            'reference' => self::matching($response['reference'] ?? null, '/^[A-Za-z0-9._:-]{1,80}$/'),
            'request' => self::refundRequest($response['request'] ?? null),
        ];
    }

    private static function refundCode(mixed $code): string
    {
        return is_string($code) && in_array($code, self::REFUND_CODES, true) ? $code : 'unknown';
    }

    /**
     * @return array{status: string, rejection_reason: string|null, requested_at: string|null}|null
     */
    private static function refundRequest(mixed $request): ?array
    {
        if (!is_array($request)) {
            return null;
        }
        $status = $request['status'] ?? null;
        if (!is_string($status) || !in_array($status, self::REFUND_REQUEST_STATUSES, true)) {
            return null;
        }
        $reason = $request['rejection_reason'] ?? null;
        $requestedAt = $request['requested_at'] ?? null;

        return [
            'status' => $status,
            'rejection_reason' => is_string($reason) && trim($reason) !== '' ? mb_substr(trim($reason), 0, 500) : null,
            'requested_at' => is_string($requestedAt) ? mb_substr($requestedAt, 0, 32) : null,
        ];
    }

    private static function isoOrNull(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T[\d:.]+(?:Z|[+-]\d{2}:\d{2})$/', $value) === 1 ? $value : null;
    }

    private static function matching(mixed $value, string $pattern): ?string
    {
        return is_string($value) && preg_match($pattern, $value) === 1 ? $value : null;
    }

    /**
     * Detailed release notes for every published release, from the vendor's license server. Gated exactly like
     * checkForUpdates(): needs an active license and the stored purchase code, so a lapsed or unlicensed install
     * simply does not get them (the caller falls back to the notes bundled with this version).
     *
     * @return list<array<string,mixed>> raw release rows as the server sent them (callers must validate/escape)
     */
    public function fetchReleaseNotes(): array
    {
        if (!$this->isLicensed()) {
            throw new LicenseServerException('License is not active. Release notes are not available.', 'license_required');
        }

        $license = $this->readLicense();
        if ($license === null || $license['purchase_code_enc'] === null) {
            throw new LicenseServerException('License is not active. Release notes are not available.', 'license_required');
        }

        $response = $this->callRemote('/v1/license/release-notes', [
            'product' => self::PRODUCT,
            'purchase_code' => Crypto::decrypt((string) $license['purchase_code_enc']),
        ], self::RELEASE_NOTES_MAX_BYTES);

        if (($response['valid'] ?? null) !== true) {
            throw new LicenseServerException((string) ($response['message'] ?? 'License is not active. Release notes are not available.'), 'license_required');
        }

        if (!is_array($response['releases'] ?? null)) {
            throw new LicenseServerException('License Server returned a malformed response.', 'malformed_response');
        }

        return array_values(array_filter($response['releases'], 'is_array'));
    }

    /**
     * Test-only: override the pinned key map so integration tests can sign
     * fixture grants with a throwaway keypair instead of the real
     * production private key (which does not exist in this repo). Mirrors
     * Crypto::configure()/reset()'s test-isolation pattern.
     *
     * @param array<string,string> $keys kid => base64 SPKI public key
     */
    public static function setPinnedKeysForTesting(array $keys): void
    {
        self::$pinnedKeysOverride = $keys;
    }

    public static function resetPinnedKeysForTesting(): void
    {
        self::$pinnedKeysOverride = null;
    }

    // --- Internals -----------------------------------------------------

    /**
     * @return array{state: string, grant_payload: ?array<string,mixed>, grace_until: ?string}
     */
    private function computeState(): array
    {
        $license = $this->readLicense();

        if ($license === null || $license['server_status'] === null) {
            return ['state' => 'unlicensed', 'grant_payload' => null, 'grace_until' => null];
        }

        if ($license['grant'] === null) {
            // No signed credential on file at all. Surface a known explicit
            // negative (revoked/invalid/lapsed/domain_mismatch) for the UI
            // when that's genuinely what's stored — but never trust the
            // wrapper's own server_status string as proof of 'active': that
            // field is plain JSON in cm_settings, not cryptographically
            // protected, so a hand-edited `"server_status":"active"` with no
            // matching grant (the literal tamper scenario)
            // must still fall through to 'invalid', not licensed.
            $knownNegative = ['invalid', 'revoked', 'lapsed', 'domain_mismatch'];
            $state = in_array($license['server_status'], $knownNegative, true) ? $license['server_status'] : 'invalid';

            return ['state' => $state, 'grant_payload' => null, 'grace_until' => null];
        }

        // A grant string is present: from here on its own signature and
        // embedded timestamps are the ONLY source of truth (threat model: local DB tampering) — the wrapper's server_status
        // field is informational for status()/the UI only and plays no
        // further part in this decision.

        $verification = $this->verifyGrant((string) $license['grant']);
        if ($verification['status'] !== 'ok') {
            // A stored grant that no longer verifies (tampered value, or a
            // kid we no longer recognize) is indistinguishable from "no
            // valid grant" at read time — this is exactly the tamper-
            // detection scenario the tests exercise (manual DB edit ->
            // signature mismatch -> invalid).
            return ['state' => 'invalid', 'grant_payload' => null, 'grace_until' => null];
        }

        $payload = $verification['payload'];
        if (($payload['product'] ?? null) !== self::PRODUCT || ($payload['domain'] ?? null) !== $license['domain']) {
            return ['state' => 'invalid', 'grant_payload' => null, 'grace_until' => null];
        }

        $validUntil = strtotime((string) ($payload['valid_until'] ?? ''));
        if ($validUntil === false) {
            return ['state' => 'invalid', 'grant_payload' => null, 'grace_until' => null];
        }

        $graceDays = $this->readIntSetting('license_grace_days', self::DEFAULT_GRACE_DAYS);
        $graceUntilTs = $validUntil + ($graceDays * 86400);
        $graceUntil = gmdate('Y-m-d\TH:i:s\Z', $graceUntilTs);
        $now = time();

        if ($now <= $validUntil) {
            return ['state' => 'active', 'grant_payload' => $payload, 'grace_until' => null];
        }

        if ($now <= $graceUntilTs) {
            return ['state' => 'grace', 'grant_payload' => $payload, 'grace_until' => $graceUntil];
        }

        return ['state' => 'expired', 'grant_payload' => $payload, 'grace_until' => $graceUntil];
    }

    /**
     * True when the verified grant is a Community one in any state that still has a payload (active, grace, expired).
     * The tier comes from the signed payload only.
     *
     * @param array{state: string, grant_payload: ?array<string,mixed>, grace_until: ?string} $computed
     */
    private static function holdsCommunityGrant(array $computed): bool
    {
        return in_array($computed['state'], ['active', 'grace', 'expired'], true)
            && ($computed['grant_payload']['tier'] ?? null) === 'community';
    }

    /**
     * Verifies an LGT's signature against the raw base64url-decoded payload
     * bytes (never a re-serialized copy) before touching its contents.
     *
     * @return array{status: 'ok'|'unknown_kid'|'invalid', payload: ?array<string,mixed>}
     */
    private function verifyGrant(string $lgt): array
    {
        $parts = explode('.', $lgt);
        if (count($parts) !== 2) {
            return ['status' => 'invalid', 'payload' => null];
        }

        try {
            $payloadBytes = self::base64UrlDecode($parts[0]);
            $signature = self::base64UrlDecode($parts[1]);
        } catch (\InvalidArgumentException) {
            return ['status' => 'invalid', 'payload' => null];
        }

        if (strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return ['status' => 'invalid', 'payload' => null];
        }

        try {
            $payload = Json::decode($payloadBytes);
        } catch (\JsonException) {
            return ['status' => 'invalid', 'payload' => null];
        }

        if (!is_array($payload) || !isset($payload['kid']) || !is_string($payload['kid'])) {
            return ['status' => 'invalid', 'payload' => null];
        }

        $pinned = self::$pinnedKeysOverride ?? self::PINNED_SIGNING_KEYS;
        if (!isset($pinned[$payload['kid']])) {
            return ['status' => 'unknown_kid', 'payload' => null];
        }

        $publicKeyDer = base64_decode($pinned[$payload['kid']], true);
        if ($publicKeyDer === false || strlen($publicKeyDer) < SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return ['status' => 'invalid', 'payload' => null];
        }

        // Fixed-length Ed25519 SPKI DER is always header(12) + 32 raw bytes;
        // the raw public key sodium needs is always the trailing 32 bytes.
        $publicKeyRaw = substr($publicKeyDer, -SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES);

        if (!function_exists('sodium_crypto_sign_verify_detached')) {
            // Fail closed — see class docblock: sodium missing means we
            // cannot verify at all, and "cannot verify" must never mean
            // "assume valid".
            return ['status' => 'invalid', 'payload' => null];
        }

        if (!sodium_crypto_sign_verify_detached($signature, $payloadBytes, $publicKeyRaw)) {
            return ['status' => 'invalid', 'payload' => null];
        }

        return ['status' => 'ok', 'payload' => $payload];
    }

    /**
     * Validates and stores a server response, applying the anti-rollback
     * check before ever overwriting a previously-trusted
     * grant. Unknown-kid responses are deliberately left un-applied —
     * neither trusted as a fresh grant nor allowed to clear the existing
     * one (tolerate an unrecognized kid during key rotation
     * by continuing to rely on the last known-good grant).
     *
     * @param array<string,mixed> $response
     * @return 'active'|'non_active'|'unverifiable'|'unknown_kid'|'rollback_rejected'
     *         what actually happened, so activate() (unlike verify(), which
     *         ignores this) can tell "you are now licensed" apart from
     *         every other outcome and fail loudly instead of reporting
     *         success while status() secretly reads unlicensed.
     */
    private function applyServerResponse(array $response, string $domain, ?string $purchaseCodeIfActivating, bool $isActivation): string
    {
        $existing = $this->readLicense() ?? [];
        $status = (string) ($response['status'] ?? 'invalid');
        $grant = $response['grant'] ?? null;
        $now = gmdate('Y-m-d\TH:i:s\Z');

        $next = $existing;
        $next['domain'] = $domain;
        $next['last_verified_at'] = $now;
        $next['last_error'] = null;

        if ($isActivation) {
            $next['purchase_code_enc'] = Crypto::encrypt((string) $purchaseCodeIfActivating);
            $next['activated_at'] = $existing['activated_at'] ?? $now;
        }

        if ($status !== 'active' || !is_string($grant)) {
            // Explicit non-active outcome: soft-lock immediately, but keep
            // last_valid_issued_at so a captured pre-revoke grant can't be
            // replayed back in later.
            //
            // Domain mismatch is a special case (the License Server's
            // verify endpoint): the remote still reports `status` as whatever the
            // license's own effective status is (usually 'active' — it's
            // active, just bound elsewhere), with the discriminator only in
            // `message: "domain_mismatch"` and grant: null. Map that into
            // server_status explicitly here, or a future reader would see
            // `"server_status":"active","grant":null` in the DB after a
            // reactivation-to-a-second-domain and reasonably conclude the
            // wrapper field is broken rather than correctly reflecting a
            // domain mismatch.
            $next['server_status'] = ($response['message'] ?? null) === 'domain_mismatch' ? 'domain_mismatch' : $status;
            $next['grant'] = null;
            $next['tier'] = $response['tier'] ?? ($existing['tier'] ?? null);
            $this->writeLicense($next);

            return 'non_active';
        }

        $verification = $this->verifyGrant($grant);
        if ($verification['status'] === 'unknown_kid') {
            // Don't trust as new, don't wipe the old — leave server_status/
            // grant/last_valid_issued_at untouched, but do record contact
            // metadata so the UI reflects that a check just happened.
            $next['server_status'] = $existing['server_status'] ?? null;
            $next['grant'] = $existing['grant'] ?? null;
            $next['last_valid_issued_at'] = $existing['last_valid_issued_at'] ?? null;
            $next['last_error'] = 'License Server issued a grant signed by an unrecognized key (kid). Keeping the last known-good license state.';
            $this->writeLicense($next);

            return 'unknown_kid';
        }

        if ($verification['status'] !== 'ok') {
            $next['last_error'] = 'Received a license grant with an invalid signature.';
            $this->writeLicense($next);

            return 'unverifiable';
        }

        $payload = $verification['payload'];
        $issuedAt = (string) ($payload['issued_at'] ?? '');
        $issuedAtTs = strtotime($issuedAt);
        $existingIssuedAt = $existing['last_valid_issued_at'] ?? null;
        $existingIssuedAtTs = $existingIssuedAt !== null ? strtotime((string) $existingIssuedAt) : false;

        if ($issuedAtTs === false || ($existingIssuedAtTs !== false && $issuedAtTs <= $existingIssuedAtTs)) {
            // Rollback/replay attempt (or a malformed issued_at) — reject
            // this grant outright, keep the existing state untouched.
            $next['last_error'] = 'Received a license grant that is not newer than the currently stored one; ignored.';
            $this->writeLicense($next);

            return 'rollback_rejected';
        }

        $next['server_status'] = 'active';
        $next['grant'] = $grant;
        $next['last_valid_issued_at'] = $issuedAt;
        $next['tier'] = $payload['tier'] ?? null;
        $this->writeLicense($next);

        return 'active';
    }

    /** The host of APP_URL as configured, in lower case: what the License Server fetches the Community proof from. */
    private function configuredHost(): string
    {
        $host = parse_url((string) Config::get('APP_URL', ''), PHP_URL_HOST);

        return is_string($host) ? strtolower($host) : '';
    }

    /**
     * The domain in the form the License Server binds it and signs it into a grant: lower case, without a trailing dot and
     * without a leading "www.". A grant is accepted only for the domain the install holds, so the install has to keep the same
     * form, or an address that begins with www. is refused its own license ("a grant for another domain").
     */
    private function currentDomain(): string
    {
        $host = rtrim($this->configuredHost(), '.');

        return str_starts_with($host, 'www.') && strlen($host) > 4 ? substr($host, 4) : $host;
    }

    /**
     * @param array<string,mixed> $body
     * @return array<string,mixed>
     */
    private function callRemote(
        string $path,
        array $body,
        int $maxBytes = self::MAX_RESPONSE_BYTES,
        int $timeoutSec = self::HTTP_TIMEOUT_SEC,
        string $method = 'POST',
    ): array {
        $baseUrl = rtrim((string) Config::get('LICENSE_SERVER_URL', ''), '/');
        if ($baseUrl === '') {
            throw new LicenseServerException('LICENSE_SERVER_URL is not configured.', 'not_configured');
        }

        $ch = curl_init();
        if ($ch === false) {
            throw new LicenseServerException('Failed to initialize cURL.', 'unreachable');
        }

        $responseBody = '';
        $tooLarge = false;

        $requestOptions = $method === 'GET'
            ? [CURLOPT_HTTPGET => true]
            : [CURLOPT_POST => true, CURLOPT_POSTFIELDS => Json::encode($body)];

        curl_setopt_array($ch, $requestOptions + [
            CURLOPT_URL => $baseUrl . $path,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 0,
            CURLOPT_CONNECTTIMEOUT => $timeoutSec,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'MarbleSend/1.0 (+https://marblesend.com)',
            CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$responseBody, &$tooLarge, $maxBytes): int {
                if (strlen($responseBody) + strlen($chunk) > $maxBytes) {
                    $tooLarge = true;

                    return -1;
                }
                $responseBody .= $chunk;

                return strlen($chunk);
            },
        ]);

        $execResult = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($tooLarge) {
            throw new LicenseServerException('License Server response exceeded the size limit.', 'malformed_response');
        }

        if ($execResult === false) {
            throw new LicenseServerException('Could not reach the License Server: ' . ($curlError !== '' ? $curlError : 'request failed'), 'unreachable');
        }

        // The status goes along with a malformed body too: a License Server that predates an endpoint answers its generic
        // plain-text 404, which callers (startRenewalCheckout) tell apart from a genuinely broken answer.
        try {
            $decoded = Json::decode($responseBody);
        } catch (\JsonException) {
            throw new LicenseServerException('License Server returned a malformed response.', 'malformed_response', $statusCode);
        }

        if (!is_array($decoded)) {
            throw new LicenseServerException('License Server returned a malformed response.', 'malformed_response', $statusCode);
        }

        if ($statusCode === 404 && ($decoded['code'] ?? null) === 'UNKNOWN_PRODUCT') {
            throw new LicenseServerException('This product is not registered on the License Server.', 'unknown_product');
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            $detail = (string) ($decoded['message'] ?? $decoded['error'] ?? '');
            $serverCode = is_string($decoded['code'] ?? null) ? mb_substr((string) $decoded['code'], 0, 64) : null;
            throw new LicenseServerException(
                'License Server returned HTTP ' . $statusCode . ($detail !== '' ? ': ' . $detail : ''),
                $statusCode >= 500 ? 'provider_unavailable' : 'request_error',
                $statusCode,
                $serverCode,
            );
        }

        return $decoded;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function readLicense(): ?array
    {
        $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'license'");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        $decoded = Json::decode((string) $row['value']);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array<string,mixed> $license
     */
    private function writeLicense(array $license): void
    {
        $defaults = [
            'purchase_code_enc' => null,
            'domain' => null,
            'server_status' => null,
            'grant' => null,
            'last_valid_issued_at' => null,
            'tier' => null,
            'activated_at' => null,
            'last_verified_at' => null,
            'last_error' => null,
        ];
        $license = [...$defaults, ...$license];

        $stmt = Db::pdo()->prepare(
            "INSERT INTO cm_settings (`key`, `value`) VALUES ('license', :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
        );
        $stmt->execute(['value' => Json::encode($license)]);
    }

    /**
     * license_last_check is stored as an ISO8601 string (touchLastCheck()),
     * matching the server-timestamp convention used everywhere else in this
     * class — never a raw Unix timestamp, and never compared as "days since
     * last check" against local wall-clock deltas beyond this one narrow
     * due-check purpose (unlike the grace-period math in computeState(),
     * which deliberately anchors to the LGT's own server-issued
     * valid_until instead — see the class docblock). A missing/malformed
     * value means "never checked", which is always due.
     */
    private function isDueForRecheck(): bool
    {
        $lastCheckTs = $this->lastCheckTimestamp();
        if ($lastCheckTs === null) {
            return true;
        }

        $default = ($this->readLicense()['tier'] ?? null) === 'community' ? self::COMMUNITY_RECHECK_DAYS : self::DEFAULT_RECHECK_DAYS;
        $recheckDays = $this->readIntSetting('license_recheck_days', $default);

        return time() >= $lastCheckTs + ($recheckDays * 86400);
    }

    /** When the License Server was last asked (an attempt, successful or not); null when never or unreadable. */
    private function lastCheckTimestamp(): ?int
    {
        $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'license_last_check'");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        try {
            $decoded = Json::decode((string) $row['value']);
        } catch (\JsonException) {
            return null;
        }

        if (!is_string($decoded)) {
            return null;
        }

        $ts = strtotime($decoded);

        return $ts === false ? null : $ts;
    }

    /**
     * Why an install is in its grace period, for the banner: 'failed' when the License Server was asked recently and
     * the attempt did not succeed, 'not_checked' when it has not been asked for longer than a re-check interval
     * (the worker / cron is not running, which is not a license problem). Only meaningful while in the grace period.
     *
     * @param array<string,mixed>|null $license
     */
    private function graceReason(?array $license): string
    {
        $lastError = trim((string) ($license['last_error'] ?? ''));
        $lastCheck = $this->lastCheckTimestamp();
        $recheckDays = $this->readIntSetting('license_recheck_days', self::DEFAULT_RECHECK_DAYS);
        $askedRecently = $lastCheck !== null && time() - $lastCheck <= ($recheckDays + 2) * 86400;

        return ($lastError !== '' && $askedRecently) ? 'failed' : 'not_checked';
    }

    private function touchLastCheck(): void
    {
        $stmt = Db::pdo()->prepare(
            "INSERT INTO cm_settings (`key`, `value`) VALUES ('license_last_check', :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
        );
        $stmt->execute(['value' => Json::encode(gmdate('Y-m-d\TH:i:s\Z'))]);
    }

    private function recordLastError(string $message): void
    {
        $license = $this->readLicense() ?? [];
        $license['last_error'] = $message;
        $this->writeLicense($license);
    }

    private function readIntSetting(string $key, int $default): int
    {
        $stmt = Db::pdo()->prepare('SELECT `value` FROM cm_settings WHERE `key` = :key');
        $stmt->execute(['key' => $key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return $default;
        }

        try {
            $decoded = Json::decode((string) $row['value']);
        } catch (\JsonException) {
            return $default;
        }

        // Accept numeric strings too: a value arriving from a JSON request
        // body (the Settings UI) is very often "30", not
        // 30 — Json::decode() would then return a string, and requiring
        // is_int() strictly would silently fall back to $default forever,
        // exactly the "backend computes correctly, wrong value silently
        // used" class of bug documented in Known Pitfalls.
        return is_numeric($decoded) ? (int) $decoded : $default;
    }

    private static function base64UrlDecode(string $data): string
    {
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new \InvalidArgumentException('Invalid base64url segment.');
        }

        return $decoded;
    }
}
