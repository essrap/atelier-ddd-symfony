<?php

declare(strict_types=1);

namespace Example\Ep14Lsp\Tests;

use Example\Ep14Lsp\BookingCalendar;
use Example\Ep14Lsp\BookingCalendars;
use PHPUnit\Framework\TestCase;

/**
 * What every BookingCalendars must do. A repository that passes it can replace another one.
 */
abstract class BookingCalendarsContract extends TestCase
{
    abstract protected function calendars(): BookingCalendars;

    public function testGivesBackASavedBooking(): void
    {
        $calendars = $this->calendars();
        $calendar = new BookingCalendar('drill');
        $calendar->book('nora');
        $calendars->save($calendar);

        self::assertTrue($calendars->get('drill')->isConfirmed('nora'));
    }

    public function testRefusesAnUnknownCalendar(): void
    {
        $this->expectException(\OutOfBoundsException::class);
        $this->expectExceptionMessage('No calendar for drill.');

        $this->calendars()->get('drill');
    }

    public function testANewBookingIsNotKeptUntilSaved(): void
    {
        $calendars = $this->calendars();
        $calendars->save(new BookingCalendar('drill'));

        $calendars->get('drill')->book('hugo');

        self::assertFalse($calendars->get('drill')->isConfirmed('hugo'));
    }

    public function testAChangeAfterSaveIsNotKeptUntilSavedAgain(): void
    {
        $calendars = $this->calendars();
        $calendar = new BookingCalendar('drill');
        $calendars->save($calendar);

        $calendar->book('hugo');

        self::assertFalse($calendars->get('drill')->isConfirmed('hugo'));
    }

    public function testACancellationIsNotKeptUntilSaved(): void
    {
        $calendars = $this->calendars();
        $calendar = new BookingCalendar('drill');
        $calendar->book('hugo');
        $calendars->save($calendar);

        $calendars->get('drill')->cancel('hugo');

        self::assertTrue($calendars->get('drill')->isConfirmed('hugo'), 'A cancellation was kept without a save.');
    }
}
