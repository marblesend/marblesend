<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Db;

/**
 * Sample open and click figures for a demo that sends nothing. A real recipient's mail client loads the tracking
 * pixel; in demo mode no mail leaves, so the same first-touch columns on cm_email_logs are filled here instead.
 * The result depends only on the log id, so a repeated run gives the same numbers and the reports stay plausible.
 */
final class DemoEngagement
{
    /** Share of delivered messages that count as opened, in percent. */
    public const OPEN_PERCENT = 42;

    /** Share of opened messages that also count as clicked, in percent. */
    public const CLICK_OF_OPENED_PERCENT = 20;

    /**
     * @return array{opened: bool, clicked: bool}
     */
    public static function outcomeFor(int $logId): array
    {
        $hash = crc32('demo-engagement:' . $logId);
        $opened = ($hash % 100) < self::OPEN_PERCENT;
        $clicked = $opened && ((($hash >> 8) & 0xFFFF) % 100) < self::CLICK_OF_OPENED_PERCENT;

        return ['opened' => $opened, 'clicked' => $clicked];
    }

    public static function recordDelivery(int $logId): void
    {
        if ($logId <= 0) {
            return;
        }

        $outcome = self::outcomeFor($logId);
        if (!$outcome['opened']) {
            return;
        }

        $stmt = Db::pdo()->prepare(
            'UPDATE cm_email_logs
             SET opened_at = COALESCE(opened_at, NOW()), clicked_at = CASE WHEN :clicked = 1 THEN COALESCE(clicked_at, NOW()) ELSE clicked_at END
             WHERE id = :id',
        );
        $stmt->execute(['clicked' => $outcome['clicked'] ? 1 : 0, 'id' => $logId]);
    }
}
