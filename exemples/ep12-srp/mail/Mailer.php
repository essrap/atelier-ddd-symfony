<?php

declare(strict_types=1);

namespace Example\Ep12Srp\Mail;

interface Mailer
{
    public function send(string $to, string $subject, string $body): void;
}
