---
id: integration
title: Intégration
sidebar_position: 6
---

Intégrez les capacités sCommerce dans votre code en utilisant les exemples ci-dessous.

## Arborescence des sous-catégories

Afin d'obtenir la catégorie souhaitée avec les sous-catégories, utilisez la méthode de construction récursive de l'arbre de catégorie `sCommerce::getTreeActiveCategories(evo()->documentIdentifier, 10)`.

Cette méthode retournera la catégorie recherchée avec les sous-catégories construites de façon récursive. La profondeur de nidification dépend du paramètre `$dept` (par défaut 10). Lorsque le paquet **sLang** est installé, la locale actuelle est appliquée automatiquement, et vous pouvez demander des valeurs TV en utilisant le troisième argument.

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
            ['menu_main', 'menu_footer'] // optional TV list
        );
        ...
    }
}
```

#### Arguments de la méthode getTreeActiveCategories()

À partir de l'exemple ci-dessus:

`evo()->documentIdentifier` - Le ID de la catégorie pour laquelle vous voulez récupérer des données. Nombre type entier.

`10` - profondeur de nidification pour obtenir des sous-catégories. Nombre type entier. Par défaut 10.

`['menu_main', 'menu_footer']` *(facultatif)* – Array avec des noms TV qui devraient être annexés à chaque catégorie lorsque **sLang** est installé. Par défaut vers un tableau vide.

#### Appliquer le résultat de l'appel getTreeActiveCategories()

Voir ci-dessous pour un exemple d'utilisation du résultat de l'appel de méthode getTreeActiveCategories() dans le modèle Blade.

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

Pour obtenir tous les produits liés à la catégorie actuelle, il suffit d'appeler les modèles de produits liés comme ceci:

```php
...
use Seiger\sCommerce\Models\sCategory;
...
$category = sCategory::find(evo()->documentIdentifier);
$products = $category->products()->count(); // Products count
$products = $category->products; // Products list
```

## Catégorie et sous-catégorie de produits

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

Les arguments sont la taille de la page (par défaut `1000`), la catégorie ID (par défaut), la langue (par défaut) et la profondeur (par défaut `10`). L'exemple demande des produits 24 par page dans `base`. La méthode renvoie un paginateur. Utilisez `$products->items()` pour la page actuelle et `$products->total()` pour le nombre total.

## attribut produit

Vous pouvez obtenir la valeur d'un attribut de produit en passant son [clé](../attributes/index.md#clé).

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

Depuis 1.4.0, chaque nouvelle ligne de commande (cart en magasin, commande rapide, éditeur de gestionnaire et commandes répétées) stocke son identité dans l'ordre `products` JSON à côté des clés existantes (`id`, `title`, `price`, `quantity` et autres):

| Clé | Type | Signification |
|---|---|---|
| `line_key` | chaîne | `"{productId}:{optionId}"`, par exemple `"5:3"`; lignes d'une entrée de panier à deux pièces ajouter la clé de pièce: `"5:0:lot-11"` |
| `product_id` | Int | id produit (même que `id`) |
| `option_id` | Int | option de chariot id; `0` = aucun |
| `sku` | chaîne | SKU; égale `product_sku` à moins qu'un écouteur `sCommerce.ResolveLineIdentity` ne définisse une variante SKU |
| `product_sku` | chaîne | le produit lui-même SKU |
| `gtin` | chaîne ou null | produit GTIN |
| `unit_price_net`, `tax_rate` | flotteur ou nul | les détenteurs de place d'impôt, remplis uniquement par les écouteurs `sCommerce.ResolveOrderTaxes` |
| `requires_shipping` | bool | la ligne est expédiée |
| `tracks_inventory` | bool | le nombre de lignes par rapport à l'inventaire |
| `retail_excise_rate`, `retail_excise_amount` | flotteur | seulement sur les lignes avec accise au détail: son taux et le montant inclus dans le total de la ligne, pour le reçu |
| `deposit_unit`, `exchange_quantity`, `deposit_quantity`, `deposit_amount`, `deposit_returnable`, `deposit_terms`, `deposit_returned_quantity` | mélangés | seulement sur les lignes avec un dépôt de conteneur consigné, voir [Consigne des emballages réutilisables](payments/index.md#consigne-des-emballages-réutilisables) |
| `measure`, `base_unit`, `price_unit`, `price_per`, `factor`, `quantity_*`, `quantity_label`, `unit_price_label`, `line_weight`, `actual_quantity*` | mélangés | uniquement sur les lignes de produits vendus en poids, longueur, volume ou nombre; `quantity` est alors en unités de base (grammes, millimètres, millilitres, articles). Voir [Quantités mesurées](measured-quantities.md#lignes-de-commande) |
| `part_key`, `part_label`, `allocation` | chaîne, chaîne, tableau | Seulement sur les lignes d'une entrée de chariot divisée par un écouteur `sCommerce.SplitCartLine`, par exemple par lots de stock: la clé de pièce, son étiquette et l'attribution de l'écouteur. Voir [Fractionner les lignes du panier](events.md#fractionner-les-lignes-du-panier) |

Les écouteurs fiscaux peuvent également ajouter `tax_code`, `unit_price_gross`, `tax_amount` et `prices_include_tax`. Voir [Événements](events.md#lignes-de-commande-traitement-et-taxes).

Deux lignes de chariots du même produit avec différentes options sont désormais reconnaissables par `option_id` et `line_key`. La signification d'un id d'option est définie par le projet, par exemple par ses écouteurs de prix; il n'identifie pas une ligne de `s_product_modifications`.

Les commandes créées avant 1.4.0 n'ont pas ces clés. Les consommateurs doivent revenir à:

- `id` pour `product_id`;
- `0` pour `option_id`;
- `sku` pour `sku` et `product_sku`;
- `true` pour `requires_shipping` et `tracks_inventory`.

`line_key` est unique dans un ordre créé à partir du panier. Un gestionnaire peut ajouter le même produit deux fois, de sorte que les consommateurs devraient également utiliser l'index de ligne. Les lignes ajoutées dans le gestionnaire reçoivent leur identité sur le serveur lorsque l'ordre est enregistré; les lignes qui ont déjà un `line_key` le conservent.

`sCommerce::supportsIntegration('line-identity')` rapports de soutien.
