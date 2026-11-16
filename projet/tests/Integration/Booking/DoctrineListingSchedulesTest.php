<?php

declare(strict_types=1);

namespace App\Tests\Integration\Booking;

use App\Booking\Application\Query\ListingSchedule;
use App\Booking\Application\Query\ListingScheduleEntry;
use App\Booking\Domain\BookingCancelled;
use App\Booking\Domain\BookingId;
use App\Booking\Domain\Slot;
use App\Booking\Domain\SlotBooked;
use App\Booking\Infrastructure\Doctrine\DoctrineListingSchedules;
use App\Booking\Infrastructure\Projection\ListingScheduleProjector;
use App\Shared\Domain\ListingId;
use App\Tests\Integration\TestDatabase;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

/**
 * The read port on PostgreSQL, fed by the projector.
 */
final class DoctrineListingSchedulesTest extends TestCase
{
    use TestDatabase;

    private const string MIXER = '019a6e1c-3f2a-7b4d-8c5e-6f7a8b9c0d31';
    private const string SCAFFOLD = '019a6e1c-3f2a-7b4d-8c5e-6f7a8b9c0d32';
    private const string LOU = '019a6e1c-5d4e-7f6a-9b8c-7d6e5f4a3b11';
    private const string NOAH = '019a6e1c-5d4e-7f6a-9b8c-7d6e5f4a3b12';
    private const string INES = '019a6e1c-5d4e-7f6a-9b8c-7d6e5f4a3b13';

    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = $this->entityManager('listing_schedule_entry')->getConnection();
    }

    public function testAListingWithoutBookingHasAnEmptySchedule(): void
    {
        self::assertEquals(new ListingSchedule(self::MIXER, []), $this->scheduleOf(self::MIXER));
    }

    public function testGivesBackEachEntryWithItsDates(): void
    {
        $projector = new ListingScheduleProjector($this->connection);
        $projector->whenSlotBooked($this->booked(self::MIXER, self::LOU, '2026-12-05T08:00:00+01:00', '2026-12-06T18:00:00+01:00'));
        $projector->whenBookingCancelled(new BookingCancelled(
            ListingId::fromString(self::MIXER),
            BookingId::fromString(self::LOU),
            new \DateTimeImmutable('2026-12-01T10:30:00+01:00'),
        ));

        $entry = $this->scheduleOf(self::MIXER)->entries[0];

        self::assertSame(self::LOU, $entry->bookingId);
        self::assertSame('cancelled', $entry->status);
        self::assertEquals(new \DateTimeImmutable('2026-12-05T08:00:00+01:00'), $entry->start);
        self::assertEquals(new \DateTimeImmutable('2026-12-06T18:00:00+01:00'), $entry->end);
        self::assertEquals(new \DateTimeImmutable('2026-11-27T09:00:00+01:00'), $entry->bookedAt);
        self::assertEquals(new \DateTimeImmutable('2026-12-01T10:30:00+01:00'), $entry->cancelledAt);
    }

    public function testSortsTheEntriesByStartAndKeepsEachListingApart(): void
    {
        $projector = new ListingScheduleProjector($this->connection);
        $projector->whenSlotBooked($this->booked(self::MIXER, self::NOAH, '2026-12-12T08:00:00+01:00', '2026-12-13T18:00:00+01:00'));
        $projector->whenSlotBooked($this->booked(self::SCAFFOLD, self::INES, '2026-12-01T08:00:00+01:00', '2026-12-02T18:00:00+01:00'));
        $projector->whenSlotBooked($this->booked(self::MIXER, self::LOU, '2026-12-05T08:00:00+01:00', '2026-12-06T18:00:00+01:00'));

        self::assertSame(
            [self::LOU, self::NOAH],
            array_map(static fn(ListingScheduleEntry $entry): string => $entry->bookingId, $this->scheduleOf(self::MIXER)->entries),
        );
    }

    private function scheduleOf(string $listingId): ListingSchedule
    {
        return new DoctrineListingSchedules($this->connection)->of(ListingId::fromString($listingId));
    }

    private function booked(string $listingId, string $bookingId, string $start, string $end): SlotBooked
    {
        return new SlotBooked(
            ListingId::fromString($listingId),
            BookingId::fromString($bookingId),
            Slot::between(new \DateTimeImmutable($start), new \DateTimeImmutable($end)),
            new \DateTimeImmutable('2026-11-27T09:00:00+01:00'),
        );
    }
}
