---
id: integration
title: Intégration
sidebar_position: 6
---

Les exemples suivants montrent comment intégrer les fonctionnalités de sCommerce à votre code.

## Arborescence des sous-catégories

Pour obtenir une catégorie avec ses sous-catégories, utilisez la méthode récursive `sCommerce::getTreeActiveCategories(evo()->documentIdentifier, 10)`.

La méthode renvoie la catégorie demandée et son arborescence de sous-catégories. Le paramètre `$dept` détermine la profondeur (10 par défaut). Si **sLang** est installé, la langue actuelle s’applique automatiquement et vous pouvez transmettre une liste de variables de modèle (TV) en troisième argument.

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

#### Appelez la méthode getTreeActiveCategories()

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
            ['menu_main', 'menu_footer'] // liste facultative de variables de modèle (TV)
        );
        ...
    }
}
```

#### Arguments de la méthode getTreeActiveCategories()

À partir de l’exemple ci-dessus:

`evo()->documentIdentifier` — ID de la catégorie recherchée (entier).

`10` — Profondeur de l’arborescence des sous-catégories (entier, 10 par défaut).

`['menu_main', 'menu_footer']` *(facultatif)* — Tableau des noms des TV à ajouter à chaque catégorie si **sLang** est installé. Par défaut, ce tableau est vide.

#### Utilisation du résultat de getTreeActiveCategories()

Voici comment utiliser le résultat de getTreeActiveCategories() dans un modèle Blade.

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

## Produits par catégorie

Pour obtenir tous les produits liés à la catégorie actuelle, il suffit d’appeler les modèles de produits liés comme ceci:

```php
...
use Seiger\sCommerce\Models\sCategory;
...
$category = sCategory::find(evo()->documentIdentifier);
$products = $category->products()->count(); // Nombre de produits
$products = $category->products; // Liste des produits
```

## Produits d’une catégorie et de ses sous-catégories

Pour afficher tous les produits de la catégorie racine et ses sous-catégories associées, vous devez utiliser la méthode `getCategoryProducts()`.

#### Appelez la méthode getCategoryProducts()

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

#### Arguments et résultats de `getCategoryProducts()`

Les arguments sont, dans l’ordre, le nombre de produits par page (`1000` par défaut), l’ID de la catégorie (catégorie actuelle par défaut), la langue (langue actuelle par défaut) et la profondeur (`10` par défaut). L’exemple demande 24 produits par page en langue `base`. La méthode renvoie un objet de pagination. Utilisez `$products->items()` pour la page actuelle et `$products->total()` pour le nombre total.

## Attribut du produit

Pour obtenir la valeur d’un attribut du produit, transmettez sa [clé](../attributes/index.md#clé).

#### Résultat de attribute()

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

#### Exemple d’appel à attribute()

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

#### Afficher l’attribut dans Blade

```php
<div class="item-brand">
    @lang('Brand'): <a href="@makeUrl(sCommerce::config('basic.catalog_root'))?brand={{$product->attribute('brand')?->value ?? ''}}">
        {{$product->attribute('brand')?->label ?? ''}}
    </a>
</div>
```

## Instantané d’une ligne de commande

Depuis la version 1.4.0, chaque nouvelle ligne de commande (panier de la boutique, commande rapide, éditeur du gestionnaire ou commande renouvelée) conserve son identité dans le champ JSON `products` de la commande, aux côtés des clés existantes (`id`, `title`, `price`, `quantity` et autres).

| Clé | Type | Signification |
|---|---|---|
| `line_key` | string | `"{productId}:{optionId}"`, par exemple `"5:3"`. Pour un article du panier fractionné, chaque ligne ajoute la clé de sa fraction, par exemple `"5:0:lot-11"` |
| `product_id` | int | ID du produit (identique à `id`) |
| `option_id` | int | ID de l’option du panier, `0` en l’absence d’option |
| `sku` | string | SKU effectif, égal à `product_sku` sauf si un écouteur `sCommerce.ResolveLineIdentity` définit le SKU d’une variante |
| `product_sku` | string | SKU propre au produit |
| `gtin` | string ou null | GTIN du produit |
| `unit_price_net`, `tax_rate` | float ou null | Champs réservés aux taxes, renseignés uniquement par les écouteurs `sCommerce.ResolveOrderTaxes` |
| `requires_shipping` | bool | Indique si la ligne nécessite une livraison |
| `tracks_inventory` | bool | Indique si la ligne fait l’objet d’un suivi de stock |
| `retail_excise_rate`, `retail_excise_amount` | float | Uniquement pour les lignes soumises aux droits d’accise au détail. Taux et montant inclus dans le total de la ligne pour le ticket de caisse |
| `deposit_unit`, `exchange_quantity`, `deposit_quantity`, `deposit_amount`, `deposit_returnable`, `deposit_terms`, `deposit_returned_quantity` | mixed | Uniquement pour les lignes avec consigne. Voir [Consigne des emballages réutilisables](payments/index.md#consigne-des-emballages-réutilisables) |
| `measure`, `base_unit`, `price_unit`, `price_per`, `factor`, `quantity_*`, `quantity_label`, `unit_price_label`, `line_weight`, `actual_quantity*` | mixed | Uniquement pour les produits vendus au poids, à la longueur, au volume ou à la pièce. Le champ `quantity` s’exprime alors en unités de base (grammes, millimètres, millilitres, pièces). Voir [Quantités mesurées](measured-quantities.md#lignes-de-commande) |
| `part_key`, `part_label`, `allocation` | string, string, array | Uniquement pour les lignes d’un article du panier fractionné par un écouteur `sCommerce.SplitCartLine`, par exemple par lots de stock. Ces champs contiennent la clé de la fraction, son libellé et la répartition fournie par l’écouteur. Voir [Fractionner les lignes du panier](events.md#fractionner-les-lignes-du-panier) |

Les écouteurs fiscaux peuvent également ajouter `tax_code`, `unit_price_gross`, `tax_amount` et `prices_include_tax`. Voir [Événements](events.md#lignes-de-commande-traitement-et-taxes).

Les clés `option_id` et `line_key` distinguent deux lignes du panier correspondant au même produit avec des options différentes. Le projet définit la signification de l’ID de l’option, par exemple via ses écouteurs de tarification. Cet ID ne désigne aucune ligne de `s_product_modifications`.

Les commandes créées avant la version 1.4.0 n’ont pas ces clés. Utilisez les valeurs de repli suivantes.

- `id` pour `product_id` ;
- `0` pour `option_id` ;
- `sku` pour `sku` et `product_sku` ;
- `true` pour `requires_shipping` et `tracks_inventory`.

`line_key` est unique dans une commande créée à partir du panier. Comme le gestionnaire peut ajouter deux fois le même produit, utilisez aussi l’indice de ligne. Le serveur attribue une identité aux lignes ajoutées dans le gestionnaire lors de l’enregistrement de la commande. Les lignes qui ont déjà un `line_key` le conservent.

`sCommerce::supportsIntegration('line-identity')` indique si la fonctionnalité est prise en charge.
