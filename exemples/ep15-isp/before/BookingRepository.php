<?php

declare(strict_types=1);

namespace Example\Ep15Isp\Before;

use Example\Ep15Isp\Model\Booking;

/**
 * One repository for every need anyone ever had. Each client uses one or two of these methods.
 */
interface BookingRepository
{
    public function save(Booking $booking): void;

    public function remove(Booking $booking): void;

    public function find(string $id): ?Booking;

    public function findOrFail(string $id): Booking;

    /** @return list<Booking> */
    public function findByRenter(string $renter): array;

    /** @return list<Booking> */
    public function findByOwner(string $owner): array;

    /** @return list<Booking> */
    public function findBetween(string $listing, \DateTimeImmutable $start, \DateTimeImmutable $end): array;

    public function countActiveForOwner(string $owner, \DateTimeImmutable $now): int;

    public function revenueForOwner(string $owner): int;

    /** @return list<Booking> */
    public function upcomingForOwner(string $owner, \DateTimeImmutable $now): array;

    public function exportCsv(\DateTimeImmutable $from, \DateTimeImmutable $to): string;

    /**
     * @param array<string, string> $criteria
     *
     * @return list<Booking>
     */
    public function search(array $criteria): array;

    public function purgeOlderThan(\DateTimeImmutable $date): int;

    public function lock(string $id): void;

    public function flush(): void;
}
