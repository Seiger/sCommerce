---
id: custom
title: Attributs personnalisés
sidebar_position: 1
---

## Créer un champ

Dans le manager, ouvrez **Commerce → Attributs**. Ajouter un attribut, sélectionner le type d'entrée personnalisé et saisir une clé unique comme `custom_field`. Saisissez le titre, la description et le texte d'aide. Attribuer l'attribut à la catégorie du produit.

Les deux formes de produit chargent le modèle de Blade par son alias. Pour cet exemple, créez `assets/modules/scommerce/attribute/custom_field.blade.php`. Le gérant fournit `$attribute`. Utilisez son ID numérique dans le nom du champ et marquez le formulaire tel que modifié lorsque l'utilisateur modifie un champ.

```blade
<label>
    {{ $attribute->pagetitle }}
    <input type="text" name="attribute__{{ $attribute->id }}"
           value="{{ $attribute->value ?? '' }}" onchange="documentDirty=true;">
</label>
```

## Stocker plusieurs valeurs

Le formulaire d'attributs enregistre une chaîne non vide après avoir coupé l'espace blanc. Pour un groupe de champs, soumettez plutôt un tableau. Le gestionnaire stocke le tableau sous JSON. Utilisez un index séparé pour chaque ligne répétée.

```blade
@php($rows = json_decode($attribute->value ?? '[]', true) ?: [])
@foreach($rows ?: [[]] as $i => $row)
    <input type="number" name="attribute__{{ $attribute->id }}[{{ $i }}][width]"
           value="{{ $row['width'] ?? '' }}" onchange="documentDirty=true;">
    <textarea name="attribute__{{ $attribute->id }}[{{ $i }}][note]"
              onchange="documentDirty=true;">{{ $row['note'] ?? '' }}</textarea>
@endforeach
```

Utilisez la même convention de nommage pour les cases à cocher et les listes. Une case à cocher non cochée n'envoie aucune valeur. Valider les valeurs soumises dans le projet avant de les utiliser dans les calculs ou les filtres.

## Lire l'attribut produit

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
