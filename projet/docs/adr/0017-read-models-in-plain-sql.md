# 17. Read models in plain SQL

- Status: accepted
- Date: 2026-11-16

## Context

The search screen asks which published listings are free on a slot, at a daily price or less. Answering it through the write side means loading every listing, then every booking calendar, to keep a few: hundreds of aggregates woken up to read three lines. The aggregates exist to check rules on a write; a read checks none. ADR 0014 gave the queries their folder, and ADR 0016 a bus waiting for its first one.

## Decision

- The question is a query, `AvailableListings` (start, end, maximum daily price as `Money`), in `Listing/Application/Query/`: the search is about listings. Its answer is a list of `AvailableListing`, a `final readonly` view shaped for the screen (identity as a string, title, daily price), with no rule and no method, sorted by daily price, then title.
- Its handler, `AvailableListingsHandler`, asks a read port, `AvailableListingsFinder`, next to the query. The domain knows nothing of it; Deptrac keeps aggregates and repositories out of the queries (ADR 0014).
- The adapter, `DoctrineAvailableListingsFinder`, is one SQL query through Doctrine DBAL: no entity, no record, no aggregate. A listing is available when it is published, priced in the currency asked at or under the maximum, has an open booking calendar (a listing without one cannot be booked), and no booking that is not cancelled overlaps the slot: `starts_at < :end AND ends_at > :start`. The end is excluded, the same boundary as `Slot::overlaps` (episode 6), written a second time, in SQL.
- The query is tested on PostgreSQL, with data written by the write side (aggregates and repositories), so it reads what the application saves.
- `GET /listings/available?start=…&end=…&maxDailyPrice=…&currency=…` (`AvailableListingsController`) sends the query through the `QueryBus` and answers 200 with the list, or 422 when the input is malformed.
- In `config/services.yaml`, the query folders are excluded from the services, like the command folders; the handler is declared on `query.bus`, the read port bound to its adapter. `ContainerWiringTest` checks that every query with a handler is on the query bus.
- Deptrac: every query is also in the `Application` layer, so the `Query` rule now names `Application`, or a query could not use its own answer and port. Commands and domain stay forbidden to a query.

## Alternatives

- Loading aggregates and filtering in PHP: correct, but slow, and it wakes up rules nobody asked for.
- A Doctrine repository method on `ListingRecord` or DQL: still entities, and the answer would not have the shape of the screen.
- A table fed by events: answers questions the write tables cannot (episode 24), but more moving parts than this search needs.

## Consequences

- One query, one call to the database, whatever the number of listings.
- The search reads `booking` and `booking_calendar`, tables of the `Booking` context, from `Listing`: a coupling through the database. Deptrac cannot see it (SQL in a string). It is accepted for now; episode 27 removes it with integration events.
- The overlap rule exists twice, in `Slot` and in the SQL. Only a test on the real database checks that they agree (`exemples/ep23-casse/`).
