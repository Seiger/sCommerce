# Liefermethoden

> Die Version 1.5.0 ist geplant und nicht veröffentlicht. Siehe [API Freigaberichtlinie](../developer-guide.md).

Liefer-Widgets bieten eine flexible Möglichkeit, die Checkout-Formularfelder für verschiedene Liefermethoden in sCommerce anzupassen. Jede Bereitstellungsmethode kann eine eigene Blade-Vorlage haben, die die notwendigen Formularfelder darstellt.

## Überblick

Ab Version 1.x unterstützt sCommerce anpassbare Liefer-Widgets über Blade-Templates. Dies ermöglicht es Ihnen:

- Kassenformulare für jede Liefermethode anpassen
- Projektspezifische Implementierungen erstellen
- Integrieren von Liefer-Widgets von Drittanbietern (Nova Poshta, UPS, etc.)
- Konsequentes Styling über die Bereitstellungsmethoden beibehalten

## Suchreihenfolge für Vorlagen

Vorlagen werden in der folgenden Prioritätsreihenfolge aufgelöst:

1. **Projektansichten** (höchste Priorität)
   ```
   views/delivery/{delivery-name}.blade.php
   ```

2. **Voreinstellung des Verkäufers** (niedrigste Priorität)
   ```
   core/vendor/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

Dies ermöglicht es Ihnen, jede Liefervorlage zu überschreiben, indem Sie sie einfach in das Verzeichnis Ihrer Projektansichten kopieren.

## Verfügbare Variablen

Alle Delivery Widget-Templates erhalten folgende Variablen:

### `$delivery`
Array mit Informationen über die Liefermethode:
- `$delivery['name']` - Eindeutige Lieferkennung (e.g., `courier`, `pickup`)
- `$delivery['title']` - Lokalisiertes Lieferverfahren Titel
- `$delivery['description']` - Lokalisierte Liefermethode Beschreibung

### `$checkout`
Array mit aktuellen Checkout-Daten:
- `$checkout['user']` - Benutzerinformationen
- `$checkout['user']['address']` - Adressdaten (Stadt, Straße, Gebäude, Zimmer, etc.)
- `$checkout['cart']` - Daten des Warenkorbs
- Sonstige Informationen zur Kasse

### `$settings`
Array mit Bereitstellungsmethode Einstellungen in Admin-Panel konfiguriert:
- Benutzerdefinierte Einstellungen variieren je nach Liefermethode
- Beispiel für Kurier: `$settings['cities']`, `$settings['info']`
- Beispiel für Pickup: `$settings['locations']`

## Erstellen eines benutzerdefinierten Liefer-Widgets

### Schritt 1: Lieferklasse erstellen

Erstellen Sie eine neue Bereitstellungsmethode-Klasse, die `BaseDeliveryMethod` erweitert:

```php
<?php namespace App\Delivery;

use Seiger\sCommerce\Delivery\BaseDeliveryMethod;

class CustomDelivery extends BaseDeliveryMethod
{
    public function getName(): string
    {
        return 'custom';
    }

    public function getType(): string
    {
        return "<b>Custom Delivery</b> (custom)";
    }

    public function getValidationRules(): array
    {
        return [
            'delivery.custom.address' => 'required|string|max:255',
            'delivery.custom.phone' => 'required|string',
        ];
    }

    public function calculateCost(array $order): float
    {
        return 50.00; // In getCostCurrency(): the currency of the method's settings row
    }

    public function defineFields(): array
    {
        return [
            // Admin panel settings fields
        ];
    }

