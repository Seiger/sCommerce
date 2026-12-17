---
id: management
title: Zarządzanie
sidebar_position: 10
---

Od razu po instalacji moduł jest dostępny w menu **Panel administracyjny → Moduły → Commerce**.

Na karcie ustawień możesz przypiąć skrót do modułu w menu głównym panelu administracyjnego. Karta jest dostępna wyłącznie dla administratorów.

Po otwarciu modułu zobaczysz listę kart.

Każda karta ma własny zestaw funkcji i poziom dostępu.

## Produkty

Na karcie Produkty znajdziesz wszystkie produkty i usługi oferowane przez sklep. Każdy wiersz zawiera zdjęcie, nazwę z linkiem do strony produktu w sklepie, dodatkowe informacje i przyciski do zarządzania produktem.

Aby znaleźć produkt, użyj wyszukiwarki i filtrów. Produkty możesz sortować rosnąco i malejąco według każdej kolumny tabeli. Widoczne kolumny wybierzesz na karcie Ustawienia.

Jeśli produktów jest więcej, niż mieści się na jednej stronie, na dole listy pojawią się odnośniki do kolejnych stron. Liczba produktów na stronie w panelu administracyjnym nie wpływa na liczbę produktów wyświetlanych na stronie sklepu.

## Atrybuty

Na karcie Atrybuty znajdziesz wszystkie atrybuty, które możesz przypisać produktom. Każdy wiersz zawiera nazwę, dodatkowe informacje i przyciski do zarządzania atrybutem.

Możesz wyszukiwać atrybuty i sortować je rosnąco lub malejąco według każdej kolumny tabeli.

Jeśli atrybutów jest więcej, niż mieści się na jednej stronie, na dole listy pojawią się odnośniki do kolejnych stron.

## Ustawienia

Karta Ustawienia obejmuje wszystkie ustawienia sklepu. Dostęp do niej mają wyłącznie administratorzy witryny.

Tu określisz, jak sklep ma się wyświetlać w menu głównym panelu administracyjnego i które karty mają być widoczne w module. Możesz też włączać i wyłączać dodatkowe funkcje sklepu.

Niektóre pola produktu lub zamówienia możesz ukryć, wyświetlić lub zmienić ich nazwy, aby ułatwić pracownikom sklepu rozpoznanie ich przeznaczenia.

## Waluty

Na karcie Waluty zarządzasz kursami wymiany walut używanych w sklepie. Listę dostępnych walut administrator określa osobno na karcie Ustawienia.

System zapisuje kursy w postaci tablicy w pliku konfiguracyjnym `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Dzięki temu możesz łatwo odczytywać i modyfikować dane, a inne moduły i własne rozszerzenia mogą korzystać z tych samych wartości.

Administrator ręcznie aktualizuje kursy względem waluty bazowej sklepu. Pozwala to zachować spójność cen wyświetlanych klientom w różnych walutach. W przyszłości będzie można dodać automatyczną aktualizację kursów.

## Własna karta

Zdarzenie `sCommerceManagerAddTabEvent` pozwala dodać własną kartę w panelu administracyjnym sCommerce. Umieść poniższy kod w istniejącym pliku wtyczki lub utwórz nowy, np. `core/custom/packages/main/plugins/SeigerPlugin.php`.

```php
<?php

use Illuminate\Support\Facades\Event;
use Seiger\sCommerce\Facades\sCommerce;
...

Event::listen('evolution.sCommerceManagerAddTabEvent', function($params) {
    $result['handler'] = MODX_BASE_PATH . 'core/custom/packages/main/src/Controllers/SeigerPluginCommerceHandler.php';
    $result['view'] = '';

    switch ($params['currentTab'] ?? '') {
        case 'content' :
            $result['view'] = sCommerce::tabRender('mypage', 'Main::seigerplugin.mypageTab', $params['dataInput'] ?? [], 'Moja strona', 'fa fa-keyboard', 'Tekst wyświetlany po wskazaniu kursorem');
            break;
    }

    return $result;
});

...
```

Wtyczka powinna zwrócić tablicę z kluczami **handler** i **view**. Pod kluczem **handler** podaj ścieżkę do pliku obsługującego własną stronę. Poniżej znajdziesz przykład takiego pliku.

Wbudowane widoki otwierają się przez GET. Wszystkie strony rozszerzeń i operacje zapisu wymagają żądania POST z polem `_token` w treści żądania lub nagłówkiem `X-CSRF-TOKEN`. Do wyświetlania własnych kart użyj `sCommerce::tabRender()`. W kodzie obsługującym żądanie sprawdź uprawnienia użytkownika. Po zapisaniu przekieruj go do wbudowanego widoku.

```php
<?php

use Seiger\sCommerce\Facades\sCommerce;

switch (request()->input('get')) { // identyfikator bieżącej karty
    case 'mypage':
        $sCommerceExternalHandlerHandled = true;
        $tabs = ['products', 'attributes']; // karty wyświetlane razem z tą kartą

        ...

        $data['items'] = $items; // dane przekazywane do widoku
        break;
    case 'mypageSave': // jeśli dane trzeba zapisać
        ...

        $back = request()->input('back', '&get=products');
        return \Seiger\sCommerce\Services\ManagerUrl::redirect($back);
}
```

Pod kluczem **view** umieść wyrenderowany widok strony. Możesz go uzyskać za pomocą metody `sCommerce::tabRender()`, przekazując argumenty jak w poniższym przykładzie.

```php
'mypage', // Identyfikator karty
'Main::seigerplugin.mypageTab', // Szablon karty
$params['dataInput'] ?? [], // Dane wejściowe karty
'Moja strona', // Nazwa karty
'fa fa-keyboard', // Ikona karty
'Tekst wyświetlany po wskazaniu kursorem' // Tekst pomocy dla karty
```
