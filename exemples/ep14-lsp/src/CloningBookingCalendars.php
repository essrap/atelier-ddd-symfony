<?php

declare(strict_types=1);

namespace Example\Ep14Lsp;

/**
 * Same interface, same signatures. But clone is shallow: the copy shares the Booking objects.
 */
final class CloningBookingCalendars implements BookingCalendars
{
    /** @var array<string, BookingCalendar> */
    private array $calendars = [];

    public function get(string $listing): BookingCalendar
    {
        return clone ($this->calendars[$listing] ?? throw new \OutOfBoundsException("No calendar for {$listing}."));
    }

    public function save(BookingCalendar $calendar): void
    {
        $this->calendars[$calendar->listing] = clone $calendar;
    }
}
