# 11. Hexagonal layers checked by Deptrac

- Status: accepted
- Date: 2026-11-12

## Context

Since episodes 8 to 10, each context of the core sorts its code into three folders: `Domain` (the model and its ports), `Application` (the use cases) and `Infrastructure` (the adapters: in-memory repositories, the payment provider translation). Nothing checked it: a folder is a convention, an import is a dependency. And a first HTTP entry point arrives: booking a slot.

## Decision

- Every class of `src/` belongs to two Deptrac layers: its context (episode 3) and its tier. The tiers are collected by path: `src/*/Domain/`, `src/*/Application/`, `src/*/Infrastructure/`. A dependency must be allowed by both.
- Tier rules: the domain uses nothing but domain code; the application adds the domain; only the infrastructure may use Symfony, Doctrine and the payment provider. Context rules keep forbidding one context to import another; they now allow the framework, because the tier decides where.
- With two layers per class, Deptrac no longer allows a layer to use itself by default: each rule names itself.
- `Review` keeps its flat CRUD layout and no tier (ADR 0008). `Shared/Infrastructure` belongs to the infrastructure tier.
- The first controller is an adapter: `Booking/Infrastructure/Http/BookSlotController`, `POST /listings/{listingId}/bookings` with a JSON `start` and `end` (ISO 8601 with offset). It answers `201` with the new booking id (a UUID v7, `symfony/uid`), `409` when the slot overlaps another booking, `404` when the listing has no calendar or is not a listing id, `422` when the body is not a valid slot. It reads the clock at the edge and hands `$now` to the use case.

## Alternatives

- One layer per context and tier (`BookingDomain`, `BookingApplication`…): explicit, but 21 layers for 7 contexts, and the same rule copied seven times.
- Tier layers only: a context could import another one's domain again.
- Folders without a check: the first shortcut goes unnoticed, as `exemples/ep17-casse/` shows (no test fails).

## Consequences

- An import in the wrong direction fails `make qa`, even when every test passes.
- Adding a context means adding it to the tier rules.
- The use case `BookSlot` now has a caller; `OpenBookingCalendar` does not yet, so `config/services_test.yaml` still keeps it in the test container.
