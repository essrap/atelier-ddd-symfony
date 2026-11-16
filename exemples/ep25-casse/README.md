# Épisode 25 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-25` (`git checkout ep-25`).

Il retire une ligne du projecteur du planning, `ListingScheduleProjector` : `ON CONFLICT (booking_id) DO NOTHING`. L'insertion redevient un `INSERT` simple, qui marche la première fois.

```bash
git apply exemples/ep25-casse/01-s06-the-projector-inserts-twice.patch   # le projecteur n'est plus idempotent
make qa                                                                   # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur PHPUnit, dans le projet, avec deux erreurs et une seule cause, dans `Integration/Booking/ListingScheduleProjectorTest` : `testTheSameEventTwiceChangesNothing` et `testABookingReplayedAfterItsCancellationStaysCancelled`. Les deux rejouent `SlotBooked`, et PostgreSQL refuse la seconde ligne : `UniqueConstraintViolationException` sur la clé `booking_id`.

Tous les autres tests restent verts, y compris de bout en bout : un événement livré une seule fois passe toujours. Mais le worker livre un message **au moins une fois** : s'il tombe après le projecteur et avant d'acquitter le message, il le rejoue. Sans idempotence, ce rejeu échoue, recommence trois fois, puis finit dans la file des échecs.

Pour réparer, retire le correctif (`git apply -R`).

## English

The patch applies to the `ep-25` tag and removes `ON CONFLICT (booking_id) DO NOTHING` from `ListingScheduleProjector`: the insert works the first time only. `make qa` stops on PHPUnit with two errors and one cause in `ListingScheduleProjectorTest`, `testTheSameEventTwiceChangesNothing` and `testABookingReplayedAfterItsCancellationStaysCancelled`: both replay `SlotBooked`, and PostgreSQL refuses the second row (`UniqueConstraintViolationException`). Every other test stays green, end to end included: an event delivered once still works. But the worker delivers a message at least once, so a replay would fail, be retried three times, and end in the failure transport. Remove the patch with `git apply -R`.
