# Messbare Mengen

Seit 1.4.0 kann ein Produkt nach Gewicht, Länge, Volumen oder Anzahl anstelle des Stücks verkauft werden: Kabel um Meter, Farbe um Liter, Sand um Kilogramm, Ad-Impressionen pro Tausend. Mengen bleiben ganzzahlig. Eine gemessene Menge ist eine ganze Anzahl von **Basiseinheiten**:

| Maßnahme | Basiseinheit | Preiseinheiten | Preisbasis |
|---|---|---|---|
| `weight` | Gramm (`g`) | `kg`, `g` | 1, 10, 100 oder 1000 Preiseinheiten, höchstens 1 kg |
| `length` | in mm (`mm`) | `m`, `cm`, `mm` | 1, 10, 100 oder 1000 Preiseinheiten, höchstens 1 m |
| `volume` | Milliliter (`ml`) | `l`, `ml` | 1, 10, 100 oder 1000 Preiseinheiten, höchstens 1 l |
| `count` | Gegenstand | — | für die Positionen 1, 1,000 oder 1,000,000 |

Der Preis bezieht sich auf `factor` Basiseinheiten: Basiseinheiten pro Preiseinheit × Preisbasis. `€1.20 / m` hat Faktor 1000, `€2.49 / 100 g` hat Faktor 100, `€2.50 / 1,000` Eindrücke hat Faktor 1000. Ein Zeilensummenwert ist `round_half_up(price × quantity ÷ factor)` in Cents, berechnet in Ganzzahlen aus dem ungerundeten Preis (`price_regular` hat fünf Dezimalstellen). Der Stückpreis wird nie auf Cents gerundet.

Stück-Produkte, alte Bestellungen und Themen, die nach ganzzahligen Mengen verhalten sich genau wie zuvor. Führen Sie die sCommerce-Migrationen aus, um die Produktspalten hinzuzufügen.

## Produkte

Die Produktform hat einen **Verkauft von**-Block mit der Maßzahl, der Preiseinheit, der Preisbasis, Rundung, Schritt, Minimum und Toleranz. Leere Werte verwenden die Standardeinstellungen der Website. Das Lagerfeld zeigt die Basiseinheit (**Menge, mm**): Der Bestand eines gemessenen Produktes ist in Basiseinheiten.

| Spalte auf `s_products` | Bedeutung |
|---|---|
| `measure` | `0` Stück, `1` Gewicht, `2` Länge, `3` Volumen, `4` Anzahl |
| `price_unit` | Einheitscode, auf den sich der Preis bezieht (`kg`, `m`, ...); `NULL` = Voreinstellung |
| `price_per` | Preisbasis in Preiseinheiten (`100` für einen Preis pro 100 g); `NULL` = Standortausfall |
| `quantity_step` | Bestellschritt in Basiseinheiten (`10` = auf den Zentimeter geschnitten); `NULL` = Standort-Standard |
| `quantity_min` | Mindestreihenfolge in Basiseinheiten, mindestens einen Schritt; `NULL` = Standortstandard |
| `quantity_tolerance` | zulässige Überschreitung einer tatsächlichen Menge in Basispunkten (`500` = 5 %); `NULL` = Voreinstellung vor Ort |
| `quantity_rounding` | storefront Rundung zum Schritt: `up`, `nearest` oder `down`; `NULL` = Standorteinstellung der Preiseinheit |

Die Änderung des Maßes eines Produktes, das einen Vorrat hat oder in einer Bestellung vorkommt, wird abgelehnt, weil es die Bedeutung der gespeicherten Ganzzahl ändern würde. Gemessene Produkte können nicht über eine rückzahlbare Container-Lagerstätte verfügen. Physikalische Eigenschaften eines gemessenen Produktes beschreiben **eine Preiseinheit** (ein Kabel Gramm pro Meter). `count` Produkte sind in der Regel Dienstleistungen ohne Versand und Lager; wenn sie verfolgen Lager, ihre maximale Menge ist 2,000,000,000.

Die CSV-Ein- und -Ausfuhr umfasst die Spalten `measure` (`piece`, `weight`, `length`, `volume`, `count`), `price_unit`, `price_per`, `quantity_step`, `quantity_min`, `quantity_tolerance` und `quantity_rounding`. Fehlende Spalten halten die Werte des Produkts; ungültige Werte scheitern an der Zeile.

## Einstellungen

Die Registerkarte Produkteinstellungen hat **Messbare Mengen**: pro Maß die Standardpreiseinheit, Preisbasis, Schritt, Minimum, Maximum (Basiseinheiten), Toleranz und Eingangsdezimalzahl (`product.measures`) und **Abrundung bis zum Schritt pro Einheit** (`product.quantity_rounding`). Voreinstellung: `up` für Länge und Volumen (zu kurz ist nutzlos), `nearest` für Gewicht; eine Einheit ohne Einstellung rundet sich ab. Ungültige Werte werden nicht gespeichert und die vorherigen bleiben erhalten. Ändern der Voreinstellungen ändert nie gespeicherte Bestellzeilen.

