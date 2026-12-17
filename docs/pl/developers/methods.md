---
id: methods
title: Metody
sidebar_position: 11
---

## Podstawowa funkcjonalność

### getProduct

Znajdź produkt według ID i języka.

```php
$product = sCommerce::getProduct(1, 'uk');
```

### getProductByAlias

Znajdź produkt pod pseudonimem.

```php
$product = sCommerce::getProductByAlias('my-product-alias');
```

### getCategoryProducts

Lista produktów według rozmiaru strony, kategorii i języka.

```php
$products = sCommerce::getCategoryProducts(5, 10, 'uk');
```

## Metody techniczne

### documentListing

Przeczytaj listę produktów z pamięci podręcznej lub zbuduj ją na braku pamięci podręcznej.

```php
$listing = sCommerce::documentListing();
```

### moduleUrl

`sCommerce::moduleUrl()` zwraca ścieżkę menedżera bez żetonu CSRF. Użyj `\Seiger\sCommerce\Services\ManagerUrl::base(true)` dla linków absolutnych w e-mailach. Serwer sieciowy musi przekierować `<manager>/modules/<id>` do `<manager>/index.php`.

```php
$url = sCommerce::moduleUrl();
```

### config

Odczyt wartości konfiguracyjnej według klucza.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$friendlyUrlSuffix = sCommerce::config('basic.friendlyUrlSuffix');
```

## Dodatkowe metody

### getTreeActiveCategories

Zbuduj drzewo kategorii w bieżącym języku. Dzięki **sLang** możesz również zażądać przetłumaczonych zmiennych szablonu.

```php
$category = sCommerce::getTreeActiveCategories(10, 5, ['menu_main', 'menu_footer']);
```

- Pierwszy argument to kategoria ID.
- Drugim argumentem jest głębokość (domyślnie `10`).
- Trzecim argumentem jest opcjonalna tablica nazw zmiennych szablonów. Przetłumaczone wartości wymagają **sLang**.

### getCurrencies

Lista dostępnych walut.

```php
$currencies = sCommerce::getCurrencies();
```

### tabRender

Wypożycz kartę menedżera.

```php
$view = sCommerce::tabRender('mypage', 'template', $data, 'Title', 'icon', 'help');
```

## Przykłady

### Produkty w kategorii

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

### Odczyt konfiguracji

Drugi argument `config()` jest wartością wsteczną. Nie zapisuje ustawień.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$mainCurrency = sCommerce::config('currencies.main', 'USD');

$suffix = sCommerce::config('basic.friendlyUrlSuffix', '.html');
```

### Znalezienie waluty

```php
$currencies = sCommerce::getCurrencies();

$usd = $currencies->firstWhere('alpha', 'USD');
echo $usd['name']; // United States Dollar
```
