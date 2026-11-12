# Épisode 15 — ISP : un dépôt à quinze méthodes

*English below.*

Un exemple isolé : ce code ne fait pas partie de Tooloc.

`before/BookingRepository.php` a quinze méthodes, pour tous les besoins que quelqu'un a eus un jour. Ses trois clients n'en appellent que cinq : `BookSlotHandler` (`findBetween`, `save`), `OwnerDashboard` (`countActiveForOwner`, `revenueForOwner`), `MonthlyExport` (`exportCsv`). Pour tester l'un d'eux, il faut d'abord un faux qui écrit les quinze : `tests/Before/NotUsedBookingRepository.php`, quinze méthodes qui lèvent `LogicException`.

## English

An isolated example: this code is not part of Tooloc.

`before/BookingRepository.php` has fifteen methods, for every need anyone ever had. Its three clients call only five of them. To test one of them, a fake must first write all fifteen: `tests/Before/NotUsedBookingRepository.php`, fifteen methods that throw `LogicException`.
