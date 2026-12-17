---
id: integration
title: Integration
sidebar_position: 6
---

Use these examples to integrate sCommerce into your project.

## Tree of subcategories

Call `sCommerce::getTreeActiveCategories(evo()->documentIdentifier, 10)` to retrieve a category and its subcategories recursively. The `$dept` parameter limits the depth to 10 by default. When **sLang** is installed, the method automatically uses the current locale and accepts a list of template variables (TVs) as its third argument.

```php
 Seiger\sCommerce\Models\sCategory {#1902 ▼
  #connection: "default"
  #table: "site_content"
  ...
  #attributes: array:37 [▼
    "id" => "50"
    "type" => "document"
    ...
    "subcategories" => EvolutionCMS\Extensions\Collection {#1889 ▼
      #items: array:4 [▼
        0 => Seiger\sCommerce\Models\sCategory {#1888 ▼
          #connection: "default"
          #table: "site_content"
          ...
          #attributes: array:37 [▶]
          #original: array:36 [▶]
          ...
        }
        1 => Seiger\sCommerce\Models\sCategory {#1886 ▶}
        2 => Seiger\sCommerce\Models\sCategory {#1884 ▶}
        3 => Seiger\sCommerce\Models\sCategory {#1882 ▶}
      ]
      #escapeWhenCastingToString: false
    }
  ]
  #original: array:36 [▶]
  ...
}
```

#### Call the getTreeActiveCategories() method

```php
namespace EvolutionCMS\Main\Controllers;

use Seiger\sCommerce\Facades\sCommerce;

class CategoryController extends BaseController
{
    public function render()
    {
        parent::render();
        ...
        $this->data['category'] = sCommerce::getTreeActiveCategories(
            evo()->documentIdentifier,
            10,
            ['menu_main', 'menu_footer'] // optional TV list
        );
        ...
    }
}
```

#### Arguments to getTreeActiveCategories()

The example uses the following arguments.

`evo()->documentIdentifier` — The category ID, an integer.

`10` — The maximum depth of the subcategory tree, an integer that defaults to 10.

`['menu_main', 'menu_footer']` *(optional)* — An array of TV names to load for each category when **sLang** is installed. The default is an empty array.

#### Applying the result of the getTreeActiveCategories() call

This Blade template displays the tree returned by getTreeActiveCategories().

```php
...
<section>
    <h1>{% raw %}{{$category->pagetitle}}{% endraw %}</h1>
    {% raw %}{!!$category->content!!}{% endraw %}
</section>
@if($category->subcategories->count())
    @foreach($category->subcategories as $subcategory)
        <section>
            <h2>{% raw %}{{$subcategory->pagetitle}}{% endraw %}</h2>
            <p>{% raw %}{{$subcategory->introtext}}{% endraw %}</p>
        </section>
    @endforeach
@endif
```

## Products by category

Use the product relationship to retrieve all products assigned to the current category.

```php
...
use Seiger\sCommerce\Models\sCategory;
...
$category = sCategory::find(evo()->documentIdentifier);
$products = $category->products()->count(); // Products count
$products = $category->products; // Products list
```

## Category and subcategory products

Call `getCategoryProducts()` to include products from the root category and its subcategories.

#### Call the getCategoryProducts() method

```php
namespace EvolutionCMS\Main\Controllers;

use Seiger\sCommerce\Facades\sCommerce;

class CategoryController extends BaseController
{
    public function render()
    {
        parent::render();
        ...
        $products = sCommerce::getCategoryProducts(24, evo()->documentIdentifier, 'base', 10);
        ...
    }
}
```

#### Arguments and result of `getCategoryProducts()`

The arguments are page size (default `1000`), category ID (current category by default), language (current language by default) and depth (default `10`). The example requests 24 products per page in `base`. The method returns a paginator. Use `$products->items()` for the current page and `$products->total()` for the total count.

## Product attribute

