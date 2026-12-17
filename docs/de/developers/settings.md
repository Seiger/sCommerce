---
id: settings
title: Einstellungen
sidebar_position: 7
---

## Katalogwurzel

`sCommerce::config('basic.catalog_root')`

Die Katalogwurzel wird von `basic.catalog_root` in `core/custom/config/seiger/settings/sCommerce.php` gelesen. Die Einstellungen des Speichern-Managers schreiben den alten `scom_catalog_root`-Schlüssel nicht in `system_settings`.

### Den Katalog-Root setzen

Geben Sie in **Commerce → Einstellungen** die ID einer aktiven Kategorie in **Katalogwurzel** ein und speichern Sie. Zuweisen Sie Produkte zu dieser Kategorie oder ihren Nachkommen. Das Ändern der Wurzel kann ändern, welche Produkte auf der Website erscheinen.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$products = sCommerce::getCategoryProducts(24, $catalogRoot);
```

## Einstellungen im Manager speichern

`sCommerceController::updateFileConfigs()` und `updateCurrenciesConfigs()` behalten das bestehende PHP-Array-Konfigurationsformat in `core/custom/config/seiger/settings/sCommerce.php` und `sCommerceCurrencies.php`. Werte können verschachtelte Arrays, Strings, Booleans, Integers, Finite Floats oder null sein; Objekte, Ressourcen und Nesting tiefer als 32 Levels werden abgelehnt. Benutzerdefinierte Tasten in unterstützten Einstellungen Abschnitte bleiben wörtliche Daten. Unbezogene Request-Abschnitte werden ignoriert, und eine Request ohne anerkannte Einstellungen ersetzt die Datei nicht.

Jeder Speicher schreibt eine komplette temporäre Datei in das Einstellungsverzeichnis und benennt sie dann über das Ziel. Ein fehlgeschlagenes Schreiben oder Ersetzen wirft eine Ausnahme auf und behält die vorherige Datei. Der Benutzer PHP benötigt die Berechtigung, Dateien in diesem Verzeichnis zu erstellen und umzubenennen. Auf POSIX-Dateisystemen verwenden neue Dateien den Modus `0640`; bestehende strengere Lese-/Schreibberechtigungen werden beibehalten. Symlink-Ziele werden abgelehnt.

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
