# Ilości mierzone

Od wersji 1.4.0 produkty można sprzedawać według masy, długości, objętości lub liczby jednostek. Przykładami są kabel na metry, farba na litry, piasek na kilogramy i reklama rozliczana za tysiąc wyświetleń. Ilość pozostaje liczbą całkowitą wyrażoną w **jednostkach bazowych**.

| Miara | Jednostka bazowa | Jednostki ceny | Podstawa ceny |
|---|---|---|---|
| `weight` | gram (`g`) | `kg`, `g` | 1, 10, 100 lub 1000 jednostek ceny, maksymalnie 1 kg |
| `length` | milimetr (`mm`) | `m`, `cm`, `mm` | 1, 10, 100 lub 1000 jednostek ceny, maksymalnie 1 m |
| `volume` | mililitr (`ml`) | `l`, `ml` | 1, 10, 100 lub 1000 jednostek ceny, maksymalnie 1 l |
| `count` | sztuka | — | za 1, 1 000 lub 1 000 000 sztuk |

Cena dotyczy liczby jednostek bazowych określonej przez `factor`. Jest to liczba jednostek bazowych w jednostce ceny pomnożona przez podstawę ceny. Dla `€1.20 / m` współczynnik wynosi 1000, dla `€2.49 / 100 g` wynosi 100, a dla `€2.50 / 1,000` wyświetleń wynosi 1000. Wartość pozycji w centach wylicza się według wzoru `round_half_up(price × quantity ÷ factor)`. System wykonuje działania na liczbach całkowitych, zachowując precyzję ceny (`price_regular` ma pięć miejsc po przecinku). Nie zaokrągla wcześniej ceny jednostkowej do pełnych centów.

Produkty sprzedawane na sztuki, wcześniejsze zamówienia i szablony wysyłające ilości całkowite działają jak dotychczas. Uruchom migracje sCommerce, aby dodać kolumny produktów.

## Produkty

W formularzu produktu sekcja **Jednostka sprzedaży** pozwala ustawić miarę, jednostkę i podstawę ceny, zaokrąglanie, krok, minimum i tolerancję. Puste pola dziedziczą ustawienia witryny. Stan magazynowy podaje się w jednostkach bazowych widocznych przy polu ilości (np. **Ilość, mm**).

| Kolumna na `s_products` | Znaczenie |
|---|---|
| `measure` | `0` szt., waga `1`, długość `2`, objętość `3`, liczba `4` |
| `price_unit` | kod jednostkowy, do którego odnosi się cena (`kg`, `m`, ...); `NULL` = wartość domyślna na miejscu |
| `price_per` | cena bazowa w jednostkach cenowych (`100` za cenę za 100 g); `NULL` = wartość domyślna |
| `quantity_step` | krok zamówienia w jednostkach bazowych (`10` = cięcie do centymetra); `NULL` = wartość domyślna |
| `quantity_min` | Minimalne zamówienie w jednostkach bazowych, co najmniej jeden krok; `NULL` = wartość domyślna strony |
| `quantity_tolerance` | dozwolone przekroczenie rzeczywistej ilości w punktach bazowych (`500` = 5 %); `NULL` = wartość domyślna witryny |
| `quantity_rounding` | zaokrąglanie do kroku w sklepie, `up`, `nearest` lub `down`. `NULL` oznacza ustawienie witryny dla jednostki ceny |

Nie można zmienić miary produktu, który jest na stanie lub występuje w zamówieniu. Zmieniłoby to znaczenie zapisanych liczb. Do produktów mierzonych nie można doliczać kaucji za opakowanie zwrotne. Atrybuty fizyczne opisują **jedną jednostkę ceny** (np. gramy na metr kabla). Produkty `count` to zwykle usługi bez wysyłki i ewidencji stanów. Gdy ewidencja jest włączona, maksymalna ilość wynosi 2 000 000 000.

Import i eksport CSV mają kolumny `measure` (`piece`, `weight`, `length`, `volume`, `count`), `price_unit`, `price_per`, `quantity_step`, `quantity_min`, `quantity_tolerance` i `quantity_rounding`. Brakujące kolumny zachowują wartości produktu; błędne wartości nie powodzą wiersza.

## Ustawienia

