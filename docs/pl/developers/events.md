---
id: events
title: Zdarzenia
sidebar_position: 9
---

> Wersja 1.5.0 jest planowana i nieopublikowana. Patrz [Polityka wydania API](../developer-guide.md).

Wydarzenia Evo zapewniają prostą implementację wzorca obserwatora, pozwalającą na subskrypcję i wysłuchanie różnych wydarzeń, które mają miejsce w Twojej aplikacji. Korzystanie z zdarzeń jest wygodne w zarządzaniu dodatkowymi parametrami sCommerce. Poniżej znajduje się lista zarezerwowanych zdarzeń.

## Interfejs menedżera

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

## Rejestracja nasłuchiwania zdarzeń

Zarejestruj wtyczkę w projekcie przed uruchomieniem zdarzenia. Zdarzenie oszczędzania produktu zapewnia `product` i `text`. Do zmiany koszyka używaj `sCommerce.onAddedToCart` i `sCommerce.onRemovedFromCart` w przeglądarce. Posłuchaj `sCommerce.OrderCreated` i `sCommerce.OrderUpdated` na serwerze do realizacji zamówień.

```php
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

Event::listen('evolution.sCommerceAfterProductSave', static function (array $params) {
    Log::info('Product saved', ['product_id' => $params['product']->id]);
});
```

## Cena koszyka

`sPriceResolver` to pojedynczy punkt rozdzielczości cenowej dla modelu produktu, sklepu, koszyka i checkoutu. Po zainstalowaniu `sPricing` otrzymuje on kontekst obecnego użytkownika i może zwrócić stosowną cenę osobistą lub skumulowaną. Dane strony buforowej pozostają neutralne dla użytkownika; cena kontekstowa jest stosowana w trakcie żądania, więc udostępniane dane podręczne nie mogą narażać ceny jednego klienta na inny.

W przypadku gdy `sPricing` jest niedostępny lub nie ma odpowiedniej ceny, sCommerce stosuje historyczny rozjemca cen detalicznych:

- `price_special` stosuje się, gdy jest większy niż `0` i niższy niż `price_regular`;
- w przeciwnym razie stosuje się `price_regular`.

Ceny hurtowe są kontrolowane po stronie serwera, a nie z danych z prośba frontend. Dzięki temu w koszykach i kasie są zabezpieczone przed manipulacjami po stronie klienta.

### Tryb cen w sesji

Użyj fasady `sCart`, aby przełączyć aktualną sesję klienta na cenę hurtową:

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setPriceMode('wholesale');
```

Reset sesji z powrotem do domyślnych cen detalicznych:

```php
sCart::clearPriceMode();
```

Ceny hurtowe stosują tę samą zasadę co ceny detaliczne:

- `price_opt_special` stosuje się, gdy jest większy niż `0` i niższy niż `price_opt_regular`;
- w przeciwnym razie stosuje się `price_opt_regular`.

### Ceny z VAT i bez VAT

Od 1.4.0, sklep może pokazać ceny z VAT (brutto) lub bez VAT (net). Ceny produktów są przechowywane w VAT; jest to tylko wyświetlane, a cena pobierana w koszyku i przy kasie jest zawsze przechowywana cena.

Ustawienia (**Ustawienia → Produkt**):

- **Ceny bez VAT** (`product.vat_display_on`, domyślnie wyłączone) włącza funkcję. Podczas gdy jest wyłączony, poniższe ustawienia są ukryte, ceny są zawsze wyświetlane z VAT, klawisze ekranu równe naliczonych cen i `scommerce/vat-display` odpowiedzi `404`;
- **Współczynnik VAT, %** (`product.vat_rate`, domyślna `0`): stawka wliczona w ceny produktów. W przypadku `0` cena netto jest równa cenie brutto;
- **Domyślnie ceny sklepowe** (`product.vat_display`, `gross` lub `net`, domyślna `gross`): wartość domyślna dla odwiedzających, którzy nie wybrali, e.g. `net` do sklepu B2B. Ma to wpływ tylko na sklep;
- **Bez VAT** w **Prezentacja wykazu produktów** (`products.show_field_price_net`, domyślnie): kolumna listy produktów menedżera z ceną bez VAT i dołączoną akcyzą detaliczną (`sProduct::priceNetTo()`), pokazana podczas gdy ceny bez VAT są włączone.

Domyślne wartości produktów sprzedawanych według pomiaru i zaokrąglenia do stopnia na jednostkę mają własny blok **Ilości mierzone** na tej samej stronie ustawień.

Cena netto wynosi `round(gross / (1 + rate / 100), 2)`. Szablony odczytują te wartości:

| gdzie | Klucze |
|---|---|
| `sProduct` (strony produktu) | `$product->displayPrice`, `displayPriceAsFloat`, `displayOldPrice`, `priceNet`, `priceNetAsFloat`, `priceGross`, `priceGrossAsFloat`, `oldPriceNet`, `vatRate`; `$product->vatPricing()` zwraca wszystkie klucze jednocześnie |
| `sCommerce::productCards()` (wypisy) | `displayPrice`, `displayOldPrice`, `priceNet`, `priceGross`, ich warianty `AsFloat`, `vatRate`, `vatDisplay` |
| Pozycje `sCart::getMiniCart()` | te same klucze plus `sumNet`, `sumNetAsFloat`, `displaySum`, `displaySumAsFloat` |
| `sCart::getMiniCart()` razem | `totalSumNet`, `totalSumNetFormatted`, `totalSumDisplay`, `totalSumDisplayFormatted`, `vatDisplay` |

Istniejące klucze `price`, `priceAsFloat`, `sum` i `totalSum` utrzymują naliczane ceny. Wartości wyświetlania nie są przechowywane w liniach porządku.

Przełącz bieżącego gościa na serwerze:

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setVatDisplay('net');   // or 'gross'
sCart::getVatDisplay();        // 'net'
sCart::clearVatDisplay();      // back to the shop default
```

Przełącznik na przechowku może pomieścić `mode=gross|net` do `scommerce/vat-display` (route `sCommerce.vatDisplay`). Odpowiada za pomocą `vatDisplay` i zaktualizowanego `miniCart`.

#### sCommerce.ResolveProductVatRate

