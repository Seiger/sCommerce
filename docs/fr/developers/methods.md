---
id: methods
title: Méthodes
sidebar_position: 11
---

## Fonctionnalité de base

### getProduct

Renvoie le produit correspondant à l’ID et à la langue indiqués.

```php
$product = sCommerce::getProduct(1, 'uk');
```

### getProductByAlias

Renvoie un produit à partir de son alias.

```php
$product = sCommerce::getProductByAlias('my-product-alias');
```

### getCategoryProducts

Renvoie les produits d’une catégorie donnée.

```php
$products = sCommerce::getCategoryProducts(5, 10, 'uk');
```

## Méthodes techniques

### documentListing

Récupère la liste des produits en cache ou la met en cache si elle est absente.

```php
$listing = sCommerce::documentListing();
```

### moduleUrl

`sCommerce::moduleUrl()` renvoie le chemin du module sans jeton CSRF. Utilisez `\Seiger\sCommerce\Services\ManagerUrl::base(true)` pour les liens absolus dans les e-mails. Le serveur web doit transmettre les requêtes adressées à `<manager>/modules/<id>` vers `<manager>/index.php`.

```php
$url = sCommerce::moduleUrl();
```

### config

Lit la valeur correspondant à la clé indiquée dans le fichier de configuration.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$friendlyUrlSuffix = sCommerce::config('basic.friendlyUrlSuffix');
```

## Méthodes supplémentaires

### getTreeActiveCategories

Récupère récursivement l’arborescence des catégories et sous-catégories. Si **sLang** est installé, la méthode applique automatiquement la langue actuelle. Elle peut aussi charger les variables de modèle (TV).

```php
$category = sCommerce::getTreeActiveCategories(10, 5, ['menu_main', 'menu_footer']);
```

- Le premier argument est l’ID de la catégorie.
- Le deuxième argument, facultatif, définit la profondeur (`10` par défaut).
- Le troisième argument est un tableau facultatif de variables de modèle (TV). Les valeurs traduites nécessitent **sLang**.

### getCurrencies

Renvoie la liste de toutes les devises disponibles.

```php
$currencies = sCommerce::getCurrencies();
```

### tabRender

Génère le rendu d’un onglet du panneau d’administration.

```php
$view = sCommerce::tabRender('mypage', 'template', $data, 'Title', 'icon', 'help');
```

## Exemples

### Produits dans une catégorie

```php
use Seiger\sCommerce\Facades\sCommerce;

class ProductController extends BaseController
{
    public function index()
    {
        $categoryId = evo()->documentIdentifier;
        $products = sCommerce::getCategoryProducts(10, $categoryId, 'uk');

        return view('products.index', compact('products'));
    }
}
```

### Lecture de la configuration

Le deuxième argument de `config()` définit la valeur de repli. Cet appel ne modifie pas les paramètres.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$mainCurrency = sCommerce::config('currencies.main', 'USD');

$suffix = sCommerce::config('basic.friendlyUrlSuffix', '.html');
```

### Utilisation des devises

```php
$currencies = sCommerce::getCurrencies();

$usd = $currencies->firstWhere('alpha', 'USD');
echo $usd['name']; // United States Dollar
```
