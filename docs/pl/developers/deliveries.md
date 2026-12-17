# Metody dostawy

> Wersja 1.5.0 jest w planach. Jeszcze się nie ukazała. Zobacz [zasady oznaczania wersji API](../developer-guide.md).

Widżety dostawy pozwalają dostosować pola formularza zamówienia do każdej metody dostawy w sCommerce. Każda metoda może mieć własny szablon Blade z potrzebnymi polami.

## Przegląd

Od wersji 1.x sCommerce obsługuje konfigurowalne widżety dostawy oparte na szablonach Blade. Możesz je wykorzystać na kilka sposobów.

- Dostosuj formularz zamówienia do każdej metody dostawy.
- Zaimplementuj obsługę dostawy zgodnie z wymaganiami projektu.
- Zintegruj widżety zewnętrznych przewoźników, np. Nova Poshta lub UPS.
- Zachowaj spójny wygląd wszystkich metod dostawy.

## Kolejność wyszukiwania szablonów

sCommerce przeszukuje katalogi w podanej kolejności.

1. **Szablony projektu** (najwyższy priorytet)
   ```
   views/delivery/{delivery-name}.blade.php
   ```

2. **Szablony sCommercePro**
   ```
   core/custom/packages/seiger/views/sCommercePro/Delivery/{delivery-name}.blade.php
   ```

3. **Domyślne szablony sCommerce** (najniższy priorytet)
   ```
   core/vendor/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

Aby zastąpić szablon dostawy, skopiuj go do katalogu szablonów projektu.

## Dostępne zmienne

Wszystkie szablony widżetów dostawy otrzymują poniższe zmienne.

### `$delivery` — tablica informacji o metodzie dostawy

- `$delivery['name']` — unikatowy identyfikator metody dostawy (np. `courier`, `pickup`)
- `$delivery['title']` — nazwa metody dostawy w bieżącym języku
- `$delivery['description']` — opis metody dostawy w bieżącym języku

### `$checkout` — tablica bieżących danych formularza zamówienia

- `$checkout['user']` — dane użytkownika
- `$checkout['user']['address']` — dane adresowe (miasto, ulica, numer domu, mieszkanie itp.)
- `$checkout['cart']` — zawartość koszyka
- Pozostałe informacje dotyczące składania zamówienia

### `$settings` — tablica ustawień metody dostawy z panelu administracyjnego

- Każda metoda dostawy ma własne ustawienia.
- Dla kuriera są to np. `$settings['cities']` i `$settings['info']`.
- Dla odbioru osobistego przykładem jest `$settings['locations']`.

## Tworzenie własnego widżetu dostawy

### Krok 1. Utwórz klasę metody dostawy

Utwórz klasę metody dostawy dziedziczącą po `BaseDeliveryMethod`.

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
        return "<b>Własna metoda dostawy</b> (custom)";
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
        return 50.00; // W walucie wpisu konfiguracji metody, którą zwraca getCostCurrency()
    }

    public function defineFields(): array
    {
        return [
            // Pola ustawień w panelu administracyjnym
        ];
    }

    public function prepareSettings(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
```

### Krok 2. Utwórz szablon widżetu

Utwórz szablon Blade widżetu dostawy.

**Plik:** `views/delivery/custom.blade.php`

```blade
{{--
    Własny widżet dostawy

    Dostępne zmienne: $delivery, $checkout, $settings
--}}

<label class="form-label">
    <input
        type="text"
        name="delivery[{{$delivery['name']}}][address]"
        value="{{old('delivery.'.$delivery['name'].'.address', '')}}"
        placeholder="Wpisz adres dostawy"
        required
    />
    <span>Adres dostawy</span>
</label>

<label class="form-label">
    <input
        type="tel"
        name="delivery[{{$delivery['name']}}][phone]"
        placeholder="Numer telefonu"
        required
    />
    <span>Telefon kontaktowy</span>
</label>
```

### Krok 3. Zarejestruj metodę dostawy

System automatycznie zarejestruje metodę dostawy po dodaniu jej do bazy danych z prawidłową nazwą klasy.

## Przykłady

### Dostawa kurierem

Domyślny szablon znajduje się w `core/vendor/seiger/scommerce/views/delivery/courier.blade.php`.

