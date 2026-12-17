---
id: custom
title: Atrybuty własne
sidebar_position: 1
---

## Utwórz pole

W menedżerze, otwórz **Handel → Atrybuty**. Dodaj atrybut, wybierz własny typ wejścia i wprowadź unikalny klucz, taki jak `custom_field`. Wprowadź tytuł, opis i tekst pomocy. Przypisanie atrybutu do kategorii produktu.

Oba formy produktu ładują szablon Blade przez jego alias. Na ten przykład, utwórz `assets/modules/scommerce/attribute/custom_field.blade.php`. Menadżer dostarcza `$attribute`. Użyj jego numerycznego ID w nazwie pola i zaznacz formularz jako zmieniony, gdy użytkownik edytowa pole.

```blade
<label>
    {{ $attribute->pagetitle }}
    <input type="text" name="attribute__{{ $attribute->id }}"
           value="{{ $attribute->value ?? '' }}" onchange="documentDirty=true;">
</label>
```

## Przechowuj kilka wartości

Atrybuty zapisuje niepusty ciąg po przycięciu spacji. W przypadku grupy pól należy zamiast tego podać tablicę. Menadżer przechowuje tablicę jako JSON. Użyj osobnego indeksu dla każdego powtarzanego wiersza.

```blade
@php($rows = json_decode($attribute->value ?? '[]', true) ?: [])
@foreach($rows ?: [[]] as $i => $row)
    <input type="number" name="attribute__{{ $attribute->id }}[{{ $i }}][width]"
           value="{{ $row['width'] ?? '' }}" onchange="documentDirty=true;">
    <textarea name="attribute__{{ $attribute->id }}[{{ $i }}][note]"
              onchange="documentDirty=true;">{{ $row['note'] ?? '' }}</textarea>
@endforeach
```

Użyj tej samej konwencji nazw dla pól wyboru i list. Niekontrolowane pole wyboru nie wysyła wartości. Sprawdź podane wartości w projekcie przed ich wykorzystaniem w obliczeniach lub filtrach.

## Przeczytaj atrybut produktu

`$product->attribute('custom_field')` zwraca pierwszy odpowiadający atrybut lub `null`. Niestandardowy typ wyświetla zapisany ciąg w `value` i `label`. Dekoduj JSON tylko dla pola, które przechowuje tablicę.

```php
$field = $product->attribute('custom_field');
$rows = json_decode($field?->value ?? '[]', true) ?: [];
```

```blade
@foreach($rows as $row)
    <p>{{ $row['note'] ?? '' }}</p>
@endforeach
```