## Shop

`sCart::addProduct()` behält seine Unterschrift. Für gemessene Produkte hat ein `amount` Feld in der Preiseinheit (`2.53` Meter, immer mit einem `.` Separator) Vorrang vor `quantity` (Basiseinheiten). Die Menge wird auf das Minimum angehoben, auf den Schritt mit der Produktrundung abgerundet, maximal und am verfügbaren Bestand gerundet **unten** auf einen Schritt begrenzt. Wenn sich die Menge ändert, enthält die Antwort `quantityAdjusted: true` und die Nachricht sagt es. Die Standardmenge ist das Minimum.

```blade
{{-- Amount input in the price unit; piece products get the usual quantity input. --}}
<div>
    {!! sCommerce::quantityInput($product) !!}
    <button type="button" data-sc-buy="{{$product->id}}">Buy</button>
</div>
<span>{{ sCommerce::unitPrice($product) }}</span> {{-- €2.49 / 100 g --}}

{{-- In the cart: --}}
{!! sCommerce::quantityInput($product, ['data-sc-quantity' => $product->id, 'value' => $amount]) !!}
```

`quantityInput()` ergibt `<input type="number" name="amount">` mit `min`, `step` und `max` in der Preiseinheit und `data-sc-measure`, `data-sc-factor` (Basiseinheiten pro Preiseinheit), `data-sc-step`, `data-sc-min` (Basiseinheiten), `data-sc-decimals` und `data-sc-unit`. Das mitgelieferte Skript postet das `amount` solcher Eingänge; schnelle Bestellungen (`data-sc-fast-buy`) senden es mit den anderen Eingängen.

Etiketten folgen der Sprache: Einheiten stammen aus der Sprachdatei (`kg` ist `кг` in Ukrainisch) und ebenso die Dezimalstellen und Tausende Separatoren (`2,53 м`). Verwenden Sie `MeasuredQuantity::label($quantity, $rules, $locale)` und `MeasuredQuantity::unitPriceLabel($formattedPrice, $rules, $locale)`.

## Bestellpositionen

Gemessene Linien tragen diese Schlüssel neben den üblichen; Stücklinien haben keine von ihnen:

| Schlüssel | Beispiel | Anmerkungen |
|---|---|---|
| `quantity` | `2530` | Ganzzahl, Basiseinheiten |
| `measure` | `"length"` | `weight`, `length`, `volume` oder `count` |
| `base_unit` | `"mm"` | `g`, `mm`, `ml` oder `unit` |
| `price_unit` | `"m"` | Einheit, auf die sich der Preis bezieht |
| `price_per` | `1` | Preisbasis (`100` für `€2.49 / 100 g`) |
| `factor` | `1000` | Basis-Einheiten der Preis bezieht sich auf, eine Leistung von zehn |
| `quantity_rounding`, `quantity_step`, `quantity_min`, `quantity_tolerance` | `"up"`, `10`, `1000`, `500` | Regeln bei der Kasse |
| `quantity_label`, `unit_price_label` | `"2.53 m"`, `"€1.20 / m"` | nur in der Bestellsprache anzeigen |
| `line_weight` | `475` | Gramm für die gesamte Linie, wenn bekannt |
| `actual_quantity`, `actual_quantity_at`, `actual_quantity_by`, `actual_quantity_source`, `actual_quantity_label` | `2553` | nur wenn eine tatsächliche Menge eingestellt ist |

Vorschriften für die Verbraucher:

- Die in Rechnung gestellte Menge ist `actual_quantity ?? quantity`: `MeasuredQuantity::effective($line)`.
- Die Regeln einer gespeicherten Linie stammen von der Linie, niemals vom aktuellen Produkt: `MeasuredQuantity::fromLine($line)`.
- Senden Sie niemals Etiketten als Daten. Für die Rechnungslegung werden `MeasuredQuantity::forAccounting($quantity, $price, $rules)`: Gewicht, Länge und Volumen in der größten Einheit (`0.330 kg × 24.90`, `2.530 m × 1.20`; UN/ECE Rec 20 `KGM`, `MTR`, `LTR`) und `count` in Basiseinheiten (`1.234567 × 1,000,000 tokens @ 0.50`) angegeben. Beide sind exakt; die Bilanzierungslinie ergibt die sCommerce-Zeilensumme. Das Rechnungsführungssystem muss 3 Mengendezimalzahlen und bis zu 6 für `count` akzeptieren.
- Zahlungsanbieter, die ganze Mengen benötigen, senden eine gemessene Zeile als Menge 1 mit der genauen Zeilensumme und einem Namen wie `2.53 m × €1.20`.
- Lieferintegrationen sollten `line_weight` über `weight × quantity` bevorzugen.

