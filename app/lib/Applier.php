<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Replaces the running code with a staged release, all or nothing.
 *
 * This is the one piece of the updater that changes the files it is itself part of, so it follows a few hard rules:
 *
 *  - From the first file replacement on it uses only PHP built-ins. It never autoloads an application class, because
 *    by then the classes on disk may belong to the new version while the ones already loaded belong to the old one.
 *    Everything it needs from the application (the signature check, the worker lock) is used, or handed in, before
 *    that point. A test compares the declared classes before the first rename and after the end.
 *  - Nothing is written before a journal says what is about to happen; the journal is the only input to recovery.
 *  - An interrupted or failed swap is always rolled back, never completed. The files that were replaced are restored
 *    from a backup that was verified before the first replacement.
 *  - The maintenance switch stays on for as long as a journal is unfinished (see Maintenance); a successful apply hands
 *    over to the finishing step with the switch still on, because the new code must not serve pages against the old
 *    database schema.
 *
 * Order of work: lock → switch maintenance on → wait for the worker lock → re-verify what was staged → plan (refuse
 * before touching anything) → back up every file that will change → replace files (application code first, public
 * files last, app/version.php very last) → re-hash everything → store the new release manifest as the baseline for the
 * next update.
 *
 * Failures are reported as a stable code. When the code says the files were rolled back, the tree is exactly as it was.
 */
final class Applier
{
    public const JOURNAL_FORMAT = 1;
    public const JOURNAL_FILE = 'apply.journal.json';
    public const LOCK_FILE = '.apply.lock';
    public const BASELINE_MANIFEST = 'installed-manifest.json';
    public const BASELINE_SIGNATURE = 'installed-manifest.sig';

    /** Temporary files sit next to their target under this prefix: servers refuse ".ht" files, and PHP never runs them. */
    private const TEMP_PREFIX = '.htnew-';

    private const PHASE_PLANNED = 'planned';
    private const PHASE_BACKING_UP = 'backing_up';
    private const PHASE_SWAPPING = 'swapping';
    private const PHASE_SWAPPED = 'swapped';
    private const PHASE_ROLLING_BACK = 'rolling_back';
    private const PHASE_ROLLED_BACK = 'rolled_back';
    private const PHASE_ROLLBACK_FAILED = 'rollback_failed';
    private const PHASE_FINALIZED = 'finalized';

    private const REPORT_LIMIT = 50;

    /** @var array<string,mixed> */
    private array $options;
    private string $appRoot;
    private string $storage;
    private string $updates;

    /**
     * @param array<string,mixed> $options
     *   worker_lock    array{acquire:callable():bool, release:callable():void}|null  database worker lock; acquire is tried
     *                  until worker_wait seconds have passed. It and release must already be loaded classes/functions.
     *   worker_wait    int seconds to wait for a running worker (default 60)
     *   sleep          callable(int):void used while waiting (tests)
     *   fault          callable(string $op, string $path):bool returns true to make that step fail (tests)
     *   hook           callable(string $event, int $n):void called at points a test may stop the process (tests)
     *   verify_staged  callable(string $manifestBytes, string $signature):array{ok:bool,error:?string,manifest:?array}
     *                  defaults to ReleaseSignature::verify
     */
    public function __construct(string $appRoot, string $storageDir, array $options = [])
    {
        $this->appRoot = rtrim($appRoot, '/');
        $this->storage = rtrim($storageDir, '/');
        $this->updates = $this->storage . '/updates';
        $this->options = $options;
    }

