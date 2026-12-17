---
id: custom
title: Custom attributes
sidebar_position: 1
---

## Create a field

In the manager, open **Commerce → Attributes**. Add an attribute, select the custom input type and enter a unique key such as `custom_field`. Enter the title, description and help text. Assign the attribute to the product's category.

Both product forms load the Blade template by its alias. For this example, create `assets/modules/scommerce/attribute/custom_field.blade.php`. The manager supplies `$attribute`. Use its numeric ID in the field name and mark the form as changed when the user edits a field.

```blade
<label>
    {{ $attribute->pagetitle }}
    <input type="text" name="attribute__{{ $attribute->id }}"
           value="{{ $attribute->value ?? '' }}" onchange="documentDirty=true;">
</label>
```

## Store several values

The attributes form trims whitespace and saves the string only if it still contains a value. For a group of fields, submit an array instead. The manager stores the array as JSON. Use a separate index for each repeated row.

```blade
@php($rows = json_decode($attribute->value ?? '[]', true) ?: [])
@foreach($rows ?: [[]] as $i => $row)
    <input type="number" name="attribute__{{ $attribute->id }}[{{ $i }}][width]"
           value="{{ $row['width'] ?? '' }}" onchange="documentDirty=true;">
    <textarea name="attribute__{{ $attribute->id }}[{{ $i }}][note]"
              onchange="documentDirty=true;">{{ $row['note'] ?? '' }}</textarea>
@endforeach
```

Use the same naming convention for checkboxes and lists. An unchecked checkbox sends no value. Validate the submitted values in the project before using them in calculations or filters.

## Read the product attribute

`$product->attribute('custom_field')` returns the first matching attribute or `null`. The custom type exposes the stored string in `value` and `label`. Decode JSON only for a field that stores an array.

```php
$field = $product->attribute('custom_field');
$rows = json_decode($field?->value ?? '[]', true) ?: [];
```

```blade
@foreach($rows as $row)
    <p>{{ $row['note'] ?? '' }}</p>
@endforeach
```
