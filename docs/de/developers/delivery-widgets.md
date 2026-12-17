# Versand-Widgets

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
        return 50.00; // Festbetrag oder eigene Berechnung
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

### Beispiel für die Anbindung von Nova Poshta

Das Beispiel liegt unter `core/custom/packages/seiger/views/sCommercePro/Delivery/nova_post.blade.php`.

Das Widget bietet folgende Funktionen.
- Automatische Vervollständigung der Stadt über die API von Nova Poshta
- Auswahl der Filiale nach Stadt
- Felder für Empfängerdaten
- Beispiel für die JavaScript-Integration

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
4. **Einstellungen prüfen** – Prüfen Sie vor dem Zugriff, ob der Schlüssel in `$settings` vorhanden ist.
5. **Aufgaben trennen** – Verwenden Sie ein Widget pro Liefermethode.
6. **Code dokumentieren** – Erklären Sie komplexe Abläufe in Kommentaren.
7. **In verschiedenen Browsern testen** – Prüfen Sie die Kompatibilität mit allen unterstützten Browsern.

## Fehlerbehebung

### Widget wird nicht angezeigt

1. Prüfen Sie, ob die Vorlagendatei in einem der Suchpfade vorhanden ist.
2. Stellen Sie sicher, dass die Klasse der Liefermethode `DeliveryMethodInterface` implementiert.
3. Prüfen Sie das Laravel-Protokoll `storage/logs/scommerce.log` auf Fehler bei der Ausgabe.

### Validierungsfehler

1. Vergleichen Sie die Felder mit den Validierungsregeln.
2. Prüfen Sie, ob die Vorlage alle in `getValidationRules()` definierten Pflichtfelder enthält.
3. Prüfen Sie die Schreibweise der Feldnamen.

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

## Siehe auch

- [Zahlungsmethoden](payments/methods.md)
- [Ereignisse](events.md)
- [Einstellungen](settings.md)
