---
id: settings
title: Einstellungen
sidebar_position: 7
---

## Katalogwurzel

`sCommerce::config('basic.catalog_root')`

Diese Einstellung enthält die ID der Seite, die als Stammkategorie des sCommerce-Produktkatalogs dient. sCommerce liest den Wert aus `basic.catalog_root` in `core/custom/config/seiger/settings/sCommerce.php`. Beim Speichern der Einstellungen im Manager wird der veraltete Schlüssel `scom_catalog_root` nicht mehr in `system_settings` geschrieben.

### Den Katalog-Root setzen

Geben Sie unter **Commerce → Einstellungen** im Feld **Katalogwurzel** die ID einer aktiven Kategorie ein und speichern Sie die Änderung. Ordnen Sie Produkte dieser Kategorie oder ihren Unterkategorien zu. Eine Änderung der Katalogwurzel kann beeinflussen, welche Produkte auf der Website erscheinen.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$products = sCommerce::getCategoryProducts(24, $catalogRoot);
```

## Einstellungen im Manager speichern

`sCommerceController::updateFileConfigs()` und `updateCurrenciesConfigs()` speichern PHP-Arrays in `core/custom/config/seiger/settings/sCommerce.php` und `sCommerceCurrencies.php`. Zulässig sind verschachtelte Arrays, Zeichenfolgen, boolesche Werte, Ganzzahlen, endliche Gleitkommazahlen und null. Objekte, Ressourcen und mehr als 32 Verschachtelungsebenen werden abgelehnt. Eigene Schlüssel in unterstützten Abschnitten werden als Daten behandelt. Andere Abschnitte der Anfrage werden ignoriert. Eine Anfrage ohne erkannte Einstellungen ersetzt die Datei nicht.

Beim Speichern wird zunächst der gesamte Inhalt in eine temporäre Datei im Einstellungsverzeichnis geschrieben. Anschließend wird diese in die Zieldatei umbenannt. Schlägt das Schreiben oder Ersetzen fehl, wird eine Ausnahme ausgelöst und die bisherige Datei bleibt erhalten. Der PHP-Benutzer benötigt Rechte zum Anlegen und Umbenennen von Dateien in diesem Verzeichnis. Auf POSIX-Dateisystemen erhalten neue Dateien die Rechte `0640`. Bestehende strengere Lese- und Schreibrechte bleiben erhalten. Symbolische Links als Ziel werden abgelehnt.

### Einstellungen lesen

```php
$basicConfig = sCommerce::config('basic');
$catalogRoot = sCommerce::config('basic.catalog_root');
$friendlyUrlSuffix = sCommerce::config('basic.friendlyUrlSuffix');
```

### Beispielkonfiguration

```php
return [
    'basic' => [
        'catalog_root' => 10,
        'friendlyUrlSuffix' => '.html',
    ],
];
```
