# Épisode 15 — ISP : un dépôt à quinze méthodes, découpé par rôle

*English below.*

Un exemple isolé : ce code ne fait pas partie de Tooloc.

- `before/BookingRepository.php` a quinze méthodes, pour tous les besoins que quelqu'un a eus un jour. Ses trois clients n'en appellent que cinq : `BookSlotHandler` (`findBetween`, `save`), `OwnerDashboard` (`countActiveForOwner`, `revenueForOwner`), `MonthlyExport` (`exportCsv`). Pour tester l'un d'eux, il faut d'abord un faux qui écrit les quinze : `tests/Before/NotUsedBookingRepository.php`, quinze méthodes qui lèvent `LogicException`.
- `after/` donne à chaque client l'interface de son rôle : `BookingStore` (deux méthodes), `OwnerDashboardReader` (deux), `BookingExporter` (une). Les dix méthodes que personne n'appelait ont disparu. Une seule classe, `InMemoryBookings`, joue encore les trois rôles : découper une interface ne force pas à découper la classe. Les faux de test n'écrivent plus que ce que le client utilise (`tests/After/`).

Deptrac vérifie que `after/` ne s'appuie jamais sur `before/`.

## English

An isolated example: this code is not part of Tooloc.

- `before/BookingRepository.php` has fifteen methods; its three clients call only five. To test one of them, a fake must first write all fifteen (`tests/Before/NotUsedBookingRepository.php`).
- `after/` gives each client the interface of its role: `BookingStore` (two methods), `OwnerDashboardReader` (two), `BookingExporter` (one). The ten methods nobody called are gone. A single class, `InMemoryBookings`, still plays all three roles: splitting an interface does not force splitting the class. Test fakes only write what the client uses.
