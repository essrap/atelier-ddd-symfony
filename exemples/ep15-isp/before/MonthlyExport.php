<?php

declare(strict_types=1);

namespace Example\Ep15Isp\Before;

final readonly class MonthlyExport
{
    public function __construct(private BookingRepository $bookings) {}

    public function __invoke(int $year, int $month): string
    {
        $from = new \DateTimeImmutable(\sprintf('%04d-%02d-01', $year, $month));

        return $this->bookings->exportCsv($from, $from->modify('first day of next month'));
    }
}
