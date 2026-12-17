---
id: custom
title: Attributs personnalisés
sidebar_position: 1
---

## Créer un champ

Dans le gestionnaire, ouvrez **Commerce → Attributs**. Ajoutez un attribut, choisissez le type de saisie personnalisé et indiquez une clé unique, par exemple `custom_field`. Renseignez le nom, la description et le texte d’aide. Associez l’attribut à la catégorie du produit.

Les deux formulaires de produit chargent le modèle Blade à partir de son alias. Pour cet exemple, créez `assets/modules/scommerce/attribute/custom_field.blade.php`. Le gestionnaire transmet `$attribute`. Incluez l’ID numérique de l’attribut dans le nom du champ. Après chaque modification du champ, marquez le formulaire comme modifié.

```blade
<label>
    {{ $attribute->pagetitle }}
    <input type="text" name="attribute__{{ $attribute->id }}"
           value="{{ $attribute->value ?? '' }}" onchange="documentDirty=true;">
</label>
```

## Stocker plusieurs valeurs

Le formulaire des attributs supprime les espaces en début et en fin de chaîne et enregistre la chaîne si elle n’est pas vide. Pour un groupe de champs, envoyez un tableau. Le gestionnaire l’enregistre au format JSON. Utilisez un indice distinct pour chaque ligne répétée.

```blade
@php($rows = json_decode($attribute->value ?? '[]', true) ?: [])
@foreach($rows ?: [[]] as $i => $row)
    <input type="number" name="attribute__{{ $attribute->id }}[{{ $i }}][width]"
           value="{{ $row['width'] ?? '' }}" onchange="documentDirty=true;">
    <textarea name="attribute__{{ $attribute->id }}[{{ $i }}][note]"
              onchange="documentDirty=true;">{{ $row['note'] ?? '' }}</textarea>
@endforeach
```

Appliquez la même convention de nommage aux cases à cocher et aux listes. Une case non cochée n’envoie aucune valeur. Vérifiez les données reçues dans le projet avant tout calcul ou filtrage.

## Lire l’attribut produit

`$product->attribute('custom_field')` retourne le premier attribut correspondant ou `null`. Le type personnalisé expose la chaîne stockée dans `value` et `label`. Décodez JSON uniquement pour un champ qui stocke un tableau.

```php
$field = $product->attribute('custom_field');
$rows = json_decode($field?->value ?? '[]', true) ?: [];
```

```blade
@foreach($rows as $row)
    <p>{{ $row['note'] ?? '' }}</p>
@endforeach
```
