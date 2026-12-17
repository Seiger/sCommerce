---
id: management
title: Verwaltung
sidebar_position: 10
---

Direkt nach der Installation können Sie das Modul unter **Manager → Module → Commerce** öffnen.

Als Administrator können Sie auf der Registerkarte **Einstellungen** einen Schnellzugriff auf das Modul im Hauptmenü des Managers anheften. Nur die Administratorrolle hat Zugriff auf diese Einstellungen.

Beim Öffnen des Shopmoduls sehen Sie die verfügbaren Registerkarten.

Jede Registerkarte hat eigene Funktionen und Zugriffsrechte. Die folgenden Abschnitte beschreiben sie im Einzelnen.

## Produkte

Unter **Produkte** finden Sie alle Produkte und Dienstleistungen Ihres Shops. Zu jedem Produkt sehen Sie ein Bild, den Namen mit Link zur Produktseite im Shop, weitere Informationen und Schaltflächen zur Verwaltung.

Mit dem Suchformular und den Filtern finden Sie einzelne Produkte. Sie können die Liste nach jeder Spalte auf- oder absteigend sortieren. Welche Spalten erscheinen, legen Sie unter **Einstellungen** fest.

Übersteigt die Zahl der Produkte die gewählte Seitengröße, verteilt sCommerce die Liste auf mehrere Seiten. Die Seitennavigation erscheint unten. Die Anzahl der Produkte pro Seite im Manager hat keinen Einfluss auf die Anzahl im Shop.

## Attribute

Unter **Attribute** sehen Sie alle verfügbaren Produktattribute mit Namen, weiteren Informationen und Schaltflächen zur Verwaltung.

Über das Suchformular finden Sie einzelne Attribute. Sie können die Liste nach jeder Spalte auf- oder absteigend sortieren.

Übersteigt die Zahl der Attribute die gewählte Seitengröße, verteilt sCommerce die Liste auf mehrere Seiten und zeigt unten die Seitennavigation an.

## Einstellungen

Unter **Einstellungen** verwalten Sie alle Einstellungen des Shops. Nur Benutzer mit der Administratorrolle der Website haben Zugriff auf diese Registerkarte.

Hier legen Sie fest, wie der Shop im Hauptmenü des Managers erscheint und welche weiteren Registerkarten das Modul anzeigt. Außerdem können Sie zusätzliche Shopfunktionen ein- und ausschalten.

In Produkten und Bestellungen können Sie bestimmte Felder ein- oder ausblenden und einzelne Felder umbenennen, um ihren Zweck für die Mitarbeiter des Shops deutlicher zu machen.

## Währungen

Unter **Währungen** verwalten Sie die Wechselkurse zwischen den im Shop verwendeten Währungen. Welche Währungen zur Verfügung stehen, legen Administratoren separat unter **Einstellungen** fest.

Alle Wechselkurse stehen als Array in der Konfigurationsdatei `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Das erleichtert den Zugriff und die Aktualisierung. Andere Module und eigene Funktionen können so dieselben Werte verwenden.

Administratoren aktualisieren die Kurse gegenüber der Hauptwährung des Shops derzeit manuell. So können sie die Kurse genau festlegen und die Kundenpreise über mehrere Währungen hinweg einheitlich halten. Eine automatische Aktualisierung lässt sich künftig ergänzen.

## Benutzerdefinierte Registerkarte

Mit dem Ereignis `sCommerceManagerAddTabEvent` können Sie den Verwaltungsbereich von sCommerce erweitern. Ergänzen Sie den folgenden Code in Ihrer Plugin-Datei oder legen Sie eine neue Datei an, etwa `core/custom/packages/main/plugins/SeigerPlugin.php`.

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
            $result['view'] = sCommerce::tabRender('mypage', 'Main::seigerplugin.mypageTab', $params['dataInput'] ?? [], 'Meine Seite', 'fa fa-keyboard', 'Text beim Überfahren mit der Maus');
            break;
    }

    return $result;
});

...
```

Geben Sie ein Array mit den beiden Schlüsseln **handler** und **view** zurück. **handler** muss auf die Handler-Datei Ihrer eigenen Seite verweisen. Das folgende Beispiel zeigt eine solche Datei.

Integrierte Ansichten lassen sich per GET öffnen. Alle Seiten von Erweiterungen und alle Schreibvorgänge erfordern POST mit `_token` im Anfragekörper oder dem Header `X-CSRF-TOKEN`. Verwenden Sie für eigene Registerkarten `sCommerce::tabRender()`. Prüfen Sie die Benutzerrechte im Handler und leiten Sie nach dem Speichern zu einer integrierten Ansicht weiter.

```php
<?php

use Seiger\sCommerce\Facades\sCommerce;

switch (request()->input('get')) { // ID der aktuellen Registerkarte
    case 'mypage':
        $sCommerceExternalHandlerHandled = true;
        $tabs = ['products', 'attributes']; // Registerkarten, die zusammen mit dieser Registerkarte angezeigt werden

        ...

        $data['items'] = $items; // Daten für die Ansicht
        break;
    case 'mypageSave': // falls die Daten gespeichert werden sollen
        ...

        $back = request()->input('back', '&get=products');
        return \Seiger\sCommerce\Services\ManagerUrl::redirect($back);
}
```

Der Schlüssel **view** muss die Ansicht Ihrer Seite enthalten. Verwenden Sie dazu `sCommerce::tabRender()` mit den im Beispiel gezeigten Argumenten.

```php
'mypage', // ID der Registerkarte
'Main::seigerplugin.mypageTab', // Vorlage der Registerkarte
$params['dataInput'] ?? [], // Eingabedaten der Registerkarte
'Meine Seite', // Name der Registerkarte
'fa fa-keyboard', // Symbol der Registerkarte
'Text beim Überfahren mit der Maus' // Hilfetext der Registerkarte
```
