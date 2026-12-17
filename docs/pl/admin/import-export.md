---
id: import-export
title: Import i eksport CSV
sidebar_position: 11
---

# Import i eksport CSV

Otwórz **Integracje → CSV import/eksport**. Eksportuj nowy plik do użycia jako szablon. Kolumny są oddzielone średnikiem; wpisy na liście kategorii używają `||`.

## Pola kategorii

| Pole | Jedna witryna | Multisite |
| --- | --- | --- |
| `category` – kategoria podstawowa | `2` | `default:2\|\|shop:234` |
| `categories` – dodatkowe kategorie | `240\|\|238` | `240\|\|238` |

`category` zawiera ID kategorii głównej dla jednej witryny. W trybie multisite zawiera pary `domain:id`: użyj kluczy domen skonfigurowanych w sMultisite i istniejących identyfikatorów zasobów kategorii.

`categories` zawiera dodatkowe identyfikatory. Wszystkie podstawowe kategorie domen są wyłączone z tej listy. Edytor produktów wyłącza również swoje kategorie podstawowe z dodatkowego wyboru i aktualizuje wybór, gdy zmienia się kategoria podstawowa.

## Starsze pliki

Usunięto samodzielną kolumnę `parent`. Przed zaimportowaniem starego pliku przenieś poprzednią listę kategorii na `categories` i dotychczasowe ID kategorii głównej na `category`. Pole importu domeny specyficzne dla `category_<domain>` i dotychczasowego `parent_<domain>` pozostają obsługiwane.

Zarówno import strumieniowy, jak i import poprzez tabelę tymczasową zachowują zakresy domen i istniejące pozycje produktów w kategoriach.

- [Kategorie produktów](./products.md)
- [Poradnik administratora](./index.md)
