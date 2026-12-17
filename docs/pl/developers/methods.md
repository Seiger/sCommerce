---
id: methods
title: Metody
sidebar_position: 11
---

## Podstawowe funkcje

### getProduct

Pobiera produkt według podanego identyfikatora i języka.

```php
$product = sCommerce::getProduct(1, 'uk');
```

### getProductByAlias

Pobiera produkt na podstawie aliasu.

```php
$product = sCommerce::getProductByAlias('my-product-alias');
```

### getCategoryProducts

Pobiera produkty należące do wskazanej kategorii.

```php
$products = sCommerce::getCategoryProducts(5, 10, 'uk');
```

## Metody techniczne

### documentListing

Pobiera listę produktów z pamięci podręcznej lub zapisuje ją tam, jeśli jej brakuje.

```php
$listing = sCommerce::documentListing();
```

### moduleUrl

`sCommerce::moduleUrl()` zwraca ścieżkę do modułu bez tokena CSRF. Do tworzenia pełnych adresów URL w wiadomościach e-mail używaj `\Seiger\sCommerce\Services\ManagerUrl::base(true)`. Serwer WWW musi przekazywać żądania do `<manager>/modules/<id>` do skryptu `<manager>/index.php`.

```php
$url = sCommerce::moduleUrl();
```

### config

Pobiera wartość z pliku konfiguracyjnego na podstawie podanego klucza.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$friendlyUrlSuffix = sCommerce::config('basic.friendlyUrlSuffix');
```

## Dodatkowe metody

### getTreeActiveCategories

Rekurencyjnie pobiera drzewo kategorii i podkategorii. Jeśli zainstalowano **sLang**, automatycznie stosuje bieżący język. Może też wczytywać zmienne szablonu (TV).

```php
$category = sCommerce::getTreeActiveCategories(10, 5, ['menu_main', 'menu_footer']);
```

- Pierwszy argument to identyfikator kategorii.
- Drugi argument to opcjonalna głębokość drzewa, domyślnie `10`.
- Trzeci argument to opcjonalna tablica TV. Wypełnienie przetłumaczonych wartości wymaga **sLang**.

### getCurrencies

Pobiera listę wszystkich dostępnych walut.

```php
$currencies = sCommerce::getCurrencies();
```

### tabRender

Renderuje kartę panelu administracyjnego.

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

Drugi argument `config()` określa wartość zastępczą. Wywołanie nie zmienia ustawień.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$mainCurrency = sCommerce::config('currencies.main', 'USD');

$suffix = sCommerce::config('basic.friendlyUrlSuffix', '.html');
```

### Obsługa walut

```php
$currencies = sCommerce::getCurrencies();

$usd = $currencies->firstWhere('alpha', 'USD');
echo $usd['name']; // United States Dollar
```