Zwraca inną stawkę za produkt, na przykład obniżoną stawkę. Dane zawierają `product`, `optionId` i `rate` (stopa sprzedaży). Pierwsza odpowiedź numeryczna z `0` do `100` jest stosowana; zwraca `null`, aby utrzymać stawkę sklepową.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductVatRate', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'BOOK-') ? 10 : null;
});
```

#### sCommerce.ResolveVatDisplay

Obejmij tryb wyświetlania, na przykład w celu pokazania cen netto zalogowanym klientom biznesowym. Dane zawierają `mode` (wybór sesji lub domyślny sklep). Stosuje się pierwszą odpowiedź `gross` lub `net`.

```php
Event::listen('sCommerce.ResolveVatDisplay', function (array $payload) {
    $userId = (int) evo()->getLoginUserID('web');
    return $userId && in_array($userId, config('shop.business_customers', []), true) ? 'net' : null;
});
```

`sCommerce::supportsIntegration('vat-display')` raportuje wsparcie.

#### Akcyza w sprzedaży detalicznej

Niektóre towary (na przykład alkohol, tytoń i paliwo) posiadają detaliczny podatek akcyzowy pobierany od ceny VAT i drukowany oddzielnie na paragonie. Zapisana cena go zawiera, więc cena naliczona nie zmienia.

- **Akcyza w sprzedaży detalicznej** (`product.retail_excise_on`, domyślnie wyłączone) włącza funkcję. Podczas jej wyłączenia nie oblicza się ani nie przechowuje akcyzy, a jej ustawienie szybkości jest ukryte.
- **Detaliczna stawka akcyzy, %** (`product.retail_excise_rate`, domyślna `0`) ustala stawkę dla całego sklepu. Zazwyczaj pozostaje `0`, a słuchacz `sCommerce.ResolveProductRetailExciseRate` zwraca wskaźnik dla produktów dotkniętych. Jego ładowność zawiera `product`, `optionId` i `rate`; stosuje się pierwszą odpowiedź numeryczną z `0` do `100`.
- Dla ceny przechowywanej P i podatku akcyzowego r, akcyza wynosi `round(P × r / (100 + r), 2)`. Cena bez VAT wyklucza również akcyzę: `round((P − excise) / (1 + VAT / 100), 2)`. Na przykład w przypadku VAT 23 % i akcyzy 5 %, cena 129.15 zawiera akcyzę w wysokości 6.15 oraz cenę bez VAT z 100.00.
- Klawisze wyświetlające: `retailExciseRate`, `retailExciseAmount` i `retailExciseAmountAsFloat` na produktach, zawierające karty i koszyki; `sumRetailExcise` i `sumRetailExciseAsFloat` na koszykach; `totalRetailExcise` i `totalRetailExciseFormatted` w mini-karcie.
- Linie zamówień takich produktów magazynują `retail_excise_rate` i `retail_excise_amount` (podatek akcyzowy zawarty w sumie linii) na odbiór. Ilość jest obliczana ponownie, gdy menedżer edytuje linie lub zapisuje kolejność powtarzania. Strona zamówienia menedżera i dokument wydruku pokazują go jako **W tym akcyza detaliczna**.

```php
Event::listen('sCommerce.ResolveProductRetailExciseRate', function (array $payload) {
    return in_array($payload['product']->sku, ['BEER-05', 'WINE-07'], true) ? 5 : null;
});
```

`sCommerce::supportsIntegration('retail-excise')` raportuje wsparcie.

### sCommerce.ResolveProductDeposit

Zwraca zwróconą wpłatę za jednostkę produktu, na przykład depozyt butelkowy. Jest wysyłany tylko w czasie, gdy **Kaucje za opakowania zwrotne** jest włączony. Dane zawierają `product`, `optionId`, `currency` i `deposit` (produkt jest **Depozyt na kontenery** przekonwertowany na `currency`). Pierwsza nieujemna odpowiedź numeryczna jest używana; zwraca `null`, aby ją zachować. Zob. [Kaucje za opakowania zwrotne](payments/index.md#kaucje-za-opakowania-zwrotne).

```php
Event::listen('sCommerce.ResolveProductDeposit', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'WATER-19') ? 250 : null;
});
```

### sCommerce.CheckoutValidationRules

`getValidationRules(array $data, string $context = 'default')` jest jednym źródłem zasad standardowych, dostaw i wtyczek. Zwykłe zamówienie wykorzystuje pola użytkownika, dostawy i płatności; szybkie zamówienie wykorzystuje pola ilościowe, telefoniczne i e-mailowe. Wyłączone funkcje dostawy/płatności nie wymagają odpowiedniej metody. Oba zestawy zawierają tablicę produktów i zasady ilości całkowitej.

Ładunek Laravel Event zawiera `data`, `rules` przekazywane przez odniesienie i `context` (domyślnie `default`, `quick` dla szybkich zamówień). Modyfikuj `rules` na miejscu; wartości zwrotu są ignorowane. Później słuchacze widzą wcześniejsze zmiany. Przełącznik wybiera zasady bazowe; inne konteksty rozpoczynają się od normalnych reguł kasowania i pozostają dostępne dla wtyczek.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.CheckoutValidationRules', function (array $params): void {
    if ($params['context'] === 'default') $params['rules']['user.email'] = 'nullable|email';
    $params['rules']['products'][] = function ($field, $items, $fail) {
        // Project checks; call $fail('Message') to reject.
    };
});
```

`setOrderData()` zachowuje swoje zachowanie częściowo-aktualne: stosuje się tylko zasady dotyczące pól złożonych. `processOrder()` sprawdza przygotowane dane zlecenia serwera w oparciu o pełną tę samą regułę, złożoną przed utrzymaniem i płatnością, w tym w przypadku bezpośredniego wywołania. Szybkie zamówienie wywołuje jeden raz walidator i to zdarzenie, po przygotowaniu linii produktów serwera. Zgłoszone ilości pozostają niedane zarówno we wkładzie, jak i w liniach; przeliczanie liczby całkowitej, sumy pojedynczych produktów i depozyty są po pomyślnym zatwierdzeniu. Żądanie dostarczone `products` są ignorowane i zastąpione rzeczywistymi liniami produktu lub koszyka; częściowe formularze bez produktów pomijają tę zasadę. Pakiet nie zawiera żadnego atrybutu minimalnego lub klasy polityki specyficznej dla danego projektu.

Od 1.5.0 sklep jest sprawdzany przed zapisaniem zamówienia:

