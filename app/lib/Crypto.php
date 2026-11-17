<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * AES-256-GCM encrypt/decrypt for SMTP/AI/webhook secrets:
 * credentials only ever live in the DB, encrypted, never plaintext.
 *
 * Storage format: base64(nonce[12 bytes] . tag[16 bytes] . ciphertext) — one
 * self-contained string per encrypted value, no separate nonce/tag columns.
 * A fresh random nonce is generated per encrypt() call (GCM requires a
 * unique nonce per encryption under the same key; reuse would break the
 * cipher's integrity guarantees).
 */
final class Crypto
{
    private const NONCE_LENGTH = 12;
    private const TAG_LENGTH = 16;
    private const CIPHER = 'aes-256-gcm';

    private static ?string $key = null;

    public static function configure(string $base64Key): void
    {
        $key = base64_decode($base64Key, true);

        if ($key === false || strlen($key) !== 32) {
            throw new \InvalidArgumentException('ENCRYPTION_KEY must be a base64-encoded 32-byte key.');
        }

        self::$key = $key;
    }

    public static function encrypt(string $plaintext): string
    {
        $key = self::requireKey();
        $nonce = random_bytes(self::NONCE_LENGTH);

        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $key, OPENSSL_RAW_DATA, $nonce, $tag, '', self::TAG_LENGTH);

        if ($ciphertext === false) {
            throw new \RuntimeException('Encryption failed.');
        }

        return base64_encode($nonce . $tag . $ciphertext);
    }

    /**
     * @throws CryptoDecryptException on any failure — a wrong/changed key
     *         and corrupted data are indistinguishable at this layer,
     *         which is fine: the UI shows one message for both ("the encryption key
     *         changed, re-enter the SMTP password").
     */
    public static function decrypt(string $encoded): string
    {
        $key = self::requireKey();
        $raw = base64_decode($encoded, true);

        if ($raw === false || strlen($raw) < self::NONCE_LENGTH + self::TAG_LENGTH) {
            throw new CryptoDecryptException('Encrypted value is malformed.');
        }

        $nonce = substr($raw, 0, self::NONCE_LENGTH);
        $tag = substr($raw, self::NONCE_LENGTH, self::TAG_LENGTH);
        $ciphertext = substr($raw, self::NONCE_LENGTH + self::TAG_LENGTH);

        $plaintext = openssl_decrypt($ciphertext, self::CIPHER, $key, OPENSSL_RAW_DATA, $nonce, $tag);

        if ($plaintext === false) {
            throw new CryptoDecryptException('Decryption failed — the encryption key may have changed, or the data is corrupted.');
        }

        return $plaintext;
    }

    /**
     * Keyed HMAC-SHA256 (hex) under a subkey derived from ENCRYPTION_KEY and
     * bound to `$purpose`, so the master key is never used directly for MACs
     * and a signature made for one purpose is useless for another.
     */
    public static function hmac(string $purpose, string $data): string
    {
        $subkey = hash_hmac('sha256', 'marblesend:' . $purpose, self::requireKey(), true);

        return hash_hmac('sha256', $data, $subkey);
    }

    private static function requireKey(): string
    {
        if (self::$key === null) {
            throw new \RuntimeException('Crypto::configure() must be called before use.');
        }

        return self::$key;
    }

    /**
     * Test-only: drop the configured key so tests can reconfigure without
     * leaking state between test cases.
     */
    public static function reset(): void
    {
        self::$key = null;
    }
}
