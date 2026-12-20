---
id: payments
title: Płatności
sidebar_position: 13
---

# Tworzenie własnych metod płatności

Powiązania kont, płatności mieszane, rezerwacje środków i serwerowe API zwrotów zewnętrznych opisuje [kontrakt zwrotów](refunds.md).

Ten przewodnik pokazuje, jak rozszerzyć obsługę płatności w sCommerce, aby podłączyć dowolną bramkę płatniczą lub wdrożyć własne zasady obsługi płatności.

## Przegląd

W ramach integracji płatności w sCommerce możesz wykonać poniższe czynności.

- Podłączyć zewnętrzną bramkę płatniczą, np. Stripe, PayPal lub LiqPay.
- Wdrożyć własną logikę płatności.
- Skonfigurować dane dostępowe i parametry w panelu administracyjnym.
- Obsługiwać kilka trybów pracy, w tym testowy i produkcyjny.
- Sprawdzać dane płatności i przetwarzać płatności.
- Wyświetlać własne przyciski i formularze płatności.

## Architektura metody płatności

### Główne komponenty

1. **`PaymentMethodInterface`** określa metody wymagane we wszystkich integracjach płatności.
2. **`BasePaymentMethod`** to abstrakcyjna klasa bazowa ze wspólnymi funkcjami.
3. **`sPaymentMethod`** to model przechowujący konfigurację płatności w bazie danych.
4. **`sCheckout`** to usługa służąca do rejestrowania i używania metod płatności.

### Cykl życia metody płatności

```
Rejestracja → Konfiguracja → Walidacja → Przetwarzanie → Zakończenie
```

## Tworzenie metody płatności

### Krok 1. Utwórz klasę metody płatności

Każda klasa metody płatności musi dziedziczyć po `BasePaymentMethod` i implementować interfejs `PaymentMethodInterface`.

**Przykład prostej płatności gotówką**

```php
<?php namespace Seiger\sCommerce\Payment;

use Seiger\sCommerce\Payment\BasePaymentMethod;

/**
 * Płatność gotówką
 *
 * Prosta metoda płatności gotówką, np. przy odbiorze.
 */
class CashPayment extends BasePaymentMethod
{
    /**
     * Zwraca unikalną nazwę metody płatności.
     *
     * Ta nazwa służy jako identyfikator w systemie.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'cash';
    }

    /**
     * Zwraca opis metody płatności w panelu administracyjnym.
     *
     * Opis pojawia się na liście metod płatności.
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
     * Sprawdza dane płatności.
     *
     * Zwraca true, jeśli dane są prawidłowe.
     *
     * @param array $data
     * @return bool
     */
    public function validatePayment(array $data): bool
    {
        return true; // Płatność gotówką nie wymaga weryfikacji.
    }

    /**
     * Definiuje pola danych dostępowych w panelu administracyjnym.
     *
     * Zwraca pustą tablicę, jeśli dane dostępowe nie są wymagane.
     *
     * @return array
     */
    public function defineCredentials(): array
    {
        return [];
    }

    /**
     * Definiuje pola ustawień w panelu administracyjnym.
     *
     * Pola pojawiają się w konfiguracji metody płatności.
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
     * Generuje kod HTML przycisku płatności.
     *
     * Zwraca kod HTML przycisku wyświetlanego w sklepie.
     *
     * @param int|string|array $data Identyfikator zamówienia, klucz zamówienia lub tablica danych zamówienia
     * @return string
     */
    public function payButton(int|string|array $data): string
    {
        return ''; // Płatność gotówką nie wymaga przycisku.
    }

    /**
     * Obsługuje płatność.
     *
     * System wywołuje tę metodę podczas przetwarzania płatności.
     * Zwraca true przy powodzeniu, false w razie błędu lub tablicę z dodatkowymi danymi, np. adresem URL przekierowania.
     *
     * @param array $data
     * @return bool|array
     */
    public function processPayment(array $data): bool|array
    {
        return true; // Przyjmij zamówienie. Wpłatę zarejestruj osobno.
    }
}
```

### Krok 2. Rozszerz metodę o integrację z bramką płatniczą

**Przykład integracji z bramką Stripe**

