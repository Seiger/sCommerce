# Gewicht und Abmessungen des Produkts

Maße bearbeiten auf der Registerkarte **Attribute** des Produktformulars. Jedes Feld zeigt seine Einheit. Geben Sie eine nicht negative ganze Zahl ein. Ein leeres Feld bedeutet Null.

| Attribut | Einheit | Beispiel |
| --- | --- | --- |
| `weight` | Gramm | 1000 für 1 kg |
| `width`, `height`, `length` | Millimeter | 255 für 25.5 cm |
| `volume` | Milliliter | 500 für 0.5 l |

## Messwerte lesen und speichern

Verwenden Sie das Produktmodell, um einen Wert in seiner Speichereinheit zu speichern.

```php
$product->setPhysicalValue('weight', 1000)->save();
$measurements = $product->physicalValues();
$weight = $product->attribute('weight');
```

`physicalValues()` gibt alle fünf Messungen zurück. Fehlende Werte werden standardmäßig auf Null gesetzt. Ein unlesbarer Wert wirft eine Ausnahme auf. Für die Anzeige liefert `attribute('weight')` den gespeicherten Wert in `value` und ein formatiertes Etikett wie `1kg` in `label`. Beim direkten Zugriff auf `$product->weight` wird das Attribut nicht gelesen.

Der Warenkorb und die schnelle Kasse verwenden `physicalPayload()` für Liniendaten. Es protokolliert und lässt unlesbare Messungen aus, damit die Kasse fortgesetzt werden kann.

## Upgrade eines bestehenden Stores

Die Migration erzeugt fehlende numerische Attribute (Typ `0`), Übersetzungen und Links zur Kategorie `0`. Frische Anlagen speichern Messungen nur in Attributen. Bei Upgrades verlässt die Migration bestehende Produktspalten und deren Werte. Duplizieren von Aliasen oder nicht unterstützten Typen stoppen die Migration. Das Zurückrollen bewahrt Attributdaten.

Wenn Sie ein Produkt speichern, ersetzt jede positive ganze Zahl in einer Legacy-Spalte das entsprechende Attribut. Dieselbe Transaktion setzt diese Spalte auf Null zurück. Nachher werden die Nullen ignoriert. Ein fraktionierter Legacy-Wert hat keine zuverlässige Einheit, so dass das Formular es zur manuellen Korrektur bereithält, bis Sie einen Ersatz eingeben.

Der Manager speichert das Quellprodukt vor dem Kopieren seiner Attribute. CSV importiert Kartenvermächtnisschlüssel zu Attributen. Externe Importeure, die Massen SQL, `insert`, `upsert` oder `query()->update()` verwenden, umgehen die Speicherlogik des Modells. Schreiben Sie die Attribute explizit und enthalten Sie die Messungen beim Ersetzen des vollständigen Attributsatzes.

## Bestehende Listenattribute

Die Migration bewahrt Listenattribute (Typ `3`), Options-IDs, Links und Produktauswahlen. Die Option `alias` hält die Messung in der Speichereinheit und `base` das Display-Label. Beispielsweise kann eine Option mit Alias `1000` `1kg` anzeigen. Die Option ID und das Etikett bestimmen die Messung nicht.

Das Speichern einer Messung verwendet eine Option mit dem passenden Alias. Falls keines vorhanden ist, erstellt sCommerce eins mit einem Unit Label wie `250g`, `25.5cm` oder `500ml`. Das Attribut behält seinen Listentyp.
