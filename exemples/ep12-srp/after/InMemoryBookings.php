<?php

declare(strict_types=1);

namespace Example\Ep12Srp\After;

final class InMemoryBookings
{
    /** @var list<array{id: string, listing: string, renter: string, start: \DateTimeImmutable, end: \DateTimeImmutable, price: int}> */
    public array $bookings = [];

    private int $nextId = 1;

    public function overlaps(string $listing, \DateTimeImmutable $start, \DateTimeImmutable $end): bool
    {
        foreach ($this->bookings as $booking) {
            if ($booking['listing'] === $listing && $start < $booking['end'] && $booking['start'] < $end) {
                return true;
            }
        }

        return false;
    }

    public function add(BookingRequest $request, int $price): string
    {
        $id = 'booking-' . $this->nextId;
        ++$this->nextId;
        $this->bookings[] = [
            'id' => $id,
            'listing' => $request->listing,
            'renter' => $request->renter,
            'start' => $request->start,
            'end' => $request->end,
            'price' => $price,
        ];

        return $id;
    }
}