Widżet udostępnia poniższe pola.
- Pole miasta z opcją szybkiego wyboru
- Pola ulicy, numeru domu i mieszkania
- Wybór odbiorcy (kupujący lub inna osoba)

Aby dostosować szablon, skopiuj go do `views/delivery/courier.blade.php`.

### Odbiór osobisty

Domyślny szablon znajduje się w `core/vendor/seiger/scommerce/views/delivery/pickup.blade.php`.

Widżet udostępnia poniższe funkcje.
- Przyciski jednokrotnego wyboru punktu odbioru
- Wyświetlanie adresów wszystkich skonfigurowanych punktów odbioru

Aby dostosować szablon, skopiuj go do `views/delivery/pickup.blade.php`.

## Nazewnictwo pól

Zawsze nadawaj polom formularza nazwy według poniższego wzorca.

```html
name="delivery[{{$delivery['name']}}][field_name]"
```

Taka struktura danych jest potrzebna do obsługi następujących funkcji.
- Walidacja danych
- Zapis danych zamówienia
- Obsługa wielu metod dostawy

## Widżety w formularzu zamówienia

W widoku formularza zamówienia wyświetl widżet.

```blade
@foreach($deliveries as $delivery)
    <div data-delivery="{{$delivery['name']}}">

        {{-- Komunikat z ustawień --}}
        @if(isset($delivery['info']) && trim($delivery['info']))
            <div class="message-info">
                {!! nl2br(e($delivery['info'])) !!}
            </div>
        @endif

        {{-- Widżet dostawy --}}
        {!! $delivery['widget'] !!}

    </div>
@endforeach
```

Pole `$delivery['widget']` zawiera gotowy kod HTML wygenerowany z szablonu metody dostawy.

## Zaawansowane użycie

### Dodawanie JavaScript

Aby dodać JavaScript do widżetu, użyj dyrektywy `@push('scripts')`.

```blade
<div id="delivery-{{$delivery['name']}}">
    {{-- Własne pola formularza --}}
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Własny kod JavaScript
    console.log('Zainicjowano widżet dostawy');
});
</script>
@endpush
```

### Pola warunkowe z Alpine.js

```blade
<div x-data="{ showAdvanced: false }">
    <label>
        <input type="checkbox" x-model="showAdvanced">
        Pokaż opcje zaawansowane
    </label>

    <div x-show="showAdvanced" x-transition>
        {{-- Dodatkowe pola --}}
    </div>
</div>
```

### Integracja z API

Poniższy przykład dotyczy zewnętrznych usług dostawy.

```blade
<div id="delivery-api-widget-{{$delivery['name']}}"></div>

@push('scripts')
<script src="https://api.delivery-service.com/widget.js"></script>
<script>
DeliveryServiceWidget.init({
    container: '#delivery-api-widget-{{$delivery['name']}}',
    apiKey: '{{$settings['api_key'] ?? ''}}',
    onSelect: function(data) {
        // Obsługa wyboru metody dostawy
    }
});
</script>
@endpush
```

## Najlepsze praktyki

1. **Sprawdzaj dane wejściowe.** Zdefiniuj reguły walidacji w `getValidationRules()`.
2. **Używaj kluczy tłumaczeń.** Wyświetlaj widżety w różnych językach za pomocą `__('key')`.
3. **Zachowuj dane użytkownika.** Przywracaj wartości pól formularza za pomocą `old()`.
4. **Obsługuj błędy.** Przed użyciem ustawienia sprawdź, czy istnieje.
5. **Rozdzielaj metody dostawy.** Każdej przypisz osobny widżet.
6. **Dokumentuj kod.** Wyjaśniaj złożoną logikę w komentarzach.
7. **Testuj w różnych przeglądarkach.** Sprawdź zgodność ze wszystkimi docelowymi przeglądarkami.

## Rozwiązywanie problemów

### Widżet się nie wyświetla

1. Sprawdź, czy plik szablonu istnieje w jednym z przeszukiwanych katalogów.
2. Upewnij się, że klasa metody dostawy implementuje `DeliveryMethodInterface`.
3. Poszukaj błędów renderowania w dzienniku Laravel `storage/logs/scommerce.log`.

