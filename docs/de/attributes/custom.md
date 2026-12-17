---
id: custom
title: Benutzerdefinierte Attribute
sidebar_position: 1
---

## Ein Feld erstellen

Öffnen Sie im Manager **Commerce → Attribute**. Fügen Sie ein Attribut hinzu, wählen Sie den benutzerdefinierten Eingabetyp und geben Sie einen eindeutigen Schlüssel wie `custom_field` ein. Tragen Sie Name, Beschreibung und Hilfetext ein. Ordnen Sie das Attribut der Produktkategorie zu.

Beide Produktformulare laden die Blade-Vorlage über den Alias. Erstellen Sie für dieses Beispiel `assets/modules/scommerce/attribute/custom_field.blade.php`. Der Manager übergibt `$attribute`. Verwenden Sie im Feldnamen die numerische ID des Attributs und markieren Sie das Formular nach der Bearbeitung des Feldes als geändert.

```blade
<label>
    {{ $attribute->pagetitle }}
    <input type="text" name="attribute__{{ $attribute->id }}"
           value="{{ $attribute->value ?? '' }}" onchange="documentDirty=true;">
</label>
```

## Mehrere Werte speichern

Das Attributformular entfernt führende und abschließende Leerzeichen und speichert die Zeichenfolge, sofern sie danach nicht leer ist. Übergeben Sie für eine Gruppe von Feldern ein Array. Der Manager speichert es als JSON. Verwenden Sie für jede wiederholte Zeile einen eigenen Index.

```blade
@php($rows = json_decode($attribute->value ?? '[]', true) ?: [])
@foreach($rows ?: [[]] as $i => $row)
    <input type="number" name="attribute__{{ $attribute->id }}[{{ $i }}][width]"
           value="{{ $row['width'] ?? '' }}" onchange="documentDirty=true;">
    <textarea name="attribute__{{ $attribute->id }}[{{ $i }}][note]"
              onchange="documentDirty=true;">{{ $row['note'] ?? '' }}</textarea>
@endforeach
```

Halten Sie sich bei Kontrollkästchen und Listen an dasselbe Namensschema. Ein nicht aktiviertes Kontrollkästchen sendet keinen Wert. Prüfen Sie die übermittelten Daten im Projekt, bevor Sie sie für Berechnungen oder Filter verwenden.

## Lesen Sie das Produktattribut

`$product->attribute('custom_field')` gibt das erste passende Attribut oder `null` zurück. Beim benutzerdefinierten Typ enthalten `value` und `label` die gespeicherte Zeichenfolge. Dekodieren Sie JSON nur bei Feldern, in denen Sie ein Array speichern.

```php
$field = $product->attribute('custom_field');
$rows = json_decode($field?->value ?? '[]', true) ?: [];
```

```blade
@foreach($rows as $row)
    <p>{{ $row['note'] ?? '' }}</p>
@endforeach
```
