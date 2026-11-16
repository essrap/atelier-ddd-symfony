<?php

declare(strict_types=1);

namespace App\Tests\Unit\Listing\Application\Command;

use App\Listing\Application\Command\PublishListing;
use App\Listing\Application\Command\PublishListingHandler;
use App\Listing\Domain\Listing;
use App\Listing\Domain\ListingPublished;
use App\Listing\Domain\ListingRuleBroken;
use App\Listing\Domain\ListingStatus;
use App\Listing\Infrastructure\InMemoryListings;
use App\Shared\Domain\Currency;
use App\Shared\Domain\ListingId;
use App\Shared\Domain\Money;
use App\Shared\Infrastructure\InMemoryDomainEventPublisher;
use PHPUnit\Framework\TestCase;

final class PublishListingHandlerTest extends TestCase
{
    private const string WASHER = '019a7b2c-1d3e-7f4a-8b5c-6d7e8f9a0b11';

    public function testPublishesADraft(): void
    {
        $listings = $this->listingsWithTheWasher();
        $publisher = new InMemoryDomainEventPublisher();

        new PublishListingHandler($listings, $publisher)($this->publish());

        self::assertSame(ListingStatus::Published, $listings->get($this->washer())->status);
        self::assertEquals([new ListingPublished($this->washer(), $this->now())], $publisher->published());
    }

    public function testRefusesToPublishTwice(): void
    {
        $listings = $this->listingsWithTheWasher();
        $handler = new PublishListingHandler($listings, new InMemoryDomainEventPublisher());
        $handler($this->publish());

        $this->expectExceptionObject(ListingRuleBroken::cannotPublish(ListingStatus::Published));

        $handler($this->publish());
    }

    public function testRefusesToPublishAWithdrawnListing(): void
    {
        $listings = $this->listingsWithTheWasher();
        $listing = $listings->get($this->washer());
        $listing->withdraw();
        $listings->save($listing);

        $this->expectExceptionObject(ListingRuleBroken::cannotPublish(ListingStatus::Withdrawn));

        new PublishListingHandler($listings, new InMemoryDomainEventPublisher())($this->publish());
    }

    public function testPublishesNothingWhenTheListingRefuses(): void
    {
        $listings = $this->listingsWithTheWasher();
        $listing = $listings->get($this->washer());
        $listing->withdraw();
        $listings->save($listing);
        $publisher = new InMemoryDomainEventPublisher();

        try {
            new PublishListingHandler($listings, $publisher)($this->publish());
        } catch (ListingRuleBroken) {
        }

        self::assertSame([], $publisher->published());
    }

    private function listingsWithTheWasher(): InMemoryListings
    {
        $listings = new InMemoryListings();
        $listings->save(Listing::draft(
            $this->washer(),
            'Pressure washer',
            Money::of(1500, Currency::EUR),
            Money::of(10000, Currency::EUR),
        ));

        return $listings;
    }

    private function publish(): PublishListing
    {
        return new PublishListing($this->washer(), $this->now());
    }

    private function washer(): ListingId
    {
        return ListingId::fromString(self::WASHER);
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-11-17 08:00');
    }
}
