<?php

declare(strict_types=1);

namespace Example\Ep15Isp\After;

final readonly class MonthlyExport
{
    public function __construct(private BookingExporter $bookings) {}

    public function __invoke(int $year, int $month): string
    {
        $from = new \DateTimeImmutable(\sprintf('%04d-%02d-01', $year, $month));

        return $this->bookings->exportCsv($from, $from->modify('first day of next month'));
    }
}
