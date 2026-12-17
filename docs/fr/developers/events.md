---
id: events
title: Événements
sidebar_position: 9
---

> La version 1.5.0 est prévue et non publiée. Voir le [Politique de publication API](../developer-guide.md).

Les événements d'Evo fournissent une implémentation simple de modèle d'observateur, vous permettant de vous abonner et d'écouter les différents événements qui se produisent dans votre application. En utilisant les événements, il est pratique de gérer des paramètres sCommerce supplémentaires. Ci-dessous une liste d'événements réservés.

## Interface gestionnaire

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

Enregistrez le plugin dans le projet avant que l'événement ne s'enflamme. L'événement d'économie de produit fournit `product` et `text`. Pour les changements de panier, utilisez `sCommerce.onAddedToCart` et `sCommerce.onRemovedFromCart` dans le navigateur. Écoutez `sCommerce.OrderCreated` et `sCommerce.OrderUpdated` sur le serveur pour gérer les commandes.

```php
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

Event::listen('evolution.sCommerceAfterProductSave', static function (array $params) {
    Log::info('Product saved', ['product_id' => $params['product']->id]);
});
```

## Prix du panier

`sPriceResolver` est le seul point de résolution des prix pour le modèle de produit, boutique, panier et commande. Lorsque `sPricing` est installé, il reçoit le contexte utilisateur actuel et peut retourner un prix personnel ou cumulatif applicable. Les données des pages cachées restent neutres pour l'utilisateur; le prix contextuel est appliqué pendant la demande, de sorte que les données de cache partagées ne peuvent pas exposer le prix d'un client à un autre.

Lorsque `sPricing` n'est pas disponible ou n'a pas de prix applicable, sCommerce utilise le résolveur historique des prix de détail:

- `price_special` est utilisé lorsqu'il est supérieur à `0` et inférieur à `price_regular`;
- Sinon, `price_regular` est utilisé.

Les prix de gros sont contrôlés du côté serveur, pas à partir des données de demande frontale. Ceci maintient les totaux de chariot et de caisse protégés contre la manipulation côté client.

### Mode de tarification de la session

Utilisez la façade `sCart` pour passer de la session client actuelle à la tarification de gros :

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setPriceMode('wholesale');
```

Réinitialiser la session à la tarification de détail par défaut :

```php
sCart::clearPriceMode();
```

Les prix de gros utilisent la même règle que les prix de détail:

- `price_opt_special` est utilisé lorsqu'il est supérieur à `0` et inférieur à `price_opt_regular`;
- Sinon, `price_opt_regular` est utilisé.

### Prix avec ou sans TVA

Depuis 1.4.0, la vitrine peut afficher les prix avec VAT (brut) ou sans VAT (net). Les prix des produits sont stockés avec VAT; ceci est affiché uniquement, et le prix facturé dans le panier et au moment de la commande est toujours le prix stocké.

Paramètres (**Paramètres  Produit**) :

- **Prix sans VAT** (`product.vat_display_on`, désactivé par défaut) active la fonctionnalité. Pendant qu'il est éteint, les paramètres ci-dessous sont cachés, les prix sont toujours affichés avec VAT, les clés d'affichage sont égales aux prix facturés et `scommerce/vat-display` répond `404`;
- **Taux VAT, %** (`product.vat_rate`, par défaut `0`) : le taux inclus dans les prix des produits. Avec `0`, le prix net est égal au prix brut;
- **Prix par défaut** (`product.vat_display`, `gross` ou `net`, par défaut `gross`) : la valeur par défaut pour les visiteurs qui n'ont pas choisi, e.g. `net` pour une boutique B2B. Elle n'affecte que la vitrine;
- **Sans VAT** dans **Présentation de la liste des produits** (`products.show_field_price_net`, par défaut) : une colonne de liste de produits du gestionnaire avec le prix sans VAT et l'accise de détail incluse (`sProduct::priceNetTo()`), alors que les prix sans VAT sont activés.

Les valeurs par défaut des produits vendus par mesure et l'arrondi à l'étape par unité ont leur propre bloc **Quantités mesurées** sur la même page de paramètres.

Le prix net est `round(gross / (1 + rate / 100), 2)`. Les modèles lisent ces valeurs :

| Où | Clés |
|---|---|
| `sProduct` (pages produits) | `$product->displayPrice`, `displayPriceAsFloat`, `displayOldPrice`, `priceNet`, `priceNetAsFloat`, `priceGross`, `priceGrossAsFloat`, `oldPriceNet`, `vatRate`; `$product->vatPricing()` renvoie toutes les clés à la fois |
| `sCommerce::productCards()` (listes) | `displayPrice`, `displayOldPrice`, `priceNet`, `priceGross`, leurs variantes `AsFloat`, `vatRate`, `vatDisplay` |
| `sCart::getMiniCart()` articles | les mêmes touches plus `sumNet`, `sumNetAsFloat`, `displaySum`, `displaySumAsFloat` |
| `sCart::getMiniCart()` totaux | `totalSumNet`, `totalSumNetFormatted`, `totalSumDisplay`, `totalSumDisplayFormatted`, `vatDisplay` |

Les clés existantes `price`, `priceAsFloat`, `sum` et `totalSum` conservent les prix facturés. Les valeurs affichées ne sont pas stockées dans les lignes de commande.

Basculer le visiteur actuel sur le serveur :

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setVatDisplay('net');   // or 'gross'
sCart::getVatDisplay();        // 'net'
sCart::clearVatDisplay();      // back to the shop default
```

Une bascule de vitrine peut afficher `mode=gross|net` à `scommerce/vat-display` (route `sCommerce.vatDisplay`). Il répond avec `vatDisplay` et la mise à jour `miniCart`.

#### sCommerce.ResolveProductVatRate

