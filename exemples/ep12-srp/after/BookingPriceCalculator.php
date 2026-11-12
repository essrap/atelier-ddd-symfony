<?php

declare(strict_types=1);

namespace Example\Ep12Srp\After;

final class BookingPriceCalculator
{
    private const int WEEKEND_SURCHARGE_PERCENT = 20;
    private const int LONG_RENTAL_DAYS = 7;
    private const int LONG_RENTAL_DISCOUNT_PERCENT = 10;

    public function price(\DateTimeImmutable $start, \DateTimeImmutable $end, int $dailyPrice): int
    {
        $price = 0;
        for ($day = $start; $day < $end; $day = $day->modify('+1 day')) {
            $price += $dailyPrice;
            if ((int) $day->format('N') >= 6) {
                $price += intdiv($dailyPrice * self::WEEKEND_SURCHARGE_PERCENT + 50, 100);
            }
        }
        if ($start->diff($end)->days >= self::LONG_RENTAL_DAYS) {
            $price -= intdiv($price * self::LONG_RENTAL_DISCOUNT_PERCENT + 50, 100);
        }

        return $price;
    }
}
