<?php

declare(strict_types=1);

namespace App\Tests\Functional\Shared;

use App\Booking\Application\Command\OpenBookingCalendar;
use App\Booking\Domain\BookingCalendars;
use App\Payment\Domain\DepositId;
use App\Payment\Domain\DepositRefusalReason;
use App\Payment\Domain\DepositRefused;
use App\Payment\Infrastructure\GatewayDepositHolder;
use App\Shared\Domain\Currency;
use App\Shared\Application\CommandBus;
use App\Shared\Domain\ListingId;
use App\Shared\Domain\Money;
use Simulator\PaymentGateway\Gateway;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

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

        self::getContainer()->get(CommandBus::class)->dispatch(new OpenBookingCalendar($listing));

        self::assertTrue(self::getContainer()->get(BookingCalendars::class)->get($listing)->listingId->equals($listing));
    }

    public function testTheDepositHolderTalksToTheContainerGateway(): void
    {
        self::getContainer()->get(Gateway::class)->declineNextWith('insufficient_funds');
        $deposit = DepositId::fromString(self::DEPOSIT);

        $this->expectExceptionObject(DepositRefused::because($deposit, DepositRefusalReason::InsufficientFunds));

        self::getContainer()->get(GatewayDepositHolder::class)->hold($deposit, Money::of(30000, Currency::EUR));
    }

    public function testEveryCommandHasAHandlerOnTheCommandBus(): void
    {
        $debug = new CommandTester(new Application(self::bootKernel())->find('debug:messenger'));
        $debug->execute(['bus' => 'command.bus']);
        $handled = $debug->getDisplay();

        $commands = $this->commands();
        foreach ($commands as $command) {
            self::assertStringContainsString($command, $handled, \sprintf('%s has no handler on the command bus.', $command));
        }
        self::assertNotSame([], $commands);
    }

    /**
     * Every class of the Application/Command folders that is not a handler.
     *
     * @return list<string>
     */
    private function commands(): array
    {
        $files = glob(\dirname(__DIR__, 3) . '/src/*/Application/Command/*.php');
        $commands = [];
        foreach (false === $files ? [] : $files as $file) {
            if (!str_ends_with($file, 'Handler.php')) {
                $context = basename(\dirname($file, 3));
                $commands[] = \sprintf('App\\%s\\Application\\Command\\%s', $context, basename($file, '.php'));
            }
        }

        return $commands;
    }
}