Retourner un autre taux pour un produit, par exemple un taux réduit. Les données contiennent `product`, `optionId` et `rate` (le prix du magasin). La première réponse numérique de `0` à `100` est utilisée ; retournez `null` pour conserver le taux d'achat.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductVatRate', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'BOOK-') ? 10 : null;
});
```

#### sCommerce.ResolveVatDisplay

Remplacez le mode d'affichage, par exemple pour afficher les prix nets aux clients professionnels connectés. Les données contiennent `mode` (le choix de session ou le magasin par défaut). La première réponse `gross` ou `net` est utilisée.

```php
Event::listen('sCommerce.ResolveVatDisplay', function (array $payload) {
    $userId = (int) evo()->getLoginUserID('web');
    return $userId && in_array($userId, config('shop.business_customers', []), true) ? 'net' : null;
});
```

`sCommerce::supportsIntegration('vat-display')` rapports de soutien.

#### Droits d’accise au détail

Certaines marchandises (par exemple l'alcool, le tabac et le carburant) sont assujetties à une taxe d'accise sur le prix de détail avec VAT et imprimées séparément sur le reçu. Le prix stocké l'inclut, donc le prix facturé ne change pas.

- **Droits d’accise au détail** (`product.retail_excise_on`, désactivé par défaut) active la fonctionnalité. Pendant qu'il est éteint, aucune accise n'est calculée ou stockée et son réglage de taux est masqué.
- **Taux d'accises sur les ventes au détail, %** (`product.retail_excise_rate`, par défaut `0`) définit un taux à l'échelle de la boutique. Habituellement, il reste `0`, et un écouteur `sCommerce.ResolveProductRetailExciseRate` renvoie le taux pour les produits affectés. Sa charge utile contient `product`, `optionId` et `rate` ; la première réponse numérique de `0` à `100` est utilisée.
- Pour un prix stocké P et un taux d'accise r, l'accise est `round(P × r / (100 + r), 2)`. Le prix sans VAT exclut alors également l'accise: `round((P − excise) / (1 + VAT / 100), 2)`. Par exemple, avec VAT 23 % et l'accise 5 %, un prix de 129.15 contient une accise de 6.15 et un prix sans VAT de 100.00.
- Touches d'affichage: `retailExciseRate`, `retailExciseAmount` et `retailExciseAmountAsFloat` sur les produits, fiches de listage et articles de panier; `sumRetailExcise` et `sumRetailExciseAsFloat` sur les articles de panier; `totalRetailExcise` et `totalRetailExciseFormatted` dans le mini-cart.
- Les lignes de commande de ces produits stockent `retail_excise_rate` et `retail_excise_amount` (l'accise incluse dans le total de la ligne) pour le reçu. Le montant est recalculé lorsqu'un gestionnaire modifie les lignes ou enregistre une commande répétée. La page de commande du gestionnaire et le document d'impression l'affichent sous la forme **Y compris accises sur le détail**.

```php
Event::listen('sCommerce.ResolveProductRetailExciseRate', function (array $payload) {
    return in_array($payload['product']->sku, ['BEER-05', 'WINE-07'], true) ? 5 : null;
});
```

`sCommerce::supportsIntegration('retail-excise')` rapports de soutien.

### sCommerce.ResolveProductDeposit

Renvoie le dépôt de conteneur remboursable par unité d'un produit, par exemple un dépôt de bouteille. Il est expédié uniquement lorsque **Consigne des emballages réutilisables** est activé. Les données contiennent `product`, `optionId`, `currency` et `deposit` (le **Dépôt conteneur** du produit converti en `currency`). La première réponse numérique non négative est utilisée ; retourne `null` pour la conserver. Voir [Consigne des emballages réutilisables](payments/index.md#consigne-des-emballages-réutilisables).

```php
Event::listen('sCommerce.ResolveProductDeposit', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'WATER-19') ? 250 : null;
});
```

### sCommerce.CheckoutValidationRules

`getValidationRules(array $data, string $context = 'default')` est la source unique des règles standard, de livraison et de plugin. La caisse normale utilise les champs utilisateur, de livraison et de paiement; la caisse rapide utilise les champs quantité, téléphone et email. Les fonctions de livraison/paiement désactivées ne nécessitent pas la méthode correspondante. Les deux ensembles incluent un tableau de produits et des règles de quantité entière.

La charge utile Laravel Event contient `data`, `rules` passé par référence et `context` (`default` par défaut, `quick` pour les commandes rapides). Modifier `rules` en place; les valeurs de retour sont ignorées. Plus tard, les écouteurs voient des changements antérieurs. Un interrupteur sélectionne les règles de base; d'autres contextes commencent par des règles de caisse normales et restent disponibles pour les plugins.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.CheckoutValidationRules', function (array $params): void {
    if ($params['context'] === 'default') $params['rules']['user.email'] = 'nullable|email';
    $params['rules']['products'][] = function ($field, $items, $fail) {
        // Project checks; call $fail('Message') to reject.
    };
});
```

`setOrderData()` maintient son comportement de mise à jour partielle : seules les règles pour les champs soumis sont appliquées. `processOrder()` valide les données de commande du serveur préparées en fonction de la même règle définie avant la persistance et le paiement, y compris lorsqu'il est appelé directement. La caisse rapide invoque le validateur et cet événement une fois, après avoir préparé les lignes de produits du serveur. Les quantités soumises restent non fondues en entrée et en ligne; la conversion en entier, les totaux et les dépôts d'un seul produit sont validés avec succès. Demande-fournie `products` sont ignorés et remplacés par les lignes de produit ou de chariot; les formulaires partiels sans produits sautent cette règle. Le paquet ne contient aucun attribut ou classe de stratégie minimum spécifique au projet.

Depuis 1.5.0, la vitrine est vérifiée avant l'enregistrement d'une commande :

- `processOrder()` re-prix les lignes qu'il a gardées depuis `initCheckout()` avec les prix courants, publication, stock et monnaie. Quand quelque chose diffère, il stocke les lignes actuelles et échoue avec `error_code` `cart_changed` et les nouveaux `products` et `cost`; le client confirme à nouveau la commande. Les lignes au-dessus du stock échouent avec `out_of_stock`, en commandes rapides aussi.
- Le coût de livraison est recalculé sur chaque `setOrderData()` et à nouveau dans `processOrder()`, et converti de la monnaie de coût de la méthode dans la devise de commande. Une tentative ratée laisse les données de caisse comme il était, donc une réessayer n'ajoute jamais la livraison deux fois.
- Les produits non publiés ne peuvent pas être ajoutés au panier ou commandés. Commandes rapides sans `productId` commander le panier; toute autre valeur qu'un nombre entier est un produit inconnu. Les quantités de pièces s'arrêtent à 1,000,000, et un prix négatif d'un écouteur ne diminue jamais un total.
- Les routes `scommerce/process-order` et `scommerce/quick-order` renvoient la commande sous la forme de `sOrder::toCustomerArray()` (pas de notes de gestionnaire, historique ou `meta`) et permettent les commandes `orders.rate_limit` par adresse IP en 10 minutes (par défaut 10, 0 = aucune limite, **Réglages  Panier et commandes**); au-dessus, elles répondent `429` avec `error_code` `rate_limited`.