- `processOrder()` przecena linii, które utrzymywała od `initCheckout()` wraz z cenami bieżącymi, publikacją, stanem magazynowym i walutą. Gdy coś się różni, przechowuje bieżące linie i nie działa `error_code` `cart_changed` oraz nowe `products` i `cost`; klient ponownie potwierdza zamówienie. Linie powyżej akcji nie powiodło się z `out_of_stock`, w szybkich zamówieniach również.
- Koszt dostawy jest obliczany ponownie na każdym `setOrderData()` i znowu w `processOrder()`, i przeliczane z waluty kosztowej metody na walutę zlecenia. Nieudana próba pozostawiła dane z konta, więc powtórka nigdy nie dodaje dostawy dwa razy.
- Niepublikowane produkty nie mogą być dodawane do koszyka ani zamawiane. Szybkie zamówienia bez zamówienia `productId` koszyka; każda inna wartość niż liczba całkowita jest nieznanym produktem. Ilość sztuk zatrzymuje się na 1,000,000, a cena ujemna od słuchacza nigdy nie obniża całkowitej wartości.
- Trasy `scommerce/process-order` i `scommerce/quick-order` zwracają zamówienie jako `sOrder::toCustomerArray()` (brak notatek menedżera, historia lub `meta`) i zezwalają na `orders.rate_limit` zamówień na adres IP w minutach 10 (domyślnie 10, 0 = brak limitu, **Ustawienia → Koszyk i zamówienia**); powyżej odpowiadają `429` z `error_code` `rate_limited`.

Te trzy zdarzenia używają dokładnych nazw udokumentowanych na tej stronie, bez prefiksu `evolution.`. Poprzednie nazwy `evolution.sCommerceResolveProductPriceMode` i `evolution.sCommerceResolveProductPrice` nie są już wysyłane; użytkownicy projektu aktualizują i sPricing wraz z sCommerce.

### sCommerce.ResolveProductPriceMode

Wysyłka przez `sCart` przy dodawaniu produktu lub odczytywaniu mini-karta, oraz przez `sCheckout` przy rozstrzygnięciu ceny produktu na szybkie zamówienie. Pierwsza niepusta odpowiedź łańcuchowa jest używana: `wholesale` i `opt` normalizują się do `wholesale`; każda inna struna normalizuje się do `auto` (niewrażliwe na przypadki, ignorowane otaczające ją białe przestrzenie). Zwraca `null`, aby utrzymać tryb sesji, chyba że inny słuchacz go zastąpi. To zdarzenie nie zmienia sesji.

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

Ładunek towarowy zawiera:

- `product`: aktualny model produktu;
- `optionId`: opcja koszyka ID;
- `priceMode`: rozwiązane tryb sesji przed obejściem poziomu produktu.

### sCommerce.ResolveProductPrice

Wysłane przez `sPriceResolver::resolve()` po rozstrzygnięciu ceny bazowej/promocyjnej. Dane zawierają `product` (obiekt produktu), `optionId` (ID opcji, domyślnie `0`), `priceMode` (`auto` lub `wholesale`), `currency` (kod waluty wyświetlania) i `pricing` (początkowa tablica z `priceMode`, `priceAsFloat`, `oldPriceAsFloat`, `price`, `oldPrice`). Kwoty muszą być zwrócone w walucie wyświetlania.

Zastosowano pierwszą odpowiedź numeryczną lub tablicową; odpowiedzi nie są łączone między słuchaczami. Odpowiedź numeryczna ustala aktualną cenę i resetuje starą cenę do `0`. Tablica zastępuje tylko obsługiwane klucze. Powrót `null`, aby zostawić cenę niezmienioną i pozwolić innemu słuchaczowi go dostarczyć. Wszyscy słuchacze są wysyłani zanim ich odpowiedzi zostaną sprawdzone. `sPricing` słucha tego wydarzenia i zwraca `priceAsFloat` i `oldPriceAsFloat`; rozważ zamówienie rejestracji przy dodawaniu innego dostawcy cen.


Użyj tego zdarzenia, gdy projekt musi ustalić w pełni niestandardową cenę za dany produkt.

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

Słuchacz może zwrócić albo cenę liczbową, albo tablicę z dowolnym z tych kluczy:

- `priceMode`
- `price`
- `priceAsFloat`
- `oldPrice`
- `oldPriceAsFloat`

Jeżeli pominięto sformatowane wartości `price` lub `oldPrice`, sCommerce formatuje je z wartości liczbowych.

## Zdarzenia domenowe zamówień

Od 1.3.15, sCommerce dyspozytorów wpisane zdarzenia zamówień z modelu `sOrder`. Pokrywają one zamówienie sklepu, szybkie zamówienia, strony płatnicze i callback, formularz zamówienia menedżera, działania masowe, powtarzane zamówienia i każdy inny kod, który zapisuje zamówienia przez elokwentny. Użyj ich zamiast `evolution.sCommerceAfterOrderSave` w nowym kodzie.

Podobnie jak w przypadku zdarzeń cenowych, nazwy te nie mają prefiksu `evolution.`. Każdy słuchacz otrzymuje jedną tablicę asocjacyjną.

| Zdarzenie | Wysłane, gdy | Dodatkowe klucze |
|---|---|---|
| `sCommerce.OrderCreated` | Utworzono porządek | brak |
| `sCommerce.OrderUpdated` | Zmieniono kolumny porządku | `changes` |
| `sCommerce.OrderStatusChanged` | `status` zmieniony | `oldStatus`, `newStatus`, `oldStatusKey`, `newStatusKey` |
| `sCommerce.OrderPaymentStatusChanged` | `payment_status` zmieniony | `oldPaymentStatus`, `newPaymentStatus`, `oldPaymentStatusKey`, `newPaymentStatusKey` |
| `sCommerce.OrderCancelled` | `status` stał się `ORDER_STATUS_CANCELED` | `previousStatus` |
| `sCommerce.OrderDeleted` | Rozkaz został usunięty lub usunięty siłą. | `forced` (`false` dla delecji miękkiej) |

Każdy ładunek zawiera:

