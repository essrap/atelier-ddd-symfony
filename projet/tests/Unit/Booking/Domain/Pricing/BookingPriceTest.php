<?php

declare(strict_types=1);

namespace App\Tests\Unit\Booking\Domain\Pricing;

use App\Booking\Domain\Pricing\BookingPrice;
use App\Booking\Domain\Pricing\PriceAdjustment;
use App\Booking\Domain\Slot;
use App\Shared\Domain\Currency;
use App\Shared\Domain\Money;
use PHPUnit\Framework\TestCase;

final class BookingPriceTest extends TestCase
{
    public function testChargesTheDailyPriceForEachStartedDay(): void
    {
        $price = (new BookingPrice())->for($this->slot('2026-12-07 10:00', '2026-12-09 10:01'), $this->euros(1500));

        self::assertTrue($price->equals($this->euros(4500)));
    }

    public function testAppliesTheAdjustmentsInTheOrderGiven(): void
    {
        $slot = $this->slot('2026-12-07 10:00', '2026-12-08 10:00');

        $addThenDouble = new BookingPrice($this->addOneEuro(), $this->double());
        $doubleThenAdd = new BookingPrice($this->double(), $this->addOneEuro());

        self::assertSame(2200, $addThenDouble->for($slot, $this->euros(1000))->minorAmount);
        self::assertSame(2100, $doubleThenAdd->for($slot, $this->euros(1000))->minorAmount);
    }

    public function testGivesEachAdjustmentTheSlotAndTheDailyPrice(): void
    {
        $slot = $this->slot('2026-12-07 10:00', '2026-12-10 10:00');
        $spy = new class implements PriceAdjustment {
            public ?Slot $slot = null;
            public ?Money $dailyPrice = null;

            public function adjust(Money $price, Slot $slot, Money $dailyPrice): Money
            {
                $this->slot = $slot;
                $this->dailyPrice = $dailyPrice;

                return $price;
            }
        };

        (new BookingPrice($spy))->for($slot, $this->euros(1000));

        self::assertSame($slot, $spy->slot);
        self::assertTrue($this->euros(1000)->equals($spy->dailyPrice ?? $this->euros(0)));
    }

    private function addOneEuro(): PriceAdjustment
    {
        return new class implements PriceAdjustment {
            public function adjust(Money $price, Slot $slot, Money $dailyPrice): Money
            {
                return $price->add(Money::of(100, $price->currency));
            }
        };
    }

    private function double(): PriceAdjustment
    {
        return new class implements PriceAdjustment {
            public function adjust(Money $price, Slot $slot, Money $dailyPrice): Money
            {
                return $price->multiply(2);
            }
        };
    }

    private function slot(string $start, string $end): Slot
    {
        return Slot::between(new \DateTimeImmutable($start), new \DateTimeImmutable($end));
    }

    private function euros(int $cents): Money
    {
        return Money::of($cents, Currency::EUR);
    }
}
