<?php

declare(strict_types=1);

namespace Example\Ep16Dip\After;

/**
 * The use case depends on its two ports only: the adapters depend on them, not the other way round.
 */
final readonly class RefundDeposit
{
    public function __construct(
        private RefundableDeposits $deposits,
        private RefundGateway $gateway,
    ) {}

    public function __invoke(string $depositId): int
    {
        $deposit = $this->deposits->get($depositId);
        $refund = DepositRefund::of($deposit);

        $this->gateway->refund($deposit->providerReference, $refund);

        return $refund;
    }
}
