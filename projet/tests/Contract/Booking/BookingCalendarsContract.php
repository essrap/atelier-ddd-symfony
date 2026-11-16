<?php

declare(strict_types=1);

namespace App\Tests\Contract\Booking;

use App\Booking\Domain\BookingCalendar;
use App\Booking\Domain\BookingCalendarAlreadyOpen;
use App\Booking\Domain\BookingCalendarChanged;
use App\Booking\Domain\BookingCalendarNotFound;
use App\Booking\Domain\BookingCalendars;
use App\Booking\Domain\BookingId;
use App\Booking\Domain\BookingRuleBroken;
use App\Booking\Domain\Slot;
use App\Booking\Domain\SlotBooked;
use App\Shared\Domain\ListingId;
use PHPUnit\Framework\TestCase;

/**
 * What every BookingCalendars must do (ADR 0005). A repository that passes it can replace another one:
 * its test extends this class and only says how to build it.
 */
abstract class BookingCalendarsContract extends TestCase
{
    private const string DRILL = '0199f2a4-6b1e-7c3d-9a8f-2e4b6c8d0f12';
    private const string SANDER = '0199f2a4-6b1e-7c3d-9a8f-2e4b6c8d0f13';
    private const string NORA = '0199f2b0-1c2d-7e3f-8a9b-0c1d2e3f4a01';
    private const string HUGO = '0199f2b0-1c2d-7e3f-8a9b-0c1d2e3f4a02';
    private const string LINA = '0199f2b0-1c2d-7e3f-8a9b-0c1d2e3f4a03';

    abstract protected function calendars(): BookingCalendars;

    public function testRefusesAnUnknownCalendar(): void
    {
        $calendars = $this->calendars();

        $this->expectExceptionObject(BookingCalendarNotFound::forListing($this->drill()));

        $calendars->get($this->drill());
    }

    public function testFindsEachCalendarByItsListing(): void
    {
        $calendars = $this->calendarsWithTheDrill();
        $calendar = $calendars->get($this->drill());
        $calendar->book($this->id(self::NORA), $this->saturday(), $this->now());
        $calendars->save($calendar);
        $calendars->save(BookingCalendar::forListing($this->sander()));

        $sander = $calendars->get($this->sander());
        $sander->book($this->id(self::HUGO), $this->saturday(), $this->now());

        self::assertTrue($sander->listingId->equals($this->sander()));
        self::assertTrue($calendars->get($this->drill())->listingId->equals($this->drill()));
    }

    public function testKeepsASavedBooking(): void
    {
        $calendars = $this->calendarsWithTheDrill();
        $calendar = $calendars->get($this->drill());
        $calendar->book($this->id(self::NORA), $this->saturday(), $this->now());
        $calendars->save($calendar);

        $this->expectExceptionObject(BookingRuleBroken::slotTaken());

        $calendars->get($this->drill())->book($this->id(self::HUGO), $this->saturday(), $this->now());
    }

    public function testKeepsASavedCancellation(): void
    {
        $calendars = $this->calendarsWithTheDrill();
        $calendar = $calendars->get($this->drill());
        $calendar->book($this->id(self::NORA), $this->saturday(), $this->now());
        $calendars->save($calendar);

        $calendar = $calendars->get($this->drill());
        $calendar->cancel($this->id(self::NORA), $this->now());
        $calendars->save($calendar);

        $calendar = $calendars->get($this->drill());
        $calendar->book($this->id(self::HUGO), $this->saturday(), $this->now());

        self::assertEquals(
            new SlotBooked($this->drill(), $this->id(self::HUGO), $this->saturday(), $this->now()),
            array_last($calendar->releaseEvents()),
        );
    }

    public function testKeepsTheTimeZoneOfASlot(): void
    {
        $calendars = $this->calendarsWithTheDrill();
        $calendar = $calendars->get($this->drill());
        $calendar->book($this->id(self::NORA), $this->slotInParis('10:00', '14:00'), $this->now());
        $calendars->save($calendar);

        $calendar = $calendars->get($this->drill());
        $calendar->book($this->id(self::HUGO), $this->slotInParis('14:00', '18:00'), $this->now());

        self::assertEquals(
            new SlotBooked($this->drill(), $this->id(self::HUGO), $this->slotInParis('14:00', '18:00'), $this->now()),
            array_last($calendar->releaseEvents()),
        );
    }

