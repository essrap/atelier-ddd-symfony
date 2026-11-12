<?php

declare(strict_types=1);

namespace Example\Ep15Isp\Tests\After;

use Example\Ep15Isp\After\BookingStore;
use Example\Ep15Isp\Model\Booking;

final class SpyBookingStore implements BookingStore
{
    /** @var list<Booking> */
    public array $saved = [];

    /**
     * @param list<Booking> $inTheWay the bookings found between 2026-12-05 and 2026-12-07 on the drill
     */
    public function __construct(private readonly array $inTheWay) {}

    public function findBetween(string $listing, \DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        $asked = 'drill' === $listing
            && '2026-12-05' === $start->format('Y-m-d')
            && '2026-12-07' === $end->format('Y-m-d');

        return $asked ? $this->inTheWay : [];
    }

    public function save(Booking $booking): void
    {
        $this->saved[] = $booking;
    }
}
