---
id: custom
title: Atrybuty własne
sidebar_position: 1
---

## Tworzenie pola

W panelu administracyjnym otwórz **Commerce → Atrybuty**. Dodaj atrybut, wybierz własny typ pola i podaj unikatowy klucz, np. `custom_field`. Wpisz nazwę, opis i podpowiedź. Przypisz atrybut do kategorii produktu.

Oba formularze produktu wczytują szablon Blade na podstawie aliasu. W tym przykładzie utwórz plik `assets/modules/scommerce/attribute/custom_field.blade.php`. Panel administracyjny przekazuje do szablonu zmienną `$attribute`. W nazwie pola użyj liczbowego identyfikatora atrybutu. Po edycji pola oznacz formularz jako zmieniony.

```blade
<label>
    {{ $attribute->pagetitle }}
    <input type="text" name="attribute__{{ $attribute->id }}"
           value="{{ $attribute->value ?? '' }}" onchange="documentDirty=true;">
</label>
```

## Zapisywanie kilku wartości

Formularz atrybutów usuwa spacje z obu końców ciągu znaków i zapisuje go, jeśli nie jest pusty. Dla grupy pól przekaż tablicę. Panel administracyjny zapisze ją w formacie JSON. Każdemu powtarzającemu się wierszowi nadaj osobny indeks.

```blade
@php($rows = json_decode($attribute->value ?? '[]', true) ?: [])
@foreach($rows ?: [[]] as $i => $row)
    <input type="number" name="attribute__{{ $attribute->id }}[{{ $i }}][width]"
           value="{{ $row['width'] ?? '' }}" onchange="documentDirty=true;">
    <textarea name="attribute__{{ $attribute->id }}[{{ $i }}][note]"
              onchange="documentDirty=true;">{{ $row['note'] ?? '' }}</textarea>
@endforeach
```

Stosuj tę samą zasadę nazewnictwa do pól wyboru i list. Niezaznaczone pole wyboru nie przesyła wartości. W projekcie sprawdź otrzymane dane przed użyciem ich do obliczeń lub filtrowania.

## Odczyt atrybutu produktu

`$product->attribute('custom_field')` zwraca pierwszy pasujący atrybut lub `null`. W przypadku własnego typu pola `value` i `label` zawierają zapisany ciąg znaków. Dekoduj JSON tylko w polach, w których przechowujesz tablicę.

```php
$field = $product->attribute('custom_field');
$rows = json_decode($field?->value ?? '[]', true) ?: [];
```

```blade
@foreach($rows as $row)
    <p>{{ $row['note'] ?? '' }}</p>
@endforeach
```
