# Épisode 24 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-24` (`git checkout ep-24`).

Il retire une ligne de `config/services.yaml` : le projecteur du planning n'écoute plus `BookingCancelled` sur le bus d'événements. La méthode `whenBookingCancelled` existe toujours ; personne ne l'appelle.

```bash
git apply exemples/ep24-casse/01-s07-the-cancellation-is-not-heard.patch   # le projecteur n'entend plus les annulations
make qa                                                                     # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur PHPUnit, dans le projet, avec un seul échec : `Functional/Booking/ListingScheduleTest::testShowsWhenABookingWasCancelled`. La réservation est bien annulée dans la table `booking`, mais le planning la montre toujours « confirmée », sans date d'annulation : la vue ment, sans erreur.

Les tests du projecteur (`Integration/Booking/ListingScheduleProjectorTest`) restent verts : ils appellent ses méthodes directement, et elles marchent. Seul le test de bout en bout, qui passe par le bus comme l'application, voit qu'elle n'est pas branchée. PHPStan et Deptrac restent verts aussi. Sur le bus d'événements, un événement sans écouteur n'est pas une erreur (`allow_no_handlers`) : Messenger ne dit rien.

Pour réparer, retire le correctif (`git apply -R`).

## English

The patch applies to the `ep-24` tag and removes one line from `config/services.yaml`: the schedule projector no longer listens to `BookingCancelled` on the event bus. `make qa` stops on PHPUnit with one failure, `ListingScheduleTest::testShowsWhenABookingWasCancelled`: the booking is cancelled in the `booking` table, but the schedule still shows it confirmed, with no cancellation date. The projector tests stay green, since they call its methods directly; only the end-to-end test, going through the bus like the application, sees it is not wired. PHPStan and Deptrac stay green, and Messenger says nothing: on the event bus an event without listener is not an error. Remove the patch with `git apply -R`.
