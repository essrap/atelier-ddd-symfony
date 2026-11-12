# 9. Pricing open to new adjustments

- Status: accepted
- Date: 2026-11-12

## Context

The price of a booking starts simple: the daily price for each started day. Then finance asks for rules: +20 % of the daily price for each Saturday or Sunday, then -10 % from 7 days, and more are coming. Written as a `switch` or a chain of `if`, every new rule reopens a calculation that already works, and its tests (`exemples/ep13-ocp/`).

What changes from one request to the next is a rule that adjusts a price. What never changes is the base price and the way rules are applied.

## Decision

- `PriceAdjustment` (`src/Booking/Domain/Pricing/`) is the point of variation: `adjust(Money $price, Slot $slot, Money $dailyPrice): Money`.
- `BookingPrice` charges the daily price for each started day (`Slot::days()`: 24 h and 1 second make two days), then applies the adjustments it was given, in that order. It does not change when a rule is added.
- Order is the caller's choice and it matters: a discount given after a surcharge also discounts the surcharge. A test pins it.
- First rules: `WeekendSurcharge` (+20 % of the daily price per day starting on a Saturday or Sunday) and `LongRentalDiscount` (-10 % of the whole price from 7 days).
- Rounding: to the nearest cent, half up, in one place, `Money::percent()`. It is tested on both sides of the half.
- The pricing lives in `Booking`: the daily price of the listing is passed as an argument, so `Booking` never imports `Listing` (Deptrac).
- Nothing wires `BookingPrice` in the container yet: only its tests use it.

## Alternatives

- A `switch` on a rule name: rules cannot combine, and each new one modifies the calculation.
- A single strategy chosen per booking: same limit, one rule at a time.
- Rules ordered by priority and found by the container (tagged services): useful once rules are many and come from configuration, not with two.

## Consequences

- A new rule is a new class and its test; `BookingPrice` and the other rules stay closed.
- The caller must give the rules in the right order; nothing checks it but tests.
- With a single rule and no other announced, this design would cost more than a plain calculation.
