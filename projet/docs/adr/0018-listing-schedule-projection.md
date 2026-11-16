# 18. A listing schedule projected from booking events

- Status: accepted
- Date: 2026-11-16

## Context

An owner wants the schedule of a listing: each booking, its slot, its status, and when it was made and cancelled. The write tables keep the slot and the status, not those dates: the calendar needs neither to check its rules. The events do: `SlotBooked` and `BookingCancelled` carry `occurredOn` since episode 7, and nobody listened to them. Adding two columns to `booking` would grow the write model for a screen. This is the third level of ADR 0014: a read model fed by events, in its own table.

## Decision

- The domain events are published for real: `DomainEventPublisher` (port of episode 9) is bound to `MessengerDomainEventPublisher`, on a third bus, `event.bus`. An event may have no listener (`allow_no_handlers`). The bus is synchronous and has no transaction of its own: a listener runs before the command ends, inside its transaction. `InMemoryDomainEventPublisher` stays for the unit tests.
- `CancelBooking` and its handler: the cancellation of episode 7 gets its use case, so that `BookingCancelled` is published. No HTTP entry point yet.
- The projection lives in `Booking`, which owns the events: table `listing_schedule_entry` (one row per booking, time zone columns, `booked_at` and `cancelled_at` nullable), written in plain SQL by `ListingScheduleProjector` (`Booking/Infrastructure/Projection/`). `whenSlotBooked` inserts a row, `whenBookingCancelled` marks it cancelled with its date. It checks no rule: it copies facts. Both methods are declared as handlers of `event.bus` in `config/services.yaml`, with no attribute.
- The table is outside the ORM mapping: `schema_filter` in `doctrine.yaml` keeps it out of the schema validation; its migration is written by hand.
- Reading: the query `ListingScheduleOf`, its handler on `query.bus`, and the read port `ListingSchedules` in `Booking/Application/Query/`, which answers `ListingSchedule` and `ListingScheduleEntry`, views with no rule. `DoctrineListingSchedules` reads the table. A read model, not a repository: it gives back no aggregate, and Deptrac keeps the domain out of the queries (ADR 0014).
- `GET /listings/{listingId}/schedule` (`ListingScheduleController`) answers 200 with the entries sorted by start, dates in ISO 8601, or 404 when the identity is not one.
- `booking:schedule:rebuild` empties the table and fills it again from `booking`, in one transaction. The write tables have no booking nor cancellation date: a rebuilt entry has them null, and the command says so.

## Alternatives

- Two date columns in `booking`: simple, but the write model grows for a screen, and the next screen asks for another column.
- A plain SQL query over the write tables (ADR 0017): enough when the tables hold the answer; here they do not.
- Keeping every event in a store and rebuilding from it: nothing is lost on a rebuild, but it is another model (episode 28).

## Consequences

- The schedule knows what the write tables forget: when Lou cancelled.
- Synchronous: a slow or failing projector slows or fails the booking itself. Episode 25 moves it out of the request, and makes it idempotent; it is not yet (an event delivered twice would fail on the primary key).
- An event saved but not delivered, or a projector not wired, and the view is wrong without an error: the unit tests of the projector stay green, a test through the bus sees it (`exemples/ep24-casse/`). Episode 26 deals with events lost between the save and the bus.
- A rebuild loses the dates only the events carried.
