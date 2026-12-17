---
id: intro
title: sCommerce
slug: /
sidebar_position: 1
---

# sCommerce dla Evolution CMS

sCommerce udostępnia katalog produktów, koszyk, składanie i obsługę zamówień w Evolution CMS. Interfejs i zakładki zależą od konfiguracji oraz zainstalowanych integracji.

## Zrzuty ekranu

![Panel administracyjny](https://github.com/user-attachments/assets/a03e4564-c087-4839-887f-b9c6106e85b8)
![Lista zamówień](https://github.com/user-attachments/assets/16031ada-cd5d-4c38-abf4-66d6031c666d)
![Lista produktów](https://github.com/user-attachments/assets/8dd1127c-5055-4795-954c-95eb75eadf31)
![Produkty według kategorii](https://github.com/user-attachments/assets/c6d9a6e3-aad4-4efd-b775-0ee626a4714c)
![Ustawienia sCommerce](https://github.com/user-attachments/assets/3c2283bf-a2b8-4af1-a01b-97e88b0ecc21)

## Aktualne możliwości

- Koszyk, składanie zamówień, zakupy jednym kliknięciem, lista życzeń i ulubione produkty.
- Produkty proste i grupowane; atrybuty, zakresy cen, galerie, opinie i oceny.
- Kategorie główne i dodatkowe, pozycje produktów, filtrowanie i sortowanie.
- Zamówienia, statusy, działania zbiorcze, eksport, ponawianie i ewidencja płatności.
- Gotówka i przelew bankowy, dostawa kurierska i odbiór osobisty. Rozszerzenia pozwalają dodać innych dostawców.
- Import/eksport CSV z tłumaczeniami, polami SEO, galeriami, atrybutami i kategoriami wielu domen.
- Kanały XML Google Merchant; zadania w tle i pamięć podręczna przez sTask.
- Statystyki panelu i historyczne metryki produktów oraz opinii.
- Wiele walut, ręczne kursy ułamkowe i opcjonalne ceny kontekstowe przez sPricing.

## Integracje

- [sLang](https://github.com/Seiger/sLang)
- [sGallery](https://github.com/Seiger/sGallery)
- [sMultisite](https://github.com/Seiger/sMultisite)
- [sApi](https://github.com/Seiger/sApi)
- [sTask](https://github.com/Seiger/sTask)
- [sSeo](https://github.com/Seiger/sSeo)
- sPricing

Integrację sApi i osobny pakiet sCommerce API opisuje przewodnik API. Logowanie, profil klienta oraz zewnętrzne płatności i dostawy zapewnia projekt lub rozszerzenia.

## Wymagania

- PHP **8.4+**
- Evolution CMS **3.5.8+**
- Composer
- sGallery, sTask (zależności instalowane przez Composer)

## Instalacja

Uruchom polecenia w katalogu głównym zainstalowanego projektu Evolution CMS. Przed nadpisaniem zmian w projekcie przejrzyj publikowane pliki. Używaj `--force` dopiero po weryfikacji.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Poradniki

- [Pierwsze kroki](./getting-started.md)
- [Poradnik administratora](./admin/index.md)
- [Przewodnik dla programistów](./developers/index.md)
- [Zdarzenia walidacyjne](developers/events.md#scommercecheckoutvalidationrules)
- [API / sApi](./developers/api.md)
- [Import i eksport CSV](./admin/import-export.md)
- [Masa i wymiary produktu](./attributes/physical-properties.md)

Licencja: GPL-3.0-or-later. Rozwój i utrzymanie: [Seiger IT](https://seigerit.com/).
