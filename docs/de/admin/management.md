---
id: management
title: Verwaltung
sidebar_position: 10
---

Nach der Installation des Moduls können Sie es sofort verwenden. Pfad zum Modul im Administrator-Panel **Verwaltung → Module → Commerce**.

Sie können auch den schnellen Zugriff auf das Modul über das Hauptmenü der Admin-Panel beheben. Dies kann auf der Registerkarte Konfiguration erfolgen (nur für die Administratorrolle verfügbar).

Wenn Sie in die Mitte des Store-Moduls wechseln, wird Ihnen eine Liste mit Tabs zur Verfügung gestellt.

Jede Registerkarte hat ihre eigene Funktionalität und Zugriffsebene. Lassen Sie uns jede Registerkarte im Detail betrachten.

## Produkte

Die Registerkarte Produkte zeigt eine komplette Liste der Produkte und Dienstleistungen, die von Ihrem Shop bereitgestellt werden. Die Liste wird in Form eines Bildes des Produktes, dessen Name, der wiederum ein Hyperlink zur Produktseite zum Frontend ist, sowie in Form von zusätzlichen Informationen und Produktmanagement-Schaltflächen dargestellt.

Die Seite enthält auch ein Produkt Suchformular und Filter für eine schnelle Suche nach dem gewünschten Artikel. Für eine einfache Verwaltung können Sie Produkte nach allen Bereichen der Präsentationstabelle sortieren, wie sowohl vorwärts als auch umgekehrt. Die Felder für die Produktpräsentationstabelle sind auf der Registerkarte Einstellungen anpassbar.

Wenn Ihr Shop mehr Produkte hat, als Sie auf der Seite angezeigt haben, werden andere Produkte automatisch auf eine andere Seite verschoben und die Pagination wird unten angezeigt. Beachten Sie, dass die Auswahl der virtuellen Produkte auf der Seite zur Produktliste des Backends die Anzeige der Anzahl der Frontend-Produkte nicht beeinflusst.

## Attribute

Die Registerkarte Attribute zeigt eine vollständige Liste der für die Anpassung Ihrer Produkte verfügbaren Attribute an. Die Liste wird in Form eines Titels und zusätzlicher Informationen, sowie Steuerknöpfe dargestellt.

Es gibt auch ein Attribut Suchformular auf der Seite. Zur einfachen Verwaltung können Sie Attribute nach allen Feldern der Präsentationstabelle sowohl vorwärts als auch rückwärts sortieren.

Wenn Ihr Shop mehr Attribute hat, als Sie auf der Seite anzeigen möchten, werden andere Attribute automatisch auf eine andere Seite verschoben und die Pagination wird unten angezeigt.



## Einstellungen

Auf der Registerkarte Einstellungen verwalten Sie alle Einstellungen Ihres Stores. Beachten Sie, dass diese Registerkarte nur für Benutzer mit der Administratorrolle der Website verfügbar ist.

In dieser Registerkarte können Sie steuern, wie der Store im Hauptmenü des Admin-Panels angezeigt wird, sowie andere Tabs im Store-Modul angezeigt werden. Und Sie haben auch eine on/off Option zusätzliche Funktionalität des Stores.

Sie können auch bestimmte Felder in einem Produkt oder einer Bestellung ausblenden oder anzeigen, sowie bestimmte Felder umbenennen, so dass der Storemanager eine klarere Vorstellung davon hat, welche Funktionalität ein bestimmtes Feld hat.

## Währungen

Die Registerkarte Währungen bietet Werkzeuge für die Verwaltung der Wechselkurse zwischen den Währungen in Ihrem Shop verwendet. Im Gegensatz zu anderen Registerkarten ist die Liste der verfügbaren Währungen nicht direkt hier konfiguriert, sondern auf dem Reiter Einstellungen registriert. Dies ermöglicht es Administratoren zu definieren, welche Währungen im Store zur Verfügung stehen, während sie ihre Wechselkurse flexibel verwalten.

Alle Wechselkurswerte werden in einer Konfigurationsdatei bei `core/custom/config/seiger/settings/sCommerceCurrencies.php` gespeichert. Die Daten werden in Form eines Arrays gespeichert, wodurch ein schneller Zugriff und eine einfache Änderung bei Bedarf gewährleistet werden. Dieser Ansatz ermöglicht es dem System, Konsistenz zu wahren und gleichzeitig die Integration mit anderen Modulen oder benutzerdefinierten Funktionalitäten zu vereinfachen.

Die Registerkarte ist so konzipiert, dass Administratoren die Wechselkurse im Vergleich zur Basiswährung des Stores leicht aktualisieren können. Dadurch wird sichergestellt, dass alle Preise, die Kunden angezeigt werden, genau und konsistent sind, auch wenn es sich um mehrere Währungen handelt. Während die Automatisierung von Wechselkurs-Updates in Zukunft integriert werden kann, priorisiert das aktuelle Design die manuelle Steuerung für Präzision und Zuverlässigkeit.

## Benutzerdefinierte Registerkarte

Sie haben die Möglichkeit, die Funktionen des administrativen Teils des sCommerce-Moduls mit Hilfe des `sCommerceManagerAddTabEvent`-Events zu erweitern. Verwenden Sie dazu Ihre eigene Plugin-Datei oder erstellen Sie eine neue (z.B. `core/custom/packages/main/plugins/SeigerPlugin.php`) und fügen Sie den folgenden Inhalt hinzu.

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

Als Ergebnis sollte ein Array mit zwei Schlüsseln **Handler** und **Ansicht** zurückgegeben werden. Der Schlüssel **Handler** muss einen Verweis auf die Handler-Datei für Ihre benutzerdefinierte Seite enthalten. Siehe die Beispielhandler-Datei.

Integrierte Ansichten akzeptieren GET. Alle Erweiterungsseiten und Schriftsätze erfordern POST mit `_token` im Request-Körper oder den `X-CSRF-TOKEN`-Header. Mit `sCommerce::tabRender()` öffnen Sie benutzerdefinierte Tabs. Überprüfen Sie die Berechtigungen im Handler und leiten Sie nach dem Speichern zu einer integrierten Ansicht um.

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

Der Schlüssel **Ansicht** muss die Wiedergabe Ihrer Seite enthalten. Dies ist ganz einfach zu erreichen, wenn Sie die `sCommerce::tabRender()`-Methode verwenden. Die folgenden Daten werden als Argumente übergeben, wie im Beispiel:

```php
'mypage', // The ID of the tab
'Main::seigerplugin.mypageTab', // The template for the tab
$params['dataInput'] ?? [], // The input data for the tab
'My Page', // The name of the tab
'fa fa-keyboard', // The icon for the tab
'The text that is displayed when hovering' // The help text for the tab
```
