<?php

declare(strict_types=1);

namespace App\Booking\Application\Command;

use App\Booking\Domain\BookingId;
use App\Shared\Domain\ListingId;

/**
 * Cancel this booking of this listing. The time is given by the caller, like every command that releases an event.
 */
final readonly class CancelBooking
{
    public function __construct(
        public ListingId $listingId,
        public BookingId $bookingId,
        public \DateTimeImmutable $now,
    ) {}
}
