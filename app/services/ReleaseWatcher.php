<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Db;
use App\Lib\Edition;
use App\Lib\Json;
use App\Lib\ReleaseSignature;
use App\Lib\Version;
use PDO;

/**
 * Daily "is there a newer MarbleSend?" check, run from the worker (WorkerRunner::checkRelease()).
 *
 * It asks the license server's license-gated check-update for the latest published version, compares with
 * App\Lib\Version (never trusting the server's own has_update), and when a newer release exists:
 *  - remembers it so the sidebar dot lights up (ChangelogService::rememberLatest),
 *  - fetches the release notes best-effort so the Changelog page and the email have content,
 *  - queues one email to the install's admin (UpdateNotifier::queue, once per version),
 *  - exposes it to the in-app banner (bannerState()).
 *
 * Privacy: the check sends the same purchase code + installed version as the manual "Check for updates"
 * button and the license re-check. It is ON by default and can be switched off in
 * Settings > License; a switched-off install makes no call and shows no banner.
 *
 * Failure policy: never throws (a hiccup here must not stop the send loop), nothing is overwritten on a
 * failed call, and a failed attempt is retried after an hour rather than on every one-minute cron tick.
 * Local dev (APP_ENV=local) never calls the production license server, same as LicenseService::checkIfDue().
 */
final class ReleaseWatcher
{
    public const KEY_ENABLED = 'release_check_enabled';
    // NOT prefixed `release_email_`: that prefix is UpdateNotifier's per-version queue records (release_email_<version>).
    public const KEY_EMAIL = 'release_notify_email';
    public const KEY_LAST_SUCCESS = 'release_last_check';
    public const KEY_LAST_ATTEMPT = 'release_last_attempt';
    public const KEY_INFO = 'release_latest_info';

    private const CHECK_INTERVAL_SEC = 82800; // 23 h: "daily" without drifting past a day on 1-minute cron ticks
    private const RETRY_GAP_SEC = 3600;
    private const ANNOUNCEMENT_GAP_SEC = 60; // completeAnnouncement(): between look-ups triggered from the Changelog page

    /**
     * @param (\Closure(string): array<string,mixed>)|null $fetchInfo receives the installed version, returns the
     *        check-update fields or throws LicenseServerException; defaults to LicenseService::checkForUpdates()
     */
    public function __construct(
        private readonly ?\Closure $fetchInfo = null,
        private readonly ?ChangelogService $changelog = null,
    ) {
    }

    public static function autoCheckEnabled(): bool
    {
        // A demo never asks the vendor about new versions.
        if (\App\Lib\DemoMode::enabled()) {
            return false;
        }

        return self::readBool(self::KEY_ENABLED, true);
    }

    public static function emailEnabled(): bool
    {
        if (\App\Lib\DemoMode::enabled()) {
            return false;
        }

        return self::readBool(self::KEY_EMAIL, true);
    }

    /** Only strict booleans are stored; null leaves a preference unchanged. */
    public static function savePreferences(?bool $autoCheck, ?bool $emailNotify): void
    {
        if ($autoCheck !== null) {
            self::write(self::KEY_ENABLED, $autoCheck);
        }
        if ($emailNotify !== null) {
            self::write(self::KEY_EMAIL, $emailNotify);
        }
    }

    /**
     * @return array{auto_check: bool, email_notify: bool, last_check: ?string, latest: ?array<string,mixed>, update_available: bool}
     */
    public static function preferences(): array
    {
        $last = self::read(self::KEY_LAST_SUCCESS);
        $info = self::read(self::KEY_INFO);

        return [
            'auto_check' => self::autoCheckEnabled(),
            'email_notify' => self::emailEnabled(),
            'last_check' => is_string($last) ? $last : null,
            'latest' => is_array($info) ? $info : null,
            'update_available' => self::bannerState(true) !== null,
        ];
    }

    /**
     * The last announcement stored by a check (version, security flag, update policy, ...), or null. Not filtered by
     * the automatic-check switch: the update page works from what a manual check stored as well.
     *
     * @return array<string,mixed>|null
     */
    public static function latest(): ?array
    {
        $info = self::read(self::KEY_INFO);

        return is_array($info) && is_string($info['version'] ?? null) ? $info : null;
    }

