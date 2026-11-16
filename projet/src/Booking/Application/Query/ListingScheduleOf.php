<?php

declare(strict_types=1);

namespace App\Booking\Application\Query;

use App\Shared\Domain\ListingId;

/**
 * What is the schedule of this listing: its bookings, and when each one was made and cancelled?
 */
final readonly class ListingScheduleOf
{
    public function __construct(
        public ListingId $listingId,
    ) {}
}
