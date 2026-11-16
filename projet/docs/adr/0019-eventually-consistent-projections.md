# 19. Eventually consistent projections

- Status: accepted
- Date: 2026-11-16

## Context

Since ADR 0018 the schedule projector runs inside the request that booked: a slow or failing projector slows or fails the booking itself. Publishing a listing has the same shape: the owner does not need the result before the answer. The renter who books does: is the slot theirs? Some work must leave the request, and the API must say it is not done yet.

## Decision

- Transport: `symfony/doctrine-messenger`, a table of the database as a queue (`messenger_messages`, created by a migration, `auto_setup=0`). The worker is `bin/console messenger:consume async` (`make worker`).
- Routing: every `DomainEvent` goes to `async`, so the projectors run in the worker; `PublishListing` too. `BookSlot`, `CancelBooking` and `OpenBookingCalendar` stay synchronous.
- `POST /listings/{listingId}/publication` (`PublishListingController`) sends `PublishListing` and answers `202 Accepted`: accepted, not done; nothing is published yet, so not 201. The search shows the listing once the worker has run. There is no listing resource to point a `Location` to yet.
- Retries: three, 1 s, 2 s, then 4 s later (`MultiplierRetryStrategy`), then the `failed` transport (`messenger:failed:show`, `messenger:failed:retry`). `RefusalsAreNotRetried` wraps the strategy: when every failure is a `\DomainException`, the domain refused and will refuse again, so the message goes to `failed` at once. A second click on publish therefore ends there, logged; it can no longer answer 409. A conflict such as `BookingCalendarChanged` is also a `\DomainException`: if a booking ever became asynchronous, it would need its own rule.
- `LogCommands` writes "sent to async" for a command that leaves for the worker, "handled" only when it is handled.
- Idempotence: Messenger delivers at least once, so maybe twice. `ListingScheduleProjector` inserts with `ON CONFLICT (booking_id) DO NOTHING`: the same `SlotBooked` twice leaves one row, and a `SlotBooked` replayed after its `BookingCancelled` does not bring the booking back (which `DO UPDATE` would). The cancellation is an `UPDATE` to the same values: already idempotent.
- Tests run the real worker on the real transport (`tests/Functional/RunsTheWorker.php`: the worker of `messenger:consume`, stopped once the queue is empty). A test that reads a view runs the worker first; one test shows the view is late until it does.

## Alternatives

- Everything synchronous: simple, but a projector slows down every booking.
- Redis or RabbitMQ: a service more to run for the series; the Doctrine transport is enough here.
- Retrying every failure: a refusal of the domain would be tried four times for the same answer.

## Consequences

- The read models are eventually consistent: a few seconds late, and the API says it (202).
- A worker must run, in development (`make worker`) as in production.
- The order of the events is not guaranteed after a retry: a `BookingCancelled` handled before its `SlotBooked` would leave the booking confirmed. Out of scope for now.
- The events are written to `messenger_messages` by the same database connection, inside the transaction of the command: with this transport, an event leaves if and only if the booking is saved. Episode 26 makes that guarantee independent of the transport.
- `exemples/ep25-casse/` removes the idempotence: two tests fail, one cause.
