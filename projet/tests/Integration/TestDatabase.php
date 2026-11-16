<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Kernel;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\After;

/**
 * For a test that already extends a contract: boots the test kernel and empties the tables it uses.
 */
trait TestDatabase
{
    private ?Kernel $kernel = null;

    private function entityManager(string ...$tables): EntityManagerInterface
    {
        $this->kernel = new Kernel('test', true);
        $this->kernel->boot();

        $entityManager = $this->kernel->getContainer()->get('doctrine')->getManager();
        \assert($entityManager instanceof EntityManagerInterface);

        $entityManager->getConnection()->executeStatement('TRUNCATE ' . implode(', ', $tables) . ' CASCADE');

        return $entityManager;
    }

    #[After]
    protected function shutDownTheKernel(): void
    {
        $this->kernel?->shutdown();
        $this->kernel = null;
    }
}
