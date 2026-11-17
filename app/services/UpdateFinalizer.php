<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Applier;
use App\Lib\Config;
use App\Lib\Db;
use App\Lib\ExposureSelfTest;
use App\Lib\Json;
use App\Lib\ReleasePackage;
use App\Lib\SecurityHeaders;
use App\Lib\Url;

/**
 * The second half of an update. Applier has replaced the files and left the site closed; this runs in a NEW request, so
 * it is executed by the new code, brings the database up to date, proves the new code actually serves, and only then
 * opens the site.
 *
 *   1. the replaced version file really is the release's (compared by bytes, never through opcache);
 *   2. opcache is reset and a separate request asks the new code which version it runs and whether it can answer;
 *   3. migrations run (idempotent, so finishing can be repeated after a cut-off);
 *   4. the same question is asked again against the migrated database;
 *   5. the journal is marked finished, the site is opened, old backups and the staging copy are cleaned up.
 *
 * Any failure takes the files back to the previous release (Applier::abort) before the site is opened again. The
 * database is NOT rolled back: migrations must keep working with the release before them, and when a failure happened
 * after migrating had begun the result says that the database may have changed.
 */
final class UpdateFinalizer
{
    public const HISTORY_KEY = 'update_history';
    private const HISTORY_LIMIT = 20;
    private const DEFAULT_KEEP_BACKUPS = 3;

    /** @var array<string,mixed> */
    private array $options;

    /**
     * @param array<string,mixed> $options test seams:
     *   health        callable(string $token):?array{status:int,version:?string}  one request to the new code, null if
     *                 the request could not be made at all
     *   migrate       callable():list<string>                                 runs the migrations, throws on failure
     *   opcache       callable():array{enabled:bool,validate_timestamps:bool}
     *   opcache_reset callable():void
     *   history       callable(array):void
     *   keep_backups  int
     */
    public function __construct(private readonly string $appRoot, private readonly string $storageDir, private readonly Applier $applier, array $options = [])
    {
        $this->options = $options;
    }

    /**
     * @param string $token the maintenance bypass token the request presented; handed on to the health requests
     *
     * @return array<string,mixed> ok, code, detail, rolled_back, database_may_have_changed, warnings, report
     */
    public function finalize(string $token): array
    {
        @set_time_limit(0);
        @ignore_user_abort(true);

        // Two requests may ask to finish at the same time (the one that applied the update and the browser). Only one may
        // run the migrations; the other is told it is busy and waits for the outcome.
        $updates = $this->storageDir . '/updates';
        $lock = is_dir($updates) ? @fopen($updates . '/.finalize.lock', 'c') : false;
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            return $this->result(false, 'busy', 'another request is finishing this update', false, false, [], null);
        }

