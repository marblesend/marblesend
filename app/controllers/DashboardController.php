<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Db;
use App\Lib\Edition;
use App\Lib\Json;
use App\Lib\Url;

final class DashboardController
{
    /**
     * GET /dashboard.
     *
     * @param array<string,string> $params
     */
    public function index(array $params): void
    {
        $this->renderView('dashboard', 'dashboard.title');
    }

    /**
     * GET /api/dashboard/stats — aggregates existing data for the dashboard.
     *
     * @param array<string,string> $params
     */
    public function stats(array $params): void
    {
        $pdo = Db::pdo();
        $period = isset($_GET['period']) ? (string) $_GET['period'] : '30d';
        if (!in_array($period, ['7d', '30d', '90d', 'ytd'], true)) {
            $period = '30d';
        }

        $monthStart = gmdate('Y-m-01 00:00:00');

        // 1. Total audience & contact breakdown
        $activeContacts = (int) $pdo->query("SELECT COUNT(*) FROM cm_contacts WHERE status = 'active'")->fetchColumn();
        $totalContacts = (int) $pdo->query('SELECT COUNT(*) FROM cm_contacts')->fetchColumn();
        $unsubscribedContacts = (int) $pdo->query("SELECT COUNT(*) FROM cm_contacts WHERE status = 'unsubscribed'")->fetchColumn();
        $suppressedContacts = (int) $pdo->query("SELECT COUNT(*) FROM cm_contacts WHERE status = 'suppressed'")->fetchColumn();

        // 2. Email performance stats (from cm_email_logs & cm_campaigns)
        $totalSent = (int) $pdo->query('SELECT COUNT(*) FROM cm_email_logs')->fetchColumn();
        if ($totalSent === 0) {
            $totalSent = (int) $pdo->query('SELECT COALESCE(SUM(sent_count), 0) FROM cm_campaigns')->fetchColumn();
        }

        $sentMonthStmt = $pdo->prepare('SELECT COUNT(*) FROM cm_email_logs WHERE sent_at >= :start');
        $sentMonthStmt->execute(['start' => $monthStart]);
        $sentThisMonth = (int) $sentMonthStmt->fetchColumn();
        if ($sentThisMonth === 0 && $totalSent > 0) {
            $sentMonthCampaignStmt = $pdo->prepare("SELECT COALESCE(SUM(sent_count), 0) FROM cm_campaigns WHERE sent_at >= :start");
            $sentMonthCampaignStmt->execute(['start' => $monthStart]);
            $sentThisMonth = (int) $sentMonthCampaignStmt->fetchColumn();
        }

        $totalOpened = (int) $pdo->query('SELECT COUNT(DISTINCT contact_id) FROM cm_email_logs WHERE opened_at IS NOT NULL')->fetchColumn();
        $totalClicked = (int) $pdo->query('SELECT COUNT(DISTINCT contact_id) FROM cm_email_logs WHERE clicked_at IS NOT NULL')->fetchColumn();

        $openRate = $totalSent > 0 ? round(($totalOpened / $totalSent) * 100, 1) : 0.0;
        $clickRate = $totalSent > 0 ? round(($totalClicked / $totalSent) * 100, 1) : 0.0;
        $unsubRate = $totalContacts > 0 ? round(($unsubscribedContacts / $totalContacts) * 100, 1) : 0.0;

        // 3. Completed campaigns sent this calendar month (UTC)
        $monthStmt = $pdo->prepare("SELECT COUNT(*) FROM cm_campaigns WHERE status = 'completed' AND sent_at >= :start");
        $monthStmt->execute(['start' => $monthStart]);
        $campaignsThisMonth = (int) $monthStmt->fetchColumn();
        $totalCampaigns = (int) $pdo->query('SELECT COUNT(*) FROM cm_campaigns')->fetchColumn();

        // 4. Next schedule run (safe check if cm_schedules exists, otherwise null)
        $nextSchedule = null;
        $hasSchedulesTable = (int) $pdo->query(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cm_schedules'",
        )->fetchColumn() > 0;

        if ($hasSchedulesTable) {
            $schedStmt = $pdo->query('SELECT id, name, next_run_at, frequency FROM cm_schedules WHERE enabled = 1 ORDER BY next_run_at ASC LIMIT 1');
            $schedRow = $schedStmt->fetch();
            if ($schedRow !== false) {
                $nextSchedule = [
                    'id' => (int) $schedRow['id'],
                    'name' => (string) $schedRow['name'],
                    'next_run_at' => (string) $schedRow['next_run_at'],
                    'frequency' => (string) $schedRow['frequency'],
                ];
            }
        }

        // 5. Worker status & heartbeat
        $lastRunStmt = $pdo->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'worker_last_run'");
        $lastRunStmt->execute();
        $lastRunRaw = $lastRunStmt->fetchColumn();
        $workerActive = false;
        $workerLastRun = null;

        if ($lastRunRaw !== false && $lastRunRaw !== null) {
            $decoded = Json::decode((string) $lastRunRaw);
            if (is_array($decoded) && isset($decoded['at'])) {
                $workerLastRun = (string) $decoded['at'];
                $workerActive = (time() - strtotime($workerLastRun)) <= 300;
            }
        }

        // 6. Deliverability status
        $activeSmtpCount = (int) $pdo->query('SELECT COUNT(*) FROM cm_smtp_profiles')->fetchColumn();
        $hasDefaultSmtp = (int) $pdo->query('SELECT COUNT(*) FROM cm_smtp_profiles WHERE is_default = 1')->fetchColumn() > 0;

        // 7. Recent activity (last 5 campaigns with open/click counts)
        $recentStmt = $pdo->query(
            'SELECT c.id, c.name, c.status, c.recipient_count, c.sent_count, c.failed_count, c.origin, c.created_at, c.sent_at,
                    (SELECT COUNT(DISTINCT l.contact_id) FROM cm_email_logs l WHERE l.campaign_id = c.id AND l.opened_at IS NOT NULL) AS opened_count,
                    (SELECT COUNT(DISTINCT l.contact_id) FROM cm_email_logs l WHERE l.campaign_id = c.id AND l.clicked_at IS NOT NULL) AS clicked_count
             FROM cm_campaigns c
             ORDER BY c.id DESC LIMIT 5',
        );
        $recentCampaigns = $recentStmt->fetchAll();

        foreach ($recentCampaigns as &$c) {
            $c['id'] = (int) $c['id'];
            $c['recipient_count'] = (int) $c['recipient_count'];
            $c['sent_count'] = (int) $c['sent_count'];
            $c['failed_count'] = (int) $c['failed_count'];
            $c['opened_count'] = (int) ($c['opened_count'] ?? 0);
            $c['clicked_count'] = (int) ($c['clicked_count'] ?? 0);
            $c['open_rate'] = $c['sent_count'] > 0 ? round(($c['opened_count'] / $c['sent_count']) * 100, 1) : 0.0;
            $c['click_rate'] = $c['sent_count'] > 0 ? round(($c['clicked_count'] / $c['sent_count']) * 100, 1) : 0.0;
        }
        unset($c);

        // 8. Dynamic Activity Chart Data
        $chartData = $this->buildChartData($pdo, $period);

        self::jsonResponse([
            'active_contacts' => $activeContacts,
            'total_contacts' => $totalContacts,
            'unsubscribed_contacts' => $unsubscribedContacts,
            'suppressed_contacts' => $suppressedContacts,
            'total_sent' => $totalSent,
            'sent_this_month' => $sentThisMonth,
            'total_opened' => $totalOpened,
            'total_clicked' => $totalClicked,
            'open_rate' => $openRate,
            'click_rate' => $clickRate,
            'unsub_rate' => $unsubRate,
            'campaigns_this_month' => $campaignsThisMonth,
            'total_campaigns' => $totalCampaigns,
            'next_schedule' => $nextSchedule,
            'worker_active' => $workerActive,
            'worker_last_run' => $workerLastRun,
            'smtp_count' => $activeSmtpCount,
            'has_default_smtp' => $hasDefaultSmtp,
            'recent_campaigns' => $recentCampaigns,
            'chart' => $chartData,
        ]);
    }

