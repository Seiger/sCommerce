# Ilości mierzone

Od wersji 1.4.0 produkty można sprzedawać według masy, długości, objętości lub liczby jednostek. Przykładami są kabel na metry, farba na litry, piasek na kilogramy i reklama rozliczana za tysiąc wyświetleń. Ilość pozostaje liczbą całkowitą wyrażoną w **jednostkach bazowych**.

| Sposób sprzedaży | Jednostka bazowa | Jednostki ceny | Podstawa ceny |
|---|---|---|---|
| `weight` | gram (`g`) | `kg`, `g` | 1, 10, 100 lub 1000 jednostek ceny, maksymalnie 1 kg |
| `length` | milimetr (`mm`) | `m`, `cm`, `mm` | 1, 10, 100 lub 1000 jednostek ceny, maksymalnie 1 m |
| `volume` | mililitr (`ml`) | `l`, `ml` | 1, 10, 100 lub 1000 jednostek ceny, maksymalnie 1 l |
| `count` | sztuka | — | za 1, 1 000 lub 1 000 000 sztuk |

Cena dotyczy liczby jednostek bazowych określonej przez `factor`. Jest to liczba jednostek bazowych w jednostce ceny pomnożona przez podstawę ceny. Dla `€1.20 / m` współczynnik wynosi 1000, dla `€2.49 / 100 g` wynosi 100, a dla `€2.50 / 1,000` wyświetleń wynosi 1000. Wartość pozycji w centach wylicza się według wzoru `round_half_up(price × quantity ÷ factor)`. System wykonuje działania na liczbach całkowitych, zachowując precyzję ceny (`price_regular` ma pięć miejsc po przecinku). Nie zaokrągla wcześniej ceny jednostkowej do pełnych centów.

Produkty sprzedawane na sztuki, wcześniejsze zamówienia i szablony wysyłające ilości całkowite działają jak dotychczas. Uruchom migracje sCommerce, aby dodać kolumny produktów.

## Produkty

W formularzu produktu w sekcji **Sposób sprzedaży** ustaw sposób sprzedaży, jednostkę i podstawę ceny, zaokrąglanie, krok, minimum i tolerancję. Dla pustych pól obowiązują domyślne ustawienia witryny. Stan magazynowy produktu na miarę podaj w jednostkach bazowych wskazanych przy polu ilości (np. **Ilość, mm**).

| Kolumna w `s_products` | Znaczenie |
|---|---|
| `measure` | `0` — na sztuki, `1` — masa, `2` — długość, `3` — objętość, `4` — liczba jednostek |
| `price_unit` | Kod jednostki, której dotyczy cena (`kg`, `m` itd.). `NULL` oznacza domyślne ustawienie witryny |
| `price_per` | Podstawa ceny w jednostkach ceny (`100` dla ceny za 100 g). `NULL` oznacza domyślne ustawienie witryny |
| `quantity_step` | Krok zamówienia w jednostkach bazowych (`10` oznacza cięcie z dokładnością do centymetra). `NULL` oznacza domyślne ustawienie witryny |
| `quantity_min` | Minimalna ilość w jednostkach bazowych, co najmniej jeden krok. `NULL` oznacza domyślne ustawienie witryny |
| `quantity_tolerance` | Dopuszczalne przekroczenie zamówionej ilości przy rzeczywistym pomiarze, w punktach bazowych (`500` oznacza 5%). `NULL` oznacza domyślne ustawienie witryny |
| `quantity_rounding` | Zaokrąglanie do kroku w sklepie — `up`, `nearest` lub `down`. `NULL` oznacza ustawienie witryny dla jednostki ceny |

Nie można zmienić sposobu sprzedaży produktu, który jest na stanie lub występuje w zamówieniu. Zmieniłoby to znaczenie zapisanych liczb całkowitych. Do produktów na miarę nie można doliczać kaucji za opakowanie zwrotne. Atrybuty fizyczne opisują **jedną jednostkę ceny** (np. gramy na metr kabla). Produkty `count` to zwykle usługi bez wysyłki i ewidencji stanów. Gdy ewidencja jest włączona, maksymalna ilość wynosi 2 000 000 000.

Import i eksport CSV obsługują kolumny `measure` (`piece`, `weight`, `length`, `volume`, `count`), `price_unit`, `price_per`, `quantity_step`, `quantity_min`, `quantity_tolerance` i `quantity_rounding`. Jeśli kolumny brakuje, produkt zachowuje dotychczasową wartość. Niedozwolona wartość powoduje błąd danego wiersza.

## Ustawienia