        try {
            return $this->finalizeLocked($token);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function finalizeLocked(string $token): array
    {
        $journal = $this->applier->journal();
        $phase = $journal === null ? null : (string) $journal['phase'];
        if ($phase === 'finalized') {
            $this->applier->finalize(); // makes sure the site is open

            return $this->result(true, null, 'already finished', false, false, [], null);
        }
        if ($journal === null || $phase !== 'swapped') {
            return $this->result(false, 'not_pending', 'there is no swapped update waiting to be finished', false, false, [], null);
        }
        $to = (string) $journal['to'];
        $warnings = [];

        $mismatch = $this->versionFileMismatch($to);
        if ($mismatch !== null) {
            return $this->abort($journal, 'version_file_mismatch', $mismatch, []);
        }

        $this->resetOpcache();

        $state = $this->opcacheState();
        $first = $this->judge($this->askHealth($token), $to, $state);
        if ($first['error'] !== null) {
            return $this->abort($journal, $first['error'][0], $first['error'][1], $warnings);
        }
        if ($first['warning'] !== null) {
            $warnings[] = $first['warning'];
        }

        $this->applier->note('migrations_started');
        try {
            $applied = $this->migrate();
        } catch (\Throwable $e) {
            return $this->abort($journal, 'migration_failed', $e->getMessage(), $warnings, true);
        }
        $this->applier->note('migrations_done');
        $this->resetOpcache();

        $second = $this->judge($this->askHealth($token), $to, $state);
        if ($second['error'] !== null) {
            return $this->abort($journal, $second['error'][0], $second['error'][1], $warnings, true);
        }
        if ($second['warning'] !== null) {
            $warnings[] = $second['warning'];
        }

        $finished = $this->applier->finalize();
        if (($finished['ok'] ?? false) !== true) {
            return $this->abort($journal, 'finalize_failed', (string) ($finished['detail'] ?? ''), $warnings, true);
        }

        $this->cleanUp($journal);
        $this->recordHistory([
            'at' => gmdate('c'), 'from' => $journal['from'], 'to' => $to, 'outcome' => 'success',
            'migrations' => count($applied), 'warnings' => $warnings,
        ]);

        return $this->result(true, null, null, false, false, $warnings, ['from' => $journal['from'], 'to' => $to, 'migrations' => $applied]);
    }

    /**
     * What a health answer means. `error` stops the update, `warning` is reported and carried on.
     *
     * @param array{status:int, version:?string}|null       $answer
     * @param array{enabled:bool, validate_timestamps:bool} $opcache
     *
     * @return array{error:?array{0:string,1:string}, warning:?string}
     */
    private function judge(?array $answer, string $target, array $opcache): array
    {
        if ($answer === null) {
            // The server could not ask itself (many hosts block that). With opcache that never rechecks files the new
            // code may not be what runs, and nothing else can tell: stop. Otherwise the file check above is enough.
            if ($opcache['enabled'] && !$opcache['validate_timestamps']) {
                return ['error' => ['cannot_verify', 'the new code could not be checked and opcache may still serve the old version'], 'warning' => null];
            }

            return ['error' => null, 'warning' => 'health_request_not_possible'];
        }
        if ($answer['status'] !== 200) {
            return ['error' => ['health_failed', 'the new code answered with status ' . $answer['status']], 'warning' => null];
        }
        if ($answer['version'] !== $target) {
            return ['error' => ['stale_code', 'the server still runs version ' . (string) $answer['version'] . ' instead of ' . $target], 'warning' => null];
        }

        return ['error' => null, 'warning' => null];
    }

    /**
     * The installed version file must be byte for byte the one the release signed.
     */
    private function versionFileMismatch(string $target): ?string
    {
        $baseline = @file_get_contents($this->storageDir . '/' . Applier::BASELINE_MANIFEST);
        $manifest = is_string($baseline) ? json_decode($baseline, true) : null;
        $expected = is_array($manifest) ? ($manifest['files']['app/version.php']['sha256'] ?? null) : null;
        $actual = @hash_file('sha256', $this->appRoot . '/app/version.php');
        if (!is_string($expected) || $actual === false || !hash_equals($expected, $actual)) {
            return 'app/version.php is not the file release ' . $target . ' shipped';
        }

        return null;
    }

    /**
     * @param array<string,mixed> $journal
     * @param list<string>        $warnings
     *
     * @return array<string,mixed>
     */
    private function abort(array $journal, string $code, string $detail, array $warnings, bool $afterMigrating = false): array
    {
        $taken = $this->applier->abort($code . ': ' . $detail);
        $rolledBack = ($taken['ok'] ?? false) === true;
        $dbChanged = $afterMigrating || (bool) ($taken['database_may_have_changed'] ?? false);

        error_log(sprintf('[updater] %s -> %s failed (%s): %s; files %s', (string) $journal['from'], (string) $journal['to'], $code, $detail, $rolledBack ? 'rolled back' : 'NOT restored'));
        $this->recordHistory([
            'at' => gmdate('c'), 'from' => $journal['from'], 'to' => $journal['to'],
            'outcome' => $rolledBack ? 'rolled_back' : 'rollback_failed', 'code' => $code, 'detail' => substr($detail, 0, 300),
            'database_may_have_changed' => $dbChanged,
        ]);

        return $this->result(false, $code, $detail, $rolledBack, $dbChanged, $warnings, null);
    }

    /**
     * Keeps the newest backups (always including the one this update made) and removes the staging copy and the
     * downloaded zip, which are only useful until the update is finished. Every deletion goes through
     * ReleasePackage::removeTree() with a root that the path must be strictly inside.
     *
     * @param array<string,mixed> $journal
     */
    private function cleanUp(array $journal): void
    {
        $updates = $this->storageDir . '/updates';
        $to = (string) $journal['to'];
        if (preg_match('/^\d+\.\d+\.\d+$/', $to) === 1) {
            ReleasePackage::removeTree($updates . '/staging-' . $to, $updates);
            ReleasePackage::removeTree($updates . '/release-' . $to . '.zip', $updates);
        }

        $keep = max(1, (int) ($this->options['keep_backups'] ?? self::DEFAULT_KEEP_BACKUPS));
        $current = basename((string) ($journal['backup'] ?? ''));
        $found = [];
        foreach (glob($this->storageDir . '/backup-*', GLOB_ONLYDIR) ?: [] as $dir) {
            if (preg_match('/^backup-\d+\.\d+\.\d+-(\d{14})$/', basename($dir), $m) === 1 && !is_link($dir)) {
                $found[basename($dir)] = $m[1];
            }
        }
        arsort($found, SORT_STRING);
        $kept = 0;
        foreach (array_keys($found) as $name) {
            if ($name === $current || $kept < $keep) {
                $kept++;
                continue;
            }
            ReleasePackage::removeTree($this->storageDir . '/' . $name, $this->storageDir);
        }
    }

    /**
     * @return array{status:int, version:?string}|null
     */
    private function askHealth(string $token): ?array
    {
        $custom = $this->options['health'] ?? null;

        return is_callable($custom) ? $custom($token) : $this->defaultHealth($token);
    }

    /**
     * One GET to this very installation, with the bypass token, as a visitor's browser would make it. The address comes
     * from the request that is running (like the file-exposure self-test), not from the APP_URL setting, which the
     * administrator can edit.
     *
     * @return array{status:int, version:?string}|null
     */
    private function defaultHealth(string $token): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $base = ExposureSelfTest::baseUrlFromServer($_SERVER, Config::get('APP_ENV', 'production') === 'local', SecurityHeaders::isHttps());
        if ($base === null) {
            return null;
        }
        $ch = curl_init($base . Url::to('/api/update/health'));
        if ($ch === false) {
            return null;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_MAXFILESIZE => 65536,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['X-Maintenance-Bypass: ' . $token, 'Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $failed = $body === false || curl_errno($ch) !== 0 || $status === 0;
        curl_close($ch);
        if ($failed) {
            return null;
        }
        $data = is_string($body) ? json_decode($body, true) : null;

        return ['status' => $status, 'version' => is_array($data) && is_string($data['version'] ?? null) ? $data['version'] : null];
    }

    /**
     * @return list<string>
     */
    private function migrate(): array
    {
        $custom = $this->options['migrate'] ?? null;
        if (is_callable($custom)) {
            return $custom();
        }
        require_once $this->appRoot . '/migrate.php';

        return \runMigrations(Db::pdo(), $this->appRoot . '/migrations');
    }

    /**
     * @return array{enabled:bool, validate_timestamps:bool}
     */
    private function opcacheState(): array
    {
        $custom = $this->options['opcache'] ?? null;
        if (is_callable($custom)) {
            return $custom();
        }

        return [
            'enabled' => function_exists('opcache_reset') && filter_var(ini_get('opcache.enable'), FILTER_VALIDATE_BOOLEAN),
            'validate_timestamps' => filter_var(ini_get('opcache.validate_timestamps'), FILTER_VALIDATE_BOOLEAN),
        ];
    }

    private function resetOpcache(): void
    {
        $custom = $this->options['opcache_reset'] ?? null;
        if (is_callable($custom)) {
            $custom();

            return;
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    /**
     * @param array<string,mixed> $entry
     */
    private function recordHistory(array $entry): void
    {
        $custom = $this->options['history'] ?? null;
        try {
            if (is_callable($custom)) {
                $custom($entry);

                return;
            }
            // Its own connection: a migration that failed may have left the shared one unusable, and a failed update is
            // the one thing that must still be written down.
            $pdo = Db::newConnection();
            $stmt = $pdo->prepare('SELECT `value` FROM cm_settings WHERE `key` = :k');
            $stmt->execute(['k' => self::HISTORY_KEY]);
            $existing = $stmt->fetchColumn();
            $list = is_string($existing) ? Json::decode($existing) : [];
            $list = is_array($list) ? $list : [];
            array_unshift($list, $entry);
            $upsert = $pdo->prepare(
                'INSERT INTO cm_settings (`key`, `value`) VALUES (:k, :v) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
            );
            $upsert->execute(['k' => self::HISTORY_KEY, 'v' => Json::encode(array_slice($list, 0, self::HISTORY_LIMIT))]);
        } catch (\Throwable $e) {
            error_log('[updater] history not recorded: ' . $e->getMessage());
        }
    }

    /**
     * @param list<string>             $warnings
     * @param array<string,mixed>|null $report
     *
     * @return array<string,mixed>
     */
    private function result(bool $ok, ?string $code, ?string $detail, bool $rolledBack, bool $dbChanged, array $warnings, ?array $report): array
    {
        return [
            'ok' => $ok, 'code' => $code, 'detail' => $detail, 'rolled_back' => $rolledBack,
            'database_may_have_changed' => $dbChanged, 'warnings' => $warnings, 'report' => $report,
        ];
    }
}
