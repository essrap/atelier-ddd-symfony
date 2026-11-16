<?php

declare(strict_types=1);

namespace App\Tests\Functional\Booking;

use App\Booking\Application\Command\CancelBooking;
use App\Booking\Application\Command\OpenBookingCalendar;
use App\Booking\Domain\BookingId;
use App\Shared\Application\CommandBus;
use App\Shared\Domain\ListingId;
use App\Tests\Functional\RunsTheWorker;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * From end to end: a booking through the API, a cancellation through the CommandBus,
 * the events in the queue, the worker and the projector (episode 25), then the schedule over HTTP.
 */
final class ListingScheduleTest extends WebTestCase
{
    use RunsTheWorker;

    private const string MIXER = '019a6e1c-3f2a-7b4d-8c5e-6f7a8b9c0d31';

    public function testTheScheduleIsLateUntilTheWorkerRuns(): void
    {
        $client = $this->clientWithTheMixer();
        $this->book($client);

        self::assertSame([], $this->scheduleEntries($client));
    }

    public function testShowsABookingJustMade(): void
    {
        $client = $this->clientWithTheMixer();
        $booking = $this->book($client);
        self::runTheWorker();

        $entries = $this->scheduleEntries($client);

        self::assertCount(1, $entries);
        self::assertSame($booking, $entries[0]['bookingId'] ?? null);
        self::assertSame('confirmed', $entries[0]['status'] ?? null);
        self::assertIsString($entries[0]['bookedAt'] ?? null);
        self::assertArrayHasKey('cancelledAt', $entries[0]);
        self::assertNull($entries[0]['cancelledAt']);
    }

    public function testShowsWhenABookingWasCancelled(): void
    {
        $client = $this->clientWithTheMixer();
        $booking = $this->book($client);

        self::getContainer()->get(CommandBus::class)->dispatch(new CancelBooking(
            ListingId::fromString(self::MIXER),
            BookingId::fromString($booking),
            new \DateTimeImmutable('2026-12-01T10:30:00+01:00'),
        ));
        self::runTheWorker();

        $entries = $this->scheduleEntries($client);
        self::assertSame('cancelled', $entries[0]['status'] ?? null);
        self::assertSame('2026-12-01T09:30:00+00:00', $entries[0]['cancelledAt'] ?? null);
    }

    public function testAnswersNotFoundForSomethingThatIsNotAListingId(): void
    {
        $client = $this->clientWithTheMixer();

        $client->request('GET', '/listings/mixer/schedule');

        self::assertResponseStatusCodeSame(404);
    }

    private function clientWithTheMixer(): KernelBrowser
    {
        $client = self::createClient();
        $client->disableReboot();
        self::getContainer()->get(Connection::class)->executeStatement('TRUNCATE booking_calendar, booking, listing_schedule_entry, messenger_messages CASCADE');
        self::getContainer()->get(CommandBus::class)->dispatch(new OpenBookingCalendar(ListingId::fromString(self::MIXER)));

        return $client;
    }

    private function book(KernelBrowser $client): string
    {
        $client->request(
            'POST',
            '/listings/' . self::MIXER . '/bookings',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: '{"start":"2026-12-05T08:00:00+01:00","end":"2026-12-06T18:00:00+01:00"}',
        );
        self::assertResponseStatusCodeSame(201);
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($body) && \is_string($body['id']));

        return $body['id'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function scheduleEntries(KernelBrowser $client): array
    {
        $client->request('GET', '/listings/' . self::MIXER . '/schedule');
        self::assertResponseStatusCodeSame(200);
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($body) && \is_array($body['entries']));
        self::assertSame(self::MIXER, $body['listingId']);

        /** @var list<array<string, mixed>> $entries */
        $entries = $body['entries'];

        return $entries;
    }
}
