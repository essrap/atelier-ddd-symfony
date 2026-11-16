# Épisode 19 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-19` (`git checkout ep-19`).

Il retire deux mots de la requête qui enregistre un calendrier : `AND version = ?`. Le dépôt fait toujours monter la version, mais ne vérifie plus que personne n'a écrit depuis sa lecture.

```bash
git apply exemples/ep19-casse/01-s06-the-update-forgets-the-version.patch   # UPDATE … WHERE listing_id = ?, sans la version
make qa                                                                      # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur PHPUnit, dans le projet, avec deux échecs et une seule cause :

- `ConcurrentBookingTest::testTheSecondWriterGetsAConflict` : `Failed asserting that exception of type "App\Booking\Domain\BookingCalendarChanged" is thrown.` Théo et Maëlle ont lu le même calendrier ; les deux enregistrements passent, et la bétonnière est réservée deux fois le même week-end.
- `DoctrineBookingCalendarsTest::testRefusesASaveOnAStaleCalendar`, le même message : le contrat de l'épisode 14, joué contre la base, voit la même chose avec un seul dépôt.

Les 163 autres tests restent verts, dont le même test du contrat joué contre la version en mémoire : elle ne passe pas par cette requête. Le domaine n'a rien fait de faux non plus : chaque calendrier, seul, a bien vérifié sa règle. Le trou est entre la lecture et l'écriture, et seule la condition sur la version le ferme.

Pour réparer, retire le correctif (`git apply -R`).

## English

The patch applies to the `ep-19` tag. It removes `AND version = ?` from the query that saves a calendar: the version still moves on, but nothing checks that nobody wrote since the read. `make qa` stops on PHPUnit in the project with two failures and one cause: `ConcurrentBookingTest::testTheSecondWriterGetsAConflict` (both saves go through, the mixer is booked twice for the same weekend) and `DoctrineBookingCalendarsTest::testRefusesASaveOnAStaleCalendar`. The other 163 tests stay green, including the same contract test against the in-memory version, which does not run this query. Remove the patch with `git apply -R`.
