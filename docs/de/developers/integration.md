---
id: integration
title: Integration
sidebar_position: 6
---

Integrieren Sie sCommerce-Funktionen in Ihren Code mit den unten aufgeführten Beispielen.

## Unterkategorienbaum

Um die gewünschte Kategorie zusammen mit Unterkategorien zu erhalten, verwenden Sie die Methode für rekursive Konstruktion der Kategorie Baum `sCommerce::getTreeActiveCategories(evo()->documentIdentifier, 10)`.

Diese Methode gibt die gesuchte Kategorie zusammen mit den rekursiv konstruierten Unterkategorien zurück. Die Verschachtelungstiefe hängt vom `$dept`-Parameter ab (Standard 10). Wenn das **sLang**-Paket installiert ist, wird automatisch die aktuelle Lokalität verwendet und Sie können mit dem dritten Argument TV-Werte anfordern.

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

#### Aufruf der getTreeActiveCategories()-Methode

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

#### Argumente für die getTreeActiveCategories()-Methode

Aus dem obigen Beispiel:

`evo()->documentIdentifier` - Die ID der Kategorie, für die Sie Daten abrufen möchten. Zahlentyp Ganzzahl.

`10` - Tiefe verschachteln, um Unterkategorien zu erhalten. Zahlentyp Ganzzahl. Standard 10.

`['menu_main', 'menu_footer']` *(optional)* – Array mit TV-Namen, die jeder Kategorie bei der Installation von **sLang** angehängt werden sollen. Standardwerte für ein leeres Array.

#### Anwendung des Ergebnisses des Aufrufs getTreeActiveCategories()

Siehe unten für ein Beispiel der Verwendung des Ergebnisses der getTreeActiveCategories()-Methode Aufruf in der Blade-Vorlage.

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

## Produkte nach Kategorie

Um alle Produkte in Bezug auf die aktuelle Kategorie zu erhalten, genügt es, die entsprechenden Produktmodelle wie folgt zu nennen:

```php
...
use Seiger\sCommerce\Models\sCategory;
...
$category = sCategory::find(evo()->documentIdentifier);
$products = $category->products()->count(); // Products count
$products = $category->products; // Products list
```

## Produkte der Kategorie und Unterkategorie

Um alle Produkte der Root-Kategorie und die zugehörigen Unterkategorien anzuzeigen, müssen Sie die `getCategoryProducts()`-Methode verwenden.

#### Aufruf der getCategoryProducts()-Methode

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

#### Argumente und Ergebnisse von `getCategoryProducts()`

Die Argumente sind Seitengröße (Standard `1000`), Kategorie ID (standardmäßig aktuelle Kategorie), Sprache (standardmäßig aktuelle Sprache) und Tiefe (Standard `10`). Das Beispiel verlangt 24 Produkte pro Seite in `base`. Die Methode gibt einen Paginator zurück. Verwenden Sie `$products->items()` für die aktuelle Seite und `$products->total()` für die Gesamtanzahl.

## Produktattribut

