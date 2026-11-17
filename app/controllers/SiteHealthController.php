<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Json;
use App\Lib\RateLimiter;
use App\Services\SiteHealthService;

/**
 * Settings → System → Site Health.
 *
 *  GET  /api/settings/site-health        local checks (run now, read-only) plus the last stored result of the slow ones
 *  POST /api/settings/site-health/:id    run ONE slow check (exposure | license_server); needs the CSRF token because it
 *                                        writes nothing but reaches out over the network, and is rate limited
 *
 * Successful responses are not wrapped (Json::success sends the payload as is).
 */
final class SiteHealthController
{
    private const RATE_LIMIT = 6;
    private const RATE_WINDOW_SECONDS = 60;

    /**
     * @param array<string,string> $params
     */
    public function get(array $params): void
    {
        $requestPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $https = \App\Lib\SecurityHeaders::isHttps(); // same detection the Secure cookie flag and the HTTPS redirect use

        $checks = SiteHealthService::localChecks(dirname(__DIR__, 2), $requestPath, (string) ($_SERVER['SCRIPT_NAME'] ?? ''), $https);

        $slow = [];
        foreach (SiteHealthService::loadSlow() as $id => $stored) {
            $slow[$id] = ['check' => SiteHealthService::localize($stored['check']), 'at' => $stored['at']];
        }

        $all = array_map(static fn (array $c): array => $c, $checks);
        foreach ($slow as $s) {
            $all[] = $s['check'];
        }

        Json::success([
            'checks' => array_map(SiteHealthService::localize(...), $checks),
            'slow' => $slow === [] ? new \stdClass() : $slow,
            'slow_ids' => SiteHealthService::SLOW,
            'summary' => SiteHealthService::summarize($all),
            'at' => gmdate('c'),
        ]);
    }

    /**
     * @param array<string,string> $params
     */
    public function runSlow(array $params): void
    {
        if (!Auth::verifyCsrf((string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
            Json::error('Invalid CSRF token', 'FORBIDDEN', [], 403);
        }

        $id = (string) ($params['id'] ?? '');
        if (!in_array($id, SiteHealthService::SLOW, true)) {
            Json::error('Unknown check', 'NOT_FOUND', [], 404);
        }

        if (!RateLimiter::hit('site_health_slow', self::RATE_LIMIT, self::RATE_WINDOW_SECONDS)) {
            Json::error(__('installer.error.exposure_throttled'), 'RATE_LIMITED', [], 429);
        }

        $devMode = \App\Lib\Config::get('APP_ENV', 'production') === 'local';
        $check = $id === 'exposure'
            ? SiteHealthService::runExposure(dirname(__DIR__, 2), $_SERVER, $devMode)
            : SiteHealthService::runLicenseServer($devMode);

        $now = time();
        SiteHealthService::saveSlow($check, $now);

        Json::success(['check' => SiteHealthService::localize($check), 'at' => gmdate('c', $now)]);
    }
}
