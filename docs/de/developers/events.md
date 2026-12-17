---
id: events
title: Ereignisse
sidebar_position: 9
---

> Version 1.5.0 ist geplant und noch nicht veröffentlicht. Siehe [Regeln zur API-Versionskennzeichnung](../developer-guide.md).

Evo implementiert das Beobachtermuster. Sie können Ereignisse in Ihrer Anwendung abonnieren und mit Listenern darauf reagieren. So lassen sich zusätzliche sCommerce-Parameter steuern. Die folgenden Ereignisse sind reserviert.

## Manager-Schnittstelle

### sCommerceManagerAddTabEvent

```php
Event::listen('evolution.sCommerceManagerAddTabEvent', function($params) {
    dd($params);
});
```

## Produktbearbeitung

### sCommerceAfterProductSave

```php
Event::listen('evolution.sCommerceAfterProductSave', function($params) {
    dd($params);
});
```

### sCommerceAfterProductDuplicate

```php
Event::listen('evolution.sCommerceAfterProductDuplicate', function($params) {
    dd($params);
});
```

## Listener registrieren

Registrieren Sie das Plugin im Projekt, bevor das Ereignis ausgelöst wird. Beim Speichern eines Produkts übergibt das Ereignis `product` und `text`. Nutzen Sie für Änderungen am Warenkorb im Browser `sCommerce.onAddedToCart` und `sCommerce.onRemovedFromCart`. Verarbeiten Sie Bestellungen auf dem Server mit Listenern für `sCommerce.OrderCreated` und `sCommerce.OrderUpdated`.

```php
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

Event::listen('evolution.sCommerceAfterProductSave', static function (array $params) {
    Log::info('Product saved', ['product_id' => $params['product']->id]);
});
```

## Preisgestaltung im Warenkorb

`sPriceResolver` ermittelt den Preis zentral für Produktmodell, Katalog, Warenkorb und Checkout. Ist `sPricing` installiert, erhält es den Kontext des aktuellen Benutzers und liefert den jeweils gültigen persönlichen oder kumulativen Preis. Die Seite im Cache bleibt benutzerneutral. Der individuelle Preis gilt nur für die aktuelle Anfrage, sodass andere Benutzer ihn nicht über den gemeinsamen Cache erhalten.

Ist `sPricing` nicht installiert oder liefert es keinen passenden Preis, ermittelt sCommerce den Einzelhandelspreis wie bisher.

- `price_special` gilt, wenn der Wert größer als `0` und kleiner als `price_regular` ist.
- Andernfalls gilt `price_regular`.

Der Server bestimmt den Großhandelspreis unabhängig von den Daten der Frontend-Anfrage. So können Kunden die Preise im Warenkorb und beim Checkout nicht manipulieren.

### Preismodus der Sitzung

Stellen Sie die aktuelle Kundensitzung über die Fassade `sCart` auf Großhandelspreise um.

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setPriceMode('wholesale');
```

So setzen Sie die Sitzung auf die standardmäßig geltenden Einzelhandelspreise zurück.

```php
sCart::clearPriceMode();
```

Für Großhandelspreise gilt dieselbe Regel wie für Einzelhandelspreise.

- `price_opt_special` gilt, wenn der Wert größer als `0` und kleiner als `price_opt_regular` ist.
- Andernfalls gilt `price_opt_regular`.

### Preise mit oder ohne MwSt.

Seit 1.4.0 kann der Shop Preise mit MwSt. (brutto) oder ohne MwSt. (netto) anzeigen. sCommerce speichert die Produktpreise inklusive MwSt. Die Einstellung betrifft nur die Anzeige. Im Warenkorb und beim Checkout gilt immer der gespeicherte Preis.

Die Einstellungen finden Sie unter **Einstellungen → Produkt**.

- **Preise ohne MwSt.** (`product.vat_display_on`, standardmäßig deaktiviert) aktiviert die Funktion. Solange sie deaktiviert ist, bleiben die folgenden Einstellungen ausgeblendet. Alle Preise erscheinen inklusive MwSt., die Anzeigewerte entsprechen den zu zahlenden Preisen und `scommerce/vat-display` antwortet mit `404`.
- **MwSt.-Satz in %** (`product.vat_rate`, Standardwert `0`) gibt den in den Produktpreisen enthaltenen Steuersatz an. Bei `0` sind Netto- und Bruttopreis gleich.
- **Standardpreisanzeige im Shop** (`product.vat_display`, `gross` oder `net`, Standardwert `gross`) legt fest, welche Preise Besucher ohne eigene Auswahl sehen, etwa `net` in einem B2B-Shop. Diese Einstellung betrifft nur das Frontend.
- **Ohne MwSt.** unter **Ansicht der Produktliste** (`products.show_field_price_net`, standardmäßig aktiviert) zeigt in der Produktliste im Manager eine Spalte mit dem Preis abzüglich MwSt. und enthaltener Verbrauchsteuer im Einzelhandel (`sProduct::priceNetTo()`). Die Spalte erscheint nur, wenn Preise ohne MwSt. aktiviert sind.

Die Standardwerte für Produkte, die nach Maß verkauft werden, und die Rundung auf die Schrittweite je Maßeinheit finden Sie auf derselben Seite unter **Messbare Mengen**.

Die Formel für den Nettopreis lautet `round(gross / (1 + rate / 100), 2)`. Templates können die folgenden Werte auslesen.

| Quelle | Schlüssel |
|---|---|
| `sProduct` (Produktseiten) | `$product->displayPrice`, `displayPriceAsFloat`, `displayOldPrice`, `priceNet`, `priceNetAsFloat`, `priceGross`, `priceGrossAsFloat`, `oldPriceNet`, `vatRate`. Mit `$product->vatPricing()` erhalten Sie alle Schlüssel auf einmal. |
| `sCommerce::productCards()` (Listen) | `displayPrice`, `displayOldPrice`, `priceNet`, `priceGross`, die jeweiligen `AsFloat`-Varianten, `vatRate`, `vatDisplay` |
| Positionen in `sCart::getMiniCart()` | dieselben Schlüssel sowie `sumNet`, `sumNetAsFloat`, `displaySum`, `displaySumAsFloat` |
| Summen in `sCart::getMiniCart()` | `totalSumNet`, `totalSumNetFormatted`, `totalSumDisplay`, `totalSumDisplayFormatted`, `vatDisplay` |

Die vorhandenen Schlüssel `price`, `priceAsFloat`, `sum` und `totalSum` enthalten weiterhin die zu zahlenden Beträge. Die Anzeigewerte werden nicht in den Bestellpositionen gespeichert.

So ändern Sie die Preisanzeige für den aktuellen Besucher auf dem Server.

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setVatDisplay('net');   // oder 'gross'
sCart::getVatDisplay();        // 'net'
sCart::clearVatDisplay();      // zurück zur Standardeinstellung des Shops
```

Ein Umschalter im Frontend kann `mode=gross|net` an `scommerce/vat-display` (Route `sCommerce.vatDisplay`) senden. Die Antwort enthält `vatDisplay` und den aktualisierten `miniCart`.

#### sCommerce.ResolveProductVatRate

