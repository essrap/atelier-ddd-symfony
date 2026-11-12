<?php

declare(strict_types=1);

namespace Example\Ep16Dip\After;

/**
 * A port: the refund declares what it needs, in its own words. Whoever stores deposits implements it.
 */
interface RefundableDeposits
{
    /**
     * @throws \DomainException when the deposit is unknown
     */
    public function get(string $depositId): RefundableDeposit;
}
