<?php

declare(strict_types=1);

namespace Example\Ep15Isp\After;

/**
 * What the monthly export needs.
 */
interface BookingExporter
{
    public function exportCsv(\DateTimeImmutable $from, \DateTimeImmutable $to): string;
}
