# Épisode 15 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-15` (`git checkout ep-15`).

Il joue un besoin qui n'appartient pas au rôle : après l'export du mois, `after/MonthlyExport` veut aussi purger les vieilles réservations (`purgeOlderThan`).

```bash
git apply exemples/ep15-casse/01-s06-the-export-purges-old-bookings.patch   # l'export qui purge
make qa                                                                    # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur PHPStan, dans l'exemple `ep15-isp`, avec une seule erreur :

- `after/MonthlyExport.php`, ligne 16 : `Call to an undefined method Example\Ep15Isp\After\BookingExporter::purgeOlderThan().`

La même ligne dans `before/MonthlyExport.php` passe PHPStan sans un mot : la grosse interface a déjà `purgeOlderThan`. On ne le voit qu'à l'exécution, quand le faux lève `LogicException: Not used.` L'interface de rôle refuse la demande au moment où on l'écrit : purger n'est pas exporter.

Pour réparer, retire le correctif (`git apply -R`), et tout est vert.

## English

The patch applies to the `ep-15` tag. After the monthly export, `after/MonthlyExport` also tries to purge old bookings (`purgeOlderThan`). `make qa` stops on PHPStan in the `ep15-isp` example with a single error: `Call to an undefined method ...\BookingExporter::purgeOlderThan()`. The same line in `before/MonthlyExport.php` passes PHPStan: the fat interface already has the method, and only the fake fails at run time. Remove the patch with `git apply -R`.
