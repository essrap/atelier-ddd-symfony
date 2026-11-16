<?php

declare(strict_types=1);

namespace App\Tests\Unit\Booking\Application\Command;

use App\Booking\Domain\BookingCalendar;
use App\Booking\Domain\BookingCalendarNotFound;
use App\Booking\Domain\BookingCalendars;
use App\Booking\Domain\BookingId;
use App\Booking\Domain\Slot;
use App\Booking\Infrastructure\InMemoryBookingCalendars;
use App\Shared\Domain\ListingId;

/**
 * Plays another request that opens the calendar, and books on it, right after our read found nothing.
 */
final readonly class BookingCalendarsOpenedMeanwhile implements BookingCalendars
{
    public function __construct(
        private InMemoryBookingCalendars $calendars,
        private BookingId $rivalBooking,
        private Slot $rivalSlot,
        private \DateTimeImmutable $now,
    ) {}

    public function get(ListingId $listingId): BookingCalendar
    {
        try {
            return $this->calendars->get($listingId);
        } catch (BookingCalendarNotFound $notFound) {
            $this->openAndBook($listingId);

            throw $notFound;
        }
    }

    public function save(BookingCalendar $calendar): void
    {
        $this->calendars->save($calendar);
    }

    private function openAndBook(ListingId $listingId): void
    {
        $theirs = BookingCalendar::forListing($listingId);
        $theirs->book($this->rivalBooking, $this->rivalSlot, $this->now);
        $this->calendars->save($theirs);
    }
}
