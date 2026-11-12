# 10. Ports declared by the domain, wired by the container

- Status: accepted
- Date: 2026-11-12

## Context

The domain declares what it needs as interfaces in its own words: `BookingCalendars`, `Listings`, `DepositHolder`, `DomainEventPublisher`. These are ports. Their implementations live in `Infrastructure` folders: these are adapters. The use cases depend on the ports only; the adapters depend on the ports, never the other way round (dependency inversion).

Until episode 15, Symfony bound each port to its adapter by itself: autowiring creates that alias while an interface has a single implementation. A second implementation (the Doctrine repositories of episode 18, a test double put in `src/` by mistake) silently removes the alias. And since nothing calls the use cases yet, `cache:warmup` does not see it: Symfony removes unused services without checking them.

The new test of the container also found that the payment provider simulator (`Simulator\PaymentGateway\Gateway`, outside `src/`) had never been declared: `GatewayDepositHolder` could not be built since episode 10.

## Decision

- `config/services.yaml` binds each port to its adapter explicitly, one line per port.
- The simulator is declared as a service.
- `tests/Functional/Shared/ContainerWiringTest` builds the use cases and the payment adapter from the real container and checks their behaviour: the use case and the port share the same adapter; the deposit adapter talks to the gateway of the container.
- `config/services_test.yaml` makes the use cases and the payment adapters public in the test environment only, because nothing calls them yet and the container would remove them.
- PHPStan reads the compiled container (`phpstan/phpstan-symfony`): a port without a service fails the analysis.

## Alternatives

- Keep autowiring's implicit alias: it works until the second implementation, then breaks far from the cause.
- Bind with `#[AsAlias]` on the adapter: the choice moves into `src/`, next to the code it chooses; one file to read (`services.yaml`) is easier to review.
- Make the services public everywhere: it opens the container to `$container->get()` in production code.

## Consequences

- Adding a second adapter is safe: the alias still says which one is plugged in, until we change that line.
- `services_test.yaml` is temporary: once controllers call the use cases (episode 17), they stay in the container on their own.
- `DepositHolder` and `Listings` have no consumer yet: their alias is declared but no test builds them through it.
