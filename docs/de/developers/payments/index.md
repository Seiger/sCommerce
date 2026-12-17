---
id: payments
title: Zahlungen
sidebar_position: 13
---

# Erstellen von benutzerdefinierten Zahlungsmethoden

Für konfigurierte Kontobindungen, gemischte Zahlungen, Reservierungsmöglichkeiten und die nur PHP externe Rückerstattung API, siehe [Erstattungsverträge](refunds.md).

Dieser Leitfaden erklärt, wie man kundenspezifische Integrationen der Zahlungsmethode in sCommerce erstellt. Sie lernen, wie Sie die Basis-Zahlungsfunktionalität erweitern, um mit jedem Payment-Gateway zu integrieren oder kundenspezifische Zahlungslogik zu implementieren.

## Überblick

sCommerce bietet eine flexible Zahlungsarchitektur, die es Ihnen ermöglicht:

- Integration mit externen Zahlungs-Gateways (Stripe, PayPal, LiqPay, etc.)
- Implementierung der benutzerdefinierten Zahlungslogik
- Zahlungsanmeldeinformationen und Einstellungen über das Admin-Panel konfigurieren
- Unterstützung mehrerer Zahlungsmodi (Test/Produktion)
- Abwicklung der Zahlungsvalidierung und -verarbeitung
- Benutzerdefinierte Zahlung Schaltflächen und Formulare Render

## Architektur der Zahlungsweise

### Kernkomponenten

1. **`PaymentMethodInterface`** - Definiert die erforderlichen Methoden für alle Zahlungsintegrationen
2. **`BasePaymentMethod`** - Abstract Basisklasse bietet gemeinsame Funktionalität
3. **`sPaymentMethod`** - Datenbankmodell zur Speicherung der Zahlungskonfiguration
4. **`sCheckout`** - Service zur Registrierung und Verwendung von Zahlungsmethoden

### Lebenszyklus einer Zahlungsmethode

```
Registration → Configuration → Validation → Processing → Completion
```

## Erstellen einer Zahlungsmethode

### Schritt 1: Erstellen Sie die Zahlungsart Klasse

Alle Zahlungsmethoden müssen `BasePaymentMethod` erweitern und `PaymentMethodInterface` implementieren.

**Beispiel: Einfache Barzahlung**

```php
<?php namespace Seiger\sCommerce\Payment;

use Seiger\sCommerce\Payment\BasePaymentMethod;

/**
 * Cash Payment Method
 *
 * A simple payment method for cash payments (e.g., cash on delivery)
 */
class CashPayment extends BasePaymentMethod
{
    /**
     * Get the unique name of the payment method.
     *
     * This is used as the identifier in the system.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'cash';
    }

    /**
     * Get the admin display type for the payment method.
     *
     * This is shown in the admin panel payment methods list.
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
     * Validate the payment data.
     *
     * Return true if the payment data is valid.
     *
     * @param array $data
     * @return bool|array
     */
    public function validatePayment(array $data): bool
    {
        return true; // No validation needed for cash
    }

    /**
     * Define credentials fields for admin panel.
     *
     * Return an empty array if no credentials are needed.
     *
     * @return array
     */
    public function defineCredentials(): array
    {
        return [];
    }

    /**
     * Define settings fields for admin panel.
     *
     * These fields will be displayed in the payment method configuration.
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
     * Render payment button HTML.
     *
     * Return HTML for the payment button that will be displayed on the frontend.
     *
     * @param int|string|array $data Order ID, order key, or order data array
     * @return string
     */
    public function payButton(int|string|array $data): string
    {
        return ''; // No button needed for cash payment
    }

    /**
     * Process the payment.
     *
     * This method is called when the payment is being processed.
     * Return true for success, false for failure, or an array with additional data (e.g. redirect URL).
     *
     * @param array $data
     * @return bool
     */
    public function processPayment(array $data): bool|array
    {
        return true; // Bestellung annehmen. Den Zahlungseingang separat erfassen.
    }
}
```

### Schritt 2: Erweiterte Zahlungsmethode mit Gateway Integration

**Beispiel: Stripe Payment Integration**