W ustawieniach produktu w sekcji **Ilości mierzone** dla każdej miary określ domyślną jednostkę i podstawę ceny, krok, minimum i maksimum w jednostkach bazowych, tolerancję i liczbę miejsc po przecinku (`product.measures`). Ustaw też **Zaokrąglanie do kroku dla każdej jednostki** (`product.quantity_rounding`). Domyślny tryb dla długości i objętości to `up`, aby uniknąć zbyt małej ilości, a dla masy `nearest`. Bez ustawienia system zaokrągla w górę. Jeśli wartość jest błędna, pozostaje poprzednia. Zmiana ustawień nie wpływa na zapisane pozycje zamówień.

## Sklep

Sygnatura `sCart::addProduct()` pozostaje bez zmian. Dla produktów mierzonych pole `amount` w jednostce ceny (`2.53` m, zawsze z separatorem `.`) ma pierwszeństwo przed `quantity` w jednostkach bazowych. System podnosi ilość do minimum, zaokrągla ją do kroku według reguł produktu i ogranicza do maksimum oraz dostępnego stanu zaokrąglonego **w dół** do kroku. Jeśli ilość się zmieni, odpowiedź zawiera `quantityAdjusted: true` i odpowiedni komunikat. Domyślna ilość to minimum.

```blade
{{-- Wartość w jednostce ceny. Dla produktów na sztuki pojawia się zwykłe pole ilości. --}}
<div>
    {!! sCommerce::quantityInput($product) !!}
    <button type="button" data-sc-buy="{{$product->id}}">Kup</button>
</div>
<span>{{ sCommerce::unitPrice($product) }}</span> {{-- €2.49 / 100 g --}}

{{-- W koszyku --}}
{!! sCommerce::quantityInput($product, ['data-sc-quantity' => $product->id, 'value' => $amount]) !!}
```

`quantityInput()` generuje `<input type="number" name="amount">` z atrybutami `min`, `step` i `max` w jednostce ceny oraz `data-sc-measure`, `data-sc-factor` (liczba jednostek bazowych w jednostce ceny), `data-sc-step`, `data-sc-min` (w jednostkach bazowych), `data-sc-decimals` i `data-sc-unit`. Wbudowany skrypt przesyła `amount` z takich pól. Szybkie zamówienia (`data-sc-fast-buy`) przesyłają tę wartość wraz z pozostałymi polami.

Etykiety zależą od języka. Plik językowy określa oznaczenia jednostek (np. `kg` po ukraińsku to `кг`) oraz separatory dziesiętne i tysięcy (`2,53 м`). Używaj `MeasuredQuantity::label($quantity, $rules, $locale)` i `MeasuredQuantity::unitPriceLabel($formattedPrice, $rules, $locale)`.

## Pozycje zamówienia

Pozycje produktów na miarę oprócz standardowych pól zawierają poniższe dane. Pozycje produktów na sztuki nie mają dodatkowych pól pomiarowych.

| Klucz | Przykład | Uwagi |
|---|---|---|
| `quantity` | `2530` | liczba całkowita, jednostki bazowe |
| `measure` | `"length"` | `weight`, `length`, `volume` lub `count` |
| `base_unit` | `"mm"` | `g`, `mm`, `ml` lub `unit` |
| `price_unit` | `"m"` | Jednostka, której dotyczy cena |
| `price_per` | `1` | podstawa ceny (`100` dla `€2.49 / 100 g`) |
| `factor` | `1000` | Liczba jednostek bazowych, której dotyczy cena, wyrażona jako potęga dziesięciu |
| `quantity_rounding`, `quantity_step`, `quantity_min`, `quantity_tolerance` | `"up"`, `10`, `1000`, `500` | Reguły obowiązujące w chwili składania zamówienia |
| `quantity_label`, `unit_price_label` | `"2.53 m"`, `"€1.20 / m"` | Tylko do wyświetlania, w języku zamówienia |
| `line_weight` | `475` | Masa całej pozycji w gramach, jeśli jest znana |
| `actual_quantity`, `actual_quantity_at`, `actual_quantity_by`, `actual_quantity_source`, `actual_quantity_label` | `2553` | Tylko po podaniu rzeczywistej ilości |

Przy odczycie danych pozycji stosuj poniższe zasady.

- Ilość do rozliczenia wyznacza wyrażenie `actual_quantity ?? quantity`. Możesz ją pobrać przez `MeasuredQuantity::effective($line)`.
- Reguły zapisanej pozycji odczytuj zawsze z niej samej przez `MeasuredQuantity::fromLine($line)`. Nie pobieraj ich z bieżących danych produktu.
- Nigdy nie przekazuj etykiet jako danych. Do rozliczeń użyj `MeasuredQuantity::forAccounting($quantity, $price, $rules)`. Masa, długość i objętość są wyrażone w największej jednostce (`0.330 kg × 24.90`, `2.530 m × 1.20`, kody UN/ECE Rec 20 `KGM`, `MTR`, `LTR`), a `count` w jednostkach podstawy ceny (`1.234567 × 1,000,000 tokens @ 0.50`). Oba warianty są dokładne. Kwota pozycji w systemie księgowym jest równa kwocie w sCommerce. System księgowy musi obsługiwać 3 miejsca po przecinku w ilości i do 6 dla `count`.
- Jeśli operator płatności wymaga ilości całkowitych, przekaż pozycję produktu na miarę z ilością 1, dokładną kwotą pozycji i nazwą w rodzaju `2.53 m × €1.20`.
- W integracjach dostawy używaj w pierwszej kolejności `line_weight` zamiast `weight × quantity`.

