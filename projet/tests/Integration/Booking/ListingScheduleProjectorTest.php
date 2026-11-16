<?php

declare(strict_types=1);

namespace App\Tests\Integration\Booking;

use App\Booking\Domain\BookingCancelled;
use App\Booking\Domain\BookingId;
use App\Booking\Domain\Slot;
use App\Booking\Domain\SlotBooked;
use App\Booking\Infrastructure\Projection\ListingScheduleProjector;
use App\Shared\Domain\ListingId;
use App\Tests\Integration\TestDatabase;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

/**
 * Given these facts, the schedule shows this. The projector is fed events, not aggregates.
 */
final class ListingScheduleProjectorTest extends TestCase
{
    use TestDatabase;

    private const string MIXER = '019a6e1c-3f2a-7b4d-8c5e-6f7a8b9c0d31';
    private const string SCAFFOLD = '019a6e1c-3f2a-7b4d-8c5e-6f7a8b9c0d32';
    private const string LOU = '019a6e1c-5d4e-7f6a-9b8c-7d6e5f4a3b11';
    private const string NOAH = '019a6e1c-5d4e-7f6a-9b8c-7d6e5f4a3b12';

    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = $this->entityManager('listing_schedule_entry')->getConnection();
    }

    public function testABookingAppearsWithItsBookingDate(): void
    {
        $this->projector()->whenSlotBooked($this->louBooksTheMixer());

        self::assertSame(
            [[
                'booking_id' => self::LOU,
                'listing_id' => self::MIXER,
                'starts_at' => '2026-12-05 07:00:00+00',
                'ends_at' => '2026-12-06 17:00:00+00',
                'status' => 'confirmed',
                'booked_at' => '2026-11-27 08:00:00+00',
                'cancelled_at' => null,
            ]],
            $this->entries(),
        );
    }

    public function testACancellationKeepsTheEntryWithItsDate(): void
    {
        $projector = $this->projector();
        $projector->whenSlotBooked($this->louBooksTheMixer());

        $projector->whenBookingCancelled(new BookingCancelled(
            ListingId::fromString(self::MIXER),
            BookingId::fromString(self::LOU),
            new \DateTimeImmutable('2026-12-01T10:30:00+01:00'),
        ));

        $entries = $this->entries();
        self::assertCount(1, $entries);
        self::assertSame('cancelled', $entries[0]['status']);
        self::assertSame('2026-11-27 08:00:00+00', $entries[0]['booked_at']);
        self::assertSame('2026-12-01 09:30:00+00', $entries[0]['cancelled_at']);
    }

    public function testACancellationTouchesOnlyItsBooking(): void
    {
        $projector = $this->projector();
        $projector->whenSlotBooked($this->louBooksTheMixer());
        $projector->whenSlotBooked(new SlotBooked(
            ListingId::fromString(self::SCAFFOLD),
            BookingId::fromString(self::NOAH),
            Slot::between(new \DateTimeImmutable('2026-12-05T08:00:00+01:00'), new \DateTimeImmutable('2026-12-12T08:00:00+01:00')),
            new \DateTimeImmutable('2026-11-28T14:00:00+01:00'),
        ));

        $projector->whenBookingCancelled(new BookingCancelled(
            ListingId::fromString(self::SCAFFOLD),
            BookingId::fromString(self::NOAH),
            new \DateTimeImmutable('2026-12-01T10:30:00+01:00'),
        ));

        self::assertSame(
            [[self::LOU, 'confirmed'], [self::NOAH, 'cancelled']],
            array_map(static fn(array $entry): array => [$entry['booking_id'], $entry['status']], $this->entries()),
        );
    }

    public function testTheSameEventTwiceChangesNothing(): void
    {
        $projector = $this->projector();
        $projector->whenSlotBooked($this->louBooksTheMixer());
        $once = $this->entries();

        $projector->whenSlotBooked($this->louBooksTheMixer());

        self::assertSame($once, $this->entries());
    }

    public function testABookingReplayedAfterItsCancellationStaysCancelled(): void
    {
        $projector = $this->projector();
        $projector->whenSlotBooked($this->louBooksTheMixer());
        $projector->whenBookingCancelled($this->louCancels());

        $projector->whenSlotBooked($this->louBooksTheMixer());

        self::assertSame('cancelled', $this->entries()[0]['status']);
    }

    public function testTheSameCancellationTwiceChangesNothing(): void
    {
        $projector = $this->projector();
        $projector->whenSlotBooked($this->louBooksTheMixer());
        $projector->whenBookingCancelled($this->louCancels());
        $once = $this->entries();

        $projector->whenBookingCancelled($this->louCancels());

        self::assertSame($once, $this->entries());
    }

    private function louCancels(): BookingCancelled
    {
        return new BookingCancelled(
            ListingId::fromString(self::MIXER),
            BookingId::fromString(self::LOU),
            new \DateTimeImmutable('2026-12-01T10:30:00+01:00'),
        );
    }

    private function projector(): ListingScheduleProjector
    {
        return new ListingScheduleProjector($this->connection);
    }

    private function louBooksTheMixer(): SlotBooked
    {
        return new SlotBooked(
            ListingId::fromString(self::MIXER),
            BookingId::fromString(self::LOU),
            Slot::between(new \DateTimeImmutable('2026-12-05T08:00:00+01:00'), new \DateTimeImmutable('2026-12-06T18:00:00+01:00')),
            new \DateTimeImmutable('2026-11-27T09:00:00+01:00'),
        );
    }

    /**
     * The rows as PostgreSQL gives them back, in UTC, sorted by booking.
     *
     * @return list<array<string, mixed>>
     */
    private function entries(): array
    {
        $this->connection->executeStatement("SET TIME ZONE 'UTC'");

        return $this->connection->fetchAllAssociative('SELECT * FROM listing_schedule_entry ORDER BY booking_id');
    }
}
