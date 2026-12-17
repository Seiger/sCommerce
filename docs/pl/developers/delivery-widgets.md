# Widżety dostawy

Widżety dostawy pozwalają dostosować pola formularza zamówienia do każdej metody dostawy w sCommerce. Każda metoda może mieć własny szablon Blade z potrzebnymi polami.

## Przegląd

Od wersji 1.x sCommerce obsługuje konfigurowalne widżety dostawy oparte na szablonach Blade. Możesz je wykorzystać na kilka sposobów.

- Dostosuj formularz zamówienia do każdej metody dostawy.
- Zaimplementuj obsługę dostawy zgodnie z wymaganiami projektu.
- Zintegruj usługi zewnętrznych przewoźników, np. Nova Poshta lub UPS.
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

- Zestaw kluczy zależy od metody dostawy.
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
        return 50.00; // Stały koszt lub własny sposób obliczania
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

### Przykład integracji z Nova Poshta

Przykładowy szablon znajduje się w `core/custom/packages/seiger/views/sCommercePro/Delivery/nova_post.blade.php`.

Widżet obsługuje poniższe funkcje.
- Autouzupełnianie nazwy miasta przez API Nova Poshta
- Wybór oddziału w wybranym mieście
- Pola danych odbiorcy
- Przykładowa integracja z JavaScript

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
4. **Sprawdzaj ustawienia.** Przed odczytem upewnij się, że klucze istnieją w `$settings`.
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

## Zobacz także

- [Metody płatności](payments/methods.md)
- [Zdarzenia](events.md)
- [Ustawienia](settings.md)
