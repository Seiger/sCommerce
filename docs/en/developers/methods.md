---
id: methods
title: Methods
sidebar_position: 11
---

## Basic functionality

### getProduct

Find a product by ID and language.

```php
$product = sCommerce::getProduct(1, 'uk');
```

### getProductByAlias

Find a product by alias.

```php
$product = sCommerce::getProductByAlias('my-product-alias');
```

### getCategoryProducts

List products in the specified category.

```php
$products = sCommerce::getCategoryProducts(5, 10, 'uk');
```

## Technical methods

### documentListing

Read the product listing from cache or build it on a cache miss.

```php
$listing = sCommerce::documentListing();
```

### moduleUrl

`sCommerce::moduleUrl()` returns the manager path without a CSRF token. Use `\Seiger\sCommerce\Services\ManagerUrl::base(true)` for absolute links in emails. The web server must route `<manager>/modules/<id>` to `<manager>/index.php`.

```php
$url = sCommerce::moduleUrl();
```

### config

Read a configuration value by key.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$friendlyUrlSuffix = sCommerce::config('basic.friendlyUrlSuffix');
```

## Additional methods

### getTreeActiveCategories

Build a category tree recursively, including subcategories. With **sLang** installed, the method automatically uses the current language. It can also load template variables.

```php
$category = sCommerce::getTreeActiveCategories(10, 5, ['menu_main', 'menu_footer']);
```

- The first argument is the category ID.
- The second argument is the depth (default `10`).
- The third argument is an optional array of template variable names. Translated values require **sLang**.

### getCurrencies

List available currencies.

```php
$currencies = sCommerce::getCurrencies();
```

### tabRender

Render a manager tab.

```php
$view = sCommerce::tabRender('mypage', 'template', $data, 'Title', 'icon', 'help');
```

## Examples

### Products in a category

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

### Reading configuration

The second argument of `config()` is a fallback value. It does not write settings.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$mainCurrency = sCommerce::config('currencies.main', 'USD');

$suffix = sCommerce::config('basic.friendlyUrlSuffix', '.html');
```

### Finding a currency

```php
$currencies = sCommerce::getCurrencies();

$usd = $currencies->firstWhere('alpha', 'USD');
echo $usd['name']; // United States Dollar
```
