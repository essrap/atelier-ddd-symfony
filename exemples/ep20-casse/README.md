# Épisode 20 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-20` (`git checkout ep-20`).

Il ajoute un seul fichier : `FreeSlotsOfListing`, une requête rangée dans `Booking/Application/Query/`, qui répond « ce créneau est-il libre ? » en chargeant le calendrier entier par le dépôt `BookingCalendars`.

```bash
git apply exemples/ep20-casse/01-s06-a-query-loads-the-aggregate.patch   # une requête qui réveille l'agrégat
make qa                                                                   # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur Deptrac, dans le projet, avec une seule violation :

- `App\Booking\Application\Query\FreeSlotsOfListing must not depend on App\Booking\Domain\BookingCalendars`, couche refusée : `Domain`.

`ListingId`, lui, passe : il vient du noyau partagé, permis aux requêtes. PHPStan est vert, et les 165 tests aussi quand on les lance seuls (`vendor/bin/phpunit`) : le code compile et ne casse rien, c'est sa place qui est fausse. Il ne sait d'ailleurs même pas répondre : l'agrégat ne montre rien, il décide. Une requête lit son propre modèle ; elle ne charge ni un agrégat ni un dépôt.

Pour réparer, retire le correctif (`git apply -R`) : la vraie requête arrive à l'épisode 23, avec son modèle de lecture.

## English

The patch applies to the `ep-20` tag and adds a single file, `FreeSlotsOfListing`, a query in `Booking/Application/Query/` that answers "is this slot free?" by loading the whole calendar through the `BookingCalendars` repository. `make qa` stops on Deptrac with a single violation, `FreeSlotsOfListing must not depend on BookingCalendars` (layer `Domain`). `ListingId` is allowed: it comes from the shared kernel. PHPStan and all 165 tests stay green when run on their own (`vendor/bin/phpunit`): the code compiles and breaks nothing, its place is wrong. It cannot even answer: the aggregate shows nothing, it decides. Remove the patch with `git apply -R`.
