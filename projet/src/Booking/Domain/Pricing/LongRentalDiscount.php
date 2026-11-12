<?php

declare(strict_types=1);

namespace App\Booking\Domain\Pricing;

use App\Booking\Domain\Slot;
use App\Shared\Domain\Money;

/**
 * -10 % on the whole price from 7 charged days.
 */
final readonly class LongRentalDiscount implements PriceAdjustment
{
    private const int FROM_DAYS = 7;
    private const int PERCENT = 10;

    public function adjust(Money $price, Slot $slot, Money $dailyPrice): Money
    {
        if ($slot->days() < self::FROM_DAYS) {
            return $price;
        }

        return $price->subtract($price->percent(self::PERCENT));
    }
}
