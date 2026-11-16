<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Messenger;

use App\Shared\Infrastructure\Messenger\RefusalsAreNotRetried;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Retry\MultiplierRetryStrategy;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;

final class RefusalsAreNotRetriedTest extends TestCase
{
    public function testARefusalOfTheDomainIsNotRetried(): void
    {
        self::assertFalse($this->strategy()->isRetryable($this->message(), $this->failed(new \DomainException('Already published.'))));
    }

    public function testAnyOtherFailureIsRetriedLater(): void
    {
        $failed = $this->failed(new \RuntimeException('The database is down.'));

        self::assertTrue($this->strategy()->isRetryable($this->message(), $failed));
        self::assertSame(1000, $this->strategy()->getWaitingTime($this->message(), $failed));
    }

    public function testARefusalNextToAnotherFailureIsRetried(): void
    {
        $failed = $this->failed(new \DomainException('Already published.'), new \RuntimeException('The database is down.'));

        self::assertTrue($this->strategy()->isRetryable($this->message(), $failed));
    }

    public function testStopsRetryingAfterThreeTimes(): void
    {
        $thirdTime = $this->message()->with(new RedeliveryStamp(3));

        self::assertFalse($this->strategy()->isRetryable($thirdTime, $this->failed(new \RuntimeException('The database is down.'))));
    }

    private function strategy(): RefusalsAreNotRetried
    {
        return new RefusalsAreNotRetried(new MultiplierRetryStrategy(maxRetries: 3, delayMilliseconds: 1000, multiplier: 2, jitter: 0));
    }

    private function message(): Envelope
    {
        return new Envelope(new \stdClass());
    }

    private function failed(\Throwable ...$failures): HandlerFailedException
    {
        return new HandlerFailedException($this->message(), $failures);
    }
}
