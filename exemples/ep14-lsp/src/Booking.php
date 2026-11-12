<?php

declare(strict_types=1);

namespace Example\Ep14Lsp;

final class Booking
{
    private bool $cancelled = false;

    public function __construct(public readonly string $id) {}

    public function cancel(): void
    {
        $this->cancelled = true;
    }

    public function isCancelled(): bool
    {
        return $this->cancelled;
    }
}