Gibt einen abweichenden Steuersatz für ein Produkt zurück, etwa einen ermäßigten Satz. Die Ereignisdaten enthalten `product`, `optionId` und `rate` (den Steuersatz des Shops). Es gilt die erste numerische Antwort zwischen `0` und `100` einschließlich. Geben Sie `null` zurück, um den Satz des Shops beizubehalten.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductVatRate', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'BOOK-') ? 10 : null;
});
```

#### sCommerce.ResolveVatDisplay

Überschreibt den Anzeigemodus, etwa um angemeldeten Geschäftskunden Nettopreise anzuzeigen. Die Ereignisdaten enthalten `mode` (Auswahl in der Sitzung oder Standardwert des Shops). Es gilt die erste Antwort mit `gross` oder `net`.

```php
Event::listen('sCommerce.ResolveVatDisplay', function (array $payload) {
    $userId = (int) evo()->getLoginUserID('web');
    return $userId && in_array($userId, config('shop.business_customers', []), true) ? 'net' : null;
});
```

`sCommerce::supportsIntegration('vat-display')` meldet Unterstützung.

#### Verbrauchsteuer im Einzelhandel

Auf bestimmte Waren wie Alkohol, Tabak und Kraftstoff fällt im Einzelhandel eine Verbrauchsteuer an. Sie wird auf den Preis einschließlich MwSt. erhoben und auf dem Kassenbon separat ausgewiesen. Der gespeicherte Preis enthält die Steuer bereits, sodass der zu zahlende Preis gleich bleibt.

- **Verbrauchsteuer im Einzelhandel** (`product.retail_excise_on`, standardmäßig deaktiviert) aktiviert die Funktion. Solange sie deaktiviert ist, berechnet und speichert sCommerce keine Verbrauchsteuer und blendet die Einstellung für den Steuersatz aus.
- **Verbrauchsteuersatz im Einzelhandel in %** (`product.retail_excise_rate`, Standardwert `0`) legt den Satz für den gesamten Shop fest. Üblicherweise bleibt der Wert bei `0` und ein Listener für `sCommerce.ResolveProductRetailExciseRate` liefert den Satz für die betroffenen Produkte. Die Ereignisdaten enthalten `product`, `optionId` und `rate`. Es gilt die erste numerische Antwort zwischen `0` und `100` einschließlich.
- Bei einem gespeicherten Preis P und einem Verbrauchsteuersatz r beträgt die Verbrauchsteuer `round(P × r / (100 + r), 2)`. Der Preis ohne MwSt. enthält dann auch keine Verbrauchsteuer und berechnet sich nach der Formel `round((P − excise) / (1 + VAT / 100), 2)`. Bei 23 % MwSt. und 5 % Verbrauchsteuer enthält ein Preis von 129.15 eine Verbrauchsteuer von 6.15. Der Nettopreis beträgt 100.00.
- Für die Anzeige stehen bei Produkten, Produktkarten in Listen und Warenkorbpositionen `retailExciseRate`, `retailExciseAmount` und `retailExciseAmountAsFloat` zur Verfügung. Warenkorbpositionen enthalten außerdem `sumRetailExcise` und `sumRetailExciseAsFloat`, der Mini-Warenkorb `totalRetailExcise` und `totalRetailExciseFormatted`.
- Für den Kassenbon speichern die betreffenden Bestellpositionen `retail_excise_rate` und `retail_excise_amount` (die im Positionsbetrag enthaltene Verbrauchsteuer). Wenn ein Mitarbeiter im Manager Positionen bearbeitet oder eine Nachbestellung speichert, wird der Betrag neu berechnet. Auf der Bestellseite im Manager und im Ausdruck erscheint er unter **Darin enthaltene Verbrauchsteuer im Einzelhandel**.

```php
Event::listen('sCommerce.ResolveProductRetailExciseRate', function (array $payload) {
    return in_array($payload['product']->sku, ['BEER-05', 'WINE-07'], true) ? 5 : null;
});
```

`sCommerce::supportsIntegration('retail-excise')` meldet Unterstützung.

### sCommerce.ResolveProductDeposit

Gibt das Pfand für Mehrwegverpackungen pro Produkteinheit zurück, etwa das Flaschenpfand. Das Ereignis wird nur ausgelöst, wenn **Pfand für Mehrwegverpackungen** aktiviert ist. Die Ereignisdaten enthalten `product`, `optionId`, `currency` und `deposit` (den Produktwert **Verpackungspfand**, umgerechnet in `currency`). Es gilt die erste nicht negative numerische Antwort. Geben Sie `null` zurück, um den ursprünglichen Wert beizubehalten. Siehe [Pfand für Mehrwegverpackungen](payments/index.md#pfand-für-mehrwegverpackungen).

```php
Event::listen('sCommerce.ResolveProductDeposit', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'WATER-19') ? 250 : null;
});
```

### sCommerce.CheckoutValidationRules

`getValidationRules(array $data, string $context = 'default')` stellt alle Standard-, Liefer- und Pluginregeln zentral zusammen. Der reguläre Checkout prüft Benutzer-, Liefer- und Zahlungsdaten, der Schnellcheckout Menge, Telefonnummer und E-Mail-Adresse. Sind Lieferung oder Zahlung deaktiviert, entfällt die Pflicht, die entsprechende Methode anzugeben. Beide Regelsätze prüfen das Produktarray und verlangen positive ganzzahlige Mengen.

Das Laravel-Ereignis übergibt `data`, `rules` als Referenz und `context` (standardmäßig `default`, für Schnellbestellungen `quick`). Ändern Sie `rules` direkt. Rückgabewerte werden ignoriert. Nachfolgende Listener sehen die bisherigen Änderungen. Eine switch-Anweisung wählt den Basisregelsatz aus. Weitere Kontexte erhalten die Regeln des regulären Checkouts und stehen Plugins zur Verfügung.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.CheckoutValidationRules', function (array $params): void {
    if ($params['context'] === 'default') $params['rules']['user.email'] = 'nullable|email';
    $params['rules']['products'][] = function ($field, $items, $fail) {
        // Projektspezifische Prüfungen. Bei Ablehnung $fail('Meldung') aufrufen.
    };
});
```

`setOrderData()` prüft weiterhin nur die übergebenen Felder. `processOrder()` prüft die auf dem Server vorbereiteten Daten vor dem Speichern und Bezahlen anhand desselben vollständigen Regelsatzes, auch bei einem direkten Aufruf. Beim Schnellcheckout werden der Validator und dieses Ereignis nach der serverseitigen Vorbereitung der Positionen einmal aufgerufen. Die Mengen in der Eingabe und den Positionen bleiben zunächst unverändert. Erst nach erfolgreicher Prüfung werden sie in Ganzzahlen umgewandelt und der Gesamtbetrag für das einzelne Produkt sowie das Pfand berechnet. `products` aus der Anfrage wird ignoriert. Maßgeblich sind das tatsächliche Produkt oder der Warenkorb. Bei Teilformularen ohne Produkte entfällt die Prüfung von products. Das Paket enthält weder ein Attribut für den Mindestwert noch eine eigene projektspezifische Richtlinienklasse.

Ab 1.5.0 prüft sCommerce im Shop vor dem Speichern einer Bestellung die folgenden Bedingungen.

