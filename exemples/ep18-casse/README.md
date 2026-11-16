# Épisode 18 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-18` (`git checkout ep-18`).

Il glisse une erreur dans la traduction de `DoctrineBookingCalendars::save` : le statut d'une réservation n'est écrit qu'à sa création. Une réservation déjà en base garde son ancien statut.

```bash
git apply exemples/ep18-casse/01-s06-the-translation-forgets-a-cancellation.patch   # le statut n'est écrit qu'une fois
make qa                                                                              # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur PHPUnit, dans le projet, avec un seul test en erreur :

- `DoctrineBookingCalendarsTest::testKeepsASavedCancellation` : `This slot overlaps another booking of the listing.` L'annulation a été enregistrée, mais la ligne en base dit toujours « confirmée » : le créneau reste pris.

Les 153 autres tests restent verts, dont ceux du domaine : le domaine n'a rien fait de faux. C'est le prix d'un domaine qui ignore la base : chaque champ se recopie à la main, dans les deux sens, et un champ oublié est une donnée perdue. Le contrat du dépôt est là pour le voir.

Pour réparer, retire le correctif (`git apply -R`) : le statut est recopié à chaque enregistrement.

## English

The patch applies to the `ep-18` tag. It slips a mistake into the translation of `DoctrineBookingCalendars::save`: the status of a booking is written only when the booking is created. `make qa` stops on PHPUnit in the project with a single error, `testKeepsASavedCancellation` ("This slot overlaps another booking of the listing."): the cancellation was saved, but the row still says confirmed. The other 153 tests stay green, the domain's included. That is the price of a domain that does not know its database: every field is copied by hand, both ways, and the repository contract is there to catch a forgotten one. Remove the patch with `git apply -R`.
