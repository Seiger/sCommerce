---
id: getting-started
title: Getting Started
sidebar_position: 2
---

# Getting started

sCommerce provides a product catalog, cart, checkout and order management for Evolution CMS. The interface and available tabs depend on store configuration and installed integrations.

## Requirements

- PHP **8.4+**
- Evolution CMS **3.5.8+**
- Composer

## Installation

Run these commands from the root of your Evolution CMS project. Review the published files before overwriting local customizations. Use `--force` only when necessary.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Admin guide

Install the package, run migrations and open Modules → Commerce in the manager. Configure the catalog root, available currencies and main currency in Settings. Create category resources in the Evolution CMS resource tree, then create products in Commerce.

Enter the product name on the content tab for the appropriate language. Set the SKU, alias, availability, price and currency. Select a primary category and any additional categories. Add images through sGallery, publish the product and check its storefront page.

## Primary and additional categories

The Category field sets the primary category. The Additional categories field excludes the primary category and updates as soon as you change it. In multisite mode, each domain has its own primary category.

## Developer guide

Use `sCommerce` for the catalog, `sCart` for the cart and `sCheckout` for checkout. `getProduct` takes a numeric ID. Pass IDs or a query to `getProducts` instead of a filter array. Use `texts()` for product texts, `categories()` for category assignments, `attrValues` for attribute values and `activeReviews` for published reviews. The `category` accessor returns an ID.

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

The API integration guide covers sApi and the separate sCommerce API package. Your project or its extensions provide customer authentication, customer profiles, external payment gateways and delivery services.

- [Admin guide](./admin/index.md)
- [Development workflow](./developers/workflow.md)
- [API / sApi](./developers/api.md)
