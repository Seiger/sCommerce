# Liefermethoden

> Version 1.5.0 ist geplant und noch nicht veröffentlicht. Siehe [Regeln zur API-Versionskennzeichnung](../developer-guide.md).

Mit Liefer-Widgets passen Sie die Felder des Checkout-Formulars in sCommerce für jede Liefermethode an. Jede Methode kann eine eigene Blade-Vorlage für die benötigten Felder verwenden.

## Überblick

Seit Version 1.x unterstützt sCommerce anpassbare Liefer-Widgets auf Basis von Blade-Vorlagen. Damit können Sie

- das Checkout-Formular je Liefermethode anpassen,
- projektspezifische Liefermethoden entwickeln,
- Widgets externer Lieferdienste wie Nova Poshta oder UPS integrieren und
- alle Liefermethoden einheitlich gestalten.

## Suchreihenfolge für Vorlagen

sCommerce prüft die Verzeichnisse in dieser Reihenfolge.

1. **Vorlagen des Projekts** (höchste Priorität)
   ```
   views/delivery/{delivery-name}.blade.php
   ```

2. **Vorlagen von sCommercePro**
   ```
   core/custom/packages/seiger/views/sCommercePro/Delivery/{delivery-name}.blade.php
   ```

3. **Standardvorlagen von sCommerce** (niedrigste Priorität)
   ```
   core/vendor/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

Um eine Versandvorlage zu überschreiben, kopieren Sie sie in das Vorlagenverzeichnis Ihres Projekts.

## Verfügbare Variablen

Alle Vorlagen für Liefer-Widgets erhalten die folgenden Variablen.

### `$delivery`
Dieses Array beschreibt die Liefermethode.
- `$delivery['name']` – eindeutige Kennung der Liefermethode (etwa `courier` oder `pickup`)
- `$delivery['title']` – lokalisierter Name der Liefermethode
- `$delivery['description']` – lokalisierte Beschreibung der Liefermethode

### `$checkout`
Dieses Array enthält die aktuellen Checkout-Daten.
- `$checkout['user']` - Benutzerinformationen
- `$checkout['user']['address']` – Adressdaten (Stadt, Straße, Hausnummer, Wohnung usw.)
- `$checkout['cart']` - Daten des Warenkorbs
- Weitere Angaben zum Checkout

### `$settings`
Dieses Array enthält die im Manager konfigurierten Einstellungen der Liefermethode.
- Die verfügbaren Schlüssel hängen von der Liefermethode ab.
- Für Kurierlieferungen etwa `$settings['cities']` und `$settings['info']`
- Für Selbstabholung etwa `$settings['locations']`

## Erstellen eines benutzerdefinierten Liefer-Widgets

### Schritt 1. Lieferklasse erstellen

Erstellen Sie eine neue Klasse für die Liefermethode, die `BaseDeliveryMethod` erweitert.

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
        return "<b>Eigene Versandart</b> (custom)";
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
        return 50.00; // In der Währung des Konfigurationseintrags, die getCostCurrency() zurückgibt
    }

    public function defineFields(): array
    {
        return [
            // Einstellungsfelder im Manager
        ];
    }

    public function prepareSettings(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
```

### Schritt 2. Widget-Vorlage erstellen

Erstellen Sie eine Blade-Vorlage für Ihr Liefer-Widget.

Erstellen Sie die Datei `views/delivery/custom.blade.php`.

```blade
{{--
    Eigenes Versand-Widget

    Verfügbare Variablen: $delivery, $checkout, $settings
--}}

<label class="form-label">
    <input
        type="text"
        name="delivery[{{$delivery['name']}}][address]"
        value="{{old('delivery.'.$delivery['name'].'.address', '')}}"
        placeholder="Lieferadresse eingeben"
        required
    />
    <span>Lieferadresse</span>
</label>

<label class="form-label">
    <input
        type="tel"
        name="delivery[{{$delivery['name']}}][phone]"
        placeholder="Telefonnummer"
        required
    />
    <span>Telefon für Rückfragen</span>
</label>
```

### Schritt 3. Versandart registrieren

Die Liefermethode wird automatisch registriert, wenn sie der Datenbank mit dem richtigen Klassennamen hinzugefügt wird.

## Beispiele

### Kurierlieferung

Die Standardvorlage liegt unter `core/vendor/seiger/scommerce/views/delivery/courier.blade.php`.

