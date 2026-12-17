---
id: events
title: Ereignisse
sidebar_position: 9
---

> Die Version 1.5.0 ist geplant und nicht veröffentlicht. Siehe [API Freigaberichtlinie](../developer-guide.md).

Die Evo-Events bieten eine einfache Umsetzung von Beobachtermustern, die es Ihnen ermöglicht, verschiedene Ereignisse in Ihrer Anwendung zu abonnieren und zu hören. Mit Events ist es bequem, zusätzliche sCommerce-Parameter zu verwalten. Unten ist eine Liste der reservierten Ereignisse.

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

Registrieren Sie das Plugin im Projekt vor dem Ereignis feuert. Das Produkt save Event liefert `product` und `text`. Für Wagenwechsel verwenden Sie `sCommerce.onAddedToCart` und `sCommerce.onRemovedFromCart` im Browser. Hören Sie `sCommerce.OrderCreated` und `sCommerce.OrderUpdated` auf dem Server, um Aufträge zu bearbeiten.

```php
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

Event::listen('evolution.sCommerceAfterProductSave', static function (array $params) {
    Log::info('Product saved', ['product_id' => $params['product']->id]);
});
```

## Preisgestaltung im Warenkorb

`sPriceResolver` ist der einzige Preis-Auflösung Punkt für das Produktmodell, Schaufenster, Warenkorb und Kasse. Wenn `sPricing` installiert ist, erhält es den aktuellen Benutzerkontext und kann einen gültigen persönlichen oder kumulativen Preis zurückgeben. Gespeicherte Seitendaten bleiben benutzerneutral; der kontextuelle Preis wird während der Anfrage angewendet, so dass gemeinsame Cache-Daten den Preis eines Kunden nicht einem anderen aussetzen können.

Wenn `sPricing` nicht verfügbar ist oder keinen anwendbaren Preis hat, verwendet sCommerce den historischen Einzelhandelspreisauflösenden:

- `price_special` wird verwendet, wenn es größer als `0` und kleiner als `price_regular` ist;
- sonst wird `price_regular` verwendet.

Die Großhandelspreisgestaltung wird auf der Serverseite gesteuert, nicht von Frontend-Anfragedaten. Dies hält Cart und Checkout-Gesamtsummen vor Client-seitige Manipulation geschützt.

### Preismodus der Sitzung

Verwenden Sie die `sCart`-Fassade, um die aktuelle Kundensitzung auf Großhandelspreis zu wechseln:

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setPriceMode('wholesale');
```

Zurücksetzen der Sitzung auf die Standardpreisgestaltung für den Einzelhandel:

```php
sCart::clearPriceMode();
```

Die Großhandelspreise verwenden die gleiche Regel wie die Endkundenpreise:

- `price_opt_special` wird verwendet, wenn es größer als `0` und kleiner als `price_opt_regular` ist;
- sonst wird `price_opt_regular` verwendet.

### Preise mit oder ohne MwSt.

Seit 1.4.0 kann die Ladenfront Preise mit VAT (brutto) oder ohne VAT (netto) anzeigen. Die Produktpreise werden mit VAT gespeichert; dies ist nur angezeigt, und der Preis, der im Warenkorb und bei der Kasse berechnet wird, ist immer der gespeicherte Preis.

Einstellungen (**Einstellungen → Produkt**):

- **Preise ohne VAT** (`product.vat_display_on`, standardmäßig aus) schaltet die Funktion ein. Während es aus ist, sind die Einstellungen unten versteckt, Preise werden immer mit VAT angezeigt, die Anzeigetasten entsprechen den berechneten Preisen und `scommerce/vat-display` antwortet `404`;
- **VAT-Satz, %** (`product.vat_rate`, default `0`): der in den Produktpreisen enthaltene Preis. Bei `0` entspricht der Nettopreis dem Bruttopreis;
- **Storefront-Preise standardmäßig** (`product.vat_display`, `gross` oder `net`, Standard `gross`): die Voreinstellung für Besucher, die nicht gewählt haben, e.g. `net` für einen B2B-Shop. Es betrifft nur die Schaufensterfront;
- **Ohne VAT** in **Darstellung der Liste der Produkte** (`products.show_field_price_net`, standardmäßig): eine Spalte für die Produktliste des Managers mit dem Preis ohne VAT und der enthaltenen Einzelhandelsverbrauchsteuer (`sProduct::priceNetTo()`), die während der Preise ohne VAT angegeben wird.

Die Standardwerte der Produkte, die nach Maß verkauft werden, und die Abrundung zum Schritt pro Einheit haben einen eigenen **Messbare Mengen**-Block auf der gleichen Einstellungsseite.

Der Nettopreis ist `round(gross / (1 + rate / 100), 2)`. Vorlagen lesen diese Werte:

| Dabei ist | Schlüssel |
|---|---|
| `sProduct` (Produktseiten) | `$product->displayPrice`, `displayPriceAsFloat`, `displayOldPrice`, `priceNet`, `priceNetAsFloat`, `priceGross`, `priceGrossAsFloat`, `oldPriceNet`, `vatRate`; `$product->vatPricing()` gibt alle Tasten auf einmal zurück |
| `sCommerce::productCards()` (Listen) | `displayPrice`, `displayOldPrice`, `priceNet`, `priceGross`, ihre `AsFloat` Varianten, `vatRate`, `vatDisplay` |
| `sCart::getMiniCart()` Posten | die gleichen Tasten plus `sumNet`, `sumNetAsFloat`, `displaySum`, `displaySumAsFloat` |
| `sCart::getMiniCart()` insgesamt | `totalSumNet`, `totalSumNetFormatted`, `totalSumDisplay`, `totalSumDisplayFormatted`, `vatDisplay` |

Die vorhandenen Tasten `price`, `priceAsFloat`, `sum` und `totalSum` halten die Preise. Die Anzeigewerte werden nicht in Bestellzeilen gespeichert.

Schalten Sie den aktuellen Besucher auf dem Server:

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setVatDisplay('net');   // or 'gross'
sCart::getVatDisplay();        // 'net'
sCart::clearVatDisplay();      // back to the shop default
```

Ein Front-Toggle kann nach `mode=gross|net` bis `scommerce/vat-display` (Route `sCommerce.vatDisplay`) gestellt werden. Es antwortet mit `vatDisplay` und dem aktualisierten `miniCart`.

#### sCommerce.ResolveProductVatRate

