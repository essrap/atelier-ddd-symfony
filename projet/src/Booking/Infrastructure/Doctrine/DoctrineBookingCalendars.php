<?php

declare(strict_types=1);

namespace App\Booking\Infrastructure\Doctrine;

use App\Booking\Domain\Booking;
use App\Booking\Domain\BookingCalendar;
use App\Booking\Domain\BookingCalendarAlreadyOpen;
use App\Booking\Domain\BookingCalendarChanged;
use App\Booking\Domain\BookingCalendarNotFound;
use App\Booking\Domain\BookingCalendars;
use App\Booking\Domain\BookingId;
use App\Booking\Domain\BookingStatus;
use App\Booking\Domain\Slot;
use App\Shared\Domain\ListingId;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\VarExporter\Instantiator;

/**
 * Keeps booking calendars in the database. Doctrine only sees the records;
 * this class translates a BookingCalendar and its array of bookings to rows and back.
 * It remembers the version each calendar was read at, and saves only over that version.
 */
final readonly class DoctrineBookingCalendars implements BookingCalendars
{
    /** @var \WeakMap<BookingCalendar, int> */
    private \WeakMap $readAt;

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
        $this->readAt = new \WeakMap();
    }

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

        $calendar = Instantiator::instantiate(BookingCalendar::class, [
            'listingId' => $listingId,
            'bookings' => $bookings,
        ]);
        $this->readAt[$calendar] = $record->version;
        $this->entityManager->detach($record);

        return $calendar;
    }

    public function save(BookingCalendar $calendar): void
    {
        $readAt = $this->readAt[$calendar] ?? null;
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();

        try {
            $record = null === $readAt ? $this->open($calendar) : $this->claim($calendar, $readAt);
            $this->copyBookings($calendar, $record);
            $this->entityManager->flush();
            $connection->commit();
        } catch (UniqueConstraintViolationException) {
            $connection->rollBack();

            throw BookingCalendarAlreadyOpen::forListing($calendar->listingId);
        } catch (\Throwable $failure) {
            $connection->rollBack();

            throw $failure;
        } finally {
            if (isset($record)) {
                $this->entityManager->detach($record);
            }
        }

        $this->readAt[$calendar] = ($readAt ?? 0) + 1;
    }

    private function open(BookingCalendar $calendar): BookingCalendarRecord
    {
        $record = new BookingCalendarRecord($calendar->listingId->toString());
        $this->entityManager->persist($record);

        return $record;
    }

    /**
     * Moves the version on only if nobody saved since this calendar was read: one row changed, or none.
     */
    private function claim(BookingCalendar $calendar, int $readAt): BookingCalendarRecord
    {
        $id = $calendar->listingId->toString();
        $changed = $this->entityManager->getConnection()->executeStatement(
            'UPDATE booking_calendar SET version = version + 1 WHERE listing_id = ? AND version = ?',
            [$id, $readAt],
        );
        if (1 !== $changed) {
            throw BookingCalendarChanged::forListing($calendar->listingId);
        }

        return $this->entityManager->find(BookingCalendarRecord::class, $id)
            ?? throw BookingCalendarChanged::forListing($calendar->listingId);
    }

    private function copyBookings(BookingCalendar $calendar, BookingCalendarRecord $record): void
    {
        foreach ($this->bookingsOf($calendar) as $booking) {
            $id = $booking->id->toString();
            $row = $record->bookings->get($id);
            if (null === $row) {
                $row = new BookingRecord($id, $record, $booking->slot->start, $booking->slot->end);
                $record->bookings->set($id, $row);
            }
            $row->status = $booking->status->value;
        }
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
