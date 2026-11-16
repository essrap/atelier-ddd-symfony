<?php

declare(strict_types=1);

namespace App\Booking\Application\Query;

/**
 * One booking on the schedule. The dates it was booked and cancelled come from the events:
 * null when the schedule was rebuilt from the write tables, which do not keep them.
 */
final readonly class ListingScheduleEntry
{
    public function __construct(
        public string $bookingId,
        public \DateTimeImmutable $start,
        public \DateTimeImmutable $end,
        public string $status,
        public ?\DateTimeImmutable $bookedAt,
        public ?\DateTimeImmutable $cancelledAt,
    ) {}
}
