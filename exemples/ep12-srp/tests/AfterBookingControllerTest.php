<?php

declare(strict_types=1);

namespace Example\Ep12Srp\Tests;

use Example\Ep12Srp\After\BookingConfirmationMailer;
use Example\Ep12Srp\After\BookingController;
use Example\Ep12Srp\After\BookingPriceCalculator;
use Example\Ep12Srp\After\BookingRequestValidator;
use Example\Ep12Srp\After\BookSlotHandler;
use Example\Ep12Srp\After\InMemoryBookings;

final class AfterBookingControllerTest extends BookingControllerCharacterization
{
    protected function controller(MailerSpy $mailer): \Closure
    {
        $handler = new BookSlotHandler(
            self::LISTINGS,
            new InMemoryBookings(),
            new BookingPriceCalculator(),
            new BookingConfirmationMailer($mailer),
        );

        return (new BookingController(new BookingRequestValidator(), $handler))(...);
    }
}
