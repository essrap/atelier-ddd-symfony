<?php

declare(strict_types=1);

namespace Example\Ep16Dip\After\Adapter;

use Example\Ep16Dip\After\RefundableDeposit;
use Example\Ep16Dip\After\RefundableDeposits;
use Example\Ep16Dip\Infra\DepositRecord;
use Example\Ep16Dip\Infra\EntityManager;

final readonly class EntityManagerRefundableDeposits implements RefundableDeposits
{
    public function __construct(private EntityManager $entityManager) {}

    public function get(string $depositId): RefundableDeposit
    {
        $record = $this->entityManager->find(DepositRecord::class, $depositId)
            ?? throw new \DomainException("Unknown deposit: {$depositId}.");

        return new RefundableDeposit($record->providerReference, $record->amount, $record->retainedFees);
    }
}