Ces trois événements utilisent les noms exacts documentés sur cette page, sans le préfixe `evolution.`. Les noms d'événements de prix précédents `evolution.sCommerceResolveProductPriceMode` et `evolution.sCommerceResolveProductPrice` ne sont plus expédiés ; mettez à jour les écouteurs du projet et sPricing avec sCommerce.

### sCommerce.ResolveProductPriceMode

Expédié par `sCart` lors de l'ajout d'un produit ou de la lecture du mini-cart, et par `sCheckout` lors de la résolution d'un prix de produit pour une commande rapide. La première réponse de chaîne non vide est utilisée : `wholesale` et `opt` se normalisent à `wholesale` ; toute autre chaîne se normalise à `auto` (insensible à la casse, espace blanc environnant ignoré). Retourne `null` pour conserver le mode de session à moins qu'un autre écouteur ne l'écrase. Cet événement ne modifie pas la session.

Utilisez cet événement pour remplacer le mode de prix de session pour un produit spécifique.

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

Les données contiennent :

- `product` : modèle de produit actuel ;
- `optionId`: option chariot ID;
- `priceMode` : résolution du mode session avant remplacement au niveau du produit.

### sCommerce.ResolveProductPrice

Expédié par `sPriceResolver::resolve()` après résolution du prix de base/promotion. Les données incluent `product` (objet produit), `optionId` (ID de l’option, par défaut `0`), `priceMode` (`auto` ou `wholesale`), `currency` (code de la devise affichée) et `pricing` (tableau initial avec `priceMode`, `priceAsFloat`, `oldPriceAsFloat`, `price`, `oldPrice`). Les montants doivent être retournés dans la devise affichée.

La première réponse numérique ou tableau est appliquée ; les réponses ne sont pas fusionnées entre les écouteurs. Une réponse numérique définit le prix actuel et réinitialise l'ancien prix à `0`. Un tableau remplace uniquement les clés fournies. Retournez `null` pour laisser le prix inchangé et permettre à un autre écouteur de le fournir. Tous les écouteurs sont envoyés avant que leurs réponses ne soient inspectées. `sPricing` écoute cet événement et retourne `priceAsFloat` et `oldPriceAsFloat` ; considérez l'ordre d'enregistrement lors de l'ajout d'un autre fournisseur de prix.


Utilisez cet événement lorsqu'un projet doit définir un prix entièrement personnalisé pour un produit spécifique.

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

L'écouteur peut retourner soit un prix numérique, soit un tableau avec l'une des touches suivantes :

- `priceMode`
- `price`
- `priceAsFloat`
- `oldPrice`
- `oldPriceAsFloat`

Si les valeurs `price` ou `oldPrice` formatées sont omises, sCommerce les formate à partir des valeurs numériques.

## Événements du domaine des commandes

Depuis 1.3.15, sCommerce envoie des événements de commande dactylographiés à partir du modèle `sOrder`. Ils couvrent la caisse de vitrine, les commandes rapides, les pages de paiement et les rappels, le formulaire de commande du gestionnaire, les actions en vrac, les commandes répétées et tout autre code qui enregistre les commandes via Eloquent. Utilisez-les au lieu de `evolution.sCommerceAfterOrderSave` dans le nouveau code.

Comme les événements de tarification, ces noms n'ont pas de préfixe `evolution.`. Chaque écouteur reçoit un tableau associatif.

| Événement | Expédié quand | Clés supplémentaires |
|---|---|---|
| `sCommerce.OrderCreated` | Un ordre a été créé | néant |
| `sCommerce.OrderUpdated` | Colonnes d'ordre changées | `changes` |
| `sCommerce.OrderStatusChanged` | `status` modifié | `oldStatus`, `newStatus`, `oldStatusKey`, `newStatusKey` |
| `sCommerce.OrderPaymentStatusChanged` | `payment_status` modifié | `oldPaymentStatus`, `newPaymentStatus`, `oldPaymentStatusKey`, `newPaymentStatusKey` |
| `sCommerce.OrderCancelled` | `status` devient `ORDER_STATUS_CANCELED` | `previousStatus` |
| `sCommerce.OrderDeleted` | Un ordre a été effacé ou supprimé de force | `forced` (`false` pour une suppression douce) |

Chaque charge utile contient :

- `event` : l'objet événement (`Seiger\sCommerce\Events\Order*`) ;
- `order` contient une copie `sOrder` indépendante de la ligne validée au moment de l’enregistrement du changement. Utilisez-le uniquement pour lire les données. Ne l'enregistrez pas et relisez la commande lorsque vous avez besoin de son état actuel;
- `orderId`, `orderUuid`, `reference`, `status`, `paymentStatus`, `cost`, `currency`, `isQuick`, `siteKey` (ordre `domain`);
- `environment`: `live`, ou `test` pour les commandes d'un [Paiement de test fiable](#contexte-de-commande-vérifié);
- `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`: le contexte du changement (voir ci-dessous);
- `eventId` (UUID v4) et `occurredAt` (UTC, par example `2026-10-20T08:15:30.123Z`).

`changes` mappe chaque colonne modifiée en `['old' => ..., 'new' => ...]`, avec JSON colonnes décodées. `updated_at` n'est jamais inclus. Les clés d'état sont des noms de machines non traduits dérivés des constantes, par exemple `canceled`, `ready_for_shipment`, `paid` ou `authorized`. Vous pouvez les obtenir avec `sOrder::orderStatusKey()` et `sOrder::paymentStatusKey()`. Un changement d'état de paiement est un changement de la projection de commande, pas une preuve que l'argent a été capturé.

