<?php

declare(strict_types=1);

namespace App\Listing\Application\Command;

use App\Shared\Domain\ListingId;

/**
 * Command: the owner asks to put a draft listing in the catalogue. An intention, nothing more.
 */
final readonly class PublishListing
{
    public function __construct(
        public ListingId $listingId,
        public \DateTimeImmutable $now,
    ) {}
}
