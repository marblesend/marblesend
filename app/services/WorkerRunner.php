<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\ContactStatus;
use App\Lib\Db;
use App\Lib\DemoMode;
use App\Lib\Edition;
use App\Lib\Json;
use App\Lib\ProHooks;
use PDO;

/**
 * Orchestrates one worker invocation in a fixed step order. This
 * is the ONE place `worker.php` and `public/cron.php` both call into
 * (the worker has no business logic of its own, and both
 * entrypoints share the identical code path).
 *
 * checkLicense() runs right after housekeeping, before
 * everything else — a due-check only (LicenseService::checkIfDue() decides
 * internally whether license_recheck_days has actually elapsed), never a
 * network call on every single invocation. It never aborts the rest of the
 * run: soft-lock only rejects creating NEW entities at the controller
 * layer, so a licensing hiccup must not stop this invocation's queue
 * processing. Growth work runs after that, before queue materialization
 * and the send loop, with a separate budget for webhook network calls so
 * an integration endpoint cannot starve email sends.
 */
final class WorkerRunner
{
    private const DEFAULT_DEADLINE_SEC = 55;

    /**
     * @return array{processed: int, schedulesRun: int, durationSec: float}
     */
    public static function runOnce(?int $deadlineOverrideSec = null): array
    {
        $invocationId = bin2hex(random_bytes(8));

        if (!QueueService::acquireWorkerLock($invocationId)) {
            return ['processed' => 0, 'schedulesRun' => 0, 'durationSec' => 0.0];
        }

        self::resetProfileCache();
        set_time_limit(0);
        $start = microtime(true);
        $deadline = time() + ($deadlineOverrideSec ?? self::readWorkerDeadlineSec());

        try {
            self::isolated('pro pause', static fn () => self::syncProPause());
            QueueService::recoverStuck();
            self::runHousekeeping();
            self::runDemoReset();
            self::checkLicense();
            self::checkRelease();
            self::syncRelayFeedback();

            // Each preparation step is isolated: an exception in one (a broken sequence, an unreachable webhook) used to skip
            // the send loop below on every run, so nothing was delivered until somebody fixed it.
            $schedulesRun = (int) (self::isolated('schedules', static fn () => ProHooks::runDueSchedules(15)) ?? 0);
            self::isolated('autoresponder steps', static fn () => ProHooks::runAutoresponderSteps(25));
            self::isolated('date triggers', static fn () => ProHooks::evaluateAutoresponderDateTriggers());
            self::isolated('A/B tests', static fn () => ProHooks::runAbTests(10));
            self::isolated('resends', static fn () => ProHooks::runResends(10));
            self::isolated('webhooks', static fn () => ProHooks::deliverWebhooks(10));
            self::isolated('queueing', static fn () => CampaignService::continueQueueing());

            $processed = self::runSendLoop($deadline);

            $durationSec = microtime(true) - $start;
            self::writeHeartbeat($processed, $schedulesRun, $durationSec);

            return ['processed' => $processed, 'schedulesRun' => $schedulesRun, 'durationSec' => $durationSec];
        } finally {
            QueueService::releaseWorkerLock($invocationId);
        }
    }

    /**
     * Dedicated send loop for immediate triggers (e.g. CampaignController::send()).
     * Focuses the entire execution budget on sending queued emails, bypassing
     * unrelated housekeeping, license checks, scheduler occurrences, and webhooks.
     *
     * @return array{processed: int, durationSec: float}
     */
    public static function runSendQueue(int $deadlineSec = 60): array
    {
        $invocationId = bin2hex(random_bytes(8));

        $acquired = false;
        for ($i = 0; $i < 5; $i++) {
            if (QueueService::acquireWorkerLock($invocationId)) {
                $acquired = true;
                break;
            }
            usleep(200000); // 200ms
        }

        if (!$acquired) {
            return ['processed' => 0, 'durationSec' => 0.0];
        }

        self::resetProfileCache();
        @set_time_limit(0);
        $start = microtime(true);
        $deadline = time() + $deadlineSec;

        try {
            QueueService::recoverStuck();
            CampaignService::continueQueueing(5);

            $processed = self::runSendLoop($deadline);

            $durationSec = microtime(true) - $start;
            self::writeHeartbeat($processed, 0, $durationSec);

            return ['processed' => $processed, 'durationSec' => $durationSec];
        } finally {
            QueueService::releaseWorkerLock($invocationId);
        }
    }

