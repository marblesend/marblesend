<?php

declare(strict_types=1);

namespace App\Services;

/**
 * The managed SES relay refuses to send until the account has saved its sender identity (name,
 * physical address, phone) and accepted the Acceptable Use Policy. Not a delivery failure: the
 * queue item is put back untouched (no retry consumed) and the profile is skipped for the rest of
 * the worker run, so a live campaign resumes as soon as the admin completes the identity form.
 */
final class IdentityRequiredException extends AddonException
{
    public function __construct(private readonly string $aupUrl = '', ?\Throwable $previous = null)
    {
        parent::__construct(
            'Sender identity required: complete it in Settings → SMTP (Managed Amazon SES Relay) before sending.',
            'IDENTITY_REQUIRED',
            409,
            $previous,
        );
    }

    public function getAupUrl(): string
    {
        return $this->aupUrl;
    }
}
