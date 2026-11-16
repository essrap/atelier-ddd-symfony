<?php

declare(strict_types=1);

namespace App\Booking\Application\Command;

use App\Booking\Domain\BookingId;
use App\Booking\Domain\Slot;
use App\Shared\Domain\ListingId;

/**
 * Command: a renter asks for a slot of a listing. The caller chooses the booking id,
 * so that nothing has to come back.
 */
final readonly class BookSlot
{
    public function __construct(
        public ListingId $listingId,
        public BookingId $bookingId,
        public Slot $slot,
        public \DateTimeImmutable $now,
    ) {}
}
