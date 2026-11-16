<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messenger;

use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Retry\RetryStrategyInterface;

/**
 * When the domain refuses a message, it will refuse it again: no retry, straight to the failure transport.
 * Any other failure (the database down, a timeout) is retried by the strategy it wraps (ADR 0019).
 * A domain refusal is a \DomainException, the parent of every exception of our domains.
 */
final readonly class RefusalsAreNotRetried implements RetryStrategyInterface
{
    public function __construct(
        private RetryStrategyInterface $retries,
    ) {}

    public function isRetryable(Envelope $message, ?\Throwable $throwable = null): bool
    {
        $failures = $throwable instanceof HandlerFailedException ? $throwable->getWrappedExceptions() : [$throwable];
        foreach ($failures as $failure) {
            if (!$failure instanceof \DomainException) {
                return $this->retries->isRetryable($message, $throwable);
            }
        }

        return false;
    }

    public function getWaitingTime(Envelope $message, ?\Throwable $throwable = null): int
    {
        return $this->retries->getWaitingTime($message, $throwable);
    }
}