```php
<?php namespace YourNamespace\Payment;

use Seiger\sCommerce\Payment\BasePaymentMethod;


/**
 * Stripe Payment Gateway Integration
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
     * Define credentials that will be stored securely.
     * These are typically API keys and secrets.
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
     * Define payment method settings.
     * These are configurable options for the payment method.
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
                        'placeholder' => 'My Shop Purchase',
                    ],
                ],
            ],
        ];
    }

    /**
     * Define available modes for this payment method.
     * Common modes are 'test' and 'production'.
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

## Referenz der Zahlungsart-Schnittstelle

### Erforderliche Methoden

#### `getName(): string`

Gibt die eindeutige Kennung für die Zahlungsmethode zurück.

```php
public function getName(): string
{
    return 'stripe'; // Must be unique
}
```

#### `getType(): string`

Gibt den Namen der Anzeige des Admin-Panels zurück.

```php
public function getType(): string
{
    return "<b>Stripe</b> (stripe)";
}
```

#### `getIdentifier(): string`

Gibt kombinierten Namen und Identifier zurück (automatisch von `BasePaymentMethod` bearbeitet).

#### `validatePayment(array $data): bool`

Validierung der Zahlungsdaten vor der Verarbeitung.

```php
public function validatePayment(array $data): bool
{
    return !empty($data['order']);
}
```

#### `processPayment(array $data): array|bool`

Verarbeitet die Zahlung. Gibt `true`/`false` oder ein Array mit Details zurück.

Seit 1.4.0 trägt `$data['checkout_context']` den vertrauenswürdigen Checkout-Kontext der Bestellung, vom Checkout und von Paylinks, die `order` senden. Verwenden Sie Sandbox-Anmeldeinformationen, wenn seine `environment` `test` ist und Live-Anmeldeinformationen anders; entscheiden Sie nie vom aktuellen Benutzer oder von Anfragedaten. Siehe [Vertrauenswürdiger Bestellkontext](../events.md#vertrauenswürdiger-bestellkontext).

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

Render nur für eine autorisierte gespeicherte Bestellung. Ein Blickhinweis ist keine Gästeautorisierung; siehe die Zahlungs-Ansichtsrichtlinie unten.

```php
public function payButton(int|string|array $data): string
{
    $order = \Seiger\sCommerce\Payment\PaymentView::order($data, $this->getIdentifier());
    if (!$order || ($stored = \Seiger\sCommerce\Payment\PaymentView::data($order, $this)) === null) {
        return '';
    }
    // This view must not call the provider or mutate the order.
    return view('payment.instructions', ['order' => $stored])->render();
}
```

#### `defineCredentials(): array`

Definiert Anmeldefelder (API-Schlüssel, Geheimnisse) für die Admin-Konfiguration.

```php
public function defineCredentials(): array
{
    return [
        'api_keys' => [
            'label' => 'API Keys',
            'fields' => [
                'api_key' => [
                    'type' => 'password',
                    'label' => 'API Key',
                    'name' => 'api_key',
                    'value' => $this->credentials['api_key'] ?? '',
                ],
            ],
        ],
    ];
}
```

Wenn der Manager die Methode speichert, ruft sCommerce `prepareCredentials(array $data): string` auf und speichert die zurückgegebene JSON. `BasePaymentMethod` implementiert es bereits und hält nur die in `defineCredentials()` deklarierten Felder. Eine Klasse, die `BasePaymentMethod` nicht erweitert, muss diese Methode ebenfalls bereitstellen, obwohl `PaymentMethodInterface` sie nicht in 1.x deklariert.

Beglaubigungen werden in `s_payment_methods.credentials` gespeichert. Seit 1.3.15 benennt die Migration `2026_10_20_000001_rename_payment_method_credentials_column` die Legacy-Spalte, deren erster Buchstabe kyrillische U+0441 war. Lesen und Schreiben von Anmeldeinformationen durch das Modell mit `sPaymentMethod::CREDENTIALS`; das Modell zeigt beide Rechtschreibungen auf die vorhandene Spalte vor und nach der Migration. Bereiten Sie den aktualisierten Code vor dem Ausführen der Migration. Direkter SQL und alter Code, der das Modell umgeht, müssen nach der Migration den neuen Spaltennamen verwenden. Wenn beide Spalten bereits vorhanden sind, kopiert die Migration Werte nur in leere `credentials` Felder. Wenn die beiden Spalten unterschiedliche Werte enthalten, behält sie die Legacy-Spalte und protokolliert die betroffenen Zahlungsmethode-IDs, so dass Sie diese manuell lösen können.

#### `defineSettings(): array`

Definiert die Einstellungsfelder für die Admin-Konfiguration.

```php
public function defineSettings(): array
{
    return [
        'options' => [
            'label' => 'Options',
            'fields' => [
                'auto_capture' => [
                    'type' => 'checkbox',
                    'label' => 'Auto Capture',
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
        'test' => 'Test Mode',
        'production' => 'Production Mode',
    ];
}
```

## Feldtypen für die Konfiguration

### Textfeld

```php
[
    'type' => 'text',
    'label' => 'Label',
    'name' => 'field_name',
    'value' => $this->settings['field_name'] ?? '',
    'placeholder' => 'Enter value',
]
```

### Passwortfeld

```php
[
    'type' => 'password',
    'label' => 'API Secret',
    'name' => 'api_secret',
    'value' => $this->credentials['api_secret'] ?? '',
]
```

### Textfeld

```php
[
    'type' => 'textarea',
    'label' => 'Description',
    'name' => 'description',
    'value' => $this->settings['description'] ?? '',
    'rows' => 5,
]
```

### Kontrollkästchen

```php
[
    'type' => 'checkbox',
    'label' => 'Enable Feature',
    'name' => 'feature_enabled',
    'value' => $this->settings['feature_enabled'] ?? 0,
]
```

### Feld auswählen

```php
[
    'type' => 'select',
    'label' => 'Choose Option',
    'name' => 'option',
    'value' => $this->settings['option'] ?? 'default',
    'options' => [
        'option1' => 'Option 1',
        'option2' => 'Option 2',
    ],
]
```

### Multiselect-Feld

Die ausgewählten Werte werden als Liste gespeichert. Beenden Sie die `name` mit `[]`:

```php
[
    'type' => 'multiselect',
    'label' => 'Order statuses',
    'name' => 'statuses[]',
    'value' => $this->getSettings()['statuses'] ?? [],
    'options' => \Seiger\sCommerce\Models\sOrder::listOrderStatuses(),
]
```

## Zahlungen erfassen (Journal-API)

Jede Zahlung einer Bestellung ist eine Zeile im Zahlungsbuch (`s_order_payments`). `s_orders.payment_status` ist vom Buch abgeleitet: Schreib es nie direkt. Mit `Seiger\sCommerce\Payment\PaymentFlow` die Zahlungsergebnisse aufzeichnen:

```php
use Seiger\sCommerce\Payment\LedgerEntry;
use Seiger\sCommerce\Payment\PaymentFlow;

$flow = new PaymentFlow();

// Generic form: one call per money movement and status update.
$result = $flow->record($order, new LedgerEntry(
    kind: 'final',               // deposit | final | manual | refund
    status: 'captured',          // see the status table below
    amount: 49.90,               // positive; for refunds the amount returned
    currency: 'EUR',             // must equal $order->currency
    provider: 'mypsp-live',      // namespace of the PSP account and environment
    providerRef: 'pay_123',      // PSP id of this payment, refund or charge
    metadata: ['event_id' => 'evt_456'],
));

// Shortcuts.
$flow->recordAuthorized($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordCaptured($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordFailed($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordCanceled($order, 'mypsp-live', 'pay_123');
$flow->recordRefunded($order, 10.00, 'EUR', 'mypsp-live', 're_789', 'pay_123');
$flow->recordDisputed($order, 'mypsp-live', 'pay_123');

$summary = $flow->summary($order); // totals in minor units, projected payment status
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

Zeilen sind durch `(provider, providerRef)` gekennzeichnet. Ein Anruf mit dem gleichen Paar ist sicher:

- der gleiche Status ändert nichts und sendet kein Ereignis;
- eine zulässige Statusänderung aktualisiert die bestehende Zeile;
- eine nicht zulässige Änderung (z. B. eine späte `failed` nach `captured`) wird ignoriert und als Warnung protokolliert;
- das gleiche Paar mit einer anderen Bestellung, Art, Betrag, Währung oder Erstattung Mutter-Würfe `LedgerConflictException`;
- eine andere Währung als die Orderwährung wirft `InvalidArgumentException`.

| Von → nach | `authorized` | `captured` | `failed`, `rejected`, `expired`, `canceled` | `refunded`, `partially_refunded` | `disputed` |
|---|---|---|---|---|---|
| `pending` | ja | ja | ja | nur Erstattungen | nein |
| `authorized` | – | ja | ja | nein | nein |
| `captured` | nein | – | nein | nur im Managerformular | ja |
| `disputed` | nein | ja (Streitfall gewonnen) | nein | ja (Streitfall verloren) | – |
| `failed`, `rejected`, `expired`, `canceled` | nein | ja (verspäteter Erfolg) | – | nein | nein |

Die Rückerstattungsreihen beginnen als `pending` oder `refunded` und werden nie zu `authorized` oder `captured`. `recordCanceled()` und `recordDisputed()` ändern eine bestehende Zeile; für eine unbekannte Referenz werfen sie `OutOfBoundsException`, also geben Sie einen wiederholbaren Fehler an den Anbieter zurück.

Ohne `providerRef` fügt jeder Anruf eine neue Zeile ein. Verwenden Sie das nur für manuelle Einträge.

### Auswahl von `provider` und `providerRef`

- `provider` ist ein Kleinbuchstabe mit bis zu 32 Zeichen (`a-z`, `0-9`, `_ . : -`). Verwenden Sie einen Schlüssel pro PSP-Konto und Umgebung, z.B. `mypsp-live` und `mypsp-test`, so dass identische IDs im Test und live nie kollidieren.
- `providerRef` ist die PSP-ID der Geldbewegung: Zahlungsabsicht, Zahlungsaufforderung oder Transaktions-ID oder die Erstattungs-ID. Wiederverwendung für jedes Status-Update dieser Zahlung. Verwenden Sie die Webhook Event-ID nicht: eine Zahlung erhält mehrere Ereignisse. Event-IDs in `metadata` aufbewahren, wenn Sie sie benötigen.
- Für eine Rückerstattung, geben Sie die ursprüngliche Zahlung `providerRef` als `parentProviderRef`. Sie muss zur gleichen Bestellung, Währung und Anbieter gehören.

### Metadaten

`metadata` wird als JSON-Objekt von höchstens 64 KB gespeichert. Der `_ledger`-Schlüssel ist reserviert: sCommerce speichert das Rückerstattungs-Eltern, den Event-Scope-Kontext (Quelle, Schauspieler, Korrelation, Schadensursache, Integrations-Actor) und die Statushistorie dort. Bestehende Schlüssel werden beibehalten, wenn sich ein Status ändert.

Setzen Sie `environment` (`live` oder `test`) auf die Umgebung des PSP-Events. Wenn es vorhanden ist und sich von der Bestellung [Checkout-Umgebung](../events.md#vertrauenswürdiger-bestellkontext) unterscheidet, wirft `record()` `InvalidArgumentException`, so dass eine Testzahlung nie einen Live-Auftrag bezahlt markiert.

### Zahlungsstatus des Auftrags

Nach jeder Änderung berechnet sCommerce `payment_status` aus den Zeilen in der Bestellwährung neu und speichert die Bestellung über das Modell, so dass `sCommerce.OrderPaymentStatusChanged` gesendet wird:

- erfasste Geldzählreihen in den Zeilen `captured`, `disputed`, `refunded` und `partially_refunded`;
- zurückgezahlte Geldbeträge `refund`-Zeilen und alte `refunded`-Zahlungsreihen;
- jede umstrittene Zahlung macht den Auftrag `disputed`;
- Zeilen in einer anderen Währung werden ignoriert und einmal protokolliert.

Eine Zahlung, die ein Manager als teilweise zurückerstattet markiert, ohne einen registrierten Betrag zurückerstattet, zeigt die Bestellung als teilweise zurückerstattet, ändert aber nicht die Summen.

Wenn sich die Bestellkosten nach der Zahlung ändern (ein Manager bearbeitet die Produkte, einen Zuschlag, einen gewogenen Artikel), wird der Status neu berechnet, sobald die Änderung vorgenommen wurde: ein höherer Preis macht eine bezahlte Bestellung *teilweise bezahlt*, und ein niedrigerer Preis lässt es *bezahlt* mit einer Überzahlung, die das **Zahlungen**-Panel zeigt. Die Bearbeitung der Produkte im Manager hält die Lieferkosten und jede andere Menge Checkout auf die Produkte hinzugefügt. Das Bestellformular akzeptiert nicht mehr *Teilweise bezahlt* als Statuswahl: der Betrag wird stattdessen mit **Rechnungsabschluß** erfasst (siehe unten).

Das Buch sendet `sCommerce.PaymentRecorded` und `sCommerce.PaymentStatusChanged` (siehe [Ereignisse](../events.md)).

## Webhooks

### Callback-URL

sCommerce erhält Provider-Callbacks auf einer integrierten Route:

```php
route('payment.callback', ['method' => 'mypsp']);                                  // /payment-callback/mypsp
route('payment.callback.identified', ['method' => 'mypsp', 'identifier' => 'eu']); // /payment-callback/mypsp/eu
```

Verwenden Sie den identifizierten URL, wenn die gleiche Zahlungsklasse mehrmals mit unterschiedlichen Identifikatoren konfiguriert ist, zum Beispiel für zwei Konten. Das URL erreicht nur die Zeile mit diesem Identifier. Innerhalb einer Methode gibt `sCommerce::paymentCallbackUrl($this)` den richtigen URL zurück, um ihn in seinen Einstellungen anzuzeigen oder an den Anbieter zu senden. Die Routen haben keine CSRF Kontrolle, so dass die Methode jede Anfrage selbst authentifizieren muss.

Behinderte Methoden erhalten immer noch Rückrufe, weil Anbieter weiterhin Erstattungs- und Streitbenachrichtigungen für frühere Zahlungen senden.

### Durchführung `WebhookPaymentMethodInterface`

Umsetzung von `Seiger\sCommerce\Interfaces\WebhookPaymentMethodInterface`:

- `matchesWebhook(Request $request): bool` wird verwendet, wenn der URL die Methode nicht nennt. Halten Sie es billig und frei von Nebenwirkungen.
- `handleWebhook(Request $request): Response` überprüft die Anfrage, zeichnet das Ergebnis in der Liste auf und gibt die Antwort zurück, die der Anbieter erwartet.

Der Handler läuft in einem Event-Scope mit Source `payment_callback`. Dieses komplette Beispiel behandelt einen Anbieter, der die JSON Karosserie mit HMAC-SHA256 signiert:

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
        // Create the payment at the provider here and pass $data['identifier'] as order_key metadata.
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
                'label' => 'Keys',
                'fields' => [
                    'webhook_secret' => [
                        'type' => 'password',
                        'label' => 'Webhook secret',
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

        // The order key is the random identifier sCommerce issues for payment providers.
        $order = sOrder::query()->where('identifier', (string)($event['order_key'] ?? ''))->first();
        if (!$order) {
            return response('UNKNOWN ORDER', 200); // A retry cannot help.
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
            // Permanent: log for manual review and stop the provider from retrying.
            Log::channel('scommerce')->error('Example PSP webhook rejected', ['event_id' => $metadata['event_id'], 'error' => $e->getMessage()]);
            return response('REJECTED', 200);
        } catch (\OutOfBoundsException) {
            // The payment is not recorded yet: ask the provider to retry later.
            return response('RETRY', 503);
        }

        return response('OK', 200);
    }
}
```

### Idempotenz und Wiederholungen

Anbieter versuchen Rückrufe und können sie aus der Bestellung zu liefern. Weil `record()` von `(provider, providerRef)` idempotent ist, ändert sich ein wiederholter Rückruf nichts. Gibt eine 2xx-Antwort für Duplikate und für Anfragen zurück, die ein Retry nicht beheben kann. Gibt eine 5xx-Antwort nur für temporäre Probleme zurück; der Dispatcher gibt `500 CALLBACK ERROR` zurück, wenn der Handler wirft.

Schreiben Sie niemals `s_orders.payment_status` oder andere Bestellspalten aus einem Webhook: notieren Sie die Zahlung und lassen Sie sCommerce den Bestellstatus ableiten.

### Ältere Ereignishandler

Klassen, die `handleWebhook()` ohne Parameter definieren, oder die Matcher `canHandleWebhook()`, `matchWebhook()` oder `webhookMatches()`, arbeiten weiter. sCommerce protokolliert eine Deprekationsmeldung einmal pro Anfrage. Die integrierte Erkennung von Stripe, WayForPay und Portmone Signaturen bleibt aktiviert, während die `basic.legacy_webhook_signatures` Einstellung `1` ist (die Standardeinstellung in 1.x); sie wird in 2.0 entfernt.

### Ergebnis abhören

Verwenden Sie `sCommerce.PaymentRecorded`, `sCommerce.PaymentStatusChanged` und `sCommerce.OrderPaymentStatusChanged`, um auf Zahlungen zu reagieren (siehe [Ereignisse](../events.md)).

## Zahlungsvorgänge des Verwalters

Seit 1.4.0 zeigt der Bereich **Zahlungen** in der Bestellansicht die Buchungen der Bestellung. Über optionale Schnittstellen können Zahlungsmethoden die Aktionen **Einziehen**, **Erstatten** und **Stornieren** anbieten. Implementieren Sie nur Funktionen, die Ihr Anbieter unterstützt.

| Schnittstelle | Verfahren | Taste angezeigt für |
|---|---|---|
| `CapturablePaymentMethodInterface` | `capture(sOrder, sOrderPayment, ?float $amount, string $idempotencyKey)` | `authorized` Zeilen; `$amount` ist `null` für die volle Autorisierung |
| `RefundablePaymentMethodInterface` | `refund(sOrder, sOrderPayment, float $amount, string $reason, string $idempotencyKey)` | `captured` Zeilen mit Geld übrig, um zurückzuzahlen |
| `CancelablePaymentMethodInterface` | `cancel(sOrder, sOrderPayment, string $reason, string $idempotencyKey)` | Zeilen `pending` und `authorized` |

Die Schnittstellen sind in `Seiger\sCommerce\Interfaces` und erweitern `PaymentMethodInterface`. Jede Methode gibt einen `Seiger\sCommerce\Payment\PaymentOperationResult` zurück:

```php
new PaymentOperationResult(
    outcome: 'succeeded',      // succeeded | pending | failed
    providerRef: 're_789',     // provider id of the refund or capture
    message: '',               // safe to show to a manager
    metadata: [],              // stored with the ledger row
);
```

Eine Schaltfläche erscheint nur, wenn die Methode die Schnittstelle implementiert, die Zeile berechtigt ist und der Manager `exec_module` plus die Berechtigung `scommerce_payment_capture`, `scommerce_payment_refund` oder `scommerce_payment_cancel` hat. Eine Migration schafft diese Berechtigungen und gewährt sie der Administratorrolle. Reihen von Methoden ohne Schnittstellen werden schreibgeschützt angezeigt.

```php
use Seiger\sCommerce\Interfaces\RefundablePaymentMethodInterface;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Models\sOrderPayment;
use Seiger\sCommerce\Payment\BasePaymentMethod;
use Seiger\sCommerce\Payment\PaymentOperationResult;

class MyPspPayment extends BasePaymentMethod implements RefundablePaymentMethodInterface
{
    // getName(), processPayment() and the other methods are omitted.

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
        ], ['idempotency_key' => $idempotencyKey]); // Same key, same refund at the provider.

        return match ($response->status) {
            'succeeded' => new PaymentOperationResult('succeeded', $response->id),
            'pending' => new PaymentOperationResult('pending', $response->id),
            default => new PaymentOperationResult('failed', $response->id, 'The provider declined the refund.'),
        };
    }
}
```

Wie sCommerce eine Operation durchführt:

1. Es überprüft die Manager-Sitzung, CSRF Token, Berechtigungen und ein Formular nicht an den Auftrag gebunden, Zahlung und Aktion.
2. Unter der Bestellsperre prüft sCommerce die Buchung und reserviert den Betrag. Das Erstattungslimit entspricht dem eingezogenen Betrag abzüglich verbuchter, ausstehender und laufender Erstattungen. Der Vorgang wird in `s_payment_operations` mit dem Schlüssel `{action}/{orderId}/{paymentId}/{nonce}` gespeichert, der auch als `$idempotencyKey` dient. Vor dem Anbieteraufruf wird die Datenbanksperre aufgehoben.
3. Es zeichnet das Ergebnis über `PaymentFlow` auf:
   - Erstattung `succeeded`: eine `refund`-Zeile mit dem Status `refunded`, `providerRef` = die zurückgegebene Erstattung id und `parentProviderRef` = die ursprüngliche Zahlung. Eine erfolgreiche Erstattung muss seinen Anbieter id zurückgeben;
   - Rückerstattung `pending`: eine `refund`-Zeile mit dem Status `pending`; Ihr Webhook zeichnet später `refunded` (oder `failed`) mit dem gleichen `providerRef` auf. Ohne `providerRef` bleibt der Betrag im Betrieb reserviert;
   - `succeeded` erfassen: die gleiche Zeile wird `captured`. Nach einer teilweisen Einziehung wird sein Betrag zum eingefangenen Betrag und der genehmigte Betrag wird in `metadata._ledger.authorized_amount` gehalten;
   - `succeeded` streichen: die Zeile wird zu `canceled`;
   - eine `pending`-Erfassung oder -Annullierung und jedes `failed`-Ergebnis ändert keine Zeile.
4. Das Senden des gleichen Formulars gibt den gespeicherten Vorgang wieder zurück und ruft den Anbieter nicht an. Das gleiche Nichts mit einem anderen Betrag oder Grund wird als Konflikt abgelehnt.

Löst der Anbieteraufruf etwa wegen einer Zeitüberschreitung nach dem Versand eine Ausnahme aus, erhält der Vorgang den Status `unknown`. sCommerce hält den Betrag reserviert und wiederholt den Aufruf erst nach Klärung. Implementieren Sie `PaymentOperationLookupInterface::findPaymentOperation(PaymentOperationRequest $request)` zur Abfrage über den Idempotenzschlüssel. Geben Sie das Ergebnis zurück oder `null`, wenn der Anbieter die Anfrage nachweislich nicht erhalten hat. Nur dann wird sie mit demselben Schlüssel erneut gesendet. Der ausgeblendete sTask-Prozess **Zahlungsabgleich** prüft alle 15 Minuten unbekannte Vorgänge und schließt ausstehende anhand der Buchungen ab.

Eine Methode, die bereits über einen eigenen dauerhaften Betriebsspeicher verfügt (z.B. ein finanzielles Integrationspaket), implementiert stattdessen `DelegatedPaymentOperationsInterface`. sCommerce überprüft dann die Managerwachen und übergibt eine `PaymentOperationRequest` bis `runPaymentOperation()`, ohne einen zweiten Betrieb zu erstellen. Die Umsetzung muss durch `idempotencyKey` deduplizieren, den Betrag reservieren, unsichere Ergebnisse zurückgewinnen und bestätigte Geld Fakten durch `PaymentFlow` selbst aufzeichnen. `supportsPaymentOperation($action)` sagt, welche Tasten angezeigt werden sollen.

### Teilabbuchung bei Wiegeware

Für Waren, deren Endpreis erst nach dem Wiegen bekannt ist, ermächtigen Sie eine Schätzung an der Kasse und erfassen den tatsächlichen Betrag. Wenn `supportsPartialCapture()` `true` zurückgibt, erhält die **Erfassung**-Taste ein Betragsfeld, das mit der Autorisierung vorgefüllt ist, die auf dem aktuellen Kontostand fällig ist. Der Betrag muss positiv sein und nicht über der Autorisierung; `capture()` erhält ihn dann als `$amount`, und der Anbieter gibt den Rest der Autorisierung frei. Methoden, die `false` zurückgeben, erfassen nur die volle Autorisierung. Wenn die gewogenen Kosten höher sind als die Autorisierung, erfassen Sie die Autorisierung und sammeln den Rest mit einem Zahlungslink (siehe [Zahlungspläne](#zahlungspläne-anzahlung-und-restzahlung)).

Eine Erfassung, die zuerst vom Webhook des Anbieters gemeldet wird, wird auf dieselbe Weise aufgezeichnet: `PaymentFlow::record()` mit dem Status `captured`, der Autorisierung `providerRef` und einem niedrigeren Betrag verwandelt die `authorized`-Zeile in eine partielle Erfassung. Eine spätere Wiedergabe der ursprünglichen Autorisierung wird ignoriert.

### Gemessene Waren: Genehmigungshöchstmenge und tatsächliche Mengen

Waren, die nach Länge oder Gewicht verkauft werden, können innerhalb der Toleranz der Linie geschnitten oder über dem bestellten Betrag gewogen werden (siehe [Messbare Mengen](../measured-quantities.md#tatsächliche-mengen)). `sOrder::authorizationCeiling()` gibt die Bestellkosten plus, für jede gemessene Linie mit einer Toleranz, die Zeile insgesamt mal die Toleranz, gerundet halb bis zu Cent. Eine Methode, die später erlaubt und fängt kann bis zu dieser Obergrenze genehmigen; dies ist Opt-in, und bestehende Methoden halten ihre Beträge. Wenn eine tatsächliche Menge die Kosten ändert, erfassen Sie den neuen Betrag, sammeln Sie die Differenz mit dem letzten Posten des Zahlungsplans oder erstatten Sie eine Überzahlung.

### Aufzeichnung von Offline-Zahlungen

Bargeld und Überweisungen erfasst der Mitarbeiter selbst. Bei Offline-Methoden, die `OfflineSettlementPaymentMethodInterface` implementieren, etwa **Barzahlung** und **Banküberweisung**, stehen zwei Aktionen zur Verfügung.

- **Zahlung erfassen** verbucht den erhaltenen Betrag bis zur Höhe des offenen Saldos mit optionaler Belegnummer oder Notiz als `captured`. `provider` ist der Methodenname. Passt der Betrag in die offene Anzahlung, gilt `deposit`, sonst `final`.
- **Rückzahlung erfassen** verbucht den zurückgezahlten Betrag, etwa nach einer Preissenkung oder geringerem Gewicht, höchstens bis zum Zahlungseingang über diese Methode. Der Eintrag erhält den Typ `refund` und den Status `refunded`.

Beide Aktionen erfordern `scommerce_payment_record`. Die Buchungsreferenz wird aus der Formular-Nonce abgeleitet. Eine erneute Übermittlung erzeugt keine weitere Buchung. Ein geänderter Betrag wird abgelehnt. Die automatische Verbuchung erfasst danach nur den offenen Rest.

`sCommerce::supportsIntegration('payment-capabilities')` meldet Unterstützung.

## Zahlungspläne (Anzahlung und Restzahlung)

Standardmäßig werden die gesamten Bestellkosten auf einmal berechnet. Ein Listener von `sCommerce.ResolvePaymentSchedule` kann es in Raten teilen, wenn die Bestellung aufgegeben wird (Checkout und schnelle Bestellung), bevor die Bestellung zuerst gespeichert wird:

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolvePaymentSchedule', function (array $payload) {
    $order = $payload['order']; // unsaved sOrder
    if (!str_starts_with((string)($order->products[0]['sku'] ?? ''), 'SRV-')) {
        return;
    }

    $deposit = round($order->cost * 0.3, 2);
    $payload['schedule'] = [
        ['kind' => 'deposit', 'amount' => $deposit, 'due' => 'checkout', 'label' => 'Booking deposit'],
        ['kind' => 'final', 'amount' => round($order->cost - $deposit, 2), 'due' => 'on_status:8'],
    ];
});
```

| Schlüssel | Werte |
|---|---|
| `kind` | `deposit` oder `final`; wiederholte Arten sind zulässig |
| `amount` | positiv; alle Beträge müssen zu den Bestellkosten addieren (0.01 Toleranz) |
| `due` | `checkout`: bei der Bestellung belastet; `manual`: jederzeit per Zahlungslink zahlbar; `on_status:<int>`: zahlbar, sobald die Bestellung diesen Status erreicht hat |
| `label` | optionaler Text für Manager und E-Mails |

sCommerce validiert den Zeitplan und speichert ihn in `payment_info.schedule` mit stabilen Item-IDs. Ein ungültiger Zeitplan scheitert an der Kasse, bevor die Bestellung gespeichert oder belastet wird; es fällt nie zurück auf die volle Kosten.

Der aufgeladene Betrag wird immer auf dem Server berechnet und als `payment_request` an `processPayment()` und `payButton()` übergeben:

```php
[
    'kind' => 'deposit',
    'amount' => 30.0,
    'currency' => 'EUR',
    'orderIdentifier' => 'kq3...',   // s_orders.identifier
    'scheduleItem' => '1',
    'key' => 'installment/15/1/3000', // stable per order, item and amount
]
```

- Bei der Kasse wird nur eine Rate fällig `checkout` angefordert. Wenn die erste offene Rate später fällig ist, wird `processPayment()` nicht aufgerufen.
- `sCheckout::payOrder()` erfordert die gespeicherte `order`-Kennung und ihre autorisierte Eigentümer-/Gastfähigkeit. Es baut Provider-Daten aus der Speicherung; Client-Finanzfelder werden verworfen. Siehe [Aktionen mit gespeicherten Aufträgen](../api.md#erneute-zahlung-für-eine-gespeicherte-bestellung).
- `sCommerce::payButton()` lädt und genehmigt alle Lookup-Formen, berechnet dann die fälligen Daten aus dem Buch. Bezahlte/versagte Aufträge erzeugen keine Aktion; Array-Gesamtsummen und Zahlungsanfragen werden ignoriert.
- Eingegangene, autorisierte und ausstehende Zahlungen werden den Raten der Reihe nach zugeordnet. Bei einer teilweise bezahlten Rate wird nur der Rest angefordert. Erstattungen öffnen eine Rate nicht erneut. Ein erneuter Einzug erfordert eine neue ausdrückliche Anforderung.
- Die letzte Rate absorbiert Kostenänderungen, die nach dem Checkout vorgenommen werden: es ist die aktuelle Bestellkosten abzüglich der früheren Raten. Ein Zuschlag erhöht ihn, eine niedrigere wog Kosten senkt ihn, und frühere Raten bleiben wie vereinbart. Das Panel zeigt den angepassten Betrag an.
- Für Methoden, die `InstallmentPaymentMethodInterface` implementieren, berechnet `payOrder()` die nächste fällige Ratenzahlung oder den exakten unbezahlten Rest aus dem Buch. Vollkostenmethoden können nicht gegen erhaltene/behaltene Mittel eingezogen werden; unbekannte Altteilbeträge erfordern eine Abgleichung. `payButton()`-Verhalten wird separat dokumentiert.

Die Zahlungsmethoden müssen erklären, dass sie `payment_request.amount` durch die Einführung des Markers `InstallmentPaymentMethodInterface` berechnen und jede Zahlung mit der beantragten `kind` aufzeichnen. Checkout und Pay Links verweigern eine geplante Bestellung für andere Methoden. Offline-Methoden (Bargeld, Bankrechnung) akzeptieren Zeitpläne.

`PaymentFlow::summary($order)` gibt die Summen zurück, `outstandingMinor()` (der fällige Restbetrag), `overpaidMinor()` und `nextInstallment`; `PaymentSchedule::nextPayment($order, $summary)` gibt die nächste Zahlung mit oder ohne Zeitplan zurück. `sCommerce::supportsIntegration('payment-schedule')` meldet Unterstützung.

## Offline-Abrechnung

Bei Lieferung und Banküberweisungen können die Zahlungen automatisch verbucht werden, wenn die Bestellung einen Status erreicht. Wählen Sie in den Einstellungen der **Bargeld**- oder **Zahlung per Überweisung**-Methode Statuswerte in **Auf Bestellung bezahlte Marke** aus, z.B. *Delivered*. Die Einstellung ist standardmäßig leer (aus).

Erreicht die Bestellung mit dieser Zahlungsart einen ausgewählten Status, verbucht sCommerce den offenen Betrag als eine einzige Zahlung vom Typ `final`.

- `provider` ist der Name der Methode (`cash`, `bank_invoice`) und `providerRef` ist `settle/{orderId}/{status}`, so dass der Status nie eine zweite Zahlung registriert;
- `metadata` enthält `source: offline_settlement` und `trigger_status`; die Ereignisse tragen die Quelle `offline_settlement`;
- nur der Restbetrag wird aufgezeichnet, so dass eine online bezahlte Anzahlung eingehalten wird;
- nichts wird aufgezeichnet, wenn das Geld zurückerstattet wurde, eine Zahlungsoperation nicht abgeschlossen ist oder die Bestellung vollständig bezahlt wird;
- Über **Zahlung erfassen** verbuchte Teilzahlungen werden ebenfalls berücksichtigt.

Testbestellungen sind ausgeschlossen. Die Verbuchung erfolgt einmal pro Geschäftsvorgang nach dem Speichern der Statusänderung. Der Hintergrundprozess **Zahlungsabgleich** holt fehlende Buchungen nach, etwa nach einem Fehler oder einer direkten Statusänderung in der Datenbank. Aktivieren Sie diese Option nur, wenn kein anderes System wie ein ERP-Import oder eine Finanzintegration dieselben Zahlungen erfasst.

Offline-Methoden von Drittanbietern entscheiden sich für die Implementierung des Markers `OfflineSettlementPaymentMethodInterface` und einer `settle_on_statuses`-Einstellung; das Merkmal `OfflineSettlementSettings` liefert das Einstellungsfeld. `sCommerce::supportsIntegration('offline-settlement')` berichtet über Unterstützung.

## Pfand für Mehrwegverpackungen

Seit 1.4.0 kann ein Produkt eine wiederherstellbare Behälterablagerung, zum Beispiel eine Wasserflasche, tragen. Die Anzahlung ist kein Rabatt und nicht Teil des Warenpreises: Sie wird zusätzlich zu dem Preis berechnet und liegt außerhalb von VAT. Wenn der Kunde leere Container im Austausch übergibt, tragen die ausgetauschten Einheiten keine neue Kaution; der Preis der Ware ändert sich nicht.

| Betrieb | Betrag |
|---|---|
| Wasser 18.9 l, einschließlich VAT | 120 |
| Flaschenlager | 250 |
| Um beim ersten Kauf zu bezahlen | 370 |
| Um beim nächsten Kauf mit einer Flaschenbörse zu bezahlen | 120 |
| Rückerstattung, wenn die Flasche für immer zurückgegeben wird | 250 |

### Einrichtung

- Schalten Sie **Pfand für Mehrwegverpackungen** in **Einstellungen → Produkt** ein (`product.container_deposit_on`, standardmäßig aus). Während es aus ist, haben Produkte kein Einzahlungsfeld, die Registerkarte **Behälter** und die returnable Container-Bedingungen sind versteckt, keine Einzahlung wird berechnet und `scommerce/container-exchange` antwortet `404`. Bereits bei Bestellungen ist eine Rücksendung von Anzahlungen möglich.
- Geben Sie **Container-Einlage** auf dem Produkt (`s_products.deposit`, in der Produktwährung) ein. Ein `sCommerce.ResolveProductDeposit` Listener kann einen anderen Betrag zurückgeben; siehe [Ereignisse](../events.md#scommerceresolveproductdeposit).
- Geben Sie **Wiederherstellbare Containerkonditionen** in **Einstellungen → Produkt** ein: den Vertragstext, der die Container als rückzahlbar definiert, z. B. die Klausel Ihres öffentlichen Angebots. In der Ukraine unterstützt diese Formulierung den Ausschluss der Hinterlegung von der VAT-Basis unter Art. 189.2 des Steuergesetzbuches. Es wird in jede Einzahlungszeile und jeden Container zurück kopiert, so dass spätere Änderungen der Einstellung bestehende Datensätze nicht verändern.

### Bestellung und Umtausch

Der Kunde gibt an, wie viele leere Container er übergibt. Eine solche Erklärung verzichtet auf die Kaution, bevor jemand die Container gesehen hat, also benötigt sie **Kunden erklären Umtauschbehälter aus** (`product.container_exchange_on`, standardmäßig aus), sonst wird die Route antwortet `404`, `setContainerExchange()` fehlgeschlagen und deklarierte Austausche werden ignoriert. Post `productId`, `optionId` und `quantity` bis `scommerce/container-exchange` (Route `sCommerce.containerExchange`) oder rufen Sie `sCart::setContainerExchange($productId, $optionId, $count)`; schnelle Bestellungen akzeptieren `exchange`. Die Anzahl wird bei der Zeilenzahl begrenzt. sCommerce hält kein Gleichgewicht von Containern pro Kunde: Wenn der Kurier eine andere Nummer findet, ändert der Manager **Getauschte Behältnisse** auf der Bestellzeile und die Anzahlung und die Bestellkosten werden neu berechnet.

Cart Linien und Bestelllinien mit einem Depot:

| Schlüssel | Bedeutung |
|---|---|
| `deposit_unit` | Kaution pro Einheit |
| `exchange_quantity` | Einheiten ausgetauscht für leere Container |
| `deposit_quantity` | Einheiten mit einer neuen Einzahlung |
| `deposit_amount` | `deposit_unit × deposit_quantity` |
| `deposit_returnable` | immer `true`: der Container ist wieder lieferbar |
| `deposit_terms` | die rückzahlbaren Container-Bedingungen zum Zeitpunkt der Bestellung |
| `deposit_returned_quantity` | Container, die später von dieser Linie zurückgegeben wurden |

Der Mini-Cart hat `totalGoods`, `totalDeposit` und `totalSum` (Waren plus Einzahlungen, was der Kunde zahlt). Die Bestellung `cost` beinhaltet die Einlagen. Die Manager-Bestellseite und das Druckdokument zeigen sie als **Einschließlich Containerlager**, und das Druckdokument fügt die zurückführbaren Containerbegriffe hinzu.

### Rückgabe von Mehrwegverpackungen

Jede Rücksendung ist eine Zeile in `s_container_returns` (`sContainerReturn`): Produkt, Menge, Kaution pro Einheit, Betrag, Währung, Abwicklung, die betreffenden Aufträge, der Kunde, der Manager und die rückzahlbaren Container-Bedingungen. Ein erneut eingereichtes Formular zeichnet einmal auf.

- **Aus einem Befehl:** Das **Zahlungen**-Panel des Auftrages bietet **Rücktransportbehälter** für Linien an, deren Anzahlung bezahlt wurde. Die Anzahlung und die Kosten des Auftrags werden gesenkt, und das Geld verlässt sein Buch als `refund`-Zeile beim Anbieter `container_deposit`, so dass der Auftrag für seine Waren bezahlt bleibt.
- **Ohne Befehl:** die Registerkarte **Behälter** des Moduls zeichnet eine Rückgabe für einen Kunden (Name, Telefon oder Konto-ID) und ein Produkt mit einer Einzahlung, oder einen Einzahlungsbetrag.
- **Barerstattung** wird das Geld ausgezahlt. Für eine Rücksendung ohne Bestellung ist die `s_container_returns`-Zeile der einzige Datensatz; das Order-Zahlungsbuch benötigt einen Auftrag.
- **Gutschrift für einen Auftrag:** geben Sie die Auftrags-ID ein. Der Betrag wird dort als `manual`-Zahlung mit dem Anbieter `container_deposit`, bis zum Fälligkeitssaldo und in dessen Währung erfasst. Eine Rückkehr von einem anderen Auftrag bewegt das Geld: ein `refund` auf den Quellauftrag und eine Zahlung auf den Zielauftrag.

Rückgaben benötigen die `scommerce_payment_record`-Berechtigung. `sCommerce::supportsIntegration('container-deposit')` meldet Unterstützung.

## Prüfung der Zahlungsmethoden

### Einzelprüfungen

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
- API-Schlüssel in Anmeldeinformationen speichern (in der Datenbank verschlüsselt)
- Enthüllen Sie niemals geheime Schlüssel im Frontend-Code
- Webhook-Signaturen bestätigen
- HTTPS für alle zahlungsbezogenen Anfragen verwenden

### 2. **Fehlerbehebung**
- Immer Fang- und Log-Ausnahmen
- Bereitstellung benutzerfreundlicher Fehlermeldungen
- Antworten auf strukturierte Fehler zurückgeben

```php
try {
    // Payment processing
} catch (\Exception $e) {
    \Log::error('Payment error', [
        'error' => $e->getMessage(),
        'data' => $data,
    ]);

    return [
        'success' => false,
        'message' => 'Payment processing failed. Please try again.',
    ];
}
```

### 3. **Protokollierung**
- Alle Zahlungsversuche protokollieren
- Einschließlich Bestell-IDs und Transaktions-IDs
- Webhook-Ereignisse protokollieren

### 4. **Prüfung**
- Testmodus für die Entwicklung verwenden
- Test mit den Prüfkartennummern des Anbieters
- Handhabung des Test-Webhooks
- Testfehlerszenarien

### 5. **Modus**
- Test- und Produktionsmodi zur Unterstützung
- Verwenden Sie verschiedene API-Tasten für jeden Modus
- Anzeigemodusanzeige im Admin-Panel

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
- [Kasse API](../api.md) - Checkout und Zahlung API Dokumentation
- [Auftragsverwaltung](../../admin/index.md) - Arbeiten mit Aufträgen
- [Prüfhandbuch](index.md) - Bewährte Verfahren zur Prüfung von Zahlungen

## Zahlung auf der Danke-Seite

`sCommerce::payButton($lookup)` und direkte Aufrufe von `payButton()` laden die Bestellung neu. Ein `int`, ein String oder ein Array dient nur zur Suche. Beträge, Währung, Eigentümer, Methode, URLs und `payment_request` aus dem Aufruf sind nicht verbindlich. Bei `user_id > 0` muss der Eigentümer im Shop angemeldet sein. Eine Manager-Sitzung genügt nicht. Gäste benötigen den geheimen Schlüssel `order` in der Anfrage oder eine Bestätigung der aktuellen Checkout-Sitzung. `$order->toArray()` allein gewährt keinen Zugriff.

Nach dem Speichern einer regulären oder schnellen Gastbestellung behält die Sitzung bis zu 20 Schlüssel-Hashes. Die Anzeige liest sie nur. Ein falscher Schlüssel `order` sperrt den Zugriff auch mit Bestätigung. Die numerische ID funktioniert deshalb nur für die eigene Bestellung in derselben Sitzung. In einer anderen Sitzung ist der geheime Schlüssel erforderlich.

Bei bezahlten, erstatteten, strittigen oder ungeprüften Zahlungen erscheint keine Zahlungsaktion. Nur geeignete Methoden erhalten den offenen Saldo. Unklare Teilbeträge erfordern einen Abgleich. Rechnungen verwenden die Bestellwährung. Bei offenen Bestellungen sind gespeicherte Zahlungslinks, ein lokales POST-Formular mit CSRF-Schutz oder Anweisungen zulässig. Beim Anzeigen weder Zahlungen anlegen oder abfragen noch Callbacks verarbeiten, weiterleiten oder Finanzdaten ändern.

Eigene Gateways verwenden `PaymentView::order()` und `PaymentView::data()`. Prüfen Sie den Zugriff im Controller **vor** der Ausgabe von Nummer, Positionen oder Kontaktdaten. `payButton()` schützt keine anderen Seitenbereiche. Zahlungsdaten, Zahlungslinks und CSRF-Token dürfen nicht in gemeinsame Caches gelangen.

## Offener Zahlbetrag und geschlossene Bestellungen

`PaymentFlow::summary()` trennt Zahlungsbilanz und zulässigen Einzug.

- `outstandingMinor()` zieht die Nettoeinnahmen vom Bestellwert ab. Eine Erstattung kann den Saldo auch nach Abschluss erhöhen.
- `collectibleMinor()` ist bei stornierten, zurückgegebenen oder gelöschten Bestellungen einschließlich Soft Deletes null. Alle anderen, auch abgeschlossene Bestellungen, behalten den offenen Betrag.
- `receivableMinor()` zieht zusätzlich autorisierte und ausstehende Zahlungen aller Methoden ab. Der Manager verwendet diesen Betrag als Vorgabe, der Server als Obergrenze.

Bei gesperrtem Einzug sind neue Zahlungseingänge, Abbuchungen, Zahlungslinks, automatische Offline-Buchungen und Pfandgutschriften als Zahlung ausgeschlossen. Erstattungen und die Aufhebung von Autorisierungen bleiben im Rahmen der Rechte und Limits möglich. Eine Abbuchung darf weder den autorisierten noch den einziehbaren Betrag überschreiten. Anbieter ohne Teilabbuchung dürfen eine höhere Autorisierung nicht abbuchen.

Nach vollständiger Erstattung einer stornierten Bestellung bleibt der einziehbare Betrag null. Bei aktiven Bestellungen kann der Manager den teilweise erstatteten Betrag ausdrücklich neu erfassen. Bei Überzahlung ist nichts fällig. Eine Wiedereröffnung berücksichtigt die bisherigen Nettobuchungen, ohne diese zu ändern. Automatik und Zahlungslinks ziehen Erstattungen nicht erneut ein. Summen über mehrere Anbieter ändern weder die Zugangsdaten noch die Zuordnung einer Erstattung.

Vor einer neuen Buchung oder Abbuchung lädt der Server die Bestellung mit Zeilensperre neu. Wiederholte Anfragen können das gespeicherte Ergebnis zurückgeben. Nach der Schließung darf der Abgleich eine frühere bestätigte Abbuchung erfassen. Eine leere Anbieterantwort erlaubt keinen erneuten Einzug. Späte Rückmeldungen werden verbucht, öffnen den Einzug aber nicht wieder.
