# Dynamische Preise

`sPriceResolver` liefert zentral die Werte `price`, `oldPrice`, `priceAsFloat` und `oldPriceAsFloat` für Produktmodell, Katalog, Warenkorb und Checkout.

Ist die Klasse sPricing verfügbar, übergibt der Resolver ihr den Kontext des aktuellen Benutzers. Fehlt das Paket oder liefert es keinen passenden Preis, verwendet sCommerce wie bisher die Regel `price_special` / `price_regular`. So bleiben bestehende Shops kompatibel.

Gecachte Produkt- und Seitendaten bleiben benutzerneutral. Der Resolver wendet den Preis des aktuellen Benutzers erst in der Anfrage an, damit der gemeinsame Cache keinen Kundenpreis weitergibt.

## Manager-Tabs sicher wiederherstellen

`sCommerce::moduleUrl()` gibt den Modulpfad ohne CSRF-Token zurück. Verwenden Sie `\Seiger\sCommerce\Services\ManagerUrl::base(true)` für absolute Links in E-Mails. Der Webserver muss Anfragen an `<manager>/modules/<id>` an `<manager>/index.php` weiterleiten.

Öffnen Sie das Modul nach dem Update über das Menü und aktualisieren Sie Lesezeichen mit `a=112`. Beim Wiederherstellen einer Registerkarte entfernt sCommerce den vom Manager hinzugefügten Parameter `_token` aus der URL. Öffnen Sie Registerkarten von Drittanbietern manuell, da der Manager POST-Anfragen nicht automatisch wiederholt.

Integrierte Ansichten lassen sich per GET öffnen. Alle Seiten von Erweiterungen und alle Schreibvorgänge erfordern POST mit `_token` im Anfragekörper oder dem Header `X-CSRF-TOKEN`. Verwenden Sie für eigene Registerkarten `sCommerce::tabRender()`. Prüfen Sie die Benutzerrechte im Handler und leiten Sie nach dem Speichern zu einer integrierten Ansicht weiter.

## Berechtigungen für Manager-Aktionen

| Berechtigung | Aktionen |
| --- | --- |
| `scommerce_orders_edit` | Bestellungen und Status bearbeiten, Nachbestellungen, Sendungen und tatsächliche Mengen verwalten |
| `scommerce_catalog_edit` | Produkte, Attribute, Inhalte, Sortierung, Duplikate und Löschungen im Katalog |
| `scommerce_reviews_edit` | Bewertungen bearbeiten und löschen |
| `scommerce_payments_manage` | Zahlungseinstellungen, Zugangsdaten, Verbindungstests und Methodenregistrierung |
| `scommerce_deliveries_manage` | Versandeinstellungen, Preise und Methodenregistrierung |
| `scommerce_currencies_manage` | Wechselkurse |

Führen Sie nach dem Aktualisieren der Dateien die Paketmigrationen mit `php artisan migrate` im Verzeichnis core des CMS aus. Nur die Administratorrolle mit ID 1 erhält die sechs neuen Berechtigungen automatisch. Der Modulzugriff allein gewährt keine Schreibrechte. Weisen Sie anderen Rollen die benötigten Rechte ausdrücklich zu. Melden Sie sich anschließend im Manager ab und wieder an, um die Sitzung zu aktualisieren.

Jede integrierte Aktion erfordert eine bestätigte Manager-Sitzung und `exec_module`. Modulbenutzer können gespeicherte Bestellungen, den Katalog und Bewertungen weiterhin einsehen. Die Schaltflächen zum Speichern, Erstellen, Duplizieren und Löschen richten sich nach dem jeweiligen Aktionsrecht. Konfigurationsseiten und Formulare für Zugangsdaten erfordern das zugehörige Verwaltungsrecht. Zum Löschen von Bestellungen und für globale Einstellungen bleibt `settings` erforderlich. Für Finanzaktionen gelten die bisherigen Rechte capture, refund, cancel und record. Manuelle Änderungen des Zahlungsstatus im Bestellformular erfordern `scommerce_payment_record`. Bei betroffenen Erstattungen oder Autorisierungen ist zusätzlich refund bzw. capture erforderlich, beim Zurücksetzen oder Ablehnen der Zahlung cancel. Zum Schutz der Zahlungsdaten werden der alte und der neue Status geprüft.

