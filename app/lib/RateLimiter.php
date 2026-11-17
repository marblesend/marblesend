<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Rate-limit storage on cm_rate_limits. Two shapes share the table:
 *  - hit(): atomic fixed-window counter (single upsert, no read-modify-write
 *    race between concurrent requests).
 *  - getState()/putState(): small JSON state for callers that keep their own
 *    logic (login throttle in Auth).
 * Every row has an expiry; purgeExpired() runs from worker housekeeping so the
 * table cannot grow without bound.
 */
final class RateLimiter
{
    /**
     * Records one hit and returns true while the caller is still within
     * $limit hits per $windowSec.
     */
    public static function hit(string $key, int $limit, int $windowSec): bool
    {
        $pdo = Db::pdo();
        $now = time();

        // Assignments are evaluated left to right: window_start must be
        // updated last, hits/expires_at compare against its OLD value.
        $pdo->prepare(
            'INSERT INTO cm_rate_limits (rl_key, hits, window_start, expires_at)
             VALUES (:key, 1, :now_i, :exp_i)
             ON DUPLICATE KEY UPDATE
                hits = IF(window_start <= :cut_a, 1, hits + 1),
                expires_at = IF(window_start <= :cut_b, :exp_u, expires_at),
                window_start = IF(window_start <= :cut_c, :now_u, window_start)',
        )->execute([
            'key' => $key,
            'now_i' => $now,
            'exp_i' => $now + $windowSec,
            'cut_a' => $now - $windowSec,
            'cut_b' => $now - $windowSec,
            'cut_c' => $now - $windowSec,
            'exp_u' => $now + $windowSec,
            'now_u' => $now,
        ]);

        $stmt = $pdo->prepare('SELECT hits FROM cm_rate_limits WHERE rl_key = :key');
        $stmt->execute(['key' => $key]);

        return (int) $stmt->fetchColumn() <= $limit;
    }

    /**
     * True when $key already reached $limit hits inside its current window. Reads only: it does not count a hit.
     */
    public static function isExceeded(string $key, int $limit, int $windowSec): bool
    {
        $stmt = Db::pdo()->prepare('SELECT hits, window_start FROM cm_rate_limits WHERE rl_key = :key');
        $stmt->execute(['key' => $key]);
        $row = $stmt->fetch();

        return $row !== false && (int) $row['window_start'] > time() - $windowSec && (int) $row['hits'] >= $limit;
    }

    /**
     * @return array<string,mixed>
     */
    public static function getState(string $key): array
    {
        try {
            $stmt = Db::pdo()->prepare('SELECT state FROM cm_rate_limits WHERE rl_key = :key AND expires_at > :now');
            $stmt->execute(['key' => $key, 'now' => time()]);
            $raw = $stmt->fetchColumn();

            if (!is_string($raw) || $raw === '') {
                return [];
            }

            $decoded = Json::decode($raw);

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param array<string,mixed> $state
     */
    public static function putState(string $key, array $state, int $ttlSec): void
    {
        $now = time();
        Db::pdo()->prepare(
            'INSERT INTO cm_rate_limits (rl_key, hits, window_start, state, expires_at)
             VALUES (:key, 0, :now, :state_i, :exp_i)
             ON DUPLICATE KEY UPDATE state = :state_u, expires_at = :exp_u',
        )->execute([
            'key' => $key,
            'now' => $now,
            'state_i' => Json::encode($state),
            'exp_i' => $now + $ttlSec,
            'state_u' => Json::encode($state),
            'exp_u' => $now + $ttlSec,
        ]);
    }

    public static function clear(string $key): void
    {
        Db::pdo()->prepare('DELETE FROM cm_rate_limits WHERE rl_key = :key')->execute(['key' => $key]);
    }

    public static function purgeExpired(int $limit = 1000): int
    {
        $stmt = Db::pdo()->prepare('DELETE FROM cm_rate_limits WHERE expires_at < :now LIMIT ' . max(1, $limit));
        $stmt->execute(['now' => time()]);

        return $stmt->rowCount();
    }
}