    /**
     * @param array<string,mixed> $payload
     */
    private static function jsonResponse(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo Json::encode($payload);
    }

    /**
     * @return array{period: string, max_sent: int, total_sent: int, total_opened: int, points: list<array{date: string, label: string, sent: int, opened: int, clicked: int, height_pct: int}>}
     */
    private function buildChartData(\PDO $pdo, string $period): array
    {
        $points = [];
        $now = time();

        if ($period === '7d') {
            $startDate = gmdate('Y-m-d 00:00:00', strtotime('-6 days', $now));
            for ($i = 6; $i >= 0; $i--) {
                $ts = strtotime("-{$i} days", $now);
                $key = gmdate('Y-m-d', $ts);
                $points[$key] = [
                    'date' => $key,
                    'label' => gmdate('M j', $ts),
                    'sent' => 0,
                    'opened' => 0,
                    'clicked' => 0,
                    'height_pct' => 0,
                ];
            }
        } elseif ($period === '90d') {
            $startDate = gmdate('Y-m-d 00:00:00', strtotime('-12 weeks', $now));
            for ($w = 11; $w >= 0; $w--) {
                $ts = strtotime("-{$w} weeks", $now);
                $weekNum = gmdate('W', $ts);
                $key = gmdate('o-\WW', $ts);
                $points[$key] = [
                    'date' => gmdate('Y-m-d', $ts),
                    'label' => 'W' . $weekNum,
                    'sent' => 0,
                    'opened' => 0,
                    'clicked' => 0,
                    'height_pct' => 0,
                ];
            }
        } elseif ($period === 'ytd') {
            $currentYear = (int) gmdate('Y', $now);
            $currentMonth = (int) gmdate('n', $now);
            $startDate = gmdate("{$currentYear}-01-01 00:00:00");
            for ($m = 1; $m <= $currentMonth; $m++) {
                $monthStr = sprintf('%04d-%02d', $currentYear, $m);
                $ts = strtotime("{$monthStr}-01");
                $points[$monthStr] = [
                    'date' => $monthStr . '-01',
                    'label' => gmdate('M', $ts),
                    'sent' => 0,
                    'opened' => 0,
                    'clicked' => 0,
                    'height_pct' => 0,
                ];
            }
        } else {
            $startDate = gmdate('Y-m-d 00:00:00', strtotime('-29 days', $now));
            for ($i = 29; $i >= 0; $i--) {
                $ts = strtotime("-{$i} days", $now);
                $key = gmdate('Y-m-d', $ts);
                $points[$key] = [
                    'date' => $key,
                    'label' => gmdate('M j', $ts),
                    'sent' => 0,
                    'opened' => 0,
                    'clicked' => 0,
                    'height_pct' => 0,
                ];
            }
        }

        $stmt = $pdo->prepare(
            'SELECT sent_at, opened_at, clicked_at
             FROM cm_email_logs
             WHERE sent_at >= :start_date',
        );
        $stmt->execute(['start_date' => $startDate]);
        $logs = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        foreach ($logs as $row) {
            $sentTs = strtotime((string) $row['sent_at']);
            if ($period === '90d') {
                $bucketKey = gmdate('o-\WW', $sentTs);
            } elseif ($period === 'ytd') {
                $bucketKey = gmdate('Y-m', $sentTs);
            } else {
                $bucketKey = gmdate('Y-m-d', $sentTs);
            }

            if (isset($points[$bucketKey])) {
                $points[$bucketKey]['sent']++;
                if (!empty($row['opened_at'])) {
                    $points[$bucketKey]['opened']++;
                }
                if (!empty($row['clicked_at'])) {
                    $points[$bucketKey]['clicked']++;
                }
            }
        }

        $pointsList = array_values($points);
        $maxSent = 0;
        $totalSentPeriod = 0;
        $totalOpenedPeriod = 0;

        foreach ($pointsList as $p) {
            if ($p['sent'] > $maxSent) {
                $maxSent = $p['sent'];
            }
            $totalSentPeriod += $p['sent'];
            $totalOpenedPeriod += $p['opened'];
        }

        $scaleBase = max(1, $maxSent);
        foreach ($pointsList as &$p) {
            $p['height_pct'] = $p['sent'] > 0 ? max(6, (int) round(($p['sent'] / $scaleBase) * 100)) : 0;
        }
        unset($p);

        return [
            'period' => $period,
            'max_sent' => $maxSent,
            'total_sent' => $totalSentPeriod,
            'total_opened' => $totalOpenedPeriod,
            'points' => $pointsList,
        ];
    }

