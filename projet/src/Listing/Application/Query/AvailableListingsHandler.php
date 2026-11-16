<?php

declare(strict_types=1);

namespace App\Listing\Application\Query;

/**
 * Answers the search. It asks its read port and gives the answer back: no aggregate, no repository.
 */
final readonly class AvailableListingsHandler
{
    public function __construct(private AvailableListingsFinder $finder) {}

    /**
     * @return list<AvailableListing>
     */
    public function __invoke(AvailableListings $query): array
    {
        return $this->finder->find($query);
    }
}
