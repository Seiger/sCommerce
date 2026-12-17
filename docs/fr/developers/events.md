---
id: events
title: Événements
sidebar_position: 9
---

> La version 1.5.0 est prévue, mais n’est pas encore publiée. Voir les [conventions de versionnement de l’API](../developer-guide.md).

Les événements d’Evo implémentent le patron de conception Observateur. Vous pouvez vous abonner aux événements de votre application pour gérer des paramètres supplémentaires de sCommerce. Les événements ci-dessous sont réservés.

## Extension de l’interface d’administration

### sCommerceManagerAddTabEvent

```php
Event::listen('evolution.sCommerceManagerAddTabEvent', function($params) {
    dd($params);
});
```

## Modification des produits

### sCommerceAfterProductSave

```php
Event::listen('evolution.sCommerceAfterProductSave', function($params) {
    dd($params);
});
```

### sCommerceAfterProductDuplicate

```php
Event::listen('evolution.sCommerceAfterProductDuplicate', function($params) {
    dd($params);
});
```

## Enregistrer un écouteur

Enregistrez le plugin dans le projet avant le déclenchement de l’événement. L’événement de sauvegarde du produit transmet `product` et `text`. Pour suivre les modifications du panier, utilisez `sCommerce.onAddedToCart` et `sCommerce.onRemovedFromCart` dans le navigateur. Côté serveur, écoutez `sCommerce.OrderCreated` et `sCommerce.OrderUpdated` pour traiter les commandes.

```php
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

Event::listen('evolution.sCommerceAfterProductSave', static function (array $params) {
    Log::info('Product saved', ['product_id' => $params['product']->id]);
});
```

## Prix du panier

`sPriceResolver` détermine les prix pour le modèle de produit, le catalogue, le panier et le passage de commande. Si `sPricing` est installé, il reçoit le contexte de l’utilisateur actuel et renvoie le tarif personnalisé ou le tarif lié au cumul des achats, selon le cas. La page en cache reste indépendante de l’utilisateur. Le prix propre à chaque client s’applique uniquement à la requête en cours, ce qui évite de le divulguer à un autre client via le cache partagé.

Si `sPricing` n’est pas installé ou ne renvoie aucun tarif applicable, sCommerce suit sa règle habituelle pour les prix de détail.

- Si `price_special` est supérieur à `0` et inférieur à `price_regular`, il s’applique.
- Sinon, `price_regular` s’applique.

Le serveur détermine le prix de gros indépendamment des données envoyées par la boutique. Le client ne peut donc pas falsifier le prix dans le panier ou lors du passage de commande.

### Mode de tarification de la session

Utilisez la façade `sCart` pour appliquer les prix de gros à la session actuelle du client.

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setPriceMode('wholesale');
```

Pour rétablir le prix de détail par défaut dans la session, utilisez l’appel suivant.

```php
sCart::clearPriceMode();
```

Les prix de gros suivent la même règle que les prix de détail.

- Si `price_opt_special` est supérieur à `0` et inférieur à `price_opt_regular`, il s’applique.
- Sinon, `price_opt_regular` s’applique.

### Prix avec ou sans TVA

Depuis la version 1.4.0, la boutique peut afficher les prix avec TVA (bruts) ou sans TVA (nets). Seul l’affichage change. Les prix sont enregistrés avec TVA et le montant facturé dans le panier et lors du passage de commande correspond toujours au prix enregistré.

Vous trouverez ces options sous **Paramètres → Produit**.

- **Prix hors TVA** (`product.vat_display_on`, désactivé par défaut) active cette fonctionnalité. Tant que l’option est désactivée, les réglages suivants sont masqués, les prix s’affichent toujours avec TVA, les clés d’affichage reprennent les prix facturés et `scommerce/vat-display` renvoie `404`.
- **Taux de TVA, %** (`product.vat_rate`, `0` par défaut) définit le taux inclus dans les prix des produits. Si le taux vaut `0`, le prix net est égal au prix brut.
- **Affichage des prix par défaut en boutique** (`product.vat_display`, `gross` ou `net`, `gross` par défaut) s’applique aux visiteurs qui n’ont pas fait de choix, par exemple `net` pour une boutique B2B. Ce réglage concerne uniquement la boutique.
- **Hors TVA**, dans **Présentation de la liste des produits** (`products.show_field_price_net`, activé par défaut), ajoute à la liste des produits dans le gestionnaire une colonne indiquant le prix hors TVA et hors droits d’accise au détail inclus dans le prix enregistré (`sProduct::priceNetTo()`). Cette colonne est visible lorsque l’option d’affichage des prix hors TVA est activée.

Sur la même page, la section **Quantités mesurées** regroupe les valeurs par défaut pour les produits vendus à la mesure et les réglages d’arrondi au pas de chaque unité.

Le prix net se calcule avec `round(gross / (1 + rate / 100), 2)`. Les modèles ont accès aux valeurs suivantes.

| Où | Clés |
|---|---|
| `sProduct` (pages produits) | `$product->displayPrice`, `displayPriceAsFloat`, `displayOldPrice`, `priceNet`, `priceNetAsFloat`, `priceGross`, `priceGrossAsFloat`, `oldPriceNet`, `vatRate` ; `$product->vatPricing()` renvoie toutes les clés à la fois |
| `sCommerce::productCards()` (listes) | `displayPrice`, `displayOldPrice`, `priceNet`, `priceGross`, leurs variantes `AsFloat`, `vatRate`, `vatDisplay` |
| Articles de `sCart::getMiniCart()` | Les mêmes clés, ainsi que `sumNet`, `sumNetAsFloat`, `displaySum`, `displaySumAsFloat` |
| Totaux de `sCart::getMiniCart()` | `totalSumNet`, `totalSumNetFormatted`, `totalSumDisplay`, `totalSumDisplayFormatted`, `vatDisplay` |

Les clés existantes `price`, `priceAsFloat`, `sum` et `totalSum` conservent les prix facturés. Les valeurs affichées ne sont pas stockées dans les lignes de commande.

Pour modifier le mode d’affichage du visiteur actuel côté serveur, utilisez les appels suivants.

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setVatDisplay('net');   // ou 'gross'
sCart::getVatDisplay();        // 'net'
sCart::clearVatDisplay();      // rétablir la valeur par défaut de la boutique
```

En boutique, un sélecteur peut envoyer `mode=gross|net` à `scommerce/vat-display` (route `sCommerce.vatDisplay`). La réponse contient `vatDisplay` et le `miniCart` mis à jour.

#### sCommerce.ResolveProductVatRate

