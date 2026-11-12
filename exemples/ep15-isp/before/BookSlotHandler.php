<?php

declare(strict_types=1);

namespace Example\Ep15Isp\Before;

use Example\Ep15Isp\Model\Booking;
use Example\Ep15Isp\Model\SlotAlreadyBooked;

final readonly class BookSlotHandler
{
    public function __construct(private BookingRepository $bookings) {}

    public function __invoke(Booking $booking): void
    {
        if ([] !== $this->bookings->findBetween($booking->listing, $booking->start, $booking->end)) {
            throw new SlotAlreadyBooked($booking->listing);
        }

        $this->bookings->save($booking);
    }
}