    /**
     * GET /campaigns — Campaign Manager.
     *
     * @param array<string,string> $params
     */
    public function campaigns(array $params): void
    {
        $this->renderView('campaigns', 'campaigns.title');
    }

    /**
     * GET /campaigns/history — Campaigns List.
     *
     * @param array<string,string> $params
     */
    public function campaignsHistory(array $params): void
    {
        $this->renderView('campaigns_history', 'campaigns.history.title', 'campaigns');
    }

    /**
     * GET /campaigns/:id/report or GET /campaigns/report — Campaign Report Analysis.
     *
     * @param array<string,string> $params
     */
    public function campaignReport(array $params): void
    {
        $campaignId = isset($params['id']) && $params['id'] !== '' ? (int) $params['id'] : 0;
        if ($campaignId === 0) {
            $pdo = Db::pdo();
            $latestId = (int) $pdo->query('SELECT id FROM cm_campaigns ORDER BY id DESC LIMIT 1')->fetchColumn();
            if ($latestId === 0) {
                // No campaigns exist yet and none was requested explicitly —
                // there is nothing to report on. Previously this fell through
                // to a hardcoded campaign id of 1, which renders a confusing
                // "Campaign 1 not found" error instead of guiding the admin
                // to create their first campaign.
                header('Location: ' . Url::to('/campaigns'));

                return;
            }
            $campaignId = $latestId;
        }
        $this->renderView('campaign_report', 'campaign_report.title', 'campaigns', ['campaignId' => $campaignId]);
    }