Renvoie un autre taux pour un produit, par exemple un taux réduit. Les données contiennent `product`, `optionId` et `rate` (taux de la boutique). La première réponse numérique comprise entre `0` et `100` s’applique. Renvoyez `null` pour conserver le taux de la boutique.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductVatRate', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'BOOK-') ? 10 : null;
});
```

#### sCommerce.ResolveVatDisplay

Permet de modifier le mode d’affichage, par exemple pour afficher les prix nets aux clients professionnels connectés. Les données contiennent `mode` (choix enregistré dans la session ou valeur par défaut de la boutique). La première réponse `gross` ou `net` s’applique.

```php
Event::listen('sCommerce.ResolveVatDisplay', function (array $payload) {
    $userId = (int) evo()->getLoginUserID('web');
    return $userId && in_array($userId, config('shop.business_customers', []), true) ? 'net' : null;
});
```

`sCommerce::supportsIntegration('vat-display')` indique si la fonctionnalité est prise en charge.

#### Droits d’accise au détail

Certains produits, comme l’alcool, le tabac et le carburant, sont soumis à des droits d’accise au détail. Ces droits se calculent sur le prix avec TVA et figurent sur une ligne distincte du ticket de caisse. Le prix enregistré les inclut déjà, le montant à payer reste donc inchangé.

- **Droits d’accise au détail** (`product.retail_excise_on`, désactivé par défaut) active cette fonctionnalité. Tant que l’option est désactivée, sCommerce ne calcule ni n’enregistre les droits et masque le réglage du taux.
- **Taux des droits d’accise au détail, %** (`product.retail_excise_rate`, `0` par défaut) définit le taux pour toute la boutique. En général, il reste à `0` et un écouteur `sCommerce.ResolveProductRetailExciseRate` renvoie le taux des produits concernés. Les données contiennent `product`, `optionId` et `rate`. La première réponse numérique comprise entre `0` et `100` s’applique.
- Pour un prix enregistré P et un taux d’accise r, les droits s’élèvent à `round(P × r / (100 + r), 2)`. Le prix hors TVA exclut également ces droits et se calcule avec `round((P − excise) / (1 + VAT / 100), 2)`. Avec une TVA de 23 % et des droits d’accise de 5 %, un prix de 129.15 inclut 6.15 de droits, pour un prix hors TVA de 100.00.
- Les produits, les fiches des listes et les articles du panier exposent les clés d’affichage `retailExciseRate`, `retailExciseAmount` et `retailExciseAmountAsFloat`. Les articles du panier exposent aussi `sumRetailExcise` et `sumRetailExciseAsFloat`, et le mini-panier `totalRetailExcise` et `totalRetailExciseFormatted`.
- Pour le ticket de caisse, les lignes de commande de ces produits conservent `retail_excise_rate` et `retail_excise_amount` (droits inclus dans le montant de la ligne). sCommerce recalcule ce montant lorsque le gestionnaire modifie les lignes ou enregistre une nouvelle commande à partir d’une commande existante. La page de la commande dans le gestionnaire et le document imprimé l’affichent sous **Dont droits d’accise au détail**.

```php
Event::listen('sCommerce.ResolveProductRetailExciseRate', function (array $payload) {
    return in_array($payload['product']->sku, ['BEER-05', 'WINE-07'], true) ? 5 : null;
});
```

`sCommerce::supportsIntegration('retail-excise')` indique si la fonctionnalité est prise en charge.

### sCommerce.ResolveProductDeposit

Renvoie le montant de la consigne par unité de produit, par exemple pour une bouteille. L’événement se déclenche uniquement si l’option **Consigne des emballages réutilisables** est activée. Les données contiennent `product`, `optionId`, `currency` et `deposit` (valeur du champ **Consigne de l’emballage** du produit convertie en `currency`). La première réponse numérique positive ou nulle s’applique. Renvoyez `null` pour conserver le montant initial. Voir [Consigne des emballages réutilisables](payments/index.md#consigne-des-emballages-réutilisables).

```php
Event::listen('sCommerce.ResolveProductDeposit', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'WATER-19') ? 250 : null;
});
```

### sCommerce.CheckoutValidationRules

`getValidationRules(array $data, string $context = 'default')` regroupe les règles standard, celles de la livraison et celles des plugins. Le parcours classique vérifie les données de l’utilisateur, de livraison et de paiement. La commande rapide vérifie la quantité, le téléphone et l’adresse e-mail. Si la livraison ou le paiement est désactivé, le choix du mode correspondant est facultatif. Les deux parcours vérifient le tableau de produits et exigent une quantité entière strictement positive.

L’événement Laravel transmet `data`, `rules` par référence et `context` (`default` par défaut, `quick` pour une commande rapide). Modifiez directement `rules`. La valeur renvoyée est ignorée et les écouteurs suivants voient les modifications précédentes. Une instruction switch sélectionne les règles de base. Les autres contextes reçoivent les règles du parcours classique et restent accessibles aux plugins.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.CheckoutValidationRules', function (array $params): void {
    if ($params['context'] === 'default') $params['rules']['user.email'] = 'nullable|email';
    $params['rules']['products'][] = function ($field, $items, $fail) {
        // Vérifications propres au projet. Appelez $fail('Message') pour refuser.
    };
});
```

`setOrderData()` ne valide que les champs transmis. Avant l’enregistrement et le paiement, `processOrder()` applique le même ensemble complet de règles aux données préparées côté serveur, même en cas d’appel direct. La commande rapide appelle une seule fois le validateur et cet événement après avoir préparé les lignes côté serveur. Les quantités saisies et celles des lignes restent dans leur type initial. La conversion en entier et le calcul du montant et de la consigne pour un produit individuel n’ont lieu qu’après validation. sCommerce ignore `products` dans la requête et utilise le produit réel ou le panier. Les formulaires partiels sans produits ne déclenchent pas la règle relative aux produits. Le paquet ne fournit ni attribut de minimum ni classe distincte pour la politique du projet.

Depuis la version 1.5.0, la boutique effectue les vérifications suivantes avant d’enregistrer une commande.

- `processOrder()` recalcule les lignes conservées depuis `initCheckout()` en tenant compte des prix, de la publication, des stocks et de la devise actuels. En cas de différence, la méthode conserve les lignes à jour et renvoie une erreur avec `error_code` égal à `cart_changed` et les nouvelles valeurs de `products` et `cost`. Le client doit alors confirmer à nouveau sa commande. Si une quantité dépasse le stock disponible, la méthode renvoie `out_of_stock`, y compris pour les commandes rapides.
- Les frais de livraison sont recalculés à chaque appel à `setOrderData()`, puis à nouveau dans `processOrder()`, et convertis de la devise du mode de livraison dans celle de la commande. Un échec laisse les données de commande intactes. Une nouvelle tentative ne peut donc pas ajouter deux fois les frais de livraison.
- Un produit non publié ne peut être ni ajouté au panier ni commandé. Sans `productId`, la commande rapide reprend le panier. Toute valeur autre qu’un entier correspond à un produit inconnu. La quantité est limitée à 1 000 000 de pièces. Un prix négatif renvoyé par un écouteur ne réduit jamais le total.
- Les routes `scommerce/process-order` et `scommerce/quick-order` renvoient la commande au format `sOrder::toCustomerArray()`, sans les notes du gestionnaire, l’historique ni `meta`. Elles autorisent `orders.rate_limit` commandes par adresse IP sur 10 minutes (10 par défaut, 0 pour désactiver la limite, sous **Paramètres → Panier et commandes**). Au-delà, elles répondent `429` avec `error_code` égal à `rate_limited`.

