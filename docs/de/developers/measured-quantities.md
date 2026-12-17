# Messbare Mengen

Seit 1.4.0 lassen sich Produkte auch nach Gewicht, Länge, Volumen oder Anzahl verkaufen, etwa Kabel pro Meter, Farbe pro Liter, Sand pro Kilogramm oder Werbeeinblendungen pro Tausend. Jede Menge wird als ganze Zahl von **Basiseinheiten** angegeben.

| Verkaufsart | Basiseinheit | Preiseinheiten | Preisbasis |
|---|---|---|---|
| `weight` | Gramm (`g`) | `kg`, `g` | 1, 10, 100 oder 1000 Preiseinheiten, höchstens 1 kg |
| `length` | Millimeter (`mm`) | `m`, `cm`, `mm` | 1, 10, 100 oder 1000 Preiseinheiten, höchstens 1 m |
| `volume` | Milliliter (`ml`) | `l`, `ml` | 1, 10, 100 oder 1000 Preiseinheiten, höchstens 1 l |
| `count` | Stück | — | pro 1, 1 000 oder 1 000 000 Stück |

Der Preis gilt für `factor` Basiseinheiten. Der Faktor ergibt sich aus der Anzahl der Basiseinheiten je Preiseinheit multipliziert mit der Preisbasis. Für `€1.20 / m` beträgt er 1000, für `€2.49 / 100 g` beträgt er 100 und für `€2.50 / 1,000` Werbeeinblendungen beträgt er 1000. Die Positionssumme in Cent wird mit `round_half_up(price × quantity ÷ factor)` ganzzahlig aus dem ungerundeten Preis berechnet (`price_regular` hat fünf Nachkommastellen). Der Einzelpreis wird nie vorab auf Cent gerundet.

Stückware, ältere Bestellungen und Themes, die ganzzahlige Mengen senden, funktionieren wie bisher. Führen Sie die sCommerce-Migrationen aus, um die Produktspalten hinzuzufügen.

## Produkte

Unter **Verkaufsart** im Produktformular legen Sie Verkaufsart, Preiseinheit, Preisbasis, Rundung, Schrittweite, Mindestmenge und Toleranz fest. Leere Felder übernehmen die Standardwerte der Website. Der Bestand von Messware wird in Basiseinheiten angegeben. Das Bestandsfeld zeigt die jeweilige Einheit an (etwa **Menge, mm**).

| Spalte in `s_products` | Bedeutung |
|---|---|
| `measure` | `0` Stück, `1` Gewicht, `2` Länge, `3` Volumen, `4` Anzahl |
| `price_unit` | Code der Preiseinheit (`kg`, `m` usw.), `NULL` = Standardwert der Website |
| `price_per` | Preisbasis in Preiseinheiten (`100` für einen Preis pro 100 g), `NULL` = Standardwert der Website |
| `quantity_step` | Bestellschritt in Basiseinheiten (`10` = zentimetergenauer Zuschnitt), `NULL` = Standardwert der Website |
| `quantity_min` | Mindestbestellmenge in Basiseinheiten, mindestens eine Schrittweite, `NULL` = Standardwert der Website |
| `quantity_tolerance` | Zulässige Überschreitung der bestellten Menge in Basispunkten (`500` = 5 %), `NULL` = Standardwert der Website |
| `quantity_rounding` | Rundung auf die Schrittweite im Shop (`up`, `nearest` oder `down`), `NULL` = Einstellung der Website für die Preiseinheit |

Hat ein Produkt Bestand oder ist es in einer Bestellung enthalten, lässt sich die Verkaufsart nicht ändern. Sonst hätten die gespeicherten Ganzzahlen eine andere Bedeutung. Für Messware ist kein Pfand auf Mehrwegverpackungen möglich. Physische Eigenschaften beziehen sich auf **eine Preiseinheit**, etwa Gramm pro Meter Kabel. Produkte vom Typ `count` sind meist Dienstleistungen ohne Versand und Bestandsführung. Bei Bestandsführung beträgt ihre Höchstmenge 2 000 000 000.

CSV-Import und -Export unterstützen die Spalten `measure` (`piece`, `weight`, `length`, `volume`, `count`), `price_unit`, `price_per`, `quantity_step`, `quantity_min`, `quantity_tolerance` und `quantity_rounding`. Bei fehlenden Spalten bleiben die Produktwerte erhalten. Ungültige Werte führen zu einem Fehler in der jeweiligen Zeile.

## Einstellungen

Unter **Messbare Mengen** in den Produkteinstellungen finden Sie für jede Verkaufsart die Standardwerte für Preiseinheit, Preisbasis, Schrittweite, Mindest- und Höchstmenge (in Basiseinheiten), Toleranz und Anzahl der Nachkommastellen bei der Eingabe (`product.measures`) sowie **Rundung auf die Schrittweite je Einheit** (`product.quantity_rounding`). Standardmäßig gilt `up` für Länge und Volumen (ein zu kurzer Zuschnitt ist unbrauchbar) und `nearest` für Gewicht. Ohne Einstellung wird aufgerundet. Bei ungültigen Eingaben bleiben die bisherigen Werte erhalten. Geänderte Vorgaben wirken sich nie auf gespeicherte Bestellpositionen aus.

