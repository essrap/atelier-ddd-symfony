<?php

declare(strict_types=1);

namespace App\Listing\Infrastructure\Doctrine;

use App\Listing\Application\Query\AvailableListing;
use App\Listing\Application\Query\AvailableListings;
use App\Listing\Application\Query\AvailableListingsFinder;
use App\Shared\Domain\Currency;
use App\Shared\Domain\Money;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;

/**
 * The search in one SQL query, through DBAL: no entity, no aggregate woken up.
 * It reads the booking tables of the Booking context: a coupling through the database,
 * which Deptrac cannot see (ADR 0017). Episode 27 removes it.
 */
final readonly class DoctrineAvailableListingsFinder implements AvailableListingsFinder
{
    private const string SQL = <<<'SQL'
        SELECT l.id, l.title, l.daily_price_minor_amount, l.daily_price_currency
        FROM listing l
        JOIN booking_calendar c ON c.listing_id = l.id
        WHERE l.status = 'published'
          AND l.daily_price_currency = :currency
          AND l.daily_price_minor_amount <= :maxDailyPrice
          AND NOT EXISTS (
              SELECT 1 FROM booking b
              WHERE b.listing_id = l.id
                AND b.status <> 'cancelled'
                AND b.starts_at < :end
                AND b.ends_at > :start
          )
        ORDER BY l.daily_price_minor_amount, l.title
        SQL;

    public function __construct(private Connection $connection) {}

    public function find(AvailableListings $query): array
    {
        /** @var list<array{id: string, title: string, daily_price_minor_amount: int, daily_price_currency: string}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            self::SQL,
            [
                'currency' => $query->maxDailyPrice->currency->value,
                'maxDailyPrice' => $query->maxDailyPrice->minorAmount,
                'start' => $query->start,
                'end' => $query->end,
            ],
            [
                'maxDailyPrice' => Types::INTEGER,
                'start' => Types::DATETIMETZ_IMMUTABLE,
                'end' => Types::DATETIMETZ_IMMUTABLE,
            ],
        );

        return array_map(
            static fn(array $row): AvailableListing => new AvailableListing(
                $row['id'],
                $row['title'],
                Money::of($row['daily_price_minor_amount'], Currency::from($row['daily_price_currency'])),
            ),
            $rows,
        );
    }
}
