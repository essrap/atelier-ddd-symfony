<?php

declare(strict_types=1);

namespace Example\Ep12Srp\After;

use Symfony\Component\HttpFoundation\Request;

final class BookingRequestValidator
{
    private const int MAX_DAYS = 30;

    public function validate(Request $request): BookingRequest
    {
        if ('json' !== $request->getContentTypeFormat()) {
            throw InvalidBookingRequest::because('The request must be JSON.', 415);
        }

        try {
            $data = json_decode($request->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw InvalidBookingRequest::because('The request body is not valid JSON.', 400);
        }
        if (!\is_array($data)) {
            throw InvalidBookingRequest::because('The request body must be an object.', 400);
        }

        $listing = $data['listing'] ?? null;
        $renter = $data['renter'] ?? null;
        $startText = $data['start'] ?? null;
        $endText = $data['end'] ?? null;

        $errors = [];
        if (!\is_string($listing) || '' === $listing) {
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
            throw InvalidBookingRequest::withErrors($errors);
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
            throw InvalidBookingRequest::withErrors($errors);
        }

        if ($end <= $start) {
            throw InvalidBookingRequest::withErrors(['end' => 'The end date must come after the start date.']);
        }
        if ($start->diff($end)->days > self::MAX_DAYS) {
            throw InvalidBookingRequest::withErrors(['end' => 'A rental lasts 30 days at most.']);
        }

        return new BookingRequest($listing, $renter, $start, $end);
    }
}