Änderungen erfordern eine echte POST-Anfrage mit CSRF-Token im Anfragekörper oder im Header `X-CSRF-TOKEN`. Ein Token allein in der URL reicht nicht aus. Stellen Sie eigene Lösch- und Duplizierlinks auf POST um und ergänzen Sie eigene Formulare um das Token im Anfragekörper. Die Paketoberfläche ist bereits angepasst. Auch der Verbindungstest für Zahlungen verwendet POST. Beim Öffnen der Zahlungs- und Lieferlisten werden keine Methoden mehr registriert. Nutzen Sie dafür die gesondert geschützte Aktion **Verfügbare Methoden registrieren**.

Die Standardrichtlinie der Produktgalerie verlangt für Schreibzugriffe zusätzlich `scommerce_catalog_edit`. Bestehende CMS-Rechte für Dokumente und Dateien bleiben erforderlich. Eigene Galerierichtlinien müssen den Zugriff selbst prüfen. CMS ModuleAccess regelt weiterhin den Zugriff auf das Modul. Externe Registerkarten und Handler im Manager müssen ihre eigenen Rechte und den CSRF-Schutz prüfen. Änderungen in der Arbeitskopie des Pakets führen weder Website-Migrationen noch Updates der installierten Kopien aus.

## Bestelldetails speichern und Kopien verknüpfen

Das [Bestellformular](./user-guide.md) sendet `orderSave`. Dafür ist `scommerce_orders_edit` erforderlich. Übermitteln Sie in eigenen Formularen nur übernommene Änderungen in `details[delivery]`, `details[fields]` und `details[payment]`. Die letzte Gruppe setzt zusätzlich `scommerce_payment_record` voraus. Ein nicht leeres Array `details` zusammen mit dem Feld `payment_status` auf oberster Ebene führt zu einer Antwort mit Status 422.

Übermitteln Sie bei einer manuellen Korrektur in `details[payment]` den Betrag `total` in der Zielwährung und `amount_reason`. Für eine Statusänderung senden Sie `status` und `status_reason`. Jede Begründung muss Text enthalten. Eine manuelle Statusänderung erzeugt keinen Eintrag im [Zahlungsjournal](./developers/payments/index.md).

Die Bestätigung öffnet einen Entwurf. Erst `orderRepeatSave` legt die Kopie an. Im ersten Verlaufseintrag der Kopie enthält `repeated_from` die ID des Originals. Beim Öffnen des Originals findet `OrderDetails::copyEvents()` über dieses Feld auch ältere Kopien. Für diese Links ist kein Schreibzugriff auf den Verlauf des Originals erforderlich.

## Bewertungen im Manager speichern

`ReviewActionController` prüft POST, CSRF und `scommerce_reviews_edit` und übergibt den Body an `ReviewWriter`. Zulässig sind die Felder `product`, `parent`, `rating`, `published`, `name`, `title`, `message`, `pros`, `cons`, `image`. Unbekannte Schlüssel und neue Datenbankspalten werden nicht automatisch schreibbar. `user`, `lang`, `created_at`, `updated_at` und `id` aus dem Payload werden ignoriert. Ein geprüftes `i` bestimmt die Bewertung. Bei einer unbekannten positiven ID antwortet der Server mit 404 und legt keinen neuen Eintrag an.

Die Bewertung ist eine ganze Zahl von 1 bis 5, die Sichtbarkeit 0/1. Name, Titel, Vor- und Nachteile sind UTF-8-Texte bis 255 Zeichen. Nachrichten behalten die MEDIUMTEXT-Grenze. `product=0` erlaubt eine allgemeine Bewertung, positive IDs müssen existieren. `parent=0` steht für eine eigenständige Bewertung. Vorfahren müssen dasselbe Produkt und dieselbe Sprache haben, dürfen keinen Zyklus bilden und höchstens 100 Ebenen umfassen. Bewertungen mit Antworten können erst nach Anpassung der Antwortverknüpfungen gelöscht oder verschoben werden.

Neue Bewertungen erhalten `user=0`, serverseitige Zeitstempel und die Sprache `base`. Neue Antworten erben die Sprache der geprüften übergeordneten Bewertung. Bei vorhandenen Bewertungen bleiben Autor, Sprache und Erstellungsdatum erhalten. Das Datum im Formular ist schreibgeschützt.

