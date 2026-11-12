<?php

declare(strict_types=1);

namespace Example\Ep12Srp\After;

final class UnknownListing extends \DomainException
{
    public function __construct()
    {
        parent::__construct('This listing does not exist.');
    }
}
