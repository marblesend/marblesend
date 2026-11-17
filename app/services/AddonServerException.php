<?php

declare(strict_types=1);

namespace App\Services;

final class AddonServerException extends AddonException
{
    public function __construct(string $message = 'Add-on server error or unreachable.', ?\Throwable $previous = null)
    {
        parent::__construct($message, 'ADDON_SERVER_ERROR', 502, $previous);
    }
}
