<?php

declare(strict_types=1);

namespace App\Listing\Infrastructure\Doctrine;

use App\Listing\Domain\Listing;
use App\Listing\Domain\ListingNotFound;
use App\Listing\Domain\Listings;
use App\Listing\Domain\ListingStatus;
use App\Shared\Domain\Currency;
use App\Shared\Domain\ListingId;
use App\Shared\Domain\Money;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\VarExporter\Instantiator;

/**
 * Keeps listings in the database. Doctrine only sees ListingRecord;
 * this class translates a Listing to its record and back, and the domain knows nothing of it.
 */
final readonly class DoctrineListings implements Listings
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function get(ListingId $id): Listing
    {
        $record = $this->entityManager->find(ListingRecord::class, $id->toString())
            ?? throw ListingNotFound::withId($id);

        return Instantiator::instantiate(Listing::class, [
            'id' => ListingId::fromString($record->id),
            'title' => $record->title,
            'dailyPrice' => Money::of($record->dailyPriceMinorAmount, Currency::from($record->dailyPriceCurrency)),
            'deposit' => Money::of($record->depositMinorAmount, Currency::from($record->depositCurrency)),
            'status' => ListingStatus::from($record->status),
        ]);
    }

    public function save(Listing $listing): void
    {
        $record = $this->entityManager->find(ListingRecord::class, $listing->id->toString());
        if (null === $record) {
            $record = new ListingRecord($listing->id->toString());
            $this->entityManager->persist($record);
        }

        $record->title = $listing->title;
        $record->dailyPriceMinorAmount = $listing->dailyPrice->minorAmount;
        $record->dailyPriceCurrency = $listing->dailyPrice->currency->value;
        $record->depositMinorAmount = $listing->deposit->minorAmount;
        $record->depositCurrency = $listing->deposit->currency->value;
        $record->status = $listing->status->value;

        $this->entityManager->flush();
    }
}
