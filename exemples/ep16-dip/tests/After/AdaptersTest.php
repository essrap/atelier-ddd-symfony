<?php

declare(strict_types=1);

namespace Example\Ep16Dip\Tests\After;

use Example\Ep16Dip\After\Adapter\EntityManagerRefundableDeposits;
use Example\Ep16Dip\After\Adapter\HttpRefundGateway;
use Example\Ep16Dip\After\RefundableDeposit;
use Example\Ep16Dip\Infra\DepositRecord;
use Example\Ep16Dip\Tests\Infra\FakeEntityManager;
use Example\Ep16Dip\Tests\Infra\SpyHttpClient;
use PHPUnit\Framework\TestCase;

/**
 * Only the adapters still need the database and the provider.
 */
final class AdaptersTest extends TestCase
{
    public function testReadsADepositFromTheEntityManager(): void
    {
        $deposits = new EntityManagerRefundableDeposits(new FakeEntityManager(new DepositRecord('d1', 'psp-42', 30000, 4500)));

        self::assertEquals(new RefundableDeposit('psp-42', 30000, 4500), $deposits->get('d1'));
    }

    public function testRefusesAnUnknownDeposit(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Unknown deposit: d9.');

        (new EntityManagerRefundableDeposits(new FakeEntityManager()))->get('d9');
    }

    public function testPostsTheRefundToTheProvider(): void
    {
        $http = new SpyHttpClient();

        (new HttpRefundGateway($http))->refund('psp-42', 25500);

        self::assertSame(
            [['method' => 'POST', 'url' => 'https://payments.example/refunds', 'body' => ['reference' => 'psp-42', 'amount' => 25500]]],
            $http->requests,
        );
    }
}