- `event`: obiekt zdarzenia (`Seiger\sCommerce\Events\Order*`);
- `order` to niezależna kopia `sOrder` zatwierdzonego wiersza z chwili zarejestrowania zmiany. Użyj go tylko do odczytu danych. Nie zapisuj go i odczytuj ponownie kolejność, gdy potrzebujesz jego bieżącego stanu;
- `orderId`, `orderUuid`, `reference`, `status`, `paymentStatus`, `cost`, `currency`, `isQuick`, `siteKey` (zamówienie `domain`);
- `environment`: `live` lub `test` dla zamówień [zaufany checkout testowy](#zaufany-kontekst-zamówienia);
- `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`: kontekst zmiany (zob. poniżej);
- `eventId` (UUID v4) i `occurredAt` (UTC, na przykład `2026-10-20T08:15:30.123Z`).

`changes` mapuje każdą zmienioną kolumnę na `['old' => ..., 'new' => ...]`, z dekodowanymi kolumnami JSON. `updated_at` nigdy nie jest wliczony w cenę. Klucze statusu to nietłumaczalne nazwy maszyn pochodzące ze stałych, na przykład `canceled`, `ready_for_shipment`, `paid` lub `authorized`. Można je dostać z `sOrder::orderStatusKey()` i `sOrder::paymentStatusKey()`. Zmiana statusu płatności jest zmianą prognozy zamówienia, nie dowodem na to, że pieniądze zostały przechwycone.

Nowe zamówienia otrzymują UUID w `s_orders.uuid`, gdy kolumna istnieje. Istniejące zamówienia nie są wypełniane i mogą zatrzymać `NULL`. Kolejność lokalna `id` pozostaje stabilnym kluczem do integracji; `uuid` i `reference` to dodatkowe identyfikatory.

### Zasady przekazywania zdarzeń

- Zdarzenia są wysyłane dopiero po tym, jak transakcja z bazą danych commituje. Zmiany zwrotne nigdy nie powodują zdarzeń.
- W obrębie zakresu zdarzeń zdarzenia są buforowane do momentu zakończenia zakresu zewnętrznego. Następnie są one łączone dla każdego zamówienia: `OrderCreated` absorbuje późniejsze aktualizacje i nosi ostatnie migawki. Kilka zdarzeń `OrderUpdated`, `OrderStatusChanged` lub `OrderPaymentStatusChanged` staje się jednym zdarzeniem od pierwszej starej wartości do ostatniej nowej wartości. Wartość, która wraca do pierwotnej wartości, zostaje usunięta. `OrderCancelled` i `OrderDeleted` nigdy nie są połączone.
- Dla każdego zamówienia zdarzenia są wysyłane w tej kolejności: tworzone, aktualizowane, zmieniany status, zmieniany status płatności, anulowane, usuwane. Rozkazy zachowują porządek, w którym zostały po raz pierwszy zmienione.
- Wyjątek od słuchacza jest zalogowany do kanału `scommerce` i nie zmienia udanej akcji kasowania lub menedżera w błąd. Późniejsze wydarzenia nadal są wysyłane. Inni słuchacze nieudanego zdarzenia nie są wywoływani po wyjątkach.
- Nie zwracaj `false` od słuchacza: Laravel przestaje dzwonić do pozostałych procedur obsługi tego wydarzenia.
- Bezpośrednie zapytania `DB::table('s_orders')->update()` obejście zdarzeń modelu.
- Dyspozytornia odbywa się w tym samym procesie PHP i nie jest trwałym outboxem. Jeśli integracja nie może stracić zmian, potrzebuje własnego trwałego przechowywania i okresowego pojednania.

### Zakres zdarzeń

`Seiger\sCommerce\Events\EventScope` mówi słuchaczom, którzy dokonali zmian. sCommerce wykorzystuje te wartości `source`: `storefront`, `storefront_quick`, `storefront_pay`, `payment_callback`, `manager`, `manager_bulk_status`, `manager_bulk_menu`, `manager_repeat`, `manager_payment_action`, `manager_container_return`, `manager_shipment`, `offline_settlement` i `system` (domyślnie gdy zakres nie jest otwarty).

Kodeks, który pisze zamówienia w imieniu integracji powinien otworzyć swój własny zakres. Słuchacze mogą wtedy ignorować zmiany spowodowane przez własne pisma:

```php
use Seiger\sCommerce\Events\EventScope;

EventScope::run('erp', 0, function () use ($order) {
    $order->status = \Seiger\sCommerce\Models\sOrder::ORDER_STATUS_SHIPPED;
    $order->save();
}, correlationId: $flowId, causationId: $remoteEventId, integrationActor: 'erp-sync');
```

`correlationId` i `causationId` są nieprzezroczystymi ciągami o znakach do 64. Zagnieżdżone zakresy dziedziczą aktora, korelację, związek przyczynowy i podmiot integracyjny, gdy nie są one określone. `EventScope::run()` zawsze zamyka zakres; gdy używasz `EventScope::begin()`, wywołaj `end()` w bloku `finally`.

### Przykład obsługi zdarzenia

Umieść procedur obsługi w `core/custom/packages/main/plugins/sCommerceEvents.php`, gdy główny dostawca usług ładuje ten katalog:

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.OrderStatusChanged', function (array $payload) {
    if ($payload['integrationActor'] === 'erp-sync') {
        return; // Ignore the echo of our own write.
    }

    if ($payload['newStatusKey'] === 'canceled') {
        // Notify an external system about $payload['orderId'] / $payload['orderUuid'].
    }
});
```

### Wykrywanie obsługi

Wykrywanie funkcji zamiast porównywania wersji pakietów:

```php
use Seiger\sCommerce\sCommerce;

$supported = class_exists(sCommerce::class)
    && defined(sCommerce::class . '::INTEGRATION_EVENTS_VERSION')
    && sCommerce::supportsIntegration('order-events');
```

`sCommerce::INTEGRATION_EVENTS_VERSION` (obecnie `1`) zmienia się tylko wtedy, gdy ładunek zmienia się w sposób porównywalny. `sCommerce::integrationFeatures()` zawiera listę dostępnych klawiszy funkcji, na przykład `line-identity`, `fulfilment-modes`, `line-tax-data` i `checkout-context`.

## Zdarzenia rejestru płatności

Od 1.3.15, każdy zapis do księgi płatności (`s_order_payments`) wysyła zdarzenie, w zależności od kodu. Stosują się one do tych samych zasad dostawy, co zdarzenia związane z zamówieniem: po zaciąganiu tylko, nigdy nie w przypadku pism zwrotnych, z tym samym kontekstem zakresu zdarzeń. Wydarzenia płatnicze nigdy nie są połączone.

| Zdarzenie | Wysłane, gdy | Dodatkowe klucze |
|---|---|---|
| `sCommerce.PaymentRecorded` | Utworzono wiersz dziennika | brak |
| `sCommerce.PaymentStatusChanged` | Zmienił się `status` wiersza księgi. | `oldStatus`, `newStatus` |

Każdy ładunek zawiera:

- `event` i `payment` (oddzielna kopia `sOrderPayment` przeznaczona wyłącznie do odczytu);
- `paymentId`, `orderId`, `orderUuid`, `sequence`, `kind`, `status`, `provider`, `providerRef`, `parentProviderRef`, `metadata`;
- `amount` i `amountMinor` (integerowe jednostki mniejsze, na przykład centy) oraz `currency`;
- klucze kontekstowe `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` i `occurredAt`.

Po zmianie statusu, która również zmienia status płatności zamówienia następuje `sCommerce.OrderPaymentStatusChanged`. Obsługa raportów `sCommerce::supportsIntegration('payment-ledger-api')`. Zobacz [Zapis płatności](payments/index.md#rejestrowanie-płatności-api-rejestru) dla API, który pisze księgę.

## Zdarzenie harmonogramu płatności

### sCommerce.ResolvePaymentSchedule

Wysyłka raz na każde nowe zamówienie (składanie zamówienia i szybkie zamówienie) przed pierwszym zapisem. Słuchacz może podzielić koszt zamówienia na depozyt i płatność końcową:

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolvePaymentSchedule', function (array $payload) {
    // $payload['order'] is the unsaved sOrder; $payload['schedule'] is passed by reference.
    $payload['schedule'] = [
        ['kind' => 'deposit', 'amount' => 30, 'due' => 'checkout'],
        ['kind' => 'final', 'amount' => $payload['order']->cost - 30, 'due' => 'manual'],
    ];
});
```

