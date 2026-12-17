# Remboursements, comptes configurés et écritures externes

> La version 1.5.0 est prévue, mais n’est pas encore publiée. Voir les [conventions de versionnement de l’API](../../developer-guide.md).

Depuis la version 1.5.0, chaque ligne de paiement a sa propre instance configurée du mode de paiement, indépendamment de la valeur actuelle de `payment_info.method` dans la commande. Les actions de paiement et la possibilité d’un encaissement partiel sont déterminées séparément pour chaque ligne.

## Associer le paiement initial

Le code de confiance du prestataire transmet les deux champs issus de l’objet qui représente le mode de paiement effectivement utilisé.

```php
$result = $flow->record($order, new LedgerEntry(
    'final', 'captured', 100.00, $order->currency,
    $providerNamespace, $providerPaymentId,
    methodKey: $method->getIdentifier(),
    methodId: $method->getId(),
));
```

Les méthodes abrégées `recordAuthorized()`, `recordFailed()`, `recordCaptured()` et `recordRefunded()` acceptent les mêmes paramètres nommés facultatifs `methodKey` et `methodId`. Une nouvelle association exige les deux valeurs, qui doivent désigner une seule ligne de configuration. Ne les prenez jamais dans la requête du client. Une entrée arbitraire `_ledger` dans les métadonnées ne peut ni créer ni remplacer cette association.

Le callback peut omettre les deux valeurs pour conserver l’association existante. Un remboursement hérite de la paire du paiement initial, même après suppression du mode. Les écritures restent possibles, mais l’absence, le remplacement ou l’ambiguïté de l’instance bloque les actions automatiques. Recréer la même clé avec un nouvel ID ne réaffecte pas les anciens paiements. Pour un autre compte marchand, créez une nouvelle ligne de configuration sans réutiliser l’ancien ID. Le prestataire doit utiliser un espace de noms stable par compte et environnement, de 32 caractères maximum, et l’ID réel du mouvement de fonds comme `providerRef`.

Pour une ancienne ligne sans association, le mode ne peut être déterminé que s’il existe exactement une ligne de configuration du prestataire, lignes inactives comprises. La première opération autorisée fixe l’instance vérifiée. En cas d’ambiguïté, effectuez un rapprochement de confiance en réenregistrant le même mouvement initial avec les deux valeurs vérifiées. Les montants et l’historique ne sont ni déduits ni réécrits en masse. Un prestataire avec espace de noms exige une association explicite. L’opération conserve la paire pour que les nouvelles tentatives et le rapprochement utilisent le même compte après un changement de mode sur la commande.

## Capacités et autorisations

Toutes les actions de paiement du gestionnaire exigent `exec_module`. Les fonctionnalités peuvent être combinées indépendamment.

| Méthode | Opération | Droit |
| --- | --- | --- |
| Interfaces natives capture/refund/cancel | Uniquement les actions prises en charge par l’instance du paiement initial | Respectivement `scommerce_payment_capture`, `scommerce_payment_refund`, `scommerce_payment_cancel` |
| `OfflineSettlementPaymentMethodInterface` | Enregistrement des encaissements et remboursements au niveau de la commande. Le plafond de remboursement tient compte uniquement de cette instance configurée | `scommerce_payment_record` |
| `DelegatedPaymentOperationsInterface` | Stockage persistant propre des opérations sans second stockage exécutable dans sCommerce. Tout nouveau remboursement exige aussi la lecture des réservations locales décrite ci-dessous | Droit capture/refund/cancel correspondant |
| Mode automatique non pris en charge, absent ou ambigu | Aucun appel automatique au prestataire. L’API PHP externe peut enregistrer un mouvement confirmé si son plafond est déterminable | Droits de remboursement et d’enregistrement externe |
| Enregistrement externe en PHP pour un paiement initial admissible | Comptabilisation atomique et audit uniquement, sans remboursement, encaissement, annulation ni interrogation du prestataire | `scommerce_payment_refund` **et** `scommerce_payment_external_refund` |

