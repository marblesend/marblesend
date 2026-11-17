<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Config;
use App\Lib\Db;
use App\Lib\DemoMode;
use App\Lib\Json;
use App\Lib\ProHooks;
use App\Lib\Version;
use PDO;

/**
 * Puts a demo installation back to its starting state on a schedule: everything visitors created or changed is
 * removed and the sample data is laid down again. Called from WorkerRunner::runOnce() while the worker lock is held.
 *
 * This wipes tables, so it refuses unless the installation is unmistakably a demo (see refusalReason()). Tables fall
 * into three groups, and a test requires every table created by a migration to be named in exactly one of them, so
 * a future table cannot slip past the reset unnoticed:
 *   - RESET_TABLES      emptied on every reset
 *   - KEPT_TABLES       left alone (cm_settings is handled key by key, see below)
 *   - BASELINE_TABLES   restored from a copy taken when the standard content was last known to be untouched
 */
final class DemoResetService
{
    public const STATE_KEY = 'demo_reset_state';
    public const BASELINE_KEY = 'demo_baseline';

    /** Contacts older than this at the very first run mean the installation already holds real data. */
    private const FIRST_RUN_MAX_CONTACT_AGE_SECONDS = 86400;

    /** @var list<string> */
    public const RESET_TABLES = [
        'cm_contact_groups',
        'cm_contact_audit',
        'cm_email_logs',
        'cm_email_queue',
        'cm_campaigns',
        'cm_schedule_occurrences',
        'cm_schedules',
        'cm_autoresponder_enrollments',
        'cm_autoresponder_steps',
        'cm_autoresponders',
        'cm_post_deliveries',
        'cm_posts',
        'cm_signup_submissions',
        'cm_signup_pages',
        'cm_webhook_deliveries',
        'cm_webhook_endpoints',
        'cm_api_keys',
        'cm_ai_providers',
        'cm_smtp_profiles',
        'cm_addon_ledger',
        'cm_feedback',
        'cm_rate_limits',
        'cm_media_assets',
        'cm_automation_rule_logs',
        'cm_automation_rules',
        'cm_admin_passkeys',
        'cm_contacts',
        'cm_groups',
    ];

    /** @var list<string> */
    public const KEPT_TABLES = ['cm_settings'];

    /** @var list<string> */
    public const BASELINE_TABLES = ['cm_email_templates'];

    /** Settings a visitor can change from the screens; restored from the baseline on every reset. */
    public const BASELINE_SETTING_KEYS = ['admin_language', 'display_timezone', 'theme', 'default_utm', 'default_double_opt_in'];

    /** Settings that only accumulate per-day or per-run data and are simply dropped. */
    private const DROPPED_SETTING_PREFIXES = ['daily_sent_'];

    /**
     * @return array{ran: bool, reason: string}
     */
    public function runIfDue(?int $now = null): array
    {
        $now ??= time();

        $refusal = $this->refusalReason();
        if ($refusal !== null) {
            $this->rememberRefusal($refusal);

            return ['ran' => false, 'reason' => $refusal];
        }

        $this->ensureBaseline();

        $state = self::readState();

        // The standard content is copied again right after an update (see ensureBaseline), so whatever visitors left
        // behind must be gone before the update starts. The first tick of each update window therefore resets once.
        if ($this->updateWindowJustOpened($state, $now)) {
            $state['window_until'] = Config::get('DEMO_UPDATES_UNTIL');
            self::writeSetting(Db::pdo(), self::STATE_KEY, $state);
            if ($this->baselineMatchesCurrentVersion()) {
                $this->reset($now);

                return ['ran' => true, 'reason' => 'update_window'];
            }
        }

        if (isset($state['next_at']) && is_int($state['next_at']) && $state['next_at'] > $now) {
            return ['ran' => false, 'reason' => 'not due'];
        }

        $this->reset($now);

        return ['ran' => true, 'reason' => 'reset'];
    }

    /**
     * @param array<string,mixed> $state
     */
    private function updateWindowJustOpened(array $state, int $now): bool
    {
        if (!DemoMode::updatesOpen($now)) {
            return false;
        }

        return ($state['window_until'] ?? null) !== Config::get('DEMO_UPDATES_UNTIL');
    }

