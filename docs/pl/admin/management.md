---
id: management
title: Zarządzanie
sidebar_position: 10
---

Po zainstalowaniu modułu, można go użyć natychmiast. Ścieżka do modułu w panelu administratora **Panel administracyjny → Moduły → Commerce**.

Możesz również naprawić szybki dostęp do modułu poprzez główne menu panelu administracyjnego. Można to zrobić na karcie konfiguracji (dostępnej tylko dla funkcji administratora).

Podczas przechodzenia na środek modułu sklepu, do Twojej uwagi zostanie przedstawiona lista tabulacji.

Każda karta ma swoją własną funkcjonalność i poziom dostępu. Rozważmy każdą kartę bardziej szczegółowo.

## Produkty

Karta Produkty wyświetla pełną listę produktów i usług świadczonych przez sklep. Lista jest prezentowana w formie obrazu produktu, jego nazwy, która z kolei jest hiperłączem do strony produktu do frontendu, jak również dodatkowych informacji i przycisków zarządzania produktem.

Strona zawiera również formularz wyszukiwania produktów i filtry do szybkiego wyszukiwania wymaganego elementu. Dla ułatwienia zarządzania, można sortować produkty we wszystkich polach tabeli prezentacji, jak w przód i wstecz. Pola tabeli prezentacji produktu są konfigurowalne w zakładce Ustawienia.

Jeśli Twój sklep ma więcej produktów niż wybrałeś do wyświetlania na stronie, inne produkty automatycznie przeniosą się na inną stronę, a paginacja pojawi się na dole. Należy pamiętać, że wybór wirtualnych produktów na stronie listy produktów nie wpływa na wyświetlanie liczby produktów frontend.

## Atrybuty

Karta Atrybuty wyświetla pełną listę atrybutów dostępnych do dostosowywania Twoich produktów. Lista jest prezentowana w formie tytułu i dodatkowych informacji, jak również przycisków sterujących.

Na stronie znajduje się również formularz wyszukiwania atrybutów. Dla ułatwienia zarządzania, można sortować atrybuty we wszystkich polach tabeli prezentacji zarówno do przodu jak i do tyłu.

Jeśli Twój sklep posiada więcej atrybutów niż chcesz wyświetlić na stronie, inne atrybuty automatycznie przeniosą się do innej strony i paginacja pojawi się na dole.



## Ustawienia

W zakładce Ustawienia zarządzasz wszystkimi ustawieniami swojego sklepu. Należy pamiętać, że ta zakładka jest dostępna tylko dla użytkowników z funkcją administratora witryny.

W tej zakładce możesz kontrolować, jak sklep jest wyświetlany w głównym menu panelu administracyjnego, a także w innych kartach wyświetlanych w module sklepu. I masz również opcję włączania/wyłączania dodatkowej funkcjonalności sklepu.

Można również ukryć lub pokazać niektóre pola w produkcie lub zamówieniu, a także zmienić nazwy niektórych pól, tak aby menedżer sklepu miał jaśniejsze pojęcie, jaką funkcjonalność ma dane pole.

## Waluty

Zakładka Waluty zawiera narzędzia do zarządzania kursami walutowymi pomiędzy walutami używanymi w Twoim sklepie. W przeciwieństwie do innych kart, lista dostępnych walut nie jest konfigurowana bezpośrednio tutaj, ale jest zarejestrowana w zakładce Ustawienia. Pozwala to administratorom określić, które waluty są dostępne do wykorzystania w sklepie przy zachowaniu elastyczności w zarządzaniu kursami walutowymi.

Wszystkie wartości kursu walutowego są przechowywane w pliku konfiguracyjnym znajdującym się na `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Dane są zapisywane w formie tablicy, zapewniając szybki dostęp i łatwą modyfikację w razie potrzeby. Takie podejście pozwala systemowi na utrzymanie spójności przy jednoczesnym uproszczeniu integracji z innymi modułami lub funkcjami niestandardowymi.

Zakładka jest zaprojektowana tak, aby ułatwić administratorom łatwe aktualizowanie kursów wymiany w stosunku do podstawowej waluty sklepu. Zapewnia to, że wszystkie ceny wyświetlane klientom są dokładne i spójne, nawet jeśli mają do czynienia z wieloma walutami. Podczas gdy automatyzacja aktualizacji kursów walutowych może być w przyszłości zintegrowana, obecny projekt stawia na pierwszym miejscu manualną kontrolę precyzji i niezawodności.

## Własna karta

Masz możliwość rozszerzenia możliwości części administracyjnej modułu sCommerce za pomocą zdarzenia `sCommerceManagerAddTabEvent`. Aby to zrobić, należy użyć własnego pliku wtyczki lub utworzyć nowy (np. `core/custom/packages/main/plugins/SeigerPlugin.php`) i dodać następującą zawartość.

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
            $result['view'] = sCommerce::tabRender('mypage', 'Main::seigerplugin.mypageTab', $params['dataInput'] ?? [], 'My Page', 'fa fa-keyboard', 'The text that is displayed when hovering');
            break;
    }

    return $result;
});

...
```

W rezultacie należy zwrócić tablicę z dwoma klawiszami **opiekun** i **widok**. Klawisz **opiekun** musi zawierać odniesienie do pliku handlera dla Twojej własnej strony. Zobacz przykładowy plik obsługi.

Wbudowane widoki akceptują GET. Wszystkie strony rozszerzenia i zapiski wymagają POST z `_token` w korpusie żądania lub nagłówku `X-CSRF-TOKEN`. Użyj `sCommerce::tabRender()`, aby otworzyć własne karty. Sprawdź prawa dostępu w interfejsie i przekieruj do wbudowanego widoku po zapisaniu.

```php
<?php

use Seiger\sCommerce\Facades\sCommerce;

switch (request()->input('get')) { // current tab id
    case 'mypage':
        $sCommerceExternalHandlerHandled = true;
        $tabs = ['products', 'attributes']; // tabs that should be displayed when this tab is shown

        ...

        $data['items'] = $items; // data to be passed to the view
        break;
    case 'mypageSave': // if the data needs to be saved
        ...

        $back = request()->input('back', '&get=products');
        return \Seiger\sCommerce\Services\ManagerUrl::redirect($back);
}
```

Klawisz **widok** musi zawierać renderowanie strony. Jest to dość łatwe do osiągnięcia przy użyciu metody `sCommerce::tabRender()`. Następujące dane są przekazywane jako argumenty, jak w przykładzie:

```php
'mypage', // The ID of the tab
'Main::seigerplugin.mypageTab', // The template for the tab
$params['dataInput'] ?? [], // The input data for the tab
'My Page', // The name of the tab
'fa fa-keyboard', // The icon for the tab
'The text that is displayed when hovering' // The help text for the tab
```
