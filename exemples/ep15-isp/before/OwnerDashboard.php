<?php

declare(strict_types=1);

namespace Example\Ep15Isp\Before;

final readonly class OwnerDashboard
{
    public function __construct(private BookingRepository $bookings) {}

    /**
     * @return array{active: int, revenue: int}
     */
    public function summary(string $owner, \DateTimeImmutable $now): array
    {
        return [
            'active' => $this->bookings->countActiveForOwner($owner, $now),
            'revenue' => $this->bookings->revenueForOwner($owner),
        ];
    }
}