Formularz zamówienia w panelu pokazuje mierzone ilości w jednostce ceny i w języku pracownika. Przy zapisie system pobiera reguły i pola rzeczywistej ilości istniejących pozycji z ich zapisanych danych, a dla pozycji dodanych w panelu — z produktu. Ściśle sprawdza minimum, krok i maksimum i nigdy nie zaokrągla ilości. Przy powtarzaniu zamówienia stosuje bieżące reguły produktu i odrzuca produkt, którego sposób sprzedaży się zmienił.

## Rzeczywiste ilości

Po cięciu lub ważeniu ilość często różni się od zamówionej. Przykładowo klient zamówił 2530 mm, a odcięto 2553 mm. Metoda `Seiger\sCommerce\Services\OrderActualQuantity::set()` zapisuje rzeczywistą ilość w pozycji produktu na miarę.

```php
use Seiger\sCommerce\Services\OrderActualQuantity;

$order = (new OrderActualQuantity())->set($order, '12:0', 2553, 'erp', 0, 'cut-REF-2026-0042');
```

- Przekaż kolejno zamówienie, `line_key`, rzeczywistą ilość w jednostkach bazowych, źródło (`manager`, `erp` lub `api`), identyfikator wykonawcy, klucz idempotentności i `overTolerance`.
- Ponowne użycie tego samego klucza z tą samą wartością zwraca zamówienie bez zmian. Inna wartość powoduje konflikt (409). System zachowuje 50 ostatnich kluczy w `meta.actual_quantity_ops`.
- Krok nie obowiązuje przy pomiarze. Rzeczywista ilość musi wynosić co najmniej 1 i nie może przekroczyć maksimum dla pozycji.
- Ilość może przekraczać zamówioną w granicach `quantity_tolerance` dla pozycji. Większe przekroczenie wymaga `overTolerance = true`, co oznacza zgodę klienta. W panelu potrzebne jest do tego uprawnienie `scommerce_order_actual_over_tolerance`.
- System odrzuca zmiany w zamówieniach anulowanych lub usuniętych, w pozycjach produktów na sztuki i w pozycjach już ujętych w przesyłce o statusie shipped lub delivered. Po wysyłce korekta wymaga zwrotu towaru lub środków.
- System aktualizuje wartość pozycji, akcyzę detaliczną, masę pozycji, koszt zamówienia i historię w jednej transakcji. Emituje jedno zdarzenie `sCommerce.OrderUpdated` w zakresie zdarzeń źródła i koryguje stan magazynowy, jeśli towar odjęto lokalnie.
- Odrzucenie zmiany powoduje wyjątek `MeasuredQuantityException` z polami `messageKey` i `status` HTTP. W przypadku braku towaru system zgłasza `StockShortageException`.

W panelu administracyjnym na stronie zamówienia pozycje produktów na miarę mają pole **Rzeczywista**.

## Zapasy i przesyłki

Sygnatury operacji magazynowych, zdarzeń, `StockWriter`, `StockProviderInterface` i przesyłek pozostają bez zmian. Liczby całkowite oznaczają jednostki bazowe. Stan magazynowy i ilość do wysyłki zależą od ilości rozliczanej. Dłuższy odcinek wymaga wysłania i odjęcia większej ilości. Po edycji zamówienia w panelu lub zmianie rzeczywistej ilości `StockCommitter::adjust($order)` koryguje lokalny stan dla zmienionych, dodanych i usuniętych pozycji. Jeśli stan pomniejszył dostawca, to on obsługuje korektę po otrzymaniu `sCommerce.OrderUpdated`.

## Płatności

`sOrder::authorizationCeiling()` zwraca wartość zamówienia powiększoną o sumę iloczynów wartości każdej mierzonej pozycji i jej tolerancji. Metody z autoryzacją i późniejszym pobraniem środków mogą zarezerwować kwotę do tego limitu. Dotychczasowe metody działają bez zmian. Gdy pomiar zmieni wartość zamówienia, pobierz nową kwotę, wyślij link do płatności końcowej na różnicę lub zwróć nadpłatę, tak jak przy innych zmianach wartości.

## Wykrywanie obsługi

Obsługę sprawdzisz za pomocą `sCommerce::supportsIntegration('measured-quantities')` oraz `sCommerce::supportsIntegration('actual-quantities')`. Wartość `INTEGRATION_EVENTS_VERSION` pozostaje równa `1`.
