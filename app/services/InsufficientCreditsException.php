<?php

declare(strict_types=1);

namespace App\Services;

final class InsufficientCreditsException extends AddonException
{
    public function __construct(string $message = 'Insufficient credits. Please top-up to continue.', ?\Throwable $previous = null)
    {
        parent::__construct($message, 'INSUFFICIENT_CREDITS', 402, $previous);
    }
}
