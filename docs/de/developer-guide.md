# Dynamische Preise

`sPriceResolver` ist die zentrale Quelle für `price`, `oldPrice`, `priceAsFloat` und `oldPriceAsFloat` in Produktmodell, Storefront, Warenkorb und Checkout.

Wenn sPricing verfügbar ist, erhält es den Kontext des aktuellen Benutzers. Andernfalls bleibt die historische Regel `price_special` / `price_regular` erhalten.

Gecachte Produkt- und Seitendaten bleiben benutzerneutral. Der Resolver wendet den Preis des aktuellen Benutzers erst in der Anfrage an, damit der gemeinsame Cache keinen Kundenpreis weitergibt.

## Manager-Modul

`sCommerce::moduleUrl()` liefert den Pfad ohne CSRF-Token. Der Webserver muss `<manager>/modules/<id>` an `<manager>/index.php` weiterleiten. Integrierte Ansichten verwenden GET. Änderungen und externe Seiten erfordern POST mit `_token` im Anfragetext oder `X-CSRF-TOKEN` im Header. Öffnen Sie externe Tabs über `sCommerce::tabRender()`.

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

- Beide Aktionen erlauben für `delimiter` ein druckbares ASCII-Zeichen oder einen
  Tabulator (Standard `;`), für `enclosure` ein sichtbares ASCII-Zeichen (Standard `"`)
  und für `escape` einen Backslash (Standard) oder eine leere Zeichenfolge.
  Die Zeichen müssen unterschiedlich sein.
- Für `import` die `upload_id` angeben. `batch_size` ist eine ganze Zahl von
  1 bis 1000 (Standard 100). `use_temp_table` deaktiviert lassen.
- Für `export` ist `add_bom` standardmäßig aktiv. Boolesche Optionen akzeptieren
  `true`, `false`, `1`, `0` oder die entsprechenden Zeichenfolgen.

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

## Erneute Zahlung einer gespeicherten Bestellung

`POST /scommerce/pay-order/{method?}` benötigt ein CSRF-Token und `order`, den
undurchsichtigen Bestellschlüssel statt der numerischen Datenbank-ID.
Kontobestellungen erfordern die Web-Sitzung ihres Eigentümers; bei Gastbestellungen
berechtigt der geheime Bestellschlüssel. Unbekannte oder fremde Bestellungen
werden vor dem Zahlungsaufruf mit `404` abgewiesen. Die Methode muss exakt mit
`payment_info.method` übereinstimmen, einschließlich der konfigurierten Instanz.

Der Zahlungsanbieter erhält gespeicherte Beträge, Produkte, Währung, Kundendaten
und den gespeicherten Test-/Live-Kontext. Client-Felder überschreiben diese Daten
nicht. Bezahlte, erstattete, strittige oder noch zu prüfende Zahlungen starten
keinen neuen Einzug. Teilzahlungen benötigen `InstallmentPaymentMethodInterface`
und den im Ledger berechneten Restbetrag. Unbekannte Legacy-Teilbeträge erfordern
einen Abgleich. Ablehnungscodes `404`/`409`/`422` und Anbieterfehler `503` bleiben
im HTTP-Status erhalten; Fehlerantworten enthalten keine internen Zahlungslinks.
Das Gateway muss seine Versuche sperren, erneut prüfen und vor der externen
Erstellung dauerhaft reservieren oder dokumentierte Anbieter-Idempotenz nutzen.

## Zahlungsanzeige auf der Bestätigungsseite

`payButton()` lädt gespeicherte Daten neu. IDs, Schlüssel und Arrays sind nur
Suchhinweise. Kontobestellungen erfordern ihren Web-Eigentümer; eine Manager-Sitzung
allein reicht nicht. Gäste benötigen den tatsächlichen `order`-Schlüssel im Request
oder einen Beleg ihrer Checkout-Sitzung. Ein vom Controller geladenes Array erteilt
kein Zugriffsrecht. Checkout und Schnellbestellung speichern höchstens 20 aktuelle
Schlüssel-Hashes; die Anzeige liest diese nur. Ein ausdrücklich falscher Schlüssel
wird auch mit vorhandenem Sitzungsbeleg abgewiesen.

