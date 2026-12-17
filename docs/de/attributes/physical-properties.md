# Gewicht und Abmessungen des Produkts

Unter **Attribute** im Produktformular steht neben jedem Messwert die zugehörige Einheit. Geben Sie nicht negative ganze Zahlen ein. Ein leeres Feld steht für null.

| Attribut | Einheit | Beispiel |
| --- | --- | --- |
| `weight` | Gramm | 1000 für 1 kg |
| `width`, `height`, `length` | Millimeter | 255 für 25,5 cm |
| `volume` | Milliliter | 500 für 0,5 l |

## Messwerte lesen und speichern

Übergeben Sie dem Produktmodell die Werte in den jeweiligen Speichereinheiten.

```php
$product->setPhysicalValue('weight', 1000)->save();
$measurements = $product->physicalValues();
$weight = $product->attribute('weight');
```

`physicalValues()` liefert alle fünf Messwerte. Fehlende Werte entsprechen null. Ungültige Werte lösen eine Ausnahme aus. Für die Anzeige liefert `attribute('weight')` den gespeicherten Wert in `value` und eine Beschriftung mit Einheit wie `1kg` in `label`. Ein direkter Zugriff auf `$product->weight` liest das Attribut nicht aus.

Warenkorb und Schnellcheckout verwenden `physicalPayload()` für die Positionsdaten. Die Methode protokolliert Fehler und überspringt unlesbare Messwerte, damit der Kunde die Bestellung abschließen kann.

## Upgrade eines bestehenden Stores

Die Migration erstellt fehlende numerische Attribute (Typ `0`), Übersetzungen und Verknüpfungen mit der Kategorie `0`. Neuinstallationen speichern Messwerte ausschließlich als Attribute. Bei einem Update bleiben die bisherigen Produktspalten und ihre Werte erhalten. Doppelte Aliasse oder nicht unterstützte Typen stoppen die Migration. Auch nach einem Rollback bleiben die Attributdaten erhalten.

Beim Speichern eines Produkts ersetzt jede positive Ganzzahl aus einer alten Spalte den entsprechenden Attributwert. Dieselbe Transaktion setzt die Spalte auf null. Bei späteren Speichervorgängen wird die Null ignoriert. Bei alten Werten mit Nachkommastellen ist die Einheit unbekannt. Solche Werte bleiben zur manuellen Korrektur im Formular, bis Sie ausdrücklich einen Ersatz eingeben.

Der Manager speichert das Produkt vor dem Kopieren seiner Attribute. Der CSV-Import ordnet alte Schlüssel den entsprechenden Attributen zu. SQL-Massenschreibvorgänge, `insert`, `upsert` und `query()->update()` umgehen die Speicherlogik des Modells. Schreiben Sie die Attribute in externen Importern ausdrücklich und berücksichtigen Sie die physischen Eigenschaften, wenn Sie den gesamten Attributsatz ersetzen.

## Bestehende Listenattribute

Die Migration erhält Listenattribute (Typ `3`), Options-IDs, Verknüpfungen und die aktuelle Auswahl je Produkt. Das Feld `alias` einer Option enthält den Messwert in der Speichereinheit, `base` die Beschriftung. Eine Option mit dem Alias `1000` kann etwa die Beschriftung `1kg` tragen. Weder ID noch Beschriftung bestimmen den Messwert.

Beim Speichern wird die Option mit dem passenden Alias wiederverwendet. Fehlt sie, erstellt sCommerce eine Option mit einer Beschriftung wie `250g`, `25.5cm` oder `500ml`. Das Attribut bleibt eine Liste.
