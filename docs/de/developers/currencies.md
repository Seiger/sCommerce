---
id: currencies
title: Währungen
sidebar_position: 8
---

Legen Sie unter **Einstellungen** die verfügbaren Währungen des Shops und deren Wechselkurse fest.

## Verfügbare Währungen

Die Liste der verfügbaren Währungen entspricht ISO 4217.

Mit `sCommerce::getCurrencies()` rufen Sie im Controller die vollständige Liste der verfügbaren ISO-4217-Währungen ab.

```php
use Seiger\sCommerce\Facades\sCommerce;
...

$currencies = sCommerce::getCurrencies();
dd($currencies);
...

Illuminate\Support\Collection {#1351 ▼
  #items: array:158 [▼
    0 => array:6 [▼
      "name" => "UAE Dirham"
      "alpha" => "AED"
      "numeric" => "784"
      "symbol" => "د.إ"
      "exp" => 2
      "country" => "AE"
    ]
    1 => array:6 [▶]
    ...
    157 => array:6 [▶]
  ]
  #escapeWhenCastingToString: false
}
```

Für jede Währung stehen die folgenden Angaben zur Verfügung.
- Währungsbezeichnung
- Alphanumerischer Währungscode
- Numerischer Währungscode
- Internationales Symbol
- Anzahl der Dezimalstellen
- Länder, in denen die Währung verwendet wird

## Produktpreis und Währung

Legen Sie den Produktpreis in der gewünschten Währung fest. Die Auswahl im Feld **Preis** gilt für alle Preise des Produkts. Verwendet Ihr Shop mehrere Währungen, hinterlegen Sie in der Benutzersitzung eine der unter **Manager → Module → Commerce → Einstellungen** aktivierten Währungen.

Im Basiscontroller der Website können Sie die Standardwährung für den Benutzer festlegen.

```php
if (!isset($_SESSION['currency'])) {
    $_SESSION['currency'] = 'USD';
}
```

Andernfalls gilt die in der Shopkonfiguration gewählte **Hauptwährung**.

Mit der folgenden Funktion zeigen Sie den Produktpreis unabhängig von der Währungsauswahl des Benutzers an.

```php
echo $product->priceTo('EUR');
```

`priceTo('XXX')` rechnet den Produktpreis in die gewählte Währung um und liefert eine gemäß der sCommerce-Konfiguration formatierte Zeichenfolge.

Mit `priceToNumber('XXX')` erhalten Sie den umgerechneten Preis als unformatierte Zahl.

## Wechselkurse

Wählen Sie in den Einstellungen die verfügbaren Währungen und die Hauptwährung. Bei mehr als einer aktiven Währung erscheint die Registerkarte Währungen. Für die Richtung A → B gilt ein eigener Faktor, beispielsweise 50.55 oder 0.012345. Tragen Sie den Gegenkurs separat ein. Die Kurse werden nicht automatisch abgerufen. sCommerce speichert sie in `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Für fehlende Paare gilt 1. Ein expliziter Nullwert garantiert keine Umrechnung im Verhältnis 1:1. Die Anzahl angezeigter Nachkommastellen des Preises ist unabhängig von der Kursgenauigkeit.

## Währungsauswahl im Shop

Aktivieren Sie die Währungen in den Commerce-Einstellungen und legen Sie die Wechselkurse für die benötigten Paare fest. Fehlt ein Kurs, gilt `1`. `getCurrencies()` liefert das gesamte Währungsverzeichnis. Für die Währungsauswahl verwenden Sie die Shopliste `basic.available_currencies`.

Ergänzen Sie die folgende POST-Route in der Routendatei, die der Service Provider Ihres Projekts lädt. `/shop/currency` ist eine Projektroute und wird von sCommerce nicht registriert. Die Middleware `web` schützt das Formular vor CSRF. Speichern Sie die Auswahl in `$_SESSION`. Dort liest sCommerce sie aus.

```php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Seiger\sCommerce\Facades\sCommerce;

Route::middleware('web')->post('/shop/currency', function (Request $request) {
    $data = $request->validate([
        'currency' => ['required', 'string'],
    ]);

    $currency = strtoupper(trim($data['currency']));
    $allowed = (array) sCommerce::config('basic.available_currencies', []);

    abort_unless(in_array($currency, $allowed, true), 422);

    $_SESSION['currency'] = $currency;

    return back();
})->name('shop.currency');
```

Ergänzen Sie die Währungsauswahl in Ihrer Blade-Vorlage.

```blade
<form method="POST" action="{{ route('shop.currency') }}">
    @csrf

    <select name="currency" onchange="this.form.submit()">
        @foreach((array) sCommerce::config('basic.available_currencies', []) as $code)
            <option value="{{ $code }}"
                @selected(sCommerce::currentCurrency() === $code)>
                {{ $code }}
            </option>
        @endforeach
    </select>

    <button type="submit">Währung wechseln</button>
</form>
```

Die Route prüft den ausgewählten Code anhand der aktivierten Shopwährungen, speichert ihn für die aktuelle Sitzung und leitet den Besucher zurück. sCommerce prüft zuerst die Sitzung und dann das Cookie `currency`. Fehlt eine Auswahl, gilt `basic.main_currency`. Das Beispiel legt kein dauerhaftes Cookie an.

Behalten Sie die Weiterleitung bei, da `currentCurrency()` die Währung für die Dauer der aktuellen Anfrage zwischenspeichert. Bei der nächsten Anfrage werden die Preise in der gewählten Währung angezeigt und die Warenkorbsummen neu berechnet. Laden Sie bei AJAX nach dem erfolgreichen Speichern die Seite neu. Die aktuelle Anfrage würde noch die bisherigen Preise liefern. Platzieren Sie die Währungsauswahl vor dem Checkout. Die Währung einer bestehenden Bestellung ändert sich dadurch nicht.

## Währung einer gespeicherten Bestellung

Der Währungswechsel im Shop gilt für die aktuelle Sitzung. In den [Bestelldetails](../user-guide.md) können Sie die Währung auch nach einer Zahlung ändern. `OrderCurrency::options()` enthält die aktuelle Währung und die Währungen aus `basic.available_currencies`. Für die Umrechnung von UAH in USD ist ein positiver, endlicher Kurs `UAH_USD` erforderlich. Weder der Gegenkurs noch der Standardwert 1 ersetzen einen fehlenden Kurs.

Übermitteln Sie in `details[payment]` die Ausgangswährung `source_currency`, die Zielwährung `currency` und den Kurs `rate` aus der Vorschau. Der Server prüft den aktuellen Kurs. Haben sich Ausgangswährung oder Kurs geändert, erhalten Sie den Status 409 und müssen die Bestellung neu laden. Eine nicht verfügbare Währung oder ein fehlender Kurs führt zu Status 422.

`OrderCurrency::convert()` rechnet gespeicherte Preise, Versandkosten, Rabatte, Steuern, Summen und Raten des Zahlungsplans um. Einzelpreise werden auf fünf Nachkommastellen gerundet, der Gesamtbetrag auf zwei. Die Felder `payment_link` und `payment_url` werden aus `payment_info` entfernt. Der Link wird dadurch beim Anbieter nicht widerrufen. Wie frühere Zahlungen angerechnet werden, steht im [Zahlungsjournal](./payments/index.md).
