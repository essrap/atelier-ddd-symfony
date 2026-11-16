# 15. Commands are messages, handlers are steps

- Status: accepted
- Date: 2026-11-16

## Context

The use cases of episodes 9 and 19 (`BookSlot`, `OpenBookingCalendar`) take their data as arguments of `__invoke`: what is asked and how it is done live in the same class. A first command arrives on the listing side, publishing a draft. Episode 22 will send commands through a bus, which needs one object per intention.

## Decision

- A command is a `final readonly` class in `Application/Command/`, named with the verb of the business in the imperative (`PublishListing`, `BookSlot`, `OpenBookingCalendar`), carrying typed data only (identities, value objects, the time given by the caller), with no method.
- Its handler is the class next to it, suffixed `Handler`, with one public method, `__invoke(TheCommand $command): void`. It finds, asks the domain, saves, publishes the released events. It holds no business rule: an aggregate refuses, the handler lets the domain exception go through. The retry of episode 19 stays in `BookSlotHandler`.
- A handler returns nothing (CQS, ADR 0014). When the caller needs an identity, it chooses it before sending the command (`BookSlotController` creates the `BookingId`).
- Input validation stays at the edge, in the HTTP adapter (JSON shape, ISO 8601 dates, a valid listing id): it answers 422. Invariants stay in the aggregates: they answer 409 through the controller. No Symfony validator on commands: it would bring Symfony attributes into `Application`, which Deptrac forbids (ADR 0011).
- In `config/services.yaml`, the command folders are excluded from the services; only the handlers are registered (`*Handler.php`). A command is a message, not a service.
- `PublishListing` has no HTTP entry point yet: its tests call it, like `OpenBookingCalendar` in episode 9.

## Alternatives

- Keeping arguments on `__invoke`: fine with one caller, but a bus (episode 22) and an asynchronous transport (episode 25) need a message object.
- One generic handler with a `switch` on the command type: every new command reopens it (ADR 0009).
- Validating commands with Symfony attributes: shorter, but Symfony in `Application`.

## Consequences

- Every write of the core has a name, a message and a handler, ready for a bus.
- `exemples/ep21-casse/` shows a handler that decides instead of the domain: one test turns red.
- One more class per use case.
