---
id: developers
title: Anleitung für Entwickler
sidebar_position: 4
---

# Anleitung für Entwickler

Verwenden Sie `sCommerce` für den Katalog, `sCart` für den Warenkorb und `sCheckout` für den Bestellabschluss. `getProduct` erwartet eine numerische ID. Übergeben Sie an `getProducts` IDs oder eine Abfrage statt eines Filterarrays. `texts()` liefert Produkttexte, `categories()` Kategoriezuordnungen, `attrValues` Attributwerte und `activeReviews` veröffentlichte Bewertungen. `category` liefert eine ID.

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

## Shop-Oberfläche

Das Paket verarbeitet `data-sc-buy`, `data-sc-remove`, `data-sc-fast-buy` und `data-sc-quantity`. Platzieren Sie das Mengenfeld neben der Kaufschaltfläche, damit das Skript es findet. Registrieren Sie Callbacks nach dem Laden der Paketskripte. Die Unterstützung für den bisherigen `CustomEvent`-Mechanismus ist veraltet.

```html
<div>
  <input type="number" value="1" min="1">
  <button type="button" data-sc-buy="123">Kaufen</button>
</div>
```

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## Anleitungen

- [Entwicklungsablauf](./workflow.md)
- [Katalog-API](./integration.md)
- [API / sApi](./api.md)
- [Ereignisse](./events.md)
- [Wechselkurse](./currencies.md)
- [Zahlung](./payments/index.md)
- [Lieferung](./delivery-widgets.md)
- [CSV-Import und -Export](../admin/import-export.md)

Die API-Anleitung beschreibt sApi und das separate Paket sCommerce API. Autorisierung, Kundenprofil, externe Zahlungsgateways und Versanddienstleister binden Sie im Projekt oder über Integrationspakete ein.
