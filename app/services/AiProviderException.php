<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Thrown by AiService on any provider-side failure (network error, timeout,
 * non-2xx response) — message is the verbatim provider error text (`502 AI_PROVIDER_ERROR`), never a MarbleSend-authored paraphrase.
 */
final class AiProviderException extends \RuntimeException
{
}
