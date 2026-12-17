---
id: workflow
title: Praca nad integracją
sidebar_position: 1
---

# Praca nad integracją

1. Przygotuj testową instalację CMS i zainstaluj pakiet zgodnie z rozdziałem „Pierwsze kroki”.
2. Określ zasoby katalogu, języki, domeny, waluty, metody dostawy i płatności.
3. Dodaj produkty w panelu lub użyj poniższego przykładu modelu w autoryzowanym poleceniu projektu.
4. Zbuduj szablony sklepu z użyciem usług katalogu, koszyka i składania zamówień. W razie potrzeby dodaj uwierzytelnianie i integracje projektu.
5. Sprawdź przypisanie kategorii, ceny, stany magazynowe, składanie zamówień i powiadomienia zwrotne. Przed użyciem danych produkcyjnych sprawdź eksport i import CSV na bazie testowej.
6. Sprawdź zmiany, zastosuj procedurę wdrożenia projektu i wykonaj tylko wymagane migracje oraz kroki publikacji.

## Instalacja

Uruchom polecenia w katalogu głównym zainstalowanego projektu Evolution CMS. Przed nadpisaniem zmian w projekcie przejrzyj publikowane pliki. Używaj `--force` dopiero po weryfikacji.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Produkt

Użyj `sCommerce` do obsługi katalogu, `sCart` do koszyka i `sCheckout` do składania zamówień. `getProduct` przyjmuje liczbowy ID. Do `getProducts` przekaż identyfikatory lub zapytanie zamiast tablicy filtrów. Użyj `texts()` do tekstów produktu, `categories()` do przypisania kategorii, `attrValues` do wartości atrybutów i `activeReviews` do opublikowanych opinii. Akcesor `category` zwraca ID.

```php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Seiger\sCommerce\Models\sProduct;
use Seiger\sCommerce\Models\sProductTranslate;

$categoryId = 123; // An existing category resource in this project.
$locale = evo()->getLocale();
$product = DB::transaction(function () use ($categoryId, $locale) {
    $product = new sProduct();
    $product->uuid = (string) Str::uuid();
    $product->alias = 'example-product'; // Use a unique alias.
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
    $text->pagetitle = 'Example product';
    $text->content = '<p>Product description.</p>';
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

- [Podstawowe i dodatkowe kategorie](../admin/products.md)
- [Import i eksport CSV](../admin/import-export.md)
- [Zdarzenia](./events.md)
- [Płatność](./payments/index.md)
- [API / sApi](./api.md)

Integrację sApi i osobny pakiet sCommerce API opisuje przewodnik API. Logowanie, profil klienta oraz zewnętrzne płatności i dostawy zapewnia projekt lub rozszerzenia.