Bez procedur obsługi harmonogram pozostaje pusty i pełne koszty są pobierane jak wcześniej. Zobacz [Harmonogramy płatności](payments/index.md#harmonogramy-płatności-zaliczka-i-dopłata) dla formatu pozycji i sposobu, w jaki metody płatności otrzymują `payment_request`.

## Pozycje zamówienia, realizacja i podatki

Od 1.4.0 każde nowe zamówienie przechodzi przez te haki zanim zostanie ono po raz pierwszy zapisane, w tej kolejności: `sCommerce.ResolveCheckoutContext`, `sCommerce.ResolveOrderTaxes`, `sCommerce.BeforeOrderCreate`, `sCommerce.ResolvePaymentSchedule`. `sCommerce.OrderCreated` następuje po commit.

### sCommerce.ResolveLineIdentity

Wysłane przez `OrderLineIdentity::resolve()` dla każdej nowej linii zamówień: linie koszyka, szybkie zamówienie single-product, wyszukiwanie produktów menedżera, oraz linie menedżera lub kolejek powtarzanych, które nie mają jeszcze tożsamości. Dane zawierają `product`, `optionId` (id opcji cart, `0` = none) i `identity`, przekazane przez odniesienie.

Słuchacze mogą zmieniać `sku` (efektywny SKU, na przykład wariant SKU) i `gtin` tylko. sCommerce przywraca `line_key`, `product_id`, `option_id` i `product_sku` po tym czasie, więc nie można ich wymykać. Zobacz [Migawka pozycji zamówienia](integration.md#migawka-pozycji-zamówienia) dla wszystkich kluczy.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveLineIdentity', function (array $payload) {
    if ($payload['optionId'] === 3) {
        $payload['identity']['sku'] = $payload['product']->sku . '-RED';
    }
});
```

### sCommerce.ResolveProductFulfilment

Wysłane przez `sProduct::fulfilment($optionId)`. Dane zawierają `product`, `optionId` i `fulfilment` (`['shipping' => bool, 'inventory' => bool]`). Domyślnie produkty typu **Wirtualny** i **Usługa** nie są wysyłane ani liczone na poczet zapasów; wszystkie inne produkty są. Włącz te typy w ustawieniach produktu (**Dostępne typy**), aby wybrać je na produkcie.

Pierwsza odpowiedź tablicy zastępuje wartość domyślną; klucz, który pomija, zachowuje wartość domyślną. Zwraca `null`, aby zachować wartość domyślną.

```php
Event::listen('sCommerce.ResolveProductFulfilment', function (array $payload) {
    if ($payload['product']->sku === 'GIFT-CARD') {
        return ['shipping' => false];
    }
    return null;
});
```

Wynik jest przechowywany na każdym koszyku i linii zamówień jako `requires_shipping` i `tracks_inventory`:

- Koszyk ogranicza ilość do stanu inwentarza tylko dla śledzonych linii, dzięki czemu można zamówić usługę z inwentaryzacją `0`;
- z `basic.deliveries_on`, Zamówienie wymaga metody dostawy tylko wtedy, gdy co najmniej jedna linia wymaga wysyłki. W przeciwnym razie reguła `delivery.method` zostanie usunięta przed `sCommerce.CheckoutValidationRules`, nie zostanie dodana cena dostawy, a zamówienie będzie przechowywane w `delivery_info = {"method": "", "required": false, "cost": 0}`;
- `sCheckout::requiresDelivery()` zgłasza decyzję, a `initCheckout()` zwraca ją jako `requiresDelivery`, więc szablon może ukryć etap dostawy.

Linie zamówień utworzone przed 1.4.0 nie mają flag i liczą się jako wysłane i śledzone.

### sCommerce.ResolveOrderTaxes

Wysyłka raz na każde nowe zamówienie (składanie zamówienia i szybkie zamówienie) przed pierwszym zapisem. sCommerce nigdy nie oblicza podatków: słuchacz je dostarcza. Dane zawierają `order` (niezapisane `sOrder`), `lines` i `totals` (zarówno przekazane przez odniesienie) i `source` (`storefront` lub `storefront_quick`).

Słuchacze mogą ustawić te fakultatywne klucze na każdej linii `lines`:

| Klucz | Rodzaj |
|---|---|
| `tax_rate` | float, procent |
| `tax_code` | ciąg znaków, do 32 znaków |
| `unit_price_net` | Float, cena jednostkowa bez podatku |
| `unit_price_gross` | Float, cena jednostkowa z podatkiem |
| `tax_amount` | float, podatek całej linii |
| `prices_include_tax` | bool |
| `retail_excise_amount` | podatek float, akcyza detaliczna objęta całkowitą linią |

`totals` jest przechowywany w kolumnie `s_orders.totals`. Obsługiwane klucze: `subtotal_net`, `subtotal_gross`, `shipping_net`, `shipping_gross`, `shipping_tax_rate`, `discount_gross`, `tax_total`, `grand_total`, `retail_excise_total` (pływy) i `prices_include_tax` (bool). sCommerce ustawia `retail_excise_amount` na liniach z detalicznym akcyzą przed tym wydarzeniem, więc słuchacze go widzą i mogą ją zastąpić.

Wartości złego typu, inne klucze, dodane linie i zmiany cen lub ilości są ignorowane. Kolejność `cost` nigdy się nie zmienia; gdy `totals.grand_total` różni się od niej o więcej niż `0.01`, ostrzeżenie jest zapisywane na kanale `scommerce`. Bez procedur obsługi `totals` pozostaje `NULL`, a linie pozostają niezmienione.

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

Wysyłka bezpośrednio przed nowym checkout lub szybkie zamówienie jest po raz pierwszy zapisane. Dane zawierają `order` (niezapisane `sOrder`), `data` (dane dotyczące zamówień, bez flag klienckich) i `source`. Słuchacze mogą ustalać atrybuty porządku. Zapisz pola projektu, takie jak data rezerwacji lub adres zadania, w kolumnie JSON `s_orders.meta`; strona zamówienia menedżera pokazuje tylko do odczytu `meta`.

```php
Event::listen('sCommerce.BeforeOrderCreate', function (array $payload) {
    $meta = $payload['order']->meta ?? [];
    $meta['booking'] = ['date' => $payload['data']['booking_date'] ?? '', 'slot' => '09:00-11:00'];
    $payload['order']->meta = $meta;
});
```

`meta.integration` jest zarezerwowany dla kontekstu zamówienia (patrz poniżej); słuchacze nie mogą go zmienić.

## Zaufany kontekst zamówienia

Strona internetowa zawsze pozostaje na żywo. Zaufany użytkownik, na przykład konto QA, może składać zamówienia testowe na żywo, podczas gdy wszyscy inni odwiedzający kupują na żywo. sCommerce rozwiązuje środowisko każdego nowego zamówienia na serwerze; wejście klienta nigdy go nie wybiera.

### sCommerce.ResolveCheckoutContext

Wysłane za pomocą checkoutu (`processOrder()`) i szybkich zamówień przed zatwierdzeniem metody płatności, przed zapisaniem zamówienia i przed jakąkolwiek płatnością lub pocztą elektroniczną. Dane zawierają `data` (dane dotyczące checkoutu), `source` i `context`, przekazywane przez odniesienie. Domyślnym kontekstem jest `['environment' => 'live', 'actorId' => <logged-in web or manager user id, 0 for guests>]`.

Słuchacz, który sprawdził uprawnienia użytkownika na serwerze, może ustawić:

- `environment`: `live` lub `test`;
- `reference`: nieprzezroczysty łańcuch lub tablica do 2 KB, na przykład połączenie piaskownicy do użycia;
- `testRecipients`: adresy e-mail, które otrzymują e-maile z zamówieniem zlecenia badania;
- `refusal`: wiadomość pokazana klientowi. Zamówienie zatrzymuje się przed zamówieniem, płatnością i wszelkimi e-mailami, na przykład gdy nie można wyizolować płatności testowej dla wybranego kolektora.

sCommerce następnie potwierdza kontekst: wszelkie inne środowisko jest odrzucane, a nie traktowane jako żywe, goście nie mogą uzyskać `test`, a `actorId` i `source` zawsze pochodzą z wniosku. Klucze, których klient mógłby użyć do żądania środowiska (`environment`, `test`, `is_test`, `test_mode`, `sandbox`, `livemode`, `checkout_context`, `meta`, `integration` i ich formularze camelCase) są usuwane z danych przed ich odsłuchiwaniem i sposobem płatności.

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

Kontekst zapisany w `s_orders.meta.integration` nie zmienia się po edycji, wylogowaniu ani zmianie roli. Odczytaj go przez `CheckoutContext::of($order)`. Przy braku zapisanego kontekstu obowiązuje tryb `live`.

- Metody płatności otrzymują go jako `checkout_context` w `processPayment()`, z checkout i z płatnych linków, które wysyłają `order`, ktokolwiek otwiera link. Wybierz z niego piaskownicę lub referencje na żywo, nigdy od bieżącego użytkownika.
- Zamówienie testowe wysyła tylko do `testRecipients` (brak, gdy jest puste), nigdy do sklepu lub klienta.
- Zlecenia testowe nie są rozliczane przez rozrachunek offline, a są one pomijane w metryce deski rozdzielczej i liście zamówień. Lista zamówień pokazuje link **Zlecenia badania** do ich przeglądania, a kolejność testów pokazuje odznakę **TEST**.
- Pytania `sOrder::live()` i `sOrder::test()` oraz `$order->isTest()` sprawdzają jedno zamówienie. Zdarzenia z zamówieniem przenoszą `environment`.
- Wpis rejestru, którego `metadata.environment` różni się od środowiska zamówienia, jest odrzucany (zob. [Zapis płatności](payments/index.md#metadane)).

Konteksty testowe wymagają kolumny `s_orders.meta`; uruchomić migracje sCommerce. Bez niego odmówione zostaną kontrole i będą kontynuowane. `sCommerce::supportsIntegration('checkout-context')` zgłasza wsparcie.

## Zdarzenia przesyłek

### sCommerce.ShipmentUpdated

Od 1.4.0, przesyłka, która została stworzona lub której status, numer śledzenia lub URL, przewoźnik, usługa, przedmioty lub daty się zmieniają, wysyła `sCommerce.ShipmentUpdated`. Jest on zgodny z zasadami dostawy zdarzeń zlecenia: po zobowiązaniu się tylko, z kontekstem zakresu zdarzeń, i nigdy nie połączył. Powtarzający się zapis z tymi samymi danymi nic nie wysyła.

Ładunek towarowy zawiera:

- `event` i `shipment` (oddzielna kopia `sOrderShipment` przeznaczona wyłącznie do odczytu);
- `shipmentId`, `shipmentUuid`, `sequence`, `orderId`, `orderUuid`, `environment` (`live` lub `test`, z zamówienia);
- `created` (bool), `oldStatus` (`null` przy tworzeniu) i `newStatus`;
- `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `shippedAt`, `deliveredAt` (UTC, na przykład `2026-10-21T08:00:00Z`), `metadata`;
- `fullyShipped` i `fullyDelivered`: czy wszystkie wysłane produkty z zamówienia są obecnie objęte wysyłką lub dostarczoną paczką;
- `shipmentSource` i `externalRef`: system, który napisał przesyłkę i jej identyfikator tam;
- klucze kontekstowe `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` i `occurredAt`. `source` to zakres zdarzeń, jak dla każdego innego zdarzenia; nie jest to `shipmentSource`.