W ustawieniach produktu w sekcji **Ilości mierzone** dla każdej miary określ domyślną jednostkę i podstawę ceny, krok, minimum i maksimum w jednostkach bazowych, tolerancję i liczbę miejsc po przecinku (`product.measures`). Ustaw też **Zaokrąglanie do kroku dla każdej jednostki** (`product.quantity_rounding`). Domyślny tryb dla długości i objętości to `up`, aby uniknąć zbyt małej ilości, a dla masy `nearest`. Bez ustawienia system zaokrągla w górę. Jeśli wartość jest błędna, pozostaje poprzednia. Zmiana ustawień nie wpływa na zapisane pozycje zamówień.

## Sklep

Sygnatura `sCart::addProduct()` pozostaje bez zmian. Dla produktów mierzonych pole `amount` w jednostce ceny (`2.53` m, zawsze z separatorem `.`) ma pierwszeństwo przed `quantity` w jednostkach bazowych. System podnosi ilość do minimum, zaokrągla ją do kroku według reguł produktu i ogranicza do maksimum oraz dostępnego stanu zaokrąglonego **w dół** do kroku. Jeśli ilość się zmieni, odpowiedź zawiera `quantityAdjusted: true` i odpowiedni komunikat. Domyślna ilość to minimum.

```blade
{{-- Amount input in the price unit; piece products get the usual quantity input. --}}
<div>
    {!! sCommerce::quantityInput($product) !!}
    <button type="button" data-sc-buy="{{$product->id}}">Buy</button>
</div>
<span>{{ sCommerce::unitPrice($product) }}</span> {{-- €2.49 / 100 g --}}

{{-- In the cart: --}}
{!! sCommerce::quantityInput($product, ['data-sc-quantity' => $product->id, 'value' => $amount]) !!}
```

`quantityInput()` renderuje `<input type="number" name="amount">` z `min`, `step` i `max` w jednostce cenowej oraz `data-sc-measure`, `data-sc-factor` (jednostki bazowe za jednostkę ceny), `data-sc-step`, `data-sc-min` (jednostki bazowe), `data-sc-decimals` i `data-sc-unit`. Dostarczony skrypt wysyła `amount` takich wejść; szybkie zamówienia (`data-sc-fast-buy`) przesyłają go z innymi wejściami.

Etykiety podążają za językiem: jednostki pochodzą z pliku językowego (`kg` jest `кг` po ukraińsku), podobnie jak dziesiętne i tysiące separatorów (`2,53 м`). Użyj `MeasuredQuantity::label($quantity, $rules, $locale)` i `MeasuredQuantity::unitPriceLabel($formattedPrice, $rules, $locale)`.

## Pozycje zamówienia

Pozycje mierzone zawierają poniższe dodatkowe pola. W pozycjach sprzedawanych na sztuki te pola nie występują.

| Klucz | Przykład | Uwagi |
|---|---|---|
| `quantity` | `2530` | liczba całkowita, jednostki bazowe |
| `measure` | `"length"` | `weight`, `length`, `volume` lub `count` |
| `base_unit` | `"mm"` | `g`, `mm`, `ml` lub `unit` |
| `price_unit` | `"m"` | jednostkowa cena dotyczy |
| `price_per` | `1` | podstawa ceny (`100` dla `€2.49 / 100 g`) |
| `factor` | `1000` | jednostki bazowe cena odnosi się do, moc dziesięciu |
| `quantity_rounding`, `quantity_step`, `quantity_min`, `quantity_tolerance` | `"up"`, `10`, `1000`, `500` | zasady kasowania |
| `quantity_label`, `unit_price_label` | `"2.53 m"`, `"€1.20 / m"` | wyświetla tylko w języku zamówień |
| `line_weight` | `475` | gramy dla całej linii, gdy jest znana |
| `actual_quantity`, `actual_quantity_at`, `actual_quantity_by`, `actual_quantity_source`, `actual_quantity_label` | `2553` | tylko wtedy, gdy ustalona jest rzeczywista ilość |

Zasady dotyczące konsumentów:

- Ilość płatna to `actual_quantity ?? quantity`: `MeasuredQuantity::effective($line)`.
- Zasady zapisywanej linii pochodzą z linii, nigdy z bieżącego produktu: `MeasuredQuantity::fromLine($line)`.
- Nigdy nie wysyłaj etykiet jako danych. Do celów rachunkowości zastosowanie `MeasuredQuantity::forAccounting($quantity, $price, $rules)`: waga, długość i objętość są wyrażone w największej jednostce (`0.330 kg × 24.90`, `2.530 m × 1.20`; UN/ECE Rec 20 `KGM`, `MTR`, `LTR`) i `count` w jednostkach bazowych (`1.234567 × 1,000,000 tokens @ 0.50`). Oba są dokładne; suma linii księgowej równa się sumie linii sCommerce. System księgowy musi akceptować liczbę 3 po przecinku, a dla `count` do 6.
- Dostawcy usług płatniczych, którzy potrzebują ilości całkowitych, wysyłają zmierzoną linię jako ilość 1 o dokładnej sumie linii i nazwie takiej jak `2.53 m × €1.20`.
- Integracje dostaw powinny preferować `line_weight` ponad `weight × quantity`.

