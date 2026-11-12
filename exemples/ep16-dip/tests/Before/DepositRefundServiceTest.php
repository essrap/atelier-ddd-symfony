<?php

declare(strict_types=1);

namespace Example\Ep16Dip\Tests\Before;

use Example\Ep16Dip\Before\DepositRefundService;
use Example\Ep16Dip\Infra\DepositRecord;
use Example\Ep16Dip\Tests\Infra\FakeEntityManager;
use Example\Ep16Dip\Tests\Infra\SpyHttpClient;
use PHPUnit\Framework\TestCase;

/**
 * To check a subtraction, every test builds a database and a payment provider.
 */
final class DepositRefundServiceTest extends TestCase
{
    public function testRefundsTheDepositMinusTheRetainedFees(): void
    {
        $http = new SpyHttpClient();
        $service = new DepositRefundService(new FakeEntityManager(new DepositRecord('d1', 'psp-42', 30000, 4500)), $http);

        self::assertSame(25500, $service->refund('d1'));
        self::assertSame(
            [['method' => 'POST', 'url' => 'https://payments.example/refunds', 'body' => ['reference' => 'psp-42', 'amount' => 25500]]],
            $http->requests,
        );
    }

    public function testNeverRefundsBelowZero(): void
    {
        $service = new DepositRefundService(new FakeEntityManager(new DepositRecord('d1', 'psp-42', 30000, 31000)), new SpyHttpClient());

        self::assertSame(0, $service->refund('d1'));
    }

    public function testRefundsEverythingWithoutFees(): void
    {
        $service = new DepositRefundService(new FakeEntityManager(new DepositRecord('d1', 'psp-42', 30000, 0)), new SpyHttpClient());

        self::assertSame(30000, $service->refund('d1'));
    }

    public function testRefusesAnUnknownDeposit(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Unknown deposit: d9.');

        (new DepositRefundService(new FakeEntityManager(), new SpyHttpClient()))->refund('d9');
    }
}
