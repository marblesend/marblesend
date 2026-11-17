<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Applier;
use App\Lib\Edition;
use App\Lib\ReleasePackage;
use App\Lib\ReleaseSignature;
use App\Lib\Version;

/**
 * The steps of an update as the HTTP layer needs them, with no HTTP in it: what the update page may show, whether an
 * update may start, preparing the release (download, verify, unpack), applying it, finishing it and cancelling.
 *
 * Everything is built from an application folder and a storage folder, so the tests run it against a throwaway
 * installation. Nothing here may be pointed at a real installation by a test; the controller is the only place that
 * builds the default.
 */
final class UpdateOrchestrator
{
    /** What the update page is told when an update cannot start, one code at a time (the page maps codes to words). */
    public const BLOCKER_POLICY = 'update_policy';
    /** The newest release is a later major version than the license covers: not "download it yourself", and not something support can unlock. */
    public const BLOCKER_MAJOR_NOT_COVERED = 'major_not_covered';
    public const BLOCKER_DOWNGRADE = 'downgrade_not_allowed';
    public const BLOCKER_NO_UPDATE = 'no_update';
    public const BLOCKER_RECOVERY_KEY = 'recovery_key_missing';
    public const BLOCKER_UNFINISHED = 'unfinished_update';

    /** @var callable():array<string,mixed> */
    private $fetchInfo;

    /** @var array<string,mixed> */
    private array $options;

    /**
     * @param callable():array<string,mixed>|null $fetchInfo the license server's announcement; defaults to a fresh check
     * @param array<string,mixed>                 $options   test seams:
     *   installed         string       installed version (default: Version::current())
     *   latest            array|null   stored announcement (default: ReleaseWatcher::latest())
     *   recovery_token    string       RECOVERY_TOKEN of the installation (default: from Config)
     *   service           array        options passed to UpdateService
     *   applier           array        options passed to Applier
     *   finalizer         array        options passed to UpdateFinalizer
     *   history           array|null   stored update history (default: cm_settings)
     */
    public function __construct(
        private readonly string $appRoot,
        private readonly string $storageDir,
        ?callable $fetchInfo = null,
        array $options = [],
    ) {
        $this->fetchInfo = $fetchInfo ?? static fn (): array => (new LicenseService())->checkForUpdates(Version::current());
        $this->options = $options;
    }

    /**
     * The installation the application is running from.
     */
    public static function forThisInstallation(): self
    {
        $root = dirname(__DIR__, 2);

        return new self($root, $root . '/storage');
    }

    public function storageDir(): string
    {
        return $this->storageDir;
    }

    /**
     * @return array<string,mixed>
     */
    public function status(): array
    {
        $latest = $this->latest();
        $installed = $this->installed();
        $decision = $this->decision($latest);
        $available = $decision['ok'];
        $blockers = $this->blockers();

        $staged = $available ? $this->stagedRelease((string) $latest['version']) : null;
        $journal = $this->applier()->journal();

        return [
            'installed' => $installed,
            'latest' => $available ? [
                'version' => $latest['version'],
                'security' => ($latest['security'] ?? false) === true,
                'published_at' => $latest['published_at'] ?? null,
                'min_php' => $latest['min_php'] ?? null,
                'update_policy' => $latest['update_policy'] ?? 'manual_only',
                'support_access_until' => $latest['support_access_until'] ?? null,
            ] : null,
            'update_available' => $available,
            // A Pro release offered to Community files: installing it changes the edition of the installation.
            'edition_upgrade' => $available && $decision['upgrade'],
            // Community files with no stored licence: nothing has been asked of the vendor yet, and this page asks nothing.
            'community_unregistered' => Edition::installed() === Edition::COMMUNITY && (new LicenseService())->isUnregisteredCommunity(),
            // A Community install whose newest Pro release is older than the version it already runs.
            'pro_release_pending' => !$available && $latest !== null && Edition::installed() === Edition::COMMUNITY
                && $this->releaseEdition($latest) === Edition::PRO && Version::isNewer($installed, (string) $latest['version']),
            'target_edition' => $available ? $this->releaseEdition($latest) : null,
            'can_update' => $available && $blockers === [],
            'blockers' => $available ? $blockers : [],
            'environment' => $available ? $this->updateService()->checkEnvironment() : null,
            'phase' => $journal === null ? 'idle' : (string) $journal['phase'],
            'staged' => $staged === null ? null : [
                'version' => $staged['manifest']['version'],
                'migrations' => $staged['manifest']['migrations'],
                'files' => count($staged['manifest']['files']),
            ],
            'last' => $this->lastHistory(),
        ];
    }

