<?php

declare(strict_types=1);

namespace App\Booking\Infrastructure\Projection;

use App\Booking\Domain\BookingCancelled;
use App\Booking\Domain\SlotBooked;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;

/**
 * Keeps the schedule of each listing up to date from the booking events (ADR 0018).
 * It checks no rule: the calendar already decided. It copies facts, with the time each one happened,
 * which the write tables do not keep.
 * Idempotent since episode 25 (ADR 0019): the worker delivers a message at least once, so maybe twice;
 * the same event twice leaves the schedule as once.
 */
final readonly class ListingScheduleProjector
{
    public function __construct(private Connection $connection) {}

    public function whenSlotBooked(SlotBooked $event): void
    {
        $this->connection->executeStatement(
            "INSERT INTO listing_schedule_entry (booking_id, listing_id, starts_at, ends_at, status, booked_at, cancelled_at)
             VALUES (:booking, :listing, :start, :end, 'confirmed', :bookedAt, NULL)
             ON CONFLICT (booking_id) DO NOTHING",
            [
                'booking' => $event->bookingId->toString(),
                'listing' => $event->listingId->toString(),
                'start' => $event->slot->start,
                'end' => $event->slot->end,
                'bookedAt' => $event->occurredOn,
            ],
            ['start' => Types::DATETIMETZ_IMMUTABLE, 'end' => Types::DATETIMETZ_IMMUTABLE, 'bookedAt' => Types::DATETIMETZ_IMMUTABLE],
        );
    }

    public function whenBookingCancelled(BookingCancelled $event): void
    {
        $this->connection->executeStatement(
            "UPDATE listing_schedule_entry SET status = 'cancelled', cancelled_at = :cancelledAt WHERE booking_id = :booking",
            ['booking' => $event->bookingId->toString(), 'cancelledAt' => $event->occurredOn],
            ['cancelledAt' => Types::DATETIMETZ_IMMUTABLE],
        );
    }

    /**
     * Starts the schedule again from the write tables. They keep each booking and its status, not when it happened:
     * a rebuilt entry has no booking date nor cancellation date. Gives back the number of entries.
     */
    public function rebuild(): int
    {
        return $this->connection->transactional(static function (Connection $connection): int {
            $connection->executeStatement('DELETE FROM listing_schedule_entry');

            return (int) $connection->executeStatement(
                'INSERT INTO listing_schedule_entry (booking_id, listing_id, starts_at, ends_at, status, booked_at, cancelled_at)
                 SELECT id, listing_id, starts_at, ends_at, status, NULL, NULL FROM booking',
            );
        });
    }
}
