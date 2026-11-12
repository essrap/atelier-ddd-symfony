<?php

declare(strict_types=1);

namespace Example\Ep16Dip\Before;

use Example\Ep16Dip\Infra\DepositRecord;
use Example\Ep16Dip\Infra\EntityManager;
use Example\Ep16Dip\Infra\HttpClient;

/**
 * The rule is one subtraction. To test it, you need a database and the payment provider.
 */
final readonly class DepositRefundService
{
    public function __construct(
        private EntityManager $entityManager,
        private HttpClient $httpClient,
    ) {}

    public function refund(string $depositId): int
    {
        $deposit = $this->entityManager->find(DepositRecord::class, $depositId)
            ?? throw new \DomainException("Unknown deposit: {$depositId}.");

        $refund = max(0, $deposit->amount - $deposit->retainedFees);

        $this->httpClient->request('POST', 'https://payments.example/refunds', [
            'reference' => $deposit->providerReference,
            'amount' => $refund,
        ]);

        return $refund;
    }
}