Die Validierung erfolgt vor dem Schreiben. Speichern oder Löschen einer Bewertung und Anpassen ihres Beitrags zur Stimmenzahl erfolgen in einer Transaktion mit Sperren für Produkte und Bewertungen. Textänderungen und erneutes Speichern erzeugen keine weiteren Stimmen. Fehler im Modell, in einem Listener oder beim Speichern des Gesamtwerts machen beide Änderungen rückgängig. Beim regulären CMS-Start werden die sichtbaren Cache-Daten nach dem Commit aktualisiert. Eine neue Migration oder Composer-Abhängigkeit ist dafür nicht nötig. Eigene Manager-Formulare müssen dieselbe Feldliste einhalten.

Das Feld `image` darf nur unverändert bleiben oder geleert werden. Neue Pfade oder URLs sind unzulässig. Beim Leeren wird nur der Verweis aus der Bewertung entfernt. Die Datei bleibt erhalten.

## Produktsuche und Relevanzbewertung

`sProduct::search()` bindet Suchphrasen und Wörter sowohl in `points` als auch in WHERE als Parameter. Durchsucht werden ausschließlich SKU, Titel, Langtitel, Einleitung und Inhalt der gewählten Übersetzung. Die SQL-Grammatik des Abfragegenerators maskiert Spaltennamen auch bei Tabellenpräfixen mit Bindestrich. Eingaben werden nicht als SQL-Syntax ausgewertet.

Ein Treffer der gesamten normalisierten Phrase zählt 10 Punkte pro Feld, jedes gefundene Wort zusätzlich 1 Punkt pro Feld. `focused` verlangt die gesamte Phrase in einem Feld. Bei `all_words` müssen alle Wörter vorkommen, dürfen aber auf mehrere Felder verteilt sein. Bei `blurred` und unbekannten Modi reicht ein beliebiges Wort. Wiederholte Wörter zählen weiterhin mit. Erst nach der Rangfolge wird das Ergebnis auf Seiten verteilt.

`%` und `_` bleiben Platzhalter in LIKE. Ohne `search` wird keine Punktzahl berechnet. Ist der Parameter leer oder nach dem Entfernen von Markup leer, wird die leere Phrase ohne Wortfilter bewertet. Das Modell unterstützt auch kurze, nicht leere Wörter. Die Datenbankkollation bestimmt, wie Groß- und Kleinschreibung und Akzente verglichen werden.

Der Manager und die öffentliche API verwenden denselben Scope mit eigenen Sichtbarkeitsregeln und zusätzlicher Sortierung. Projektcontroller können andere Mindestlängen oder AJAX-Bedingungen vorgeben. Die Regressionstests stehen in `tests/standalone/scommerce-product-search.php`. Ausführung und Testgrenzen sind in `tests/standalone/README.product-search.md` beschrieben.

## Attributsuche

`sAttribute::lang($locale)->search()` durchsucht `pagetitle`, `longtitle`, `introtext` und `content` der gewählten Übersetzung mit Rückgriff auf base. Die SQL-Grammatik des Abfragegenerators maskiert die Spaltennamen in der korrelierten Unterabfrage auch bei Tabellenpräfixen mit Bindestrich. Sprache und Suchmuster bleiben gebundene Parameter.

Nach der bisherigen Normalisierung von Markup und Satzzeichen bleiben nur Wörter mit mehr als zwei Unicode-Zeichen übrig. Ein Treffer in einem beliebigen Feld genügt. Jedes Wort zählt pro passendem Feld einen Punkt, auch bei Wiederholungen. Es gibt weder einen Bonus für die gesamte Phrase noch die Suchmodi der Produktsuche. `%` und `_` bleiben innerhalb der berücksichtigten Wörter Platzhalter in LIKE. Der Alias wird nicht durchsucht. Ohne search gibt es keine Punktzahl. Bleiben bei vorhandenem Parameter keine Wörter übrig, zählt die Suche null Punkte und filtert die Ergebnisse nicht.

Im Manager bleiben die zusätzliche Sortierung, die Seitennavigation und die Sichtbarkeit unveröffentlichter Attribute erhalten. Ein ausdrücklicher Aufruf von `active()` schließt unveröffentlichte Attribute aus. Die separaten Tests für Modell, Übersetzungen und Manager sowie ihre Grenzen beschreibt `tests/standalone/README.attribute-search.md`.

