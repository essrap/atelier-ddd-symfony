<?php

declare(strict_types=1);

namespace App\Booking\Infrastructure\Doctrine;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A row of the booking_calendar table and its bookings, as Doctrine sees them. Plain data, no rule.
 * Only DoctrineBookingCalendars uses it, to translate a BookingCalendar to rows and back.
 */
#[ORM\Entity]
#[ORM\Table(name: 'booking_calendar')]
final class BookingCalendarRecord
{
    /** @var Collection<string, BookingRecord> */
    #[ORM\OneToMany(targetEntity: BookingRecord::class, mappedBy: 'calendar', cascade: ['persist', 'detach'], indexBy: 'id')]
    public Collection $bookings;

    /** Written by DoctrineBookingCalendars only, in one conditional UPDATE: never by Doctrine. */
    #[ORM\Column(updatable: false, options: ['default' => 1])]
    public int $version = 1;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: Types::GUID)]
        public readonly string $listingId,
    ) {
        $this->bookings = new ArrayCollection();
    }
}
