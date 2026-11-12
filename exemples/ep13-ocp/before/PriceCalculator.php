<?php

declare(strict_types=1);

namespace Example\Ep13Ocp\Before;

/**
 * The price of a booking, in cents. Every new pricing rule adds a case here,
 * and reopens a calculation that already works.
 */
final class PriceCalculator
{
    public function price(string $rule, \DateTimeImmutable $start, \DateTimeImmutable $end, int $dailyPrice): int
    {
        $days = (int) ceil(($end->getTimestamp() - $start->getTimestamp()) / 86400);
        $price = $days * $dailyPrice;

        switch ($rule) {
            case 'standard':
                return $price;

            case 'weekend':
                $surcharge = (int) round($dailyPrice * 0.2);
                for ($day = 0; $day < $days; ++$day) {
                    $date = $start->add(new \DateInterval("P{$day}D"));
                    if ($date->format('N') >= '6') {
                        $price += $surcharge;
                    }
                }

                return $price;

            case 'long':
                if ($days >= 7) {
                    $price -= (int) round($price * 0.1);
                }

                return $price;

            default:
                throw new \InvalidArgumentException("Unknown pricing rule: {$rule}.");
        }
    }
}
