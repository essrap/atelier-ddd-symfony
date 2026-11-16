<?php

declare(strict_types=1);

namespace App\Tests\Functional\Booking;

use App\Booking\Application\Command\BookSlot;
use App\Booking\Application\Command\CancelBooking;
use App\Booking\Application\Command\OpenBookingCalendar;
use App\Booking\Application\Query\ListingSchedule;
use App\Booking\Application\Query\ListingScheduleEntry;
use App\Booking\Application\Query\ListingScheduleOf;
use App\Booking\Domain\BookingId;
use App\Booking\Domain\Slot;
use App\Shared\Application\CommandBus;
use App\Shared\Application\QueryBus;
use App\Shared\Domain\ListingId;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The schedule lost, then rebuilt from the write tables: the bookings and their status come back, not their dates.
 */
final class RebuildListingSchedulesTest extends KernelTestCase
{
    private const string MIXER = '019a6e1c-3f2a-7b4d-8c5e-6f7a8b9c0d31';
    private const string LOU = '019a6e1c-5d4e-7f6a-9b8c-7d6e5f4a3b11';
    private const string NOAH = '019a6e1c-5d4e-7f6a-9b8c-7d6e5f4a3b12';

    public function testRebuildsEveryBookingWithItsStatusButWithoutItsDates(): void
    {
        $this->louCancelledAndNoahBooked();
        self::getContainer()->get(Connection::class)->executeStatement('DELETE FROM listing_schedule_entry');

        $rebuild = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('booking:schedule:rebuild'));
        $rebuild->execute([]);

        $rebuild->assertCommandIsSuccessful();
        self::assertStringContainsString('2 entries rebuilt.', $rebuild->getDisplay());
        $entries = $this->schedule()->entries;
        self::assertSame([[self::LOU, 'cancelled', null, null], [self::NOAH, 'confirmed', null, null]], array_map(
            static fn(ListingScheduleEntry $entry): array => [$entry->bookingId, $entry->status, $entry->bookedAt, $entry->cancelledAt],
            $entries,
        ));
    }

    public function testRebuildingTwiceGivesTheSameSchedule(): void
    {
        $this->louCancelledAndNoahBooked();
        $rebuild = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('booking:schedule:rebuild'));

        $rebuild->execute([]);
        $rebuild->execute([]);

        self::assertCount(2, $this->schedule()->entries);
    }

    private function louCancelledAndNoahBooked(): void
    {
        self::bootKernel();
        self::getContainer()->get(Connection::class)->executeStatement('TRUNCATE booking_calendar, booking, listing_schedule_entry, messenger_messages CASCADE');
        $mixer = ListingId::fromString(self::MIXER);
        $commandBus = self::getContainer()->get(CommandBus::class);
        $commandBus->dispatch(new OpenBookingCalendar($mixer));
        $now = new \DateTimeImmutable('2026-11-27T09:00:00+01:00');
        $commandBus->dispatch(new BookSlot($mixer, BookingId::fromString(self::LOU), $this->slot('2026-12-05'), $now));
        $commandBus->dispatch(new CancelBooking($mixer, BookingId::fromString(self::LOU), $now));
        $commandBus->dispatch(new BookSlot($mixer, BookingId::fromString(self::NOAH), $this->slot('2026-12-12'), $now));
    }

    private function slot(string $day): Slot
    {
        return Slot::between(new \DateTimeImmutable($day . 'T08:00:00+01:00'), new \DateTimeImmutable($day . 'T18:00:00+01:00'));
    }

    private function schedule(): ListingSchedule
    {
        $schedule = self::getContainer()->get(QueryBus::class)->ask(new ListingScheduleOf(ListingId::fromString(self::MIXER)));
        \assert($schedule instanceof ListingSchedule);

        return $schedule;
    }
}
