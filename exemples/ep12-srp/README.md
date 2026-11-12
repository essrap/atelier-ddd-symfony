# Épisode 12 — SRP : un contrôleur qui fait tout

*English below.*

Un exemple isolé : ce code ne fait pas partie de Tooloc.

- `before/BookingController.php` fait tout dans `__invoke()` : il lit le JSON, valide les champs, vérifie que l'annonce existe et que le créneau est libre, calcule le prix (+20 % par jour de week-end, -10 % dès 7 jours, arrondis au centime le plus proche), enregistre la réservation et envoie deux e-mails. Cinq personnes peuvent lui demander un changement : le front (le format), le métier (le chevauchement), la finance (le tarif), l'exploitation (le stockage), le marketing (les e-mails).
- `after/` garde exactement le même comportement, avec une classe par raison de changer : `BookingRequestValidator` (l'entrée), `BookingPriceCalculator` (le tarif), `InMemoryBookings` (le stockage), `BookingConfirmationMailer` (les e-mails), `BookSlotHandler` (les étapes du cas d'usage, qui lève `UnknownListing` ou `SlotAlreadyBooked`) et un `BookingController` de quelques lignes, qui traduit tout en réponses HTTP.

Le filet : `tests/BookingControllerCharacterization.php` fige ce que fait le contrôleur d'origine (réponses et e-mails). Le même jeu de cas est joué contre `before/` (`BeforeBookingControllerTest`) et contre `after/` (`AfterBookingControllerTest`). Tant que les deux sont verts, le découpage n'a rien changé.

`make qa-examples` passe cet exemple aux mêmes garde-fous que le projet. Deptrac vérifie que `after/` ne s'appuie jamais sur `before/`.

## English

An isolated example: this code is not part of Tooloc.

- `before/BookingController.php` does everything in `__invoke()`: it reads the JSON, validates the fields, checks that the listing exists and the slot is free, computes the price (+20 % per weekend day, -10 % from 7 days, rounded to the nearest cent), saves the booking and sends two emails. Five people may ask it to change: the front end (the format), the business (the overlap), finance (the pricing), operations (the storage), marketing (the emails).
- `after/` keeps exactly the same behaviour, with one class per reason to change: `BookingRequestValidator`, `BookingPriceCalculator`, `InMemoryBookings`, `BookingConfirmationMailer`, `BookSlotHandler` (the steps of the use case, throwing `UnknownListing` or `SlotAlreadyBooked`) and a `BookingController` of a few lines that turns everything into HTTP responses.

The safety net: `tests/BookingControllerCharacterization.php` pins down what the original controller does (responses and emails). The same cases run against `before/` and against `after/`. As long as both are green, the split changed nothing.