    private function baselineMatchesCurrentVersion(): bool
    {
        $baseline = self::readSetting(Db::pdo(), self::BASELINE_KEY);

        return is_array($baseline) && ($baseline['version'] ?? null) === Version::current();
    }

    /**
     * Null when it is safe to wipe this installation, otherwise a short machine-readable reason.
     */
    public function refusalReason(): ?string
    {
        if (!DemoMode::resetEnabled()) {
            return 'flags_off';
        }

        $pdo = Db::pdo();

        if (self::adminRecord($pdo) === null) {
            return 'no_admin';
        }
        if (DemoMode::adminEmail() === '' || mb_strlen(DemoMode::publicPassword()) < 12) {
            return 'demo_login_not_configured';
        }

        // A real installation always has a real sender. Only the placeholder profile (or none) may exist.
        $foreign = $pdo->prepare('SELECT COUNT(*) FROM cm_smtp_profiles WHERE COALESCE(host, \'\') <> :host');
        $foreign->execute(['host' => DemoSeeder::PLACEHOLDER_HOST]);
        if ((int) $foreign->fetchColumn() > 0) {
            return 'real_smtp_profile_present';
        }

        // First run only: refuse when contacts that are not brand new already exist, unless the operator said so.
        $state = self::readState();
        if (!isset($state['last_at']) && Config::get('DEMO_RESET_FIRST_WIPE', false) !== true) {
            $old = $pdo->prepare('SELECT COUNT(*) FROM cm_contacts WHERE created_at < NOW() - INTERVAL :age SECOND');
            $old->execute(['age' => self::FIRST_RUN_MAX_CONTACT_AGE_SECONDS]);
            if ((int) $old->fetchColumn() > 0) {
                return 'existing_contacts_on_first_run';
            }
        }

        return null;
    }

