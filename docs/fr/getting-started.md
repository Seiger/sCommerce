---
id: getting-started
title: Premiers pas
sidebar_position: 2
---

# Premiers pas

sCommerce fournit un catalogue de produits, un panier et des outils de passage et de gestion des commandes pour Evolution CMS. L’interface et les onglets disponibles dépendent des paramètres de la boutique et des intégrations installées.

## Exigences

- PHP **8.4+**
- Evolution CMS **3.5.8+**
- Composer

## Installation

Exécutez ces commandes dans le projet Evolution CMS installé. Vérifiez les fichiers publiés avant de remplacer les personnalisations locales. N’utilisez `--force` qu’en cas de nécessité.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Guide d’administration

Installez le paquet, exécutez les migrations et ouvrez Modules → Commerce dans le gestionnaire. Dans les paramètres, définissez la racine du catalogue, les devises disponibles et la devise principale. Créez les catégories dans l’arborescence des ressources d’Evolution CMS, puis les produits dans Commerce.

Saisissez le nom du produit dans l’onglet de contenu de la langue correspondante. Indiquez la référence SKU, l’alias, la disponibilité, le prix et la devise. Sélectionnez une catégorie principale et, si nécessaire, des catégories supplémentaires. Ajoutez les images via sGallery, publiez le produit et vérifiez sa page dans la boutique.

## Catégorie principale et catégories supplémentaires

Le champ Catégorie définit la catégorie principale. Le champ Catégories supplémentaires exclut la catégorie principale et se met à jour dès qu’elle change. En mode multidomaine, chaque domaine a sa propre catégorie principale.

## Guide du développeur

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

Le guide d’intégration de l’API présente sApi et le paquet distinct sCommerce API. Le projet ou les paquets d’intégration ajoutent l’authentification et le profil du client, les passerelles de paiement externes et les prestataires de livraison.

- [Guide d’administration](./admin/index.md)
- [Processus de développement](./developers/workflow.md)
- [API / sApi](./developers/api.md)