Sie können den Wert eines Produkt-Attributs erhalten, indem Sie seine [Schlüssel](../attributes/index.md#schlüssel) übergeben.

#### Ergebnis von attribute()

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

#### Beispiel für attribute()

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

#### Attribut in Blade anzeigen

```php
<div class="item-brand">
    @lang('Brand'): <a href="@makeUrl(sCommerce::config('basic.catalog_root'))?brand={{$product->attribute('brand')?->value ?? ''}}">
        {{$product->attribute('brand')?->label ?? ''}}
    </a>
</div>
```

## Gespeicherte Bestellposition

Seit 1.4.0 speichert jede neue Bestellzeile (Storefront Cart, Quick Order, Manager Editor und Repeat Orders) ihre Identität in der Reihenfolge `products` JSON neben den vorhandenen Schlüsseln (`id`, `title`, `price`, `quantity` u.a.):

| Schlüssel | Art | Bedeutung |
|---|---|---|
| `line_key` | Zeichenkette | `"{productId}:{optionId}"`, zum Beispiel `"5:3"`; Zeilen eines Eintrags in einen Split-Warenkorb fügen Sie die Teiletaste hinzu: `"5:0:lot-11"` |
| `product_id` | int | Produkt-ID (so wie `id`) |
| `option_id` | int | Option id; `0` = keine |
| `sku` | Zeichenkette | effektive SKU; entspricht `product_sku`, es sei denn, ein `sCommerce.ResolveLineIdentity` Listener setzt eine Variante SKU |
| `product_sku` | Zeichenkette | die eigene SKU des Produkts |
| `gtin` | Zeichenkette oder Null | Produkt GTIN |
| `unit_price_net`, `tax_rate` | Schwimmer oder Null | Steuerempfänger, nur von `sCommerce.ResolveOrderTaxes` Listenern gefüllt |
| `requires_shipping` | bool | die Linie wird ausgeliefert |
| `tracks_inventory` | bool | die Linie zählt gegen Inventar |
| `retail_excise_rate`, `retail_excise_amount` | Schwimmer | nur auf Leitungen mit einer Kleinverbrauchsteuer: ihr Satz und der in der Linie insgesamt enthaltene Betrag, für den Empfang |
| `deposit_unit`, `exchange_quantity`, `deposit_quantity`, `deposit_amount`, `deposit_returnable`, `deposit_terms`, `deposit_returned_quantity` | gemischt | nur auf Leitungen mit einer rückzahlbaren Containerlagerstätte, siehe [Pfand für Mehrwegverpackungen](payments/index.md#pfand-für-mehrwegverpackungen) |
| `measure`, `base_unit`, `price_unit`, `price_per`, `factor`, `quantity_*`, `quantity_label`, `unit_price_label`, `line_weight`, `actual_quantity*` | gemischt | nur auf der Linie der Produkte verkauft nach Gewicht, Länge, Volumen oder Anzahl; `quantity` ist dann in Basiseinheiten (Gramm, Millimeter, Milliliter, Artikel). Siehe [Messbare Mengen](measured-quantities.md#bestellpositionen) |
| `part_key`, `part_label`, `allocation` | Zeichenkette, Zeichenkette, Array | nur auf Zeilen eines von einem `sCommerce.SplitCartLine`-Listener geteilten Wageneintrags, z.B. nach Vorrat Losen: der Teileschlüssel, sein Label und die Zuordnung des Listeners. Siehe [Warenkorbpositionen aufteilen](events.md#warenkorbpositionen-aufteilen) |

Steuerhörer können auch `tax_code`, `unit_price_gross`, `tax_amount` und `prices_include_tax` hinzufügen. Siehe [Ereignisse](events.md#bestellpositionen-abwicklung-und-steuern).

Zwei Wagenlinien desselben Produktes mit unterschiedlichen Optionen sind nun durch `option_id` und `line_key` unterscheidbar. Die Bedeutung einer Options-ID wird durch das Projekt definiert, zum Beispiel durch seine Preishörer; sie identifiziert keine Zeile von `s_product_modifications`.

Bestellungen, die vor 1.4.0 erstellt wurden, haben diese Schlüssel nicht. Die Verbraucher müssen sich auf folgende Aspekte konzentrieren:

- `id` für `product_id`,
- `0` für `option_id`,
- `sku` sowohl für `sku` als auch für `product_sku`;
- `true` für `requires_shipping` und `tracks_inventory`.

`line_key` ist einzigartig in einer Bestellung, die aus dem Warenkorb erstellt wurde. Ein Manager kann das gleiche Produkt zweimal hinzufügen, so dass Verbraucher auch den Zeilenindex verwenden sollten. Zeilen, die im Manager hinzugefügt werden, erhalten ihre Identität auf dem Server, wenn die Bestellung gespeichert wird; Zeilen, die bereits eine `line_key` haben, behalten sie.

`sCommerce::supportsIntegration('line-identity')` meldet Unterstützung.
