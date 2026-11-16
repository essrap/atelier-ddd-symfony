<?php

declare(strict_types=1);

namespace App\Listing\Application\Query;

use App\Shared\Domain\Money;

/**
 * One line of the answer, shaped for the search screen. A view, not an entity: no rule, no method.
 */
final readonly class AvailableListing
{
    public function __construct(
        public string $listingId,
        public string $title,
        public Money $dailyPrice,
    ) {}
}