Pour ces trois événements, utilisez les noms exacts indiqués ici, sans le préfixe `evolution.`. Les anciens événements de tarification `evolution.sCommerceResolveProductPriceMode` et `evolution.sCommerceResolveProductPrice` ne sont plus déclenchés. Mettez à jour les écouteurs du projet et sPricing en même temps que sCommerce.

### sCommerce.ResolveProductPriceMode

`sCart` déclenche cet événement à l’ajout d’un produit et à la lecture du mini-panier, et `sCheckout` lors du calcul du prix d’un produit pour une commande rapide. La première chaîne non vide est retenue. Les valeurs `wholesale` et `opt` sont converties en `wholesale` et les autres en `auto`, sans tenir compte de la casse ni des espaces en début et fin de chaîne. Renvoyez `null` pour conserver le mode de la session, sauf si un autre écouteur le redéfinit. Cet événement ne modifie pas la session.

Utilisez cet événement pour déroger au mode de tarification de la session pour un produit donné.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductPriceMode', function(array $payload) {
    $product = $payload['product'];

    if ((int)$product->id === 123) {
        return 'wholesale';
    }

    return null;
});
```

L’événement transmet les données suivantes.

- `product` désigne le modèle du produit actuel.
- `optionId` indique l’identifiant de l’option dans le panier.
- `priceMode` correspond au mode de la session avant application du réglage propre au produit.

### sCommerce.ResolveProductPrice

`sPriceResolver::resolve()` déclenche cet événement après avoir déterminé le prix de base ou le prix promotionnel. Les données comprennent `product` (objet produit), `optionId` (ID de l’option, `0` par défaut), `priceMode` (`auto` ou `wholesale`), `currency` (code de la devise d’affichage) et `pricing` (tableau initial avec les clés `priceMode`, `priceAsFloat`, `oldPriceAsFloat`, `price` et `oldPrice`). Renvoyez les montants dans la devise d’affichage.

sCommerce appelle tous les écouteurs avant d’examiner leurs réponses. Il retient le premier nombre ou tableau reçu, sans fusionner les réponses. Un nombre définit le prix actuel et remet l’ancien prix à `0`. Un tableau remplace uniquement les clés prises en charge qu’il contient. Renvoyez `null` pour laisser le prix inchangé et permettre à un autre écouteur de le fournir. `sPricing` écoute cet événement et renvoie `priceAsFloat` et `oldPriceAsFloat`. Tenez compte de l’ordre d’enregistrement lorsque vous ajoutez un autre fournisseur de prix.

Utilisez cet événement lorsqu’un projet doit définir un prix entièrement personnalisé pour un produit spécifique.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductPrice', function(array $payload) {
    $product = $payload['product'];

    if ((int)$product->id === 123) {
        return [
            'priceAsFloat' => 77.50,
            'oldPriceAsFloat' => 100.00,
        ];
    }

    return null;
});
```

L’écouteur peut renvoyer un prix numérique ou un tableau contenant une ou plusieurs des clés suivantes.

- `priceMode`
- `price`
- `priceAsFloat`
- `oldPrice`
- `oldPriceAsFloat`

Si les valeurs `price` ou `oldPrice` formatées sont omises, sCommerce les formate à partir des valeurs numériques.

## Événements du domaine des commandes

Depuis la version 1.3.15, sCommerce déclenche des événements typés à partir du modèle `sOrder`. Ils couvrent le passage de commande en boutique, les commandes rapides, les pages de paiement et les callbacks, le formulaire de commande du gestionnaire, les actions groupées, les commandes renouvelées et tout autre code qui enregistre des commandes via Eloquent. Dans le nouveau code, utilisez ces événements à la place de `evolution.sCommerceAfterOrderSave`.

Comme les événements de tarification, ces noms n’ont pas de préfixe `evolution.`. Chaque écouteur reçoit un tableau associatif.

| Événement | Déclenchement | Clés supplémentaires |
|---|---|---|
| `sCommerce.OrderCreated` | Création d’une commande | Aucune |
| `sCommerce.OrderUpdated` | Modification des colonnes d’une commande | `changes` |
| `sCommerce.OrderStatusChanged` | `status` modifié | `oldStatus`, `newStatus`, `oldStatusKey`, `newStatusKey` |
| `sCommerce.OrderPaymentStatusChanged` | `payment_status` modifié | `oldPaymentStatus`, `newPaymentStatus`, `oldPaymentStatusKey`, `newPaymentStatusKey` |
| `sCommerce.OrderCancelled` | `status` devient `ORDER_STATUS_CANCELED` | `previousStatus` |
| `sCommerce.OrderDeleted` | Suppression logique (soft delete) ou définitive (force delete) d’une commande | `forced` (`false` pour une suppression logique) |

Chaque événement transmet les données suivantes.

