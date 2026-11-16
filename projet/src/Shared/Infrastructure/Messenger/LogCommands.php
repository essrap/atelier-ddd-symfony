<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messenger;

use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;

/**
 * Writes one line per command handled, and one per command refused: written once, for every command.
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

        $this->logger->info('Command {command} handled', ['command' => $command]);

        return $handled;
    }
}
