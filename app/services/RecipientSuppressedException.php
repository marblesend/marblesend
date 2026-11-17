<?php

declare(strict_types=1);

namespace App\Services;

/**
 * The managed SES relay refused a recipient it has permanently suppressed for this account
 * (complaint or permanent bounce). Not a transient failure: never retried, and the local contact
 * is suppressed too so no other send path picks it up again.
 */
final class RecipientSuppressedException extends AddonException
{
    public function __construct(private readonly string $reason = 'bounce_permanent', ?\Throwable $previous = null)
    {
        parent::__construct('Recipient is permanently suppressed by the SES relay (' . $reason . ').', 'RECIPIENT_SUPPRESSED', 422, $previous);
    }

    public function getReason(): string
    {
        return $this->reason;
    }
}