Bezahlte, erstattete oder strittige Zahlungen zeigen keine Zahlungsaktion.
Betrag und Währung stammen aus der Bestellung bzw. dem Ledger. Die Anzeige darf
keinen Zahlungs-API-Aufruf, Callback, Redirect oder Finanzschreibzugriff auslösen.
Eigene Gateways verwenden `PaymentView::order()` und `PaymentView::data()`.
Controller müssen Bestelldetails zusätzlich vor deren Ausgabe autorisieren;
Zahlungslinks und CSRF-Fragmente dürfen nicht besucherübergreifend gecacht werden.


## Berechtigungen für Manager-Aktionen

| Berechtigung | Aktionen |
| --- | --- |
| `scommerce_orders_edit` | Bestellungen, Status, Wiederholungen, Sendungen und tatsächliche Mengen |
| `scommerce_catalog_edit` | Produkte, Attribute, Inhalte, Sortierung, Duplikate und Löschungen im Katalog |
| `scommerce_reviews_edit` | Bewertungen bearbeiten und löschen |
| `scommerce_payments_manage` | Zahlungseinstellungen, Zugangsdaten, Verbindungstests und Methodenregistrierung |
| `scommerce_deliveries_manage` | Versandeinstellungen, Preise und Methodenregistrierung |
| `scommerce_currencies_manage` | Wechselkurse |

Führen Sie die Paketmigrationen mit `php artisan migrate` im CMS-Core aus. Nur Administratorrolle 1 erhält die sechs neuen Berechtigungen automatisch. Weisen Sie anderen Rollen die benötigten Rechte ausdrücklich zu und melden Sie sich danach im Manager erneut an.

Jede Aktion erfordert eine bestätigte Manager-Sitzung und `exec_module`. Bestehende Bestellungen, Katalog und Bewertungen bleiben lesbar; Schreibschaltflächen folgen dem jeweiligen Aktionsrecht. Konfigurationsansichten benötigen das Verwaltungsrecht. Bestellungen löschen und globale Einstellungen erfordern weiterhin `settings`. Finanzaktionen behalten die vorhandenen capture/refund/cancel/record-Rechte. Manuelle Zahlungsstatusänderungen erfordern record sowie refund/capture für betroffene Rückerstattungs-/Autorisierungszustände und cancel beim Zurücksetzen oder Ablehnen; alter und neuer Zustand werden geprüft.

Änderungen benötigen einen tatsächlichen POST mit CSRF-Token im Body oder im Header `X-CSRF-TOKEN`; ein Token nur in der URL genügt nicht. Aktualisieren Sie eigene Lösch-/Duplikatlinks und Formulare entsprechend. Verbindungstests verwenden ebenfalls POST. Die Zahlungs-/Versandliste registriert beim Lesen keine Methoden mehr: Verwenden Sie **Verfügbare Methoden registrieren**.

Die Standard-Galerierichtlinie verlangt für Änderungen zusätzlich `scommerce_catalog_edit`; bestehende CMS-Dateirechte bleiben erforderlich. Eigene Richtlinien und externe Manager-Handler müssen ihre Zugriffsprüfung selbst durchführen. CMS ModuleAccess bleibt bestehen. Änderungen am Paket-Checkout migrieren keine Website automatisch.


## Bewertungen im Manager speichern

`ReviewActionController` prüft POST, CSRF und `scommerce_reviews_edit` und übergibt den Body an `ReviewWriter`. Erlaubte Felder: `product`, `parent`, `rating`, `published`, `name`, `title`, `message`, `pros`, `cons`, `image`. Unbekannte Schlüssel und neue Datenbankspalten werden nicht automatisch schreibbar. `user`, `lang`, `created_at`, `updated_at` und `id` aus dem Payload werden ignoriert; ein geprüftes `i` bestimmt die Bewertung. Eine fehlende positive ID ergibt 404.