Gibt einen anderen Satz für ein Produkt zurück, zum Beispiel einen reduzierten Satz. Die Ereignisdaten enthält `product`, `optionId` und `rate` (die Ladenrate). Die erste numerische Antwort von `0` auf `100` wird verwendet; geben Sie `null` zurück, um die Shoprate zu halten.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductVatRate', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'BOOK-') ? 10 : null;
});
```

#### sCommerce.ResolveVatDisplay

Überschreiben Sie den Anzeigemodus, um z.B. den angemeldeten Geschäftskunden Nettopreise anzuzeigen. Die Ereignisdaten enthält `mode` (die Sitzungswahl oder die Shop-Voreinstellung). Die erste `gross`- oder `net`-Antwort wird verwendet.

```php
Event::listen('sCommerce.ResolveVatDisplay', function (array $payload) {
    $userId = (int) evo()->getLoginUserID('web');
    return $userId && in_array($userId, config('shop.business_customers', []), true) ? 'net' : null;
});
```

`sCommerce::supportsIntegration('vat-display')` meldet Unterstützung.

#### Verbrauchsteuer im Einzelhandel

Einige Waren (z. B. Alkohol, Tabak und Kraftstoff) sind mit einer Einzelhandelsverbrauchsteuer verbunden, die auf den Preis mit VAT erhoben und auf dem Beleg separat gedruckt wird. Der gespeicherte Preis beinhaltet ihn, so dass sich der berechnete Preis nicht ändert.

- **Verbrauchsteuer im Einzelhandel** (`product.retail_excise_on`, standardmäßig aus) schaltet die Funktion ein. Während es aus ist, wird keine Verbrauchsteuer berechnet oder gespeichert und seine Rate Einstellung ist versteckt.
- **Verbrauchssteuersatz im Einzelhandel, in %** (`product.retail_excise_rate`, Standard `0`) setzt eine Shop-weite Rate. Üblicherweise bleibt es `0`, und ein `sCommerce.ResolveProductRetailExciseRate` Listener gibt die Rate für die betroffenen Produkte zurück. Seine Ereignisdaten enthält `product`, `optionId` und `rate`; die erste numerische Antwort von `0` auf `100` wird verwendet.
- Für einen Lagerpreis P und einen Verbrauchsteuersatz r beträgt die Verbrauchsteuer `round(P × r / (100 + r), 2)`. Der Preis ohne VAT schließt dann auch die Verbrauchsteuer aus: `round((P − excise) / (1 + VAT / 100), 2)`. Bei VAT 23 % und 5 % enthält ein Preis von 129.15 eine Verbrauchsteuer von 6.15 und einen Preis ohne VAT von 100.00.
- Anzeigetasten: `retailExciseRate`, `retailExciseAmount` und `retailExciseAmountAsFloat` auf Produkten, Listenkarten und Warenkorb Artikel; `sumRetailExcise` und `sumRetailExciseAsFloat` auf Warenkorb Artikel; `totalRetailExcise` und `totalRetailExciseFormatted` im Mini-Auto.
- Die Bestellzeilen dieser Produkte lagern `retail_excise_rate` und `retail_excise_amount` (die in der Zeile enthaltene Verbrauchsteuer insgesamt) für den Empfang. Der Betrag wird neu berechnet, wenn ein Manager die Zeilen bearbeitet oder eine Wiederholungsreihenfolge speichert. Die Bestellseite des Managers und das Druckdokument zeigen es als **Einschließlich Einzelhandelsverbrauch**.

```php
Event::listen('sCommerce.ResolveProductRetailExciseRate', function (array $payload) {
    return in_array($payload['product']->sku, ['BEER-05', 'WINE-07'], true) ? 5 : null;
});
```

`sCommerce::supportsIntegration('retail-excise')` meldet Unterstützung.

### sCommerce.ResolveProductDeposit

Liefert die rückzahlbare Container-Einlage pro Einheit eines Produkts, zum Beispiel eine Flaschen-Einlage. Es wird nur verschickt, während **Pfand für Mehrwegverpackungen** eingeschaltet ist. Die Ereignisdaten enthält `product`, `optionId`, `currency` und `deposit` (das Produkt **Container-Einlage** umgewandelt in `currency`). Die erste nicht-negative numerische Antwort wird verwendet; geben Sie `null` zurück, um sie zu behalten. Siehe [Pfand für Mehrwegverpackungen](payments/index.md#pfand-für-mehrwegverpackungen).

```php
Event::listen('sCommerce.ResolveProductDeposit', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'WATER-19') ? 250 : null;
});
```

### sCommerce.CheckoutValidationRules

`getValidationRules(array $data, string $context = 'default')` ist die einzige Quelle für Standard-, Liefer- und Pluginregeln. Normale Kasse verwendet Benutzer, Lieferung und Zahlung Felder; schnelle Kasse verwendet Menge, Telefon und E-Mail-Felder. Eine behinderte Lieferung/Zahlung erfordert keine entsprechende Methode. Beide Sets enthalten Produkt-Array und Integer-Quantitätsregeln.

Die Laravel Event Ereignisdaten enthält `data`, `rules` übergeben durch Referenz und `context` (`default` standardmäßig, `quick` für schnelle Bestellungen). Ändern Sie `rules` an Ort und Stelle; Rückgabewerte werden ignoriert. Spätere Listener sehen frühere Veränderungen. Ein Schalter wählt die Grundregeln; andere Kontexte beginnen mit normalen Checkout-Regeln und bleiben Plugins zur Verfügung.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.CheckoutValidationRules', function (array $params): void {
    if ($params['context'] === 'default') $params['rules']['user.email'] = 'nullable|email';
    $params['rules']['products'][] = function ($field, $items, $fail) {
        // Project checks; call $fail('Message') to reject.
    };
});
```

`setOrderData()` behält sein teilweises Update-Verhalten: Es werden nur Regeln für eingereichte Felder angewendet. `processOrder()` validiert vorbereitete Server-Order-Daten mit der gleichen Regel vor Persistenz und Zahlung, auch wenn direkt aufgerufen. Quick Checkout ruft den Validator und dieses Event einmal nach der Vorbereitung von Server-Produktlinien auf. Eingereichte Mengen bleiben in Input und Line uncast; Ganzzahlkonvertierungen, Single-Product-Gesamtsummen und Einlagen folgen einer erfolgreichen Validierung. Anfrage-gelieferte `products` werden ignoriert und ersetzt durch die tatsächlichen Produkt- oder Cart-Linien; Teilformen ohne Produkte überspringen diese Regel. Das Paket enthält kein projektspezifisches Minimalattribut oder keine Policy-Klasse.

Seit 1.5.0 wird die Storefront überprüft, bevor eine Bestellung gespeichert wird:

