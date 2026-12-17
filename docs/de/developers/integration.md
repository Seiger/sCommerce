---
id: integration
title: Integration
sidebar_position: 6
---

Integrieren Sie sCommerce-Funktionen in Ihren Code mit den unten aufgeführten Beispielen.

## Unterkategorienbaum

Mit `sCommerce::getTreeActiveCategories(evo()->documentIdentifier, 10)` bauen Sie den Kategoriebaum der gewünschten Kategorie rekursiv auf.

Die Methode liefert die Kategorie und ihre Unterkategorien. `$dept` bestimmt die Verschachtelungstiefe (Standardwert 10). Bei installiertem **sLang** gilt automatisch die aktuelle Spracheinstellung. Im dritten Argument können Sie eine Liste von TVs übergeben.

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
            ['menu_main', 'menu_footer'] // optionale Liste der Template-Variablen
        );
        ...
    }
}
```

#### Argumente für die getTreeActiveCategories()-Methode

Das Beispiel verwendet folgende Argumente.

`evo()->documentIdentifier` – Ganzzahl mit der ID der gewünschten Kategorie.

`10` – Verschachtelungstiefe der Unterkategorien als Ganzzahl (Standardwert 10).

`['menu_main', 'menu_footer']` *(optional)* – Array mit den Namen der TVs, die jeder Kategorie hinzugefügt werden sollen. Erfordert **sLang**. Standardmäßig ist das Array leer.

#### Anwendung des Ergebnisses des Aufrufs getTreeActiveCategories()

Dieses Beispiel zeigt, wie Sie das Ergebnis von getTreeActiveCategories() in einer Blade-Vorlage verwenden.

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

Rufen Sie die verknüpften Produktmodelle wie folgt auf, um alle Produkte der aktuellen Kategorie abzurufen.

```php
...
use Seiger\sCommerce\Models\sCategory;
...
$category = sCategory::find(evo()->documentIdentifier);
$products = $category->products()->count(); // Anzahl der Produkte
$products = $category->products; // Produktliste
```

## Produkte der Kategorie und Unterkategorie

Mit `getCategoryProducts()` zeigen Sie alle Produkte der Stammkategorie und ihrer Unterkategorien an.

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

Die Argumente sind in dieser Reihenfolge die Anzahl der Produkte pro Seite (Standardwert `1000`), die Kategorie-ID (standardmäßig die aktuelle Kategorie), die Sprache (standardmäßig die aktuelle Sprache) und die Tiefe (Standardwert `10`). Das Beispiel fordert 24 Produkte pro Seite in der Sprache `base` an. Die Methode liefert einen Paginator. Verwenden Sie `$products->items()` für die aktuelle Seite und `$products->total()` für die Gesamtanzahl.

## Produktattribut

Um den Wert eines Produktattributs abzurufen, übergeben Sie dessen [Schlüssel](../attributes/index.md#schlüssel).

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

Seit 1.4.0 speichert jede neue Bestellposition ihre Identität im JSON-Feld `products` der Bestellung neben den vorhandenen Schlüsseln `id`, `title`, `price`, `quantity` und weiteren. Das gilt für den Warenkorb im Shop, Schnellbestellungen, den Editor im Manager und Nachbestellungen.

| Schlüssel | Typ | Bedeutung |
|---|---|---|
| `line_key` | string | `"{productId}:{optionId}"`, etwa `"5:3"`. Bei geteilten Warenkorbpositionen kommt der Teilschlüssel hinzu, etwa `"5:0:lot-11"`. |
| `product_id` | int | Produkt-ID (identisch mit `id`) |
| `option_id` | int | ID der Warenkorboption, `0` = keine Option |
| `sku` | string | Tatsächliche SKU. Entspricht `product_sku`, sofern kein Listener für `sCommerce.ResolveLineIdentity` die SKU einer Variante setzt. |
| `product_sku` | string | Eigene SKU des Produkts |
| `gtin` | string oder null | GTIN des Produkts |
| `unit_price_net`, `tax_rate` | float oder null | Steuerfelder, die nur Listener für `sCommerce.ResolveOrderTaxes` ausfüllen |
| `requires_shipping` | bool | Die Position erfordert Versand. |
| `tracks_inventory` | bool | Die Position wird im Bestand berücksichtigt. |
| `retail_excise_rate`, `retail_excise_amount` | float | Nur bei Positionen mit Verbrauchsteuer im Einzelhandel. Steuersatz und im Positionsbetrag enthaltene Steuer für den Kassenbon. |
| `deposit_unit`, `exchange_quantity`, `deposit_quantity`, `deposit_amount`, `deposit_returnable`, `deposit_terms`, `deposit_returned_quantity` | mixed | Nur bei Positionen mit Verpackungspfand. Siehe [Pfand für Mehrwegverpackungen](payments/index.md#pfand-für-mehrwegverpackungen). |
| `measure`, `base_unit`, `price_unit`, `price_per`, `factor`, `quantity_*`, `quantity_label`, `unit_price_label`, `line_weight`, `actual_quantity*` | mixed | Nur bei Verkauf nach Gewicht, Länge, Volumen oder Anzahl. `quantity` wird in Basiseinheiten angegeben (Gramm, Millimeter, Milliliter, Stück). Siehe [Messbare Mengen](measured-quantities.md#bestellpositionen). |
| `part_key`, `part_label`, `allocation` | string, string, array | Nur bei Warenkorbpositionen, die ein Listener für `sCommerce.SplitCartLine` etwa nach Chargen aufteilt. Enthalten sind Teilschlüssel, Beschriftung und Zuordnung des Listeners. Siehe [Warenkorbpositionen aufteilen](events.md#warenkorbpositionen-aufteilen). |

Listener für die Steuerberechnung können außerdem `tax_code`, `unit_price_gross`, `tax_amount` und `prices_include_tax` hinzufügen. Siehe [Ereignisse](events.md#bestellpositionen-abwicklung-und-steuern).

Warenkorbpositionen für dasselbe Produkt mit unterschiedlichen Optionen lassen sich anhand von `option_id` und `line_key` unterscheiden. Die Bedeutung der Options-ID legt das Projekt fest, etwa über seine Preis-Listener. Sie verweist auf keinen Datensatz in `s_product_modifications`.

Bei Bestellungen vor 1.4.0 fehlen diese Schlüssel. Verwenden Sie die folgenden Ersatzwerte.

- `id` für `product_id`,
- `0` für `option_id`,
- `sku` sowohl für `sku` als auch für `product_sku`,
- `true` für `requires_shipping` und `tracks_inventory`.

`line_key` ist innerhalb einer aus dem Warenkorb erstellten Bestellung eindeutig. Da im Manager dasselbe Produkt zweimal hinzugefügt werden kann, sollten Sie zusätzlich den Positionsindex berücksichtigen. Im Manager hinzugefügte Positionen erhalten ihre Identität beim Speichern auf dem Server. Ein vorhandener `line_key` bleibt erhalten.

`sCommerce::supportsIntegration('line-identity')` meldet Unterstützung.