## Sprache in CSV-Abfragen

CSV-Abfragen binden die Sprache in WHERE und bei der Sortierung mit CASE als Parameter. Bei der bestehenden Aliasquelle hat `en` Vorrang vor der konfigurierten Sprache, beim Lesen von SEO-Daten `base` vor der Standardsprache. Importierte SEO-Daten der Standardsprache werden als base gespeichert. Dabei kann ein älterer Datensatz der Standardsprache wiederverwendet werden. Auch explizite SEO-Zielsprachen bleiben gebundene Parameter. Ressourcen-, Typ- und Domainfilter bleiben erhalten.

Die Normalisierung der Konfiguration und die Verarbeitung sprachabhängiger CSV-Spaltennamen bleiben unverändert. Die Parameterbindung prüft nicht die Syntax der Sprachcodes. CMS und sLang verwalten die globalen Spracheinstellungen. Der CSV-Import schreibt nicht in `s_lang_default`. Testdaten für Konfiguration, Kopfzeilen und SQL, Ausführung unter PHP 8.4/8.5/8.6 und Testgrenzen sind in `tests/standalone/README.csv-languages.md` beschrieben.

## Wiederholte Checkout-Anfragen

Im Übergangsmodus akzeptieren `process-order` und `quick-order` optional den Header `Idempotency-Key` oder das Formular- bzw. JSON-Feld `idempotency_key`. Führen Sie vor der Aktivierung die Migration für Checkout-Anfragen aus. Verwenden Sie pro Kauf einen zufälligen Schlüssel. Wiederholungen verwenden denselben Schlüssel, ein neuer Kauf benötigt einen neuen. Ohne Schlüssel bleibt das bisherige Verhalten ohne dauerhaften Duplikatschutz erhalten. `callApi` nimmt den Schlüssel als fünftes Argument entgegen. `createCheckoutKey()` erzeugt eine UUID.

Eine Anfrage mit Schlüssel reserviert einen eindeutigen Datenbankeintrag für Sitzung, Benutzer und Website. Die Bestellung wird innerhalb derselben Transaktion gespeichert und verknüpft. Bei einer Wiederholung liefert sCommerce das gespeicherte Ergebnis und die aktuelle, für den Kunden freigegebene Bestellansicht. Gateway-Aufruf und Benachrichtigungen werden nicht wiederholt. Offene oder unklare Versuche müssen abgeglichen werden und starten nicht automatisch neu. Bei einem Anbieterfehler liefert die Wiederholung denselben Fehler und dieselbe Bestellung. CSRF bleibt erforderlich. Die Zustellung von Nachrichten und Ereignissen bleibt ohne Garantie. Der Schlüssel bezieht sich auch nach Änderungen der Sitzungsdaten auf den ursprünglichen Versuch.

`tests/standalone/README.checkout-submissions.md` beschreibt die Bereitstellung, den Lebenszyklus der Schlüssel, die HTTP-Statuscodes und die Grenzen der Tests mit PHP 8.4/8.5/8.6 und parallelen Prozessen.

## Lieferdaten

Für Teiländerungen einer Adresse gelten die Regeln der aktuellen Liefermethode, auch wenn der Methodenname nicht erneut gesendet wird. Ein Methodenwechsel löscht die bisherige Adresse und den Preis. Gespeichert werden nur ausdrücklich validierte Adressfelder mit skalaren Werten oder null. Eine Array-Regel erlaubt keine unbekannten Unterfelder. Auf bestimmte Bereiche begrenzte Platzhalter und ausdrücklich beschriebene ältere Adressfelder auf oberster Ebene werden unterstützt. Inaktive Methodenzweige und Platzhalter für den gesamten Bereich delivery sind ausgeschlossen. Unabhängig von zusätzlichen Regeln bestimmt der Server Preis, Sendungsverfolgung, Sendungs-ID, Status und Anbieterzustand.

Vor dem Erstellen der Bestellung prüft der Checkout die Lieferung nach der serverseitigen Aktualisierung des Warenkorbs. Vor dem Speichern berechnet er den Preis neu. Für die Selbstabholung sind die ältere Adresszeichenfolge und der Index einer konfigurierten Abholstelle aus dem Standard-Widget zulässig. Der Manager maskiert Feldnamen und Werte und zeigt verschachtelte Altdaten als Text an. Eine Migration ist nicht erforderlich. Methodenspezifische Adressformate und Preisberechnung bleiben Aufgabe des Anbieters.

