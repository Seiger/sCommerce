---
id: intro
title: sCommerce
slug: /
sidebar_position: 1
---

# sCommerce für Evolution CMS

sCommerce stellt Produktkatalog, Warenkorb, Checkout und Bestellverwaltung für Evolution CMS bereit. Oberfläche und Registerkarten hängen von Konfiguration und installierten Integrationen ab.

## Screenshots

![Übersicht](https://github.com/user-attachments/assets/a03e4564-c087-4839-887f-b9c6106e85b8)
![Bestellliste](https://github.com/user-attachments/assets/16031ada-cd5d-4c38-abf4-66d6031c666d)
![Bestelldetails](./assets/order-details.png)
![Produktliste](https://github.com/user-attachments/assets/8dd1127c-5055-4795-954c-95eb75eadf31)
![Produkte nach Kategorie](https://github.com/user-attachments/assets/c6d9a6e3-aad4-4efd-b775-0ee626a4714c)
![sCommerce-Einstellungen](https://github.com/user-attachments/assets/3c2283bf-a2b8-4af1-a01b-97e88b0ecc21)

## Aktuelle Funktionen

- Warenkorb, Checkout, Ein-Klick-Bestellungen, Wunschliste und Favoriten.
- Einfache und gruppierte Produkte mit Attributen, Preisbereichen, Galerien, Rezensionen und Bewertungen.
- Haupt- und Zusatzkategorien, Produktpositionen innerhalb der Kategorien, Filter und Sortierung.
- Bestellstatus, Sammelaktionen, Export, Zahlungsbuchungen, Währungsumrechnung und Nachbestellungen.
- Barzahlung und Banküberweisung, Kurierdienst und Abholung. Weitere Anbieter lassen sich über Erweiterungen anbinden.
- CSV-Import und -Export von Produkten mit Übersetzungen, SEO-Feldern, Galerien, Attributen und Kategorien für mehrere Domains.
- Google-Merchant-XML-Feeds sowie Hintergrundaufgaben und Katalogcache über sTask.
- Dashboard-Statistiken und historische Produkt-/Bewertungskennzahlen.
- Mehrere Währungen, manuell einstellbare Wechselkurse mit Nachkommastellen und optional kontextbezogene Preise über sPricing.

## Integrationen

- [sLang](https://github.com/Seiger/sLang)
- [sGallery](https://github.com/Seiger/sGallery)
- [sMultisite](https://github.com/Seiger/sMultisite)
- [sApi](https://github.com/Seiger/sApi)
- [sTask](https://github.com/Seiger/sTask)
- [sSeo](https://github.com/Seiger/sSeo)
- sPricing

Die API-Anleitung beschreibt sApi und das separate Paket sCommerce API. Autorisierung, Kundenprofil, externe Zahlungsgateways und Versanddienstleister binden Sie im Projekt oder über Integrationspakete ein.

## Voraussetzungen

- PHP **8.4+**
- Evolution CMS **3.5.8+**
- Composer
- sGallery, sTask (Composer-Abhängigkeiten)

## Installation

Führen Sie die Befehle in einer bestehenden Installation von Evolution CMS aus. Prüfen Sie die veröffentlichten Dateien, bevor Sie lokale Anpassungen überschreiben. Verwenden Sie `--force` nur bei Bedarf.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Anleitungen

- [Erste Schritte](./getting-started.md)
- [Handbuch für Administratoren](./admin/index.md)
- [Bestellungen bearbeiten, die Währung ändern oder eine Kopie erstellen](./user-guide.md)
- [Anleitung für Entwickler](./developers/index.md)
- [Ereignisse zur Checkout-Validierung](developers/events.md#scommercecheckoutvalidationrules)
- [API / sApi](./developers/api.md)
- [CSV-Import und -Export](./admin/import-export.md)
- [Gewicht und Abmessungen in Attributen speichern](./attributes/physical-properties.md)

Lizenz: GPL-3.0-or-later. Entwickelt und gepflegt von [Seiger IT](https://seigerit.com/).
