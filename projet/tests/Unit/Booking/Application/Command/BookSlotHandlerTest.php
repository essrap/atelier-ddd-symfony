<?php

declare(strict_types=1);

namespace App\Tests\Unit\Booking\Application\Command;

use App\Booking\Application\Command\BookSlot;
use App\Booking\Application\Command\BookSlotHandler;
use App\Booking\Domain\BookingCalendar;
use App\Booking\Domain\BookingCalendarChanged;
use App\Booking\Domain\BookingId;
use App\Booking\Domain\BookingRuleBroken;
use App\Booking\Domain\Slot;
use App\Booking\Domain\SlotBooked;
use App\Booking\Infrastructure\InMemoryBookingCalendars;
use App\Shared\Domain\ListingId;
use App\Shared\Infrastructure\InMemoryDomainEventPublisher;
use PHPUnit\Framework\TestCase;

final class BookSlotHandlerTest extends TestCase
{
    private const string TRAILER = '019a6e1c-3f2a-7b4d-8c5e-6f7a8b9c0d21';
    private const string MALIK = '019a6e1c-5d4e-7f6a-9b8c-7d6e5f4a3b01';
    private const string ANOTHER_RENTER = '019a6e1c-5d4e-7f6a-9b8c-7d6e5f4a3b02';
    private const string THIRD_RENTER = '019a6e1c-5d4e-7f6a-9b8c-7d6e5f4a3b03';

    public function testPublishesTheSlotBooked(): void
    {
        $publisher = new InMemoryDomainEventPublisher();
        $bookSlot = new BookSlotHandler($this->calendarsWithTheTrailer(), $publisher);

        $bookSlot(new BookSlot($this->trailer(), $this->maliksBooking(), $this->saturday(), $this->now()));

        self::assertEquals(
            [new SlotBooked($this->trailer(), $this->maliksBooking(), $this->saturday(), $this->now())],
            $publisher->published(),
        );
    }

    public function testSavesTheBooking(): void
    {
        $calendars = $this->calendarsWithTheTrailer();
        $bookSlot = new BookSlotHandler($calendars, new InMemoryDomainEventPublisher());

        $bookSlot(new BookSlot($this->trailer(), $this->maliksBooking(), $this->saturday(), $this->now()));

        $this->expectExceptionObject(BookingRuleBroken::slotTaken());

        $calendar = $calendars->get($this->trailer());
        $calendar->book($this->anotherBooking(), $this->saturday(), $this->now());
    }

    public function testNothingIsPublishedWhenTheBookingIsRefused(): void
    {
        $calendars = $this->calendarsWithTheTrailer();
        $calendar = $calendars->get($this->trailer());
        $calendar->book($this->maliksBooking(), $this->saturday(), $this->now());
        $calendars->save($calendar);
        $publisher = new InMemoryDomainEventPublisher();
        $bookSlot = new BookSlotHandler($calendars, $publisher);

        try {
            $bookSlot(new BookSlot($this->trailer(), $this->anotherBooking(), $this->saturday(), $this->now()));
            self::fail('The overlapping booking should have been refused.');
        } catch (BookingRuleBroken) {
        }

        self::assertSame([], $publisher->published());
    }

    public function testNothingIsPublishedWhenTheSaveFails(): void
    {
        $publisher = new InMemoryDomainEventPublisher();
        $bookSlot = new BookSlotHandler(new BookingCalendarsWithStorageDown(), $publisher);

        try {
            $bookSlot(new BookSlot($this->trailer(), $this->maliksBooking(), $this->saturday(), $this->now()));
            self::fail('The save should have failed.');
        } catch (StorageIsDown) {
        }

        self::assertSame([], $publisher->published());
    }

    public function testStartsAgainOnceWhenTheCalendarChangedMeanwhile(): void
    {
        $calendars = new BookingCalendarsWithRivals(
            $this->calendarsWithTheTrailer(),
            $this->now(),
            [$this->anotherBooking(), $this->sunday()],
        );
        $publisher = new InMemoryDomainEventPublisher();

        new BookSlotHandler($calendars, $publisher)(new BookSlot($this->trailer(), $this->maliksBooking(), $this->saturday(), $this->now()));

        self::assertSame(2, $calendars->saves);
        self::assertEquals(
            [new SlotBooked($this->trailer(), $this->maliksBooking(), $this->saturday(), $this->now())],
            $publisher->published(),
        );
    }

    public function testTheSecondTryChecksTheRuleAgain(): void
    {
        $calendars = new BookingCalendarsWithRivals(
            $this->calendarsWithTheTrailer(),
            $this->now(),
            [$this->anotherBooking(), $this->saturday()],
        );
        $publisher = new InMemoryDomainEventPublisher();

        try {
            new BookSlotHandler($calendars, $publisher)(new BookSlot($this->trailer(), $this->maliksBooking(), $this->saturday(), $this->now()));
            self::fail('The second try should have seen the rival booking.');
        } catch (BookingRuleBroken $broken) {
            self::assertEquals(BookingRuleBroken::slotTaken(), $broken);
        }

        self::assertSame(1, $calendars->saves);
        self::assertSame([], $publisher->published());
    }

    public function testGivesUpAfterASecondChange(): void
    {
        $calendars = new BookingCalendarsWithRivals(
            $this->calendarsWithTheTrailer(),
            $this->now(),
            [$this->anotherBooking(), $this->sunday()],
            [BookingId::fromString(self::THIRD_RENTER), $this->monday()],
        );
        $publisher = new InMemoryDomainEventPublisher();

        try {
            new BookSlotHandler($calendars, $publisher)(new BookSlot($this->trailer(), $this->maliksBooking(), $this->saturday(), $this->now()));
            self::fail('The second change should have been given back to the caller.');
        } catch (BookingCalendarChanged $changed) {
            self::assertEquals(BookingCalendarChanged::forListing($this->trailer()), $changed);
        }

        self::assertSame(2, $calendars->saves);
        self::assertSame([], $publisher->published());
    }

    private function calendarsWithTheTrailer(): InMemoryBookingCalendars
    {
        $calendars = new InMemoryBookingCalendars();
        $calendars->save(BookingCalendar::forListing($this->trailer()));

        return $calendars;
    }

    private function trailer(): ListingId
    {
        return ListingId::fromString(self::TRAILER);
    }

    private function maliksBooking(): BookingId
    {
        return BookingId::fromString(self::MALIK);
    }

    private function anotherBooking(): BookingId
    {
        return BookingId::fromString(self::ANOTHER_RENTER);
    }

    private function saturday(): Slot
    {
        return Slot::between(
            new \DateTimeImmutable('2026-11-14 09:00'),
            new \DateTimeImmutable('2026-11-14 18:00'),
        );
    }

    private function sunday(): Slot
    {
        return Slot::between(
            new \DateTimeImmutable('2026-11-15 09:00'),
            new \DateTimeImmutable('2026-11-15 18:00'),
        );
    }

    private function monday(): Slot
    {
        return Slot::between(
            new \DateTimeImmutable('2026-11-16 09:00'),
            new \DateTimeImmutable('2026-11-16 18:00'),
        );
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-11-10 09:30');
    }
}