- `processOrder()` berechnet die seit `initCheckout()` gespeicherten Positionen anhand aktueller Preise, Publikationsstatus, Beständen und Währung neu. Bei Änderungen speichert die Methode die aktuellen Positionen und meldet über `error_code` den Fehler `cart_changed` mit den neuen Werten für `products` und `cost`. Der Kunde bestätigt die Bestellung erneut. Bei zu geringem Bestand wird auch für Schnellbestellungen `out_of_stock` zurückgegeben.
- Die Lieferkosten werden bei jedem Aufruf von `setOrderData()` und erneut in `processOrder()` berechnet und aus der für die Liefermethode hinterlegten Währung in die Bestellwährung umgerechnet. Nach einem fehlgeschlagenen Versuch bleiben die Checkout-Daten unverändert. Bei einem erneuten Versuch werden die Lieferkosten daher nie doppelt berechnet.
- Unveröffentlichte Produkte lassen sich weder in den Warenkorb legen noch bestellen. Schnellbestellungen ohne `productId` übernehmen den Warenkorb. Jeder andere Wert als eine ganze Zahl gilt als unbekanntes Produkt. Die Stückzahl ist auf 1 000 000 begrenzt. Ein negativer Preis aus einem Listener verringert die Summe nie.
- Die Routen `scommerce/process-order` und `scommerce/quick-order` geben die Bestellung über `sOrder::toCustomerArray()` zurück, ohne interne Notizen, Verlauf oder `meta`. Pro IP-Adresse sind innerhalb von 10 Minuten `orders.rate_limit` Bestellungen zulässig (Standardwert 10, 0 = unbegrenzt, **Einstellungen → Warenkorb und Bestellungen**). Bei Überschreitung antworten sie mit `429` und `error_code` = `rate_limited`.

Verwenden Sie für diese drei Ereignisse genau die hier angegebenen Namen ohne das Präfix `evolution.`. Die bisherigen Preisereignisse `evolution.sCommerceResolveProductPriceMode` und `evolution.sCommerceResolveProductPrice` werden nicht mehr ausgelöst. Aktualisieren Sie die Listener des Projekts und sPricing zusammen mit sCommerce.

### sCommerce.ResolveProductPriceMode

`sCart` löst dieses Ereignis beim Hinzufügen eines Produkts und beim Abrufen des Mini-Warenkorbs aus, `sCheckout` bei der Preisermittlung für eine Schnellbestellung. Es gilt die erste Antwort mit einer nicht leeren Zeichenfolge. `wholesale` und `opt` werden zu `wholesale` normalisiert, andere Zeichenfolgen zu `auto`. Groß- und Kleinschreibung sowie Leerzeichen am Anfang und Ende spielen keine Rolle. Geben Sie `null` zurück, um den Sitzungsmodus beizubehalten, sofern kein anderer Listener ihn überschreibt. Das Ereignis ändert die Sitzung nicht.

Verwenden Sie dieses Ereignis, um den Sitzungspreismodus für ein bestimmtes Produkt zu überschreiben.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductPriceMode', function(array $payload) {
    $product = $payload['product'];

    if ((int)$product->id === 123) {
        return 'wholesale';
    }

    return null;
});
```

Das Ereignis übergibt folgende Daten.

- `product` enthält das aktuelle Produktmodell.
- `optionId` enthält die ID der Option im Warenkorb.
- `priceMode` enthält den Preismodus der Sitzung vor der produktspezifischen Anpassung.

### sCommerce.ResolveProductPrice

`sPriceResolver::resolve()` löst dieses Ereignis nach der Ermittlung des Grund- oder Aktionspreises aus. Die Daten enthalten `product` (Produktobjekt), `optionId` (Options-ID, Standardwert `0`), `priceMode` (`auto` oder `wholesale`), `currency` (Code der Anzeigewährung) und `pricing` (ursprüngliches Array mit den Schlüsseln `priceMode`, `priceAsFloat`, `oldPriceAsFloat`, `price`, `oldPrice`). Geben Sie Beträge in der Anzeigewährung zurück.

Es gilt die erste Antwort, die eine Zahl oder ein Array ist. Antworten verschiedener Listener werden nicht zusammengeführt. Eine Zahl legt den aktuellen Preis fest und setzt den alten Preis auf `0` zurück. Ein Array ersetzt nur die darin enthaltenen unterstützten Schlüssel. Geben Sie `null` zurück, um den Preis unverändert zu lassen und einem anderen Listener die Preisangabe zu überlassen. Alle Listener werden vor der Auswertung der Antworten aufgerufen. `sPricing` reagiert auf dieses Ereignis und gibt `priceAsFloat` und `oldPriceAsFloat` zurück. Beachten Sie bei weiteren Preisanbietern die Reihenfolge der Registrierung.

Verwenden Sie dieses Ereignis, wenn ein Projekt einen vollständig benutzerdefinierten Preis für ein bestimmtes Produkt festlegen muss.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductPrice', function(array $payload) {
    $product = $payload['product'];

    if ((int)$product->id === 123) {
        return [
            'priceAsFloat' => 77.50,
            'oldPriceAsFloat' => 100.00,
        ];
    }

    return null;
});
```

Der Listener kann einen numerischen Preis oder ein Array mit einem oder mehreren der folgenden Schlüssel zurückgeben.

- `priceMode`
- `price`
- `priceAsFloat`
- `oldPrice`
- `oldPriceAsFloat`

Fehlen formatierte Werte für `price` oder `oldPrice`, formatiert sCommerce die entsprechenden Zahlenwerte.

## Bestellereignisse

Seit 1.3.15 löst das Modell `sOrder` typisierte Bestellereignisse aus. Sie erfassen den Checkout im Shop, Schnellbestellungen, Zahlungsseiten und Callbacks, das Bestellformular im Manager, Massenaktionen, Nachbestellungen und jeden anderen Code, der Bestellungen über Eloquent speichert. Verwenden Sie in neuem Code diese Ereignisse anstelle von `evolution.sCommerceAfterOrderSave`.

Wie die Preis-Ereignisse haben auch diese Namen kein `evolution.`-Präfix. Jeder Listener erhält ein assoziatives Array.

| Ereignis | Auslöser | Zusätzliche Schlüssel |
|---|---|---|
| `sCommerce.OrderCreated` | Bestellung erstellt | keine |
| `sCommerce.OrderUpdated` | Bestellspalten geändert | `changes` |
| `sCommerce.OrderStatusChanged` | `status` geändert | `oldStatus`, `newStatus`, `oldStatusKey`, `newStatusKey` |
| `sCommerce.OrderPaymentStatusChanged` | `payment_status` geändert | `oldPaymentStatus`, `newPaymentStatus`, `oldPaymentStatusKey`, `newPaymentStatusKey` |
| `sCommerce.OrderCancelled` | `status` wurde `ORDER_STATUS_CANCELED` | `previousStatus` |
| `sCommerce.OrderDeleted` | Bestellung logisch (Soft Delete) oder endgültig (Force Delete) gelöscht | `forced` (`false` bei Soft Delete) |

Jedes Ereignis übergibt folgende Daten.

