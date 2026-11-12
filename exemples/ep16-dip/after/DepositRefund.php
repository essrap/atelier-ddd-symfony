<?php

declare(strict_types=1);

namespace Example\Ep16Dip\After;

/**
 * The rule alone: the deposit minus the retained fees, never below zero. No database, no network.
 */
final class DepositRefund
{
    public static function of(RefundableDeposit $deposit): int
    {
        return max(0, $deposit->amount - $deposit->retainedFees);
    }
}
