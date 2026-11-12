<?php

declare(strict_types=1);

namespace Example\Ep15Isp\Model;

/**
 * A booking, in the simplest form: the example is about interfaces, not about this class.
 */
final readonly class Booking
{
    public function __construct(
        public string $id,
        public string $listing,
        public string $owner,
        public string $renter,
        public \DateTimeImmutable $start,
        public \DateTimeImmutable $end,
        public int $price,
    ) {}
}
