<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * State and rules of the multi-step installer. Nothing here touches the session, the database or HTTP: the caller
 * passes the state array in and gets it (or a list of problems) back, so every rule can be tested on its own and the
 * server, not the page, decides which step may be entered.
 *
 * Steps run in a fixed order. A step may be entered only when every earlier step has been completed in THIS state;
 * completing a step again clears the completion of the steps after it, because their answers may no longer hold
 * (a different database invalidates a past "connection works", a different folder layout a past security result).
 * The encryption key is the one thing that survives going back: the key the buyer confirmed must be the key that is
 * written to config.php.
 *
 * Secrets (database password, license code, key) live in the state only until the installation commits or the state
 * expires. The admin password is never stored in clear text: it is hashed the moment it is validated.
 */
final class InstallerWizard
{
    /** Wizard steps in order. The commit ("install") happens at the end of the last one. */
    public const STEPS = ['language', 'server', 'license', 'database', 'admin', 'key', 'security'];

    /** Seconds a half-finished wizard stays valid. */
    public const TTL_SECONDS = 7200;

    public const MIN_PASSWORD_LENGTH = 12;

    /** Seconds the finish page stays available after the installation (it shows the cron line and web-cron URL). */
    public const RESULT_TTL_SECONDS = 900;

    /**
     * @return array<string,mixed>
     */
    public static function newState(int $now): array
    {
        return [
            'csrf' => bin2hex(random_bytes(16)),
            'created' => $now,
            'touched' => $now,
            'lang' => null,
            'step' => 'language',
            'done' => [],
            'license' => '',
            'db' => ['host' => 'localhost', 'name' => '', 'user' => '', 'pass' => ''],
            'admin' => ['email' => '', 'hash' => '', 'timezone' => 'UTC'],
            'key' => null,
            'key_saved' => false,
            'security' => null,
        ];
    }

    /**
     * @param array<string,mixed> $state
     */
    public static function isExpired(array $state, int $now): bool
    {
        $touched = $state['touched'] ?? $state['created'] ?? 0;

        return !is_int($touched) || $now - $touched > self::TTL_SECONDS;
    }

    public static function indexOf(string $step): ?int
    {
        $i = array_search($step, self::STEPS, true);

        return $i === false ? null : $i;
    }

    public static function next(string $step): ?string
    {
        $i = self::indexOf($step);

        return $i === null ? null : (self::STEPS[$i + 1] ?? null);
    }

    public static function previous(string $step): ?string
    {
        $i = self::indexOf($step);

        return $i === null || $i === 0 ? null : self::STEPS[$i - 1];
    }