Das Bestellformular des Managers zeigt die gemessenen Mengen in der Preiseinheit und der Sprache des Managers an. Regel- und tatsächliche Mengenschlüssel bestehender Linien werden aus der gespeicherten Zeile bei save entnommen; Zeilen, die im Manager hinzugefügt wurden, nehmen sie aus dem Produkt. Die Mengen werden streng geprüft (Mindest-, Schritt-, Maximal-) und nie gerundet. Wiederholen Sie Bestellungen gelten die aktuellen Regeln des Produkts und ablehnen ein Produkt, dessen Maßnahme geändert hat.

## Tatsächliche Mengen

Geschnittene oder gewogene Waren unterscheiden sich oft von der bestellten Menge: 2530 mm bestellt, 2553 mm geschnitten. `Seiger\sCommerce\Services\OrderActualQuantity::set()` erfasst die tatsächliche Menge einer gemessenen Linie:

```php
use Seiger\sCommerce\Services\OrderActualQuantity;

$order = (new OrderActualQuantity())->set($order, '12:0', 2553, 'erp', 0, 'cut-REF-2026-0042');
```

- Argumente: Bestellung, `line_key`, tatsächliche Menge in Basiseinheiten, Quelle (`manager`, `erp` oder `api`), Schauspielerid, ein Idempotenzschlüssel und `overTolerance`.
- Der gleiche Schlüssel mit dem gleichen Wert gibt die Bestellung unverändert zurück; mit einem anderen Wert ist es ein Konflikt (409). Die letzten 50-Tasten werden in `meta.actual_quantity_ops` aufbewahrt.
- Es gibt keine Schrittkontrolle: die tatsächliche Menge ist eine Messung. Es muss mindestens 1 sein und höchstens die Linie maximal.
- Sie kann die bestellte Menge durch die `quantity_tolerance` der Linie überschreiten. Mehr braucht `overTolerance = true`, was bedeutet, dass der Kunde zugestimmt hat; im Manager benötigt dies die Erlaubnis `scommerce_order_actual_over_tolerance`.
- Gestorbene und gelöschte Bestellungen, Stücklinien und Linien, die bereits in einer versendeten oder gelieferten Sendung enthalten sind, werden abgelehnt (eine Korrektur nach dem Versand ist eine Rücksendung oder Rückerstattung).
- Die Zeilensumme, die Einzelhandelsverbrauchsteuer, das Liniengewicht, die Auftragskosten und die Geschichte werden in einer Transaktion aktualisiert, wobei eine `sCommerce.OrderUpdated` im Ereignisbereich der Quelle liegt. Die lokal gebundene Aktie folgt der Veränderung.
- Die Ablehnungen werfen `MeasuredQuantityException` mit `messageKey` und HTTP `status`; eine Lagerknappheit wirft `StockShortageException`.

Im Manager haben gemessene Linien einen **Tatsächlich**-Eingang auf dem Bestellbildschirm.

## Bestand und Lieferungen

Lager, Lagerereignisse, `StockWriter`, `StockProviderInterface` und Sendungen behalten ihre Unterschriften; für gemessene Produkte sind ihre ganze Zahl Basiseinheiten. Lagerreduzierung und Versandabdeckung verwenden die abziehbare Menge, so dass ein längerer Schnitt eine längere Sendung benötigt und mehr auf Lager nimmt. `StockCommitter::adjust($order)` gilt geänderte, hinzugefügte und entfernte Zeilen einer lokal gebundenen Bestellung auf Lager; es läuft nach Manager-Editierungen und tatsächlichen Mengen. Anbieter-zugelassene Aufträge werden dem Anbieter überlassen, der `sCommerce.OrderUpdated` erhält.

## Zahlungen

`sOrder::authorizationCeiling()` gibt die Kosten plus, für jede gemessene Linie mit einer Toleranz, die Zeile insgesamt mal die Toleranz zurück. Methoden, die später erlauben und erfassen, können bis zu diesem Betrag reservieren; bestehende Methoden sind unverändert. Nach einer tatsächlichen Menge ändert die Kosten, erfassen Sie den neuen Betrag, sammeln Sie die Differenz mit dem letzten Zahlungslink oder erstatten eine Überzahlung, wie für jede Kostenänderung.

## Unterstützung erkennen

`sCommerce::supportsIntegration('measured-quantities')` und `sCommerce::supportsIntegration('actual-quantities')` Bericht Unterstützung. `INTEGRATION_EVENTS_VERSION` bleibt `1`.