Les nouvelles commandes reçoivent un UUID dans `s_orders.uuid` lorsque la colonne existe. Les commandes existantes ne sont pas remplies et peuvent conserver `NULL`. L'ordre local `id` reste la clé stable pour les intégrations; `uuid` et `reference` sont des identifiants supplémentaires.

### Règles de transmission des événements

- Les événements ne sont envoyés qu'après l'engagement de la transaction de base de données. Les changements annulés ne produisent jamais d'événements.
- À l'intérieur d'une portée d'événement, les événements sont mis en mémoire tampon jusqu'à la fin de la portée externe. Ils sont ensuite fusionnés pour chaque ordre : `OrderCreated` absorbe les mises à jour ultérieures et transmet le snapshot final. Plusieurs événements `OrderUpdated`, `OrderStatusChanged` ou `OrderPaymentStatusChanged` deviennent un événement de la première ancienne valeur à la dernière nouvelle valeur. Une valeur qui retourne à sa valeur d'origine est abandonnée. `OrderCancelled` et `OrderDeleted` ne sont jamais fusionnés.
- Pour chaque commande, les événements sont expédiés dans cet ordre : créé, mis à jour, statut modifié, statut de paiement modifié, annulé, supprimé. Les commandes conservent l'ordre dans lequel elles ont été modifiées.
- Une exception d'écoute est enregistrée sur le canal `scommerce` et ne transforme pas une action de paiement ou de gestionnaire réussie en erreur. Les événements ultérieurs sont toujours expédiés. Les autres écouteurs de l'événement défaillant ne sont pas appelés après l'exception.
- Ne retournez pas `false` d'un écouteur : Laravel arrête d'appeler les écouteurs restants de cet événement.
- Les requêtes directes `DB::table('s_orders')->update()` contournent les événements du modèle.
- L'expédition se produit dans le même processus PHP et n'est pas une boîte de sortie durable. Si une intégration ne doit pas perdre des changements, elle a besoin de son propre stockage durable et d’une réconciliation périodique.

### Portée des événements

`Seiger\sCommerce\Events\EventScope` indique aux écouteurs qui a fait le changement. sCommerce utilise ces valeurs `source` : `storefront`, `storefront_quick`, `storefront_pay`, `payment_callback`, `manager`, `manager_bulk_status`, `manager_bulk_menu`, `manager_repeat`, `manager_payment_action`, `manager_container_return`, `manager_shipment`, `offline_settlement` et `system` (la valeur par défaut lorsqu'aucune portée n'est ouverte).

Le code qui écrit des commandes au nom d'une intégration devrait ouvrir sa propre portée. Les écouteurs peuvent alors ignorer les changements causés par leurs propres écritures :

```php
use Seiger\sCommerce\Events\EventScope;

EventScope::run('erp', 0, function () use ($order) {
    $order->status = \Seiger\sCommerce\Models\sOrder::ORDER_STATUS_SHIPPED;
    $order->save();
}, correlationId: $flowId, causationId: $remoteEventId, integrationActor: 'erp-sync');
```

`correlationId` et `causationId` sont des chaînes opaques jusqu'à 64 caractères. Les portées imbriquées héritent de l'acteur, de la corrélation, de la causalité et de l'intégration lorsqu'elles ne sont pas spécifiées. `EventScope::run()` ferme toujours la portée ; lorsque vous utilisez `EventScope::begin()`, appelez `end()` dans un bloc `finally`.

### Exemple d’écouteur

Placez les écouteurs dans `core/custom/packages/main/plugins/sCommerceEvents.php` lorsque le fournisseur de services principal charge cet annuaire :

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.OrderStatusChanged', function (array $payload) {
    if ($payload['integrationActor'] === 'erp-sync') {
        return; // Ignore the echo of our own write.
    }

    if ($payload['newStatusKey'] === 'canceled') {
        // Notify an external system about $payload['orderId'] / $payload['orderUuid'].
    }
});
```

### Détection du support

Détecter la fonctionnalité au lieu de comparer les versions des packages :

```php
use Seiger\sCommerce\sCommerce;

$supported = class_exists(sCommerce::class)
    && defined(sCommerce::class . '::INTEGRATION_EVENTS_VERSION')
    && sCommerce::supportsIntegration('order-events');
```

`sCommerce::INTEGRATION_EVENTS_VERSION` (actuellement `1`) ne change que lorsque les charges utiles changent de manière incompatible. `sCommerce::integrationFeatures()` répertorie les clés de fonctionnalité disponibles, par exemple `line-identity`, `fulfilment-modes`, `line-tax-data` et `checkout-context`.

## Événements du registre des paiements

Depuis 1.3.15, chaque écriture dans le registre des paiements (`s_order_payments`) envoie un événement, quel que soit le code utilisé. Ils suivent les mêmes règles de livraison que les événements de commande : après commit uniquement, jamais pour les écritures retournées, avec le même contexte de portée d'événement. Les événements de paiement ne sont jamais fusionnés.

| Événement | Expédié quand | Clés supplémentaires |
|---|---|---|
| `sCommerce.PaymentRecorded` | Une ligne de registre a été créée | néant |
| `sCommerce.PaymentStatusChanged` | La `status` d'une rangée de registres changée | `oldStatus`, `newStatus` |

Chaque charge utile contient :

- `event` et `payment` (copie détachée `sOrderPayment` pour lecture seulement);
- `paymentId`, `orderId`, `orderUuid`, `sequence`, `kind`, `status`, `provider`, `providerRef`, `parentProviderRef`, `metadata`;
- `amount` et `amountMinor` (unités mineures entières, par exemple cents), et `currency`;
- les clés de contexte `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` et `occurredAt`.

Un changement de statut qui modifie également le statut de paiement de l'ordre est suivi par `sCommerce.OrderPaymentStatusChanged`. `sCommerce::supportsIntegration('payment-ledger-api')` signale le soutien. Voir [Enregistrement des paiements](payments/index.md#enregistrement-des-paiements-api-du-registre) pour le API qui écrit le grand livre.

## Événement de l’échéancier

### sCommerce.ResolvePaymentSchedule

Expédié une fois pour chaque nouvelle commande (paiement et commande rapide) avant d'être enregistré. Un écouteur peut diviser le coût de la commande en un dépôt et un paiement final:

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolvePaymentSchedule', function (array $payload) {
    // $payload['order'] is the unsaved sOrder; $payload['schedule'] is passed by reference.
    $payload['schedule'] = [
        ['kind' => 'deposit', 'amount' => 30, 'due' => 'checkout'],
        ['kind' => 'final', 'amount' => $payload['order']->cost - 30, 'due' => 'manual'],
    ];
});
```

