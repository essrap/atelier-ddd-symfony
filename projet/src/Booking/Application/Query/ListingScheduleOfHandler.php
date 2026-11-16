<?php

declare(strict_types=1);

namespace App\Booking\Application\Query;

/**
 * Answers the schedule of a listing from its read model.
 */
final readonly class ListingScheduleOfHandler
{
    public function __construct(private ListingSchedules $schedules) {}

    public function __invoke(ListingScheduleOf $query): ListingSchedule
    {
        return $this->schedules->of($query->listingId);
    }
}
