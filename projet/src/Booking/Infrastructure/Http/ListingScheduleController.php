<?php

declare(strict_types=1);

namespace App\Booking\Infrastructure\Http;

use App\Booking\Application\Query\ListingSchedule;
use App\Booking\Application\Query\ListingScheduleEntry;
use App\Booking\Application\Query\ListingScheduleOf;
use App\Shared\Application\QueryBus;
use App\Shared\Domain\ListingId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * An adapter: it asks the schedule of a listing through the QueryBus and turns it into JSON.
 */
final readonly class ListingScheduleController
{
    public function __construct(private QueryBus $queryBus) {}

    #[Route('/listings/{listingId}/schedule', name: 'listing_schedule', methods: ['GET'])]
    public function __invoke(string $listingId): Response
    {
        try {
            $listing = ListingId::fromString($listingId);
        } catch (\InvalidArgumentException) {
            return new JsonResponse(['error' => 'This listing does not exist.'], Response::HTTP_NOT_FOUND);
        }

        $schedule = $this->queryBus->ask(new ListingScheduleOf($listing));
        \assert($schedule instanceof ListingSchedule);

        return new JsonResponse([
            'listingId' => $schedule->listingId,
            'entries' => array_map(
                static fn(ListingScheduleEntry $entry): array => [
                    'bookingId' => $entry->bookingId,
                    'start' => $entry->start->format(\DATE_ATOM),
                    'end' => $entry->end->format(\DATE_ATOM),
                    'status' => $entry->status,
                    'bookedAt' => $entry->bookedAt?->format(\DATE_ATOM),
                    'cancelledAt' => $entry->cancelledAt?->format(\DATE_ATOM),
                ],
                $schedule->entries,
            ),
        ]);
    }
}
