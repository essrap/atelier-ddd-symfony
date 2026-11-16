# 16. Messenger buses behind ports

- Status: accepted
- Date: 2026-11-16

## Context

Since episode 21 every write is a command with its handler, but each caller runs its handler by hand: the controller builds it, opens nothing around it, logs nothing. Every new entry point would copy the same plumbing, and one would forget the transaction. Symfony Messenger provides buses and middlewares; it must not enter the application or the domain (ADR 0011).

## Decision

- Two ports in `src/Shared/Application/`: `CommandBus::dispatch(object $command): void` and `QueryBus::ask(object $query): mixed`. The application and the adapters that send commands depend on them only.
- Two adapters in `src/Shared/Infrastructure/Messenger/`: `MessengerCommandBus` on `command.bus`, `MessengerQueryBus` on `query.bus` (one handler per query, its answer given back). Both unwrap `HandlerFailedException`: the caller gets the exception of the domain as it was thrown, so the controller still answers 409 for a slot taken.
- Two buses in `config/packages/messenger.yaml`, synchronous for now. `command.bus` runs two middlewares: `LogCommands` (one log line per command handled or refused) and `doctrine_transaction`. The repository of episode 19 keeps its own transaction, which becomes a nested one (a savepoint). `query.bus` has no middleware of ours (Messenger keeps its default ones): a query writes nothing, so it needs neither a transaction nor a log line.
- No `validation` middleware: it would need Symfony constraints on every message, and would duplicate the check of the input, already done at the edge (ADR 0015).
- No retry middleware: the retry of episode 19 stays in `BookSlotHandler`, where it reads the calendar again; a middleware would replay every command, while only the booking knows when to try again, and how many times.
- Handlers carry no attribute. Each one is declared in `config/services.yaml` with the tag `messenger.message_handler` and its bus; Messenger reads the command it handles from the type of the argument of `__invoke`. `ContainerWiringTest` checks that every class of the `Application/Command` folders has a handler on the command bus.
- `BookSlotController` sends `BookSlot` through the `CommandBus`. The functional tests send `OpenBookingCalendar` the same way.

## Alternatives

- `#[AsMessageHandler]` on the handlers: shorter, but Symfony in `Application`.
- Injecting `MessageBusInterface` everywhere: Messenger becomes a dependency of every caller, and its exceptions wrap ours.
- One bus for commands and queries: a query would run inside a transaction it does not need, and a command could be asked for an answer.

## Consequences

- One place for what runs around every command; a new entry point sends a message and nothing else.
- A handler forgotten in `services.yaml` fails at the first message, and `ContainerWiringTest` names it (`exemples/ep22-casse/`).
- The query bus has no query yet: episode 23 brings the first one.
- Known limit: the repository of episode 19 flushes inside the transaction opened by `doctrine_transaction`. When that flush fails (two requests opening the same calendar at once), Doctrine closes the entity manager, and what runs after it in the same process fails with `EntityManagerClosed`. A later episode fixes the code.