Die Bewertung ist eine ganze Zahl von 1 bis 5, die Sichtbarkeit 0/1. Name, Titel, Vor- und Nachteile sind UTF-8-Texte bis 255 Zeichen; Nachrichten behalten die MEDIUMTEXT-Grenze. `product=0` erlaubt eine allgemeine Bewertung, positive IDs müssen existieren. `parent=0` steht für eine eigenständige Bewertung. Vorfahren müssen dasselbe Produkt und dieselbe Sprache haben, dürfen keinen Zyklus bilden und höchstens 100 Ebenen umfassen. Bewertungen mit Antworten können erst nach Anpassung der Antwortverknüpfungen gelöscht oder verschoben werden.

Neue Bewertungen erhalten `user=0`, Serverzeitstempel und Sprache `base`; Antworten erben die Sprache der geprüften übergeordneten Bewertung. Bestehende Autoren, Sprachen und Erstellungsdaten bleiben erhalten. Das Datum im Formular ist schreibgeschützt. Ein Foto kann beibehalten oder entfernt werden; neue Pfade/URLs sind nicht erlaubt. Das Leeren löscht nur die Referenz.

Validierung erfolgt vor Schreibzugriffen. Bewertung und Stimmenänderung werden gemeinsam unter Zeilensperren gespeichert oder zurückgerollt. Textänderungen und wiederholtes Speichern erzeugen keine weiteren Stimmen. Cache-Invalidierung erfolgt nach Commit im normalen CMS-Bootstrap. Keine neue Migration oder Composer-Abhängigkeit ist erforderlich; eigene Formulare müssen denselben Feldvertrag einhalten.

## Produktsuche und Relevanzbewertung

`sProduct::search()` bindet Suchphrasen und Wörter sowohl in `points` als auch in WHERE. Die Suchfelder sind fest: SKU, Titel, langer Titel, Einleitung und Inhalt der ausgewählten Übersetzung. Die Query-Grammatik schützt Spaltennamen auch bei Tabellenpräfixen mit Bindestrich. Eingaben werden nicht zu SQL-Syntax.

Ein Treffer der normalisierten Gesamtphrase zählt 10 Punkte pro Feld, jedes gefundene Wort zusätzlich 1 Punkt pro Feld. `focused` verlangt die Phrase in einem Feld; `all_words` alle Wörter, auch über mehrere Felder verteilt; `blurred` und unbekannte Modi mindestens ein Wort. Wiederholte Wörter behalten ihre Gewichtung. Die Paginierung folgt der Rangfolge.

`%` und `_` behalten ihre bisherige LIKE-Platzhalterfunktion. Ohne `search` wird keine Bewertung ergänzt. Ein vorhandener leerer oder reiner Markup-Wert ergänzt eine Leerphrasenbewertung ohne Wortfilter. Nichtleere kurze Wörter bleiben möglich. Groß-/Kleinschreibung und Akzente hängen von der Datenbank-Kollation ab.

Manager und Storefront verwenden denselben Scope mit eigenen Sichtbarkeitsregeln und zusätzlicher Sortierung. Projektcontroller können eigene Längen- und AJAX-Bedingungen anwenden. Regressionstest: `tests/standalone/scommerce-product-search.php`; Aufruf und Grenzen: `tests/standalone/README.product-search.md`.

## Attributsuche

`sAttribute::lang($locale)->search()` durchsucht `pagetitle`, `longtitle`, `introtext` und `content` der gewählten Übersetzung mit Rückgriff auf base. Die Query-Grammatik schützt korrelierte Spaltenbezeichner auch bei Tabellenpräfixen mit Bindestrich; Sprache und Suchmuster bleiben gebundene Werte.

