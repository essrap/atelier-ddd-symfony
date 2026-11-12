<?php

declare(strict_types=1);

namespace Example\Ep12Srp\After;

final class SlotAlreadyBooked extends \DomainException
{
    public function __construct()
    {
        parent::__construct('This slot is already booked.');
    }
}
