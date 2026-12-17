---
id: developers
title: Developer Guide
sidebar_position: 4
---

# Developer guide

Use `sCommerce` for the catalog, `sCart` for the cart and `sCheckout` for checkout. `getProduct` takes a numeric ID. `getProducts` accepts IDs or a query, not a filter array. Use `texts()` for product texts, `categories()` for category assignments, `attrValues` for attribute values and `activeReviews` for published reviews. The `category` accessor returns an ID.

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

## Frontend

The package handles `data-sc-buy`, `data-sc-remove`, `data-sc-fast-buy` and `data-sc-quantity`. Put the quantity input next to the buy button so the script can find it. Register callbacks after the package scripts load. Legacy `CustomEvent` support is deprecated.

```html
<div>
  <input type="number" value="1" min="1">
  <button type="button" data-sc-buy="123">Buy</button>
</div>
```

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## Guides

- [Development workflow](./workflow.md)
- [Catalog API](./integration.md)
- [API / sApi](./api.md)
- [Events](./events.md)
- [Exchange rates](./currencies.md)
- [Payment](./payments/index.md)
- [Delivery](./delivery-widgets.md)
- [CSV import and export](../admin/import-export.md)

Use the API integration guide for sApi and the separate sCommerce API package. Customer login/profile pages, external payment gateways and delivery providers are supplied by the project or their integration packages.
