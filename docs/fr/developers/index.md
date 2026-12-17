---
id: developers
title: Guide du développeur
sidebar_position: 4
---

# Guide du développeur

Utilisez `sCommerce` pour le catalogue, `sCart` pour le panier et `sCheckout` pour la commande. `getProduct` attend un ID numérique. Passez à `getProducts` des ID ou une requête et non un tableau de filtres. Utilisez `texts()` pour les textes, `categories()` pour les catégories, `attrValues` pour les valeurs des attributs et `activeReviews` pour les avis publiés. `category` renvoie un ID.

```php
use Seiger\sCommerce\Facades\sCommerce;
use Seiger\sCommerce\Facades\sCart;

$products = sCommerce::getCategoryProducts(24, $categoryId, evo()->getLocale());
$product = sCommerce::getProduct(123, evo()->getLocale());
if ($product->id) {
    $title = $product->pagetitle;
    $price = $product->priceTo('UAH');
}
$miniCart = sCart::getMiniCart();
```

## Interface de la boutique

Le paquet gère `data-sc-buy`, `data-sc-remove`, `data-sc-fast-buy` et `data-sc-quantity`. Placez le champ de quantité à côté du bouton d’achat pour que le script le trouve. Enregistrez les fonctions de rappel après le chargement des scripts du paquet. La prise en charge de l’ancien mécanisme `CustomEvent` est obsolète.

```html
<div>
  <input type="number" value="1" min="1">
  <button type="button" data-sc-buy="123">Buy</button>
</div>
```

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## Guides

- [Processus de développement](./workflow.md)
- [Catalogue API](./integration.md)
- [API / sApi](./api.md)
- [Événements](./events.md)
- [Taux de change](./currencies.md)
- [Paiement](./payments/index.md)
- [Livraison](./delivery-widgets.md)
- [CSV importation et exportation](../admin/import-export.md)

Consulter le guide API pour sApi et le paquet sCommerce API séparé. Authentification, profil client et prestataires de paiement/livraison relèvent du projet ou des extensions.
