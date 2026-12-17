# Remboursements, comptes configurés et dossiers externes

> La version 1.5.0 est prévue et non publiée. Voir le [Politique de publication API](../../developer-guide.md).

Depuis 1.5.0, un paiement du grand livre possède son instance de paiement configurée indépendamment du `payment_info.method` actuel de la commande. Chaque ligne de gestionnaire utilise les capacités de capture/remboursement/annulation de cette instance et le drapeau de capture partielle.

## Associer le paiement initial

Le code de fournisseur fiable fournit les deux champs d'identité à partir de l'objet de la méthode réelle:

```php
$result = $flow->record($order, new LedgerEntry(
    'final', 'captured', 100.00, $order->currency,
    $providerNamespace, $providerPaymentId,
    methodKey: $method->getIdentifier(),
    methodId: $method->getId(),
));
```

`recordAuthorized()`, `recordFailed()`, `recordCaptured()` et `recordRefunded()` acceptent les paramètres nommés `methodKey` et `methodId`. Une nouvelle association exige les deux valeurs issues de la même configuration. Ne les acceptez jamais du client. Une entrée `_ledger` dans les métadonnées ne peut ni créer ni modifier cette association.

Les notifications peuvent omettre les deux valeurs pour conserver l’association existante. Les remboursements l’héritent du paiement, même après suppression du mode de paiement. Si l’instance manque, a été remplacée ou reste ambiguë, les écritures restent possibles mais les opérations automatiques sont bloquées. Recréer la même clé avec un nouvel ID ne réaffecte pas les anciens paiements. Créez une ligne par compte marchand. Utilisez un espace de noms stable par compte et environnement, limité à 32 caractères, et l’ID réel du mouvement comme `providerRef`.

Pour un ancien paiement sans association, une seule ligne du prestataire doit exister, lignes inactives comprises. La première opération admise fixe cette association. En cas d’ambiguïté, réenregistrez le mouvement initial avec les deux valeurs vérifiées, sans modifier les montants ni l’historique. Les prestataires avec espace de noms nécessitent une association explicite. Les reprises utilisent le compte initial même si la commande a changé de méthode.

## Capacités et autorisations

Chaque action du gestionnaire exige `exec_module`. Vérifiez les droits de chaque opération séparément.

| Méthode | Opération | Droit |
| --- | --- | --- |
| Interfaces natives | Débit, remboursement ou annulation via l’instance initiale | Respectivement `scommerce_payment_capture`, `scommerce_payment_refund`, `scommerce_payment_cancel` |
| `OfflineSettlementPaymentMethodInterface` | Encaissement et remboursement de la commande, plafond par instance | `scommerce_payment_record` |
| `DelegatedPaymentOperationsInterface` | Stockage persistant propre sans double exécution par sCommerce. Déclaration des réservations requise pour les remboursements | Droit de l’opération |
| Méthode absente, incompatible ou ambiguë | Aucune opération automatique. Enregistrement externe uniquement si le plafond est connu | Les deux droits de la ligne suivante |
| Enregistrement PHP externe | Comptabilité et audit sans appel au prestataire | `scommerce_payment_refund` **et** `scommerce_payment_external_refund` |

La migration `2026_12_10_000000_add_external_refund_permission.php` attribue le nouveau droit au seul rôle administrateur 1. Accordez-le explicitement aux autres rôles autorisés. L’intégration doit établir une session CMS autorisée. L’API en déduit l’identité de l’auteur. Aucun bouton ni aucune action HTTP n’expose cette opération.

Le plafond tient compte du montant initial, des remboursements confirmés ou en attente, des réservations actives et du solde net de la commande. Les cartes cadeaux et bancaires conservent des comptes et plafonds distincts. Les remboursements autorisés restent possibles après clôture.

## Stockage délégué

Implémentez aussi `PaymentRefundReservationInterface::reservedRefundMinor($payment, $exceptKey = null)`. Renvoyez en unités monétaires mineures entières les réservations locales persistantes **non inscrites au registre** pour ce paiement. Excluez les remboursements déjà inscrits, même en attente. Cette lecture locale ne doit ni écrire ni appeler le réseau. Une interface absente, un résultat négatif ou une erreur bloque tout remboursement ou enregistrement externe dépendant de ce solde.

Dédupliquez les tentatives, vérifiez et réservez sous le même verrou sur la commande. Clarifiez tout résultat incertain avant un autre appel. Enregistrez `operation_key` à partir de `$request->idempotencyKey` ainsi que `reason` dans les métadonnées. Une répétition renvoie le résultat confirmé. Un changement de montant ou de motif crée un conflit. Seul le processus délégué reprend les opérations en attente, sans intervention du rapprochement natif.

## Inscrire un remboursement externe déjà effectué

```php
$outcome = (new OrderPaymentAction())->recordExternalRefund(
    $order,
    $parentPayment,
    retryKey: 'erp/refund/return-123',
    amount: 20.00,
    refundRef: 'actual-provider-refund-id',
    reason: 'Confirmed refund in provider dashboard; return 123',
);
```

L’API PHP côté serveur se fie à la confirmation de l’appelant autorisé sans interroger le prestataire. Réutilisez la clé de tentative et l’identifiant réel du remboursement transmis par le webhook. Excluez l’identifiant du paiement, celui de l’événement et toute nouvelle référence locale. Sans identifiant stable, l’adaptateur et le rappel doivent produire la même référence de mouvement.

Le verrou de commande couvre le contrôle du plafond, l’écriture et l’audit `external_refund` avec auteur, motif, identifiant du remboursement et lignes initiale et finale. Un échec de l’audit annule l’écriture. Un nouvel envoi renvoie le même résultat. Un changement de montant, de référence ou de motif crée un conflit. Un webhook avec `(provider, refundRef)` ne compte qu’une fois, quel que soit l’ordre d’arrivée. Une réservation en attente est consommée une seule fois. Le rapprochement n’appelle pas le prestataire.

Les tables existantes sont conservées sans modification automatique de l’historique. Vérifiez l’association des comptes, les reprises et les droits par paiement dans vos intégrations et modèles. Testez séparément le prestataire.
