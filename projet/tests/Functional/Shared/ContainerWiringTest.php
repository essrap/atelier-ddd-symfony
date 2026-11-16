<?php

declare(strict_types=1);

namespace App\Tests\Functional\Shared;

use App\Booking\Application\Command\OpenBookingCalendar;
use App\Booking\Application\Command\OpenBookingCalendarHandler;
use App\Booking\Domain\BookingCalendars;
use App\Payment\Domain\DepositId;
use App\Payment\Domain\DepositRefusalReason;
use App\Payment\Domain\DepositRefused;
use App\Payment\Infrastructure\GatewayDepositHolder;
use App\Shared\Domain\Currency;
use App\Shared\Domain\ListingId;
use App\Shared\Domain\Money;
use Simulator\PaymentGateway\Gateway;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The real container builds the use cases and the adapters, each port bound to the adapter we chose (ADR 0010).
 */
final class ContainerWiringTest extends KernelTestCase
{
    private const string DRILL = '0199f2a4-6b1e-7c3d-9a8f-2e4b6c8d0f12';
    private const string DEPOSIT = '0199f2c0-5a6b-7c8d-9e0f-1a2b3c4d5e6f';

    public function testTheUseCaseAndThePortShareTheSameAdapter(): void
    {
        $listing = ListingId::fromString(self::DRILL);

        self::getContainer()->get(OpenBookingCalendarHandler::class)(new OpenBookingCalendar($listing));

        self::assertTrue(self::getContainer()->get(BookingCalendars::class)->get($listing)->listingId->equals($listing));
    }

    public function testTheDepositHolderTalksToTheContainerGateway(): void
    {
        self::getContainer()->get(Gateway::class)->declineNextWith('insufficient_funds');
        $deposit = DepositId::fromString(self::DEPOSIT);

        $this->expectExceptionObject(DepositRefused::because($deposit, DepositRefusalReason::InsufficientFunds));

        self::getContainer()->get(GatewayDepositHolder::class)->hold($deposit, Money::of(30000, Currency::EUR));
    }
}