- `processOrder()` prüft die seit `initCheckout()` gespeicherten Positionen anhand aktueller Preise, Veröffentlichung, Bestände und Währung. Bei Änderungen speichert die Methode die aktuellen Positionen und meldet über `error_code` den Fehler `cart_changed` mit den neuen Werten für `products` und `cost`. Der Kunde bestätigt die Bestellung erneut. Bei zu geringem Bestand wird auch für Schnellbestellungen `out_of_stock` zurückgegeben.
- Die Lieferkosten werden auf jeder `setOrderData()` und immer wieder in `processOrder()` neu berechnet und aus der Kostenwährung der Methode in die Bestellwährung umgerechnet. Ein gescheiterter Versuch verlässt die Kassendaten, so wie es war, so dass ein Wiederholung nie die Lieferung zweimal addiert.
- Unveröffentlichte Produkte können nicht in den Warenkorb gelegt oder bestellt werden. Schnellbestellungen ohne `productId` bestellen den Warenkorb; jeder andere Wert als eine ganze Zahl ist ein unbekanntes Produkt. Stückzahlen stoppen bei 1,000,000, und ein negativer Preis von einem Listener senkt nie eine Summe.
- Die `scommerce/process-order` und `scommerce/quick-order` Routen geben die Bestellung als `sOrder::toCustomerArray()` zurück (kein Manager-Notizen, Geschichte oder `meta`) und erlauben `orders.rate_limit` Bestellungen pro IP Adresse in 10 Minuten (Standard 10, 0 = kein Limit, **Einstellungen → Warenkorb und Bestellungen**); darüber antworten sie `429` mit `error_code` `rate_limited`.

Diese drei Ereignisse verwenden die genauen Namen, die auf dieser Seite dokumentiert sind, ohne das Präfix `evolution.`. Die bisherigen Preis-Ereignisnamen `evolution.sCommerceResolveProductPriceMode` und `evolution.sCommerceResolveProductPrice` werden nicht mehr verschickt; Update Projekthörer und sPricing zusammen mit sCommerce.

### sCommerce.ResolveProductPriceMode

Versand von `sCart` beim Hinzufügen eines Produkts oder Lesen des Mini-Carts und von `sCheckout` bei der Lösung eines Produktpreises für eine schnelle Bestellung. Die erste nicht-leere String-Antwort wird verwendet: `wholesale` und `opt` normalisieren sich auf `wholesale`; jede andere Zeichenfolge normalisiert sich auf `auto` (case-unsensitive, umgebende Leerzeichen ignoriert). Gibt `null` zurück, um den Sitzungsmodus zu behalten, es sei denn, ein anderer Listener überschreibt ihn. Dieses Ereignis ändert die Sitzung nicht.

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

Die Ereignisdaten enthält:

- `product`: aktuelles Produktmodell;
- `optionId`: Cart-Option ID;
- `priceMode`: Sitzungsmodus vor dem Überschreiben auf Produktebene aufgelöst.

### sCommerce.ResolveProductPrice

Versand durch `sPriceResolver::resolve()` nach der Lösung der Basis / Werbung Preis. Die Daten enthalten `product` (Produktobjekt), `optionId` (Options-ID, Standardwert `0`), `priceMode` (`auto` oder `wholesale`), `currency` (Anzeigewährung) und `pricing` (Ausgangsdaten mit `priceMode`, `priceAsFloat`, `oldPriceAsFloat`, `price`, `oldPrice`). Die Beträge müssen in der Anzeigewährung zurückgezahlt werden.

Die erste numerische oder Array-Antwort wird angewendet; Antworten werden nicht über Listener zusammengeführt. Eine numerische Antwort setzt den aktuellen Preis und setzt den alten Preis auf `0` zurück. Ein Array ersetzt nur die mitgelieferten unterstützten Schlüssel. Geben Sie `null` zurück, um den Preis unverändert zu lassen und es einem anderen Listener zu ermöglichen, ihn bereitzustellen. Alle Listener werden vor der Prüfung ihrer Antworten geschickt. `sPricing` hört sich dieses Event an und gibt `priceAsFloat` und `oldPriceAsFloat` zurück; betrachten Sie die Registrierungsbestellung, wenn Sie einen anderen Preisanbieter hinzufügen.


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

Der Listener kann entweder einen numerischen Preis oder ein Array mit einem dieser Schlüssel zurückgeben:

- `priceMode`
- `price`
- `priceAsFloat`
- `oldPrice`
- `oldPriceAsFloat`

Wenn formatierte `price` oder `oldPrice` Werte weggelassen werden, formatiert sCommerce sie aus den numerischen Werten.

## Bestellereignisse

Seit 1.3.15 versendet sCommerce typisierte Bestellereignisse aus dem Modell `sOrder`. Sie decken die Shopfront-Checkouts, schnelle Bestellungen, Zahlungsseiten und Callbacks, das Bestellformular des Managers, Massenaktionen, Wiederholungsaufträge und jeden anderen Code ab, der Bestellungen über Eloquent speichert. Verwenden Sie sie anstelle von `evolution.sCommerceAfterOrderSave` in neuem Code.

Wie die Preis-Ereignisse haben auch diese Namen kein `evolution.`-Präfix. Jeder Listener erhält ein assoziatives Array.

| Ereignis | Verteilt wenn | Zusätzliche Schlüssel |
|---|---|---|
| `sCommerce.OrderCreated` | Es wurde ein Auftrag erstellt | keine |
| `sCommerce.OrderUpdated` | Bestellspalten geändert | `changes` |
| `sCommerce.OrderStatusChanged` | `status` geändert | `oldStatus`, `newStatus`, `oldStatusKey`, `newStatusKey` |
| `sCommerce.OrderPaymentStatusChanged` | `payment_status` geändert | `oldPaymentStatus`, `newPaymentStatus`, `oldPaymentStatusKey`, `newPaymentStatusKey` |
| `sCommerce.OrderCancelled` | `status` wurde `ORDER_STATUS_CANCELED` | `previousStatus` |
| `sCommerce.OrderDeleted` | Eine Ordnung war weich-gelöscht oder kraft-gelöscht | `forced` (`false` für ein weiches Löschen) |

Jede Ereignisdaten enthält:

