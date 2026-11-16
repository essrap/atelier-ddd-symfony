<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Messenger;

use App\Shared\Infrastructure\Messenger\LogCommands;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;
use Symfony\Component\Messenger\Middleware\SendMessageMiddleware;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Messenger\Transport\Sender\SendersLocator;

final class LogCommandsTest extends TestCase
{
    public function testWritesALineForAHandledCommand(): void
    {
        $logger = $this->logger();
        $bus = $this->bus($logger, static function (\stdClass $command): void {});

        $bus->dispatch(new \stdClass());

        self::assertSame(['Command stdClass handled'], $logger->lines);
    }

    public function testWritesALineForARefusedCommandAndLetsTheFailureGo(): void
    {
        $logger = $this->logger();
        $bus = $this->bus($logger, static function (\stdClass $command): never {
            throw new \DomainException('Slot taken.');
        });

        try {
            $bus->dispatch(new \stdClass());
            self::fail('The failure should have gone through.');
        } catch (\Throwable) {
        }

        self::assertCount(1, $logger->lines);
        self::assertStringStartsWith('Command stdClass refused: ', $logger->lines[0]);
        self::assertStringContainsString('Slot taken.', $logger->lines[0]);
    }

    public function testWritesALineForACommandSentToATransport(): void
    {
        $logger = $this->logger();
        $transport = new InMemoryTransport();
        $bus = new MessageBus([
            new LogCommands($logger),
            new SendMessageMiddleware(new SendersLocator([\stdClass::class => ['async']], new ServiceLocator(['async' => static fn(): InMemoryTransport => $transport]))),
            new HandleMessageMiddleware(new HandlersLocator([\stdClass::class => [static function (\stdClass $command): void {}]])),
        ]);

        $bus->dispatch(new \stdClass());

        self::assertSame(['Command stdClass sent to async'], $logger->lines);
        self::assertCount(1, $transport->getSent());
    }

    private function bus(AbstractLogger $logger, callable $handler): MessageBus
    {
        return new MessageBus([
            new LogCommands($logger),
            new HandleMessageMiddleware(new HandlersLocator([\stdClass::class => [$handler]])),
        ]);
    }

    /**
     * @return AbstractLogger&object{lines: list<string>}
     */
    private function logger(): AbstractLogger
    {
        return new class extends AbstractLogger {
            /** @var list<string> */
            public array $lines = [];

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $replace = [];
                foreach ($context as $key => $value) {
                    $replace['{' . $key . '}'] = \is_scalar($value) ? (string) $value : '';
                }
                $this->lines[] = strtr((string) $message, $replace);
            }
        };
    }
}
