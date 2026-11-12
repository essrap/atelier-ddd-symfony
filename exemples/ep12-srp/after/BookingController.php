<?php

declare(strict_types=1);

namespace Example\Ep12Srp\After;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final readonly class BookingController
{
    public function __construct(
        private BookingRequestValidator $validator,
        private BookSlotHandler $handler,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        try {
            return new JsonResponse($this->handler->handle($this->validator->validate($request)), 201);
        } catch (InvalidBookingRequest $invalid) {
            return new JsonResponse($invalid->payload, $invalid->status);
        } catch (UnknownListing $unknown) {
            return new JsonResponse(['error' => $unknown->getMessage()], 404);
        } catch (SlotAlreadyBooked $taken) {
            return new JsonResponse(['error' => $taken->getMessage()], 409);
        }
    }
}
