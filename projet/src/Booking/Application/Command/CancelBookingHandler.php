<?php

declare(strict_types=1);

namespace App\Booking\Application\Command;

use App\Booking\Domain\BookingCalendars;
use App\Shared\Domain\DomainEventPublisher;

/**
 * The steps of a cancellation: find the calendar, ask it, save it, publish what happened. No rule here.
 */
final readonly class CancelBookingHandler
{
    public function __construct(
        private BookingCalendars $calendars,
        private DomainEventPublisher $publisher,
    ) {}

    public function __invoke(CancelBooking $command): void
    {
        $calendar = $this->calendars->get($command->listingId);
        $calendar->cancel($command->bookingId, $command->now);
        $this->calendars->save($calendar);
        $this->publisher->publish(...$calendar->releaseEvents());
    }
}
