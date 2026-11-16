<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\Worker;

/**
 * For a test of the kernel: does what `messenger:consume async` does, then stops once the queue is empty.
 * Same worker, same bus, same retries; a message to retry later stays in the queue.
 */
trait RunsTheWorker
{
    private static function runTheWorker(): void
    {
        $container = self::getContainer();
        $transport = $container->get('messenger.transport.async');
        $bus = $container->get('messenger.routable_message_bus');
        $events = $container->get('event_dispatcher');

        $stopWhenIdle = static function (WorkerRunningEvent $running): void {
            if ($running->isWorkerIdle()) {
                $running->getWorker()->stop();
            }
        };
        $events->addListener(WorkerRunningEvent::class, $stopWhenIdle);
        try {
            new Worker(['async' => $transport], $bus, $events)->run(['sleep' => 0]);
        } finally {
            $events->removeListener(WorkerRunningEvent::class, $stopWhenIdle);
        }
    }
}
