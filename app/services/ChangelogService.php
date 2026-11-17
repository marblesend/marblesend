<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Db;
use App\Lib\Json;
use App\Lib\MarkdownLite;
use App\Lib\Version;
use PDO;

/**
 * Release notes shown in the app (sidebar → Changelog).
 *
 * Source of truth is the vendor's license server (vendor_releases), fetched license-gated and cached in
 * cm_settings: only the server can describe updates this install has not received yet. The notes bundled
 * in app/changelog/releases.json (written by tools/release.py) are the offline fallback and always cover
 * the installed version. Relay data wins for a version present in both.
 *
 * Everything that crosses the trust boundary (server rows, the cache) goes through normalize(), which keeps
 * only known fields, valid SemVer and known categories; Markdown is rendered by MarkdownLite (escape first).
 *
 * Settings keys (cm_settings, written at runtime, no migration): release_notes_cache,
 * release_latest_known (compact copy so the sidebar never parses the cache), changelog_seen_version,
 * release_notes_last_attempt, whats_new_ack_version.
 */
final class ChangelogService
{
    public const KEY_CACHE = 'release_notes_cache';
    public const KEY_LATEST_KNOWN = 'release_latest_known';
    public const KEY_SEEN = 'changelog_seen_version';
    public const KEY_LAST_ATTEMPT = 'release_notes_last_attempt';
    public const KEY_WHATS_NEW_ACK = 'whats_new_ack_version';

    public const CATEGORIES = ['new-features', 'performance', 'bug-fixes', 'security', 'breaking-changes'];

    private const CACHE_STALE_SEC = 21600;
    private const MIN_ATTEMPT_GAP_SEC = 30;
    private const MAX_RELEASES = 200;
    private const MAX_MARKDOWN_BYTES = 200000;

    /**
     * @param (\Closure(): list<array<string,mixed>>)|null $fetchNotes returns raw release rows or throws
     *        LicenseServerException; defaults to the license-gated LicenseService::fetchReleaseNotes()
     */
    public function __construct(
        private readonly ?\Closure $fetchNotes = null,
        private readonly ?string $bundledPath = null,
    ) {
    }

    /**
     * Normalized releases, newest first: relay cache merged over the bundled notes.
     *
     * @return list<array<string,mixed>>
     */
    public function releases(): array
    {
        $byVersion = [];
        foreach ($this->bundled() as $release) {
            $byVersion[$release['version']] = $release;
        }
        $cache = $this->readCache();
        foreach ($cache['releases'] as $release) {
            $byVersion[$release['version']] = $release;
        }

        $releases = array_values($byVersion);
        usort($releases, static fn (array $a, array $b): int => Version::compare((string) $b['version'], (string) $a['version']));

        return $releases;
    }

    /**
     * What GET /api/changelog returns: releases with rendered HTML plus the state the page needs.
     *
     * @return array<string,mixed>
     */
    public function payload(): array
    {
        $current = Version::current();
        $cache = $this->readCache();
        $releases = $this->releases();

        $securityPending = false;
        $items = [];
        foreach ($releases as $release) {
            $relation = Version::compare((string) $release['version'], $current);
            $isNewer = $relation > 0;
            $securityPending = $securityPending || ($isNewer && $release['is_security_critical']);
            $items[] = [
                'version' => $release['version'],
                'date' => $release['date'],
                'is_security_critical' => $release['is_security_critical'],
                'breaking' => $release['breaking'],
                'min_php_version' => $release['min_php_version'],
                'categories' => $release['categories'],
                'migrations' => $release['migrations'],
                'sha256' => $release['sha256'],
                'relation' => $relation > 0 ? 'newer' : ($relation === 0 ? 'installed' : 'older'),
                'summary_html' => MarkdownLite::toHtml((string) $release['public_summary_markdown']),
                'notes_html' => MarkdownLite::toHtml(self::stripTitleHeading((string) $release['technical_notes_markdown'])),
            ];
        }

        $latest = $releases[0]['version'] ?? null;

        return [
            'current_version' => $current,
            'latest_version' => $latest,
            'update_available' => $latest !== null && Version::isNewer((string) $latest, $current),
            'security_update' => $securityPending,
            'source' => $cache['fetched_at'] !== null ? 'relay' : 'bundled',
            'fetched_at' => $cache['fetched_at'],
            'stale' => $cache['fetched_at'] === null || (time() - (int) strtotime((string) $cache['fetched_at'])) > self::CACHE_STALE_SEC,
            'releases' => $items,
        ];
    }

