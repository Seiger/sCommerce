---
id: methods
title: Méthodes de paiement intégrées
sidebar_position: 2
---

# Espèces et virements bancaires

Dans le gestionnaire, ouvrez les paramètres de paiement, activez la méthode et entrez son titre et ses instructions. Modifier les méthodes de paiement nécessite `scommerce_payments_manage`. Pour plusieurs comptes, donnez à chaque instance configurée un identifiant distinct.

Les deux méthodes acceptent la commande sans contacter la banque. Si `processPayment()` réussit, le traitement de la commande peut se poursuivre. N’enregistrez le paiement qu’après réception des fonds. Aucune de ces méthodes ne traite les notifications des prestataires.

## Espèces

Utilisez `CashPayment` lorsqu'un messager ou un caissier perçoit l'argent. Entrez les instructions de retrait ou de livraison dans `info`. La méthode renvoie une chaîne vide de `payButton()`. Afficher les instructions pendant la commande si le client en a besoin.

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

Le premier modèle disponible gagne. Copiez le modèle de fournisseur sur le premier chemin pour le personnaliser.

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

Si les détails manquent, vérifiez l'accès, l'instance de paiement et le solde d'abord. Ensuite, vérifiez les chemins de gabarit et le log de rendu. L'affichage des instructions ne génère pas de PDF ni ne confirme un transfert.

## Enregistrer un encaissement

Comparez le montant, la devise et le numéro de commande au justificatif ou au relevé bancaire. La permission `scommerce_payment_record` permet d’enregistrer le paiement dans la commande. Utilisez le registre des paiements pour les rapports. Excluez les détails de paiement des pages publiques et des journaux.

Le règlement automatique est désactivé par défaut. Pour `settle_on_statuses`, choisissez uniquement des états qui confirment l’encaissement. Pour une commande en production, la tâche de fond peut enregistrer un règlement manquant. Vérifiez les écritures existantes avant toute saisie manuelle.

- [Modes de paiement, registre et règlement hors ligne](index.md)
- [Montant des restitutions](refunds.md)
- [Gestion des commandes](../../admin/index.md)
- [Demande de stockage](../api.md)
