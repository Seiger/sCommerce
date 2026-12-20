---
id: admin
title: Poradnik administratora
sidebar_position: 3
---

# Zarządzanie sklepem

sCommerce udostępnia katalog produktów, koszyk, składanie i obsługę zamówień w Evolution CMS. Interfejs i zakładki zależą od konfiguracji oraz zainstalowanych integracji.

![Panel administracyjny](https://github.com/user-attachments/assets/a03e4564-c087-4839-887f-b9c6106e85b8)
![Lista zamówień](https://github.com/user-attachments/assets/16031ada-cd5d-4c38-abf4-66d6031c666d)
![Szczegóły zamówienia](../assets/order-details.png)

## Dostępne funkcje

- Koszyk, składanie zamówień, zakupy jednym kliknięciem, lista życzeń i ulubione produkty.
- Produkty proste i zgrupowane, atrybuty, przedziały cenowe, galerie, opinie i oceny.
- Kategoria główna i kategorie dodatkowe, pozycje produktów w kategoriach, filtrowanie i sortowanie.
- Statusy zamówień, operacje zbiorcze, eksport, ewidencja płatności, zmiana waluty i powtarzanie zamówień.
- Gotówka i przelew bankowy, dostawa kurierska i odbiór osobisty. Rozszerzenia pozwalają dodać innych dostawców.
- Import i eksport produktów w formacie CSV wraz z tłumaczeniami, polami SEO, galeriami, atrybutami i kategoriami z różnych domen.
- Kanały XML Google Merchant, zadania w tle i obsługa pamięci podręcznej katalogu przez sTask.
- Statystyki w panelu oraz dane historyczne o produktach i opiniach.
- Obsługa wielu walut i ręczne wprowadzanie kursów z częścią ułamkową. Opcjonalna integracja z sPricing pozwala ustalać ceny zależnie od kontekstu.

## Kategoria główna i kategorie dodatkowe

Pole Kategoria określa kategorię główną. Pole Dodatkowe kategorie zawiera tylko pozostałe przypisania. Nie można ponownie wybrać w nim kategorii głównej. Zmiana kategorii głównej od razu aktualizuje to pole. W trybie wielu witryn każda domena ma własną kategorię główną.

W zakładce językowej wpisz nazwę produktu. Uzupełnij SKU, alias, dostępność, cenę i walutę. Wybierz kategorię główną oraz opcjonalne kategorie dodatkowe. Dodaj zdjęcia przez sGallery, opublikuj produkt i sprawdź jego stronę w sklepie.

## Kursy walutowe

W ustawieniach wybierz dostępne waluty i walutę główną. Karta Waluty pojawi się po włączeniu co najmniej dwóch walut. Kierunek A → B ma własny przelicznik, np. 50.55 lub 0.012345. Kurs odwrotny ustaw osobno. System nie pobiera kursów automatycznie. Zapisuje je w `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Dla brakującej pary stosuje kurs 1. Jawne wpisanie zera nie gwarantuje przeliczenia 1:1. Precyzję wyświetlania cen ustawia się niezależnie od dokładności kursu.

## Import i eksport CSV

Wybierz Integracje → Import/eksport CSV i wyeksportuj aktualny plik jako szablon. Kolumny oddziel średnikiem, a elementy listy kategorii znakami ||. Dla jednej witryny kolumna Kategoria (category) zawiera identyfikator kategorii głównej. Dla wielu domen wpisz w niej pary domain:id, np. default:2||shop:234. W obu przypadkach w kolumnie Kategorie dodatkowe (categories) podaj pozostałe identyfikatory z pominięciem kategorii głównych wszystkich domen. Import nadal obsługuje `parent_<domain>`. Osobną kolumnę parent usunięto. Zarówno zwykły import, jak i import przez tabelę tymczasową zachowują powiązania z domenami i pozycje produktów w kategoriach. W starszych plikach przenieś listę kategorii do categories, a identyfikator kategorii głównej do category.

## Poradniki

- [Zarządzanie sklepem](./management.md)
- [Edycja zamówienia, zmiana waluty i tworzenie kopii](../user-guide.md)
- [Kategoria główna i kategorie dodatkowe](./products.md)
- [Import i eksport CSV](./import-export.md)
- [Kursy walutowe](../developers/currencies.md)
- [Płatności](../developers/payments/methods.md)

Przewodnik po integracji API opisuje sApi i osobny pakiet sCommerce API. Obsługę autoryzacji i profilu klienta, zewnętrznych bramek płatniczych oraz usług dostawy dodaj w projekcie lub za pomocą pakietów integracyjnych.
