<?php

declare(strict_types=1);

namespace Example\Ep14Lsp;

/**
 * The bookings of one listing. Cancelling changes a Booking object the calendar holds.
 */
final class BookingCalendar
{
    /** @var array<string, Booking> */
    private array $bookings = [];

    public function __construct(public readonly string $listing) {}

    public function book(string $id): void
    {
        $this->bookings[$id] = new Booking($id);
    }

    public function cancel(string $id): void
    {
        ($this->bookings[$id] ?? throw new \DomainException("Unknown booking: {$id}."))->cancel();
    }

    public function isConfirmed(string $id): bool
    {
        return isset($this->bookings[$id]) && !$this->bookings[$id]->isCancelled();
    }
}
