<?php

declare(strict_types=1);

namespace App\Services;

/**
 * The managed SES relay refused the unsubscribe link of a message (HTTP 400, field `unsubscribe_url`). The link is built
 * from this installation's address, so it is the same for every message: retrying cannot help until that is fixed, and
 * the message says what to fix. The reason is the relay's own code (must_be_https, domain_not_bound_to_license, ...).
 */
final class UnsubscribeUrlRejectedException extends AddonException
{
    public function __construct(private readonly string $reason, ?\Throwable $previous = null)
    {
        parent::__construct(self::describe($reason), 'UNSUBSCRIBE_URL_REJECTED', 422, $previous);
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    /**
     * The exception for a relay answer that rejects the unsubscribe link, or null when the answer is about something else.
     *
     * @param array<string,mixed> $answer decoded JSON body of the relay's reply
     */
    public static function fromRelayAnswer(array $answer): ?self
    {
        $details = $answer['details'] ?? null;
        if (($answer['code'] ?? '') !== 'VALIDATION_ERROR' || !is_array($details) || ($details['field'] ?? '') !== 'unsubscribe_url') {
            return null;
        }
        $reason = is_string($details['reason'] ?? null) && preg_match('/^[a-z_]{1,64}$/', $details['reason']) === 1 ? $details['reason'] : 'invalid_url';

        return new self($reason);
    }

    private static function describe(string $reason): string
    {
        $fix = match ($reason) {
            'must_be_https' => 'The address of this installation is not https. Open Settings, set the application URL to an https address, then send again.',
            'domain_not_bound_to_license' => 'The domain of this installation is not bound to your license. Use the domain your license was activated on as the application URL, or bind this domain to the license, then send again.',
            'required' => 'The message had no unsubscribe link. Add the unsubscribe link to the message, then send again.',
            default => 'Check the application URL in Settings, then send again.',
        };

        return 'The relay refused the unsubscribe link of this message (' . $reason . '). ' . $fix;
    }
}
