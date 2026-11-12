# Épisode 13 — OCP : un `switch` qui grossit à chaque règle

*English below.*

Un exemple isolé : ce code ne fait pas partie de Tooloc.

`before/PriceCalculator.php` calcule le prix d'une réservation avec un `switch` sur le nom de la règle : `standard`, `weekend` (+20 % du prix du jour par jour de samedi ou dimanche), `long` (-10 % dès 7 jours). Chaque nouvelle règle ajoute un `case`, et rouvre un calcul qui marche déjà. Les règles ne se combinent pas : un week-end de 7 jours doit choisir.

L'« après » est dans le projet : `projet/src/Booking/Domain/Pricing/`. Une règle est une classe qui implémente `PriceAdjustment` ; `BookingPrice` applique les règles qu'on lui donne, dans l'ordre, sans jamais changer quand on en ajoute une (ADR 0009).

## English

An isolated example: this code is not part of Tooloc.

`before/PriceCalculator.php` prices a booking with a `switch` on the rule's name: `standard`, `weekend` (+20 % of the daily price per Saturday or Sunday), `long` (-10 % from 7 days). Every new rule adds a `case` and reopens a calculation that already works. The rules do not combine: a 7-day weekend has to choose.

The "after" lives in the project: `projet/src/Booking/Domain/Pricing/`. A rule is a class implementing `PriceAdjustment`; `BookingPrice` applies the rules it is given, in order, and never changes when one is added (ADR 0009).
