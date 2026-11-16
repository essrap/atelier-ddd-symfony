<?php

declare(strict_types=1);

namespace App\Listing\Infrastructure\Http;

use App\Listing\Application\Command\PublishListing;
use App\Shared\Application\CommandBus;
use App\Shared\Domain\ListingId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * An adapter: it sends the publication and answers at once. The worker publishes a few seconds later (ADR 0019):
 * 202 Accepted, not 201, because nothing is published yet. A refusal of the listing, such as a second click,
 * can no longer answer 409: it ends in the failure transport.
 */
final readonly class PublishListingController
{
    public function __construct(private CommandBus $commandBus) {}

    #[Route('/listings/{listingId}/publication', name: 'publish_listing', methods: ['POST'])]
    public function __invoke(string $listingId): Response
    {
        try {
            $listing = ListingId::fromString($listingId);
        } catch (\InvalidArgumentException) {
            return new JsonResponse(['error' => 'This listing does not exist.'], Response::HTTP_NOT_FOUND);
        }

        $this->commandBus->dispatch(new PublishListing($listing, new \DateTimeImmutable()));

        return new JsonResponse(
            ['listingId' => $listing->toString(), 'status' => 'accepted', 'message' => 'The publication will be visible in the search in a few seconds.'],
            Response::HTTP_ACCEPTED,
        );
    }
}
