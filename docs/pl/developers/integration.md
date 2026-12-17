---
id: integration
title: Integracja
sidebar_position: 6
---

Zintegruj funkcje sCommerce z kodem używając poniższych przykładów.

## Drzewo podkategorii

Aby uzyskać żądaną kategorię wraz z podkategoriami, należy zastosować metodę rekurencyjnej konstrukcji drzewa kategorii `sCommerce::getTreeActiveCategories(evo()->documentIdentifier, 10)`.

Metoda ta zwróci wyszukiwaną kategorię wraz z rekurencyjnie skonstruowanymi podkategoriami. Głębokość osadu zależy od parametru `$dept` (domyślnie 10). Gdy pakiet **sLang** jest zainstalowany, bieżące położenie jest stosowane automatycznie i możesz żądać wartości TV przy użyciu trzeciego argumentu.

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

#### Wywołanie metody getTreeActiveCategories()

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

#### Argumentuje metodę getTreeActiveCategories()

Z powyższego przykładu:

`evo()->documentIdentifier` - ID kategorii, dla której chcesz pobrać dane. Liczba całkowita.

`10` - Głębokość gniazdowania, aby uzyskać podkategorie. Liczba całkowita. Domyślny 10.

`['menu_main', 'menu_footer']` *(opcjonalne)* – Array z nazwami TV, które powinny być dołączone do każdej kategorii po instalacji **sLang**. Domyślnie do pustej tablicy.

#### Zastosuje wynik wywołania getTreeActiveCategories()

Patrz poniżej przykład użycia wyniku wywołania metody getTreeActiveCategories() w szablonie Blade'a.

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

## Produkty według kategorii

Aby uzyskać wszystkie produkty związane z obecną kategorią, wystarczy nazwać pokrewne modele produktów, takie jak:

```php
...
use Seiger\sCommerce\Models\sCategory;
...
$category = sCategory::find(evo()->documentIdentifier);
$products = $category->products()->count(); // Products count
$products = $category->products; // Products list
```

## Kategoria i produkty podkategorii

Aby wyświetlić wszystkie produkty z kategorii głównej i związane z nią podkategorie, musisz użyć metody `getCategoryProducts()`.

#### Wywołanie metody getCategoryProducts()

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

#### Argumenty i wynik `getCategoryProducts()`

Argumenty to wielkość strony (domyślnie `1000`), kategoria ID (domyślnie kategoria bieżąca), język (domyślnie język bieżący) i głębokość (domyślnie `10`). Przykład wymaga produktów 24 na stronie w `base`. Metoda zwraca paginator. Użyj `$products->items()` dla bieżącej strony i `$products->total()` dla całkowitej liczby.

## Atrybut produktu

Możesz uzyskać wartość atrybutu produktu przechodząc jego [klucz](../attributes/index.md#klucz).

#### Wynik attribute()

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

#### Przykład wywołania attribute()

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

#### Wyświetlanie atrybutu w Blade

```php
<div class="item-brand">
    @lang('Brand'): <a href="@makeUrl(sCommerce::config('basic.catalog_root'))?brand={{$product->attribute('brand')?->value ?? ''}}">
        {{$product->attribute('brand')?->label ?? ''}}
    </a>
</div>
```

## Migawka pozycji zamówienia

Od 1.4.0 każda nowa linia zamówień (koszyk sklepowy, szybkie zamówienie, edytor menedżerów i powtarzanie zleceń) przechowuje swoją tożsamość w porządku `products` JSON obok istniejących kluczy (`id`, `title`, `price`, `quantity` i innych):

| Klucz | Rodzaj | Znaczenie |
|---|---|---|
| `line_key` | ciąg | `"{productId}:{optionId}"`, na przykład `"5:3"`; wiersze pozycji podzielonego koszyka dodaj klucz części: `"5:0:lot-11"` |
| `product_id` | int | identyfikator produktu (taki sam jak `id`) |
| `option_id` | int | id opcji koszyka; `0` = brak |
| `sku` | ciąg | efektywna SKU; równa się `product_sku`, chyba że słuchacz `sCommerce.ResolveLineIdentity` ustawi wariant SKU |
| `product_sku` | ciąg | własny produkt SKU |
| `gtin` | ciąg znaków lub null | produkt GTIN |
| `unit_price_net`, `tax_rate` | float lub null | posiadaczy punktów podatkowych, napełnionych tylko przez procedur obsługi `sCommerce.ResolveOrderTaxes` |
| `requires_shipping` | bool | linia jest wysyłana |
| `tracks_inventory` | bool | liczba wierszy w stosunku do stanu inwentarza |
| `retail_excise_rate`, `retail_excise_amount` | float | tylko w liniach z podatkiem detalicznym: jego stawka i kwota wliczona w całość linii, dla odbioru |
| `deposit_unit`, `exchange_quantity`, `deposit_quantity`, `deposit_amount`, `deposit_returnable`, `deposit_terms`, `deposit_returned_quantity` | mieszana | tylko na liniach z zwróconym depozytem kontenerowym, patrz [Kaucje za opakowania zwrotne](payments/index.md#kaucje-za-opakowania-zwrotne) |
| `measure`, `base_unit`, `price_unit`, `price_per`, `factor`, `quantity_*`, `quantity_label`, `unit_price_label`, `line_weight`, `actual_quantity*` | mieszana | tylko na liniach produktów sprzedawanych wagowo, długości, objętości lub liczby; `quantity` jest następnie w jednostkach bazowych (gramy, milimetry, mililitry, pozycje). Patrz: [Ilości mierzone](measured-quantities.md#pozycje-zamówienia) |
| `part_key`, `part_label`, `allocation` | string, string, array | tylko na liniach wpisu do koszyka podzielonego przez słuchacza `sCommerce.SplitCartLine`, na przykład przez partie: klucz części, jego etykieta i przydział słuchacza. Patrz: [Podział pozycji koszyka](events.md#podział-pozycji-koszyka) |

Podatkowcy mogą również dodać `tax_code`, `unit_price_gross`, `tax_amount` i `prices_include_tax`. Zob. [Zdarzenia](events.md#pozycje-zamówienia-realizacja-i-podatki).

Dwie linie koszyka tego samego produktu z różnymi opcjami są teraz rozróżniane przez `option_id` i `line_key`. Znaczenie id opcji jest określone przez projekt, na przykład przez jego procedur obsługi cen; nie określa wiersza `s_product_modifications`.

Zamówienia stworzone przed 1.4.0 nie mają tych kluczy. Konsumenci muszą powrócić do:

- `id` dla `product_id`;
- `0` dla `option_id`;
- `sku` dla zarówno `sku`, jak i `product_sku`;
- `true` dla `requires_shipping` i `tracks_inventory`.

`line_key` jest unikalny w ramach zamówienia stworzonego z koszyka. Menadżer może dodać ten sam produkt dwa razy, więc konsumenci powinni również korzystać z indeksu linii. Linie dodane do menedżera otrzymują swoją tożsamość na serwerze, gdy zamówienie jest zapisane; linie, które mają już `line_key`, zachowują je.

`sCommerce::supportsIntegration('line-identity')` raportuje wsparcie.