    /**
     * Fetches the license-gated notes and stores them. A failure never clobbers an existing cache.
     * Calls closer together than MIN_ATTEMPT_GAP_SEC are skipped so the button cannot hammer the vendor.
     *
     * @return array{ok: bool, reason: ?string, throttled: bool}
     */
    public function refresh(): array
    {
        $last = $this->readSetting(self::KEY_LAST_ATTEMPT);
        if (is_int($last) && time() - $last < self::MIN_ATTEMPT_GAP_SEC) {
            return ['ok' => true, 'reason' => null, 'throttled' => true];
        }
        $this->writeSetting(self::KEY_LAST_ATTEMPT, time());

        try {
            $raw = $this->fetchNotes !== null ? ($this->fetchNotes)() : (new LicenseService())->fetchReleaseNotes();
        } catch (LicenseServerException $e) {
            return ['ok' => false, 'reason' => $e->code() === 'license_required' ? 'license' : 'offline', 'throttled' => false];
        } catch (\Throwable $e) {
            error_log('[Changelog] refresh failed: ' . $e->getMessage());

            return ['ok' => false, 'reason' => 'offline', 'throttled' => false];
        }

        $releases = [];
        foreach (array_slice($raw, 0, self::MAX_RELEASES) as $row) {
            $normalized = self::normalize($row);
            if ($normalized !== null) {
                $releases[$normalized['version']] = $normalized;
            }
        }

        $this->writeSetting(self::KEY_CACHE, ['fetched_at' => gmdate('Y-m-d\TH:i:s\Z'), 'releases' => array_values($releases)]);

        $latest = null;
        foreach (array_keys($releases) as $version) {
            if ($latest === null || Version::isNewer((string) $version, $latest)) {
                $latest = (string) $version;
            }
        }
        if ($latest !== null) {
            $this->writeSetting(self::KEY_LATEST_KNOWN, $latest);
        }

        return ['ok' => true, 'reason' => null, 'throttled' => false];
    }

    /**
     * Records that a release newer than the installed one exists (written by ReleaseWatcher after a daily
     * check). Only ever moves forward, so a stale or malformed answer cannot lower it.
     */
    public function rememberLatest(string $version): void
    {
        $candidate = Version::normalize($version);
        if ($candidate === null) {
            return;
        }
        $known = $this->readSetting(self::KEY_LATEST_KNOWN);
        if (!is_string($known) || Version::isNewer($candidate, $known)) {
            $this->writeSetting(self::KEY_LATEST_KNOWN, $candidate);
        }
    }

    /** Highest version this install knows about (never below the installed one). Cheap: no JSON parsing. */
    public function latestKnownVersion(): string
    {
        $known = $this->readSetting(self::KEY_LATEST_KNOWN);
        $current = Version::current();

        return is_string($known) && Version::isNewer($known, $current) ? (Version::normalize($known) ?? $current) : $current;
    }

    public function markSeen(): void
    {
        $this->writeSetting(self::KEY_SEEN, $this->latestKnownVersion());
    }

    /** True when there are release notes the admin has not opened yet (drives the sidebar dot). */
    public function hasUnseen(): bool
    {
        $seen = $this->readSetting(self::KEY_SEEN);
        if (!is_string($seen) || Version::normalize($seen) === null) {
            return true;
        }

        return Version::isNewer($this->latestKnownVersion(), $seen);
    }

