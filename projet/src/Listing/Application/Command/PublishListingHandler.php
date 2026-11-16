<?php

declare(strict_types=1);

namespace App\Listing\Application\Command;

use App\Listing\Domain\Listings;
use App\Shared\Domain\DomainEventPublisher;

/**
 * The steps of a publication: find the listing, ask it, save it, publish what happened.
 * No rule here: the listing decides whether it can be published.
 */
final readonly class PublishListingHandler
{
    public function __construct(
        private Listings $listings,
        private DomainEventPublisher $publisher,
    ) {}

    public function __invoke(PublishListing $command): void
    {
        $listing = $this->listings->get($command->listingId);
        $listing->publish($command->now);
        $this->listings->save($listing);
        $this->publisher->publish(...$listing->releaseEvents());
    }
}