    /**
     * Takes (or refreshes after an update) the copy of the standard content that every reset restores. Runs on every
     * worker tick, so after an update it happens within a minute. Visitors' changes made since the last reset would be
     * copied along with it, which is why runIfDue() resets once when an update window opens, before the update starts.
     */
    public function ensureBaseline(): void
    {
        $pdo = Db::pdo();
        $current = Version::current();
        $existing = self::readSetting($pdo, self::BASELINE_KEY);

        if (is_array($existing) && ($existing['version'] ?? null) === $current) {
            return;
        }

        $templates = $pdo->query('SELECT id, name, subject, html_body, builder_json FROM cm_email_templates ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $settings = [];
        foreach (self::BASELINE_SETTING_KEYS as $key) {
            $value = self::readSetting($pdo, $key);
            if ($value !== null) {
                $settings[$key] = $value;
            }
        }

        self::writeSetting($pdo, self::BASELINE_KEY, [
            'version' => $current,
            'taken_at' => time(),
            'templates' => $templates,
            'settings' => $settings,
        ]);
    }

    public function reset(?int $now = null): void
    {
        $now ??= time();
        $baseline = self::readSetting(Db::pdo(), self::BASELINE_KEY);
        if (!is_array($baseline) || !isset($baseline['templates'], $baseline['settings'])) {
            throw new \RuntimeException('No baseline has been taken yet.');
        }

        Db::transaction(function (PDO $pdo) use ($baseline, $now): void {
            foreach (self::RESET_TABLES as $table) {
                $pdo->exec('DELETE FROM `' . $table . '`');
            }

            $this->restoreTemplates($pdo, $baseline['templates']);
            $this->restoreSettings($pdo, $baseline['settings']);
            $this->applyDemoLogin($pdo);

            DemoSeeder::seed($pdo);

            self::writeSetting($pdo, self::STATE_KEY, [
                ...self::readState(),
                'last_at' => $now,
                'next_at' => $now + DemoMode::resetHours() * 3600,
                'refusal' => null,
            ]);
        });

        // The rows of cm_media_assets are gone; the files they pointed to must go too, or a public demo (uploads are
        // allowed there) keeps every visitor's file on disk for ever, still served by its address.
        ProHooks::deleteAllMediaFiles();
    }

    /**
     * Unix time of the next reset, or null when none is planned (used for the banner).
     */
    public static function nextResetAt(): ?int
    {
        $next = self::readState()['next_at'] ?? null;

        return is_int($next) ? $next : null;
    }

    /**
     * @param list<array<string,mixed>> $templates
     */
    private function restoreTemplates(PDO $pdo, array $templates): void
    {
        $pdo->exec('DELETE FROM cm_email_templates');
        $insert = $pdo->prepare('INSERT INTO cm_email_templates (id, name, subject, html_body, builder_json) VALUES (:id, :name, :subject, :html_body, :builder_json)');
        foreach ($templates as $row) {
            $insert->execute([
                'id' => (string) $row['id'],
                'name' => (string) $row['name'],
                'subject' => (string) $row['subject'],
                'html_body' => (string) $row['html_body'],
                'builder_json' => isset($row['builder_json']) && $row['builder_json'] !== null ? (string) $row['builder_json'] : null,
            ]);
        }
    }

    /**
     * @param array<string,mixed> $settings
     */
    private function restoreSettings(PDO $pdo, array $settings): void
    {
        foreach (self::BASELINE_SETTING_KEYS as $key) {
            if (array_key_exists($key, $settings)) {
                self::writeSetting($pdo, $key, $settings[$key]);
            } else {
                $pdo->prepare('DELETE FROM cm_settings WHERE `key` = :key')->execute(['key' => $key]);
            }
        }

        foreach (self::DROPPED_SETTING_PREFIXES as $prefix) {
            $pdo->prepare('DELETE FROM cm_settings WHERE `key` LIKE :pattern')->execute(['pattern' => $prefix . '%']);
        }
    }

    /**
     * Makes the stored login match the configured demo login. A session is only ended when the login really changed.
     */
    private function applyDemoLogin(PDO $pdo): void
    {
        $admin = self::adminRecord($pdo);
        if ($admin === null) {
            throw new \RuntimeException('No admin account to apply the demo login to.');
        }

        $email = DemoMode::adminEmail();
        $password = DemoMode::publicPassword();
        $hash = (string) ($admin['password_hash'] ?? '');
        $passwordChanged = $hash === '' || !password_verify($password, $hash);

        if (($admin['email'] ?? '') !== $email || $passwordChanged) {
            $admin['email'] = $email;
            $admin['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            $admin['session_version'] = (int) ($admin['session_version'] ?? 0) + 1;
            self::writeSetting($pdo, 'admin_user', $admin);
        }

        if (TotpService::isEnabled()) {
            TotpService::reset();
        }
    }

    private function rememberRefusal(string $reason): void
    {
        $state = self::readState();
        if (($state['refusal'] ?? null) === $reason) {
            return; // already noted; the worker ticks every minute
        }

        $state['refusal'] = $reason;
        self::writeSetting(Db::pdo(), self::STATE_KEY, $state);
        error_log('[DemoResetService] reset refused: ' . $reason);
    }

    /**
     * @return array<string,mixed>|null
     */
    private static function adminRecord(PDO $pdo): ?array
    {
        $value = self::readSetting($pdo, 'admin_user');

        return is_array($value) && isset($value['email']) ? $value : null;
    }

    /**
     * @return array<string,mixed>
     */
    private static function readState(): array
    {
        $state = self::readSetting(Db::pdo(), self::STATE_KEY);

        return is_array($state) ? $state : [];
    }

    private static function readSetting(PDO $pdo, string $key): mixed
    {
        $stmt = $pdo->prepare('SELECT `value` FROM cm_settings WHERE `key` = :key');
        $stmt->execute(['key' => $key]);
        $raw = $stmt->fetchColumn();

        return is_string($raw) ? Json::decode($raw) : null;
    }

    private static function writeSetting(PDO $pdo, string $key, mixed $value): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO cm_settings (`key`, `value`) VALUES (:key, :value) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
        );
        $stmt->execute(['key' => $key, 'value' => Json::encode($value)]);
    }
}
