<?php

declare(strict_types=1);

namespace App\Booking\Domain\Pricing;

use App\Booking\Domain\Slot;
use App\Shared\Domain\Money;

/**
 * A pricing rule: it adjusts the price of a slot. A new rule is a new class;
 * the calculation that applies them, BookingPrice, does not change (ADR 0009).
 */
interface PriceAdjustment
{
    public function adjust(Money $price, Slot $slot, Money $dailyPrice): Money;
}
