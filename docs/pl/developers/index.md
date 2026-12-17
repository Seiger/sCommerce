---
id: developers
title: Przewodnik dla programistów
sidebar_position: 4
---

# Przewodnik dla programistów

Użyj `sCommerce` do obsługi katalogu, `sCart` do koszyka i `sCheckout` do składania zamówień. `getProduct` przyjmuje liczbowy ID. Do `getProducts` przekaż identyfikatory lub zapytanie zamiast tablicy filtrów. Użyj `texts()` do tekstów produktu, `categories()` do przypisania kategorii, `attrValues` do wartości atrybutów i `activeReviews` do opublikowanych opinii. Akcesor `category` zwraca ID.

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

## Interfejs sklepu

Pakiet obsługuje `data-sc-buy`, `data-sc-remove`, `data-sc-fast-buy` i `data-sc-quantity`. Umieść pole ilości obok przycisku zakupu, aby skrypt je znalazł. Zarejestruj funkcje zwrotne po załadowaniu skryptów pakietu. Obsługa starszego mechanizmu `CustomEvent` jest przestarzała.

```html
<div>
  <input type="number" value="1" min="1">
  <button type="button" data-sc-buy="123">Buy</button>
</div>
```

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## Poradniki

- [Praca nad integracją](./workflow.md)
- [Katalog API](./integration.md)
- [API / sApi](./api.md)
- [Zdarzenia](./events.md)
- [Kursy walutowe](./currencies.md)
- [Płatność](./payments/index.md)
- [Dostawa](./delivery-widgets.md)
- [Import i eksport CSV](../admin/import-export.md)

Integrację sApi i osobny pakiet sCommerce API opisuje przewodnik API. Logowanie, profil klienta oraz zewnętrzne płatności i dostawy zapewnia projekt lub rozszerzenia.
