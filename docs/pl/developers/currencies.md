---
id: currencies
title: Waluty
sidebar_position: 8
---

Dostępne waluty sklepu i ich kursy określisz na karcie Ustawienia.

## Dostępne waluty

Lista dostępnych walut jest zgodna z normą ISO 4217.

Aby pobrać pełny wykaz dostępnych walut ISO 4217, wywołaj w kontrolerze `sCommerce::getCurrencies()`.

```php
use Seiger\sCommerce\Facades\sCommerce;
...

$currencies = sCommerce::getCurrencies();
dd($currencies);
...

Illuminate\Support\Collection {#1351 ▼
  #items: array:158 [▼
    0 => array:6 [▼
      "name" => "UAE Dirham"
      "alpha" => "AED"
      "numeric" => "784"
      "symbol" => "د.إ"
      "exp" => 2
      "country" => "AE"
    ]
    1 => array:6 [▶]
    ...
    157 => array:6 [▶]
  ]
  #escapeWhenCastingToString: false
}
```

Dla każdej waluty dostępne są poniższe dane.
- nazwa waluty
- alfanumeryczny kod waluty
- cyfrowy kod waluty
- międzynarodowy symbol
- liczba miejsc po przecinku
- kraje, w których jest używana

## Cena produktu i waluta

Walutę dla wszystkich cen produktu wybierz przy polu Cena. Jeśli sklep obsługuje kilka walut, zapisz w sesji użytkownika jedną z walut dostępnych w sklepie. Ich listę ustawisz w sekcji **Panel administracyjny → Moduły → Commerce → Ustawienia**.

Domyślną walutę użytkownika możesz ustawić w kontrolerze bazowym witryny.

```php
if (!isset($_SESSION['currency'])) {
    $_SESSION['currency'] = 'USD';
}
```

Jeśli tego nie zrobisz, użytkownik otrzyma walutę wskazaną w ustawieniach sklepu jako **Waluta główna**.

Aby pokazać cenę w określonej walucie niezależnie od wyboru użytkownika, użyj poniższej funkcji.

```php
echo $product->priceTo('EUR');
```

Metoda `priceTo('XXX')` zwraca cenę produktu przeliczoną na wskazaną walutę jako ciąg znaków sformatowany według ustawień sCommerce.

Aby pobrać cenę w wybranej walucie jako liczbę bez formatowania, użyj `priceToNumber('XXX')`.

## Kursy walutowe

W ustawieniach wybierz dostępne waluty i walutę główną. Karta Waluty pojawi się po włączeniu co najmniej dwóch walut. Kierunek A → B ma własny przelicznik, np. 50.55 lub 0.012345. Kurs odwrotny ustaw osobno. System nie pobiera kursów automatycznie. Zapisuje je w `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Dla brakującej pary stosuje kurs 1. Jawne wpisanie zera nie gwarantuje przeliczenia 1:1. Precyzję wyświetlania cen ustawia się niezależnie od dokładności kursu.

## Przełącznik walut w sklepie

Włącz waluty w ustawieniach Commerce i podaj kursy potrzebnych par. Przy braku kursu system stosuje `1`. Metoda `getCurrencies()` zwraca cały wykaz walut. Do przełącznika użyj listy walut sklepu `basic.available_currencies`.

Dodaj poniższą trasę POST do pliku tras projektu wczytywanego przez jego dostawcę usług. Trasa `/shop/currency` należy do projektu. sCommerce jej nie rejestruje. Warstwa pośrednia `web` zapewnia formularzowi ochronę CSRF. Zapisz wybór w `$_SESSION`, skąd odczytuje go sCommerce.

```php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Seiger\sCommerce\Facades\sCommerce;

Route::middleware('web')->post('/shop/currency', function (Request $request) {
    $data = $request->validate([
        'currency' => ['required', 'string'],
    ]);

    $currency = strtoupper(trim($data['currency']));
    $allowed = (array) sCommerce::config('basic.available_currencies', []);

    abort_unless(in_array($currency, $allowed, true), 422);

    $_SESSION['currency'] = $currency;

    return back();
})->name('shop.currency');
```

Dodaj przełącznik do szablonu Blade.

```blade
<form method="POST" action="{{ route('shop.currency') }}">
    @csrf

    <select name="currency" onchange="this.form.submit()">
        @foreach((array) sCommerce::config('basic.available_currencies', []) as $code)
            <option value="{{ $code }}"
                @selected(sCommerce::currentCurrency() === $code)>
                {{ $code }}
            </option>
        @endforeach
    </select>

    <button type="submit">Zmień walutę</button>
</form>
```

Trasa sprawdza kod na liście włączonych walut sklepu, zapisuje go na czas bieżącej sesji i przekierowuje użytkownika z powrotem. sCommerce sprawdza najpierw sesję, potem ciasteczko `currency`, a jeśli użytkownik nie wybrał waluty, stosuje `basic.main_currency`. Ten przykład nie tworzy trwałego ciasteczka.

Zachowaj przekierowanie, ponieważ `currentCurrency()` zapamiętuje walutę na czas bieżącego żądania. Dopiero przy kolejnym żądaniu system wyświetli ceny i przeliczy kwoty koszyka w wybranej walucie. Jeśli używasz AJAX, po pomyślnym zapisie przeładuj stronę zamiast wyznaczać ceny w tym samym żądaniu. Umieść przełącznik przed etapem składania zamówienia. Nie zmieni on waluty już utworzonego zamówienia.

## Waluta zapisanego zamówienia

Przełącznik w sklepie działa w bieżącej sesji. W [szczegółach zamówienia](../user-guide.md) można zmienić walutę również po wpłacie. `OrderCurrency::options()` uwzględnia obecną walutę oraz waluty z `basic.available_currencies`. Przeliczenie UAH na USD wymaga dodatniego, skończonego kursu `UAH_USD`. Brakującego kursu nie zastąpi ani kurs odwrotny, ani domyślna wartość 1.

W `details[payment]` przekaż walutę początkową `source_currency`, walutę docelową `currency` i kurs `rate` z podglądu. Serwer sprawdza bieżący kurs. Jeśli zmienił się kurs lub waluta początkowa, po odpowiedzi 409 wczytaj zamówienie ponownie. Niedostępna waluta lub brak kursu powodują odpowiedź 422.

`OrderCurrency::convert()` przelicza zapisane ceny, koszt dostawy, rabaty, podatki, sumy i raty z harmonogramu płatności. Ceny jednostkowe zaokrągla do pięciu miejsc po przecinku, a sumę zamówienia do dwóch. Usuwa pola `payment_link` i `payment_url` z `payment_info`. Nie unieważnia to linku u operatora. Zasady uwzględniania wcześniejszych wpłat opisuje [rejestr płatności](./payments/index.md).
