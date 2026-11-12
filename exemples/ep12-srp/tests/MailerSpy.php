<?php

declare(strict_types=1);

namespace Example\Ep12Srp\Tests;

use Example\Ep12Srp\Mail\Mailer;

final class MailerSpy implements Mailer
{
    /** @var list<array{to: string, subject: string, body: string}> */
    public array $sent = [];

    public function send(string $to, string $subject, string $body): void
    {
        $this->sent[] = ['to' => $to, 'subject' => $subject, 'body' => $body];
    }
}
