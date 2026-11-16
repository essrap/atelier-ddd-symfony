<?php

declare(strict_types=1);

namespace App\Booking\Application\Query;

/**
 * The schedule of a listing, shaped for its screen. A view: no rule, no method.
 */
final readonly class ListingSchedule
{
    /**
     * @param list<ListingScheduleEntry> $entries sorted by start
     */
    public function __construct(
        public string $listingId,
        public array $entries,
    ) {}
}