- `event`: das Ereignisobjekt (`Seiger\sCommerce\Events\Order*`);
- `order` enthält eine unabhängige `sOrder`-Kopie des bestätigten Datensatzes zum Zeitpunkt der Änderung. Verwenden Sie es nur, um Daten zu lesen. Speichern Sie es nicht und lesen Sie die Reihenfolge erneut, wenn Sie ihren aktuellen Zustand benötigen;
- `orderId`, `orderUuid`, `reference`, `status`, `paymentStatus`, `cost`, `currency`, `isQuick`, `siteKey` (Reihenfolge `domain`);
- `environment`: `live` oder `test` bei Aufträgen von einem [vertrauenswürdige Testkasse](#vertrauenswürdiger-bestellkontext);
- `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`: der Kontext der Änderung (siehe unten);
- `eventId` (UUID v4) und `occurredAt` (UTC, zum Beispiel `2026-10-20T08:15:30.123Z`).

`changes` zeigt jede geänderte Spalte auf `['old' => ..., 'new' => ...]`, mit JSON Spalten dekodiert. `updated_at` ist nie enthalten. Statusschlüssel sind unübersetzte Maschinennamen, die aus den Konstanten abgeleitet werden, z.B. `canceled`, `ready_for_shipment`, `paid` oder `authorized`. Sie können sie mit `sOrder::orderStatusKey()` und `sOrder::paymentStatusKey()` bekommen. Eine Änderung des Zahlungsstatus ist eine Änderung der Auftragsprojektion, kein Beweis dafür, dass Geld eingefangen wurde.

Neue Bestellungen erhalten eine UUID in `s_orders.uuid`, wenn die Spalte existiert. Bestehende Aufträge werden nicht zurückerfüllt und können `NULL` behalten. Die lokale Reihenfolge `id` bleibt der stabile Schlüssel für Integrationen; `uuid` und `reference` sind zusätzliche Kennungen.

### Regeln für die Ereigniszustellung

- Ereignisse werden erst nach der Transaktion verschickt. Gerollte Rückänderungen erzeugen niemals Ereignisse.
- Innerhalb eines Ereignisbereichs werden Ereignisse gepuffert, bis der äußerste Bereich endet. Sie werden dann für jede Reihenfolge zusammengeführt: `OrderCreated` absorbiert spätere Updates und trägt den letzten Snapshot. Mehrere `OrderUpdated`, `OrderStatusChanged` oder `OrderPaymentStatusChanged` Ereignisse werden zu einem Ereignis vom ersten alten Wert bis zum letzten neuen Wert. Ein Wert, der auf seinen ursprünglichen Wert zurückgeht, wird fallengelassen. `OrderCancelled` und `OrderDeleted` werden nie zusammengeführt.
- Für jede Bestellung werden Ereignisse in dieser Reihenfolge versendet: erstellt, aktualisiert, Status geändert, Zahlungsstatus geändert, storniert, gelöscht. Die Ordnung, in der sie zum ersten Mal geändert wurden, bleibt erhalten.
- Eine Listener-Ausnahme wird im `scommerce`-Kanal protokolliert und macht keine erfolgreiche Checkout- oder Manager-Aktion zu einem Fehler. Spätere Ereignisse werden immer noch verschickt. Andere Listener des ausfallenden Ereignisses werden nach der Ausnahme nicht aufgerufen.
- Kehren Sie `false` nicht von einem Listener zurück: Laravel hört auf, die restlichen Listener dieses Ereignisses zu rufen.
- Direkte `DB::table('s_orders')->update()` Abfragen von Bypass-Modellereignissen.
- Versand erfolgt im gleichen PHP-Prozess und ist kein dauerhafter Outbox. Wenn eine Integration keine Veränderungen verlieren darf, braucht sie ihre eigene dauerhafte Lagerung und regelmäßige Aussöhnung.

### Ereigniskontext

`Seiger\sCommerce\Events\EventScope` sagt den Listenern, wer die Änderung vorgenommen hat. sCommerce verwendet diese `source`-Werte: `storefront`, `storefront_quick`, `storefront_pay`, `payment_callback`, `manager`, `manager_bulk_status`, `manager_bulk_menu`, `manager_repeat`, `manager_payment_action`, `manager_container_return`, `manager_shipment`, `offline_settlement` und `system` (die Standardeinstellung, wenn kein Bereich geöffnet ist).

Code, der Aufträge im Namen einer Integration schreibt, sollte seinen eigenen Anwendungsbereich öffnen. Die Listener können dann Änderungen ignorieren, die durch ihre eigenen Schriften verursacht werden:

```php
use Seiger\sCommerce\Events\EventScope;

EventScope::run('erp', 0, function () use ($order) {
    $order->status = \Seiger\sCommerce\Models\sOrder::ORDER_STATUS_SHIPPED;
    $order->save();
}, correlationId: $flowId, causationId: $remoteEventId, integrationActor: 'erp-sync');
```

`correlationId` und `causationId` sind undurchsichtige Zeichenfolgen von bis zu 64 Zeichen. Nested Scopes erben den Schauspieler, Korrelation, Ursache und Integrations-Actor, wenn sie nicht spezifiziert werden. `EventScope::run()` schließt immer den Bereich; wenn Sie `EventScope::begin()` verwenden, rufen Sie `end()` in einem `finally`-Block an.

### Beispiel für einen Listener

Platzieren Sie Listener in `core/custom/packages/main/plugins/sCommerceEvents.php`, wenn der Hauptanbieter dieses Verzeichnis lädt:

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.OrderStatusChanged', function (array $payload) {
    if ($payload['integrationActor'] === 'erp-sync') {
        return; // Ignore the echo of our own write.
    }

    if ($payload['newStatusKey'] === 'canceled') {
        // Notify an external system about $payload['orderId'] / $payload['orderUuid'].
    }
});
```

### Unterstützung erkennen

Erkennen Sie das Feature, anstatt Paketversionen zu vergleichen:

```php
use Seiger\sCommerce\sCommerce;

$supported = class_exists(sCommerce::class)
    && defined(sCommerce::class . '::INTEGRATION_EVENTS_VERSION')
    && sCommerce::supportsIntegration('order-events');
```

`sCommerce::INTEGRATION_EVENTS_VERSION` (derzeit `1`) ändert sich nur dann, wenn Ereignisdatenen sich inkompatibel ändern. `sCommerce::integrationFeatures()` listet die verfügbaren Feature-Tasten auf, z.B. `line-identity`, `fulfilment-modes`, `line-tax-data` und `checkout-context`.

## Ereignisse im Zahlungsjournal

Seit 1.3.15 versendet jeder Schreibvorgang an das Zahlungsbuch (`s_order_payments`) ein Ereignis, egal welcher Code es geschafft hat. Sie folgen den gleichen Lieferregeln wie die Bestellereignisse: nur nach Commit, nie für Roll-Back-Schreiben, mit dem gleichen Event-Scope-Kontext. Zahlungsereignisse werden nie zusammengeführt.

| Ereignis | Verteilt wenn | Zusätzliche Schlüssel |
|---|---|---|
| `sCommerce.PaymentRecorded` | Es wurde eine Buchzeile erstellt. | keine |
| `sCommerce.PaymentStatusChanged` | Die `status` einer Buchzeile änderte sich | `oldStatus`, `newStatus` |

Jede Ereignisdaten enthält:

- `event` und `payment` (ein freistehendes Exemplar von `sOrderPayment` zum Lesen);
- `paymentId`, `orderId`, `orderUuid`, `sequence`, `kind`, `status`, `provider`, `providerRef`, `parentProviderRef`, `metadata`;
- `amount` und `amountMinor` (kleine Einheiten, z. B. Cent), und `currency`;
- die Kontextschlüssel `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` und `occurredAt`.

Eine Statusänderung, die auch den Zahlungsstatus des Auftrags ändert, folgt `sCommerce.OrderPaymentStatusChanged`. `sCommerce::supportsIntegration('payment-ledger-api')` meldet Unterstützung. Siehe [Rechnungsführung](payments/index.md#zahlungen-erfassen-journal-api) für den API, der das Buch schreibt.

## Ereignis für den Zahlungsplan

### sCommerce.ResolvePaymentSchedule

Einmal für jede neue Bestellung (Checkout und Schnellbestellung) verschickt, bevor sie zuerst gespeichert wird. Ein Listener kann die Kosten der Bestellung in eine Anzahlung und eine letzte Zahlung aufteilen:

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolvePaymentSchedule', function (array $payload) {
    // $payload['order'] is the unsaved sOrder; $payload['schedule'] is passed by reference.
    $payload['schedule'] = [
        ['kind' => 'deposit', 'amount' => 30, 'due' => 'checkout'],
        ['kind' => 'final', 'amount' => $payload['order']->cost - 30, 'due' => 'manual'],
    ];
});
```