    public function prepareSettings(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
```

### Schritt 2. Widget-Vorlage erstellen

Erstellen Sie eine Blade-Vorlage für Ihr Liefer-Widget:

**Datei:** `views/delivery/custom.blade.php`

```blade
{{--
    Custom Delivery Widget

    Available variables: $delivery, $checkout, $settings
--}}

<label class="form-label">
    <input
        type="text"
        name="delivery[{{$delivery['name']}}][address]"
        value="{{old('delivery.'.$delivery['name'].'.address', '')}}"
        placeholder="Enter delivery address"
        required
    />
    <span>Delivery Address</span>
</label>

<label class="form-label">
    <input
        type="tel"
        name="delivery[{{$delivery['name']}}][phone]"
        placeholder="Phone number"
        required
    />
    <span>Contact Phone</span>
</label>
```

### Schritt 3. Versandart registrieren

Die Liefermethode wird automatisch registriert, wenn sie der Datenbank mit dem richtigen Klassennamen hinzugefügt wird.

## Beispiele

### Kurierlieferung

Standard-Template-Position: `core/vendor/seiger/scommerce/views/delivery/courier.blade.php`

Merkmale:
- Stadteingang mit schneller Stadtauswahl
- Straße, Gebäude, Wohnungsfelder
- Auswahl des Empfängers (selbst oder andere Person)

Zum Anpassen, kopieren Sie auf: `views/delivery/courier.blade.php`

### Selbstabholung

Standard-Template-Position: `core/vendor/seiger/scommerce/views/delivery/pickup.blade.php`

Merkmale:
- Radio-Tasten für Abholung Standort Auswahl
- Zeigt alle konfigurierten Pickup-Adressen an

Zum Anpassen, kopieren Sie auf: `views/delivery/pickup.blade.php`

## Feldnamen

Verwenden Sie immer das folgende Namensmuster für Eingabefelder:

```html
name="delivery[{{$delivery['name']}}][field_name]"
```

Dies gewährleistet eine korrekte Datenstruktur für:
- Validierungsverarbeitung
- Auftragsdatenspeicherung
- Multi-Lieferunterstützung

## Verwendung von Widgets in der Kasse

Geben Sie in Ihrer Checkout-Ansicht einfach das Widget aus:

```blade
@foreach($deliveries as $delivery)
    <div data-delivery="{{$delivery['name']}}">

        {{-- Info message from settings --}}
        @if(isset($delivery['info']) && trim($delivery['info']))
            <div class="message-info">
                {!! nl2br(e($delivery['info'])) !!}
            </div>
        @endif

        {{-- Delivery widget --}}
        {!! $delivery['widget'] !!}

    </div>
@endforeach
```

Die `$delivery['widget']` enthält den vorgerenderten HTML aus der Vorlage der Liefermethode.

## Erweiterte Verwendung

### JavaScript hinzufügen

Verwenden Sie die Direktive `@push('scripts')`, um JavaScript für Ihr Widget hinzuzufügen:

```blade
<div id="delivery-{{$delivery['name']}}">
    {{-- Your form fields --}}
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Your JavaScript code
    console.log('Delivery widget initialized');
});
</script>
@endpush
```

### Bedingte Felder mit Alpine.js

```blade
<div x-data="{ showAdvanced: false }">
    <label>
        <input type="checkbox" x-model="showAdvanced">
        Show advanced options
    </label>

    <div x-show="showAdvanced" x-transition>
        {{-- Additional fields --}}
    </div>
</div>
```

### API Integration

Für Dienstleistungen von Drittanbietern:

```blade
<div id="delivery-api-widget-{{$delivery['name']}}"></div>

