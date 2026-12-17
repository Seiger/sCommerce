---
id: management
title: Management
sidebar_position: 10
---

After installation, open **Admin Panel → Modules → Commerce**. You can start using the module immediately. Administrators can also pin a shortcut to the main menu in Settings.

The module groups its tools into tabs. Each tab has its own access requirements.

## Products

The Products tab lists all products and services in the store. Each row shows an image, a name that links to the storefront page, additional details and buttons for managing the product.

Use the search box and filters to find products. You can sort by any column in ascending or descending order. Choose which columns to display in Settings.

When the list exceeds the selected page size, use the page controls at the bottom. Changing the number of products per page in the manager has no effect on the storefront.

## Attributes

The Attributes tab lists all attributes available for products. Each row shows the attribute name, additional details and controls.

Use the search box to find an attribute or sort by any column in either direction. If the list spans multiple pages, use the page controls at the bottom.

## Settings

Only site administrators can access Settings. Here you can configure the store’s main menu entry, choose which tabs appear in the module and enable or disable optional store features.

You can also show, hide or rename individual product and order fields to make their purpose clearer to store managers.

## Currencies

Choose the currencies your store accepts in Settings. Use the Currencies tab to update their exchange rates manually relative to the store’s base currency. Keep the rates up to date so that customers see consistent prices across currencies.

sCommerce stores the rates as an array in `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Other modules and custom code can read the same values. Rate updates currently require manual input.

## Custom tab

To add a tab to the manager, listen for `sCommerceManagerAddTabEvent`. Add the following code to an existing plugin or create one such as `core/custom/packages/main/plugins/SeigerPlugin.php`.

```php
<?php

use Illuminate\Support\Facades\Event;
use Seiger\sCommerce\Facades\sCommerce;
...

Event::listen('evolution.sCommerceManagerAddTabEvent', function($params) {
    $result['handler'] = MODX_BASE_PATH . 'core/custom/packages/main/src/Controllers/SeigerPluginCommerceHandler.php';
    $result['view'] = '';

    switch ($params['currentTab'] ?? '') {
        case 'content' :
            $result['view'] = sCommerce::tabRender('mypage', 'Main::seigerplugin.mypageTab', $params['dataInput'] ?? [], 'My Page', 'fa fa-keyboard', 'The text that is displayed when hovering');
            break;
    }

    return $result;
});

...
```

Return an array with two keys, **handler** and **view**. Set **handler** to the path of your custom page’s handler file. The example below shows how the handler processes requests.

Built-in views accept GET. All extension pages and writes require POST with `_token` in the request body or the `X-CSRF-TOKEN` header. Use `sCommerce::tabRender()` to open custom tabs. Check permissions in the handler and redirect to a built-in view after saving.

```php
<?php

use Seiger\sCommerce\Facades\sCommerce;

switch (request()->input('get')) { // current tab id
    case 'mypage':
        $sCommerceExternalHandlerHandled = true;
        $tabs = ['products', 'attributes']; // tabs that should be displayed when this tab is shown

        ...

        $data['items'] = $items; // data to be passed to the view
        break;
    case 'mypageSave': // if the data needs to be saved
        ...

        $back = request()->input('back', '&get=products');
        return \Seiger\sCommerce\Services\ManagerUrl::redirect($back);
}
```

Set **view** to the rendered page. The example passes the following arguments to `sCommerce::tabRender()`.

```php
'mypage', // The ID of the tab
'Main::seigerplugin.mypageTab', // The template for the tab
$params['dataInput'] ?? [], // The input data for the tab
'My Page', // The name of the tab
'fa fa-keyboard', // The icon for the tab
'The text that is displayed when hovering' // The help text for the tab
```
