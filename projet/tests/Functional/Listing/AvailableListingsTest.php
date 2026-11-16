<?php

declare(strict_types=1);

namespace App\Tests\Functional\Listing;

use App\Booking\Application\Command\OpenBookingCalendar;
use App\Listing\Application\Command\PublishListing;
use App\Listing\Domain\Listing;
use App\Listing\Domain\Listings;
use App\Shared\Application\CommandBus;
use App\Shared\Domain\Currency;
use App\Shared\Domain\ListingId;
use App\Shared\Domain\Money;
use App\Tests\Functional\RunsTheWorker;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The search over HTTP, from end to end: the listings are written through the commands and the booking API,
 * then read through the QueryBus.
 */
final class AvailableListingsTest extends WebTestCase
{
    use RunsTheWorker;

    private const string HEDGE_TRIMMER = '0199f2a4-6b1e-7c3d-9a8f-2e4b6c8d0f21';
    private const string CHAINSAW = '0199f2a4-6b1e-7c3d-9a8f-2e4b6c8d0f22';

    public function testFindsTheListingsFreeOnTheSlot(): void
    {
        $client = $this->clientWithTwoListings();

        $this->search($client, ['start' => '2026-12-05T10:00:00+01:00', 'end' => '2026-12-07T10:00:00+01:00', 'maxDailyPrice' => '2000', 'currency' => 'EUR']);

        self::assertResponseStatusCodeSame(200);
        self::assertSame(
            '[{"id":"' . self::HEDGE_TRIMMER . '","title":"Hedge trimmer","dailyPrice":{"minorAmount":1500,"currency":"EUR"}}]',
            $client->getResponse()->getContent(),
        );
    }

    public function testLeavesOutAListingJustBooked(): void
    {
        $client = $this->clientWithTwoListings();
        $client->request(
            'POST',
            '/listings/' . self::HEDGE_TRIMMER . '/bookings',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: '{"start":"2026-12-06T10:00:00+01:00","end":"2026-12-08T10:00:00+01:00"}',
        );
        self::assertResponseStatusCodeSame(201);

        $this->search($client, ['start' => '2026-12-05T10:00:00+01:00', 'end' => '2026-12-07T10:00:00+01:00', 'maxDailyPrice' => '2000', 'currency' => 'EUR']);

        self::assertResponseStatusCodeSame(200);
        self::assertSame('[]', $client->getResponse()->getContent());
    }

    public function testRefusesASearchWithoutDates(): void
    {
        $client = $this->clientWithTwoListings();

        $this->search($client, ['maxDailyPrice' => '2000', 'currency' => 'EUR']);

        self::assertResponseStatusCodeSame(422);
    }

    public function testRefusesASearchThatEndsBeforeItStarts(): void
    {
        $client = $this->clientWithTwoListings();

        $this->search($client, ['start' => '2026-12-07T10:00:00+01:00', 'end' => '2026-12-05T10:00:00+01:00', 'maxDailyPrice' => '2000', 'currency' => 'EUR']);

        self::assertResponseStatusCodeSame(422);
    }

    public function testRefusesAPriceThatIsNotInCents(): void
    {
        $client = $this->clientWithTwoListings();

        $this->search($client, ['start' => '2026-12-05T10:00:00+01:00', 'end' => '2026-12-07T10:00:00+01:00', 'maxDailyPrice' => '20.00', 'currency' => 'EUR']);

        self::assertResponseStatusCodeSame(422);
    }

    public function testRefusesAnUnknownCurrency(): void
    {
        $client = $this->clientWithTwoListings();

        $this->search($client, ['start' => '2026-12-05T10:00:00+01:00', 'end' => '2026-12-07T10:00:00+01:00', 'maxDailyPrice' => '2000', 'currency' => 'USD']);

        self::assertResponseStatusCodeSame(422);
    }

    /**
     * A hedge trimmer at 15.00 a day and a chainsaw at 35.00, both published, both with a calendar.
     * Since episode 25 the publication is done by the worker.
     */
    private function clientWithTwoListings(): KernelBrowser
    {
        $client = self::createClient();
        $client->disableReboot();
        self::getContainer()->get(Connection::class)->executeStatement('TRUNCATE listing, booking_calendar, booking, messenger_messages CASCADE');

        $this->publish(self::HEDGE_TRIMMER, 'Hedge trimmer', 1500);
        $this->publish(self::CHAINSAW, 'Chainsaw', 3500);
        self::runTheWorker();

        return $client;
    }

    private function publish(string $id, string $title, int $dailyPrice): void
    {
        $listing = ListingId::fromString($id);
        self::getContainer()->get(Listings::class)->save(
            Listing::draft($listing, $title, Money::of($dailyPrice, Currency::EUR), Money::of(50000, Currency::EUR)),
        );
        $commandBus = self::getContainer()->get(CommandBus::class);
        $commandBus->dispatch(new PublishListing($listing, new \DateTimeImmutable('2026-11-20T09:00:00+01:00')));
        $commandBus->dispatch(new OpenBookingCalendar($listing));
    }

    /**
     * @param array<string, string> $parameters
     */
    private function search(KernelBrowser $client, array $parameters): void
    {
        $client->request('GET', '/listings/available', $parameters);
    }
}