    /**
     * Reasons an update cannot start now. Empty when it can.
     *
     * @return list<string>
     */
    public function blockers(): array
    {
        $latest = $this->latest();
        $decision = $this->decision($latest);
        if ($decision['code'] === 'downgrade_not_allowed') {
            return [self::BLOCKER_DOWNGRADE];
        }
        if (!$decision['ok']) {
            return [self::BLOCKER_NO_UPDATE];
        }
        $blockers = [];
        if (($latest['update_policy'] ?? null) === 'major_not_covered') {
            $blockers[] = self::BLOCKER_MAJOR_NOT_COVERED;
        } elseif (!in_array($latest['update_policy'] ?? null, ['external_update', 'all'], true)) {
            $blockers[] = self::BLOCKER_POLICY;
        }
        $environment = $this->updateService()->checkEnvironment();
        if ($environment !== null) {
            $blockers[] = 'environment_' . $environment['code'];
        }
        if ($this->recoveryToken() === '') {
            $blockers[] = self::BLOCKER_RECOVERY_KEY;
        }
        $journal = $this->applier()->journal();
        if ($journal !== null && !in_array((string) $journal['phase'], ['rolled_back', 'finalized'], true)) {
            $blockers[] = self::BLOCKER_UNFINISHED;
        }

        return $blockers;
    }

    /**
     * Downloads, verifies and unpacks the announced release. Safe to repeat: a zip that is already on disk and matches
     * is reused, so a retry after a host timeout spends no download.
     *
     * @return array<string,mixed> the UpdateService::stage() result, or ok=false with a blocker code
     */
    public function prepare(): array
    {
        $blockers = $this->blockers();
        if ($blockers !== []) {
            return ['ok' => false, 'code' => $blockers[0], 'detail' => implode(',', $blockers), 'retry_after' => null];
        }
        $result = $this->updateService()->stage();

        return [
            'ok' => $result['ok'], 'code' => $result['code'], 'detail' => $result['detail'], 'retry_after' => $result['retry_after'],
            'version' => $result['version'], 'downloaded' => $result['downloaded'],
        ];
    }

    /**
     * Replaces the files with the prepared release and leaves the site closed (see Applier). A release that comes with
     * database changes is only applied after the administrator confirmed a backup.
     *
     * @return array<string,mixed>
     */
    public function apply(bool $backupConfirmed): array
    {
        $blockers = $this->blockers();
        if ($blockers !== []) {
            return ['ok' => false, 'code' => $blockers[0], 'detail' => implode(',', $blockers), 'rolled_back' => false];
        }
        $latest = $this->latest();
        $staged = $latest === null ? null : $this->stagedRelease((string) $latest['version']);
        if ($staged === null) {
            return ['ok' => false, 'code' => 'not_prepared', 'detail' => 'the release has not been prepared', 'rolled_back' => false];
        }
        if ($staged['manifest']['migrations'] !== [] && !$backupConfirmed) {
            return ['ok' => false, 'code' => 'backup_unconfirmed', 'detail' => 'this release changes the database', 'rolled_back' => false];
        }

        return $this->applier(true)->apply($staged['dir']);
    }

    /**
     * Finishes an applied update. $token is the maintenance bypass token the request presented.
     *
     * @return array<string,mixed>
     */
    public function finalize(string $token): array
    {
        return (new UpdateFinalizer($this->appRoot, $this->storageDir, $this->applier(), (array) ($this->options['finalizer'] ?? [])))->finalize($token);
    }

    /**
     * Throws away a prepared release that was not applied (the download and the unpacked copy).
     *
     * @return array{ok:bool, code:?string}
     */
    public function cancel(): array
    {
        $journal = $this->applier()->journal();
        if ($journal !== null && !in_array((string) $journal['phase'], ['rolled_back', 'finalized'], true)) {
            return ['ok' => false, 'code' => self::BLOCKER_UNFINISHED];
        }
        $updates = $this->storageDir . '/updates';
        foreach (glob($updates . '/staging-*') ?: [] as $path) {
            ReleasePackage::removeTree($path, $updates);
        }
        foreach (glob($updates . '/release-*.zip*') ?: [] as $path) {
            ReleasePackage::removeTree($path, $updates);
        }

        return ['ok' => true, 'code' => null];
    }

    /**
     * Where the update stands while the site is closed. Read-only, for the page that waits for the outcome.
     *
     * @return array{phase:string}
     */
    public function progress(): array
    {
        $journal = $this->applier()->journal();

        return ['phase' => $journal === null ? 'idle' : (string) $journal['phase']];
    }

