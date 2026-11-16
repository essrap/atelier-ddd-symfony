<?php

declare(strict_types=1);

namespace App\Booking\Domain;

use App\Shared\Domain\ListingId;

/**
 * A new calendar was saved for a listing that already has one: someone opened it first.
 */
final class BookingCalendarAlreadyOpen extends \DomainException
{
    public static function forListing(ListingId $listingId): self
    {
        return new self(\sprintf('The booking calendar of listing %s is already open.', $listingId->toString()));
    }
}
