<?php

declare(strict_types=1);

namespace App\Booking\Infrastructure;

use App\Booking\Domain\BookingCalendar;
use App\Booking\Domain\BookingCalendarAlreadyOpen;
use App\Booking\Domain\BookingCalendarChanged;
use App\Booking\Domain\BookingCalendarNotFound;
use App\Booking\Domain\BookingCalendars;
use App\Shared\Domain\ListingId;

/**
 * Keeps booking calendars in memory, like a database would: only what is saved, never the events.
 * Like the database, it numbers the versions it saves, and refuses a save made on an old one.
 */
final class InMemoryBookingCalendars implements BookingCalendars
{
    /** @var array<string, BookingCalendar> */
    private array $calendars = [];

    /** @var array<string, int> */
    private array $versions = [];

    /** @var \WeakMap<BookingCalendar, int> the version each calendar handed out was read at */
    private \WeakMap $readAt;

    public function __construct()
    {
        $this->readAt = new \WeakMap();
    }

    public function get(ListingId $listingId): BookingCalendar
    {
        $id = $listingId->toString();
        $calendar = $this->calendars[$id] ?? throw BookingCalendarNotFound::forListing($listingId);

        $copy = $this->copy($calendar);
        $this->readAt[$copy] = $this->versions[$id];

        return $copy;
    }

    public function save(BookingCalendar $calendar): void
    {
        $id = $calendar->listingId->toString();
        $readAt = $this->readAt[$calendar] ?? null;
        if (null === $readAt && isset($this->calendars[$id])) {
            throw BookingCalendarAlreadyOpen::forListing($calendar->listingId);
        }
        if (null !== $readAt && $readAt !== $this->versions[$id]) {
            throw BookingCalendarChanged::forListing($calendar->listingId);
        }

        $copy = $this->copy($calendar);
        $copy->releaseEvents();

        $this->calendars[$id] = $copy;
        $this->versions[$id] = ($readAt ?? 0) + 1;
        $this->readAt[$calendar] = $this->versions[$id];
    }

    private function copy(BookingCalendar $calendar): BookingCalendar
    {
        $copy = unserialize(serialize($calendar));
        \assert($copy instanceof BookingCalendar);

        return $copy;
    }
}
