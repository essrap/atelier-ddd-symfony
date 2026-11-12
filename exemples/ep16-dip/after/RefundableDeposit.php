<?php

declare(strict_types=1);

namespace Example\Ep16Dip\After;

final readonly class RefundableDeposit
{
    public function __construct(
        public string $providerReference,
        public int $amount,
        public int $retainedFees,
    ) {}
}
