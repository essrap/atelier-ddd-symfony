<?php

declare(strict_types=1);

namespace App\Tests\Unit\Booking\Domain\Pricing;

use App\Booking\Domain\Pricing\WeekendSurcharge;
use App\Booking\Domain\Slot;
use App\Shared\Domain\Currency;
use App\Shared\Domain\Money;
use PHPUnit\Framework\TestCase;

final class WeekendSurchargeTest extends TestCase
{
    public function testAddsTwentyPercentOfTheDailyPriceForSaturdayAndSunday(): void
    {
        self::assertSame(3400, $this->adjust('2026-12-04 10:00', '2026-12-07 10:00', 1000));
    }

    public function testLeavesAWeekdaySlotAlone(): void
    {
        self::assertSame(2000, $this->adjust('2026-12-07 10:00', '2026-12-09 10:00', 1000));
    }

    public function testCountsTheFirstDayOfTheSlot(): void
    {
        self::assertSame(1200, $this->adjust('2026-12-05 10:00', '2026-12-06 10:00', 1000));
    }

    public function testStopsAtTheLastChargedDay(): void
    {
        self::assertSame(2000, $this->adjust('2026-12-03 10:00', '2026-12-05 10:00', 1000));
    }

    public function testRoundsUpFromHalfACent(): void
    {
        self::assertSame(1199, $this->adjust('2026-12-05 10:00', '2026-12-06 10:00', 999));
    }

    public function testRoundsDownBelowHalfACent(): void
    {
        self::assertSame(1196, $this->adjust('2026-12-05 10:00', '2026-12-06 10:00', 997));
    }

    private function adjust(string $start, string $end, int $dailyCents): int
    {
        $slot = Slot::between(new \DateTimeImmutable($start), new \DateTimeImmutable($end));
        $dailyPrice = Money::of($dailyCents, Currency::EUR);

        return (new WeekendSurcharge())
            ->adjust($dailyPrice->multiply($slot->days()), $slot, $dailyPrice)
            ->minorAmount;
    }
}