    public function testRefusesASaveOnAStaleCalendar(): void
    {
        $calendars = $this->calendarsWithTheDrill();
        $first = $calendars->get($this->drill());
        $second = $calendars->get($this->drill());
        $first->book($this->id(self::NORA), $this->saturday(), $this->now());
        $calendars->save($first);

        $second->book($this->id(self::HUGO), $this->sunday(), $this->now());

        $this->expectExceptionObject(BookingCalendarChanged::forListing($this->drill()));

        $calendars->save($second);
    }

    public function testRefusesToOpenACalendarTwice(): void
    {
        $calendars = $this->calendarsWithTheDrill();

        $this->expectExceptionObject(BookingCalendarAlreadyOpen::forListing($this->drill()));

        $calendars->save(BookingCalendar::forListing($this->drill()));
    }

    public function testSavesTheSameCalendarAgain(): void
    {
        $calendars = $this->calendarsWithTheDrill();
        $calendar = $calendars->get($this->drill());
        $calendar->book($this->id(self::NORA), $this->saturday(), $this->now());
        $calendars->save($calendar);
        $calendar->book($this->id(self::HUGO), $this->sunday(), $this->now());
        $calendars->save($calendar);

        $this->expectExceptionObject(BookingRuleBroken::slotTaken());

        $calendars->get($this->drill())->book($this->id(self::LINA), $this->sunday(), $this->now());
    }

    public function testAChangeIsNotKeptUntilSaved(): void
    {
        $calendars = $this->calendarsWithTheDrill();
        $calendars->get($this->drill())->book($this->id(self::NORA), $this->saturday(), $this->now());

        $calendar = $calendars->get($this->drill());
        $calendar->book($this->id(self::HUGO), $this->saturday(), $this->now());

        self::assertEquals(
            [new SlotBooked($this->drill(), $this->id(self::HUGO), $this->saturday(), $this->now())],
            $calendar->releaseEvents(),
        );
    }

    public function testACancellationIsNotKeptUntilSaved(): void
    {
        $calendars = $this->calendarsWithTheDrill();
        $calendar = $calendars->get($this->drill());
        $calendar->book($this->id(self::NORA), $this->saturday(), $this->now());
        $calendars->save($calendar);

        $calendars->get($this->drill())->cancel($this->id(self::NORA), $this->now());

        $this->expectExceptionObject(BookingRuleBroken::slotTaken());

        $calendars->get($this->drill())->book($this->id(self::HUGO), $this->saturday(), $this->now());
    }

    public function testAChangeAfterSaveIsNotKeptUntilSavedAgain(): void
    {
        $calendars = $this->calendars();
        $calendar = BookingCalendar::forListing($this->drill());
        $calendars->save($calendar);

        $calendar->book($this->id(self::NORA), $this->saturday(), $this->now());

        $retrieved = $calendars->get($this->drill());
        $retrieved->book($this->id(self::HUGO), $this->saturday(), $this->now());

        self::assertEquals(
            [new SlotBooked($this->drill(), $this->id(self::HUGO), $this->saturday(), $this->now())],
            $retrieved->releaseEvents(),
        );
    }

    public function testDoesNotKeepTheEvents(): void
    {
        $calendars = $this->calendarsWithTheDrill();
        $calendar = $calendars->get($this->drill());
        $calendar->book($this->id(self::NORA), $this->saturday(), $this->now());
        $calendars->save($calendar);

        self::assertSame([], $calendars->get($this->drill())->releaseEvents());
        self::assertCount(1, $calendar->releaseEvents());
    }

    private function calendarsWithTheDrill(): BookingCalendars
    {
        $calendars = $this->calendars();
        $calendars->save(BookingCalendar::forListing($this->drill()));

        return $calendars;
    }

    private function drill(): ListingId
    {
        return ListingId::fromString(self::DRILL);
    }

    private function sander(): ListingId
    {
        return ListingId::fromString(self::SANDER);
    }

    private function id(string $id): BookingId
    {
        return BookingId::fromString($id);
    }

    private function saturday(): Slot
    {
        return Slot::between(
            new \DateTimeImmutable('2026-11-07 14:00'),
            new \DateTimeImmutable('2026-11-07 18:00'),
        );
    }

    private function sunday(): Slot
    {
        return Slot::between(
            new \DateTimeImmutable('2026-11-08 14:00'),
            new \DateTimeImmutable('2026-11-08 18:00'),
        );
    }

    private function slotInParis(string $start, string $end): Slot
    {
        return Slot::between(
            new \DateTimeImmutable("2026-11-07T{$start}:00+01:00"),
            new \DateTimeImmutable("2026-11-07T{$end}:00+01:00"),
        );
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-11-04 09:30');
    }
}
