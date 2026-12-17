---
id: events
title: Zdarzenia
sidebar_position: 9
---

> Wersja 1.5.0 jest w planach. Jeszcze się nie ukazała. Zobacz [zasady oznaczania wersji API](../developer-guide.md).

Zdarzenia Evo realizują wzorzec obserwatora. Możesz subskrybować zdarzenia w aplikacji i reagować na nie, aby sterować dodatkowymi parametrami sCommerce. Poniżej znajdziesz listę zarezerwowanych zdarzeń.

## Rozszerzanie interfejsu panelu administracyjnego

### sCommerceManagerAddTabEvent

```php
Event::listen('evolution.sCommerceManagerAddTabEvent', function($params) {
    dd($params);
});
```

## Edycja produktów

### sCommerceAfterProductSave

```php
Event::listen('evolution.sCommerceAfterProductSave', function($params) {
    dd($params);
});
```

### sCommerceAfterProductDuplicate

```php
Event::listen('evolution.sCommerceAfterProductDuplicate', function($params) {
    dd($params);
});
```

## Rejestracja procedury obsługi zdarzenia

Zarejestruj wtyczkę w projekcie przed wywołaniem zdarzenia. Zdarzenie zapisu produktu przekazuje `product` i `text`. Zmiany w koszyku śledź w przeglądarce za pomocą `sCommerce.onAddedToCart` i `sCommerce.onRemovedFromCart`. Do obsługi zamówień na serwerze użyj zdarzeń `sCommerce.OrderCreated` i `sCommerce.OrderUpdated`.

```php
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

Event::listen('evolution.sCommerceAfterProductSave', static function (array $params) {
    Log::info('Product saved', ['product_id' => $params['product']->id]);
});
```

## Ceny w koszyku

`sPriceResolver` ustala ceny dla modelu produktu, katalogu, koszyka i formularza zamówienia. Jeśli zainstalowano `sPricing`, pakiet otrzymuje kontekst bieżącego użytkownika i zwraca przysługującą mu cenę indywidualną lub cenę z rabatem za dotychczasowe zakupy. Strona w pamięci podręcznej nie zawiera danych konkretnego klienta. System stosuje cenę kontekstową tylko w ramach bieżącego żądania, więc inny użytkownik nie otrzyma jej ze wspólnej pamięci podręcznej.

Jeśli pakiet `sPricing` nie jest zainstalowany lub nie zwrócił odpowiedniej ceny, sCommerce stosuje dotychczasowe zasady ustalania cen detalicznych.

- Cena `price_special` obowiązuje, gdy jest większa od `0` i mniejsza od `price_regular`.
- W pozostałych przypadkach obowiązuje `price_regular`.

O cenie hurtowej decyduje serwer. Dane z żądania przeglądarki nie mogą jej zmienić, co chroni przed podmianą ceny w koszyku i podczas składania zamówienia.

### Tryb cen w sesji

Aby włączyć ceny hurtowe w bieżącej sesji klienta, użyj fasady `sCart`.

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setPriceMode('wholesale');
```

Tak przywrócisz domyślne ceny detaliczne w sesji.

```php
sCart::clearPriceMode();
```

Ceny hurtowe podlegają tej samej regule co detaliczne.

- Cena `price_opt_special` obowiązuje, gdy jest większa od `0` i mniejsza od `price_opt_regular`.
- W pozostałych przypadkach obowiązuje `price_opt_regular`.

### Ceny z VAT i bez VAT

Od wersji 1.4.0 sklep może pokazywać ceny z VAT (brutto) lub bez VAT (netto). System zapisuje ceny produktów z VAT. Ustawienie wpływa tylko na sposób wyświetlania. W koszyku i podczas składania zamówienia system zawsze nalicza zapisaną cenę.

Opcje znajdziesz w sekcji **Ustawienia → Produkt**.

- **Ceny bez VAT** (`product.vat_display_on`, domyślnie wyłączone) włączają tę funkcję. Gdy opcja jest wyłączona, pozostałe ustawienia są ukryte, sklep zawsze pokazuje ceny z VAT, pola do wyświetlania zawierają ceny do zapłaty, a `scommerce/vat-display` zwraca `404`.
- **Stawka VAT, %** (`product.vat_rate`, domyślnie `0`) określa stawkę uwzględnioną w cenach produktów. Przy wartości `0` cena netto równa się cenie brutto.
- **Domyślne ceny w sklepie** (`product.vat_display`, `gross` lub `net`, domyślnie `gross`) określają tryb dla odwiedzających, którzy jeszcze go nie wybrali, np. `net` w sklepie B2B. Ustawienie dotyczy tylko widoku sklepu dla klientów.
- **Bez VAT** w sekcji **Widok listy produktów** (`products.show_field_price_net`, domyślnie włączone) dodaje w panelu administracyjnym kolumnę z ceną bez VAT i uwzględnioną akcyzą detaliczną (`sProduct::priceNetTo()`). Kolumna pojawia się po włączeniu cen bez VAT.

W osobnej sekcji **Ilości mierzone** na tej samej stronie ustawisz wartości domyślne dla produktów sprzedawanych na miarę oraz zaokrąglanie do wielokrotności kroku dla danej jednostki.

Wzór na cenę netto to `round(gross / (1 + rate / 100), 2)`. W szablonach dostępne są poniższe pola.

| Miejsce | Klucze |
|---|---|
| `sProduct` (strony produktów) | `$product->displayPrice`, `displayPriceAsFloat`, `displayOldPrice`, `priceNet`, `priceNetAsFloat`, `priceGross`, `priceGrossAsFloat`, `oldPriceNet`, `vatRate`. Metoda `$product->vatPricing()` zwraca wszystkie klucze naraz |
| `sCommerce::productCards()` (listy produktów) | `displayPrice`, `displayOldPrice`, `priceNet`, `priceGross`, ich warianty `AsFloat` oraz `vatRate` i `vatDisplay` |
| Pozycje `sCart::getMiniCart()` | te same klucze plus `sumNet`, `sumNetAsFloat`, `displaySum`, `displaySumAsFloat` |
| Podsumowanie `sCart::getMiniCart()` | `totalSumNet`, `totalSumNetFormatted`, `totalSumDisplay`, `totalSumDisplayFormatted`, `vatDisplay` |

Dotychczasowe klucze `price`, `priceAsFloat`, `sum` i `totalSum` nadal zawierają naliczane ceny i kwoty. System nie zapisuje w pozycjach zamówienia wartości przeznaczonych do wyświetlania.

Po stronie serwera możesz zmienić tryb dla bieżącego użytkownika.

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setVatDisplay('net');   // lub 'gross'
sCart::getVatDisplay();        // 'net'
sCart::clearVatDisplay();      // przywrócenie domyślnej wartości sklepu
```

Przełącznik w sklepie może wysłać `mode=gross|net` na adres `scommerce/vat-display` (trasa `sCommerce.vatDisplay`). Odpowiedź zawiera `vatDisplay` i zaktualizowany `miniCart`.

#### sCommerce.ResolveProductVatRate