    /**
     * Asks this very installation to finish an applied update, as a separate request (so the NEW code runs it). Returns
     * the decoded answer, or null when the request could not be made at all (hosts that block requests to themselves),
     * in which case the browser has to ask.
     *
     * @return array<string,mixed>|null
     */
    public static function requestFinalize(string $url, string $token): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 600,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_MAXFILESIZE => 65536,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['X-Maintenance-Bypass: ' . $token, 'Accept: application/json', 'Content-Length: 0'],
        ]);
        $body = curl_exec($ch);
        $failed = $body === false || curl_errno($ch) !== 0;
        curl_close($ch);
        $data = !$failed && is_string($body) ? json_decode($body, true) : null;

        return is_array($data) ? $data : null;
    }

    /**
     * The staging folder of $version, if it holds a finished unpacking of a manifest that still verifies.
     *
     * @return array{dir:string, manifest:array<string,mixed>}|null
     */
    private function stagedRelease(string $version): ?array
    {
        if (Version::normalize($version) !== $version) {
            return null;
        }
        $dir = $this->storageDir . '/updates/staging-' . $version;
        $bytes = @file_get_contents($dir . '/manifest.json');
        $signature = @file_get_contents($dir . '/manifest.sig');
        if (!is_string($bytes) || !is_string($signature) || !ReleasePackage::isStaged($dir, $bytes)) {
            return null;
        }
        $checked = \App\Lib\ReleaseSignature::verify($bytes, $signature);
        if (!$checked['ok'] || $checked['manifest'] === null || $checked['manifest']['version'] !== $version) {
            return null;
        }

        return ['dir' => $dir, 'manifest' => $checked['manifest']];
    }

    /**
     * @return array<string,mixed>|null
     */
    private function latest(): ?array
    {
        return array_key_exists('latest', $this->options) ? $this->options['latest'] : ReleaseWatcher::latest();
    }

    /**
     * The edition rules for the announced release against the installed files.
     *
     * @param array<string,mixed>|null $latest
     *
     * @return array{ok:bool, code:?string, upgrade:bool}
     */
    private function decision(?array $latest): array
    {
        if ($latest === null) {
            return ['ok' => false, 'code' => 'no_update', 'upgrade' => false];
        }

        return ReleaseSignature::editionDecision(Edition::installed(), $this->releaseEdition($latest), (string) $latest['version'], $this->installed());
    }

    /**
     * @param array<string,mixed> $latest
     */
    private function releaseEdition(?array $latest): string
    {
        return ($latest['edition'] ?? null) === Edition::COMMUNITY ? Edition::COMMUNITY : Edition::PRO;
    }

    private function installed(): string
    {
        return (string) ($this->options['installed'] ?? Version::current());
    }

    private function recoveryToken(): string
    {
        $token = $this->options['recovery_token'] ?? \App\Lib\Config::get('RECOVERY_TOKEN', '');

        return is_string($token) ? $token : '';
    }

    /**
     * @return array<string,mixed>|null the most recent update attempt, newest first
     */
    private function lastHistory(): ?array
    {
        if (array_key_exists('history', $this->options)) {
            $list = $this->options['history'];
        } else {
            $stmt = \App\Lib\Db::pdo()->prepare('SELECT `value` FROM cm_settings WHERE `key` = :k');
            $stmt->execute(['k' => UpdateFinalizer::HISTORY_KEY]);
            $raw = $stmt->fetchColumn();
            $list = is_string($raw) ? json_decode($raw, true) : null;
        }

        return is_array($list) && isset($list[0]) && is_array($list[0]) ? $list[0] : null;
    }

    private function updateService(): UpdateService
    {
        return new UpdateService($this->storageDir, $this->fetchInfo, (array) ($this->options['service'] ?? []) + ['app_root' => $this->appRoot, 'installed' => $this->installed()]);
    }

    private function applier(bool $withWorkerLock = false): Applier
    {
        $options = (array) ($this->options['applier'] ?? []);
        if ($withWorkerLock && !isset($options['worker_lock'])) {
            // Loaded now, before the swap: after it the application classes on disk may be the new version's.
            $holder = 'update-' . bin2hex(random_bytes(6));
            class_exists(QueueService::class);
            $options['worker_lock'] = [
                'acquire' => static fn (): bool => QueueService::acquireWorkerLock($holder),
                'release' => static function () use ($holder): void {
                    QueueService::releaseWorkerLock($holder);
                },
            ];
        }

        return new Applier($this->appRoot, $this->storageDir, $options);
    }
}
