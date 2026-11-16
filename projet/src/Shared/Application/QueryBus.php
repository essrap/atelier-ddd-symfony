<?php

declare(strict_types=1);

namespace App\Shared\Application;

/**
 * Sends a query to its handler and gives back its answer. A query changes nothing (ADR 0014).
 */
interface QueryBus
{
    public function ask(object $query): mixed;
}
