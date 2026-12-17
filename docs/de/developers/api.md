---
id: api
title: API Integration
sidebar_position: 7
---

## Paket sCommerce API

sCommerce registriert nicht mehr `sApi`-Routenanbieter selbst. Die Endpunkte für den Datenaustausch für Kategorien, Produkte, Bestellungen, Zahlungen, Status und Wechselkurse werden im separaten `seiger/scommerce-api`-Paket bereitgestellt.

Installieren Sie `seiger/sapi` und `seiger/scommerce-api` in das Projekt, wenn die API-Integration erforderlich ist. Das `scommerce-api`-Paket besitzt die `extra.sapi.route_providers`-Metadaten, so dass es `/api/v1/*`-Endpunkte freilegen kann, ohne mit dem Storefront-Paket zu kollidieren.

## CSRF bei Storefront-Anfragen

POST-Anfragen an `scommerce/add-to-cart`, `remove-from-cart`, `set-order-data`,
`process-order`, `pay-order/{method?}`, `quick-order`, `wishlist`, `vat-display`
und `container-exchange` benötigen das aktuelle CSRF-Token der Evo-Sitzung.
Das gilt für Gäste und angemeldete Kunden, mit und ohne URL-Suffix.
Die getrennten Integrationsrouten `/api/v1/*` behalten ihre eigene Authentifizierung.

Senden Sie `csrf_token()` als `_token` im Formular-/JSON-Body oder im Header
`X-CSRF-TOKEN`, zusammen mit dem Sitzungscookie. Ein Token im Body hat Vorrang.
Query-Parameter, ein Cookie nur mit einem Token und `X-Requested-With` genügen nicht.
Fehlende oder ungültige Token führen vor dem Handler zu JSON mit HTTP `403`,
`success: false` und `error_code: csrf_token_mismatch`. Nach einem Tokenwechsel
die Seite neu laden; abgelehnte Vorgänge nicht automatisch wiederholen.

```blade
<meta name="csrf-token" content="{{ csrf_token() }}">
<form method="post" action="{{ route('sCommerce.processOrder') }}">
    @csrf
    <button type="submit">Bestellung abschicken</button>
</form>
```

```javascript
fetch('/scommerce/set-order-data', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({email: 'customer@example.com'})
});
```

Die Warenkorbskripte und `callApi()` verwenden das Meta-Token oder das im
Blade-Template gerenderte Token. HTML und Skripte mit Token pro Sitzung rendern
und vom gemeinsamen Seiten-/CDN-Cache ausschließen. Eigene Checkout-Formulare
und Skripte müssen das Token ebenfalls senden. `payment-callback/*` verwendet
diese Browser-Middleware nicht; die Zahlungsmethode authentifiziert den Callback.

### Sprache der Shop-Anfragen

Mit **sLang** kommt die Sprache aus dem URL-Präfix (`/en/...`), aber die `scommerce/*`-Routen haben kein Präfix. Diese Routen nehmen daher die Sprache der Seite, die die Anfrage gesendet hat: zuerst aus dem `X-sCommerce-Locale`-Header, ansonsten aus dem Sprachpräfix eines gleichen Hosts `Referer`. Der Wert muss eine der Frontend-Sprachen von sLang sein; alles andere wird ignoriert und die Standardsprache wird verwendet. Die Bestellung `lang`, Produkttitel in Warenkorb Antworten und generierte Links folgen dann dieser Sprache.

Browser senden standardmäßig einen gleich-Ursprung `Referer` mit dem Pfad. Wenn Ihre Seite einen `Referrer-Policy` setzt, der den Pfad entfernt (`no-referrer`, `origin`, `strict-origin`), senden Sie den Header aus benutzerdefinierten Skripten, die von Blade gerendert werden:

```blade
<script>
    const headers = {'X-sCommerce-Locale': @json(evo()->getLocale())};
</script>
```

Ohne sLang wird der Header ignoriert.

## CSV-Uploads

CSV-Import benötigt sTask 2.3.3 oder neuer. Neue CSV-Dateien liegen in `storage/uploads`.
`storage/stask/uploads` ist für Uploads deprecated, bleibt aber für ausdrücklich
registrierte Altdateien erlaubt. Andere Worker wechseln unabhängig davon.
Übergeben Sie die `upload_id` der Upload-Antwort an die Aktion `import`.
Sie gehört dem angemeldeten Manager, Worker und genau einer Aufgabe. Pfade und
`filename` autorisieren keinen Import. Start und Upload erfordern Manager-Anmeldung
und `stask`-Berechtigung. Nicht registrierte Altdateien erneut hochladen oder mit
vertrauenswürdigem Servercode über `TaskUploadStorage::register()` übernehmen.