@push('scripts')
<script src="https://api.delivery-service.com/widget.js"></script>
<script>
DeliveryServiceWidget.init({
    container: '#delivery-api-widget-{{$delivery['name']}}',
    apiKey: '{{$settings['api_key'] ?? ''}}',
    onSelect: function(data) {
        // Handle delivery selection
    }
});
</script>
@endpush
```

## Bewährte Verfahren

1. **Eingabe immer bestätigen** - Definieren von Validierungsregeln in `getValidationRules()`
2. **Übersetzungsschlüssel verwenden** - Mit `__('key')` mehrsprachige Widgets machen
3. **Benutzerdaten speichern** - Verwenden Sie `old()` Helfer für Formwiederbevölkerung
4. **Fehler anmutig behandeln** - Überprüfen Sie, ob vor der Verwendung der Einstellungen vorhanden
5. **Widgets konzentriert halten** - Ein Widget = eine Liefermethode
6. **Dokumentieren Sie Ihren Code** - Kommentare hinzufügen, die komplexe Logik erklären
7. **Testen Sie über Browser** - Sicherstellen der Kompatibilität mit Ziel-Browser

## Fehlerbehebung

### Widget wird nicht angezeigt

1. Prüfen, ob die Vorlagedatei in einem der Suchpfade existiert
2. Prüfen Sie die Bereitstellungsmethode Klasse implementiert `DeliveryMethodInterface`
3. Laravel-Protokolle auf Fehler Rendering überprüfen: `storage/logs/scommerce.log`

### Validierungsfehler

1. Stellen Sie sicher, dass Feldnamen mit Validierungsregeln übereinstimmen.
2. `getValidationRules()`-Methode in der Lieferklasse überprüfen
3. Überprüfen Sie alle erforderlichen Felder im Widget vorhanden sind

### Darstellungsprobleme

1. Prüfen Sie, ob die CSS-Klassen Ihres Projekts mit dem HTML-Widget übereinstimmen
2. Erwägen Sie, eine benutzerdefinierte Vorlage in `views/delivery/` zu erstellen
3. Verwenden Sie Browser-Entwickler-Tools, um angewandte Stile zu überprüfen

## Umstieg von fest eingebauten Formularen

Wenn Sie bereits in `checkout.blade.php` eine hardcodierte Lieferform haben:

1. Erstellen von Widget-Vorlage: `views/delivery/{name}.blade.php`
2. Formular HTML von der Kasse in die Widget-Vorlage kopieren
3. Hardcodierte Werte durch Vorlagenvariablen ersetzen
4. Eingabenamen aktualisieren, um das `delivery[{{$delivery['name']}}][field]`-Format zu verwenden
5. Test Checkout-Prozess gründlich
6. Entfernen Sie altes hartkodiertes Formular aus checkout.blade.php

## Sendungen und Sendungsverfolgung (API und Ereignisse)

Seit 1.4.0 kann eine Bestellung Sendungen haben: Pakete oder Lieferungen mit einem Frachtführer, eine Tracking-Nummer und die versendeten Mengen. Manager fügen sie auf dem Bestellbildschirm hinzu (**Sendungen** Block, **Tracking hinzufügen**). ERP- und Versanddienstleister schreiben über `Seiger\sCommerce\Services\OrderShipments` und niemals direkt in `s_orders`. Führen Sie die sCommerce-Migrationen aus, um die `s_order_shipments`-Tabelle zu erstellen.

### Sendungen speichern

```php
use Seiger\sCommerce\Events\EventScope;
use Seiger\sCommerce\Services\OrderShipments;
use Seiger\sCommerce\Shipping\ShipmentData;

$shipments = new OrderShipments();

EventScope::run('erp', 0, fn () => $shipments->upsert($order, new ShipmentData(
    status: 'shipped',
    carrier: 'packeta',
    service: 'pickup_point',
    trackingNumber: 'Z123456789',
    trackingUrl: 'https://tracking.packeta.com/Z123456789',
    items: [['line' => 0, 'quantity' => 2], ['line_key' => '7:0', 'quantity' => 1]],
    source: 'erp',
    externalRef: 'SH-2026-0042',
)), integrationActor: 'erp-sync');

// Later updates from the same system:
$shipment = $shipments->findByExternalRef('erp', 'SH-2026-0042');
$shipments->setStatus($shipment, 'delivered', new DateTimeImmutable('2026-10-21 10:15', new DateTimeZone('UTC')));
```

| Verfahren | Zweck |
|---|---|
| `upsert(sOrder $order, ShipmentData $data)` | Erstellt eine Sendung oder aktualisiert die mit der gleichen `(source, externalRef)`. Idempotent: Das Wiederholen der gleichen Daten ändert nichts. Ohne `externalRef` erzeugt jeder Anruf eine Sendung |
| `update(sOrderShipment $shipment, ShipmentData $data)` | Gilt für Daten einer bekannten Sendung mit den gleichen Regeln |
| `setStatus(sOrderShipment $shipment, string $status, ?DateTimeImmutable $at = null, array $metadata = [])` | Verschiebt eine Sendung in einen anderen Status |
| `findByExternalRef(string $source, string $externalRef)` | Findet die Sendung geschrieben von einem Quellsystem |
| `OrderShipments::coverage(sOrder $order)` | `fullyShipped`, `fullyDelivered` und `anySent` der Bestellung |
| `project(int $orderId)` | Baut `delivery_info.tracking` und den Bestellstatus aus den gelagerten Sendungen neu auf, zum Beispiel in einem Versöhnungsjob |

`ShipmentData`-Felder: `status`, `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `source`, `externalRef`, `metadata`, `shippedAt`, `deliveredAt`. Wenn eine Sendung bereits existiert, hält `null` den gespeicherten Träger, Service, Tracking, Gegenstände und Daten, und `metadata` wird zusammengeführt.

