<?php

declare(strict_types=1);

namespace App\Listing\Infrastructure\Doctrine;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A row of the listing table, as Doctrine sees it. Plain data, no rule: the rules live in Listing.
 * Only DoctrineListings uses it, to translate a Listing to a row and back.
 */
#[ORM\Entity]
#[ORM\Table(name: 'listing')]
final class ListingRecord
{
    #[ORM\Column(type: Types::TEXT)]
    public string $title;

    #[ORM\Column]
    public int $dailyPriceMinorAmount;

    #[ORM\Column(length: 3)]
    public string $dailyPriceCurrency;

    #[ORM\Column]
    public int $depositMinorAmount;

    #[ORM\Column(length: 3)]
    public string $depositCurrency;

    #[ORM\Column(length: 16)]
    public string $status;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: Types::GUID)]
        public readonly string $id,
    ) {}
}
