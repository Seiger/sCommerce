---
id: methods
title: Modes de paiement intégrés
sidebar_position: 2
---

# Espèces et virements bancaires

Dans le gestionnaire, ouvrez les paramètres de paiement, activez le mode et saisissez son nom et les instructions. La modification exige l’autorisation `scommerce_payments_manage`. Si vous disposez de plusieurs comptes, attribuez un identifiant distinct à chaque instance configurée.

Les deux méthodes acceptent la commande sans contacter la banque. Si `processPayment()` réussit, le traitement de la commande peut se poursuivre. N’enregistrez le paiement qu’après réception des fonds. Aucune de ces méthodes ne traite les notifications des prestataires.

## Espèces

Utilisez `CashPayment` lorsque le livreur ou le caissier encaisse les espèces. Saisissez les conditions de retrait ou de livraison dans `info`. La méthode `payButton()` renvoie une chaîne vide. Si nécessaire, affichez les instructions pendant le passage de commande.

## Paiement par virement

Entrez les coordonnées bancaires dans les paramètres de `BankInvoicePayment`. Vérifiez le compte et la référence de paiement avant de les publier.

| Champ | Valeur |
| --- | --- |
| `account_holder` | Bénéficiaire |
| `bank_name` | Nom de la banque |
| `account_number` | Numéro de compte |
| `bank_code` | Code bancaire |
| `tax_id` | Identifiant fiscal |
| `info` | Instructions de paiement |

### Afficher les instructions après la commande

Vérifiez les droits d’accès avant d’afficher les détails de la commande. Sur la page de remerciement, appelez `sCommerce::payButton($lookup)`. La méthode vérifie la commande enregistrée, le compte choisi et le solde dû. Elle renvoie une chaîne vide si le paiement est indisponible. Excluez cette page des caches partagés.

sCommerce utilise le premier modèle disponible. Pour le personnaliser dans votre projet, copiez le modèle du paquet au premier emplacement.

1. `views/payment/bank_invoice.blade.php`
2. `core/custom/packages/seiger/views/sCommercePro/Payment/bank_invoice.blade.php`
3. `core/vendor/seiger/scommerce/views/payment/bank_invoice.blade.php`

Le modèle reçoit les champs ci-dessus ainsi que `title`, `order_id`, `cost`, `currency` et `payment_terms` (7 jours par défaut). En cas de paiement échelonné, il affiche l’échéance en cours dans la devise enregistrée. Utilisez la syntaxe d’échappement de Blade pour toutes les valeurs.

```blade
<h3>{{ $title }}</h3>
<p>{{ $account_holder }} · {{ $account_number }}</p>
<p>#{{ $order_id }} · {{ $cost }} {{ $currency }}</p>
<p>{{ $info }}</p>
```

Si les coordonnées bancaires manquent, vérifiez d’abord l’accès, l’instance du mode de paiement et le solde dû. Vérifiez ensuite les chemins des modèles et le journal des erreurs de rendu. Afficher les instructions ne génère aucun PDF et ne confirme pas le virement.

## Enregistrer un encaissement

Comparez le montant, la devise et le numéro de commande au justificatif ou au relevé bancaire. La permission `scommerce_payment_record` permet d’enregistrer le paiement dans la commande. Utilisez le registre des paiements pour les rapports. Excluez les détails de paiement des pages publiques et des journaux.

Le règlement automatique est désactivé par défaut. Pour `settle_on_statuses`, choisissez uniquement des états qui confirment l’encaissement. Pour une commande en production, la tâche de fond peut enregistrer un règlement manquant. Vérifiez les écritures existantes avant toute saisie manuelle.

- [Modes de paiement, registre et règlement hors ligne](index.md)
- [Remboursements](refunds.md)
- [Gestion des commandes](../../admin/index.md)
- [Requêtes de la boutique](../api.md)