Sans écouteurs, l'horaire reste vide et le coût total est facturé comme avant. Voir [Calendriers de paiement](payments/index.md#échéanciers-acompte-et-solde) pour le format de l'article et comment les méthodes de paiement reçoivent `payment_request`.

## Lignes de commande, traitement et taxes

Depuis 1.4.0, chaque nouvel ordre passe ces crochets avant qu'il ne soit d'abord enregistré, dans cet ordre: `sCommerce.ResolveCheckoutContext`, `sCommerce.ResolveOrderTaxes`, `sCommerce.BeforeOrderCreate`, `sCommerce.ResolvePaymentSchedule`. `sCommerce.OrderCreated` suit après commit.

### sCommerce.ResolveLineIdentity

Expédié par `OrderLineIdentity::resolve()` pour chaque nouvelle ligne de commande: lignes de panier, la commande rapide d'un seul produit, la recherche de produits du gestionnaire et les lignes de commande répétée qui n'ont pas encore d'identité. Les données contiennent `product`, `optionId` (option de chariot id, `0`  none) et `identity`, passée par référence.

Les écouteurs peuvent changer `sku` (l'effective SKU, par exemple une variante SKU) et `gtin` seulement. sCommerce restaure ensuite `line_key`, `product_id`, `option_id` et `product_sku`, de sorte qu'ils ne peuvent pas être usurpés. Voir [Instantané d’une ligne de commande](integration.md#instantané-dune-ligne-de-commande) pour toutes les clés.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveLineIdentity', function (array $payload) {
    if ($payload['optionId'] === 3) {
        $payload['identity']['sku'] = $payload['product']->sku . '-RED';
    }
});
```

### sCommerce.ResolveProductFulfilment

Expédié par `sProduct::fulfilment($optionId)`. Les données contiennent `product`, `optionId` et `fulfilment` (`['shipping' => bool, 'inventory' => bool]`). Par défaut, les produits des types **Virtuel** et **Service** ne sont ni expédiés ni comptés dans les stocks ; tous les autres produits le sont. Activez ces types dans les paramètres du produit (**Types disponibles**) pour les sélectionner sur un produit.

La première réponse du tableau remplace la valeur par défaut ; une clé qu'il omet conserve la valeur par défaut. Retourne `null` pour conserver le défaut.

```php
Event::listen('sCommerce.ResolveProductFulfilment', function (array $payload) {
    if ($payload['product']->sku === 'GIFT-CARD') {
        return ['shipping' => false];
    }
    return null;
});
```

Le résultat est stocké sur chaque panier et ligne de commande comme `requires_shipping` et `tracks_inventory`:

- le panier limite la quantité à l'inventaire uniquement pour les lignes suivies, de sorte qu'un service avec inventaire `0` peut être commandé;
- avec `basic.deliveries_on`, le paiement nécessite une méthode de livraison uniquement lorsqu'au moins une ligne nécessite l'expédition. Sinon, la règle `delivery.method` est supprimée avant `sCommerce.CheckoutValidationRules`, aucun frais de livraison n'est ajouté et la commande stocke `delivery_info = {"method": "", "required": false, "cost": 0}`;
- `sCheckout::requiresDelivery()` signale la décision, et `initCheckout()` la renvoie sous le nom `requiresDelivery`, de sorte qu'un modèle peut masquer l'étape de livraison.

Les lignes de commandes créées avant 1.4.0 n'ont pas de drapeaux et sont comptabilisées comme expédiées et suivies.

### sCommerce.ResolveOrderTaxes

Expédié une fois pour chaque nouvelle commande (paiement et commande rapide) avant d'être enregistré. sCommerce ne calcule jamais les taxes : un écouteur les fournit. Les données contiennent `order` (le `sOrder`), `lines` et `totals` non enregistrés (tous deux passés par référence) et `source` (`storefront` ou `storefront_quick`).

Les écouteurs peuvent définir ces touches facultatives sur chaque ligne de `lines` :

| Clé | Type |
|---|---|
| `tax_rate` | float, pourcentage |
| `tax_code` | chaîne, jusqu'à 32 caractères |
| `unit_price_net` | flotteur, prix unitaire sans taxe |
| `unit_price_gross` | flotteur, prix unitaire avec taxe |
| `tax_amount` | float, taxe de toute la ligne |
| `prices_include_tax` | bool |
| `retail_excise_amount` | float, accise de détail incluse dans le total de la ligne |

`totals` est stocké dans la colonne `s_orders.totals`. Touches prises en charge: `subtotal_net`, `subtotal_gross`, `shipping_net`, `shipping_gross`, `shipping_tax_rate`, `discount_gross`, `tax_total`, `grand_total`, `retail_excise_total` (flottes) et `prices_include_tax` (bool). sCommerce met `retail_excise_amount` sur les lignes avec une accise de détail avant cet événement, afin que les écouteurs le voient et peuvent le remplacer.

Les valeurs du mauvais type, les autres clés, les lignes ajoutées et les changements de prix ou de quantités sont ignorés. L'ordre `cost` n'est jamais changé; lorsque `totals.grand_total` diffère de plus de `0.01`, un avertissement est enregistré sur le canal `scommerce`. Sans écouteurs, `totals` reste `NULL` et les lignes sont inchangées.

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

Expédié juste avant qu'une nouvelle commande ou une commande rapide ne soit d'abord enregistrée. Les données contiennent `order` (le `sOrder`), `data` (les données de paiement, sans les indicateurs d'environnement client) et `source`. Les écouteurs peuvent définir des attributs d'ordre. Stockez les champs de projet, comme une date de réservation ou l'adresse d'une tâche, dans la colonne JSON `s_orders.meta`; la page de commande du gestionnaire affiche `meta` en lecture seule.

```php
Event::listen('sCommerce.BeforeOrderCreate', function (array $payload) {
    $meta = $payload['order']->meta ?? [];
    $meta['booking'] = ['date' => $payload['data']['booking_date'] ?? '', 'slot' => '09:00-11:00'];
    $payload['order']->meta = $meta;
});
```

`meta.integration` est réservé au contexte de paiement (voir ci-dessous) ; les écouteurs ne peuvent pas le modifier.

## Contexte de commande vérifié

Le site reste toujours en ligne. Un utilisateur de confiance, par exemple un compte QA, peut passer des commandes de test sur la vitrine en direct tandis que tous les autres visiteurs continuent à acheter en direct. sCommerce résout l'environnement de chaque nouvelle commande sur le serveur; la saisie du client ne le sélectionne jamais.

### sCommerce.ResolveCheckoutContext

Expédié par caisse vitrine (`processOrder()`) et commandes rapides avant validation du mode de paiement, avant enregistrement de la commande et avant tout paiement ou email. Les données contiennent `data` (les données de paiement), `source` et `context`, passées par référence. Le contexte par défaut est `['environment' => 'live', 'actorId' => <logged-in web or manager user id, 0 for guests>]`.

Un écouteur qui a vérifié le droit de l'utilisateur sur le serveur peut définir :

- `environment`: `live` ou `test`;
- `reference`: une chaîne opaque ou un tableau allant jusqu'à 2 KB, par exemple la connexion sandbox à utiliser;
- `testRecipients`: adresses e-mail qui reçoivent les e-mails de commande d'une commande test;
- `refusal` : message affiché au client. Le paiement s'arrête avant la commande, le paiement et tout e-mail, par exemple lorsqu'un paiement test ne peut pas être isolé pour le collecteur sélectionné.

sCommerce valide alors le contexte : tout autre environnement est refusé plutôt que traité comme live, les invités ne peuvent pas obtenir `test`, et `actorId` et `source` proviennent toujours de la demande. Les clés qu'un client pourrait utiliser pour réclamer un environnement (`environment`, `test`, `is_test`, `test_mode`, `sandbox`, `livemode`, `checkout_context`, `meta`, `integration` et leurs formulaires camelCase) sont supprimées des données avant que les écouteurs et les méthodes de paiement ne les voient.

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

- Les méthodes de paiement le reçoivent en tant que `checkout_context` dans `processPayment()`, à partir du paiement et des liens payants qui envoient `order`, celui qui ouvre le lien. Choisissez sandbox ou live credentials à partir de celui-ci, jamais à partir de l'utilisateur actuel.
- Une commande test envoie ses e-mails de commande uniquement à `testRecipients` (aucun lorsqu'il est vide), jamais à la boutique ou au client.
- Les ordres de test ne sont jamais réglés par règlement hors ligne, et ils sont laissés en dehors des mesures du tableau de bord et de la liste des ordres. La liste des commandes affiche un lien **Commandes d'essai** pour les voir, et une commande de test affiche un badge **TEST**.
- Les requêtes `sOrder::live()` et `sOrder::test()` s'étendent, et `$order->isTest()` vérifie un ordre. Les événements de commande portent `environment`.
- Une entrée de registre dont `metadata.environment` diffère de l'environnement de l'ordre est rejetée (voir [Enregistrement des paiements](payments/index.md#métadonnées)).

Les contextes de test ont besoin de la colonne `s_orders.meta` ; exécutez les migrations sCommerce. Sans elle, les contrôles de test sont refusés et les contrôles en direct continuent. `sCommerce::supportsIntegration('checkout-context')` signale le soutien.

## Événements d’expédition

### sCommerce.ShipmentUpdated

Depuis 1.4.0, un envoi qui est créé, ou dont le statut, le numéro de suivi ou URL, le transporteur, le service, les articles ou les dates changent, envoie `sCommerce.ShipmentUpdated`. Il suit les règles de livraison des événements de la commande : after commit only, avec le contexte de portée de l'événement, et jamais fusionné. Une écriture répétée avec les mêmes données n'envoie rien.

Les données contiennent :

- `event` et `shipment` (copie détachée `sOrderShipment` pour lecture seulement);
- `shipmentId`, `shipmentUuid`, `sequence`, `orderId`, `orderUuid`, `environment` (`live` ou `test`, à partir de la commande);
- `created` (bool), `oldStatus` (`null` lors de la création) et `newStatus`;
- `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `shippedAt`, `deliveredAt` (UTC, par example `2026-10-21T08:00:00Z`), `metadata`;
- `fullyShipped` et `fullyDelivered`: si tous les produits expédiés de la commande sont couverts par des colis envoyés ou livrés à ce moment;
- `shipmentSource` et `externalRef`: le système qui a écrit l'envoi et son identifiant;
- les clés de contexte `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` et `occurredAt`. `source` est la portée de l'événement, comme pour tous les autres événements; ce n'est pas le `shipmentSource` de l'expédition.