Das Widget bietet folgende Funktionen.
- Eingabefeld für die Stadt mit Schnellauswahl
- Felder für Straße, Hausnummer und Wohnung
- Auswahl des Empfängers (selbst oder andere Person)

Kopieren Sie die Vorlage zur Anpassung nach `views/delivery/courier.blade.php`.

### Selbstabholung

Die Standardvorlage liegt unter `core/vendor/seiger/scommerce/views/delivery/pickup.blade.php`.

Das Widget bietet folgende Funktionen.
- Optionsfelder zur Auswahl der Abholstelle
- Anzeige aller konfigurierten Abholadressen

Kopieren Sie die Vorlage zur Anpassung nach `views/delivery/pickup.blade.php`.

## Feldnamen

Verwenden Sie für Eingabefelder immer das folgende Namensschema.

```html
name="delivery[{{$delivery['name']}}][field_name]"
```

So erhalten die Daten die richtige Struktur für
- die Validierung,
- die Speicherung der Bestellung und
- die Unterstützung mehrerer Liefermethoden.

## Widgets im Checkout verwenden

Geben Sie das Widget direkt in der Checkout-Ansicht aus.

```blade
@foreach($deliveries as $delivery)
    <div data-delivery="{{$delivery['name']}}">

        {{-- Hinweis aus den Einstellungen --}}
        @if(isset($delivery['info']) && trim($delivery['info']))
            <div class="message-info">
                {!! nl2br(e($delivery['info'])) !!}
            </div>
        @endif

        {{-- Versand-Widget --}}
        {!! $delivery['widget'] !!}

    </div>
@endforeach
```

`$delivery['widget']` enthält bereits den aus der Vorlage der Liefermethode erzeugten HTML-Code.

## Erweiterte Verwendung

### JavaScript hinzufügen

Binden Sie JavaScript für das Widget mit der Direktive `@push('scripts')` ein.

```blade
<div id="delivery-{{$delivery['name']}}">
    {{-- Eigene Formularfelder --}}
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Eigener JavaScript-Code
    console.log('Versand-Widget initialisiert');
});
</script>
@endpush
```

### Bedingte Felder mit Alpine.js

```blade
<div x-data="{ showAdvanced: false }">
    <label>
        <input type="checkbox" x-model="showAdvanced">
        Erweiterte Optionen anzeigen
    </label>

    <div x-show="showAdvanced" x-transition>
        {{-- Zusätzliche Felder --}}
    </div>
</div>
```

### API-Integration

Das folgende Beispiel zeigt die Anbindung eines externen Lieferdienstes.

```blade
<div id="delivery-api-widget-{{$delivery['name']}}"></div>

@push('scripts')
<script src="https://api.delivery-service.com/widget.js"></script>
<script>
DeliveryServiceWidget.init({
    container: '#delivery-api-widget-{{$delivery['name']}}',
    apiKey: '{{$settings['api_key'] ?? ''}}',
    onSelect: function(data) {
        // Auswahl der Versandart verarbeiten
    }
});
</script>
@endpush
```

## Bewährte Verfahren

1. **Eingaben prüfen** – Definieren Sie die Validierungsregeln in `getValidationRules()`.
2. **Übersetzungsschlüssel verwenden** – Nutzen Sie `__('key')` für mehrsprachige Widgets.
3. **Eingaben erhalten** – Stellen Sie die Formularwerte mit der Hilfsfunktion `old()` wieder her.
4. **Fehler vermeiden** – Prüfen Sie vor dem Zugriff, ob die Einstellungen vorhanden sind.
5. **Aufgaben trennen** – Verwenden Sie ein Widget pro Liefermethode.
6. **Code dokumentieren** – Erklären Sie komplexe Abläufe in Kommentaren.
7. **In verschiedenen Browsern testen** – Prüfen Sie die Kompatibilität mit allen unterstützten Browsern.

## Fehlerbehebung

### Widget wird nicht angezeigt

1. Prüfen Sie, ob die Vorlagendatei in einem der Suchpfade vorhanden ist.
2. Stellen Sie sicher, dass die Klasse der Liefermethode `DeliveryMethodInterface` implementiert.
3. Prüfen Sie das Laravel-Protokoll `storage/logs/scommerce.log` auf Fehler bei der Ausgabe.

### Validierungsfehler