    /**
     * The "What's new" modal: the releases between the last version the admin has been shown and the installed
     * one (an upgrade 1.1.0 -> 1.3.0 lists both 1.3.0 and 1.2.0). Bundled notes only, so it never touches the
     * network and always works offline. Null = nothing to show.
     *
     * The baseline is the highest of two markers: whats_new_ack_version (set when the modal is dismissed) and
     * changelog_seen_version (set when the Changelog page is opened: reading the notes there counts as having
     * seen what is new, so the two can never disagree). With neither marker this is a fresh install, or the
     * first run of code that has this feature: the baseline is seeded silently with the installed version, so
     * nothing is shown now and the NEXT upgrade is the first to show the modal.
     *
     * @return array{version: string, total: int, releases: list<array<string,mixed>>}|null
     */
    public function whatsNew(int $limit = 5): ?array
    {
        if (!Version::isKnown()) {
            return null;
        }
        $current = Version::current();
        $ack = self::validVersion($this->readSetting(self::KEY_WHATS_NEW_ACK));
        $seen = self::validVersion($this->readSetting(self::KEY_SEEN));

        if ($ack === null && $seen === null) {
            $this->seedIfMissing(self::KEY_WHATS_NEW_ACK, $current);

            return null;
        }
        $baseline = $ack;
        if ($seen !== null && ($baseline === null || Version::isNewer($seen, $baseline))) {
            $baseline = $seen;
        }
        if ($baseline === null || !Version::isNewer($current, $baseline)) {
            return null;
        }

        $between = [];
        foreach ($this->releases() as $release) {
            $version = (string) $release['version'];
            if (Version::isNewer($version, $baseline) && Version::compare($version, $current) <= 0) {
                $between[] = $release;
            }
        }
        if ($between === []) {
            return null;
        }

        $items = [];
        foreach (array_slice($between, 0, max(1, $limit)) as $release) {
            $items[] = [
                'version' => $release['version'],
                'date' => $release['date'],
                'is_security_critical' => $release['is_security_critical'],
                'breaking' => $release['breaking'],
                'summary_html' => MarkdownLite::toHtml(self::stripLeadingHeading((string) $release['public_summary_markdown'])),
            ];
        }

        return ['version' => $current, 'total' => count($between), 'releases' => $items];
    }

    /**
     * Dismissing the modal. Moves both markers forward to the INSTALLED version, never to a newer one that is
     * merely known: an available update's notes stay unread, so the sidebar dot stays lit for it.
     */
    public function acknowledgeWhatsNew(): void
    {
        if (!Version::isKnown()) {
            return;
        }
        $current = Version::current();
        foreach ([self::KEY_WHATS_NEW_ACK, self::KEY_SEEN] as $key) {
            $stored = self::validVersion($this->readSetting($key));
            if ($stored === null || Version::isNewer($current, $stored)) {
                $this->writeSetting($key, $current);
            }
        }
    }

    private static function validVersion(mixed $value): ?string
    {
        return is_string($value) ? Version::normalize($value) : null;
    }

    /** The public summary starts with its own "### Highlights in vX" heading; the modal shows the version itself. */
    private static function stripLeadingHeading(string $markdown): string
    {
        return (string) preg_replace('/\A\s*#{1,6}[^\n]*\n/u', '', $markdown, 1);
    }

    private function seedIfMissing(string $key, mixed $value): void
    {
        Db::pdo()->prepare('INSERT IGNORE INTO cm_settings (`key`, `value`) VALUES (:key, :value)')
            ->execute(['key' => $key, 'value' => Json::encode($value)]);
    }

    /**
     * Validates one raw release (relay row, cache entry or bundled entry). Unknown fields are dropped.
     * Accepts both shapes: relay rows nest tags under `meta`, bundled rows carry them at the top level.
     *
     * @param mixed $row
     * @return array<string,mixed>|null null when the row has no valid SemVer version
     */
    public static function normalize(mixed $row): ?array
    {
        if (!is_array($row)) {
            return null;
        }
        $version = Version::normalize((string) ($row['version'] ?? ''));
        if ($version === null) {
            return null;
        }

        $meta = is_array($row['meta'] ?? null) ? $row['meta'] : $row;
        $categories = array_values(array_unique(array_filter(
            is_array($meta['categories'] ?? null) ? $meta['categories'] : [],
            static fn (mixed $c): bool => is_string($c) && in_array($c, self::CATEGORIES, true),
        )));
        $migrations = array_values(array_filter(
            is_array($meta['migrations'] ?? null) ? $meta['migrations'] : [],
            static fn (mixed $m): bool => is_string($m) && preg_match('/^[A-Za-z0-9._-]{1,120}$/', $m) === 1,
        ));

        // Checksum of the release zip (computed by the publish tool from the served bytes; relay rows only, the
        // bundled notes cannot carry it because the zip contains them). Exactly 64 lowercase hex or nothing.
        $sha256Raw = $meta['sha256'] ?? $row['sha256'] ?? null;
        $sha256 = is_string($sha256Raw) ? $sha256Raw : '';

        $dateSource = (string) ($row['published_at'] ?? $row['date'] ?? '');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}/', $dateSource) === 1 ? substr($dateSource, 0, 10) : '';
        $minPhp = (string) ($row['min_php_version'] ?? '');

