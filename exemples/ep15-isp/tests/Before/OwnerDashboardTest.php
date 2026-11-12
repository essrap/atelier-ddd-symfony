<?php

declare(strict_types=1);

namespace Example\Ep15Isp\Tests\Before;

use Example\Ep15Isp\Before\OwnerDashboard;
use PHPUnit\Framework\TestCase;

final class OwnerDashboardTest extends TestCase
{
    public function testSumsUpTheOwnerActivity(): void
    {
        $dashboard = new OwnerDashboard(new class extends NotUsedBookingRepository {
            public function countActiveForOwner(string $owner, \DateTimeImmutable $now): int
            {
                return 'malik' === $owner && '2026-12-06' === $now->format('Y-m-d') ? 2 : 0;
            }

            public function revenueForOwner(string $owner): int
            {
                return 'malik' === $owner ? 9000 : 0;
            }
        });

        self::assertSame(
            ['active' => 2, 'revenue' => 9000],
            $dashboard->summary('malik', new \DateTimeImmutable('2026-12-06')),
        );
    }
}
