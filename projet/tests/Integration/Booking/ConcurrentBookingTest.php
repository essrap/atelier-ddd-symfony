<?php

declare(strict_types=1);

namespace App\Tests\Integration\Booking;

use App\Booking\Domain\BookingCalendar;
use App\Booking\Domain\BookingCalendarChanged;
use App\Booking\Domain\BookingId;
use App\Booking\Domain\Slot;
use App\Booking\Infrastructure\Doctrine\DoctrineBookingCalendars;
use App\Kernel;
use App\Shared\Domain\ListingId;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;

/**
 * Two requests, two connections to the same database, steps interleaved by hand:
 * Théo reads, Maëlle reads, Théo saves, Maëlle saves.
 */
final class ConcurrentBookingTest extends TestCase
{
    private const string MIXER = '0199f2a4-6b1e-7c3d-9a8f-2e4b6c8d0f14';
    private const string THEO = '0199f2b0-1c2d-7e3f-8a9b-0c1d2e3f4a11';
    private const string MAELLE = '0199f2b0-1c2d-7e3f-8a9b-0c1d2e3f4a12';

    /** @var list<Kernel> */
    private array $kernels = [];

    public function testTheSecondWriterGetsAConflict(): void
    {
        $theosRequest = new DoctrineBookingCalendars($this->entityManager());
        $maellesRequest = new DoctrineBookingCalendars($this->entityManager());
        $theosRequest->save(BookingCalendar::forListing($this->mixer()));

        $theosCalendar = $theosRequest->get($this->mixer());
        $maellesCalendar = $maellesRequest->get($this->mixer());
        $theosCalendar->book(BookingId::fromString(self::THEO), $this->weekend(), $this->now());
        $maellesCalendar->book(BookingId::fromString(self::MAELLE), $this->weekend(), $this->now());
        $theosRequest->save($theosCalendar);

        $this->expectExceptionObject(BookingCalendarChanged::forListing($this->mixer()));

        $maellesRequest->save($maellesCalendar);
    }

    #[After]
    protected function shutDownTheKernels(): void
    {
        foreach ($this->kernels as $kernel) {
            $kernel->shutdown();
        }
        $this->kernels = [];
    }

    private function entityManager(): EntityManagerInterface
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $this->kernels[] = $kernel;

        $entityManager = $kernel->getContainer()->get('doctrine')->getManager();
        \assert($entityManager instanceof EntityManagerInterface);
        if (1 === \count($this->kernels)) {
            $entityManager->getConnection()->executeStatement('TRUNCATE booking_calendar, booking CASCADE');
        }

        return $entityManager;
    }

    private function mixer(): ListingId
    {
        return ListingId::fromString(self::MIXER);
    }

    private function weekend(): Slot
    {
        return Slot::between(
            new \DateTimeImmutable('2026-11-21T09:00:00+01:00'),
            new \DateTimeImmutable('2026-11-22T18:00:00+01:00'),
        );
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-11-20T09:00:00+01:00');
    }
}
