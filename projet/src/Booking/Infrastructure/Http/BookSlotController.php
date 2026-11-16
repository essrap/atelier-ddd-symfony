<?php

declare(strict_types=1);

namespace App\Booking\Infrastructure\Http;

use App\Booking\Application\Command\BookSlot;
use App\Booking\Application\Command\BookSlotHandler;
use App\Booking\Domain\BookingCalendarChanged;
use App\Booking\Domain\BookingCalendarNotFound;
use App\Booking\Domain\BookingId;
use App\Booking\Domain\BookingRuleBroken;
use App\Booking\Domain\Slot;
use App\Shared\Domain\ListingId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

/**
 * An adapter: it turns HTTP into a call to the use case, and the answer back into HTTP.
 * No rule lives here.
 */
final readonly class BookSlotController
{
    public function __construct(private BookSlotHandler $bookSlot) {}

    #[Route('/listings/{listingId}/bookings', name: 'book_slot', methods: ['POST'])]
    public function __invoke(string $listingId, Request $request): Response
    {
        try {
            $listing = ListingId::fromString($listingId);
        } catch (\InvalidArgumentException) {
            return new JsonResponse(['error' => 'This listing does not exist.'], Response::HTTP_NOT_FOUND);
        }

        $slot = $this->slotFrom($request);
        if (null === $slot) {
            return new JsonResponse(
                ['error' => 'Send a start and an end, like 2026-12-05T10:00:00+01:00, the end after the start.'],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $bookingId = BookingId::fromString(Uuid::v7()->toRfc4122());
        try {
            ($this->bookSlot)(new BookSlot($listing, $bookingId, $slot, new \DateTimeImmutable()));
        } catch (BookingCalendarNotFound) {
            return new JsonResponse(['error' => 'This listing does not exist.'], Response::HTTP_NOT_FOUND);
        } catch (BookingRuleBroken $broken) {
            return new JsonResponse(['error' => $broken->getMessage()], Response::HTTP_CONFLICT);
        } catch (BookingCalendarChanged) {
            return new JsonResponse(['error' => 'Other bookings of this listing were saved at the same time. Try again.'], Response::HTTP_CONFLICT);
        }

        return new JsonResponse(['id' => $bookingId->toString()], Response::HTTP_CREATED);
    }

    private function slotFrom(Request $request): ?Slot
    {
        try {
            $body = $request->toArray();
        } catch (\Throwable) {
            return null;
        }

        $start = \is_string($body['start'] ?? null) ? \DateTimeImmutable::createFromFormat(\DATE_ATOM, $body['start']) : false;
        $end = \is_string($body['end'] ?? null) ? \DateTimeImmutable::createFromFormat(\DATE_ATOM, $body['end']) : false;
        if (false === $start || false === $end || $end <= $start) {
            return null;
        }

        return Slot::between($start, $end);
    }
}
