<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Checks that a release manifest was signed by the vendor's release key.
 *
 * A release zip carries `manifest.json` (every file with its sha256 and size, the version, the minimum PHP version,
 * the migrations and the files the release removes) and `manifest.sig` (a detached Ed25519 signature over the exact
 * bytes of that manifest). The checksum the license server reports for the zip protects against a damaged download;
 * only this signature protects against a zip that somebody else made, so nothing is extracted or applied before
 * verify() has said yes.
 *
 * The public keys are pinned in this file, separate from the key that signs license grants. The list is checked
 * against every pinned key rather than against a `kid` read from the unsigned side of the zip, and the manifest's own
 * (signed) `kid` must then name the key that verified it. Two keys can be pinned at once so a release signed with the
 * old key can carry the new one.
 *
 * Verification works on the raw bytes first and parses afterwards; a manifest that fails either step is rejected with
 * a short reason and no partial result. With no key pinned nothing verifies: the safe reading of "cannot verify".
 */
final class ReleaseSignature
{
    public const PRODUCT = 'marblesend';

    public const EDITION_PRO = 'pro';
    public const EDITION_COMMUNITY = 'community';

    /** Hard limits so a hostile manifest cannot make the check expensive. */
    public const MAX_MANIFEST_BYTES = 2097152;
    public const MAX_FILES = 5000;
    public const MAX_PATH_LENGTH = 200;

    /** Top-level paths an in-app update may write or remove. */
    public const UPDATER_PATHS = ['app/', 'public/', 'migrations/', 'vendor-lite/', 'worker.php', 'migrate.php', 'tools/reset-admin.php', 'LICENSE', 'NOTICE.md', 'TRADEMARK.md'];

    /** Paths that only a fresh installation writes. They are signed like everything else but never touched by an update. */
    public const INSTALL_ONLY_PATHS = ['storage/', '.htaccess', 'DEPLOYMENT.md'];

    /** Files an update must never replace or delete, whatever a manifest says. */
    public const PROTECTED_PATHS = ['app/config/config.php'];

    /**
     * Release public keys: kid => base64 of the Ed25519 public key in SPKI DER form (44 bytes, the format
     * `openssl pkey -pubout -outform DER` produces). Add a new key here, never remove a kid that a still-supported
     * release was signed with. The second key is a recovery key: it signs a release only when the first key is lost
     * or has to be retired, and that release carries the replacement.
     *
     * @var array<string,string>
     */
    private const PINNED_RELEASE_KEYS = [
        'rel-2026-a' => 'MCowBQYDK2VwAyEAVEX/W5UkavljBAKpNLKFU4Xo/frIIT/kd3xtDuBXSBw=',
        'rel-2026-r' => 'MCowBQYDK2VwAyEAnhEMzscmpnagfQG9FS2g0ZIaOU73XGJXo7JZlhQk+fQ=',
    ];

    /** @var array<string,string>|null */
    private static ?array $pinnedKeysOverride = null;

    /**
     * @param array<string,string>|null $keys kid => SPKI base64; null restores the pinned list
     */
    public static function overridePinnedKeys(?array $keys): void
    {
        self::$pinnedKeysOverride = $keys;
    }

    /**
     * @return array<string,string>
     */
    public static function pinnedKeys(): array
    {
        return self::$pinnedKeysOverride ?? self::PINNED_RELEASE_KEYS;
    }

    /**
     * @param string $manifestBytes contents of manifest.json, exactly as stored in the zip
     * @param string $signature     contents of manifest.sig (base64url, 64 bytes without padding; surrounding
     *                              whitespace is ignored)
     *
     * @return array{ok:bool, error:?string, manifest:?array<string,mixed>}
     */
    public static function verify(string $manifestBytes, string $signature): array
    {
        if (!function_exists('sodium_crypto_sign_verify_detached')) {
            return self::fail('the sodium extension is not available');
        }
        if ($manifestBytes === '' || strlen($manifestBytes) > self::MAX_MANIFEST_BYTES) {
            return self::fail('the manifest is empty or too large');
        }

        $raw = self::decodeSignature(trim($signature));
        if ($raw === null) {
            return self::fail('the signature is malformed');
        }

        $keys = self::pinnedKeys();
        if ($keys === []) {
            return self::fail('no release key is pinned in this installation');
        }

        $verifiedKid = null;
        foreach ($keys as $kid => $spki) {
            $public = self::rawPublicKey($spki);
            if ($public !== null && sodium_crypto_sign_verify_detached($raw, $manifestBytes, $public)) {
                $verifiedKid = (string) $kid;
                break;
            }
        }
        if ($verifiedKid === null) {
            return self::fail('the signature does not match any pinned release key');
        }

        $parsed = self::parseManifest($manifestBytes);
        if ($parsed['manifest'] === null) {
            return self::fail($parsed['error'] ?? 'the manifest is not valid');
        }
        if ($parsed['manifest']['kid'] !== $verifiedKid) {
            return self::fail('the manifest names a different release key than the one that signed it');
        }

        return ['ok' => true, 'error' => null, 'manifest' => $parsed['manifest']];
    }

