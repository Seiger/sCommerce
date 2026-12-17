# Versand-Widgets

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

2. **Benutzerdefinierte Paketansichten**
   ```
   core/custom/packages/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

3. **Voreinstellung des Verkäufers** (niedrigste Priorität)
   ```
   core/vendor/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

Dies ermöglicht es Ihnen, jede Liefervorlage zu überschreiben, indem Sie sie einfach an einen höherrangigen Ort kopieren.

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
        return 50.00; // Fixed cost or custom calculation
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

### Beispiel für Nova Poshta Integration

Beispielort: `core/custom/packages/seiger/scommerce/views/delivery/nova-poshta.blade.php`

Merkmale:
- Stadtautovervollständigung über Nova Poshta API
- Auswahl des Lagers nach Stadt
- Empfänger-Informationsfelder
- Beispiel für die JavaScript-Integration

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
4. **Einstellungen prüfen** – Prüfen Sie vor dem Zugriff, ob der Schlüssel in `$settings` vorhanden ist.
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

## Siehe auch

- [Zahlungsmethoden](payments/methods.md)
- [Ereignisse](events.md)
- [Einstellungen](settings.md)