    /**
     * GET /contacts — Contacts Hub.
     *
     * @param array<string,string> $params
     */
    public function contacts(array $params): void
    {
        $this->renderView('contacts', 'contacts.title');
    }

    /**
     * GET /contacts/list — Contacts List.
     *
     * @param array<string,string> $params
     */
    public function contactsList(array $params): void
    {
        $this->renderView('contacts_list', 'contacts.list.title', 'contacts');
    }

    /**
     * GET /templates — Templates Manager.
     *
     * @param array<string,string> $params
     */
    public function templates(array $params): void
    {
        $this->renderView('templates', 'templates.title');
    }

    /**
     * GET /schedules — Schedules Manager.
     *
     * @param array<string,string> $params
     */
    public function schedules(array $params): void
    {
        if (!Edition::can('schedules_rss_posts')) {
            $this->renderView('pro_feature', 'schedules.title', 'schedules', ['capability' => 'schedules_rss_posts']);

            return;
        }

        $this->renderView('schedules', 'schedules.title');
    }

    /**
     * GET /schedules/list — Schedules Calendar / List.
     *
     * @param array<string,string> $params
     */
    public function schedulesList(array $params): void
    {
        if (!Edition::can('schedules_rss_posts')) {
            $this->renderView('pro_feature', 'schedules.list.title', 'schedules', ['capability' => 'schedules_rss_posts']);

            return;
        }

        $this->renderView('schedules_list', 'schedules.list.title', 'schedules');
    }

    /**
     * GET /settings — Settings.
     *
     * @param array<string,string> $params
     */
    public function settings(array $params): void
    {
        $this->renderView('settings', 'settings.title');
    }

    /**
     * GET /feedback — internal user feedback hub.
     *
     * @param array<string,string> $params
     */
    public function feedback(array $params): void
    {
        $this->renderView('feedback', 'feedback.title', 'feedback');
    }

    /**
     * @param array<string,mixed> $data
     */
    private function renderView(string $view, string $titleKey, ?string $activeNavOverride = null, array $data = []): void
    {
        $activeNav = $activeNavOverride ?? $view;
        $pageTitle = __($titleKey);
        $contentView = __DIR__ . "/../views/{$view}.php";

        // Extract passed data for the view
        extract($data, EXTR_SKIP);

        require __DIR__ . '/../views/layout.php';
    }
}
