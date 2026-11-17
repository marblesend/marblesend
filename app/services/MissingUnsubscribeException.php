<?php

declare(strict_types=1);

namespace App\Services;

/**
 * A campaign that would go out through the managed SES relay has a body without the per-recipient
 * unsubscribe tag ({{unsubscribe_link}}). Fragments are not exempt; the relay still adds its own
 * footer as a last resort.
 */
final class MissingUnsubscribeException extends \RuntimeException
{
}
