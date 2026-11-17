<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Db;
use App\Lib\Edition;
use App\Lib\Json;
use App\Services\CampaignNotDraftException;
use App\Services\CampaignNotFoundException;
use App\Services\CampaignService;
use App\Services\MailerFactory;
use App\Services\MissingUnsubscribeException;
use App\Services\NoEffectiveRecipientsException;
use App\Services\PreflightService;
use App\Services\SmtpRelayService;
use App\Services\TemplateEngine;
use App\Services\TemplateNotFoundException;
use App\Services\TrackingInjector;
use App\Services\WorkerRunner;

/**
 * Only createDraft + send — this controller is session-only (no apiKey() guard), and has no
 * progress/report/list actions.
 */
final class CampaignController
{
    /**
     * @param array<string,string> $params
     */
    public function createDraft(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();
        $this->requireEditionForPayload($input);

        try {
            $result = CampaignService::createDraft($input);
        } catch (TemplateNotFoundException $e) {
            Json::error($e->getMessage(), 'NOT_FOUND', [], 404);
        } catch (\InvalidArgumentException $e) {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['message' => $e->getMessage()], 400);
        }

        Json::success(['campaignId' => $result['campaignId'], 'status' => 'draft'], 201);
    }

    /**
     * @param array<string,string> $params
     */
    public function send(array $params): void
    {
        $this->requireCsrf();
        $campaignId = (int) $params['id'];
        $input = $this->readJsonBody();
        $this->requireEditionForPayload($input);

        if (!isset($input['contactIds']) && !isset($input['filter'])) {
            Json::error('Either contactIds or filter is required', 'VALIDATION_ERROR', [], 400);
        }

        // Early, friendlier refusal: the SES relay will not send without a sender identity. The relay
        // remains the authoritative gate (unknown/uncached identity state is not blocked here).
        $profileType = Db::pdo()->prepare(
            'SELECT p.provider_type FROM cm_campaigns c JOIN cm_smtp_profiles p ON p.id = c.smtp_profile_id WHERE c.id = :id',
        );
        $profileType->execute(['id' => $campaignId]);
        if ($profileType->fetchColumn() === 'marblesend_ses' && (new SmtpRelayService())->isIdentityKnownIncomplete()) {
            Json::error(__('addon.identity.required_error'), 'IDENTITY_REQUIRED', [], 409);
        }

        try {
            $result = CampaignService::queueCampaign($campaignId, $input);
        } catch (CampaignNotFoundException $e) {
            Json::error($e->getMessage(), 'NOT_FOUND', [], 404);
        } catch (CampaignNotDraftException $e) {
            Json::error($e->getMessage(), 'CONFLICT', [], 409);
        } catch (NoEffectiveRecipientsException $e) {
            Json::error($e->getMessage(), 'NO_EFFECTIVE_RECIPIENTS', [], 400);
        } catch (MissingUnsubscribeException) {
            Json::error(__('campaigns.unsubscribe_required'), 'MISSING_UNSUBSCRIBE', [], 422);
        }

        if (function_exists('litespeed_finish_request') || function_exists('fastcgi_finish_request')) {
            ignore_user_abort(true);
            @set_time_limit(120);
            http_response_code(200);
            header('Content-Type: application/json; charset=utf-8');
            echo Json::encode($result);
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            if (function_exists('litespeed_finish_request')) {
                litespeed_finish_request();
            } else {
                fastcgi_finish_request();
            }

            try {
                WorkerRunner::runSendQueue(60);
            } catch (\Throwable $e) {
                error_log('[CampaignController] Background worker trigger failed: ' . $e->getMessage());
            }
            exit;
        }

        Json::success($result);
    }

    /**
     * @param array<string,string> $params
     */
    public function list(array $params): void
    {
        $status = isset($_GET['status']) && $_GET['status'] !== '' ? (string) $_GET['status'] : null;
        $origin = isset($_GET['origin']) && $_GET['origin'] !== '' ? (string) $_GET['origin'] : null;
        $search = isset($_GET['search']) && $_GET['search'] !== '' ? (string) $_GET['search'] : null;
        $dateFrom = isset($_GET['date_from']) && $_GET['date_from'] !== '' ? (string) $_GET['date_from'] : null;
        $dateTo = isset($_GET['date_to']) && $_GET['date_to'] !== '' ? (string) $_GET['date_to'] : null;

        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;

        $filter = [
            'status' => $status,
            'origin' => $origin,
            'search' => $search,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        $result = CampaignService::getCampaignsList($filter, $page, $limit);
        Json::success($result);
    }

    /**
     * @param array<string,string> $params
     */
    public function progress(array $params): void
    {
        $campaignId = (int) $params['id'];

        try {
            $result = CampaignService::getProgress($campaignId);
        } catch (CampaignNotFoundException $e) {
            Json::error($e->getMessage(), 'NOT_FOUND', [], 404);
        }

        Json::success($result);
    }

    /**
     * @param array<string,string> $params
     */
    public function report(array $params): void
    {
        $campaignId = (int) $params['id'];
        $status = isset($_GET['status']) && $_GET['status'] !== '' ? (string) $_GET['status'] : null;
        $variant = isset($_GET['variant']) && $_GET['variant'] !== '' ? (string) $_GET['variant'] : null;
        $country = isset($_GET['country']) && $_GET['country'] !== '' ? (string) $_GET['country'] : null;
        $search = isset($_GET['search']) && $_GET['search'] !== '' ? (string) $_GET['search'] : null;
        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 20;

        $filter = [
            'status' => $status,
            'variant' => $variant,
            'country' => $country,
            'search' => $search,
        ];

        try {
            $result = CampaignService::getReport($campaignId, $filter, $page, $limit);
        } catch (CampaignNotFoundException $e) {
            Json::error($e->getMessage(), 'NOT_FOUND', [], 404);
        }

        Json::success($result);
    }

    /**
     * @param array<string,string> $params
     */
    public function exportReport(array $params): void
    {
        $campaignId = (int) $params['id'];
        $status = isset($_GET['status']) && $_GET['status'] !== '' ? (string) $_GET['status'] : null;
        $variant = isset($_GET['variant']) && $_GET['variant'] !== '' ? (string) $_GET['variant'] : null;
        $country = isset($_GET['country']) && $_GET['country'] !== '' ? (string) $_GET['country'] : null;
        $search = isset($_GET['search']) && $_GET['search'] !== '' ? (string) $_GET['search'] : null;

        $filter = [
            'status' => $status,
            'variant' => $variant,
            'country' => $country,
            'search' => $search,
        ];

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="campaign_' . $campaignId . '_report.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        try {
            CampaignService::exportReportCsv($campaignId, $filter);
        } catch (CampaignNotFoundException) {
            http_response_code(404);
            echo "Campaign {$campaignId} not found\n";
        }
        exit(0);
    }

    /**
     * @param array<string,string> $params
     */
    public function resendUnopened(array $params): void
    {
        $this->requireCsrf();
        $campaignId = (int) $params['id'];

        try {
            $result = CampaignService::resendUnopened($campaignId);
        } catch (CampaignNotFoundException $e) {
            Json::error($e->getMessage(), 'NOT_FOUND', [], 404);
        } catch (\PDOException $e) {
            error_log('[CampaignController] ' . $e::class . ': ' . $e->getMessage());
            Json::error('Something went wrong. Please try again later.', 'SERVER_ERROR', [], 500);
        } catch (\RuntimeException $e) {
            Json::error($e->getMessage(), 'VALIDATION_ERROR', [], 422);
        }

        Json::success($result);
    }

    /**
     * POST /api/campaigns/:id/resend — immediately queue one resend to
     * eligible non-openers with a required, different subject.
     *
     * @param array<string,string> $params
     */
    public function resend(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();
        $newSubject = trim((string) ($input['new_subject'] ?? ''));

        if ($newSubject === '') {
            Json::error('A new subject is required', 'VALIDATION_ERROR', [], 400);
        }

        try {
            // Optional narrowing to groups. A non-empty `group_ids` that holds no valid id narrows to nobody
            // (the service then refuses), never to everyone.
            $rawGroups = $input['group_ids'] ?? [];
            $groupIds = \App\Lib\ContactGroups::normalizeIds($rawGroups);
            if ($groupIds === [] && !in_array($rawGroups, [[], null, ''], true)) {
                $groupIds = [0];
            }

            Json::success(CampaignService::resendToNonOpeners((int) ($params['id'] ?? 0), $newSubject, true, 5, $groupIds));
        } catch (CampaignNotFoundException $e) {
            Json::error($e->getMessage(), 'NOT_FOUND', [], 404);
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            $status = str_contains(strtolower($e->getMessage()), 'not found') ? 404 : 409;
            Json::error($e->getMessage(), $status === 404 ? 'NOT_FOUND' : 'CONFLICT', [], $status);
        }
    }

    /**
     * POST /api/campaigns/:id/report/create-group
     *
     * @param array<string,string> $params
     */
    public function createGroupFromReport(array $params): void
    {
        $this->requireCsrf();
        $campaignId = (int) $params['id'];
        $input = $this->readJsonBody();

        $segment = trim((string) ($input['segment'] ?? ''));
        if (!in_array($segment, ['opened', 'clicked', 'unopened'], true)) {
            Json::error('Segment must be opened, clicked, or unopened', 'VALIDATION_ERROR', [], 400);
        }

        $groupName = trim((string) ($input['name'] ?? ''));
        if ($groupName === '' || mb_strlen($groupName) > 100) {
            Json::error('Group name is required and must be under 100 characters', 'VALIDATION_ERROR', [], 400);
        }

        $country = isset($input['country']) && $input['country'] !== '' ? (string) $input['country'] : null;

        try {
            $res = CampaignService::createGroupFromReport(Db::pdo(), $campaignId, $segment, $groupName, $country);
            Json::success($res);
        } catch (\Throwable $e) {
            Json::error($e->getMessage(), 'GROUP_CREATION_FAILED', [], 400);
        }
    }

    /**
     * POST /api/campaigns/:id/cancel-resend
     *
     * @param array<string,string> $params
     */
    public function cancelAutoResend(array $params): void
    {
        $this->requireCsrf();
        $campaignId = (int) $params['id'];

        try {
            CampaignService::cancelAutoResend(Db::pdo(), $campaignId);
            Json::success(['cancelled' => true]);
        } catch (\Throwable $e) {
            Json::error($e->getMessage(), 'CANCEL_FAILED', [], 400);
        }
    }

    /**
     * POST /api/campaigns/:id/ab-winner
     *
     * @param array<string,string> $params
     */
    public function selectAbWinner(array $params): void
    {
        $this->requireCsrf();
        $campaignId = (int) ($params['id'] ?? 0);
        $input = $this->readJsonBody();

        $choice = trim((string) ($input['winner'] ?? 'auto'));
        if (!in_array($choice, ['auto', 'A', 'B'], true)) {
            Json::error('Winner must be auto, A, or B', 'VALIDATION_ERROR', [], 400);
        }

        try {
            $result = CampaignService::selectAbWinner(Db::pdo(), $campaignId, $choice, 'manual');
            Json::success($result);
        } catch (CampaignNotFoundException $e) {
            Json::error($e->getMessage(), 'NOT_FOUND', [], 404);
        } catch (\InvalidArgumentException $e) {
            Json::error($e->getMessage(), 'VALIDATION_ERROR', [], 400);
        } catch (\RuntimeException $e) {
            Json::error($e->getMessage(), 'CONFLICT', [], 409);
        }
    }

    /**
     * POST /api/campaigns/preflight — deterministic pre-send checklist.
     *
     * @param array<string,string> $params
     */
    public function preflight(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();
        $errors = [];

        if (!isset($input['subject']) || !is_string($input['subject']) || trim($input['subject']) === '') {
            $errors['subject'] = 'required';
        }
        if (!array_key_exists('html', $input) || !is_string($input['html'])) {
            $errors['html'] = 'required';
        }
        if (!isset($input['locale']) || !is_string($input['locale']) || trim($input['locale']) === '') {
            $errors['locale'] = 'required';
        }

        if ($errors !== []) {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => $errors], 400);
        }

        $service = new PreflightService();
        $warnings = $service->check((string) $input['subject'], (string) $input['html'], (string) $input['locale']);

        Json::success(['warnings' => $warnings]);
    }

    /**
     * POST /api/campaigns/check-links — scans external links for broken URLs with SSRF protection.
     *
     * @param array<string,string> $params
     */
    public function checkLinks(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        if (!array_key_exists('html', $input) || !is_string($input['html'])) {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => ['html' => 'required']], 400);
        }

        // The scan makes outbound requests on behalf of the sender: bound how often it can be started.
        if (!\App\Lib\RateLimiter::hit('preflight_links', 10, 60)) {
            Json::error('Too many link checks. Try again in a minute.', 'RATE_LIMITED', [], 429);
        }

        $service = new PreflightService();
        $simulateOnly = \App\Lib\DemoMode::enabled();
        $result = $service->checkLinks((string) $input['html'], $simulateOnly);

        Json::success($result);
    }

    private const TEST_SEND_RATE_LIMIT_PER_MIN = 5;

    /**
     * POST /api/campaigns/test-send — synchronous, no queue/log row,
     * no open/click tracking (only UTM, utm_campaign=test). Rate limited
     * 5/minute.
     *
     * @param array<string,string> $params
     */
    public function testSend(array $params): void
    {
        $this->requireCsrf();
        $this->enforceTestSendRateLimit();

        $input = $this->readJsonBody();
        $to = trim((string) ($input['to'] ?? ''));
        $subject = trim((string) ($input['subject'] ?? ''));
        $html = (string) ($input['html'] ?? '');
        $smtpProfileId = (int) ($input['smtp_profile_id'] ?? 0);

        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => ['to' => 'valid email required']], 400);
        }

        if ($subject === '' || $smtpProfileId <= 0) {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => ['subject' => 'required', 'smtp_profile_id' => 'required']], 400);
        }

        // renderSample() fills {{unsubscribe_link}} with a dummy, non-functional
        // token and resolves other placeholders with a
        // canned sample contact — no real cm_contacts row is touched.
        $rendered = TemplateEngine::renderSample(['subject' => $subject, 'html_body' => $html]);

        // utmOnly mode: UTM only, no pixel/click-rewrite —
        // a test send never creates tracking data.
        $trackedHtml = TrackingInjector::injectUtm($rendered['html'], ['source' => 'marblesend', 'medium' => 'email', 'campaign' => 'test']);

        $result = MailerFactory::testSendCustom($smtpProfileId, $to, '[TEST] ' . $rendered['subject'], $trackedHtml);

        Json::success($result['success']
            ? ['ok' => true]
            : ['ok' => false, 'smtp_error' => $result['smtp_error']]);
    }

    private function enforceTestSendRateLimit(): void
    {
        $now = time();
        $timestamps = is_array($_SESSION['test_send_timestamps'] ?? null) ? $_SESSION['test_send_timestamps'] : [];
        $timestamps = array_values(array_filter($timestamps, static fn ($t): bool => (int) $t > $now - 60));

        if (count($timestamps) >= self::TEST_SEND_RATE_LIMIT_PER_MIN) {
            Json::error('Rate limit exceeded: max 5 test emails per minute', 'RATE_LIMITED', [], 429);
        }

        $timestamps[] = $now;
        $_SESSION['test_send_timestamps'] = $timestamps;
    }

    private function requireCsrf(): void
    {
        if (!Auth::verifyCsrf((string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
            Json::error('Invalid CSRF token', 'FORBIDDEN', [], 403);
        }
    }

    /**
     * Refuses a request that asks for a Pro feature the edition does not have, before anything is written or queued:
     * exclusion lists (negative targeting), an A/B test, or an automatic resend. The fields are read where the compose
     * screen puts them (top level, or inside `filter` for the recipient spec), in both spellings. An A/B test or an
     * auto-resend that is switched off (`enabled` false, as the compose screen sends when the option is not used) asks
     * for nothing.
     *
     * @param array<string,mixed> $input
     */
    private function requireEditionForPayload(array $input): void
    {
        $filter = is_array($input['filter'] ?? null) ? $input['filter'] : [];
        $carried = static function (array $source, string ...$names): bool {
            foreach ($names as $name) {
                if (!empty($source[$name])) {
                    return true;
                }
            }

            return false;
        };
        $enabled = static function (mixed $value): bool {
            if ($value === null || $value === false || $value === '' || $value === []) {
                return false;
            }

            return !is_array($value) || !empty($value['enabled']);
        };

        $capability = null;
        if ($carried($input, 'exclude_group_ids', 'excludeGroupIds', 'exclude_tags', 'excludeTags')
            || $carried($filter, 'exclude_group_ids', 'excludeGroupIds', 'exclude_tags', 'excludeTags')) {
            $capability = 'negative_targeting';
        } elseif ($enabled($input['ab_test'] ?? null)) {
            $capability = 'ab_testing';
        } elseif ($enabled($input['auto_resend'] ?? null)) {
            $capability = 'resend_unopened';
        }

        if ($capability !== null && !Edition::can($capability)) {
            Json::error(__('edition.pro_required'), 'PRO_EDITION_REQUIRED', ['capability' => $capability], 403);
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function readJsonBody(): array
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
}