Nach der bisherigen Markup-/Zeichennormalisierung bleiben nur Wörter mit mehr als zwei Unicode-Zeichen. Ein beliebiges Wort kann in einem beliebigen Feld passen; jedes Wort zählt einen Punkt pro passendem Feld, einschließlich Wiederholungen. Es gibt keinen Phrasenbonus und keine Produktsuchmodi. `%` und `_` behalten ihre LIKE-Platzhalterfunktion innerhalb beibehaltener Wörter; Aliase werden nicht durchsucht. Ohne search gibt es keine Bewertung; ein vorhandener Wert ohne verbleibende Wörter ergänzt null Punkte ohne Filterung.

Der Manager behält zusätzliche Sortierung, Paginierung und Sichtbarkeit unveröffentlichter Attribute; explizites `active()` schließt sie aus. Eigene Modell-/Übersetzungs-/Manager-Tests und Grenzen: `tests/standalone/README.attribute-search.md`.

## Sprache in CSV-Abfragen

CSV übergibt Sprachwerte über Bindings in WHERE und CASE-Sortierung. Bestehende Aliasquellen bevorzugen `en` vor der konfigurierten Sprache; SEO-Lesezugriffe bevorzugen `base` vor der Standardsprache. Importierte SEO-Daten der Standardsprache werden base zugeordnet und können eine ältere Standardsprachenzeile wiederverwenden. Explizite SEO-Zielsprachen bleiben gebunden. Ressourcen-, Typ- und Domainfilter bleiben erhalten.

Bestehende Konfigurationsnormalisierung und Parser für sprachindizierte CSV-Köpfe behalten ihr Verhalten; Bindings validieren keine Sprachcodes. Globale Spracheinstellungen gehören zu CMS/sLang; CSV-Importe schreiben `s_lang_default` nicht. Getrennte Konfigurations-, Kopf- und SQL-Fixtures, PHP 8.4/8.5/8.6 und Testgrenzen: `tests/standalone/README.csv-languages.md`.

## Wiederholte Checkout-Anfragen

Im Übergang akzeptieren `process-order` und `quick-order` optional den Header `Idempotency-Key` oder das Form-/JSON-Feld `idempotency_key`. Führe vor der Aktivierung die Checkout-Submissions-Migration aus. Ein Zufallsschlüssel bezeichnet einen Kauf: Wiederholungen nutzen denselben, ein neuer Kauf einen neuen Schlüssel. Ohne Schlüssel bleibt das bisherige Verhalten ohne dauerhaften Duplikatschutz. `callApi` akzeptiert ihn als fünftes Argument; `createCheckoutKey()` erzeugt eine UUID.

Eine Anfrage mit Schlüssel reserviert einen eindeutigen Sitzungs-/Benutzer-/Site-Datensatz und verknüpft die Bestellung in deren Speichertransaktion. Wiederholungen liefern das gespeicherte Ergebnis und die aktuelle kundenfähige Bestellung ohne weiteren Gateway-Aufruf oder Benachrichtigungen. Offene oder unklare Versuche müssen abgeglichen werden und starten nicht automatisch neu. Anbieterfehler liefern denselben Fehler und dieselbe Bestellung. CSRF bleibt erforderlich; Nachrichten/Ereignisse bleiben best effort. Der Schlüssel bezeichnet den ursprünglichen Versuch auch bei geänderten Sitzungsdaten.

Deployment, Schlüsselverwaltung, HTTP-Status und PHP-8.4/8.5/8.6-/Paralleltests: `tests/standalone/README.checkout-submissions.md`.

## Lieferdaten

Teilaktualisierungen einer Adresse verwenden die Regeln der gewählten Methode auch ohne erneut gesendeten Methodennamen. Ein Methodenwechsel entfernt alte Adresse und Preis. Nur explizit validierte skalare/null-Adressfelder werden gespeichert; array-Container erlauben keine unbekannten Kinder. Begrenzte Wildcards und explizite ältere Adressfelder auf Wurzelebene bleiben möglich, inaktive Methodenzweige und globale delivery-Wildcards nicht. Preis, Tracking, Sendungs-IDs, Status und Anbieterzustand bleiben serverseitig.