    /**
     * Keeps the record of a pause of the Pro features, first thing in every worker run (before any Pro step).
     *
     * A Pro install whose licence is not paid behaves as Community; the first run that sees it stores the start of the pause
     * once in `cm_settings['pro_paused_since']` (unix seconds). The first run that sees the licence back normalizes the
     * work that fell due during the pause, in ONE transaction that also deletes the key, so two runs cannot do it twice
     * (the second finds no key under the row lock). A pause shorter than one worker cycle leaves no key, so nothing is
     * normalized.
     */
    public static function syncProPause(): void
    {
        if (Edition::installed() !== Edition::PRO) {
            return;
        }

        $pdo = Db::pdo();
        if (Edition::current() === Edition::COMMUNITY) {
            $pdo->prepare("INSERT IGNORE INTO cm_settings (`key`, `value`) VALUES ('pro_paused_since', :v)")
                ->execute(['v' => Json::encode(time())]);

            return;
        }

        $exists = $pdo->query("SELECT 1 FROM cm_settings WHERE `key` = 'pro_paused_since'");
        if ($exists === false || $exists->fetchColumn() === false) {
            return;
        }

        Db::transaction(static function (PDO $pdo): void {
            $locked = $pdo->query("SELECT `value` FROM cm_settings WHERE `key` = 'pro_paused_since' FOR UPDATE");
            $stored = $locked === false ? false : $locked->fetchColumn();
            if ($stored === false) {
                return; // another run resumed the work first
            }

            $pausedSince = (int) Json::decode((string) $stored);
            $resumeAt = time();
            ProHooks::normalizeAutoresponders($pdo, $pausedSince, $resumeAt);
            ProHooks::normalizeSchedules($pdo, $pausedSince, $resumeAt);
            ProHooks::normalizeAbTests($pdo, $pausedSince, $resumeAt);
            ProHooks::normalizeResends($pdo, $pausedSince, $resumeAt);
            $pdo->exec("DELETE FROM cm_settings WHERE `key` = 'pro_paused_since'");
        });
    }

    private static function runHousekeeping(): void
    {
        try {
            QueueService::pruneSentQueue(90, 500);
            ProHooks::pruneSchedulerOccurrences(180, 500);
            DoubleOptInService::pruneStalePending(); // pending >30 days, never confirmed
            SignupPageService::refreshSubmissionCounters(30);
            \App\Lib\RateLimiter::purgeExpired(1000); // login/signup limiter rows past their window
            AdminAlertService::sendPending(); // admin lockout alert (max 1/hour, never sent from the login request)
            AddonPurchaseNotifier::sendPending(); // 'credits added' confirmation after an add-on checkout
            UpdateNotifier::sendPending(); // 'new version available' email to the admin (queued by ReleaseWatcher)
            ProHooks::pruneWebhooks(30, 500);
            // Setup wizard session files hold the database password and license code while it runs; once the install is
            // complete only the finish page still needs one, and only for minutes.
            \App\Lib\InstallerWizard::purgeSessions(dirname(__DIR__, 2) . '/storage/sessions', \App\Lib\InstallerWizard::RESULT_TTL_SECONDS);
        } catch (\Throwable $e) {
            error_log('[WorkerRunner] Housekeeping error: ' . $e->getMessage());
        }
    }

