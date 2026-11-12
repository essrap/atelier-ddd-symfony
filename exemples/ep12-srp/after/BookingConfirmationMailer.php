<?php

declare(strict_types=1);

namespace Example\Ep12Srp\After;

use Example\Ep12Srp\Mail\Mailer;

final readonly class BookingConfirmationMailer
{
    public function __construct(private Mailer $mailer) {}

    /**
     * @param array{title: string, dailyPrice: int, owner: string} $listing
     */
    public function confirm(BookingRequest $request, array $listing, int $price): void
    {
        $from = $request->start->format('d/m/Y');
        $to = $request->end->format('d/m/Y');
        $euros = \sprintf('%d,%02d €', intdiv($price, 100), $price % 100);

        $this->mailer->send(
            $request->renter,
            'Your booking is confirmed',
            "Hello,\n\nYour booking of \"{$listing['title']}\" is confirmed, from {$from} to {$to}.\n"
            . "Price: {$euros}.\n\nSee you soon on Tooloc.",
        );
        $this->mailer->send(
            $listing['owner'],
            'New booking',
            "Your \"{$listing['title']}\" is booked from {$from} to {$to}.",
        );
    }
}
