<?php

declare(strict_types=1);

namespace Example\Ep15Isp\After;

use Example\Ep15Isp\Model\Booking;

/**
 * What booking a slot needs: the bookings in the way, and a way to keep a new one.
 */
interface BookingStore
{
    /** @return list<Booking> */
    public function findBetween(string $listing, \DateTimeImmutable $start, \DateTimeImmutable $end): array;

    public function save(Booking $booking): void;
}