## Shop

Die Signatur von `sCart::addProduct()` bleibt unverändert. Bei Messware hat das Feld `amount` in der Preiseinheit (`2.53` Meter, immer mit `.` als Dezimaltrennzeichen) Vorrang vor `quantity` in Basiseinheiten. sCommerce hebt die Menge bei Bedarf auf das Minimum an und rundet sie nach der Produktregel auf die Schrittweite. Die Höchstmenge und der auf die Schrittweite **abgerundete** verfügbare Bestand begrenzen die Menge. Bei einer Anpassung enthält die Antwort `quantityAdjusted: true` und eine entsprechende Meldung. Standardmäßig gilt die Mindestmenge.

```blade
{{-- Eingabe in der Preiseinheit. Bei Stückware erscheint das übliche Mengenfeld. --}}
<div>
    {!! sCommerce::quantityInput($product) !!}
    <button type="button" data-sc-buy="{{$product->id}}">Kaufen</button>
</div>
<span>{{ sCommerce::unitPrice($product) }}</span> {{-- €2.49 / 100 g --}}

{{-- Im Warenkorb --}}
{!! sCommerce::quantityInput($product, ['data-sc-quantity' => $product->id, 'value' => $amount]) !!}
```

`quantityInput()` erzeugt `<input type="number" name="amount">` mit `min`, `step` und `max` in der Preiseinheit sowie `data-sc-measure`, `data-sc-factor` (Basiseinheiten je Preiseinheit), `data-sc-step`, `data-sc-min` (Basiseinheiten), `data-sc-decimals` und `data-sc-unit`. Das mitgelieferte Skript übermittelt `amount` für diese Felder. Schnellbestellungen (`data-sc-fast-buy`) senden den Wert zusammen mit den übrigen Feldern.

Beschriftungen richten sich nach der Sprache. Einheiten (`kg` heißt auf Ukrainisch `кг`) sowie Dezimal- und Tausendertrennzeichen (`2,53 м`) stammen aus der Sprachdatei. Verwenden Sie `MeasuredQuantity::label($quantity, $rules, $locale)` und `MeasuredQuantity::unitPriceLabel($formattedPrice, $rules, $locale)`.

## Bestellpositionen

Positionen mit Messware enthalten zusätzlich die folgenden Schlüssel. Bei Stückware fehlen sie vollständig.

| Schlüssel | Beispiel | Anmerkungen |
|---|---|---|
| `quantity` | `2530` | Ganzzahl, Basiseinheiten |
| `measure` | `"length"` | `weight`, `length`, `volume` oder `count` |
| `base_unit` | `"mm"` | `g`, `mm`, `ml` oder `unit` |
| `price_unit` | `"m"` | Einheit, auf die sich der Preis bezieht |
| `price_per` | `1` | Preisbasis (`100` für `€2.49 / 100 g`) |
| `factor` | `1000` | Anzahl der Basiseinheiten, auf die sich der Preis bezieht (eine Zehnerpotenz) |
| `quantity_rounding`, `quantity_step`, `quantity_min`, `quantity_tolerance` | `"up"`, `10`, `1000`, `500` | Regeln zum Zeitpunkt des Checkouts |
| `quantity_label`, `unit_price_label` | `"2.53 m"`, `"€1.20 / m"` | Nur zur Anzeige in der Sprache der Bestellung |
| `line_weight` | `475` | Gewicht der gesamten Position in Gramm, sofern bekannt |
| `actual_quantity`, `actual_quantity_at`, `actual_quantity_by`, `actual_quantity_source`, `actual_quantity_label` | `2553` | Nur bei angegebener tatsächlicher Menge |

Beachten Sie bei der Verarbeitung dieser Daten die folgenden Regeln.

- Für die Abrechnung gilt `actual_quantity ?? quantity`. Den Wert liefert `MeasuredQuantity::effective($line)`.
- Lesen Sie die Regeln mit `MeasuredQuantity::fromLine($line)` immer aus der gespeicherten Position. Die aktuellen Produktregeln sind dafür unerheblich.
- Übermitteln Sie Beschriftungen nie als Daten. Verwenden Sie für die Buchhaltung `MeasuredQuantity::forAccounting($quantity, $price, $rules)`. Gewicht, Länge und Volumen werden in der größten Einheit angegeben (`0.330 kg × 24.90`, `2.530 m × 1.20`, UN/ECE Rec 20 `KGM`, `MTR`, `LTR`), Mengen vom Typ `count` in Einheiten der Preisbasis (`1.234567 × 1,000,000 tokens @ 0.50`). Beide Darstellungen ergeben exakt die Positionssumme aus sCommerce. Das Buchhaltungssystem muss Mengen mit 3 Nachkommastellen und für `count` mit bis zu 6 Nachkommastellen verarbeiten können.
- Zahlungsanbieter, die ganzzahlige Mengen voraussetzen, übermitteln Messpositionen mit Menge 1, der exakten Positionssumme und einer Bezeichnung wie `2.53 m × €1.20`.
- Versandintegrationen sollten `line_weight` gegenüber `weight × quantity` bevorzugen.

