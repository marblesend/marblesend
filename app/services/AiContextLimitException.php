<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Thrown by AiService::guardContextWindow() when the combined system prompt
 * + user content exceeds ~75% of the selected model's context window — caught by AiController and surfaced as
 * `400 CONTEXT_LIMIT` before any request is sent to the provider, to avoid
 * silent truncation.
 */
final class AiContextLimitException extends \RuntimeException
{
}
