<?php

declare(strict_types=1);

namespace App\Tests\Functional\Booking;

use App\Booking\Application\Command\OpenBookingCalendar;
use App\Booking\Application\Command\OpenBookingCalendarHandler;
use App\Shared\Domain\ListingId;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class BookSlotTest extends WebTestCase
{
    private const string DRILL = '0199f2a4-6b1e-7c3d-9a8f-2e4b6c8d0f12';
    private const string UNKNOWN = '0199f2a4-6b1e-7c3d-9a8f-2e4b6c8d0f99';

    public function testBooksAFreeSlot(): void
    {
        $client = $this->clientWithTheDrill();

        $this->book($client, self::DRILL, '2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00');

        self::assertResponseStatusCodeSame(201);
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertIsString($body['id'] ?? null);
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[0-9a-f]{4}-[0-9a-f]{12}$/', $body['id']);
    }

    public function testRefusesASlotAlreadyBooked(): void
    {
        $client = $this->clientWithTheDrill();
        $this->book($client, self::DRILL, '2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00');

        $this->book($client, self::DRILL, '2026-12-06T10:00:00+01:00', '2026-12-08T10:00:00+01:00');

        self::assertResponseStatusCodeSame(409);
        self::assertSame('{"error":"This slot overlaps another booking of the listing."}', $client->getResponse()->getContent());
    }

    public function testAcceptsTheSlotRightAfterAnother(): void
    {
        $client = $this->clientWithTheDrill();
        $this->book($client, self::DRILL, '2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00');

        $this->book($client, self::DRILL, '2026-12-07T10:00:00+01:00', '2026-12-08T10:00:00+01:00');

        self::assertResponseStatusCodeSame(201);
    }

    public function testAnswersNotFoundForAListingWithoutCalendar(): void
    {
        $client = $this->clientWithTheDrill();

        $this->book($client, self::UNKNOWN, '2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00');

        self::assertResponseStatusCodeSame(404);
        self::assertSame('{"error":"This listing does not exist."}', $client->getResponse()->getContent());
    }

    public function testAnswersNotFoundForSomethingThatIsNotAListingId(): void
    {
        $client = $this->clientWithTheDrill();

        $this->book($client, 'drill', '2026-12-05T10:00:00+01:00', '2026-12-07T10:00:00+01:00');

        self::assertResponseStatusCodeSame(404);
    }

    public function testRefusesASlotThatEndsBeforeItStarts(): void
    {
        $client = $this->clientWithTheDrill();

        $this->book($client, self::DRILL, '2026-12-07T10:00:00+01:00', '2026-12-05T10:00:00+01:00');

        self::assertResponseStatusCodeSame(422);
    }

    public function testRefusesADateWithoutTime(): void
    {
        $client = $this->clientWithTheDrill();

        $this->book($client, self::DRILL, '2026-12-05', '2026-12-07T10:00:00+01:00');

        self::assertResponseStatusCodeSame(422);
    }

    public function testRefusesABodyThatIsNotJson(): void
    {
        $client = $this->clientWithTheDrill();

        $client->request('POST', '/listings/' . self::DRILL . '/bookings', server: ['CONTENT_TYPE' => 'application/json'], content: 'start=2026-12-05');

        self::assertResponseStatusCodeSame(422);
    }

    private function clientWithTheDrill(): KernelBrowser
    {
        $client = self::createClient();
        $client->disableReboot();
        self::getContainer()->get(Connection::class)->executeStatement('TRUNCATE booking_calendar, booking CASCADE');
        self::getContainer()->get(OpenBookingCalendarHandler::class)(new OpenBookingCalendar(ListingId::fromString(self::DRILL)));

        return $client;
    }

    private function book(KernelBrowser $client, string $listing, string $start, string $end): void
    {
        $client->request(
            'POST',
            "/listings/{$listing}/bookings",
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['start' => $start, 'end' => $end], \JSON_THROW_ON_ERROR),
        );
    }
}
