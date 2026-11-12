<?php

declare(strict_types=1);

namespace Example\Ep15Isp\After;

use Example\Ep15Isp\Model\Booking;

/**
 * One class may still play every role: each client only sees the interface it asked for.
 */
final class InMemoryBookings implements BookingStore, OwnerDashboardReader, BookingExporter
{
    /** @var list<Booking> */
    private array $bookings = [];

    public function findBetween(string $listing, \DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        return array_values(array_filter(
            $this->bookings,
            static fn(Booking $booking): bool => $booking->listing === $listing
                && $booking->start < $end && $start < $booking->end,
        ));
    }

    public function save(Booking $booking): void
    {
        $this->bookings[] = $booking;
    }

    public function countActiveForOwner(string $owner, \DateTimeImmutable $now): int
    {
        return \count(array_filter(
            $this->bookings,
            static fn(Booking $booking): bool => $booking->owner === $owner
                && $booking->start <= $now && $now < $booking->end,
        ));
    }

    public function revenueForOwner(string $owner): int
    {
        return array_sum(array_map(
            static fn(Booking $booking): int => $booking->owner === $owner ? $booking->price : 0,
            $this->bookings,
        ));
    }

    public function exportCsv(\DateTimeImmutable $from, \DateTimeImmutable $to): string
    {
        $lines = ['id,listing,renter,start,end,price'];
        foreach ($this->bookings as $booking) {
            if ($booking->start >= $from && $booking->start < $to) {
                $lines[] = implode(',', [
                    $booking->id,
                    $booking->listing,
                    $booking->renter,
                    $booking->start->format('Y-m-d'),
                    $booking->end->format('Y-m-d'),
                    $booking->price,
                ]);
            }
        }

        return implode("\n", $lines) . "\n";
    }
}