Regeln:

- **Status** geht weiter entlang der `pending → ready → shipped → in_transit → delivered`. `failed`, `returned` und `canceled` beenden jede unfertige Lieferung. Ein Zurückziehen oder eine Änderung einer fertigen Sendung wird ignoriert und als Warnung an den `scommerce`-Kanal protokolliert.
- `shipped`, `in_transit` oder `delivered` ohne Datumssätze `shipped_at` bis jetzt erreichen; `delivered` auch `delivered_at`.
- **Posten** bezieht sich auf die Reihenfolge der Zeilen von `line` (der Index in `s_orders.products`) und/oder `line_key`. `product_id` und `sku` sind optional und werden gegen die Zeile überprüft. Mengen sind positive Ganzzahlen; dieselbe Zeile wird zweimal aufgeführt. Linien mit `requires_shipping = false` (Services) können nicht versendet werden. `items = null` verschifft die ganze Bestellung und kann nicht mit anderen aktiven Sendungen von der Bestellung kombiniert werden.
- Die versandten Mengen aktiver Sendungen (alle außer `failed`, `returned` und `canceled`) dürfen die bestellten Mengen nicht überschreiten.
- Die Linien der Produkte, die nach Maß verkauft werden, werden in Basiseinheiten (Gramm, Millimeter, Milliliter) versandt. Wenn eine tatsächliche Menge gesetzt wird, ersetzt sie die bestellte Menge für die Abdeckung. Verwenden Sie die Zeile `line_weight` (Gramm für die gesamte Zeile) anstelle von `weight × quantity`; siehe [Messbare Mengen](measured-quantities.md#bestellpositionen).
- Das Abbrechen eines gesendeten Pakets ist eine Korrektur: seine Mengen werden freigegeben, `metadata.voided_after` zeichnet den vorherigen Status auf, eine Warnung wird protokolliert und der Bestellstatus wird nicht zurückversetzt.
- Fehler: `InvalidArgumentException` für ungültige Daten, `Seiger\sCommerce\Shipping\ShipmentConflictException`, wenn die Referenz zu einer anderen Bestellung gehört oder die Mengen die Bestellung überschreiten oder überlappen.
- Schreibt Sperren Sie die Bestellzeile. Eine gleichzeitige Einfügung derselben Referenz wird erkannt und auf die bestehende Sendung angewendet.

Öffnen Sie eine [Ereigniskontext](events.md#ereigniskontext) mit Ihrem eigenen `source` und `integrationActor`, damit Ihre Listener das Echo Ihrer eigenen Schriften ignorieren können.

### Tracking in Vorlagen

Nach jeder Änderung enthält die Bestellung `delivery_info['tracking']` eine Liste der Sendungen mit einer Tracking-Nummer oder URL (gecancelte Sendungen werden ausgelassen):

```php
[
    ['carrier' => 'packeta', 'number' => 'Z123456789', 'url' => 'https://tracking.packeta.com/Z123456789', 'status' => 'shipped', 'updated_at' => '2026-10-20 14:03:11'],
]
```

Bestellvorlagen und Benachrichtigungs-E-Mails können es ohne neuen Code anzeigen. Andere `delivery_info`-Tasten werden beibehalten.

```blade
@foreach($order->delivery_info['tracking'] ?? [] as $parcel)
    <a href="{{$parcel['url']}}">{{$parcel['number']}}</a> ({{$parcel['status']}})
@endforeach
```

### Bestellstatus von Sendungen

Standardmäßig aus. Schalten Sie **Bestellstatus von Sendungen** in *Einstellungen → Bestellungen* (`shipping.sync_order_status = 1`) ein, wenn sCommerce den Status der Bestellung festlegen soll:

- **Lieferbar** wenn alle verschifften Produkte von gelieferten Paketen abgedeckt sind; andernfalls **Versand** wenn sie von versandten Paketen abgedeckt werden (`shipped`, `in_transit` oder `delivered`).
- Nur Linien, die Versand zählen müssen. Eine Bestellung von Dienstleistungen wird nur nie per Sendung versendet oder geliefert.
- **Teillieferungen** (`shipping.partial_policy`): `on_complete` (Standard) wartet auf alle Pakete; `on_first` setzt **Versand** mit dem ersten gesendeten Paket. **Lieferbar** braucht immer alle Mengen, also begleicht ein geliefertes Paket nie frühzeitig eine Bar-zu-Lieferung.
- Der Status bewegt sich niemals zurück und wird nie von **Abgeschlossen** oder einem späteren Status geändert (gecancelt, auf der Warteschleife, kehrt zurück, fehlgeschlagen). Die Änderung wird vom Systembenutzer in der Bestellhistorie aufgezeichnet und versendet die üblichen Bestellereignisse, so dass Offline-Abrechnung auf **Lieferbar** wie bei einer manuellen Statusänderung funktioniert.

Lassen Sie es aus, wenn eine ERP oder eine andere Integration den Bestellstatus festlegt; genau eine Komponente sollte ihn einstellen.

### Ereignisse

Jede Änderung sendet `sCommerce.ShipmentUpdated` nach dem Commit. Siehe [Ereignisse](events.md#versandereignisse).

## Versandkosten beim Bestellabschluss

Seit 1.5.0 gehören `sCheckout::getDeliveries()` und `sCheckout::getDelivery($name)`:

| Feld | Bedeutung |
| --- | --- |
| `cost` | Frischer serverberechneter Lieferbetrag, in die Kassenwährung umgerechnet und auf zwei Dezimalstellen gerundet. |
| `currency` | Zahlungsjournalstabe des Betrags aus dem aktuellen Checkout-Snapshot. |

```php
$delivery = sCheckout::getDelivery('courier');
// Example: 150 UAH configured on the method, checkout in EUR at 0.025:
// $delivery['cost'] === 3.75; $delivery['currency'] === 'EUR';
```

Zeigen Sie diese Felder zusammen; konvertieren Sie einen konfigurierten Tarif nicht wieder im Frontend. Die Anbieterbeträge verwenden optional `getCostCurrency()` (die Währung der Methodereihe für `BaseDeliveryMethod`) oder die Hauptgeschäftswährung für ältere Schnittstellen-only Methoden. Negative/nicht Endgültige Beträge vor oder nach der Umwandlung werden Null. Anbieter Ausnahmen propagieren; ein nicht verfügbares Angebot wird nicht durch einen freien Tarif ersetzt.

Die Liste behält ihr Widget HTML; die einzige Antwort lässt es aus. Andere Anbietereinstellungen bleiben flach, können aber nicht über `name`, `title`, `description`, `widget`, `cost` oder `currency` hinweggenommen werden.

Vorschauen wählen keine Methode aus oder aktualisieren Checkout/Session Zustand. Die gewählte Methode verwendet zugelassene aktuelle Adressfelder. Eine andere Methode beginnt mit einem eigenen leeren Lieferzweig, wie es ein echter Methodenschalter tun würde; die Adresse der alten Methode wird nie wiederverwendet. Fehlende Felder erlauben ein Basis-Zitat, wenn es vom Anbieter unterstützt wird, während ungültige aktuelle Felder abgelehnt werden. Methoden müssen unvollständige Adressvorschaus unterstützen, ohne Sendungen zu erstellen. Nicht-Versandwagen liefern Null, ohne die Betreiberpreisgestaltung zu verlangen.

Nach einer Adressänderung rufen Sie `setOrderData()` an und holen Sie die Liste oder das einzelne Angebot erneut ab. Das sind Kassenfassaden-Methoden, keine neuen HTTP-Routen. `set-order-data` liefert immer noch die server-berechneten Lieferkosten und Root Checkout Währung. Die endgültige Einreichung aktualisiert immer den autoritativen Warenkorb, bestätigt die vollständige Adresse und berechnet die Lieferung neu; ein geänderter Warenkorb/Währung kann den bestehenden `cart_changed`-Wiederversuch erfordern, anstatt die veraltete Vorschau aufzuladen.

Für Metadaten-nur Lookups verwenden Sie `sCheckout::getDeliveries(false)`: es verzichtet auf `cost`/`currency` und macht keinen Carrier Pricing Call. Die Manager-Bestellliste, der Druck und der CSV-Export verwenden diesen Modus. Versanderstellung, Kurierfeldformate und Tracking-APIs sind unverändert.

## Adressfelder für Kurierlieferungen

Seit 1.5.0 verwenden das ausgelieferte Courier-Widget und der Validator dieselben Adressnamen unter `delivery.courier`:

| Felder | Angenommene Werte |
| --- | --- |
| `country`, `state`, `city`, `street` | Optionaler Unicode-Text, bis zu 255 Zeichen; leerer String und Null werden akzeptiert. |
| `build`, `room` | Optionaler Text bis zu 32-Zeichen, e.g. `101`, `12B`, `10/2`. Alte JSON-Integer bleiben akzeptiert und behalten ihren Typ. |
| `zip` | Optionale Zeichenfolge bis zu 10-Zeichen. Postleitzahlen wie `01001` als Zeichenketten, auch in JSON. |
| `receiver` | Optional `self` oder `other`. Die Werte bleiben mit älteren Formen kompatibel. |
| `first_name`, `last_name`, `phone` | Vorgeschrieben bei der endgültigen Einreichung, wenn `receiver=other`; sonst optional. Namen erlauben 255 Zeichen, Telefon 32, einschließlich gemeinsamer Display-Separatoren. |
| `middle_name` | Optionaler Unicode-Text bis zu 255 Zeichen. |

Das Standard-Widget fragt immer noch nach Stadt/Straße mit HTML `required`; das Backend behält optionale Adressfelder für Legacy-Integrationen. Integrationen können strengere Anforderungen an das Ziel über das Validierungsereignis bei der Kasse hinzufügen. Mehrstufige Updates ermöglichen es, einen anderen Empfänger auszuwählen, bevor fehlende Kontakte gefüllt werden, aber die endgültige Kasse lehnt unvollständige explizite alternative Empfängerdaten ab. Das Widget stellt den ausgewählten Empfänger wieder her und übermittelt Kontakte; `self` zeigt oder benötigt keine alternativen Kontakte, nur weil es ein nicht leerer Funkwert ist.

Die Scheduling-Werte haben diese genauen Formate:

| Feld | Neues Format | Angenommenes Altformat |
| --- | --- | --- |
| `date` | `YYYY-MM-DD` | `YYYY-MM-DD HH:mm` |
| `time` | `HH:mm` | `YYYY-MM-DD HH:mm` |
| `datetime` | `YYYY-MM-DDTHH:mm` | `YYYY-MM-DD HH:mm` |

Das sind lokale Wand-Uhr-Werte: Es wird keine Zeitzonenkonvertierung, Offset-Inferenz, automatisches Zusammenführen oder Speicherneuformatieren durchgeführt. Leer-/Nullwerte sind optional; ungültige Kalenderdaten, ungültige Zeiten, freiformige Phrasen und Zeitzonenoffsets werden abgelehnt.

Das Widget bevorzugt explizite Courier-Felder, inklusive Leer-/Null-Werte, dann Legacy `recipient_region`, `recipient_city`, `recipient_street`, `recipient_build`, `recipient_room`, `recipient_zip`, und `user.address`. Legacy Schlüssel behalten ihre Namen in gespeicherten Bestellungen. Profil `country/state/city/street/build/room/zip` Felder bleiben unterstützt. Courier City Pricing folgt dem gleichen kanonischen / Legacy / Profil Vorrang; explizit Clearing der Lieferung Stadt unterdrückt das Profil Fallback.

Alle tatsächlichen Widget-Eingabenamen haben Validierungsregeln, einschließlich Land/Staat/Postleitzahl, Empfänger und Telefon. Setter-Validierungsmeldungen verwenden passend geklammerte Eingabenamen wie `delivery[courier][time]` und `user[address][zip]`. Akzeptierte Adresswerte passieren die bestehende geschützte Lieferprojektion, Sitzung und finale Bestellung schreiben. Abgelehnte Eingaben lassen die Checkouts unverändert. Bestehende Aufträge werden nicht neu geschrieben, und Projekt-Widget-Überschreibungen benötigen ihr eigenes Update, um die neuen Felder und Empfängerzustand wiederherzustellen.

## Siehe auch

- [Zahlungsmethoden](payments/methods.md)
- [Ereignisse](events.md)
- [Einstellungen](settings.md)