Pozwala zwrócić inną stawkę VAT dla produktu, np. obniżoną. Dane zdarzenia zawierają `product`, `optionId` i `rate` (stawkę sklepu). System stosuje pierwszą odpowiedź liczbową w zakresie od `0` do `100`. Zwróć `null`, aby zachować stawkę sklepu.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductVatRate', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'BOOK-') ? 10 : null;
});
```

#### sCommerce.ResolveVatDisplay

Pozwala zmienić tryb wyświetlania, np. pokazać ceny netto zalogowanym klientom firmowym. Dane zdarzenia zawierają `mode` (wybór z sesji lub domyślne ustawienie sklepu). System stosuje pierwszą odpowiedź o wartości `gross` lub `net`.

```php
Event::listen('sCommerce.ResolveVatDisplay', function (array $payload) {
    $userId = (int) evo()->getLoginUserID('web');
    return $userId && in_array($userId, config('shop.business_customers', []), true) ? 'net' : null;
});
```

Obsługę tej funkcji sprawdzisz za pomocą `sCommerce::supportsIntegration('vat-display')`.

#### Akcyza w sprzedaży detalicznej

W przypadku niektórych towarów, np. alkoholu, tytoniu i paliw, akcyzę detaliczną nalicza się od ceny z VAT i drukuje w osobnym wierszu paragonu. Zapisana cena już zawiera akcyzę, więc kwota do zapłaty się nie zmienia.

- **Akcyza w sprzedaży detalicznej** (`product.retail_excise_on`, domyślnie wyłączona) włącza tę funkcję. Gdy opcja jest wyłączona, system nie oblicza ani nie zapisuje akcyzy i ukrywa ustawienie stawki.
- **Stawka akcyzy detalicznej, %** (`product.retail_excise_rate`, domyślnie `0`) określa stawkę dla całego sklepu. Zwykle pozostawia się `0`, a procedura obsługi zdarzenia `sCommerce.ResolveProductRetailExciseRate` zwraca stawkę dla wybranych produktów. Dane zdarzenia zawierają `product`, `optionId` i `rate`. System stosuje pierwszą odpowiedź liczbową w zakresie od `0` do `100`.
- Dla zapisanej ceny P i stawki r kwota akcyzy wynosi `round(P × r / (100 + r), 2)`. Wtedy cena bez VAT nie zawiera również akcyzy i wynosi `round((P − excise) / (1 + VAT / 100), 2)`. Przykładowo przy stawce VAT 23% i akcyzie 5% cena 129,15 zawiera 6,15 akcyzy, a cena bez VAT wynosi 100,00.
- Produkty, karty produktów na listach i pozycje koszyka udostępniają do wyświetlania klucze `retailExciseRate`, `retailExciseAmount` i `retailExciseAmountAsFloat`. Pozycje koszyka mają dodatkowo `sumRetailExcise` i `sumRetailExciseAsFloat`, a minikoszyk — `totalRetailExcise` i `totalRetailExciseFormatted`.
- Dla potrzeb paragonu pozycje zamówienia z takimi produktami przechowują `retail_excise_rate` i `retail_excise_amount` (akcyzę zawartą w kwocie pozycji). System przelicza ją, gdy pracownik edytuje pozycje lub zapisuje powtórzone zamówienie. Na stronie zamówienia w panelu oraz na wydruku kwota widnieje jako **W tym akcyza detaliczna**.

```php
Event::listen('sCommerce.ResolveProductRetailExciseRate', function (array $payload) {
    return in_array($payload['product']->sku, ['BEER-05', 'WINE-07'], true) ? 5 : null;
});
```

Obsługę tej funkcji sprawdzisz za pomocą `sCommerce::supportsIntegration('retail-excise')`.

### sCommerce.ResolveProductDeposit

Zwraca wysokość kaucji za opakowanie zwrotne na jednostkę produktu, np. za butelkę. Zdarzenie występuje tylko po włączeniu opcji **Kaucje za opakowania zwrotne**. Dane zawierają `product`, `optionId`, `currency` oraz `deposit` (wartość pola **Kaucja za opakowanie** produktu przeliczoną na `currency`). System stosuje pierwszą nieujemną odpowiedź liczbową. Zwróć `null`, aby zachować dotychczasową wartość. Zobacz [Kaucje za opakowania zwrotne](payments/index.md#kaucje-za-opakowania-zwrotne).

```php
Event::listen('sCommerce.ResolveProductDeposit', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'WATER-19') ? 250 : null;
});
```

### sCommerce.CheckoutValidationRules

`getValidationRules(array $data, string $context = 'default')` łączy reguły standardowe z regułami dostawy i wtyczek. Zwykły formularz zamówienia sprawdza dane użytkownika, dostawy i płatności, a szybki — ilość, telefon i adres e-mail. Jeśli obsługa dostaw lub płatności jest wyłączona, wybór odpowiedniej metody nie jest wymagany. Oba zestawy reguł sprawdzają tablicę produktów i wymagają, by ilość była dodatnią liczbą całkowitą.

Zdarzenie Laravel przekazuje `data`, tablicę `rules` przez referencję oraz `context` (domyślnie `default`, dla szybkich zamówień `quick`). Modyfikuj `rules` bezpośrednio. System ignoruje zwracaną wartość. Kolejne procedury obsługi widzą wcześniejsze zmiany. Instrukcja switch wybiera zestaw podstawowy. Pozostałe konteksty otrzymują reguły zwykłego formularza i są dostępne dla wtyczek.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.CheckoutValidationRules', function (array $params): void {
    if ($params['context'] === 'default') $params['rules']['user.email'] = 'nullable|email';
    $params['rules']['products'][] = function ($field, $items, $fail) {
        // Kontrole specyficzne dla projektu. Aby odrzucić żądanie, wywołaj $fail('Komunikat').
    };
});
```

`setOrderData()` nadal sprawdza tylko przesłane pola. Przed zapisem i płatnością `processOrder()` sprawdza dane zamówienia przygotowane na serwerze za pomocą pełnego zestawu tych samych reguł, również przy bezpośrednim wywołaniu. W szybkim zamówieniu po przygotowaniu pozycji na serwerze system wywołuje walidator i to zdarzenie tylko raz. Ilość zachowuje oryginalny typ zarówno w danych wejściowych, jak i w pozycjach. Dopiero po pomyślnej walidacji system przekształca ją w liczbę całkowitą i oblicza kwotę dla pojedynczego produktu oraz kaucję. Ignoruje `products` z żądania i korzysta z rzeczywistego produktu lub zawartości koszyka. Formularze częściowe bez produktów pomijają regułę dla produktów. Pakiet nie zawiera atrybutu minimum ani osobnej klasy z regułami projektu.

Od wersji 1.5.0 przed zapisem zamówienia w sklepie obowiązują dodatkowe kontrole.

