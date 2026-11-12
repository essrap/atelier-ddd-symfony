<?php

declare(strict_types=1);

namespace Example\Ep12Srp\After;

final readonly class BookSlotHandler
{
    /**
     * @param array<string, array{title: string, dailyPrice: int, owner: string}> $listings
     */
    public function __construct(
        private array $listings,
        private InMemoryBookings $bookings,
        private BookingPriceCalculator $prices,
        private BookingConfirmationMailer $mailer,
    ) {}

    /**
     * @return array{id: string, price: int}
     */
    public function handle(BookingRequest $request): array
    {
        $listing = $this->listings[$request->listing]
            ?? throw new UnknownListing();

        if ($this->bookings->overlaps($request->listing, $request->start, $request->end)) {
            throw new SlotAlreadyBooked();
        }

        $price = $this->prices->price($request->start, $request->end, $listing['dailyPrice']);
        $id = $this->bookings->add($request, $price);
        $this->mailer->confirm($request, $listing, $price);

        return ['id' => $id, 'price' => $price];
    }
}
