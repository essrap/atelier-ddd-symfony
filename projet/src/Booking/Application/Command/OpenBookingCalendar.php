<?php

declare(strict_types=1);

namespace App\Booking\Application\Command;

use App\Shared\Domain\ListingId;

/**
 * Command: a listing can now be booked. Sent again, it keeps the calendar and its bookings.
 */
final readonly class OpenBookingCalendar
{
    public function __construct(
        public ListingId $listingId,
    ) {}
}
