<?php

declare(strict_types=1);

namespace Example\Ep12Srp\Before;

use Example\Ep12Srp\Mail\Mailer;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final class BookingController
{
    private const int MAX_DAYS = 30;
    private const int WEEKEND_SURCHARGE_PERCENT = 20;
    private const int LONG_RENTAL_DAYS = 7;
    private const int LONG_RENTAL_DISCOUNT_PERCENT = 10;

    /** @var list<array{id: string, listing: string, renter: string, start: \DateTimeImmutable, end: \DateTimeImmutable, price: int}> */
    public array $bookings = [];

    private int $nextId = 1;

    /**
     * @param array<string, array{title: string, dailyPrice: int, owner: string}> $listings
     */
    public function __construct(
        private readonly array $listings,
        private readonly Mailer $mailer,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        if ('json' !== $request->getContentTypeFormat()) {
            return new JsonResponse(['error' => 'The request must be JSON.'], 415);
        }

        try {
            $data = json_decode($request->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return new JsonResponse(['error' => 'The request body is not valid JSON.'], 400);
        }

        if (!\is_array($data)) {
            return new JsonResponse(['error' => 'The request body must be an object.'], 400);
        }

        $listingId = $data['listing'] ?? null;
        $renter = $data['renter'] ?? null;
        $startText = $data['start'] ?? null;
        $endText = $data['end'] ?? null;

        $errors = [];
        if (!\is_string($listingId) || '' === $listingId) {
            $errors['listing'] = 'A listing is required.';
        }
        if (!\is_string($renter) || false === filter_var($renter, \FILTER_VALIDATE_EMAIL)) {
            $errors['renter'] = 'The renter must be an email address.';
        }
        if (!\is_string($startText)) {
            $errors['start'] = 'A start date is required.';
        }
        if (!\is_string($endText)) {
            $errors['end'] = 'An end date is required.';
        }
        if ([] !== $errors || !\is_string($renter)
            || !\is_string($startText) || !\is_string($endText)) {
            return new JsonResponse(['errors' => $errors], 422);
        }

        $start = \DateTimeImmutable::createFromFormat('!Y-m-d', $startText);
        $end = \DateTimeImmutable::createFromFormat('!Y-m-d', $endText);
        if (false === $start) {
            $errors['start'] = 'The start date must look like 2026-12-05.';
        }
        if (false === $end) {
            $errors['end'] = 'The end date must look like 2026-12-05.';
        }
        if (false === $start || false === $end) {
            return new JsonResponse(['errors' => $errors], 422);
        }

        if ($end <= $start) {
            return new JsonResponse(['errors' => ['end' => 'The end date must come after the start date.']], 422);
        }

        $days = $start->diff($end)->days;
        if ($days > self::MAX_DAYS) {
            return new JsonResponse(['errors' => ['end' => 'A rental lasts 30 days at most.']], 422);
        }

        if (!isset($this->listings[$listingId])) {
            return new JsonResponse(['error' => 'This listing does not exist.'], 404);
        }
        $listing = $this->listings[$listingId];

        foreach ($this->bookings as $booking) {
            if ($booking['listing'] !== $listingId) {
                continue;
            }
            if ($start < $booking['end'] && $booking['start'] < $end) {
                return new JsonResponse(['error' => 'This slot is already booked.'], 409);
            }
        }

        $price = 0;
        $day = $start;
        while ($day < $end) {
            $dayPrice = $listing['dailyPrice'];
            if ((int) $day->format('N') >= 6) {
                $dayPrice += intdiv($listing['dailyPrice'] * self::WEEKEND_SURCHARGE_PERCENT + 50, 100);
            }
            $price += $dayPrice;
            $day = $day->modify('+1 day');
        }
        if ($days >= self::LONG_RENTAL_DAYS) {
            $price -= intdiv($price * self::LONG_RENTAL_DISCOUNT_PERCENT + 50, 100);
        }

        $id = 'booking-' . $this->nextId;
        ++$this->nextId;
        $this->bookings[] = [
            'id' => $id,
            'listing' => $listingId,
            'renter' => $renter,
            'start' => $start,
            'end' => $end,
            'price' => $price,
        ];
        $euros = \sprintf('%d,%02d €', intdiv($price, 100), $price % 100);
        $body = "Hello,\n\n"
            . "Your booking of \"{$listing['title']}\" is confirmed, "
            . 'from ' . $start->format('d/m/Y') . ' to ' . $end->format('d/m/Y') . ".\n"
            . "Price: {$euros}.\n\n"
            . 'See you soon on Tooloc.';
        $this->mailer->send($renter, 'Your booking is confirmed', $body);
        $this->mailer->send(
            $listing['owner'],
            'New booking',
            "Your \"{$listing['title']}\" is booked from " . $start->format('d/m/Y')
            . ' to ' . $end->format('d/m/Y') . '.',
        );

        return new JsonResponse(['id' => $id, 'price' => $price], 201);
    }
}
