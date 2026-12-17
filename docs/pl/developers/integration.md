---
id: integration
title: Integracja
sidebar_position: 6
---

Poniższe przykłady pokazują, jak korzystać z sCommerce w kodzie projektu.

## Drzewo podkategorii

Aby pobrać wybraną kategorię wraz z podkategoriami, użyj metody rekurencyjnie budującej drzewo kategorii `sCommerce::getTreeActiveCategories(evo()->documentIdentifier, 10)`.

Metoda zwraca wskazaną kategorię i całe drzewo jej podkategorii do głębokości określonej parametrem `$dept` (domyślnie 10). Gdy zainstalowano **sLang**, automatycznie stosuje bieżący język, a jako trzeci argument możesz przekazać listę zmiennych szablonu (TV).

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
            ['menu_main', 'menu_footer'] // opcjonalna lista zmiennych szablonu (TV)
        );
        ...
    }
}
```

#### Argumenty metody getTreeActiveCategories()

W powyższym przykładzie metoda przyjmuje następujące argumenty.

`evo()->documentIdentifier` — identyfikator kategorii, której dane chcesz pobrać. Typ — liczba całkowita.

`10` — głębokość zagnieżdżenia pobieranych podkategorii. Podaj liczbę całkowitą, domyślnie 10.

`['menu_main', 'menu_footer']` *(opcjonalnie)* — tablica nazw TV do dodania do każdej kategorii. Wymaga **sLang**. Domyślnie jest to pusta tablica.

#### Wykorzystanie wyniku getTreeActiveCategories()

Poniższy przykład pokazuje, jak użyć wyniku getTreeActiveCategories() w szablonie Blade.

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

Aby pobrać wszystkie produkty z bieżącej kategorii, odwołaj się do powiązanych modeli produktów.

```php
...
use Seiger\sCommerce\Models\sCategory;
...
$category = sCategory::find(evo()->documentIdentifier);
$products = $category->products()->count(); // Liczba produktów
$products = $category->products; // Lista produktów
```

## Produkty z kategorii i jej podkategorii

Aby wyświetlić wszystkie produkty z kategorii głównej i jej podkategorii, użyj metody `getCategoryProducts()`.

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

Kolejne argumenty to liczba produktów na stronie (domyślnie `1000`), identyfikator kategorii (domyślnie bieżącej), język (domyślnie bieżący) i głębokość (domyślnie `10`). Przykład pobiera po 24 produkty w języku `base`. Metoda zwraca obiekt paginacji. Produkty z bieżącej strony pobierzesz przez `$products->items()`, a łączną liczbę produktów przez `$products->total()`.

## Atrybut produktu

Aby pobrać wartość atrybutu produktu, przekaż jego [klucz](../attributes/index.md#klucz).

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

Od wersji 1.4.0 każda nowa pozycja zamówienia przechowuje dane identyfikacyjne w polu JSON `products` zamówienia obok dotychczasowych kluczy (`id`, `title`, `price`, `quantity` i innych). Dotyczy to koszyka w sklepie, szybkich zamówień, edytora w panelu oraz powtarzanych zamówień.

| Klucz | Typ | Znaczenie |
|---|---|---|
| `line_key` | string | `"{productId}:{optionId}"`, np. `"5:3"`. W przypadku podziału pozycji koszyka dochodzi klucz części, np. `"5:0:lot-11"` |
| `product_id` | int | Identyfikator produktu (zgodny z `id`) |
| `option_id` | int | Identyfikator opcji koszyka. `0` oznacza brak opcji |
| `sku` | string | Faktyczny SKU, równy `product_sku`, jeśli procedura obsługi `sCommerce.ResolveLineIdentity` nie podała SKU wariantu |
| `product_sku` | string | Własny SKU produktu |
| `gtin` | string lub null | GTIN produktu |
| `unit_price_net`, `tax_rate` | float lub null | Pola podatkowe wypełniane wyłącznie przez procedury obsługi `sCommerce.ResolveOrderTaxes` |
| `requires_shipping` | bool | Czy pozycja wymaga dostawy |
| `tracks_inventory` | bool | Czy pozycja jest uwzględniana w stanach magazynowych |
| `retail_excise_rate`, `retail_excise_amount` | float | Tylko dla pozycji z akcyzą detaliczną. Stawka i kwota akcyzy zawarta w wartości pozycji, na potrzeby paragonu |
| `deposit_unit`, `exchange_quantity`, `deposit_quantity`, `deposit_amount`, `deposit_returnable`, `deposit_terms`, `deposit_returned_quantity` | mixed | Tylko dla pozycji z kaucją za opakowanie zwrotne. Zobacz [Kaucje za opakowania zwrotne](payments/index.md#kaucje-za-opakowania-zwrotne) |
| `measure`, `base_unit`, `price_unit`, `price_per`, `factor`, `quantity_*`, `quantity_label`, `unit_price_label`, `line_weight`, `actual_quantity*` | mixed | Tylko dla produktów sprzedawanych na wagę, według długości, objętości lub liczby sztuk. Wtedy `quantity` wyraża się w jednostkach bazowych (gramach, milimetrach, mililitrach lub sztukach). Zobacz [Ilości mierzone](measured-quantities.md#pozycje-zamówienia) |
| `part_key`, `part_label`, `allocation` | string, string, array | Tylko dla pozycji koszyka podzielonej przez procedurę obsługi `sCommerce.SplitCartLine`, np. według partii magazynowych. Klucz części, jej etykieta i przydział określony przez procedurę. Zobacz [Podział pozycji koszyka](events.md#podział-pozycji-koszyka) |

Procedury obsługi podatków mogą też dodać `tax_code`, `unit_price_gross`, `tax_amount` i `prices_include_tax`. Zobacz [Zdarzenia](events.md#pozycje-zamówienia-realizacja-i-podatki).

Dwie pozycje koszyka z tym samym produktem i różnymi opcjami odróżnisz po `option_id` i `line_key`. Identyfikator opcji ustala kod projektu, np. procedury obsługi zdarzeń cenowych. Identyfikator ten nie wskazuje rekordu `s_product_modifications`.

Zamówienia utworzone przed wersją 1.4.0 nie zawierają tych kluczy. Przy ich odczycie użyj poniższych wartości zastępczych.

- `id` dla `product_id`.
- `0` dla `option_id`.
- `sku` zarówno dla `sku`, jak i dla `product_sku`.
- `true` dla `requires_shipping` i `tracks_inventory`.

`line_key` jest unikatowy w obrębie zamówienia utworzonego z koszyka. W panelu pracownik może dwukrotnie dodać ten sam produkt, więc przy odczycie uwzględnij również indeks pozycji. Pozycje dodane w panelu otrzymują dane identyfikacyjne na serwerze podczas zapisu zamówienia. Jeśli mają już `line_key`, zachowują go.

Obsługę sprawdzisz przez `sCommerce::supportsIntegration('line-identity')`.
