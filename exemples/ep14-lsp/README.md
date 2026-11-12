# Épisode 14 — LSP : deux dépôts, une interface, et l'un ment

*English below.*

Un exemple isolé : ce code ne fait pas partie de Tooloc.

`BookingCalendars` a deux méthodes, `get` et `save`. Sa promesse va plus loin que ses signatures : `get` rend ce qui a été enregistré, et rien de ce qu'on fait à un calendrier n'est gardé tant qu'on ne l'a pas enregistré.

- `CopyingBookingCalendars` garde une copie complète de chaque calendrier, réservations comprises.
- `CloningBookingCalendars` utilise `clone`. La copie est superficielle : le tableau est copié, mais les objets `Booking` sont partagés. Une réservation ajoutée sans enregistrer reste dehors ; une annulation non enregistrée, elle, entre dans le dépôt.

`tests/BookingCalendarsContract.php` écrit la promesse une fois, et chaque dépôt la joue en héritant du contrat (`CopyingBookingCalendarsTest`). `CloningBookingCalendarsTest` fige le mensonge ; `exemples/ep14-casse/` joue le contrat contre lui.

## English

An isolated example: this code is not part of Tooloc.

`BookingCalendars` has two methods, `get` and `save`. Its promise goes beyond the signatures: `get` gives back what was saved, and nothing done to a calendar is kept until it is saved. `CopyingBookingCalendars` keeps a full copy; `CloningBookingCalendars` uses `clone`, a shallow copy that shares the `Booking` objects, so an unsaved cancellation leaks into the repository. `tests/BookingCalendarsContract.php` writes the promise once; each repository plays it by extending the contract. `exemples/ep14-casse/` plays it against the cloning repository.
