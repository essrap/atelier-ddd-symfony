<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Messenger;

use App\Shared\Infrastructure\Messenger\MessengerCommandBus;
use App\Shared\Infrastructure\Messenger\MessengerQueryBus;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Exception\NoHandlerForMessageException;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;

final class MessengerBusesTest extends TestCase
{
    public function testTheCommandBusRunsTheHandler(): void
    {
        $handled = [];
        $bus = $this->bus(static function (\stdClass $command) use (&$handled): void {
            $handled[] = $command;
        });
        $command = new \stdClass();

        new MessengerCommandBus($bus)->dispatch($command);

        self::assertSame([$command], $handled);
    }

    public function testTheCommandBusGivesBackTheExceptionOfTheHandler(): void
    {
        $refused = new \DomainException('Refused by the domain.');
        $bus = $this->bus(static function (\stdClass $command) use ($refused): never {
            throw $refused;
        });

        $this->expectExceptionObject($refused);

        new MessengerCommandBus($bus)->dispatch(new \stdClass());
    }

    public function testTheQueryBusGivesBackTheAnswer(): void
    {
        $bus = $this->bus(static fn(\stdClass $query): string => 'an answer');

        self::assertSame('an answer', new MessengerQueryBus($bus)->ask(new \stdClass()));
    }

    public function testTheQueryBusGivesBackTheExceptionOfTheHandler(): void
    {
        $refused = new \DomainException('Unknown listing.');
        $bus = $this->bus(static function (\stdClass $query) use ($refused): never {
            throw $refused;
        });

        $this->expectExceptionObject($refused);

        new MessengerQueryBus($bus)->ask(new \stdClass());
    }

    public function testAMessageWithoutHandlerIsRefused(): void
    {
        $bus = new MessageBus([new HandleMessageMiddleware(new HandlersLocator([]))]);

        $this->expectException(NoHandlerForMessageException::class);

        new MessengerCommandBus($bus)->dispatch(new \stdClass());
    }

    private function bus(callable $handler): MessageBus
    {
        return new MessageBus([new HandleMessageMiddleware(new HandlersLocator([\stdClass::class => [$handler]]))]);
    }
}
