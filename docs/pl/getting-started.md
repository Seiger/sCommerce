---
id: getting-started
title: Pierwsze kroki
sidebar_position: 2
---

# Pierwsze kroki

sCommerce udostępnia katalog produktów, koszyk, składanie i obsługę zamówień w Evolution CMS. Interfejs i zakładki zależą od konfiguracji oraz zainstalowanych integracji.

## Wymagania

- PHP **8.4+**
- Evolution CMS **3.5.8+**
- Composer

## Instalacja

Uruchom polecenia w projekcie z zainstalowanym Evolution CMS. Zanim nadpiszesz lokalne zmiany, sprawdź opublikowane pliki. Używaj `--force` tylko w razie potrzeby.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Poradnik administratora

Zainstaluj pakiet, uruchom migracje i otwórz Moduły → Handel w panelu administracyjnym. W ustawieniach wskaż katalog główny, obsługiwane waluty i walutę podstawową. Utwórz kategorie w drzewie zasobów Evolution CMS, a następnie dodaj produkty w module Handel.

W zakładce językowej wpisz nazwę produktu. Uzupełnij SKU, alias, dostępność, cenę i walutę. Wybierz kategorię główną oraz opcjonalne kategorie dodatkowe. Dodaj zdjęcia przez sGallery, opublikuj produkt i sprawdź jego stronę w sklepie.

## Kategoria główna i kategorie dodatkowe

Pole Kategoria określa kategorię główną. Pole Dodatkowe kategorie zawiera tylko pozostałe przypisania. Nie można ponownie wybrać w nim kategorii głównej. Zmiana kategorii głównej od razu aktualizuje to pole. W trybie wielu witryn każda domena ma własną kategorię główną.

## Przewodnik dla programistów

Do obsługi katalogu użyj `sCommerce`, do obsługi koszyka — `sCart`, a do składania zamówień — `sCheckout`. Metoda `getProduct` przyjmuje liczbowy identyfikator. Do `getProducts` przekaż identyfikatory lub zapytanie zamiast tablicy filtrów. Teksty produktu pobierzesz przez `texts()`, powiązania z kategoriami przez `categories()`, wartości atrybutów przez `attrValues`, a opublikowane opinie przez `activeReviews`. Akcesor `category` zwraca identyfikator.

```php
use Seiger\sCommerce\Facades\sCommerce;
use Seiger\sCommerce\Facades\sCart;

$products = sCommerce::getCategoryProducts(24, $categoryId, evo()->getLocale());
$product = sCommerce::getProduct(123, evo()->getLocale());
if ($product->id) {
    $title = $product->pagetitle;
    $price = $product->priceTo('UAH');
}
$miniCart = sCart::getMiniCart();
```

Przewodnik po integracji API opisuje sApi i osobny pakiet sCommerce API. Obsługę autoryzacji i profilu klienta, zewnętrznych bramek płatniczych oraz usług dostawy dodaj w projekcie lub za pomocą pakietów integracyjnych.

- [Poradnik administratora](./admin/index.md)
- [Praca nad integracją](./developers/workflow.md)
- [API / sApi](./developers/api.md)
