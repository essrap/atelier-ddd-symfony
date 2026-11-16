<?php

declare(strict_types=1);

namespace App\Listing\Application\Query;

/**
 * The read port of the search: it reads its own model, never an aggregate (ADR 0014, ADR 0017).
 */
interface AvailableListingsFinder
{
    /**
     * Sorted by daily price, then by title.
     *
     * @return list<AvailableListing>
     */
    public function find(AvailableListings $query): array;
}
