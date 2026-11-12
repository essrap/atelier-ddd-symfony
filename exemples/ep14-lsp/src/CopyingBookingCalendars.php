<?php

declare(strict_types=1);

namespace Example\Ep14Lsp;

/**
 * Keeps a full copy of each calendar, bookings included.
 */
final class CopyingBookingCalendars implements BookingCalendars
{
    /** @var array<string, BookingCalendar> */
    private array $calendars = [];

    public function get(string $listing): BookingCalendar
    {
        return $this->copy($this->calendars[$listing] ?? throw new \OutOfBoundsException("No calendar for {$listing}."));
    }

    public function save(BookingCalendar $calendar): void
    {
        $this->calendars[$calendar->listing] = $this->copy($calendar);
    }

    private function copy(BookingCalendar $calendar): BookingCalendar
    {
        $copy = unserialize(serialize($calendar));
        \assert($copy instanceof BookingCalendar);

        return $copy;
    }
}
