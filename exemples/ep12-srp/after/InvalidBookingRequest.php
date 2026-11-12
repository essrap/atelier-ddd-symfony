<?php

declare(strict_types=1);

namespace Example\Ep12Srp\After;

final class InvalidBookingRequest extends \RuntimeException
{
    /**
     * @param array<string, string|array<string, string>> $payload
     */
    private function __construct(
        public readonly array $payload,
        public readonly int $status,
    ) {
        parent::__construct('Invalid booking request.');
    }

    public static function because(string $error, int $status): self
    {
        return new self(['error' => $error], $status);
    }

    /**
     * @param array<string, string> $errors
     */
    public static function withErrors(array $errors): self
    {
        return new self(['errors' => $errors], 422);
    }
}
