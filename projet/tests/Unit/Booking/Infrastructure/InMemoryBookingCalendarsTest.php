<?php

declare(strict_types=1);

namespace App\Tests\Unit\Booking\Infrastructure;

use App\Booking\Domain\BookingCalendars;
use App\Booking\Infrastructure\InMemoryBookingCalendars;
use App\Tests\Contract\Booking\BookingCalendarsContract;

final class InMemoryBookingCalendarsTest extends BookingCalendarsContract
{
    protected function calendars(): BookingCalendars
    {
        return new InMemoryBookingCalendars();
    }
}