Ohne Listener bleibt der Zeitplan leer und die vollen Kosten werden wie zuvor berechnet. Siehe [Zahlungspläne](payments/index.md#zahlungspläne-anzahlung-und-restzahlung) für das Element-Format und wie Zahlungsmethoden erhalten `payment_request`.

## Bestellpositionen, Abwicklung und Steuern

Seit 1.4.0 passiert jede neue Bestellung diese Haken, bevor sie zuerst gespeichert wird, in dieser Reihenfolge: `sCommerce.ResolveCheckoutContext`, `sCommerce.ResolveOrderTaxes`, `sCommerce.BeforeOrderCreate`, `sCommerce.ResolvePaymentSchedule`. `sCommerce.OrderCreated` folgt nach dem Commit.

### sCommerce.ResolveLineIdentity

Verteilt von `OrderLineIdentity::resolve()` für jede neue Bestelllinie: Cart Lines, die Single-Product Quick Order, die Manager-Produktsuche und Manager- oder Repeat-Order-Linien, die noch keine Identität haben. Die Ereignisdaten enthält `product`, `optionId` (cart option id, `0` = none) und `identity`, übergeben durch Referenz.

Die Listener können `sku` (die effektive SKU, z.B. eine Variante SKU) und `gtin` nur ändern. sCommerce stellt danach `line_key`, `product_id`, `option_id` und `product_sku` wieder her, so dass sie nicht verstopft werden können. Siehe [Gespeicherte Bestellposition](integration.md#gespeicherte-bestellposition) für alle Schlüssel.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveLineIdentity', function (array $payload) {
    if ($payload['optionId'] === 3) {
        $payload['identity']['sku'] = $payload['product']->sku . '-RED';
    }
});
```

### sCommerce.ResolveProductFulfilment

Verteilt von `sProduct::fulfilment($optionId)`. Die Daten enthalten `product`, `optionId` und `fulfilment` (`['shipping' => bool, 'inventory' => bool]`). Standardmäßig werden Produkte der Typen **Virtuelle** und **Dienstleistungen** weder ausgeliefert noch mit dem Bestand gerechnet; alle anderen Produkte sind es. Aktivieren Sie diese Typen in den Produkteinstellungen (**Verfügbare Arten**), um sie auf einem Produkt auszuwählen.

Die erste Array-Antwort ersetzt die Standardeinstellung; ein Schlüssel, den sie weglässt, behält den Standardwert. Gibt `null` zurück, um die Standardeinstellung zu halten.

```php
Event::listen('sCommerce.ResolveProductFulfilment', function (array $payload) {
    if ($payload['product']->sku === 'GIFT-CARD') {
        return ['shipping' => false];
    }
    return null;
});
```

Das Ergebnis wird auf jedem Warenkorb und Bestellzeile als `requires_shipping` und `tracks_inventory` gespeichert:

- der Warenkorb begrenzt die Menge nur für verfolgte Linien auf das Inventar, so dass ein Service mit Inventar `0` bestellt werden kann;
- mit `basic.deliveries_on` erfordert die Kasse nur dann eine Liefermethode, wenn mindestens eine Zeile Versand erfordert. Andernfalls wird die `delivery.method`-Regel vor `sCommerce.CheckoutValidationRules` entfernt, es werden keine Lieferkosten hinzugefügt und die Bestellhäuser `delivery_info = {"method": "", "required": false, "cost": 0}`;
- `sCheckout::requiresDelivery()` meldet die Entscheidung und `initCheckout()` gibt sie als `requiresDelivery` zurück, so dass eine Vorlage den Lieferschritt ausblenden kann.

Zeilen von Aufträgen, die vor 1.4.0 erstellt wurden, haben keine Flaggen und zählen wie ausgeliefert und verfolgt.

### sCommerce.ResolveOrderTaxes

Einmal für jede neue Bestellung (Checkout und Schnellbestellung) verschickt, bevor sie zuerst gespeichert wird. sCommerce berechnet niemals Steuern: Ein Listener liefert sie. Die Ereignisdaten enthält `order` (das nicht gespeicherte `sOrder`), `lines` und `totals` (jeweils durch Referenz übergeben) und `source` (`storefront` oder `storefront_quick`).

Die Listener können diese optionalen Tasten auf jeder Zeile von `lines` setzen:

| Schlüssel | Art |
|---|---|
| `tax_rate` | Float, Prozent |
| `tax_code` | string, bis zu 32 Zeichen |
| `unit_price_net` | Float, Stückpreis ohne Steuern |
| `unit_price_gross` | Float, Stückpreis mit Steuer |
| `tax_amount` | Float, Steuer der gesamten Linie |
| `prices_include_tax` | bool |
| `retail_excise_amount` | Float, Einzelhandelsverbrauch in der Linie insgesamt |

`totals` wird in der Spalte `s_orders.totals` gespeichert. Unterstützte Tasten: `subtotal_net`, `subtotal_gross`, `shipping_net`, `shipping_gross`, `shipping_tax_rate`, `discount_gross`, `tax_total`, `grand_total`, `retail_excise_total` (Floats) und `prices_include_tax` (Bool). sCommerce setzt `retail_excise_amount` auf Zeilen mit einer Einzelhandelsverbrauchsteuer vor diesem Ereignis, so dass die Listener es sehen und kann es ersetzen.

Werte des falschen Typs, andere Schlüssel, hinzugefügte Zeilen und Änderungen der Preise oder Mengen werden ignoriert. Die Reihenfolge `cost` wird nie geändert; wenn `totals.grand_total` sich von ihr um mehr als `0.01` unterscheidet, wird eine Warnung im `scommerce`-Kanal protokolliert. Ohne Listener bleibt `totals` `NULL` und die Zeilen sind unverändert.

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

Wird direkt vor einer neuen Kasse oder einer schnellen Bestellung verschickt. Die Ereignisdaten enthält `order` (das nicht gespeicherte `sOrder`), `data` (die Checkout-Daten, ohne Client-Umgebungsflaggen) und `source`. Listener können Attribute für die Reihenfolge festlegen. Speichern Sie in der Spalte `s_orders.meta` Projektfelder, wie z.B. ein Buchungsdatum oder die Adresse eines Auftrags, in der Spalte JSON; auf der Seite Managerauftrag wird `meta` schreibgeschützt angezeigt.

```php
Event::listen('sCommerce.BeforeOrderCreate', function (array $payload) {
    $meta = $payload['order']->meta ?? [];
    $meta['booking'] = ['date' => $payload['data']['booking_date'] ?? '', 'slot' => '09:00-11:00'];
    $payload['order']->meta = $meta;
});
```

`meta.integration` ist für den Checkout-Kontext reserviert (siehe unten); Listener können ihn nicht ändern.

## Vertrauenswürdiger Bestellkontext

Die Website bleibt immer live. Ein vertrauenswürdiger Benutzer, zum Beispiel ein QA-Konto, kann Testaufträge an der Live-Shopfront platzieren, während alle anderen Besucher weiterhin live kaufen. sCommerce löst die Umgebung jeder neuen Bestellung auf dem Server; Kundeneingabe wählt sie nie aus.

### sCommerce.ResolveCheckoutContext

Versand durch storefront checkout (`processOrder()`) und schnelle Bestellungen vor der Validierung der Zahlungsmethode, bevor die Bestellung gespeichert wird und vor jeder Zahlung oder E-Mail. Die Ereignisdaten enthält `data` (die Checkout-Daten), `source` und `context`, übergeben durch Referenz. Der Standardkontext ist `['environment' => 'live', 'actorId' => <logged-in web or manager user id, 0 for guests>]`.

Ein Listener, der die Berechtigung des Benutzers auf dem Server überprüft hat, kann Folgendes festlegen:

- `environment`: `live` oder `test`;
- `reference`: eine undurchsichtige Zeichenkette oder ein Array von bis zu 2 KB, z. B. die zu verwendende Sandbox-Verbindung;
- `testRecipients`: E-Mail-Adressen, die die E-Mails einer Bestellung erhalten;
- `refusal`: Eine Nachricht, die dem Kunden angezeigt wird. Die Kasse stoppt vor der Bestellung, der Zahlung und jeder E-Mail, z.B. wenn eine Testzahlung für den ausgewählten Sammler nicht isoliert werden kann.

sCommerce bestätigt dann den Kontext: Jede andere Umgebung wird abgelehnt, anstatt als live behandelt zu werden, Gäste können nicht `test` bekommen, und `actorId` und `source` kommen immer von der Anfrage. Schlüssel, die ein Kunde verwenden könnte, um eine Umgebung (`environment`, `test`, `is_test`, `test_mode`, `sandbox`, `livemode`, `checkout_context`, `meta`, `integration` und ihre camelCase Formulare) zu beanspruchen, werden aus den Daten entfernt, bevor Listener und Zahlungsmethoden es sehen.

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

- Zahlungsmethoden erhalten es als `checkout_context` in `processPayment()`, von der Kasse und von Pay-Links, die senden `order`, wer auch immer den Link öffnet. Wählen Sie Sandbox oder Live-Anmeldeinformationen aus, nie vom aktuellen Benutzer.
- Ein Testauftrag sendet seine Bestell-E-Mails nur an `testRecipients` (keine, wenn leer), niemals an den Shop oder den Kunden.
- Testaufträge werden niemals durch Offline-Berechnung abgewickelt, und sie werden aus den Dashboard-Metriken und der Orderliste herausgelassen. Die Bestellliste zeigt einen **Prüfaufträge** Link, um sie anzuzeigen, und eine Testbestellung zeigt ein **TEST** Abzeichen.
- `sOrder::live()`- und `sOrder::test()`-Scope-Abfragen, und `$order->isTest()` überprüft eine Bestellung. Ordnungsereignisse tragen `environment`.
- Ein Eintrag, dessen `metadata.environment` sich von der Umgebung der Bestellung unterscheidet, wird abgelehnt (siehe [Rechnungsführung](payments/index.md#metadaten)).

Testkontexte benötigen die `s_orders.meta`-Spalte; führen Sie die sCommerce-Migrationen aus. Ohne sie werden Test Checkouts verweigert und Live Checkouts weitergeführt. `sCommerce::supportsIntegration('checkout-context')` meldet Unterstützung.

## Versandereignisse

### sCommerce.ShipmentUpdated

Seit 1.4.0, eine Sendung, die erstellt wird, oder deren Status, Tracking-Nummer oder URL, Carrier, Service, Artikel oder Daten ändern, versendet `sCommerce.ShipmentUpdated`. Es folgt den Lieferregeln der Bestellereignisse: nur nach Commit, mit dem Event-Scope-Kontext und nie zusammengeführt. Ein wiederholtes Schreiben mit den gleichen Daten versendet nichts.

Die Ereignisdaten enthält:

- `event` und `shipment` (ein freistehendes Exemplar von `sOrderShipment` zum Lesen);
- `shipmentId`, `shipmentUuid`, `sequence`, `orderId`, `orderUuid`, `environment` (`live` oder `test`, aus der Bestellung);
- `created` (Bool), `oldStatus` (`null` bei der Erstellung) und `newStatus`;
- `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `shippedAt`, `deliveredAt` (UTC, z. B. `2026-10-21T08:00:00Z`), `metadata`;
- `fullyShipped` und `fullyDelivered`: ob alle versandten Produkte der Bestellung in diesem Moment durch Versand oder Lieferung von Paketen abgedeckt sind;
- `shipmentSource` und `externalRef`: das System, das die Sendung und ihre ID dort geschrieben hat;
- die Kontextschlüssel `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` und `occurredAt`. `source` ist wie bei jedem anderen Event der Ereignissumfang; es ist nicht die `shipmentSource` der Sendung.

