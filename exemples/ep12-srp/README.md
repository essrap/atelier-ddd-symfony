# Épisode 12 — SRP : un contrôleur qui fait tout

*English below.*

Un exemple isolé : ce code ne fait pas partie de Tooloc.

`before/BookingController.php` fait tout dans `__invoke()` : il lit le JSON, valide les champs, vérifie que l'annonce existe et que le créneau est libre, calcule le prix (+20 % par jour de week-end, -10 % dès 7 jours, arrondis au centime le plus proche), enregistre la réservation et envoie deux e-mails. Cinq personnes peuvent lui demander un changement : le front (le format), le métier (le chevauchement), la finance (le tarif), l'exploitation (le stockage), le marketing (les e-mails).

Le filet, avant d'y toucher : `tests/BookingControllerCharacterization.php` fige ce que fait ce contrôleur aujourd'hui (réponses et e-mails), joué par `BeforeBookingControllerTest`.

## English

An isolated example: this code is not part of Tooloc. `before/BookingController.php` does everything in `__invoke()`: input, validation, overlap, pricing, storage and emails. Before any change, `tests/BookingControllerCharacterization.php` pins down what it does today.
