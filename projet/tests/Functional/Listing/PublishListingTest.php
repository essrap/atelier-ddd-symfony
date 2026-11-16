<?php

declare(strict_types=1);

namespace App\Tests\Functional\Listing;

use App\Booking\Application\Command\OpenBookingCalendar;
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
use Symfony\Component\Messenger\Transport\Receiver\MessageCountAwareInterface;

/**
 * Publishing over HTTP is accepted at once and done by the worker: the search shows it only afterwards.
 */
final class PublishListingTest extends WebTestCase
{
    use RunsTheWorker;

    private const string SHREDDER = '0199f2a4-6b1e-7c3d-9a8f-2e4b6c8d0f31';

    public function testAcceptsThePublicationAndPublishesItLater(): void
    {
        $client = $this->clientWithADraftShredder();

        $client->request('POST', '/listings/' . self::SHREDDER . '/publication');

        self::assertResponseStatusCodeSame(202);
        self::assertSame([], $this->search($client));
        self::runTheWorker();
        self::assertSame([self::SHREDDER], $this->search($client));
    }

    public function testASecondClickIsRefusedByTheWorkerAndNotRetried(): void
    {
        $client = $this->clientWithADraftShredder();

        $client->request('POST', '/listings/' . self::SHREDDER . '/publication');
        $client->request('POST', '/listings/' . self::SHREDDER . '/publication');
        self::assertResponseStatusCodeSame(202);
        self::runTheWorker();

        self::assertSame([self::SHREDDER], $this->search($client));
        self::assertSame(0, $this->messagesIn('async'));
        self::assertSame(1, $this->messagesIn('failed'));
    }

    public function testAnswersNotFoundForSomethingThatIsNotAListingId(): void
    {
        $client = $this->clientWithADraftShredder();

        $client->request('POST', '/listings/shredder/publication');

        self::assertResponseStatusCodeSame(404);
        self::assertSame(0, $this->messagesIn('async'));
    }

    private function clientWithADraftShredder(): KernelBrowser
    {
        $client = self::createClient();
        $client->disableReboot();
        self::getContainer()->get(Connection::class)->executeStatement('TRUNCATE listing, booking_calendar, booking, messenger_messages CASCADE');

        $shredder = ListingId::fromString(self::SHREDDER);
        self::getContainer()->get(Listings::class)->save(
            Listing::draft($shredder, 'Garden shredder', Money::of(1800, Currency::EUR), Money::of(40000, Currency::EUR)),
        );
        self::getContainer()->get(CommandBus::class)->dispatch(new OpenBookingCalendar($shredder));

        return $client;
    }

    /**
     * @return list<string> the identities the search finds this weekend, under 20.00 a day
     */
    private function search(KernelBrowser $client): array
    {
        $client->request('GET', '/listings/available', ['start' => '2026-12-05T08:00:00+01:00', 'end' => '2026-12-06T18:00:00+01:00', 'maxDailyPrice' => '2000', 'currency' => 'EUR']);
        $found = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($found));

        return array_values(array_map(static fn(mixed $listing): string => \is_array($listing) && \is_string($listing['id']) ? $listing['id'] : '', $found));
    }

    private function messagesIn(string $transport): int
    {
        $queue = self::getContainer()->get('messenger.transport.' . $transport);
        \assert($queue instanceof MessageCountAwareInterface);

        return $queue->getMessageCount();
    }
}
