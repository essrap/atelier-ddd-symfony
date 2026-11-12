<?php

declare(strict_types=1);

namespace Example\Ep15Isp\Tests\Before;

use Example\Ep15Isp\Before\BookingRepository;
use Example\Ep15Isp\Model\Booking;

/**
 * To fake the fat interface, every test double must first write fifteen methods it does not need.
 */
abstract class NotUsedBookingRepository implements BookingRepository
{
    public function save(Booking $booking): void
    {
        throw new \LogicException('Not used.');
    }

    public function remove(Booking $booking): void
    {
        throw new \LogicException('Not used.');
    }

    public function find(string $id): ?Booking
    {
        throw new \LogicException('Not used.');
    }

    public function findOrFail(string $id): Booking
    {
        throw new \LogicException('Not used.');
    }

    public function findByRenter(string $renter): array
    {
        throw new \LogicException('Not used.');
    }

    public function findByOwner(string $owner): array
    {
        throw new \LogicException('Not used.');
    }

    public function findBetween(string $listing, \DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        throw new \LogicException('Not used.');
    }

    public function countActiveForOwner(string $owner, \DateTimeImmutable $now): int
    {
        throw new \LogicException('Not used.');
    }

    public function revenueForOwner(string $owner): int
    {
        throw new \LogicException('Not used.');
    }

    public function upcomingForOwner(string $owner, \DateTimeImmutable $now): array
    {
        throw new \LogicException('Not used.');
    }

    public function exportCsv(\DateTimeImmutable $from, \DateTimeImmutable $to): string
    {
        throw new \LogicException('Not used.');
    }

    public function search(array $criteria): array
    {
        throw new \LogicException('Not used.');
    }

    public function purgeOlderThan(\DateTimeImmutable $date): int
    {
        throw new \LogicException('Not used.');
    }

    public function lock(string $id): void
    {
        throw new \LogicException('Not used.');
    }

    public function flush(): void
    {
        throw new \LogicException('Not used.');
    }
}
