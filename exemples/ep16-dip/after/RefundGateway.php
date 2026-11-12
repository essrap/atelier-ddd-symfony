<?php

declare(strict_types=1);

namespace Example\Ep16Dip\After;

/**
 * A port: sending the money back, whoever does it.
 */
interface RefundGateway
{
    public function refund(string $providerReference, int $amount): void;
}
