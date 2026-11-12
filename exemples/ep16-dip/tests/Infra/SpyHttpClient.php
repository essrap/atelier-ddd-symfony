<?php

declare(strict_types=1);

namespace Example\Ep16Dip\Tests\Infra;

use Example\Ep16Dip\Infra\HttpClient;

/**
 * Stands for the payment provider: records the requests instead of sending them.
 */
final class SpyHttpClient implements HttpClient
{
    /** @var list<array{method: string, url: string, body: array<string, int|string>}> */
    public array $requests = [];

    public function request(string $method, string $url, array $body): void
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'body' => $body];
    }
}
