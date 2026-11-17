<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * HMAC signatures for open-pixel and click-redirect URLs. Without them
 * public/track/click.php is an open redirect on the customer's own domain
 * and log_id (a guessable integer) lets anyone forge opens/clicks.
 * Signing is bound to the log id and, for clicks, the exact destination URL.
 */
final class TrackingSignature
{
    private const LENGTH = 32; // 128 bits of the HMAC-SHA256 hex digest

    /**
     * Returns '' when no encryption key is configured; verify() never accepts
     * an empty signature, so a missing key fails closed.
     */
    public static function sign(int $logId, string $url = ''): string
    {
        try {
            return substr(Crypto::hmac('tracking', ($url === '' ? 'open|' : 'click|') . $logId . '|' . $url), 0, self::LENGTH);
        } catch (\RuntimeException) {
            return '';
        }
    }

    public static function verify(int $logId, string $url, string $signature): bool
    {
        $expected = self::sign($logId, $url);

        return $expected !== '' && $signature !== '' && hash_equals($expected, $signature);
    }
}
