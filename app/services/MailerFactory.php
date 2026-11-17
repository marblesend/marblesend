<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Config;
use App\Lib\Crypto;
use App\Lib\Db;
use App\Lib\DemoMode;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Builds a configured PHPMailer instance from a cm_smtp_profiles row
 * (password decrypted here — credentials never plaintext
 * outside this decrypt call and the DB column that holds them encrypted).
 */
final class MailerFactory
{
    /**
     * @throws SmtpProfileNotFoundException
     * @throws \App\Lib\CryptoDecryptException
     */
    public static function make(int $smtpProfileId): PHPMailer
    {
        $stmt = Db::pdo()->prepare('SELECT * FROM cm_smtp_profiles WHERE id = :id');
        $stmt->execute(['id' => $smtpProfileId]);
        $profile = $stmt->fetch();

        if ($profile === false) {
            throw new SmtpProfileNotFoundException("SMTP profile {$smtpProfileId} not found");
        }

        $providerType = (string) ($profile['provider_type'] ?? 'custom');

        if ($providerType === 'marblesend_ses') {
            // MarbleSend SES profiles never speak SMTP from this app: the License Server sends the
            // message itself (SmtpRelayService::sendRelayEmail(), used by WorkerRunner and
            // testSendCustom()). A previous "reserve SMTP credentials" flow was removed when the
            // server contract changed; failing loudly beats silently sending through a wrong path.
            throw new \LogicException('marblesend_ses profiles are sent via SmtpRelayService::sendRelayEmail(), not over SMTP.');
        }

        $host = (string) ($profile['host'] ?? '');
        $port = (int) ($profile['port'] ?? 587);
        $username = (string) ($profile['username'] ?? '');
        $password = !empty($profile['password_enc']) ? Crypto::decrypt((string) $profile['password_enc']) : '';
        $secure = (string) ($profile['secure'] ?? 'tls');

        $mailer = new PHPMailer(true);
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->isSMTP();
        $mailer->Host = $host;
        $mailer->Port = $port;
        $mailer->SMTPAuth = $username !== '';
        $mailer->Username = $username;
        $mailer->Password = $password;

        if ($secure === 'tls') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($secure === 'ssl') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mailer->SMTPSecure = '';
            $mailer->SMTPAutoTLS = false;
        }

        $mailer->setFrom((string) $profile['from_email'], (string) $profile['from_name']);

        return $mailer;
    }

    /**
     * Sets recipient/subject/body + the List-Unsubscribe header (RFC 8058) —
     * this doesn't require public/unsubscribe.php to exist yet,
     * just a well-formed URL value.
     *
     * @throws PHPMailerException
     */
    public static function prepareMessage(PHPMailer $mailer, string $toEmail, string $subject, string $htmlBody, string $unsubscribeUrl): void
    {
        $mailer->clearAddresses();
        $mailer->addAddress($toEmail);
        $mailer->Subject = $subject;
        $mailer->isHTML(true);
        $mailer->Body = $htmlBody;
        $mailer->AltBody = strip_tags($htmlBody);
        $mailer->addCustomHeader('List-Unsubscribe', "<{$unsubscribeUrl}>");
        $mailer->addCustomHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
    }

    /**
     * @return array{success: true}|array{success: false, smtp_error: string}
     */
    public static function testSend(int $smtpProfileId, string $toEmail): array
    {
        try {
            $stmt = Db::pdo()->prepare('SELECT * FROM cm_smtp_profiles WHERE id = :id');
            $stmt->execute(['id' => $smtpProfileId]);
            $profile = $stmt->fetch(\PDO::FETCH_ASSOC);

            if ($profile === false) {
                return ['success' => false, 'smtp_error' => 'SMTP profile not found'];
            }

            $rendered = TransactionalEmailTheme::renderSmtpTest($profile, $toEmail);

            return self::testSendCustom($smtpProfileId, $toEmail, $rendered['subject'], $rendered['html']);
        } catch (\Throwable $e) {
            return ['success' => false, 'smtp_error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: true}|array{success: false, smtp_error: string}
     */
    public static function testSendCustom(int $smtpProfileId, string $toEmail, string $subject, string $htmlBody, ?int $timeoutSec = null): array
    {
        if (DemoMode::enabled()) {
            // Every message that is not a campaign item (test sends, SMTP tests, system mail) passes through here.
            return ['success' => true];
        }

        try {
            $stmt = Db::pdo()->prepare('SELECT * FROM cm_smtp_profiles WHERE id = :id');
            $stmt->execute(['id' => $smtpProfileId]);
            $profile = $stmt->fetch();

            if ($profile === false) {
                return ['success' => false, 'smtp_error' => 'SMTP profile not found'];
            }

            if (($profile['provider_type'] ?? 'custom') === 'marblesend_ses') {
                $relayService = new SmtpRelayService();
                $senderMode = (string) ($profile['sender_mode'] ?? 'friendly_from');
                $relayService->sendRelayEmail(
                    idempotencyKey: 'test_' . bin2hex(random_bytes(8)),
                    to: $toEmail,
                    fromEmail: (string) $profile['from_email'],
                    fromName: (string) ($profile['from_name'] ?? 'MarbleSend'),
                    subject: $subject,
                    bodyHtml: $htmlBody,
                    // System/test mail has no contact; the relay still requires a URL on this
                    // install's domain for its mandatory footer and List-Unsubscribe headers.
                    unsubscribeUrl: rtrim((string) Config::get('APP_URL', ''), '/') . '/unsubscribe.php',
                    senderMode: $senderMode,
                    replyTo: (string) ($profile['from_email'])
                );

                return ['success' => true];
            }

            $mailer = self::make($smtpProfileId);
            if ($timeoutSec !== null && $timeoutSec > 0) {
                // For mail sent while a visitor waits (the password reset): a stuck SMTP server must not hold the request for
                // PHPMailer's default five minutes.
                $mailer->Timeout = $timeoutSec;
            }
            $mailer->Subject = $subject;
            $mailer->isHTML(true);
            $mailer->Body = $htmlBody;
            $mailer->AltBody = strip_tags($htmlBody);
            $mailer->clearAddresses();
            $mailer->addAddress($toEmail);
            $mailer->send();

            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'smtp_error' => $e->getMessage()];
        }
    }
}
