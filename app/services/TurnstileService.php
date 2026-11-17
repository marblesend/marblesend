<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Crypto;
use App\Lib\Db;
use App\Lib\Json;

/**
 * Optional Cloudflare Turnstile check for the PUBLIC signup pages. Keys are per installation (each buyer
 * creates their own free widget): the site key is public and stored plain, the secret key is encrypted with Crypto
 * like every other credential. When either key is missing the whole feature is OFF and signup behaves exactly as
 * before (honeypot + per-IP + per-address limits).
 *
 * FAILURE POLICY (deliberate): a missing/invalid token is rejected; but if Cloudflare's siteverify endpoint is
 * unreachable or answers garbage, verify() FAILS OPEN and logs. Rejecting during a Cloudflare outage would take every
 * signup page down, while an attacker cannot induce the outage, and the other three layers still apply.
 */
final class TurnstileService
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    private const SITE_KEY = 'turnstile_site_key';
    private const SECRET_KEY = 'turnstile_secret_enc';
    private const MAX_TOKEN_LENGTH = 2048;
    private const MAX_RESPONSE_BYTES = 32768;

    /** @var (callable(string,string,string):array{0:int,1:string})|null */
    private static $transport = null;

    public static function isEnabled(): bool
    {
        return self::siteKey() !== '' && self::secret() !== '';
    }

    public static function siteKey(): string
    {
        return self::setting(self::SITE_KEY);
    }

    /**
     * Saves the keys. Both empty = turn the feature off. An empty $secret with an existing one keeps the stored secret.
     */
    public static function save(string $siteKey, string $secret): void
    {
        $siteKey = trim($siteKey);
        $secret = trim($secret);
        $pdo = Db::pdo();

        if ($siteKey === '' && $secret === '') {
            $pdo->prepare('DELETE FROM cm_settings WHERE `key` IN (:a, :b)')->execute(['a' => self::SITE_KEY, 'b' => self::SECRET_KEY]);

            return;
        }

        $upsert = $pdo->prepare(
            'INSERT INTO cm_settings (`key`, `value`) VALUES (:key, :value)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
        );
        $upsert->execute(['key' => self::SITE_KEY, 'value' => Json::encode($siteKey)]);

        if ($secret !== '') {
            $upsert->execute(['key' => self::SECRET_KEY, 'value' => Json::encode(Crypto::encrypt($secret))]);
        }
    }

    public static function hasSecret(): bool
    {
        return self::setting(self::SECRET_KEY) !== '';
    }

    /**
     * @return array{ok: bool, reason: string} reason: disabled | missing | invalid | passed | unreachable
     */
    public static function verify(string $token, string $ip, bool $failClosed = false): array
    {
        if (!self::isEnabled()) {
            return ['ok' => true, 'reason' => 'disabled'];
        }

        $token = trim($token);
        if ($token === '' || strlen($token) > self::MAX_TOKEN_LENGTH) {
            return ['ok' => false, 'reason' => 'missing'];
        }

        try {
            [$status, $body] = (self::$transport ?? [self::class, 'post'])(self::secret(), $token, $ip);
            $decoded = json_decode($body, true);

            if ($status !== 200 || !is_array($decoded) || !array_key_exists('success', $decoded)) {
                throw new \RuntimeException('siteverify returned HTTP ' . $status);
            }
        } catch (\Throwable $e) {
            // Default: fail open, so a Cloudflare outage never blocks legitimate visitors. Callers that
            // must not accept unverified submissions (SES relay compliance) pass $failClosed.
            error_log('[Turnstile] verification unavailable, failing ' . ($failClosed ? 'closed' : 'open') . ': ' . $e->getMessage());

            return ['ok' => !$failClosed, 'reason' => 'unreachable'];
        }

        if ($decoded['success'] === true) {
            return ['ok' => true, 'reason' => 'passed'];
        }

        return ['ok' => false, 'reason' => 'invalid'];
    }

    /**
     * @param (callable(string,string,string):array{0:int,1:string})|null $transport test hook: (secret, token, ip) => [status, body]
     */
    public static function setTransportForTesting(?callable $transport): void
    {
        self::$transport = $transport;
    }

    /**
     * @return array{0:int,1:string}
     */
    private static function post(string $secret, string $token, string $ip): array
    {
        $ch = curl_init();
        if ($ch === false) {
            throw new \RuntimeException('curl_init failed');
        }

        $body = '';
        curl_setopt_array($ch, [
            CURLOPT_URL => self::VERIFY_URL,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['secret' => $secret, 'response' => $token, 'remoteip' => $ip]),
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > self::MAX_RESPONSE_BYTES) {
                    return -1;
                }
                $body .= $chunk;

                return strlen($chunk);
            },
        ]);

        $ok = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($ok === false) {
            throw new \RuntimeException('cURL: ' . $error);
        }

        return [$status, $body];
    }

    private static function secret(): string
    {
        $enc = self::setting(self::SECRET_KEY);
        if ($enc === '') {
            return '';
        }

        try {
            return Crypto::decrypt($enc);
        } catch (\Throwable) {
            return ''; // undecryptable (key changed) => treated as not configured, never a crash on a public page
        }
    }

    private static function setting(string $key): string
    {
        $stmt = Db::pdo()->prepare('SELECT `value` FROM cm_settings WHERE `key` = :key');
        $stmt->execute(['key' => $key]);
        $v = $stmt->fetchColumn();

        if (!is_string($v) || $v === '') {
            return '';
        }

        try {
            $decoded = Json::decode($v);
        } catch (\JsonException) {
            return '';
        }

        return is_string($decoded) ? $decoded : '';
    }
}