Vor dem Speichern validiert Checkout die Lieferung nach der autoritativen Warenkorbaktualisierung und berechnet ihren Preis neu. Pickup akzeptiert die ältere Adresszeichenfolge oder den konfigurierten Standortindex des Widgets. Der Manager maskiert Feldnamen und Werte und zeigt verschachtelte Altdaten als Text. Keine Migration erforderlich. Methodenspezifische Adressformate und Preislogik bleiben Aufgabe des Anbieters.

Fixtures, PHP 8.4/8.5/8.6, Kompatibilität und Testgrenzen: `tests/standalone/README.delivery-input.md`.

## Lokale Sprachdateien

Die Modulregistrierung verwendet die persönliche Managersprache aus der Sitzung oder, falls sie fehlt, die globale Sprache aus dem erzeugten Cache. `LanguageFile` akzeptiert eine einzelne Locale-Kennung und eine lesbare Datei, deren kanonischer Pfad im Sprachverzeichnis bleibt; ungültige oder fehlende Locales verwenden `en`. Der Cache wird als Text gelesen. Google Merchant Feed prüft Länderdateien auf dieselbe Weise. CMS-Übersetzungsnamensräume und projektspezifische Überschreibungen bleiben erhalten. Regressionstests und Grenzen: `tests/standalone/README.language-files.md`.

## Payments-Diagnostik im Manager

Fehler beim Suchen oder Anzeigen von Zahlungsmethoden überspringen den betroffenen Kandidaten oder die Zeile; andere Methoden werden weiter verarbeitet. Warnungen im bestehenden Kanal `scommerce` enthalten nur den Verarbeitungsschritt, den konfigurierten Klassennamen und den Ausnahmetyp, ohne Meldungen, Ausnahmeobjekte/Stacktraces, Zugangsdaten, Einstellungen oder Anfragedaten. Ein Fehler des Loggers stoppt die übrigen Methoden nicht. Gespeicherte Konfigurationen und die Paginierungsabfrage bleiben erhalten; die Suche durchläuft weiterhin die Composer-Classmap. Tests und Grenzen: `tests/standalone/README.payment-manager-diagnostics.md`.

## Automatische Methodensuche

Die Suche nach Zahlungs- und Versandmethoden liest PHP-Deklarationen aus der vorhandenen optimierten Composer-Classmap, ohne irrelevante Dateien auszuführen. Namespace-Importe, Aliase und indirekte Klassen-/Schnittstellenvererbung bestimmen die Kandidaten; Reflection prüft anschließend die Schnittstelle und schließt abstrakte Klassen aus. Drittanbietermethoden bleiben ohne neue Registrierung automatisch auffindbar. Gespeicherte Konfigurationen und Instanzkennungen bleiben erhalten; ein fehlendes Versand-SDK unterbricht nicht mehr die übrigen Listenzeilen. Nur zur Laufzeit erzeugte Aliase/Deklarationen benötigen eine bereits geladene Klasse, da ihre Vererbung nicht sicher statisch ermittelbar ist. PHP tokenizer ist erforderlich. Tests und Grenzen: `tests/standalone/README.method-discovery.md`.

## Meldungen zur Bestellaufgabe

Standard- und Schnellbestellung geben den vorhandenen Schlüssel `sCommerce::order.success` aus `lang/<locale>/order.php` in allen sechs Paketsprachen übersetzt zurück. Aktuelle/konfigurierte Ersatzsprache und Namespace-/JSON-Projektüberschreibungen haben Vorrang; fehlt ein verwendbarer Text, wird Englisch genutzt, auch ohne CMS-Ersatzsprache. Globale Spracheinstellungen bleiben unverändert, die Meldung bestätigt keine Zahlung. Rohe Schlüssel in alten erfolgreichen Wiederholungsantworten werden ohne Änderung des gespeicherten Ergebnisses oder erneute Nebenwirkungen übersetzt; vorhandene Textmeldungen und Fehlerantworten bleiben erhalten. Keine Migration erforderlich. Tests und Grenzen: `tests/standalone/README.order-messages.md`.

