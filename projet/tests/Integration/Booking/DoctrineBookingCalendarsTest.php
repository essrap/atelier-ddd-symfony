<?php

declare(strict_types=1);

namespace App\Tests\Integration\Booking;

use App\Booking\Domain\BookingCalendars;
use App\Booking\Infrastructure\Doctrine\DoctrineBookingCalendars;
use App\Tests\Contract\Booking\BookingCalendarsContract;
use App\Tests\Integration\TestDatabase;

final class DoctrineBookingCalendarsTest extends BookingCalendarsContract
{
    use TestDatabase;

    protected function calendars(): BookingCalendars
    {
        return new DoctrineBookingCalendars($this->entityManager('booking_calendar', 'booking'));
    }
}
