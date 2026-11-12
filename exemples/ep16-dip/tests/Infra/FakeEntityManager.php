<?php

declare(strict_types=1);

namespace Example\Ep16Dip\Tests\Infra;

use Example\Ep16Dip\Infra\DepositRecord;
use Example\Ep16Dip\Infra\EntityManager;

/**
 * Stands for the database.
 */
final readonly class FakeEntityManager implements EntityManager
{
    /** @var array<string, DepositRecord> */
    private array $records;

    public function __construct(DepositRecord ...$records)
    {
        $byId = [];
        foreach ($records as $record) {
            $byId[$record->id] = $record;
        }
        $this->records = $byId;
    }

    public function find(string $class, string $id): ?object
    {
        $record = $this->records[$id] ?? null;

        return $record instanceof $class ? $record : null;
    }
}
