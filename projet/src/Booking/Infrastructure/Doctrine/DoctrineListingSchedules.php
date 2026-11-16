<?php

declare(strict_types=1);

namespace App\Booking\Infrastructure\Doctrine;

use App\Booking\Application\Query\ListingSchedule;
use App\Booking\Application\Query\ListingScheduleEntry;
use App\Booking\Application\Query\ListingSchedules;
use App\Shared\Domain\ListingId;
use Doctrine\DBAL\Connection;

/**
 * Reads the table the projector keeps (ADR 0018), in plain SQL: no record, no aggregate.
 */
final readonly class DoctrineListingSchedules implements ListingSchedules
{
    public function __construct(private Connection $connection) {}

    public function of(ListingId $listingId): ListingSchedule
    {
        /** @var list<array{booking_id: string, starts_at: string, ends_at: string, status: string, booked_at: ?string, cancelled_at: ?string}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT booking_id, starts_at, ends_at, status, booked_at, cancelled_at
             FROM listing_schedule_entry
             WHERE listing_id = :listing
             ORDER BY starts_at, booking_id',
            ['listing' => $listingId->toString()],
        );

        return new ListingSchedule($listingId->toString(), array_map(
            static fn(array $row): ListingScheduleEntry => new ListingScheduleEntry(
                $row['booking_id'],
                new \DateTimeImmutable($row['starts_at']),
                new \DateTimeImmutable($row['ends_at']),
                $row['status'],
                null === $row['booked_at'] ? null : new \DateTimeImmutable($row['booked_at']),
                null === $row['cancelled_at'] ? null : new \DateTimeImmutable($row['cancelled_at']),
            ),
            $rows,
        ));
    }
}
