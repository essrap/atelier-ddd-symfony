<?php

declare(strict_types=1);

namespace Example\Ep15Isp\Model;

final class SlotAlreadyBooked extends \DomainException
{
    public function __construct(string $listing)
    {
        parent::__construct("This slot of {$listing} is already booked.");
    }
}
