<?php

declare(strict_types=1);

namespace App\Listing\Infrastructure\Http;

use App\Listing\Application\Query\AvailableListing;
use App\Listing\Application\Query\AvailableListings;
use App\Shared\Application\QueryBus;
use App\Shared\Domain\Currency;
use App\Shared\Domain\Money;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * An adapter: it turns the query string into a query, sends it through the QueryBus, and the answer into JSON.
 */
final readonly class AvailableListingsController
{
    public function __construct(private QueryBus $queryBus) {}

    #[Route('/listings/available', name: 'available_listings', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $query = $this->queryFrom($request);
        if (null === $query) {
            return new JsonResponse(
                ['error' => 'Send a start and an end, like 2026-12-05T10:00:00+01:00, the end after the start, and a maxDailyPrice in cents with its currency, like 2000 and EUR.'],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        /** @var list<AvailableListing> $listings */
        $listings = $this->queryBus->ask($query);

        return new JsonResponse(array_map(
            static fn(AvailableListing $listing): array => [
                'id' => $listing->listingId,
                'title' => $listing->title,
                'dailyPrice' => ['minorAmount' => $listing->dailyPrice->minorAmount, 'currency' => $listing->dailyPrice->currency->value],
            ],
            $listings,
        ));
    }

    private function queryFrom(Request $request): ?AvailableListings
    {
        $start = \DateTimeImmutable::createFromFormat(\DATE_ATOM, $request->query->getString('start'));
        $end = \DateTimeImmutable::createFromFormat(\DATE_ATOM, $request->query->getString('end'));
        $maxDailyPrice = $request->query->getString('maxDailyPrice');
        $currency = Currency::tryFrom($request->query->getString('currency'));
        if (false === $start || false === $end || $end <= $start || !ctype_digit($maxDailyPrice) || null === $currency) {
            return null;
        }

        return new AvailableListings($start, $end, Money::of((int) $maxDailyPrice, $currency));
    }
}
