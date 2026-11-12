# Épisode 16 — DIP : un remboursement qui a besoin d'Internet

*English below.*

Un exemple isolé : ce code ne fait pas partie de Tooloc.

- `before/DepositRefundService.php` rembourse une caution : la caution moins les frais retenus, jamais en dessous de zéro. Une soustraction. Mais le service lit la caution par l'`EntityManager` de Doctrine et envoie le remboursement par le client HTTP de Symfony. Pour tester la soustraction, chaque test monte une base et un prestataire (ici, des faux : `tests/Infra/`).
- `after/` inverse les dépendances. La règle seule, `DepositRefund`, se teste sans rien. Le cas d'usage, `RefundDeposit`, déclare ce dont il a besoin dans ses mots : deux ports, `RefundableDeposits` et `RefundGateway`. Les adaptateurs, `after/Adapter/`, implémentent ces ports avec l'`EntityManager` et le client HTTP : ce sont eux qui dépendent du cas d'usage, plus l'inverse.

Deptrac le vérifie : le cœur (`after/` hors `Adapter/`) ne dépend de rien ; seuls les adaptateurs touchent à `infra/`.

`infra/` contient des copies minimales de ces deux interfaces, pour que l'exemple s'installe sans base de données ni réseau.

## English

An isolated example: this code is not part of Tooloc.

- `before/DepositRefundService.php` refunds a deposit: one subtraction, but tied to Doctrine's `EntityManager` and Symfony's HTTP client, so every test needs a database and a provider (fakes here).
- `after/` inverts the dependencies. The rule alone, `DepositRefund`, is tested with nothing. The use case, `RefundDeposit`, states its needs in its own words: two ports, `RefundableDeposits` and `RefundGateway`. The adapters in `after/Adapter/` implement those ports with the entity manager and the HTTP client: they depend on the use case, not the other way round. Deptrac checks that the core depends on nothing.
