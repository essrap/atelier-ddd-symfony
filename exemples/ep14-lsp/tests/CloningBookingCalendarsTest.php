<?php

declare(strict_types=1);

namespace Example\Ep14Lsp\Tests;

use Example\Ep14Lsp\BookingCalendar;
use Example\Ep14Lsp\CloningBookingCalendars;
use PHPUnit\Framework\TestCase;

/**
 * Pins down the lie: an unsaved cancellation leaks into the stored calendar.
 * exemples/ep14-casse/ plays the contract against this repository.
 */
final class CloningBookingCalendarsTest extends TestCase
{
    public function testGivesBackASavedBooking(): void
    {
        $calendars = new CloningBookingCalendars();
        $calendar = new BookingCalendar('drill');
        $calendar->book('nora');
        $calendars->save($calendar);

        self::assertTrue($calendars->get('drill')->isConfirmed('nora'));
    }

    public function testRefusesAnUnknownCalendar(): void
    {
        $this->expectException(\OutOfBoundsException::class);

        (new CloningBookingCalendars())->get('drill');
    }

    public function testKeepsANewBookingOutUntilSaved(): void
    {
        $calendars = new CloningBookingCalendars();
        $calendars->save(new BookingCalendar('drill'));

        $calendars->get('drill')->book('hugo');

        self::assertFalse($calendars->get('drill')->isConfirmed('hugo'));
    }

    public function testKeepsAChangeAfterSaveOutUntilSavedAgain(): void
    {
        $calendars = new CloningBookingCalendars();
        $calendar = new BookingCalendar('drill');
        $calendars->save($calendar);

        $calendar->book('hugo');

        self::assertFalse($calendars->get('drill')->isConfirmed('hugo'));
    }

    public function testLetsAnUnsavedCancellationLeakIn(): void
    {
        $calendars = new CloningBookingCalendars();
        $calendar = new BookingCalendar('drill');
        $calendar->book('hugo');
        $calendars->save($calendar);

        $calendars->get('drill')->cancel('hugo');

        self::assertFalse($calendars->get('drill')->isConfirmed('hugo'));
    }
}
