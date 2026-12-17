# Metody dostawy

> Wersja 1.5.0 jest planowana i nieopublikowana. Patrz [Polityka wydania API](../developer-guide.md).

Widżety dostawy zapewniają elastyczny sposób dostosowania pól formularzy do różnych metod dostawy w sCommerce. Każda metoda dostawy może mieć własny szablon Blade, który tworzy niezbędne pola form.

## Przegląd

Począwszy od wersji 1.x, sCommerce obsługuje konfigurowalne widżety dostawy poprzez szablony Blade. Pozwala to na:

- Dostosuj formularze do każdej metody dostawy
- Tworzenie implementacji realizacji specyficznych dla projektu
- Integracja widżetów usług dostawy firm trzecich (Nova Poshta, UPS, itp.)
- Utrzymanie spójnej stylizacji w różnych metodach podawania

## Kolejność wyszukiwania szablonów

Szablony są rozwiązywane w następującej kolejności priorytetowej:

1. **Widoki projektów** (najwyższy priorytet)
   ```
   views/delivery/{delivery-name}.blade.php
   ```

2. **Domyślna wartość dostawcy** (najniższy priorytet)
   ```
   core/vendor/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

Pozwala to na nadporządkowanie szablonu dostawy po prostu skopiowanie go do katalogu widoków projektu.

## Dostępne zmienne

Wszystkie szablony widgetów dostawy otrzymują następujące zmienne:

### `$delivery`
Informacje o metodzie dostawy zawierającej tablice:
- `$delivery['name']` - Niepowtarzalny identyfikator dostawy (e.g., `courier`, `pickup`)
- `$delivery['title']` - Nazwa metody lokalnego doręczania
- `$delivery['description']` - Zlokalizowany opis metody dostawy

### `$checkout`
Array z aktualnymi danymi z checkoutu:
- `$checkout['user']` - Informacje o użytkowniku
- `$checkout['user']['address']` - Dane adresowe (miasto, ulica, budynek, pokój, itp.)
- `$checkout['cart']` - Dane koszyka handlowego
- Inne informacje związane z kasą

### `$settings`
Array z ustawieniami metody dostawy konfigurowanymi w panelu administracyjnym:
- Ustawienia użytkownika różnią się w zależności od sposobu dostawy
- Przykład dla kuriera: `$settings['cities']`, `$settings['info']`
- Przykład odbioru: `$settings['locations']`

## Tworzenie widżetu niestandardowej dostawy

### Krok 1: Utwórz klasę dostawy

Utwórz nową klasę metody dostawy, która rozszerza `BaseDeliveryMethod`:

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

### Krok 2. Utwórz szablon widżetu

Utwórz szablon Blade dla swojego widżety dostawy:

**Plik:** `views/delivery/custom.blade.php`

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

### Krok 3. Zarejestruj metodę dostawy

Metoda dostawy zostanie automatycznie zarejestrowana po dodaniu do bazy danych o prawidłowej nazwie klasy.

## Przykłady

### Dostawa kurierem

Domyślna lokalizacja szablonu: `core/vendor/seiger/scommerce/views/delivery/courier.blade.php`

Cechy:
- Wejście do miasta z szybkim wyborem miasta
- Ulica, budynek, pola mieszkalne
- Wybór odbiorcy (samodzielny lub inny)

Aby dostosować, skopiuj do: `views/delivery/courier.blade.php`

### Odbiór osobisty

Domyślna lokalizacja szablonu: `core/vendor/seiger/scommerce/views/delivery/pickup.blade.php`

Cechy:
- Przyciski radiowe do wyboru lokalizacji odbioru
- Wyświetla wszystkie skonfigurowane adresy odbioru

Aby dostosować, skopiuj do: `views/delivery/pickup.blade.php`

## Nazewnictwo pól

Dla pól wejściowych zawsze należy używać następującego wzoru nazw:

```html
name="delivery[{{$delivery['name']}}][field_name]"
```

Zapewnia to odpowiednią strukturę danych dla:
- Przetwarzanie walidacyjne
- Przechowywanie danych zamówienia
- Obsługa wielu dostaw

## Korzystanie z widżetów w systemie Checkout

W widoku zamówienia, po prostu wypuść widget:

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

`$delivery['widget']` zawiera pre-rendered HTML z szablonu metody dostawy.

## Zaawansowane użycie

### Dodawanie JavaScript

Użyj dyrektywy `@push('scripts')`, aby dodać JavaScript dla swojego widgetu:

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

### Pola warunkowe z Alpine.js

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

### Integracja API

W przypadku usług dostarczania przez osoby trzecie:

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

## Najlepsze praktyki

1. **Zawsze sprawdzaj wejście** - Zdefiniuj zasady walidacji w `getValidationRules()`
2. **Użyj klawiszy tłumaczeniowych** - Wykonaj widżety wielojęzyczne z `__('key')`
3. **Zachowaj dane użytkownika** - Użyj helpera `old()` do repopulacji postaci
4. **Z wdziękiem zwalczaj błędy** - Sprawdź, czy ustawienia istnieją przed ich użyciem
5. **Zachowaj skupienie widżetów** - Jeden widget = jedna metoda dostawy
6. **Udokumentuj swój kod** - Dodaj komentarze wyjaśniające złożoną logikę
7. **Testuj wszystkie przeglądarki** - Zapewnienie zgodności z przeglądarkami docelowymi

## Rozwiązywanie problemów

### Widżet się nie wyświetla

1. Sprawdź, czy plik szablonu istnieje w jednej ze ścieżek wyszukiwania
2. Weryfikacja klasy metody dostawy implements `DeliveryMethodInterface`
3. Sprawdź dzienniki Laravel dla błędów renderowania: `storage/logs/scommerce.log`

### Błędy w weryfikacji

1. Zapewnienie zgodności nazw pól z zasadami walidacji
2. Sprawdź metodę `getValidationRules()` w klasie dostawy
3. Sprawdź wszystkie wymagane pola są obecne w widget

### Problemy ze stylami

1. Sprawdź, czy klasy CSS Twojego projektu pasują do HTML widgeta
2. Rozważ stworzenie własnego szablonu w `views/delivery/`
3. Użyj narzędzi programistów przeglądarki do kontroli stosowanych stylów

## Migracja formularzy osadzonych w kodzie

Jeśli masz już zakodowane formularze dostawy w `checkout.blade.php`:

1. Utwórz szablon widget: `views/delivery/{name}.blade.php`
2. Kopiuj formularz HTML z checkout do szablonu widget
3. Zamień wartości zakodowane na zmienne szablonu
4. Aktualizuj nazwy wejść do formatu `delivery[{{$delivery['name']}}][field]`
5. Proces dokładnego zapisywania testów
6. Usuń stary kodowany formularz z checkout.blade.php

## Przesyłki i śledzenie (API i zdarzenia)

Od 1.4.0 zamówienie może mieć przesyłki: paczki lub dostawy z przewoźnikiem, numer śledzenia i wysłane ilości. Menadżerowie dodają je na ekranie zamówienia (blok **Przesyłki**, **Dodaj śledzenie**). Integracje z ERP i przewoźnikami korzystają z `Seiger\sCommerce\Services\OrderShipments` i nigdy nie zapisują danych bezpośrednio w `s_orders`. Uruchom migracje sCommerce, aby utworzyć tabelę `s_order_shipments`.

### Zapisywanie przesyłek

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

| Metoda | Cel |
|---|---|
| `upsert(sOrder $order, ShipmentData $data)` | Tworzy przesyłkę, lub aktualizuje ją z tym samym `(source, externalRef)`. Nieodzowny: powtarzanie tych samych danych nic nie zmienia. Bez `externalRef` każde połączenie tworzy przesyłkę |
| `update(sOrderShipment $shipment, ShipmentData $data)` | Stosuje dane dotyczące znanej wysyłki z tymi samymi zasadami |
| `setStatus(sOrderShipment $shipment, string $status, ?DateTimeImmutable $at = null, array $metadata = [])` | Przenosi przesyłkę na inny status |
| `findByExternalRef(string $source, string $externalRef)` | Znajduje przesyłkę zapisaną przez system źródłowy |
| `OrderShipments::coverage(sOrder $order)` | `fullyShipped`, `fullyDelivered` i `anySent` zamówienia |
| `project(int $orderId)` | Odbudowuje `delivery_info.tracking` i status zamówienia z przechowywanych przesyłek, na przykład w pracy godzenia |

Pola `ShipmentData`: `status`, `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `source`, `externalRef`, `metadata`, `shippedAt`, `deliveredAt`. Gdy przesyłka już istnieje, `null` zachowuje przechowywany nośnik, serwis, śledzenie, elementy i daty, a `metadata` jest połączone.

