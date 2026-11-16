# 12. Doctrine maps records of the infrastructure, never the domain

- Status: accepted
- Date: 2026-11-16

## Context

The repositories of episode 8 keep the aggregates in memory: a restart loses every listing and every booking. The core needs a database, but its domain must not depend on Doctrine in any way (ADR 0011). Mapping the domain classes themselves, with attributes or in XML, is not enough: Doctrine then builds and tracks the domain objects, and it sets conditions on them. Tried first, it required a `Collection` instead of the array of bookings of `BookingCalendar` (Doctrine puts its own `PersistentCollection` there: `Cannot assign Doctrine\ORM\PersistentCollection to property … of type array`), and identities that convert to strings (its identity map files objects under that string: `Object of class App\Shared\Domain\ListingId could not be converted to string`).

## Decision

- Doctrine maps only records, classes of the infrastructure, next to their repository: `ListingRecord` in `src/Listing/Infrastructure/Doctrine/`, `BookingCalendarRecord` and `BookingRecord` in `src/Booking/Infrastructure/Doctrine/`. They are plain data, without rules, with string identities, mapped with attributes: they belong to the infrastructure, so the attributes do too.
- The repositories, `DoctrineListings` and `DoctrineBookingCalendars`, translate both ways. `save` reads the aggregate and copies every field into its records, then flushes. `get` reads the records and rebuilds a new aggregate with `Instantiator` (`symfony/var-exporter`): it sets the properties without calling the named constructor, so that no rule runs again and no event is recorded. The calendar keeps its bookings private: the repository reads them by reflection, in one method.
- The domain does not change: no import, no interface, no method added for the database. `git diff --stat ep-17 ep-18 -- projet/src/Booking/Domain projet/src/Listing/Domain projet/src/Shared/Domain` prints nothing.
- The tables: `listing`; `booking_calendar`, and `booking` with a foreign key to its calendar (`listing_id`). The start and end of a slot are `datetimetz_immutable` columns: a column without time zone keeps the hour and loses the offset, and a booking ending at 10:00+01:00 would come back ending at 11:00+01:00.
- The repository tests extend the contracts of episode 14 and run against PostgreSQL. The contract gets two cases a translation can miss: a saved cancellation is kept (`testKeepsASavedCancellation`), and so is the time zone of a slot (`testKeepsTheTimeZoneOfASlot`).
- `config/services.yaml` binds both ports to Doctrine. The in-memory versions stay, for the unit tests.

## Alternatives

- Mapping the domain classes in XML, outside the domain folder: no Doctrine import in the domain, but Doctrine's conditions remain (a `Collection`, `Stringable` identities), and its identity map hands back an object already loaded with its unsaved changes, so the repository has to detach it before every read.
- Mapping attributes in the domain: shorter, and the same conditions, plus Doctrine imported by every entity.
- SQL by hand with Doctrine DBAL, without records: one class fewer per table, but every query written and kept by hand.
- A named constructor in the domain to rebuild an aggregate (`reconstitute`): no reflection, but a public way to build an aggregate without its rules, added for the database only.

## Consequences

- The aggregates survive a restart, and the domain still knows nothing of its storage.
- The identity map no longer leaks into the domain: every `get` returns a new aggregate, so a change is never kept until it is saved.
- The price: every field is copied by hand, both ways. A forgotten field is lost data that no type checks; the contract catches it, as `exemples/ep18-casse/` shows. A new field of an aggregate means a new column, a new record field and two lines of translation.
- Two requests can still book the same slot at the same time: optimistic locking comes in episode 19.
