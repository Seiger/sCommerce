---
id: currencies
title: Waluty
sidebar_position: 8
---

Lista dostępnych walut tego sklepu, jak również ich kurs wymiany, jest skonfigurowana w zakładce Ustawienia.

## Dostępne waluty

Lista dostępnych walut jest prezentowana zgodnie ze standardem ISO 4217.

Aby wyświetlić całą listę dostępnych walut w Twoim kontrolerze, po prostu wywołaj metodę `sCommerce::getCurrencies()`. To zwróci całą listę dostępną dla ISO 4217.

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

Dane walutowe obejmują:
- nazwa waluty
- alfanumeryczny kod waluty
- cyfrowy kod waluty
- międzynarodowy symbol
- liczba miejsc po przecinku
- kraje dystrybucji

## Cena produktu i waluta

Masz możliwość ustalenia ceny produktu w zależności od wybranej waluty. Waluta dla wszystkich cen produktu jest wybierana dla pola Cena. Jeśli używasz więcej niż jednej waluty w swoim sklepie, musisz upewnić się, że jedna z walut dostępnych dla witryny jest dodana do sesji użytkownika, której lista jest skonfigurowana w zakładce **Panel administracyjny → Moduły → Commerce → Ustawienia**.

Domyślnie możesz użyć kontrolera bazowego witryny, aby ustawić walutę dla użytkownika.

```php
if (!isset($_SESSION['currency'])) {
    $_SESSION['currency'] = 'USD';
}
```

Jeżeli nie zostanie to zrobione, wtedy domyślną walutą użytkownika będzie waluta wybrana jako **Główna waluta** w konfiguracji sklepu.

Jeżeli istnieje potrzeba pokazania ceny produktu niezależnie od wyboru waluty użytkownika, należy skorzystać z następującej funkcji:

```php
echo $product->priceTo('EUR');
```

Metoda `priceTo('XXX')` będzie wyświetlać cenę produktu przekonwertowaną do wybranej waluty w formie stringa sformatowanego zgodnie z konfiguracją sCommerce.

Jeśli chcesz uzyskać tylko nieformatowaną liczbę z ceną w wybranej walucie, użyj metody `priceToNumber('XXX')`.

## Kursy walutowe

W ustawieniach wybierz dostępne waluty i walutę główną. Karta Waluty pojawi się po włączeniu co najmniej dwóch walut. Kierunek A → B ma własny przelicznik, np. 50.55 lub 0.012345. Kurs odwrotny ustaw osobno. System nie pobiera kursów automatycznie. Zapisuje je w `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Dla brakującej pary stosuje kurs 1. Jawne wpisanie zera nie gwarantuje przeliczenia 1:1. Precyzję wyświetlania cen ustawia się niezależnie od dokładności kursu.


## Przełącznik walut w sklepie

Włącz waluty w ustawieniach handlowych i konfiguruj kursy wymiany dla par, których używasz. Nieobecna stopa domyślna dla `1`. `getCurrencies()` zwraca katalog walutowy; przełącznik musi korzystać z listy `basic.available_currencies` sklepu.

Dodaj tę trasę POST do pliku trasy projektu załadowanego przez jego dostawcę usług. `/shop/currency` jest trasą projektu; sCommerce nie rejestruje jej. Urządzenie middleware `web` zapewnia ochronę CSRF. Zapisz wybór w `$_SESSION`. Wartość odczytuje sCommerce.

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

Dodaj przełącznik do szablonu Blade:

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

    <button type="submit">Change currency</button>
</form>
```

Trasa sprawdza wybrany kod w stosunku do włączonych walut sklepu, przechowuje go w bieżącej sesji i przekierowuje z powrotem. sCommerce najpierw odczytuje sesję, potem plik cookie `currency`, a w przeciwnym razie używa `basic.main_currency`. Ten przykład nie tworzy trwałego pliku cookie.

Zachowaj przekierowanie: `currentCurrency()` buforuje walutę dla bieżącego żądania. Poniższe żądanie wyświetla ceny i przelicza sumy koszyka w wybranej walucie. W celu wdrożenia AJAX, przeładować stronę po pomyślnym zapisie zamiast renderowania cen w tym samym żądaniu. Umieść zmianę waluty przed dokonaniem płatności; nie zmienia ona waluty istniejącego zlecenia.
