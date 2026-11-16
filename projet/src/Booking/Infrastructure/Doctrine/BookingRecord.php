<?php

declare(strict_types=1);

namespace App\Booking\Infrastructure\Doctrine;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A row of the booking table, as Doctrine sees it. The slot keeps its offset: a time zone column.
 */
#[ORM\Entity]
#[ORM\Table(name: 'booking')]
final class BookingRecord
{
    #[ORM\Column(length: 16)]
    public string $status;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: Types::GUID)]
        public readonly string $id,
        #[ORM\ManyToOne(inversedBy: 'bookings')]
        #[ORM\JoinColumn(name: 'listing_id', referencedColumnName: 'listing_id', nullable: false)]
        public readonly BookingCalendarRecord $calendar,
        #[ORM\Column(name: 'starts_at', type: Types::DATETIMETZ_IMMUTABLE)]
        public readonly \DateTimeImmutable $start,
        #[ORM\Column(name: 'ends_at', type: Types::DATETIMETZ_IMMUTABLE)]
        public readonly \DateTimeImmutable $end,
    ) {}
}
