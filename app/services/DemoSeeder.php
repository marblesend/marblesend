<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\ContactStatus;
use App\Lib\Json;
use App\Lib\ProHooks;
use App\Lib\Uuid;
use PDO;

/**
 * Sample content for a demo installation: contacts in a few groups, a placeholder sender, finished campaigns with
 * engagement figures, a draft, one schedule, one autoresponder, two posts and an unpublished sign-up page.
 *
 * Every address uses a reserved example domain and every date is relative to "now", so the screens look current
 * whenever the data is laid down. The caller (DemoResetService) has already emptied the tables; this class only
 * inserts, and needs the template table to hold the standard templates it refers to by id.
 */
final class DemoSeeder
{
    public const PLACEHOLDER_HOST = 'smtp.demo.invalid';

    private const FIRST_NAMES = [
        'Alex', 'Maya', 'Noah', 'Lena', 'Omar', 'Priya', 'Lucas', 'Sofia', 'Ravi', 'Chloe',
        'Daniel', 'Aisha', 'Mateo', 'Hana', 'Ethan', 'Nora', 'Kenji', 'Isla', 'Tariq', 'Elena',
    ];

    private const LAST_NAMES = [
        'Carter', 'Nguyen', 'Silva', 'Haddad', 'Kowalski', 'Tanaka', 'Moreau', 'Okafor', 'Larsen', 'Rossi',
    ];

    private const DOMAINS = ['example.com', 'example.org', 'example.net'];

    private const CONTACT_COUNT = 60;

    /** @var list<array{name: string, template: string, daysAgo: int, recipients: int}> */
    private const CAMPAIGNS = [
        ['name' => 'Welcome to the community', 'template' => 'welcome_onboarding', 'daysAgo' => 21, 'recipients' => 38],
        ['name' => 'Spring product launch', 'template' => 'product_launch', 'daysAgo' => 14, 'recipients' => 46],
        ['name' => 'Weekly digest #12', 'template' => 'weekly_digest', 'daysAgo' => 7, 'recipients' => 44],
        ['name' => 'Monthly highlights', 'template' => 'monthly_roundup', 'daysAgo' => 2, 'recipients' => 48],
    ];

    /**
     * @return array{profileId: int, groupIds: array<string,int>, contactIds: list<int>}
     */
    public static function seed(PDO $pdo): array
    {
        $profileId = self::seedProfile($pdo);
        $groupIds = self::seedGroups($pdo);
        $contactIds = self::seedContacts($pdo, $groupIds);
        $templates = self::availableTemplates($pdo);

        $activeIds = array_slice($contactIds, 0, 52); // the first 52 contacts are the active ones
        $campaignIndex = 0;
        foreach (self::CAMPAIGNS as $campaign) {
            $templateId = in_array($campaign['template'], $templates['ids'], true) ? $campaign['template'] : $templates['fallback'];
            self::seedFinishedCampaign($pdo, $profileId, $campaign, $templateId, $templates['names'][$templateId] ?? $templateId, $activeIds, $campaignIndex);
            $campaignIndex++;
        }

        self::seedDraftCampaign($pdo, $profileId, $templates);
        self::seedSchedule($pdo, $profileId, $templates);
        self::seedAutoresponder($pdo, $profileId, $templates);
        self::seedPosts($pdo);
        self::seedSignupPage($pdo, $groupIds);
        self::seedAutomationRules($pdo, $groupIds, $activeIds);

        return ['profileId' => $profileId, 'groupIds' => $groupIds, 'contactIds' => $contactIds];
    }

