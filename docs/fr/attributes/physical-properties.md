# Poids et dimensions du produit

Dans l’onglet **Attributs** de la fiche produit, chaque mesure est accompagnée de son unité. Saisissez des entiers positifs ou nuls. Un champ vide vaut zéro.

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

`physicalValues()` renvoie les cinq mesures. Une valeur manquante vaut zéro et une valeur incorrecte lève une exception. Pour l’affichage, `attribute('weight')` renvoie la valeur dans `value` et le libellé avec l’unité, par exemple `1kg`, dans `label`. Un appel direct à `$product->weight` ne lit pas l’attribut.

Le panier et la commande rapide utilisent `physicalPayload()` pour les données de la ligne. La méthode consigne l’erreur et ignore la mesure illisible pour permettre au client de terminer sa commande.

## Mettre à niveau un magasin existant

La migration crée les attributs numériques manquants (type `0`), leurs traductions et leurs associations à la catégorie `0`. Les nouvelles installations stockent les mesures uniquement dans les attributs. Lors d’une mise à jour, la migration conserve les anciennes colonnes et leurs données. Les alias en double et les types non pris en charge interrompent la migration. Son annulation conserve les données des attributs.

À l’enregistrement du produit, chaque entier strictement positif d’une ancienne colonne remplace la valeur de l’attribut correspondant. La même transaction remet la colonne à zéro. Les enregistrements suivants ignorent ce zéro. L’unité d’une ancienne valeur décimale étant inconnue, celle-ci reste dans le formulaire jusqu’à ce que vous la remplaciez manuellement.

Le gestionnaire enregistre le produit avant de copier ses attributs. L’import CSV convertit les anciennes clés en attributs. Les écritures SQL en masse, `insert`, `upsert` et `query()->update()` contournent l’enregistrement du modèle. Dans les importateurs externes, enregistrez explicitement les attributs et incluez les mesures physiques si vous remplacez tout le jeu d’attributs.

## Attributs de liste existants

La migration préserve les listes (type `3`), les ID des options, les associations et les choix actuels des produits. Le champ `alias` de l’option contient la mesure en unités de stockage et `base` son libellé. Par exemple, une option d’alias `1000` peut avoir le libellé `1kg`. Ni l’ID ni le libellé ne déterminent la mesure.

L’enregistrement réutilise l’option dont l’alias correspond à la mesure. Si elle n’existe pas, sCommerce crée une option avec un libellé tel que `250g`, `25.5cm` ou `500ml`. L’attribut reste une liste.
