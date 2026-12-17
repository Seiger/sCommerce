---
id: workflow
title: Praca nad integracją
sidebar_position: 1
---

# Praca nad integracją

1. Przygotuj testową instalację CMS i zainstaluj pakiet zgodnie z rozdziałem „Pierwsze kroki”.
2. Określ zasoby katalogu, języki, domeny, waluty, metody dostawy i płatności.
3. Utwórz produkty w panelu lub użyj poniższego przykładu modelu w uzgodnionym poleceniu projektu.
4. Przygotuj szablony sklepu z użyciem usług katalogu, koszyka i składania zamówień. W razie potrzeby dodaj autoryzację i integracje z dostawcami usług.
5. Sprawdź kategorie, ceny, dostępność produktów, składanie zamówień i wywołania zwrotne. Import i eksport sprawdzaj na testowej bazie danych.
6. Przejrzyj zmiany, zastosuj procedurę wdrożenia projektu, wykonaj wymagane migracje i opublikuj potrzebne pliki.

## Instalacja

Uruchom polecenia w projekcie z zainstalowanym Evolution CMS. Zanim nadpiszesz lokalne zmiany, sprawdź opublikowane pliki. Używaj `--force` tylko w razie potrzeby.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Produkt

Do obsługi katalogu użyj `sCommerce`, do obsługi koszyka — `sCart`, a do składania zamówień — `sCheckout`. Metoda `getProduct` przyjmuje liczbowy identyfikator. Do `getProducts` przekaż identyfikatory lub zapytanie zamiast tablicy filtrów. Teksty produktu pobierzesz przez `texts()`, powiązania z kategoriami przez `categories()`, wartości atrybutów przez `attrValues`, a opublikowane opinie przez `activeReviews`. Akcesor `category` zwraca identyfikator.

```php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Seiger\sCommerce\Models\sProduct;
use Seiger\sCommerce\Models\sProductTranslate;

$categoryId = 123; // Istniejący zasób kategorii w projekcie.
$locale = evo()->getLocale();
$product = DB::transaction(function () use ($categoryId, $locale) {
    $product = new sProduct();
    $product->uuid = (string) Str::uuid();
    $product->alias = 'example-product'; // Użyj unikalnego aliasu.
    $product->sku = 'EXAMPLE-001';
    $product->published = 1;
    $product->availability = sProduct::AVAILABILITY_IN_STOCK;
    $product->inventory = 10;
    $product->price_regular = 100;
    $product->currency = 'UAH';
    $product->save();

    $text = new sProductTranslate();
    $text->product = $product->id;
    $text->lang = $locale;
    $text->pagetitle = 'Przykładowy produkt';
    $text->content = '<p>Opis produktu.</p>';
    $text->save();

    $scope = evo()->getConfig('check_sMultisite', false)
        ? 'primary_' . evo()->getConfig('site_key', 'default') : 'primary';
    $product->categories()->sync([$categoryId => ['scope' => $scope, 'position' => 0]]);
    return $product;
});
```

## Interfejs sklepu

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

Pakiet obsługuje `data-sc-buy`, `data-sc-remove`, `data-sc-fast-buy` i `data-sc-quantity`. Umieść pole ilości obok przycisku zakupu, aby skrypt je znalazł. Zarejestruj funkcje zwrotne po załadowaniu skryptów pakietu. Obsługa starszego mechanizmu `CustomEvent` jest przestarzała.

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## Poradniki

- [Kategoria główna i kategorie dodatkowe](../admin/products.md)
- [Import i eksport CSV](../admin/import-export.md)
- [Zdarzenia](./events.md)
- [Płatności](./payments/index.md)
- [API / sApi](./api.md)

Przewodnik po integracji API opisuje sApi i osobny pakiet sCommerce API. Obsługę autoryzacji i profilu klienta, zewnętrznych bramek płatniczych oraz usług dostawy dodaj w projekcie lub za pomocą pakietów integracyjnych.