1. Stellen Sie sicher, dass Feldnamen mit Validierungsregeln übereinstimmen.
2. Prüfen Sie die Methode `getValidationRules()` in der Lieferklasse.
3. Prüfen Sie, ob das Widget alle Pflichtfelder enthält.

### Darstellungsprobleme

1. Vergleichen Sie die CSS-Klassen Ihres Projekts mit dem HTML-Code des Widgets.
2. Erstellen Sie bei Bedarf eine eigene Vorlage in `views/delivery/`.
3. Prüfen Sie die angewendeten Stile mit den Entwicklertools des Browsers.

## Umstieg von fest eingebauten Formularen

Gehen Sie bei fest in `checkout.blade.php` eingebauten Lieferformularen wie folgt vor.

1. Erstellen Sie die Widget-Vorlage `views/delivery/{name}.blade.php`.
2. Kopieren Sie den HTML-Code des Formulars aus dem Checkout in die Widget-Vorlage.
3. Ersetzen Sie feste Werte durch Vorlagenvariablen.
4. Passen Sie die Feldnamen an das Format `delivery[{{$delivery['name']}}][field]` an.
5. Testen Sie den gesamten Checkout.
6. Entfernen Sie das alte Formular aus checkout.blade.php.

## Sendungen und Sendungsverfolgung (API und Ereignisse)

Seit 1.4.0 können Sie für eine Bestellung Sendungen erfassen, also Pakete oder Lieferungen mit Versanddienstleister, Sendungsnummer und versendeten Mengen. Wählen Sie dazu in der Bestellansicht im Manager unter **Sendungen** die Aktion **Sendungsverfolgung hinzufügen**. ERP- und Versandintegrationen schreiben über `Seiger\sCommerce\Services\OrderShipments` und niemals direkt in `s_orders`. Führen Sie die sCommerce-Migrationen aus, um die Tabelle `s_order_shipments` anzulegen.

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

// Spätere Aktualisierungen aus demselben System
$shipment = $shipments->findByExternalRef('erp', 'SH-2026-0042');
$shipments->setStatus($shipment, 'delivered', new DateTimeImmutable('2026-10-21 10:15', new DateTimeZone('UTC')));
```

| Methode | Zweck |
|---|---|
| `upsert(sOrder $order, ShipmentData $data)` | Erstellt eine Sendung oder aktualisiert die Sendung mit demselben Paar `(source, externalRef)`. Wiederholte Aufrufe mit denselben Daten ändern nichts. Ohne `externalRef` erzeugt jeder Aufruf eine Sendung. |
| `update(sOrderShipment $shipment, ShipmentData $data)` | Aktualisiert eine bekannte Sendung nach denselben Regeln. |
| `setStatus(sOrderShipment $shipment, string $status, ?DateTimeImmutable $at = null, array $metadata = [])` | Ändert den Status einer Sendung. |
| `findByExternalRef(string $source, string $externalRef)` | Findet die vom Quellsystem erfasste Sendung. |
| `OrderShipments::coverage(sOrder $order)` | `fullyShipped`, `fullyDelivered` und `anySent` der Bestellung |
| `project(int $orderId)` | Stellt `delivery_info.tracking` und den Bestellstatus aus den gespeicherten Sendungen wieder her, etwa bei einem Datenabgleich. |

`ShipmentData` enthält die Felder `status`, `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `source`, `externalRef`, `metadata`, `shippedAt` und `deliveredAt`. Bei einer bestehenden Sendung lässt `null` die gespeicherten Werte für Versanddienstleister, Service, Sendungsverfolgung, Positionen und Datumsangaben unverändert. Die Daten in `metadata` werden zusammengeführt.

Für Sendungen gelten folgende Regeln.

