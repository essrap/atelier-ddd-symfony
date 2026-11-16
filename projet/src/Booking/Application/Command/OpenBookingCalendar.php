<?php

declare(strict_types=1);

namespace App\Booking\Application\Command;

use App\Booking\Domain\BookingCalendar;
use App\Booking\Domain\BookingCalendarAlreadyOpen;
use App\Booking\Domain\BookingCalendarNotFound;
use App\Booking\Domain\BookingCalendars;
use App\Shared\Domain\ListingId;

/**
 * Use case: a listing can now be booked. Opening it again keeps its calendar, and its bookings, as they are,
 * even when two requests open it at the same time.
 */
final readonly class OpenBookingCalendar
{
    public function __construct(
        private BookingCalendars $calendars,
    ) {}

    public function __invoke(ListingId $listingId): void
    {
        try {
            $this->calendars->get($listingId);
        } catch (BookingCalendarNotFound) {
            $this->openNow($listingId);
        }
    }

    /**
     * Two requests may both find no calendar, then both open one: the second learns it is already open.
     */
    private function openNow(ListingId $listingId): void
    {
        try {
            $this->calendars->save(BookingCalendar::forListing($listingId));
        } catch (BookingCalendarAlreadyOpen) {
        }
    }
}