    private static function seedProfile(PDO $pdo): int
    {
        $stmt = $pdo->prepare(
            "INSERT INTO cm_smtp_profiles (label, provider_type, sender_mode, host, port, secure, username, password_enc, from_name, from_email, rate_limit_sec, is_default)
             VALUES ('Demo sender (messages are simulated)', 'custom', 'friendly_from', :host, 587, 'tls', '', NULL, 'Demo Team', 'hello@example.com', 0, 1)",
        );
        $stmt->execute(['host' => self::PLACEHOLDER_HOST]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * @return array<string,int> group name => id
     */
    private static function seedGroups(PDO $pdo): array
    {
        $ids = [];
        $stmt = $pdo->prepare('INSERT INTO cm_groups (name, is_default) VALUES (:name, :is_default)');
        foreach (['General' => 1, 'Newsletter subscribers' => 0, 'Customers' => 0] as $name => $isDefault) {
            $stmt->execute(['name' => $name, 'is_default' => $isDefault]);
            $ids[$name] = (int) $pdo->lastInsertId();
        }

        return $ids;
    }

    /**
     * @param array<string,int> $groupIds
     *
     * @return list<int>
     */
    private static function seedContacts(PDO $pdo, array $groupIds): array
    {
        $insert = $pdo->prepare(
            'INSERT INTO cm_contacts (email, name, tags, status, suppressed_reason, consent_source, consent_at, confirmed_at, confirm_token, confirm_token_expires_at, unsubscribe_token, created_at)
             VALUES (:email, :name, :tags, :status, :reason, :source, NOW() - INTERVAL :age DAY, :confirmed, :confirm_token, :confirm_expires, :unsubscribe_token, NOW() - INTERVAL :age2 DAY)',
        );
        $member = $pdo->prepare('INSERT INTO cm_contact_groups (contact_id, group_id) VALUES (:contact, :group)');

        $ids = [];
        for ($i = 0; $i < self::CONTACT_COUNT; $i++) {
            $first = self::FIRST_NAMES[$i % count(self::FIRST_NAMES)];
            $last = self::LAST_NAMES[intdiv($i, count(self::FIRST_NAMES)) + ($i % 3)];
            $email = strtolower($first . '.' . $last . ($i >= 30 ? (string) $i : '') . '@' . self::DOMAINS[$i % count(self::DOMAINS)]);

            $status = ContactStatus::ACTIVE;
            $reason = null;
            if ($i >= 56) {
                $status = ContactStatus::PENDING;
            } elseif ($i >= 54) {
                $status = ContactStatus::UNSUBSCRIBED;
            } elseif ($i >= 52) {
                $status = ContactStatus::SUPPRESSED;
                $reason = 'Mailbox does not exist (sample data)';
            }

            $tags = $i % 3 === 0 ? ['customer'] : ($i % 3 === 1 ? ['newsletter'] : ['newsletter', 'trial']);
            // Unconfirmed sign-ups older than a month are pruned by the worker, so the pending ones are recent.
            $age = $status === ContactStatus::PENDING ? 1 + ($i % 3) : 60 - intdiv($i, 2);

            $insert->execute([
                'email' => $email,
                'name' => $first . ' ' . $last,
                'tags' => Json::encode($tags),
                'status' => $status,
                'reason' => $reason,
                'source' => $status === ContactStatus::PENDING ? 'signup_form' : 'import',
                'age' => $age,
                'confirmed' => $status === ContactStatus::PENDING ? null : gmdate('Y-m-d H:i:s', time() - $age * 86400),
                'confirm_token' => $status === ContactStatus::PENDING ? Uuid::v4() : null,
                'confirm_expires' => $status === ContactStatus::PENDING ? gmdate('Y-m-d H:i:s', time() + 7 * 86400) : null,
                'unsubscribe_token' => Uuid::v4(),
                'age2' => $age,
            ]);
            $contactId = (int) $pdo->lastInsertId();
            $ids[] = $contactId;

            $member->execute(['contact' => $contactId, 'group' => $groupIds['General']]);
            if (in_array('newsletter', $tags, true)) {
                $member->execute(['contact' => $contactId, 'group' => $groupIds['Newsletter subscribers']]);
            }
            if (in_array('customer', $tags, true)) {
                $member->execute(['contact' => $contactId, 'group' => $groupIds['Customers']]);
            }
        }

        return $ids;
    }

    /**
     * @return array{ids: list<string>, names: array<string,string>, fallback: string}
     */
    private static function availableTemplates(PDO $pdo): array
    {
        $rows = $pdo->query('SELECT id, name FROM cm_email_templates ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $ids = [];
        $names = [];
        foreach ($rows as $row) {
            $ids[] = (string) $row['id'];
            $names[(string) $row['id']] = (string) $row['name'];
        }

        if ($ids === []) {
            throw new \RuntimeException('The demo data needs at least one email template.');
        }

        return ['ids' => $ids, 'names' => $names, 'fallback' => in_array('welcome_onboarding', $ids, true) ? 'welcome_onboarding' : $ids[0]];
    }

    /**
     * @param array{name: string, template: string, daysAgo: int, recipients: int} $campaign
     * @param list<int> $contactIds
     */
    private static function seedFinishedCampaign(PDO $pdo, int $profileId, array $campaign, string $templateId, string $templateLabel, array $contactIds, int $index): void
    {
        $recipients = array_slice($contactIds, 0, min($campaign['recipients'], 52));
        $failedTarget = $index === 1 ? 2 : 0;
        $sentCount = count($recipients) - $failedTarget;
        $subject = $campaign['name'];
        $base = $campaign['daysAgo'] * 86400;
        $abTestJson = null;
        if ($index === 0) {
            $abTestJson = Json::encode([
                'enabled' => true,
                'variant_a_subject' => 'Welcome to the Platform: Quick Setup Inside',
                'variant_b_subject' => 'Get Up and Running in 3 Minutes Flat',
                'sample_percentage' => 40,
                'wait_hours' => 2,
                'winning_metric' => 'open_rate',
                'status' => 'completed',
                'winner_variant' => 'B',
                'winning_subject' => 'Get Up and Running in 3 Minutes Flat',
                'selected_by' => 'auto',
                'sample_a_count' => 10,
                'sample_b_count' => 10,
                'remainder_count' => count($recipients) - 20,
                'test_started_at' => gmdate('c', time() - $base),
                'evaluate_after' => gmdate('c', time() - $base + 7200),
                'winner_selected_at' => gmdate('c', time() - $base + 7200),
            ]);
        }

        $insert = $pdo->prepare(
            "INSERT INTO cm_campaigns (name, template_id, template_label, smtp_profile_id, recipient_count, sent_count, failed_count, status, queueing_done, origin, ab_test, created_at, sent_at, completed_at)
             VALUES (:name, :template_id, :template_label, :profile, :recipients, :sent, :failed, 'completed', 1, 'manual', :ab_test,
                     NOW() - INTERVAL :created SECOND, NOW() - INTERVAL :sent_at SECOND, NOW() - INTERVAL :completed SECOND)",
        );
        $insert->execute([
            'name' => $campaign['name'],
            'template_id' => $templateId,
            'template_label' => $templateLabel,
            'profile' => $profileId,
            'recipients' => count($recipients),
            'sent' => $sentCount,
            'failed' => $failedTarget,
            'ab_test' => $abTestJson,
            'created' => $base + 1800,
            'sent_at' => $base,
            'completed' => $base - 240,
        ]);
        $campaignId = (int) $pdo->lastInsertId();

        $emailOf = $pdo->prepare('SELECT email FROM cm_contacts WHERE id = :id');
        $queue = $pdo->prepare(
            "INSERT INTO cm_email_queue (campaign_id, contact_id, smtp_profile_id, to_email, subject, html_body, status, ab_variant, error_message, processed_at, created_at)
             VALUES (:campaign, :contact, :profile, :to, :subject, :body, :status, :ab_variant, :error, NOW() - INTERVAL :processed SECOND, NOW() - INTERVAL :created SECOND)",
        );
        $log = $pdo->prepare(
            'INSERT INTO cm_email_logs (campaign_id, contact_id, template_id, subject, ab_variant, sent_at, failed_reason)
             VALUES (:campaign, :contact, :template, :subject, :ab_variant, NOW() - INTERVAL :sent SECOND, :failed)',
        );
        $engage = $pdo->prepare('UPDATE cm_email_logs SET opened_at = NOW() - INTERVAL :opened SECOND, clicked_at = IF(:clicked = 1, NOW() - INTERVAL :clicked_at SECOND, NULL) WHERE id = :id');

        foreach ($recipients as $position => $contactId) {
            $emailOf->execute(['id' => $contactId]);
            $email = (string) $emailOf->fetchColumn();
            $failed = $position >= count($recipients) - $failedTarget;
            $sentAgo = $base - $position * 3;

            $itemSubject = $subject;
            $itemVariant = null;
            if ($index === 0) {
                if ($position < 10) {
                    $itemVariant = 'A';
                    $itemSubject = 'Welcome to the Platform: Quick Setup Inside';
                } elseif ($position < 20) {
                    $itemVariant = 'B';
                    $itemSubject = 'Get Up and Running in 3 Minutes Flat';
                } else {
                    $itemVariant = 'winner';
                    $itemSubject = 'Get Up and Running in 3 Minutes Flat';
                }
            }

            $queue->execute([
                'campaign' => $campaignId,
                'contact' => $contactId,
                'profile' => $profileId,
                'to' => $email,
                'subject' => $itemSubject,
                'body' => '<p>Sample message</p>',
                'status' => $failed ? 'failed' : 'sent',
                'ab_variant' => $itemVariant,
                'error' => $failed ? 'Mailbox unavailable (sample data)' : null,
                'processed' => $sentAgo,
                'created' => $base + 600,
            ]);
            $log->execute([
                'campaign' => $campaignId,
                'contact' => $contactId,
                'template' => $templateId,
                'subject' => $itemSubject,
                'ab_variant' => $itemVariant,
                'sent' => $sentAgo,
                'failed' => $failed ? 'Mailbox unavailable (sample data)' : null,
            ]);
            $logId = (int) $pdo->lastInsertId();

            if ($failed) {
                continue;
            }

            $outcome = DemoEngagement::outcomeFor($logId);
            if ($outcome['opened']) {
                $delay = 300 + (crc32('demo-open:' . $logId) % 30000);
                $engage->execute([
                    'opened' => max(0, $sentAgo - $delay),
                    'clicked' => $outcome['clicked'] ? 1 : 0,
                    'clicked_at' => max(0, $sentAgo - $delay - 90),
                    'id' => $logId,
                ]);
            }
        }
    }

    /**
     * @param array{ids: list<string>, names: array<string,string>, fallback: string} $templates
     */
    private static function seedDraftCampaign(PDO $pdo, int $profileId, array $templates): void
    {
        $templateId = in_array('promotional_sale', $templates['ids'], true) ? 'promotional_sale' : $templates['fallback'];
        $stmt = $pdo->prepare(
            "INSERT INTO cm_campaigns (name, template_id, template_label, smtp_profile_id, recipient_count, status, queueing_done, origin)
             VALUES ('Autumn promotion (draft)', :template, :label, :profile, 0, 'draft', 1, 'manual')",
        );
        $stmt->execute(['template' => $templateId, 'label' => $templates['names'][$templateId] ?? $templateId, 'profile' => $profileId]);
    }

    /**
     * @param array{ids: list<string>, names: array<string,string>, fallback: string} $templates
     */
    private static function seedSchedule(PDO $pdo, int $profileId, array $templates): void
    {
        $templateId = in_array('weekly_digest', $templates['ids'], true) ? 'weekly_digest' : $templates['fallback'];
        $schedule = [
            'enabled' => 1,
            'frequency' => 'daily',
            'send_time' => '09:00',
            'timezone' => 'UTC',
        ];
        $next = ProHooks::computeNextRun($schedule);

        $stmt = $pdo->prepare(
            "INSERT INTO cm_schedules (type, content_source, name, enabled, template_id, smtp_profile_id, frequency, send_time, timezone, next_run_at)
             VALUES ('newsletter', 'template', 'Daily digest', 1, :template, :profile, 'daily', '09:00', 'UTC', :next)",
        );
        $stmt->execute([
            'template' => $templateId,
            'profile' => $profileId,
            'next' => $next?->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @param array{ids: list<string>, names: array<string,string>, fallback: string} $templates
     */
    private static function seedAutoresponder(PDO $pdo, int $profileId, array $templates): void
    {
        $tplWelcome = in_array('welcome_onboarding', $templates['ids'], true) ? 'welcome_onboarding' : $templates['fallback'];
        $tplDigest = in_array('weekly_digest', $templates['ids'], true) ? 'weekly_digest' : $templates['fallback'];
        $tplPromo = in_array('promotional_sale', $templates['ids'], true) ? 'promotional_sale' : $templates['fallback'];

        // Multi-step onboarding drip sequence
        $stmt = $pdo->prepare(
            'INSERT INTO cm_autoresponders (name, trigger_type, trigger_tag, template_id, smtp_profile_id, enabled, sent_count)
             VALUES ("Customer Onboarding Drip", "tag", "welcome", :template, :profile, 1, 28)'
        );
        $stmt->execute(['template' => $tplWelcome, 'profile' => $profileId]);
        $ruleId = (int) $pdo->lastInsertId();

        $stepStmt = $pdo->prepare(
            'INSERT INTO cm_autoresponder_steps (autoresponder_id, step_order, template_id, delay_value, delay_unit, sent_count)
             VALUES (:rule_id, :order, :template, :delay, :unit, :sent)'
        );
        $stepStmt->execute(['rule_id' => $ruleId, 'order' => 1, 'template' => $tplWelcome, 'delay' => 0, 'unit' => 'minutes', 'sent' => 18]);
        $stepStmt->execute(['rule_id' => $ruleId, 'order' => 2, 'template' => $tplDigest, 'delay' => 2, 'unit' => 'days', 'sent' => 7]);
        $stepStmt->execute(['rule_id' => $ruleId, 'order' => 3, 'template' => $tplPromo, 'delay' => 5, 'unit' => 'days', 'sent' => 3]);
    }

    private static function seedPosts(PDO $pdo): void
    {
        $stmt = $pdo->prepare(
            "INSERT INTO cm_posts (title, subtitle, body_md, status, ready_at, created_at)
             VALUES (:title, :subtitle, :body, :status, :ready, NOW() - INTERVAL :age DAY)",
        );
        $stmt->execute([
            'title' => 'What we shipped this month',
            'subtitle' => 'A short tour of the latest improvements',
            'body' => "## Highlights\n\n- Faster campaign reports\n- Cleaner contact imports\n- New starter templates\n\nThanks for reading.",
            'status' => 'ready',
            'ready' => gmdate('Y-m-d H:i:s', time() - 3 * 86400),
            'age' => 5,
        ]);
        $stmt->execute([
            'title' => 'Draft: planning the next quarter',
            'subtitle' => 'Notes in progress',
            'body' => "## Ideas\n\nWrite about the roadmap, customer stories and tips for better subject lines.",
            'status' => 'draft',
            'ready' => null,
            'age' => 1,
        ]);
    }

    /**
     * @param array<string,int> $groupIds
     */
    private static function seedSignupPage(PDO $pdo, array $groupIds): void
    {
        $stmt = $pdo->prepare(
            "INSERT INTO cm_signup_pages (slug, title, description, show_name, consent_text, tags, group_ids, double_opt_in, enabled, status)
             VALUES ('newsletter', 'Join our newsletter', 'Monthly news, tips and product updates. Unsubscribe at any time.', 1,
                     'I agree to receive the newsletter by email.', :tags, :groups, 1, 0, 'draft')",
        );
        $stmt->execute([
            'tags' => Json::encode(['newsletter']),
            'groups' => Json::encode([$groupIds['Newsletter subscribers']]),
        ]);
    }

    /**
     * @param array<string,int> $groupIds
     * @param list<int> $activeContactIds
     */
    private static function seedAutomationRules(PDO $pdo, array $groupIds, array $activeContactIds): void
    {
        $newsletterGid = $groupIds['Newsletter subscribers'] ?? 1;
        $customerGid = $groupIds['Customers'] ?? $newsletterGid;

        $insRule = $pdo->prepare(
            'INSERT INTO cm_automation_rules (
                name, description, trigger_event, trigger_config, condition_match, conditions, actions,
                once_per_contact, is_active, execution_count, last_triggered_at, created_at, updated_at
             ) VALUES (
                :name, :description, :trigger_event, :trigger_config, :condition_match, :conditions, :actions,
                :once_per_contact, 1, :execution_count, NOW() - INTERVAL 2 HOUR, NOW() - INTERVAL 14 DAY, NOW()
             )'
        );

        // Rule 1: Customer Handover
        $insRule->execute([
            'name' => 'Customer Handover (Clear Lead Sequences)',
            'description' => 'Automatically clears leads group and stops cold drip emails once a contact purchases.',
            'trigger_event' => 'contact.group_added',
            'trigger_config' => Json::encode(['group_id' => $customerGid]),
            'condition_match' => 'all',
            'conditions' => Json::encode([]),
            'actions' => Json::encode([
                ['type' => 'remove_from_group', 'group_id' => $newsletterGid],
                ['type' => 'add_tag', 'tag' => 'customer'],
                ['type' => 'cancel_sequences'],
            ]),
            'once_per_contact' => 1,
            'execution_count' => 14,
        ]);
        $rule1Id = (int) $pdo->lastInsertId();

        // Rule 2: Click Scorer
        $insRule->execute([
            'name' => 'Track High-Intent Pricing Clicks',
            'description' => 'Identify hot prospects visiting pricing links and tag them for priority outreach.',
            'trigger_event' => 'campaign.link_clicked',
            'trigger_config' => Json::encode([
                'campaign_id' => 0,
                'url_match' => 'contains',
                'url_pattern' => 'pricing',
            ]),
            'condition_match' => 'all',
            'conditions' => Json::encode([
                ['type' => 'lacks_tag', 'tag' => 'customer'],
            ]),
            'actions' => Json::encode([
                ['type' => 'add_tag', 'tag' => 'high-intent'],
                ['type' => 'trigger_webhook', 'webhook_note' => 'Visited pricing page'],
            ]),
            'once_per_contact' => 1,
            'execution_count' => 8,
        ]);
        $rule2Id = (int) $pdo->lastInsertId();

        // Seed sample logs
        if (!empty($activeContactIds)) {
            $sampleContactId = $activeContactIds[0];
            $insLog = $pdo->prepare(
                'INSERT INTO cm_automation_rule_logs (
                    rule_id, contact_id, trigger_event, trigger_meta, actions_taken, status, error_message, created_at
                 ) VALUES (
                    :rule_id, :contact_id, :trigger_event, :trigger_meta, :actions_taken, "success", NULL, NOW() - INTERVAL 2 HOUR
                 )'
            );
            $insLog->execute([
                'rule_id' => $rule1Id,
                'contact_id' => $sampleContactId,
                'trigger_event' => 'contact.group_added',
                'trigger_meta' => Json::encode(['group_id' => $customerGid]),
                'actions_taken' => Json::encode([
                    ['type' => 'remove_from_group', 'group_id' => $newsletterGid],
                    ['type' => 'add_tag', 'tag' => 'customer'],
                    ['type' => 'cancel_sequences', 'cancelled_count' => 1],
                ]),
            ]);
        }
    }
}
