# Atelier DDD Symfony

*[Version française](README.md)*

Companion repository for the video series **"DDD, CQRS, SOLID and design patterns with Symfony"** (videos in French, with an English audio track).

It builds **Tooloc**, an equipment rental back end between individuals and professionals: owners list equipment, renters book it for a time slot.

## Getting started (under 5 minutes)

Requirements: **Docker**, **Git** and **make** (on Windows: use WSL). PHP and Composer run in the container, nothing else to install.

```bash
git clone https://github.com/essrap/atelier-ddd-symfony.git
cd atelier-ddd-symfony
make up        # starts the application: http://localhost:8000/health
make qa        # runs every quality gate
make worker    # since episode 25: handles the asynchronous messages (Ctrl+C to stop)
```

`make help` lists every command. On the first run, `make qa` installs the dependencies of the project and of every example.

## Quality gates (`make qa`)

From the cheapest to the most expensive, locally and in the CI:

1. `composer validate --strict` and `composer audit`
2. PHP-CS-Fixer (`@Symfony`, `@PER-CS`) — `make cs-fix` fixes the style
3. PHPStan at the maximum level, without baseline
4. Deptrac: no context imports the code of another one (only the shared kernel is common), nor Symfony, nor Doctrine
5. PHPUnit
6. Infection (mutation testing) on the project domain (`src/*/Domain`) and on the examples, minimum score of 85 %

Architecture decisions live in [`projet/docs/adr/`](projet/docs/adr/), the ubiquitous language in [`projet/docs/glossary.md`](projet/docs/glossary.md), the contexts in [`projet/docs/contexts.md`](projet/docs/contexts.md), their relationships in [`projet/docs/context-map.md`](projet/docs/context-map.md).

## Layout

- `projet/`: the full Symfony application (Symfony 7.4 LTS, PHP 8.5, PostgreSQL 18), built episode by episode.
- `exemples/`: isolated code for principles that are easier to show outside the project. Each example has its own `composer.json`.
  - `ep01-mutation/`: a throwaway rule to show unit tests and mutation testing.
  - `ep01-casse/`: the episode 1 breakages, to replay yourself, and the challenge.
  - `ep02-casse/`: the episode 2 breakage (a folder name the glossary forbids).
  - `ep03-casse/`: the episode 3 breakage (a context that imports the code of another one).
  - `ep04-casse/`: the episode 4 breakage (a value object changed in place instead of a new one).
  - `ep05-casse/`: the episode 5 breakage (an entity that loses the guard of one of its rules).
  - `ep06-casse/`: the episode 6 breakage (an aggregate that no longer guards its rule).
  - `ep07-casse/`: the episode 7 breakage (an event recorded before the rule allows it).
  - `ep08-casse/`: the episode 8 breakage (an in-memory version that keeps what was never saved).
  - `ep09-anemique/`: an anemic model, objects without rules and one service holding them all, which another service bypasses.
  - `ep09-casse/`: the episode 9 breakage (an application service that publishes before saving).
  - `ep10-casse/`: the episode 10 breakage (the payment provider renames a refusal code: only the translation fails).
  - `ep11-casse/`: the episode 11 breakage (the reviews CRUD imports another context: Deptrac refuses).
  - `ep12-srp/`: a booking controller that does everything, then the same behaviour split into one class per reason to change, under a characterization test played against both versions.
  - `ep12-casse/`: the episode 12 breakage (an extraction changes a limit: only the characterization test of the new version fails).
  - `ep13-ocp/`: a pricing `switch` that every new rule reopens; the open version lives in the project (`src/Booking/Domain/Pricing/`).
  - `ep13-casse/`: the episode 13 breakage (the long rental discount shifts its limit: a single test fails, the 7-day one).
  - `ep14-lsp/`: two repositories behind the same interface, one copies, the other clones; a contract test suite writes the promise once.
  - `ep14-casse/`: the episode 14 breakage (the contract played against the cloning repository: a single test fails, the unsaved cancellation one).
  - `ep15-isp/`: a fifteen-method repository whose clients each use one or two, then one interface per client role.
  - `ep15-casse/`: the episode 15 breakage (the export also wants to purge: PHPStan refuses a method outside its role).
  - `ep16-dip/`: a refund service tied to its database and provider, then inverted behind two ports.
  - `ep16-casse/`: the episode 16 breakage (a second implementation of a port without an explicit alias: PHPStan sees the missing service).
  - `ep17-casse/`: the episode 17 breakage (the domain imports the infrastructure: Deptrac refuses, no test moves).
  - `ep18-casse/`: the episode 18 breakage (the translation of the Doctrine repository forgets a field: a saved cancellation is lost, only the contract sees it).
  - `ep19-casse/`: the episode 19 breakage (the save query forgets the version: two bookings pass on the same slot, two tests fail, one cause).
  - `ep20-casse/`: the episode 20 breakage (a query loads the aggregate through its repository: Deptrac refuses, no test moves).
  - `ep21-casse/`: the episode 21 breakage (the handler swallows the second click: one test fails, the domain was never asked).
  - `ep22-casse/`: the episode 22 breakage (a handler forgotten in `services.yaml`: five tests fail, one cause, and the wiring test names it).
  - `ep23-casse/`: the episode 23 breakage (the search SQL includes the end of a booking: one test fails, neither PHPStan nor Deptrac reads the SQL).
  - `ep24-casse/`: the episode 24 breakage (the projector no longer hears cancellations: the schedule lies without an error, only the end-to-end test sees it).
  - `ep25-casse/`: the episode 25 breakage (the projector is no longer idempotent: a replayed event fails, two tests, one cause).

