<?php

declare(strict_types=1);

namespace Example\Ep16Dip\Tests\After;

use Example\Ep16Dip\After\DepositRefund;
use Example\Ep16Dip\After\RefundableDeposit;
use PHPUnit\Framework\TestCase;

/**
 * The rule, tested alone: no database, no provider, no fake.
 */
final class DepositRefundTest extends TestCase
{
    public function testIsTheDepositMinusTheRetainedFees(): void
    {
        self::assertSame(25500, DepositRefund::of(new RefundableDeposit('psp-42', 30000, 4500)));
    }

    public function testIsNeverBelowZero(): void
    {
        self::assertSame(0, DepositRefund::of(new RefundableDeposit('psp-42', 30000, 31000)));
    }

    public function testIsTheWholeDepositWithoutFees(): void
    {
        self::assertSame(30000, DepositRefund::of(new RefundableDeposit('psp-42', 30000, 0)));
    }
}
