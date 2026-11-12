<?php

declare(strict_types=1);

namespace Example\Ep15Isp\After;

/**
 * What the owner dashboard reads.
 */
interface OwnerDashboardReader
{
    public function countActiveForOwner(string $owner, \DateTimeImmutable $now): int;

    public function revenueForOwner(string $owner): int;
}