        return [
            'version' => $version,
            'date' => $date,
            'is_security_critical' => ($row['is_security_critical'] ?? false) === true,
            'breaking' => ($meta['breaking'] ?? $row['breaking'] ?? false) === true,
            'min_php_version' => preg_match('/^\d+(\.\d+){0,2}$/', $minPhp) === 1 ? $minPhp : null,
            'categories' => $categories,
            'migrations' => $migrations,
            'sha256' => preg_match('/^[a-f0-9]{64}$/', $sha256) === 1 ? $sha256 : null,
            'public_summary_markdown' => self::cap((string) ($row['public_summary_markdown'] ?? '')),
            'technical_notes_markdown' => self::cap((string) ($row['technical_notes_markdown'] ?? '')),
        ];
    }

    /** tools/release.py starts the notes with "## vX.Y.Z — date"; the page already shows version and date. */
    private static function stripTitleHeading(string $markdown): string
    {
        return (string) preg_replace('/\A\s*##\s+v?\d+\.\d+\.\d+[^\n]*\n/u', '', $markdown, 1);
    }

    private static function cap(string $text): string
    {
        return strlen($text) > self::MAX_MARKDOWN_BYTES ? mb_strcut($text, 0, self::MAX_MARKDOWN_BYTES, 'UTF-8') : $text;
    }

    /**
     * @return list<array<string,mixed>>
     */
    private function bundled(): array
    {
        $path = $this->bundledPath ?? __DIR__ . '/../changelog/releases.json';
        $raw = is_file($path) ? file_get_contents($path) : false;
        if ($raw === false) {
            return [];
        }
        try {
            $decoded = Json::decode($raw);
        } catch (\JsonException) {
            return [];
        }

        return self::normalizeAll($decoded);
    }

    /**
     * @return array{fetched_at: ?string, releases: list<array<string,mixed>>}
     */
    private function readCache(): array
    {
        $cache = $this->readSetting(self::KEY_CACHE);
        if (!is_array($cache) || !is_string($cache['fetched_at'] ?? null) || !is_array($cache['releases'] ?? null)) {
            return ['fetched_at' => null, 'releases' => []];
        }

        return ['fetched_at' => $cache['fetched_at'], 'releases' => self::normalizeAll($cache['releases'])];
    }

    /**
     * @return list<array<string,mixed>>
     */
    private static function normalizeAll(mixed $rows): array
    {
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $normalized = self::normalize($row);
            if ($normalized !== null) {
                $out[$normalized['version']] = $normalized;
            }
        }

        return array_values($out);
    }

    private function readSetting(string $key): mixed
    {
        $stmt = Db::pdo()->prepare('SELECT `value` FROM cm_settings WHERE `key` = :key');
        $stmt->execute(['key' => $key]);
        $raw = $stmt->fetch(PDO::FETCH_COLUMN);
        if (!is_string($raw)) {
            return null;
        }
        try {
            return Json::decode($raw);
        } catch (\JsonException) {
            return null;
        }
    }

    private function writeSetting(string $key, mixed $value): void
    {
        Db::pdo()->prepare(
            'INSERT INTO cm_settings (`key`, `value`) VALUES (:key, :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
        )->execute(['key' => $key, 'value' => Json::encode($value)]);
    }
}
