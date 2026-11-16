<?php

declare(strict_types=1);

namespace App\Booking\Infrastructure\Doctrine;

use App\Booking\Domain\Booking;
use App\Booking\Domain\BookingCalendar;
use App\Booking\Domain\BookingCalendarNotFound;
use App\Booking\Domain\BookingCalendars;
use App\Booking\Domain\BookingId;
use App\Booking\Domain\BookingStatus;
use App\Booking\Domain\Slot;
use App\Shared\Domain\ListingId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\VarExporter\Instantiator;

/**
 * Keeps booking calendars in the database. Doctrine only sees the records;
 * this class translates a BookingCalendar and its array of bookings to rows and back.
 */
final readonly class DoctrineBookingCalendars implements BookingCalendars
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function get(ListingId $listingId): BookingCalendar
    {
        $record = $this->entityManager->find(BookingCalendarRecord::class, $listingId->toString())
            ?? throw BookingCalendarNotFound::forListing($listingId);

        $bookings = [];
        foreach ($record->bookings as $row) {
            $bookings[$row->id] = Instantiator::instantiate(Booking::class, [
                'id' => BookingId::fromString($row->id),
                'slot' => Slot::between($row->start, $row->end),
                'status' => BookingStatus::from($row->status),
            ]);
        }

        return Instantiator::instantiate(BookingCalendar::class, [
            'listingId' => $listingId,
            'bookings' => $bookings,
        ]);
    }

    public function save(BookingCalendar $calendar): void
    {
        $record = $this->entityManager->find(BookingCalendarRecord::class, $calendar->listingId->toString());
        if (null === $record) {
            $record = new BookingCalendarRecord($calendar->listingId->toString());
            $this->entityManager->persist($record);
        }

        foreach ($this->bookingsOf($calendar) as $booking) {
            $id = $booking->id->toString();
            $row = $record->bookings->get($id);
            if (null === $row) {
                $row = new BookingRecord($id, $record, $booking->slot->start, $booking->slot->end);
                $record->bookings->set($id, $row);
            }
            $row->status = $booking->status->value;
        }

        $this->entityManager->flush();
    }

    /**
     * The calendar keeps its bookings private: only the infrastructure reads them, to store them.
     *
     * @return list<Booking>
     */
    private function bookingsOf(BookingCalendar $calendar): array
    {
        $bookings = new \ReflectionProperty(BookingCalendar::class, 'bookings')->getValue($calendar);
        \assert(\is_array($bookings));

        return array_values(array_filter($bookings, static fn(mixed $booking): bool => $booking instanceof Booking));
    }
}