    /**
     * LicenseService::checkIfDue() already never throws on
     * a transport failure (verify() swallows those internally) — this
     * try/catch is defense-in-depth against its own DB reads failing, on
     * the same principle as runHousekeeping() above: a licensing hiccup
     * must never prevent the send loop below from running.
     */
    /**
     * Demo mode only: wipes the visitors' changes and restores the sample data when the interval has elapsed.
     * DemoResetService refuses on anything but a demo installation, so this stays a plain due-check.
     */
    private static function runDemoReset(): void
    {
        if (!DemoMode::resetEnabled()) {
            return;
        }

        try {
            (new DemoResetService())->runIfDue();
        } catch (\Throwable $e) {
            error_log('[WorkerRunner] Demo reset error: ' . $e->getMessage());
        }
    }

    private static function checkLicense(): void
    {
        try {
            (new LicenseService())->checkIfDue();
        } catch (\Throwable $e) {
            error_log('[WorkerRunner] License check error: ' . $e->getMessage());
        }
    }

    /**
     * Daily "is there a newer MarbleSend?" check (ReleaseWatcher). Like the license check it must never stop
     * the send loop: ReleaseWatcher::checkIfDue() already never throws, this is defense in depth against its
     * own settings reads failing. Does nothing in local dev, when switched off in Settings, or when not due.
     */
    private static function checkRelease(): void
    {
        try {
            (new ReleaseWatcher())->checkIfDue();
        } catch (\Throwable $e) {
            error_log('[WorkerRunner] Release check error: ' . $e->getMessage());
        }
    }

    /**
     * Pulls SES relay bounce/complaint feedback into contact status. Like the license check, a
     * failure here (relay unreachable, DB hiccup) must never stop the send loop.
     */
    private static function syncRelayFeedback(): void
    {
        if (DemoMode::enabled()) {
            return; // no relay account behind a demo
        }

        try {
            (new RelayFeedbackService())->sync();
        } catch (\Throwable $e) {
            error_log('[WorkerRunner] Relay feedback sync error: ' . $e->getMessage());
        }
    }

    private static function runSendLoop(int $deadline): int
    {
        $excludedProfiles = self::cappedProfileIds();
        $processed = 0;

        while (time() < $deadline) {
            $item = QueueService::claimNextPending($excludedProfiles);

            if ($item === null) {
                break;
            }

            $blockedProfileId = self::sendOne($item);
            if ($blockedProfileId !== null) {
                // e.g. relay says identity required: nothing else on this profile can send this run.
                $excludedProfiles[] = $blockedProfileId;
                continue;
            }
            $processed++;

            if (time() < $deadline) {
                self::throttleForProfile((int) $item['smtp_profile_id']);
            }
        }

        return $processed;
    }