```php
<?php namespace YourNamespace\Payment;

use Seiger\sCommerce\Payment\BasePaymentMethod;

/**
 * Integracja z bramką płatniczą Stripe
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
     * Definiuje pola danych dostępowych. Zadbaj o bezpieczne przechowywanie tych danych w integracji.
     * Zwykle są to klucze API i klucze tajne.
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
     * Definiuje ustawienia metody płatności.
     * Te opcje pozwalają skonfigurować metodę płatności.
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
                        'placeholder' => 'Zakup w sklepie',
                    ],
                ],
            ],
        ];
    }

    /**
     * Definiuje dostępne tryby działania metody płatności.
     * Typowe tryby to 'test' i 'production'.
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

Przykładowa klasa abstrakcyjna pokazuje konfigurację i wyświetlanie bez zmiany danych. Zaimplementuj `processPayment()` w klasie pochodnej.

Użyj zapisanej kwoty, waluty i środowiska. Zarezerwuj próbę płatności przed wywołaniem operatora. Przy ponowieniu użyj tego samego klucza idempotencji. Zapisuj w rejestrze tylko potwierdzony wynik.

### Krok 3. Zarejestruj metodę płatności

Zaimplementuj `PaymentMethodInterface`. W ustawieniach płatności wybierz **Zarejestruj dostępne metody** z uprawnieniem `scommerce_payments_manage`. Skonfiguruj i włącz instancję w `s_payment_methods` przez panel. Samo otwarcie listy nie rejestruje metod.

## Interfejs metody płatności

### Wymagane metody

#### `getName(): string`

Zwraca unikatowy identyfikator metody płatności.

```php
public function getName(): string
{
    return 'stripe'; // Musi być unikalna
}
```

#### `getType(): string`

Zwraca nazwę wyświetlaną w panelu administracyjnym.

```php
public function getType(): string
{
    return "<b>Stripe</b> (stripe)";
}
```

#### `getIdentifier(): string`

Zwraca nazwę połączoną z identyfikatorem. Klasa `BasePaymentMethod` robi to automatycznie.

#### `validatePayment(array $data): bool`

Sprawdza dane dotyczące płatności przed przetwarzaniem.

```php
public function validatePayment(array $data): bool
{
    return !empty($data['order']);
}
```

#### `processPayment(array $data): array|bool`

Przetwarza płatność. Zwróć `true`, `false` lub tablicę ze szczegółami.

Od wersji 1.4.0 `$data['checkout_context']` zawiera zaufany kontekst zamówienia zarówno z formularza, jak i z linków do płatności przekazujących `order`. Jeśli `environment` ma wartość `test`, użyj danych dostępowych do środowiska testowego. W pozostałych przypadkach użyj danych produkcyjnych. Nigdy nie dokonuj tego wyboru na podstawie bieżącego użytkownika ani danych żądania. Zobacz [Zaufany kontekst zamówienia](../events.md#zaufany-kontekst-zamówienia).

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

Wyświetlaj tylko zapisane zamówienie po sprawdzeniu uprawnień. Sama wskazówka do wyszukiwania nie daje gościowi dostępu. Zasady wyświetlania opisano poniżej.

```php
public function payButton(int|string|array $data): string
{
    $order = \Seiger\sCommerce\Payment\PaymentView::order($data, $this->getIdentifier());
    if (!$order || ($stored = \Seiger\sCommerce\Payment\PaymentView::data($order, $this)) === null) {
        return '';
    }
    // Ten widok nie może wywoływać usług operatora ani zmieniać zamówienia.
    return view('payment.instructions', ['order' => $stored])->render();
}
```

#### `defineCredentials(): array`

Określa pola danych dostępowych (klucze API, sekrety) do konfiguracji w panelu administracyjnym.

```php
public function defineCredentials(): array
{
    return [
        'api_keys' => [
            'label' => 'Klucze API',
            'fields' => [
                'api_key' => [
                    'type' => 'password',
                    'label' => 'Klucz API',
                    'name' => 'api_key',
                    'value' => $this->credentials['api_key'] ?? '',
                ],
            ],
        ],
    ];
}
```

Przy zapisie metody płatności w panelu sCommerce wywołuje `prepareCredentials(array $data): string` i zapisuje zwrócony JSON. Klasa `BasePaymentMethod` już implementuje tę metodę i zachowuje tylko pola zadeklarowane w `defineCredentials()`. Klasa, która nie dziedziczy po `BasePaymentMethod`, również musi udostępnić tę metodę, chociaż `PaymentMethodInterface` nie deklaruje jej w wersjach 1.x.

Dane dostępowe są przechowywane w `s_payment_methods.credentials`. Od wersji 1.3.15 migracja `2026_10_20_000001_rename_payment_method_credentials_column` zmienia nazwę starej kolumny, która zaczynała się literą cyrylicy U+0441. Odczytuj i zapisuj dane dostępowe przez model, używając `sPaymentMethod::CREDENTIALS`. Zarówno przed migracją, jak i po niej model przypisuje obie pisownie do istniejącej kolumny. Wdróż zaktualizowany kod przed uruchomieniem migracji. Po migracji bezpośrednie zapytania SQL i starszy kod omijający model muszą używać nowej nazwy kolumny. Jeśli obie kolumny już istnieją, migracja kopiuje wartości tylko do pustych pól `credentials`. W razie rozbieżności zachowuje starą kolumnę i zapisuje w dzienniku identyfikatory odpowiednich metod płatności, aby umożliwić ręczne rozwiązanie konfliktów.

#### `defineSettings(): array`

Określa pola ustawień widoczne w panelu administracyjnym.

```php
public function defineSettings(): array
{
    return [
        'options' => [
            'label' => 'Opcje',
            'fields' => [
                'auto_capture' => [
                    'type' => 'checkbox',
                    'label' => 'Automatyczne pobranie środków',
                    'name' => 'auto_capture',
                    'value' => $this->getSettings()['auto_capture'] ?? 1,
                ],
            ],
        ],
    ];
}
```

#### `defineAvailableModes(): array`

Określa dostępne tryby pracy (testowy i produkcyjny).

```php
public function defineAvailableModes(): array
{
    return [
        'test' => 'Tryb testowy',
        'production' => 'Tryb produkcyjny',
    ];
}
```

## Typy pól konfiguracyjnych

### Pole tekstowe

```php
[
    'type' => 'text',
    'label' => 'Etykieta',
    'name' => 'field_name',
    'value' => $this->settings['field_name'] ?? '',
    'placeholder' => 'Wpisz wartość',
]
```

### Pole hasła

```php
[
    'type' => 'password',
    'label' => 'Tajny klucz API',
    'name' => 'api_secret',
    'value' => $this->credentials['api_secret'] ?? '',
]
```

### Wielowierszowe pole tekstowe

```php
[
    'type' => 'textarea',
    'label' => 'Opis',
    'name' => 'description',
    'value' => $this->settings['description'] ?? '',
    'rows' => 5,
]
```

### Pole wyboru

```php
[
    'type' => 'checkbox',
    'label' => 'Włącz funkcję',
    'name' => 'feature_enabled',
    'value' => $this->settings['feature_enabled'] ?? 0,
]
```

### Lista rozwijana

```php
[
    'type' => 'select',
    'label' => 'Wybierz opcję',
    'name' => 'option',
    'value' => $this->settings['option'] ?? 'default',
    'options' => [
        'option1' => 'Opcja 1',
        'option2' => 'Opcja 2',
    ],
]
```

### Wybór wielokrotny

System zapisuje wybrane wartości jako listę. Na końcu `name` dopisz `[]`.

```php
[
    'type' => 'multiselect',
    'label' => 'Statusy zamówień',
    'name' => 'statuses[]',
    'value' => $this->getSettings()['statuses'] ?? [],
    'options' => \Seiger\sCommerce\Models\sOrder::listOrderStatuses(),
]
```

## Rejestrowanie płatności (API rejestru)

Każda płatność za zamówienie to wpis w rejestrze płatności (`s_order_payments`). System oblicza `s_orders.payment_status` na podstawie rejestru. Nigdy nie zapisuj tego pola bezpośrednio. Wyniki płatności zapisuj przez `Seiger\sCommerce\Payment\PaymentFlow`.

```php
use Seiger\sCommerce\Payment\LedgerEntry;
use Seiger\sCommerce\Payment\PaymentFlow;

$flow = new PaymentFlow();

// Postać ogólna z jednym wywołaniem na każdy przepływ środków i każdą zmianę statusu.
$result = $flow->record($order, new LedgerEntry(
    kind: 'final',               // deposit | final | manual | refund
    status: 'captured',          // zobacz tabelę statusów poniżej
    amount: 49.90,               // wartość dodatnia, przy zwrocie oznacza zwracaną kwotę
    currency: 'EUR',             // musi odpowiadać $order->currency
    provider: 'mypsp-live',      // przestrzeń nazw konta i środowiska operatora
    providerRef: 'pay_123',      // identyfikator płatności, zwrotu lub obciążenia u operatora
    metadata: ['event_id' => 'evt_456'],
));

