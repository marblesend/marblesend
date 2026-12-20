<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Config;
use App\Lib\RateLimiter;

/**
 * Receiving end of the owner's own account mail (sign-up verification and password reset) sent by a sibling
 * application over HTTPS. It is an internal hook, not a product feature: there is no settings screen and no
 * API-key scope, and the route answers 404 unless INTERNAL_MAIL_SECRET (32+ characters) is set in config.php.
 *
 * The caller proves itself twice with the same shared secret: `Authorization: Bearer <secret>` and
 * `X-MarbleSend-Signature: t=<unix>,v1=<hex HMAC-SHA256 of "<t>.<raw body>">`. The timestamp must be within
 * TIMESTAMP_TOLERANCE_SEC of now, which limits replay. Both comparisons are constant time and both run before the body is parsed.
 *
 * What it will and will not send:
 *  - exactly one recipient, a valid address with no line breaks;
 *  - only the purposes in PURPOSES; the caller's `from` is ignored and the mail leaves through the default SMTP profile;
 *  - subject and body are size capped, and the plain-text part is ignored (the mailer derives one from the HTML);
 *  - hourly limits per recipient and overall, so a leaked secret cannot turn the install into a spam source.
 *
 * Nothing about the message is logged: no recipient, no subject, no body, no SMTP error text.
 */
final class SystemMailGateway
{
    public const CONFIG_KEY = 'INTERNAL_MAIL_SECRET';
    public const MIN_SECRET_LENGTH = 32;
    public const MAX_BODY_BYTES = 262144;
    public const TIMESTAMP_TOLERANCE_SEC = 300;
    public const MAIL_TIMEOUT_SEC = 4;
    public const MAX_SUBJECT_CHARS = 200;
    public const MAX_HTML_BYTES = 131072;
    public const RECIPIENT_LIMIT = 5;
    public const GLOBAL_LIMIT = 120;
    public const WINDOW_SEC = 3600;

    /** Purposes the sibling application sends; anything else is refused. */
    public const PURPOSES = ['email_verify', 'password_reset'];

    /** @var callable(int, string, string, string, int): array{success: bool} */
    private $send;

    /** @var callable(): ?int */
    private $profileId;

    /** @var callable(string, int, int): bool */
    private $hit;

    /**
     * The callables exist so tests can run without a database or an SMTP server; production passes none.
     *
     * @param ?callable(int, string, string, string, int): array{success: bool} $send
     * @param ?callable(): ?int $profileId
     * @param ?callable(string, int, int): bool $hit
     */
    public function __construct(?callable $send = null, ?callable $profileId = null, ?callable $hit = null)
    {
        $this->send = $send ?? [MailerFactory::class, 'testSendCustom'];
        $this->profileId = $profileId ?? [AdminAlertService::class, 'defaultProfileId'];
        $this->hit = $hit ?? [RateLimiter::class, 'hit'];
    }

    /**
     * @return array{status: int, body: array<string, mixed>}
     */
    public function handle(?string $rawBody, ?string $authorization, ?string $signature, ?int $now = null): array
    {
        $secret = Config::get(self::CONFIG_KEY);
        if (!is_string($secret) || strlen($secret) < self::MIN_SECRET_LENGTH) {
            return self::fail(404, 'NOT_FOUND', 'Not found.');
        }

        $token = '';
        if ($authorization !== null && preg_match('/^Bearer\s+(\S+)$/i', trim($authorization), $m) === 1) {
            $token = $m[1];
        }
        if ($token === '' || !hash_equals($secret, $token)) {
            return self::fail(401, 'UNAUTHORIZED', 'Unauthorized.');
        }

        if ($rawBody === null) {
            return self::fail(413, 'PAYLOAD_TOO_LARGE', 'Request body too large.');
        }

        $now ??= time();
        if (!self::signatureValid($rawBody, (string) $signature, $secret, $now)) {
            return self::fail(401, 'UNAUTHORIZED', 'Unauthorized.');
        }

        $message = self::parse($rawBody);
        if (is_string($message)) {
            return self::fail(400, 'VALIDATION_ERROR', $message);
        }

        $recipientKey = 'sysmail:to:' . hash('sha256', strtolower($message['to']));
        if (!($this->hit)($recipientKey, self::RECIPIENT_LIMIT, self::WINDOW_SEC)
            || !($this->hit)('sysmail:all', self::GLOBAL_LIMIT, self::WINDOW_SEC)) {
            return self::fail(429, 'RATE_LIMITED', 'Too many messages.');
        }

        $profileId = ($this->profileId)();
        if ($profileId === null) {
            error_log('[SystemMail] not sent: no SMTP profile configured');

            return self::fail(503, 'NOT_CONFIGURED', 'No SMTP profile is configured.');
        }

        $result = ($this->send)($profileId, $message['to'], $message['subject'], $message['html'], self::MAIL_TIMEOUT_SEC);
        if ($result['success'] !== true) {
            error_log('[SystemMail] not sent: SMTP refused or unreachable');

            return self::fail(502, 'MAIL_FAILED', 'The message could not be sent.');
        }

        return ['status' => 200, 'body' => ['ok' => true]];
    }

    private static function signatureValid(string $rawBody, string $header, string $secret, int $now): bool
    {
        if (preg_match('/^t=(\d{1,12}),v1=([0-9a-f]{64})$/', trim($header), $m) !== 1) {
            return false;
        }
        $timestamp = (int) $m[1];
        if (abs($now - $timestamp) > self::TIMESTAMP_TOLERANCE_SEC) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret), $m[2]);
    }

    /**
     * @return array{to: string, subject: string, html: string}|string a validated message, or the reason it was refused
     */
    private static function parse(string $rawBody): array|string
    {
        try {
            $data = json_decode($rawBody, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return 'Malformed JSON body.';
        }
        if (!is_array($data)) {
            return 'Malformed JSON body.';
        }

        $to = $data['to'] ?? null;
        if (!is_string($to) || strlen($to) > 254 || preg_match('/[\r\n]/', $to) === 1
            || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return 'A single valid recipient is required.';
        }

        $purpose = $data['purpose'] ?? null;
        if (!is_string($purpose) || !in_array($purpose, self::PURPOSES, true)) {
            return 'Unsupported purpose.';
        }

        $subject = $data['subject'] ?? null;
        if (!is_string($subject) || $subject === '' || mb_strlen($subject) > self::MAX_SUBJECT_CHARS
            || preg_match('/[\r\n]/', $subject) === 1) {
            return 'A subject of up to ' . self::MAX_SUBJECT_CHARS . ' characters on one line is required.';
        }

        $html = $data['html'] ?? null;
        if (!is_string($html) || $html === '' || strlen($html) > self::MAX_HTML_BYTES) {
            return 'An HTML body of up to ' . self::MAX_HTML_BYTES . ' bytes is required.';
        }

        return ['to' => $to, 'subject' => $subject, 'html' => $html];
    }

    /**
     * @return array{status: int, body: array<string, mixed>}
     */
    private static function fail(int $status, string $code, string $message): array
    {
        return ['status' => $status, 'body' => ['error' => $message, 'code' => $code, 'details' => []]];
    }
}