- `event` : l’objet événement (`Seiger\sCommerce\Events\Order*`) ;
- `order` contient une copie indépendante de `sOrder` correspondant à la ligne au moment de la validation de la modification. Utilisez cette copie en lecture seule. Ne l’enregistrez pas. Relisez la commande pour obtenir son état actuel.
- `orderId`, `orderUuid`, `reference`, `status`, `paymentStatus`, `cost`, `currency`, `isQuick`, `siteKey` (`domain` de la commande).
- `environment` vaut `live`, ou `test` pour les commandes passées dans un [contexte de test vérifié](#contexte-de-commande-vérifié).
- `source`, `actorId`, `correlationId`, `causationId` et `integrationActor` décrivent le contexte de la modification (voir ci-dessous).
- `eventId` (UUID v4) et `occurredAt` (UTC, par exemple `2026-10-20T08:15:30.123Z`).

`changes` associe chaque colonne modifiée à `['old' => ..., 'new' => ...]`. Les colonnes JSON sont décodées et `updated_at` est toujours exclu. Les clés de statut sont des identifiants techniques non traduits dérivés des constantes, par exemple `canceled`, `ready_for_shipment`, `paid` ou `authorized`. Vous pouvez les obtenir avec `sOrder::orderStatusKey()` et `sOrder::paymentStatusKey()`. Un changement de statut de paiement modifie la projection de la commande sans pour autant prouver que les fonds ont été débités.

Les nouvelles commandes reçoivent un UUID dans `s_orders.uuid` si cette colonne existe. Les commandes existantes peuvent conserver la valeur `NULL`, car aucun UUID ne leur est attribué rétroactivement. L’`id` local de la commande reste la clé stable pour les intégrations. `uuid` et `reference` sont des identifiants supplémentaires.

### Règles de transmission des événements

- Les événements se déclenchent uniquement après validation de la transaction en base de données. Les modifications annulées ne produisent jamais d’événement.
- Dans une portée d’événements, sCommerce met les événements en mémoire tampon jusqu’à la fermeture de la portée la plus externe, puis les regroupe par commande. `OrderCreated` absorbe les mises à jour ultérieures et contient l’instantané final. Plusieurs événements de même type (`OrderUpdated`, `OrderStatusChanged` ou `OrderPaymentStatusChanged`) sont regroupés en un seul qui reprend la valeur initiale et la dernière valeur enregistrée. Une modification qui ramène la valeur à son état initial est ignorée. `OrderCancelled` et `OrderDeleted` ne sont jamais regroupés.
- Pour chaque commande, les événements se succèdent dans l’ordre suivant — création, mise à jour, changement de statut, changement de statut du paiement, annulation, suppression. Les commandes suivent l’ordre de leur première modification.
- Si un écouteur lève une exception, sCommerce la consigne sur le canal `scommerce` sans faire échouer une commande ou une action déjà réussie dans le gestionnaire. Les écouteurs restants de cet événement ne sont plus appelés, mais les événements suivants se déclenchent normalement.
- Ne renvoyez pas `false` dans un écouteur, car Laravel cesserait d’appeler les autres écouteurs de cet événement.
- Les requêtes directes `DB::table('s_orders')->update()` contournent les événements du modèle.
- Les événements sont transmis dans le même processus PHP, sans file d’envoi persistante. Si votre intégration ne peut perdre aucune modification, prévoyez un stockage persistant propre à l’intégration et un rapprochement périodique des données.

### Portée des événements

`Seiger\sCommerce\Events\EventScope` indique aux écouteurs qui a fait le changement. sCommerce utilise ces valeurs `source` : `storefront`, `storefront_quick`, `storefront_pay`, `payment_callback`, `manager`, `manager_bulk_status`, `manager_bulk_menu`, `manager_repeat`, `manager_payment_action`, `manager_container_return`, `manager_shipment`, `offline_settlement` et `system` (la valeur par défaut lorsqu’aucune portée n’est ouverte).

Le code qui enregistre des commandes pour le compte d’une intégration doit ouvrir sa propre portée. Les écouteurs peuvent ainsi ignorer les changements dus à leurs propres écritures.

```php
use Seiger\sCommerce\Events\EventScope;

EventScope::run('erp', 0, function () use ($order) {
    $order->status = \Seiger\sCommerce\Models\sOrder::ORDER_STATUS_SHIPPED;
    $order->save();
}, correlationId: $flowId, causationId: $remoteEventId, integrationActor: 'erp-sync');
```

`correlationId` et `causationId` sont des chaînes opaques de 64 caractères maximum. Sauf indication contraire, les portées imbriquées héritent de l’acteur, de la corrélation, de la causalité et de l’acteur de l’intégration. `EventScope::run()` ferme toujours la portée. Si vous utilisez `EventScope::begin()`, appelez `end()` dans un bloc `finally`.

### Exemple d’écouteur

Placez les écouteurs dans `core/custom/packages/main/plugins/sCommerceEvents.php` si le fournisseur de services du paquet main charge ce répertoire.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.OrderStatusChanged', function (array $payload) {
    if ($payload['integrationActor'] === 'erp-sync') {
        return; // Ignorer l’écho de notre propre modification.
    }

    if ($payload['newStatusKey'] === 'canceled') {
        // Notifier un système externe à l’aide de $payload['orderId'] et $payload['orderUuid'].
    }
});
```

### Détection des fonctionnalités disponibles

Vérifiez directement la disponibilité de la fonctionnalité, sans comparer les versions du paquet.

```php
use Seiger\sCommerce\sCommerce;

$supported = class_exists(sCommerce::class)
    && defined(sCommerce::class . '::INTEGRATION_EVENTS_VERSION')
    && sCommerce::supportsIntegration('order-events');
```

`sCommerce::INTEGRATION_EVENTS_VERSION` (actuellement `1`) ne change que lorsque les charges utiles changent de manière incompatible. `sCommerce::integrationFeatures()` répertorie les clés de fonctionnalité disponibles, par exemple `line-identity`, `fulfilment-modes`, `line-tax-data` et `checkout-context`.

## Événements du registre des paiements

Depuis la version 1.3.15, chaque écriture dans le registre des paiements (`s_order_payments`) déclenche un événement, quel que soit le code à l’origine de l’écriture. Les mêmes règles de transmission que pour les commandes s’appliquent. Les événements se déclenchent uniquement après validation de la transaction, jamais pour les écritures annulées, et partagent le même contexte de portée. Les événements de paiement ne sont jamais regroupés.

| Événement | Déclenchement | Clés supplémentaires |
|---|---|---|
| `sCommerce.PaymentRecorded` | Création d’une ligne du registre | Aucune |
| `sCommerce.PaymentStatusChanged` | Modification du champ `status` d’une ligne du registre | `oldStatus`, `newStatus` |

Chaque événement transmet les données suivantes.

- `event` et `payment` (copie indépendante de `sOrderPayment` en lecture seule).
- `paymentId`, `orderId`, `orderUuid`, `sequence`, `kind`, `status`, `provider`, `providerRef`, `parentProviderRef`, `metadata` ;
- `amount` et `amountMinor` (entier en unités monétaires mineures, par exemple en centimes), ainsi que `currency`.
- les clés de contexte `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` et `occurredAt`.

Si le changement de statut modifie aussi le statut de paiement de la commande, `sCommerce.OrderPaymentStatusChanged` se déclenche ensuite. `sCommerce::supportsIntegration('payment-ledger-api')` indique si la fonctionnalité est prise en charge. L’API d’écriture dans le registre est décrite dans [Enregistrement des paiements](payments/index.md#enregistrement-des-paiements-api-du-registre).

## Événement de l’échéancier

### sCommerce.ResolvePaymentSchedule

L’événement se déclenche une fois pour chaque nouvelle commande, classique ou rapide, avant son premier enregistrement. Un écouteur peut répartir le montant de la commande entre un acompte et un solde.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolvePaymentSchedule', function (array $payload) {
    // $payload['order'] contient l’objet sOrder avant enregistrement. $payload['schedule'] est transmis par référence.
    $payload['schedule'] = [
        ['kind' => 'deposit', 'amount' => 30, 'due' => 'checkout'],
        ['kind' => 'final', 'amount' => $payload['order']->cost - 30, 'due' => 'manual'],
    ];
});
```

