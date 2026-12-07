<?php

declare(strict_types=1);

namespace App\Exceptions\Booking;

use RuntimeException;

/**
 * Approve or reject was attempted on a booking that is not a past event awaiting approval.
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 */
final class NotAwaitingApprovalException extends RuntimeException
{
    public static function forReference(string $reference): self
    {
        return new self("Booking {$reference} is not awaiting approval.");
    }
}
