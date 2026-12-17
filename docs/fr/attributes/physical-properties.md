# Poids et dimensions du produit

Modifier les mesures sur l'onglet **Attributs** du formulaire de produit. Chaque champ montre son unité. Saisissez un nombre entier non négatif. Un champ vide signifie zéro.

| Attribut | Unité | Exemple |
| --- | --- | --- |
| `weight` | g | 1000 pour 1 kg |
| `width`, `height`, `length` | millimètres | 255 pour 25.5 cm |
| `volume` | millilitres | 500 pour 0.5 l |

## Lire et enregistrer les mesures

Utilisez le modèle de produit pour enregistrer une valeur dans son unité de stockage.

```php
$product->setPhysicalValue('weight', 1000)->save();
$measurements = $product->physicalValues();
$weight = $product->attribute('weight');
```

`physicalValues()` retourne les cinq mesures. Valeurs manquantes par défaut à zéro. Une valeur illisible soulève une exception. Pour l'affichage, `attribute('weight')` fournit la valeur stockée dans `value` et une étiquette formatée comme `1kg` dans `label`. L'accès direct à `$product->weight` ne lit pas l'attribut.

Le chariot et la caisse rapide utilisent `physicalPayload()` pour les données de ligne. Il enregistre et omet les mesures illisibles afin que la caisse puisse continuer.

## Mettre à niveau un magasin existant

La migration crée des attributs numériques manquants (type `0`), des traductions et des liens vers la catégorie `0`. Les installations fraîches ne stockent les mesures que dans les attributs. Lors des mises à niveau, la migration laisse en place les colonnes de produits existantes et leurs valeurs. Des alias ou des types non pris en charge font cesser la migration. La renvoyer en arrière préserve les données d'attribut.

Lorsque vous enregistrez un produit, chaque nombre entier positif dans une colonne d'héritage remplace l'attribut correspondant. La même transaction réinitialise cette colonne à zéro. Les sauvegardes suivantes ignorent les zéros. Une valeur d'héritage fractionnée n'a pas d'unité fiable, de sorte que le formulaire le garde disponible pour la correction manuelle jusqu'à ce que vous entrez un remplacement.

Le gestionnaire enregistre le produit source avant de copier ses attributs. CSV importe les clés de carte héritées des attributs. Les importateurs externes qui utilisent des SQL, `insert`, `upsert` ou `query()->update()` en vrac contournent la logique de sauvegarde du modèle. Écrivez les attributs explicitement et incluez les mesures lors du remplacement de l'ensemble d'attributs complet.

## Attributs de liste existants

La migration préserve les attributs de la liste (type `3`), les ID d'option, les liens et les sélections de produits. Le `alias` de l'option détient la mesure dans son unité de stockage et le `base` détient l'étiquette d'affichage. Par exemple, une option avec alias `1000` peut afficher `1kg`. L'option ID et l'étiquette ne déterminent pas la mesure.

Enregistrer une mesure réutilise une option avec l'alias correspondant. Si aucune n'existe, sCommerce en crée une avec une étiquette d'unité comme `250g`, `25.5cm` ou `500ml`. L'attribut conserve son type de liste.
