---
id: intro
title: About sCommerce
slug: /
sidebar_position: 1
---

# sCommerce for Evolution CMS

sCommerce provides a product catalog, cart, checkout and order management for Evolution CMS. The interface and available tabs depend on store configuration and installed integrations.

## Screenshots

![Dashboard](https://github.com/user-attachments/assets/a03e4564-c087-4839-887f-b9c6106e85b8)
![List of orders](https://github.com/user-attachments/assets/16031ada-cd5d-4c38-abf4-66d6031c666d)
![Order details](./assets/order-details.png)
![List of products](https://github.com/user-attachments/assets/8dd1127c-5055-4795-954c-95eb75eadf31)
![Products by category](https://github.com/user-attachments/assets/c6d9a6e3-aad4-4efd-b775-0ee626a4714c)
![sCommerce settings](https://github.com/user-attachments/assets/3c2283bf-a2b8-4af1-a01b-97e88b0ecc21)

## Current capabilities

- Shopping cart, checkout, one-click orders, wishlist and favorites.
- Simple and grouped products with attributes, price ranges, galleries, reviews and ratings.
- Primary and additional categories, per-category product positions, filtering and sorting.
- Order statuses, bulk actions, export, payment records, currency conversion and repeat orders.
- Cash payments and bank transfers, courier delivery and pickup. Extensions add other providers.
- CSV product import/export with translations, SEO fields, galleries, attributes and multisite categories.
- Google Merchant XML feeds, background jobs and catalog caching through sTask.
- Dashboard statistics and historical data on products and reviews.
- Multiple currencies with manually configured decimal exchange rates and optional contextual pricing through sPricing.

## Integrations

- [sLang](https://github.com/Seiger/sLang)
- [sGallery](https://github.com/Seiger/sGallery)
- [sMultisite](https://github.com/Seiger/sMultisite)
- [sApi](https://github.com/Seiger/sApi)
- [sTask](https://github.com/Seiger/sTask)
- [sSeo](https://github.com/Seiger/sSeo)
- sPricing

The API integration guide covers sApi and the separate sCommerce API package. Your project or its extensions provide customer authentication, customer profiles, external payment gateways and delivery services.

## Requirements

- PHP **8.4+**
- Evolution CMS **3.5.8+**
- Composer
- sGallery, sTask (Composer dependencies)

## Installation

Run these commands from the root of your Evolution CMS project. Review the published files before overwriting local customizations. Use `--force` only when necessary.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Guides

- [Getting started](./getting-started.md)
- [Admin guide](./admin/index.md)
- [Edit an order, change its currency or create a copy](./user-guide.md)
- [Developer guide](./developers/index.md)
- [Checkout validation events](developers/events.md#scommercecheckoutvalidationrules)
- [API / sApi](./developers/api.md)
- [CSV import and export](./admin/import-export.md)
- [Product weight and dimensions](./attributes/physical-properties.md)

License: GPL-3.0-or-later. Developed and maintained by [Seiger IT](https://seigerit.com/).
