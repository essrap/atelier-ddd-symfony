# Épisode 12 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-12` (`git checkout ep-12`).

Il joue une extraction ratée : en sortant la validation du contrôleur, `BookingRequestValidator` refuse les durées de 30 jours ou plus (`>=`), alors que le contrôleur d'origine acceptait 30 jours pile (`>`).

```bash
git apply exemples/ep12-casse/01-s06-the-validator-refuses-thirty-days.patch   # l'extraction ratée
make qa                                                                        # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur PHPUnit, dans l'exemple `ep12-srp`, avec un seul échec :

- `AfterBookingControllerTest::testAcceptsThirtyDaysExactly`, avec `Failed asserting that 422 is identical to 201.`

Le même cas reste vert contre le contrôleur d'origine (`BeforeBookingControllerTest`) : c'est le test de caractérisation qui a vu que le découpage changeait le comportement. Il ne dit pas si 30 jours est la bonne règle, seulement que ce n'est plus la même.

Pour réparer, retire le correctif (`git apply -R`), et tout est vert.

## English

The patch applies to the `ep-12` tag. It plays a botched extraction: `BookingRequestValidator` refuses 30 days or more (`>=`) where the original controller accepted exactly 30 days (`>`). `make qa` stops on PHPUnit in the `ep12-srp` example with a single failure, `AfterBookingControllerTest::testAcceptsThirtyDaysExactly` (`422` instead of `201`); the same case stays green against the original controller. Remove the patch with `git apply -R`.
