# Épisode 17 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-17` (`git checkout ep-17`).

Il joue un raccourci : `BookingCalendar` (le domaine) reçoit une méthode `saveTo()` qui s'enregistre elle-même dans `InMemoryBookingCalendars` (l'infrastructure).

```bash
git apply exemples/ep17-casse/01-s06-the-calendar-saves-itself.patch   # le domaine importe l'infrastructure
make qa                                                                # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur Deptrac, dans le projet, avec une seule violation :

- `App\Booking\Domain\BookingCalendar must not depend on App\Booking\Infrastructure\InMemoryBookingCalendars`, couche refusée : `Infrastructure`.

Aucun test ne bouge : les 136 tests restent verts. Le code marche ; c'est sa direction qui est fausse. Seule la règle d'architecture le voit.

Pour réparer, retire le correctif (`git apply -R`) : on enregistre un agrégat par son port, `BookingCalendars`, depuis le cas d'usage.

## English

The patch applies to the `ep-17` tag. It plays a shortcut: the domain's `BookingCalendar` gets a `saveTo()` method that saves itself into `InMemoryBookingCalendars`, an infrastructure class. `make qa` stops on Deptrac with a single violation, `BookingCalendar must not depend on InMemoryBookingCalendars` (layer `Infrastructure`). All 136 tests stay green: the code works, its direction is wrong. Remove the patch with `git apply -R`.
