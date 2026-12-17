---
id: payments
title: Płatności
sidebar_position: 13
---

# Tworzenie niestandardowych metod płatności

W przypadku skonfigurowanych połączeń konta, płatności mieszanych, możliwości rezerwacji i tylko PHP zewnętrznego zwrotu API, patrz [Umowy o zwrot kosztów](refunds.md).

Niniejszy przewodnik wyjaśnia, jak tworzyć integrację niestandardowej metody płatności w sCommerce. Nauczysz się rozszerzać funkcjonalność płatności bazowych, aby zintegrować się z dowolnym bramką płatniczą lub wdrożyć niestandardową logikę płatności.

## Przegląd

sCommerce zapewnia elastyczną architekturę płatności, która pozwala na:

- Integracja z zewnętrznymi bramami płatności (Stripe, PayPal, LiqPay itp.)
- Wdrożenie niestandardowej logiki płatności
- Konfiguracja uwierzytelniania i ustawień płatności za pośrednictwem panelu administracyjnego
- Obsługa wielu trybów płatności (test/produkcja)
- Obsługa zatwierdzania i przetwarzania płatności
- Renderuj niestandardowe przyciski i formularze płatności

## Architektura metody płatności

### Główne komponenty

1. **`PaymentMethodInterface`** - Określa wymagane metody dla wszystkich integracji płatności
2. **`BasePaymentMethod`** - Abstraktowa klasa bazowa zapewniająca wspólną funkcjonalność
3. **`sPaymentMethod`** - Model bazy danych do przechowywania konfiguracji płatności
4. **`sCheckout`** - Usługa rejestracji i korzystania z metod płatności

### Cykl życia metody płatności

```
Registration → Configuration → Validation → Processing → Completion
```

## Stworzenie metody płatności

### Krok 1: Utwórz klasę metody płatności

Wszystkie metody płatności muszą rozszerzyć `BasePaymentMethod` i wdrożyć `PaymentMethodInterface`.

