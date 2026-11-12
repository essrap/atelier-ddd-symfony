<?php

declare(strict_types=1);

namespace App\Booking\Domain\Pricing;

use App\Booking\Domain\Slot;
use App\Shared\Domain\Money;

/**
 * The price of a booking: the daily price for each started day,
 * then every adjustment, in the order it was given.
 */
final readonly class BookingPrice
{
    /** @var array<PriceAdjustment> */
    private array $adjustments;

    public function __construct(PriceAdjustment ...$adjustments)
    {
        $this->adjustments = $adjustments;
    }

    public function for(Slot $slot, Money $dailyPrice): Money
    {
        $price = $dailyPrice->multiply($slot->days());
        foreach ($this->adjustments as $adjustment) {
            $price = $adjustment->adjust($price, $slot, $dailyPrice);
        }

        return $price;
    }
}
