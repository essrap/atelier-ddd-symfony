<?php

declare(strict_types=1);

namespace Example\Ep15Isp\Tests\After;

use Example\Ep15Isp\After\BookingExporter;
use Example\Ep15Isp\After\MonthlyExport;
use PHPUnit\Framework\TestCase;

final class MonthlyExportTest extends TestCase
{
    public function testExportsFromTheFirstDayToTheFirstDayOfNextMonth(): void
    {
        $export = new MonthlyExport(new class implements BookingExporter {
            public function exportCsv(\DateTimeImmutable $from, \DateTimeImmutable $to): string
            {
                return $from->format('Y-m-d') . ' ' . $to->format('Y-m-d');
            }
        });

        self::assertSame('2026-12-01 2027-01-01', $export(2026, 12));
        self::assertSame('2027-02-01 2027-03-01', $export(2027, 2));
    }
}
