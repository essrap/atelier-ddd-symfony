# Épisode 16 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-16` (`git checkout ep-16`).

Il joue le jour où une seconde implémentation d'un port arrive (comme la version Doctrine à l'épisode 18) : il ajoute `TracingBookingCalendars`, qui implémente aussi `BookingCalendars`, et retire l'alias explicite de `config/services.yaml`.

```bash
git apply exemples/ep16-casse/01-s06-a-second-calendar-store-without-alias.patch   # deux implémentations, plus d'alias
make qa                                                                            # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur PHPStan, dans le projet, avec 4 erreurs sur une seule ligne, `tests/Functional/Shared/ContainerWiringTest.php:33`. La première cause : `Service "App\Booking\Domain\BookingCalendars" is not registered in the container.` Les trois autres en découlent (le service est inconnu, donc son type aussi).

`cache:warmup`, juste avant, passe : en `dev`, personne n'appelle encore `BookSlot`, et Symfony retire les services inutilisés sans les vérifier. Le jour où un contrôleur l'appellera, la production cassera.

Si tu lances PHPUnit quand même (`bin/phpunit`), les 8 tests qui démarrent le noyau échouent avec le message de Symfony : `Cannot autowire service "App\Booking\Application\BookSlot": argument "$calendars" of method "__construct()" references interface "App\Booking\Domain\BookingCalendars" but no such service exists. You should maybe alias this interface to one of these existing services: "App\Booking\Infrastructure\InMemoryBookingCalendars", "App\Booking\Infrastructure\TracingBookingCalendars".`

Pour réparer, retire le correctif (`git apply -R`) : l'alias explicite dit quel adaptateur branche le port.

## English

The patch applies to the `ep-16` tag. It adds a second implementation of `BookingCalendars` and removes the explicit alias. `make qa` stops on PHPStan with 4 errors on one line of `ContainerWiringTest` (`Service "App\Booking\Domain\BookingCalendars" is not registered in the container.`); `cache:warmup` passes, because nothing calls `BookSlot` yet in `dev`. Run PHPUnit anyway and the 8 tests that boot the kernel fail with Symfony's "Cannot autowire service ... You should maybe alias this interface" message. Remove the patch with `git apply -R`.
