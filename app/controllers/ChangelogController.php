<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Json;
use App\Services\ChangelogService;
use App\Services\ReleaseWatcher;

/**
 * /changelog (page) and /api/changelog* (JSON). Session-only: the detailed notes are for the install's admin,
 * and the unread marker only makes sense for a logged-in session. POST routes are CSRF-checked by the Router.
 */
final class ChangelogController
{
    public function __construct(
        private readonly ?ChangelogService $service = null,
        private readonly ?ReleaseWatcher $watcher = null,
    ) {
    }

    /**
     * GET /changelog
     *
     * @param array<string,string> $params
     */
    public function index(array $params): void
    {
        $activeNav = 'changelog';
        $pageTitle = __('changelog.title');
        $contentView = __DIR__ . '/../views/changelog.php';

        require __DIR__ . '/../views/layout.php';
    }

    /**
     * GET /api/changelog — served from the cache and the bundled notes; never calls the vendor.
     *
     * @param array<string,string> $params
     */
    public function list(array $params): void
    {
        Json::success($this->payload());
    }

    /**
     * POST /api/changelog/refresh — asks the vendor for the latest notes, then returns the fresh payload.
     * A failed refresh is reported (reason: license|offline) but still returns what is known. When the notes
     * announce a newer release, the license-gated check that stores the update policy runs too (body
     * `{"manual": true}` when the admin pressed the button), so `can_update` is right in the same response.
     * The page's own background refresh (no `manual`) makes no vendor call while automatic checks are switched off
     * in Settings > License; only the button reaches the vendor then.
     *
     * @param array<string,string> $params
     */
    public function refresh(array $params): void
    {
        $manual = (self::readJsonBody()['manual'] ?? false) === true;
        if (!$manual && !ReleaseWatcher::autoCheckEnabled()) {
            Json::success(['refresh' => ['ok' => true, 'reason' => null, 'throttled' => false, 'skipped' => true]] + $this->payload());
        }

        $result = $this->service()->refresh();
        $this->watcher()->completeAnnouncement($manual);

        Json::success(['refresh' => $result] + $this->payload());
    }

    /**
     * POST /api/changelog/seen — marks everything currently known as read (clears the sidebar dot).
     * The server decides what "seen" means; the client sends nothing.
     *
     * @param array<string,string> $params
     */
    public function seen(array $params): void
    {
        $this->service()->markSeen();

        Json::success(['ok' => true]);
    }

    /**
     * POST /api/changelog/whats-new/ack — the admin dismissed the "What's new" modal. The server decides what is
     * acknowledged (the installed version); the client sends nothing.
     *
     * @param array<string,string> $params
     */
    public function acknowledgeWhatsNew(array $params): void
    {
        $this->service()->acknowledgeWhatsNew();

        Json::success(['ok' => true]);
    }

    /**
     * GET /api/changelog/preferences — the two update-notification switches plus what the last check found.
     *
     * @param array<string,string> $params
     */
    public function preferences(array $params): void
    {
        Json::success(ReleaseWatcher::preferences());
    }

    /**
     * POST /api/changelog/preferences — { auto_check?: bool, email_notify?: bool }. Strict booleans only:
     * "false" or 0 are rejected rather than guessed at, because a wrong guess silently flips a privacy setting.
     *
     * @param array<string,string> $params
     */
    public function savePreferences(array $params): void
    {
        $parsed = self::parsePreferences(self::readJsonBody());
        if ($parsed === null) {
            Json::error('auto_check and email_notify must be true or false (at least one is required).', 'VALIDATION_ERROR', [], 400);
        }

        ReleaseWatcher::savePreferences($parsed['auto_check'], $parsed['email_notify']);

        Json::success(ReleaseWatcher::preferences());
    }

    /**
     * @param array<mixed> $input
     * @return array{auto_check: ?bool, email_notify: ?bool}|null null when a value is not a strict boolean or nothing was sent
     */
    public static function parsePreferences(array $input): ?array
    {
        $out = ['auto_check' => null, 'email_notify' => null];
        foreach (array_keys($out) as $key) {
            if (!array_key_exists($key, $input)) {
                continue;
            }
            if (!is_bool($input[$key])) {
                return null;
            }
            $out[$key] = $input[$key];
        }

        return $out['auto_check'] === null && $out['email_notify'] === null ? null : $out;
    }

    /**
     * @return array<mixed>
     */
    private static function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || $raw === '') {
            return [];
        }
        try {
            $decoded = Json::decode($raw);
        } catch (\JsonException) {
            Json::error('Malformed JSON body', 'VALIDATION_ERROR', [], 400);
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * The notes payload plus whether the "Update now" button applies: a newer release is known and the vendor allows
     * the in-app update for this license (the same state the dashboard banner uses).
     *
     * @return array<string,mixed>
     */
    private function payload(): array
    {
        return $this->service()->payload() + ['can_update' => (ReleaseWatcher::bannerState(true)['can_update'] ?? false) === true];
    }

    private function service(): ChangelogService
    {
        return $this->service ?? new ChangelogService();
    }

    private function watcher(): ReleaseWatcher
    {
        return $this->watcher ?? new ReleaseWatcher(null, $this->service);
    }
}