    /**
     * @return array<string,mixed> ok, code, detail, rolled_back, report (on success), bypass_token (on success)
     */
    public function apply(string $stagingDir): array
    {
        @set_time_limit(0);
        @ignore_user_abort(true);

        if (!is_dir($this->updates) && !@mkdir($this->updates, 0750, true) && !is_dir($this->updates)) {
            return $this->fail('storage_not_writable', 'the updates folder cannot be created');
        }
        $lock = @fopen($this->updates . '/' . self::LOCK_FILE, 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            return $this->fail('busy', 'another update step is running');
        }

        $workerLocked = false;
        try {
            $existing = $this->readJournal();
            if ($existing !== null && !in_array($existing['phase'], [self::PHASE_ROLLED_BACK, self::PHASE_FINALIZED], true)) {
                return $this->fail('unfinished_update', 'an earlier update left a journal in state ' . (string) $existing['phase'] . '; recover first');
            }

            $root = $this->checkRoot();
            if ($root !== null) {
                return $this->fail('bad_root', $root);
            }
            $installed = $this->installedVersion();

            $staged = $this->verifyStaged($stagingDir);
            if (!$staged['ok']) {
                return $this->fail((string) $staged['code'], (string) $staged['detail']);
            }
            /** @var array<string,mixed> $manifest */
            $manifest = $staged['manifest'];
            $target = (string) $manifest['version'];
            // verifyStaged() has already checked the signature, so the edition read here is the signed one. What is
            // installed is the edition of the files, never the license state: no license can turn Pro files into Community.
            $decision = ReleaseSignature::editionDecision(Edition::installed(), (string) ($manifest['edition'] ?? 'pro'), $target, $installed);
            if (!$decision['ok']) {
                return $this->fail((string) $decision['code'], $decision['code'] === 'downgrade_not_allowed'
                    ? 'the Community release cannot replace an installation that has the Pro files'
                    : "{$target} is not newer than the installed {$installed}");
            }

            $plan = $this->plan($stagingDir, $manifest, $this->baseline());
            if ($plan['error'] !== null) {
                return $this->fail('plan_refused', $plan['error']);
            }

            // From here on the site is closed to everyone else.
            $token = $this->newToken();
            if (!$this->writeFlag($token)) {
                return $this->fail('storage_not_writable', 'the maintenance switch cannot be written');
            }

            $workerLock = $this->options['worker_lock'] ?? null;
            if (is_array($workerLock)) {
                $waited = $this->acquireWorkerLock($workerLock['acquire']);
                if ($waited !== null) {
                    $this->clearFlag();

                    return $this->fail($waited['code'], $waited['detail']);
                }
                $workerLocked = true;
            }

            $journal = [
                'format' => self::JOURNAL_FORMAT,
                'from' => $installed,
                'to' => $target,
                'phase' => self::PHASE_PLANNED,
                'started' => time(),
                'backup' => $this->storage . '/backup-' . $installed . '-' . gmdate('YmdHis'),
                'staging' => $stagingDir,
                'manifest_sha' => hash('sha256', (string) $staged['manifest_bytes']),
                'unchanged' => $plan['unchanged'],
                'baseline_known' => $plan['baseline_known'],
                'ops' => $plan['ops'],
            ];
            if (!$this->writeJournal($journal)) {
                $this->clearFlag();

                return $this->fail('storage_not_writable', 'the journal cannot be written');
            }

            $done = $this->run($journal, $stagingDir, $manifest, (string) $staged['manifest_bytes'], (string) $staged['signature']);
            if (!$done['ok']) {
                // run() has rolled back; only a successful rollback lets the site open again.
                if ($done['rolled_back'] === true) {
                    $this->clearFlag();
                }

                return $done;
            }

            return $done + ['bypass_token' => $token];
        } finally {
            if ($workerLocked) {
                try {
                    ($this->options['worker_lock']['release'])();
                } catch (\Throwable) {
                    // The lock expires by itself.
                }
            }
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * Looks at the journal after a crash, a kill or a failed update and puts the files back if an apply was cut off.
     * Safe to call at any time and to repeat; a rollback that is itself interrupted is simply run again.
     *
     * A journal at "swapped" means the files are replaced and the finishing step has not run yet. That is not a crash,
     * so it is left alone unless $abortSwapped is true (the finishing step failed, or its owner asks for it).
     * A journal that is already finished or rolled back, with the maintenance switch still on, only has the switch
     * cleared: the tree is in a consistent state in both cases.
     *
     * @return array<string,mixed> state: none|swapped|finalized|rolled_back|rollback_failed|busy, plus detail
     */
    public function recover(bool $abortSwapped = false): array
    {
        @set_time_limit(0);
        @ignore_user_abort(true);

        if (!is_dir($this->updates)) {
            return ['ok' => true, 'state' => 'none', 'detail' => 'no update was ever started'];
        }
        $lock = @fopen($this->updates . '/' . self::LOCK_FILE, 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            return ['ok' => false, 'state' => 'busy', 'detail' => 'an update step is running'];
        }
        try {
            $journal = $this->readJournal();
            if ($journal === null) {
                return ['ok' => true, 'state' => 'none', 'detail' => 'no journal'];
            }
            $phase = (string) $journal['phase'];
            if (in_array($phase, [self::PHASE_FINALIZED, self::PHASE_ROLLED_BACK], true)) {
                $this->clearFlag();

                return ['ok' => true, 'state' => $phase, 'detail' => 'nothing to recover'];
            }
            if ($phase === self::PHASE_SWAPPED && !$abortSwapped) {
                return ['ok' => true, 'state' => $phase, 'detail' => 'nothing to recover'];
            }

            return $this->rollbackAndOpen($journal);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * Takes back a swapped update whose finishing step failed: the files return to the previous release. The database is
     * not touched; if the finishing step had started migrating, the journal says so.
     *
     * @return array<string,mixed> ok, state, detail
     */
    public function abort(string $reason): array
    {
        return $this->locked(function () use ($reason): array {
            $journal = $this->readJournal();
            if ($journal === null || (string) $journal['phase'] !== self::PHASE_SWAPPED) {
                return ['ok' => false, 'state' => 'not_pending', 'detail' => 'there is no swapped update to take back'];
            }
            $journal['abort_reason'] = substr($reason, 0, 300);

            return $this->rollbackAndOpen($journal);
        });
    }

    /**
     * The finishing step succeeded: the journal is marked finished BEFORE the site is opened, so a crash in between can
     * only leave a finished journal with the switch still on, which recover() clears, never an open site over a journal
     * that a later recovery would roll back.
     *
     * @return array<string,mixed> ok, detail
     */
    public function finalize(): array
    {
        return $this->locked(function (): array {
            $journal = $this->readJournal();
            if ($journal === null || !in_array((string) $journal['phase'], [self::PHASE_SWAPPED, self::PHASE_FINALIZED], true)) {
                return ['ok' => false, 'state' => 'not_pending', 'detail' => 'there is no swapped update to finish'];
            }
            $journal['phase'] = self::PHASE_FINALIZED;
            $journal['finalized'] = time();
            if (!$this->writeJournal($journal)) {
                return ['ok' => false, 'state' => 'io', 'detail' => 'the journal cannot be written'];
            }
            $this->hook('finalized', 0);
            $this->clearFlag();

            return ['ok' => true, 'state' => self::PHASE_FINALIZED, 'detail' => 'finished'];
        });
    }

    /**
     * Records a milestone of the finishing step in the journal ("migrations_started", "migrations_done") so that a
     * rollback can say whether the database may already have changed.
     */
    public function note(string $milestone): bool
    {
        $result = $this->locked(function () use ($milestone): array {
            $journal = $this->readJournal();
            if ($journal === null || (string) $journal['phase'] !== self::PHASE_SWAPPED || preg_match('/^[a-z_]{1,40}$/', $milestone) !== 1) {
                return ['ok' => false];
            }
            $journal[$milestone] = time();

            return ['ok' => $this->writeJournal($journal)];
        });

        return $result['ok'] === true;
    }

    /**
     * @param array<string,mixed> $journal
     *
     * @return array<string,mixed>
     */
    private function rollbackAndOpen(array $journal): array
    {
        if (!$this->writeFlag($this->newToken())) {
            // Keep whatever switch exists: a half-applied tree must not be served.
            return ['ok' => false, 'state' => self::PHASE_ROLLBACK_FAILED, 'detail' => 'the maintenance switch cannot be written', 'database_may_have_changed' => isset($journal['migrations_started'])];
        }
        $rolled = $this->rollback($journal);
        if ($rolled['ok']) {
            $this->clearFlag();
        }

        return [
            'ok' => $rolled['ok'],
            'state' => $rolled['ok'] ? self::PHASE_ROLLED_BACK : self::PHASE_ROLLBACK_FAILED,
            'detail' => $rolled['detail'],
            'database_may_have_changed' => isset($journal['migrations_started']),
        ];
    }

    /**
     * @param callable():array<string,mixed> $work
     *
     * @return array<string,mixed>
     */
    private function locked(callable $work): array
    {
        @set_time_limit(0);
        @ignore_user_abort(true);
        if (!is_dir($this->updates)) {
            return ['ok' => false, 'state' => 'none', 'detail' => 'no update was ever started'];
        }
        $lock = @fopen($this->updates . '/' . self::LOCK_FILE, 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            return ['ok' => false, 'state' => 'busy', 'detail' => 'an update step is running'];
        }
        try {
            return $work();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @return array<string,mixed>|null
     */
    public function journal(): ?array
    {
        return $this->readJournal();
    }

    /**
     * @param array<string,mixed> $journal
     * @param array<string,mixed> $manifest
     *
     * @return array<string,mixed>
     */
    private function run(array $journal, string $stagingDir, array $manifest, string $manifestBytes, string $signature): array
    {
        /** @var list<array<string,mixed>> $ops */
        $ops = $journal['ops'];
        $backup = (string) $journal['backup'];

        try {
            $journal['phase'] = self::PHASE_BACKING_UP;
            $this->requireJournal($journal);
            $this->hook('backing_up', 0);

            foreach ($ops as $op) {
                if ($op['action'] === 'create') {
                    continue;
                }
                $this->backUp($op, $backup);
            }

            // Only now, with every backup verified, may a file be touched.
            $journal['phase'] = self::PHASE_SWAPPING;
            $this->requireJournal($journal);
            $this->hook('before_first_rename', 0);

            foreach ($ops as $n => $op) {
                $this->swapOne($op, $stagingDir);
                $this->hook('renamed', $n + 1);
            }

            $this->hook('verifying', count($ops));
            foreach ($ops as $op) {
                $this->verifyOne($op);
            }

            $this->writeBaseline($manifestBytes, $signature);

            $journal['phase'] = self::PHASE_SWAPPED;
            $journal['finished'] = time();
            $this->requireJournal($journal);
        } catch (\Throwable $e) {
            $rolled = $this->rollback($journal);

            return [
                'ok' => false,
                'code' => $rolled['ok'] ? 'apply_failed_rolled_back' : 'rollback_failed',
                'detail' => $e->getMessage() . ($rolled['ok'] ? '' : ' | ' . $rolled['detail']),
                'rolled_back' => $rolled['ok'],
            ];
        }

        $counts = ['create' => 0, 'replace' => 0, 'delete' => 0];
        $modified = [];
        foreach ($ops as $op) {
            $counts[(string) $op['action']]++;
            if (($op['modified'] ?? false) === true) {
                $modified[] = (string) $op['path'];
            }
        }

        return [
            'ok' => true,
            'code' => null,
            'detail' => null,
            'rolled_back' => false,
            'report' => [
                'from' => $journal['from'],
                'to' => $journal['to'],
                'created' => $counts['create'],
                'replaced' => $counts['replace'],
                'removed' => $counts['delete'],
                'unchanged' => (int) ($journal['unchanged'] ?? 0),
                'backup' => $backup,
                'baseline_known' => (bool) ($journal['baseline_known'] ?? false),
                'modified_count' => count($modified),
                'modified' => array_slice($modified, 0, self::REPORT_LIMIT),
            ],
        ];
    }

    /**
     * Compares the staged files with what is on disk and decides, per path, what has to happen. Refuses anything odd
     * before a single file is touched.
     *
     * @param array<string,mixed>        $manifest
     * @param array<string,string>|null  $baseline path => sha256 of the release that is installed now, if known
     *
     * @return array{error:?string, ops:list<array<string,mixed>>, unchanged:int, baseline_known:bool}
     */
    private function plan(string $stagingDir, array $manifest, ?array $baseline): array
    {
        $ops = [];
        $unchanged = 0;
        /** @var array<string,array{sha256:string,size:int}> $files */
        $files = $manifest['files'];

        foreach ($files as $path => $entry) {
            $path = (string) $path;
            if (!ReleaseSignature::isUpdaterPath($path)) {
                continue;
            }
            $refused = $this->targetProblem($path);
            if ($refused !== null) {
                return ['error' => $path . ': ' . $refused, 'ops' => [], 'unchanged' => 0, 'baseline_known' => false];
            }
            $abs = $this->appRoot . '/' . $path;
            if (!file_exists($abs)) {
                $ops[] = ['path' => $path, 'action' => 'create', 'old_sha' => null, 'new_sha' => $entry['sha256'], 'mode' => null, 'modified' => false];
                continue;
            }
            $current = (string) @hash_file('sha256', $abs);
            if ($current === $entry['sha256']) {
                $unchanged++;
                continue;
            }
            $ops[] = [
                'path' => $path, 'action' => 'replace', 'old_sha' => $current, 'new_sha' => $entry['sha256'],
                'mode' => (int) (@fileperms($abs) & 0777),
                'modified' => $baseline === null || ($baseline[$path] ?? null) !== $current,
            ];
        }

        foreach ($manifest['removed'] as $path) {
            $path = (string) $path;
            if (!ReleaseSignature::isUpdaterPath($path) || isset($files[$path])) {
                continue;
            }
            $abs = $this->appRoot . '/' . $path;
            if (!file_exists($abs) && !is_link($abs)) {
                continue;
            }
            $refused = $this->targetProblem($path);
            if ($refused !== null) {
                return ['error' => $path . ': ' . $refused, 'ops' => [], 'unchanged' => 0, 'baseline_known' => false];
            }
            $current = (string) @hash_file('sha256', $abs);
            $ops[] = [
                'path' => $path, 'action' => 'delete', 'old_sha' => $current, 'new_sha' => null,
                'mode' => (int) (@fileperms($abs) & 0777),
                'modified' => $baseline === null || ($baseline[$path] ?? null) !== $current,
            ];
        }

        usort($ops, fn (array $a, array $b): int => [$this->rank($a), $a['path']] <=> [$this->rank($b), $b['path']]);

        return ['error' => null, 'ops' => $ops, 'unchanged' => $unchanged, 'baseline_known' => $baseline !== null];
    }

    /**
     * Application code first, public files last, deletions after every write, app/version.php the very last step: once
     * it has been replaced the new version is the installed one.
     *
     * @param array<string,mixed> $op
     */
    private function rank(array $op): int
    {
        $path = (string) $op['path'];
        if ($path === 'app/version.php') {
            return 90;
        }
        if ($op['action'] === 'delete') {
            return 80;
        }

        return match (true) {
            str_starts_with($path, 'app/') => 10,
            str_starts_with($path, 'vendor-lite/') => 20,
            str_starts_with($path, 'migrations/') => 30,
            str_starts_with($path, 'public/') => 70,
            default => 50,
        };
    }

    /**
     * What is wrong with replacing $path, or null.
     */
    private function targetProblem(string $path): ?string
    {
        $abs = $this->appRoot . '/' . $path;
        if (is_link($abs)) {
            return 'is a symbolic link';
        }
        if (is_dir($abs)) {
            return 'is a folder where a file is expected';
        }
        $folder = dirname($abs);
        while ($folder !== $this->appRoot && strlen($folder) > strlen($this->appRoot)) {
            if (file_exists($folder) && !is_dir($folder)) {
                return 'sits below something that is a file';
            }
            if (is_dir($folder)) {
                break;
            }
            $folder = dirname($folder);
        }
        if (!is_writable($folder)) {
            return 'is in a folder the server cannot write to';
        }
        if (file_exists($abs) && !is_writable($abs)) {
            return 'cannot be replaced by the server';
        }

        return null;
    }

    private function checkRoot(): ?string
    {
        if (!is_file($this->appRoot . '/app/version.php') || !is_file($this->appRoot . '/app/bootstrap.php')) {
            return 'the application folder does not look like an installation';
        }
        $root = realpath($this->appRoot);
        $storage = realpath($this->storage);
        if ($root === false || $storage === false || $storage === $root || str_starts_with($root . '/', $storage . '/')) {
            return 'the application folder and the storage folder are not laid out as expected';
        }

        return null;
    }

    /**
     * @param array<string,mixed> $op
     */
    private function backUp(array $op, string $backup): void
    {
        $path = (string) $op['path'];
        $source = $this->appRoot . '/' . $path;
        $copy = $backup . '/' . $path;
        $this->failIf('backup', $path);
        if (!is_dir(dirname($copy)) && !@mkdir(dirname($copy), 0750, true) && !is_dir(dirname($copy))) {
            throw new \RuntimeException("backup folder for {$path} cannot be created");
        }
        if (!@copy($source, $copy) || (string) @hash_file('sha256', $copy) !== (string) $op['old_sha']) {
            throw new \RuntimeException("backup of {$path} failed or does not match");
        }
    }

    /**
     * @param array<string,mixed> $op
     */
    private function swapOne(array $op, string $stagingDir): void
    {
        $path = (string) $op['path'];
        $target = $this->appRoot . '/' . $path;

        if ($op['action'] === 'delete') {
            $this->failIf('delete', $path);
            if (!@unlink($target) && file_exists($target)) {
                throw new \RuntimeException("{$path} cannot be removed");
            }

            return;
        }

        $temp = dirname($target) . '/' . self::TEMP_PREFIX . basename($target);
        $this->failIf('write', $path);
        if (!is_dir(dirname($target)) && !@mkdir(dirname($target), 0755, true) && !is_dir(dirname($target))) {
            throw new \RuntimeException("the folder for {$path} cannot be created");
        }
        if (!@copy($stagingDir . '/' . $path, $temp)) {
            @unlink($temp);
            throw new \RuntimeException("{$path} cannot be written");
        }
        if ((string) @hash_file('sha256', $temp) !== (string) $op['new_sha']) {
            @unlink($temp);
            throw new \RuntimeException("{$path} was damaged while being copied");
        }
        @chmod($temp, $op['mode'] === null ? 0644 : (int) $op['mode']);
        $this->failIf('rename', $path);
        if (!@rename($temp, $target)) {
            @unlink($temp);
            throw new \RuntimeException("{$path} cannot be put in place");
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($target, true);
        }
    }

    /**
     * @param array<string,mixed> $op
     */
    private function verifyOne(array $op): void
    {
        $path = (string) $op['path'];
        $abs = $this->appRoot . '/' . $path;
        $this->failIf('verify', $path);
        if ($op['action'] === 'delete') {
            if (file_exists($abs)) {
                throw new \RuntimeException("{$path} is still there");
            }

            return;
        }
        if ((string) @hash_file('sha256', $abs) !== (string) $op['new_sha']) {
            throw new \RuntimeException("{$path} does not match the release after replacing it");
        }
    }

    /**
     * Puts every file back as the journal says it was. Idempotent: it can be run again after being cut off.
     *
     * @param array<string,mixed> $journal
     *
     * @return array{ok:bool, detail:string}
     */
    private function rollback(array $journal): array
    {
        $problems = [];
        $backup = (string) ($journal['backup'] ?? '');
        /** @var list<array<string,mixed>> $ops */
        $ops = is_array($journal['ops'] ?? null) ? $journal['ops'] : [];
        $phase = (string) ($journal['phase'] ?? '');
        $touched = in_array($phase, [self::PHASE_SWAPPING, self::PHASE_SWAPPED, self::PHASE_ROLLING_BACK, self::PHASE_ROLLBACK_FAILED], true);

        $journal['phase'] = self::PHASE_ROLLING_BACK;
        $journal['rollback_started'] = time();
        $this->writeJournal($journal); // best effort: restoring the files matters more than recording that it started

        foreach (array_reverse($ops) as $i => $op) {
            $this->hook('restoring', $i);
            $path = (string) $op['path'];
            $abs = $this->appRoot . '/' . $path;
            @unlink(dirname($abs) . '/' . self::TEMP_PREFIX . basename($abs));

            if (!$touched) {
                continue; // nothing was replaced yet; only temporary files could exist
            }
            if ($op['action'] === 'create') {
                if (file_exists($abs) || is_link($abs)) {
                    if (!@unlink($abs)) {
                        $problems[] = "{$path} cannot be removed";
                    }
                }
                continue;
            }

            $saved = $backup . '/' . $path;
            if ((string) @hash_file('sha256', $abs) === (string) $op['old_sha']) {
                continue; // already as it was
            }
            if (!is_file($saved) || (string) @hash_file('sha256', $saved) !== (string) $op['old_sha']) {
                $problems[] = "the backup of {$path} is missing or damaged";
                continue;
            }
            $temp = dirname($abs) . '/' . self::TEMP_PREFIX . basename($abs);
            if (!is_dir(dirname($abs)) && !@mkdir(dirname($abs), 0755, true) && !is_dir(dirname($abs))) {
                $problems[] = "the folder of {$path} cannot be recreated";
                continue;
            }
            if (!@copy($saved, $temp) || !@chmod($temp, (int) ($op['mode'] ?? 0644)) || !@rename($temp, $abs)) {
                @unlink($temp);
                $problems[] = "{$path} cannot be restored";
                continue;
            }
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($abs, true);
            }
        }

        if ($touched) {
            foreach ($ops as $op) {
                $abs = $this->appRoot . '/' . $op['path'];
                if ($op['action'] === 'create' ? file_exists($abs) : (string) @hash_file('sha256', $abs) !== (string) $op['old_sha']) {
                    $problems[] = $op['path'] . ' is not as it was after the rollback';
                }
            }
        }
        // The stored baseline describes the release that has just been taken back out, if it was written at all.
        $baselineFile = $this->storage . '/' . self::BASELINE_MANIFEST;
        if ($touched && is_file($baselineFile) && is_string($journal['manifest_sha'] ?? null) && hash_equals((string) $journal['manifest_sha'], (string) @hash_file('sha256', $baselineFile))) {
            @unlink($baselineFile);
            @unlink($this->storage . '/' . self::BASELINE_SIGNATURE);
        }

        $problems = array_values(array_unique($problems));
        $journal['phase'] = $problems === [] ? self::PHASE_ROLLED_BACK : self::PHASE_ROLLBACK_FAILED;
        $journal['problems'] = $problems;
        $this->writeJournal($journal);

        return ['ok' => $problems === [], 'detail' => $problems === [] ? 'rolled back' : implode('; ', array_slice($problems, 0, 10))];
    }

    /**
     * Checks everything that was staged before anything is trusted: the marker, the signature, every file's hash.
     * The storage folder is writable by the web server's user, so it is not trusted just because it was verified once.
     *
     * @return array{ok:bool, code:?string, detail:?string, manifest:?array<string,mixed>, manifest_bytes:?string, signature:?string}
     */
    private function verifyStaged(string $stagingDir): array
    {
        $bad = static fn (string $detail): array => ['ok' => false, 'code' => 'stale_staging', 'detail' => $detail, 'manifest' => null, 'manifest_bytes' => null, 'signature' => null];

        $real = realpath($stagingDir);
        $updates = realpath($this->updates);
        if ($real === false || $updates === false || !str_starts_with($real, $updates . '/')) {
            return $bad('the staging folder is not inside the updates folder');
        }
        $manifestBytes = @file_get_contents($stagingDir . '/manifest.json');
        $signature = @file_get_contents($stagingDir . '/manifest.sig');
        $marker = @file_get_contents($stagingDir . '/.complete');
        if (!is_string($manifestBytes) || !is_string($signature) || !is_string($marker) || !hash_equals(hash('sha256', $manifestBytes), trim($marker))) {
            return $bad('the staging folder is incomplete');
        }
        $verify = $this->options['verify_staged'] ?? static fn (string $m, string $s): array => ReleaseSignature::verify($m, $s);
        $checked = $verify($manifestBytes, $signature);
        if (!$checked['ok'] || !is_array($checked['manifest'])) {
            return ['ok' => false, 'code' => 'bad_signature', 'detail' => (string) $checked['error'], 'manifest' => null, 'manifest_bytes' => null, 'signature' => null];
        }
        foreach ($checked['manifest']['files'] as $path => $entry) {
            $path = (string) $path;
            if (!ReleaseSignature::isUpdaterPath($path)) {
                continue;
            }
            $file = $stagingDir . '/' . $path;
            if (is_link($file) || !is_file($file) || filesize($file) !== $entry['size'] || !hash_equals($entry['sha256'], (string) @hash_file('sha256', $file))) {
                return $bad("the staged copy of {$path} does not match the signed manifest");
            }
        }

        return ['ok' => true, 'code' => null, 'detail' => null, 'manifest' => $checked['manifest'], 'manifest_bytes' => $manifestBytes, 'signature' => trim($signature)];
    }

    /**
     * Hashes of the release that is installed now, from a manifest whose signature verifies. Without one, every file
     * that differs from the new release is treated as possibly changed by the owner.
     *
     * @return array<string,string>|null
     */
    private function baseline(): ?array
    {
        $verify = $this->options['verify_staged'] ?? static fn (string $m, string $s): array => ReleaseSignature::verify($m, $s);
        foreach ([[$this->storage . '/' . self::BASELINE_MANIFEST, $this->storage . '/' . self::BASELINE_SIGNATURE], [$this->appRoot . '/manifest.json', $this->appRoot . '/manifest.sig']] as [$manifestFile, $signatureFile]) {
            $manifest = @file_get_contents($manifestFile);
            $signature = @file_get_contents($signatureFile);
            if (!is_string($manifest) || !is_string($signature)) {
                continue;
            }
            $checked = $verify($manifest, $signature);
            if (!$checked['ok'] || !is_array($checked['manifest'])) {
                continue;
            }
            $hashes = [];
            foreach ($checked['manifest']['files'] as $path => $entry) {
                $hashes[(string) $path] = $entry['sha256'];
            }

            return $hashes;
        }

        return null;
    }

    private function writeBaseline(string $manifestBytes, string $signature): void
    {
        $this->failIf('baseline', 'manifest');
        foreach ([[self::BASELINE_MANIFEST, $manifestBytes], [self::BASELINE_SIGNATURE, $signature . "\n"]] as [$name, $bytes]) {
            $tmp = $this->storage . '/' . $name . '.tmp';
            if (@file_put_contents($tmp, $bytes, LOCK_EX) === false || !@rename($tmp, $this->storage . '/' . $name)) {
                @unlink($tmp);
                throw new \RuntimeException('the new release manifest cannot be stored');
            }
        }
    }

    private function installedVersion(): string
    {
        $data = @include $this->appRoot . '/app/version.php';

        return is_array($data) && is_string($data['version'] ?? null) ? $data['version'] : '0.0.0';
    }

    /**
     * @return array{code:string, detail:string}|null null when the worker lock is held
     */
    private function acquireWorkerLock(callable $acquire): ?array
    {
        $wait = (int) ($this->options['worker_wait'] ?? 60);
        $sleep = $this->options['sleep'] ?? static function (int $seconds): void {
            sleep($seconds);
        };
        $deadline = time() + $wait;
        while (true) {
            try {
                if ($acquire()) {
                    return null;
                }
            } catch (\Throwable $e) {
                return ['code' => 'db_unreachable', 'detail' => 'the database could not be reached to stop the worker'];
            }
            if (time() >= $deadline) {
                return ['code' => 'busy_worker', 'detail' => 'the background worker is still running'];
            }
            $sleep(1);
        }
    }

    /**
     * @param array<string,mixed> $journal
     */
    private function requireJournal(array $journal): void
    {
        if (!$this->writeJournal($journal)) {
            throw new \RuntimeException('the journal cannot be written');
        }
    }

    /**
     * @param array<string,mixed> $journal
     */
    private function writeJournal(array $journal): bool
    {
        $json = json_encode($journal, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($json === false) {
            return false;
        }
        $file = $this->updates . '/' . self::JOURNAL_FILE;
        $tmp = $file . '.tmp';
        $handle = @fopen($tmp, 'wb');
        if ($handle === false) {
            return false;
        }
        $ok = fwrite($handle, $json) === strlen($json) && fflush($handle) && (!function_exists('fsync') || fsync($handle));
        fclose($handle);
        if (!$ok || !@rename($tmp, $file)) {
            @unlink($tmp);

            return false;
        }

        return true;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function readJournal(): ?array
    {
        $raw = @file_get_contents($this->updates . '/' . self::JOURNAL_FILE);
        $journal = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($journal) && ($journal['format'] ?? null) === self::JOURNAL_FORMAT && is_string($journal['phase'] ?? null) && is_array($journal['ops'] ?? null) ? $journal : null;
    }

    private function newToken(): string
    {
        return bin2hex(random_bytes(24));
    }

    // The switch is written here, not through Maintenance, so that recovery needs nothing but this file.
    private function writeFlag(string $token): bool
    {
        $json = json_encode(['format' => 1, 'since' => time(), 'reason' => 'update', 'token_sha256' => hash('sha256', $token)], JSON_UNESCAPED_SLASHES);
        $file = $this->storage . '/maintenance.json';

        return $json !== false && @file_put_contents($file . '.tmp', $json, LOCK_EX) !== false && @rename($file . '.tmp', $file);
    }

    private function clearFlag(): void
    {
        @unlink($this->storage . '/maintenance.json');
    }

    private function failIf(string $op, string $path): void
    {
        $fault = $this->options['fault'] ?? null;
        if (is_callable($fault) && $fault($op, $path) === true) {
            throw new \RuntimeException("simulated failure of {$op} for {$path}");
        }
    }

    private function hook(string $event, int $n): void
    {
        $hook = $this->options['hook'] ?? null;
        if (is_callable($hook)) {
            $hook($event, $n);
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function fail(string $code, string $detail): array
    {
        return ['ok' => false, 'code' => $code, 'detail' => $detail, 'rolled_back' => false];
    }
}