    /**
     * @param array<string,mixed> $item
     */
    private static function sendOne(array $item): ?int
    {
        $logId = 0;

        try {
            $logId = QueueService::createEmailLog($item);

            $utmParams = null;
            if ($item['campaign_id'] !== null) {
                $stmt = Db::pdo()->prepare('SELECT utm_params FROM cm_campaigns WHERE id = :id');
                $stmt->execute(['id' => $item['campaign_id']]);
                $rawUtm = $stmt->fetchColumn();
                if ($rawUtm !== false && $rawUtm !== null) {
                    $decoded = Json::decode((string) $rawUtm);
                    $utmParams = is_array($decoded) ? $decoded : null;
                }
            }

            $html = TrackingInjector::inject((string) $item['html_body'], $logId, $utmParams);
            $unsubscribeUrl = TemplateEngine::unsubscribeUrlForContact((int) $item['contact_id']);

            if (DemoMode::enabled()) {
                // Nothing leaves the server in demo mode: the message counts as delivered, with sample engagement.
                DemoEngagement::recordDelivery($logId);
                QueueService::markSent((int) $item['id'], $logId);
                QueueService::updateCampaignCounters($item['campaign_id'] !== null ? (int) $item['campaign_id'] : null);

                return null;
            }

            $profile = self::getProfile((int) $item['smtp_profile_id']);

            if ($profile === null) {
                throw new SmtpProfileNotFoundException("SMTP profile {$item['smtp_profile_id']} not found");
            }

            if (($profile['provider_type'] ?? 'custom') === 'marblesend_ses') {
                $relayService = new SmtpRelayService();
                $senderMode = (string) ($profile['sender_mode'] ?? 'friendly_from');
                $relayService->sendRelayEmail(
                    idempotencyKey: (string) $item['id'],
                    to: (string) $item['to_email'],
                    fromEmail: (string) $profile['from_email'],
                    fromName: (string) ($profile['from_name'] ?? ''),
                    subject: (string) $item['subject'],
                    bodyHtml: $html,
                    unsubscribeUrl: $unsubscribeUrl,
                    senderMode: $senderMode,
                    replyTo: (string) ($profile['from_email'])
                );
                QueueService::markSent((int) $item['id'], $logId);
            } else {
                $mailer = MailerFactory::make((int) $item['smtp_profile_id']);
                MailerFactory::prepareMessage($mailer, (string) $item['to_email'], (string) $item['subject'], $html, $unsubscribeUrl);
                $mailer->send();
                QueueService::markSent((int) $item['id'], $logId);
            }
        } catch (IdentityRequiredException|RelayBlockedException $e) {
            QueueService::releaseUnsent((int) $item['id'], $e->getMessage(), $logId > 0 ? $logId : null);
            QueueService::updateCampaignCounters($item['campaign_id'] !== null ? (int) $item['campaign_id'] : null);

            return (int) $item['smtp_profile_id'];
        } catch (RecipientSuppressedException $e) {
            // The relay's permanent suppression outranks local state: close the loop locally too so
            // campaign/schedule/autoresponder/resend all stop selecting this contact.
            $current = Db::pdo()->prepare('SELECT status FROM cm_contacts WHERE id = :id');
            $current->execute(['id' => (int) $item['contact_id']]);
            $currentStatus = $current->fetchColumn();
            if ($currentStatus === ContactStatus::ACTIVE || $currentStatus === ContactStatus::PENDING) {
                ContactStatus::suppress((int) $item['contact_id'], 'SES relay: recipient suppressed (' . $e->getReason() . ')');
            }
            QueueService::markFailedOrRetry((int) $item['id'], $e->getMessage(), permanent: true, logId: $logId > 0 ? $logId : null);
        } catch (SmtpProfileNotFoundException|AddonNotActivatedException|InsufficientCreditsException|UnsubscribeUrlRejectedException $e) {
            QueueService::markFailedOrRetry((int) $item['id'], $e->getMessage(), permanent: true, logId: $logId > 0 ? $logId : null);
        } catch (AddonServerException $e) {
            QueueService::markFailedOrRetry((int) $item['id'], $e->getMessage(), permanent: false, logId: $logId > 0 ? $logId : null);
        } catch (\Throwable $e) {
            // The only call site representing an actual SMTP send failure
            // (as opposed to a config/state problem) — routed through
            // BounceClassifier.
            QueueService::markFailedOrRetry((int) $item['id'], $e->getMessage(), logId: $logId > 0 ? $logId : null, isBounce: true);
        }

        QueueService::updateCampaignCounters($item['campaign_id'] !== null ? (int) $item['campaign_id'] : null);

        return null;
    }

    /**
     * Computed ONCE per invocation (not re-derived per claim) so capped
     * profiles are simply never claimed — this is what makes "other
     * profiles keep sending" true without a claim/release/reclaim loop.
     *
     * @return int[]
     */
    private static function cappedProfileIds(): array
    {
        $profileIds = Db::pdo()->query('SELECT id FROM cm_smtp_profiles')->fetchAll(PDO::FETCH_COLUMN);

        return array_values(array_filter(
            array_map('intval', $profileIds),
            static fn (int $id): bool => QueueService::dailyCapReached($id),
        ));
    }

    /** @var array<int, array<string,mixed>|null> */
    private static array $profileCache = [];

