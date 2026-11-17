<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Db;
use App\Lib\Json;
use PDO;

final class ApiKeyService
{
    public const VALID_SCOPES = [
        'contacts:write',
        'campaigns:send',
        'schedules:manage',
    ];

    /**
     * @return array<int, array{id: string, name: string, prefix: string, scopes: string[], created_at: string, last_used_at: ?string}>
     */
    public function listKeys(): array
    {
        $pdo = Db::pdo();
        $stmt = $pdo->query('SELECT id, label, key_hash, scopes, last_used_at, created_at FROM cm_api_keys WHERE revoked_at IS NULL ORDER BY created_at DESC');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];

        foreach ($rows as $row) {
            $scopes = Json::decode((string) $row['scopes']);
            $result[] = [
                'id' => (string) $row['id'],
                'name' => (string) $row['label'],
                'prefix' => 'ms_live_' . substr((string) $row['key_hash'], 0, 8) . '...',
                'scopes' => is_array($scopes) ? array_values($scopes) : [],
                'created_at' => (string) $row['created_at'],
                'last_used_at' => isset($row['last_used_at']) ? (string) $row['last_used_at'] : null,
            ];
        }

        return $result;
    }

    /**
     * @param string[] $scopes
     * @return array{id: string, name: string, prefix: string, key: string, scopes: string[], created_at: string}
     */
    public function createKey(string $name, array $scopes): array
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('API key name cannot be empty.');
        }

        $validScopes = array_values(array_intersect($scopes, self::VALID_SCOPES));
        if (empty($validScopes)) {
            throw new \InvalidArgumentException('At least one valid scope is required.');
        }

        $plainKey = 'ms_live_' . bin2hex(random_bytes(24));
        $keyHash = hash('sha256', $plainKey);
        $id = sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            random_int(0, 0xffff),
            random_int(0, 0xffff),
            random_int(0, 0xffff),
            random_int(0, 0x0fff) | 0x4000,
            random_int(0, 0x3fff) | 0x8000,
            random_int(0, 0xffff),
            random_int(0, 0xffff),
            random_int(0, 0xffff)
        );
        $prefix = substr($plainKey, 0, 16) . '...';
        $now = gmdate('Y-m-d H:i:s');

        $pdo = Db::pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO cm_api_keys (id, label, key_hash, scopes, created_at)
             VALUES (:id, :label, :key_hash, :scopes, :created_at)'
        );
        $stmt->execute([
            'id' => $id,
            'label' => $name,
            'key_hash' => $keyHash,
            'scopes' => Json::encode($validScopes),
            'created_at' => $now,
        ]);

        return [
            'id' => $id,
            'name' => $name,
            'prefix' => $prefix,
            'key' => $plainKey,
            'scopes' => $validScopes,
            'created_at' => $now,
        ];
    }

    public function revokeKey(string $id): bool
    {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare('UPDATE cm_api_keys SET revoked_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * @return array{authenticated: bool, forbidden?: bool, key?: array{id: string, name: string, scopes: string[]}}
     */
    public function authenticate(string $plainToken, ?string $requiredScope = null): array
    {
        $plainToken = trim($plainToken);
        if (!str_starts_with($plainToken, 'ms_live_')) {
            return ['authenticated' => false];
        }

        $tokenHash = hash('sha256', $plainToken);
        $pdo = Db::pdo();
        $stmt = $pdo->prepare('SELECT id, label, scopes FROM cm_api_keys WHERE key_hash = :hash AND revoked_at IS NULL LIMIT 1');
        $stmt->execute(['hash' => $tokenHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return ['authenticated' => false];
        }

        $decodedScopes = Json::decode((string) $row['scopes']);
        $scopes = is_array($decodedScopes) ? array_values($decodedScopes) : [];

        if ($requiredScope !== null && !in_array($requiredScope, $scopes, true)) {
            return [
                'authenticated' => true,
                'forbidden' => true,
                'key' => [
                    'id' => (string) $row['id'],
                    'name' => (string) $row['label'],
                    'scopes' => $scopes,
                ],
            ];
        }

        // Update last_used_at
        $updateStmt = $pdo->prepare('UPDATE cm_api_keys SET last_used_at = NOW() WHERE id = :id');
        $updateStmt->execute(['id' => $row['id']]);

        return [
            'authenticated' => true,
            'forbidden' => false,
            'key' => [
                'id' => (string) $row['id'],
                'name' => (string) $row['label'],
                'scopes' => $scopes,
            ],
        ];
    }
}
