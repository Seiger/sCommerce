---
id: methods
title: Methoden
sidebar_position: 11
---

## Grundlegende Funktionalität

### getProduct

Finden Sie ein Produkt von ID und Sprache.

```php
$product = sCommerce::getProduct(1, 'uk');
```

### getProductByAlias

Finden Sie ein Produkt durch Alias.

```php
$product = sCommerce::getProductByAlias('my-product-alias');
```

### getCategoryProducts

Produkte nach Seitengröße, Kategorie und Sprache auflisten.

```php
$products = sCommerce::getCategoryProducts(5, 10, 'uk');
```

## Technische Verfahren

### documentListing

Lesen Sie die Produktliste aus dem Cache oder bauen Sie sie auf einem Cache Miss.

```php
$listing = sCommerce::documentListing();
```

### moduleUrl

`sCommerce::moduleUrl()` gibt den Managerpfad ohne CSRF-Token zurück. Verwenden Sie `\Seiger\sCommerce\Services\ManagerUrl::base(true)` für absolute Links in E-Mails. Der Webserver muss `<manager>/modules/<id>` auf `<manager>/index.php` führen.

```php
$url = sCommerce::moduleUrl();
```

### config

Lesen Sie einen Konfigurationswert nach Schlüssel.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$friendlyUrlSuffix = sCommerce::config('basic.friendlyUrlSuffix');
```

## Zusätzliche Methoden

### getTreeActiveCategories

Erstellen Sie einen Kategoriebaum in der aktuellen Sprache. Mit **sLang** können Sie auch übersetzte Vorlagenvariablen anfordern.

```php
$category = sCommerce::getTreeActiveCategories(10, 5, ['menu_main', 'menu_footer']);
```

- Das erste Argument ist die Kategorie ID.
- Das zweite Argument ist die Tiefe (default `10`).
- Das dritte Argument ist ein optionales Array von Variablennamen der Vorlage. Übersetzte Werte erfordern **sLang**.

### getCurrencies

Liste der verfügbaren Währungen.

```php
$currencies = sCommerce::getCurrencies();
```

### tabRender

Geben Sie einen Manager-Rechner.

```php
$view = sCommerce::tabRender('mypage', 'template', $data, 'Title', 'icon', 'help');
```

## Beispiele

### Produkte in einer Kategorie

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

### Konfiguration auslesen

Das zweite Argument von `config()` ist ein Fallback-Wert. Es schreibt keine Einstellungen.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$mainCurrency = sCommerce::config('currencies.main', 'USD');

$suffix = sCommerce::config('basic.friendlyUrlSuffix', '.html');
```

### Eine Währung finden

```php
$currencies = sCommerce::getCurrencies();

$usd = $currencies->firstWhere('alpha', 'USD');
echo $usd['name']; // United States Dollar
```
