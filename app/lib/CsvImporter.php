<?php

declare(strict_types=1);

namespace App\Lib;

use PDO;

/**
 * CSV contact import + the shared upsert primitive both CSV import
 * and `POST /api/contacts` (single upsert) use — one upsert implementation,
 * not duplicated logic in two places.
 */
final class CsvImporter
{
    public const CHUNK_SIZE = 500;

    /**
     * @param array{email:string,name?:string,tags?:string} $columnMap CSV header names (case-insensitive) to resolve, keyed by logical field. Only 'email' is required.
     * @param int[]|null $groupIds groups every imported row is added to (null = General for new contacts only)
     * @return array{inserted:int,updated:int,skipped:int,skipped_rows:array<int,array{line:int,reason:string}>}
     * @throws \InvalidArgumentException if the email column can't be resolved from the header row
     */
    public static function import(string $filePath, array $columnMap, ?string $consentSource = null, ?array $groupIds = null): array
    {
        $handle = fopen($filePath, 'rb');

        if ($handle === false) {
            throw new \InvalidArgumentException("Could not open CSV file: {$filePath}");
        }

        try {
            $header = fgetcsv($handle);

            if ($header === false) {
                throw new \InvalidArgumentException('CSV file is empty or has no header row.');
            }

            $columnIndex = self::resolveColumnIndex($header, $columnMap);

            $rows = [];
            $line = 1;

            while (($row = fgetcsv($handle)) !== false) {
                $line++;

                if (count($row) === 1 && $row[0] === null) {
                    continue; // blank line — fgetcsv() returns [null] for these
                }

                $rows[] = ['line' => $line, 'data' => $row];
            }
        } finally {
            fclose($handle);
        }

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $skippedRows = [];

        foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
            Db::transaction(function () use ($chunk, $columnIndex, $consentSource, $groupIds, &$inserted, &$updated, &$skipped, &$skippedRows): void {
                foreach ($chunk as $entry) {
                    $data = $entry['data'];
                    $email = trim((string) ($data[$columnIndex['email']] ?? ''));
                    $name = isset($columnIndex['name']) ? trim((string) ($data[$columnIndex['name']] ?? '')) : '';
                    $tagsRaw = isset($columnIndex['tags']) ? (string) ($data[$columnIndex['tags']] ?? '') : '';
                    $tags = array_values(array_filter(array_map('trim', explode(',', $tagsRaw)), static fn (string $t): bool => $t !== ''));

                    try {
                        $result = self::upsertOne($email, $name, $tags, null, [], $consentSource, false, $groupIds);

                        if ($result['created']) {
                            $inserted++;
                        } else {
                            $updated++;
                        }
                    } catch (\InvalidArgumentException $e) {
                        $skipped++;
                        $skippedRows[] = ['line' => $entry['line'], 'reason' => $e->getMessage()];
                    }
                }
            });
        }

