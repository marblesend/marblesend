<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Crypto;
use App\Lib\Db;
use App\Lib\Json;
use App\Services\MailerFactory;

final class SmtpProfileController
{
    /**
     * @param array<string,string> $params
     */
    public function list(array $params): void
    {
        $stmt = Db::pdo()->query(
            'SELECT id, label, provider_type, sender_mode, host, port, secure, username, from_name, from_email,
                    rate_limit_sec, daily_send_cap, is_default
             FROM cm_smtp_profiles ORDER BY label ASC',
        );
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['provider_type'] = (string) ($row['provider_type'] ?? 'custom');
            $row['sender_mode'] = (string) ($row['sender_mode'] ?? 'friendly_from');
            $row['port'] = $row['port'] !== null ? (int) $row['port'] : null;
            $row['rate_limit_sec'] = (int) $row['rate_limit_sec'];
            $row['daily_send_cap'] = $row['daily_send_cap'] !== null ? (int) $row['daily_send_cap'] : null;
            $row['is_default'] = (bool) $row['is_default'];
        }

        // response never includes password — not
        // even a masked placeholder; that's a client-side display concern.
        Json::success(['data' => $rows]);
    }

    /**
     * @param array<string,string> $params
     */
    public function create(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readJsonBody();

        $errors = $this->validate($input, requirePassword: true);

        if ($errors !== []) {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => $errors], 400);
        }

        $pdo = Db::pdo();
        $providerType = ($input['provider_type'] ?? '') === 'marblesend_ses' ? 'marblesend_ses' : 'custom';

        $this->assertRoomForKind($pdo, $providerType);

        $passwordEnc = ($providerType === 'custom' && !empty($input['password']))
            ? Crypto::encrypt((string) $input['password'])
            : null;

        // lastInsertId() must be captured INSIDE the transaction closure —
        // see the warning on Db::transaction() for why.
        $id = Db::transaction(function () use ($pdo, $input, $passwordEnc): int {
            if (!empty($input['is_default'])) {
                $pdo->exec('UPDATE cm_smtp_profiles SET is_default = 0');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO cm_smtp_profiles (label, provider_type, sender_mode, host, port, secure, username, password_enc, from_name, from_email, rate_limit_sec, daily_send_cap, is_default)
                 VALUES (:label, :provider_type, :sender_mode, :host, :port, :secure, :username, :password_enc, :from_name, :from_email, :rate_limit_sec, :daily_send_cap, :is_default)',
            );
            $stmt->execute($this->bindValues($input, $passwordEnc));
            $newId = (int) $pdo->lastInsertId();
            self::keepOneDefault($pdo, $newId);

            return $newId;
        });

        Json::success(['id' => $id], 201);
    }

    /**
     * Refuses with 403 QUOTA_EXCEEDED when one more profile of $providerType would pass the limit of the signed licence
     * entitlements. Used wherever a profile becomes one of that kind: creating one and changing the kind of an existing one.
     */
    private function assertRoomForKind(\PDO $pdo, string $providerType): void
    {
        $licenseService = new \App\Services\LicenseService();
        $entitlements = $licenseService->getEntitlements();
        $maxSmtp = (int) ($entitlements['max_smtp_profiles'] ?? 2);
        $maxSes = (int) ($entitlements['max_ses_profiles'] ?? 1);

        if ($providerType === 'marblesend_ses') {
            $stmt = $pdo->query("SELECT COUNT(*) FROM cm_smtp_profiles WHERE provider_type = 'marblesend_ses'");
            $sesCount = (int) $stmt->fetchColumn();
            if ($sesCount >= $maxSes) {
                Json::error(
                    __('settings.smtp.quota_exceeded_ses', ['max' => $maxSes]),
                    'QUOTA_EXCEEDED',
                    ['current' => $sesCount, 'max' => $maxSes],
                    403
                );
            }

            return;
        }

        $stmt = $pdo->query("SELECT COUNT(*) FROM cm_smtp_profiles WHERE provider_type != 'marblesend_ses'");
        $smtpCount = (int) $stmt->fetchColumn();
        if ($smtpCount >= $maxSmtp) {
            Json::error(
                __('settings.smtp.quota_exceeded_custom', ['max' => $maxSmtp]),
                'QUOTA_EXCEEDED',
                ['current' => $smtpCount, 'max' => $maxSmtp],
                403
            );
        }
    }

    /**
     * @param array<string,string> $params
     */
    public function update(array $params): void
    {
        $this->requireCsrf();
        $id = (int) $params['id'];
        $input = $this->readJsonBody();

        $pdo = Db::pdo();
        $existing = $this->find($pdo, $id);

        if ($existing === null) {
            Json::error('SMTP profile not found', 'NOT_FOUND', [], 404);
        }

        $providerType = ($input['provider_type'] ?? $existing['provider_type'] ?? '') === 'marblesend_ses' ? 'marblesend_ses' : 'custom';
        $input['provider_type'] = $providerType;

        $errors = $this->validate($input, requirePassword: false);

        if ($errors !== []) {
            Json::error('Validation failed', 'VALIDATION_ERROR', ['fields' => $errors], 400);
        }

        // Changing the kind of a profile adds one to the other kind, so it is held to that kind's quota exactly as creating is.
        // Editing within the same kind is never refused (a profile above the quota, from a former Pro install, stays editable).
        $existingKind = ($existing['provider_type'] ?? '') === 'marblesend_ses' ? 'marblesend_ses' : 'custom';
        if ($providerType !== $existingKind) {
            $this->assertRoomForKind($pdo, $providerType);
        }

        $passwordEnc = null;
        if ($providerType === 'custom') {
            $passwordEnc = (!empty($input['password']))
                ? Crypto::encrypt((string) $input['password'])
                : $existing['password_enc'];
        }

        Db::transaction(function () use ($pdo, $input, $id, $passwordEnc): void {
            if (!empty($input['is_default'])) {
                $pdo->exec('UPDATE cm_smtp_profiles SET is_default = 0');
            }

            $stmt = $pdo->prepare(
                'UPDATE cm_smtp_profiles SET label=:label, provider_type=:provider_type, sender_mode=:sender_mode, host=:host, port=:port, secure=:secure,
                    username=:username, password_enc=:password_enc, from_name=:from_name, from_email=:from_email,
                    rate_limit_sec=:rate_limit_sec, daily_send_cap=:daily_send_cap, is_default=:is_default
                 WHERE id=:id',
            );
            $stmt->execute([...$this->bindValues($input, $passwordEnc), 'id' => $id]);
            self::keepOneDefault($pdo, $id);
        });

        Json::success(['id' => $id]);
    }

    /**
     * @param array<string,string> $params
     */
    public function delete(array $params): void
    {
        $this->requireCsrf();
        $id = (int) $params['id'];
        $pdo = Db::pdo();

        if ($this->isSmtpProfileInUse($pdo, $id)) {
            Json::error(__('settings.smtp.error.in_use'), 'CONFLICT', [], 409);
        }

        $stmt = $pdo->prepare('DELETE FROM cm_smtp_profiles WHERE id = :id');
        $stmt->execute(['id' => $id]);

        Json::success(['deleted' => $stmt->rowCount() > 0]);
    }

    private function isSmtpProfileInUse(\PDO $pdo, int $id): bool
    {
        $autoStmt = $pdo->prepare('SELECT COUNT(*) FROM cm_autoresponders WHERE smtp_profile_id = :id');
        $autoStmt->execute(['id' => $id]);
        if ((int) $autoStmt->fetchColumn() > 0) {
            return true;
        }

        $schedStmt = $pdo->prepare('SELECT COUNT(*) FROM cm_schedules WHERE smtp_profile_id = :id');
        $schedStmt->execute(['id' => $id]);

        return (int) $schedStmt->fetchColumn() > 0;
    }

    /**
     * @param array<string,string> $params
     */
    public function testSend(array $params): void
    {
        $this->requireCsrf();
        $id = (int) $params['id'];
        $input = $this->readJsonBody();
        $to = trim((string) ($input['to'] ?? ''));

        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            Json::error('Invalid recipient email', 'VALIDATION_ERROR', [], 400);
        }

        // Always HTTP 200 — an SMTP failure is a result, not an API error.
        Json::success(MailerFactory::testSend($id, $to));
    }

    private function requireCsrf(): void
    {
        if (!Auth::verifyCsrf((string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
            Json::error('Invalid CSRF token', 'FORBIDDEN', [], 403);
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');

        if ($raw === false || $raw === '') {
            return [];
        }

        try {
            $decoded = Json::decode($raw);
        } catch (\JsonException) {
            Json::error('Malformed JSON body', 'VALIDATION_ERROR', [], 400);
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,string>
     */
    private function validate(array $input, bool $requirePassword): array
    {
        $errors = [];

        if (trim((string) ($input['label'] ?? '')) === '') {
            $errors['label'] = 'required';
        }

        if (!filter_var($input['from_email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            $errors['from_email'] = 'invalid email';
        }

        $providerType = ($input['provider_type'] ?? '') === 'marblesend_ses' ? 'marblesend_ses' : 'custom';

        if ($providerType === 'custom') {
            if (trim((string) ($input['host'] ?? '')) === '') {
                $errors['host'] = 'required';
            }

            if (!in_array($input['secure'] ?? '', ['tls', 'ssl', 'none'], true)) {
                $errors['secure'] = 'must be one of tls, ssl, none';
            }

            if ($requirePassword && trim((string) ($input['username'] ?? '')) !== '' && trim((string) ($input['password'] ?? '')) === '') {
                $errors['password'] = 'required';
            }
        }

        return $errors;
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    private function bindValues(array $input, ?string $passwordEnc): array
    {
        $providerType = ($input['provider_type'] ?? '') === 'marblesend_ses' ? 'marblesend_ses' : 'custom';
        $senderMode = in_array($input['sender_mode'] ?? '', ['friendly_from', 'dns_verified'], true)
            ? $input['sender_mode']
            : 'friendly_from';

        if ($providerType === 'marblesend_ses') {
            return [
                'label' => (string) $input['label'],
                'provider_type' => 'marblesend_ses',
                'sender_mode' => $senderMode,
                'host' => null,
                'port' => null,
                'secure' => 'tls',
                'username' => null,
                'password_enc' => null,
                'from_name' => (string) ($input['from_name'] ?? ''),
                'from_email' => (string) $input['from_email'],
                'rate_limit_sec' => (int) ($input['rate_limit_sec'] ?? 5),
                'daily_send_cap' => isset($input['daily_send_cap']) && $input['daily_send_cap'] !== null ? (int) $input['daily_send_cap'] : null,
                'is_default' => !empty($input['is_default']) ? 1 : 0,
            ];
        }

        return [
            'label' => (string) $input['label'],
            'provider_type' => 'custom',
            'sender_mode' => $senderMode,
            'host' => (string) $input['host'],
            'port' => (int) ($input['port'] ?? 587),
            'secure' => (string) $input['secure'],
            'username' => (string) ($input['username'] ?? ''),
            'password_enc' => $passwordEnc ?? '',
            'from_name' => (string) ($input['from_name'] ?? ''),
            'from_email' => (string) $input['from_email'],
            'rate_limit_sec' => (int) ($input['rate_limit_sec'] ?? 5),
            'daily_send_cap' => isset($input['daily_send_cap']) && $input['daily_send_cap'] !== null ? (int) $input['daily_send_cap'] : null,
            'is_default' => !empty($input['is_default']) ? 1 : 0,
        ];
    }

    /**
     * Campaigns, the Cloud Relay card and the domain settings follow the default profile, so a list with profiles always
     * keeps one. When a save leaves none (the first profile saved without the box ticked, or the only default profile
     * saved with the box unticked, which a click on the already ticked box does), the profile just saved stays or
     * becomes the default.
     */
    private static function keepOneDefault(\PDO $pdo, int $savedId): void
    {
        if ((int) $pdo->query('SELECT COUNT(*) FROM cm_smtp_profiles WHERE is_default = 1')->fetchColumn() > 0) {
            return;
        }
        $pdo->prepare('UPDATE cm_smtp_profiles SET is_default = 1 WHERE id = :id')->execute(['id' => $savedId]);
    }

    /**
     * @return array<string,mixed>|null
     */
    private function find(\PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM cm_smtp_profiles WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }
}
