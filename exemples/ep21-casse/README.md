# Épisode 21 — la cassure

*English below.*

Le correctif s'applique sur le tag `ep-21` (`git checkout ep-21`).

Il joue un raccourci courant contre le double clic : `PublishListingHandler` regarde lui-même le statut de l'annonce, et si elle est déjà publiée, il s'arrête sans rien dire. Le handler décide à la place de l'annonce.

```bash
git apply exemples/ep21-casse/01-s06-the-handler-ignores-the-second-click.patch   # le handler avale le second clic
make qa                                                                            # lire l'échec
```

Résultat attendu : `make qa` s'arrête sur PHPUnit, dans le projet, avec un seul échec :

- `PublishListingHandlerTest::testRefusesToPublishTwice` : `Failed asserting that exception of type "App\Listing\Domain\ListingRuleBroken" is thrown.`

Les autres tests restent verts, dont `testRefusesToPublishAWithdrawnListing` (le raccourci ne regarde que « publiée ») et `testPublishesNothingWhenTheListingRefuses`. Le second clic passe sans bruit : l'appelant croit avoir publié, et la règle de l'annonce n'a jamais été consultée.

Pour réparer, retire le correctif (`git apply -R`) : le handler enchaîne les étapes, seule `Listing::publish` décide.

## English

The patch applies to the `ep-21` tag. It plays a common shortcut against double clicks: `PublishListingHandler` checks the status itself and silently stops when the listing is already published. `make qa` stops on PHPUnit with a single failure, `PublishListingHandlerTest::testRefusesToPublishTwice`. The other tests stay green. The second click passes silently: the handler decided instead of the listing. Remove the patch with `git apply -R`.