### Błędy walidacji

1. Upewnij się, że nazwy pól odpowiadają regułom walidacji.
2. Sprawdź metodę `getValidationRules()` w klasie dostawy.
3. Sprawdź, czy widżet zawiera wszystkie wymagane pola.

### Problemy ze stylami

1. Porównaj klasy CSS projektu z kodem HTML widżetu.
2. Rozważ utworzenie własnego szablonu w `views/delivery/`.
3. Sprawdź zastosowane style w narzędziach deweloperskich przeglądarki.

## Przenoszenie formularzy wpisanych na stałe w kodzie

Jeśli formularze dostawy są zapisane bezpośrednio w `checkout.blade.php`, przenieś je do widżetów.

1. Utwórz szablon widżetu `views/delivery/{name}.blade.php`.
2. Skopiuj do niego kod HTML formularza z widoku zamówienia.
3. Zastąp wartości wpisane na stałe zmiennymi szablonu.
4. Nadaj polom nazwy w formacie `delivery[{{$delivery['name']}}][field]`.
5. Dokładnie przetestuj cały proces składania zamówienia.
6. Usuń stary formularz z checkout.blade.php.

## Przesyłki i śledzenie (API i zdarzenia)

Od wersji 1.4.0 zamówienie może mieć przypisane przesyłki — paczki lub dostawy z przewoźnikiem, numerem śledzenia i wysłanymi ilościami produktów. Pracownicy dodają je na stronie zamówienia w sekcji **Przesyłki** przyciskiem **Dodaj śledzenie**. ERP i integracje z przewoźnikami zapisują je przez `Seiger\sCommerce\Services\OrderShipments`. Nigdy nie zapisują danych bezpośrednio w `s_orders`. Uruchom migracje sCommerce, aby utworzyć tabelę `s_order_shipments`.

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

// Kolejne aktualizacje z tego samego systemu
$shipment = $shipments->findByExternalRef('erp', 'SH-2026-0042');
$shipments->setStatus($shipment, 'delivered', new DateTimeImmutable('2026-10-21 10:15', new DateTimeZone('UTC')));
```

| Metoda | Cel |
|---|---|
| `upsert(sOrder $order, ShipmentData $data)` | Tworzy przesyłkę lub aktualizuje tę z identyczną parą `(source, externalRef)`. Powtórny zapis tych samych danych niczego nie zmienia. Bez `externalRef` każde wywołanie tworzy przesyłkę |
| `update(sOrderShipment $shipment, ShipmentData $data)` | Aktualizuje wskazaną przesyłkę według tych samych reguł |
| `setStatus(sOrderShipment $shipment, string $status, ?DateTimeImmutable $at = null, array $metadata = [])` | Zmienia status przesyłki |
| `findByExternalRef(string $source, string $externalRef)` | Znajduje przesyłkę zapisaną przez system źródłowy |
| `OrderShipments::coverage(sOrder $order)` | Zwraca `fullyShipped`, `fullyDelivered` i `anySent` dla zamówienia |
| `project(int $orderId)` | Odtwarza `delivery_info.tracking` i status zamówienia na podstawie zapisanych przesyłek, np. w zadaniu uzgadniania danych |

Obiekt `ShipmentData` zawiera pola `status`, `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `source`, `externalRef`, `metadata`, `shippedAt` i `deliveredAt`. Jeśli przesyłka już istnieje, wartość `null` zachowuje zapisane dane przewoźnika, usługi, śledzenia, pozycji i dat. System scala `metadata` z zapisanymi metadanymi.

Przy zapisie obowiązują poniższe zasady.

