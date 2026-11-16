# 14. CQRS, at the lowest level that works

- Status: accepted
- Date: 2026-11-16

## Context

Every use case so far writes: it loads an aggregate, asks it to change, saves it. Screens are coming that only read (free slots, a listing's schedule, a search). Answering them through the aggregates would wake up every rule to read one line, and bend the aggregates towards screens. CQS already guides the methods: a method changes something or answers something, not both. The question is how far to separate reading from writing.

## Decision

- CQS for methods: a command method returns nothing, a query method changes nothing. One known exception, on purpose: `releaseEvents()` returns the events and empties the list (a "pop").
- CQRS in three levels, each with a price; we climb only when a need asks for it:
  1. separate classes for writing and reading, same database, same tables (episode 20);
  2. read models shaped for a screen, read in plain SQL (episode 23);
  3. read models kept up to date by events, in their own tables, possibly asynchronously (episodes 24 and 25).
- In each context, `Application/Command/` holds the use cases that write (`BookSlot`, `OpenBookingCalendar`), `Application/Query/` the ones that read.
- Deptrac guards both sides (layers `Command` and `Query`): a query depends on nothing but queries, the contexts' own query classes and the shared kernel. It never imports a domain class, so neither an aggregate nor a repository. A command never imports a query: it decides through the aggregates, not through a view that may be late.
- To let queries use the shared kernel (`ListingId`, `Money`) and still forbid the domains, `src/Shared/Domain/` is no longer collected in the `Domain` tier; it keeps its own layer, `SharedKernel`.

## Alternatives

- One model for everything: simplest, and right while screens show what aggregates hold; it stops working when a screen needs another shape, or data the aggregates do not keep.
- Two databases from the start: a synchronisation to run and watch, for screens we do not have.
- CQRS with a bus and events from day one: each comes with its own episode (22, 24, 25), when a need shows.

## Consequences

- A read can no longer wake up an aggregate by accident: `exemples/ep20-casse/` shows Deptrac refusing it while every test passes.
- `Application/Query/` is empty in this episode; the first query comes in episode 23.
- The diagram of the target is in `docs/cqrs.md`.
