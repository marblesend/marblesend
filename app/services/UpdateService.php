<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Config;
use App\Lib\Edition;
use App\Lib\ReleasePackage;
use App\Lib\ReleaseSignature;
use App\Lib\Version;

/**
 * Brings a signed release to this server and unpacks it next to the running code, without changing anything that
 * runs. The result is a finished staging folder under storage/updates/ that a later step can swap in.
 *
 * Order, each step safe to repeat:
 *   1. refuse early and for free: updates off, vendor policy, nothing newer, PHP/extension/disk problems, a release
 *      that was published without a signed manifest or with a key this version does not know;
 *   2. download the zip with cURL straight to disk (the license server counts every download, so a zip that is already
 *      on disk and matches the announced checksum is reused), refusing any address but the license server's own;
 *   3. verify the signature and that the zip contains exactly what the signed manifest lists (ReleasePackage);
 *   4. check that every folder the swap will write to can be written, and that the disk has room;
 *   5. unpack the update files into the staging folder, hashing each against the manifest.
 *
 * Failures are reported as a stable code plus a short English detail meant for logs, never as user text.
 */
final class UpdateService
{
    public const UPDATES_DIR = 'updates';

    private const LOCK_FILE = '.lock';
    private const MIN_FREE_BYTES = 157286400;
    private const MAX_STALE_PART_AGE = 3600;

    /** Policies under which the vendor allows code updates from its own server. */
    private const POLICIES_ALLOWING_UPDATES = ['external_update', 'all'];

    /** @var callable():array<string,mixed> */
    private $fetchInfo;

    /** @var array<string,mixed> */
    private array $options;

    /**
     * @param string                $storageDir absolute path of the storage folder; everything is written below it
     * @param callable():array<string,mixed> $fetchInfo returns LicenseService::checkForUpdates()'s answer; may throw
     * @param array<string,mixed>   $options    test seams and overrides:
     *        installed (string), php_version (string), extension_loaded (callable(string):bool),
     *        disk_free (callable(string):int|float|false), is_writable (callable(string):bool), enabled (bool),
     *        app_env (string), server_url (string), limits (array), app_root (string), curl_timeout (int)
     */
    public function __construct(private readonly string $storageDir, callable $fetchInfo, array $options = [])
    {
        $this->fetchInfo = $fetchInfo;
        $this->options = $options;
    }