- `processOrder()` ponownie przelicza pozycje zachowane od `initCheckout()`, uwzględniając bieżące ceny, stan publikacji, zapasy i walutę. W razie różnicy zapisuje aktualne pozycje i zwraca błąd z polem `error_code` o wartości `cart_changed` oraz nowymi wartościami `products` i `cost`. Klient musi ponownie potwierdzić zamówienie. Przekroczenie dostępnego stanu powoduje błąd `out_of_stock`, również w szybkim zamówieniu.
- System przelicza koszt dostawy przy każdym wywołaniu `setOrderData()` i ponownie w `processOrder()`, przeliczając kwotę z waluty metody dostawy na walutę zamówienia. Nieudana próba pozostawia dane formularza bez zmian, więc przy ponowieniu system nie doliczy dostawy dwa razy.
- Nie można dodać do koszyka ani zamówić nieopublikowanych produktów. Szybkie zamówienie bez `productId` obejmuje zawartość koszyka. Wartość inna niż liczba całkowita oznacza nieznany produkt. Limit liczby sztuk wynosi 1 000 000. Ujemna cena zwrócona przez procedurę obsługi nigdy nie obniża sumy.
- Trasy `scommerce/process-order` i `scommerce/quick-order` zwracają zamówienie w formacie `sOrder::toCustomerArray()` (bez notatek pracownika, historii i `meta`). Z jednego adresu IP można złożyć do `orders.rate_limit` zamówień w ciągu 10 minut (domyślnie 10, 0 oznacza brak limitu, **Ustawienia → Koszyk i zamówienia**). Po przekroczeniu limitu trasy zwracają `429` z polem `error_code` o wartości `rate_limited`.

Dla tych trzech zdarzeń użyj dokładnych nazw z tej strony, bez prefiksu `evolution.`. System nie wywołuje już dawnych zdarzeń cenowych `evolution.sCommerceResolveProductPriceMode` i `evolution.sCommerceResolveProductPrice`. Wraz z sCommerce zaktualizuj procedury obsługi w projekcie i pakiet sPricing.

### sCommerce.ResolveProductPriceMode

Zdarzenie wywołuje `sCart` przy dodawaniu produktu i pobieraniu minikoszyka oraz `sCheckout` przy ustalaniu ceny produktu w szybkim zamówieniu. Liczy się pierwsza odpowiedź w postaci niepustego ciągu znaków. Wartości `wholesale` i `opt` są normalizowane do `wholesale`, a pozostałe ciągi do `auto`. Wielkość liter i spacje na końcach nie mają znaczenia. Zwróć `null`, aby zachować tryb z sesji, jeśli inna procedura go nie zmieni. Zdarzenie nie modyfikuje sesji.

Użyj tego zdarzenia, aby nadpisać tryb ceny sesji dla określonego produktu.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductPriceMode', function(array $payload) {
    $product = $payload['product'];

    if ((int)$product->id === 123) {
        return 'wholesale';
    }

    return null;
});
```

Zdarzenie przekazuje następujące dane.

- `product` — bieżący model produktu.
- `optionId` — identyfikator opcji w koszyku.
- `priceMode` — tryb z sesji przed zmianą dla konkretnego produktu.

### sCommerce.ResolveProductPrice

Zdarzenie wywołuje `sPriceResolver::resolve()` po ustaleniu ceny bazowej lub promocyjnej. Parametry to `product` (obiekt produktu), `optionId` (identyfikator opcji, domyślnie `0`), `priceMode` (`auto` lub `wholesale`), `currency` (kod waluty wyświetlania) i `pricing` (początkowa tablica z kluczami `priceMode`, `priceAsFloat`, `oldPriceAsFloat`, `price`, `oldPrice`). Zwracaj kwoty w walucie wyświetlania.

System stosuje pierwszą odpowiedź w postaci liczby lub tablicy. Nie łączy odpowiedzi różnych procedur. Liczba ustala bieżącą cenę i resetuje poprzednią do `0`. Tablica nadpisuje tylko przekazane obsługiwane klucze. Zwróć `null`, aby pozostawić cenę bez zmian i pozwolić innej procedurze ją ustalić. System wywołuje wszystkie procedury przed analizą odpowiedzi. Pakiet `sPricing` obsługuje to zdarzenie i zwraca `priceAsFloat` i `oldPriceAsFloat`. Przy dodawaniu kolejnego dostawcy cen uwzględnij kolejność rejestracji.

Użyj tego zdarzenia, aby ustalić cenę konkretnego produktu według własnych reguł projektu.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductPrice', function(array $payload) {
    $product = $payload['product'];

    if ((int)$product->id === 123) {
        return [
            'priceAsFloat' => 77.50,
            'oldPriceAsFloat' => 100.00,
        ];
    }

    return null;
});
```

Procedura obsługi może zwrócić cenę jako liczbę lub tablicę z dowolnymi z poniższych kluczy.

- `priceMode`
- `price`
- `priceAsFloat`
- `oldPrice`
- `oldPriceAsFloat`

Jeśli pominiesz sformatowane pola `price` lub `oldPrice`, sCommerce sformatuje je na podstawie wartości liczbowych.

## Zdarzenia domenowe zamówień

Od wersji 1.3.15 sCommerce wywołuje typowane zdarzenia zamówień z modelu `sOrder`. Obejmują one składanie zamówień w sklepie, szybkie zamówienia, strony płatności i wywołania zwrotne, formularz zamówienia w panelu, operacje zbiorcze, powtarzanie zamówień i każdy inny zapis zamówień przez Eloquent. W nowym kodzie używaj ich zamiast `evolution.sCommerceAfterOrderSave`.

Podobnie jak w przypadku zdarzeń cenowych nazwy nie mają prefiksu `evolution.`. Każda procedura obsługi otrzymuje jedną tablicę asocjacyjną.

| Zdarzenie | Kiedy występuje | Dodatkowe klucze |
|---|---|---|
| `sCommerce.OrderCreated` | Utworzono zamówienie | brak |
| `sCommerce.OrderUpdated` | Zmieniono kolumny zamówienia | `changes` |
| `sCommerce.OrderStatusChanged` | Zmieniono `status` | `oldStatus`, `newStatus`, `oldStatusKey`, `newStatusKey` |
| `sCommerce.OrderPaymentStatusChanged` | Zmieniono `payment_status` | `oldPaymentStatus`, `newPaymentStatus`, `oldPaymentStatusKey`, `newPaymentStatusKey` |
| `sCommerce.OrderCancelled` | Pole `status` przyjęło wartość `ORDER_STATUS_CANCELED` | `previousStatus` |
| `sCommerce.OrderDeleted` | Usunięto zamówienie logicznie (soft delete) lub trwale (force delete) | `forced` (`false` przy usunięciu logicznym) |

Każde zdarzenie przekazuje poniższe dane.

