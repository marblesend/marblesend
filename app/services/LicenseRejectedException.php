<?php

declare(strict_types=1);

namespace App\Services;

/**
 * The License Server understood the activate() request and explicitly
 * rejected it (invalid, already-used-elsewhere, or wrong-item purchase
 * code) — an HTTP 200 business outcome with valid:false, not a transport
 * failure. Maps to local 409 LICENSE_INVALID; message is passed through from the server verbatim.
 */
final class LicenseRejectedException extends \RuntimeException
{
}