    /**
     * Runs every step. On success the staging folder is complete.
     *
     * @return array{ok:bool, code:?string, detail:?string, retry_after:?int, version:?string, staging:?string, manifest:?array<string,mixed>, downloaded:bool}
     */
    public function stage(): array
    {
        $root = $this->updatesDir();
        if (!is_dir($root) && !@mkdir($root, 0750, true) && !is_dir($root)) {
            return $this->failure('storage_not_writable', 'the updates folder cannot be created');
        }
        $lock = @fopen($root . '/' . self::LOCK_FILE, 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            return $this->failure('busy', 'another update step is running');
        }

        try {
            return $this->run($root);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * What stops an update on this server regardless of the release: switched off, development install, missing
     * pieces. Cheap and free of network calls.
     *
     * @return array{code:string, detail:string}|null
     */
    public function checkEnvironment(): ?array
    {
        if (($this->options['enabled'] ?? $this->configFlag('UPDATES_ENABLED', true)) !== true) {
            return ['code' => 'disabled', 'detail' => 'updates are switched off for this installation'];
        }
        if (($this->options['app_env'] ?? (string) Config::get('APP_ENV', 'production')) === 'local') {
            return ['code' => 'disabled', 'detail' => 'development installations never update themselves'];
        }
        if (!class_exists(\ZipArchive::class) || !$this->extensionLoaded('zip')) {
            return ['code' => 'missing_extension', 'detail' => 'zip'];
        }
        foreach (['curl_init', 'curl_setopt_array', 'curl_exec', 'curl_errno', 'curl_getinfo', 'curl_close'] as $function) {
            if (!function_exists($function)) {
                return ['code' => 'missing_extension', 'detail' => 'curl'];
            }
        }
        if (!$this->extensionLoaded('sodium')) {
            return ['code' => 'missing_extension', 'detail' => 'sodium'];
        }

        return null;
    }

    /**
     * What can be decided from the license server's answer alone, before a download is spent.
     *
     * @param array<string,mixed> $info
     *
     * @return array{code:string, detail:string}|null
     */
    public function checkAnnouncement(array $info): ?array
    {
        $policy = $info['update_policy'] ?? null;
        if ($policy === 'major_not_covered') {
            return ['code' => 'major_not_covered', 'detail' => 'this release is a later major version than the license covers'];
        }
        if (!is_string($policy) || !in_array($policy, self::POLICIES_ALLOWING_UPDATES, true)) {
            return ['code' => 'policy', 'detail' => 'the vendor does not offer in-app updates for this license'];
        }
        $latest = $info['latest_version'] ?? null;
        if (!is_string($latest) || Version::normalize($latest) === null || Version::normalize($latest) !== $latest) {
            return ['code' => 'no_update', 'detail' => 'the license server named no usable version'];
        }
        $decision = ReleaseSignature::editionDecision($this->installedEdition(), $this->announcedEdition($info), $latest, $this->installedVersion());
        if (!$decision['ok']) {
            return $decision['code'] === 'downgrade_not_allowed'
                ? ['code' => 'downgrade_not_allowed', 'detail' => 'this release is for the Community edition and this installation has the Pro files']
                : ['code' => 'not_newer', 'detail' => "{$latest} is not newer than the installed version"];
        }
        foreach (['zip_sha256', 'manifest_sha256', 'manifest_sig', 'release_kid'] as $field) {
            if (!is_string($info[$field] ?? null) || $info[$field] === '') {
                return ['code' => 'unsigned_release', 'detail' => 'this release was published without a signed manifest'];
            }
        }
        if (!array_key_exists((string) $info['release_kid'], ReleaseSignature::pinnedKeys())) {
            return ['code' => 'unknown_key', 'detail' => 'this release is signed with a key this version does not know'];
        }
        $minPhp = $info['min_php_version'] ?? null;
        if (is_string($minPhp) && $minPhp !== '' && version_compare($this->phpVersion(), $minPhp, '<')) {
            return ['code' => 'php_too_old', 'detail' => "PHP {$minPhp} or newer is required"];
        }
        $url = $this->checkDownloadUrl($info['download_url'] ?? null);
        if ($url !== null) {
            return $url;
        }

        return null;
    }

    /**
     * The only download address accepted is the license server's own origin followed by /v1/download/<token>.
     *
     * @return array{code:string, detail:string}|null
     */
    public function checkDownloadUrl(mixed $url): ?array
    {
        if (!is_string($url) || $url === '') {
            return ['code' => 'no_download', 'detail' => 'the license server offered no download'];
        }
        $base = rtrim($this->serverUrl(), '/');
        $parts = parse_url($base);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || !in_array($parts['scheme'], ['https', 'http'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return ['code' => 'bad_url', 'detail' => 'the license server address is not configured correctly'];
        }
        $production = ($this->options['app_env'] ?? (string) Config::get('APP_ENV', 'production')) !== 'local';
        if ($parts['scheme'] !== 'https' && $production && !in_array($parts['host'], ['127.0.0.1', 'localhost'], true)) {
            return ['code' => 'bad_url', 'detail' => 'downloads need an https license server address'];
        }

        $prefix = $base . '/v1/download/';
        if (!str_starts_with($url, $prefix) || preg_match('#^[A-Za-z0-9._~-]{16,2048}$#', substr($url, strlen($prefix))) !== 1) {
            return ['code' => 'bad_url', 'detail' => 'the download address is not the license server\'s download address'];
        }

        return null;
    }

    /**
     * Folders the swap will write to must be writable, not just the files: replacing a file means creating a new one
     * beside it and renaming it into place.
     *
     * @param array<string,mixed> $manifest
     *
     * @return list<string> paths (relative) that cannot be written; empty when everything can
     */
    public function unwritableTargets(array $manifest): array
    {
        $writable = $this->options['is_writable'] ?? static fn (string $path): bool => is_writable($path);
        $root = rtrim((string) ($this->options['app_root'] ?? dirname(__DIR__, 2)), '/');
        $paths = array_merge(array_map('strval', array_keys($manifest['files'] ?? [])), array_map('strval', $manifest['removed'] ?? []));

        $bad = [];
        $checked = [];
        foreach ($paths as $path) {
            if (!ReleaseSignature::isUpdaterPath($path)) {
                continue;
            }
            $folder = $root . '/' . dirname($path);
            while (!is_dir($folder) && $folder !== $root && strlen($folder) > strlen($root)) {
                $folder = dirname($folder);
            }
            if (!isset($checked[$folder])) {
                $checked[$folder] = $writable($folder);
            }
            $target = $root . '/' . $path;
            $fileOk = !file_exists($target) || $writable($target);
            if (!$checked[$folder] || !$fileOk) {
                $bad[] = $path;
                if (count($bad) >= 20) {
                    break;
                }
            }
        }

        return $bad;
    }

    /**
     * Streams $info['download_url'] to storage/updates/ and returns the path of the verified-by-hash zip. The zip is
     * kept only when its sha256 equals the checksum the license server announced.
     *
     * @param array<string,mixed> $info
     *
     * @return array{ok:bool, code:?string, detail:?string, retry_after:?int, path:?string}
     */
    public function download(array $info): array
    {
        $root = $this->updatesDir();
        $version = (string) ($info['latest_version'] ?? '');
        $expected = strtolower((string) ($info['zip_sha256'] ?? ''));
        if (Version::normalize($version) !== $version || preg_match('/^[a-f0-9]{64}$/', $expected) !== 1) {
            return $this->downloadFailure('bad_info', 'the announcement is incomplete');
        }
        $url = $this->checkDownloadUrl($info['download_url'] ?? null);
        if ($url !== null) {
            return $this->downloadFailure($url['code'], $url['detail']);
        }

        $final = $root . '/release-' . $version . '.zip';
        $part = $final . '.part';
        $limits = $this->limits();

        $declared = null;
        $received = 0;
        $ignored = 0;
        $status = 0;
        $retryAfter = null;
        $hash = hash_init('sha256');
        $handle = null;
        $tooLarge = false;
        $ioError = false;

        $ch = curl_init((string) $info['download_url']);
        if ($ch === false) {
            return $this->downloadFailure('network', 'cURL could not be started');
        }
        $protocol = str_starts_with((string) $info['download_url'], 'https://') ? CURLPROTO_HTTPS : CURLPROTO_HTTP;
        curl_setopt_array($ch, [
            CURLOPT_HTTPGET => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => $protocol,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => $this->curlTimeout(),
            CURLOPT_USERAGENT => 'MarbleSend/' . $this->installedVersion(),
            CURLOPT_HTTPHEADER => ['Accept: application/zip'],
            CURLOPT_HEADERFUNCTION => static function ($c, string $line) use (&$declared, &$status, &$retryAfter): int {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m) === 1) {
                    $status = (int) $m[1];
                    $declared = null;
                } elseif (stripos($line, 'content-length:') === 0) {
                    $declared = (int) trim(substr($line, 15));
                } elseif (stripos($line, 'retry-after:') === 0 && ctype_digit(trim(substr($line, 12)))) {
                    $retryAfter = (int) trim(substr($line, 12));
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function ($c, string $data) use (&$received, &$ignored, &$status, &$declared, &$handle, &$tooLarge, &$ioError, $hash, $part, $limits): int {
                if ($status !== 200) {
                    // An error page is read and thrown away, but not without end.
                    $ignored += strlen($data);

                    return $ignored > 65536 ? 0 : strlen($data);
                }
                if ($declared !== null && $declared > $limits['max_zip_bytes']) {
                    $tooLarge = true;

                    return 0;
                }
                $received += strlen($data);
                if ($received > $limits['max_zip_bytes']) {
                    $tooLarge = true;

                    return 0;
                }
                if ($handle === null) {
                    $handle = @fopen($part, 'wb');
                    if ($handle === false) {
                        $ioError = true;

                        return 0;
                    }
                }
                hash_update($hash, $data);
                if (fwrite($handle, $data) !== strlen($data)) {
                    $ioError = true;

                    return 0;
                }

                return strlen($data);
            },
        ]);

        $this->removePartFiles();
        curl_exec($ch);
        $errno = curl_errno($ch);
        $status = $status !== 0 ? $status : (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if (is_resource($handle)) {
            fclose($handle);
        }

        $discard = function (string $code, string $detail, ?int $retry = null) use ($part): array {
            @unlink($part);

            return $this->downloadFailure($code, $detail, $retry);
        };

        if ($status !== 200 && $status !== 0) {
            return match (true) {
                $status === 410 => $discard('link_expired', 'the download link has expired'),
                $status === 429 => $discard('daily_limit', 'the daily download limit is used up', $retryAfter),
                $status === 403 => $discard('refused', 'the license server refused the download'),
                $status === 404 => $discard('not_found', 'the release file is not available'),
                $status >= 500 => $discard('server_error', "the license server answered {$status}"),
                default => $discard('network', "unexpected answer {$status}"),
            };
        }
        if ($tooLarge) {
            return $discard('too_large', 'the download is larger than any release');
        }
        if ($ioError) {
            return $discard('storage_not_writable', 'the zip could not be written to disk');
        }
        if ($errno !== 0 || $status !== 200) {
            return $discard('network', 'the download did not complete (cURL error ' . (string) $errno . ')');
        }
        if ($received === 0 || ($declared !== null && $declared !== $received)) {
            return $discard('size_mismatch', 'the download is not the size the server announced');
        }
        if (!hash_equals($expected, hash_final($hash))) {
            return $discard('hash_mismatch', 'the download does not match the checksum announced by the license server');
        }
        if (!@rename($part, $final)) {
            return $discard('storage_not_writable', 'the zip could not be moved into place');
        }

        return ['ok' => true, 'code' => null, 'detail' => null, 'retry_after' => null, 'path' => $final];
    }

    /**
     * @return array{ok:bool, code:?string, detail:?string, retry_after:?int, version:?string, staging:?string, manifest:?array<string,mixed>, downloaded:bool}
     */
    private function run(string $root): array
    {
        $environment = $this->checkEnvironment();
        if ($environment !== null) {
            return $this->failure($environment['code'], $environment['detail']);
        }
        if (!is_writable($root)) {
            return $this->failure('storage_not_writable', 'the updates folder is not writable');
        }
        $free = $this->freeBytes($root);
        if ($free !== null && $free < self::MIN_FREE_BYTES) {
            return $this->failure('disk_space', 'less than 150 MB are free');
        }

        $info = $this->announce();
        if (isset($info['error'])) {
            return $this->failure($info['error']['code'], $info['error']['detail']);
        }
        $info = $info['info'];

        $refused = $this->checkAnnouncement($info);
        if ($refused !== null) {
            return $this->failure($refused['code'], $refused['detail']);
        }
        $version = (string) $info['latest_version'];

        // A zip that is already here and matches the announced checksum is reused: every download costs one of the
        // license's daily downloads.
        $zip = $root . '/release-' . $version . '.zip';
        $downloaded = false;
        if (!is_file($zip) || !hash_equals(strtolower((string) $info['zip_sha256']), (string) @hash_file('sha256', $zip))) {
            @unlink($zip);
            $result = $this->download($info);
            if (!$result['ok'] && $result['code'] === 'link_expired') {
                // The link lives 30 minutes and is checked before the daily count, so one fresh link is safe to ask for.
                $fresh = $this->announce();
                if (isset($fresh['error'])) {
                    return $this->failure($fresh['error']['code'], $fresh['error']['detail']);
                }
                $info = $fresh['info'];
                $refused = $this->checkAnnouncement($info);
                if ($refused !== null || (string) $info['latest_version'] !== $version) {
                    return $this->failure($refused['code'] ?? 'no_update', $refused['detail'] ?? 'the announced version changed');
                }
                $result = $this->download($info);
            }
            if (!$result['ok']) {
                return $this->failure((string) $result['code'], (string) $result['detail'], $result['retry_after']);
            }
            $downloaded = true;
        }

        $package = ReleasePackage::verify($zip, $this->limits());
        if (!$package['ok'] || $package['manifest'] === null || $package['manifest_bytes'] === null || $package['signature'] === null) {
            // The zip stays: it matches the announced checksum, so asking again would only spend another download.
            return $this->failure((string) $package['code'], (string) $package['detail']);
        }
        $manifest = $package['manifest'];
        $mismatch = $this->manifestAgreesWithAnnouncement($manifest, $package['manifest_bytes'], $package['signature'], $info);
        if ($mismatch !== null) {
            return $this->failure('bad_manifest', $mismatch);
        }

        $unwritable = $this->unwritableTargets($manifest);
        if ($unwritable !== []) {
            return $this->failure('targets_not_writable', implode(', ', $unwritable));
        }

        $needed = (int) (filesize($zip) ?: 0);
        foreach ($manifest['files'] as $path => $entry) {
            if (ReleaseSignature::isUpdaterPath((string) $path)) {
                $needed += 2 * $entry['size']; // the staged copy now, a backup of the old file during the swap
            }
        }
        $free = $this->freeBytes($root);
        if ($free !== null && $free < $needed + self::MIN_FREE_BYTES / 3) {
            return $this->failure('disk_space', 'not enough free space to unpack and back up this release');
        }

        $staging = $root . '/staging-' . $version;
        if (!ReleasePackage::isStaged($staging, $package['manifest_bytes'])) {
            $extracted = ReleasePackage::extract($zip, $manifest, $package['manifest_bytes'], $package['signature'], $staging, $root, $this->limits());
            if (!$extracted['ok']) {
                return $this->failure((string) $extracted['code'], (string) $extracted['detail']);
            }
        }

        return [
            'ok' => true, 'code' => null, 'detail' => null, 'retry_after' => null,
            'version' => $version, 'staging' => $staging, 'manifest' => $manifest, 'downloaded' => $downloaded,
        ];
    }

    /**
     * The announcement is only a convenience for refusing early; the signed manifest is the authority, so every fact
     * the announcement made must be the same inside it.
     *
     * @param array<string,mixed> $manifest
     * @param array<string,mixed> $info
     */
    private function manifestAgreesWithAnnouncement(array $manifest, string $manifestBytes, string $signature, array $info): ?string
    {
        if ($manifest['version'] !== $info['latest_version']
            || !ReleaseSignature::editionDecision($this->installedEdition(), (string) ($manifest['edition'] ?? 'pro'), (string) $manifest['version'], $this->installedVersion())['ok']) {
            return 'the manifest is for a different version than the one announced';
        }
        if (($manifest['edition'] ?? 'pro') !== $this->announcedEdition($info)) {
            return 'the manifest is for a different edition than the one announced';
        }
        if (!hash_equals(strtolower((string) $info['manifest_sha256']), hash('sha256', $manifestBytes))) {
            return 'the manifest does not match the checksum announced by the license server';
        }
        if ($signature !== $info['manifest_sig'] || $manifest['kid'] !== $info['release_kid']) {
            return 'the signature or key id differs from the announcement';
        }
        if (version_compare($this->phpVersion(), (string) $manifest['min_php'], '<')) {
            return 'this PHP version is older than the release requires';
        }
        foreach ($manifest['extensions'] as $extension) {
            if (!$this->extensionLoaded((string) $extension)) {
                return 'the PHP extension ' . $extension . ' is required by this release';
            }
        }

        return null;
    }

    /**
     * @return array{error?:array{code:string,detail:string}, info?:array<string,mixed>}
     */
    private function announce(): array
    {
        try {
            $info = ($this->fetchInfo)();
        } catch (\Throwable $e) {
            return ['error' => ['code' => 'license', 'detail' => $e->getMessage()]];
        }

        return ['info' => $info];
    }

    private function removePartFiles(): void
    {
        $root = $this->updatesDir();
        foreach (glob($root . '/*.part') ?: [] as $file) {
            if (is_file($file) && !is_link($file) && (int) @filemtime($file) < time() - self::MAX_STALE_PART_AGE) {
                @unlink($file);
            }
        }
    }

    private function updatesDir(): string
    {
        return rtrim($this->storageDir, '/') . '/' . self::UPDATES_DIR;
    }

    /** What the files are, never the license state. */
    private function installedEdition(): string
    {
        return Edition::installed();
    }

    /**
     * @param array<string,mixed> $info
     */
    private function announcedEdition(array $info): string
    {
        return ($info['edition'] ?? null) === Edition::COMMUNITY ? Edition::COMMUNITY : Edition::PRO;
    }

    private function installedVersion(): string
    {
        return (string) ($this->options['installed'] ?? Version::current());
    }

    private function phpVersion(): string
    {
        return (string) ($this->options['php_version'] ?? PHP_VERSION);
    }

    private function serverUrl(): string
    {
        return (string) ($this->options['server_url'] ?? Config::get('LICENSE_SERVER_URL', ''));
    }

    private function extensionLoaded(string $extension): bool
    {
        $check = $this->options['extension_loaded'] ?? null;

        return is_callable($check) ? (bool) $check($extension) : extension_loaded($extension);
    }

    private function freeBytes(string $path): ?int
    {
        $check = $this->options['disk_free'] ?? null;
        $free = is_callable($check) ? $check($path) : @disk_free_space($path);

        return $free === false || $free === null ? null : (int) $free;
    }

    private function configFlag(string $key, bool $default): bool
    {
        $value = Config::get($key, $default);

        return is_bool($value) ? $value : $default;
    }

    private function curlTimeout(): int
    {
        if (isset($this->options['curl_timeout'])) {
            return (int) $this->options['curl_timeout'];
        }
        $max = (int) ini_get('max_execution_time');

        return $max > 20 ? $max - 10 : 120;
    }

    /**
     * @return array<string,int>
     */
    private function limits(): array
    {
        return array_merge(ReleasePackage::DEFAULT_LIMITS, (array) ($this->options['limits'] ?? []));
    }

    /**
     * @return array{ok:false, code:string, detail:string, retry_after:?int, version:null, staging:null, manifest:null, downloaded:false}
     */
    private function failure(string $code, string $detail, ?int $retryAfter = null): array
    {
        return ['ok' => false, 'code' => $code, 'detail' => $detail, 'retry_after' => $retryAfter, 'version' => null, 'staging' => null, 'manifest' => null, 'downloaded' => false];
    }

    /**
     * @return array{ok:false, code:string, detail:string, retry_after:?int, path:null}
     */
    private function downloadFailure(string $code, string $detail, ?int $retryAfter = null): array
    {
        return ['ok' => false, 'code' => $code, 'detail' => $detail, 'retry_after' => $retryAfter, 'path' => null];
    }
}
