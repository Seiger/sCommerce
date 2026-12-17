---
id: methods
title: Méthodes
sidebar_position: 11
---

## Fonctionnalité de base

### getProduct

Trouvez un produit par ID et la langue.

```php
$product = sCommerce::getProduct(1, 'uk');
```

### getProductByAlias

Trouvez un produit par alias.

```php
$product = sCommerce::getProductByAlias('my-product-alias');
```

### getCategoryProducts

Liste des produits par taille de page, catégorie et langue.

```php
$products = sCommerce::getCategoryProducts(5, 10, 'uk');
```

## Méthodes techniques

### documentListing

Lisez la liste de produits à partir du cache ou créez-la sur un cache miss.

```php
$listing = sCommerce::documentListing();
```

### moduleUrl

`sCommerce::moduleUrl()` retourne le chemin du gestionnaire sans jeton CSRF. Utilisez `\Seiger\sCommerce\Services\ManagerUrl::base(true)` pour les liens absolus dans les courriels. Le serveur web doit router `<manager>/modules/<id>` vers `<manager>/index.php`.

```php
$url = sCommerce::moduleUrl();
```

### config

Lire une valeur de configuration par clé.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$friendlyUrlSuffix = sCommerce::config('basic.friendlyUrlSuffix');
```

## Méthodes supplémentaires

### getTreeActiveCategories

Construire un arbre de catégorie dans la langue courante. Avec **sLang**, vous pouvez également demander des variables de modèle traduites.

```php
$category = sCommerce::getTreeActiveCategories(10, 5, ['menu_main', 'menu_footer']);
```

- Le premier argument est la catégorie ID.
- Le deuxième argument est la profondeur (par défaut `10`).
- Le troisième argument est un tableau optionnel de noms de variables de gabarit. Les valeurs traduites nécessitent **sLang**.

### getCurrencies

Liste des devises disponibles.

```php
$currencies = sCommerce::getCurrencies();
```

### tabRender

Rendre un onglet gestionnaire.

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

Le deuxième argument de `config()` est une valeur de recul. Il n'écrit pas les paramètres.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$mainCurrency = sCommerce::config('currencies.main', 'USD');

$suffix = sCommerce::config('basic.friendlyUrlSuffix', '.html');
```

### Trouver une monnaie

```php
$currencies = sCommerce::getCurrencies();

$usd = $currencies->firstWhere('alpha', 'USD');
echo $usd['name']; // United States Dollar
```
