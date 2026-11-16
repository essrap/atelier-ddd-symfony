<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messenger;

use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Messenger\Stamp\SentStamp;

/**
 * Writes one line per command handled, and one per command refused: written once, for every command.
 * Since episode 25 a command may also be sent to a transport, to be handled later by the worker: one line, sent.
 */
final readonly class LogCommands implements MiddlewareInterface
{
    public function __construct(
        private LoggerInterface $logger,
    ) {}

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $command = $envelope->getMessage()::class;

        try {
            $handled = $stack->next()->handle($envelope, $stack);
        } catch (\Throwable $refused) {
            $this->logger->info('Command {command} refused: {reason}', [
                'command' => $command,
                'reason' => $refused->getMessage(),
            ]);

            throw $refused;
        }

        $sent = $handled->last(SentStamp::class);
        if ($sent instanceof SentStamp && null === $handled->last(HandledStamp::class)) {
            $this->logger->info('Command {command} sent to {transport}', ['command' => $command, 'transport' => $sent->getSenderAlias()]);

            return $handled;
        }

        $this->logger->info('Command {command} handled', ['command' => $command]);

        return $handled;
    }
}
