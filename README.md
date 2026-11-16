# Atelier DDD Symfony

*[English version](README.en.md)*

Dépôt d'accompagnement de la série vidéo **« DDD, CQRS, SOLID et design patterns avec Symfony »**.

On y construit **Tooloc**, un back-end de location de matériel entre particuliers et professionnels : des loueurs publient du matériel, des locataires le réservent sur un créneau.

## Démarrer (moins de 5 minutes)

Prérequis : **Docker**, **Git** et **make** (sous Windows : utilise WSL). PHP et Composer tournent dans le conteneur, rien d'autre à installer.

```bash
git clone https://github.com/essrap/atelier-ddd-symfony.git
cd atelier-ddd-symfony
make up        # démarre l'application : http://localhost:8000/health
make qa        # lance tous les garde-fous
```

`make help` liste toutes les commandes. Au premier lancement, `make qa` installe les dépendances du projet et de chaque exemple.

## Les garde-fous (`make qa`)

Du moins coûteux au plus coûteux, en local comme dans la CI :

1. `composer validate --strict` et `composer audit`
2. PHP-CS-Fixer (`@Symfony`, `@PER-CS`) — `make cs-fix` corrige le style
3. PHPStan au niveau maximal, sans baseline
4. Deptrac : aucun contexte n'importe le code d'un autre (seul le noyau partagé est commun), ni Symfony, ni Doctrine
5. PHPUnit
6. Infection (tests de mutation) sur le domaine du projet (`src/*/Domain`) et sur les exemples, score minimal de 85 %

Les décisions d'architecture sont dans [`projet/docs/adr/`](projet/docs/adr/), le vocabulaire métier dans [`projet/docs/glossary.md`](projet/docs/glossary.md), les contextes dans [`projet/docs/contexts.md`](projet/docs/contexts.md), leurs relations dans [`projet/docs/context-map.md`](projet/docs/context-map.md).

## Organisation

