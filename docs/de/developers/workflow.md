---
id: workflow
title: Entwicklungsablauf
sidebar_position: 1
---

# Entwicklungsablauf

1. Richten Sie eine Testinstallation des CMS ein und installieren Sie das Paket wie unter „Erste Schritte“ beschrieben.
2. Legen Sie Katalogressourcen, Sprachen, Domains, Währungen, Versand- und Zahlungsarten fest.
3. Erstellen Sie Produkte im Manager oder verwenden Sie das folgende Modellbeispiel in einem autorisierten Projektbefehl.
4. Binden Sie die Dienste für Katalog, Warenkorb und Checkout in die Shopvorlagen ein. Ergänzen Sie bei Bedarf die Autorisierung und die Anbieter des Projekts.
5. Prüfen Sie Kategoriezuordnungen, Preise, Verfügbarkeitsstatus, Checkout und Callbacks. Testen Sie CSV-Export und -Import mit einer Testdatenbank.
6. Prüfen Sie die Änderungen und folgen Sie dem Bereitstellungsprozess des Projekts. Führen Sie die erforderlichen Migrationen aus und veröffentlichen Sie die benötigten Dateien.

## Installation

Führen Sie die Befehle in einer bestehenden Installation von Evolution CMS aus. Prüfen Sie die veröffentlichten Dateien, bevor Sie lokale Anpassungen überschreiben. Verwenden Sie `--force` nur bei Bedarf.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Produkt

Verwenden Sie `sCommerce` für den Katalog, `sCart` für den Warenkorb und `sCheckout` für den Bestellabschluss. `getProduct` erwartet eine numerische ID. Übergeben Sie an `getProducts` IDs oder eine Abfrage statt eines Filterarrays. `texts()` liefert Produkttexte, `categories()` Kategoriezuordnungen, `attrValues` Attributwerte und `activeReviews` veröffentlichte Bewertungen. `category` liefert eine ID.

```php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Seiger\sCommerce\Models\sProduct;
use Seiger\sCommerce\Models\sProductTranslate;

$categoryId = 123; // Vorhandene Kategorieressource im Projekt.
$locale = evo()->getLocale();
$product = DB::transaction(function () use ($categoryId, $locale) {
    $product = new sProduct();
    $product->uuid = (string) Str::uuid();
    $product->alias = 'example-product'; // Eindeutigen Alias verwenden.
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
    $text->pagetitle = 'Beispielprodukt';
    $text->content = '<p>Produktbeschreibung.</p>';
    $text->save();

    $scope = evo()->getConfig('check_sMultisite', false)
        ? 'primary_' . evo()->getConfig('site_key', 'default') : 'primary';
    $product->categories()->sync([$categoryId => ['scope' => $scope, 'position' => 0]]);
    return $product;
});
```

## Shop-Oberfläche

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

Das Paket verarbeitet `data-sc-buy`, `data-sc-remove`, `data-sc-fast-buy` und `data-sc-quantity`. Platzieren Sie das Mengenfeld neben der Kaufschaltfläche, damit das Skript es findet. Registrieren Sie Callbacks nach dem Laden der Paketskripte. Die Unterstützung für den bisherigen `CustomEvent`-Mechanismus ist veraltet.

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## Anleitungen

- [Primäre und zusätzliche Kategorien](../admin/products.md)
- [CSV-Import und -Export](../admin/import-export.md)
- [Ereignisse](./events.md)
- [Zahlung](./payments/index.md)
- [API / sApi](./api.md)

Die API-Anleitung beschreibt sApi und das separate Paket sCommerce API. Autorisierung, Kundenprofil, externe Zahlungsgateways und Versanddienstleister binden Sie im Projekt oder über Integrationspakete ein.
