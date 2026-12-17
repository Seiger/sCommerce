---
id: workflow
title: Development Workflow
sidebar_position: 1
---

# Development workflow

1. Configure a test CMS and install the package using the commands in Getting started.
2. Define catalog resources, languages, domains, currencies, delivery and payment methods.
3. Create products in the manager or use the model example below in an authorized project command.
4. Build storefront templates with the catalog, cart and checkout services. Add authentication and provider integrations as needed.
5. Test category assignments, prices, stock states, checkout and callbacks. Run CSV export/import on a test database before using production data.
6. Review the changes and follow your project’s deployment process. Run the required migrations and publish the necessary files.

## Installation

Run these commands from the root of your Evolution CMS project. Review the published files before overwriting local customizations. Use `--force` only when necessary.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Product

Use `sCommerce` for the catalog, `sCart` for the cart and `sCheckout` for checkout. `getProduct` takes a numeric ID. Pass IDs or a query to `getProducts` instead of a filter array. Use `texts()` for product texts, `categories()` for category assignments, `attrValues` for attribute values and `activeReviews` for published reviews. The `category` accessor returns an ID.

```php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Seiger\sCommerce\Models\sProduct;
use Seiger\sCommerce\Models\sProductTranslate;

$categoryId = 123; // An existing category resource in this project.
$locale = evo()->getLocale();
$product = DB::transaction(function () use ($categoryId, $locale) {
    $product = new sProduct();
    $product->uuid = (string) Str::uuid();
    $product->alias = 'example-product'; // Use a unique alias.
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
    $text->pagetitle = 'Example product';
    $text->content = '<p>Product description.</p>';
    $text->save();

    $scope = evo()->getConfig('check_sMultisite', false)
        ? 'primary_' . evo()->getConfig('site_key', 'default') : 'primary';
    $product->categories()->sync([$categoryId => ['scope' => $scope, 'position' => 0]]);
    return $product;
});
```

## Frontend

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

The package handles `data-sc-buy`, `data-sc-remove`, `data-sc-fast-buy` and `data-sc-quantity`. Put the quantity input next to the buy button so the script can find it. Register callbacks after the package scripts load. Legacy `CustomEvent` support is deprecated.

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## Guides

- [Primary and additional categories](../admin/products.md)
- [CSV import and export](../admin/import-export.md)
- [Events](./events.md)
- [Payment](./payments/index.md)
- [API / sApi](./api.md)

The API integration guide covers sApi and the separate sCommerce API package. Your project or its extensions provide customer authentication, customer profiles, external payment gateways and delivery services.