Each episode matches an `ep-NN` tag: you can pick up the series at any episode (`git checkout ep-25`).

## Status at tag `ep-25`

The episode 1 quality foundation and the episode 2 split (seven contexts in [`projet/docs/contexts.md`](projet/docs/contexts.md), three of them coded: `Listing`, `Booking`, `Rental`), plus the context map: their relationships in [`projet/docs/context-map.md`](projet/docs/context-map.md), and one Deptrac layer per context that forbids any import from one context into another. Since episode 4, the first value objects: `Money` in the shared kernel (an amount in minor units and its currency) and `Slot` in `Booking` (a time slot), with mutation testing on the project domain. Since episode 5, the first entity: `Listing`, with its typed identifier `ListingId` in the shared kernel, a named constructor, business methods instead of setters (`publish`, `withdraw`, `changeDailyPrice`) and a business exception, `ListingRuleBroken`. Since episode 6, the first aggregate: `BookingCalendar`, the bookings of one listing, which refuses any booking that overlaps another one and knows the listing only by its `ListingId`. Since episode 7, the first domain events: `SlotBooked`, `BookingCancelled` and `ListingPublished`, immutable facts named in the past tense (`DomainEvent` interface in the shared kernel). The aggregate records them after checking its rules (`RecordsEvents` trait), and the caller collects them with `releaseEvents()` to publish them once the aggregate is saved. The caller gives the time: `book`, `cancel` and `publish` take a `$now` argument. Nobody listens to these events yet. Since episode 8, the first repositories: one per aggregate, `Listings` and `BookingCalendars`, domain interfaces that find (`get`) and save (`save`) a whole aggregate, and throw `ListingNotFound` or `BookingCalendarNotFound` when it does not exist. Their first version, in memory (`InMemoryListings`, `InMemoryBookingCalendars`, in an `Infrastructure` folder), behaves like a database: it keeps only what is saved, without the events. No database is plugged in. Since episode 9, each piece of logic has its place: a rule of an object in that object; a rule that belongs to no object in a domain service, `CommissionCalculator` (`Payment` context: 10 % of the payment, rounded to the nearest cent, at least 1.00 of the same currency, a payment of 1.00 or less is refused); the steps of a use case in a thin application service, in an `Application` folder: `BookSlot` gets the calendar, books, saves it, then publishes its events through `DomainEventPublisher` (contract in the shared kernel, in-memory version `InMemoryDomainEventPublisher`); `OpenBookingCalendar` opens the calendar of a new listing and leaves an existing one untouched. Nothing calls them outside their tests yet: no controller, no subscriber, and nobody listens to the published events. Since episode 10, an anticorruption layer between `Payment` and the payment provider: the domain states its need in its own words, `DepositHolder` (hold and release a deposit, in `Money`; refusal: `DepositRefused`, with a reason of ours), and a single class, `GatewayDepositHolder`, translates both ways to the provider (decimal amounts, lowercase currency, refusal codes); an unknown code becomes `Other`. The provider is a simulator, `projet/simulator/PaymentGateway/`, that only `Payment` may use (Deptrac). Since episode 11, a context written without DDD on purpose: `Review` (reviews after a rental), a generic subdomain, as a plain CRUD: a Doctrine entity mapped with attributes and setters, a Symfony controller (`POST /reviews`, `GET /reviews?rental=…`), input validation (rating from 1 to 5) and a migration. Doctrine arrives here, limited to `Review` (Deptrac still forbids it in the other contexts), with the PostgreSQL database of `compose.yaml`, which `make qa` starts for the tests (ADR 0008). Episode 12 opens the SOLID module with an isolated example, `exemples/ep12-srp/`: the project does not change. Episode 13 opens pricing to extension: `BookingPrice` (`Booking` context) charges the daily price for each started day, then applies pricing rules, `PriceAdjustment`, in the order given: `WeekendSurcharge` (+20 % of the daily price per Saturday or Sunday) and `LongRentalDiscount` (-10 % from 7 days), rounded to the nearest cent by `Money::percent()`. A new rule is a new class; the calculation does not change (ADR 0009). Nothing calls it outside its tests yet. Episode 14 writes the promise of the repositories once: contract test suites, `tests/Contract/` (`BookingCalendarsContract`, `ListingsContract`), that the tests of every implementation extend. The contract checks what signatures do not say: what `get` gives back after `save`, and that nothing is kept without a save, not even a cancellation (ADR 0005). Episode 15 splits a fat interface in an isolated example, `exemples/ep15-isp/`: the project does not change, its repositories already have only two methods. Episode 16 binds each port to its adapter explicitly in `config/services.yaml`, and checks it with `ContainerWiringTest` against the real container. That test found the payment simulator had never been declared as a service: fixed (ADR 0010). Episode 17 has Deptrac guard the three tiers of every context: the domain imports only domain code, the application adds the domain, only the infrastructure touches Symfony, Doctrine and the provider (ADR 0011). First HTTP entry point of the core: `POST /listings/{listingId}/bookings` (`BookSlotController`, an adapter), which books a slot through `BookSlot` (201, 409 on overlap, 404, 422). Since episode 18, the core lives in the database, and its domain has not changed a line: Doctrine only sees records, data classes of the infrastructure (`ListingRecord`, `BookingCalendarRecord`, `BookingRecord`, in `Infrastructure/Doctrine/`). The repositories `DoctrineListings` and `DoctrineBookingCalendars` translate an aggregate to rows and rows to a new aggregate (Symfony's `Instantiator`), pass the episode 14 contracts against PostgreSQL, and the application uses them; the in-memory versions stay for the unit tests (ADR 0012). Episode 19 protects the calendar against two concurrent writes, without putting a version in the domain: the repository remembers the version each calendar was read at and saves only with `UPDATE … WHERE version = ?`; otherwise it refuses with `BookingCalendarChanged`, an exception of the domain. `BookSlot` then starts again once, from a fresh read; a second conflict answers 409. Two calendars opened at the same time: the primary key refuses the second, translated to `BookingCalendarAlreadyOpen`, which `OpenBookingCalendar` takes as already open (ADR 0013). Episode 20 separates writing from reading (CQRS, at the lowest level that works): in each context, `Application/Command/` for the use cases that write (`BookSlot`, `OpenBookingCalendar`), `Application/Query/` for the ones that read; Deptrac forbids a query to import the domain, so an aggregate or a repository, and a command to import a query (ADR 0014, diagram in [`projet/docs/cqrs.md`](projet/docs/cqrs.md)). Episode 21 turns every write into a command and its handler: `PublishListing` (the first use case of `Listing`), `BookSlot` and `OpenBookingCalendar` become immutable messages, their steps move to `PublishListingHandler`, `BookSlotHandler` and `OpenBookingCalendarHandler`, which return nothing and decide nothing; input validation stays in the controller, rules in the aggregates (ADR 0015). Episode 22 plugs the commands into Symfony Messenger, behind two ports, `CommandBus` and `QueryBus` (`src/Shared/Application/`): two synchronous buses, `command.bus` (logging, transaction) and `query.bus`; handlers are declared one by one in `services.yaml`, without attribute, and `ContainerWiringTest` checks that every command has one; the booking controller sends `BookSlot` through the bus (ADR 0016). Episode 23 writes the first query: `AvailableListings` (`Listing` context), the published listings free on a slot, under a daily price. Its answer, `AvailableListing`, is a view shaped for the screen, with no rule; its read port, `AvailableListingsFinder`, has one SQL query through Doctrine DBAL as adapter (`DoctrineAvailableListingsFinder`), with no entity and no aggregate, tested on PostgreSQL. The end of a booking stays excluded, as in `Slot`. `GET /listings/available?start=…&end=…&maxDailyPrice=…&currency=…` sends it through the `QueryBus` (200, 422). This query reads the tables of the `Booking` context: a coupling through the database, accepted, that episode 27 removes (ADR 0017). Episode 24 feeds a read model from the events: the domain events finally go on a bus, `event.bus` (`MessengerDomainEventPublisher`, behind the port of episode 9, synchronous); `CancelBooking` gives the cancellation its use case; `ListingScheduleProjector` (`Booking` context) listens to `SlotBooked` and `BookingCancelled` and keeps the `listing_schedule_entry` table up to date, in SQL, with what the write tables do not keep: when a booking was made, and when it was cancelled. It is read through the `ListingScheduleOf` query and the `ListingSchedules` port (`GET /listings/{listingId}/schedule`); `booking:schedule:rebuild` rebuilds it from `booking`, without those dates (ADR 0018). Episode 25 takes work out of the request: an asynchronous transport (`symfony/doctrine-messenger`, the `messenger_messages` table) receives every domain event and the `PublishListing` command, and a worker handles them (`make worker`). `POST /listings/{listingId}/publication` answers `202 Accepted`: the search shows the listing a few seconds later. Three retries (1 s, 2 s, 4 s), then the failure transport; a refusal of the domain is not retried (`RefusalsAreNotRetried`). The schedule projector becomes idempotent (`ON CONFLICT DO NOTHING`): a message may arrive twice. Booking stays synchronous (ADR 0019). The domain has not changed.

## License

[MIT](LICENSE)
