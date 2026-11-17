<?php

declare(strict_types=1);

namespace App\Lib;

use PDO;

/**
 * Single authority for cm_contact_groups membership (contacts <-> groups, many-to-many).
 * Invariant: a contact always belongs to at least one group — falls back to the default
 * `General` group (cm_groups.is_default = 1).
 */
final class ContactGroups
{
    public static function defaultGroupId(?PDO $pdo = null): int
    {
        $pdo ??= Db::pdo();
        $id = $pdo->query('SELECT id FROM cm_groups WHERE is_default = 1 ORDER BY id LIMIT 1')->fetchColumn();

        return $id === false ? 0 : (int) $id;
    }

    /**
     * @param mixed $raw
     * @return int[] unique positive ints
     */
    public static function normalizeIds(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $ids = array_map('intval', array_filter($raw, static fn ($v): bool => is_int($v) || (is_string($v) && ctype_digit($v))));

        return array_values(array_unique(array_filter($ids, static fn (int $i): bool => $i > 0)));
    }

    /**
     * Keeps only ids that exist in cm_groups.
     *
     * @param int[] $ids
     * @return int[]
     */
    public static function existingIds(array $ids, ?PDO $pdo = null): array
    {
        if ($ids === []) {
            return [];
        }

        $pdo ??= Db::pdo();
        $stmt = $pdo->prepare('SELECT id FROM cm_groups WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
        $stmt->execute(array_values($ids));

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Adds memberships (never removes). Unknown group ids are ignored; an empty/invalid set adds General.
     *
     * @param int[] $groupIds
     */
    public static function add(int $contactId, array $groupIds, ?PDO $pdo = null): void
    {
        $pdo ??= Db::pdo();
        $valid = self::existingIds($groupIds, $pdo);

        if ($valid === []) {
            $valid = [self::defaultGroupId($pdo)];
        }

        $stmt = $pdo->prepare('INSERT IGNORE INTO cm_contact_groups (contact_id, group_id) VALUES (:contact_id, :group_id)');

        foreach ($valid as $groupId) {
            if ($groupId > 0) {
                $stmt->execute(['contact_id' => $contactId, 'group_id' => $groupId]);
            }
        }
    }

    /**
     * Replaces the contact's memberships with exactly $groupIds (General if none are valid).
     *
     * @param int[] $groupIds
     */
    public static function replace(int $contactId, array $groupIds, ?PDO $pdo = null): void
    {
        $pdo ??= Db::pdo();
        $valid = self::existingIds($groupIds, $pdo);

        if ($valid === []) {
            $valid = [self::defaultGroupId($pdo)];
        }

        $placeholders = implode(',', array_fill(0, count($valid), '?'));
        $del = $pdo->prepare("DELETE FROM cm_contact_groups WHERE contact_id = ? AND group_id NOT IN ({$placeholders})");
        $del->execute([$contactId, ...$valid]);

        self::add($contactId, $valid, $pdo);
    }

    public static function remove(int $contactId, int $groupId, ?PDO $pdo = null): void
    {
        $pdo ??= Db::pdo();
        $stmt = $pdo->prepare('DELETE FROM cm_contact_groups WHERE contact_id = :contact_id AND group_id = :group_id');
        $stmt->execute(['contact_id' => $contactId, 'group_id' => $groupId]);

        self::ensureAtLeastOne($contactId, $pdo);
    }

    public static function ensureAtLeastOne(int $contactId, ?PDO $pdo = null): void
    {
        $pdo ??= Db::pdo();
        $stmt = $pdo->prepare('SELECT 1 FROM cm_contact_groups WHERE contact_id = :id LIMIT 1');
        $stmt->execute(['id' => $contactId]);

        if ($stmt->fetchColumn() === false) {
            self::add($contactId, [], $pdo);
        }
    }

    /**
     * Contacts that lost their last membership (e.g. after a group was deleted) go back to General.
     */
    public static function backfillOrphans(?PDO $pdo = null): void
    {
        $pdo ??= Db::pdo();
        $default = self::defaultGroupId($pdo);

        if ($default === 0) {
            return;
        }

        $pdo->prepare(
            'INSERT IGNORE INTO cm_contact_groups (contact_id, group_id)
             SELECT c.id, :gid FROM cm_contacts c
             WHERE NOT EXISTS (SELECT 1 FROM cm_contact_groups cg WHERE cg.contact_id = c.id)',
        )->execute(['gid' => $default]);
    }

    /**
     * @param int[] $contactIds
     * @return array<int, array<int, array{id:int,name:string}>> contact_id => groups
     */
    public static function forContacts(array $contactIds, ?PDO $pdo = null): array
    {
        if ($contactIds === []) {
            return [];
        }

        $pdo ??= Db::pdo();
        $stmt = $pdo->prepare(
            'SELECT cg.contact_id, g.id, g.name FROM cm_contact_groups cg JOIN cm_groups g ON g.id = cg.group_id
             WHERE cg.contact_id IN (' . implode(',', array_fill(0, count($contactIds), '?')) . ') ORDER BY g.is_default DESC, g.name ASC',
        );
        $stmt->execute(array_values($contactIds));

        $out = [];

        foreach ($stmt->fetchAll() as $row) {
            $out[(int) $row['contact_id']][] = ['id' => (int) $row['id'], 'name' => (string) $row['name']];
        }

        return $out;
    }

    /**
     * Deletes a group and its memberships (never the contacts). Things that targeted the group can no longer
     * work, so they are disabled rather than left running silently with an empty audience: group-triggered
     * autoresponders and schedules whose segment_filter lists the group. Contacts left without any group
     * return to General.
     */
    public static function delete(int $groupId, ?PDO $pdo = null): void
    {
        $pdo ??= Db::pdo();

        Db::transaction(static function () use ($pdo, $groupId): void {
            $pdo->prepare('UPDATE cm_autoresponders SET enabled = 0 WHERE trigger_group_id = :id')->execute(['id' => $groupId]);
            $pdo->prepare(
                "UPDATE cm_schedules SET enabled = 0 WHERE segment_filter IS NOT NULL
                 AND JSON_CONTAINS(JSON_EXTRACT(segment_filter, '$.groupIds'), :gid)",
            )->execute(['gid' => (string) $groupId]);
            $pdo->prepare(
                "UPDATE cm_automation_rules SET is_active = 0 WHERE trigger_event IN ('contact.group_added', 'contact.group_removed')
                 AND CAST(JSON_EXTRACT(trigger_config, '$.group_id') AS UNSIGNED) = :gid",
            )->execute(['gid' => $groupId]);
            $pdo->prepare('DELETE FROM cm_groups WHERE id = :id')->execute(['id' => $groupId]);
            self::backfillOrphans($pdo);
        });
    }
}
