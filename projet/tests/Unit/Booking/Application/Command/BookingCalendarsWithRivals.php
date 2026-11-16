<?php

declare(strict_types=1);

namespace App\Tests\Unit\Booking\Application\Command;

use App\Booking\Domain\BookingCalendar;
use App\Booking\Domain\BookingCalendars;
use App\Booking\Domain\BookingId;
use App\Booking\Domain\Slot;
use App\Booking\Infrastructure\InMemoryBookingCalendars;
use App\Shared\Domain\ListingId;

/**
 * Plays other renters who save a booking on the same calendar just before each of our saves,
 * one rival per save, as two requests would.
 */
final class BookingCalendarsWithRivals implements BookingCalendars
{
    /** @var list<array{BookingId, Slot}> */
    private array $rivals;

    public int $saves = 0;

    /**
     * @param array{BookingId, Slot} ...$rivals
     */
    public function __construct(
        private readonly InMemoryBookingCalendars $calendars,
        private readonly \DateTimeImmutable $now,
        array ...$rivals,
    ) {
        $this->rivals = array_values($rivals);
    }

    public function get(ListingId $listingId): BookingCalendar
    {
        return $this->calendars->get($listingId);
    }

    public function save(BookingCalendar $calendar): void
    {
        ++$this->saves;
        $rival = array_shift($this->rivals);
        if (null !== $rival) {
            $theirs = $this->calendars->get($calendar->listingId);
            $theirs->book($rival[0], $rival[1], $this->now);
            $this->calendars->save($theirs);
        }

        $this->calendars->save($calendar);
    }
}