- `projet/` : l'application Symfony complète (Symfony 7.4 LTS, PHP 8.5, PostgreSQL 18), construite épisode par épisode.
- `exemples/` : du code isolé pour les principes qui se montrent mieux hors du projet. Chaque exemple a son propre `composer.json`.
  - `ep01-mutation/` : une règle jetable pour montrer les tests et les tests de mutation.
  - `ep01-casse/` : les cassures de l'épisode 1, à rejouer soi-même, et le défi.
  - `ep02-casse/` : la cassure de l'épisode 2 (un nom de dossier que le glossaire interdit).
  - `ep03-casse/` : la cassure de l'épisode 3 (un contexte qui importe le code d'un autre).
  - `ep04-casse/` : la cassure de l'épisode 4 (un objet valeur que l'on modifie au lieu d'en créer un nouveau).
  - `ep05-casse/` : la cassure de l'épisode 5 (une entité qui perd la garde d'une de ses règles).
  - `ep06-casse/` : la cassure de l'épisode 6 (un agrégat qui ne garde plus sa règle).
  - `ep07-casse/` : la cassure de l'épisode 7 (un événement enregistré avant que la règle ne l'autorise).
  - `ep08-casse/` : la cassure de l'épisode 8 (une version mémoire qui garde ce qui n'a pas été enregistré).
  - `ep09-anemique/` : un modèle anémique, des objets sans règles et un service qui les porte toutes, qu'un autre service contourne.
  - `ep09-casse/` : la cassure de l'épisode 9 (un service applicatif qui publie avant d'enregistrer).
  - `ep10-casse/` : la cassure de l'épisode 10 (le prestataire de paiement renomme un code de refus : seule la traduction échoue).
  - `ep11-casse/` : la cassure de l'épisode 11 (le CRUD des avis importe un autre contexte : Deptrac refuse).
  - `ep12-srp/` : un contrôleur de réservation qui fait tout, puis le même comportement découpé en une classe par raison de changer, sous un test de caractérisation joué contre les deux versions.
  - `ep12-casse/` : la cassure de l'épisode 12 (une extraction change une limite : seul le test de caractérisation de la nouvelle version échoue).
  - `ep13-ocp/` : un calcul de prix en `switch`, que chaque nouvelle règle rouvre ; la version ouverte est dans le projet (`src/Booking/Domain/Pricing/`).
  - `ep13-casse/` : la cassure de l'épisode 13 (la remise longue durée décale sa limite : un seul test échoue, celui des 7 jours).
  - `ep14-lsp/` : deux dépôts derrière la même interface, l'un copie, l'autre clone ; un contrat de tests écrit la promesse une fois.
  - `ep14-casse/` : la cassure de l'épisode 14 (le contrat joué contre le dépôt qui clone : un seul test échoue, celui de l'annulation non enregistrée).
  - `ep15-isp/` : un dépôt à quinze méthodes dont chaque client n'utilise qu'une ou deux, puis une interface par rôle de client.
  - `ep15-casse/` : la cassure de l'épisode 15 (l'export veut aussi purger : PHPStan refuse une méthode hors de son rôle).
  - `ep16-dip/` : un service de remboursement lié à sa base et à son prestataire, puis inversé derrière deux ports.
  - `ep16-casse/` : la cassure de l'épisode 16 (une seconde implémentation d'un port sans alias explicite : PHPStan voit le service manquant).
  - `ep17-casse/` : la cassure de l'épisode 17 (le domaine importe l'infrastructure : Deptrac refuse, aucun test ne bouge).
  - `ep18-casse/` : la cassure de l'épisode 18 (la traduction du dépôt Doctrine oublie un champ : une annulation enregistrée est perdue, seul le contrat le voit).
  - `ep19-casse/` : la cassure de l'épisode 19 (la requête d'enregistrement oublie la version : deux réservations passent sur le même créneau, deux tests échouent, une seule cause).
  - `ep20-casse/` : la cassure de l'épisode 20 (une requête qui charge l'agrégat par son dépôt : Deptrac refuse, aucun test ne bouge).
  - `ep21-casse/` : la cassure de l'épisode 21 (le handler avale le second clic : un seul test échoue, le domaine n'a pas été consulté).
  - `ep22-casse/` : la cassure de l'épisode 22 (un handler oublié dans `services.yaml` : cinq tests échouent, une seule cause, et le test du câblage la nomme).
  - `ep23-casse/` : la cassure de l'épisode 23 (la recherche SQL inclut la fin d'une réservation : un seul test échoue, ni PHPStan ni Deptrac ne lisent le SQL).

Chaque épisode correspond à un tag `ep-NN` : tu peux reprendre la série à n'importe quel épisode (`git checkout ep-23`).

## État au tag `ep-23`

