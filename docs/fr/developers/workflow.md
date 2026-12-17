---
id: workflow
title: Processus de développement
sidebar_position: 1
---

# Processus de développement

1. Configurez une instance de test du CMS et installez le paquet avec les commandes du guide de démarrage.
2. Définissez les ressources du catalogue, langues, domaines, devises et modes de livraison et de paiement.
3. Créez les produits dans le gestionnaire ou utilisez l’exemple de modèle ci-dessous dans une commande autorisée du projet.
4. Créez les modèles de boutique avec les services de catalogue, de panier et de commande. Ajoutez si nécessaire l’authentification et les prestataires du projet.
5. Vérifiez les catégories affectées, les prix, les stocks, le passage de commande et les callbacks. Testez l’export et l’import CSV sur une base de test avant d’utiliser les données de production.
6. Relisez les modifications, suivez la procédure de déploiement du projet et exécutez uniquement les migrations et les étapes de publication nécessaires.

## Installation

Exécutez ces commandes dans le projet Evolution CMS installé. Vérifiez les fichiers publiés avant de remplacer les personnalisations locales. N’utilisez `--force` qu’en cas de nécessité.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Produit

Utilisez `sCommerce` pour le catalogue, `sCart` pour le panier et `sCheckout` pour la commande. `getProduct` attend un ID numérique. Passez à `getProducts` des ID ou une requête et non un tableau de filtres. Utilisez `texts()` pour les textes, `categories()` pour les catégories, `attrValues` pour les valeurs des attributs et `activeReviews` pour les avis publiés. `category` renvoie un ID.

```php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Seiger\sCommerce\Models\sProduct;
use Seiger\sCommerce\Models\sProductTranslate;

$categoryId = 123; // Ressource de catégorie existante dans le projet.
$locale = evo()->getLocale();
$product = DB::transaction(function () use ($categoryId, $locale) {
    $product = new sProduct();
    $product->uuid = (string) Str::uuid();
    $product->alias = 'example-product'; // Utilisez un alias unique.
    $product->sku = 'EXAMPLE-001';
    $product->published = 1;
    $product->availability = sProduct::AVAILABILITY_IN_STOCK;
    $product->inventory = 10;
    $product->price_regular = 100;
    $product->currency = 'UAH';
    $product->save();

    $text = new sProductTranslate();
    $text->product = $product->id;
    $text->lang = $locale;
    $text->pagetitle = 'Produit d’exemple';
    $text->content = '<p>Description du produit.</p>';
    $text->save();

    $scope = evo()->getConfig('check_sMultisite', false)
        ? 'primary_' . evo()->getConfig('site_key', 'default') : 'primary';
    $product->categories()->sync([$categoryId => ['scope' => $scope, 'position' => 0]]);
    return $product;
});
```

## Interface de la boutique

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

Le paquet gère `data-sc-buy`, `data-sc-remove`, `data-sc-fast-buy` et `data-sc-quantity`. Placez le champ de quantité à côté du bouton d’achat pour que le script le trouve. Enregistrez les fonctions de rappel après le chargement des scripts du paquet. La prise en charge de l’ancien mécanisme `CustomEvent` est obsolète.

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## Guides

- [Catégorie principale et catégories supplémentaires](../admin/products.md)
- [Importation et exportation CSV](../admin/import-export.md)
- [Événements](./events.md)
- [Paiement](./payments/index.md)
- [API / sApi](./api.md)

Le guide d’intégration de l’API présente sApi et le paquet distinct sCommerce API. Le projet ou les paquets d’intégration ajoutent l’authentification et le profil du client, les passerelles de paiement externes et les prestataires de livraison.
