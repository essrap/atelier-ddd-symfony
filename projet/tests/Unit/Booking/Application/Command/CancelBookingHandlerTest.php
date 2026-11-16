<?php

declare(strict_types=1);

namespace App\Tests\Unit\Booking\Application\Command;

use App\Booking\Application\Command\CancelBooking;
use App\Booking\Application\Command\CancelBookingHandler;
use App\Booking\Domain\BookingCalendar;
use App\Booking\Domain\BookingCancelled;
use App\Booking\Domain\BookingId;
use App\Booking\Domain\BookingRuleBroken;
use App\Booking\Domain\Slot;
use App\Booking\Infrastructure\InMemoryBookingCalendars;
use App\Shared\Domain\ListingId;
use App\Shared\Infrastructure\InMemoryDomainEventPublisher;
use PHPUnit\Framework\TestCase;

final class CancelBookingHandlerTest extends TestCase
{
    private const string MIXER = '019a6e1c-3f2a-7b4d-8c5e-6f7a8b9c0d31';
    private const string LOU = '019a6e1c-5d4e-7f6a-9b8c-7d6e5f4a3b11';
    private const string UNKNOWN = '019a6e1c-5d4e-7f6a-9b8c-7d6e5f4a3b19';

    public function testCancelsTheBookingAndPublishesTheCancellation(): void
    {
        $calendars = $this->calendarsWithLouBooked();
        $publisher = new InMemoryDomainEventPublisher();

        new CancelBookingHandler($calendars, $publisher)(new CancelBooking($this->mixer(), $this->lou(), $this->tuesday()));

        self::assertEquals([new BookingCancelled($this->mixer(), $this->lou(), $this->tuesday())], $publisher->published());
        $calendars->get($this->mixer())->book(BookingId::fromString(self::UNKNOWN), $this->slot(), $this->tuesday());
    }

    public function testPublishesNothingWhenTheCalendarRefuses(): void
    {
        $calendars = $this->calendarsWithLouBooked();
        $publisher = new InMemoryDomainEventPublisher();

        try {
            new CancelBookingHandler($calendars, $publisher)(new CancelBooking($this->mixer(), BookingId::fromString(self::UNKNOWN), $this->tuesday()));
            self::fail('An unknown booking cannot be cancelled.');
        } catch (BookingRuleBroken) {
        }

        self::assertSame([], $publisher->published());
    }

    private function calendarsWithLouBooked(): InMemoryBookingCalendars
    {
        $calendars = new InMemoryBookingCalendars();
        $calendar = BookingCalendar::forListing($this->mixer());
        $calendar->book($this->lou(), $this->slot(), new \DateTimeImmutable('2026-11-27T09:00:00+01:00'));
        $calendar->releaseEvents();
        $calendars->save($calendar);

        return $calendars;
    }

    private function mixer(): ListingId
    {
        return ListingId::fromString(self::MIXER);
    }

    private function lou(): BookingId
    {
        return BookingId::fromString(self::LOU);
    }

    private function slot(): Slot
    {
        return Slot::between(new \DateTimeImmutable('2026-12-05T08:00:00+01:00'), new \DateTimeImmutable('2026-12-06T18:00:00+01:00'));
    }

    private function tuesday(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-12-01T10:30:00+01:00');
    }
}