Wydarzenie wysyłki jest wysyłane przed zdarzeniami zamówienia, które powoduje, na przykład `sCommerce.OrderStatusChanged` do *Shipped*. Patrz [Przesyłki i śledzenie](deliveries.md#przesyłki-i-śledzenie-api-i-zdarzenia) dla API. `sCommerce::supportsIntegration('shipments')` raportuje wsparcie.

## Zdarzenia magazynowe

### sCommerce.ResolveProductStock

Od 1.4.0, koszyk pyta `Seiger\sCommerce\Services\StockResolver::available()` ile jednostek produktu może dodać. Pierwsza liczba całkowita zwracana przez słuchacza `sCommerce.ResolveProductStock` wygrywa; `null` pozwala na odpowiedź następnego słuchacza. Dane zawierają `product`, `modificationId` (zawsze `0`: id koszyka nie jest modyfikacją), `quantity` (lokalny `s_products.inventory`) i `context` (`optionId` i żądany `quantity`). Przed słuchaczami pytany jest operator giełdowy, a lokalny inwentarz jest używany, gdy nikt nie odpowiada.

```php
Event::listen('sCommerce.ResolveProductStock', function (array $payload) {
    return $payload['product']->sku === 'GIFT-CARD' ? 1000 : null;
});
```

### Dostawca danych magazynowych

Pakiet może stworzyć zewnętrzny system, na przykład ERP, źródło zapasów poprzez owiązanie `Seiger\sCommerce\Interfaces\StockProviderInterface` w swoim usługodawcy: `app()->bind(StockProviderInterface::class, ErpStock::class)`. Jest używany co najwyżej jeden dostawca.

- `available(sProduct $product, int $modificationId = 0, array $context = []): ?int` zwraca ilość, lub `null` do wykorzystania procedur obsługi, a następnie lokalny inwentarz.
- `commit(sOrder $order): bool` i `release(sOrder $order): bool` są wywoływane, gdy włączona jest redukcja zapasów na zamówieniach (zob. [Konfiguracja](../configuration.md#stany-magazynowe)). Zwraca `true`, gdy dostawca wykonał zamówienie; sCommerce następnie nie zmienia się w lokalnym magazynie. Zlecenie jest wydawane przez tego, kto je popełnił: zamówienie, które sCommerce decremented lokalnie jest przywrócone lokalnie bez pytania dostawcy.
- Obie metody mogą działać ponownie po awarii lub awarii, więc muszą być one idempotent na zamówienie, na przykład zablokowane przez kolejność UUID.

### Aktualizacja stanów magazynowych

`Seiger\sCommerce\Services\StockWriter::set($productOrId, $quantity, 0, 'erp', $availability)` ustawia inwentaryzację i, gdy podano, dostępność (`0` nie jest dostępna, `1` w magazynie, `2` na zamówienie) jednego produktu. Wariant GROUP jest własnym wierszem produktu: przechodzi przez wariant produktu. Niezerowy `modificationId` zostaje odrzucony, ponieważ wiersze `s_product_modifications` nie mają własnej tożsamości. Pisanie, które nic nie zmienia, nie rejestruje żadnego zdarzenia. Nic w pamięci podręcznej, więc żaden bufor nie jest usuwany; słuchacze `sCommerce.ProductStockChanged` mogą wyczyścić własne pamięci podręczne.

### sCommerce.ProductStockChanged

Od 1.4.0, zmiana `s_products.inventory` lub `s_products.availability` wysyła `sCommerce.ProductStockChanged`, ktokolwiek to napisał: formularz produktu, import CSV, `StockWriter` lub zmniejszenie zapasów zamówienia. Jest to zgodne z zasadami dostawy zdarzeń zlecenia: po zobowiązaniu się, z kontekstem zakresu zdarzenia. Zmiany jednego produktu w zakresie jednego zdarzenia są łączone z pierwszych starych do ostatnich nowych wartości, a połączenie, które nic nie zmienia jest upuszczane.

Dane zawierają `event`, `productId`, `modificationId` (zawsze `0`), `sku`, `oldQuantity`, `newQuantity`, `oldAvailability`, `newAvailability`, `stockSource` (źródło zapisu `manager`, `import`, `order`, źródło przekazane do `StockWriter` lub źródło zakresu zdarzeń przy innych zapisach modelu) oraz klucze kontekstu `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` i `occurredAt`. Redukcje akcji i zwroty zleceń prowadzone są w zakresie zdarzeń źródło `inventory`.

W przypadku produktów sprzedawanych według wagi, długości, objętości lub liczby, wszystkie ilości zapasów (wynagrodzenia, zdarzenia, zobowiązania i `available()` dostawcy) są jednostkami bazowymi: gramami, milimetrami, mililitrami lub pozycjami. Patrz: [Ilości mierzone](measured-quantities.md#zapasy-i-przesyłki).

### Zmiany stanu magazynowego po edycji zamówienia

Od 1.4.0, kiedy menedżer zmienia produkty zamówienia, którego zapasy sCommerce zmniejszyły się lokalnie, towar następuje w tym samym żądaniu: `StockCommitter::adjust($order)` przyjmuje lub zwraca różnicę dla zmienionych, dodanych i usuniętych linii, dla sztuk i produktów mierzonych tak samo. Rzeczywiste ilości zmierzonych linii korygują stan zapasów w ten sam sposób. Gdy produkt ma za mało zapasów na zwiększenie, edycja nie jest zapisana. Zamówienia realizowane przez dostawcę akcji nie są dostosowywane lokalnie; dostawca widzi `sCommerce.OrderUpdated`. Późniejszy zwrot przywraca dokładnie skorygowane ilości. Przed edycją menedżera 1.4.0 nie zmieniono zredukowanych zapasów.

`sCommerce::supportsIntegration('stock-provider')` raportuje wsparcie.

## Podział pozycji koszyka

### sCommerce.SplitCartLine

Od 1.4.0, słuchacz może sprzedać jeden wpis koszyka (produkt z opcją i ilością) jako kilka linii zamówień o różnych cenach. Sam sCommerce nie ma partii magazynowych; to zdarzenie pozwala pakietowi partii lub adapterowi ERP na stosowanie własnych zasad. Typowe przypadki:

- Towary akcyzowe z ceną ustaloną na partię: jednostki starszej partii sprzedawane są po jego cenie przed otwarciem następnej partii.
- Opóźnienia: jednostki partii bliskie daty wygaśnięcia i czasu są sprzedawane najpierw po cenie odliczeń, reszta tego samego wpisu po zwykłej cenie.
- Towary, które muszą pochodzić z jednej partii, takie jak płytki jednego odcienia: słuchacz określa partię na linii.

Koszyk, finalizacja zakupu i szybkie zamówienie jednego produktu wywołują zdarzenie dla każdego wpisu po ustaleniu ceny. Dane obejmują `product`, `optionId`, `quantity` (w jednostkach bazowych dla produktów mierzonych), `currency` i `pricing` (ustalona cena, zob. [sCommerce.ResolveProductPrice](#scommerceresolveproductprice)). Decyduje pierwszy odbiorca, który zwróci tablicę. Zwróć `null`, aby pozostawić pozycję bez podziału.

Odpowiedź jest wykazem części, których ilości doliczają się do ilości wprowadzonej:

| Klucz | Wymagane | Znaczenie |
|---|---|---|
| `key` | tak | Wyjątkowe w pozycji: 1 do 40 litery, cyfry, `.`, `_` lub `-`, na przykład `lot-11` |
| `quantity` | tak | Liczba całkowita dodatnia |
| `priceAsFloat` | nie | Cena jednostkowa w `currency`; bez niej część ma cenę wejścia |
| `oldPriceAsFloat` | nie | Wykreślona cena odliczeń; tylko razem z `priceAsFloat`, domyślna żadna |
| `label` | nie | Tekst do znaków 255 dla klienta i menedżera, na przykład `Best before 27.10 18:00` |
| `allocation` | nie | Tablica JSON-encodable zapisana w linii zamówienia, taka jak jest, na przykład identyfikatory partii i ilości |

Każda inna odpowiedź, taka jak ilość z inną sumą, duplikat klucza lub cena ujemna, rzuca `UnexpectedValueException`, więc błąd słuchacza nigdy nie jest sprzedawany po złej cenie.

```php
use Illuminate\Support\Facades\Event;
use Seiger\sCommerce\Cart\CartLineParts;

Event::listen(CartLineParts::EVENT, function (array $payload) {
    $lots = MyLots::sellable($payload['product']->id); // oldest first, each with id, quantity, price, markdown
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
                'label' => $lot->markdown !== null ? 'Best before ' . $lot->expiresAt->format('d.m H:i') : null,
                'allocation' => ['lots' => [['id' => $lot->id, 'quantity' => $units]]],
            ], static fn ($value) => $value !== null);
            $left -= $units;
        }
    }

    return $parts;
});
```

Każda część staje się jednym koszykiem i linią kolejkową:

- Jego `line_key` to `{productId}:{optionId}:{key}`, na przykład `5:0:lot-11`.
- Jego cena, suma, VAT i klucze depozytowe są obliczane dla części. Deklarowane wymiany kontenerów wypełnić części w porządku.
- Nosi `part_key`, `part_label` (jeśli podano) i `allocation` (gdy podano). Zamawiaj e-maile, ekran zamówienia menedżera i formularz wydruku pokazują `part_label` pod nazwą produktu.
- Tylko w koszyku `cart_quantity` jest ilością całego wpisu. Kontrola ilościowa linii podzielonej musi wysyłać tę ilość wejściową, ponieważ `sCart::addProduct()` ustala ilość wpisu, nie z jednej strony. `cart_quantity` nie jest przechowywany na zamówienie.

Zamówienie ceny jego linie ponownie przed zapisem zamówienia. Gdy podział zmienił się w międzyczasie, na przykład dużo sprzedane, klawisze linii lub ceny różnią się, a klient otrzymuje `cart_changed` z nowych linii i razem.

Słuchacz musi również uczynić resztę zasad spójnymi:

- **Dostępność.** Za pomocą `sCommerce.ResolveProductStock` lub dostawcy stanów magazynowych zwróć ilość dostępną do sprzedaży.
- **Cena katalogowa.** Dla kart produktów zwróć cenę pierwszej jednostki przez `sCommerce.ResolveProductPrice`.
- **Zmniejszanie stanu.** Dostawca implementujący `StockProviderInterface` odczytuje `allocation` z pozycji zamówienia i zmniejsza stany poszczególnych partii. sCommerce nie interpretuje przydziałów. Przy lokalnym pomniejszaniu stanu nadal sumuje części tego samego produktu.

Klawisze części pozostają na serwerze: gdy menedżer zapisuje zamówienie, linie zachowują `part_key`, `part_label` i `allocation` przechowywane w ich `line_key`, a linie dodane do menedżera nie mają żadnych. Menadżer, który zmienia ilość linii podziału zmienia linię, a nie jej przydział; dostawca zapasów widzi `sCommerce.OrderUpdated`. Wielokrotne zamówienia zachowują przechowywane ceny i etykiety, ale upuść `allocation`.

`sCommerce::supportsIntegration('line-parts')` raportuje wsparcie.

## Dodatkowe wydarzenia menedżerskie i frontendowe

Eventy menedżerskie używają przedrostka ewolucjonistycznego z słuchaczami Laravel Event. Zdarzenia cenowe używają swoich literalnych nazw sCommerce.* bez tego prefiksu. Odwołania z centrali używają poniższych nazw; nie wywnioskuj, że każde wywołanie zwrotne ma te same pola odpowiedzi.

- `evolution.sCommerceManagerTabsEvent`
- `evolution.sCommerceManagerSettingsSaveEvent`
- `evolution.sCommerceAfterProductContentSave`
- `evolution.sCommerceAfterOrderSave`: dziedzictwo i tylko menedżer. Wypala po udanych zapisach w formularzu zamówienia menedżera, zmiany stanu luzem, masowe "znak jako płatny" i powtórzenia zamówień, z zapisanym zamówieniem jako `item`. Nie strzela do zamówień na storefront; używaj powyższych zdarzeń domeny zamówienia.

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## sCommerce.ResolveCurrencies

Rozszerzenie, wymiana lub filtrowanie współdzielonego katalogu walutowego bez edycji `config/currencies.php`. W przypadku braku pamięci podręcznej, sCommerce ładuje katalog ISO, dzwoni do każdego słuchacza w kolejności rejestracji, stosuje ustawienia projektu `sCommerce.currencies.<alpha>` i buforuje pełną listę przez około miesiąc. Każdy słuchacz otrzymuje `['currencies' => Collection]` zawierający wynik poprzedniego słuchacza i może zwrócić zmienną kolekcję lub null. Opcjonalny filtr `getCurrencies($where)` działa po buforowaniu.

Przykładowa implementacja słuchacza, która dodaje niestandardową walutę:

```php
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
// Register in the project service provider before the first currency lookup.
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

Ustawienia mają zastosowanie również do własnych wierszy: na przykład `currencies.EUR_WAL.symbol` może nadpisać symbol słuchacza. Słuchacze działają tylko przy odbudowie współdzielonej pamięci podręcznej i nie mogą zależeć od użytkowników, sesji lub żądań. Nie usuwaj pamięci podręcznej na każde żądanie lub wewnątrz słuchacza. Zarejestruj procedur obsługi przed każdą zmianą waluty. Po aktualizacji danych słuchacza, ustawień projektu lub kodu słuchacza, należy użyć czystki buforowej systemu. Następne żądanie odbudowuje katalog; już wczytana instancja zachowuje swoją listę pamięci aż do zakończenia żądania.

Ten hak rozszerza tylko katalog. Walidacja obciążenia użytkowego API, przechowywanie i konwersja sPricing muszą oddzielnie obsługiwać kody niestandardowe przed importem cen w nich. Wyczyść istniejący bufor walutowy po zainstalowaniu tego haka, tak aby wcześniej buforowana lista nie omijała procedur obsługi.