- `event` — obiekt zdarzenia (`Seiger\sCommerce\Events\Order*`).
- `order` — niezależna kopia `sOrder` zatwierdzonego rekordu z chwili zarejestrowania zmiany. Służy tylko do odczytu. Nie zapisuj jej. Jeśli potrzebujesz aktualnego stanu zamówienia, pobierz je ponownie.
- `orderId`, `orderUuid`, `reference`, `status`, `paymentStatus`, `cost`, `currency`, `isQuick`, `siteKey` (pole `domain` zamówienia).
- `environment` — `live` lub `test` dla [zamówień testowych zaufanych użytkowników](#zaufany-kontekst-zamówienia).
- `source`, `actorId`, `correlationId`, `causationId`, `integrationActor` — kontekst zmiany opisany poniżej.
- `eventId` (UUID v4) i `occurredAt` (UTC, na przykład `2026-10-20T08:15:30.123Z`).

`changes` przypisuje każdej zmienionej kolumnie `['old' => ..., 'new' => ...]`. Wartości kolumn JSON są zdekodowane. Lista nigdy nie zawiera `updated_at`. Klucze statusów to nietłumaczone nazwy techniczne pochodzące ze stałych, np. `canceled`, `ready_for_shipment`, `paid` lub `authorized`. Pobierzesz je przez `sOrder::orderStatusKey()` i `sOrder::paymentStatusKey()`. Zmiana statusu płatności dotyczy stanu zapisanego w zamówieniu. Sama w sobie nie potwierdza pobrania pieniędzy.

Nowe zamówienia otrzymują UUID w kolumnie `s_orders.uuid`, jeśli istnieje. System nie uzupełnia istniejących zamówień wstecz, więc mogą zachować wartość `NULL`. Lokalny `id` zamówienia pozostaje stałym kluczem dla integracji. `uuid` i `reference` są dodatkowymi identyfikatorami.

### Zasady przekazywania zdarzeń

- Zdarzenia występują dopiero po zatwierdzeniu transakcji w bazie danych. Wycofane zmiany nigdy ich nie wywołują.
- System buforuje zdarzenia do zamknięcia najbardziej zewnętrznego zakresu, a potem łączy je osobno dla każdego zamówienia. `OrderCreated` obejmuje kolejne aktualizacje i zawiera końcowy stan zamówienia. Kilka zdarzeń typu `OrderUpdated`, `OrderStatusChanged` lub `OrderPaymentStatusChanged` tworzy jedno zdarzenie danego typu, od pierwszej starej wartości do ostatniej nowej. System pomija wartości, które wróciły do stanu początkowego. Nigdy nie łączy zdarzeń `OrderCancelled` i `OrderDeleted`.
- Dla każdego zamówienia obowiązuje kolejność utworzenia, aktualizacji, zmiany statusu, zmiany statusu płatności, anulowania i usunięcia. O kolejności zamówień decyduje moment pierwszej zmiany każdego z nich.
- Wyjątek w procedurze obsługi trafia do kanału logów `scommerce`. Nie powoduje błędu po pomyślnym złożeniu zamówienia lub wykonaniu operacji w panelu. System nadal wywołuje kolejne zdarzenia, ale pomija pozostałe procedury obsługi bieżącego zdarzenia.
- Nie zwracaj `false` z procedury obsługi. Laravel pominie pozostałe procedury dla tego zdarzenia.
- Bezpośrednie zapytania `DB::table('s_orders')->update()` omijają zdarzenia modelu.
- Zdarzenia są obsługiwane w tym samym procesie PHP, bez trwałej kolejki wychodzącej (outbox). Jeśli integracja nie może utracić zmian, potrzebuje własnego trwałego magazynu danych i okresowego uzgadniania stanu.

### Zakres zdarzeń

`Seiger\sCommerce\Events\EventScope` informuje procedury obsługi o tym, kto wprowadził zmianę. sCommerce używa następujących wartości pola `source` — `storefront`, `storefront_quick`, `storefront_pay`, `payment_callback`, `manager`, `manager_bulk_status`, `manager_bulk_menu`, `manager_repeat`, `manager_payment_action`, `manager_container_return`, `manager_shipment`, `offline_settlement` i `system` (domyślna wartość, gdy nie otwarto żadnego zakresu).

Kod zapisujący zamówienie w imieniu integracji powinien otworzyć własny zakres. Dzięki temu procedury obsługi mogą pomijać zmiany wywołane przez zapisy tej samej integracji.

```php
use Seiger\sCommerce\Events\EventScope;

EventScope::run('erp', 0, function () use ($order) {
    $order->status = \Seiger\sCommerce\Models\sOrder::ORDER_STATUS_SHIPPED;
    $order->save();
}, correlationId: $flowId, causationId: $remoteEventId, integrationActor: 'erp-sync');
```

`correlationId` i `causationId` to ciągi znaków o długości do 64 znaków, których zawartości system nie interpretuje. Zagnieżdżone zakresy dziedziczą wartości actor, correlation, causation i integration actor, jeśli ich nie podano. `EventScope::run()` zawsze zamyka zakres. Jeśli używasz `EventScope::begin()`, wywołaj `end()` w bloku `finally`.

### Przykład obsługi zdarzenia

Umieść procedury obsługi w `core/custom/packages/main/plugins/sCommerceEvents.php`, jeśli dostawca usług pakietu main wczytuje ten katalog.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.OrderStatusChanged', function (array $payload) {
    if ($payload['integrationActor'] === 'erp-sync') {
        return; // Pomiń powiadomienie o własnej zmianie.
    }

    if ($payload['newStatusKey'] === 'canceled') {
        // Powiadom zewnętrzny system, używając $payload['orderId'] i $payload['orderUuid'].
    }
});
```

### Wykrywanie obsługi

Sprawdzaj dostępność funkcji bezpośrednio zamiast porównywać wersje pakietu.

```php
use Seiger\sCommerce\sCommerce;

$supported = class_exists(sCommerce::class)
    && defined(sCommerce::class . '::INTEGRATION_EVENTS_VERSION')
    && sCommerce::supportsIntegration('order-events');
```

`sCommerce::INTEGRATION_EVENTS_VERSION` (obecnie `1`) zmienia się tylko w przypadku zmian formatu danych niezgodnych wstecz. `sCommerce::integrationFeatures()` zwraca listę kluczy dostępnych funkcji, np. `line-identity`, `fulfilment-modes`, `line-tax-data` i `checkout-context`.

## Zdarzenia rejestru płatności

Od wersji 1.3.15 każdy zapis w rejestrze płatności (`s_order_payments`) wywołuje zdarzenie niezależnie od tego, który kod wykonał zapis. Obowiązują te same zasady co dla zamówień. Zdarzenia występują tylko po zatwierdzeniu transakcji, nigdy po jej wycofaniu, i zachowują ten sam kontekst zakresu. System nigdy nie łączy zdarzeń płatności.

| Zdarzenie | Kiedy występuje | Dodatkowe klucze |
|---|---|---|
| `sCommerce.PaymentRecorded` | Utworzono wpis w rejestrze | brak |
| `sCommerce.PaymentStatusChanged` | Zmieniono pole `status` wpisu w rejestrze | `oldStatus`, `newStatus` |

Każde zdarzenie przekazuje poniższe dane.

- `event` i `payment` (niezależna kopia `sOrderPayment` tylko do odczytu).
- `paymentId`, `orderId`, `orderUuid`, `sequence`, `kind`, `status`, `provider`, `providerRef`, `parentProviderRef`, `metadata`.
- `amount` i `amountMinor` (kwota wyrażona jako liczba całkowita w najmniejszych jednostkach waluty, np. centach) oraz `currency`.
- klucze kontekstowe `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` i `occurredAt`.

Jeśli zmiana statusu wpisu zmienia również status płatności zamówienia, po niej następuje `sCommerce.OrderPaymentStatusChanged`. Obsługę sprawdzisz przez `sCommerce::supportsIntegration('payment-ledger-api')`. API do zapisu w rejestrze opisano w rozdziale [Rejestrowanie płatności](payments/index.md#rejestrowanie-płatności-api-rejestru).

## Zdarzenie harmonogramu płatności

### sCommerce.ResolvePaymentSchedule

Zdarzenie występuje raz dla każdego nowego zamówienia (zwykłego i szybkiego) przed pierwszym zapisem. Procedura obsługi może podzielić kwotę zamówienia na zaliczkę i płatność końcową.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolvePaymentSchedule', function (array $payload) {
    // $payload['order'] to jeszcze niezapisany obiekt sOrder. $payload['schedule'] jest przekazywany przez referencję.
    $payload['schedule'] = [
        ['kind' => 'deposit', 'amount' => 30, 'due' => 'checkout'],
        ['kind' => 'final', 'amount' => $payload['order']->cost - 30, 'due' => 'manual'],
    ];
});
```

