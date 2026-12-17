---
id: custom
title: Користувацькі атрибути
sidebar_position: 1
---

## Створення поля

У менеджері відкрийте **Commerce → Атрибути**. Додайте атрибут, виберіть користувацький тип вводу й укажіть унікальний ключ, наприклад `custom_field`. Введіть назву, опис і підказку. Прив’яжіть атрибут до категорії товару.

Обидві форми товару підключають шаблон Blade за псевдонімом. Для цього прикладу створіть `assets/modules/scommerce/attribute/custom_field.blade.php`. Менеджер передає `$attribute`. У назві поля вказуйте числовий ID атрибута. Після редагування поля позначайте форму як змінену.

```blade
<label>
    {{ $attribute->pagetitle }}
    <input type="text" name="attribute__{{ $attribute->id }}"
           value="{{ $attribute->value ?? '' }}" onchange="documentDirty=true;">
</label>
```

## Збереження кількох значень

Форма атрибутів обрізає пробіли й зберігає непорожній рядок. Для групи полів передавайте масив. Менеджер збереже його як JSON. Для кожного повторюваного рядка використовуйте окремий індекс.

```blade
@php($rows = json_decode($attribute->value ?? '[]', true) ?: [])
@foreach($rows ?: [[]] as $i => $row)
    <input type="number" name="attribute__{{ $attribute->id }}[{{ $i }}][width]"
           value="{{ $row['width'] ?? '' }}" onchange="documentDirty=true;">
    <textarea name="attribute__{{ $attribute->id }}[{{ $i }}][note]"
              onchange="documentDirty=true;">{{ $row['note'] ?? '' }}</textarea>
@endforeach
```

Дотримуйтеся такої самої схеми назв для прапорців і списків. Непозначений прапорець не надсилає значення. Перевіряйте отримані дані в проєкті перед обчисленнями чи фільтрацією.

## Читання атрибута товару

`$product->attribute('custom_field')` повертає перший відповідний атрибут або `null`. Для користувацького типу поля `value` і `label` містять збережений рядок. Декодуйте JSON лише для поля, у якому зберігаєте масив.

```php
$field = $product->attribute('custom_field');
$rows = json_decode($field?->value ?? '[]', true) ?: [];
```

```blade
@foreach($rows as $row)
    <p>{{ $row['note'] ?? '' }}</p>
@endforeach
```
