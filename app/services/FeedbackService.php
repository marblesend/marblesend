<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Db;
use PDO;
use RuntimeException;

/**
 * Persistence for user-submitted feedback. Admin tooling can reuse this table
 * later without changing the user-facing submission contract.
 */
final class FeedbackService
{
    public const TYPES = ['request', 'bug', 'testimonial'];

    public const MAX_SUBJECT_LENGTH = 255;

    public const MAX_MESSAGE_LENGTH = 10000;

    /**
     * @return array<int,array<string,mixed>>
     */
    public function listForUser(string $email): array
    {
        $stmt = Db::pdo()->prepare(
            'SELECT id, type, subject, message, attachment_path, status, submitted_by_email, created_at, updated_at
             FROM cm_feedback
             WHERE submitted_by_email = :email
             ORDER BY created_at DESC, id DESC',
        );
        $stmt->execute(['email' => $email]);

        return array_map(fn (array $row): array => $this->normalize($row), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * @return array<string,mixed>
     */
    public function create(
        string $email,
        string $type,
        string $subject,
        string $message,
        ?string $attachmentPath = null,
    ): array {
        $stmt = Db::pdo()->prepare(
            'INSERT INTO cm_feedback (type, subject, message, attachment_path, submitted_by_email)
             VALUES (:type, :subject, :message, :attachment_path, :email)',
        );
        $stmt->execute([
            'type' => $type,
            'subject' => $subject,
            'message' => $message,
            'attachment_path' => $attachmentPath,
            'email' => $email,
        ]);

        $id = (int) Db::pdo()->lastInsertId();
        $select = Db::pdo()->prepare(
            'SELECT id, type, subject, message, attachment_path, status, submitted_by_email, created_at, updated_at
             FROM cm_feedback WHERE id = :id AND submitted_by_email = :email',
        );
        $select->execute(['id' => $id, 'email' => $email]);
        $row = $select->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new RuntimeException('Feedback record was not created.');
        }

        return $this->normalize($row);
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['attachment_path'] = $row['attachment_path'] !== null ? (string) $row['attachment_path'] : null;

        return $row;
    }
}
