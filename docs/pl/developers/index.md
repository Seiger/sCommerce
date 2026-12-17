---
id: developers
title: Przewodnik dla programistów
sidebar_position: 4
---

# Przewodnik dla programistów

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

## Interfejs sklepu

Pakiet obsługuje `data-sc-buy`, `data-sc-remove`, `data-sc-fast-buy` i `data-sc-quantity`. Umieść pole ilości obok przycisku zakupu, aby skrypt je znalazł. Zarejestruj funkcje zwrotne po załadowaniu skryptów pakietu. Obsługa starszego mechanizmu `CustomEvent` jest przestarzała.

```html
<div>
  <input type="number" value="1" min="1">
  <button type="button" data-sc-buy="123">Kup</button>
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
- [API katalogu](./integration.md)
- [API / sApi](./api.md)
- [Zdarzenia](./events.md)
- [Kursy walutowe](./currencies.md)
- [Płatności](./payments/index.md)
- [Dostawa](./delivery-widgets.md)
- [Import i eksport CSV](../admin/import-export.md)

Przewodnik po integracji API opisuje sApi i osobny pakiet sCommerce API. Obsługę autoryzacji i profilu klienta, zewnętrznych bramek płatniczych oraz usług dostawy dodaj w projekcie lub za pomocą pakietów integracyjnych.
