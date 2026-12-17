---
id: import-export
title: CSV-Import und -Export
sidebar_position: 11
---

# CSV-Import und -Export

Öffnen Sie **Integrationen → CSV-Import/Export** und exportieren Sie eine aktuelle Datei als Vorlage. Ein Semikolon trennt die Spalten, `||` trennt die Einträge der Kategorieliste.

## Kategoriefelder

| Feld | Einzelne Website | Mehrere Domains |
| --- | --- | --- |
| `category` — Hauptkategorie | `2` | `default:2\|\|shop:234` |
| `categories` — zusätzliche Kategorien | `240\|\|238` | `240\|\|238` |

Bei einer einzelnen Website enthält `category` die ID der Hauptkategorie. Bei mehreren Domains enthält das Feld Paare im Format `domain:id`. Verwenden Sie die in sMultisite konfigurierten Domainschlüssel und die IDs vorhandener Kategorieressourcen.

`categories` enthält die zusätzlichen IDs. Die Hauptkategorien aller Domains sind ausgeschlossen. Auch der Produkteditor schließt Hauptkategorien aus der zusätzlichen Auswahl aus und aktualisiert diese, sobald sich eine Hauptkategorie ändert.

## Ältere Dateien

Die separate Spalte `parent` entfällt. Verschieben Sie vor dem Import einer älteren Datei die bisherige Kategorieliste nach `categories` und die ID der Hauptkategorie nach `category`. Die domainspezifischen Felder `category_<domain>` und die älteren Felder `parent_<domain>` werden weiterhin unterstützt.

Sowohl der reguläre Import als auch der Import über eine temporäre Tabelle erhalten die Domainzuordnungen und die bisherigen Positionen der Produkte in den Kategorien.

- [Produktkategorien](./products.md)
- [Shop verwalten](./index.md)
