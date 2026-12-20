---
id: admin
title: Handbuch für Administratoren
sidebar_position: 3
---

# Handbuch für Administratoren

sCommerce stellt Produktkatalog, Warenkorb, Checkout und Bestellverwaltung für Evolution CMS bereit. Oberfläche und Registerkarten hängen von Konfiguration und installierten Integrationen ab.

![Übersicht](https://github.com/user-attachments/assets/a03e4564-c087-4839-887f-b9c6106e85b8)
![Bestellliste](https://github.com/user-attachments/assets/16031ada-cd5d-4c38-abf4-66d6031c666d)
![Bestelldetails](../assets/order-details.png)

## Funktionsumfang

- Warenkorb, Checkout, Ein-Klick-Bestellungen, Wunschliste und Favoriten.
- Einfache und gruppierte Produkte mit Attributen, Preisbereichen, Galerien, Rezensionen und Bewertungen.
- Haupt- und Zusatzkategorien, Produktpositionen innerhalb der Kategorien, Filter und Sortierung.
- Bestellstatus, Sammelaktionen, Export, Zahlungsbuchungen, Währungsumrechnung und Nachbestellungen.
- Barzahlung und Banküberweisung, Kurierdienst und Abholung. Weitere Anbieter lassen sich über Erweiterungen anbinden.
- CSV-Import und -Export von Produkten mit Übersetzungen, SEO-Feldern, Galerien, Attributen und Kategorien für mehrere Domains.
- Google-Merchant-XML-Feeds sowie Hintergrundaufgaben und Katalogcache über sTask.
- Dashboard-Statistiken und historische Produkt-/Bewertungskennzahlen.
- Mehrere Währungen, manuell einstellbare Wechselkurse mit Nachkommastellen und optional kontextbezogene Preise über sPricing.

## Primäre und zusätzliche Kategorien

Das Feld Kategorie bestimmt die Hauptkategorie. Unter Zusätzliche Kategorien stehen nur andere Kategorien zur Auswahl. Die Liste aktualisiert sich sofort, wenn Sie die Hauptkategorie ändern. Bei mehreren Domains hat jede Domain eine eigene Hauptkategorie.

Geben Sie den Produktnamen auf der Registerkarte für die jeweilige Sprache ein. Tragen Sie SKU, Alias, Verfügbarkeit, Preis und Währung ein. Wählen Sie die Hauptkategorie und bei Bedarf weitere Kategorien. Fügen Sie Bilder über sGallery hinzu, veröffentlichen Sie das Produkt und prüfen Sie die Produktseite im Shop.

## Wechselkurse

Wählen Sie in den Einstellungen die verfügbaren Währungen und die Hauptwährung. Bei mehr als einer aktiven Währung erscheint die Registerkarte Währungen. Für die Richtung A → B gilt ein eigener Faktor, beispielsweise 50.55 oder 0.012345. Tragen Sie den Gegenkurs separat ein. Die Kurse werden nicht automatisch abgerufen. sCommerce speichert sie in `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Für fehlende Paare gilt 1. Ein expliziter Nullwert garantiert keine Umrechnung im Verhältnis 1:1. Die Anzahl angezeigter Nachkommastellen des Preises ist unabhängig von der Kursgenauigkeit.

## CSV-Import und -Export

Exportieren Sie unter Integrationen → CSV-Import/Export eine aktuelle Vorlage. Ein Semikolon trennt die Spalten, || trennt Einträge der Kategorieliste. Bei einer Website enthält category die ID der Hauptkategorie. categories enthält nur weitere IDs, ohne die Hauptkategorien aller Domains. Bei mehreren Domains verwendet category Einträge im Format domain:id, etwa default:2||shop:234. Der Import unterstützt weiterhin `parent_<domain>`. Die separate Spalte parent entfällt. Sowohl der direkte Import als auch der Import über eine temporäre Tabelle erhalten Domainzuordnungen und Kategoriepositionen. In alten Dateien verschieben Sie die Kategorieliste nach categories und die primäre ID nach category.

## Anleitungen

- [Shop verwalten](./management.md)
- [Bestellungen bearbeiten, die Währung ändern oder eine Kopie erstellen](../user-guide.md)
- [Primäre und zusätzliche Kategorien](./products.md)
- [CSV-Import und -Export](./import-export.md)
- [Wechselkurse](../developers/currencies.md)
- [Zahlung](../developers/payments/methods.md)

Die API-Anleitung beschreibt sApi und das separate Paket sCommerce API. Autorisierung, Kundenprofil, externe Zahlungsgateways und Versanddienstleister binden Sie im Projekt oder über Integrationspakete ein.