Bez procedur obsługi harmonogram pozostaje pusty i system jak dotąd pobiera pełną kwotę. Format części i sposób przekazywania `payment_request` do metod płatności opisano w rozdziale [Harmonogramy płatności](payments/index.md#harmonogramy-płatności-zaliczka-i-dopłata).

## Pozycje zamówienia, realizacja i podatki

Od wersji 1.4.0 przed pierwszym zapisem każdego nowego zamówienia system wywołuje kolejno `sCommerce.ResolveCheckoutContext`, `sCommerce.ResolveOrderTaxes`, `sCommerce.BeforeOrderCreate` i `sCommerce.ResolvePaymentSchedule`. Po zatwierdzeniu transakcji następuje `sCommerce.OrderCreated`.

### sCommerce.ResolveLineIdentity

Zdarzenie wywołuje `OrderLineIdentity::resolve()` dla każdej nowej pozycji zamówienia. Dotyczy to pozycji koszyka, szybkiego zamówienia jednego produktu, wyszukiwania produktów w panelu oraz pozycji z panelu lub powtórzonego zamówienia, które nie mają jeszcze danych identyfikacyjnych. Zdarzenie przekazuje `product`, `optionId` (identyfikator opcji koszyka, `0` oznacza brak opcji) oraz `identity` przez referencję.

Procedury obsługi mogą zmienić tylko `sku` (faktyczny SKU, np. SKU wariantu) i `gtin`. Następnie sCommerce przywraca `line_key`, `product_id`, `option_id` i `product_sku`, co uniemożliwia ich podmianę. Wszystkie klucze opisano w rozdziale [Migawka pozycji zamówienia](integration.md#migawka-pozycji-zamówienia).

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveLineIdentity', function (array $payload) {
    if ($payload['optionId'] === 3) {
        $payload['identity']['sku'] = $payload['product']->sku . '-RED';
    }
});
```

### sCommerce.ResolveProductFulfilment

Zdarzenie wywołuje `sProduct::fulfilment($optionId)`. Dane zawierają `product`, `optionId` i `fulfilment` (`['shipping' => bool, 'inventory' => bool]`). Domyślnie produkty typu **Wirtualny** i **Usługa** nie wymagają dostawy ani ewidencji stanów magazynowych. Dla wszystkich pozostałych obowiązują oba wymagania. Aby móc wybrać te typy w edytorze produktu, włącz je w ustawieniach produktów (**Dostępne typy**).

Pierwsza odpowiedź w postaci tablicy zastępuje wartości domyślne podanych kluczy. Pominięte klucze zachowują wartości domyślne. Zwróć `null`, aby niczego nie zmieniać.

```php
Event::listen('sCommerce.ResolveProductFulfilment', function (array $payload) {
    if ($payload['product']->sku === 'GIFT-CARD') {
        return ['shipping' => false];
    }
    return null;
});
```

Każda pozycja koszyka i zamówienia przechowuje wynik w polach `requires_shipping` i `tracks_inventory`.

- Koszyk ogranicza ilość do dostępnego stanu tylko dla pozycji z ewidencją zapasów. Można więc zamówić usługę ze stanem `0`.
- Gdy opcja `basic.deliveries_on` jest włączona, formularz wymaga wyboru metody dostawy tylko wtedy, gdy co najmniej jedna pozycja wymaga dostawy. W przeciwnym razie system usuwa regułę `delivery.method` przed `sCommerce.CheckoutValidationRules`, nie dolicza kosztu dostawy i zapisuje w zamówieniu `delivery_info = {"method": "", "required": false, "cost": 0}`.
- `sCheckout::requiresDelivery()` zwraca wynik tej decyzji, a `initCheckout()` udostępnia go jako `requiresDelivery`, dzięki czemu szablon może ukryć etap dostawy.

Pozycje zamówień utworzonych przed wersją 1.4.0 nie mają tych flag. System zakłada, że wymagają dostawy i ewidencji zapasów.

### sCommerce.ResolveOrderTaxes

Zdarzenie występuje raz dla każdego nowego zamówienia (zwykłego i szybkiego) przed pierwszym zapisem. Podatki zawsze przekazuje procedura obsługi. sCommerce ich nie oblicza. Zdarzenie przekazuje `order` (niezapisany `sOrder`), `lines` i `totals` (oba przez referencję) oraz `source` (`storefront` lub `storefront_quick`).

W każdej pozycji `lines` procedury obsługi mogą ustawić poniższe opcjonalne klucze.

| Klucz | Typ |
|---|---|
| `tax_rate` | float, procent |
| `tax_code` | string, do 32 znaków |
| `unit_price_net` | float, cena jednostkowa bez podatku |
| `unit_price_gross` | float, cena jednostkowa z podatkiem |
| `tax_amount` | float, podatek od całej pozycji |
| `prices_include_tax` | bool |
| `retail_excise_amount` | float, akcyza detaliczna zawarta w kwocie pozycji |

System zapisuje `totals` w kolumnie `s_orders.totals`. Obsługiwane klucze to `subtotal_net`, `subtotal_gross`, `shipping_net`, `shipping_gross`, `shipping_tax_rate`, `discount_gross`, `tax_total`, `grand_total`, `retail_excise_total` (float) oraz `prices_include_tax` (bool). W pozycjach z akcyzą detaliczną sCommerce ustawia `retail_excise_amount` przed tym zdarzeniem, więc procedury obsługi widzą tę wartość i mogą ją zmienić.

System ignoruje wartości niewłaściwego typu, inne klucze, dodane pozycje oraz zmiany cen lub ilości. Pole `cost` zamówienia nigdy się nie zmienia. Jeśli `totals.grand_total` różni się od niego o więcej niż `0.01`, ostrzeżenie trafia do kanału `scommerce`. Bez procedur obsługi `totals` zachowuje wartość `NULL`, a pozycje pozostają bez zmian.

```php
Event::listen('sCommerce.ResolveOrderTaxes', function (array $payload) {
    foreach ($payload['lines'] as &$line) {
        $line['tax_rate'] = 23;
        $line['unit_price_gross'] = (float) $line['priceAsFloat'];
        $line['unit_price_net'] = round($line['unit_price_gross'] / 1.23, 2);
        $line['prices_include_tax'] = true;
    }
    unset($line);
    $payload['totals'] = ['grand_total' => (float) $payload['order']->cost, 'prices_include_tax' => true];
});
```

### sCommerce.BeforeOrderCreate

Zdarzenie występuje tuż przed pierwszym zapisem nowego zamówienia zwykłego lub szybkiego. Przekazuje `order` (niezapisany `sOrder`), `data` (dane formularza bez flag środowiska przesłanych przez klienta) i `source`. Procedury obsługi mogą ustawiać atrybuty zamówienia. Pola projektu, np. datę rezerwacji lub adres wykonania usługi, zapisuj w kolumnie JSON `s_orders.meta`. W panelu na stronie zamówienia pole `meta` jest dostępne tylko do odczytu.

```php
Event::listen('sCommerce.BeforeOrderCreate', function (array $payload) {
    $meta = $payload['order']->meta ?? [];
    $meta['booking'] = ['date' => $payload['data']['booking_date'] ?? '', 'slot' => '09:00-11:00'];
    $payload['order']->meta = $meta;
});
```

Pole `meta.integration` jest zarezerwowane dla opisanego poniżej kontekstu zamówienia. Procedury obsługi nie mogą go zmienić.

## Zaufany kontekst zamówienia

Sklep pozostaje w trybie produkcyjnym. Zaufany użytkownik, np. tester z kontem QA, może składać zamówienia testowe w działającym sklepie, podczas gdy pozostali klienci robią prawdziwe zakupy. Dla każdego nowego zamówienia sCommerce ustala środowisko na serwerze. Klient nie może go wybrać za pomocą przesłanych danych.

### sCommerce.ResolveCheckoutContext

Zdarzenie występuje przy składaniu zamówienia w sklepie (`processOrder()`) oraz przy szybkim zamówieniu, przed sprawdzeniem metody płatności, zapisem zamówienia, realizacją płatności i wysłaniem jakiejkolwiek wiadomości. Przekazuje `data` (dane formularza), `source` i `context` przez referencję. Kontekst domyślny to `['environment' => 'live', 'actorId' => <logged-in web or manager user id, 0 for guests>]`.

Po sprawdzeniu uprawnień użytkownika na serwerze procedura obsługi może ustawić poniższe pola.

- `environment` — `live` lub `test`.
- `reference` — ciąg znaków lub tablica o rozmiarze do 2 KB, których treści system nie interpretuje, np. dane połączenia ze środowiskiem testowym.
- `testRecipients` — adresy e-mail odbiorców wiadomości o zamówieniu testowym.
- `refusal` — wiadomość dla klienta. System przerywa składanie zamówienia przed utworzeniem zamówienia, pobraniem płatności i wysłaniem wiadomości, np. jeśli wybrany operator nie pozwala odizolować płatności testowej.

Następnie sCommerce sprawdza kontekst. Odrzuca każde inne środowisko bez przełączania na produkcyjne. Goście nie mogą otrzymać `test`, a `actorId` i `source` zawsze pochodzą z żądania. Zanim procedury obsługi i metody płatności otrzymają dane, system usuwa klucze, za pomocą których klient mógłby wskazać środowisko (`environment`, `test`, `is_test`, `test_mode`, `sandbox`, `livemode`, `checkout_context`, `meta`, `integration` oraz ich odpowiedniki w zapisie camelCase).

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveCheckoutContext', function (array $payload) {
    $userId = $payload['context']['actorId'];
    if ($userId > 0 && in_array($userId, config('shop.test_users', []), true)) {
        $payload['context']['environment'] = 'test';
        $payload['context']['reference'] = ['connection' => 'stripe-sandbox'];
        $payload['context']['testRecipients'] = ['qa@example.com'];
    }
});
```