    /**
     * Strict structural check of a manifest. Called after the signature is accepted, and on its own by tests.
     *
     * @return array{manifest:?array<string,mixed>, error:?string}
     */
    public static function parseManifest(string $manifestBytes): array
    {
        try {
            $data = json_decode($manifestBytes, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return ['manifest' => null, 'error' => 'the manifest is not valid JSON'];
        }
        if (!is_array($data) || array_is_list($data)) {
            return ['manifest' => null, 'error' => 'the manifest is not an object'];
        }

        if (($data['product'] ?? null) !== self::PRODUCT) {
            return ['manifest' => null, 'error' => 'the manifest is for a different product'];
        }
        $version = $data['version'] ?? null;
        if (!is_string($version) || preg_match('/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)$/', $version) !== 1) {
            return ['manifest' => null, 'error' => 'the manifest version is not a plain X.Y.Z version'];
        }
        $minPhp = $data['min_php'] ?? null;
        if (!is_string($minPhp) || preg_match('/^\d+\.\d+(\.\d+)?$/', $minPhp) !== 1) {
            return ['manifest' => null, 'error' => 'the manifest minimum PHP version is malformed'];
        }
        $kid = $data['kid'] ?? null;
        if (!is_string($kid) || preg_match('/^[A-Za-z0-9._-]{1,32}$/', $kid) !== 1) {
            return ['manifest' => null, 'error' => 'the manifest key id is malformed'];
        }

        // A manifest without the field is one of the releases published before there were two editions: all of them are Pro.
        $edition = array_key_exists('edition', $data) ? $data['edition'] : self::EDITION_PRO;
        if ($edition !== self::EDITION_PRO && $edition !== self::EDITION_COMMUNITY) {
            return ['manifest' => null, 'error' => 'the manifest edition is not a known edition'];
        }
        $data['edition'] = $edition;

        $extensions = $data['extensions'] ?? null;
        if (!is_array($extensions) || !array_is_list($extensions) || count($extensions) > 64) {
            return ['manifest' => null, 'error' => 'the manifest extension list is malformed'];
        }
        foreach ($extensions as $extension) {
            if (!is_string($extension) || preg_match('/^[a-z0-9_]{1,40}$/', $extension) !== 1) {
                return ['manifest' => null, 'error' => 'the manifest extension list is malformed'];
            }
        }

        $migrations = $data['migrations'] ?? null;
        if (!is_array($migrations) || !array_is_list($migrations) || count($migrations) > 500) {
            return ['manifest' => null, 'error' => 'the manifest migration list is malformed'];
        }
        foreach ($migrations as $migration) {
            if (!is_string($migration) || preg_match('/^[A-Za-z0-9._-]{1,120}\.sql$/', $migration) !== 1) {
                return ['manifest' => null, 'error' => 'the manifest migration list is malformed'];
            }
        }

        $files = $data['files'] ?? null;
        if (!is_array($files) || $files === [] || count($files) > self::MAX_FILES) {
            return ['manifest' => null, 'error' => 'the manifest file list is missing or too long'];
        }
        foreach ($files as $path => $entry) {
            $path = (string) $path;
            if (!self::isShippedPath($path)) {
                return ['manifest' => null, 'error' => 'the manifest lists a path outside the release layout'];
            }
            if (!is_array($entry) || !isset($entry['sha256'], $entry['size'])
                || !is_string($entry['sha256']) || preg_match('/^[a-f0-9]{64}$/', $entry['sha256']) !== 1
                || !is_int($entry['size']) || $entry['size'] < 0) {
                return ['manifest' => null, 'error' => 'the manifest lists a file without a valid checksum and size'];
            }
        }

        $collision = self::pathCollision(array_map('strval', array_keys($files)));
        if ($collision !== null) {
            return ['manifest' => null, 'error' => $collision];
        }

        $removed = $data['removed'] ?? null;
        if (!is_array($removed) || !array_is_list($removed) || count($removed) > self::MAX_FILES) {
            return ['manifest' => null, 'error' => 'the manifest removed-files list is malformed'];
        }
        foreach ($removed as $path) {
            if (!is_string($path) || !self::isUpdaterPath($path) || isset($files[$path])) {
                return ['manifest' => null, 'error' => 'the manifest removed-files list is malformed'];
            }
        }

        /** @var array<string,mixed> $data */
        return ['manifest' => $data, 'error' => null];
    }

    /**
     * Whether a release of $releaseEdition at $releaseVersion may replace an installation that has the files of
     * $installedEdition at $installedVersion. One table for every step of the update chain:
     *
     *   installed   release     version of the release          result
     *   community   community   newer                           accepted
     *   community   pro         the same or newer               accepted, an edition upgrade
     *   pro         pro         newer                           accepted
     *   pro         community   any                             downgrade_not_allowed
     *   anything else                                           not_newer
     *
     * $installedEdition is what the FILES are (Edition::installed()), never the effective edition: an install whose
     * license has lapsed still has the Pro files and must not be handed the Community ones.
     *
     * @return array{ok:bool, code:?string, upgrade:bool}
     */
    public static function editionDecision(string $installedEdition, string $releaseEdition, string $releaseVersion, string $installedVersion): array
    {
        if ($installedEdition === self::EDITION_PRO && $releaseEdition === self::EDITION_COMMUNITY) {
            return ['ok' => false, 'code' => 'downgrade_not_allowed', 'upgrade' => false];
        }
        $order = version_compare($releaseVersion, $installedVersion);
        $upgrade = $installedEdition === self::EDITION_COMMUNITY && $releaseEdition === self::EDITION_PRO;
        if ($order > 0 || ($order === 0 && $upgrade)) {
            return ['ok' => true, 'code' => null, 'upgrade' => $upgrade];
        }

        return ['ok' => false, 'code' => 'not_newer', 'upgrade' => false];
    }

    /**
     * Two entries that end up in the same place on a real filesystem, or a file that is also a folder, would turn one
     * entry into an overwrite of another. A signature does not prevent that, so the manifest itself must not allow it.
     *
     * @param list<string> $paths
     */
    private static function pathCollision(array $paths): ?string
    {
        $seen = [];
        foreach ($paths as $path) {
            $folded = strtolower($path);
            if (isset($seen[$folded])) {
                return 'the manifest lists two paths that differ only in letter case';
            }
            $seen[$folded] = true;
        }
        foreach ($paths as $path) {
            for ($slash = strpos($path, '/'); $slash !== false; $slash = strpos($path, '/', $slash + 1)) {
                if (isset($seen[strtolower(substr($path, 0, $slash))])) {
                    return 'the manifest lists a path that is both a file and a folder';
                }
            }
        }

        return null;
    }

    /**
     * Path rules shared with the code that extracts and applies a release: relative, normalised, inside the layout.
     */
    public static function isSafePath(string $path): bool
    {
        if ($path === '' || strlen($path) > self::MAX_PATH_LENGTH || preg_match('/[\x00-\x1f\x7f\\\\]/', $path) === 1) {
            return false;
        }
        if ($path[0] === '/' || str_ends_with($path, '/') || preg_match('#(^|/)\.\.?(/|$)#', $path) === 1 || str_contains($path, '//')) {
            return false;
        }

        return preg_match('#^[A-Za-z0-9._@+/-]+$#', $path) === 1;
    }

    /** A path that may appear in a manifest at all: the update layout or the install-only files. */
    public static function isShippedPath(string $path): bool
    {
        return self::isSafePath($path) && !in_array($path, self::PROTECTED_PATHS, true)
            && (self::isUpdaterPath($path) || self::matchesAny($path, self::INSTALL_ONLY_PATHS));
    }

    /** A path an in-app update is allowed to write or delete. */
    public static function isUpdaterPath(string $path): bool
    {
        return self::isSafePath($path) && !in_array($path, self::PROTECTED_PATHS, true)
            && self::matchesAny($path, self::UPDATER_PATHS);
    }

    /**
     * @param list<string> $roots entries ending in "/" are folders, the others are exact file names
     */
    private static function matchesAny(string $path, array $roots): bool
    {
        foreach ($roots as $root) {
            if (str_ends_with($root, '/') ? str_starts_with($path, $root) : $path === $root) {
                return true;
            }
        }

        return false;
    }

    private static function decodeSignature(string $signature): ?string
    {
        if (preg_match('/^[A-Za-z0-9_-]{86}$/', $signature) !== 1) {
            return null;
        }
        $raw = base64_decode(strtr($signature, '-_', '+/') . '==', true);
        if ($raw === false || strlen($raw) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return null;
        }

        // The last character carries four padding bits; a changed value there decodes to the same bytes. Accept only
        // the one canonical spelling so a signature has exactly one valid text form.
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=') === $signature ? $raw : null;
    }

    private static function rawPublicKey(string $spkiBase64): ?string
    {
        $der = base64_decode($spkiBase64, true);
        // Ed25519 SPKI: a fixed 12-byte header followed by the 32-byte key.
        if ($der === false || strlen($der) !== 12 + SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || !str_starts_with($der, hex2bin('302a300506032b6570032100') ?: "\0")) {
            return null;
        }

        return substr($der, -SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES);
    }

    /**
     * @return array{ok:false, error:string, manifest:null}
     */
    private static function fail(string $reason): array
    {
        return ['ok' => false, 'error' => $reason, 'manifest' => null];
    }
}
