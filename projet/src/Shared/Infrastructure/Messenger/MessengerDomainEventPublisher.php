<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messenger;

use App\Shared\Domain\DomainEvent;
use App\Shared\Domain\DomainEventPublisher;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * The event bus of Symfony Messenger, behind the port of episode 9: each event goes to whoever listens to it,
 * nobody included. Synchronous for now: the listeners run before the command ends, in its transaction.
 */
final readonly class MessengerDomainEventPublisher implements DomainEventPublisher
{
    public function __construct(
        private MessageBusInterface $eventBus,
    ) {}

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            try {
                $this->eventBus->dispatch($event);
            } catch (HandlerFailedException $failed) {
                throw Unwrapped::from($failed);
            }
        }
    }
}
