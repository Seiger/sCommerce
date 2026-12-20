---
id: intro
title: O sCommerce
slug: /
sidebar_position: 1
---

# sCommerce dla Evolution CMS

sCommerce udostępnia katalog produktów, koszyk, składanie i obsługę zamówień w Evolution CMS. Interfejs i zakładki zależą od konfiguracji oraz zainstalowanych integracji.

## Zrzuty ekranu

![Panel administracyjny](https://github.com/user-attachments/assets/a03e4564-c087-4839-887f-b9c6106e85b8)
![Lista zamówień](https://github.com/user-attachments/assets/16031ada-cd5d-4c38-abf4-66d6031c666d)
![Szczegóły zamówienia](./assets/order-details.png)
![Lista produktów](https://github.com/user-attachments/assets/8dd1127c-5055-4795-954c-95eb75eadf31)
![Produkty według kategorii](https://github.com/user-attachments/assets/c6d9a6e3-aad4-4efd-b775-0ee626a4714c)
![Ustawienia sCommerce](https://github.com/user-attachments/assets/3c2283bf-a2b8-4af1-a01b-97e88b0ecc21)

## Aktualne możliwości

- Koszyk, składanie zamówień, zakupy jednym kliknięciem, lista życzeń i ulubione produkty.
- Produkty proste i zgrupowane, atrybuty, przedziały cenowe, galerie, opinie i oceny.
- Kategoria główna i kategorie dodatkowe, pozycje produktów w kategoriach, filtrowanie i sortowanie.
- Statusy zamówień, operacje zbiorcze, eksport, ewidencja płatności, zmiana waluty i powtarzanie zamówień.
- Gotówka i przelew bankowy, dostawa kurierska i odbiór osobisty. Rozszerzenia pozwalają dodać innych dostawców.
- Import i eksport produktów w formacie CSV wraz z tłumaczeniami, polami SEO, galeriami, atrybutami i kategoriami z różnych domen.
- Kanały XML Google Merchant, zadania w tle i obsługa pamięci podręcznej katalogu przez sTask.
- Statystyki w panelu oraz dane historyczne o produktach i opiniach.
- Obsługa wielu walut i ręczne wprowadzanie kursów z częścią ułamkową. Opcjonalna integracja z sPricing pozwala ustalać ceny zależnie od kontekstu.

## Integracje

- [sLang](https://github.com/Seiger/sLang)
- [sGallery](https://github.com/Seiger/sGallery)
- [sMultisite](https://github.com/Seiger/sMultisite)
- [sApi](https://github.com/Seiger/sApi)
- [sTask](https://github.com/Seiger/sTask)
- [sSeo](https://github.com/Seiger/sSeo)
- sPricing

Przewodnik po integracji API opisuje sApi i osobny pakiet sCommerce API. Obsługę autoryzacji i profilu klienta, zewnętrznych bramek płatniczych oraz usług dostawy dodaj w projekcie lub za pomocą pakietów integracyjnych.

## Wymagania

- PHP **8.4+**
- Evolution CMS **3.5.8+**
- Composer
- sGallery, sTask (zależności instalowane przez Composer)

## Instalacja

Uruchom polecenia w projekcie z zainstalowanym Evolution CMS. Zanim nadpiszesz lokalne zmiany, sprawdź opublikowane pliki. Używaj `--force` tylko w razie potrzeby.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Poradniki

- [Pierwsze kroki](./getting-started.md)
- [Poradnik administratora](./admin/index.md)
- [Edycja zamówienia, zmiana waluty i tworzenie kopii](./user-guide.md)
- [Przewodnik dla programistów](./developers/index.md)
- [Zdarzenia walidacji przy składaniu zamówienia](developers/events.md#scommercecheckoutvalidationrules)
- [API / sApi](./developers/api.md)
- [Import i eksport CSV](./admin/import-export.md)
- [Zapisywanie masy i wymiarów produktu w atrybutach](./attributes/physical-properties.md)

Licencja: GPL-3.0-or-later. Rozwój i utrzymanie: [Seiger IT](https://seigerit.com/).
