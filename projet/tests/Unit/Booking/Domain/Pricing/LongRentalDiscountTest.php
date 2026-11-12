<?php

declare(strict_types=1);

namespace App\Tests\Unit\Booking\Domain\Pricing;

use App\Booking\Domain\Pricing\BookingPrice;
use App\Booking\Domain\Pricing\LongRentalDiscount;
use App\Booking\Domain\Pricing\WeekendSurcharge;
use App\Booking\Domain\Slot;
use App\Shared\Domain\Currency;
use App\Shared\Domain\Money;
use PHPUnit\Framework\TestCase;

final class LongRentalDiscountTest extends TestCase
{
    public function testLeavesSixDaysAlone(): void
    {
        self::assertSame(6000, $this->price('2026-12-07 10:00', '2026-12-13 10:00', 1000));
    }

    public function testTakesTenPercentOffFromSevenDays(): void
    {
        self::assertSame(6300, $this->price('2026-12-07 10:00', '2026-12-14 10:00', 1000));
    }

    public function testRoundsTheDiscountToTheNearestCent(): void
    {
        self::assertSame(8140, $this->price('2026-12-07 10:00', '2026-12-16 10:00', 1005));
        self::assertSame(8149, $this->price('2026-12-07 10:00', '2026-12-16 10:00', 1006));
    }

    public function testDiscountsTheWeekendSurchargeWhenItComesAfter(): void
    {
        $slot = $this->slot('2026-12-04 10:00', '2026-12-12 10:00');
        $dailyPrice = Money::of(1000, Currency::EUR);

        $surchargeFirst = new BookingPrice(new WeekendSurcharge(), new LongRentalDiscount());

        self::assertSame(7560, $surchargeFirst->for($slot, $dailyPrice)->minorAmount);
    }

    private function price(string $start, string $end, int $dailyCents): int
    {
        return (new BookingPrice(new LongRentalDiscount()))
            ->for($this->slot($start, $end), Money::of($dailyCents, Currency::EUR))
            ->minorAmount;
    }

    private function slot(string $start, string $end): Slot
    {
        return Slot::between(new \DateTimeImmutable($start), new \DateTimeImmutable($end));
    }
}