`tests/standalone/README.delivery-input.md` beschreibt die Testdaten, die Ausführung unter PHP 8.4/8.5/8.6, die Kompatibilitätsregeln und die Grenzen der Prüfung.

## Lokale Sprachdateien

Die Modulregistrierung verwendet die persönliche Managersprache aus der Sitzung oder, falls sie fehlt, die globale Sprache aus dem erzeugten Cache. `LanguageFile` akzeptiert eine einzelne Locale-Kennung und eine lesbare Datei, deren kanonischer Pfad im Sprachverzeichnis bleibt. Ungültige oder fehlende Locales verwenden `en`. Der Cache wird als Text gelesen. Google Merchant Feed prüft Länderdateien auf dieselbe Weise. CMS-Übersetzungsnamensräume und projektspezifische Überschreibungen bleiben erhalten. Die Regressionstests und ihre Grenzen beschreibt `tests/standalone/README.language-files.md`.

## Payments-Diagnostik im Manager

Fehler beim Suchen oder Anzeigen von Zahlungsmethoden überspringen den betroffenen Kandidaten oder die Zeile. Andere Methoden werden weiter verarbeitet. Warnungen im bestehenden Kanal `scommerce` enthalten nur den Verarbeitungsschritt, den konfigurierten Klassennamen und den Ausnahmetyp, ohne Meldungen, Ausnahmeobjekte/Stacktraces, Zugangsdaten, Einstellungen oder Anfragedaten. Ein Fehler des Loggers stoppt die übrigen Methoden nicht. Gespeicherte Konfigurationen und die Paginierungsabfrage bleiben erhalten. Die Suche durchläuft weiterhin die Composer-Classmap. Die Tests und ihre Grenzen beschreibt `tests/standalone/README.payment-manager-diagnostics.md`.

## Automatische Methodensuche

Die Suche nach Zahlungs- und Versandmethoden liest PHP-Deklarationen aus der vorhandenen optimierten Composer-Classmap, ohne irrelevante Dateien auszuführen. Namespace-Importe, Aliase und indirekte Klassen-/Schnittstellenvererbung bestimmen die Kandidaten. Reflection prüft anschließend die Schnittstelle und schließt abstrakte Klassen aus. Drittanbietermethoden bleiben ohne neue Registrierung automatisch auffindbar. Gespeicherte Konfigurationen und Instanzkennungen bleiben erhalten. Ein fehlendes Versand-SDK unterbricht nicht mehr die übrigen Listenzeilen. Nur zur Laufzeit erzeugte Aliase/Deklarationen benötigen eine bereits geladene Klasse, da ihre Vererbung nicht sicher statisch ermittelbar ist. Die PHP-Erweiterung tokenizer ist erforderlich. Die Tests und ihre Grenzen beschreibt `tests/standalone/README.method-discovery.md`.

## Meldungen zur Bestellaufgabe

Der reguläre Checkout und der Schnellcheckout geben die Übersetzung des vorhandenen Schlüssels `sCommerce::order.success` aus `lang/<locale>/order.php` in allen sechs Paketsprachen zurück. Vorrang haben die aktuelle Sprache, die konfigurierte Ersatzsprache und die Namespace- und JSON-Übersetzungen des Projekts. Fehlt ein geeigneter Text, wird auch ohne CMS-Ersatzsprache Englisch verwendet. Die globalen Übersetzungseinstellungen bleiben unverändert. Die Meldung bestätigt keine Zahlung. Bei der Wiederholung älterer erfolgreicher Anfragen werden unübersetzte Schlüssel übersetzt, ohne den gespeicherten Nachweis zu ändern oder Aktionen erneut auszuführen. Gespeicherte Textmeldungen und Fehlerantworten bleiben erhalten. Eine Migration ist nicht erforderlich. Die Tests und ihre Grenzen beschreibt `tests/standalone/README.order-messages.md`.

## Zahlungsinstanzen als Bestellfilter

