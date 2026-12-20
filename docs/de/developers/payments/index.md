---
id: payments
title: Zahlungen
sidebar_position: 13
---

# Erstellen von benutzerdefinierten Zahlungsmethoden

Die [Regeln für Erstattungen](refunds.md) beschreiben die Kontobindung, gemischte Zahlungen, Reservierungen und die serverseitige API für externe Erstattungen.

Hier erfahren Sie, wie Sie eigene Zahlungsmethoden in sCommerce integrieren. Sie können die Grundfunktionen erweitern, um ein beliebiges Zahlungsgateway anzubinden oder eigene Zahlungslogik umzusetzen.

## Überblick

Mit der Zahlungsarchitektur von sCommerce können Sie

- externe Zahlungsgateways wie Stripe, PayPal oder LiqPay anbinden,
- eigene Zahlungslogik implementieren,
- Zugangsdaten und Einstellungen im Manager konfigurieren,
- Test- und Produktivbetrieb unterstützen,
- Zahlungen prüfen und verarbeiten sowie
- eigene Zahlungsschaltflächen und Formulare anzeigen.

## Architektur der Zahlungsmethoden

### Kernkomponenten

1. **`PaymentMethodInterface`** - Definiert die erforderlichen Methoden für alle Zahlungsintegrationen
2. **`BasePaymentMethod`** ist die abstrakte Basisklasse für gemeinsame Funktionen.
3. **`sPaymentMethod`** - Datenbankmodell zur Speicherung der Zahlungskonfiguration
4. **`sCheckout`** - Service zur Registrierung und Verwendung von Zahlungsmethoden

### Lebenszyklus einer Zahlungsmethode

```
Registrierung → Konfiguration → Validierung → Verarbeitung → Abschluss
```

## Erstellen einer Zahlungsmethode

### Schritt 1. Klasse für die Zahlungsmethode erstellen

Alle Zahlungsmethoden müssen `BasePaymentMethod` erweitern und `PaymentMethodInterface` implementieren.

**Beispiel für eine einfache Barzahlung**

```php
<?php namespace Seiger\sCommerce\Payment;

use Seiger\sCommerce\Payment\BasePaymentMethod;

/**
 * Barzahlung
 *
 * Einfache Barzahlung, etwa bei Lieferung.
 */
class CashPayment extends BasePaymentMethod
{
    /**
     * Eindeutigen Namen der Zahlungsmethode zurückgeben.
     *
     * Dieser Name dient als Kennung im System.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'cash';
    }

    /**
     * Anzeigetext für die Zahlungsmethode im Manager zurückgeben.
     *
     * Er erscheint in der Liste der Zahlungsmethoden.
     *
     * @return string
     */
    public function getType(): string
    {
        $title = __('sCommerce::global.cash');
        $title = str_contains($title, '::') ? 'Cash' : $title;
        return "<b>" . $title . "</b> (cash)";
    }

    /**
     * Zahlungsdaten prüfen.
     *
     * Bei gültigen Daten true zurückgeben.
     *
     * @param array $data
     * @return bool
     */
    public function validatePayment(array $data): bool
    {
        return true; // Bei Barzahlung ist keine Prüfung nötig.
    }

    /**
     * Felder für Zugangsdaten im Manager definieren.
     *
     * Sind keine Zugangsdaten erforderlich, ein leeres Array zurückgeben.
     *
     * @return array
     */
    public function defineCredentials(): array
    {
        return [];
    }

    /**
     * Einstellungsfelder im Manager definieren.
     *
     * Diese Felder erscheinen in der Konfiguration der Zahlungsmethode.
     *
     * @return array
     */
    public function defineSettings(): array
    {
        return [
            'message' => [
                'label' => __('sCommerce::global.message'),
                'fields' => [
                    'info' => [
                        'type' => 'text',
                        'label' => '',
                        'name' => 'info',
                        'value' => $this->getSettings()['info'] ?? '',
                        'placeholder' => __('sCommerce::global.info_message'),
                    ],
                ],
            ],
        ];
    }

    /**
     * HTML-Code der Zahlungsschaltfläche erzeugen.
     *
     * HTML für die Schaltfläche im Shop zurückgeben.
     *
     * @param int|string|array $data Bestell-ID, Bestellschlüssel oder Array mit Bestelldaten
     * @return string
     */
    public function payButton(int|string|array $data): string
    {
        return ''; // Bei Barzahlung ist keine Schaltfläche nötig.
    }

    /**
     * Zahlung verarbeiten.
     *
     * Diese Methode wird bei der Zahlungsabwicklung aufgerufen.
     * Bei Erfolg true, bei Fehlern false oder ein Array mit Zusatzdaten wie der Weiterleitungs-URL zurückgeben.
     *
     * @param array $data
     * @return bool|array
     */
    public function processPayment(array $data): bool|array
    {
        return true; // Bestellung annehmen. Den Zahlungseingang separat erfassen.
    }
}
```

### Schritt 2. Erweiterte Zahlungsmethode mit Gateway-Integration

**Beispiel für die Anbindung von Stripe**

```php
<?php namespace YourNamespace\Payment;

use Seiger\sCommerce\Payment\BasePaymentMethod;

/**
 * Anbindung des Zahlungsdienstes Stripe
 */
abstract class StripePayment extends BasePaymentMethod
{
    public function getName(): string
    {
        return 'stripe';
    }

    public function getType(): string
    {
        return "<b>Stripe</b> (stripe)";
    }

    /**
     * Felder für Zugangsdaten definieren. Die Integration muss diese Daten sicher speichern.
     * Das sind in der Regel API-Schlüssel und andere geheime Schlüssel.
     */
    public function defineCredentials(): array
    {
        return [
            'api_keys' => [
                'label' => __('sCommerce::global.api_keys'),
                'fields' => [
                    'publishable_key' => [
                        'type' => 'text',
                        'label' => __('sCommerce::global.publishable_key'),
                        'name' => 'publishable_key',
                        'value' => $this->credentials['publishable_key'] ?? '',
                        'placeholder' => 'pk_test_...',
                    ],
                    'secret_key' => [
                        'type' => 'password',
                        'label' => __('sCommerce::global.secret_key'),
                        'name' => 'secret_key',
                        'value' => $this->credentials['secret_key'] ?? '',
                        'placeholder' => 'sk_test_...',
                    ],
                    'webhook_secret' => [
                        'type' => 'password',
                        'label' => __('sCommerce::global.webhook_secret'),
                        'name' => 'webhook_secret',
                        'value' => $this->credentials['webhook_secret'] ?? '',
                        'placeholder' => 'whsec_...',
                    ],
                ],
            ],
        ];
    }

    /**
     * Einstellungen der Zahlungsmethode definieren.
     * Hier lassen sich die Optionen der Zahlungsmethode konfigurieren.
     */
    public function defineSettings(): array
    {
        return [
            'general' => [
                'label' => __('sCommerce::global.general_settings'),
                'fields' => [
                    'capture_method' => [
                        'type' => 'select',
                        'label' => __('sCommerce::global.capture_method'),
                        'name' => 'capture_method',
                        'value' => $this->getSettings()['capture_method'] ?? 'automatic',
                        'options' => [
                            'automatic' => __('sCommerce::global.automatic'),
                            'manual' => __('sCommerce::global.manual'),
                        ],
                    ],
                    'save_cards' => [
                        'type' => 'checkbox',
                        'label' => __('sCommerce::global.save_cards'),
                        'name' => 'save_cards',
                        'value' => $this->getSettings()['save_cards'] ?? 0,
                    ],
                    'description' => [
                        'type' => 'textarea',
                        'label' => __('sCommerce::global.statement_descriptor'),
                        'name' => 'statement_descriptor',
                        'value' => $this->getSettings()['statement_descriptor'] ?? '',
                        'placeholder' => 'Einkauf im Shop',
                    ],
                ],
            ],
        ];
    }

    /**
     * Verfügbare Betriebsarten der Zahlungsmethode definieren.
     * Üblich sind 'test' und 'production'.
     */
    public function defineAvailableModes(): array
    {
        return [
            'test' => __('sCommerce::global.test_mode'),
            'production' => __('sCommerce::global.production_mode'),
        ];
    }

    public function validatePayment(array $data): bool
    {
        return !empty($data['order']);
    }

    public function payButton(int|string|array $data): string
    {
        $order = \Seiger\sCommerce\Payment\PaymentView::order($data, $this->getIdentifier());
        if (!$order || \Seiger\sCommerce\Payment\PaymentView::data($order, $this) === null) {
            return '';
        }

        return \Seiger\sCommerce\Payment\PaymentView::action($order, $this);
    }

    abstract public function processPayment(array $data): array|bool;
}
```

