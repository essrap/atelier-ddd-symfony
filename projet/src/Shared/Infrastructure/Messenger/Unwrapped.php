<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messenger;

use Symfony\Component\Messenger\Exception\HandlerFailedException;

/**
 * Messenger wraps what a handler throws. The callers expect the exception of the domain, as it was thrown.
 */
final class Unwrapped
{
    public static function from(HandlerFailedException $failed): \Throwable
    {
        foreach ($failed->getWrappedExceptions() as $wrapped) {
            return $wrapped;
        }

        return $failed;
    }
}
