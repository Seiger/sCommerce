---
id: settings
title: Ustawienia
sidebar_position: 7
---

## Główna kategoria katalogu

`sCommerce::config('basic.catalog_root')`

Parametr określa identyfikator strony, która pełni funkcję głównej kategorii katalogu produktów sCommerce. System odczytuje go z `basic.catalog_root` w pliku `core/custom/config/seiger/settings/sCommerce.php`. Przy zapisie ustawień w panelu system nie zapisuje już przestarzałego klucza `scom_catalog_root` w `system_settings`.

### Wybór głównej kategorii katalogu

W sekcji **Commerce → Ustawienia** podaj identyfikator aktywnej kategorii w polu **Główna kategoria katalogu** i zapisz zmiany. Przypisz produkty do tej kategorii lub jej podkategorii. Zmiana kategorii głównej może wpłynąć na to, które produkty pojawią się w sklepie.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$products = sCommerce::getCategoryProducts(24, $catalogRoot);
```

## Zapisywanie ustawień w panelu

`sCommerceController::updateFileConfigs()` i `updateCurrenciesConfigs()` zapisują tablice PHP w plikach `core/custom/config/seiger/settings/sCommerce.php` i `sCommerceCurrencies.php`. Dozwolone są zagnieżdżone tablice, ciągi znaków, wartości logiczne, liczby całkowite, skończone liczby zmiennoprzecinkowe i null. System odrzuca obiekty, zasoby i zagnieżdżenia głębsze niż 32 poziomy. Własne klucze w obsługiwanych sekcjach pozostają danymi. System ignoruje pozostałe sekcje żądania. Żądanie bez rozpoznanych ustawień nie zastępuje pliku.

System najpierw zapisuje pełną zawartość do pliku tymczasowego w katalogu ustawień, a następnie zmienia jego nazwę na docelową. Błąd zapisu lub zastąpienia pliku powoduje wyjątek i pozostawia poprzedni plik bez zmian. Użytkownik, z którego uprawnieniami działa PHP, musi mieć prawo do tworzenia plików i zmiany ich nazw w tym katalogu. W systemie plików POSIX nowy plik ma uprawnienia `0640`. Bardziej restrykcyjne istniejące prawa odczytu i zapisu zostają zachowane. Dowiązania symboliczne jako pliki docelowe nie są obsługiwane.

### Odczyt ustawień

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