- `event` enthält das Ereignisobjekt (`Seiger\sCommerce\Events\Order*`).
- `order` enthält eine unabhängige `sOrder`-Kopie des Datensatzes zum Zeitpunkt des Commits. Verwenden Sie diese Kopie nur zum Lesen. Speichern Sie sie nicht. Laden Sie die Bestellung erneut, wenn Sie den aktuellen Stand benötigen.
- `orderId`, `orderUuid`, `reference`, `status`, `paymentStatus`, `cost`, `currency`, `isQuick`, `siteKey` (`domain` der Bestellung)
- `environment` hat den Wert `live` bzw. `test` bei Bestellungen über den [vertrauenswürdigen Test-Checkout](#vertrauenswürdiger-bestellkontext).
- `source`, `actorId`, `correlationId`, `causationId`, `integrationActor` beschreiben den Kontext der Änderung (siehe unten).
- `eventId` (UUID v4) und `occurredAt` (UTC, zum Beispiel `2026-10-20T08:15:30.123Z`).

`changes` ordnet jeder geänderten Spalte `['old' => ..., 'new' => ...]` zu. JSON-Spalten werden dekodiert. `updated_at` ist nie enthalten. Statusschlüssel sind sprachunabhängige, aus Konstanten abgeleitete Bezeichner wie `canceled`, `ready_for_shipment`, `paid` oder `authorized`. Sie können sie mit `sOrder::orderStatusKey()` und `sOrder::paymentStatusKey()` abrufen. Ein geänderter Zahlungsstatus ändert nur die Zahlungsinformationen in der Bestellprojektion und belegt keine Abbuchung.

Neue Bestellungen erhalten eine UUID in `s_orders.uuid`, sofern die Spalte existiert. Bei bestehenden Bestellungen wird die UUID nicht nachgetragen. Der Wert kann daher `NULL` bleiben. Die lokale `id` der Bestellung bleibt der stabile Schlüssel für Integrationen. `uuid` und `reference` sind zusätzliche Kennungen.

### Regeln für die Ereigniszustellung

- Ereignisse werden erst nach dem Commit der Datenbanktransaktion ausgelöst. Zurückgerollte Änderungen lösen nie Ereignisse aus.
- Innerhalb eines Ereignisbereichs (Event Scope) werden Ereignisse bis zum Ende des äußersten Bereichs gepuffert. Danach werden sie pro Bestellung zusammengeführt. `OrderCreated` übernimmt spätere Änderungen und enthält den letzten Stand. Mehrere Ereignisse vom Typ `OrderUpdated`, `OrderStatusChanged` oder `OrderPaymentStatusChanged` ergeben je Typ ein Ereignis vom ersten alten bis zum letzten neuen Wert. Ändert sich ein Wert zurück auf seinen Ausgangswert, entfällt diese Änderung. `OrderCancelled` und `OrderDeleted` werden nie zusammengeführt.
- Pro Bestellung gilt die Reihenfolge Erstellung, Aktualisierung, Statusänderung, Änderung des Zahlungsstatus, Stornierung und Löschung. Die Bestellungen behalten die Reihenfolge ihrer ersten Änderung bei.
- Eine Ausnahme in einem Listener wird im Kanal `scommerce` protokolliert. Ein erfolgreicher Checkout oder eine erfolgreiche Aktion im Manager bleibt davon unberührt. Nachfolgende Ereignisse werden weiterhin ausgelöst. Die restlichen Listener des betroffenen Ereignisses werden nach der Ausnahme übersprungen.
- Geben Sie in einem Listener kein `false` zurück. Laravel überspringt sonst die restlichen Listener dieses Ereignisses.
- Direkte Abfragen mit `DB::table('s_orders')->update()` umgehen die Modellereignisse.
- Die Listener laufen im selben PHP-Prozess. Es gibt keine persistente Outbox. Darf eine Integration keine Änderungen verlieren, braucht sie einen eigenen dauerhaften Speicher und einen regelmäßigen Datenabgleich.

### Ereigniskontext

`Seiger\sCommerce\Events\EventScope` teilt den Listenern mit, wer die Änderung vorgenommen hat. sCommerce verwendet für `source` die Werte `storefront`, `storefront_quick`, `storefront_pay`, `payment_callback`, `manager`, `manager_bulk_status`, `manager_bulk_menu`, `manager_repeat`, `manager_payment_action`, `manager_container_return`, `manager_shipment`, `offline_settlement` und `system` (die Standardeinstellung, wenn kein Bereich geöffnet ist).

Code, der Bestellungen für eine Integration speichert, sollte einen eigenen Ereignisbereich öffnen. So können Listener Änderungen ignorieren, die sie selbst ausgelöst haben.

```php
use Seiger\sCommerce\Events\EventScope;

EventScope::run('erp', 0, function () use ($order) {
    $order->status = \Seiger\sCommerce\Models\sOrder::ORDER_STATUS_SHIPPED;
    $order->save();
}, correlationId: $flowId, causationId: $remoteEventId, integrationActor: 'erp-sync');
```

`correlationId` und `causationId` sind opake Zeichenfolgen mit bis zu 64 Zeichen. Verschachtelte Bereiche erben die Werte für Akteur, Korrelation, Ursache und Integrationsakteur, sofern diese nicht angegeben sind. `EventScope::run()` schließt den Bereich immer. Wenn Sie `EventScope::begin()` verwenden, rufen Sie `end()` in einem `finally`-Block auf.

### Beispiel für einen Listener

Legen Sie die Listener in `core/custom/packages/main/plugins/sCommerceEvents.php` ab, sofern der Service Provider des Pakets main diesen Ordner lädt.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.OrderStatusChanged', function (array $payload) {
    if ($payload['integrationActor'] === 'erp-sync') {
        return; // Rückmeldung zur eigenen Änderung ignorieren.
    }

    if ($payload['newStatusKey'] === 'canceled') {
        // Externes System über $payload['orderId'] und $payload['orderUuid'] informieren.
    }
});
```

### Unterstützung erkennen

Prüfen Sie direkt, ob die Funktion verfügbar ist. Ein Versionsvergleich ist dafür nicht erforderlich.

```php
use Seiger\sCommerce\sCommerce;

$supported = class_exists(sCommerce::class)
    && defined(sCommerce::class . '::INTEGRATION_EVENTS_VERSION')
    && sCommerce::supportsIntegration('order-events');
```

`sCommerce::INTEGRATION_EVENTS_VERSION` (derzeit `1`) ändert sich nur bei inkompatiblen Änderungen an den Ereignisdaten. `sCommerce::integrationFeatures()` liefert die verfügbaren Funktionsschlüssel, etwa `line-identity`, `fulfilment-modes`, `line-tax-data` und `checkout-context`.

## Ereignisse im Zahlungsjournal

Seit 1.3.15 löst jeder Schreibvorgang im Zahlungsjournal (`s_order_payments`) ein Ereignis aus, unabhängig vom aufrufenden Code. Wie bei Bestellereignissen erfolgt die Zustellung erst nach dem Commit, nie bei zurückgerollten Änderungen und mit demselben Ereigniskontext. Zahlungsereignisse werden nie zusammengeführt.

| Ereignis | Auslöser | Zusätzliche Schlüssel |
|---|---|---|
| `sCommerce.PaymentRecorded` | Journaleintrag erstellt | keine |
| `sCommerce.PaymentStatusChanged` | `status` eines Journaleintrags geändert | `oldStatus`, `newStatus` |

Jedes Ereignis übergibt folgende Daten.

- `event` und `payment` (eine unabhängige Kopie von `sOrderPayment` nur zum Lesen)
- `paymentId`, `orderId`, `orderUuid`, `sequence`, `kind`, `status`, `provider`, `providerRef`, `parentProviderRef`, `metadata`
- `amount` und `amountMinor` (Ganzzahl in der kleinsten Währungseinheit, etwa Cent) sowie `currency`
- die Kontextschlüssel `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` und `occurredAt`.

Ändert sich dadurch auch der Zahlungsstatus der Bestellung, wird anschließend `sCommerce.OrderPaymentStatusChanged` ausgelöst. `sCommerce::supportsIntegration('payment-ledger-api')` zeigt an, ob die Funktion verfügbar ist. Die API für Schreibzugriffe auf das Journal ist unter [Zahlungen erfassen](payments/index.md#zahlungen-erfassen-journal-api) beschrieben.

## Ereignis für den Zahlungsplan

### sCommerce.ResolvePaymentSchedule

Dieses Ereignis wird für jede neue Bestellung (regulärer Checkout und Schnellbestellung) einmal vor dem ersten Speichern ausgelöst. Ein Listener kann den Bestellbetrag in eine Anzahlung und eine Restzahlung aufteilen.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolvePaymentSchedule', function (array $payload) {
    // $payload['order'] ist das noch nicht gespeicherte sOrder-Objekt. $payload['schedule'] wird als Referenz übergeben.
    $payload['schedule'] = [
        ['kind' => 'deposit', 'amount' => 30, 'due' => 'checkout'],
        ['kind' => 'final', 'amount' => $payload['order']->cost - 30, 'due' => 'manual'],
    ];
});
```

