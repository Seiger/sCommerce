---
id: methods
title: Methoden
sidebar_position: 11
---

## Grundlegende Funktionalität

### getProduct

Ruft ein Produkt anhand von ID und Sprache ab.

```php
$product = sCommerce::getProduct(1, 'uk');
```

### getProductByAlias

Ruft ein Produkt anhand seines Alias ab.

```php
$product = sCommerce::getProductByAlias('my-product-alias');
```

### getCategoryProducts

Liefert die Produkte einer bestimmten Kategorie.

```php
$products = sCommerce::getCategoryProducts(5, 10, 'uk');
```

## Technische Verfahren

### documentListing

Lädt die Produktliste aus dem Cache oder erstellt und speichert sie, wenn sie dort fehlt.

```php
$listing = sCommerce::documentListing();
```

### moduleUrl

`sCommerce::moduleUrl()` gibt den Modulpfad ohne CSRF-Token zurück. Verwenden Sie `\Seiger\sCommerce\Services\ManagerUrl::base(true)` für absolute Links in E-Mails. Der Webserver muss Anfragen an `<manager>/modules/<id>` an `<manager>/index.php` weiterleiten.

```php
$url = sCommerce::moduleUrl();
```

### config

Liest den Wert zum angegebenen Schlüssel aus der Konfigurationsdatei.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$friendlyUrlSuffix = sCommerce::config('basic.friendlyUrlSuffix');
```

## Zusätzliche Methoden

### getTreeActiveCategories

Ruft den Kategoriebaum mit seinen Unterkategorien rekursiv ab. Ist **sLang** installiert, gilt automatisch die aktuelle Sprache. Die Methode kann auch Template-Variablen (TVs) laden.

```php
$category = sCommerce::getTreeActiveCategories(10, 5, ['menu_main', 'menu_footer']);
```

- Das erste Argument ist die Kategorie-ID.
- Das optionale zweite Argument legt die Tiefe fest (Standardwert `10`).
- Das dritte Argument ist ein optionales Array von TV-Namen. Übersetzte Werte erfordern **sLang**.

### getCurrencies

Liefert alle verfügbaren Währungen.

```php
$currencies = sCommerce::getCurrencies();
```

### tabRender

Rendert einen Reiter für den Manager.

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

Das zweite Argument von `config()` legt einen Ersatzwert fest. Der Aufruf ändert die Einstellungen nicht.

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
