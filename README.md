# sCommerce for Evolution CMS
![Dashboard](https://github.com/user-attachments/assets/a03e4564-c087-4839-887f-b9c6106e85b8)

<details>
<summary>More screenshots</summary>

![List of Orders](https://github.com/user-attachments/assets/16031ada-cd5d-4c38-abf4-66d6031c666d)

![Order details](docs/en/assets/order-details.png)

![List of Products](https://github.com/user-attachments/assets/8dd1127c-5055-4795-954c-95eb75eadf31)

![Products by Category](https://github.com/user-attachments/assets/c6d9a6e3-aad4-4efd-b775-0ee626a4714c)

![sCommerce Settings block](https://github.com/user-attachments/assets/3c2283bf-a2b8-4af1-a01b-97e88b0ecc21)

</details>

[View the interactive screenshot gallery](https://seiger.github.io/sCommerce/#screenshots)

[![Latest Stable Version](https://img.shields.io/packagist/v/seiger/sCommerce?label=version)](https://packagist.org/packages/seiger/scommerce)
[![CMS Evolution](https://img.shields.io/badge/CMS-Evolution-brightgreen.svg)](https://github.com/evolution-cms/evolution)
[![PHP: 8.4, 8.5 and 8.6](https://img.shields.io/badge/PHP-8.4_%7C_8.5_%7C_8.6-777BB4?logo=php&logoColor=white)](#compatibility)
[![License](https://img.shields.io/packagist/l/seiger/scommerce)](https://packagist.org/packages/seiger/scommerce)
[![Issues](https://img.shields.io/github/issues/Seiger/sCommerce)](https://github.com/Seiger/sCommerce/issues)
[![Stars](https://img.shields.io/packagist/stars/Seiger/scommerce)](https://packagist.org/packages/seiger/scommerce)
[![Total Downloads](https://img.shields.io/packagist/dt/seiger/scommerce)](https://packagist.org/packages/seiger/scommerce)
![Made in Ukraine](https://img.shields.io/badge/made_in-Ukraine-ffd700.svg?labelColor=0057b7)

# Welcome to sCommerce!

**sCommerce** is a comprehensive e-commerce solution designed specifically for Evolution CMS. 
It provides a complete framework for building online stores with products, categories, orders, 
payments, inventory management, and many other features.

**sCommerce** stands as a comprehensive suite of **e-commerce** tools meticulously crafted
for Evolution CMS. Tailored to empower Evolution CMS users, this dynamic package
seamlessly integrates with the CMS platform, transforming it into a robust foundation
for online commerce. With a focus on delivering all the necessary tools, **sCommerce**
equips users with the essential features required to establish and manage a thriving
**e-commerce** presence. Whether you are a developer, website administrator, or content
management enthusiast, **sCommerce** provides a streamlined solution, unlocking the potential
of Evolution CMS for seamless and efficient **online commerce**.

## Features

- [x] [Order details](docs/en/user-guide.md) with customer, delivery and payment information, editable order lines and change history.
- [x] Order currency conversion at store rates with the original payment records preserved.
- [x] Order Status Management.
- [x] Bulk Order Actions, Status Changes and Export.
- [x] Repeat orders with a draft to review and links between the original and its copies.
- [x] Payment Ledger and Refund Recording.
- [x] Products Catalog.
- [x] Product position in each Category.
- [x] Primary and Additional Product Categories, including Multisite Scopes.
- [x] CSV Product Import and Export.
    - [x] Multilingual Content and SEO Fields (with sLang and sSeo).
    - [x] Product Galleries, Attributes and Category Assignments.
    - [x] Streaming and Temporary-table Import for Large Files.
- [x] Google Merchant XML Feeds with Multilingual and Multisite Support.
- [x] Products Types.
    - [x] Simple Type.
    - [x] Grouped Type.
    - [ ] Bundle Type.
    - [ ] Variable Type.
    - [ ] Optional Type.
    - [ ] Downloadable Type.
    - [ ] Virtual Type.
    - [ ] Service Type.
    - [ ] Subscription Type.
    - [ ] Preorder Type.
    - [ ] Custom Type.
- [x] Products Attributes.
    - [x] Number Attribute.
    - [x] Price Range Attribute.
    - [x] Checkbox Attribute.
    - [ ] Radio Attribute.
    - [x] Select Attribute.
    - [x] Multiselect Attribute.
    - [x] Text Attribute.
    - [ ] TextArea Attribute.
    - [ ] RichText Attribute.
    - [x] Color Attribute.
    - [ ] Date Attribute.
    - [ ] DateTime Attribute.
    - [ ] Image Attribute.
    - [ ] File Attribute.
    - [ ] Geolocation Attribute.
    - [ ] Constructor Attribute.
    - [x] Custom Attribute.
- [x] Duplicate Product.
- [x] Dynamic Filters for Product Search.
- [x] Dynamic Sort Products in Catalog.
- [ ] AI-Powered Product Search.
- [x] Customer Reviews and Ratings.
- [x] Wishlist and Favorites.
- [x] Checkout.
- [x] One Click Checkout.
- [ ] Promo Code System.
- [x] Plugin events.
    - [x] sCommerceManagerAddTabEvent.
    - [x] sCommerceManagerTabsEvent.
    - [x] sCommerceManagerSettingsSaveEvent.
    - [x] sCommerceFormFieldRender.
    - [x] sCommerceAfterProductSave.
    - [x] sCommerceAfterProductContentSave.
    - [x] sCommerceAfterProductDuplicate.
    - [x] sCommerceAfterOrderSave.
- [x] Pricing Extension Events (Laravel Event Dispatcher).
    - [x] sCommerce.ResolveProductPrice.
    - [x] sCommerce.ResolveProductPriceMode.
    - [x] sCommerce.ResolveProductVatRate.
    - [x] sCommerce.ResolveVatDisplay.
    - [x] sCommerce.ResolveProductRetailExciseRate.
    - [x] sCommerce.ResolveProductDeposit.
- [x] Order Domain Events (Laravel Event Dispatcher, after commit).
    - [x] sCommerce.OrderCreated.
    - [x] sCommerce.OrderUpdated.
    - [x] sCommerce.OrderStatusChanged.
    - [x] sCommerce.OrderPaymentStatusChanged.
    - [x] sCommerce.OrderCancelled.
    - [x] sCommerce.OrderDeleted.
- [x] Payment Ledger Events (Laravel Event Dispatcher, after commit).
    - [x] sCommerce.PaymentRecorded.
    - [x] sCommerce.PaymentStatusChanged.
- [x] Payment Schedule Event (Laravel Event Dispatcher).
    - [x] sCommerce.ResolvePaymentSchedule.
- [x] Order Line, Fulfilment and Tax Events (Laravel Event Dispatcher).
    - [x] sCommerce.ResolveLineIdentity.
    - [x] sCommerce.ResolveProductFulfilment.
    - [x] sCommerce.ResolveOrderTaxes.
    - [x] sCommerce.BeforeOrderCreate.
- [x] Trusted Checkout Context Event (Laravel Event Dispatcher).
    - [x] sCommerce.ResolveCheckoutContext.
- [x] Shipments and Tracking (ERP/carrier API, partial parcels, optional order status from shipments).
    - [x] sCommerce.ShipmentUpdated.
- [x] Measured Quantities (sell by weight, length, volume or count in whole base units, price per unit or per 100 g / 1,000 items, actual quantities of cut or weighed goods).
- [x] Stock Integration (external stock provider, stock write API, optional stock reduction on orders).
    - [x] sCommerce.ResolveProductStock.
    - [x] sCommerce.ProductStockChanged.
- [x] Split Cart Lines (one product sold from stock lots at different prices, e.g. older excise lots first or perishables close to expiry at a markdown, with a stock allocation per order line).
    - [x] sCommerce.SplitCartLine.
- [x] JavaScript Callbacks.
    - [x] sCommerce.onAddedToCart.
    - [x] sCommerce.onRemovedFromCart.
    - [x] sCommerce.onUpdatedCart.
    - [x] sCommerce.onFastOrder.
    - [x] sCommerce.onWishlist.
- [x] Legacy JavaScript CustomEvent Compatibility (deprecated).
    - [x] sCommerceAddedToCart.
    - [x] sCommerceRemovedFromCart.
    - [x] sCommerceUpdatedCart.
    - [x] sCommerceFastOrder.
    - [x] sCommerceWishlist.
- [x] Multi-currency Support (ISO 4217).
- [x] Integration with Payment Systems.
    - [x] Cash.
    - [x] Bank Invoice.
- [x] Integration with Deliveries Methods.
    - [x] Courier.
    - [x] Pickup.
- [ ] Integration with Warehouses.
- [ ] Integration with Trading Platforms.
- [x] **[sLang](https://github.com/Seiger/sLang)** Integration.
- [x] **[sGallery](https://github.com/Seiger/sGallery)** Integration.
- [x] **[sMultisite](https://github.com/Seiger/sMultisite)** Integration.
- [x] **[sApi](https://github.com/Seiger/sApi)** Integration.
- [x] **[sTask](https://github.com/Seiger/sTask)** Integration.
- [x] **[sSeo](https://github.com/Seiger/sSeo)** Integration.
- [ ] Personalized Recommendations.
- [ ] Social Media Integration.
- [ ] Automated Email Marketing.
- [x] Dashboard Statistics and Historical Product/Review Metrics.
- [x] Optional sPricing Integration for Contextual Product Prices.
- [ ] Advanced Analytics and Reporting.

## Requirements

- PHP **8.4+**
- Evolution CMS **3.5.8+**
- Composer

## Compatibility

PHP 8.4 and 8.5 are supported. PHP 8.6 compatibility checks are described below.
Package PHP files pass syntax checks on PHP 8.6.0, but strict regression tests with
the installed Evolution dependency tree encounter deprecations in Illuminate
(`mb_split()` and `spl_object_hash()`) and Carbon (`spl_object_hash()`). Full PHP 8.6
support remains unconfirmed until the dependency stack passes these checks.
The PHP 8.6 CI job reports regressions without blocking the supported-version jobs.

## Install by artisan package installer

Go to You /core/ folder:

```console
cd core
```

Run php artisan commands

```console
php artisan package:installrequire seiger/scommerce "*"
```

```console
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
```

```console
php artisan migrate
```

## API (sApi integration)

sCommerce **does not** register `/api/*` (or `/{SAPI_BASE_PATH}/*`) API routes by itself.
API endpoints are exposed only when `seiger/sapi` is installed, via sApi provider discovery.

This package declares API route providers in Composer metadata:

`core/vendor/seiger/scommerce/composer.json` → `extra.sapi.route_providers`

Example (orders):
- `GET /{SAPI_BASE_PATH}/{SAPI_VERSION}/orders` (if `SAPI_VERSION` is empty → `/{SAPI_BASE_PATH}/orders`)
- `PUT /{SAPI_BASE_PATH}/{SAPI_VERSION}/orders/{order_id}`

Provider class:
- `Seiger\\sCommerce\\Api\\Routes\\OrdersRouteProvider`

[See full documentation here](https://seiger.github.io/sCommerce/)