Filteroptionen, Auswahl und SQL verwenden den vollständigen Zahlungsschlüssel `key` aus `getIdentifier()` (bei BasePaymentMethod die Kombination aus name und identifier). Konfigurationen mit gleichem Namen bleiben daher getrennt. Anbietereinstellungen können `key` in `getPayments()` oder `getPayment()` nicht überschreiben. Neue URLs übergeben `payment_method[]=card_A&payment_method[]=card_B` und erhalten so die Werte ohne Aufteilung. Alte Einzelschlüssel und CSV-URLs integrierter Methoden wie `payment_method=cash,bank_invoice` bleiben gültig. Ein Basisname wählt keine beliebigen Konfigurationen aus. Änderungen und Zurücksetzen der Menüauswahl erhalten andere Filter und setzen die Seitennavigation zurück. Das Format gespeicherter Schlüssel bleibt unverändert. Eine Migration ist nicht erforderlich. Die Tests und ihre Grenzen beschreibt `tests/standalone/README.order-payment-filter.md`.

## Produktvorschaubilder im Manager

Beide Varianten des Dashboard-Blocks „Top-Produkte“ und die Produktliste verwenden `ManagerProductImage::url()`. Die Liste verwendet die Standardgröße von sGallery (240×120). Das Dashboard fordert 128×112 an. Fehlt das Titelbild, erscheint ein Platzhalter.

Bei sGallery 1.8.1 ohne `spatie/image` erhält der Browser das Originalbild. Um Vorschaubilder zu erzeugen, aktivieren Sie GD und EXIF und installieren Sie `spatie/image` 3.x im Projekt. Bei sGallery 1.9.0 genügt GD, um lokale PNG-Dateien zu skalieren. In Version 1.9.0 lädt der Browser externe Rasterbilder direkt. In Version 1.8.1 mit `spatie/image` verarbeitet sie der Server.

Bei externen SVG-Dateien behält sCommerce die vollständige HTTP(S)-URL einschließlich der Abfrageparameter bei. Dadurch wird verhindert, dass sGallery 1.5.2 der externen URL die Website-URL voranstellt. Blade maskiert den Wert des Attributs `src`. Eine Migration ist nicht erforderlich. Die Datei `tests/standalone/README.manager-product-images.md` beschreibt die Tests im Stammverzeichnis und im Unterverzeichnis unter PHP 8.4, 8.5 und 8.6 sowie deren Grenzen.

## Versionsangaben für APIs

Am 17. Dezember 2026 ist **1.4.2** (`242cf995`) die jüngste veröffentlichte Version. **Version 1.5.0 ist geplant und noch nicht veröffentlicht**. Das Verzeichnis enthält 112 API-Deklarationen mit der Kennzeichnung `@since 1.5.0`. Keine davon ist in einem der 38 geprüften Release-Tags enthalten. Beschreibungen des Verhaltens von 1.5.0 beziehen sich auf die Entwicklungsversion.

`@since` kennzeichnet die erste Version mit der API-Deklaration. Spätere Änderungen der Implementierung ändern diese Versionsangabe nicht. Typisierte Bestell- und Zahlungsereignisse sowie Webhook-Schnittstellen erschienen in **1.3.15**. Bestandsführung, Sendungen, messbare Mengen, Checkout-Kontext und aufgeteilte Warenkorbpositionen kamen in **1.4.0** hinzu, der Adapter für die optionale Galerierichtlinie in **1.4.2**.

Nach Absprache im Team wird veralteter Code drei Minor-Versionen nach der Ankündigung entfernt. `@todo [remove@1.5] Remove in sCommerce v1.5` bezeichnet den vereinbarten Entfernungstermin. Die Versionsangaben von `@deprecated` und die Entfernungstermine bleiben erhalten. Wann ein Kommentar erstmals in Git auftaucht, bestimmt nicht das vereinbarte Ankündigungsdatum.

CSV-Uploads benötigen **sTask ab 2.3.3** mit `TaskUploadStorage` und serverseitigen Upload-Nachweisen. 2.3.2 enthält diesen Dienst nicht. Composer verlangt `^2.3.3`. Die verwendeten Datei- und Builder-APIs sind in **sGallery 1.5.0** enthalten. Die optionale Zugriffsrichtlinie wird nur bei vorhandenem Zugriffsdienst registriert. Belege je Deklaration mit Tags und Commits, korrigierte Versionen und geplante Angaben stehen in [version-history.json](https://github.com/Seiger/sCommerce/blob/1.x/docs/version-history.json).
