<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Messenger;

use App\Shared\Domain\DomainEvent;
use App\Shared\Infrastructure\Messenger\MessengerCommandBus;
use App\Shared\Infrastructure\Messenger\MessengerDomainEventPublisher;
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

    public function testThePublisherSendsEachEventToItsListeners(): void
    {
        $heard = [];
        $bus = new MessageBus([new HandleMessageMiddleware(new HandlersLocator([DomainEvent::class => [
            static function (DomainEvent $event) use (&$heard): void {
                $heard[] = $event;
            },
        ]]))]);
        $first = $this->event();
        $second = $this->event();

        new MessengerDomainEventPublisher($bus)->publish($first, $second);

        self::assertSame([$first, $second], $heard);
    }

    public function testAnEventWithoutListenerIsNotAnError(): void
    {
        $bus = new MessageBus([new HandleMessageMiddleware(new HandlersLocator([]), allowNoHandlers: true)]);

        new MessengerDomainEventPublisher($bus)->publish($this->event());

        $this->expectNotToPerformAssertions();
    }

    public function testThePublisherGivesBackTheExceptionOfAListener(): void
    {
        $failed = new \RuntimeException('The projection is down.');
        $bus = new MessageBus([new HandleMessageMiddleware(new HandlersLocator([DomainEvent::class => [
            static function (DomainEvent $event) use ($failed): never {
                throw $failed;
            },
        ]]))]);

        $this->expectExceptionObject($failed);

        new MessengerDomainEventPublisher($bus)->publish($this->event());
    }

    private function event(): DomainEvent
    {
        return new readonly class (new \DateTimeImmutable('2026-12-01T09:00:00+01:00')) implements DomainEvent {
            public function __construct(public \DateTimeImmutable $occurredOn) {}
        };
    }

    private function bus(callable $handler): MessageBus
    {
        return new MessageBus([new HandleMessageMiddleware(new HandlersLocator([\stdClass::class => [$handler]]))]);
    }
}
