---
id: import-export
title: CSV-Import und -Export
sidebar_position: 11
---

# CSV-Import und -Export

Öffnen Sie **Integration → CSV Import/Export**. Exportieren Sie eine frische Datei, die als Vorlage verwendet werden soll. Spalten werden durch ein Semikolon getrennt; Kategorie-Listeneinträge verwenden `||`.

## Kategoriefelder

| Feld | Einzelplatz | Multisite |
| --- | --- | --- |
| `category` — Primärkategorie | `2` | `default:2\|\|shop:234` |
| `categories` — zusätzliche Kategorien | `240\|\|238` | `240\|\|238` |

`category` enthält eine primäre Kategorie ID für eine einzige Stelle. Im Multisite-Modus enthält es `domain:id`-Paare: Verwenden Sie die in sMultisite konfigurierten Domänenschlüssel und vorhandene Kategorie Ressourcen-IDs.

`categories` enthält zusätzliche IDs. Alle primären Domainkategorien sind von dieser Liste ausgeschlossen. Der Produkteditor schließt auch seine primären Kategorien von der zusätzlichen Auswahl aus und aktualisiert die Auswahl, wenn sich eine primäre Kategorie ändert.

## Ältere Dateien

Die eigenständige `parent`-Spalte wurde entfernt. Vor dem Import einer alten Datei, verschieben Sie die ehemalige Kategorie Liste auf `categories` und die ehemalige primäre ID auf `category`. Domänenspezifische `category_<domain>`- und Legacy-`parent_<domain>`-Importfelder bleiben weiterhin unterstützt.

Sowohl streaming Import als auch Import über eine temporäre Tabelle bewahren Domain-Scopes und bestehende Produktpositionen in Kategorien.

- [Produktkategorien](./products.md)
- [Handbuch für Administratoren](./index.md)