    /**
     * What the in-app banner shows, or null. Null when the check is switched off, when the installed version
     * is unknown (corrupt app/version.php: against 0.0.0 everything looks newer), or when nothing newer is known.
     *
     * @return array{version: string, security: bool, can_update: bool}|null
     */
    public static function bannerState(bool $ignoreSwitch = false): ?array
    {
        if (!Version::isKnown() || (!$ignoreSwitch && !self::autoCheckEnabled())) {
            return null;
        }
        $info = self::read(self::KEY_INFO);
        if (!is_array($info) || !is_string($info['version'] ?? null)
            || !ReleaseSignature::editionDecision(Edition::installed(), ($info['edition'] ?? null) === Edition::COMMUNITY ? Edition::COMMUNITY : Edition::PRO, $info['version'], Version::current())['ok']) {
            return null;
        }

        return [
            'version' => (string) Version::normalize($info['version']),
            'security' => ($info['security'] ?? false) === true,
            'can_update' => in_array($info['update_policy'] ?? null, ['external_update', 'all'], true),
        ];
    }

    /**
     * Set when the last check found a newer release that is a later major version than this license covers (2.x after
     * 1.x) and that the vendor does not offer as an automatic update. Null when nothing newer is known, or the license
     * may take it. Not filtered by the automatic-check switch (the screens work from what a manual check stored too).
     *
     * @return array{version: string}|null
     */
    public static function majorNotCovered(): ?array
    {
        if (!Version::isKnown()) {
            return null;
        }
        $info = self::read(self::KEY_INFO);
        if (!is_array($info) || ($info['update_policy'] ?? null) !== 'major_not_covered' || !is_string($info['version'] ?? null)) {
            return null;
        }
        if (!Version::isNewer($info['version'], Version::current())) {
            return null;
        }

        return ['version' => (string) Version::normalize($info['version'])];
    }

    /**
     * The end of the license's direct support period as the last check stored it (ISO date), or null when it ended
     * nowhere (no end date, a sales channel without one, or no check yet). Support never limits updates.
     */
    public static function supportUntil(): ?string
    {
        $info = self::read(self::KEY_INFO);
        $until = is_array($info) ? ($info['support_access_until'] ?? null) : null;

        return is_string($until) && preg_match('/^\d{4}-\d{2}-\d{2}T/', $until) === 1 ? $until : null;
    }

    /**
     * The Changelog page learns about a newer release from the notes feed, but only the license-gated check stores
     * what the "Update now" button needs (the update policy). When the notes announce a release that the stored
     * answer does not cover yet, ask once, so the page never shows "Version X is available" without the button.
     *
     * Manual: the admin pressed "Check for new releases" (the same look-up as Settings > License). Automatic: the
     * page was opened; only when automatic checks are switched on. Either way at most once a minute, and not at all
     * once the stored answer covers the announced release. Never throws.
     */
    public function completeAnnouncement(bool $manual): void
    {
        try {
            if (LicenseService::isLocalEnv() || !Version::isKnown()) {
                return;
            }
            $announced = $this->changelog()->latestKnownVersion();
            if (!Version::isNewer($announced, Version::current())) {
                return;
            }
            $info = self::read(self::KEY_INFO);
            if (is_array($info) && is_string($info['version'] ?? null) && !Version::isNewer($announced, $info['version'])) {
                return;
            }
            if (!$manual && !self::autoCheckEnabled()) {
                return;
            }
            $attempt = self::read(self::KEY_LAST_ATTEMPT);
            if (is_int($attempt) && time() < $attempt + self::ANNOUNCEMENT_GAP_SEC) {
                return;
            }
            $this->checkNow();
        } catch (\Throwable $e) {
            error_log('[ReleaseWatcher] announcement check failed: ' . $e->getMessage());
        }
    }

    /** Worker entry point: checks only when enabled, not local dev, and due. Never throws. */
    public function checkIfDue(): void
    {
        try {
            if (LicenseService::isLocalEnv() || !self::autoCheckEnabled() || !Version::isKnown() || !$this->isDue()) {
                return;
            }
            $this->checkNow();
        } catch (\Throwable $e) {
            error_log('[ReleaseWatcher] check failed: ' . $e->getMessage());
        }
    }

