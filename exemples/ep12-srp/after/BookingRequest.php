<?php

declare(strict_types=1);

namespace Example\Ep12Srp\After;

final readonly class BookingRequest
{
    public function __construct(
        public string $listing,
        public string $renter,
        public \DateTimeImmutable $start,
        public \DateTimeImmutable $end,
    ) {}
}
