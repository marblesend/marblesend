<?php

declare(strict_types=1);

namespace App\Lib;

use App\Services\AutomationRuleService;
use App\Services\AutoresponderService;
use App\Services\CampaignService;
use App\Services\HousekeepingService;
use App\Services\MediaService;
use App\Services\PasskeyService;
use App\Services\PostService;
use App\Services\RssService;
use App\Services\SchedulerService;
use App\Services\WebhookService;
use DateTimeImmutable;

/**
 * The only place where core code calls Pro-edition classes. Every hook checks the capability first and then whether
 * the class exists in this tree; when either is missing it does nothing and returns a neutral value (void or null),
 * without throwing and without writing to the error log. A hook never grants anything: it asks Edition::can() and
 * nothing else. When the capability is on, the Pro class is called exactly as the core code used to call it, and its
 * exceptions reach the caller unchanged.
 */
final class ProHooks
{
    /** Queue the matching autoresponder emails for an active contact. */
    public static function enrollAutoresponder(int $contactId): void
    {
        if (!Edition::can('drip_autoresponders') || !class_exists(AutoresponderService::class)) {
            return;
        }

        (new AutoresponderService())->triggerForContact($contactId);
    }

    /**
     * Hand a contact event to the automation rules engine.
     *
     * @param array<string,mixed> $meta
     */
    public static function dispatchRule(string $event, int $contactId, array $meta = []): void
    {
        if (!Edition::can('automation_rules') || !class_exists(AutomationRuleService::class)) {
            return;
        }

        (new AutomationRuleService())->dispatch($event, $contactId, $meta);
    }

    /**
     * Queue an outbound webhook event for every endpoint subscribed to it.
     *
     * @param array<string,mixed> $data
     */
    public static function enqueueWebhook(string $event, array $data): void
    {
        if (!Edition::can('outbound_webhooks') || !class_exists(WebhookService::class)) {
            return;
        }

        (new WebhookService())->enqueueEvent($event, $data);
    }

    /**
     * Country code of the current request, or null.
     */
    public static function resolveCountry(): ?string
    {
        if (!Edition::can('live_telemetry_geoip') || !class_exists(GeoIp::class)) {
            return null;
        }

        return GeoIp::resolveFromRequest();
    }

    /**
     * Preview of the list hygiene actions, or null when the capability is off.
     *
     * @return array<string,mixed>|null
     */
    public static function housekeepingPreview(int $unconfirmedDays, int $inactiveDays, int $minSent): ?array
    {
        if (!Edition::can('housekeeping') || !class_exists(HousekeepingService::class)) {
            return null;
        }

        return (new HousekeepingService())->preview($unconfirmedDays, $inactiveDays, $minSent);
    }

    /**
     * Runs a list hygiene action, or returns null when the capability is off.
     *
     * @return array<string,mixed>|null
     */
    public static function housekeepingExecute(string $target, int $days, int $minSent, string $inactiveAction, ?int $reengageGroupId): ?array
    {
        if (!Edition::can('housekeeping') || !class_exists(HousekeepingService::class)) {
            return null;
        }

        return (new HousekeepingService())->execute($target, $days, $minSent, $inactiveAction, $reengageGroupId);
    }

    // --- Worker steps -------------------------------------------------------------------------------------------

    /**
     * Runs the due schedules and returns how many ran (0 when the capability is off).
     */
    public static function runDueSchedules(int $budgetSec): int
    {
        if (!Edition::can('schedules_rss_posts') || !class_exists(SchedulerService::class)) {
            return 0;
        }

        return SchedulerService::runDueSchedules($budgetSec);
    }

    public static function pruneSchedulerOccurrences(int $days, int $limit): void
    {
        if (!Edition::can('schedules_rss_posts') || !class_exists(SchedulerService::class)) {
            return;
        }

        SchedulerService::pruneOldOccurrences($days, $limit);
    }

    public static function runAutoresponderSteps(int $limit): void
    {
        if (!Edition::can('drip_autoresponders') || !class_exists(AutoresponderService::class)) {
            return;
        }

        (new AutoresponderService())->runDueSteps($limit);
    }

    public static function evaluateAutoresponderDateTriggers(): void
    {
        if (!Edition::can('drip_autoresponders') || !class_exists(AutoresponderService::class)) {
            return;
        }

        (new AutoresponderService())->evaluateDateTriggers();
    }

    /** Picks the winners of due subject A/B tests. The method lives in the core campaign service. */
    public static function runAbTests(int $maxCampaigns): void
    {
        if (!Edition::can('ab_testing')) {
            return;
        }

        CampaignService::runDueAbTests($maxCampaigns);
    }

    /** Sends the planned resends to contacts who did not open. The method lives in the core campaign service. */
    public static function runResends(int $budgetSec): void
    {
        if (!Edition::can('resend_unopened')) {
            return;
        }

        CampaignService::runDueResends($budgetSec);
    }