Sans écouteur, l’échéancier reste vide et la totalité du montant est débitée comme auparavant. Voir [Échéanciers de paiement](payments/index.md#échéanciers-acompte-et-solde) pour le format des échéances et la transmission de `payment_request` aux modes de paiement.

## Lignes de commande, traitement et taxes

Depuis la version 1.4.0, chaque nouvelle commande déclenche les événements suivants dans cet ordre avant son premier enregistrement — `sCommerce.ResolveCheckoutContext`, `sCommerce.ResolveOrderTaxes`, `sCommerce.BeforeOrderCreate`, `sCommerce.ResolvePaymentSchedule`. Après validation de la transaction, `sCommerce.OrderCreated` se déclenche.

### sCommerce.ResolveLineIdentity

`OrderLineIdentity::resolve()` déclenche cet événement pour chaque nouvelle ligne de commande. Cela couvre les lignes du panier, la commande rapide d’un seul produit, la recherche de produits dans le gestionnaire et les lignes sans identité issues du gestionnaire ou d’une commande renouvelée. Les données contiennent `product`, `optionId` (ID de l’option dans le panier, `0` en l’absence d’option) et `identity`, passé par référence.

Les écouteurs peuvent modifier uniquement `sku` (SKU effectif, par exemple celui de la variante) et `gtin`. sCommerce rétablit ensuite `line_key`, `product_id`, `option_id` et `product_sku` pour empêcher toute falsification. Voir [Instantané d’une ligne de commande](integration.md#instantané-dune-ligne-de-commande) pour la liste des clés.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveLineIdentity', function (array $payload) {
    if ($payload['optionId'] === 3) {
        $payload['identity']['sku'] = $payload['product']->sku . '-RED';
    }
});
```

### sCommerce.ResolveProductFulfilment

`sProduct::fulfilment($optionId)` déclenche cet événement et transmet `product`, `optionId` et `fulfilment` (`['shipping' => bool, 'inventory' => bool]`). Par défaut, les produits de type **Virtuel** et **Service** ne nécessitent ni livraison ni suivi du stock. Tous les autres produits nécessitent les deux. Pour pouvoir sélectionner ces types sur une fiche produit, activez-les dans les paramètres des produits sous **Types disponibles**.

Le premier tableau renvoyé remplace les valeurs par défaut des clés qu’il contient. Les clés omises conservent leur valeur par défaut. Renvoyez `null` pour conserver toutes les valeurs par défaut.

```php
Event::listen('sCommerce.ResolveProductFulfilment', function (array $payload) {
    if ($payload['product']->sku === 'GIFT-CARD') {
        return ['shipping' => false];
    }
    return null;
});
```

Chaque ligne du panier et de la commande conserve le résultat dans `requires_shipping` et `tracks_inventory`.

- Le panier limite la quantité au stock disponible uniquement pour les lignes avec suivi du stock. Un service dont le stock vaut `0` peut donc être commandé.
- Lorsque `basic.deliveries_on` est activé, le passage de commande exige un mode de livraison uniquement si au moins une ligne nécessite une livraison. Sinon, sCommerce supprime la règle `delivery.method` avant `sCommerce.CheckoutValidationRules`, n’ajoute aucuns frais de livraison et enregistre `delivery_info = {"method": "", "required": false, "cost": 0}` dans la commande.
- `sCheckout::requiresDelivery()` indique si la livraison est requise. `initCheckout()` renvoie cette information dans `requiresDelivery` pour que le modèle puisse masquer l’étape de livraison.

Les lignes des commandes créées avant la version 1.4.0 n’ont pas ces indicateurs. Par défaut, elles nécessitent une livraison et un suivi du stock.

### sCommerce.ResolveOrderTaxes

L’événement se déclenche une fois pour chaque nouvelle commande, classique ou rapide, avant son premier enregistrement. sCommerce ne calcule jamais les taxes. Un écouteur les fournit. Les données comprennent `order` (objet `sOrder` encore non enregistré), `lines` et `totals` (tous deux passés par référence), ainsi que `source` (`storefront` ou `storefront_quick`).

Les écouteurs peuvent définir les clés facultatives suivantes pour chaque ligne de `lines`.

| Clé | Type |
|---|---|
| `tax_rate` | float, pourcentage |
| `tax_code` | chaîne, jusqu’à 32 caractères |
| `unit_price_net` | float, prix unitaire hors taxe |
| `unit_price_gross` | float, prix unitaire taxe comprise |
| `tax_amount` | float, taxe de toute la ligne |
| `prices_include_tax` | bool |
| `retail_excise_amount` | float, droits d’accise au détail inclus dans le total de la ligne |

sCommerce enregistre `totals` dans la colonne `s_orders.totals`. Les clés prises en charge sont `subtotal_net`, `subtotal_gross`, `shipping_net`, `shipping_gross`, `shipping_tax_rate`, `discount_gross`, `tax_total`, `grand_total`, `retail_excise_total` (float) et `prices_include_tax` (bool). Avant cet événement, sCommerce renseigne `retail_excise_amount` sur les lignes soumises aux droits d’accise au détail. Les écouteurs peuvent donc consulter ce montant et le remplacer.

sCommerce ignore les valeurs de type incorrect, les autres clés, les lignes ajoutées et les modifications de prix ou de quantité. Le champ `cost` de la commande reste inchangé. Si l’écart entre `totals.grand_total` et ce montant dépasse `0.01`, sCommerce consigne un avertissement sur le canal `scommerce`. Sans écouteur, `totals` reste à `NULL` et les lignes restent inchangées.

```php
Event::listen('sCommerce.ResolveOrderTaxes', function (array $payload) {
    foreach ($payload['lines'] as &$line) {
        $line['tax_rate'] = 23;
        $line['unit_price_gross'] = (float) $line['priceAsFloat'];
        $line['unit_price_net'] = round($line['unit_price_gross'] / 1.23, 2);
        $line['prices_include_tax'] = true;
    }
    unset($line);
    $payload['totals'] = ['grand_total' => (float) $payload['order']->cost, 'prices_include_tax' => true];
});
```

### sCommerce.BeforeOrderCreate

Cet événement se déclenche juste avant le premier enregistrement d’une nouvelle commande classique ou rapide. Les données comprennent `order` (objet `sOrder` encore non enregistré), `data` (données de commande sans les indicateurs d’environnement du client) et `source`. Les écouteurs peuvent définir les attributs de la commande. Enregistrez les champs propres au projet, comme la date d’une réservation ou l’adresse d’une intervention, dans la colonne JSON `s_orders.meta`. La page de la commande dans le gestionnaire affiche `meta` en lecture seule.

```php
Event::listen('sCommerce.BeforeOrderCreate', function (array $payload) {
    $meta = $payload['order']->meta ?? [];
    $meta['booking'] = ['date' => $payload['data']['booking_date'] ?? '', 'slot' => '09:00-11:00'];
    $payload['order']->meta = $meta;
});
```

`meta.integration` est réservé au contexte de commande (voir ci-dessous). Les écouteurs ne peuvent pas le modifier.

## Contexte de commande vérifié

Le site reste en production. Un utilisateur de confiance, par exemple un testeur, peut y passer des commandes de test pendant que les autres visiteurs continuent leurs achats réels. sCommerce détermine l’environnement de chaque nouvelle commande côté serveur, indépendamment des données saisies par le client.

### sCommerce.ResolveCheckoutContext

Le passage de commande en boutique (`processOrder()`) et la commande rapide déclenchent cet événement avant la validation du mode de paiement, l’enregistrement de la commande, tout paiement et tout envoi d’e-mail. L’événement transmet `data` (données de commande), `source` et `context`, ce dernier par référence. Le contexte par défaut est `['environment' => 'live', 'actorId' => <logged-in web or manager user id, 0 for guests>]`.

Après avoir vérifié les droits de l’utilisateur côté serveur, un écouteur peut définir les éléments suivants.

- `environment` accepte `live` ou `test`.
- `reference` contient une chaîne opaque ou un tableau de 2 Ko maximum, par exemple la connexion à l’environnement de test à utiliser.
- `testRecipients` indique les adresses e-mail auxquelles envoyer les messages de la commande de test.
- `refusal` contient un message à afficher au client. Le processus s’arrête avant la création de la commande, tout paiement et tout envoi d’e-mail, par exemple si le prestataire choisi ne permet pas d’isoler un paiement de test.

sCommerce vérifie ensuite le contexte. Tout autre environnement est rejeté, sans basculement en production. Les visiteurs non connectés n’ont pas accès à `test`. Les valeurs de `actorId` et `source` proviennent toujours de la requête. Avant de transmettre les données aux écouteurs et aux modes de paiement, sCommerce supprime les clés qui permettraient au client d’imposer un environnement (`environment`, `test`, `is_test`, `test_mode`, `sandbox`, `livemode`, `checkout_context`, `meta`, `integration` et leurs variantes en camelCase).

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveCheckoutContext', function (array $payload) {
    $userId = $payload['context']['actorId'];
    if ($userId > 0 && in_array($userId, config('shop.test_users', []), true)) {
        $payload['context']['environment'] = 'test';
        $payload['context']['reference'] = ['connection' => 'stripe-sandbox'];
        $payload['context']['testRecipients'] = ['qa@example.com'];
    }
});
```