You can get the value of a product attribute by passing its [key](../attributes/index.md#key).

#### Result of the attribute() call

```php
 Seiger\sCommerce\Models\sAttribute {#1663 ▼
  #connection: "default"
  #table: "s_attributes"
  #primaryKey: "id"
  #keyType: "int"
  +incrementing: true
  #with: []
  #withCount: []
  +preventsLazyLoading: false
  #perPage: 15
  +exists: true
  +wasRecentlyCreated: false
  #escapeWhenCastingToString: false
  #attributes: array:11 [▼
    "id" => "1"
    "published" => "1"
    "asfilter" => "1"
    "position" => "0"
    "type" => "3"
    "alias" => "brand"
    "helptext" => "Brand"
    "created_at" => "2024-11-25 20:55:13"
    "updated_at" => "2024-11-25 20:58:37"
    "value" => "leon"
    "label" => "Leon"
  ]
  #original: array:13 [▶]
  #changes: []
  #casts: []
  #classCastCache: []
  #attributeCastCache: []
  #dateFormat: null
  #appends: []
  #dispatchesEvents: []
  #observables: []
  #relations: array:1 [▶]
  #touches: []
  +timestamps: true
  +usesUniqueIds: false
  #hidden: []
  #visible: []
  #fillable: []
  #guarded: array:1 [▶]
}
```

#### Example of the attribute() call

```php
<?php namespace EvolutionCMS\Main\Controllers;

...

class SCommerceProductController extends BaseController
{
    public function render()
    {
        parent::render();

        $product = evo()->documentObject['product'];
        $brand = $product->attribute('brand');
        dd($brand);

        ...
    }

    ...

}
```

#### Display an attribute in Blade

```php
<div class="item-brand">
    @lang('Brand'): <a href="@makeUrl(sCommerce::config('basic.catalog_root'))?brand={{$product->attribute('brand')?->value ?? ''}}">
        {{$product->attribute('brand')?->label ?? ''}}
    </a>
</div>
```

## Order line snapshot

Since 1.4.0, every new order line (storefront cart, quick order, manager editor and repeat orders) stores its identity in the order `products` JSON next to the existing keys (`id`, `title`, `price`, `quantity` and others):

| Key | Type | Meaning |
|---|---|---|
| `line_key` | string | `"{productId}:{optionId}"`, for example `"5:3"`; lines of a split cart entry add the part key: `"5:0:lot-11"` |
| `product_id` | int | product ID (same as `id`) |
| `option_id` | int | cart option ID, `0` = none |
| `sku` | string | effective SKU; equals `product_sku` unless a `sCommerce.ResolveLineIdentity` listener sets a variant SKU |
| `product_sku` | string | the product's own SKU |
| `gtin` | string or null | product GTIN |
| `unit_price_net`, `tax_rate` | float or null | tax placeholders, filled only by `sCommerce.ResolveOrderTaxes` listeners |
| `requires_shipping` | bool | the line requires shipping |
| `tracks_inventory` | bool | the line counts against inventory |
| `retail_excise_rate`, `retail_excise_amount` | float | only on lines with a retail excise: its rate and the amount included in the line total, for the receipt |
| `deposit_unit`, `exchange_quantity`, `deposit_quantity`, `deposit_amount`, `deposit_returnable`, `deposit_terms`, `deposit_returned_quantity` | mixed | only on lines with a returnable container deposit, see [Returnable container deposits](payments/index.md#returnable-container-deposits) |
| `measure`, `base_unit`, `price_unit`, `price_per`, `factor`, `quantity_*`, `quantity_label`, `unit_price_label`, `line_weight`, `actual_quantity*` | mixed | only on lines of products sold by weight, length, volume or count; `quantity` is then in base units (grams, millimeters, milliliters, items). See [Measured quantities](measured-quantities.md#order-lines) |
| `part_key`, `part_label`, `allocation` | string, string, array | only on lines of a cart entry split by a `sCommerce.SplitCartLine` listener, for example by stock lots: the part key, its label and the listener's allocation. See [Split cart lines](events.md#split-cart-lines) |

Tax listeners may also add `tax_code`, `unit_price_gross`, `tax_amount` and `prices_include_tax`. See [Events](events.md#order-lines-fulfilment-and-taxes).

Two cart lines of the same product with different options are now distinguishable by `option_id` and `line_key`. The project defines what the option ID means, for example in a pricing listener. It does not identify a row in `s_product_modifications`.

Orders created before 1.4.0 do not have these keys. Consumers must fall back to:

- `id` for `product_id`;
- `0` for `option_id`;
- `sku` for both `sku` and `product_sku`;
- `true` for `requires_shipping` and `tracks_inventory`.

`line_key` is unique within an order created from the cart. A manager can add the same product twice, so consumers should also use the line index. Lines added in the manager receive their identity on the server when the order is saved; lines that already have a `line_key` keep it.

`sCommerce::supportsIntegration('line-identity')` reports support.
