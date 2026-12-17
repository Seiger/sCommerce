---
id: api
title: API-Integration
sidebar_position: 7
---

## Paket sCommerce API

sCommerce registriert selbst keine Route Provider für `sApi` mehr. Die Endpunkte für den Austausch von Kategorien, Produkten, Bestellungen, Zahlungen, Statuswerten und Wechselkursen stellt das separate Paket `seiger/scommerce-api` bereit.

Installieren Sie für die API-Integration `seiger/sapi` und `seiger/scommerce-api` im Projekt. Das Paket `scommerce-api` verwaltet die Metadaten `extra.sapi.route_providers` und kann dadurch Endpunkte unter `/api/v1/*` ohne Konflikt mit dem Frontend-Paket bereitstellen.

## CSRF bei Storefront-Anfragen

POST-Anfragen an `scommerce/add-to-cart`, `remove-from-cart`, `set-order-data`,
`process-order`, `pay-order/{method?}`, `quick-order`, `wishlist`, `vat-display`
und `container-exchange` benötigen das aktuelle CSRF-Token der Evo-Sitzung.
Das gilt für Gäste und angemeldete Kunden, mit und ohne URL-Suffix.
Diese Shop-Routen sind an die Sitzung gebunden. Die separaten Integrationsrouten `/api/v1/*` verwenden ihre eigene Authentifizierung.

Senden Sie `csrf_token()` als `_token` im Formular-/JSON-Body oder im Header
`X-CSRF-TOKEN`, zusammen mit dem Sitzungscookie. Ein Token im Body hat Vorrang.
Query-Parameter, ein Cookie nur mit einem Token und `X-Requested-With` genügen nicht.
Fehlende oder ungültige Token führen vor dem Handler zu JSON mit HTTP `403`,
`success: false` und `error_code: csrf_token_mismatch`. Nach einem Tokenwechsel
laden Sie die Seite neu. Wiederholen Sie abgelehnte Vorgänge nicht automatisch.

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
diese Browser-Middleware nicht. Die Zahlungsmethode authentifiziert den Callback.

### Sprache der Shop-Anfragen

Mit **sLang** bestimmt das URL-Präfix (`/en/...`) die Seitensprache. Die Routen unter `scommerce/*` haben kein Präfix. Daher prüft sCommerce zuerst den Header `X-sCommerce-Locale`. Ist er leer oder enthält er keine der im Shop verfügbaren Sprachen, prüft sCommerce das Sprachpräfix im `Referer` desselben Hosts. Nur wenn auch dort keine passende Sprache vorliegt, gilt die Standardsprache. Die Auswahl bestimmt `lang` der Bestellung, die Produktnamen in der Warenkorbantwort und die generierten Links.

Bei Anfragen vom selben Ursprung senden Browser den Pfad normalerweise im `Referer`. Unterdrückt die `Referrer-Policy` diesen Pfad (`no-referrer`, `origin` oder `strict-origin`), setzen Sie den Sprachheader in Ihrem eigenen Blade-Skript.

```blade
<script>
    const headers = {'X-sCommerce-Locale': @json(evo()->getLocale())};
</script>
```

Ohne sLang wird der Header ignoriert.

## CSV-Uploads

CSV-Import benötigt sTask 2.3.3 oder neuer. Neue CSV-Dateien liegen in `storage/uploads`.
`storage/stask/uploads` ist als Upload-Ziel veraltet, bleibt aber für ausdrücklich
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
Der Worker liest die Datei aus einem geprüften, bereits geöffneten Stream.

sTask akzeptiert Uploads bis 100 MiB. Dateien über 50 MiB oder mit mehr als
1.000.000 Datensätzen vor dem Import in sCommerce aufteilen. Zeilenumbrüche
in Anführungszeichen zählen zum selben Datensatz. Die Optionen werden vor dem
Erstellen der Aufgabe und erneut beim Start geprüft.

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

Registrieren Sie projektspezifische Endpunkte weiterhin in `core/custom/composer.json` unter `extra.sapi.route_providers`. Für denselben Schlüssel `{version}/{endpoint}` bevorzugt die sApi-Erkennung eigene Deskriptoren gegenüber denen des Anbieters.

## Erneute Zahlung für eine gespeicherte Bestellung

`POST /scommerce/pay-order/{method?}` erfordert ein CSRF-Token der Sitzung und den nicht erratbaren Bestellschlüssel `order`. Die numerische ID reicht nicht aus. Bei `user_id > 0` muss der Eigentümer im Shop angemeldet sein. Gäste benötigen den Schlüssel. Bei fehlenden, gelöschten, mehrdeutigen oder fremden Bestellungen antwortet der Server vor dem Zahlungsaufruf mit `404`.

Die konfigurierte Instanz aus `payment_info.method` ist maßgeblich. Abweichungen in der URL oder im Feld `payment_method` des Anfragekörpers ergeben `409`. Das Gateway erhält die gespeicherte Bestellung mit den serverseitig ermittelten Werten für `order`, `payment`, `payment_method` und `checkout_context`. Der Client kann `cost`, `products`, `currency`, Eigentümer, Telefonnummer, `payment_info`, `payment_request`, Metadaten und Test- oder Live-Kennzeichen nicht überschreiben. `processPayment()` erhält keine beliebigen Anfragefelder.

Bezahlte, erstattete, strittige und unbestätigte Vorgänge lösen keinen neuen Einzug aus. Bei erhaltenen oder reservierten Beträgen ist eine erneute Vollzahlung gesperrt. Nur Methoden mit `InstallmentPaymentMethodInterface` erlauben Teilzahlungen. Die nächste Rate und der genaue Restbetrag ergeben sich aus dem Journal. Ältere Teilzahlungen und Autorisierungen mit unbekanntem Betrag erfordern einen Abgleich. Ohne verfügbaren Restbetrag antwortet der Server mit `409`, bei einem nicht unterstützten Zahlungsplan mit `422`. Die HTTP-Antwort behält den Ablehnungscode oder `503` des Gateways bei. Sie enthält im Fehlerfall nur Fehlerfelder, keine internen Zuordnungen oder URLs.

Das Gateway sperrt die Zeile, prüft die Bestellung erneut und verwendet vorhandene Versuche weiter. Vor dem externen Aufruf ist eine dauerhafte Reservierung oder die dokumentierte Idempotenz des Anbieters erforderlich. `payOrder()` hält beim Bankaufruf keine Transaktion offen, die die Reservierung zurückrollen könnte. Offline-Ergebnisse `true` und `false` werden in Ergebnisarrays umgewandelt.
