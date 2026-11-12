<?php

declare(strict_types=1);

namespace Example\Ep16Dip\Tests\After;

use Example\Ep16Dip\After\RefundableDeposit;
use Example\Ep16Dip\After\RefundableDeposits;
use Example\Ep16Dip\After\RefundDeposit;
use Example\Ep16Dip\After\RefundGateway;
use PHPUnit\Framework\TestCase;

final class RefundDepositTest extends TestCase
{
    public function testSendsTheRefundToTheGateway(): void
    {
        $deposits = new class implements RefundableDeposits {
            public function get(string $depositId): RefundableDeposit
            {
                return new RefundableDeposit("psp-{$depositId}", 30000, 4500);
            }
        };
        $gateway = new class implements RefundGateway {
            /** @var list<array{string, int}> */
            public array $refunds = [];

            public function refund(string $providerReference, int $amount): void
            {
                $this->refunds[] = [$providerReference, $amount];
            }
        };

        self::assertSame(25500, (new RefundDeposit($deposits, $gateway))('d1'));
        self::assertSame([['psp-d1', 25500]], $gateway->refunds);
    }
}
