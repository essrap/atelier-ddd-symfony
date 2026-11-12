# Épisode 14 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-14` (`git checkout ep-14`).

Il ajoute un seul fichier : `CloningBookingCalendarsContractTest`, qui fait jouer le contrat `BookingCalendarsContract` au dépôt qui utilise `clone`.

```bash
git apply exemples/ep14-casse/01-s06-the-contract-plays-the-cloning-repository.patch   # le contrat contre le dépôt qui clone
make qa                                                                                # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur PHPUnit, dans l'exemple `ep14-lsp`, avec un seul échec :

- `CloningBookingCalendarsContractTest::testACancellationIsNotKeptUntilSaved`, avec `A cancellation was kept without a save.` puis `Failed asserting that false is true.`

Les quatre autres tests du contrat restent verts, dont `testANewBookingIsNotKeptUntilSaved` : `clone` copie le tableau des réservations, alors une réservation ajoutée reste dehors. Mais les objets `Booking` sont partagés, et une annulation les modifie. Sans le test de l'annulation, ce dépôt passait pour bon.

Pour réparer, retire le correctif (`git apply -R`), et tout est vert.

## English

The patch applies to the `ep-14` tag and adds a single file, `CloningBookingCalendarsContractTest`, which plays the contract against the repository that uses `clone`. `make qa` stops on PHPUnit in the `ep14-lsp` example with a single failure, `testACancellationIsNotKeptUntilSaved` ("A cancellation was kept without a save."). The other four contract tests stay green: `clone` copies the array of bookings, but shares the `Booking` objects, and a cancellation changes them. Remove the patch with `git apply -R`.