Das Versandereignis wird vor den Bestellereignissen versendet, die es verursacht, z.B. `sCommerce.OrderStatusChanged` bis *Shipped*. Siehe [Sendungen und Tracking](deliveries.md#sendungen-und-sendungsverfolgung-api-und-ereignisse) für den API. `sCommerce::supportsIntegration('shipments')` berichtet über Unterstützung.

## Bestandsereignisse

### sCommerce.ResolveProductStock

Seit 1.4.0 fragt der Warenkorb `Seiger\sCommerce\Services\StockResolver::available()`, wie viele Einheiten eines Produkts es hinzufügen kann. Die erste Ganzzahl, die von einem `sCommerce.ResolveProductStock`-Listener zurückgegeben wird, gewinnt; `null` lässt den nächsten Listener antworten. Die Ereignisdaten enthält `product`, `modificationId` (immer `0`: eine Cart Option id ist keine Änderung), `quantity` (die lokale `s_products.inventory`) und `context` (`optionId` und die angeforderte `quantity`). Ein gebundener Aktienanbieter wird vor den Listenern gefragt, und das lokale Inventar wird verwendet, wenn niemand antwortet.

```php
Event::listen('sCommerce.ResolveProductStock', function (array $payload) {
    return $payload['product']->sku === 'GIFT-CARD' ? 1000 : null;
});
```

### Bestandsanbieter

Ein Paket kann ein externes System, z.B. eine ERP, die Lagerquelle, durch Bindung von `Seiger\sCommerce\Interfaces\StockProviderInterface` in seinem Dienstleister: `app()->bind(StockProviderInterface::class, ErpStock::class)`. Es wird höchstens ein Anbieter verwendet.

- `available(sProduct $product, int $modificationId = 0, array $context = []): ?int` gibt die Menge zurück, oder `null`, um die Listener und dann das lokale Inventar zu verwenden.
- `commit(sOrder $order): bool` und `release(sOrder $order): bool` werden aufgerufen, wenn die Lagerreduzierung auf Bestellungen aktiviert ist (siehe [Einrichtung](../configuration.md#lagerbestand)). Gibt `true` zurück, wenn der Anbieter die Bestellung bearbeitet; sCommerce ändert dann keinen lokalen Bestand. Ein Auftrag wird von demjenigen freigegeben, der ihn beging: ein Auftrag, den sCommerce lokal dekrementiert hat, wird lokal wiederhergestellt, ohne den Anbieter zu fragen.
- Beide Methoden können nach einem Ausfall oder einem Absturz wieder laufen, so dass sie pro Bestellung idempotent sein müssen, z.B. durch die Reihenfolge UUID keyed.

### Lagerbestand aktualisieren

`Seiger\sCommerce\Services\StockWriter::set($productOrId, $quantity, 0, 'erp', $availability)` setzt das Inventar und, wenn angegeben, die Verfügbarkeit (`0` nicht verfügbar, `1` auf Lager, `2` auf Bestellung) eines Produkts. Eine GROUP-Variante ist eine eigene Produktreihe: Passieren Sie das Variantesprodukt. Ein nicht-Null `modificationId` wird abgelehnt, weil `s_product_modifications` Zeilen keine eigene Identität haben. Ein Schreiben, das nichts ändert, zeichnet kein Ereignis auf. Nichts in Core-Caches Bestandswerte, so dass kein Cache gelöscht wird; Listener von `sCommerce.ProductStockChanged` können ihre eigenen Caches löschen.

### sCommerce.ProductStockChanged

Seit 1.4.0 wird `sCommerce.ProductStockChanged` durch eine Änderung von `s_products.inventory` oder `s_products.availability` versendet, wer immer es geschrieben hat: die Produktform, der Import von CSV, `StockWriter` oder eine Vorratsreduzierung einer Bestellung. Es folgt den Lieferregeln der Bestelltermine: nur nach dem Commit, mit dem Event-Scope Kontext. Änderungen eines Produkts in einem Ereignisbereich werden von den ersten alten zu den letzten neuen Werten zusammengeführt, und eine Zusammenführung, die nichts ändert, wird fallengelassen.

Die Daten enthalten `event`, `productId`, `modificationId` (immer `0`), `sku`, `oldQuantity`, `newQuantity`, `oldAvailability`, `newAvailability` und `stockSource` (Schreibquelle `manager`, `import`, `order`, die an `StockWriter` übergebene Quelle oder bei anderen Modelländerungen die Quelle des Ereigniskontexts) sowie die Kontextschlüssel `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` und `occurredAt`. Aktienreduzierungen und -rückgänge von Aufträgen laufen in der Event-Scope-Quelle `inventory`.

Für Produkte, die nach Gewicht, Länge, Volumen oder Anzahl verkauft werden, sind alle Lagermengen (Inventar, Events, Commits und der Anbieter `available()`) Basiseinheiten: Gramm, Millimeter, Milliliter oder Artikel. Siehe [Messbare Mengen](measured-quantities.md#bestand-und-lieferungen).

### Bestandsänderungen bei der Bearbeitung einer Bestellung

Seit 1.4.0, wenn ein Manager die Produkte einer Bestellung ändert, deren Lager sCommerce lokal reduziert, folgt der Lagerbestand in der gleichen Anfrage: `StockCommitter::adjust($order)` nimmt oder gibt den Unterschied für geänderte, hinzugefügte und entfernte Linien, für Stück und gemessene Produkte gleichermaßen zurück. Die tatsächlichen Mengen der gemessenen Linien passen den Bestand auf die gleiche Weise an. Wenn ein Produkt zu wenig Vorrat für eine Erhöhung hat, wird die Bearbeitung nicht gespeichert. Die von einem Börsenanbieter getätigten Aufträge werden nicht vor Ort angepasst; der Anbieter sieht `sCommerce.OrderUpdated`. Eine spätere Rückgabe stellt genau die angepassten Mengen wieder her. Vor 1.4.0 hat Manager-Edits nicht reduzierten Bestand geändert.

`sCommerce::supportsIntegration('stock-provider')` meldet Unterstützung.

## Warenkorbpositionen aufteilen

### sCommerce.SplitCartLine

Seit 1.4.0 kann ein Listener einen Wageneintrag (ein Produkt mit einer Option und einer Menge) als mehrere Bestellzeilen zu unterschiedlichen Preisen verkaufen. sCommerce selbst hat keine Vorratspartien; dieses Ereignis lässt eine Menge Paket oder einen ERP Adapter seine eigenen Regeln anwenden. Typische Fälle:

- Waren mit einem Preis pro Los verbrauchen: Die Einheiten des älteren Loses werden zu seinem Preis verkauft, bevor das nächste Los eröffnet wird.
- Perishables: Einheiten von viel nahe an seinem Ablaufdatum und Zeit werden zuerst zu einem Markdown-Preis verkauft, der Rest des gleichen Eintrags zum regulären Preis.
- Waren, die aus einer Charge stammen müssen, wie z.B. Fliesen mit einem Farbton: Der Listener nennt die Charge auf der Linie.

Warenkorb, Checkout und Schnellbestellung eines einzelnen Produkts lösen das Ereignis nach der Preisermittlung für jeden Eintrag aus. Es enthält `product`, `optionId`, `quantity` (bei Messware in Basiseinheiten), `currency` und `pricing` (ermittelter Preis, siehe [sCommerce.ResolveProductPrice](#scommerceresolveproductprice)). Der erste Listener, der ein Array zurückgibt, entscheidet. Mit `null` bleibt der Eintrag ungeteilt.

Die Antwort ist eine Liste der Teile, deren Mengen bis zur Eingangsmenge addieren:

| Schlüssel | Erforderlich | Bedeutung |
|---|---|---|
| `key` | Ja | Einzigartig innerhalb des Eintrags: 1 bis 40 Buchstaben, Ziffern, `.`, `_` oder `-`, zum Beispiel `lot-11` |
| `quantity` | Ja | Positive Ganzzahl |
| `priceAsFloat` | Nein | Stückpreis in `currency`; ohne sie hat das Teil den Preis der Eintragung |
| `oldPriceAsFloat` | Nein | Durchgestrichener Preis einer Abmeldung; nur zusammen mit `priceAsFloat`, Standard keine |
| `label` | Nein | Text bis zu 255 Zeichen für Kunden und Manager, z.B. `Best before 27.10 18:00` |
| `allocation` | Nein | JSON-encodierbares Array, wie es auf der Bestellzeile gespeichert ist, zum Beispiel die Los-IDs und Mengen |

Jede andere Antwort, wie z.B. Mengen mit einer anderen Summe, einem doppelten Schlüssel oder einem negativen Preis, wirft `UnexpectedValueException`, so dass ein Listenerfehler nie zu einem falschen Preis verkauft wird.

```php
use Illuminate\Support\Facades\Event;
use Seiger\sCommerce\Cart\CartLineParts;

Event::listen(CartLineParts::EVENT, function (array $payload) {
    $lots = MyLots::sellable($payload['product']->id); // oldest first, each with id, quantity, price, markdown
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
                'label' => $lot->markdown !== null ? 'Best before ' . $lot->expiresAt->format('d.m H:i') : null,
                'allocation' => ['lots' => [['id' => $lot->id, 'quantity' => $units]]],
            ], static fn ($value) => $value !== null);
            $left -= $units;
        }
    }

    return $parts;
});
```

Jedes Teil wird zu einem Warenkorb und einer Bestellzeile:

- Die `line_key` ist `{productId}:{optionId}:{key}`, zum Beispiel `5:0:lot-11`.
- Der Preis, die Summe, VAT und die Einzahlungsschlüssel werden für den Teil berechnet. Gemeldete Containerbörsen füllen die Teile in Ordnung.
- Es enthält `part_key`, `part_label` (wenn gegeben) und `allocation` (wenn gegeben). Bestellen Sie E-Mails, den Bestellansicht im Manager und das Druckformular zeigen `part_label` unter dem Produkttitel.
- Nur im Warenkorb ist `cart_quantity` die Menge des gesamten Eintrags. Eine Mengenkontrolle einer geteilten Zeile muss diese Eingangsmenge senden, da `sCart::addProduct()` die Menge des Eintrags nicht von einem Teil, sondern von einem Teil bestimmt. `cart_quantity` wird nicht auf Bestellungen gespeichert.

Die Kassenpreise wieder seine Linien vor dem Speichern der Bestellung. Wenn sich der Split inzwischen geändert hat, zum Beispiel viel ausverkauft, unterscheiden sich die Linienschlüssel oder Preise, und der Kunde erhält `cart_changed` mit den neuen Linien und insgesamt.

Der Listener muss auch den Rest der Los-Regeln konsequent gestalten:

- **Bestand.** Über `sCommerce.ResolveProductStock` oder einen Bestandsanbieter geben Sie die verkaufbare Menge zurück.
- **Katalogpreis.** Geben Sie für Produktkarten über `sCommerce.ResolveProductPrice` den Preis der ersten Einheit zurück.
- **Bestand abbuchen.** Ein Anbieter mit `StockProviderInterface` liest `allocation` aus den Bestellpositionen und bucht den Bestand pro Charge ab. sCommerce wertet diese Aufteilung nicht aus und fasst die Teilmengen eines Produkts bei der lokalen Abbuchung wie bisher zusammen.

Teileschlüssel bleiben auf dem Server: Wenn ein Manager eine Bestellung speichert, halten die Zeilen `part_key`, `part_label` und `allocation` unter ihrem `line_key` gespeichert, und Linien, die im Manager hinzugefügt wurden, haben keine. Ein Manager, der die Menge einer geteilten Linie ändert, ändert die Linie, nicht ihre Zuweisung; der Aktienanbieter sieht `sCommerce.OrderUpdated`. Wiederholte Bestellungen halten die gespeicherten Preise und Etiketten aber fallen `allocation`.

`sCommerce::supportsIntegration('line-parts')` meldet Unterstützung.

## Zusätzliche Manager- und Frontend-Events

Manager-Events verwenden das evolution. prefix mit Laravel Event Listenern. Preisgestaltung Ereignisse verwenden ihre buchstäblichen sCommerce.* Namen ohne dieses Präfix. Frontend Callbacks verwenden die folgenden Namen; schließen Sie nicht aus, dass jeder Callback die gleichen Antwortfelder hat.

- `evolution.sCommerceManagerTabsEvent`
- `evolution.sCommerceManagerSettingsSaveEvent`
- `evolution.sCommerceAfterProductContentSave`
- `evolution.sCommerceAfterOrderSave`: Vermächtnis und nur Manager. Es feuert nach erfolgreichen spart in der Manager-Ordnung Formular, Bulk Status Änderungen, Bulk "Markieren wie bezahlt" und wiederholen Sie Aufträge, mit der gespeicherten Bestellung als `item`. Es feuert nicht für storefront Bestellungen; verwenden Sie die Bestellung Domain-Events oben.

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## sCommerce.ResolveCurrencies

Erweitern, ersetzen oder filtern Sie das freigegebene Währungsverzeichnis, ohne `config/currencies.php` zu bearbeiten. Bei einem Cache-Vermissen lädt sCommerce das ISO-Verzeichnis, ruft jeden Listener in der Registrierungsreihenfolge auf, wendet Projekt-`sCommerce.currencies.<alpha>`-Einstellungen an und ca. einen Monat lang die vollständige Liste. Jeder Listener erhält `['currencies' => Collection]` mit dem Ergebnis des vorherigen Listeners und kann eine Ersatzsammlung oder null zurückgeben. Der optionale `getCurrencies($where)` Filter läuft nach dem Caching.

Beispiel für die Implementierung von Listener, die eine benutzerdefinierte Währung hinzufügt:

```php
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
// Register in the project service provider before the first currency lookup.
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

Einstellungen gelten auch für benutzerdefinierte Zeilen: zum Beispiel kann `currencies.EUR_WAL.symbol` das Symbol des Listeners überschreiben. Listener laufen nur beim Wiederaufbau des freigegebenen Caches und dürfen nicht von Benutzern, Sitzungen oder Anfragen abhängen. Löschen Sie den Cache nicht bei jeder Anfrage oder im Inneren des Listeners. Melden Sie sich vor jedem Währungs-Lookup an. Nach dem Aktualisieren der Listenerdaten, Projekteinstellungen oder des Listenercodes verwenden Sie das Systemcache cleanup. Die nächste Anfrage baut das Verzeichnis wieder auf; eine bereits geladene Instanz hält ihre In-Memory-Liste, bis die Anfrage endet.

Dieser Haken erweitert nur das Verzeichnis. API Ereignisdaten-Validierung, sPricing Lagerung und Umwandlung müssen separat benutzerdefinierte Codes unterstützen, bevor sie Preise in ihnen importieren. Löschen Sie den bestehenden Währungs-Cache nach der Installation dieses Hakens, so dass eine zuvor zwischengespeicherte Liste nicht die Listener umgeht.
