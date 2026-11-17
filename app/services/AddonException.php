<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

class AddonException extends RuntimeException
{
    protected string $errorCode;

    public function __construct(string $message, string $errorCode = 'ADDON_ERROR', int $code = 400, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->errorCode = $errorCode;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