    public static function resetProfileCache(): void
    {
        self::$profileCache = [];
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function getProfile(int $profileId): ?array
    {
        if (!array_key_exists($profileId, self::$profileCache)) {
            $stmt = Db::pdo()->prepare('SELECT * FROM cm_smtp_profiles WHERE id = :id');
            $stmt->execute(['id' => $profileId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            self::$profileCache[$profileId] = ($row !== false && is_array($row)) ? $row : null;
        }

        return self::$profileCache[$profileId];
    }

    /**
     * Calculates delay in microseconds between emails for a given SMTP profile.
     *
     * Rule:
     * - If provider_type is 'marblesend_ses', interval is automatically set to
     *   1/2 of Maximum Send Rate (R emails/sec) -> interval = 2 / R seconds = 2,000,000 / R microseconds.
     *   e.g. R = 14 emails/sec -> 2,000,000 / 14 = 142,857 µs (~0.143 sec).
     *   e.g. R = 1 email/sec  -> 2,000,000 / 1  = 2,000,000 µs (2.0 sec).
     * - If custom/other provider, rate_limit_sec (seconds) is used:
     *   interval = rate_limit_sec * 1,000,000 microseconds.
     *
     * @param array<string,mixed>|null $profile
     */
    public static function calculateThrottleDelayMicroseconds(?array $profile, ?int $sesMaxSendRate = null): int
    {
        if ($profile === null) {
            return 5000000;
        }

        $providerType = (string) ($profile['provider_type'] ?? 'custom');

        if ($providerType === 'marblesend_ses') {
            $maxRate = $sesMaxSendRate ?? (new SmtpRelayService())->getMaxSendRate();
            $effectiveRate = ($maxRate > 0) ? $maxRate : SmtpRelayService::DEFAULT_MAX_SEND_RATE;

            return (int) round(2000000 / $effectiveRate);
        }

        $rateLimitSec = isset($profile['rate_limit_sec']) ? (int) $profile['rate_limit_sec'] : 5;
        if ($rateLimitSec < 0) {
            $rateLimitSec = 0;
        }

        return $rateLimitSec * 1000000;
    }

    public static function throttleForProfile(int $profileId, ?int $sesMaxSendRate = null): void
    {
        $profile = self::getProfile($profileId);
        $delayMicroseconds = self::calculateThrottleDelayMicroseconds($profile, $sesMaxSendRate);

        if ($delayMicroseconds > 0) {
            usleep($delayMicroseconds);
        }
    }

    public static function rateLimitForProfile(int $profileId): int
    {
        $profile = self::getProfile($profileId);

        return (int) round(self::calculateThrottleDelayMicroseconds($profile) / 1000000);
    }

    private static function readWorkerDeadlineSec(): int
    {
        $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'worker_deadline_sec'");
        $stmt->execute();
        $value = $stmt->fetchColumn();

        $seconds = $value !== false ? (int) Json::decode((string) $value) : self::DEFAULT_DEADLINE_SEC;

        // A run has to end before its lock expires: after the TTL a second worker takes the lock over and both would
        // queue and send the same items. (No screen sets this value; it can only come from a hand-edited setting.)
        return max(5, min($seconds, QueueService::WORKER_LOCK_TTL_SEC - 20));
    }

    private static function writeHeartbeat(int $processed, int $schedulesRun, float $durationSec): void
    {
        $value = Json::encode([
            'at' => gmdate('c'),
            'processed' => $processed,
            'schedulesRun' => $schedulesRun,
            'duration_ms' => (int) round($durationSec * 1000),
        ]);

        $stmt = Db::pdo()->prepare(
            "INSERT INTO cm_settings (`key`, `value`) VALUES ('worker_last_run', :v) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
        );
        $stmt->execute(['v' => $value]);
    }

    /**
     * Runs one preparation step of the worker cycle and keeps the cycle alive when it throws.
     */
    private static function isolated(string $label, callable $step): mixed
    {
        try {
            return $step();
        } catch (\Throwable $e) {
            error_log("[WorkerRunner] {$label} failed: " . $e::class . ': ' . $e->getMessage());

            return null;
        }
    }
}
