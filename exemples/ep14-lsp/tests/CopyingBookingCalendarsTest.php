<?php

declare(strict_types=1);

namespace Example\Ep14Lsp\Tests;

use Example\Ep14Lsp\BookingCalendars;
use Example\Ep14Lsp\CopyingBookingCalendars;

final class CopyingBookingCalendarsTest extends BookingCalendarsContract
{
    protected function calendars(): BookingCalendars
    {
        return new CopyingBookingCalendars();
    }
}
