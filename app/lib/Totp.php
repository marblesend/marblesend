<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * RFC 6238 TOTP (HMAC-SHA1, 6 digits, 30 s step) with no external dependency — the same algorithm and parameters
 * every authenticator app (Google Authenticator, 1Password, Authy, Aegis…) implements. Ported from the sibling
 * repo's src/lib/totp.ts so both admin surfaces behave identically.
 */
final class Totp
{
    public const STEP_SECONDS = 30;
    public const DIGITS = 6;
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * 160-bit CSPRNG secret, base32 (RFC 4648, no padding) — what authenticator apps expect for manual entry.
     */
    public static function generateSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function base32Encode(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[(int) bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    /**
     * @throws \InvalidArgumentException on characters outside the base32 alphabet
     */
    public static function base32Decode(string $input): string
    {
        $clean = strtoupper(preg_replace('/[\s=]+/', '', $input) ?? '');
        $bits = '';
        foreach (str_split($clean) as $char) {
            $index = strpos(self::ALPHABET, $char);
            if ($index === false) {
                throw new \InvalidArgumentException('Invalid base32 character.');
            }
            $bits .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
        }

        $bytes = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $bytes .= chr((int) bindec($byte));
            }
        }

        return $bytes;
    }

    public static function otpauthUri(string $accountEmail, string $secret, string $issuer = 'MarbleSend'): string
    {
        $i = rawurlencode($issuer);

        return 'otpauth://totp/' . $i . ':' . rawurlencode($accountEmail)
            . '?secret=' . $secret . '&issuer=' . $i . '&algorithm=SHA1&digits=' . self::DIGITS . '&period=' . self::STEP_SECONDS;
    }

    public static function stepFor(int $timestamp): int
    {
        return intdiv($timestamp, self::STEP_SECONDS);
    }

    /**
     * Code for an explicit time step (RFC 4226 dynamic truncation).
     */
    public static function codeForStep(string $base32Secret, int $step): string
    {
        $counter = pack('J', $step);
        $hash = hash_hmac('sha1', $counter, self::base32Decode($base32Secret), true);
        $offset = ord($hash[19]) & 0x0F;
        $binary = ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3]);

        return str_pad((string) ($binary % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Returns the matching time step, or null. Only steps strictly greater than $lastAcceptedStep count, so a code
     * that was already used (or an older one inside the tolerance window) can never be replayed. $window = 1 accepts
     * one 30-second step of clock drift either side.
     */
    public static function verify(string $base32Secret, string $code, int $now, int $lastAcceptedStep = 0, int $window = 1): ?int
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (preg_match('/^\d{' . self::DIGITS . '}$/', $code) !== 1) {
            return null;
        }

        $current = self::stepFor($now);
        $matched = null;

        // No early exit: every candidate is compared so timing does not reveal which step matched.
        for ($step = $current - $window; $step <= $current + $window; $step++) {
            if (hash_equals(self::codeForStep($base32Secret, $step), $code) && $step > $lastAcceptedStep) {
                $matched = $step;
            }
        }

        return $matched;
    }
}