System zapisuje ustalony kontekst raz w `s_orders.meta.integration`. Kolejne zapisy, wylogowanie ani zmiany ról nie wpływają na niego. Odczytaj go przez `CheckoutContext::of($order)`. Zamówienia bez zapisanego kontekstu są traktowane jako produkcyjne (`live`).

- Metody płatności otrzymują kontekst jako `checkout_context` w `processPayment()` zarówno z formularza zamówienia, jak i z linków do płatności przekazujących `order`, niezależnie od tego, kto otworzył link. Dobieraj dane dostępowe do środowiska testowego lub produkcyjnego na podstawie tego kontekstu, bez względu na aktualnego użytkownika.
- Wiadomości o zamówieniu testowym trafiają wyłącznie do `testRecipients`. Przy pustej liście nikt ich nie otrzyma. System nigdy nie wysyła ich do sklepu ani do klienta.
- Zamówienia testowe są wyłączone z automatycznego księgowania płatności offline oraz ze statystyk pulpitu i listy zamówień. Na liście znajdziesz je pod linkiem **Zamówienia testowe**. Są oznaczone etykietą **TEST**.
- Zakresy `sOrder::live()` i `sOrder::test()` filtrują zapytania, a `$order->isTest()` sprawdza pojedyncze zamówienie. Zdarzenia zamówień przekazują `environment`.
- Wpis rejestru, którego `metadata.environment` różni się od środowiska zamówienia, jest odrzucany (zob. [Zapis płatności](payments/index.md#metadane)).

Kontekst testowy wymaga kolumny `s_orders.meta`. Uruchom migracje sCommerce. Bez tej kolumny system odrzuca zamówienia testowe, a produkcyjne nadal obsługuje. Obsługę funkcji sprawdzisz przez `sCommerce::supportsIntegration('checkout-context')`.

## Zdarzenia przesyłek

### sCommerce.ShipmentUpdated

Od wersji 1.4.0 utworzenie przesyłki lub zmiana jej statusu, numeru lub linku do śledzenia, przewoźnika, usługi, pozycji lub dat wywołuje `sCommerce.ShipmentUpdated`. Tak jak w przypadku zamówień zdarzenie występuje dopiero po zatwierdzeniu transakcji i zachowuje kontekst zakresu zdarzeń. System nigdy nie łączy tych zdarzeń. Ponowny zapis tych samych danych nie wywołuje zdarzenia.

Zdarzenie przekazuje poniższe dane.

- `event` i `shipment` (niezależna kopia `sOrderShipment` tylko do odczytu).
- `shipmentId`, `shipmentUuid`, `sequence`, `orderId`, `orderUuid`, `environment` (`live` lub `test` z zamówienia).
- `created` (bool), `oldStatus` (`null` przy tworzeniu) i `newStatus`.
- `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `shippedAt`, `deliveredAt` (UTC, np. `2026-10-21T08:00:00Z`), `metadata`.
- `fullyShipped` i `fullyDelivered` — informacja, czy wszystkie produkty z zamówienia wymagające dostawy zostały już odpowiednio wysłane lub dostarczone.
- `shipmentSource` i `externalRef` — system, który zapisał przesyłkę, oraz jej identyfikator w tym systemie.
- Klucze kontekstu `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` i `occurredAt`. Jak w innych zdarzeniach `source` określa zakres zdarzeń. Źródło przesyłki wskazuje osobne pole `shipmentSource`.

Zdarzenie przesyłki poprzedza wywołane przez nie zdarzenia zamówienia, np. `sCommerce.OrderStatusChanged` przy zmianie statusu na *Wysłano*. API opisano w rozdziale [Przesyłki i śledzenie](deliveries.md#przesyłki-i-śledzenie-api-i-zdarzenia). Obsługę sprawdzisz przez `sCommerce::supportsIntegration('shipments')`.

## Zdarzenia magazynowe

### sCommerce.ResolveProductStock

Od wersji 1.4.0 koszyk pyta `Seiger\sCommerce\Services\StockResolver::available()`, ile jednostek produktu może dodać. Liczy się pierwsza liczba całkowita zwrócona przez procedurę obsługi `sCommerce.ResolveProductStock`. Wartość `null` przekazuje decyzję kolejnej procedurze. Dane zawierają `product`, `modificationId` (zawsze `0`, ponieważ identyfikator opcji koszyka nie oznacza modyfikacji), `quantity` (lokalny stan `s_products.inventory`) i `context` (`optionId` oraz żądaną ilość `quantity`). Przed procedurami obsługi system pyta podłączonego dostawcę stanów. Jeśli nie otrzyma żadnej odpowiedzi, używa lokalnego stanu.

```php
Event::listen('sCommerce.ResolveProductStock', function (array $payload) {
    return $payload['product']->sku === 'GIFT-CARD' ? 1000 : null;
});
```

### Dostawca stanów magazynowych

Pakiet może korzystać z zewnętrznego źródła stanów, np. ERP. W swoim dostawcy usług zarejestruj powiązanie `Seiger\sCommerce\Interfaces\StockProviderInterface` za pomocą `app()->bind(StockProviderInterface::class, ErpStock::class)`. System korzysta najwyżej z jednego dostawcy stanów.

- `available(sProduct $product, int $modificationId = 0, array $context = []): ?int` zwraca ilość lub `null`, aby system sprawdził kolejno procedury obsługi zdarzenia i lokalny stan.
- System wywołuje `commit(sOrder $order): bool` i `release(sOrder $order): bool`, gdy włączono pomniejszanie stanu na podstawie zamówień (zobacz [Konfiguracja](../configuration.md#stany-magazynowe)). Zwróć `true`, jeśli dostawca obsłużył zamówienie. Wtedy sCommerce nie zmieni lokalnych stanów. Stan przywraca ten sam system, który go pomniejszył. Jeśli sCommerce odjął towar lokalnie, przywróci go lokalnie bez pytania dostawcy.
- Po błędzie lub awarii obie metody mogą zostać wywołane ponownie. Zapewnij ich idempotentność w obrębie zamówienia, np. używając jego UUID jako klucza.

### Aktualizacja stanów magazynowych

`Seiger\sCommerce\Services\StockWriter::set($productOrId, $quantity, 0, 'erp', $availability)` ustawia stan i opcjonalnie dostępność jednego produktu (`0` brak, `1` dostępny, `2` na zamówienie). Wariant GROUP ma osobny rekord produktu, więc przekaż produkt wariantu. System odrzuca `modificationId` różny od zera, ponieważ rekordy `s_product_modifications` nie mają własnego identyfikatora. Zapis bez zmian nie wywołuje zdarzenia. Rdzeń nie buforuje stanów, więc nie czyści pamięci podręcznej. Procedury obsługi `sCommerce.ProductStockChanged` mogą czyścić własne pamięci podręczne.

### sCommerce.ProductStockChanged

Od wersji 1.4.0 zmiana `s_products.inventory` lub `s_products.availability` wywołuje `sCommerce.ProductStockChanged` niezależnie od źródła zapisu (formularz produktu, import CSV, `StockWriter` lub pomniejszenie stanu na podstawie zamówienia). Podobnie jak zdarzenia zamówienia zdarzenie występuje dopiero po zatwierdzeniu transakcji i zachowuje kontekst zakresu. W jednym zakresie system łączy zmiany tego samego produktu od pierwszej starej wartości do ostatniej nowej. Jeśli wynik nie różni się od stanu początkowego, pomija zdarzenie.

Dane zawierają `event`, `productId`, `modificationId` (zawsze `0`), `sku`, `oldQuantity`, `newQuantity`, `oldAvailability`, `newAvailability`, `stockSource` (źródło zapisu — `manager`, `import`, `order`, źródło przekazane do `StockWriter` lub źródło zakresu zdarzeń przy innych zapisach modelu) oraz klucze kontekstu `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` i `occurredAt`. Pomniejszanie i przywracanie stanu na podstawie zamówień odbywa się w zakresie zdarzeń ze źródłem `inventory`.

W przypadku produktów sprzedawanych na wagę, według długości, objętości lub liczby sztuk wszystkie ilości (stan, zdarzenia, odjęcia i `available()` dostawcy) wyraża się w jednostkach bazowych — gramach, milimetrach, mililitrach lub sztukach. Zobacz [Ilości mierzone](measured-quantities.md#zapasy-i-przesyłki).

### Korekta stanu po edycji zamówienia

Od wersji 1.4.0 edycja produktów w zamówieniu, dla którego sCommerce pomniejszył stan lokalnie, koryguje stan w tym samym żądaniu. `StockCommitter::adjust($order)` odejmuje lub przywraca różnicę dla zmienionych, dodanych i usuniętych pozycji, zarówno dla produktów na sztuki, jak i na miarę. Tak samo działa wprowadzenie rzeczywistej ilości. Jeśli towaru nie wystarcza na zwiększenie ilości, system nie zapisuje zmian. Zamówień obsłużonych przez dostawcę stanów nie koryguje lokalnie. Dostawca otrzymuje `sCommerce.OrderUpdated`. Przy późniejszym zwrocie system przywraca dokładnie skorygowane ilości. Przed wersją 1.4.0 edycja w panelu nie zmieniała odjętych ilości.

Obsługę sprawdzisz przez `sCommerce::supportsIntegration('stock-provider')`.

## Podział pozycji koszyka

### sCommerce.SplitCartLine

Od wersji 1.4.0 procedura obsługi może rozdzielić jedną pozycję koszyka (produkt, opcję i ilość) na kilka pozycji zamówienia o różnych cenach. Sam sCommerce nie prowadzi ewidencji partii. Zdarzenie pozwala pakietowi do obsługi partii lub adapterowi ERP zastosować własne reguły.

- Dla towarów akcyzowych z ceną ustaloną dla partii najpierw sprzedaj jednostki ze starszej partii po jej cenie, a dopiero potem otwórz następną.
- W przypadku towarów łatwo psujących się sprzedaj najpierw po obniżonej cenie jednostki z partii, której termin przydatności wkrótce upływa. Pozostałe jednostki tej samej pozycji sprzedaj po zwykłej cenie.
- Jeśli towar musi pochodzić z jednej partii, np. płytki o tym samym odcieniu, procedura obsługi wskazuje partię w pozycji.

Koszyk, zwykły formularz zamówienia i szybkie zamówienie jednego produktu wywołują zdarzenie dla każdej pozycji po ustaleniu jej ceny. Dane obejmują `product`, `optionId`, `quantity` (w jednostkach bazowych dla produktów na miarę), `currency` i `pricing` (ustaloną cenę pozycji, zobacz [sCommerce.ResolveProductPrice](#scommerceresolveproductprice)). Decyduje pierwsza procedura, która zwróci tablicę. Zwróć `null`, aby pozostawić pozycję bez podziału.

Odpowiedź zawiera listę części, których ilości sumują się do ilości całej pozycji.

| Klucz | Wymagane | Znaczenie |
|---|---|---|
| `key` | tak | Klucz unikatowy w obrębie pozycji, od 1 do 40 znaków. Dozwolone są litery, cyfry, `.`, `_` i `-`, np. `lot-11` |
| `quantity` | tak | Dodatnia liczba całkowita |
| `priceAsFloat` | nie | Cena jednostkowa w walucie `currency`. Jeśli jej nie podano, obowiązuje cena pozycji |
| `oldPriceAsFloat` | nie | Przekreślona cena sprzed obniżki, tylko w połączeniu z `priceAsFloat`. Domyślnie brak |
| `label` | nie | Tekst do 255 znaków dla klienta i pracownika sklepu, np. `Best before 27.10 18:00` |
| `allocation` | nie | Tablica kodowana jako JSON i zapisywana bez zmian w pozycji zamówienia, np. identyfikatory partii i ilości |

Nieprawidłowa odpowiedź, np. niezgodna suma ilości, powtórzony klucz lub ujemna cena, powoduje wyjątek `UnexpectedValueException`. Dzięki temu błąd procedury obsługi nie prowadzi do sprzedaży po błędnej cenie.

```php
use Illuminate\Support\Facades\Event;
use Seiger\sCommerce\Cart\CartLineParts;

Event::listen(CartLineParts::EVENT, function (array $payload) {
    $lots = MyLots::sellable($payload['product']->id); // od najstarszej partii, każda z polami id, quantity, price i markdown
    if ($lots === []) {
        return null;
    }
    $parts = [];
    $left = $payload['quantity'];
    foreach ($lots as $lot) {
        $units = min($left, $lot->quantity);
        if ($units > 0) {
            $parts[] = array_filter([
                'key' => 'lot-' . $lot->id,
                'quantity' => $units,
                'priceAsFloat' => $lot->markdown ?? $lot->price,
                'oldPriceAsFloat' => $lot->markdown !== null ? $payload['pricing']['priceAsFloat'] : null,
                'label' => $lot->markdown !== null ? 'Najlepiej spożyć przed ' . $lot->expiresAt->format('d.m H:i') : null,
                'allocation' => ['lots' => [['id' => $lot->id, 'quantity' => $units]]],
            ], static fn ($value) => $value !== null);
            $left -= $units;
        }
    }

    return $parts;
});
```

Każda część staje się osobną pozycją koszyka i zamówienia.

- Jej `line_key` ma postać `{productId}:{optionId}:{key}`, np. `5:0:lot-11`.
- Cenę, sumę, VAT i pola kaucji system oblicza osobno dla każdej części. Zadeklarowane wymiany opakowań przypisuje po kolei do poszczególnych części.
- Część zawiera `part_key` oraz opcjonalne `part_label` i `allocation`. Wiadomości o zamówieniu, strona zamówienia w panelu i wydruk pokazują `part_label` pod nazwą produktu.
- Tylko w koszyku `cart_quantity` oznacza ilość całej pozycji. Kontrolka zmiany ilości podzielonej pozycji musi przesyłać tę łączną ilość, ponieważ `sCart::addProduct()` ustawia ilość całej pozycji. System nie zapisuje `cart_quantity` w zamówieniach.

Przed zapisem zamówienia system ponownie przelicza ceny pozycji. Jeżeli podział się zmienił, np. po wyprzedaniu partii, klucze pozycji lub ceny będą inne. Klient otrzyma `cart_changed` z nowymi pozycjami i podsumowaniem.

Procedura obsługi musi również uwzględniać pozostałe reguły partii.

- **Stan magazynowy.** Zdarzenie `sCommerce.ResolveProductStock` lub dostawca stanów powinny zwracać ilość dostępną do sprzedaży.
- **Cena w katalogu.** Zdarzenie `sCommerce.ResolveProductPrice` powinno zwracać na potrzeby kart produktów cenę pierwszej jednostki.
- **Pomniejszanie stanu.** Za stan partii odpowiada `StockProviderInterface`, który odczytuje `allocation` z pozycji zamówienia. sCommerce nie interpretuje przydziałów. Przy lokalnym pomniejszaniu stanu nadal sumuje części tego samego produktu.

Klucze części pozostają na serwerze. Przy zapisie zamówienia w panelu pozycje zachowują `part_key`, `part_label` i `allocation` zapisane pod ich `line_key`. Pozycje dodane w panelu nie mają tych pól. Zmiana ilości w podzielonej pozycji zmienia samą pozycję i pozostawia przydział bez zmian. Dostawca stanów otrzymuje `sCommerce.OrderUpdated`. Powtórzone zamówienia zachowują zapisane ceny i etykiety, ale pomijają `allocation`.

Obsługę sprawdzisz przez `sCommerce::supportsIntegration('line-parts')`.

## Dodatkowe zdarzenia panelu administracyjnego i sklepu

Rejestrując obsługę zdarzeń panelu, użyj prefiksu evolution. Zdarzenia cenowe mają dokładne nazwy sCommerce.* bez tego prefiksu. Po stronie przeglądarki używaj poniższych funkcji zwrotnych. Struktura odpowiedzi zależy od operacji.

- `evolution.sCommerceManagerTabsEvent`
- `evolution.sCommerceManagerSettingsSaveEvent`
- `evolution.sCommerceAfterProductContentSave`
- `evolution.sCommerceAfterOrderSave` — przestarzałe zdarzenie dostępne tylko w panelu. Występuje po pomyślnym zapisie formularza zamówienia, zbiorczej zmianie statusu, zbiorczym oznaczeniu zamówień jako opłaconych oraz przy powtarzaniu zamówienia. Przekazuje zapisane zamówienie jako `item`. Dla zamówień ze sklepu używaj opisanych wyżej zdarzeń domenowych, ponieważ to zdarzenie ich nie obejmuje.

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## sCommerce.ResolveCurrencies

Zdarzenie pozwala rozszerzyć, zastąpić lub przefiltrować wykaz walut bez edycji `config/currencies.php`. Jeśli w pamięci podręcznej nie ma wykazu, sCommerce wczytuje listę ISO, wywołuje procedury obsługi w kolejności rejestracji, stosuje ustawienia projektu `sCommerce.currencies.<alpha>` i zapisuje całą listę w pamięci podręcznej na około miesiąc. Każda procedura otrzymuje `['currencies' => Collection]` z wynikiem poprzedniej i zwraca nową kolekcję Collection lub null. Filtr `getCurrencies($where)` działa po zapisaniu listy w pamięci podręcznej.

Poniższa procedura dodaje własną walutę.

```php
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
// Zarejestruj w dostawcy usług projektu przed pierwszym pobraniem waluty.
Event::listen('sCommerce.ResolveCurrencies', static function (array $payload): Collection {
    return $payload['currencies']->concat([[
        'name' => 'Euro Walraven',
        'alpha' => 'EUR_WAL',
        'numeric' => null,
        'symbol' => '€',
        'position' => 'before',
        'show' => 1,
        'thousands' => '&nbsp;',
        'decimals' => '.',
        'exp' => 2,
        'country' => [],
    ]]);
});
```

Ustawienia dotyczą też dodanych walut. Na przykład `currencies.EUR_WAL.symbol` zastępuje symbol podany przez procedurę obsługi. Procedury działają tylko podczas tworzenia wspólnej pamięci podręcznej i nie mogą zależeć od użytkownika, sesji ani żądania. Zarejestruj je przed pierwszym odczytem wykazu. Nie czyść pamięci podręcznej przy każdym żądaniu ani wewnątrz procedury. Po zmianie danych procedury, ustawień lub kodu użyj systemowego czyszczenia pamięci podręcznej. Kolejne żądanie odbuduje wykaz. Już wczytana instancja zachowa listę w pamięci do końca żądania.

Zdarzenie rozszerza tylko wykaz. Import cen we własnych walutach wymaga osobnej obsługi ich kodów w walidacji API, zapisie w sPricing i przeliczaniu walut. Po wdrożeniu obsługi zdarzenia wyczyść poprzednią pamięć podręczną walut. W przeciwnym razie procedury nie zostaną wywołane do czasu jej odbudowania.