L'événement d'expédition est expédié avant les événements de commande qu'il provoque, par exemple `sCommerce.OrderStatusChanged` à *Expédié*. Voir [Expéditions et suivi](deliveries.md#expéditions-et-suivi-api-et-événements) pour le API. `sCommerce::supportsIntegration('shipments')` signale le soutien.

## Événements de stock

### sCommerce.ResolveProductStock

Depuis 1.4.0, le panier demande à `Seiger\sCommerce\Services\StockResolver::available()` combien d'unités d'un produit il peut ajouter. Le premier entier renvoyé par un écouteur `sCommerce.ResolveProductStock` gagne ; `null` permet la réponse de l'écouteur suivant. Les données contiennent `product`, `modificationId` (toujours `0` : une option de panier n'est pas une modification), `quantity` (le `s_products.inventory` local) et `context` (`optionId` et le `quantity` demandé). Un fournisseur d'actions lié est demandé avant les écouteurs, et l'inventaire local est utilisé lorsque personne ne répond.

```php
Event::listen('sCommerce.ResolveProductStock', function (array $payload) {
    return $payload['product']->sku === 'GIFT-CARD' ? 1000 : null;
});
```

### Source des stocks

Un paquet peut faire un système externe, par exemple un ERP, la source de stock en liant `Seiger\sCommerce\Interfaces\StockProviderInterface` dans son fournisseur de services: `app()->bind(StockProviderInterface::class, ErpStock::class)`. Au plus un fournisseur est utilisé.

