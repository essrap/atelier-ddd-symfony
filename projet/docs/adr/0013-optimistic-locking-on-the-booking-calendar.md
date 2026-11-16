# 13. Optimistic locking on the booking calendar, kept out of the domain

- Status: accepted
- Date: 2026-11-16

## Context

`BookingCalendar` refuses a booking that overlaps another one, but only among the bookings it holds. Two requests can read the same calendar, each add a booking on the same slot, and each save: both calendars said yes, rightly, and the listing is booked twice. The hole is between the read and the write. The domain must not learn anything about it: no version property, nothing Doctrine needs (ADR 0012).

## Decision

- Every saved calendar has a version number, in the infrastructure only: a `version` column of `booking_calendar`, mapped on `BookingCalendarRecord`, never written by Doctrine itself (`updatable: false`).
- The repository remembers the version each calendar was read at, in a `WeakMap` keyed by the calendar object: the aggregate carries nothing. On `save`, in one transaction, it runs `UPDATE booking_calendar SET version = version + 1 WHERE listing_id = ? AND version = ?`. One row changed: nobody wrote since the read, the bookings are copied and committed. No row: the save is refused with `BookingCalendarChanged`, an exception of the domain, in our words; nothing of Doctrine leaves the infrastructure.
- Why a conditional `UPDATE` written by hand rather than Doctrine's `#[Version]`: Doctrine moves a version only when the row of the calendar itself changes, and a new booking only adds a row to `booking`. The calendar row would not change, and two bookings would still pass.
- The repository forgets its records after each `get` and each `save` (`detach`, the bookings with them): the next read, a retry included, comes from the database.
- The in-memory repository numbers its versions the same way, so that the contract of episode 14 can say it once: a save on a stale calendar is refused (`testRefusesASaveOnAStaleCalendar`), saving the same calendar twice works (`testSavesTheSameCalendarAgain`).
- `BookSlot` starts again once on `BookingCalendarChanged`: read again, book again, save again. The calendar then decides with the other booking in sight: a slot taken meanwhile is refused by the rule, not by the lock. A second conflict goes back to the caller; HTTP answers `409`.
- Creating a calendar is protected by its primary key: two requests may both find no calendar and both open one. The second insert is refused by PostgreSQL; the repository translates it to `BookingCalendarAlreadyOpen`, and `OpenBookingCalendar` takes it as "already open".
- `ConcurrentBookingTest` plays two requests with two connections, steps interleaved by hand: Théo reads, Maëlle reads, Théo saves, Maëlle gets the conflict.

## Alternatives

- A version property in `BookingCalendar`, mapped by Doctrine: the usual way, but a technical field in the domain, and Doctrine would not move it for a new booking.
- Pessimistic locking (`SELECT … FOR UPDATE`): no conflict to handle, but every booking of a listing waits for the one before, and a forgotten transaction blocks the listing. Worth it when conflicts are frequent; ours are rare.
- A unique constraint on the slots in SQL: PostgreSQL can refuse overlapping ranges (an exclusion constraint), but the rule would then live twice, in SQL and in the domain, and only this one.
- Several retries with a pause: comes with asynchronous work, episode 25.

## Consequences

- Two bookings of the same listing can no longer both be saved from the same read; the first wins, the second starts again once.
- The repositories are no longer stateless: they remember versions per aggregate object. A calendar saved by one repository instance and read by another starts from the database again, which is what two requests do.
- A unique violation closes Doctrine's entity manager: after `BookingCalendarAlreadyOpen`, the request does nothing more with the database; `OpenBookingCalendar` stops there.
