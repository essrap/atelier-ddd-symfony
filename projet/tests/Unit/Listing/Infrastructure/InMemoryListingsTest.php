<?php

declare(strict_types=1);

namespace App\Tests\Unit\Listing\Infrastructure;

use App\Listing\Domain\Listings;
use App\Listing\Infrastructure\InMemoryListings;
use App\Tests\Contract\Listing\ListingsContract;

final class InMemoryListingsTest extends ListingsContract
{
    protected function listings(): Listings
    {
        return new InMemoryListings();
    }
}
