<?php

declare(strict_types=1);

namespace Example\Ep15Isp\Tests\Before;

use Example\Ep15Isp\Before\BookSlotHandler;
use Example\Ep15Isp\Model\SlotAlreadyBooked;
use Example\Ep15Isp\Tests\Bookings;
use PHPUnit\Framework\TestCase;

final class BookSlotHandlerTest extends TestCase
{
    public function testSavesAFreeSlot(): void
    {
        $bookings = new SpyBookingRepository([]);

        (new BookSlotHandler($bookings))(Bookings::drill());

        self::assertEquals([Bookings::drill()], $bookings->saved);
    }

    public function testRefusesASlotAlreadyBooked(): void
    {
        $bookings = new SpyBookingRepository([Bookings::drill('b0')]);

        try {
            (new BookSlotHandler($bookings))(Bookings::drill());
            self::fail('The slot was booked twice.');
        } catch (SlotAlreadyBooked $e) {
            self::assertSame('This slot of drill is already booked.', $e->getMessage());
        }
        self::assertSame([], $bookings->saved);
    }
}
