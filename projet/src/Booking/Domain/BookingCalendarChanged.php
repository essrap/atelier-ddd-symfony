<?php

declare(strict_types=1);

namespace App\Booking\Domain;

use App\Shared\Domain\ListingId;

/**
 * The calendar was saved by someone else since it was read: this save would overwrite their change.
 * Read it again, then decide again.
 */
final class BookingCalendarChanged extends \DomainException
{
    public static function forListing(ListingId $listingId): self
    {
        return new self(\sprintf('The booking calendar of listing %s changed since it was read.', $listingId->toString()));
    }
}
