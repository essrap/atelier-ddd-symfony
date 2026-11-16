<?php

declare(strict_types=1);

namespace App\Tests\Integration\Listing;

use App\Booking\Domain\BookingCalendar;
use App\Booking\Domain\BookingId;
use App\Booking\Domain\Slot;
use App\Booking\Infrastructure\Doctrine\DoctrineBookingCalendars;
use App\Listing\Application\Query\AvailableListing;
use App\Listing\Application\Query\AvailableListings;
use App\Listing\Domain\Listing;
use App\Listing\Infrastructure\Doctrine\DoctrineAvailableListingsFinder;
use App\Listing\Infrastructure\Doctrine\DoctrineListings;
use App\Shared\Domain\Currency;
use App\Shared\Domain\ListingId;
use App\Shared\Domain\Money;
use App\Tests\Integration\TestDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * The search on PostgreSQL. The data is written by the write side, aggregates and repositories,
 * so the query reads exactly what the application saves.
 */
final class DoctrineAvailableListingsFinderTest extends TestCase
{
    use TestDatabase;

    private const string HEDGE_TRIMMER = '0199f2a4-6b1e-7c3d-9a8f-2e4b6c8d0f21';
    private const string CHAINSAW = '0199f2a4-6b1e-7c3d-9a8f-2e4b6c8d0f22';
    private const string LEAF_BLOWER = '0199f2a4-6b1e-7c3d-9a8f-2e4b6c8d0f23';
    private const string BOOKING = '0199f2b0-1a2b-7c3d-8e4f-5a6b7c8d9e01';

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->entityManager = $this->entityManager('listing', 'booking_calendar', 'booking');
    }

    public function testFindsAPublishedListingFreeOnTheSlot(): void
    {
        $this->publishedWithCalendar(self::HEDGE_TRIMMER, 'Hedge trimmer', 1500);

        self::assertEquals(
            [new AvailableListing(self::HEDGE_TRIMMER, 'Hedge trimmer', Money::of(1500, Currency::EUR))],
            $this->search('2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00', 2000),
        );
    }

    public function testLeavesOutAListingBookedOnTheSlot(): void
    {
        $this->publishedWithCalendar(self::HEDGE_TRIMMER, 'Hedge trimmer', 1500);
        $this->book(self::HEDGE_TRIMMER, '2026-12-06T10:00:00+01:00', '2026-12-08T10:00:00+01:00');

        self::assertSame([], $this->search('2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00', 2000));
    }

    public function testTheSlotRightAfterABookingIsFree(): void
    {
        $this->publishedWithCalendar(self::HEDGE_TRIMMER, 'Hedge trimmer', 1500);
        $this->book(self::HEDGE_TRIMMER, '2026-12-03T10:00:00+01:00', '2026-12-05T10:00:00+01:00');

        self::assertCount(1, $this->search('2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00', 2000));
    }

    public function testTheSlotRightBeforeABookingIsFree(): void
    {
        $this->publishedWithCalendar(self::HEDGE_TRIMMER, 'Hedge trimmer', 1500);
        $this->book(self::HEDGE_TRIMMER, '2026-12-07T10:00:00+01:00', '2026-12-09T10:00:00+01:00');

        self::assertCount(1, $this->search('2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00', 2000));
    }

    public function testComparesInstantsWhateverTheirOffset(): void
    {
        $this->publishedWithCalendar(self::HEDGE_TRIMMER, 'Hedge trimmer', 1500);
        $this->book(self::HEDGE_TRIMMER, '2026-12-03T10:00:00+01:00', '2026-12-05T10:00:00+01:00');

        self::assertSame([], $this->search('2026-12-05T08:00:00Z', '2026-12-07T10:00:00Z', 2000));
    }

    public function testACancelledBookingFreesTheSlot(): void
    {
        $this->publishedWithCalendar(self::HEDGE_TRIMMER, 'Hedge trimmer', 1500);
        $this->book(self::HEDGE_TRIMMER, '2026-12-06T10:00:00+01:00', '2026-12-08T10:00:00+01:00', cancelled: true);

        self::assertCount(1, $this->search('2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00', 2000));
    }

    public function testLeavesOutADraft(): void
    {
        $this->listings()->save($this->listing(self::HEDGE_TRIMMER, 'Hedge trimmer', 1500));
        $this->openCalendar(self::HEDGE_TRIMMER);

        self::assertSame([], $this->search('2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00', 2000));
    }

    public function testLeavesOutAListingWithoutCalendar(): void
    {
        $listing = $this->listing(self::HEDGE_TRIMMER, 'Hedge trimmer', 1500);
        $listing->publish(new \DateTimeImmutable('2026-11-20T09:00:00+01:00'));
        $this->listings()->save($listing);

        self::assertSame([], $this->search('2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00', 2000));
    }

    public function testKeepsTheMaximumPriceAndLeavesOutAbove(): void
    {
        $this->publishedWithCalendar(self::HEDGE_TRIMMER, 'Hedge trimmer', 2000);
        $this->publishedWithCalendar(self::CHAINSAW, 'Chainsaw', 2001);

        self::assertSame(
            [self::HEDGE_TRIMMER],
            $this->ids($this->search('2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00', 2000)),
        );
    }

    public function testLeavesOutAnotherCurrency(): void
    {
        $this->publishedWithCalendar(self::HEDGE_TRIMMER, 'Hedge trimmer', 1500, Currency::CHF);

        self::assertSame([], $this->search('2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00', 2000));
    }

    public function testSortsByDailyPriceThenByTitle(): void
    {
        $this->publishedWithCalendar(self::CHAINSAW, 'Chainsaw', 1800);
        $this->publishedWithCalendar(self::LEAF_BLOWER, 'Leaf blower', 1200);
        $this->publishedWithCalendar(self::HEDGE_TRIMMER, 'Hedge trimmer', 1800);

        self::assertSame(
            [self::LEAF_BLOWER, self::CHAINSAW, self::HEDGE_TRIMMER],
            $this->ids($this->search('2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00', 2000)),
        );
    }

    /**
     * @return list<AvailableListing>
     */
    private function search(string $start, string $end, int $maxDailyPrice): array
    {
        return new DoctrineAvailableListingsFinder($this->entityManager->getConnection())->find(new AvailableListings(
            new \DateTimeImmutable($start),
            new \DateTimeImmutable($end),
            Money::of($maxDailyPrice, Currency::EUR),
        ));
    }

    private function publishedWithCalendar(string $id, string $title, int $dailyPrice, Currency $currency = Currency::EUR): void
    {
        $listing = $this->listing($id, $title, $dailyPrice, $currency);
        $listing->publish(new \DateTimeImmutable('2026-11-20T09:00:00+01:00'));
        $this->listings()->save($listing);
        $this->openCalendar($id);
    }

    private function listing(string $id, string $title, int $dailyPrice, Currency $currency = Currency::EUR): Listing
    {
        return Listing::draft(ListingId::fromString($id), $title, Money::of($dailyPrice, $currency), Money::of(50000, $currency));
    }

    private function openCalendar(string $listingId): void
    {
        new DoctrineBookingCalendars($this->entityManager)->save(BookingCalendar::forListing(ListingId::fromString($listingId)));
    }

    private function book(string $listingId, string $start, string $end, bool $cancelled = false): void
    {
        $calendars = new DoctrineBookingCalendars($this->entityManager);
        $calendar = $calendars->get(ListingId::fromString($listingId));
        $booking = BookingId::fromString(self::BOOKING);
        $now = new \DateTimeImmutable('2026-11-25T09:00:00+01:00');
        $calendar->book($booking, Slot::between(new \DateTimeImmutable($start), new \DateTimeImmutable($end)), $now);
        if ($cancelled) {
            $calendar->cancel($booking, $now);
        }
        $calendars->save($calendar);
    }

    private function listings(): DoctrineListings
    {
        return new DoctrineListings($this->entityManager);
    }

    /**
     * @param list<AvailableListing> $listings
     *
     * @return list<string>
     */
    private function ids(array $listings): array
    {
        return array_map(static fn(AvailableListing $listing): string => $listing->listingId, $listings);
    }
}