Le contexte enregistré une seule fois dans `s_orders.meta.integration` reste inchangé après une modification, une déconnexion ou un changement de rôle. Lisez-le avec `CheckoutContext::of($order)`. Sans contexte enregistré, la commande est en mode `live`.

- Les modes de paiement reçoivent le contexte sous la clé `checkout_context` dans `processPayment()`, lors du passage de commande et via les liens de paiement qui transmettent `order`, quelle que soit la personne qui ouvre le lien. Choisissez les identifiants de test ou de production en fonction de ce contexte, indépendamment de l’utilisateur actuel.
- Les e-mails de la commande de test sont envoyés uniquement aux adresses de `testRecipients`, jamais à la boutique ni au client. Si la liste est vide, aucun e-mail n’est envoyé.
- Les commandes de test sont exclues du règlement hors ligne et des indicateurs du tableau de bord et de la liste des commandes. Pour les consulter, cliquez sur **Commandes de test** dans la liste des commandes. Elles portent le badge **TEST**.
- Les portées `sOrder::live()` et `sOrder::test()` filtrent les requêtes. `$order->isTest()` vérifie une commande particulière. Les événements de commande transmettent `environment`.
- Une écriture du registre dont `metadata.environment` diffère de l’environnement de la commande est rejetée (voir [Enregistrement des paiements](payments/index.md#métadonnées)).

Les contextes de test nécessitent la colonne `s_orders.meta`. Exécutez les migrations de sCommerce. Sans cette colonne, les commandes de test sont refusées et les commandes réelles restent possibles. `sCommerce::supportsIntegration('checkout-context')` indique si la fonctionnalité est prise en charge.

## Événements d’expédition

### sCommerce.ShipmentUpdated

Depuis la version 1.4.0, la création d’une expédition ou la modification de son statut, de son numéro ou de son lien de suivi, du transporteur, du service, des articles ou des dates déclenche `sCommerce.ShipmentUpdated`. Comme pour les événements de commande, la transmission a lieu uniquement après validation de la transaction, avec le contexte de la portée des événements. Ces événements ne sont jamais regroupés. Réenregistrer les mêmes données ne déclenche rien.

L’événement transmet les données suivantes.

- `event` et `shipment` (copie indépendante de `sOrderShipment` en lecture seule).
- `shipmentId`, `shipmentUuid`, `sequence`, `orderId`, `orderUuid`, `environment` (`live` ou `test`, à partir de la commande) ;
- `created` (bool), `oldStatus` (`null` lors de la création) et `newStatus` ;
- `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `shippedAt`, `deliveredAt` (UTC, par exemple `2026-10-21T08:00:00Z`), `metadata`.
- `fullyShipped` et `fullyDelivered` indiquent si les colis expédiés ou livrés couvrent à cet instant tous les produits de la commande nécessitant une livraison.
- `shipmentSource` et `externalRef` désignent le système qui a enregistré l’expédition et son identifiant dans ce système.
- Les clés de contexte sont `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` et `occurredAt`. Comme pour les autres événements, `source` correspond à la portée des événements et se distingue du champ `shipmentSource` de l’expédition.

L’événement d’expédition précède les événements de commande qu’il provoque, par exemple `sCommerce.OrderStatusChanged` lors du passage au statut *Expédiée*. L’API est décrite dans [Expéditions et suivi](deliveries.md#expéditions-et-suivi-api-et-événements). `sCommerce::supportsIntegration('shipments')` indique si la fonctionnalité est prise en charge.

## Événements de stock

### sCommerce.ResolveProductStock

Depuis la version 1.4.0, le panier demande à `Seiger\sCommerce\Services\StockResolver::available()` combien d’unités d’un produit il peut ajouter. Le premier entier renvoyé par un écouteur `sCommerce.ResolveProductStock` est retenu. La valeur `null` laisse la décision à l’écouteur suivant. Les données contiennent `product`, `modificationId` (toujours `0`, car l’ID de l’option du panier ne désigne pas une modification), `quantity` (valeur locale de `s_products.inventory`) et `context` (`optionId` et quantité demandée dans `quantity`). Si un fournisseur de stock est configuré, sCommerce le consulte avant les écouteurs. En l’absence de réponse, le stock local s’applique.

```php
Event::listen('sCommerce.ResolveProductStock', function (array $payload) {
    return $payload['product']->sku === 'GIFT-CARD' ? 1000 : null;
});
```

### Source des stocks

Un paquet peut utiliser un système externe, par exemple un ERP, comme source de stock. Pour cela, liez `Seiger\sCommerce\Interfaces\StockProviderInterface` dans le fournisseur de services du paquet avec `app()->bind(StockProviderInterface::class, ErpStock::class)`. Un seul fournisseur de stock peut être utilisé à la fois.

- `available(sProduct $product, int $modificationId = 0, array $context = []): ?int` renvoie la quantité, ou `null` pour utiliser les écouteurs, puis l’inventaire local.
- Les méthodes `commit(sOrder $order): bool` et `release(sOrder $order): bool` sont appelées lorsque la déduction du stock pour les commandes est activée (voir [Configuration](../configuration.md#stocks)). Renvoyez `true` si le fournisseur a traité la commande. sCommerce laisse alors le stock local inchangé. Le système qui a déduit les quantités les remet en stock. Si sCommerce les a déduites localement, il les rétablit localement sans consulter le fournisseur.
- Les deux méthodes peuvent être rappelées après une erreur ou une interruption. Elles doivent donc être idempotentes pour chaque commande, par exemple en utilisant son UUID comme clé.

### Mise à jour du stock

`Seiger\sCommerce\Services\StockWriter::set($productOrId, $quantity, 0, 'erp', $availability)` définit le stock et, si elle est fournie, la disponibilité (`0` en rupture, `1` en stock, `2` sur commande) d’un produit. Chaque variante GROUP possède sa propre ligne de produit. Transmettez le produit de la variante. Toute valeur de `modificationId` différente de zéro est refusée, car les lignes de `s_product_modifications` n’ont pas d’identité propre. Une écriture sans changement ne déclenche aucun événement. Le cœur de sCommerce ne met pas les stocks en cache et ne vide donc aucun cache. Les écouteurs de `sCommerce.ProductStockChanged` peuvent vider leurs propres caches.

### sCommerce.ProductStockChanged

Depuis la version 1.4.0, toute modification de `s_products.inventory` ou de `s_products.availability` déclenche `sCommerce.ProductStockChanged`, quelle qu’en soit l’origine (formulaire du produit, import CSV, `StockWriter` ou déduction du stock pour une commande). Comme pour les événements de commande, la transmission a lieu uniquement après validation de la transaction, avec le contexte de la portée des événements. Dans une même portée, les modifications d’un produit sont regroupées de la valeur initiale à la dernière valeur enregistrée. Si le résultat est identique à la valeur initiale, aucun événement n’est transmis.

Les données comprennent `event`, `productId`, `modificationId` (toujours `0`), `sku`, `oldQuantity`, `newQuantity`, `oldAvailability`, `newAvailability`, `stockSource` (origine de l’écriture — `manager`, `import`, `order`, source transmise à `StockWriter` ou source de la portée des événements pour les autres enregistrements du modèle), ainsi que les clés de contexte `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` et `occurredAt`. Les déductions et remises en stock liées aux commandes s’effectuent dans une portée dont la source est `inventory`.

Pour les produits vendus au poids, à la longueur, au volume ou à la pièce, toutes les quantités de stock (inventaire, événements, déductions et `available()` du fournisseur) s’expriment en unités de base, soit en grammes, millimètres, millilitres ou pièces. Voir [Quantités mesurées](measured-quantities.md#stocks-et-expéditions).

### Mise à jour du stock après modification d’une commande

Depuis la version 1.4.0, lorsqu’un gestionnaire modifie les produits d’une commande dont sCommerce a déduit le stock localement, le stock est ajusté dans la même requête. Pour chaque ligne modifiée, ajoutée ou supprimée, `StockCommitter::adjust($order)` déduit ou remet en stock la différence, que le produit soit vendu à la pièce ou à la mesure. Les quantités réelles des lignes mesurées entraînent le même ajustement. Si le stock d’un produit ne suffit pas pour augmenter la quantité, la modification n’est pas enregistrée. Lorsque le fournisseur de stock a effectué la déduction, sCommerce ne corrige rien localement et le fournisseur reçoit `sCommerce.OrderUpdated`. Une remise en stock ultérieure rétablit exactement les quantités ajustées. Avant la version 1.4.0, les modifications dans le gestionnaire n’affectaient pas le stock déduit.

`sCommerce::supportsIntegration('stock-provider')` indique si la fonctionnalité est prise en charge.

## Fractionner les lignes du panier

### sCommerce.SplitCartLine

Depuis la version 1.4.0, un écouteur peut répartir un article du panier (produit avec option et quantité) sur plusieurs lignes de commande à des prix différents. sCommerce ne gère pas lui-même les lots de stock. Cet événement permet à un paquet de gestion des lots ou à un adaptateur ERP d’appliquer ses propres règles, par exemple dans les cas suivants.

- Pour les produits soumis à accise dont le prix est fixé par lot, les unités du lot le plus ancien sont vendues au prix de ce lot avant d’entamer le suivant.
- Pour les produits périssables, les unités du lot qui approche de sa date et de son heure de péremption sont vendues en priorité à prix réduit. Les autres unités du même article sont vendues au prix normal.
- Si les produits doivent provenir du même lot, par exemple des carreaux de même teinte, l’écouteur indique le lot sur la ligne.

Le panier, le passage de commande et la commande rapide d’un produit déclenchent l’événement pour chaque entrée après calcul du prix. Les données comprennent `product`, `optionId`, `quantity` (en unités de base pour les produits vendus à la mesure), `currency` et `pricing` (prix calculé, voir [sCommerce.ResolveProductPrice](#scommerceresolveproductprice)). Le premier écouteur qui renvoie un tableau décide. Renvoyez `null` pour garder une seule ligne.

La réponse est une liste de fractions dont les quantités doivent totaliser la quantité de l’article.

| Clé | Requis | Signification |
|---|---|---|
| `key` | oui | Clé unique pour cet article, de 1 à 40 caractères parmi les lettres, chiffres, `.`, `_` et `-`, par exemple `lot-11` |
| `quantity` | oui | Entier strictement positif |
| `priceAsFloat` | non | Prix unitaire en `currency`. À défaut, la fraction reprend le prix de l’article |
| `oldPriceAsFloat` | non | Ancien prix barré en cas de remise, uniquement avec `priceAsFloat`. Absent par défaut |
| `label` | non | Texte jusqu’à 255 caractères pour le client et le gestionnaire, par exemple `Best before 27.10 18:00` |
| `allocation` | non | Tableau pouvant être encodé en JSON, enregistré tel quel sur la ligne de commande, par exemple les identifiants de lots et les quantités |

Toute autre réponse, par exemple un total des quantités incorrect, une clé en double ou un prix négatif, lève `UnexpectedValueException`. Une erreur de l’écouteur ne peut donc pas entraîner de vente au mauvais prix.

```php
use Illuminate\Support\Facades\Event;
use Seiger\sCommerce\Cart\CartLineParts;

Event::listen(CartLineParts::EVENT, function (array $payload) {
    $lots = MyLots::sellable($payload['product']->id); // du plus ancien au plus récent, avec id, quantity, price et markdown pour chaque lot
    if ($lots === []) {
        return null;
    }
    $parts = [];
    $left = $payload['quantity'];
    foreach ($lots as $lot) {
        $units = min($left, $lot->quantity);
        if ($units > 0) {
            $parts[] = array_filter([
                'key' => 'lot-' . $lot->id,
                'quantity' => $units,
                'priceAsFloat' => $lot->markdown ?? $lot->price,
                'oldPriceAsFloat' => $lot->markdown !== null ? $payload['pricing']['priceAsFloat'] : null,
                'label' => $lot->markdown !== null ? 'À consommer de préférence avant le ' . $lot->expiresAt->format('d.m H:i') : null,
                'allocation' => ['lots' => [['id' => $lot->id, 'quantity' => $units]]],
            ], static fn ($value) => $value !== null);
            $left -= $units;
        }
    }

    return $parts;
});
```

Chaque fraction devient une ligne du panier et de la commande.

- Sa clé `line_key` vaut `{productId}:{optionId}:{key}`, par exemple `5:0:lot-11`.
- Le prix, le montant, la TVA et les clés de consigne sont calculés par fraction. Les échanges d’emballages déclarés sont affectés aux fractions dans l’ordre.
- Chaque fraction contient `part_key` et, le cas échéant, `part_label` et `allocation`. Les e-mails de commande, la page de la commande dans le gestionnaire et le document imprimé affichent `part_label` sous le nom du produit.
- Dans le panier uniquement, `cart_quantity` représente la quantité totale de l’article. Le sélecteur de quantité d’une ligne fractionnée doit envoyer ce total, car `sCart::addProduct()` définit la quantité de l’article entier. La clé `cart_quantity` n’est pas enregistrée dans la commande.

Avant l’enregistrement de la commande, sCommerce recalcule les prix des lignes. Si la répartition a changé entre-temps, par exemple si un lot est épuisé, les clés des lignes ou les prix diffèrent. Le client reçoit alors `cart_changed` avec les nouvelles lignes et le total mis à jour.

L’écouteur doit également assurer la cohérence des autres règles de gestion des lots.

- **Stock.** Renvoyez la quantité disponible à la vente via `sCommerce.ResolveProductStock` ou un fournisseur de stock.
- **Prix catalogue.** Pour les fiches produit, renvoyez le prix de la première unité via `sCommerce.ResolveProductPrice`.
- **Déduction du stock.** Le fournisseur qui implémente `StockProviderInterface` lit `allocation` sur chaque ligne de commande et déduit les quantités par lot. sCommerce n’interprète pas ces affectations. En local, il continue à regrouper les fractions d’un même produit pour les déduire du stock.

Les clés des fractions restent côté serveur. Lors de l’enregistrement dans le gestionnaire, les lignes conservent les valeurs `part_key`, `part_label` et `allocation` associées à leur `line_key`. Les lignes ajoutées dans le gestionnaire en sont dépourvues. Si le gestionnaire modifie la quantité d’une ligne fractionnée, sa répartition reste inchangée et le fournisseur de stock reçoit `sCommerce.OrderUpdated`. Les commandes renouvelées conservent les prix et les libellés enregistrés, mais abandonnent `allocation`.

`sCommerce::supportsIntegration('line-parts')` indique si la fonctionnalité est prise en charge.

## Autres événements du gestionnaire et de la boutique

Pour écouter les événements du gestionnaire, utilisez le préfixe evolution. Les événements de tarification portent les noms exacts sCommerce.* sans ce préfixe. Côté navigateur, utilisez les fonctions de rappel ci-dessous. La structure de la réponse dépend de l’opération.

- `evolution.sCommerceManagerTabsEvent`
- `evolution.sCommerceManagerSettingsSaveEvent`
- `evolution.sCommerceAfterProductContentSave`
- `evolution.sCommerceAfterOrderSave` est un événement obsolète réservé au gestionnaire. Il se déclenche après un enregistrement réussi dans le formulaire de commande, un changement de statut groupé, l’action groupée « Marquer comme payée » ou le renouvellement de commandes. La commande enregistrée est transmise dans `item`. Pour les commandes passées en boutique, cet événement ne se déclenche pas. Utilisez les événements du domaine des commandes décrits plus haut.

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## sCommerce.ResolveCurrencies

Cet événement permet d’étendre, de remplacer ou de filtrer le répertoire des devises sans modifier `config/currencies.php`. Si le cache est vide, sCommerce charge le répertoire ISO, appelle les écouteurs dans leur ordre d’enregistrement, applique les paramètres du projet `sCommerce.currencies.<alpha>` et met la liste complète en cache pour environ un mois. Chaque écouteur reçoit `['currencies' => Collection]` avec le résultat du précédent et renvoie une nouvelle Collection ou null. Le filtre `getCurrencies($where)` s’applique après la mise en cache.

Voici un exemple d’écouteur qui ajoute une devise personnalisée.

```php
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
// Enregistrer dans le fournisseur de services du projet avant la première recherche de devise.
Event::listen('sCommerce.ResolveCurrencies', static function (array $payload): Collection {
    return $payload['currencies']->concat([[
        'name' => 'Euro Walraven',
        'alpha' => 'EUR_WAL',
        'numeric' => null,
        'symbol' => '€',
        'position' => 'before',
        'show' => 1,
        'thousands' => '&nbsp;',
        'decimals' => '.',
        'exp' => 2,
        'country' => [],
    ]]);
});
```

Les paramètres s’appliquent aussi aux devises ajoutées. Par exemple, `currencies.EUR_WAL.symbol` remplace le symbole fourni par l’écouteur. Les écouteurs ne s’exécutent que lors de la construction du cache partagé et doivent rester indépendants de l’utilisateur, de la session et de la requête. Enregistrez-les avant le premier accès au répertoire. Ne videz le cache ni à chaque requête ni depuis un écouteur. Après toute modification des données de l’écouteur, des paramètres ou du code, videz le cache système. La requête suivante reconstruira le répertoire. Une instance déjà chargée conserve sa liste en mémoire jusqu’à la fin de la requête.

Cet événement étend uniquement le répertoire. L’import de prix en devises personnalisées nécessite aussi la prise en charge de leurs codes dans les contrôles de l’API, le stockage de sPricing et la conversion. Après avoir installé cet événement, videz le cache des devises existant. Sinon, les écouteurs ne seront pas appelés avant sa reconstruction.
