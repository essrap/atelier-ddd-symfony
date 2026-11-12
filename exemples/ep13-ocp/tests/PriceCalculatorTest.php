<?php

declare(strict_types=1);

namespace Example\Ep13Ocp\Tests;

use Example\Ep13Ocp\Before\PriceCalculator;
use PHPUnit\Framework\TestCase;

final class PriceCalculatorTest extends TestCase
{
    public function testChargesEachStartedDay(): void
    {
        self::assertSame(4500, $this->price('standard', '2026-12-07 10:00', '2026-12-09 10:01', 1500));
    }

    public function testChargesOneDayForExactlyTwentyFourHours(): void
    {
        self::assertSame(1500, $this->price('standard', '2026-12-07 10:00', '2026-12-08 10:00', 1500));
        self::assertSame(3000, $this->price('standard', '2026-12-07 10:00:00', '2026-12-08 10:00:01', 1500));
    }

    public function testStandardIgnoresWeekendsAndLongRentals(): void
    {
        self::assertSame(7000, $this->price('standard', '2026-12-04 10:00', '2026-12-11 10:00', 1000));
    }

    public function testAddsTwentyPercentPerWeekendDay(): void
    {
        self::assertSame(3400, $this->price('weekend', '2026-12-04 10:00', '2026-12-07 10:00', 1000));
        self::assertSame(7400, $this->price('weekend', '2026-12-04 10:00', '2026-12-11 10:00', 1000));
    }

    public function testCountsAWeekendDayFromItsFirstHour(): void
    {
        self::assertSame(1200, $this->price('weekend', '2026-12-05 10:00', '2026-12-06 10:00', 1000));
        self::assertSame(2000, $this->price('weekend', '2026-12-03 10:00', '2026-12-05 10:00', 1000));
    }

    public function testRoundsTheWeekendSurchargeToTheNearestCent(): void
    {
        self::assertSame(1199, $this->price('weekend', '2026-12-05 10:00', '2026-12-06 10:00', 999));
        self::assertSame(1196, $this->price('weekend', '2026-12-05 10:00', '2026-12-06 10:00', 997));
    }

    public function testTakesTenPercentOffFromSevenDays(): void
    {
        self::assertSame(6000, $this->price('long', '2026-12-07 10:00', '2026-12-13 10:00', 1000));
        self::assertSame(6300, $this->price('long', '2026-12-07 10:00', '2026-12-14 10:00', 1000));
    }

    public function testRoundsTheDiscountToTheNearestCent(): void
    {
        self::assertSame(6331, $this->price('long', '2026-12-07 10:00', '2026-12-14 10:00', 1005));
        self::assertSame(6313, $this->price('long', '2026-12-07 10:00', '2026-12-14 10:00', 1002));
    }

    public function testRefusesAnUnknownRule(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown pricing rule: student.');

        $this->price('student', '2026-12-07 10:00', '2026-12-08 10:00', 1000);
    }

    private function price(string $rule, string $start, string $end, int $dailyPrice): int
    {
        return (new PriceCalculator())->price(
            $rule,
            new \DateTimeImmutable($start),
            new \DateTimeImmutable($end),
            $dailyPrice,
        );
    }
}
