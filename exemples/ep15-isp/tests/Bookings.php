<?php

declare(strict_types=1);

namespace Example\Ep15Isp\Tests;

use Example\Ep15Isp\Model\Booking;

final class Bookings
{
    public static function drill(string $id = 'b1', string $start = '2026-12-05', string $end = '2026-12-07', string $owner = 'malik', int $price = 3000): Booking
    {
        return new Booking($id, 'drill', $owner, 'nora', new \DateTimeImmutable($start), new \DateTimeImmutable($end), $price);
    }
}
