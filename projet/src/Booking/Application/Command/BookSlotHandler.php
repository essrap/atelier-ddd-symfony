<?php

declare(strict_types=1);

namespace App\Booking\Application\Command;

use App\Booking\Domain\BookingCalendarChanged;
use App\Booking\Domain\BookingCalendars;
use App\Shared\Domain\DomainEventPublisher;

/**
 * The steps of a booking: find the calendar, ask it, save it, publish what happened. No rule here.
 * If someone saved the calendar in the meantime, it starts again once, from a fresh read:
 * the calendar then decides again, with the other booking in sight.
 */
final readonly class BookSlotHandler
{
    public function __construct(
        private BookingCalendars $calendars,
        private DomainEventPublisher $publisher,
    ) {}

    public function __invoke(BookSlot $command): void
    {
        try {
            $this->book($command);
        } catch (BookingCalendarChanged) {
            $this->book($command);
        }
    }

    private function book(BookSlot $command): void
    {
        $calendar = $this->calendars->get($command->listingId);
        $calendar->book($command->bookingId, $command->slot, $command->now);
        $this->calendars->save($calendar);
        $this->publisher->publish(...$calendar->releaseEvents());
    }
}
