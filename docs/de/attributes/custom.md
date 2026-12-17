---
id: custom
title: Benutzerdefinierte Attribute
sidebar_position: 1
---

## Ein Feld erstellen

Im Manager öffnen Sie **Handel → Attribute**. Fügen Sie ein Attribut hinzu, wählen Sie den benutzerdefinierten Eingabetyp und geben Sie einen eindeutigen Schlüssel wie `custom_field` ein. Geben Sie Titel, Beschreibung und Hilfetext ein. Das Attribut der Produktkategorie zuweisen.

Beide Produktformen laden die Blade-Vorlage durch ihren Alias. Erstellen Sie für dieses Beispiel `assets/modules/scommerce/attribute/custom_field.blade.php`. Der Manager liefert `$attribute`. Verwenden Sie im Feldnamen seine numerische ID und markieren Sie das Formular als geändert, wenn der Benutzer ein Feld bearbeitet.

```blade
<label>
    {{ $attribute->pagetitle }}
    <input type="text" name="attribute__{{ $attribute->id }}"
           value="{{ $attribute->value ?? '' }}" onchange="documentDirty=true;">
</label>
```

## Mehrere Werte speichern

Die Attribute Form speichert einen nicht leeren String nach dem Trimmen des Leerzeichens. Geben Sie stattdessen für eine Gruppe von Feldern einen Array ein. Der Manager speichert das Array als JSON. Verwenden Sie einen separaten Index für jede wiederholte Zeile.

```blade
@php($rows = json_decode($attribute->value ?? '[]', true) ?: [])
@foreach($rows ?: [[]] as $i => $row)
    <input type="number" name="attribute__{{ $attribute->id }}[{{ $i }}][width]"
           value="{{ $row['width'] ?? '' }}" onchange="documentDirty=true;">
    <textarea name="attribute__{{ $attribute->id }}[{{ $i }}][note]"
              onchange="documentDirty=true;">{{ $row['note'] ?? '' }}</textarea>
@endforeach
```

Verwenden Sie die gleiche Namenskonvention für Checkboxen und Listen. Ein ungechecktes Kontrollkästchen sendet keinen Wert. Validierung der eingereichten Werte im Projekt, bevor sie in Berechnungen oder Filtern verwendet werden.

## Lesen Sie das Produktattribut

`$product->attribute('custom_field')` gibt das erste passende Attribut oder `null` zurück. Der benutzerdefinierte Typ stellt den gespeicherten String in `value` und `label` frei. Dekodieren Sie JSON nur für ein Feld, das ein Array speichert.

```php
$field = $product->attribute('custom_field');
$rows = json_decode($field?->value ?? '[]', true) ?: [];
```

```blade
@foreach($rows as $row)
    <p>{{ $row['note'] ?? '' }}</p>
@endforeach
```
