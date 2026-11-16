<?php

declare(strict_types=1);

namespace App\Booking\Infrastructure\Console;

use App\Booking\Infrastructure\Projection\ListingScheduleProjector;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Rebuilds the schedules from the write tables, when the projection was lost or changed (ADR 0018).
 */
#[AsCommand(name: 'booking:schedule:rebuild', description: 'Rebuild the listing schedules from the bookings; the booking and cancellation dates are lost')]
final readonly class RebuildListingSchedulesCommand
{
    public function __construct(private ListingScheduleProjector $projector) {}

    public function __invoke(OutputInterface $output): int
    {
        $entries = $this->projector->rebuild();
        $output->writeln(\sprintf('%d entries rebuilt. Their booking and cancellation dates are unknown: the bookings table does not keep them.', $entries));

        return Command::SUCCESS;
    }
}
