<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Json;
use App\Services\FeedbackService;

final class FeedbackController
{
    public const MAX_BUG_IMAGE_SIZE = 1048576; // 1 MB (strict limit for bug screenshots)

    public const MAX_TESTIMONIAL_IMAGE_SIZE = 2097152; // 2 MB (strict limit for testimonial avatars)

    public const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * GET /api/feedback — returns feedback submitted by the current admin.
     *
     * @param array<string,string> $params
     */
    public function list(array $params): void
    {
        $email = $this->currentUserEmail();
        Json::success(['data' => (new FeedbackService())->listForUser($email)]);
    }

    /**
     * POST /api/feedback — creates one feedback record for the current admin.
     *
     * @param array<string,string> $params
     */
    public function create(array $params): void
    {
        $this->requireCsrf();
        $input = $this->readInput();

        $type = trim((string) ($input['type'] ?? ''));
        $subject = trim((string) ($input['subject'] ?? ''));
        $message = trim((string) ($input['message'] ?? ''));
        $errors = [];

        if (!in_array($type, FeedbackService::TYPES, true)) {
            $errors['type'] = __('feedback.validation.type');
        }

        if ($subject === '') {
            $errors['subject'] = __('feedback.validation.subject_required');
        } elseif (mb_strlen($subject) > FeedbackService::MAX_SUBJECT_LENGTH) {
            $errors['subject'] = __('feedback.validation.subject_too_long');
        }

        if ($message === '') {
            $errors['message'] = __('feedback.validation.message_required');
        } elseif (mb_strlen($message) > FeedbackService::MAX_MESSAGE_LENGTH) {
            $errors['message'] = __('feedback.validation.message_too_long');
        }

        $attachmentFile = $_FILES['attachment'] ?? null;
        $attachmentPath = null;

        if (is_array($attachmentFile) && ($attachmentFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($type === 'request') {
                $errors['attachment'] = __('feedback.validation.attachment_not_allowed');
            } else {
                $attachmentError = $this->validateAttachment($attachmentFile, $type);
                if ($attachmentError !== null) {
                    $errors['attachment'] = $attachmentError;
                }
            }
        }

        if ($errors !== []) {
            Json::error(__('feedback.validation.failed'), 'VALIDATION_ERROR', ['fields' => $errors], 400);
        }

        if (is_array($attachmentFile) && ($attachmentFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && in_array($type, ['bug', 'testimonial'], true)) {
            $attachmentPath = $this->saveAttachment($attachmentFile);
        }

        $record = (new FeedbackService())->create($this->currentUserEmail(), $type, $subject, $message, $attachmentPath);
        Json::success(['data' => $record], 201);
    }

    /**
     * GET /api/feedback/attachment/:filename or /api/feedback/attachment?file=:filename
     * Securely stream feedback attachment. Session-authenticated admin only.
     *
     * @param array<string,string> $params
     */
    public function attachment(array $params): void
    {
        $filename = (string) ($params['filename'] ?? $_GET['file'] ?? '');

        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Attachment not found';
            exit;
        }

        $filePath = $this->getUploadDir() . DIRECTORY_SEPARATOR . $filename;

        if (!is_file($filePath)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Attachment not found';
            exit;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo !== false ? (finfo_file($finfo, $filePath) ?: 'application/octet-stream') : 'application/octet-stream';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        if (!array_key_exists($mime, self::ALLOWED_MIME_TYPES)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Forbidden';
            exit;
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($filePath));
        header('X-Content-Type-Options: nosniff');
        header('Content-Security-Policy: default-src \'none\'');
        header('Cache-Control: private, max-age=86400');

        readfile($filePath);
        exit;
    }

    /**
     * @param array<string,mixed> $file
     */
    private function validateAttachment(array $file, string $type): ?string
    {
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_OK);

        if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
            return $type === 'bug'
                ? __('feedback.validation.attachment_too_large_bug')
                : __('feedback.validation.attachment_too_large_testimonial');
        }

        if ($errorCode !== UPLOAD_ERR_OK) {
            return __('feedback.validation.failed');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $isUploaded = is_uploaded_file($tmpPath) || (PHP_SAPI === 'cli' && is_file($tmpPath));

        if ($tmpPath === '' || !$isUploaded) {
            return __('feedback.validation.failed');
        }

        $size = (int) ($file['size'] ?? 0);
        $maxSize = $type === 'bug' ? self::MAX_BUG_IMAGE_SIZE : self::MAX_TESTIMONIAL_IMAGE_SIZE;

        if ($size <= 0 || $size > $maxSize) {
            return $type === 'bug'
                ? __('feedback.validation.attachment_too_large_bug')
                : __('feedback.validation.attachment_too_large_testimonial');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo !== false ? (finfo_file($finfo, $tmpPath) ?: '') : '';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        if (!array_key_exists($mime, self::ALLOWED_MIME_TYPES)) {
            return __('feedback.validation.attachment_invalid_type');
        }

        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo === false) {
            return __('feedback.validation.attachment_invalid_type');
        }

        $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
        if (!in_array($imageInfo[2], $allowedTypes, true)) {
            return __('feedback.validation.attachment_invalid_type');
        }

        $contentSample = @file_get_contents($tmpPath, false, null, 0, 4096);
        if (is_string($contentSample)) {
            $lower = strtolower($contentSample);
            if (str_contains($lower, '<?php') || str_contains($lower, '<?=') || str_contains($lower, '<script')) {
                return __('feedback.validation.attachment_invalid_type');
            }
        }

        return null;
    }

    /**
     * @param array<string,mixed> $file
     */
    private function saveAttachment(array $file): string
    {
        $tmpPath = (string) $file['tmp_name'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo !== false ? (finfo_file($finfo, $tmpPath) ?: 'image/jpeg') : 'image/jpeg';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        $ext = self::ALLOWED_MIME_TYPES[$mime] ?? 'jpg';
        $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
        $uploadDir = $this->getUploadDir();
        $destination = $uploadDir . DIRECTORY_SEPARATOR . $randomName;

        if (is_uploaded_file($tmpPath)) {
            if (!move_uploaded_file($tmpPath, $destination)) {
                throw new \RuntimeException('Failed to save uploaded attachment.');
            }
        } else {
            if (!copy($tmpPath, $destination)) {
                throw new \RuntimeException('Failed to save test attachment.');
            }
        }

        chmod($destination, 0640);

        return $randomName;
    }

    private function getUploadDir(): string
    {
        $dir = dirname(__DIR__, 2) . '/storage/uploads/feedback';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        return $dir;
    }

    private function currentUserEmail(): string
    {
        return (string) ($_SESSION['admin_email'] ?? '');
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
    private function readInput(): array
    {
        if (!empty($_POST)) {
            return $_POST;
        }

        return $this->readJsonBody();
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
}
