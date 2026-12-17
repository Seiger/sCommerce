---
id: settings
title: Ustawienia
sidebar_position: 7
---

## Główna kategoria katalogu

`sCommerce::config('basic.catalog_root')`

Korzeń katalogowy jest odczytywany z `basic.catalog_root` w `core/custom/config/seiger/settings/sCommerce.php`. Zapisywanie ustawień menedżera nie zapisuje klucza `scom_catalog_root` do `system_settings`.

### Ustaw główny katalog

W **Handel → Ustawienia** wpisz ID aktywnej kategorii w **Główna kategoria katalogu** i zapisz. Przypisywanie produktów do tej kategorii lub jej potomków. Zmiana korzenia może zmienić, które produkty pojawiają się na stronie.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$products = sCommerce::getCategoryProducts(24, $catalogRoot);
```

## Zapisywanie ustawień w panelu

`sCommerceController::updateFileConfigs()` i `updateCurrenciesConfigs()` zachowują istniejący format konfiguracji PHP-array w `core/custom/config/seiger/settings/sCommerce.php` i `sCommerceCurrencies.php`. Wartości mogą być zagnieżdżone tablice, struny, logiki, liczby całkowite, skończone pływaki lub null; obiekty, zasoby i gniazdowanie głębiej niż 32 poziomy są odrzucane. Własne klucze w sekcjach obsługiwanych ustawień pozostają dosłownymi danymi. Niezwiązane z nimi sekcje żądania są ignorowane, a żądanie bez rozpoznanych ustawień nie zastępuje pliku.

Każdy zapis zapisuje kompletny plik tymczasowy w katalogu ustawień, a następnie zmienia jego nazwę nad celem. Nieudany zapis lub wymiana podnosi wyjątek i zachowuje poprzedni plik. Użytkownik PHP potrzebuje zgody na tworzenie i zmianę nazwy plików w tym katalogu. W systemach plików POSIX nowe pliki używają trybu `0640`; istnieją bardziej restrykcyjne uprawnienia do odczytu/zapisu są zachowane. Odmowa realizacji celów symlink.

### Ustawienia odczytu

```php
$basicConfig = sCommerce::config('basic');
$catalogRoot = sCommerce::config('basic.catalog_root');
$friendlyUrlSuffix = sCommerce::config('basic.friendlyUrlSuffix');
```

### Przykładowa konfiguracja

```php
return [
    'basic' => [
        'catalog_root' => 10,
        'friendlyUrlSuffix' => '.html',
    ],
];
```
