<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Transport/protocol-level failure talking to the License Server: network
 * error, timeout, non-200 HTTP response, malformed body, or an unknown/
 * disabled product (the license server's productResolver 404
 * UNKNOWN_PRODUCT). Distinct from LicenseRejectedException — that one means
 * "the server understood the request and said no", this one means "we
 * couldn't get a usable answer at all".
 *
 * $code carries a stable machine-readable reason (e.g. 'unknown_product',
 * 'unreachable', 'malformed_response') so callers — LicenseController in
 * particular — can log/report UNKNOWN_PRODUCT distinctly from a generic
 * timeout rather than lumping every non-actionable case into one message.
 */
final class LicenseServerException extends \RuntimeException
{
    private readonly string $reasonCode;

    public function __construct(
        string $message,
        string $reasonCode = 'unreachable',
        private readonly ?int $httpStatus = null,
        private readonly ?string $serverCode = null,
    ) {
        parent::__construct($message);
        $this->reasonCode = $reasonCode;
    }

    public function code(): string
    {
        return $this->reasonCode;
    }

    /** The HTTP status of a non-2xx answer, or null when there was none (transport failure, malformed body). */
    public function httpStatus(): ?int
    {
        return $this->httpStatus;
    }

    /** The machine-readable `code` field the License Server put in a non-2xx answer (e.g. RENEWAL_NOT_AVAILABLE), if any. */
    public function serverCode(): ?string
    {
        return $this->serverCode;
    }
}
