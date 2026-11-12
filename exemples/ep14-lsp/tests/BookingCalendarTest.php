<?php

declare(strict_types=1);

namespace Example\Ep14Lsp\Tests;

use Example\Ep14Lsp\BookingCalendar;
use PHPUnit\Framework\TestCase;

final class BookingCalendarTest extends TestCase
{
    public function testConfirmsABookingUntilItIsCancelled(): void
    {
        $calendar = new BookingCalendar('drill');
        $calendar->book('nora');
        $calendar->book('hugo');
        self::assertTrue($calendar->isConfirmed('nora'));

        $calendar->cancel('nora');

        self::assertFalse($calendar->isConfirmed('nora'));
        self::assertTrue($calendar->isConfirmed('hugo'));
        self::assertFalse($calendar->isConfirmed('ines'));
    }

    public function testRefusesToCancelAnUnknownBooking(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Unknown booking: ines.');

        (new BookingCalendar('drill'))->cancel('ines');
    }
}
