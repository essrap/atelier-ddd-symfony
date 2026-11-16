# Épisode 23 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-23` (`git checkout ep-23`).

Il change un seul caractère de la recherche SQL, dans `DoctrineAvailableListingsFinder` : `b.ends_at > :start` devient `b.ends_at >= :start`. Une réservation qui se termine pile quand le créneau cherché commence compte alors comme un chevauchement.

```bash
git apply exemples/ep23-casse/01-s06-the-end-is-included.patch   # la fin de la réservation devient incluse
make qa                                                           # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur PHPUnit, dans le projet, avec un seul échec : `Integration/Listing/DoctrineAvailableListingsFinderTest::testTheSlotRightAfterABookingIsFree`. Le taille-haie, rendu à 10 h, n'est plus proposé pour un créneau qui commence à 10 h.

Les autres tests restent verts, dont `testTheSlotRightBeforeABookingIsFree` : l'autre bord du créneau n'a pas changé. PHPStan et Deptrac restent verts aussi : ils ne lisent pas le SQL d'une chaîne. C'est la même frontière qu'à l'épisode 6, dans `Slot::overlaps` : la fin est exclue. La requête doit la redire, et seul un test sur la vraie base le vérifie.

Pour réparer, retire le correctif (`git apply -R`).

## English

The patch applies to the `ep-23` tag and changes one character of the search SQL in `DoctrineAvailableListingsFinder`: `b.ends_at > :start` becomes `b.ends_at >= :start`, so a booking that ends exactly when the searched slot starts counts as an overlap. `make qa` stops on PHPUnit with one failure, `DoctrineAvailableListingsFinderTest::testTheSlotRightAfterABookingIsFree`; the other tests, PHPStan and Deptrac stay green, since they cannot read SQL in a string. It is the boundary of `Slot::overlaps` from episode 6: the end is excluded. Remove the patch with `git apply -R`.
