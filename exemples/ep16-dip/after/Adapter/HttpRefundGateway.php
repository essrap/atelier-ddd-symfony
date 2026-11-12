<?php

declare(strict_types=1);

namespace Example\Ep16Dip\After\Adapter;

use Example\Ep16Dip\After\RefundGateway;
use Example\Ep16Dip\Infra\HttpClient;

final readonly class HttpRefundGateway implements RefundGateway
{
    public function __construct(private HttpClient $httpClient) {}

    public function refund(string $providerReference, int $amount): void
    {
        $this->httpClient->request('POST', 'https://payments.example/refunds', [
            'reference' => $providerReference,
            'amount' => $amount,
        ]);
    }
}
