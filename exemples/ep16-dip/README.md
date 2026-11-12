# Épisode 16 — DIP : un remboursement qui a besoin d'Internet

*English below.*

Un exemple isolé : ce code ne fait pas partie de Tooloc.

`before/DepositRefundService.php` rembourse une caution : la caution moins les frais retenus, jamais en dessous de zéro. Une soustraction. Mais le service lit la caution par l'`EntityManager` de Doctrine et envoie le remboursement par le client HTTP de Symfony. Pour tester la soustraction, chaque test monte une base et un prestataire (ici, des faux : `tests/Infra/`).

`infra/` contient des copies minimales de ces deux interfaces, pour que l'exemple s'installe sans base de données ni réseau.

## English

An isolated example: this code is not part of Tooloc.

`before/DepositRefundService.php` refunds a deposit: the deposit minus the retained fees, never below zero. One subtraction. But the service reads the deposit through Doctrine's `EntityManager` and sends the refund through Symfony's HTTP client, so every test of the subtraction needs a database and a payment provider (fakes here, `tests/Infra/`). `infra/` holds minimal copies of both interfaces, so the example installs without a database or network.
