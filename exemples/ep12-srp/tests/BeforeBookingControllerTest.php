<?php

declare(strict_types=1);

namespace Example\Ep12Srp\Tests;

use Example\Ep12Srp\Before\BookingController;

final class BeforeBookingControllerTest extends BookingControllerCharacterization
{
    protected function controller(MailerSpy $mailer): \Closure
    {
        return (new BookingController(self::LISTINGS, $mailer))(...);
    }
}
