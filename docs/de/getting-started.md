---
id: getting-started
title: Erste Schritte
sidebar_position: 2
---

# Erste Schritte

sCommerce stellt Produktkatalog, Warenkorb, Checkout und Bestellverwaltung für Evolution CMS bereit. Oberfläche und Registerkarten hängen von Konfiguration und installierten Integrationen ab.

## Anforderungen

- PHP **8.4+**
- Evolution CMS **3.5.8+**
- Composer

## Installation

Führen Sie die Befehle im Stammverzeichnis einer bestehenden Evolution CMS-Installation aus. Prüfen Sie vor dem Überschreiben projektspezifischer Anpassungen die zu veröffentlichenden Dateien. Verwenden Sie `--force` nur nach dieser Prüfung.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Handbuch für Administratoren

Installieren Sie das Paket, führen Sie die Migrationen aus und öffnen Sie im Manager Module → Commerce. Legen Sie in den Einstellungen das Stammverzeichnis des Katalogs, die verfügbaren Währungen und die Hauptwährung fest. Erstellen Sie zuerst die Kategorien im Ressourcenbaum von Evolution CMS und dann die Produkte im Modul Commerce.

Geben Sie den Produktnamen auf der Registerkarte für die jeweilige Sprache ein. Tragen Sie SKU, Alias, Verfügbarkeit, Preis und Währung ein. Wählen Sie die Hauptkategorie und bei Bedarf weitere Kategorien. Fügen Sie Bilder über sGallery hinzu, veröffentlichen Sie das Produkt und prüfen Sie die Produktseite im Shop.

## Primäre und zusätzliche Kategorien

Das Feld Kategorie bestimmt die Hauptkategorie. Unter Zusätzliche Kategorien stehen nur andere Kategorien zur Auswahl. Die Liste aktualisiert sich sofort, wenn Sie die Hauptkategorie ändern. Bei mehreren Domains hat jede Domain eine eigene Hauptkategorie.

## Anleitung für Entwickler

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

sApi und das separate sCommerce-API-Paket sind in der API-Anleitung beschrieben. Anmeldung, Kundenprofil, externe Zahlungs- und Versanddienste werden vom Projekt oder Erweiterungen bereitgestellt.

- [Handbuch für Administratoren](./admin/index.md)
- [Entwicklungsablauf](./developers/workflow.md)
- [API / sApi](./developers/api.md)
