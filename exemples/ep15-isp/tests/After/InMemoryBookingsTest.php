<?php

declare(strict_types=1);

namespace Example\Ep15Isp\Tests\After;

use Example\Ep15Isp\After\InMemoryBookings;
use Example\Ep15Isp\Tests\Bookings;
use PHPUnit\Framework\TestCase;

final class InMemoryBookingsTest extends TestCase
{
    public function testFindsTheBookingsThatOverlapASlotOfTheSameListing(): void
    {
        $bookings = $this->bookings();

        $found = $bookings->findBetween('drill', new \DateTimeImmutable('2026-12-06'), new \DateTimeImmutable('2026-12-10'));

        self::assertSame(['b1', 'b2'], array_map(static fn($b): string => $b->id, $found));
        self::assertSame(['b2'], array_map(
            static fn($b): string => $b->id,
            $bookings->findBetween('drill', new \DateTimeImmutable('2026-12-10'), new \DateTimeImmutable('2026-12-11')),
        ));
        self::assertSame([], $bookings->findBetween('drill', new \DateTimeImmutable('2026-12-07'), new \DateTimeImmutable('2026-12-08')));
        self::assertSame([], $bookings->findBetween('drill', new \DateTimeImmutable('2026-12-04'), new \DateTimeImmutable('2026-12-05')));
        self::assertSame([], $bookings->findBetween('sander', new \DateTimeImmutable('2026-12-01'), new \DateTimeImmutable('2026-12-31')));
    }

    public function testCountsTheBookingsUnderWayForAnOwner(): void
    {
        $bookings = $this->bookings();

        self::assertSame(1, $bookings->countActiveForOwner('malik', new \DateTimeImmutable('2026-12-05')));
        self::assertSame(1, $bookings->countActiveForOwner('malik', new \DateTimeImmutable('2026-12-06 23:59')));
        self::assertSame(0, $bookings->countActiveForOwner('malik', new \DateTimeImmutable('2026-12-07')));
        self::assertSame(0, $bookings->countActiveForOwner('ines', new \DateTimeImmutable('2026-12-05')));
    }

    public function testSumsTheRevenueOfAnOwner(): void
    {
        self::assertSame(5500, $this->bookings()->revenueForOwner('malik'));
        self::assertSame(1200, $this->bookings()->revenueForOwner('ines'));
    }

    public function testExportsTheBookingsStartingInAPeriod(): void
    {
        $csv = $this->bookings()->exportCsv(new \DateTimeImmutable('2026-12-05'), new \DateTimeImmutable('2026-12-09'));

        self::assertSame(
            "id,listing,renter,start,end,price\n"
            . "b1,drill,nora,2026-12-05,2026-12-07,3000\n",
            $csv,
        );
    }

    private function bookings(): InMemoryBookings
    {
        $bookings = new InMemoryBookings();
        $bookings->save(Bookings::drill('b1', '2026-12-05', '2026-12-07'));
        $bookings->save(Bookings::drill('b2', '2026-12-09', '2026-12-12', 'malik', 2500));
        $bookings->save(Bookings::drill('b3', '2026-12-01', '2026-12-04', 'ines', 1200));

        return $bookings;
    }
}
