<?php

declare(strict_types=1);

namespace App\Shared\Application;

/**
 * Sends a command to its handler. Nothing comes back: a command changes, it does not answer (ADR 0014).
 * The exception of the domain, if any, comes back as it was thrown.
 */
interface CommandBus
{
    public function dispatch(object $command): void;
}
