---
id: admin
title: Admin Guide
sidebar_position: 3
---

# Managing your store

sCommerce provides a product catalog, cart, checkout and order management for Evolution CMS. The interface and available tabs depend on store configuration and installed integrations.

![Dashboard](https://github.com/user-attachments/assets/a03e4564-c087-4839-887f-b9c6106e85b8)
![List of orders](https://github.com/user-attachments/assets/16031ada-cd5d-4c38-abf4-66d6031c666d)
![Order details](../assets/order-details.png)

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

## Primary and additional categories

The Category field sets the primary category. The Additional categories field excludes the primary category and updates as soon as you change it. In multisite mode, each domain has its own primary category.

Enter the product name on the content tab for the appropriate language. Set the SKU, alias, availability, price and currency. Select a primary category and any additional categories. Add images through sGallery, publish the product and check its storefront page.

## Exchange rates

Choose the available currencies and main currency in Settings. The Currencies tab appears when more than one currency is enabled. Each direction has its own conversion rate. For example, A → B can use a multiplier of 50.55 or 0.012345. Set the reverse rate separately. sCommerce does not fetch rates automatically. Values are stored in `core/custom/config/seiger/settings/sCommerceCurrencies.php`. A missing pair defaults to 1. Entering zero explicitly does not guarantee a 1:1 conversion. Set the number of decimal places for displayed prices independently of the precision of the exchange rate.

## CSV import and export

Open Integrations → CSV import/export and export a fresh file as a template. A semicolon separates columns and || separates entries in a category list. For a single site, enter the primary category ID in Category (category). For multiple domains, use domain:id pairs such as default:2||shop:234. Additional categories (categories) lists all other IDs and excludes every domain’s primary category. The importer still accepts `parent_<domain>` fields. The separate parent column has been removed. Both streaming import and import via a temporary table preserve domain assignments and product positions within categories. In older files, move the category list to categories and the primary ID to category before importing.

## Guides

- [Admin guide](./management.md)
- [Edit an order, change its currency or create a copy](../user-guide.md)
- [Primary and additional categories](./products.md)
- [CSV import and export](./import-export.md)
- [Exchange rates](../developers/currencies.md)
- [Payment](../developers/payments/methods.md)

The API integration guide covers sApi and the separate sCommerce API package. Your project or its extensions provide customer authentication, customer profiles, external payment gateways and delivery services.