Seul le rôle administrateur d’ID 1 reçoit automatiquement le nouveau droit via `2026_12_10_000000_add_external_refund_permission.php`. Exécutez les migrations du paquet et attribuez explicitement ce droit aux autres rôles habilités si nécessaire. L’API détermine l’auteur à partir du gestionnaire authentifié dans le CMS. Aucun autre ID d’auteur ne peut être fourni. Aucun nouveau bouton ni action HTTP ne permet d’effectuer cette écriture externe. L’intégration côté serveur doit établir elle-même le contexte autorisé du CMS.

Le plafond tient compte du montant du paiement initial diminué des remboursements effectués ou en attente et des réservations natives actives, ainsi que du solde réel de la commande. Un paiement combinant carte cadeau et carte bancaire ne fusionne ni les identifiants ni les montants remboursables des différents comptes. Les remboursements admis par la politique d’encaissement restent possibles après clôture.

## Stockage délégué

Implémentez aussi `PaymentRefundReservationInterface::reservedRefundMinor($payment, $exceptKey = null)`. Renvoyez en unités monétaires mineures entières les réservations locales persistantes **non inscrites au registre** pour ce paiement. Excluez les remboursements déjà inscrits, même en attente. Cette lecture locale ne doit ni écrire ni appeler le réseau. Une interface absente, un résultat négatif ou une erreur bloque tout remboursement ou enregistrement externe dépendant de ce solde.

L’implémentation déléguée doit éliminer les doublons par clé de tentative, revérifier et réserver le montant sous le même verrou de ligne de commande, puis rapprocher les résultats inconnus avant d’appeler le prestataire. Le contrôle préalable du paquet ne dispense pas du contrôle transactionnel dans votre stockage. Dans les métadonnées du remboursement, enregistrez `operation_key` à partir de `$request->idempotencyKey` et le champ `reason` de la requête. Répéter une opération terminée renvoie alors le mouvement confirmé sans second appel de paiement. Un changement de montant ou de motif provoque un conflit. Les lignes en attente suivent le même processus délégué. Son propre worker assure le rapprochement. Le rapprochement natif n’exécute aucune opération déléguée.

## Inscrire un remboursement externe déjà effectué

```php
$outcome = (new OrderPaymentAction())->recordExternalRefund(
    $order,
    $parentPayment,
    retryKey: 'erp/refund/return-123',
    amount: 20.00,
    refundRef: 'actual-provider-refund-id',
    reason: 'Remboursement confirmé dans le tableau de bord du prestataire, retour 123',
);
```

Cette API PHP côté serveur n’expose aucune route publique. Utilisez une clé de tentative stable et l’ID exact du mouvement de remboursement fourni par le webhook. L’ID du paiement initial, celui de l’événement et un nouvel ID local ne conviennent pas. L’API se fie à la confirmation de l’appelant autorisé sans vérifier l’exécution auprès du prestataire. Si celui-ci ne fournit pas d’ID stable, l’adaptateur doit d’abord déterminer un identifiant canonique du mouvement commun avec le callback.

Le verrou de la commande couvre le contrôle du plafond, l’écriture au registre et l’enregistrement définitif de l’audit `external_refund` (auteur, motif, ID du remboursement, lignes initiale et finale). Aucun appel au prestataire n’est tenté. Réutiliser la clé renvoie le résultat enregistré. Un changement de montant, d’ID ou de motif provoque un conflit. Qu’il arrive avant ou après l’écriture, le webhook désigne le même mouvement `(provider, refundRef)` et le remboursement ne compte qu’une fois. La confirmation d’un remboursement en attente consomme sa réservation une seule fois. Un échec de l’enregistrement de l’audit annule l’écriture financière. L’audit externe est toujours exclu du rapprochement avec le prestataire.

Les tables existantes du registre et des opérations sont réutilisées, sans migration des associations historiques. Les intégrations tierces à plusieurs comptes doivent transmettre la paire, les modes délégués doivent respecter le contrat de réservation et de reprise et les modèles personnalisés doivent lire les fonctionnalités disponibles sur chaque ligne. Ces exigences ne confirment pas le comportement des prestataires tiers en production.
