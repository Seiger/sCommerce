---
id: admin
title: Poradnik administratora
sidebar_position: 3
---

# Poradnik administratora

sCommerce udostępnia katalog produktów, koszyk, składanie i obsługę zamówień w Evolution CMS. Interfejs i zakładki zależą od konfiguracji oraz zainstalowanych integracji.

![Panel administracyjny](https://github.com/user-attachments/assets/a03e4564-c087-4839-887f-b9c6106e85b8)
![Lista zamówień](https://github.com/user-attachments/assets/16031ada-cd5d-4c38-abf4-66d6031c666d)

## Dostępne funkcje

- Koszyk, składanie zamówień, zakupy jednym kliknięciem, lista życzeń i ulubione produkty.
- Produkty proste i grupowane; atrybuty, zakresy cen, galerie, opinie i oceny.
- Kategorie główne i dodatkowe, pozycje produktów, filtrowanie i sortowanie.
- Zamówienia, statusy, działania zbiorcze, eksport, ponawianie i ewidencja płatności.
- Gotówka i przelew bankowy, dostawa kurierska i odbiór osobisty. Rozszerzenia pozwalają dodać innych dostawców.
- Import/eksport CSV z tłumaczeniami, polami SEO, galeriami, atrybutami i kategoriami wielu domen.
- Kanały XML Google Merchant; zadania w tle i pamięć podręczna przez sTask.
- Statystyki panelu i historyczne metryki produktów oraz opinii.
- Wiele walut, ręczne kursy ułamkowe i opcjonalne ceny kontekstowe przez sPricing.

## Podstawowe i dodatkowe kategorie

Pole Kategoria określa kategorię główną. Pole Dodatkowe kategorie zawiera tylko pozostałe przypisania. Nie można ponownie wybrać w nim kategorii głównej. Zmiana kategorii głównej od razu aktualizuje to pole. W trybie wielu witryn każda domena ma własną kategorię główną.

W zakładce językowej wpisz nazwę produktu. Uzupełnij SKU, alias, dostępność, cenę i walutę. Wybierz kategorię główną oraz opcjonalne kategorie dodatkowe. Dodaj zdjęcia przez sGallery, opublikuj produkt i sprawdź jego stronę w sklepie.

## Kursy walutowe

W ustawieniach wybierz dostępne waluty i walutę główną. Karta Waluty pojawi się po włączeniu co najmniej dwóch walut. Kierunek A → B ma własny przelicznik, np. 50.55 lub 0.012345. Kurs odwrotny ustaw osobno. System nie pobiera kursów automatycznie. Zapisuje je w `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Dla brakującej pary stosuje kurs 1. Jawne wpisanie zera nie gwarantuje przeliczenia 1:1. Precyzję wyświetlania cen ustawia się niezależnie od dokładności kursu.

## Import i eksport CSV

W sekcji Integracje → Import/eksport CSV wyeksportuj aktualny plik jako wzór. Średnik oddziela kolumny, a || elementy listy kategorii. Dla jednej witryny category zawiera ID kategorii głównej. W categories podaj pozostałe ID bez kategorii głównych wszystkich domen. Dla wielu domen w category stosuj format domain:id, np. default:2||shop:234. Import nadal obsługuje `parent_<domain>`. Osobną kolumnę parent usunięto. Zarówno import strumieniowy, jak i import przez tabelę tymczasową zachowują przypisania do domen i pozycje kategorii. W starych plikach przenieś listę kategorii do categories, a ID kategorii głównej do category.

## Poradniki

- [Poradnik administratora](./management.md)
- [Podstawowe i dodatkowe kategorie](./products.md)
- [Import i eksport CSV](./import-export.md)
- [Kursy walutowe](../developers/currencies.md)
- [Płatność](../developers/payments/methods.md)

Integrację sApi i osobny pakiet sCommerce API opisuje przewodnik API. Logowanie, profil klienta oraz zewnętrzne płatności i dostawy zapewnia projekt lub rozszerzenia.
