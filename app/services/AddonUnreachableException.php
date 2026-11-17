<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Thrown only when the addon server could not be reached at all (DNS/connect/timeout
 * failure at the transport layer) — never when a real HTTP response came back, even an
 * error one. This distinction lets callers safely fall back to a local/mock response when
 * there is genuinely no backend to talk to, while still surfacing a real error from a
 * reachable server as AddonServerException instead of silently faking success.
 */
final class AddonUnreachableException extends AddonException
{
    public function __construct(string $message = 'Add-on server is unreachable.', ?\Throwable $previous = null)
    {
        parent::__construct($message, 'ADDON_UNREACHABLE', 502, $previous);
    }
}
