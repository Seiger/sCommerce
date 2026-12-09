---
layout: page
title: Settings
description: sCommerce Settings
permalink: /settings/
---

## Catalog root

`sCommerce::config('basic.catalog_root')`

The catalogue root is read from `basic.catalog_root` in
`core/custom/config/seiger/settings/sCommerce.php`. Saving manager settings does
not write the legacy `scom_catalog_root` key to `system_settings`.

## Saving manager settings

`sCommerceController::updateFileConfigs()` and `updateCurrenciesConfigs()` retain
the existing PHP-array configuration format in
`core/custom/config/seiger/settings/sCommerce.php` and `sCommerceCurrencies.php`.
Values may be nested arrays, strings, booleans, integers, finite floats or null;
objects, resources and nesting deeper than 32 levels are refused. Custom keys in
supported settings sections remain literal data. Unrelated request sections are
ignored, and a request without recognized settings does not replace the file.

Each save writes a complete temporary file in the settings directory, then
renames it over the destination. A failed write or replacement raises an exception
and retains the previous file. The PHP user needs permission to create and rename
files in that directory. On POSIX filesystems new files use mode `0640`; existing
stricter read/write permissions are retained. Symlink targets are refused.
