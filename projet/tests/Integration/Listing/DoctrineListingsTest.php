<?php

declare(strict_types=1);

namespace App\Tests\Integration\Listing;

use App\Listing\Domain\Listings;
use App\Listing\Infrastructure\Doctrine\DoctrineListings;
use App\Tests\Contract\Listing\ListingsContract;
use App\Tests\Integration\TestDatabase;

final class DoctrineListingsTest extends ListingsContract
{
    use TestDatabase;

    protected function listings(): Listings
    {
        return new DoctrineListings($this->entityManager('listing'));
    }
}