- `available(sProduct $product, int $modificationId = 0, array $context = []): ?int` renvoie la quantité, ou `null` pour utiliser les écouteurs, puis l'inventaire local.
- `commit(sOrder $order): bool` et `release(sOrder $order): bool` sont appelés lorsque la réduction de stock sur les commandes est activée (voir [Configuration](../configuration.md#stocks)). Retourne `true` lorsque le fournisseur a traité la commande; sCommerce ne change alors aucun stock local. Un ordre est libéré par celui qui l'a commis : un ordre que sCommerce a décrémenté localement est restauré localement sans demander au fournisseur.
- Les deux méthodes peuvent fonctionner à nouveau après un échec ou un crash, elles doivent donc être idempotentes par ordre, par exemple codées par l'ordre UUID.

### Mise à jour du stock

`Seiger\sCommerce\Services\StockWriter::set($productOrId, $quantity, 0, 'erp', $availability)` fixe l'inventaire et, le cas échéant, la disponibilité (`0` non disponible, `1` en stock, `2` sur commande) d'un produit. Une variante GROUP est sa propre ligne de produit: passez le produit de la variante. Un `modificationId` non nul est rejeté, car les lignes `s_product_modifications` n'ont pas d'identité propre. Une écriture qui ne change rien n'enregistre aucun événement. Rien dans les valeurs de stock des caches principaux, donc aucun cache n'est effacé; les écouteurs de `sCommerce.ProductStockChanged` peuvent effacer leurs propres caches.

### sCommerce.ProductStockChanged

Depuis 1.4.0, un changement de `s_products.inventory` ou `s_products.availability` envoie `sCommerce.ProductStockChanged`, celui qui l'a écrit: le formulaire du produit, l'importation CSV, `StockWriter` ou une réduction du stock d'une commande. Il suit les règles de livraison des événements de la commande : after commit only, avec le contexte de portée de l'événement. Les modifications d'un produit dans une portée d'événement sont fusionnées à partir de l'ancienne ancienne aux dernières nouvelles valeurs, et une fusion qui ne change rien est abandonnée.

Les données contiennent `event`, `productId`, `modificationId` (toujours `0`), `sku`, `oldQuantity`, `newQuantity`, `oldAvailability`, `newAvailability`, `stockSource` (source de l’écriture `manager`, `import`, `order`, source passée à `StockWriter` ou source du contexte des événements pour les autres sauvegardes du modèle) et les clés de contexte `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` et `occurredAt`. Les réductions de stock et les retours de commandes s'exécutent dans l'événement scope source `inventory`.

Pour les produits vendus au poids, à la longueur, au volume ou au nombre, toutes les quantités de stock (inventaire, événements, commits et `available()` du fournisseur) sont des unités de base: grammes, millimètres, millilitres ou articles. Voir [Quantités mesurées](measured-quantities.md#stocks-et-expéditions).

### Mise à jour du stock après modification d’une commande

Depuis 1.4.0, lorsqu'un gérant change les produits d'une commande dont le stock sCommerce a été réduit localement, le stock suit la même demande: `StockCommitter::adjust($order)` prend ou retourne la différence pour les lignes modifiées, ajoutées et retirées, pour les produits mesurés comme pour les pièces. Les quantités réelles de lignes mesurées ajustent le stock de la même manière. Lorsqu'un produit a trop peu de stock pour une augmentation, la modification n'est pas enregistrée. Les commandes engagées par un fournisseur d'actions ne sont pas ajustées localement; le fournisseur voit `sCommerce.OrderUpdated`. Un retour ultérieur restaure exactement les quantités ajustées. Avant 1.4.0 les modifications du gestionnaire n'ont pas changé le stock réduit.

`sCommerce::supportsIntegration('stock-provider')` rapports de soutien.

## Fractionner les lignes du panier

### sCommerce.SplitCartLine

Depuis 1.4.0, un écouteur peut vendre une entrée de panier (un produit avec une option et une quantité) en plusieurs lignes de commande avec des prix différents. sCommerce lui-même n'a pas de lots en stock; cet événement permet à un lot ou à un adaptateur ERP d'appliquer ses propres règles. Cas typiques :

- Produits soumis à accise dont le prix est fixé par lot : les unités du lot plus ancien sont vendues à leur prix avant l'ouverture du lot suivant.
- Périssables : les unités d’un lot proches de sa date et de son heure d’expiration sont vendues en premier à un prix de markdown, le reste de la même entrée au prix régulier.
- Les marchandises qui doivent provenir d'un lot, comme les tuiles d'une nuance: l'écouteur nomme le lot sur la ligne.

Le panier, le passage de commande et la commande rapide d’un produit déclenchent l’événement pour chaque entrée après calcul du prix. Les données comprennent `product`, `optionId`, `quantity` (en unités de base pour les produits vendus à la mesure), `currency` et `pricing` (prix calculé, voir [sCommerce.ResolveProductPrice](#scommerceresolveproductprice)). Le premier écouteur qui renvoie un tableau décide. Renvoyez `null` pour garder une seule ligne.

La réponse est une liste de pièces dont les quantités s'additionnent à la quantité d'entrée:

| Clé | Requis | Signification |
|---|---|---|
| `key` | oui | Unique dans l'entrée: 1 à 40 lettres, chiffres, `.`, `_` ou `-`, par exemple `lot-11` |
| `quantity` | oui | Nombre entier positif |
| `priceAsFloat` | non | Prix unitaire en `currency`; sans elle, la pièce a le prix de l'entrée |
| `oldPriceAsFloat` | non | Prix d'un markdown ; uniquement avec `priceAsFloat`, par défaut aucun |
| `label` | non | Texte jusqu'à 255 caractères pour le client et le gestionnaire, par exemple `Best before 27.10 18:00` |
| `allocation` | non | Tableau JSON-encodable stocké sur la ligne de commande telle quelle, par exemple les identifiants de lot et les quantités |

Toute autre réponse, telle que des quantités avec une somme différente, une clé en double ou un prix négatif, lance `UnexpectedValueException`, de sorte qu'une erreur d'écoute n'est jamais vendue à un prix incorrect.

```php
use Illuminate\Support\Facades\Event;
use Seiger\sCommerce\Cart\CartLineParts;

Event::listen(CartLineParts::EVENT, function (array $payload) {
    $lots = MyLots::sellable($payload['product']->id); // oldest first, each with id, quantity, price, markdown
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
                'label' => $lot->markdown !== null ? 'Best before ' . $lot->expiresAt->format('d.m H:i') : null,
                'allocation' => ['lots' => [['id' => $lot->id, 'quantity' => $units]]],
            ], static fn ($value) => $value !== null);
            $left -= $units;
        }
    }

    return $parts;
});
```

Chaque partie devient un panier et une ligne de commande:

- Son `line_key` est `{productId}:{optionId}:{key}`, par example `5:0:lot-11`.
- Son prix, sa somme, VAT et ses clés de dépôt sont calculés pour la pièce. Les échanges de conteneurs déclarés remplissent les pièces dans l'ordre.
- Il porte `part_key`, `part_label` (lorsque donné) et `allocation` (lorsqu'il est donné). Les e-mails de commande, l'écran de commande du gestionnaire et le formulaire d'impression affichent `part_label` sous le titre du produit.
- Dans le panier seulement, `cart_quantity` est la quantité de l'entrée entière. Un contrôle de quantité d'une ligne fractionnée doit envoyer cette quantité d'entrée, car `sCart::addProduct()` fixe la quantité de l'entrée, pas d'une partie. `cart_quantity` n'est pas stocké sur les commandes.

Le paiement des prix de ses lignes à nouveau avant d'enregistrer la commande. Lorsque la division a changé entre-temps, par exemple un lot épuisé, les clés de ligne ou les prix diffèrent, et le client obtient `cart_changed` avec les nouvelles lignes et le total.

L'écouteur doit également rendre les autres règles du lot cohérentes:

- **Stock.** Renvoyez la quantité disponible à la vente via `sCommerce.ResolveProductStock` ou un fournisseur de stock.
- **Prix catalogue.** Pour les fiches produit, renvoyez le prix de la première unité via `sCommerce.ResolveProductPrice`.
- **Déduction du stock.** Le fournisseur qui implémente `StockProviderInterface` lit `allocation` sur chaque ligne de commande et déduit les quantités par lot. sCommerce n’interprète pas ces affectations. En local, il continue à regrouper les fractions d’un même produit pour les déduire du stock.

Les clés partielles restent sur le serveur : lorsqu'un gestionnaire enregistre une commande, les lignes conservent les `part_key`, `part_label` et `allocation` stockées sous leur `line_key`, et les lignes ajoutées dans le gestionnaire n'en ont aucune. Un gestionnaire qui change la quantité d'une ligne fractionnée change la ligne, pas son allocation; le fournisseur d'actions voit `sCommerce.OrderUpdated`. Les commandes répétées conservent les prix et les étiquettes stockés, mais laissent tomber `allocation`.

`sCommerce::supportsIntegration('line-parts')` rapports de soutien.

## Événements supplémentaires de manager et frontend

Les événements du gestionnaire utilisent le préfixe evolution. avec les écouteurs d'événements Laravel. Les événements de tarification utilisent leur nom littéral sCommerce.* sans ce préfixe. Les callbacks frontaux utilisent les noms ci-dessous ; n'en déduisez pas que chaque callback a les mêmes champs de réponse.

- `evolution.sCommerceManagerTabsEvent`
- `evolution.sCommerceManagerSettingsSaveEvent`
- `evolution.sCommerceAfterProductContentSave`
- `evolution.sCommerceAfterOrderSave`: héritage et gestionnaire seulement. Il se déclenche après des sauvegardes réussies dans le formulaire de commande du gestionnaire, des changements d'état en vrac, des «marques comme payées» en vrac et des commandes répétées, avec l'ordre enregistré comme `item`. Il ne se déclenche pas pour les commandes en vitrine; utilisez les événements du domaine de commande ci-dessus.

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## sCommerce.ResolveCurrencies

Étendre, remplacer ou filtrer le répertoire des devises partagées sans modifier `config/currencies.php`. Lors d'une panne de cache, sCommerce charge le répertoire ISO, appelle chaque écouteur dans l'ordre d'enregistrement, applique les paramètres du projet `sCommerce.currencies.<alpha>` et cache la liste complète pendant environ un mois. Chaque écouteur reçoit `['currencies' => Collection]` contenant le résultat de l'écouteur précédent et peut retourner une collection de remplacement ou null. Le filtre optionnel `getCurrencies($where)` fonctionne après la mise en cache.

Exemple d'implémentation d'écouteur qui ajoute une devise personnalisée :

```php
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
// Register in the project service provider before the first currency lookup.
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

Les paramètres s'appliquent également aux lignes personnalisées : par exemple, `currencies.EUR_WAL.symbol` peut remplacer le symbole de l'écouteur. Les écouteurs s'exécutent uniquement lors de la reconstruction du cache partagé et ne doivent pas dépendre des utilisateurs, des sessions ou des demandes. Ne videz pas le cache à chaque demande ou à l'intérieur de l'écouteur. Enregistrez les écouteurs avant toute recherche de devise. Après avoir mis à jour les données d'écoute, les paramètres du projet ou le code d'écoute, utilisez le nettoyage du cache système. La requête suivante reconstruit le répertoire ; une instance déjà chargée conserve sa liste en mémoire jusqu'à la fin de la requête.

Ce hook étend le répertoire uniquement. Validation de les données API, stockage et conversion sPricing doivent supporter séparément les codes personnalisés avant d'importer les prix en eux. Effacer le cache de devises existant après l'installation de ce crochet afin qu'une liste précédemment mise en cache ne contourne pas les écouteurs.
