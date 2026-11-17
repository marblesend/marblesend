<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Centralized hard/soft bounce classification from an SMTP error message
 * (classification stays centralized — no
 * relay's non-standard code gets handled ad-hoc anywhere else). Default is
 * always conservative: uncertain → soft, never hard — a false
 * "unknown" verdict must never permanently suppress a valid address.
 */
final class BounceClassifier
{
    public const HARD = 'hard';
    public const SOFT = 'soft';

    /**
     * Explicit 5xx/4xx SMTP reply codes, anchored so they don't match
     * unrelated 3-digit numbers (ports, dates) appearing in a message —
     * real SMTP replies place the code at the start of a line/sentence,
     * immediately followed by a space, dot, or dash (e.g. "550 5.1.1 …",
     * "550-5.7.1 …").
     */
    private const HARD_CODE_PATTERN = '/(?:^|[\s:])5\d{2}[\s.\-]/';
    private const SOFT_CODE_PATTERN = '/(?:^|[\s:])4\d{2}[\s.\-]/';

    /**
     * Phrase-based fallback for relays/PHPMailer exceptions that describe
     * the failure without echoing a numeric code.
     */
    private const HARD_PHRASES = [
        '/user unknown/i',
        '/no such user/i',
        '/mailbox (?:not found|unavailable|does not exist)/i',
        '/recipient (?:address )?rejected/i',
        '/address rejected/i',
        '/unknown recipient/i',
        '/invalid (?:recipient|mailbox|address)/i',
        '/domain not found/i',
        '/host or domain name not found/i',
        '/unrouteable address/i',
        '/account (?:disabled|has been disabled|inactive)/i',
        '/does not exist/i',
    ];

    private const SOFT_PHRASES = [
        '/mailbox full/i',
        '/quota exceeded/i',
        '/over quota/i',
        '/greylist(?:ed|ing)?/i',
        '/try again later/i',
        '/temporarily deferred/i',
        '/temporary failure/i',
        '/connection timed? ?out/i',
        '/could not connect/i',
        '/\btimeout\b/i',
        '/service (?:unavailable|not available)/i',
        '/rate limit/i',
    ];

    public static function classify(string $errorMessage): string
    {
        foreach (self::HARD_PHRASES as $pattern) {
            if (preg_match($pattern, $errorMessage) === 1) {
                return self::HARD;
            }
        }

        if (preg_match(self::HARD_CODE_PATTERN, $errorMessage) === 1) {
            return self::HARD;
        }

        foreach (self::SOFT_PHRASES as $pattern) {
            if (preg_match($pattern, $errorMessage) === 1) {
                return self::SOFT;
            }
        }

        if (preg_match(self::SOFT_CODE_PATTERN, $errorMessage) === 1) {
            return self::SOFT;
        }

        // No recognizable SMTP code or phrase at all (e.g. a bare network
        // timeout/exception message) — conservative default, never hard.
        return self::SOFT;
    }

    public static function isHard(string $errorMessage): bool
    {
        return self::classify($errorMessage) === self::HARD;
    }
}