- **Statusy** zmieniają się tylko w jednym kierunku — `pending → ready → shipped → in_transit → delivered`. Statusy `failed`, `returned` i `canceled` kończą każdą niezakończoną przesyłkę. System ignoruje próby cofnięcia statusu lub zmiany zakończonej przesyłki i zapisuje ostrzeżenie w kanale `scommerce`.
- Gdy przesyłka osiąga status `shipped`, `in_transit` lub `delivered` bez podanej daty, system ustawia `shipped_at` na bieżący czas. Przy `delivered` ustawia także `delivered_at`.
- **Pozycje** wskazują pozycje zamówienia przez `line` (indeks w `s_orders.products`), `line_key` lub oba pola. Opcjonalne `product_id` i `sku` muszą odpowiadać danej pozycji. Ilości muszą być dodatnimi liczbami całkowitymi. Przy dwukrotnym wskazaniu tej samej pozycji system sumuje ilości. Pozycji z `requires_shipping = false` (usługi) nie można wysłać. Wartość `items = null` oznacza wysyłkę całego zamówienia i wyklucza inne aktywne przesyłki tego zamówienia.
- Łączne ilości w aktywnych przesyłkach (wszystkich poza `failed`, `returned` i `canceled`) nie mogą przekroczyć zamówionych ilości.
- Ilości produktów na miarę podawaj w jednostkach bazowych (gramach, milimetrach, mililitrach). Jeśli podano rzeczywistą ilość, przy sprawdzaniu kompletności wysyłki zastępuje ona zamówioną. Używaj `line_weight` (masa całej pozycji w gramach) zamiast `weight × quantity`. Zobacz [Ilości mierzone](measured-quantities.md#pozycje-zamówienia).
- Anulowanie wysłanej paczki jest korektą. System zwalnia przypisane jej ilości, zachowuje poprzedni status w `metadata.voided_after` i zapisuje ostrzeżenie. Nie cofa statusu zamówienia.
- Nieprawidłowe dane powodują wyjątek `InvalidArgumentException`. Wyjątek `Seiger\sCommerce\Shipping\ShipmentConflictException` występuje, gdy identyfikator należy do innego zamówienia, ilości przekraczają zamówione lub pokrywają się z innymi przesyłkami tego zamówienia.
- Zapis blokuje rekord zamówienia. System wykrywa równoczesne dodanie tego samego identyfikatora i aktualizuje istniejącą przesyłkę.

Otwórz [zakres zdarzeń](events.md#zakres-zdarzeń) z własnymi wartościami `source` i `integrationActor`, aby procedury obsługi mogły pomijać zmiany wynikające z zapisów tej samej integracji.

### Śledzenie w szablonach

Po każdej zmianie pole `delivery_info['tracking']` zamówienia zawiera listę przesyłek z numerem lub linkiem do śledzenia. Lista pomija przesyłki anulowane.

```php
[
    ['carrier' => 'packeta', 'number' => 'Z123456789', 'url' => 'https://tracking.packeta.com/Z123456789', 'status' => 'shipped', 'updated_at' => '2026-10-20 14:03:11'],
]
```

Szablony zamówień i powiadomienia e-mail mogą wyświetlać listę bez dodatkowego kodu. Pozostałe klucze `delivery_info` pozostają bez zmian.

```blade
@foreach($order->delivery_info['tracking'] ?? [] as $parcel)
    <a href="{{$parcel['url']}}">{{$parcel['number']}}</a> ({{$parcel['status']}})
@endforeach
```

### Status zamówienia na podstawie przesyłek

Domyślnie funkcja jest wyłączona. Jeśli sCommerce ma ustalać status zamówienia, włącz **Status zamówienia według przesyłek** w sekcji *Ustawienia → Zamówienia* (`shipping.sync_order_status = 1`).

- Zamówienie otrzymuje status **Dostarczono**, gdy dostarczono wszystkie produkty wymagające dostawy w pełnych ilościach. W przeciwnym razie otrzymuje status **Wysłano**, jeśli wszystkie te produkty objęto wysłanymi przesyłkami (`shipped`, `in_transit` lub `delivered`).
- Liczą się tylko pozycje wymagające dostawy. Zamówienie obejmujące wyłącznie usługi nigdy nie otrzyma w ten sposób statusu wysłanego ani dostarczonego.
- **Przesyłki częściowe** (`shipping.partial_policy`). Domyślna opcja `on_complete` czeka na wszystkie paczki. Opcja `on_first` ustawia **Wysłano** przy pierwszej wysłanej paczce. Status **Dostarczono** zawsze wymaga dostarczenia pełnej ilości wszystkich produktów wymagających dostawy. Dostarczenie jednej z kilku paczek nie zamknie więc przedwcześnie zamówienia płatnego przy odbiorze.
- System nigdy nie cofa statusu ani nie zmienia go po osiągnięciu statusu **Zakończono** lub późniejszego (anulowane, odłożone, zwrot, nieudane). Zmiana trafia do historii zamówienia w imieniu użytkownika systemowego i wywołuje zwykłe zdarzenia zamówienia. Dzięki temu automatyczne rozliczenie offline przy statusie **Dostarczono** działa tak samo jak przy ręcznej zmianie statusu.

Jeśli status ustala ERP lub inna integracja, pozostaw tę opcję wyłączoną. Za status powinien odpowiadać dokładnie jeden komponent.

### Zdarzenia

Po zatwierdzeniu transakcji każda zmiana wywołuje `sCommerce.ShipmentUpdated`. Zobacz [Zdarzenia](events.md#zdarzenia-przesyłek).

## Koszt dostawy obliczony przy składaniu zamówienia

Od wersji 1.5.0 `sCheckout::getDeliveries()` i `sCheckout::getDelivery($name)` zwracają poniższe pola.

| Pole | Znaczenie |
| --- | --- |
| `cost` | Aktualny koszt dostawy obliczony na serwerze, przeliczony na walutę zamówienia i zaokrąglony do dwóch miejsc po przecinku. |
| `currency` | Kod waluty tej kwoty zapisany wielkimi literami, pobrany z bieżącego stanu formularza zamówienia. |

```php
$delivery = sCheckout::getDelivery('courier');
// Przykład z kosztem dostawy 150 UAH i zamówieniem w EUR przy kursie 0,025.
// $delivery['cost'] === 3.75; $delivery['currency'] === 'EUR';
```

Wyświetlaj oba pola razem. Nie musisz ponownie przeliczać stawki w przeglądarce. Walutę kwoty źródłowej określa opcjonalna metoda `getCostCurrency()`. W `BaseDeliveryMethod` jest to waluta zapisana w rekordzie metody dostawy. Starsze metody implementujące wyłącznie interfejs używają waluty bazowej sklepu. Kwoty ujemne, nieskończone oraz NaN przed przeliczeniem lub po nim dają zero. Wyjątek operatora trafia do kodu wywołującego. Niedostępna stawka nie oznacza bezpłatnej dostawy.

Lista zachowuje kod HTML widżetu. Zapytanie o pojedynczą metodę go nie zwraca. Pozostałe ustawienia operatora są nadal dostępne na tym samym poziomie, ale nie mogą zastąpić `name`, `title`, `description`, `widget`, `cost` ani `currency`.

Podgląd stawki nie wybiera metody ani nie zmienia formularza zamówienia lub sesji. Wybrana metoda korzysta z bieżących dozwolonych pól adresu. Inna metoda dostaje własną pustą sekcję danych dostawy, tak jak przy rzeczywistym przełączeniu. Adres poprzedniej metody nie jest przenoszony. Przy brakujących polach można użyć taryfy podstawowej, jeśli operator ją obsługuje. Błędne wartości przekazanych pól są odrzucane. Metoda musi umożliwiać wstępne obliczenie kosztu dla niepełnego adresu bez tworzenia przesyłek. Dla koszyka bez fizycznej dostawy kwota wynosi zero i system nie odpytuje przewoźnika o koszt.

Po zmianie adresu wywołaj `setOrderData()` i ponownie pobierz listę lub pojedynczą stawkę. To metody fasady obsługi zamówień. Nie dodano nowych tras HTTP. Odpowiedź `set-order-data` nadal zawiera na najwyższym poziomie koszt dostawy obliczony przez serwer i walutę zamówienia. Przy finalizacji system aktualizuje koszyk na podstawie danych źródłowych, sprawdza pełny adres i ponownie oblicza koszt dostawy. Zmiana koszyka lub waluty może wymagać ponowienia zamówienia po `cart_changed` zamiast zastosowania poprzedniej stawki.

Aby pobrać same opisy metod, użyj `sCheckout::getDeliveries(false)`. Wynik nie zawiera `cost` ani `currency`, a system nie wywołuje kalkulacji przewoźnika. Z tego trybu korzystają lista zamówień w panelu, wydruk i eksport CSV. Tworzenie przesyłek, formaty pól adresu kurierskiego i API śledzenia pozostają bez zmian.

## Pola adresu dostawy kurierskiej

Od wersji 1.5.0 wbudowany widżet kurierski i walidator używają tych samych nazw pól adresu w `delivery.courier`.

| Pola | Akceptowane wartości |
| --- | --- |
| `country`, `state`, `city`, `street` | Opcjonalny tekst Unicode do 255 znaków. Dozwolone są pusty ciąg znaków i null. |
| `build`, `room` | Opcjonalny tekst do 32 znaków, np. `101`, `12B`, `10/2`. Starsze wartości całkowite w JSON również są akceptowane i zachowują swój typ. |
| `zip` | Opcjonalny ciąg do 10 znaków. Kody pocztowe takie jak `01001` przekazuj jako tekst, również w JSON. |
| `receiver` | Opcjonalnie `self` lub `other`. Brak wartości jest zgodny ze starszymi formularzami. |
| `first_name`, `last_name`, `phone` | Wymagane przy finalizacji zamówienia dla `receiver=other`, w pozostałych przypadkach opcjonalne. Imię i nazwisko do 255 znaków każde, telefon do 32 znaków ze zwykłymi separatorami. |
| `middle_name` | Opcjonalny tekst Unicode do 255 znaków. |

Wbudowany widżet nadal wymaga miasta i ulicy przez atrybut HTML `required`. Na serwerze pola adresowe pozostają opcjonalne ze względu na starsze integracje. Surowsze reguły można dodać przez zdarzenie walidacji zamówienia. Przy aktualizacji krok po kroku można najpierw wybrać innego odbiorcę, ale finalizacja z takim wyborem wymaga kompletnych danych kontaktowych. Widżet przywraca wybór i przesłane dane kontaktowe. Niepusta wartość `self` przycisku radiowego nie wyświetla pól innego odbiorcy ani nie czyni ich obowiązkowymi.

Data i godzina muszą mieć dokładnie podane formaty.

| Pole | Nowy format | Dopuszczalny starszy format |
| --- | --- | --- |
| `date` | `YYYY-MM-DD` | `YYYY-MM-DD HH:mm` |
| `time` | `HH:mm` | `YYYY-MM-DD HH:mm` |
| `datetime` | `YYYY-MM-DDTHH:mm` | `YYYY-MM-DD HH:mm` |

Są to lokalne daty i godziny. Przy zapisie system nie przelicza stref czasowych, nie ustala przesunięcia, nie łączy automatycznie pól ani nie zmienia formatu. Dopuszcza puste wartości i null. Odrzuca nieistniejące daty, nieprawidłowe godziny, dowolne frazy oraz przesunięcia względem strefy czasowej.

Widżet najpierw używa jawnie podanych pól adresu kurierskiego, w tym wartości pustych i null. Następnie sprawdza starsze pola `recipient_region`, `recipient_city`, `recipient_street`, `recipient_build`, `recipient_room`, `recipient_zip`, a na końcu `user.address`. Starsze klucze pozostają w zamówieniach pod pierwotnymi nazwami. Obsługiwane są też pola profilu `country/state/city/street/build/room/zip`. Przy obliczaniu stawki dla miasta obowiązuje ta sama kolejność — bieżące pole, starsze pole, profil. Jawne wyczyszczenie miasta dostawy wyłącza podstawianie miasta z profilu.

Każde pole wbudowanego widżetu ma regułę walidacji, w tym kraj, region, kod pocztowy, odbiorca i telefon. Komunikaty walidacji przy ustawianiu danych używają odpowiednich nazw pól z nawiasami kwadratowymi, np. `delivery[courier][time]` i `user[address][zip]`. Zaakceptowany adres przechodzi przez dotychczasowy mechanizm bezpiecznego wyboru danych dostawy, sesję i końcowy zapis zamówienia. Odrzucone dane nie zmieniają stanu formularza. Starsze zamówienia pozostają bez zmian. Własne wersje widżetu trzeba zaktualizować osobno, aby przywracały nowe pola i wybór odbiorcy.

## Zobacz także

- [Metody płatności](payments/methods.md)
- [Zdarzenia](events.md)
- [Ustawienia](settings.md)