```php
$task = $worker->createTask('import', ['upload_id' => $uploadResponse['upload_id']]);
```

Upload-Nachweise gelten sieben Tage. Nur reguläre CSV-Dateien aus den beiden
Verzeichnissen sind erlaubt. Symlinks und veränderte Inhalte werden abgelehnt.
Der Worker liest den geprüften offenen Stream. Beide Pakete gemeinsam aktualisieren.

sTask akzeptiert Uploads bis 100 MiB. Dateien über 50 MiB oder mit mehr als
1.000.000 Datensätzen vor dem Import in sCommerce aufteilen. Zeilenumbrüche
in Anführungszeichen zählen zum selben Datensatz. Die Optionen werden vor dem
Einreihen und erneut beim Start geprüft.

Aktualisieren Sie sTask und sCommerce gemeinsam. Wiederholen Sie die Kopfzeile in jeder Datei. Sie zählt nicht zum Datensatzlimit.

- Beide Aktionen erlauben für `delimiter` ein druckbares ASCII-Zeichen oder einen
  Tabulator (Standard `;`), für `enclosure` ein sichtbares ASCII-Zeichen (Standard `"`)
  und für `escape` einen Backslash (Standard) oder eine leere Zeichenfolge.
  Die Zeichen müssen unterschiedlich sein.
- Für `import` die `upload_id` angeben. `batch_size` ist eine ganze Zahl von
  1 bis 1000 (Standard 100). `use_temp_table` deaktiviert lassen.
- Für `export` ist `add_bom` standardmäßig aktiv. Boolesche Optionen akzeptieren
  `true`, `false`, `1`, `0` oder die entsprechenden Zeichenfolgen.

## Anpassungen im Projekt

Projektspezifische Endpunkte können noch über `core/custom/composer.json` unter `extra.sapi.route_providers` registriert werden. sApi Entdeckung gibt benutzerdefinierten Deskriptoren Priorität gegenüber Hersteller Deskriptoren für den gleichen `{version}/{endpoint}` Schlüssel.

## Erneute Zahlung für eine gespeicherte Bestellung

`POST /scommerce/pay-order/{method?}` erfordert ein CSRF-Token der Sitzung und den nicht erratbaren Bestellschlüssel `order`. Die numerische ID reicht nicht aus. Bei `user_id > 0` muss der Eigentümer im Shop angemeldet sein. Gäste benötigen den Schlüssel. Bei fehlenden, gelöschten, mehrdeutigen oder fremden Bestellungen antwortet der Server vor dem Zahlungsaufruf mit `404`.

Die konfigurierte Instanz aus `payment_info.method` ist maßgeblich. Abweichungen in der URL oder in `payment_method` ergeben `409`. Der Server erstellt `order`, `payment`, `payment_method` und `checkout_context` aus der gespeicherten Bestellung. Der Client kann `cost`, `products`, `currency`, Eigentümer, Kundendaten, `payment_info`, `payment_request` und Testmodus nicht überschreiben. `processPayment()` erhält keine beliebigen Anfragefelder.

Eingegangene, erstattete, strittige und noch zu prüfende Zahlungen lösen keinen neuen Einzug aus. Bei erhaltenen oder reservierten Beträgen ist eine erneute Vollzahlung gesperrt. Nur `InstallmentPaymentMethodInterface` unterstützt den offenen Saldo oder die fällige Rate. Alte Teilzahlungen und Autorisierungen mit unbekanntem Betrag erfordern einen Abgleich. Ohne fälligen Betrag antwortet der Server mit `409`, bei einem nicht unterstützten Zahlungsplan mit `422`. Fehlercodes wie `503` bleiben erhalten. Fehlerantworten enthalten keine internen Zuordnungen oder URLs.

Das Gateway sperrt die Zeile, prüft die Bestellung erneut und verwendet vorhandene Versuche weiter. Vor dem externen Aufruf ist eine dauerhafte Reservierung oder die dokumentierte Idempotenz des Anbieters erforderlich. `payOrder()` hält beim Bankaufruf keine Transaktion offen, die die Reservierung zurückrollen könnte. Offline-Ergebnisse `true` und `false` werden in Ergebnisarrays umgewandelt.