Zasady:

- **Statusy**, dalej `pending → ready → shipped → in_transit → delivered`. `failed`, `returned` i `canceled` kończą wszelkie niedokończone dostawy. Powrót lub zmiana gotowej przesyłki jest ignorowana i zalogowana jako ostrzeżenie do kanału `scommerce`.
- Dotarcie do `shipped`, `in_transit` lub `delivered` bez zestawów dat `shipped_at` do chwili obecnej; `delivered` również ustawia `delivered_at`.
- **Pozycje** odnosi się do linii zamówień wg `line` (wskaźnik w `s_orders.products`) i/lub `line_key`. `product_id` i `sku` są opcjonalne i sprawdzane pod linią. Ilość to liczby całkowite dodatnie; podsumowuje się tę samą linię, która została dwukrotnie wymieniona. Linie z `requires_shipping = false` (usługi) nie mogą być wysyłane. `items = null` wysyła cały rozkaz i nie może być połączony z innymi aktywnymi przesyłkami zamówienia.
- Przesyłki przesyłek aktywnych (wszystkie z wyjątkiem `failed`, `returned` i `canceled`) nie mogą przekraczać zamówionych ilości.
- Linie produktów sprzedawanych według pomiaru są wysyłane w jednostkach bazowych (gramy, milimetry, mililitry). Po ustawieniu rzeczywistej ilości zastępuje ona zamówioną ilość dla pokrycia. Użyj linii `line_weight` (gramy dla całej linii) zamiast `weight × quantity`; patrz [Ilości mierzone](measured-quantities.md#pozycje-zamówienia).
- Anulowanie wysłanej paczki jest korektą: jej ilości są uwalniane, `metadata.voided_after` zapisuje poprzedni status, zalogowane jest ostrzeżenie i status zamówienia nie jest cofany.
- Błędy: `InvalidArgumentException` dla błędnych danych, `Seiger\sCommerce\Shipping\ShipmentConflictException` gdy odniesienie należy do innego zamówienia lub ilości przekraczają lub pokrywają zamówienie.
- Zapisy zamykają rząd zamówień. Wykrywa się i stosuje się do istniejącego przemieszczenia jednoczesny wkład tego samego odniesienia.

Otwórz [Zakres zdarzeń](events.md#zakres-zdarzeń) z własnymi `source` i `integrationActor` tak, aby słuchacze mogli zignorować echo własnych pism.

### Śledzenie w szablonach

Po każdej zmianie, w zamówieniu `delivery_info['tracking']` znajduje się lista przesyłek o numerze śledzenia lub URL (przesyłki wywieszone są pominięte):

```php
[
    ['carrier' => 'packeta', 'number' => 'Z123456789', 'url' => 'https://tracking.packeta.com/Z123456789', 'status' => 'shipped', 'updated_at' => '2026-10-20 14:03:11'],
]
```

Szablony zamówień i powiadomienia e-maile mogą pokazać go bez nowego kodu. Pozostałe klucze `delivery_info` są przechowywane.

```blade
@foreach($order->delivery_info['tracking'] ?? [] as $parcel)
    <a href="{{$parcel['url']}}">{{$parcel['number']}}</a> ({{$parcel['status']}})
@endforeach
```

### Status zamówienia z przesyłek

Domyślnie wyłączone. Włącz **Status zamówienia z przesyłek** w *Ustawienia → Zamówienia* (`shipping.sync_order_status = 1`) kiedy sCommerce powinien ustawić status zamówienia:

- **Dostarczone**, jeżeli wszystkie wysłane produkty są objęte dostarczonymi paczkami; w przeciwnym razie **Wysyłka**, gdy są one objęte wysłanymi paczkami (`shipped`, `in_transit` lub `delivered`).
- Tylko linie, które wymagają wysyłki liczą. Tylko zamówienie usług nie jest wysyłane ani dostarczane przez przesyłki.
- **Przesyłki częściowe** (`shipping.partial_policy`): `on_complete` (domyślnie) czeka na wszystkie paczki; `on_first` ustawia **Wysyłka** z pierwszą wysłaną paczką. **Dostarczone** zawsze potrzebuje wszystkich ilości, więc jedna dostarczona paczka nigdy nie rozlicza zamówienia gotówkowego na dostawę wcześniej.
- Status nigdy się nie cofa i nigdy nie zmienia się z **Ukończono** lub późniejszego statusu (w trybie wstrzymania, powrotnego, nieudanego). Zmiana jest rejestrowana w historii zamówienia przez użytkownika systemu i wysyła zwykłe zdarzenia zlecenia, więc rozrachunek offline na **Dostarczone** działa tak jak manualna zmiana statusu.

Zostaw go, gdy ERP lub inna integracja ustala status zamówienia; dokładnie jeden komponent powinien go ustawić.

### Zdarzenia

Każda zmiana wysyła `sCommerce.ShipmentUpdated` po commit. Patrz: [Zdarzenia](events.md#zdarzenia-przesyłek).

## Obliczanie kosztów dostawy przy zamówieniu

Od 1.5.0, `sCheckout::getDeliveries()` i `sCheckout::getDelivery($name)` obejmują:

| Pole | Znaczenie |
| --- | --- |
| `cost` | Świeża ilość dostawy obliczana przez serwer, przeliczana na walutę zamówienia i zaokrąglona do dwóch miejsc po przecinku. |
| `currency` | Kod waluty dużych liter tej kwoty, z bieżącego migawki checkout. |

```php
$delivery = sCheckout::getDelivery('courier');
// Example: 150 UAH configured on the method, checkout in EUR at 0.025:
// $delivery['cost'] === 3.75; $delivery['currency'] === 'EUR';
```

Wyświetl te pola razem; nie konwertuj ponownie skonfigurowanej taryfy na froncie. Kwoty dostawcy wykorzystują opcjonalne `getCostCurrency()` (waluta wiersza metody dla `BaseDeliveryMethod`) lub główną walutę sklepu dla starszych metod tylko interfejsów. Kwoty ujemne/nieskończone przed konwersją lub po konwersji stają się zerowe. Wyjątki dostawcy propagują; niedostępna wycena nie jest zastępowana bezpłatną taryfą.

Lista zachowuje swój widget HTML; pojedyncza odpowiedź pomija go. Inne ustawienia dostawcy pozostają płaskie, ale nie mogą zastąpić `name`, `title`, `description`, `widget`, `cost` lub `currency`.

Podglądy nie wybierają metody ani nie aktualizują stanu checkout/session. Wybrana metoda wykorzystuje przyjęte bieżące pola adresowe. Inna metoda zaczyna się od własnej pustej gałęzi dostawy, jak to możliwe, że realny przełącznik metody; adres starej metody nigdy nie jest ponownie używany. Brakujące pola pozwalają na wycenę bazową, gdy jest obsługiwana przez dostawcę, podczas gdy niepoprawne obecne pola są odrzucane. Metody muszą wspierać niekompletne podglądy adresowe bez tworzenia przesyłek. Wózki bez transportu zwracają zero bez powoływania się do cen przewoźnika.

Po zmianie adresu, wywołaj `setOrderData()` i pobierz listę lub jeden cytat ponownie. Są to metody kasowania elewacji, a nie nowe trasy HTTP. `set-order-data` nadal dostarcza obliczony przez serwer koszt dostawy i walutę zamówienia korota. Ostateczne zgłoszenie zawsze odświeża autorytatywny koszyk, zatwierdza pełny adres i ponownie oblicza dostawę; zmieniony koszyk/waluta może wymagać istniejącego `cart_changed` ponownie spróbować zamiast ładowania czerstwego podglądu.

W przypadku wyszukiwania tylko metadanych, użyj `sCheckout::getDeliveries(false)`: pomija `cost`/`currency` i nie wykonuje połączenia cenowego. Lista zamówień menedżera, drukowanie i eksport CSV używają tego trybu. Tworzenie wysyłek, formaty pól kurierskich i API śledzenia nie uległy zmianie.

## Pola adresu dostawy kurierskiej

Od 1.5.0 wysyłany widget Courier i walidator używają tych samych nazw adresów pod `delivery.courier`:

| Pola | Akceptowane wartości |
| --- | --- |
| `country`, `state`, `city`, `street` | Opcjonalny tekst Unicode, do 255 znaków; pusty łańcuch i null są akceptowane. |
| `build`, `room` | Nieobowiązkowy tekst do znaków 32, e.g. `101`, `12B`, `10/2`. Stare liczby całkowite JSON pozostają akceptowane i zachowują swój typ. |
| `zip` | Opcjonalne ciągi do 10 znaków. Wysyłać kody pocztowe, takie jak `01001` jako ciągi, w tym w JSON. |
| `receiver` | Opcjonalnie `self` lub `other`. Ominięte wartości pozostają zgodne ze starszymi formami. |
| `first_name`, `last_name`, `phone` | Wymagane przy ostatecznym zgłoszeniu, gdy `receiver=other`; w przeciwnym razie nieobowiązkowe. Nazwy pozwalają na znaki 255, telefon 32, w tym wspólne separatory wyświetlaczy. |
| `middle_name` | Opcjonalny tekst Unicode do znaków 255. |

Standardowy widget nadal pyta o miasto/ulica z HTML `required`; backend zachowuje opcjonalne pola adresowe dla dotychczasowych integracji. Integracje mogą dodawać bardziej rygorystyczne wymagania dotyczące miejsca przeznaczenia poprzez walidację zlecenia. Aktualizacje wieloetapowe pozwalają na wybranie innego odbiornika przed wypełnieniem brakujących kontaktów, ale finalne zamówienie odrzuca niekompletne dane o wyraźnym zastępstwie. Widget przywraca wybrany odbiornik i przesyłane kontakty; `self` nie pokazuje lub wymaga alternatywnych kontaktów tylko dlatego, że jest to niepusta wartość radiowa.

Wartości harmonogramu mają te dokładne formaty:

| Pole | Nowy format | Akceptowany format spuścizny |
| --- | --- | --- |
| `date` | `YYYY-MM-DD` | `YYYY-MM-DD HH:mm` |
| `time` | `HH:mm` | `YYYY-MM-DD HH:mm` |
| `datetime` | `YYYY-MM-DDTHH:mm` | `YYYY-MM-DD HH:mm` |

Są to lokalne wartości zegara ściennego: nie jest wykonywana konwersja strefy czasowej, wywnioskowanie offsetowe, automatyczne połączenie lub przeformatowywanie pamięci masowej. Opcjonalne wartości puste/znull są; niepoprawne daty kalendarza, niewłaściwe czasy, zwroty w formie wolnej i przesunięcia strefy czasowej są odrzucane.

Widget preferuje wyraźne pola Kuriera, w tym wartości puste/znull, następnie dziedzictwo `recipient_region`, `recipient_city`, `recipient_street`, `recipient_build`, `recipient_room`, `recipient_zip`, a następnie `user.address`. Klawisze spadkowe zachowują swoje nazwiska w zapisanych zamówieniach. Profile `country/state/city/street/build/room/zip` pola pozostają obsługiwane. Ceny w mieście kurierskim są zgodne z tym samym priorytetem kanonicznym/legitymacyjnym/profilowym; wyraźne rozliczanie miasta dostaw ogranicza jego profile.

Wszystkie rzeczywiste nazwy widżetu zawierają zasady walidacji, w tym kod kraju/stanu/poczty, odbiornik i telefon. Komunikaty walidacyjne settera używają pasujących w nawiasie nazw wejść, takich jak `delivery[courier][time]` i `user[address][zip]`. Akceptowane wartości adresowe przechodzą przez istniejącą projekcję, sesję i zapis zamówienia końcowego. Odrzucone wejście pozostawia zamówienie bez zmian. Istniejące zamówienia nie są przepisane, a obejście widget projektu wymaga ich własnej aktualizacji, aby przywrócić nowe pola i stan odbiornika.

## Zobacz także

- [Metody płatności](payments/methods.md)
- [Zdarzenia](events.md)
- [Ustawienia](settings.md)
