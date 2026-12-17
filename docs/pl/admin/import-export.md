---
id: import-export
title: Import i eksport CSV
sidebar_position: 11
---

# Import i eksport CSV

Otwórz **Integracje → Import/eksport CSV**. Wyeksportuj aktualny plik jako szablon. Kolumny oddziel średnikiem, a elementy listy kategorii znakami `||`.

## Pola kategorii

| Pole | Jedna witryna | Wiele domen |
| --- | --- | --- |
| `category` — kategoria główna | `2` | `default:2\|\|shop:234` |
| `categories` — kategorie dodatkowe | `240\|\|238` | `240\|\|238` |

Dla jednej witryny `category` zawiera identyfikator kategorii głównej. W trybie wielu domen wpisz pary `domain:id`. Użyj kluczy domen z ustawień sMultisite i identyfikatorów istniejących zasobów kategorii.

`categories` zawiera identyfikatory kategorii dodatkowych. Lista pomija kategorie główne wszystkich domen. Edytor produktu również wyklucza je z dostępnych kategorii dodatkowych i aktualizuje wybór po zmianie kategorii głównej.

## Starsze pliki

Usunięto osobną kolumnę `parent`. Przed importem starszego pliku przenieś dotychczasową listę kategorii do `categories`, a identyfikator kategorii głównej do `category`. Import nadal obsługuje pola poszczególnych domen `category_<domain>` oraz starsze pola `parent_<domain>`.

Zarówno zwykły import, jak i import przez tabelę tymczasową zachowują powiązania z domenami i dotychczasowe pozycje produktów w kategoriach.

- [Kategorie produktów](./products.md)
- [Poradnik administratora](./index.md)
