<?php

declare(strict_types=1);

namespace Example\Ep14Lsp;

/**
 * The contract is more than these two signatures: get() gives back what was saved,
 * and nothing done to a calendar is kept until it is saved again.
 */
interface BookingCalendars
{
    /**
     * @throws \OutOfBoundsException when no calendar was saved for this listing
     */
    public function get(string $listing): BookingCalendar;

    public function save(BookingCalendar $calendar): void;
}