Das abstrakte Beispiel zeigt die Konfiguration und die schreibgeschützte Anzeige. Implementieren Sie `processPayment()` in einer konkreten Klasse.

Verwenden Sie den gespeicherten Betrag, die Währung und die Umgebung. Reservieren Sie den Zahlungsversuch vor dem Aufruf des Anbieters. Nutzen Sie bei Wiederholungen denselben Idempotenzschlüssel. Buchen Sie nur bestätigte Ergebnisse.

### Schritt 3. Zahlungsmethode registrieren

Implementieren Sie `PaymentMethodInterface`. Führen Sie in den Zahlungseinstellungen mit `scommerce_payments_manage` die Aktion **Verfügbare Methoden registrieren** aus. Konfigurieren und aktivieren Sie die Instanz in `s_payment_methods` über den Manager. Das Öffnen der Liste registriert keine Methoden.

## Schnittstelle für Zahlungsmethoden

### Erforderliche Methoden

#### `getName(): string`

Gibt die eindeutige Kennung für die Zahlungsmethode zurück.

```php
public function getName(): string
{
    return 'stripe'; // Muss eindeutig sein
}
```

#### `getType(): string`

Gibt den im Manager angezeigten Namen zurück.

```php
public function getType(): string
{
    return "<b>Stripe</b> (stripe)";
}
```

#### `getIdentifier(): string`

Gibt die Kombination aus Name und Kennung zurück. `BasePaymentMethod` übernimmt dies automatisch.

#### `validatePayment(array $data): bool`

Prüft die Zahlungsdaten vor der Verarbeitung.

```php
public function validatePayment(array $data): bool
{
    return !empty($data['order']);
}
```

#### `processPayment(array $data): array|bool`

Verarbeitet die Zahlung. Gibt `true`/`false` oder ein Array mit Details zurück.