    /**
     * @return array{ok: bool, reason: ?string, new_version: ?string} reason: license|offline|unknown_version
     */
    public function checkNow(): array
    {
        self::write(self::KEY_LAST_ATTEMPT, time());

        if (!Version::isKnown()) {
            return ['ok' => false, 'reason' => 'unknown_version', 'new_version' => null];
        }
        $current = Version::current();

        try {
            $info = $this->fetchInfo !== null ? ($this->fetchInfo)($current) : (new LicenseService())->checkForUpdates($current);
        } catch (LicenseServerException $e) {
            return ['ok' => false, 'reason' => $e->code() === 'license_required' ? 'license' : 'offline', 'new_version' => null];
        } catch (\Throwable $e) {
            error_log('[ReleaseWatcher] ' . $e->getMessage());

            return ['ok' => false, 'reason' => 'offline', 'new_version' => null];
        }

        self::write(self::KEY_LAST_SUCCESS, gmdate('Y-m-d\TH:i:s\Z'));

        $latest = Version::normalize((string) ($info['latest_version'] ?? ''));
        if ($latest === null) {
            return ['ok' => true, 'reason' => null, 'new_version' => null];
        }

        $security = ($info['is_security_critical'] ?? false) === true;
        // The release's edition against the edition of the installed files: an announcement that would take Pro files back to
        // Community is no update, and a Pro release of the installed version is one for a Community install.
        $edition = ($info['edition'] ?? null) === Edition::COMMUNITY ? Edition::COMMUNITY : Edition::PRO;
        $decision = ReleaseSignature::editionDecision(Edition::installed(), $edition, $latest, $current);
        $isNewer = $decision['ok'];

        if ($isNewer) {
            $this->changelog()->rememberLatest($latest);
            try {
                $this->changelog()->refresh(); // best effort: notes for the page and the email
                // The server flags only the LATEST release; an earlier release between us and it may be the security one.
                $security = $security || ($this->changelog()->payload()['security_update'] ?? false) === true;
            } catch (\Throwable $e) {
                error_log('[ReleaseWatcher] could not fetch release notes: ' . $e->getMessage());
            }
        }

        $minPhp = (string) ($info['min_php_version'] ?? '');
        $publishedAt = (string) ($info['published_at'] ?? '');
        self::write(self::KEY_INFO, [
            'version' => $latest,
            'security' => $security,
            // What the vendor allows for this license's sales channel; anything unknown reads as "download manually".
            // 'major_not_covered' is its own state: the release is a later major version than the license covers.
            'edition' => $edition,
            'edition_upgrade' => $decision['upgrade'],
            'update_policy' => in_array($info['update_policy'] ?? null, ['external_update', 'all', 'major_not_covered'], true) ? $info['update_policy'] : 'manual_only',
            'support_access_until' => is_string($info['support_access_until'] ?? null) ? $info['support_access_until'] : null,
            'min_php' => preg_match('/^\d+(\.\d+){0,2}$/', $minPhp) === 1 ? $minPhp : null,
            'published_at' => preg_match('/^\d{4}-\d{2}-\d{2}/', $publishedAt) === 1 ? substr($publishedAt, 0, 10) : null,
            'checked_at' => gmdate('Y-m-d\TH:i:s\Z'),
        ]);

        // Emails need BOTH switches: an install that turned automatic checks off gets no email even when the
        // admin runs a manual check (the manual check still records the result for the banner/dot logic).
        // No email either for a later major version the license does not cover: the message would announce a release the
        // install cannot take (see majorNotCovered()).
        if ($isNewer && self::autoCheckEnabled() && self::emailEnabled() && ($info['update_policy'] ?? null) !== 'major_not_covered') {
            UpdateNotifier::queue($latest, $security);
        }

        return ['ok' => true, 'reason' => null, 'new_version' => $isNewer ? $latest : null];
    }

    private function isDue(): bool
    {
        $attempt = self::read(self::KEY_LAST_ATTEMPT);
        if (is_int($attempt) && time() < $attempt + self::RETRY_GAP_SEC) {
            return false;
        }

        $last = self::read(self::KEY_LAST_SUCCESS);
        $lastTs = is_string($last) ? strtotime($last) : false;

        return $lastTs === false || time() >= $lastTs + self::CHECK_INTERVAL_SEC;
    }

    private function changelog(): ChangelogService
    {
        return $this->changelog ?? new ChangelogService();
    }

    private static function readBool(string $key, bool $default): bool
    {
        $value = self::read($key);

        return is_bool($value) ? $value : $default;
    }

    private static function read(string $key): mixed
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

    private static function write(string $key, mixed $value): void
    {
        Db::pdo()->prepare(
            'INSERT INTO cm_settings (`key`, `value`) VALUES (:key, :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
        )->execute(['key' => $key, 'value' => Json::encode($value)]);
    }
}
