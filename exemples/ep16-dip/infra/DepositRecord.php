<?php

declare(strict_types=1);

namespace Example\Ep16Dip\Infra;

/**
 * The row of the deposits table, as Doctrine would load it. Amounts in cents.
 */
final class DepositRecord
{
    public function __construct(
        public string $id,
        public string $providerReference,
        public int $amount,
        public int $retainedFees,
    ) {}
}