        return ['inserted' => $inserted, 'updated' => $updated, 'skipped' => $skipped, 'skipped_rows' => $skippedRows];
    }

    /**
     * Shared upsert/merge used by CSV import AND POST /api/contacts AND
     * signup-page/WP-form submissions. Normalizes email to lowercase,
     * validates it, merges tags/custom_fields into an existing contact
     * rather than overwriting them, and NEVER touches `status` on update
     * (this is the one write path guaranteed not to
     * downgrade an active contact; a suppressed contact resubscribing is
     * handled by the CALLER via ContactStatus::reactivate(), not here).
     *
     * $requireOptIn controls the NEW-contact path only: false (the
     * default) always inserts 'active' — this is what CSV import and manual
     * admin adds without an explicit opt-in choice use. true inserts
     * 'pending' with a fresh confirm_token (7-day expiry) and consent_at —
     * queueing the actual confirmation email is the caller's job (see
     * DoubleOptInService::queueConfirmation()), kept out of this lib class
     * to avoid it depending on TemplateEngine/the queue table.
     *
     * @param string[] $tags
     * @param array<string,mixed> $customFields
     * @param int[]|null $groupIds explicit groups to ADD the contact to; null = General for a NEW contact, untouched for an existing one
     * @return array{id:int,created:bool,status:string}
     * @throws \InvalidArgumentException on an invalid email
     */
    public static function upsertOne(
        string $email,
        string $name,
        array $tags = [],
        ?string $externalRef = null,
        array $customFields = [],
        ?string $consentSource = null,
        bool $requireOptIn = false,
        ?array $groupIds = null,
    ): array {
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException("invalid email: '{$email}'");
        }

        $pdo = Db::pdo();

        $stmt = $pdo->prepare('SELECT id, tags, custom_fields, status FROM cm_contacts WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $existing = $stmt->fetch();

        if ($existing !== false) {
            $existingTags = is_array($decoded = Json::decode((string) ($existing['tags'] ?? 'null'))) ? $decoded : [];
            $existingCustomFields = is_array($decoded = Json::decode((string) ($existing['custom_fields'] ?? 'null'))) ? $decoded : [];

            $mergedTags = array_values(array_unique([...$existingTags, ...$tags]));
            $mergedCustomFields = [...$existingCustomFields, ...$customFields];

            $update = $pdo->prepare(
                'UPDATE cm_contacts SET name = :name, tags = :tags, custom_fields = :custom_fields, external_ref = COALESCE(:external_ref, external_ref) WHERE id = :id',
            );
            $update->execute([
                'name' => $name !== '' ? $name : self::currentName($pdo, (int) $existing['id']),
                'tags' => Json::encode($mergedTags),
                'custom_fields' => Json::encode($mergedCustomFields),
                'external_ref' => $externalRef,
                'id' => $existing['id'],
            ]);

            if ($groupIds !== null) {
                ContactGroups::add((int) $existing['id'], $groupIds, $pdo);
            } else {
                ContactGroups::ensureAtLeastOne((int) $existing['id'], $pdo);
            }

            return ['id' => (int) $existing['id'], 'created' => false, 'status' => (string) $existing['status']];
        }

        $status = $requireOptIn ? 'pending' : 'active';
        $confirmToken = $requireOptIn ? Uuid::v4() : null;

        $insert = $pdo->prepare(
            'INSERT INTO cm_contacts
                (email, name, tags, custom_fields, external_ref, unsubscribe_token, status,
                 consent_source, consent_at, confirm_token, confirm_token_expires_at)
             VALUES
                (:email, :name, :tags, :custom_fields, :external_ref, :unsubscribe_token, :status,
                 :consent_source, :consent_at, :confirm_token, :confirm_token_expires_at)',
        );
        $insert->execute([
            'email' => $email,
            'name' => $name,
            'tags' => Json::encode($tags),
            'custom_fields' => Json::encode($customFields),
            'external_ref' => $externalRef,
            'unsubscribe_token' => Uuid::v4(),
            'status' => $status,
            'consent_source' => $consentSource,
            'consent_at' => $consentSource !== null ? gmdate('Y-m-d H:i:s') : null,
            'confirm_token' => $confirmToken,
            'confirm_token_expires_at' => $confirmToken !== null ? gmdate('Y-m-d H:i:s', time() + 7 * 86400) : null,
        ]);

        $newId = (int) $pdo->lastInsertId();
        ContactGroups::add($newId, $groupIds ?? [], $pdo);

        return ['id' => $newId, 'created' => true, 'status' => $status];
    }

    /**
     * @param string[] $header
     * @param array{email:string,name?:string,tags?:string} $columnMap
     * @return array<string,int>
     */
    private static function resolveColumnIndex(array $header, array $columnMap): array
    {
        $normalizedHeader = array_map(static fn (string $h): string => strtolower(trim($h)), $header);
        $index = [];

        foreach ($columnMap as $field => $wantedHeader) {
            $position = array_search(strtolower(trim($wantedHeader)), $normalizedHeader, true);

            if ($position !== false) {
                $index[$field] = $position;
            } elseif ($field === 'email') {
                throw new \InvalidArgumentException("Kolom email tidak ditemukan (dicari: '{$wantedHeader}').");
            }
        }

        return $index;
    }

    private static function currentName(PDO $pdo, int $id): string
    {
        $stmt = $pdo->prepare('SELECT name FROM cm_contacts WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return (string) $stmt->fetchColumn();
    }
}
