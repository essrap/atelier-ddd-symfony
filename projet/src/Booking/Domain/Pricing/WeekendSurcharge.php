<?php

declare(strict_types=1);

namespace App\Booking\Domain\Pricing;

use App\Booking\Domain\Slot;
use App\Shared\Domain\Money;

/**
 * +20 % of the daily price for each charged day that starts on a Saturday or a Sunday.
 */
final readonly class WeekendSurcharge implements PriceAdjustment
{
    private const int PERCENT = 20;

    public function adjust(Money $price, Slot $slot, Money $dailyPrice): Money
    {
        $surcharge = $dailyPrice->percent(self::PERCENT);
        for ($day = 0; $day < $slot->days(); ++$day) {
            if ($slot->start->add(new \DateInterval("P{$day}D"))->format('N') >= '6') {
                $price = $price->add($surcharge);
            }
        }

        return $price;
    }
}