- **Statuswechsel** sind nur in Vorwärtsrichtung möglich (`pending → ready → shipped → in_transit → delivered`). `failed`, `returned` und `canceled` beenden jede noch offene Sendung. Rückschritte und Änderungen abgeschlossener Sendungen werden ignoriert und im Kanal `scommerce` als Warnung protokolliert.
- Erreicht eine Sendung `shipped`, `in_transit` oder `delivered` ohne Datumsangabe, wird `shipped_at` auf die aktuelle Zeit gesetzt. Bei `delivered` gilt das auch für `delivered_at`.
- **Sendungspositionen** verweisen über `line` (Index in `s_orders.products`), `line_key` oder beide auf Bestellpositionen. `product_id` und `sku` sind optional und werden mit der Bestellposition abgeglichen. Mengen müssen positive Ganzzahlen sein. Bei doppelter Angabe derselben Position werden die Mengen addiert. Positionen mit `requires_shipping = false` (Dienstleistungen) können nicht versendet werden. `items = null` versendet die gesamte Bestellung und schließt weitere aktive Sendungen zu derselben Bestellung aus.
- Die versandten Mengen aktiver Sendungen (alle außer `failed`, `returned` und `canceled`) dürfen die bestellten Mengen nicht überschreiten.
- Für Messware gelten beim Versand die Basiseinheiten Gramm, Millimeter und Milliliter. Ob die Menge vollständig versendet ist, richtet sich nach der tatsächlichen Menge, sofern diese vorliegt, sonst nach der bestellten. Verwenden Sie `line_weight` (Gramm für die gesamte Position) anstelle von `weight × quantity`. Siehe [Messbare Mengen](measured-quantities.md#bestellpositionen).
- Die Stornierung eines bereits versendeten Pakets gilt als Korrektur. Die Mengen werden freigegeben, `metadata.voided_after` speichert den bisherigen Status und es wird eine Warnung protokolliert. Der Bestellstatus bleibt unverändert.
- Ungültige Daten lösen `InvalidArgumentException` aus. Gehört die Referenz zu einer anderen Bestellung, überschreiten die Mengen die bestellten Mengen oder überschneiden sie sich mit anderen Sendungen dieser Bestellung, wird `Seiger\sCommerce\Shipping\ShipmentConflictException` ausgelöst.
- Schreibvorgänge sperren den Bestelldatensatz. Ein gleichzeitiges Einfügen derselben Referenz wird erkannt und auf die bestehende Sendung angewendet.

Öffnen Sie einen [Ereigniskontext](events.md#ereigniskontext) mit eigenen Werten für `source` und `integrationActor`, damit Ihre Listener selbst ausgelöste Änderungen ignorieren können.

### Tracking in Vorlagen

Nach jeder Änderung enthält `delivery_info['tracking']` der Bestellung alle Sendungen mit Sendungsnummer oder Tracking-Link. Stornierte Sendungen sind ausgenommen.

```php
[
    ['carrier' => 'packeta', 'number' => 'Z123456789', 'url' => 'https://tracking.packeta.com/Z123456789', 'status' => 'shipped', 'updated_at' => '2026-10-20 14:03:11'],
]
```

Bestellvorlagen und Benachrichtigungs-E-Mails können diese Liste ohne zusätzlichen Code anzeigen. Die übrigen Schlüssel in `delivery_info` bleiben erhalten.

```blade
@foreach($order->delivery_info['tracking'] ?? [] as $parcel)
    <a href="{{$parcel['url']}}">{{$parcel['number']}}</a> ({{$parcel['status']}})
@endforeach
```

### Bestellstatus von Sendungen

Standardmäßig ist diese Funktion deaktiviert. Soll sCommerce den Bestellstatus festlegen, aktivieren Sie **Bestellstatus aus Sendungen ableiten** unter *Einstellungen → Bestellungen* (`shipping.sync_order_status = 1`).

- **Zugestellt** gilt erst, wenn die zugestellten Pakete alle versandpflichtigen Produkte der Bestellung vollständig abdecken. Andernfalls gilt **Versendet**, sobald die versendeten Pakete alle versandpflichtigen Produkte abdecken (`shipped`, `in_transit` oder `delivered`).
- Es zählen nur versandpflichtige Positionen. Bei reinen Dienstleistungsbestellungen führt eine Sendung nie zum Status **Versendet** oder **Zugestellt**.
- Bei **Teilsendungen** (`shipping.partial_policy`) wartet `on_complete` (Standard) auf alle Pakete. Mit `on_first` erhält die Bestellung bereits beim ersten versendeten Paket den Status **Versendet**. Für **Zugestellt** müssen immer alle versandpflichtigen Mengen zugestellt sein. So schließt eine einzelne Teillieferung eine Bestellung mit Zahlung bei Erhalt nicht vorzeitig ab.
- Der Status geht nie zurück. Ab **Abgeschlossen** oder einem späteren Status (storniert, zurückgestellt, Rückgabe, fehlgeschlagen) bleibt er unverändert. Jede Änderung erscheint unter dem Systembenutzer im Bestellverlauf und löst die üblichen Bestellereignisse aus. Die Offline-Verbuchung bei **Zugestellt** funktioniert daher wie bei einer manuellen Statusänderung.

Lassen Sie die Funktion deaktiviert, wenn ein ERP-System oder eine andere Integration den Bestellstatus festlegt. Genau eine Komponente sollte dafür zuständig sein.

### Ereignisse

Jede Änderung sendet `sCommerce.ShipmentUpdated` nach dem Commit. Siehe [Ereignisse](events.md#versandereignisse).

## Versandkosten beim Bestellabschluss

Ab 1.5.0 liefern `sCheckout::getDeliveries()` und `sCheckout::getDelivery($name)` die folgenden Felder.

| Feld | Bedeutung |
| --- | --- |
| `cost` | Aktuell auf dem Server berechnete Lieferkosten, in die Checkout-Währung umgerechnet und auf zwei Nachkommastellen gerundet. |
| `currency` | Währungscode dieses Betrags in Großbuchstaben aus dem aktuellen Checkout-Stand. |

```php
$delivery = sCheckout::getDelivery('courier');
// Beispiel mit 150 UAH für die Versandart und Zahlung in EUR zum Kurs 0,025.
// $delivery['cost'] === 3.75; $delivery['currency'] === 'EUR';
```

Zeigen Sie beide Felder zusammen an. Rechnen Sie den konfigurierten Tarif im Frontend nicht erneut um. Die optionale Methode `getCostCurrency()` bestimmt die Ausgangswährung. Bei `BaseDeliveryMethod` ist es die Währung des Methodendatensatzes. Ältere Methoden, die nur die Schnittstelle implementieren, verwenden die Hauptwährung des Shops. Negative oder unendliche Beträge und NaN ergeben vor wie nach der Umrechnung null. Ausnahmen des Anbieters werden an den Aufrufer weitergegeben. Ein nicht verfügbarer Tarif führt nie zu einer kostenlosen Lieferung.

Die Liste enthält den HTML-Code des Widgets, die Einzelabfrage lässt ihn aus. Weitere Anbietereinstellungen bleiben auf derselben Ebene, können aber `name`, `title`, `description`, `widget`, `cost` und `currency` nicht überschreiben.

Die Tarifvorschau wählt keine Liefermethode aus und ändert weder Checkout noch Sitzung. Für die gewählte Methode gelten die aktuell zulässigen Adressfelder. Jede andere Methode erhält wie bei einem echten Wechsel einen eigenen leeren Datenbereich ohne die bisherige Adresse. Fehlen Felder, ist ein Basistarif möglich, sofern der Anbieter ihn unterstützt. Ungültige Angaben werden abgelehnt. Eine Methode muss die Vorschau auch mit unvollständiger Adresse ermöglichen, ohne Sendungen anzulegen. Ist kein Versand nötig, betragen die Lieferkosten null und der Versanddienstleister wird nicht abgefragt.

Rufen Sie nach einer Adressänderung `setOrderData()` auf und fragen Sie die Liste oder den einzelnen Tarif erneut ab. Diese Methoden gehören zur Checkout-Fassade. Es gibt keine neuen HTTP-Routen. Die Antwort von `set-order-data` enthält weiterhin die serverseitig berechneten Lieferkosten und die Checkout-Währung auf oberster Ebene. Beim Bestellabschluss aktualisiert sCommerce den Warenkorb anhand der maßgeblichen Daten, prüft die vollständige Adresse und berechnet die Lieferung neu. Hat sich der Warenkorb oder die Währung geändert, kann nach `cart_changed` ein erneuter Versuch erforderlich sein. Der alte Vorschautarif wird nicht berechnet.

Für reine Methodenbeschreibungen verwenden Sie `sCheckout::getDeliveries(false)`. Die Antwort enthält weder `cost` noch `currency` und der Versanddienstleister wird nicht zur Preisberechnung aufgerufen. Bestellliste im Manager, Druck und CSV-Export nutzen diesen Modus. Das Anlegen von Sendungen, die Feldformate der Kurieradresse und die Tracking-APIs bleiben unverändert.

## Adressfelder für Kurierlieferungen

Ab 1.5.0 verwenden das mitgelieferte Kurier-Widget und die Validierung dieselben Adressfeldnamen unter `delivery.courier`.

| Felder | Angenommene Werte |
| --- | --- |
| `country`, `state`, `city`, `street` | Optionaler Unicode-Text mit bis zu 255 Zeichen. Leere Zeichenfolgen und null sind zulässig. |
| `build`, `room` | Optionaler Text mit bis zu 32 Zeichen, etwa `101`, `12B` oder `10/2`. Ganzzahlen aus älteren JSON-Daten sind weiterhin zulässig und behalten ihren Typ. |
| `zip` | Optionale Zeichenfolge mit bis zu 10 Zeichen. Übergeben Sie Postleitzahlen wie `01001` auch in JSON als Zeichenfolge. |
| `receiver` | Optional `self` oder `other`. Aus Kompatibilitätsgründen dürfen ältere Formulare den Wert weglassen. |
| `first_name`, `last_name`, `phone` | Bei `receiver=other` zum Bestellabschluss erforderlich, sonst optional. Namen dürfen jeweils bis zu 255 Zeichen enthalten, Telefonnummern einschließlich üblicher Trennzeichen bis zu 32. |
| `middle_name` | Optionaler Unicode-Text bis zu 255 Zeichen. |

Das Standard-Widget verlangt Stadt und Straße weiterhin über das HTML-Attribut `required`. Für ältere Integrationen bleiben die Adressfelder auf dem Server optional. Strengere Anforderungen lassen sich über das Ereignis zur Checkout-Validierung ergänzen. Bei schrittweisen Änderungen können Sie zunächst einen anderen Empfänger wählen und die Kontaktdaten später ergänzen. Beim Bestellabschluss müssen sie für diesen Empfänger vollständig sein. Das Widget stellt die Auswahl und die übermittelten Kontakte wieder her. Beim Optionswert `self` bleiben fremde Kontaktdaten ausgeblendet und optional, obwohl der Wert nicht leer ist.

Für Datum und Uhrzeit gelten exakt die folgenden Formate.

| Feld | Neues Format | Angenommenes Altformat |
| --- | --- | --- |
| `date` | `YYYY-MM-DD` | `YYYY-MM-DD HH:mm` |
| `time` | `HH:mm` | `YYYY-MM-DD HH:mm` |
| `datetime` | `YYYY-MM-DDTHH:mm` | `YYYY-MM-DD HH:mm` |

Datum und Uhrzeit gelten lokal. Beim Speichern erfolgt weder eine Zeitzonenumrechnung noch eine automatische Ermittlung der Zeitverschiebung, Zusammenführung oder Umformatierung. Leere Werte und null sind zulässig. Ungültige Kalenderdaten und Uhrzeiten, Freitext und Zeitzonenoffsets werden abgelehnt.

Das Widget bevorzugt ausdrücklich gesetzte Felder der Kurieradresse, auch leere Werte und null. Danach folgen die älteren Felder `recipient_region`, `recipient_city`, `recipient_street`, `recipient_build`, `recipient_room` und `recipient_zip`, zuletzt `user.address`. Die alten Schlüssel behalten in gespeicherten Bestellungen ihre Namen. Auch die Profilfelder `country/state/city/street/build/room/zip` werden unterstützt. Für den Stadttarif gilt dieselbe Reihenfolge von aktuellem Feld, altem Feld und Profil. Wird die Lieferstadt ausdrücklich geleert, entfällt der Rückgriff auf die Stadt im Profil.

Für jedes Feld des Standard-Widgets gibt es eine Validierungsregel, auch für Land, Region, Postleitzahl, Empfänger und Telefon. Validierungsmeldungen des Setters verwenden die jeweiligen Feldnamen mit eckigen Klammern, etwa `delivery[courier][time]` und `user[address][zip]`. Akzeptierte Adressdaten durchlaufen die bestehende geschützte Lieferprojektion und die Sitzung bis zur endgültigen Speicherung der Bestellung. Abgelehnte Daten lassen den Checkout unverändert. Bestehende Bestellungen werden nicht umgeschrieben. Passen Sie eigene Widget-Vorlagen separat an, damit sie die neuen Felder und die Empfängerauswahl wiederherstellen.

## Siehe auch

- [Zahlungsmethoden](payments/methods.md)
- [Ereignisse](events.md)
- [Einstellungen](settings.md)
