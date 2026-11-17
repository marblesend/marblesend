<?php

declare(strict_types=1);

namespace App\Lib;

use PDO;
use RuntimeException;

/**
 * PDO singleton with a LAZY connection: configure() just stores credentials,
 * pdo() connects on first real use. This matters because bootstrap.php runs
 * on every request — including public/migrate-web.php requests that happen
 * BEFORE app/config/config.php (and therefore the database) exists. If this
 * class connected eagerly, every pre-install request would fatal.
 *
 * Two empirically-confirmed PDO_MySQL gotchas under this project's settings
 * (EMULATE_PREPARES=false — real native prepares), both easy to reintroduce:
 *  - A named placeholder CANNOT appear twice in one query (e.g.
 *    "email LIKE :x OR name LIKE :x") — throws "Invalid parameter number".
 *    Use two distinct placeholder names bound to the same value instead.
 *  - See Db::transaction()'s own docblock for the lastInsertId()-after-
 *    commit() gotcha.
 */
final class Db
{
    private static ?PDO $pdo = null;

    /** @var array<string,mixed>|null */
    private static ?array $config = null;

    /**
     * @param array<string,mixed> $config
     */
    public static function configure(array $config): void
    {
        self::$config = $config;
        self::$pdo = null;
    }

    public static function pdo(): PDO
    {
        return self::$pdo ??= self::newConnection();
    }

    /**
     * A separate connection with the shared one's settings. For the few jobs that must not depend on the state of the
     * shared connection: it can be left unusable by an earlier statement ("Cannot execute queries while other
     * unbuffered queries are active"), which is exactly when a failure still has to be written down.
     */
    public static function newConnection(): PDO
    {
        if (self::$config === null) {
            throw new RuntimeException('Db::configure() must be called before Db::pdo().');
        }

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            self::$config['DB_HOST'],
            self::$config['DB_NAME'],
        );

        return new PDO($dsn, (string) self::$config['DB_USER'], (string) self::$config['DB_PASS'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    public static function isConfigured(): bool
    {
        return self::$config !== null;
    }

    /**
     * Test-only: drop the cached connection/config so tests can reconfigure
     * against a fresh DSN without leaking state between test cases.
     */
    public static function reset(): void
    {
        self::$pdo = null;
        self::$config = null;
    }

    /**
     * IMPORTANT: if $fn inserts a row and the caller needs its id, call
     * `$pdo->lastInsertId()` INSIDE $fn (and return it) — NOT after
     * transaction() returns. Empirically confirmed on this PDO_MySQL setup:
     * `lastInsertId()` reads back correctly immediately after the INSERT,
     * but returns '0' once called after `$pdo->commit()` has run (the
     * client-side insert-id tracking doesn't survive the COMMIT statement
     * that follows it on the same connection).
     *
     * @template T
     * @param callable(PDO): T $fn
     * @return T
     */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();

        try {
            $result = $fn($pdo);
            $pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            $pdo->rollBack();

            throw $e;
        }
    }
}