    /**
     * A step can be entered when every step before it is done. Going BACK to an earlier step is always allowed
     * (its predecessors are done by construction).
     *
     * @param array<string,mixed> $state
     */
    public static function canEnter(array $state, string $step): bool
    {
        $index = self::indexOf($step);
        if ($index === null) {
            return false;
        }

        $done = is_array($state['done'] ?? null) ? $state['done'] : [];
        for ($i = 0; $i < $index; $i++) {
            if (empty($done[self::STEPS[$i]])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Marks $step done and clears every later step (see class comment). The key step's confirmation is cleared too,
     * but the key itself is kept.
     *
     * @param array<string,mixed> $state
     *
     * @return array<string,mixed>
     */
    public static function complete(array $state, string $step): array
    {
        $index = self::indexOf($step);
        if ($index === null) {
            return $state;
        }

        $done = [];
        foreach (self::STEPS as $i => $name) {
            if ($i <= $index && !empty($state['done'][$name])) {
                $done[$name] = true;
            }
        }
        $done[$step] = true;
        $state['done'] = $done;

        if ($index < (int) self::indexOf('key')) {
            $state['key_saved'] = false;
        }
        if ($index < (int) self::indexOf('security')) {
            $state['security'] = null;
        }

        return $state;
    }

    /**
     * Where to send the buyer after a failure at commit time: the first step whose requirements are no longer met.
     *
     * @param array<string,mixed> $state
     */
    public static function firstIncompleteStep(array $state): string
    {
        foreach (self::STEPS as $step) {
            if (empty($state['done'][$step])) {
                return $step;
            }
        }

        return self::STEPS[count(self::STEPS) - 1];
    }

    /**
     * The license step only checks that something was entered (nothing at all on a Community install); the real check
     * is the activation at commit time, because activation needs the database and the encryption key and writes the
     * license into it.
     *
     * @return list<array{0:string, 1:array<string,string>}> [message key, params] per problem
     */
    public static function validateLicense(string $code, bool $devBypass): array
    {
        if ($devBypass) {
            return [];
        }

        $code = trim($code);
        if ($code === '') {
            // The Community edition runs without a licence: an empty code ends the step, and nothing is activated at commit.
            return Edition::installed() === Edition::COMMUNITY ? [] : [['installer.error.purchase_code_required', []]];
        }
        if (strlen($code) > 200 || preg_match('/[\x00-\x1f\x7f]/', $code) === 1) {
            return [['installer.error.purchase_code_required', []]];
        }

        return [];
    }

    /**
     * Whether the commit activates a license: always, except in development mode and on a Community install that entered
     * no code (it finishes unlicensed). A code that was entered is activated the same way in both editions.
     */
    public static function activatesAtCommit(string $code, bool $devBypass): bool
    {
        return !$devBypass && (trim($code) !== '' || Edition::installed() !== Edition::COMMUNITY);
    }

    /**
     * @param array<string,mixed> $input raw POST values
     *
     * @return array{errors:list<array{0:string, 1:array<string,string>}>, values:array{host:string, name:string, user:string, pass:string}}
     */
    public static function validateDatabase(array $input): array
    {
        $values = [
            'host' => trim((string) ($input['db_host'] ?? '')),
            'name' => trim((string) ($input['db_name'] ?? '')),
            'user' => trim((string) ($input['db_user'] ?? '')),
            'pass' => (string) ($input['db_pass'] ?? ''),
        ];

        $errors = [];
        if ($values['host'] === '' || $values['name'] === '' || $values['user'] === ''
            || strlen($values['host']) > 255 || strlen($values['name']) > 64 || strlen($values['user']) > 80
            || strlen($values['pass']) > 255) {
            $errors[] = ['installer.error.db_fields_required', []];
        }

        return ['errors' => $errors, 'values' => $values];
    }

    /**
     * Validates the admin account and hashes the password at once; the clear text is never returned.
     *
     * @param array<string,mixed> $input raw POST values
     *
     * @return array{errors:list<array{0:string, 1:array<string,string>}>, values:array{email:string, hash:string, timezone:string}}
     */
    public static function validateAdmin(array $input): array
    {
        $email = trim((string) ($input['admin_email'] ?? ''));
        $password = (string) ($input['admin_password'] ?? '');
        $confirm = (string) ($input['admin_password_confirm'] ?? '');
        $timezone = (string) ($input['timezone'] ?? 'UTC');

        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = ['installer.error.invalid_email', []];
        }
        if ($password !== $confirm) {
            $errors[] = ['installer.error.password_mismatch', []];
        }
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $errors[] = ['installer.error.password_too_short', []];
        }
        if (!in_array($timezone, \DateTimeZone::listIdentifiers(), true)) {
            $timezone = 'UTC';
        }

        return [
            'errors' => $errors,
            'values' => [
                'email' => $email,
                'hash' => $errors === [] ? password_hash($password, PASSWORD_DEFAULT) : '',
                'timezone' => $timezone,
            ],
        ];
    }

    /**
     * Drops everything secret from the state once the installation has been committed (or abandoned).
     *
     * @param array<string,mixed> $state
     *
     * @return array<string,mixed>
     */
    public static function scrub(array $state): array
    {
        $state['license'] = '';
        $state['db'] = ['host' => '', 'name' => '', 'user' => '', 'pass' => ''];
        $state['admin'] = ['email' => '', 'hash' => '', 'timezone' => 'UTC'];
        $state['key'] = null;
        $state['key_saved'] = false;

        return $state;
    }

    /**
     * Deletes wizard session files (`sess_*`) in $dir that were last touched before $now - $olderThan. The installer
     * calls it with the wizard lifetime every time it is opened; the worker calls it after installation with a much
     * shorter age, because once the installation is complete the only session file still of any use is the one behind
     * the finish page, which is needed for minutes, not hours. Returns how many files were removed.
     */
    public static function purgeSessions(string $dir, int $olderThan, ?int $now = null): int
    {
        $now ??= time();
        $removed = 0;
        foreach (glob(rtrim($dir, '/') . '/sess_*') ?: [] as $file) {
            $mtime = @filemtime($file);
            if (is_file($file) && $mtime !== false && $mtime < $now - $olderThan && @unlink($file)) {
                $removed++;
            }
        }

        return $removed;
    }

    /** Environment variable that, when set, protects the setup wizard with a token (Docker platforms, one-click hosts). */
    public const SETUP_TOKEN_ENV = 'MARBLESEND_SETUP_TOKEN';

    /**
     * The setup token this server expects, from getenv(): null when none is configured (ordinary shared hosting, which
     * has no environment variables), so the wizard runs as before. A platform that publishes the container on a public
     * address before anyone has finished the setup sets it, and only someone who can read the platform's settings can
     * then start the wizard.
     */
    public static function setupToken(string|false $env): ?string
    {
        $token = is_string($env) ? trim($env) : '';

        return $token === '' ? null : $token;
    }

    /** Constant-time comparison of the token typed into the form with the configured one. */
    public static function setupTokenMatches(string $expected, string $given): bool
    {
        return $expected !== '' && hash_equals($expected, trim($given));
    }

    /**
     * The address the installation is set up with (APP_URL): the scheme of the request as the visitor saw it, the
     * Host header, and the folder of the installer URL. $https comes from SecurityHeaders::isHttps(), so a site behind
     * a TLS-terminating proxy (a Docker platform, a CDN) that forwards plain http with X-Forwarded-Proto: https is
     * stored as https; reading only $_SERVER['HTTPS'] stored http there, which the app then refuses outside local
     * development. The header can only turn http into https, never the other way round.
     */
    public static function appUrl(string $host, string $selfUrl, bool $https): string
    {
        return ($https ? 'https' : 'http') . '://' . ($host !== '' ? $host : 'localhost')
            . rtrim(dirname((string) strtok($selfUrl, '?')), '/');
    }

    /**
     * Fresh 32-byte AES-256-GCM key in the same format installerGenerateEncryptionKey() writes to config.php.
     */
    public static function generateKey(): string
    {
        return base64_encode(random_bytes(32));
    }
}
