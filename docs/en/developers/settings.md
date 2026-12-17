---
id: settings
title: Settings
sidebar_position: 7
---

## Catalog root

`sCommerce::config('basic.catalog_root')`

The catalog root is the page ID of the category at the top of the sCommerce catalog.

sCommerce reads this ID from `basic.catalog_root` in
`core/custom/config/seiger/settings/sCommerce.php`. Saving manager settings does
not write the legacy `scom_catalog_root` key to `system_settings`.

### Set the catalog root

In **Commerce → Settings**, enter the ID of an active category in **Catalog root** and save. Assign products to this category or its descendants. Changing the root can change which products appear on the site.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$products = sCommerce::getCategoryProducts(24, $catalogRoot);
```

## Saving manager settings

`sCommerceController::updateFileConfigs()` and `updateCurrenciesConfigs()` retain
the existing PHP-array configuration format in
`core/custom/config/seiger/settings/sCommerce.php` and `sCommerceCurrencies.php`.
Values may be nested arrays, strings, booleans, integers, finite floats or null.
Objects, resources and nesting deeper than 32 levels are refused. Custom keys in
supported settings sections remain literal data. Unrelated request sections are
ignored, and a request without recognized settings does not replace the file.

Each save writes a complete temporary file in the settings directory, then
renames it over the destination. A failed write or replacement raises an exception
and retains the previous file. The PHP user needs permission to create and rename
files in that directory. On POSIX filesystems new files use mode `0640`. Existing
stricter read/write permissions are retained. Symlink targets are refused.

### Read settings

```php
$basicConfig = sCommerce::config('basic');
$catalogRoot = sCommerce::config('basic.catalog_root');
$friendlyUrlSuffix = sCommerce::config('basic.friendlyUrlSuffix');
```

### Example configuration

```php
return [
    'basic' => [
        'catalog_root' => 10,
        'friendlyUrlSuffix' => '.html',
    ],
];
```
