<?php

declare(strict_types=1);

namespace Example\Ep16Dip\Infra;

/**
 * A minimal copy of Symfony's HTTP client, so that the example never calls the network.
 */
interface HttpClient
{
    /**
     * @param array<string, int|string> $body
     */
    public function request(string $method, string $url, array $body): void;
}