Seit 1.4.0 enthält `$data['checkout_context']` den vertrauenswürdigen Checkout-Kontext der Bestellung, sowohl beim Checkout als auch bei Zahlungslinks, die `order` übergeben. Hat `environment` den Wert `test`, verwenden Sie die Sandbox-Zugangsdaten, sonst die Live-Zugangsdaten. Richten Sie sich dabei niemals nach dem aktuellen Benutzer oder den Anfragedaten. Siehe [Vertrauenswürdiger Bestellkontext](../events.md#vertrauenswürdiger-bestellkontext).

```php
public function processPayment(array $data): array|bool
{
    return [
        'success' => true,
        'transaction_id' => '...',
        'redirect_url' => '...',
    ];
}
```

#### `payButton(int|string|array $data): string`

Zeigen Sie nur gespeicherte Bestellungen an, für die eine Zugriffsberechtigung vorliegt. Eine Suchangabe allein berechtigt Gäste nicht zum Zugriff. Beachten Sie die Anzeigeregeln weiter unten.

```php
public function payButton(int|string|array $data): string
{
    $order = \Seiger\sCommerce\Payment\PaymentView::order($data, $this->getIdentifier());
    if (!$order || ($stored = \Seiger\sCommerce\Payment\PaymentView::data($order, $this)) === null) {
        return '';
    }
    // Diese Ansicht darf weder den Zahlungsdienst aufrufen noch die Bestellung ändern.
    return view('payment.instructions', ['order' => $stored])->render();
}
```

#### `defineCredentials(): array`

Definiert die Felder für Zugangsdaten (API-Schlüssel und Secrets) im Manager.

```php
public function defineCredentials(): array
{
    return [
        'api_keys' => [
            'label' => 'API-Schlüssel',
            'fields' => [
                'api_key' => [
                    'type' => 'password',
                    'label' => 'API-Schlüssel',
                    'name' => 'api_key',
                    'value' => $this->credentials['api_key'] ?? '',
                ],
            ],
        ],
    ];
}
```

Beim Speichern einer Zahlungsmethode im Manager ruft sCommerce `prepareCredentials(array $data): string` auf und speichert das zurückgegebene JSON. `BasePaymentMethod` implementiert diese Methode bereits und übernimmt nur die in `defineCredentials()` deklarierten Felder. Auch Klassen, die nicht von `BasePaymentMethod` erben, müssen die Methode bereitstellen, obwohl `PaymentMethodInterface` sie in 1.x nicht deklariert.

Die Zugangsdaten stehen in `s_payment_methods.credentials`. Seit 1.3.15 benennt die Migration `2026_10_20_000001_rename_payment_method_credentials_column` die alte Spalte um, deren Name mit dem kyrillischen Zeichen U+0441 begann. Lesen und schreiben Sie Zugangsdaten über das Modell mit `sPaymentMethod::CREDENTIALS`. Das Modell ordnet beide Schreibweisen vor und nach der Migration der vorhandenen Spalte zu. Spielen Sie den aktualisierten Code vor der Migration ein. Direkte SQL-Abfragen und alter Code, der das Modell umgeht, müssen danach den neuen Spaltennamen verwenden. Existieren beide Spalten bereits, kopiert die Migration Werte nur in leere Felder von `credentials`. Bei abweichenden Werten bleibt die alte Spalte erhalten. Die Migration protokolliert die IDs der betroffenen Zahlungsmethoden, damit Sie die Konflikte manuell beheben können.

#### `defineSettings(): array`

Definiert die Einstellungsfelder für die Admin-Konfiguration.

```php
public function defineSettings(): array
{
    return [
        'options' => [
            'label' => 'Optionen',
            'fields' => [
                'auto_capture' => [
                    'type' => 'checkbox',
                    'label' => 'Automatischer Einzug',
                    'name' => 'auto_capture',
                    'value' => $this->getSettings()['auto_capture'] ?? 1,
                ],
            ],
        ],
    ];
}
```

#### `defineAvailableModes(): array`

Definiert die verfügbaren Modi (Test/Produktion).

```php
public function defineAvailableModes(): array
{
    return [
        'test' => 'Testbetrieb',
        'production' => 'Produktivbetrieb',
    ];
}
```

## Feldtypen für die Konfiguration

### Textfeld

```php
[
    'type' => 'text',
    'label' => 'Beschriftung',
    'name' => 'field_name',
    'value' => $this->settings['field_name'] ?? '',
    'placeholder' => 'Wert eingeben',
]
```

### Passwortfeld

```php
[
    'type' => 'password',
    'label' => 'Geheimer API-Schlüssel',
    'name' => 'api_secret',
    'value' => $this->credentials['api_secret'] ?? '',
]
```

### Mehrzeiliges Textfeld

```php
[
    'type' => 'textarea',
    'label' => 'Beschreibung',
    'name' => 'description',
    'value' => $this->settings['description'] ?? '',
    'rows' => 5,
]
```

### Kontrollkästchen

```php
[
    'type' => 'checkbox',
    'label' => 'Funktion aktivieren',
    'name' => 'feature_enabled',
    'value' => $this->settings['feature_enabled'] ?? 0,
]
```

### Auswahlliste

```php
[
    'type' => 'select',
    'label' => 'Option auswählen',
    'name' => 'option',
    'value' => $this->settings['option'] ?? 'default',
    'options' => [
        'option1' => 'Option 1',
        'option2' => 'Option 2',
    ],
]
```

### Multiselect-Feld

Die ausgewählten Werte werden als Liste gespeichert. Hängen Sie an `name` die Zeichen `[]` an.

```php
[
    'type' => 'multiselect',
    'label' => 'Bestellstatus',
    'name' => 'statuses[]',
    'value' => $this->getSettings()['statuses'] ?? [],
    'options' => \Seiger\sCommerce\Models\sOrder::listOrderStatuses(),
]
```

## Zahlungen erfassen (Journal-API)

Jede Zahlung einer Bestellung erhält einen Eintrag im Zahlungsjournal (`s_order_payments`). Der Wert von `s_orders.payment_status` wird aus dem Journal berechnet. Schreiben Sie ihn nie direkt. Erfassen Sie Zahlungsergebnisse über `Seiger\sCommerce\Payment\PaymentFlow`.

```php
use Seiger\sCommerce\Payment\LedgerEntry;
use Seiger\sCommerce\Payment\PaymentFlow;

$flow = new PaymentFlow();

// Allgemeine Form mit einem Aufruf pro Geldbewegung und pro Statusänderung.
$result = $flow->record($order, new LedgerEntry(
    kind: 'final',               // deposit | final | manual | refund
    status: 'captured',          // siehe Statustabelle unten
    amount: 49.90,               // positiv, bei Erstattungen der zurückgezahlte Betrag
    currency: 'EUR',             // muss mit $order->currency übereinstimmen
    provider: 'mypsp-live',      // Namensraum für Konto und Umgebung beim Zahlungsdienst
    providerRef: 'pay_123',      // ID der Zahlung, Erstattung oder Belastung beim Zahlungsdienst
    metadata: ['event_id' => 'evt_456'],
));

// Kurzformen.
$flow->recordAuthorized($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordCaptured($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordFailed($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordCanceled($order, 'mypsp-live', 'pay_123');
$flow->recordRefunded($order, 10.00, 'EUR', 'mypsp-live', 're_789', 'pay_123');
$flow->recordDisputed($order, 'mypsp-live', 'pay_123');

$summary = $flow->summary($order); // Summen in kleinsten Währungseinheiten und daraus abgeleiteter Zahlungsstatus
```

`record()` gibt einen `LedgerResult` mit `payment` (die Zeile), `created`, `changed` und `previousStatus` zurück. `recordCaptured()` behält seine alte Signatur und gibt die Zahlungssequenznummer zurück.

### Status

| Status | Bedeutung |
|---|---|
| `pending` | Zahlung gestartet, Ergebnis steht aus |
| `authorized` | Betrag reserviert, noch nicht eingezogen |
| `captured` | Zahlung eingegangen |
| `failed`, `rejected`, `expired`, `canceled` | Kein Zahlungseingang |
| `refunded`, `partially_refunded` | Bei `refund` eine Erstattung, bei einer Zahlungszeile eine ältere manuelle Statusänderung |
| `disputed` | Der Kunde hat die Zahlung angefochten |

### Idempotenz und Statuswechsel

Das Paar `(provider, providerRef)` identifiziert einen Journaleintrag eindeutig. Ein erneuter Aufruf mit demselben Paar ist sicher.

- Ein unveränderter Status bewirkt keine Änderung und löst kein Ereignis aus.
- Ein zulässiger Statuswechsel aktualisiert den bestehenden Eintrag.
- Ein unzulässiger Wechsel (etwa ein verspätetes `failed` nach `captured`) wird ignoriert und als Warnung protokolliert.
- Weichen bei demselben Paar Bestellung, Art (kind), Betrag, Währung oder ursprüngliche Zahlung einer Erstattung ab, wird `LedgerConflictException` ausgelöst.
- Eine von der Bestellwährung abweichende Währung löst `InvalidArgumentException` aus.

| Von → nach | `authorized` | `captured` | `failed`, `rejected`, `expired`, `canceled` | `refunded`, `partially_refunded` | `disputed` |
|---|---|---|---|---|---|
| `pending` | ja | ja | ja | nur Erstattungen | nein |
| `authorized` | – | ja | ja | nein | nein |
| `captured` | nein | – | nein | nur im Managerformular | ja |
| `disputed` | nein | ja (Streitfall gewonnen) | nein | ja (Streitfall verloren) | – |
| `failed`, `rejected`, `expired`, `canceled` | nein | ja (verspäteter Erfolg) | – | nein | nein |

Erstattungseinträge beginnen mit `pending` oder `refunded` und erreichen nie `authorized` oder `captured`. `recordCanceled()` und `recordDisputed()` ändern einen vorhandenen Eintrag. Bei einer unbekannten Referenz lösen sie `OutOfBoundsException` aus. Antworten Sie dem Anbieter daher mit einem Fehler, der einen erneuten Versuch veranlasst.

Ohne `providerRef` erzeugt jeder Aufruf einen neuen Eintrag. Nutzen Sie dies nur für manuelle Einträge.

### Auswahl von `provider` und `providerRef`

- `provider` ist ein kleingeschriebener Schlüssel mit bis zu 32 Zeichen (`a-z`, `0-9`, `_ . : -`). Verwenden Sie je PSP-Konto und Umgebung einen eigenen Schlüssel, etwa `mypsp-live` und `mypsp-test`. So kollidieren identische IDs aus Test- und Livebetrieb nie.
- `providerRef` ist die ID der Geldbewegung beim Zahlungsdienstleister (PSP), etwa die ID des Payment Intent, der Charge, der Transaktion oder der Erstattung. Verwenden Sie sie für jede Statusänderung derselben Zahlung. Die Webhook-Ereignis-ID eignet sich dafür nicht, da eine Zahlung mehrere Ereignisse auslöst. Speichern Sie Ereignis-IDs bei Bedarf in `metadata`.
- Übergeben Sie bei einer Erstattung die `providerRef` der ursprünglichen Zahlung als `parentProviderRef`. Bestellung, Währung und Anbieter müssen übereinstimmen.

### Metadaten

`metadata` wird als JSON-Objekt mit bis zu 64 KB gespeichert. Der Schlüssel `_ledger` ist reserviert. sCommerce speichert darin die ursprüngliche Zahlung einer Erstattung, den Ereigniskontext (source, actor, correlation, causation, integration actor) und den Statusverlauf. Bei Statusänderungen bleiben vorhandene Schlüssel erhalten.

Geben Sie in `environment` (`live` oder `test`) die Umgebung des PSP-Ereignisses an. Ist dieser Schlüssel vorhanden und weicht sein Wert von der [Checkout-Umgebung](../events.md#vertrauenswürdiger-bestellkontext) der Bestellung ab, löst `record()` eine `InvalidArgumentException` aus. So kann eine Testzahlung nie eine Livebestellung als bezahlt markieren.

### Zahlungsstatus der Bestellung

Bei der Synchronisierung berechnet sCommerce den Wert von `payment_status` in der Bestellwährung. Ändert sich der Status, löst das Speichern des Modells `sCommerce.OrderPaymentStatusChanged` aus.

- Als Zahlungseingänge zählen Zahlungen mit dem Status `captured`, `disputed`, `refunded` und `partially_refunded`.
- Als Erstattungen zählen Einträge vom Typ `refund` und ältere Zahlungseinträge mit dem Status `refunded`.
- Jede angefochtene Zahlung setzt die Bestellung auf `disputed`.
- Nach einem [Währungswechsel](../currencies.md) behalten Zahlungen ihren ursprünglichen Betrag und ihre Währung. `PaymentFlow::summarize()` gruppiert die Buchungen nach Währung und rundet die Einnahmen nach Abzug der Erstattungen einmal pro Gruppe. Die Kurse in `manager_info.payment_exchange` gelten auch nach einer Kursänderung im Shop. Fremdwährungsbuchungen ohne gespeicherten Kurs bleiben unberücksichtigt. Ihre Währungscodes stehen in `ignoredCurrencies`.

Wird eine Zahlung im Manager ohne erfassten Erstattungsbetrag als teilweise erstattet markiert, erscheint die Bestellung als teilweise erstattet. Die Summen bleiben unverändert.

Bei Bestellungen mit Zahlungsbuchungen berechnet sCommerce den Status nach dem Speichern eines neuen Gesamtbetrags oder einer neuen Währung erneut. Eine Erhöhung kann bei einer bezahlten Bestellung zu einem offenen Betrag führen, eine Senkung zu einer Überzahlung. Beim Bearbeiten von Artikeln bleiben Versandkosten und weitere Zuschläge erhalten. Setzt der Bearbeiter zugleich einen manuellen Status mit Begründung, entfällt die Neuberechnung für diesen Speichervorgang. Verwenden Sie **Zahlung erfassen** für den tatsächlich erhaltenen Betrag.

Das Journal löst `sCommerce.PaymentRecorded` und `sCommerce.PaymentStatusChanged` aus (siehe [Ereignisse](../events.md)).

## Webhooks

### Callback-URL

sCommerce empfängt Callbacks der Anbieter über eine integrierte Route.

```php
route('payment.callback', ['method' => 'mypsp']);                                  // /payment-callback/mypsp
route('payment.callback.identified', ['method' => 'mypsp', 'identifier' => 'eu']); // /payment-callback/mypsp/eu
```

Ist dieselbe Zahlungsklasse mehrfach mit verschiedenen Kennungen konfiguriert, etwa für zwei Konten, verwenden Sie die URL mit Kennung. Sie spricht nur den Eintrag mit dieser Kennung an. Innerhalb der Zahlungsmethode liefert `sCommerce::paymentCallbackUrl($this)` die passende URL zur Anzeige in den Einstellungen oder zur Weitergabe an den Anbieter. Die Routen prüfen kein CSRF-Token. Die Methode muss daher jede Anfrage selbst authentifizieren.

Auch deaktivierte Methoden erhalten weiterhin Callbacks, da Anbieter noch Erstattungen und Streitfälle zu früheren Zahlungen melden.

### Implementierung von `WebhookPaymentMethodInterface`

Implementieren Sie `Seiger\sCommerce\Interfaces\WebhookPaymentMethodInterface`.

- `matchesWebhook(Request $request): bool` kommt zum Einsatz, wenn die URL keine Methode nennt. Halten Sie die Prüfung einfach und frei von Nebenwirkungen.
- `handleWebhook(Request $request): Response` prüft die Anfrage, erfasst das Ergebnis im Journal und liefert die vom Anbieter erwartete Antwort.

Der Handler läuft in einem Ereignisbereich mit der Quelle `payment_callback`. Dieses vollständige Beispiel zeigt die Verarbeitung bei einem Anbieter, der den JSON-Anfragetext mit HMAC-SHA256 signiert.

```php
<?php namespace EvolutionCMS\Main\Payment;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Seiger\sCommerce\Interfaces\WebhookPaymentMethodInterface;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Payment\BasePaymentMethod;
use Seiger\sCommerce\Payment\LedgerConflictException;
use Seiger\sCommerce\Payment\PaymentFlow;
use Symfony\Component\HttpFoundation\Response;

class ExamplePspPayment extends BasePaymentMethod implements WebhookPaymentMethodInterface
{
    public function getName(): string
    {
        return 'examplepsp';
    }

    public function getType(): string
    {
        return '<b>Example PSP</b> (examplepsp)';
    }

    public function validatePayment(array $data): bool
    {
        return true;
    }

    public function processPayment(array $data): array|bool
    {
        // Hier die Zahlung beim Zahlungsdienst anlegen und $data['identifier'] als order_key in den Metadaten übergeben.
        return ['success' => true];
    }

    public function payButton(int|string|array $data): string
    {
        return '';
    }

    public function defineCredentials(): array
    {
        return [
            'keys' => [
                'label' => 'Schlüssel',
                'fields' => [
                    'webhook_secret' => [
                        'type' => 'password',
                        'label' => 'Geheimer Webhook-Schlüssel',
                        'name' => 'webhook_secret',
                        'value' => $this->credentials['webhook_secret'] ?? '',
                    ],
                ],
            ],
        ];
    }

    public function defineSettings(): array
    {
        return [];
    }

    public function matchesWebhook(Request $request): bool
    {
        return $request->headers->has('X-Example-Signature');
    }

    public function handleWebhook(Request $request): Response
    {
        $secret = (string)($this->credentials['webhook_secret'] ?? '');
        $payload = $request->getContent();
        $signature = (string)$request->header('X-Example-Signature', '');
        if ($secret === '' || !hash_equals(hash_hmac('sha256', $payload, $secret), $signature)) {
            return response('INVALID SIGNATURE', 400);
        }

        $event = json_decode($payload, true);
        if (!is_array($event)) {
            return response('INVALID PAYLOAD', 400);
        }

        // Der Bestellschlüssel ist die zufällige Kennung, die sCommerce für Zahlungsdienste erzeugt.
        $order = sOrder::query()->where('identifier', (string)($event['order_key'] ?? ''))->first();
        if (!$order) {
            return response('UNKNOWN ORDER', 200); // Ein erneuter Versuch hilft hier nicht.
        }

        $flow = new PaymentFlow();
        $provider = $this->getName() . '-' . (!empty($event['livemode']) ? 'live' : 'test');
        $amount = ((int)($event['amount'] ?? 0)) / 100;
        $currency = strtoupper((string)($event['currency'] ?? ''));
        $paymentId = (string)($event['payment_id'] ?? '');
        $metadata = ['event_id' => (string)($event['id'] ?? '')];

        try {
            match ($event['type'] ?? '') {
                'payment.authorized' => $flow->recordAuthorized($order, 'final', $amount, $currency, $provider, $paymentId, $metadata),
                'payment.succeeded' => $flow->recordCaptured($order, 'final', $amount, $currency, $provider, $paymentId, $metadata),
                'payment.failed' => $flow->recordFailed($order, 'final', $amount, $currency, $provider, $paymentId, $metadata),
                'payment.canceled' => $flow->recordCanceled($order, $provider, $paymentId, $metadata),
                'refund.succeeded' => $flow->recordRefunded($order, $amount, $currency, $provider, (string)$event['refund_id'], $paymentId, $metadata),
                'dispute.created' => $flow->recordDisputed($order, $provider, $paymentId, $metadata),
                default => null,
            };
        } catch (LedgerConflictException|\InvalidArgumentException $e) {
            // Dauerhafter Fehler. Zur manuellen Prüfung protokollieren und weitere Versuche des Zahlungsdienstes verhindern.
            Log::channel('scommerce')->error('Example PSP webhook rejected', ['event_id' => $metadata['event_id'], 'error' => $e->getMessage()]);
            return response('REJECTED', 200);
        } catch (\OutOfBoundsException) {
            // Die Zahlung ist noch nicht erfasst. Den Zahlungsdienst um einen späteren Versuch bitten.
            return response('RETRY', 503);
        }

        return response('OK', 200);
    }
}
```

### Idempotenz und Wiederholungen

Anbieter wiederholen Callbacks und liefern sie teils in anderer Reihenfolge. Da `record()` für das Paar `(provider, providerRef)` idempotent ist, ändert ein wiederholter Callback nichts. Antworten Sie bei Duplikaten und dauerhaft fehlerhaften Anfragen mit 2xx. Verwenden Sie 5xx nur bei vorübergehenden Problemen. Löst der Handler eine Ausnahme aus, antwortet der Dispatcher mit `500 CALLBACK ERROR`.

Schreiben Sie aus einem Webhook heraus niemals direkt in `s_orders.payment_status` oder andere Bestellspalten. Erfassen Sie die Zahlung, damit sCommerce den Bestellstatus berechnen kann.

### Ältere Ereignishandler

Klassen mit parameterlosem `handleWebhook()` oder den Prüfmethoden `canHandleWebhook()`, `matchWebhook()` oder `webhookMatches()` funktionieren weiterhin. sCommerce protokolliert einmal pro Anfrage einen Hinweis auf die veraltete Schnittstelle. Die integrierte Erkennung von Signaturen für Stripe, WayForPay und Portmone bleibt aktiv, solange `basic.legacy_webhook_signatures` auf `1` steht (Standard in 1.x). In 2.0 entfällt diese Erkennung.

### Zahlungsergebnisse verfolgen

Verwenden Sie `sCommerce.PaymentRecorded`, `sCommerce.PaymentStatusChanged` und `sCommerce.OrderPaymentStatusChanged`, um auf Zahlungen zu reagieren (siehe [Ereignisse](../events.md)).

## Zahlungsaktionen im Manager

Seit 1.4.0 zeigt der Bereich **Zahlungen** in der Bestellansicht die Buchungen der Bestellung. Über optionale Schnittstellen können Zahlungsmethoden die Aktionen **Einziehen**, **Erstatten** und **Stornieren** anbieten. Implementieren Sie nur Funktionen, die Ihr Anbieter unterstützt.

| Schnittstelle | Methode | Schaltfläche sichtbar für |
|---|---|---|
| `CapturablePaymentMethodInterface` | `capture(sOrder, sOrderPayment, ?float $amount, string $idempotencyKey)` | Einträge mit Status `authorized`. Beim Einzug des gesamten autorisierten Betrags ist `$amount` gleich `null`. |
| `RefundablePaymentMethodInterface` | `refund(sOrder, sOrderPayment, float $amount, string $reason, string $idempotencyKey)` | Einträge mit Status `captured` und einem noch erstattungsfähigen Betrag |
| `CancelablePaymentMethodInterface` | `cancel(sOrder, sOrderPayment, string $reason, string $idempotencyKey)` | Zeilen `pending` und `authorized` |

Die Schnittstellen liegen in `Seiger\sCommerce\Interfaces` und erweitern `PaymentMethodInterface`. Jede Methode gibt ein Objekt vom Typ `Seiger\sCommerce\Payment\PaymentOperationResult` zurück.

```php
new PaymentOperationResult(
    outcome: 'succeeded',      // succeeded | pending | failed
    providerRef: 're_789',     // ID der Erstattung oder des Einzugs beim Zahlungsdienst
    message: '',               // kann im Manager angezeigt werden
    metadata: [],              // wird mit dem Buchungseintrag gespeichert
);
```

Eine Schaltfläche erscheint nur, wenn die Zahlungsmethode die Schnittstelle implementiert, der Eintrag die Aktion zulässt und der Mitarbeiter neben `exec_module` die passende Berechtigung `scommerce_payment_capture`, `scommerce_payment_refund` oder `scommerce_payment_cancel` besitzt. Eine Migration erstellt diese Berechtigungen und weist sie der Administratorrolle zu. Einträge zu Methoden ohne diese Schnittstellen sind schreibgeschützt.

```php
use Seiger\sCommerce\Interfaces\RefundablePaymentMethodInterface;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Models\sOrderPayment;
use Seiger\sCommerce\Payment\BasePaymentMethod;
use Seiger\sCommerce\Payment\PaymentOperationResult;

class MyPspPayment extends BasePaymentMethod implements RefundablePaymentMethodInterface
{
    // getName(), processPayment() und weitere Methoden sind hier ausgelassen.

    public function supportsPartialRefund(): bool
    {
        return true;
    }

    public function refund(sOrder $order, sOrderPayment $payment, float $amount, string $reason, string $idempotencyKey): PaymentOperationResult
    {
        $response = $this->client()->refunds->create([
            'payment' => $payment->provider_ref,
            'amount' => (int)round($amount * 100),
            'reason' => $reason,
        ], ['idempotency_key' => $idempotencyKey]); // Derselbe Schlüssel steht beim Zahlungsdienst für dieselbe Erstattung.

        return match ($response->status) {
            'succeeded' => new PaymentOperationResult('succeeded', $response->id),
            'pending' => new PaymentOperationResult('pending', $response->id),
            default => new PaymentOperationResult('failed', $response->id, 'Der Zahlungsdienst hat die Erstattung abgelehnt.'),
        };
    }
}
```

sCommerce führt den Vorgang in vier Schritten aus.

1. sCommerce prüft die Manager-Sitzung, das CSRF-Token, die Berechtigungen und das an Bestellung, Zahlung und Aktion gebundene Einmaltoken (Nonce) des Formulars.
2. Unter der Bestellsperre prüft sCommerce die Buchung und reserviert den Betrag. Das Erstattungslimit entspricht dem eingezogenen Betrag abzüglich verbuchter, ausstehender und laufender Erstattungen. Der Vorgang wird in `s_payment_operations` mit dem Schlüssel `{action}/{orderId}/{paymentId}/{nonce}` gespeichert, der auch als `$idempotencyKey` dient. Vor dem Anbieteraufruf wird die Datenbanksperre aufgehoben.
3. sCommerce erfasst das Ergebnis über `PaymentFlow`.
   - Bei einer Erstattung mit Ergebnis `succeeded` erhält der Eintrag vom Typ `refund` den Status `refunded`. `providerRef` enthält die zurückgegebene Erstattungs-ID, `parentProviderRef` verweist auf die ursprüngliche Zahlung. Eine erfolgreiche Erstattung muss ihre ID beim Anbieter zurückgeben.
   - Bei einer Erstattung mit Ergebnis `pending` erhält der Eintrag vom Typ `refund` den Status `pending`. Ihr Webhook meldet später `refunded` (oder `failed`) mit derselben Referenz `providerRef`. Ohne `providerRef` bleibt der Betrag im Vorgang reserviert.
   - Bei einem Einzug mit Ergebnis `succeeded` wechselt derselbe Eintrag zu `captured`. Nach einem Teileinzug enthält er den eingezogenen Betrag. Der autorisierte Betrag bleibt in `metadata._ledger.authorized_amount` gespeichert.
   - Bei einer Stornierung mit Ergebnis `succeeded` wechselt der Eintrag zu `canceled`.
   - Einzüge oder Stornierungen mit Status `pending` und alle Ergebnisse mit Status `failed` lassen die Journaleinträge unverändert.
4. Wird dasselbe Formular erneut gesendet, gibt sCommerce den gespeicherten Vorgang zurück, ohne den Anbieter aufzurufen. Dieselbe Nonce mit einem anderen Betrag oder Grund wird als Konflikt abgelehnt.

Löst der Anbieteraufruf etwa wegen einer Zeitüberschreitung nach dem Versand eine Ausnahme aus, erhält der Vorgang den Status `unknown`. sCommerce hält den Betrag reserviert und wiederholt den Aufruf erst nach Klärung. Implementieren Sie `PaymentOperationLookupInterface::findPaymentOperation(PaymentOperationRequest $request)` zur Abfrage über den Idempotenzschlüssel. Geben Sie das Ergebnis zurück oder `null`, wenn der Anbieter die Anfrage nachweislich nicht erhalten hat. Nur dann wird sie mit demselben Schlüssel erneut gesendet. Der ausgeblendete sTask-Prozess **Zahlungsabgleich** prüft alle 15 Minuten unbekannte Vorgänge und schließt ausstehende anhand der Buchungen ab.

Verfügt eine Methode bereits über einen eigenen dauerhaften Speicher für Zahlungsvorgänge, etwa in einem Finanzintegrationspaket, implementiert sie stattdessen `DelegatedPaymentOperationsInterface`. sCommerce prüft dann die Schutzmechanismen im Manager und übergibt eine `PaymentOperationRequest` an `runPaymentOperation()`, ohne einen zweiten Vorgang anzulegen. Die Implementierung muss selbst anhand von `idempotencyKey` Duplikate erkennen, den Betrag reservieren, unklare Ergebnisse abgleichen und bestätigte Geldbewegungen über `PaymentFlow` erfassen. `supportsPaymentOperation($action)` bestimmt, welche Schaltflächen angezeigt werden.

### Teilabbuchung bei Wiegeware

Steht der Preis erst nach dem Wiegen fest, autorisieren Sie beim Checkout einen Schätzwert und ziehen Sie anschließend den tatsächlichen Betrag ein. Liefert `supportsPartialCapture()` den Wert `true`, erscheint neben **Einziehen** ein Betragsfeld. Es ist mit dem autorisierten Betrag vorbelegt, höchstens jedoch mit dem offenen Restbetrag. Der Betrag muss positiv sein und darf den autorisierten Betrag nicht übersteigen. `capture()` erhält ihn als `$amount`. Der Anbieter gibt den Rest der Autorisierung frei. Methoden, die `false` zurückgeben, ziehen immer den gesamten autorisierten Betrag ein. Übersteigt der Preis nach dem Wiegen die Autorisierung, ziehen Sie den autorisierten Betrag ein und fordern den Rest per Zahlungslink an (siehe [Zahlungspläne](#zahlungspläne-anzahlung-und-restzahlung)).

Meldet der Anbieter den Einzug zuerst per Webhook, gilt dieselbe Regel. Ein Aufruf von `PaymentFlow::record()` mit dem Status `captured`, der `providerRef` der Autorisierung und einem niedrigeren Betrag wandelt den Eintrag mit Status `authorized` in einen Teileinzug um. Eine spätere Wiederholung der ursprünglichen Autorisierung wird ignoriert.

### Autorisierungsgrenze und tatsächliche Mengen bei Messware

Bei Meter- oder Wiegeware darf die zugeschnittene oder gewogene Menge die Bestellung innerhalb der Toleranz der jeweiligen Position überschreiten (siehe [Messbare Mengen](../measured-quantities.md#tatsächliche-mengen)). `sOrder::authorizationCeiling()` addiert zum Bestellbetrag für jede Messposition mit Toleranz den mit der Toleranz multiplizierten Positionsbetrag. Dabei wird kaufmännisch auf Cent gerundet (half up). Methoden mit späterem Einzug können optional bis zu dieser Grenze autorisieren. Bestehende Methoden behalten ihre Beträge bei. Ändert die tatsächliche Menge den Preis, ziehen Sie den neuen Betrag ein, fordern Sie die Differenz mit der Restzahlung des Zahlungsplans an oder erstatten Sie eine Überzahlung.

### Aufzeichnung von Offline-Zahlungen

Bargeld und Überweisungen erfasst der Mitarbeiter selbst. Bei Offline-Methoden, die `OfflineSettlementPaymentMethodInterface` implementieren, etwa **Barzahlung** und **Banküberweisung**, stehen zwei Aktionen zur Verfügung.

- **Zahlung erfassen** verbucht den erhaltenen Betrag bis zur Höhe des offenen Saldos mit optionaler Belegnummer oder Notiz als `captured`. `provider` ist der Methodenname. Passt der Betrag in die offene Anzahlung, gilt `deposit`, sonst `final`.
- **Rückzahlung erfassen** verbucht den zurückgezahlten Betrag, etwa nach einer Preissenkung oder geringerem Gewicht, höchstens bis zum Zahlungseingang über diese Methode. Der Eintrag erhält den Typ `refund` und den Status `refunded`.

Beide Aktionen erfordern `scommerce_payment_record`. Die Buchungsreferenz wird aus der Formular-Nonce abgeleitet. Eine erneute Übermittlung erzeugt keine weitere Buchung. Ein geänderter Betrag wird abgelehnt. Die automatische Verbuchung erfasst danach nur den offenen Rest.

`sCommerce::supportsIntegration('payment-capabilities')` meldet Unterstützung.

## Zahlungspläne (Anzahlung und Restzahlung)

Standardmäßig wird der gesamte Bestellbetrag sofort eingezogen. Ein Listener für `sCommerce.ResolvePaymentSchedule` kann ihn beim regulären Checkout und bei Schnellbestellungen vor dem ersten Speichern der Bestellung aufteilen.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolvePaymentSchedule', function (array $payload) {
    $order = $payload['order']; // noch nicht gespeichertes sOrder-Objekt
    if (!str_starts_with((string)($order->products[0]['sku'] ?? ''), 'SRV-')) {
        return;
    }

    $deposit = round($order->cost * 0.3, 2);
    $payload['schedule'] = [
        ['kind' => 'deposit', 'amount' => $deposit, 'due' => 'checkout', 'label' => 'Anzahlung für die Buchung'],
        ['kind' => 'final', 'amount' => round($order->cost - $deposit, 2), 'due' => 'on_status:8'],
    ];
});
```

| Schlüssel | Werte |
|---|---|
| `kind` | `deposit` oder `final`. Ein Typ darf mehrfach vorkommen. |
| `amount` | Positive Zahl. Die Summe aller Raten muss dem Bestellbetrag entsprechen (Toleranz 0.01). |
| `due` | Bei `checkout` wird die Rate beim Checkout fällig, bei `manual` ist sie jederzeit per Zahlungslink zahlbar und bei `on_status:<int>` wird sie fällig, sobald die Bestellung den angegebenen Status erreicht. |
| `label` | optionaler Text für Manager und E-Mails |

sCommerce prüft den Zahlungsplan und speichert ihn mit stabilen Raten-IDs in `payment_info.schedule`. Ein ungültiger Plan bricht den Checkout ab, bevor die Bestellung gespeichert oder Geld eingezogen wird. sCommerce weicht niemals auf den Einzug des Gesamtbetrags aus.

Der Server berechnet stets den fälligen Betrag und übergibt ihn als `payment_request` an `processPayment()` und `payButton()`.

```php
[
    'kind' => 'deposit',
    'amount' => 30.0,
    'currency' => 'EUR',
    'orderIdentifier' => 'kq3...',   // s_orders.identifier
    'scheduleItem' => '1',
    'key' => 'installment/15/1/3000', // bleibt für dieselbe Bestellung, Position und denselben Betrag gleich
]
```

- Beim Checkout wird nur eine Rate mit Fälligkeit `checkout` angefordert. Ist die erste offene Rate erst später fällig, entfällt der Aufruf von `processPayment()`.
- `sCheckout::payOrder()` erfordert eine gespeicherte Bestellung (`order`) und eine Berechtigung als Eigentümer oder einen opaken Gastschlüssel. Die Daten für das Gateway stammen aus dem Speicher. Finanzangaben des Clients werden verworfen. Siehe [Erneute Zahlung](../api.md#erneute-zahlung-für-eine-gespeicherte-bestellung).
- `sCommerce::payButton()` lädt die Bestellung bei jeder Form der Suche erneut, prüft den Zugriff und ermittelt die fälligen Beträge aus dem Journal. Bei bezahlten oder nicht zugänglichen Bestellungen gibt es keine Aktion. Beträge und payment_request aus dem Array werden ignoriert.
- Eingegangene, autorisierte und ausstehende Zahlungen werden den Raten der Reihe nach zugeordnet. Bei einer teilweise bezahlten Rate wird nur der Rest angefordert. Erstattungen öffnen eine Rate nicht erneut. Ein erneuter Einzug erfordert eine neue ausdrückliche Anforderung.
- Die letzte Rate gleicht Preisänderungen nach dem Checkout aus. Sie entspricht dem aktuellen Bestellbetrag abzüglich aller früheren Raten. Ein Zuschlag erhöht sie, ein niedrigerer Preis nach dem Wiegen senkt sie. Frühere Raten bleiben wie vereinbart. Im Manager erscheint der angepasste Betrag.
- Bei Methoden mit `InstallmentPaymentMethodInterface` berechnet `payOrder()` die nächste Rate oder den genauen offenen Restbetrag aus dem Journal. Ist bereits Geld eingegangen oder reserviert, wird der Gesamtbetrag nicht nochmals angefordert. Unbekannte Teilbeträge aus Altdaten erfordern einen Abgleich. Das Verhalten von `payButton()` ist separat beschrieben.

Zahlungsmethoden bestätigen den Einzug von `payment_request.amount` durch die Implementierung der Markerschnittstelle `InstallmentPaymentMethodInterface`. Sie müssen jede Zahlung mit dem angeforderten Wert für `kind` erfassen. Bei anderen Methoden lehnen Checkout und Zahlungslinks Bestellungen mit Zahlungsplan ab. Die Offline-Methoden Barzahlung und Banküberweisung unterstützen Zahlungspläne.

`PaymentFlow::summary($order)` liefert Summen, `outstandingMinor()` (offener Restbetrag), `overpaidMinor()` und `nextInstallment`. `PaymentSchedule::nextPayment($order, $summary)` liefert die nächste anzufordernde Zahlung mit oder ohne Zahlungsplan. `sCommerce::supportsIntegration('payment-schedule')` zeigt an, ob die Funktion verfügbar ist.

## Offline-Abrechnung

Barzahlungen bei Erhalt und Banküberweisungen lassen sich automatisch verbuchen, sobald die Bestellung einen bestimmten Status erreicht. Wählen Sie in den Einstellungen für **Barzahlung** oder **Banküberweisung** unter **Bei folgendem Bestellstatus als bezahlt markieren** die gewünschten Status aus, etwa *Zugestellt*. Standardmäßig ist das Feld leer und die Funktion deaktiviert.

Erreicht die Bestellung mit dieser Zahlungsart einen ausgewählten Status, verbucht sCommerce den offenen Betrag als eine einzige Zahlung vom Typ `final`.

- `provider` enthält den Methodennamen (`cash`, `bank_invoice`) und `providerRef` hat den Wert `settle/{orderId}/{status}`. Erreicht die Bestellung denselben Status erneut, wird keine zweite Zahlung erfasst.
- `metadata` enthält `source: offline_settlement` und `trigger_status`. Die Ereignisse übergeben die Quelle `offline_settlement`.
- Es wird nur der Restbetrag erfasst. Online geleistete Anzahlungen sind damit berücksichtigt.
- Gab es Erstattungen, ist ein Zahlungsvorgang noch offen oder ist die Bestellung vollständig bezahlt, entfällt die Buchung.
- Über **Zahlung erfassen** verbuchte Teilzahlungen werden ebenfalls berücksichtigt.

Testbestellungen sind ausgeschlossen. Die Verbuchung erfolgt einmal pro Geschäftsvorgang nach dem Speichern der Statusänderung. Der Hintergrundprozess **Zahlungsabgleich** holt fehlende Buchungen nach, etwa nach einem Fehler oder einer direkten Statusänderung in der Datenbank. Aktivieren Sie diese Option nur, wenn kein anderes System wie ein ERP-Import oder eine Finanzintegration dieselben Zahlungen erfasst.

Für Offline-Methoden von Drittanbietern implementieren Sie die Markerschnittstelle `OfflineSettlementPaymentMethodInterface` und die Einstellung `settle_on_statuses`. Der Trait `OfflineSettlementSettings` stellt das Einstellungsfeld bereit. `sCommerce::supportsIntegration('offline-settlement')` zeigt an, ob die Funktion verfügbar ist.

## Pfand für Mehrwegverpackungen

Seit 1.4.0 kann für ein Produkt Pfand auf eine Mehrwegverpackung anfallen, etwa auf eine Wasserflasche. Das Pfand gilt weder als Rabatt noch als Bestandteil des Warenpreises. Es wird zusätzlich berechnet und unterliegt nicht der MwSt. Gibt der Kunde Leergut im Tausch ab, entfällt das neue Pfand für die getauschten Einheiten. Der Warenpreis bleibt gleich.

| Vorgang | Betrag |
|---|---|
| Wasser 18.9 l inklusive MwSt. | 120 |
| Flaschenpfand | 250 |
| Beim ersten Kauf zu zahlen | 370 |
| Beim nächsten Kauf mit Flaschentausch zu zahlen | 120 |
| Erstattung bei endgültiger Rückgabe der Flasche | 250 |

### Einrichtung

- Aktivieren Sie **Pfand für Mehrwegverpackungen** unter **Einstellungen → Produkt** (`product.container_deposit_on`, standardmäßig deaktiviert). Solange die Funktion deaktiviert ist, fehlt das Pfandfeld am Produkt. Der Reiter **Verpackungen** und die Bedingungen für Mehrwegverpackungen bleiben ausgeblendet. Es fällt kein Pfand an und `scommerce/container-exchange` antwortet mit `404`. Bereits berechnetes Pfand können Sie weiterhin über die jeweilige Bestellung erstatten.
- Tragen Sie beim Produkt das **Verpackungspfand** ein (`s_products.deposit`, in der Produktwährung). Ein Listener für `sCommerce.ResolveProductDeposit` kann einen abweichenden Betrag liefern. Siehe [Ereignisse](../events.md#scommerceresolveproductdeposit).
- Tragen Sie unter **Einstellungen → Produkt** im Feld **Bedingungen für Mehrwegverpackungen** den Vertragstext ein, der die Verpackungen als rückgabefähig ausweist, etwa eine Klausel Ihres öffentlichen Angebots. In der Ukraine belegt diese Formulierung gemäß Ziffer 189.2 des ukrainischen Steuergesetzbuchs, dass das Pfand von der Bemessungsgrundlage der MwSt. ausgenommen ist. Jede Pfandposition und jede Verpackungsrückgabe speichert eine Kopie des Textes. Spätere Änderungen der Einstellung wirken sich daher nicht auf vorhandene Einträge aus.

### Bestellung und Umtausch

Der Kunde gibt an, wie viel Leergut er abgibt. Da das Pfand schon vor der Prüfung des Leerguts entfällt, muss **Kunden geben Tauschverpackungen an** aktiviert sein (`product.container_exchange_on`, standardmäßig deaktiviert). Andernfalls antwortet die Route mit `404`, `setContainerExchange()` schlägt fehl und die angegebene Tauschmenge wird ignoriert. Senden Sie `productId`, `optionId` und `quantity` per POST an `scommerce/container-exchange` (Route `sCommerce.containerExchange`) oder rufen Sie `sCart::setContainerExchange($productId, $optionId, $count)` auf. Schnellbestellungen akzeptieren `exchange`. Die Tauschmenge ist auf die Positionsmenge begrenzt. sCommerce führt kein Leergutkonto pro Kunde. Stellt der Kurier eine Abweichung fest, korrigieren Sie **Getauschte Verpackungen** in der Bestellposition im Manager. Pfand und Bestellbetrag werden daraufhin neu berechnet.

Warenkorb- und Bestellpositionen mit Pfand enthalten folgende Schlüssel.

| Schlüssel | Bedeutung |
|---|---|
| `deposit_unit` | Pfand je Einheit |
| `exchange_quantity` | Gegen Leergut getauschte Einheiten |
| `deposit_quantity` | Einheiten mit neuem Pfand |
| `deposit_amount` | `deposit_unit × deposit_quantity` |
| `deposit_returnable` | Immer `true` für Mehrwegverpackungen |
| `deposit_terms` | Bedingungen für Mehrwegverpackungen zum Zeitpunkt der Bestellung |
| `deposit_returned_quantity` | Später zurückgegebene Verpackungen dieser Position |

Der Mini-Warenkorb enthält `totalGoods`, `totalDeposit` und `totalSum` (Warenwert plus Pfand, also den zu zahlenden Betrag). `cost` der Bestellung enthält das Pfand. Die Bestellseite im Manager und der Ausdruck weisen es unter **Darin enthaltenes Verpackungspfand** aus. Der Ausdruck enthält zusätzlich die Bedingungen für Mehrwegverpackungen.

### Rückgabe von Mehrwegverpackungen

Jede Rückgabe erhält einen Eintrag in `s_container_returns` (`sContainerReturn`) mit Produkt, Menge, Pfand je Einheit, Betrag, Währung, Abrechnungsart, beteiligten Bestellungen, Kunde, Mitarbeiter und Bedingungen für Mehrwegverpackungen. Auch bei erneutem Absenden desselben Formulars entsteht nur ein Eintrag.

- **Mit Bestellung** finden Sie unter **Zahlungen** für Positionen mit bezahltem Pfand die Aktion **Verpackungen zurücknehmen**. Pfand und Bestellbetrag sinken. Das Journal erfasst den Abgang als `refund` mit dem Anbieter `container_deposit`. Die Waren bleiben damit bezahlt.
- **Ohne Bestellung** erfassen Sie im Modul unter **Verpackungen** den Kunden (Name, Telefonnummer oder Konto-ID) und ein Pfandprodukt oder einen frei gewählten Pfandbetrag.
- Bei einer **Barerstattung** wird das Geld ausgezahlt. Ohne Bestellung ist der Eintrag in `s_container_returns` der einzige Beleg, da das Zahlungsjournal eine Bestellung voraussetzt.
- Für eine **Gutschrift auf eine Bestellung** geben Sie die Bestell-ID an. Die Buchung erfolgt als Zahlung vom Typ `manual` mit dem Anbieter `container_deposit` in der Bestellwährung bis zur Höhe des offenen Betrags. Bei einer Rückgabe aus einer anderen Bestellung wird der Betrag übertragen. In der ursprünglichen Bestellung entsteht ein `refund`, in der Zielbestellung eine Zahlung.

Rückgaben benötigen die `scommerce_payment_record`-Berechtigung. `sCommerce::supportsIntegration('container-deposit')` meldet Unterstützung.

## Prüfung der Zahlungsmethoden

### Unit-Tests

```php
<?php namespace Tests\Unit\Payment;

use Tests\TestCase;
use YourNamespace\Payment\StripePayment;
use Seiger\sCommerce\Models\sOrder;

class StripePaymentTest extends TestCase
{
    public function test_payment_validation(): void
    {
        $payment = $this->getMockBuilder(StripePayment::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['processPayment'])
            ->getMock();

        $this->assertTrue($payment->validatePayment(['order' => 'example-key']));
        $this->assertFalse($payment->validatePayment([]));
    }
}
```

## Bewährte Verfahren

### 1. **Sicherheit**
- Speichern Sie API-Schlüssel im Feld `credentials` und sorgen Sie für ihre Verschlüsselung in der Datenbank.
- Legen Sie geheime Schlüssel niemals im Frontend-Code offen.
- Prüfen Sie Webhook-Signaturen.
- Verwenden Sie HTTPS für alle Zahlungsanfragen.

### 2. **Fehlerbehandlung**
- Fangen Sie Ausnahmen immer ab und protokollieren Sie sie.
- Zeigen Sie verständliche Fehlermeldungen an.
- Geben Sie strukturierte Fehlerantworten zurück.

```php
try {
    // Zahlung verarbeiten
} catch (\Exception $e) {
    \Log::error('Zahlungsfehler', [
        'error' => $e->getMessage(),
        'data' => $data,
    ]);

    return [
        'success' => false,
        'message' => 'Die Zahlung konnte nicht verarbeitet werden. Bitte versuchen Sie es erneut.',
    ];
}
```

### 3. **Protokollierung**
- Protokollieren Sie alle Zahlungsversuche.
- Nehmen Sie Bestell- und Transaktions-IDs auf.
- Protokollieren Sie Webhook-Ereignisse.

### 4. **Prüfung**
- Verwenden Sie während der Entwicklung den Testmodus.
- Testen Sie mit den Testkartennummern des Anbieters.
- Testen Sie die Verarbeitung von Webhooks.
- Prüfen Sie das Verhalten im Fehlerfall.

### 5. **Betriebsmodi**
- Unterstützen Sie den Test- und den Produktivbetrieb.
- Verwenden Sie für jeden Modus eigene API-Schlüssel.
- Zeigen Sie den aktuellen Modus im Manager an.

## Häufige Muster

### Umgeleitete Zahlungen (PayPal usw.)

```php
public function payButton(int|string|array $data): string
{
    $order = \Seiger\sCommerce\Payment\PaymentView::order($data, $this->getIdentifier());
    if (!$order || ($stored = \Seiger\sCommerce\Payment\PaymentView::data($order, $this)) === null) {
        return '';
    }

    return \Seiger\sCommerce\Payment\PaymentView::action($order, $this);
}
```

### Eingebettete Zahlungsformulare (Stripe, etc.)

```php
public function payButton(int|string|array $data): string
{
    $order = \Seiger\sCommerce\Payment\PaymentView::order($data, $this->getIdentifier());
    if (!$order || ($stored = \Seiger\sCommerce\Payment\PaymentView::data($order, $this)) === null) {
        return '';
    }

    return view('payment.form', ['order' => $stored])->render();
}
```

### Zahlungen mit Callback

Verwenden Sie `WebhookPaymentMethodInterface` und das obige Beispiel zur Webhook-Prüfung.

## Verknüpfungen

- [Eingebaute Zahlungsmethoden](methods.md) - Liste der verfügbaren Zahlungsmethoden
- [Checkout-API](../api.md) – API für Checkout und Zahlungen
- [Bestellverwaltung](../../admin/index.md) – Bestellungen bearbeiten
- [Testleitfaden](index.md) – Bewährte Verfahren für Zahlungstests

## Zahlung auf der Danke-Seite

`sCommerce::payButton($lookup)` und direkte Aufrufe von `payButton()` laden die Bestellung neu. Ein `int`, ein String oder ein Array dient nur zur Suche. Beträge, Währung, Eigentümer, Methode, URLs und `payment_request` aus dem Array werden ignoriert. Bei `user_id > 0` muss der Eigentümer im Shop angemeldet sein. Eine Manager-Sitzung genügt nicht. Gäste benötigen den gültigen opaken Schlüssel `order` in der Anfrage oder einen vom aktuellen Checkout in der Sitzung ausgestellten Nachweis für diese Bestellung. Die Übergabe von `$order->toArray()` aus dem Controller allein gewährt keinen Zugriff.

Nach dem Speichern einer eigenen Gastbestellung stellen regulärer Checkout und Schnellcheckout einen Sitzungsnachweis aus. Die Sitzung speichert die letzten 20 Nachweise als Schlüssel-Hashes. Bei der Anzeige werden sie nur gelesen. Ein ausdrücklich falscher Schlüssel `order` schließt den Rückgriff auf den Nachweis aus. So lassen sich nach dem eigenen Checkout Zahlungsanweisungen über die numerische Bestell-ID anzeigen, ohne andere Bestellungen zugänglich zu machen. Links aus einer anderen Sitzung benötigen den generierten opaken Schlüssel.

Für bezahlte, erstattete, strittige oder unbestätigte Vorgänge erscheint keine Zahlungsaktion. Nur bei Zahlungsmethoden mit der entsprechenden Schnittstelle stammt der Teilzahlungsbetrag aus dem Journal. Unbekannte Beträge aus Altdaten erfordern einen Abgleich. Rechnungsvorlagen verwenden unabhängig von der aktuellen Besucherwährung die gespeicherte Bestellwährung. Bei unbezahlten Bestellungen sind ein gespeicherter Zahlungslink, ein CSRF-geschütztes POST-Formular zur Vorbereitung der Zahlung oder Anweisungen zulässig. Während der Anzeige sind das Anlegen von Zahlungen, API-Abfragen, die Verarbeitung von Callbacks, Weiterleitungen und Änderungen am Zahlungsstand untersagt.

Eigene Gateways verwenden `PaymentView::order()` und `PaymentView::data()`. Prüfen Sie den Zugriff im Controller **vor** der Ausgabe von Nummer, Positionen oder Kontaktdaten. `payButton()` schützt keine anderen Seitenbereiche. Zahlungsdaten, Zahlungslinks und CSRF-Token dürfen nicht in gemeinsame Caches gelangen.

## Offener Zahlbetrag und geschlossene Bestellungen

`PaymentFlow::summary()` trennt den Zahlungsverlauf von den Regeln für den Einzug.

- `outstandingMinor()` entspricht dem Bestellbetrag abzüglich der um Erstattungen bereinigten Zahlungseingänge. Erstattungen können diesen Saldo auch nach Abschluss erhöhen.
- `collectibleMinor()` ist bei stornierten, zurückgegebenen, als „Gelöscht“ markierten oder per Soft Delete gelöschten Bestellungen null. Bei allen anderen Statuswerten einschließlich „Abgeschlossen“ gilt der tatsächliche Restbetrag.
- `receivableMinor()` zieht zusätzlich autorisierte und ausstehende Zahlungen aller Methoden ab. Der Manager verwendet diesen Betrag als Vorgabe, der Server als Obergrenze.

Bei gesperrtem Einzug sind neue Zahlungseingänge, Abbuchungen, Zahlungslinks, automatische Offline-Buchungen und Pfandgutschriften als Zahlung ausgeschlossen. Erstattungen und die Aufhebung von Autorisierungen bleiben im Rahmen der Rechte und Limits möglich. Eine Abbuchung darf weder den autorisierten noch den einziehbaren Betrag überschreiten. Anbieter ohne Teilabbuchung dürfen eine höhere Autorisierung nicht abbuchen.

Nach vollständiger Erstattung einer stornierten Bestellung bleibt der Status „Erstattet“ und der einziehbare Betrag ist null. Bei aktiven Bestellungen lässt sich ein teilweise erstatteter Betrag ausdrücklich über den Manager neu erfassen. Bei Überzahlung ist nichts fällig. Eine Wiedereröffnung ermöglicht den Einzug auf Grundlage des tatsächlichen Saldos, ohne den Zahlungsverlauf zu ändern. Automatische Buchungen und Zahlungslinks ziehen erstattete Beträge nicht automatisch erneut ein. Die Zusammenfassung mehrerer Zahlungsmethoden wählt keine Zugangsdaten des Anbieters aus und ändert die Zuordnung von Erstattungen nicht.

Vor einer neuen Buchung oder Abbuchung lädt der Server die Bestellung mit Zeilensperre neu. Wiederholte Anfragen können das gespeicherte Ergebnis zurückgeben. Nach der Schließung darf der Abgleich eine frühere bestätigte Abbuchung erfassen. Eine leere Anbieterantwort erlaubt keinen erneuten Einzug. Späte Rückmeldungen werden verbucht, öffnen den Einzug aber nicht wieder.
