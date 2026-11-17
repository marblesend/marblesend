<?php

declare(strict_types=1);

namespace App\Services;

/**
 * The managed SES relay refuses to send for THIS ACCOUNT (not for one recipient): access suspended,
 * circuit breaker tripped, MarbleSend license inactive, or the per-account daily limit reached.
 * Like IdentityRequiredException it is not a delivery failure: the queue item is released without
 * consuming a retry and the profile is skipped for the rest of the worker run, so a live campaign
 * resumes by itself once the cause is cleared.
 */
final class RelayBlockedException extends AddonException
{
    public const SUSPENDED = 'suspended';
    public const CIRCUIT_BREAKER = 'circuit_breaker';
    public const LICENSE_INACTIVE = 'license_inactive';
    public const DAILY_CAP = 'daily_cap';

    /** Relay error code => reason. */
    public const CODES = [
        'ACCOUNT_SUSPENDED' => self::SUSPENDED,
        'CIRCUIT_BREAKER_TRIPPED' => self::CIRCUIT_BREAKER,
        'LICENSE_INACTIVE' => self::LICENSE_INACTIVE,
        'DAILY_CAP_REACHED' => self::DAILY_CAP,
    ];

    public function __construct(private readonly string $reason, ?\Throwable $previous = null)
    {
        parent::__construct('Managed SES relay paused for this account (' . $reason . ').', 'RELAY_BLOCKED', 409, $previous);
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public static function fromRelayCode(string $code): ?self
    {
        return isset(self::CODES[$code]) ? new self(self::CODES[$code]) : null;
    }
}
