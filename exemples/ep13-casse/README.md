# Épisode 13 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-13` (`git checkout ep-13`).

Il joue une erreur de limite dans la règle qu'on vient d'ajouter : `LongRentalDiscount` ne fait la remise qu'au-delà de 7 jours (`<=`), alors que la règle dit « dès 7 jours » (`<`).

```bash
git apply exemples/ep13-casse/01-s06-the-discount-skips-seven-days.patch   # la limite décalée
make qa                                                                    # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur PHPUnit, dans le projet, avec un seul échec :

- `LongRentalDiscountTest::testTakesTenPercentOffFromSevenDays`, avec `Failed asserting that 7000 is identical to 6300.`

Le test des 6 jours reste vert : seul, il ne prouve rien sur la limite. Aucun autre test ne bouge : ni `BookingPrice`, ni la règle week-end, qui n'ont pas été modifiés.

Pour réparer, retire le correctif (`git apply -R`), et tout est vert.

## English

The patch applies to the `ep-13` tag. It plays a boundary mistake in the rule just added: `LongRentalDiscount` only discounts beyond 7 days (`<=`) where the rule says "from 7 days" (`<`). `make qa` stops on PHPUnit in the project with a single failure, `LongRentalDiscountTest::testTakesTenPercentOffFromSevenDays` (`7000` instead of `6300`); the 6-day test stays green. Remove the patch with `git apply -R`.