Le socle qualité de l'épisode 1 et le découpage de l'épisode 2 (sept contextes dans [`projet/docs/contexts.md`](projet/docs/contexts.md), trois codés : `Listing`, `Booking`, `Rental`), plus la carte des contextes : leurs relations dans [`projet/docs/context-map.md`](projet/docs/context-map.md), et une couche Deptrac par contexte qui interdit tout import d'un contexte vers un autre. Depuis l'épisode 4, les premiers objets valeur : `Money` dans le noyau partagé (montant en centimes et devise) et `Slot` dans `Booking` (un créneau), avec les tests de mutation sur le domaine du projet. Depuis l'épisode 5, la première entité : `Listing` (une annonce), avec son identifiant typé `ListingId` dans le noyau partagé, un constructeur nommé, des méthodes métier à la place des setters (`publish`, `withdraw`, `changeDailyPrice`) et une exception métier, `ListingRuleBroken`. Depuis l'épisode 6, le premier agrégat : `BookingCalendar`, le calendrier de réservations d'une annonce, qui refuse toute réservation qui en chevauche une autre et ne connaît l'annonce que par son `ListingId`. Depuis l'épisode 7, les premiers événements de domaine : `SlotBooked`, `BookingCancelled` et `ListingPublished`, des faits immuables nommés au passé (interface `DomainEvent` dans le noyau partagé). L'agrégat les enregistre après avoir vérifié ses règles (trait `RecordsEvents`), et l'appelant les récupère avec `releaseEvents()` pour les publier une fois l'agrégat enregistré. L'heure est donnée par l'appelant : `book`, `cancel` et `publish` prennent un argument `$now`. Personne n'écoute encore ces événements. Depuis l'épisode 8, les premiers dépôts : un par agrégat, `Listings` et `BookingCalendars`, des interfaces du domaine qui retrouvent (`get`) et enregistrent (`save`) un agrégat entier, et lèvent `ListingNotFound` ou `BookingCalendarNotFound` s'il n'existe pas. Leur première version, en mémoire (`InMemoryListings`, `InMemoryBookingCalendars`, dans un dossier `Infrastructure`), se comporte comme une base : elle ne garde que ce qui est enregistré, sans les événements. Aucune base de données n'est branchée. Depuis l'épisode 9, chaque logique a sa place : la règle d'un objet dans cet objet ; la règle qui n'appartient à aucun objet dans un service de domaine, `CommissionCalculator` (contexte `Payment` : 10 % du paiement, arrondi au centime le plus proche, au moins 1,00 de la même devise, un paiement de 1,00 ou moins est refusé) ; l'enchaînement d'un cas d'usage dans un service applicatif mince, dans un dossier `Application` : `BookSlot` retrouve le calendrier, réserve, l'enregistre, puis publie ses événements par `DomainEventPublisher` (contrat dans le noyau partagé, version mémoire `InMemoryDomainEventPublisher`) ; `OpenBookingCalendar` ouvre le calendrier d'une annonce neuve et ne touche pas à un calendrier existant. Rien ne les appelle encore hors de leurs tests : ni contrôleur, ni abonné, et personne n'écoute les événements publiés. Depuis l'épisode 10, une couche anticorruption entre `Payment` et le prestataire de paiement : le domaine dit ce dont il a besoin dans ses mots, `DepositHolder` (bloquer et libérer une caution, en `Money` ; refus : `DepositRefused`, avec une raison à nous), et une seule classe, `GatewayDepositHolder`, traduit dans les deux sens vers le prestataire (montants en décimales, devise en minuscules, codes de refus) ; un code inconnu devient `Other`. Le prestataire est un simulateur, `projet/simulator/PaymentGateway/`, que seul `Payment` peut utiliser (Deptrac). Depuis l'épisode 11, un contexte écrit volontairement sans DDD : `Review` (les avis après une location), sous-domaine générique, en simple CRUD : une entité Doctrine à attributs avec setters, un contrôleur Symfony (`POST /reviews`, `GET /reviews?rental=…`), une validation à l'entrée (note de 1 à 5) et une migration. Doctrine arrive ici, limité à `Review` (Deptrac l'interdit toujours aux autres contextes), avec la base PostgreSQL de `compose.yaml`, que `make qa` démarre pour les tests (ADR 0008). L'épisode 12 ouvre le module SOLID par un exemple isolé, `exemples/ep12-srp/` : le projet ne change pas. L'épisode 13 ouvre la tarification à l'extension : `BookingPrice` (contexte `Booking`) facture le prix du jour pour chaque jour commencé, puis applique des règles de prix, `PriceAdjustment`, dans l'ordre donné : `WeekendSurcharge` (+20 % du prix du jour par samedi ou dimanche) et `LongRentalDiscount` (-10 % dès 7 jours), arrondies au centime le plus proche par `Money::percent()`. Une nouvelle règle est une nouvelle classe ; le calcul ne change pas (ADR 0009). Rien ne l'appelle encore hors de ses tests. L'épisode 14 écrit la promesse des dépôts une seule fois : des contrats de tests, `tests/Contract/` (`BookingCalendarsContract`, `ListingsContract`), dont héritent les tests de chaque implémentation. Le contrat vérifie ce que les signatures ne disent pas : ce que `get` rend après `save`, et que rien n'est gardé sans enregistrement, pas même une annulation (ADR 0005). L'épisode 15 découpe une interface trop grosse dans un exemple isolé, `exemples/ep15-isp/` : le projet ne change pas, ses dépôts n'ont déjà que deux méthodes. L'épisode 16 branche chaque port à son adaptateur explicitement, dans `config/services.yaml`, et le vérifie par `ContainerWiringTest` sur le vrai conteneur. Ce test a trouvé que le simulateur de paiement n'avait jamais été déclaré comme service : c'est corrigé (ADR 0010). L'épisode 17 fait garder les trois étages de chaque contexte par Deptrac : le domaine n'importe que du domaine, l'application ajoute le domaine, seule l'infrastructure touche Symfony, Doctrine et le prestataire (ADR 0011). Premier point d'entrée HTTP du cœur : `POST /listings/{listingId}/bookings` (`BookSlotController`, un adaptateur), qui réserve un créneau par `BookSlot` (201, 409 si chevauchement, 404, 422). Depuis l'épisode 18, le cœur est en base, et son domaine n'a pas changé d'une ligne : Doctrine ne voit que des *records*, des classes de données de l'infrastructure (`ListingRecord`, `BookingCalendarRecord`, `BookingRecord`, dans `Infrastructure/Doctrine/`). Les dépôts `DoctrineListings` et `DoctrineBookingCalendars` traduisent un agrégat en lignes et des lignes en agrégat neuf (`Instantiator` de Symfony), passent les contrats de l'épisode 14 sur PostgreSQL, et l'application les utilise ; les versions en mémoire restent pour les tests unitaires (ADR 0012). L'épisode 19 protège le calendrier contre deux écritures concurrentes, sans mettre de version dans le domaine : le dépôt retient la version lue de chaque calendrier et n'enregistre que par `UPDATE … WHERE version = ?` ; sinon il refuse par `BookingCalendarChanged`, une exception du domaine. `BookSlot` recommence alors une fois, depuis une lecture neuve ; un second conflit répond 409. Deux ouvertures simultanées d'un calendrier : la clé primaire refuse la seconde, traduite en `BookingCalendarAlreadyOpen`, que `OpenBookingCalendar` prend pour « déjà ouvert » (ADR 0013). L'épisode 20 sépare l'écriture et la lecture (CQRS, au niveau le plus bas qui suffit) : dans chaque contexte, `Application/Command/` pour les cas d'usage qui écrivent (`BookSlot`, `OpenBookingCalendar`), `Application/Query/` pour ceux qui lisent ; Deptrac interdit à une requête d'importer le domaine, donc un agrégat ou un dépôt, et à une commande d'importer une requête (ADR 0014, schéma dans [`projet/docs/cqrs.md`](projet/docs/cqrs.md)). L'épisode 21 fait de chaque écriture une commande et son handler : `PublishListing` (premier cas d'usage de `Listing`), `BookSlot` et `OpenBookingCalendar` deviennent des messages immuables, leurs étapes passent dans `PublishListingHandler`, `BookSlotHandler` et `OpenBookingCalendarHandler`, qui ne rendent rien et ne décident rien ; la validation d'entrée reste dans le contrôleur, les règles dans les agrégats (ADR 0015). L'épisode 22 branche les commandes sur Symfony Messenger, derrière deux ports, `CommandBus` et `QueryBus` (`src/Shared/Application/`) : deux bus synchrones, `command.bus` (journalisation, transaction) et `query.bus` ; les handlers sont déclarés un par un dans `services.yaml`, sans attribut, et `ContainerWiringTest` vérifie que chaque commande a le sien ; le contrôleur de réservation envoie `BookSlot` par le bus (ADR 0016). L'épisode 23 écrit la première requête : `AvailableListings` (contexte `Listing`), les annonces publiées libres sur un créneau, sous un prix par jour. Sa réponse, `AvailableListing`, est une vue taillée pour l'écran, sans règle ; son port de lecture, `AvailableListingsFinder`, a pour adaptateur une seule requête SQL par Doctrine DBAL (`DoctrineAvailableListingsFinder`), sans entité ni agrégat, testée sur PostgreSQL. La fin d'une réservation reste exclue, comme dans `Slot`. `GET /listings/available?start=…&end=…&maxDailyPrice=…&currency=…` l'envoie par le `QueryBus` (200, 422). Cette requête lit les tables du contexte `Booking` : un couplage par la base, assumé, que l'épisode 27 défait (ADR 0017).

## Licence

[MIT](LICENSE)
