<?php

declare(strict_types=1);

namespace App\Booking\Application\Query;

use App\Shared\Domain\ListingId;

/**
 * The read port of the schedules (ADR 0018). A read model, not a repository: it gives back no aggregate.
 */
interface ListingSchedules
{
    /**
     * A listing without booking has an empty schedule.
     */
    public function of(ListingId $listingId): ListingSchedule;
}
