# Épisode 22 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-22` (`git checkout ep-22`).

Il retire deux lignes de `config/services.yaml` : la déclaration de `BookSlotHandler` sur le bus de commandes. La classe existe toujours ; Messenger ne sait plus qu'elle traite `BookSlot`.

```bash
git apply exemples/ep22-casse/01-s07-the-handler-is-not-declared.patch   # le handler n'est plus déclaré
make qa                                                                   # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur PHPUnit, dans le projet, avec cinq échecs et une seule cause :

- quatre tests de `Functional/Booking/BookSlotTest` (réserver, refuser un chevauchement, accepter le créneau d'après, 404 sans calendrier) reçoivent une erreur 500 : `No handler for message "App\Booking\Application\Command\BookSlot".` ;
- `ContainerWiringTest::testEveryCommandHasAHandlerOnTheCommandBus` dit laquelle : `App\Booking\Application\Command\BookSlot has no handler on the command bus.`

PHPStan et Deptrac restent verts : le code est juste, c'est le câblage qui manque. Les tests de `BookSlotTest` qui refusent la demande avant le bus (identifiant d'annonce invalide, dates fausses, corps qui n'est pas du JSON) restent verts.

Pour réparer, retire le correctif (`git apply -R`).

## English

The patch applies to the `ep-22` tag and removes the declaration of `BookSlotHandler` on the command bus from `config/services.yaml`. `make qa` stops on PHPUnit with five failures and one cause: four booking HTTP tests get a 500 (`No handler for message "App\Booking\Application\Command\BookSlot".`), and `ContainerWiringTest::testEveryCommandHasAHandlerOnTheCommandBus` names the command without handler. PHPStan and Deptrac stay green: the code is right, the wiring is missing. Remove the patch with `git apply -R`.
