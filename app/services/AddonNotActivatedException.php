<?php

declare(strict_types=1);

namespace App\Services;

final class AddonNotActivatedException extends AddonException
{
    public function __construct(string $message = 'Add-on is not activated on this installation.', ?\Throwable $previous = null)
    {
        parent::__construct($message, 'ADDON_NOT_ACTIVATED', 409, $previous);
    }
}