**Przykład: Prosta płatność gotówkowa**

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
        return true; // Przyjmij zamówienie. Wpłatę zarejestruj osobno.
    }
}
```

### Krok 2: Zaawansowana metoda płatności dzięki integracji bramki

**Przykład: Integracja płatności Stripe**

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

Klasa abstrakcyjna pokazuje konfigurację i wyświetlanie bez zmiany danych. Zaimplementuj `processPayment()` w klasie konkretnej.

Użyj zapisanej kwoty, waluty i środowiska. Zarezerwuj próbę płatności przed wywołaniem operatora. Przy ponowieniu użyj tego samego klucza idempotencji. Zapisuj w rejestrze tylko potwierdzony wynik.

### Krok 3. Zarejestruj metodę płatności

Zaimplementuj `PaymentMethodInterface`. W ustawieniach płatności wybierz **Zarejestruj dostępne metody** z uprawnieniem `scommerce_payments_manage`. Skonfiguruj i włącz instancję w `s_payment_methods` przez panel. Samo otwarcie listy nie rejestruje metod.

## Odniesienie do interfejsu metody płatności

### Wymagane metody

#### `getName(): string`

Zwraca niepowtarzalny identyfikator metody płatności.

```php
public function getName(): string
{
    return 'stripe'; // Must be unique
}
```

#### `getType(): string`

Zwraca nazwę wyświetlania panelu administracyjnego.

```php
public function getType(): string
{
    return "<b>Stripe</b> (stripe)";
}
```

#### `getIdentifier(): string`

Zwraca połączoną nazwę i identyfikator (automatycznie obsługiwane przez `BasePaymentMethod`).

#### `validatePayment(array $data): bool`

Sprawdza dane dotyczące płatności przed przetwarzaniem.

```php
public function validatePayment(array $data): bool
{
    return !empty($data['order']);
}
```

#### `processPayment(array $data): array|bool`

Przetwarza płatność. Zwraca `true`/`false` lub tablicę zawierającą szczegóły.

Od 1.4.0 `$data['checkout_context']` posiada zaufany kontekst realizacji zamówienia, od checkoutu i z płatnych linków, które wysyłają `order`. Używaj referencji piaskownicy, gdy `environment` jest `test`, a referencje na żywo w inny sposób; nigdy nie decyduj od bieżącego użytkownika lub od danych z żądaniem. Zob. [Zaufany kontekst zamówienia](../events.md#zaufany-kontekst-zamówienia).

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

Render tylko dla autoryzowanego zapisywanego zamówienia. Podpowiedź do przeszukiwania nie jest autoryzacją dla gości; patrz poniżej Zasady dotyczące płatności.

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

Definiuje pola uwierzytelniające (klucze API, sekrety) dla konfiguracji administratora.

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

Kiedy menedżer zapisuje metodę, sCommerce dzwoni do `prepareCredentials(array $data): string` i przechowuje zwrócony JSON. `BasePaymentMethod` już ją wdraża i przechowuje tylko pola zadeklarowane w `defineCredentials()`. Klasa, która nie rozszerza `BasePaymentMethod`, musi również podać tę metodę, chociaż `PaymentMethodInterface` nie deklaruje jej w 1.x.

Uznania są przechowywane w `s_payment_methods.credentials`. Od 1.3.15 migracja `2026_10_20_000001_rename_payment_method_credentials_column` zmienia nazwę kolumny, której pierwszą literą była cyrylica U+0441. Odczyt i zapis uwierzytelniania za pomocą modelu z `sPaymentMethod::CREDENTIALS`; model mapuje zarówno pisownie do istniejącej kolumny przed i po migracji. Przed uruchomieniem migracji należy wprowadzić zaktualizowany kod. Bezpośrednie SQL i stary kod, który omija model, muszą używać nowej nazwy kolumny po migracji. Jeżeli obie kolumny już istnieją, migracja kopiowa wartości tylko do pustych pól `credentials`. Gdy dwie kolumny posiadają różne wartości, zachowuje ona poprzednią kolumnę i loguje ids metody płatności, aby można było rozwiązać je ręcznie.

#### `defineSettings(): array`

Definiuje pola ustawień dla konfiguracji administratora.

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

Określa dostępne tryby (test/produkcja).

```php
public function defineAvailableModes(): array
{
    return [
        'test' => 'Test Mode',
        'production' => 'Production Mode',
    ];
}
```

## Typy pól do konfiguracji

### Pole tekstowe

```php
[
    'type' => 'text',
    'label' => 'Label',
    'name' => 'field_name',
    'value' => $this->settings['field_name'] ?? '',
    'placeholder' => 'Enter value',
]
```

### Pole hasła

```php
[
    'type' => 'password',
    'label' => 'API Secret',
    'name' => 'api_secret',
    'value' => $this->credentials['api_secret'] ?? '',
]
```

### Pole obszaru tekstowego

```php
[
    'type' => 'textarea',
    'label' => 'Description',
    'name' => 'description',
    'value' => $this->settings['description'] ?? '',
    'rows' => 5,
]
```

### Pole pola wyboru

```php
[
    'type' => 'checkbox',
    'label' => 'Enable Feature',
    'name' => 'feature_enabled',
    'value' => $this->settings['feature_enabled'] ?? 0,
]
```

### Wybierz pole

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

### Pole Multiselect

Wybrane wartości są przechowywane jako lista. Zakończyć `name` `[]`:

```php
[
    'type' => 'multiselect',
    'label' => 'Order statuses',
    'name' => 'statuses[]',
    'value' => $this->getSettings()['statuses'] ?? [],
    'options' => \Seiger\sCommerce\Models\sOrder::listOrderStatuses(),
]
```

## Rejestrowanie płatności (API rejestru)

Każda płatność zlecenia jest wierszem w księdze płatności (`s_order_payments`). `s_orders.payment_status` pochodzi z księgi: nigdy nie zapisuj jej bezpośrednio. Zapis wyników płatności z `Seiger\sCommerce\Payment\PaymentFlow`:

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

`record()` zwraca `LedgerResult` z `payment` (wiersz), `created`, `changed` i `previousStatus`. `recordCaptured()` zachowuje swój stary podpis i zwraca numer sekwencji płatności.

### Statusy

| Stan | Znaczenie |
|---|---|
| `pending` | Płatność rozpoczęta, brak wyniku |
| `authorized` | Środki zablokowane, jeszcze niepobrane |
| `captured` | Otrzymano środki |
| `failed`, `rejected`, `expired`, `canceled` | Nie otrzymano środków |
| `refunded`, `partially_refunded` | Dla wpisu `refund` zwrot środków. Dla wpisu płatności ręczna zmiana statusu w starszej wersji panelu |
| `disputed` | Klient zakwestionował płatność |

### Idempotencja i zmiany stanu

Wiersze są identyfikowane przez `(provider, providerRef)`. Powtarzanie połączenia z tą samą parą jest bezpieczne:

- ten sam status niczego nie zmienia i nie wysyła żadnego zdarzenia;
- dozwolone zmiany statusu uaktualniają istniejący wiersz;
- zmiana, która nie jest dozwolona (na przykład późny `failed` po `captured`) jest ignorowana i zalogowana jako ostrzeżenie;
- ta sama para z innym zamówieniem, rodzajem, kwotą, walutą lub zwrotem macierzystym rzuca `LedgerConflictException`;
- waluta inna niż waluta zlecenia rzuca `InvalidArgumentException`.

| Z → na | `authorized` | `captured` | `failed`, `rejected`, `expired`, `canceled` | `refunded`, `partially_refunded` | `disputed` |
|---|---|---|---|---|---|
| `pending` | tak | tak | tak | tylko wpisy zwrotów | nie |
| `authorized` | – | tak | tak | nie | nie |
| `captured` | nie | – | nie | tylko formularz w panelu | tak |
| `disputed` | nie | tak (spór wygrany) | nie | tak (spór przegrany) | – |
| `failed`, `rejected`, `expired`, `canceled` | nie | tak (opóźnione potwierdzenie) | – | nie | nie |

Rogi zwrotu rozpoczynają się jako `pending` lub `refunded` i nigdy nie stają się `authorized` lub `captured`. `recordCanceled()` i `recordDisputed()` zmieniają istniejący wiersz; dla nieznanej referencji rzucają `OutOfBoundsException`, więc zwracają ponownemu testowi błąd dostawcy.

Bez `providerRef` każde połączenie wstawia nowy wiersz. Używaj tego tylko do ręcznego wprowadzania.

### Wybór `provider` i `providerRef`

- `provider` to mały klucz o długości do 32 znaków (`a-z`, `0-9`, `_ . : -`). Użyj jednego klucza na konto PSP i środowisko, na przykład `mypsp-live` i `mypsp-test`, tak aby identyczne identyfikatory w teście i żyć nigdy nie zderzały się.
- `providerRef` jest identyfikatorem PSP ruchu pieniężnego: intencją płatności, id opłaty lub transakcji, lub id zwrotu. Użyj go ponownie do każdej aktualizacji statusu tej płatności. Nie używaj identyfikatora zdarzenia webhook: jedna płatność otrzymuje kilka zdarzeń. W razie potrzeby należy przechowywać identyfikatory zdarzeń w `metadata`.
- W przypadku zwrotu pieniędzy, należy przekazać `providerRef` wpłaty pierwotnej jako `parentProviderRef`. Musi należeć do tego samego zamówienia, waluty i dostawcy.

### Metadane

`metadata` jest przechowywany jako obiekt JSON o wartości nieprzekraczającej 64 KB. Klucz `_ledger` jest zarezerwowany: sCommerce przechowuje zwrot rodzica, kontekst zakresu zdarzeń (źródło, aktor, korelacja, przyczyna, podmiot integracyjny) i tam historia statusu. Istniejące klucze są przechowywane, gdy zmienia się status.

Ustaw `environment` (`live` lub `test`) do środowiska zdarzenia PSP. Gdy jest obecny i różni się od [środowisko do kasowania](../events.md#zaufany-kontekst-zamówienia), `record()` rzuca `InvalidArgumentException`, więc płatność test nigdy nie oznacza zapłaconego zamówienia na żywo.

### Status płatności zamówienia

Po każdej zmianie sCommerce przelicza `payment_status` z wierszy w walucie zamówienia i zapisuje zamówienie przez model, tak więc `sCommerce.OrderPaymentStatusChanged` jest wysyłany:

- przechwytywane wiersze płatności w `captured`, `disputed`, `refunded` i `partially_refunded`;
- zwracane pieniądze liczą `refund` wiersze i dotychczasowe `refunded` wiersze płatności;
- wszelkie sporne płatności sprawiają, że zlecenie `disputed` jest przedmiotem sporu;
- wiersze w innej walucie są ignorowane i raz zalogowane.

Płatność, którą menedżer oznaczony jako częściowo zwrócony, bez zarejestrowanej zwróconej kwoty, pokazuje zamówienie jako częściowo zwrócone, ale nie zmienia sumy.

Gdy koszt zamówienia zmienia się po dokonaniu płatności (menedżer edytuje produkty, dopłata, ważona pozycja), status jest obliczany ponownie po popełnieniu zmiany: wyższy koszt sprawia, że płatne zamówienie *częściowo zapłacone*, a niższy koszt pozostawia go *opłacony* z nadpłatą, którą pokazuje panel **Płatności**. Edycja produktów w menedżerze utrzymuje koszt dostawy i wszelkie inne kwoty checkout dodane na górze produktów. Formularz zamówienia nie akceptuje już *Częściowo opłacony* jako wybór statusu: kwota jest rejestrowana w **Płatność rejestrowa** zamiast (patrz poniżej).

Rejestr wysyła `sCommerce.PaymentRecorded` i `sCommerce.PaymentStatusChanged` (zob. [Zdarzenia](../events.md)).

## Webhooki

### Adres URL wywołania zwrotnego

sCommerce otrzymuje połączenia z dostawcami na wbudowanej trasie:

```php
route('payment.callback', ['method' => 'mypsp']);                                  // /payment-callback/mypsp
route('payment.callback.identified', ['method' => 'mypsp', 'identifier' => 'eu']); // /payment-callback/mypsp/eu
```

Użyj zidentyfikowanego URL, gdy ta sama klasa płatności jest kilka razy konfigurowana z różnymi identyfikatorami, na przykład dla dwóch kont. Ten URL dociera tylko do wiersza z tym identyfikatorem. Wewnątrz metody `sCommerce::paymentCallbackUrl($this)` zwraca prawo URL do pokazania w ustawieniach lub wysłania do dostawcy. Trasy nie mają kontroli CSRF, więc metoda musi uwierzytelnić każde żądanie.

Niepełnosprawne metody nadal otrzymują połączenia zwrotne, ponieważ dostawcy wciąż wysyłają zwroty i powiadomienia o sporach w przypadku wcześniejszych płatności.

### Wprowadzenie `WebhookPaymentMethodInterface`

Wykonaj `Seiger\sCommerce\Interfaces\WebhookPaymentMethodInterface`:

- `matchesWebhook(Request $request): bool` stosuje się, gdy URL nie określa metody. Zachowaj ją tanio i bez skutków ubocznych.
- `handleWebhook(Request $request): Response` weryfikuje żądanie, rejestruje wynik w księdze i zwraca odpowiedź, jakiej oczekuje dostawca.

Obsługa działa wewnątrz zakresu zdarzeń ze źródłem `payment_callback`. Ten kompletny przykład obsługuje dostawcę, który podpisuje ciało JSON za pomocą HMAC-SHA256:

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

### Idempotencja i ponowienia

Dostawcy ponownie próbują oddzwonić i mogą dostarczyć je nieczynne. Ponieważ `record()` jest idempotentem przez `(provider, providerRef)`, powtarzające się odwołanie nic nie zmienia. Zwraca odpowiedź 2xx dla duplikatów i żądań, których nie można naprawić. Zwraca odpowiedź 5xx tylko w przypadku problemów tymczasowych; dyspozytor zwraca `500 CALLBACK ERROR`, gdy opiekun rzuca.

Nigdy nie zapisuj kolumn `s_orders.payment_status` lub innych zamówień z webhook: zarejestruj płatność i pozwól sCommerce uzyskać status zamówienia.

### Starsze procedury obsługi

Klasy, które definiują `handleWebhook()` bez parametrów, lub zapałki `canHandleWebhook()`, `matchWebhook()` lub `webhookMatches()`, nadal działają. sCommerce loguje zawiadomienie o wykroczeniu raz na życzenie. Wbudowane wykrywanie podpisów Stripe, WayForPay i Portmone pozostaje włączone, podczas gdy ustawienie `basic.legacy_webhook_signatures` to `1` (domyślnie w 1.x); zostanie usunięte w 2.0.

### Słuchanie wyników

Do reagowania na płatności należy użyć `sCommerce.PaymentRecorded`, `sCommerce.PaymentStatusChanged` i `sCommerce.OrderPaymentStatusChanged` (zob. [Zdarzenia](../events.md)).

## Operacje płatnicze zarządzającego

Od wersji 1.4.0 panel **Płatności** na ekranie zamówienia wyświetla wpisy z rejestru płatności. Opcjonalne interfejsy pozwalają dodać przyciski **Pobierz środki**, **Zwróć środki** i **Anuluj**. Implementuj tylko operacje obsługiwane przez operatora.

| Interfejs | Metoda | Przycisk pokazany dla |
|---|---|---|
| `CapturablePaymentMethodInterface` | `capture(sOrder, sOrderPayment, ?float $amount, string $idempotencyKey)` | `authorized` wiersze; `$amount` jest `null` dla pełnego pozwolenia |
| `RefundablePaymentMethodInterface` | `refund(sOrder, sOrderPayment, float $amount, string $reason, string $idempotencyKey)` | `captured` wiersze z pieniędzmi pozostawionymi do zwrotu |
| `CancelablePaymentMethodInterface` | `cancel(sOrder, sOrderPayment, string $reason, string $idempotencyKey)` | Wiersze `pending` i `authorized` |

Interfejsy są w `Seiger\sCommerce\Interfaces` i rozszerzają `PaymentMethodInterface`. Każda metoda zwraca `Seiger\sCommerce\Payment\PaymentOperationResult`:

```php
new PaymentOperationResult(
    outcome: 'succeeded',      // succeeded | pending | failed
    providerRef: 're_789',     // provider id of the refund or capture
    message: '',               // safe to show to a manager
    metadata: [],              // stored with the ledger row
);
```

Przycisk pojawia się tylko wtedy, gdy metoda implementuje interfejs, wiersz jest uprawniony i menedżer ma `exec_module` plus uprawnienia `scommerce_payment_capture`, `scommerce_payment_refund` lub `scommerce_payment_cancel`. Migracja tworzy te zezwolenia i przyznaje im rolę administratora. Wiersze metod bez interfejsów są wyświetlane tylko do odczytu.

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

Jak sCommerce prowadzi operację:

1. Sprawdza sesję menedżera, żeton CSRF, uprawnienia i formularz związany z zamówieniem, płatnością i działaniem.
2. Po zablokowaniu zamówienia sCommerce sprawdza wpis i rezerwuje kwotę. Limit zwrotu to pobrana kwota pomniejszona o zwroty zapisane, oczekujące i wykonywane. Operacja trafia do `s_payment_operations` z kluczem `{action}/{orderId}/{paymentId}/{nonce}`, który służy też jako `$idempotencyKey`. Przed wywołaniem operatora system zwalnia blokadę bazy.
3. Zapisuje wynik przez `PaymentFlow`:
   - zwrot `succeeded`: wiersz `refund` o statusie `refunded`, `providerRef` = zwrot id refundacji i `parentProviderRef` = płatność oryginalna. Refundacja, której dokonano, musi zwrócić identyfikator dostawcy;
   - zwrot `pending`: wiersz `refund` o statusie `pending`; Twój webhook później rejestruje `refunded` (lub `failed`) z tym samym `providerRef`. bez `providerRef` kwota pozostaje zastrzeżona w operacji;
   - ujęcie `succeeded`: ten sam wiersz staje się `captured`. Po częściowym przejęciu jego kwota staje się pozyskaną kwotą i dozwolona kwota jest przechowywana w `metadata._ledger.authorized_amount`;
   - anulować `succeeded`: wiersz staje się `canceled`;
   - przechwytywanie lub anulowanie `pending` i każdy wynik `failed` nie zmienia wiersza księgi.
4. Wysyłanie tego samego formularza ponownie zwraca zapisaną operację i nie dzwoni do dostawcy. To samo pomówienie z inną ilością lub powodem jest odrzucane jako konflikt.

Jeśli wywołanie operatora zgłosi wyjątek, np. po przekroczeniu czasu oczekiwania po wysłaniu żądania, operacja otrzyma status `unknown`. Kwota pozostaje zarezerwowana. sCommerce nie ponawia żądania bez weryfikacji. Zaimplementuj `PaymentOperationLookupInterface::findPaymentOperation(PaymentOperationRequest $request)`, aby sprawdzić operację po kluczu idempotencji. Zwróć wynik albo `null` wyłącznie przy pewności, że operator nie otrzymał żądania. Wtedy system wyśle je ponownie z tym samym kluczem. Co 15 minut ukryte zadanie sTask **Uzgadnianie płatności** sprawdza operacje o nieznanym wyniku i kończy oczekujące na podstawie rejestru.

Metoda, która posiada już własny trwały sklep operacyjny (na przykład pakiet integracji finansowej) implementuje zamiast tego `DelegatedPaymentOperationsInterface`. sCommerce następnie sprawdza strażników menedżera i przechodzi `PaymentOperationRequest` do `runPaymentOperation()` bez tworzenia drugiej operacji. Realizacja musi deduplikować `idempotencyKey`, zarezerwować kwotę, odzyskać niepewne wyniki i rejestrować potwierdzone fakty finansowe przez `PaymentFlow` sam. `supportsPaymentOperation($action)` mówi, które przyciski pokazać.

### Częściowe pobranie środków za towary ważone

W przypadku towarów, których ostateczna cena jest znana dopiero po ważeniu, należy zezwolić na oszacowanie przy kasie i ujęcie rzeczywistej kwoty. Gdy `supportsPartialCapture()` zwraca `true`, przycisk **Przechwytuj** otrzymuje pole ilościowe, napełnione wstępnie autoryzacją limitowaną przy bieżącym saldzie. Kwota musi być dodatnia, a nie powyżej pozwolenia; `capture()` otrzymuje ją następnie jako `$amount`, a dostawca zwalnia resztę zezwolenia. Metody, które zwracają `false` przechwytują tylko pełną autoryzację. Jeśli ważony koszt jest wyższy niż pozwolenie, uchwycić autoryzację i zebrać resztę z linkem płatniczym (patrz [Harmonogramy płatności](#harmonogramy-płatności-zaliczka-i-dopłata)).

Przechwytywanie zgłoszone najpierw przez webhook dostawcy jest rejestrowane w ten sam sposób: `PaymentFlow::record()` ze statusem `captured`, autoryzacja `providerRef` i mniejsza ilość zamienia wiersz `authorized` w częściowe przechwytywanie. Późniejsza powtórka oryginalnego upoważnienia jest ignorowana.

### Towary zmierzone: pułap zezwolenia i rzeczywiste ilości

Towary sprzedawane w zależności od długości lub masy mogą być cięte lub ważone powyżej zamówionej ilości, w granicach tolerancji linii (zob. [Ilości mierzone](../measured-quantities.md#rzeczywiste-ilości)). `sOrder::authorizationCeiling()` zwraca koszt zamówienia plus, dla każdej mierzonej linii z tolerancją, linia całkowita razy tolerancja, zaokrąglona o połowę do centa. Metoda, która później zezwala i wychwytuje, może zatwierdzić do tego pułapu; jest to opcja opt-in, a istniejące metody zachowują swoje kwoty. Gdy rzeczywista ilość zmienia koszt, uchwycić nową kwotę, zebrać różnicę z ostatnim elementem harmonogramu płatności, lub zwrócić nadpłaty.

### Rejestrowanie płatności offline

Pracownik sam rejestruje wpłaty gotówkowe i przelewy. Dla metod offline implementujących `OfflineSettlementPaymentMethodInterface`, takich jak **Gotówka** i **Przelew bankowy**, panel udostępnia dwie operacje.

- **Zarejestruj wpłatę** zapisuje otrzymaną kwotę do wysokości należności oraz opcjonalny numer pokwitowania lub uwagę. Wpis ma status `captured`, a `provider` zawiera nazwę metody. Jeśli kwota mieści się w pozostałej zaliczce, typ to `deposit`, w przeciwnym razie `final`.
- **Zarejestruj zwrot** zapisuje środki oddane klientowi np. po obniżce ceny lub zmniejszeniu masy. Limit wyznacza kwota otrzymana tą metodą. Wpis ma typ `refund` i status `refunded`.

Obie operacje wymagają uprawnienia `scommerce_payment_record`. Identyfikator wpisu pochodzi z jednorazowego tokenu formularza. Ponowne wysłanie nie tworzy wpisu, a zmiana kwoty powoduje odrzucenie. Automatyczne rozliczenie obejmie tylko pozostałą należność.

`sCommerce::supportsIntegration('payment-capabilities')` raportuje wsparcie.

## Harmonogramy płatności (zaliczka i dopłata)

Domyślnie cały koszt zamówienia jest pobierany natychmiast. Słuchacz `sCommerce.ResolvePaymentSchedule` może podzielić go na raty, gdy zamówienie zostanie złożone (checkout i szybkie zamówienie), zanim zamówienie zostanie po raz pierwszy zapisane:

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

| Klucz | Wartości |
|---|---|
| `kind` | `deposit` lub `final`; dozwolone są powtarzane rodzaje |
| `amount` | dodatnie; wszystkie kwoty muszą sumować się do kosztu zamówienia (tolerancja 0.01) |
| `due` | `checkout`: opłata po złożeniu zamówienia; `manual`: należna za pośrednictwem łącza płatniczego w dowolnym momencie; `on_status:<int>`: należna po osiągnięciu tego statusu zamówienia |
| `label` | tekst opcjonalny dla menedżerów i e-maili |

sCommerce sprawdza harmonogram i przechowuje go w `payment_info.schedule` ze stabilnymi identyfikatorami pozycji. Niepoprawny harmonogram nie powiódł się przed zapisaniem lub naładowaniem zamówienia; nigdy nie wraca do pobierania pełnych kosztów.

Kwota do naładowania jest zawsze obliczana na serwerze i przekazywana do `processPayment()` i `payButton()` jako `payment_request`:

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

- Przy kasie wymagana jest tylko rata należna `checkout`. Gdy pierwsza otwarta rata ma być późniejsza, `processPayment()` nie jest wywoływany.
- `sCheckout::payOrder()` wymaga zapisanego identyfikatora `order` i jego autoryzowanej zdolności właściciela/gości. Buduje dane dostawcy z przechowywania; pola finansowe klientów są odrzucane. Patrz: [działania związane z zapisywaniem zlecenia płatniczego](../api.md#ponowna-płatność-za-zapisane-zamówienie).
- `sCommerce::payButton()` przeładowuje i upoważnia do przeszukiwania wszystkich kształtów, a następnie oblicza należne dane z księgi. Płatne/odrzucone zamówienia nie powodują żadnych działań; sumy tablic i wnioski o płatność są ignorowane.
- Wpłaty otrzymane, autoryzowane i oczekujące są przypisywane kolejno do rat. Przy częściowo opłaconej racie system żąda tylko pozostałej kwoty. Zwrot nie otwiera raty ponownie. Kolejne pobranie wymaga nowego, jawnego żądania.
- Ostatnia rata pochłania zmiany kosztów dokonane po zamówieniu: jest to bieżący koszt zamówienia minus wcześniejsze raty. Dopłata podnosi ją, niższy ważony koszt obniża ją, a wcześniejsze raty pozostają zgodnie z ustaleniami. Panel pokazuje skorygowaną kwotę.
- W przypadku metod implementujących `InstallmentPaymentMethodInterface`, `payOrder()` oblicza następną należną ratę lub dokładny nieopłacony odpoczynek z księgi. Metody pełnego kosztu nie mogą być zbierane w stosunku do otrzymanych/zatrzymanych funduszy; nieznane częściowe kwoty wymagają uzgodnienia. Zachowanie `payButton()` jest dokumentowane oddzielnie.

Metody płatności muszą zadeklarować, że obciążają `payment_request.amount` poprzez wprowadzenie znacznika `InstallmentPaymentMethodInterface` i zapisywać każdą płatność za pomocą żądanego `kind`. Checkout i płatne linki odmawiają zaplanowanego zamówienia na inne metody. Metody offline (gotówka, faktura bankowa) akceptują harmonogramy.

`PaymentFlow::summary($order)` zwraca sumy, `outstandingMinor()` (wartość należna), `overpaidMinor()` i `nextInstallment`; `PaymentSchedule::nextPayment($order, $summary)` zwraca następną płatność na żądanie z harmonogramem lub bez. `sCommerce::supportsIntegration('payment-schedule')` zgłasza wsparcie.

## Rozrachunek offline

Gotówka przy dostawie i przelewy bankowe mogą być rejestrowane automatycznie, gdy zamówienie osiągnie status. W ustawieniach metody **Gotówka** lub **Płatność przelewem** należy wybrać statusy w **Oznacz jako opłacone na status zamówienia**, na przykład *Dostarczone*. Ustawienie jest domyślnie puste (wyłączone).

Po przejściu zamówienia z tą metodą płatności do wybranego statusu sCommerce zapisuje pozostałą należność jako jedną wpłatę typu `final`.

- `provider` to nazwa metody (`cash`, `bank_invoice`), a `providerRef` to `settle/{orderId}/{status}`, więc powtarzając status nigdy nie zapisuje drugiej płatności;
- `metadata` zawiera `source: offline_settlement` i `trigger_status`; zdarzenia zawierają źródło `offline_settlement`;
- zapisuje się tylko należny saldo, w związku z czym depozyt wpłacony online jest przestrzegany;
- nic nie jest rejestrowane, gdy pieniądze zostały zwrócone, operacja płatności jest niedokończona lub zamówienie jest w pełni wypłacone;
- System uwzględnia też częściowe wpłaty dodane przez **Zarejestruj wpłatę**.

Zamówienia testowe nie podlegają rozliczeniu. System rozlicza wpłatę raz na operację po zatwierdzeniu zmiany statusu. Zadanie **Uzgadnianie płatności** uzupełnia pominięte wpłaty, np. po błędzie lub zmianie statusu bezpośrednio w bazie. Włącz tę opcję tylko wtedy, gdy żaden inny system, np. import z ERP lub integracja finansowa, nie rejestruje tych samych płatności.

Metody offline innych firm decydują się na zastosowanie znacznika `OfflineSettlementPaymentMethodInterface` i ustawienia `settle_on_statuses`; cecha `OfflineSettlementSettings` zapewnia pole ustawień. `sCommerce::supportsIntegration('offline-settlement')` raportuje wsparcie.

## Kaucje za opakowania zwrotne

Od 1.4.0 produkt może nosić zwrócony osad pojemnika, na przykład butelkę wody. Depozyt nie jest zniżką i nie jest częścią ceny towarów: jest on pobierany na górę ceny i znajduje się poza VAT. Gdy klient przekazuje puste kontenery w zamian, wymieniane jednostki nie zawierają nowego depozytu; cena towarów nie zmienia.

| Działanie | Kwota |
|---|---|
| Woda 18.9 l, włącznie z VAT | 120 |
| Kauczuk butelkowy | 250 |
| Do zapłaty za pierwszy zakup | 370 |
| Do zapłacenia przy następnym zakupie za pomocą wymiany butelek | 120 |
| Zwrot po powrocie butelki na dobre | 250 |

### Ustawienie

- Włącz **Kaucje za opakowania zwrotne** w **Ustawienia → Produkt** (`product.container_deposit_on`, domyślnie wyłączony). Po wyłączeniu, produkty nie mają pola depozytowego, zakładka **Pojemniki** i zwrotne terminy kontenera są ukryte, nie jest pobierana opłata depozytowa i `scommerce/container-exchange` odpowiedzi `404`. Zwroty depozytów już na zamówieniach pozostają możliwe z zamówienia.
- Wpisz **Depozyt na kontenery** na produkcie (`s_products.deposit`, w walucie produktu). Słuchacz `sCommerce.ResolveProductDeposit` może zwrócić kolejną kwotę; patrz [Zdarzenia](../events.md#scommerceresolveproductdeposit).
- Wpisz **Zwrotne terminy kontenera** w **Ustawienia → Produkt**: sformułowanie umowy, które definiuje pojemniki jako zwrotne, na przykład klauzulę oferty publicznej. Na Ukrainie to sformułowanie popiera wyłączenie depozytu z bazy VAT w ramach sztuki. 189.2 Kodeksu podatkowego. Jest kopiowany do każdej linii depozytowej i każdego kontenera zwraca, więc późniejsze zmiany ustawień nie zmieniają istniejących rekordów.

### Zamówienie i wymiana

Klient deklaruje, ile pustych pojemników przenoszą. Taka deklaracja zrzeka się depozytu zanim ktokolwiek zobaczy kontenery, więc wymaga **Klienci deklarują wymieniane kontenery** (`product.container_exchange_on`, domyślnie wyłączony); w przeciwnym razie trasa odpowiada `404`, `setContainerExchange()` nie działa i deklarowane wymiany są ignorowane. Poczta `productId`, `optionId` i `quantity` do `scommerce/container-exchange` (route `sCommerce.containerExchange`) lub wywołaj `sCart::setContainerExchange($productId, $optionId, $count)`; szybkie zamówienia akceptują `exchange`. Licznik jest ograniczony do ilości linii. sCommerce nie zachowuje równowagi kontenerów na klienta: gdy kurier znajdzie inny numer, menedżer zmienia **Pojemniki wymienne** w linii zamówienia, a depozyt i koszt zamówienia są ponownie obliczane.

Linie koszyka i linie zamówień z depozytem:

| Klucz | Znaczenie |
|---|---|
| `deposit_unit` | depozyt na jednostkę |
| `exchange_quantity` | jednostki wymieniane na puste kontenery |
| `deposit_quantity` | jednostki z nowym depozytem |
| `deposit_amount` | `deposit_unit × deposit_quantity` |
| `deposit_returnable` | zawsze `true`: pojemnik jest zwrotny |
| `deposit_terms` | warunki pojemnika zwrotnego w momencie złożenia zamówienia |
| `deposit_returned_quantity` | kontenery zwrócone z tej linii później |

Mini-karta posiada `totalGoods`, `totalDeposit` i `totalSum` (towary plus depozyty, co klient płaci). Zamówienie `cost` obejmuje depozyty. Strona zamówienia menedżera i dokument wydruku pokazują je jako **W tym depozyt kontenerowy**, a dokument wydruku dodaje zwrotne warunki kontenera.

### Zwrot opakowań

Każdy zwrot jest wierszem w `s_container_returns` (`sContainerReturn`): produkt, ilość, depozyt na jednostkę, kwotę, walutę, rozliczenie, związane z tym zamówienia, klienta, kierownika i warunki zwrotnego kontenera. Ponowne złożenie zapisów formularzy raz.

- **Z rozkazu:** Panel **Płatności** zamówienia oferuje **Pojemniki zwrotne** dla linii, których depozyt został wpłacony. Zamówienie depozyt i koszt są niższe, a pieniądze pozostawia swój rejestr jako `refund` wiersz z dostawcą `container_deposit`, więc zamówienie pozostaje opłacane za swoje towary.
- **Bez zamówienia:** zakładka **Pojemniki** w module rejestruje zwrot dla klienta (nazwa, telefon lub identyfikator konta) oraz produkt z wpłatą lub jakąkolwiek kwotą depozytu.
- **Zwrot środków pieniężnych:** pieniądze są wypłacane. W przypadku zwrotu bez zamówienia, wiersz `s_container_returns` jest jedynym rekordem; rejestr płatności zlecenia wymaga zlecenia.
- **Zasługa na zamówienie:** wprowadź identyfikator zamówienia. Kwota jest tam zapisana jako płatność `manual` u dostawcy `container_deposit`, do salda zlecenia należnego i w jego walucie. Zwrot z innego zamówienia przenosi pieniądze: `refund` na zlecenie źródłowym i płatność na zlecenie docelowym.

Zwroty wymagają zgody `scommerce_payment_record`. Obsługa raportów `sCommerce::supportsIntegration('container-deposit')`.

## Testowanie metod płatności

### Testy jednostek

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

## Najlepsze praktyki

### 1. **Bezpieczeństwo**
- Zapisz klucze API w referencjach (zaszyfrowane w bazie danych)
- Nigdy nie ujawniaj tajnych kluczy w kodzie frontend
- Sprawdź sygnatury haków internetowych
- Użyj HTTPS dla wszystkich wniosków dotyczących płatności

### 2. **Obsługa błędów**
- Zawsze łap i loguj wyjątki
- Dostarczanie przyjaznych dla użytkownika komunikatów o błędzie
- Zwracanie ustrukturyzowanych odpowiedzi na błędy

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

### 3. **Rejestrowanie**
- Zaloguj wszystkie próby płatności
- Dołącz identyfikatory zleceń i identyfikatory transakcji
- Loguj zdarzenia webhook

### 4. **Badanie**
- Użyj trybu testowego do opracowania
- Test z numerami karty testowej dostawcy
- Badanie obsługi haków sieciowych
- Scenariusze błędu badania

### 5. **Tryby**
- Tryby badania i produkcji wspomagające
- Użyj różnych klawiszy API dla każdego trybu
- Wskaźnik trybu wyświetlania w panelu administracyjnym

## Wspólne wzorce

### Płatności pośrednie (PayPal, itp.)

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

### Wbudowane formularze płatności (Stripe, itp.)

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

### Płatności z wywołaniem zwrotnym

Użyj `WebhookPaymentMethodInterface` i powyższego przykładu weryfikacji webhooka.

## Linki

- [Wbudowane metody płatności](methods.md) - Lista dostępnych metod płatności
- [Składanie zamówienia API](../api.md) - Składanie zamówienia i płatność Dokumentacja API
- [Zarządzanie zamówieniami](../../admin/index.md) - Praca z zamówieniami
- [Przewodnik badawczy](index.md) - Testowanie płatności najlepszych praktyk

## Płacenie na stronie podziękowań

`sCommerce::payButton($lookup)` i bezpośrednie wywołania `payButton()` ponownie wczytują zamówienie. Wartość `int`, ciąg znaków lub tablica służą wyłącznie do wyszukania. Przekazane kwoty, waluta, właściciel, metoda, adresy URL i `payment_request` nie są wiążące. Przy `user_id > 0` właściciel musi być zalogowany w sklepie. Sesja administratora nie wystarczy. Gość potrzebuje niejawnego klucza `order` w żądaniu lub potwierdzenia z bieżącej sesji zakupu. Samo `$order->toArray()` nie daje dostępu.

Po zapisaniu zwykłego lub szybkiego zamówienia gościa sesja przechowuje do 20 skrótów kluczy. Wyświetlenie strony tylko je odczytuje. Błędny klucz `order` wyklucza użycie potwierdzenia z sesji. Numer wystarczy do wyszukania własnego zamówienia w tej samej sesji. W innej sesji wymagany jest niejawny klucz.

Dla wpłat otrzymanych, zwróconych, spornych i oczekujących na weryfikację nie ma przycisku płatności. Tylko zgodne metody otrzymują dokładne saldo. Nieznane kwoty częściowe wymagają uzgodnienia. Faktura używa waluty zamówienia. Przy braku wpłaty można pokazać zapisany link, lokalny formularz POST z ochroną CSRF lub instrukcję. Wyświetlenie nie może tworzyć płatności, odpytywać bramki, obsługiwać powiadomień, przekierowywać ani zmieniać stanu finansowego.

We własnych bramkach użyj `PaymentView::order()` i `PaymentView::data()`. Kontroler musi sprawdzić dostęp **przed** wyświetleniem numeru, pozycji i danych kontaktowych. `payButton()` nie chroni pozostałej części strony. Wyklucz ze wspólnej pamięci podręcznej dane i linki płatności oraz tokeny CSRF.

## Kwota do pobrania i zamknięte zamówienia

`PaymentFlow::summary()` oddziela bilans wpłat od kwoty, którą wolno pobrać.

- `outstandingMinor()` odejmuje wpłaty netto od kosztu zamówienia. Zwrot może zwiększyć saldo nawet po zamknięciu.
- `collectibleMinor()` wynosi zero dla zamówień anulowanych, zwróconych, oznaczonych jako usunięte lub usuniętych logicznie. Pozostałe, również zrealizowane, zachowują należne saldo.
- `receivableMinor()` dodatkowo odejmuje autoryzacje i płatności oczekujące ze wszystkich metod. To domyślna kwota wpłaty w panelu i limit na serwerze.

Blokada pobrania wyklucza nową wpłatę, obciążenie, link płatniczy, automatyczne rozliczenie offline i płatność ze zwrotu kaucji. Zwrot i anulowanie autoryzacji pozostają dostępne w granicach uprawnień i limitów. Obciążenie nie może przekroczyć autoryzacji ani należnego salda. Operator bez częściowego pobrania nie może zrealizować wyższej autoryzacji.

Po pełnym zwrocie za anulowane zamówienie kwota do pobrania pozostaje zerowa. Po częściowym zwrocie za aktywne zamówienie administrator może jawnie zapisać ponowną wpłatę. Nadpłata zeruje należność. Ponowne otwarcie uwzględnia wpłaty netto bez zmiany historii. Automatyczne rozliczenia i linki nie pobierają ponownie zwróconych kwot. Suma dla kilku operatorów nie zmienia danych dostępowych ani sposobu realizacji zwrotu.

Przed wpłatą lub obciążeniem serwer ponownie odczytuje zamówienie z blokadą wiersza. Powtórzone żądanie może zwrócić zapisany wynik. Po zamknięciu uzgodnienie może zapisać potwierdzone wcześniejsze obciążenie. Brak wyniku u operatora nie pozwala go powtórzyć. Spóźnione powiadomienia uzupełniają historię bez ponownego otwarcia pobrania.
