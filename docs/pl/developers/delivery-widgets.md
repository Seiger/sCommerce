# Widżety dostawy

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

2. **Widoki pakietu użytkownika**
   ```
   core/custom/packages/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

3. **Domyślna wartość dostawcy** (najniższy priorytet)
   ```
   core/vendor/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

Pozwala to na obejście szablonu dostawy po prostu skopiowanie go do wyższej lokalizacji priorytetowej.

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
        return 50.00; // Fixed cost or custom calculation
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

### Przykład integracji Nova Poshta

Przykładowa lokalizacja: `core/custom/packages/seiger/scommerce/views/delivery/nova-poshta.blade.php`

Cechy:
- Miasto autokompletne przez Nova Poshta API
- Wybór magazynów na podstawie miasta
- Pola informacyjne odbiorcy
- Przykład integracji JavaScript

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
4. **Sprawdź ustawienia** – Przed odczytem sprawdź, czy klucz istnieje w `$settings`.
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

## Zobacz także

- [Metody płatności](payments/methods.md)
- [Zdarzenia](events.md)
- [Ustawienia](settings.md)