Das Bestellformular im Manager zeigt Messmengen in der Preiseinheit und in der Sprache des Mitarbeiters an. Beim Speichern stammen die Schlüssel für Regeln und tatsächliche Menge bei bestehenden Positionen aus der gespeicherten Position, bei neu hinzugefügten aus dem Produkt. Mindestmenge, Schrittweite und Höchstmenge werden strikt geprüft. Eine Rundung findet nie statt. Nachbestellungen verwenden die aktuellen Produktregeln und lehnen Produkte mit geänderter Verkaufsart ab.

## Tatsächliche Mengen

Bei Zuschnitt oder Wiegen weicht die tatsächliche Menge oft von der Bestellung ab. So können bei bestellten 2530 mm tatsächlich 2553 mm zugeschnitten werden. `Seiger\sCommerce\Services\OrderActualQuantity::set()` erfasst die tatsächliche Menge einer Messposition.

```php
use Seiger\sCommerce\Services\OrderActualQuantity;

$order = (new OrderActualQuantity())->set($order, '12:0', 2553, 'erp', 0, 'cut-REF-2026-0042');
```

- Übergeben Sie Bestellung, `line_key`, tatsächliche Menge in Basiseinheiten, Quelle (`manager`, `erp` oder `api`), ID des ausführenden Benutzers, Idempotenzschlüssel und `overTolerance`.
- Derselbe Schlüssel mit demselben Wert liefert die unveränderte Bestellung zurück. Ein abweichender Wert führt zu einem Konflikt (409). Die letzten 50 Schlüssel werden in `meta.actual_quantity_ops` gespeichert.
- Da die tatsächliche Menge ein Messwert ist, entfällt die Prüfung der Schrittweite. Sie muss mindestens 1 betragen und darf die Höchstmenge der Position nicht überschreiten.
- Die tatsächliche Menge darf die bestellte Menge um `quantity_tolerance` der Position überschreiten. Eine größere Abweichung erfordert `overTolerance = true` und damit die Zustimmung des Kunden. Im Manager ist dafür die Berechtigung `scommerce_order_actual_over_tolerance` erforderlich.
- Stornierte und gelöschte Bestellungen, Stückpositionen und Positionen in Sendungen mit dem Status shipped oder delivered werden abgelehnt. Korrekturen nach dem Versand erfolgen als Warenrückgabe oder Erstattung.
- Positionssumme, Verbrauchsteuer im Einzelhandel, Positionsgewicht, Bestellbetrag und Verlauf werden in einer Transaktion aktualisiert. Dabei wird genau einmal `sCommerce.OrderUpdated` im Ereignisbereich der Quelle ausgelöst. Der lokal abgebuchte Bestand wird entsprechend angepasst.
- Bei einer Ablehnung wird `MeasuredQuantityException` mit `messageKey` und HTTP-Status `status` ausgelöst, bei fehlendem Bestand `StockShortageException`.

In der Bestellansicht im Manager haben Messpositionen das Feld **Tatsächliche Menge**.

## Bestand und Lieferungen

Die Signaturen für Bestände, Bestandsereignisse, `StockWriter`, `StockProviderInterface` und Sendungen bleiben unverändert. Bei Messware stehen die Ganzzahlen für Basiseinheiten. Maßgeblich für Bestandsabbuchung und Versand ist die abgerechnete Menge. Bei einem längeren Zuschnitt muss also mehr versendet und abgebucht werden. `StockCommitter::adjust($order)` berücksichtigt geänderte, hinzugefügte und entfernte Positionen einer lokal abgebuchten Bestellung. Die Methode läuft nach Änderungen im Manager und nach Anpassungen der tatsächlichen Mengen. Für Bestellungen, die ein Bestandsanbieter abgebucht hat, bleibt dieser zuständig. Er erhält `sCommerce.OrderUpdated`.

## Zahlungen

`sOrder::authorizationCeiling()` addiert zum Bestellbetrag für jede Messposition mit Toleranz den mit der Toleranz multiplizierten Positionsbetrag. Zahlungsmethoden mit Autorisierung und späterem Einzug können bis zu diesem Betrag reservieren. Bestehende Methoden bleiben unverändert. Ändert sich der Bestellbetrag durch die tatsächliche Menge, ziehen Sie den neuen Betrag ein, fordern Sie die Differenz über den Link zur Restzahlung an oder erstatten Sie die Überzahlung.

## Unterstützung erkennen

`sCommerce::supportsIntegration('measured-quantities')` und `sCommerce::supportsIntegration('actual-quantities')` zeigen an, ob die Funktionen verfügbar sind. `INTEGRATION_EVENTS_VERSION` bleibt bei `1`.