## Zahlungsinstanzen als Bestellfilter

Filteroptionen, Auswahl und SQL verwenden den vollständigen Zahlungswert `key` aus `getIdentifier()` (Name plus Kennung bei BasePaymentMethod); Instanzen mit gleichem Namen bleiben getrennt. Anbietereinstellungen können `key` in `getPayments()` oder `getPayment()` nicht überschreiben. Neue URLs nutzen `payment_method[]=card_A&payment_method[]=card_B` für unveränderte Werte; alte einzelne Schlüssel und CSV-URLs integrierter Methoden wie `payment_method=cash,bank_invoice` bleiben gültig. Ein Basisname wählt keine beliebigen Instanzen aus. Änderungen/Zurücksetzen erhalten andere Filter und setzen die Paginierung zurück. Gespeicherte Schlüssel behalten ihr Format; keine Migration erforderlich. Tests und Grenzen: `tests/standalone/README.order-payment-filter.md`.


## Produktvorschaubilder im Manager

Beide Top-products-Ansichten im Dashboard und die Produktliste verwenden `ManagerProductImage::url()`. Lokale Titelbilder und externe Rasterbilder behalten die Skalierung und Platzhalter von sGallery. HTTP(S)-SVG-URLs bleiben externe img-Quellen einschließlich ihrer Abfrageparameter. Damit entfällt das mit sGallery 1.5.2 reproduzierte fehlerhafte Voranstellen der Website-URL. Blade maskiert das URL-Attribut. Eine Migration ist nicht erforderlich. Prüfungen für Stammverzeichnis und Unterverzeichnis, die echte sGallery/GD-Verarbeitung und PHP 8.4/8.5/8.6 sowie deren Grenzen: `tests/standalone/README.manager-product-images.md`.


## Versionsangaben für APIs

Der letzte am 10. Dezember 2026 geprüfte Release-Tag ist **1.4.2** (`242cf995`). **1.5.0 ist geplant und noch nicht veröffentlicht**. Verbleibende Angaben `@since 1.5.0` kennzeichnen API-Deklarationen, die in keinem der 38 geprüften Release-Tags enthalten sind. Beschreibungen des Verhaltens von 1.5.0 beziehen sich auf die Entwicklungsversion.

`@since` nennt die erste Version mit der API-Deklaration, nicht die letzte Änderung ihrer Implementierung. Typisierte Bestell- und Zahlungsereignisse sowie Webhook-Schnittstellen erschienen in **1.3.15**; Lagerbestand, Sendungen, gemessene Mengen, Checkout-Kontext und aufgeteilte Warenkorbpositionen in **1.4.0**; der optionale Galerie-Richtlinienadapter in **1.4.2**. Spätere Korrekturen ändern diese Einführungsdaten nicht.

Das Team plant die Entfernung drei Minor-Versionen nach der Ankündigung der Veraltung. `@todo [remove@1.5] Remove in sCommerce v1.5` ist ein vereinbarter Entfernungstermin. Explizite `@deprecated`-Versionen und Entfernungstermine bleiben erhalten. Das erste Auftreten eines Kommentars in Git bestimmt nicht das vereinbarte Ankündigungsdatum.

CSV-Uploads benötigen **sTask ab 2.3.3** mit `TaskUploadStorage` und serverseitigen Upload-Nachweisen; 2.3.2 enthält diesen Dienst nicht. Composer verlangt `^2.3.3`. Die verwendeten Datei- und Builder-APIs sind in **sGallery 1.5.0** enthalten; die optionale Zugriffsrichtlinie wird nur bei vorhandenem Zugriffsdienst registriert. Belege je Deklaration mit Tags und Commits, korrigierte Versionen und geplante Angaben stehen in [version-history.json](../version-history.json).
