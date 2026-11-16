<?php

declare(strict_types=1);

namespace App\Listing\Application\Query;

use App\Shared\Domain\Money;

/**
 * Which published listings are free on this slot, at this daily price or less? A question: it changes nothing.
 * The end is excluded, like in Slot: a slot that starts when a booking ends is free.
 */
final readonly class AvailableListings
{
    public function __construct(
        public \DateTimeImmutable $start,
        public \DateTimeImmutable $end,
        public Money $maxDailyPrice,
    ) {}
}
