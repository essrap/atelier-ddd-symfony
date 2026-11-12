<?php

declare(strict_types=1);

namespace Example\Ep16Dip\Infra;

/**
 * A minimal copy of Doctrine's entity manager, so that the example installs without a database.
 */
interface EntityManager
{
    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T|null
     */
    public function find(string $class, string $id): ?object;
}