// Metody pomocnicze.
$flow->recordAuthorized($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordCaptured($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordFailed($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordCanceled($order, 'mypsp-live', 'pay_123');
$flow->recordRefunded($order, 10.00, 'EUR', 'mypsp-live', 're_789', 'pay_123');
$flow->recordDisputed($order, 'mypsp-live', 'pay_123');

$summary = $flow->summary($order); // sumy w najmniejszych jednostkach waluty i wyliczony status płatności
```

`record()` zwraca `LedgerResult` z polami `payment` (wpis), `created`, `changed` i `previousStatus`. Metoda `recordCaptured()` zachowuje dotychczasową sygnaturę i zwraca kolejny numer płatności.

### Statusy

| Status | Znaczenie |
|---|---|
| `pending` | Rozpoczęto płatność, wynik jeszcze nie jest znany |
| `authorized` | Środki zarezerwowano, ale jeszcze ich nie pobrano |
| `captured` | Otrzymano środki |
| `failed`, `rejected`, `expired`, `canceled` | Nie otrzymano środków |
| `refunded`, `partially_refunded` | Dla wpisu `refund` oznacza zwrot środków. Dla wpisu płatności oznacza zmianę wykonaną dawną metodą w panelu |
| `disputed` | Klient zakwestionował płatność |

### Idempotentność i zmiany statusu

Para `(provider, providerRef)` identyfikuje wpis. Można bezpiecznie powtórzyć wywołanie z tą samą parą.

- Ten sam status nie powoduje zmian ani zdarzeń.
- Dozwolona zmiana statusu aktualizuje istniejący wpis.
- Niedozwoloną zmianę (np. spóźnione `failed` po `captured`) system ignoruje i zapisuje w dzienniku jako ostrzeżenie.
- Użycie tej samej pary z innym zamówieniem, rodzajem operacji (kind), kwotą, walutą lub płatnością źródłową zwrotu powoduje wyjątek `LedgerConflictException`.
- Waluta inna niż waluta zamówienia powoduje wyjątek `InvalidArgumentException`.

| Z → do | `authorized` | `captured` | `failed`, `rejected`, `expired`, `canceled` | `refunded`, `partially_refunded` | `disputed` |
|---|---|---|---|---|---|
| `pending` | tak | tak | tak | tylko wpisy zwrotów | nie |
| `authorized` | – | tak | tak | nie | nie |
| `captured` | nie | – | nie | tylko formularz w panelu | tak |
| `disputed` | nie | tak (wygrany spór) | nie | tak (przegrany spór) | – |
| `failed`, `rejected`, `expired`, `canceled` | nie | tak (spóźnione potwierdzenie sukcesu) | – | nie | nie |

Wpisy zwrotów mają początkowo status `pending` lub `refunded` i nigdy nie przechodzą do `authorized` ani `captured`. Metody `recordCanceled()` i `recordDisputed()` zmieniają istniejący wpis. Dla nieznanego identyfikatora referencyjnego zgłaszają `OutOfBoundsException`. Zwróć wtedy operatorowi błąd, po którym ponowi próbę.

Bez `providerRef` każde wywołanie dodaje nowy wpis. Korzystaj z tego tylko przy ręcznym zapisie.

### Wybór `provider` i `providerRef`

- `provider` to klucz o długości do 32 znaków zapisany małymi literami (`a-z`, `0-9`, `_ . : -`). Dla każdego konta operatora płatności (PSP) i każdego środowiska stosuj osobny klucz, np. `mypsp-live` i `mypsp-test`. Wtedy identyczne identyfikatory w środowiskach testowym i produkcyjnym nie będą ze sobą kolidować.
- `providerRef` to identyfikator operacji finansowej u operatora, np. identyfikator zlecenia płatności (payment intent), obciążenia (charge), transakcji lub zwrotu. Przy każdej zmianie statusu tej płatności używaj tego samego identyfikatora. Nie używaj identyfikatora zdarzenia webhooka, ponieważ jedna płatność może generować wiele zdarzeń. W razie potrzeby przechowuj ich identyfikatory w `metadata`.
- Przy zwrocie przekaż `providerRef` pierwotnej płatności jako `parentProviderRef`. Płatność musi dotyczyć tego samego zamówienia, waluty i operatora.

### Metadane

`metadata` to obiekt JSON o rozmiarze do 64 KB. Klucz `_ledger` jest zarezerwowany. sCommerce przechowuje w nim płatność źródłową zwrotu, kontekst zakresu zdarzeń (source, actor, correlation, causation, integration actor) i historię statusów. Przy zmianie statusu zachowuje istniejące klucze.

W `environment` (`live` lub `test`) podaj środowisko zdarzenia u operatora. Jeśli wartość jest podana i różni się od [środowiska zamówienia](../events.md#zaufany-kontekst-zamówienia), `record()` zgłasza `InvalidArgumentException`. Dzięki temu płatność testowa nigdy nie oznaczy zamówienia produkcyjnego jako opłaconego.

### Status płatności zamówienia

Podczas synchronizacji sCommerce oblicza `payment_status` w walucie zamówienia. Jeśli status się zmieni, zapis modelu wywołuje `sCommerce.OrderPaymentStatusChanged`.

- Suma otrzymanych środków uwzględnia płatności o statusach `captured`, `disputed`, `refunded` i `partially_refunded`.
- Suma zwróconych środków uwzględnia wpisy `refund` i starsze wpisy płatności o statusie `refunded`.
- Każda zakwestionowana płatność nadaje zamówieniu status `disputed`.
- Po [zmianie waluty](../currencies.md) płatności zachowują pierwotne kwoty i waluty. `PaymentFlow::summarize()` grupuje wpisy według waluty i raz dla każdej grupy zaokrągla różnicę między wpłatami i zwrotami. Kursy z `manager_info.payment_exchange` obowiązują także po zmianie kursów sklepu. Wpisy w obcej walucie bez zapisanego kursu są pomijane, a ich kody walut trafiają do `ignoredCurrencies`.

Jeśli pracownik oznaczy płatność jako częściowo zwróconą bez zapisania kwoty zwrotu, zamówienie będzie widoczne jako częściowo zwrócone, ale sumy pozostaną bez zmian.

Jeśli zamówienie ma wpisy w rejestrze płatności, sCommerce przelicza status po zapisaniu zmiany sumy lub waluty. Podwyższenie sumy opłaconego zamówienia może oznaczać konieczność dopłaty, a obniżenie może spowodować nadpłatę. Edycja towarów zachowuje koszt dostawy i inne opłaty. Jeśli użytkownik jednocześnie ustawi status ręcznie i poda powód, sCommerce pominie przeliczenie przy tym zapisie. Do wprowadzenia faktycznie otrzymanej kwoty służy opcja **Zarejestruj płatność**.

Rejestr wywołuje `sCommerce.PaymentRecorded` i `sCommerce.PaymentStatusChanged` (zobacz [Zdarzenia](../events.md)).

## Webhooki

### Adres URL wywołania zwrotnego

sCommerce przyjmuje wywołania zwrotne operatorów na wbudowanej trasie.

```php
route('payment.callback', ['method' => 'mypsp']);                                  // /payment-callback/mypsp
route('payment.callback.identified', ['method' => 'mypsp', 'identifier' => 'eu']); // /payment-callback/mypsp/eu
```

Jeśli tę samą klasę płatności skonfigurowano kilka razy z różnymi identyfikatorami, np. dla dwóch kont, użyj adresu URL z identyfikatorem. Żądanie trafi wyłącznie do wpisu z tym identyfikatorem. W klasie metody płatności `sCommerce::paymentCallbackUrl($this)` zwraca właściwy adres do wyświetlenia w ustawieniach lub przekazania operatorowi. Trasy nie sprawdzają CSRF, dlatego metoda musi samodzielnie uwierzytelnić każde żądanie.

Wyłączone metody nadal otrzymują wywołania zwrotne, ponieważ operatorzy wciąż przesyłają powiadomienia o zwrotach i sporach dotyczących wcześniejszych płatności.

### Implementacja `WebhookPaymentMethodInterface`

Zaimplementuj interfejs `Seiger\sCommerce\Interfaces\WebhookPaymentMethodInterface`.

- `matchesWebhook(Request $request): bool` służy do rozpoznania metody, gdy adres URL jej nie wskazuje. Funkcja powinna działać szybko i bez skutków ubocznych.
- `handleWebhook(Request $request): Response` sprawdza żądanie, zapisuje wynik w rejestrze i zwraca odpowiedź oczekiwaną przez operatora.

Obsługa odbywa się w zakresie zdarzeń ze źródłem `payment_callback`. Poniższy przykład przedstawia kompletną obsługę operatora podpisującego treść JSON algorytmem HMAC-SHA256.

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
        // Utwórz tu płatność u operatora i przekaż $data['identifier'] w metadanych jako order_key.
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
                'label' => 'Klucze',
                'fields' => [
                    'webhook_secret' => [
                        'type' => 'password',
                        'label' => 'Tajny klucz webhooka',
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

        // Klucz zamówienia to losowy identyfikator generowany przez sCommerce dla operatorów płatności.
        $order = sOrder::query()->where('identifier', (string)($event['order_key'] ?? ''))->first();
        if (!$order) {
            return response('UNKNOWN ORDER', 200); // Ponowienie nic tu nie zmieni.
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
            // Błąd trwały. Zapisz go w dzienniku do ręcznej weryfikacji i zatrzymaj ponowienia po stronie operatora.
            Log::channel('scommerce')->error('Example PSP webhook rejected', ['event_id' => $metadata['event_id'], 'error' => $e->getMessage()]);
            return response('REJECTED', 200);
        } catch (\OutOfBoundsException) {
            // Płatność nie została jeszcze zarejestrowana. Poproś operatora o ponowienie próby później.
            return response('RETRY', 503);
        }

        return response('OK', 200);
    }
}
```

### Idempotentność i ponawianie prób

Operatorzy ponawiają wywołania zwrotne i mogą je dostarczać w innej kolejności. Dzięki idempotentności `record()` dla pary `(provider, providerRef)` powtórne wywołanie niczego nie zmienia. Zwracaj odpowiedź 2xx dla duplikatów i żądań, których ponowienie nie naprawi. Odpowiedź 5xx zwracaj tylko w przypadku problemów przejściowych. Gdy procedura obsługi zgłosi wyjątek, dyspozytor zwróci `500 CALLBACK ERROR`.

Nigdy nie zapisuj `s_orders.payment_status` ani innych kolumn zamówienia bezpośrednio z webhooka. Zarejestruj płatność i pozwól sCommerce obliczyć status zamówienia.

### Starsze procedury obsługi

Nadal działają klasy definiujące `handleWebhook()` bez parametrów lub metody dopasowania `canHandleWebhook()`, `matchWebhook()` albo `webhookMatches()`. Raz na żądanie sCommerce zapisuje w dzienniku ostrzeżenie o przestarzałym rozwiązaniu. Wbudowane rozpoznawanie podpisów Stripe, WayForPay i Portmone pozostaje włączone, dopóki `basic.legacy_webhook_signatures` ma wartość `1` (domyślną w 1.x). W wersji 2.0 zostanie usunięte.

### Śledzenie wyników

Aby reagować na płatności, użyj `sCommerce.PaymentRecorded`, `sCommerce.PaymentStatusChanged` i `sCommerce.OrderPaymentStatusChanged` (zobacz [Zdarzenia](../events.md)).

## Operacje na płatnościach w panelu administracyjnym

Od wersji 1.4.0 na stronie zamówienia w panelu administracyjnym sekcja **Płatności** pokazuje wpisy z rejestru zamówienia. Po zaimplementowaniu opcjonalnych interfejsów metoda płatności może dodać przyciski **Pobierz**, **Zwróć** i **Anuluj płatność**. Implementuj tylko operacje obsługiwane przez operatora.

| Interfejs | Metoda | Kiedy przycisk jest widoczny |
|---|---|---|
| `CapturablePaymentMethodInterface` | `capture(sOrder, sOrderPayment, ?float $amount, string $idempotencyKey)` | Dla wpisów `authorized`. Wartość `$amount` równa `null` oznacza pobranie całej autoryzowanej kwoty |
| `RefundablePaymentMethodInterface` | `refund(sOrder, sOrderPayment, float $amount, string $reason, string $idempotencyKey)` | Dla wpisów `captured`, jeśli pozostała kwota do zwrotu |
| `CancelablePaymentMethodInterface` | `cancel(sOrder, sOrderPayment, string $reason, string $idempotencyKey)` | Dla wpisów `pending` i `authorized` |

Interfejsy znajdują się w `Seiger\sCommerce\Interfaces` i rozszerzają `PaymentMethodInterface`. Każda metoda zwraca `Seiger\sCommerce\Payment\PaymentOperationResult`.

```php
new PaymentOperationResult(
    outcome: 'succeeded',      // succeeded | pending | failed
    providerRef: 're_789',     // identyfikator zwrotu lub pobrania środków u operatora
    message: '',               // można bezpiecznie wyświetlić w panelu
    metadata: [],              // zapisywane we wpisie w rejestrze płatności
);
```

Przycisk pojawia się tylko wtedy, gdy metoda implementuje odpowiedni interfejs, wpis pozwala na daną operację, a pracownik ma `exec_module` oraz odpowiednie uprawnienie `scommerce_payment_capture`, `scommerce_payment_refund` lub `scommerce_payment_cancel`. Migracja tworzy te uprawnienia i przyznaje je roli administratora. Wpisy metod bez tych interfejsów są dostępne tylko do odczytu.

```php
use Seiger\sCommerce\Interfaces\RefundablePaymentMethodInterface;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Models\sOrderPayment;
use Seiger\sCommerce\Payment\BasePaymentMethod;
use Seiger\sCommerce\Payment\PaymentOperationResult;

class MyPspPayment extends BasePaymentMethod implements RefundablePaymentMethodInterface
{
    // Pominięto getName(), processPayment() i pozostałe metody.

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
        ], ['idempotency_key' => $idempotencyKey]); // Ten sam klucz oznacza ten sam zwrot u operatora.

        return match ($response->status) {
            'succeeded' => new PaymentOperationResult('succeeded', $response->id),
            'pending' => new PaymentOperationResult('pending', $response->id),
            default => new PaymentOperationResult('failed', $response->id, 'Operator odrzucił zwrot środków.'),
        };
    }
}
```

sCommerce wykonuje operację w kilku krokach.

1. Sprawdza sesję pracownika w panelu, token CSRF, uprawnienia i jednorazowy token formularza (nonce) powiązany z zamówieniem, płatnością i działaniem.
2. Po zablokowaniu zamówienia sprawdza wpis i rezerwuje kwotę. Zwrot nie może przekroczyć pobranej kwoty pomniejszonej o zwroty już zapisane, oczekujące na potwierdzenie i w trakcie realizacji. System zapisuje operację w `s_payment_operations` z kluczem `{action}/{orderId}/{paymentId}/{nonce}`, który przekazuje także jako `$idempotencyKey`. Zwalnia blokadę bazy przed wywołaniem operatora.
3. Zapisuje wynik przez `PaymentFlow` zgodnie z rodzajem operacji i jej statusem.
   - Zwrot `succeeded` tworzy wpis `refund` o statusie `refunded`. Pole `providerRef` zawiera identyfikator zwrotu, a `parentProviderRef` wskazuje pierwotną płatność. Po udanym zwrocie metoda musi zwrócić identyfikator tego zwrotu u operatora.
   - Zwrot `pending` tworzy wpis `refund` o statusie `pending`. Później webhook zapisuje `refunded` (lub `failed`) z tym samym `providerRef`. Bez `providerRef` kwota pozostaje zarezerwowana w operacji.
   - Pobranie środków `succeeded` zmienia status tego samego wpisu na `captured`. Przy częściowym pobraniu kwota wpisu zmienia się na faktycznie pobraną, a kwota autoryzowana trafia do `metadata._ledger.authorized_amount`.
   - Anulowanie `succeeded` zmienia status wpisu na `canceled`.
   - Pobranie lub anulowanie o statusie `pending` oraz każdy wynik `failed` pozostawiają wpisy w rejestrze bez zmian.
4. Ponowne przesłanie tego samego formularza zwraca zapisaną operację bez wywoływania operatora. Ten sam nonce z inną kwotą lub przyczyną powoduje konflikt i odrzucenie żądania.

Jeśli wywołanie operatora zgłosi wyjątek (np. przekroczenie czasu po wysłaniu żądania), operacja otrzymuje status `unknown`. sCommerce utrzymuje rezerwację kwoty i nigdy nie ponawia próby bez sprawdzenia wyniku. Zaimplementuj `PaymentOperationLookupInterface::findPaymentOperation(PaymentOperationRequest $request)`, aby sCommerce mógł zapytać operatora o operację według klucza idempotentności. Zwróć wynik lub `null`, jeśli masz pewność, że operator nie otrzymał żądania. Wtedy system wyśle je ponownie z tym samym kluczem. Co 15 minut ukryte zadanie sTask **Uzgadnianie płatności** kończy oczekujące operacje na podstawie rejestru i odpytuje operatora o te z nieznanym wynikiem.

Jeżeli metoda ma już własny trwały magazyn operacji (np. w pakiecie integracji finansowej), implementuje zamiast tego `DelegatedPaymentOperationsInterface`. Wówczas sCommerce sprawdza zabezpieczenia panelu i przekazuje `PaymentOperationRequest` do `runPaymentOperation()` bez tworzenia drugiej operacji. Implementacja musi samodzielnie eliminować duplikaty na podstawie `idempotencyKey`, rezerwować kwotę, ustalać nieznane wyniki i zapisywać potwierdzone operacje finansowe przez `PaymentFlow`. Metoda `supportsPaymentOperation($action)` określa, które przyciski wyświetlić.

### Częściowe pobranie środków za produkty na wagę

Jeśli ostateczna cena jest znana dopiero po zważeniu towaru, przy składaniu zamówienia autoryzuj szacowaną kwotę, a następnie pobierz kwotę rzeczywistą. Gdy `supportsPartialCapture()` zwraca `true`, przy przycisku **Pobierz** pojawia się pole z kwotą autoryzowaną ograniczoną do bieżącej kwoty pozostałej do zapłaty. Kwota musi być dodatnia i nie może przekraczać autoryzowanej. Metoda `capture()` otrzymuje ją jako `$amount`, a operator zwalnia pozostałą część blokady. Metody zwracające `false` pobierają wyłącznie całą autoryzowaną kwotę. Jeśli po zważeniu cena przekracza tę kwotę, pobierz autoryzowaną kwotę, a na resztę wystaw link do płatności (zobacz [Harmonogramy płatności](#harmonogramy-płatności-zaliczka-i-dopłata)).

Jeśli operator najpierw powiadomi o pobraniu środków przez webhook, zapis przebiega tak samo. Wywołanie `PaymentFlow::record()` ze statusem `captured`, wartością `providerRef` z autoryzacji i niższą kwotą przekształca wpis `authorized` w częściowe pobranie środków. System ignoruje późniejsze powtórzenie pierwotnej autoryzacji.

### Limit autoryzacji i rzeczywiste ilości produktów na miarę

Przy cięciu lub ważeniu towaru ilość może przekroczyć zamówioną w granicach tolerancji danej pozycji (zobacz [Ilości mierzone](../measured-quantities.md#rzeczywiste-ilości)). Metoda `sOrder::authorizationCeiling()` zwraca wartość zamówienia powiększoną dla każdej mierzonej pozycji z tolerancją o iloczyn kwoty pozycji i tolerancji, zaokrąglony do centów metodą half up. Metoda z autoryzacją i późniejszym pobraniem środków może opcjonalnie autoryzować kwotę do tego limitu. Dotychczasowe metody zachowują swoje kwoty. Jeśli rzeczywista ilość zmieni wartość zamówienia, pobierz nową kwotę, dolicz różnicę do ostatniej płatności w harmonogramie lub zwróć nadpłatę.

### Rejestrowanie płatności offline

Gotówkę i przelewy bankowe rejestruje pracownik, ponieważ nie obsługuje ich operator. Dla zamówienia opłacanego metodą offline implementującą `OfflineSettlementPaymentMethodInterface` (np. **Gotówka** lub **Przelew na konto**) w panelu dostępne są dwie operacje.

- **Zarejestruj płatność** — wpisz otrzymaną kwotę (do wysokości pozostałej należności) i opcjonalnie numer pokwitowania lub notatkę. Powstaje wpis `captured` z nazwą metody w `provider`. Jeśli kwota mieści się w nieopłaconej części zaliczki, rodzaj wpisu to `deposit`, w przeciwnym razie `final`.
- **Zarejestruj zwrot** — wpisz kwotę zwróconą klientowi, np. po zważeniu lżejszego produktu lub obniżeniu ceny. Nie może przekraczać kwoty otrzymanej tą metodą. Powstaje wpis `refund` ze statusem `refunded`.

Obie operacje wymagają uprawnienia `scommerce_payment_record`. Identyfikator wpisu w rejestrze powstaje z nonce formularza. Ponowne przesłanie tego samego formularza nie tworzy nowego wpisu, a przesłanie go z inną kwotą zostanie odrzucone. Późniejsze automatyczne rozliczenie offline obejmuje tylko nieopłaconą część.

Obsługę sprawdzisz przez `sCommerce::supportsIntegration('payment-capabilities')`.

## Harmonogramy płatności (zaliczka i dopłata)

Domyślnie system pobiera od razu całą kwotę zamówienia. Procedura obsługi `sCommerce.ResolvePaymentSchedule` może podzielić ją na części przed pierwszym zapisem zamówienia, zarówno zwykłego, jak i szybkiego.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolvePaymentSchedule', function (array $payload) {
    $order = $payload['order']; // niezapisany obiekt sOrder
    if (!str_starts_with((string)($order->products[0]['sku'] ?? ''), 'SRV-')) {
        return;
    }

    $deposit = round($order->cost * 0.3, 2);
    $payload['schedule'] = [
        ['kind' => 'deposit', 'amount' => $deposit, 'due' => 'checkout', 'label' => 'Zaliczka na rezerwację'],
        ['kind' => 'final', 'amount' => round($order->cost - $deposit, 2), 'due' => 'on_status:8'],
    ];
});
```

| Klucz | Wartości |
|---|---|
| `kind` | `deposit` lub `final`. Rodzaje mogą się powtarzać |
| `amount` | Liczba dodatnia. Suma części musi odpowiadać wartości zamówienia z tolerancją 0,01 |
| `due` | `checkout` — płatność przy składaniu zamówienia. `manual` — płatność przez link w dowolnym momencie. `on_status:<int>` — płatność po osiągnięciu przez zamówienie wskazanego statusu |
| `label` | Opcjonalny tekst dla pracowników i do wiadomości e-mail |

sCommerce sprawdza harmonogram i zapisuje go w `payment_info.schedule` ze stałymi identyfikatorami części. Błędny harmonogram przerywa składanie zamówienia przed jego zapisem i pobraniem środków. System nigdy nie pobiera wtedy automatycznie całej kwoty.

Serwer zawsze sam oblicza kwotę do zapłaty i przekazuje ją do `processPayment()` i `payButton()` jako `payment_request`.

```php
[
    'kind' => 'deposit',
    'amount' => 30.0,
    'currency' => 'EUR',
    'orderIdentifier' => 'kq3...',   // s_orders.identifier
    'scheduleItem' => '1',
    'key' => 'installment/15/1/3000', // stały dla tego samego zamówienia, pozycji i kwoty
]
```

- Przy składaniu zamówienia system żąda tylko części z terminem `checkout`. Jeśli pierwsza nieopłacona część przypada później, nie wywołuje `processPayment()`.
- `sCheckout::payOrder()` wymaga zapisanego `order` oraz uprawnień właściciela lub nieprzewidywalnego klucza dostępu dla gościa. Dane dla bramki pochodzą z zapisanych danych zamówienia. System odrzuca pola finansowe przesłane przez klienta. Zobacz [Ponowna płatność za zapisane zamówienie](../api.md#ponowna-płatność-za-zapisane-zamówienie).
- `sCommerce::payButton()` dla każdego sposobu wyszukania zamówienia ponownie je wczytuje, sprawdza dostęp, a następnie oblicza należność na podstawie rejestru. Dla zamówień opłaconych lub niedostępnych nie udostępnia płatności. Ignoruje kwoty i payment_request z tablicy.
- Płatności otrzymane, autoryzowane i oczekujące są przypisywane kolejno do części harmonogramu. Jeśli wpłacono już część raty, system żąda tylko pozostałej kwoty. Zwrot nie otwiera ponownie raty. Ponowne pobranie wymaga nowego jawnego żądania.
- Ostatnia część uwzględnia zmiany wartości po złożeniu zamówienia. Wynosi tyle, ile bieżąca wartość zamówienia pomniejszona o poprzednie części. Dopłata ją zwiększa, niższa cena po zważeniu zmniejsza, a wcześniejsze części pozostają zgodne z ustaleniami. Panel pokazuje skorygowaną kwotę.
- Dla metod z `InstallmentPaymentMethodInterface` funkcja `payOrder()` oblicza na podstawie rejestru następną część lub dokładną kwotę pozostałą do zapłaty. Jeśli środki już otrzymano lub zarezerwowano, system nie żąda ponownie całej kwoty. Nieznana kwota starszej płatności częściowej wymaga uzgodnienia. Działanie `payButton()` opisano osobno.

Metody płatności muszą potwierdzić, że pobierają `payment_request.amount`, implementując interfejs znacznikowy `InstallmentPaymentMethodInterface`, i rejestrować każdą płatność z żądanym `kind`. Formularz zamówienia i linki do płatności odrzucają zamówienia z harmonogramem dla pozostałych metod. Metody offline (gotówka, przelew na konto) obsługują harmonogramy.

`PaymentFlow::summary($order)` zwraca podsumowanie, `outstandingMinor()` (pozostałą należność), `overpaidMinor()` i `nextInstallment`. Metoda `PaymentSchedule::nextPayment($order, $summary)` zwraca następną płatność do pobrania dla zamówień z harmonogramem i bez niego. Obsługę sprawdzisz przez `sCommerce::supportsIntegration('payment-schedule')`.

## Automatyczne rozliczanie płatności offline

Płatności gotówką przy odbiorze i przelewy bankowe można automatycznie rejestrować jako opłacone, gdy zamówienie osiągnie wybrany status. W ustawieniach metody **Gotówka** lub **Przelew na konto** wybierz statusy w polu **Oznacz jako opłacone przy statusie zamówienia**, np. *Dostarczono*. Domyślnie pole jest puste, a funkcja wyłączona.

Po osiągnięciu wybranego statusu przez zamówienie z taką metodą płatności sCommerce zapisuje pozostałą należność jako jedną płatność `final`.

- Pole `provider` zawiera nazwę metody (`cash`, `bank_invoice`), a `providerRef` ma wartość `settle/{orderId}/{status}`. Ponowne ustawienie tego statusu nigdy nie tworzy drugiej płatności.
- `metadata` zawiera `source: offline_settlement` i `trigger_status`. Zdarzenia przekazują jako źródło `offline_settlement`.
- System zapisuje tylko pozostałą należność, uwzględnia więc zaliczkę wpłaconą online.
- Jeśli wystąpił zwrot, trwa operacja płatnicza lub zamówienie jest już całkowicie opłacone, system niczego nie zapisuje.
- System uwzględnia również płatności częściowe zapisane przyciskiem **Zarejestruj płatność**.

Automatyczne rozliczenie zawsze pomija zamówienia testowe. Następuje po zatwierdzeniu zmiany statusu, raz na operację biznesową. Zadanie **Uzgadnianie płatności** ponawia pominięte rozliczenia, np. po błędzie lub po zmianie statusu bezpośrednim zapytaniem do bazy. Włącz tę funkcję tylko wtedy, gdy tych samych płatności nie zapisuje inny system, np. import wpłat z ERP lub integracja finansowa.

Aby dodać obsługę zewnętrznej metody offline, zaimplementuj interfejs znacznikowy `OfflineSettlementPaymentMethodInterface` i ustawienie `settle_on_statuses`. Cecha (trait) `OfflineSettlementSettings` udostępnia pole ustawienia. Obsługę sprawdzisz przez `sCommerce::supportsIntegration('offline-settlement')`.

## Kaucje za opakowania zwrotne

Od wersji 1.4.0 produkt może mieć kaucję za opakowanie zwrotne, np. butlę na wodę. Kaucja nie jest rabatem ani częścią ceny produktu. System dolicza ją do ceny poza VAT. Jeśli klient oddaje puste opakowania na wymianę, za wymienione sztuki nie nalicza nowej kaucji. Cena produktu pozostaje bez zmian.

| Działanie | Kwota |
|---|---|
| Woda 18,9 l z VAT | 120 |
| Kaucja za butlę | 250 |
| Do zapłaty przy pierwszym zakupie | 370 |
| Do zapłaty przy kolejnym zakupie z wymianą butli | 120 |
| Zwrot pieniędzy przy ostatecznym oddaniu butli | 250 |

### Ustawienia

- W sekcji **Ustawienia → Produkt** włącz opcję **Kaucje za opakowania zwrotne** (`product.container_deposit_on`, domyślnie wyłączona). Gdy jest wyłączona, produkty nie mają pola kaucji, karta **Opakowania** i warunki zwrotu opakowań są ukryte, system nie nalicza kaucji, a `scommerce/container-exchange` zwraca `404`. Z poziomu zamówienia nadal można zwrócić wcześniej naliczone kaucje.
- Wypełnij w produkcie pole **Kaucja za opakowanie** (`s_products.deposit`, w walucie produktu). Procedura obsługi `sCommerce.ResolveProductDeposit` może zwrócić inną kwotę. Zobacz [Zdarzenia](../events.md#scommerceresolveproductdeposit).
- W sekcji **Ustawienia → Produkt** wypełnij pole **Warunki zwrotu opakowań**. Wpisz postanowienie umowne określające opakowanie jako zwrotne, np. punkt oferty publicznej. W Ukrainie taki zapis potwierdza wyłączenie kaucji z podstawy opodatkowania VAT zgodnie z pkt 189.2 ukraińskiego kodeksu podatkowego. System kopiuje treść do każdej pozycji z kaucją i każdego zwrotu opakowań, więc późniejsze zmiany ustawienia nie wpływają na istniejące wpisy.

### Składanie zamówienia i wymiana opakowań

Klient podaje liczbę pustych opakowań do wymiany. Ponieważ już sama deklaracja znosi kaucję przed weryfikacją opakowań, wymaga włączenia opcji **Klienci deklarują opakowania w wymianie** (`product.container_exchange_on`, domyślnie wyłączona). W przeciwnym razie trasa zwraca `404`, `setContainerExchange()` kończy się błędem, a system ignoruje deklarację. Wyślij `productId`, `optionId` i `quantity` żądaniem POST na adres `scommerce/container-exchange` (trasa `sCommerce.containerExchange`) lub wywołaj `sCart::setContainerExchange($productId, $optionId, $count)`. Szybkie zamówienia przyjmują `exchange`. Liczba opakowań nie może przekroczyć ilości w pozycji. sCommerce nie prowadzi ewidencji opakowań poszczególnych klientów. Jeśli kurier stwierdzi inną liczbę, pracownik zmienia pole **Opakowania w wymianie** w pozycji zamówienia, a system przelicza kaucję i wartość zamówienia.

Pozycje koszyka i zamówienia z kaucją przechowują poniższe pola.

| Klucz | Znaczenie |
|---|---|
| `deposit_unit` | Kaucja za sztukę |
| `exchange_quantity` | Liczba sztuk wymienionych za puste opakowania |
| `deposit_quantity` | Liczba sztuk z nową kaucją |
| `deposit_amount` | `deposit_unit × deposit_quantity` |
| `deposit_returnable` | Zawsze `true`, opakowanie jest zwrotne |
| `deposit_terms` | Warunki zwrotu opakowań w chwili złożenia zamówienia |
| `deposit_returned_quantity` | Liczba opakowań z tej pozycji zwróconych później |

Minikoszyk zawiera `totalGoods`, `totalDeposit` i `totalSum` (towary i kaucja, czyli kwota do zapłaty). Pole `cost` zamówienia obejmuje kaucję. Na stronie zamówienia w panelu oraz na wydruku widnieje ona jako **W tym kaucja za opakowania**. Wydruk zawiera też warunki zwrotu opakowań.

### Zwrot opakowań

Każdy zwrot to wpis w `s_container_returns` (`sContainerReturn`). Obejmuje produkt, liczbę sztuk, kaucję za sztukę, kwotę, walutę, sposób rozliczenia, powiązane zamówienia, klienta, pracownika i warunki zwrotu opakowań. Ponowne przesłanie tego samego formularza nie powiela wpisu.

- **Z poziomu zamówienia.** W sekcji **Płatności** opcja **Zwróć opakowania** jest dostępna dla pozycji z opłaconą kaucją. Kaucja i wartość zamówienia maleją, a w rejestrze płatności pojawia się wpis `refund` z operatorem `container_deposit`. Zamówienie pozostaje opłacone w części dotyczącej towarów.
- **Bez zamówienia.** Na karcie **Opakowania** zarejestruj zwrot dla klienta (imię, telefon lub identyfikator konta). Wskaż produkt z kaucją lub podaj dowolną kwotę kaucji.
- **Zwrot gotówką.** Wypłać pieniądze klientowi. Przy zwrocie bez zamówienia jedynym zapisem jest wpis w `s_container_returns`, ponieważ rejestr płatności wymaga zamówienia.
- **Zaliczenie na poczet zamówienia.** Podaj identyfikator zamówienia. System zapisze tam płatność `manual` z operatorem `container_deposit` w walucie zamówienia do wysokości pozostałej należności. Przy zwrocie z innego zamówienia środki są przenoszone. W zamówieniu źródłowym powstaje wpis `refund`, a w docelowym płatność.

Zwroty wymagają uprawnienia `scommerce_payment_record`. Obsługę sprawdzisz przez `sCommerce::supportsIntegration('container-deposit')`.

## Testowanie metod płatności

### Testy jednostkowe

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
- Przechowuj klucze API w polu `credentials` i zadbaj o ich szyfrowanie w bazie danych.
- Nigdy nie ujawniaj tajnych kluczy w kodzie działającym w przeglądarce.
- Weryfikuj podpisy webhooków.
- Używaj HTTPS dla wszystkich żądań związanych z płatnościami.

### 2. **Obsługa błędów**
- Zawsze przechwytuj wyjątki i zapisuj je w dzienniku.
- Wyświetlaj użytkownikom zrozumiałe komunikaty o błędach.
- Zwracaj odpowiedzi o błędach w uporządkowanym formacie.

```php
try {
    // Przetwarzanie płatności
} catch (\Exception $e) {
    \Log::error('Błąd płatności', [
        'error' => $e->getMessage(),
        'data' => $data,
    ]);

    return [
        'success' => false,
        'message' => 'Nie udało się przetworzyć płatności. Spróbuj ponownie.',
    ];
}
```

### 3. **Rejestrowanie zdarzeń**
- Zapisuj w dzienniku wszystkie próby płatności.
- Uwzględniaj identyfikatory zamówień i transakcji.
- Rejestruj zdarzenia webhooków.

### 4. **Testowanie**
- Podczas prac programistycznych korzystaj z trybu testowego.
- Używaj testowych numerów kart udostępnionych przez operatora.
- Testuj obsługę webhooków.
- Sprawdzaj scenariusze błędów.

### 5. **Tryby**
- Obsługuj tryb testowy i produkcyjny.
- Używaj osobnych kluczy API dla każdego trybu.
- W panelu administracyjnym pokazuj aktywny tryb.

## Typowe wzorce

### Płatności z przekierowaniem (np. PayPal)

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

### Wbudowane formularze płatności (np. Stripe)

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

### Płatności oparte na wywołaniach zwrotnych

Użyj `WebhookPaymentMethodInterface` i powyższego przykładu weryfikacji webhooka.

## Linki

- [Wbudowane metody płatności](methods.md) — lista dostępnych metod
- [API składania zamówień](../api.md) — dokumentacja API zamówień i płatności
- [Zarządzanie zamówieniami](../../admin/index.md) — obsługa zamówień
- [Przewodnik po testowaniu](index.md) — dobre praktyki testowania płatności

## Wyświetlanie płatności na stronie podziękowania

Zarówno `sCommerce::payButton($lookup)`, jak i bezpośrednie wywołania `payButton()` metod płatności ponownie wczytują zamówienie. Wartość typu `int`, ciąg znaków i tablica służą tylko do wyszukania zamówienia. System ignoruje przekazane w tablicy pola kwoty, waluty, właściciela, metody, adresu URL i `payment_request`. Dla zamówienia z `user_id > 0` wymagana jest sesja właściciela w sklepie. Sama sesja w panelu administracyjnym nie daje dostępu. Gość musi przesłać w żądaniu prawidłowy, nieprzewidywalny klucz `order` lub mieć w sesji potwierdzenie wystawione dla tego zamówienia przy jego składaniu. Samo przekazanie `$order->toArray()` z kontrolera nie daje gościowi dostępu.

Po zapisaniu własnego zamówienia gościa zarówno zwykły, jak i szybki formularz wystawiają potwierdzenie w sesji. Sesja przechowuje do 20 ostatnich potwierdzeń jako skróty kluczy. Przy wyświetlaniu system tylko je odczytuje. Nie wystawia nowych i nie korzysta z potwierdzenia, jeśli jawnie przekazano błędny `order`. Dzięki temu po złożeniu zamówienia formularz przekazujący numer może wyświetlić instrukcje dotyczące własnego zamówienia, ale sam numer nie daje dostępu do innych zamówień. Link otwierany w innej sesji wymaga wygenerowanego nieprzewidywalnego klucza. Identyfikator rekordu nie wystarcza.

Przy operacjach opłaconych, zwróconych, spornych lub niepotwierdzonych system nie wyświetla opcji płatności. Kwotę płatności częściowej pobiera z rejestru tylko wtedy, gdy metoda płatności implementuje odpowiedni kontrakt. Nieznana kwota ze starszego zapisu wymaga uzgodnienia. Szablony faktur otrzymują walutę zapisanego zamówienia niezależnie od bieżącej waluty odwiedzającego. Dla nieopłaconego zamówienia można pokazać zapisany link, formularz POST przygotowujący płatność z ochroną CSRF lub instrukcję. Podczas wyświetlania nie wolno tworzyć płatności, odpytywać API, obsługiwać wywołań zwrotnych, przekierowywać użytkownika ani zmieniać stanu finansowego.

We własnych bramkach używaj `PaymentView::order()` i `PaymentView::data()`. Kontroler strony musi osobno sprawdzić dostęp **przed** wyświetleniem numeru zamówienia, produktów, danych kontaktowych i pozostałych danych. Zabezpieczenia `payButton()` nie chronią pól, które wcześniej wyświetlił inny kod. Fragmentów z danymi do płatności, linkami lub tokenem CSRF sesji nie wolno przechowywać we wspólnej pamięci podręcznej odwiedzających.

## Kwota do pobrania i zamknięte zamówienia

`PaymentFlow::summary()` oddziela historię finansową od reguł pobierania należności.

- `outstandingMinor()` to różnica między wartością zamówienia a kwotą otrzymaną po odjęciu zwrotów. Zwrot może zwiększyć tę różnicę nawet po zamknięciu zamówienia.
- `collectibleMinor()` wynosi zero dla zamówień anulowanych, zwróconych, oznaczonych statusem „Usunięte” lub usuniętych logicznie. Inne statusy, w tym „Zakończone”, zachowują rzeczywistą kwotę pozostałą do zapłaty.
- `receivableMinor()` dodatkowo odejmuje autoryzowane i oczekujące płatności wszystkich metod. Ta kwota służy do automatycznego wypełnienia pola wpłaty w panelu i jako limit po stronie serwera.

Dla zamkniętych zamówień nie można przyjmować nowych wpłat, pobierać autoryzowanych środków, używać linków do płatności, automatycznie rozliczać płatności offline ani zaliczać zwrotu opakowań na poczet zamówienia. Zwroty środków i anulowanie autoryzacji pozostają dostępne w ramach obowiązujących uprawnień i limitów. Pobranie środków ograniczają zarówno kwota autoryzowana, jak i bieżąca należność. Operator obsługujący wyłącznie pełne pobranie nie może pobrać autoryzowanej kwoty przekraczającej należność.

Po pełnym zwrocie anulowane zamówienie zachowuje status „Zwrócono” i zerową kwotę do pobrania. Po częściowym zwrocie w aktywnym zamówieniu pracownik może jawnie zarejestrować ponowną wpłatę tej kwoty w panelu. Przy nadpłacie do zapłaty pozostaje zero. Ponowne otwarcie zamówienia przywraca możliwość pobrania środków według rzeczywistego salda bez zmiany historii płatności. Automatyczne rozliczenie i linki do płatności nadal sprawdzają zwroty i nie pobierają zwróconych kwot automatycznie. Łączne podsumowanie różnych metod nie wybiera danych dostępowych operatora ani nie zmienia sposobu kierowania zwrotów.

Przed przyjęciem nowej wpłaty lub pobraniem autoryzowanych środków serwer ponownie odczytuje zamówienie z blokadą rekordu. Powtórzenie zakończonego żądania może zwrócić zapisany wynik. Uzgadnianie może zarejestrować po zamknięciu zamówienia pobranie potwierdzone wcześniej. Pusty wynik wyszukiwania u operatora nie pozwala jednak ponowić pobrania dla zamkniętego zamówienia. Spóźnione wywołania zwrotne są nadal uwzględniane w ewidencji i same nie przywracają możliwości pobierania środków.