W panelu administracyjnym formularz zamówienia wyświetla ilości mierzone w jednostce ceny i w języku użytkownika. Przy zapisie istniejące pozycje zachowują reguły i klucze ilości z zamówienia. Nowe pozycje pobierają je z produktu. System sprawdza minimum, krok i maksimum bez zaokrąglania. Przy ponownym zamówieniu stosuje aktualne reguły produktu i odrzuca produkty, których miara się zmieniła.

## Rzeczywiste ilości

Towary cięte lub ważone często różnią się od zamówionej ilości: 2530 mm, 2553 mm cięcia. `Seiger\sCommerce\Services\OrderActualQuantity::set()` rejestruje rzeczywistą ilość mierzonej linii:

```php
use Seiger\sCommerce\Services\OrderActualQuantity;

$order = (new OrderActualQuantity())->set($order, '12:0', 2553, 'erp', 0, 'cut-REF-2026-0042');
```

- Argumenty: zamówienie, `line_key`, rzeczywista ilość w jednostkach bazowych, źródło (`manager`, `erp` lub `api`), identyfikator aktora, klucz idempotencyjny oraz `overTolerance`.
- Ponowne użycie tego samego klucza z tą samą wartością zwraca zamówienie bez zmian. Inna wartość powoduje konflikt (409). System zachowuje 50 ostatnich kluczy w `meta.actual_quantity_ops`.
- Krok nie obowiązuje przy pomiarze. Rzeczywista ilość musi wynosić co najmniej 1 i nie może przekroczyć maksimum dla pozycji.
- Ilość może przekraczać zamówioną w granicach `quantity_tolerance` dla pozycji. Większe przekroczenie wymaga `overTolerance = true`, co oznacza zgodę klienta. W panelu potrzebne jest do tego uprawnienie `scommerce_order_actual_over_tolerance`.
- Nie można zmieniać zamówień anulowanych i usuniętych, pozycji sprzedawanych na sztuki ani pozycji w wysłanej lub doręczonej przesyłce. Po wysyłce zastosuj zwrot towaru lub środków.
- System aktualizuje wartość pozycji, akcyzę detaliczną, masę pozycji, koszt zamówienia i historię w jednej transakcji. Emituje jedno zdarzenie `sCommerce.OrderUpdated` w zakresie zdarzeń źródła i koryguje stan magazynowy, jeśli towar odjęto lokalnie.
- Odrzucenie zmiany powoduje wyjątek `MeasuredQuantityException` z polami `messageKey` i `status` HTTP. W przypadku braku towaru system zgłasza `StockShortageException`.

W menedżerze, zmierzone linie mają wejście **Rzeczywisty** na ekranie zamówienia.

## Zapasy i przesyłki

Sygnatury operacji magazynowych, zdarzeń, `StockWriter`, `StockProviderInterface` i przesyłek pozostają bez zmian. Liczby całkowite oznaczają jednostki bazowe. Stan magazynowy i ilość do wysyłki zależą od ilości rozliczanej. Dłuższy odcinek wymaga wysłania i odjęcia większej ilości. Po edycji zamówienia w panelu lub zmianie rzeczywistej ilości `StockCommitter::adjust($order)` koryguje lokalny stan dla zmienionych, dodanych i usuniętych pozycji. Jeśli stan pomniejszył dostawca, to on obsługuje korektę po otrzymaniu `sCommerce.OrderUpdated`.

## Płatności

`sOrder::authorizationCeiling()` zwraca koszt zamówienia powiększony o sumę iloczynów wartości każdej pozycji mierzonej i jej tolerancji. Metody z autoryzacją i późniejszym pobraniem środków mogą zablokować tę kwotę. Dotychczasowe metody działają bez zmian. Gdy pomiar zmieni koszt, pobierz nową kwotę, wyślij link do dopłaty lub zwróć nadpłatę tak jak przy innych zmianach kosztu.

## Wykrywanie obsługi

Obsługę sprawdzisz za pomocą `sCommerce::supportsIntegration('measured-quantities')` oraz `sCommerce::supportsIntegration('actual-quantities')`. Wartość `INTEGRATION_EVENTS_VERSION` pozostaje równa `1`.