    public static function deliverWebhooks(int $budgetSec): void
    {
        if (!Edition::can('outbound_webhooks') || !class_exists(WebhookService::class)) {
            return;
        }

        (new WebhookService())->deliverPending($budgetSec);
    }

    public static function pruneWebhooks(int $days, int $limit): void
    {
        if (!Edition::can('outbound_webhooks') || !class_exists(WebhookService::class)) {
            return;
        }

        (new WebhookService())->pruneDelivered($days, $limit);
    }

    // --- Resume after a pause -------------------------------------------------------------------------------------

    /**
     * Normalizes the overdue autoresponder work when a paused Pro install resumes. The four hooks below are called by the
     * worker inside one transaction, with the unix time the pause was recorded and the unix time of the resume.
     */
    public static function normalizeAutoresponders(\PDO $pdo, int $pausedSince, int $resumeAt): void
    {
        if (!Edition::can('drip_autoresponders') || !class_exists(AutoresponderService::class)) {
            return;
        }

        (new AutoresponderService())->normalizeAfterPause($pdo, $pausedSince, $resumeAt);
    }

    public static function normalizeSchedules(\PDO $pdo, int $pausedSince, int $resumeAt): void
    {
        if (!Edition::can('schedules_rss_posts') || !class_exists(SchedulerService::class)) {
            return;
        }

        SchedulerService::normalizeAfterPause($pdo, $pausedSince, $resumeAt);
    }

    /** The method lives in the core campaign service, like runAbTests(). */
    public static function normalizeAbTests(\PDO $pdo, int $pausedSince, int $resumeAt): void
    {
        if (!Edition::can('ab_testing')) {
            return;
        }

        CampaignService::cancelAbTestsAfterPause($pdo, $pausedSince, $resumeAt);
    }

    /** The method lives in the core campaign service, like runResends(). */
    public static function normalizeResends(\PDO $pdo, int $pausedSince, int $resumeAt): void
    {
        if (!Edition::can('resend_unopened')) {
            return;
        }

        CampaignService::cancelResendsAfterPause($pdo, $pausedSince, $resumeAt);
    }

    // --- Reports and previews -----------------------------------------------------------------------------------

    /** Country name for a code, or null when country data is not part of this edition. */
    public static function countryName(?string $code): ?string
    {
        if (!Edition::can('live_telemetry_geoip') || !class_exists(GeoIp::class)) {
            return null;
        }

        return GeoIp::countryName($code);
    }

    /** Flag for a country code, or null when country data is not part of this edition. */
    public static function countryFlag(?string $code): ?string
    {
        if (!Edition::can('live_telemetry_geoip') || !class_exists(GeoIp::class)) {
            return null;
        }

        return GeoIp::countryFlag($code);
    }

    /**
     * HTML block for the sample feed items of a template preview ('' when the capability is off).
     *
     * @param array<int,array<string,mixed>> $items
     */
    public static function renderFeedPostsBlock(array $items): string
    {
        if (!Edition::can('schedules_rss_posts') || !class_exists(RssService::class)) {
            return '';
        }

        return RssService::renderPostsBlock($items);
    }

    /**
     * HTML block for the sample news posts of a template preview ('' when the capability is off).
     *
     * @param array<int,array<string,mixed>> $posts
     */
    public static function renderNewsPostsBlock(array $posts): string
    {
        if (!Edition::can('schedules_rss_posts') || !class_exists(PostService::class)) {
            return '';
        }

        return PostService::renderPostsBlock($posts);
    }

    // --- Sign-in, demo tools --------------------------------------------------------------------------------------

    /** True when the sign-in screen should offer a passkey: passkeys are available and at least one is registered. */
    public static function passkeyLoginAvailable(): bool
    {
        if (!Edition::can('passkeys') || !class_exists(PasskeyService::class)) {
            return false;
        }

        return PasskeyService::isAvailable() && PasskeyService::countPasskeys() > 0;
    }

    /**
     * Removes every registered passkey. Unlike the other hooks this one follows the installed FILES, not the
     * capability: it only ever removes access, and a password reset must cut off a planted passkey even while the
     * licence is paused (otherwise it would come back with the licence).
     */
    public static function revokePasskeys(): void
    {
        if (!Edition::hasProFiles() || !class_exists(PasskeyService::class)) {
            return;
        }

        PasskeyService::revokeAll();
    }

    /** Deletes every uploaded media file (demo reset). */
    public static function deleteAllMediaFiles(): void
    {
        if (!Edition::can('media_library') || !class_exists(MediaService::class)) {
            return;
        }

        MediaService::deleteAllFiles();
    }

    /**
     * Next planned run of a schedule definition, or null when schedules are not part of this edition.
     *
     * @param array<string,mixed> $schedule
     */
    public static function computeNextRun(array $schedule): ?DateTimeImmutable
    {
        if (!Edition::can('schedules_rss_posts') || !class_exists(SchedulerService::class)) {
            return null;
        }

        return SchedulerService::computeNextRun($schedule);
    }
}