Ohne Listener bleibt der Zahlungsplan leer und der Gesamtbetrag wird wie bisher abgebucht. Unter [Zahlungspläne](payments/index.md#zahlungspläne-anzahlung-und-restzahlung) erfahren Sie, wie die Teilbeträge aufgebaut sind und wie die Zahlungsmethoden `payment_request` erhalten.

## Bestellpositionen, Abwicklung und Steuern

Seit 1.4.0 durchläuft jede neue Bestellung vor dem ersten Speichern der Reihe nach die Hooks `sCommerce.ResolveCheckoutContext`, `sCommerce.ResolveOrderTaxes`, `sCommerce.BeforeOrderCreate` und `sCommerce.ResolvePaymentSchedule`. Nach dem Commit folgt `sCommerce.OrderCreated`.

### sCommerce.ResolveLineIdentity

`OrderLineIdentity::resolve()` löst dieses Ereignis für jede neue Bestellposition aus. Das gilt für Warenkorbpositionen, Schnellbestellungen eines einzelnen Produkts, die Produktsuche im Manager und Positionen aus dem Manager oder aus Nachbestellungen, die noch keine eigene Identität haben. Die Ereignisdaten enthalten `product`, `optionId` (ID der Warenkorboption, `0` = keine Option) und `identity` als Referenz.

Listener können nur `sku` (die tatsächlich verwendete SKU, etwa die einer Variante) und `gtin` ändern. Anschließend stellt sCommerce `line_key`, `product_id`, `option_id` und `product_sku` wieder her, sodass Listener sie nicht verfälschen können. Alle Schlüssel sind unter [Gespeicherte Bestellposition](integration.md#gespeicherte-bestellposition) beschrieben.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveLineIdentity', function (array $payload) {
    if ($payload['optionId'] === 3) {
        $payload['identity']['sku'] = $payload['product']->sku . '-RED';
    }
});
```

### sCommerce.ResolveProductFulfilment

`sProduct::fulfilment($optionId)` löst dieses Ereignis aus. Die Daten enthalten `product`, `optionId` und `fulfilment` (`['shipping' => bool, 'inventory' => bool]`). Produkte der Typen **Virtuell** und **Dienstleistung** erfordern standardmäßig weder Versand noch Bestandsführung. Für alle anderen Produkte gilt beides. Aktivieren Sie die Typen in den Produkteinstellungen unter **Verfügbare Typen**, damit Sie sie beim Produkt auswählen können.

Die erste Antwort in Form eines Arrays überschreibt die Standardwerte der enthaltenen Schlüssel. Für fehlende Schlüssel gilt weiterhin der Standardwert. Geben Sie `null` zurück, um die Vorgaben beizubehalten.

```php
Event::listen('sCommerce.ResolveProductFulfilment', function (array $payload) {
    if ($payload['product']->sku === 'GIFT-CARD') {
        return ['shipping' => false];
    }
    return null;
});
```

Jede Warenkorb- und Bestellposition speichert das Ergebnis als `requires_shipping` und `tracks_inventory`.

- Der Warenkorb begrenzt die Menge nur bei bestandsgeführten Positionen auf den verfügbaren Bestand. Eine Dienstleistung mit Bestand `0` kann daher bestellt werden.
- Ist `basic.deliveries_on` aktiviert, verlangt der Checkout nur dann eine Liefermethode, wenn mindestens eine Position versendet werden muss. Andernfalls entfällt die Regel `delivery.method` bereits vor `sCommerce.CheckoutValidationRules`. Es fallen keine Lieferkosten an und die Bestellung speichert `delivery_info = {"method": "", "required": false, "cost": 0}`.
- `sCheckout::requiresDelivery()` gibt an, ob eine Lieferung erforderlich ist. `initCheckout()` gibt das Ergebnis als `requiresDelivery` zurück, damit das Template den Lieferschritt ausblenden kann.

Bei Bestellungen aus der Zeit vor 1.4.0 fehlen diese Kennzeichen. Ihre Positionen gelten als versandpflichtig und bestandsgeführt.

### sCommerce.ResolveOrderTaxes

Das Ereignis wird für jede neue Bestellung (regulärer Checkout und Schnellbestellung) einmal vor dem ersten Speichern ausgelöst. Ein Listener liefert die Steuerbeträge. sCommerce berechnet sie nie selbst. Die Ereignisdaten enthalten `order` (das noch nicht gespeicherte `sOrder`-Objekt), `lines` und `totals` (beide als Referenz) sowie `source` (`storefront` oder `storefront_quick`).

Listener können in jeder Position von `lines` die folgenden optionalen Schlüssel setzen.

| Schlüssel | Typ |
|---|---|
| `tax_rate` | float, Prozentsatz |
| `tax_code` | string, bis zu 32 Zeichen |
| `unit_price_net` | float, Stückpreis ohne Steuer |
| `unit_price_gross` | float, Stückpreis mit Steuer |
| `tax_amount` | float, Steuerbetrag der gesamten Position |
| `prices_include_tax` | bool |
| `retail_excise_amount` | float, im Positionsbetrag enthaltene Verbrauchsteuer im Einzelhandel |

`totals` wird in der Spalte `s_orders.totals` gespeichert. Unterstützt werden `subtotal_net`, `subtotal_gross`, `shipping_net`, `shipping_gross`, `shipping_tax_rate`, `discount_gross`, `tax_total`, `grand_total`, `retail_excise_total` (float) und `prices_include_tax` (bool). Bei Positionen mit Verbrauchsteuer im Einzelhandel setzt sCommerce `retail_excise_amount` vor diesem Ereignis. Listener können den Wert daher lesen und ersetzen.

Werte mit falschem Typ, andere Schlüssel, zusätzliche Positionen sowie Preis- und Mengenänderungen werden ignoriert. `cost` der Bestellung bleibt unverändert. Weicht `totals.grand_total` um mehr als `0.01` davon ab, wird im Kanal `scommerce` eine Warnung protokolliert. Ohne Listener bleibt `totals` auf `NULL` und die Positionen bleiben unverändert.

```php
Event::listen('sCommerce.ResolveOrderTaxes', function (array $payload) {
    foreach ($payload['lines'] as &$line) {
        $line['tax_rate'] = 23;
        $line['unit_price_gross'] = (float) $line['priceAsFloat'];
        $line['unit_price_net'] = round($line['unit_price_gross'] / 1.23, 2);
        $line['prices_include_tax'] = true;
    }
    unset($line);
    $payload['totals'] = ['grand_total' => (float) $payload['order']->cost, 'prices_include_tax' => true];
});
```

### sCommerce.BeforeOrderCreate

Dieses Ereignis wird unmittelbar vor dem ersten Speichern einer regulären Bestellung oder Schnellbestellung ausgelöst. Die Daten enthalten `order` (das ungespeicherte `sOrder`-Objekt), `data` (Checkout-Daten ohne clientseitige Umgebungskennzeichen) und `source`. Listener können Bestellattribute setzen. Speichern Sie projektbezogene Felder wie das Buchungsdatum oder die Einsatzadresse in der JSON-Spalte `s_orders.meta`. Auf der Bestellseite im Manager ist `meta` schreibgeschützt.

```php
Event::listen('sCommerce.BeforeOrderCreate', function (array $payload) {
    $meta = $payload['order']->meta ?? [];
    $meta['booking'] = ['date' => $payload['data']['booking_date'] ?? '', 'slot' => '09:00-11:00'];
    $payload['order']->meta = $meta;
});
```

`meta.integration` ist für den Checkout-Kontext reserviert (siehe unten). Listener können diesen Wert nicht ändern.

## Vertrauenswürdiger Bestellkontext

Die Website bleibt im Livebetrieb. Vertrauenswürdige Benutzer, etwa mit einem QA-Konto, können Testbestellungen aufgeben, während alle anderen Besucher regulär einkaufen. sCommerce bestimmt die Umgebung jeder neuen Bestellung auf dem Server. Kundeneingaben haben darauf keinen Einfluss.

### sCommerce.ResolveCheckoutContext

Der Checkout im Shop (`processOrder()`) und Schnellbestellungen lösen dieses Ereignis vor der Prüfung der Zahlungsmethode, vor dem Speichern der Bestellung und vor jeder Zahlung oder E-Mail aus. Die Daten enthalten `data` (Checkout-Daten), `source` und `context` als Referenz. Der Standardkontext lautet `['environment' => 'live', 'actorId' => <logged-in web or manager user id, 0 for guests>]`.

Nach der serverseitigen Prüfung der Benutzerrechte kann ein Listener folgende Werte setzen.

- `environment` erlaubt `live` oder `test`.
- `reference` ist eine opake Zeichenfolge oder ein Array mit bis zu 2 KB, etwa für die zu verwendende Sandbox-Verbindung.
- `testRecipients` enthält die E-Mail-Adressen für Nachrichten zur Testbestellung.
- `refusal` enthält eine Nachricht für den Kunden. Der Checkout endet vor dem Anlegen der Bestellung, der Zahlung und dem E-Mail-Versand, etwa wenn sich eine Testzahlung beim gewählten Zahlungsdienst nicht isolieren lässt.

sCommerce prüft anschließend den Kontext und lehnt alle anderen Umgebungen ab, ohne auf den Livebetrieb zurückzufallen. Gäste erhalten nie `test`. `actorId` und `source` stammen immer aus der Anfrage. Bevor Listener und Zahlungsmethoden die Daten erhalten, entfernt sCommerce alle Schlüssel, mit denen der Client eine Umgebung vorgeben könnte (`environment`, `test`, `is_test`, `test_mode`, `sandbox`, `livemode`, `checkout_context`, `meta`, `integration` und die jeweiligen camelCase-Varianten).

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveCheckoutContext', function (array $payload) {
    $userId = $payload['context']['actorId'];
    if ($userId > 0 && in_array($userId, config('shop.test_users', []), true)) {
        $payload['context']['environment'] = 'test';
        $payload['context']['reference'] = ['connection' => 'stripe-sandbox'];
        $payload['context']['testRecipients'] = ['qa@example.com'];
    }
});
```

Der Kontext wird einmal in `s_orders.meta.integration` gespeichert. Spätere Änderungen, Abmeldungen und Rollenwechsel ändern ihn nicht. Lesen Sie ihn mit `CheckoutContext::of($order)`. Ohne gespeicherten Kontext gilt `live`.

- Zahlungsmethoden erhalten den Kontext als `checkout_context` in `processPayment()`, sowohl beim Checkout als auch über Zahlungslinks, die `order` übergeben. Wer den Link öffnet, spielt keine Rolle. Wählen Sie die Sandbox- oder Live-Zugangsdaten ausschließlich anhand dieses Kontexts.
- E-Mails zu Testbestellungen gehen ausschließlich an `testRecipients` und niemals an den Shop oder den Kunden. Ist die Liste leer, wird keine E-Mail versendet.
- Testbestellungen sind von der Offline-Verbuchung, den Dashboard-Kennzahlen und der Bestellliste ausgeschlossen. Über den Link **Testbestellungen** in der Bestellliste lassen sie sich anzeigen. Jede Testbestellung trägt das Kennzeichen **TEST**.
- Die Scopes `sOrder::live()` und `sOrder::test()` filtern Abfragen. `$order->isTest()` prüft eine einzelne Bestellung. Bestellereignisse übergeben `environment`.
- Weicht `metadata.environment` eines Journaleintrags von der Bestellumgebung ab, wird der Eintrag abgelehnt (siehe [Zahlungen erfassen](payments/index.md#metadaten)).

Testkontexte benötigen die Spalte `s_orders.meta`. Führen Sie die sCommerce-Migrationen aus. Ohne diese Spalte werden Testbestellungen abgelehnt, während der reguläre Checkout weiterhin funktioniert. `sCommerce::supportsIntegration('checkout-context')` zeigt an, ob die Funktion verfügbar ist.

## Versandereignisse

### sCommerce.ShipmentUpdated

Seit 1.4.0 wird `sCommerce.ShipmentUpdated` beim Erstellen einer Sendung und bei Änderungen an Status, Sendungsnummer, Tracking-Link, Versanddienstleister, Service, Positionen oder Datumsangaben ausgelöst. Wie bei Bestellereignissen erfolgt die Zustellung erst nach dem Commit und mit dem Kontext des Ereignisbereichs. Versandereignisse werden nie zusammengeführt. Erneutes Speichern unveränderter Daten löst kein Ereignis aus.

Das Ereignis übergibt folgende Daten.

- `event` und `shipment` (eine unabhängige Kopie von `sOrderShipment` nur zum Lesen)
- `shipmentId`, `shipmentUuid`, `sequence`, `orderId`, `orderUuid`, `environment` (`live` oder `test`, aus der Bestellung)
- `created` (Bool), `oldStatus` (`null` bei der Erstellung) und `newStatus`
- `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `shippedAt`, `deliveredAt` (UTC, z. B. `2026-10-21T08:00:00Z`), `metadata`
- `fullyShipped` und `fullyDelivered` geben an, ob bereits alle versandpflichtigen Produkte der Bestellung in versendeten bzw. zugestellten Paketen enthalten sind.
- `shipmentSource` und `externalRef` bezeichnen das System, das die Sendung erfasst hat, und die ID der Sendung in diesem System.
- Die Kontextschlüssel sind `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` und `occurredAt`. Wie bei allen Ereignissen bezeichnet `source` den Ereignisbereich. Die Quelle der Sendung steht in `shipmentSource`.

Das Versandereignis wird vor den dadurch verursachten Bestellereignissen ausgelöst, etwa vor `sCommerce.OrderStatusChanged` beim Wechsel zu *Versendet*. Die API ist unter [Sendungen und Sendungsverfolgung](deliveries.md#sendungen-und-sendungsverfolgung-api-und-ereignisse) beschrieben. `sCommerce::supportsIntegration('shipments')` zeigt an, ob die Funktion verfügbar ist.

## Bestandsereignisse

### sCommerce.ResolveProductStock

Seit 1.4.0 fragt der Warenkorb bei `Seiger\sCommerce\Services\StockResolver::available()` ab, wie viele Einheiten eines Produkts er aufnehmen kann. Es gilt die erste Ganzzahl, die ein Listener für `sCommerce.ResolveProductStock` zurückgibt. Bei `null` kommt der nächste Listener zum Zug. Die Daten enthalten `product`, `modificationId` (immer `0`, da die ID einer Warenkorboption keine Modifikation bezeichnet), `quantity` (lokaler Wert von `s_products.inventory`) und `context` (`optionId` und die angeforderte `quantity`). Ein registrierter Bestandsanbieter wird vor den Listenern abgefragt. Bleiben alle Antworten aus, gilt der lokale Bestand.

```php
Event::listen('sCommerce.ResolveProductStock', function (array $payload) {
    return $payload['product']->sku === 'GIFT-CARD' ? 1000 : null;
});
```

### Bestandsanbieter

Ein Paket kann ein externes System wie ein ERP als Bestandsquelle einbinden. Registrieren Sie dazu `Seiger\sCommerce\Interfaces\StockProviderInterface` im Service Provider des Pakets mit `app()->bind(StockProviderInterface::class, ErpStock::class)`. Es wird höchstens ein Anbieter verwendet.

- `available(sProduct $product, int $modificationId = 0, array $context = []): ?int` liefert die verfügbare Menge oder `null`. Im zweiten Fall kommen zunächst die Listener und anschließend der lokale Bestand zum Einsatz.
- `commit(sOrder $order): bool` und `release(sOrder $order): bool` werden aufgerufen, wenn die Bestandsabbuchung für Bestellungen aktiviert ist (siehe [Konfiguration](../configuration.md#lagerbestand)). Geben Sie `true` zurück, wenn der Anbieter die Bestellung verarbeitet hat. sCommerce lässt den lokalen Bestand dann unverändert. Für die Rückbuchung ist immer das System zuständig, das den Bestand abgebucht hat. Lokale Abbuchungen macht sCommerce daher ohne Anfrage beim Anbieter rückgängig.
- Nach einem Fehler oder Ausfall können beide Methoden erneut ausgeführt werden. Sie müssen pro Bestellung idempotent sein, etwa mit der Bestell-UUID als Schlüssel.

### Lagerbestand aktualisieren

`Seiger\sCommerce\Services\StockWriter::set($productOrId, $quantity, 0, 'erp', $availability)` setzt den Bestand eines Produkts und optional dessen Verfügbarkeit (`0` nicht verfügbar, `1` auf Lager, `2` auf Bestellung). Eine GROUP-Variante hat einen eigenen Produktdatensatz. Übergeben Sie das Produkt der Variante. Werte für `modificationId` ungleich 0 werden abgelehnt, weil die Datensätze in `s_product_modifications` keine eigene Identität haben. Das Speichern unveränderter Werte löst kein Ereignis aus. Der Kern speichert keine Bestände im Cache und leert daher auch keinen Cache. Listener für `sCommerce.ProductStockChanged` können ihre eigenen Caches leeren.

### sCommerce.ProductStockChanged

Seit 1.4.0 wird `sCommerce.ProductStockChanged` bei jeder Änderung an `s_products.inventory` oder `s_products.availability` ausgelöst, ob über das Produktformular, einen CSV-Import, `StockWriter` oder die Bestandsabbuchung für eine Bestellung. Wie bei Bestellereignissen erfolgt die Zustellung erst nach dem Commit und mit dem Kontext des Ereignisbereichs. Änderungen eines Produkts innerhalb desselben Bereichs werden vom ersten alten bis zum letzten neuen Wert zusammengefasst. Bleibt dabei keine Änderung übrig, entfällt das Ereignis.

Die Daten enthalten `event`, `productId`, `modificationId` (immer `0`), `sku`, `oldQuantity`, `newQuantity`, `oldAvailability`, `newAvailability` und `stockSource` (Schreibquelle `manager`, `import`, `order`, die an `StockWriter` übergebene Quelle oder bei anderen Modelländerungen die Quelle des Ereigniskontexts) sowie die Kontextschlüssel `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` und `occurredAt`. Bestandsabbuchungen und Rückbuchungen für Bestellungen laufen in einem Ereignisbereich mit der Quelle `inventory`.

Für Produkte, die nach Gewicht, Länge, Volumen oder Stückzahl verkauft werden, gelten bei der Bestandsführung, in Ereignissen, bei Abbuchungen und für `available()` des Anbieters immer die Basiseinheiten Gramm, Millimeter, Milliliter oder Stück. Siehe [Messbare Mengen](measured-quantities.md#bestand-und-lieferungen).

### Bestandsänderungen bei der Bearbeitung einer Bestellung

Seit 1.4.0 passt sCommerce lokal abgebuchte Bestände noch in derselben Anfrage an, wenn im Manager die Produkte einer Bestellung geändert werden. `StockCommitter::adjust($order)` bucht bei geänderten, neuen und entfernten Positionen die Differenz ab oder zurück. Das gilt für Stückware ebenso wie für Messware und deren tatsächliche Mengen. Reicht der Bestand für eine Erhöhung nicht aus, wird die Änderung nicht gespeichert. Bei Abbuchungen durch einen Bestandsanbieter entfällt die lokale Anpassung. Der Anbieter erhält `sCommerce.OrderUpdated`. Eine spätere Rückbuchung stellt genau die angepassten Mengen wieder her. Vor 1.4.0 hatten Änderungen im Manager keinen Einfluss auf den abgebuchten Bestand.

`sCommerce::supportsIntegration('stock-provider')` meldet Unterstützung.

## Warenkorbpositionen aufteilen

### sCommerce.SplitCartLine

Seit 1.4.0 kann ein Listener eine Warenkorbposition (Produkt mit Option und Menge) in mehrere Bestellpositionen mit unterschiedlichen Preisen aufteilen. sCommerce führt selbst keine Chargen. Über dieses Ereignis kann ein Paket zur Chargenverwaltung oder ein ERP-Adapter eigene Regeln anwenden. Typische Anwendungsfälle sind die folgenden.

- Bei verbrauchsteuerpflichtigen Waren mit festem Preis je Charge werden zunächst die Einheiten der älteren Charge zu deren Preis verkauft. Erst dann wird die nächste Charge angebrochen.
- Bei verderblichen Waren werden zuerst die Einheiten einer Charge kurz vor Ablauf der Haltbarkeit (Datum und Uhrzeit) zum reduzierten Preis verkauft. Für die übrigen Einheiten derselben Position gilt der reguläre Preis.
- Müssen Waren aus derselben Charge stammen, etwa Fliesen eines Farbtons, gibt der Listener die Charge in der Position an.

Warenkorb, Checkout und Schnellbestellung eines einzelnen Produkts lösen das Ereignis nach der Preisermittlung für jeden Eintrag aus. Es enthält `product`, `optionId`, `quantity` (bei Messware in Basiseinheiten), `currency` und `pricing` (ermittelter Preis, siehe [sCommerce.ResolveProductPrice](#scommerceresolveproductprice)). Der erste Listener, der ein Array zurückgibt, entscheidet. Mit `null` bleibt der Eintrag ungeteilt.

Die Antwort ist eine Liste von Teilen. Ihre Mengen müssen zusammen die ursprüngliche Positionsmenge ergeben.

| Schlüssel | Erforderlich | Bedeutung |
|---|---|---|
| `key` | Ja | Innerhalb der Position eindeutig. Zulässig sind 1 bis 40 Zeichen aus Buchstaben, Ziffern, `.`, `_` oder `-`, etwa `lot-11`. |
| `quantity` | Ja | Positive Ganzzahl |
| `priceAsFloat` | Nein | Stückpreis in `currency`. Fehlt die Angabe, gilt der Preis der ursprünglichen Position. |
| `oldPriceAsFloat` | Nein | Durchgestrichener ursprünglicher Preis bei einer Preisreduzierung. Nur zusammen mit `priceAsFloat` zulässig, standardmäßig nicht gesetzt. |
| `label` | Nein | Text bis zu 255 Zeichen für Kunden und Manager, z.B. `Best before 27.10 18:00` |
| `allocation` | Nein | Als JSON kodierbares Array, das unverändert in der Bestellposition gespeichert wird, etwa Chargen-IDs und Mengen |

Jede ungültige Antwort, etwa eine abweichende Gesamtmenge, ein doppelter Schlüssel oder ein negativer Preis, löst `UnexpectedValueException` aus. So führt ein Fehler im Listener nie zu einem Verkauf zum falschen Preis.

```php
use Illuminate\Support\Facades\Event;
use Seiger\sCommerce\Cart\CartLineParts;

Event::listen(CartLineParts::EVENT, function (array $payload) {
    $lots = MyLots::sellable($payload['product']->id); // älteste zuerst, jeweils mit id, quantity, price und markdown
    if ($lots === []) {
        return null;
    }
    $parts = [];
    $left = $payload['quantity'];
    foreach ($lots as $lot) {
        $units = min($left, $lot->quantity);
        if ($units > 0) {
            $parts[] = array_filter([
                'key' => 'lot-' . $lot->id,
                'quantity' => $units,
                'priceAsFloat' => $lot->markdown ?? $lot->price,
                'oldPriceAsFloat' => $lot->markdown !== null ? $payload['pricing']['priceAsFloat'] : null,
                'label' => $lot->markdown !== null ? 'Mindestens haltbar bis ' . $lot->expiresAt->format('d.m H:i') : null,
                'allocation' => ['lots' => [['id' => $lot->id, 'quantity' => $units]]],
            ], static fn ($value) => $value !== null);
            $left -= $units;
        }
    }

    return $parts;
});
```

Jeder Teil erhält eine eigene Zeile im Warenkorb und in der Bestellung.

- Der Schlüssel `line_key` hat die Form `{productId}:{optionId}:{key}`, zum Beispiel `5:0:lot-11`.
- Preis, Summe, MwSt. und Pfandwerte werden für jeden Teil gesondert berechnet. Die angegebenen Tauschverpackungen werden der Reihe nach auf die Teile verteilt.
- Jede Zeile enthält `part_key` sowie, sofern angegeben, `part_label` und `allocation`. In Bestell-E-Mails, der Bestellansicht im Manager und im Ausdruck erscheint `part_label` unter dem Produktnamen.
- Nur im Warenkorb steht `cart_quantity` für die Gesamtmenge der ursprünglichen Position. Bei einer Mengenänderung an einer geteilten Zeile muss das Eingabefeld diese Gesamtmenge senden, da `sCart::addProduct()` die Menge der gesamten Position festlegt. `cart_quantity` wird in Bestellungen nicht gespeichert.

Vor dem Speichern der Bestellung berechnet der Checkout die Preise aller Positionen erneut. Hat sich die Aufteilung inzwischen geändert, etwa weil eine Charge ausverkauft ist, weichen die Zeilenschlüssel oder Preise ab. Der Kunde erhält dann `cart_changed` mit den neuen Positionen und dem neuen Gesamtbetrag.

Der Listener muss auch die übrigen Chargenregeln aufeinander abstimmen.

- **Bestand.** Über `sCommerce.ResolveProductStock` oder einen Bestandsanbieter geben Sie die verkaufbare Menge zurück.
- **Katalogpreis.** Geben Sie für Produktkarten über `sCommerce.ResolveProductPrice` den Preis der ersten Einheit zurück.
- **Bestand abbuchen.** Ein Anbieter mit `StockProviderInterface` liest `allocation` aus den Bestellpositionen und bucht den Bestand pro Charge ab. sCommerce wertet diese Aufteilung nicht aus und fasst die Teilmengen eines Produkts bei der lokalen Abbuchung wie bisher zusammen.

Die Teilschlüssel verbleiben auf dem Server. Beim Speichern einer Bestellung im Manager behalten bestehende Zeilen die unter ihrem Schlüssel gespeicherten Werte `part_key`, `part_label` und `allocation`. Der zugehörige Schlüssel ist `line_key`. Im Manager hinzugefügte Zeilen haben diese Werte nicht. Eine Mengenänderung an einer aufgeteilten Zeile lässt deren Zuordnung unverändert. Der Bestandsanbieter erhält `sCommerce.OrderUpdated`. Nachbestellungen übernehmen die gespeicherten Preise und Beschriftungen, verwerfen jedoch `allocation`.

`sCommerce::supportsIntegration('line-parts')` meldet Unterstützung.

## Zusätzliche Manager- und Frontend-Events

Registrieren Sie Listener für Manager-Ereignisse mit dem Präfix evolution. Preisereignisse verwenden die exakten Namen sCommerce.* ohne dieses Präfix. Nutzen Sie im Frontend die folgenden Callbacks. Die Antwortstruktur hängt vom jeweiligen Vorgang ab.

- `evolution.sCommerceManagerTabsEvent`
- `evolution.sCommerceManagerSettingsSaveEvent`
- `evolution.sCommerceAfterProductContentSave`
- `evolution.sCommerceAfterOrderSave` ist ein veraltetes Ereignis, das nur im Manager ausgelöst wird. Es folgt auf das erfolgreiche Speichern im Bestellformular, eine Massenänderung des Status, die Massenaktion „Als bezahlt markieren“ oder eine Nachbestellung. Die gespeicherte Bestellung wird als `item` übergeben. Für Bestellungen über den Shop verwenden Sie die oben beschriebenen Bestellereignisse, da dieses Ereignis dort nicht ausgelöst wird.

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## sCommerce.ResolveCurrencies

Über dieses Ereignis können Sie das Währungsverzeichnis erweitern, ersetzen oder filtern, ohne `config/currencies.php` zu bearbeiten. Fehlt der Cache-Eintrag, lädt sCommerce das ISO-Verzeichnis, ruft die Listener in der Reihenfolge ihrer Registrierung auf, wendet die Projekteinstellungen unter `sCommerce.currencies.<alpha>` an und speichert die vollständige Liste für etwa einen Monat im Cache. Jeder Listener erhält `['currencies' => Collection]` mit dem Ergebnis des vorherigen Listeners und gibt eine neue Collection oder null zurück. Der Filter `getCurrencies($where)` wird nach dem Zwischenspeichern angewendet.

Dieser Listener fügt eine eigene Währung hinzu.

```php
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
// Vor der ersten Währungsabfrage im Service Provider des Projekts registrieren.
Event::listen('sCommerce.ResolveCurrencies', static function (array $payload): Collection {
    return $payload['currencies']->concat([[
        'name' => 'Euro Walraven',
        'alpha' => 'EUR_WAL',
        'numeric' => null,
        'symbol' => '€',
        'position' => 'before',
        'show' => 1,
        'thousands' => '&nbsp;',
        'decimals' => '.',
        'exp' => 2,
        'country' => [],
    ]]);
});
```

Die Einstellungen gelten auch für hinzugefügte Währungen. So überschreibt `currencies.EUR_WAL.symbol` das vom Listener gesetzte Symbol. Listener laufen nur beim Aufbau des gemeinsamen Caches und dürfen weder vom Benutzer noch von der Sitzung oder Anfrage abhängen. Registrieren Sie sie vor dem ersten Zugriff auf das Verzeichnis. Leeren Sie den Cache weder bei jeder Anfrage noch innerhalb des Listeners. Nutzen Sie nach Änderungen an Listenerdaten, Einstellungen oder Code die Systemfunktion zum Leeren des Caches. Die nächste Anfrage baut das Verzeichnis neu auf. Eine bereits geladene Instanz behält ihre Liste bis zum Ende der Anfrage im Speicher.

Das Ereignis erweitert nur das Verzeichnis. Für den Preisimport in eigenen Währungen müssen auch die API-Validierung, die Speicherung in sPricing und die Umrechnung deren Codes unterstützen. Leeren Sie nach dem Einrichten des Listeners den bisherigen Währungscache. Andernfalls werden die Listener erst beim nächsten Neuaufbau aufgerufen.
