---
id: currencies
title: Währungen
sidebar_position: 8
---

Die Liste der verfügbaren Währungen dieses Stores sowie deren Wechselkurs ist auf der Registerkarte Einstellungen konfiguriert.

## Verfügbare Währungen

Die Liste der verfügbaren Währungen ist nach dem Standard ISO 4217 dargestellt.

Um die gesamte Liste der verfügbaren Währungen in Ihrem Controller anzuzeigen, rufen Sie einfach die `sCommerce::getCurrencies()`-Methode auf. Damit wird die gesamte Liste für ISO 4217 zurückgegeben.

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

Die Währungsdaten umfassen:
- Währungsbezeichnung
- alphanumerischer Währungscode
- Digitaler Währungscode
- ein internationales Symbol
- Anzahl der Dezimalstellen
- Vertriebsländer

## Produktpreis und Währung

Sie haben die Möglichkeit, den Preis des Produktes abhängig von der gewählten Währung festzulegen. Die Währung für alle Produktpreise wird für das Feld Preis ausgewählt. Wenn Sie mehr als eine Währung in Ihrem Shop verwenden, müssen Sie sicherstellen, dass eine der Währungen, die für die Website verfügbar sind, der Benutzersitzung hinzugefügt wird, deren Liste im Register **Verwaltung → Module → Commerce → Einstellungen** konfiguriert ist.

Sie können den Basiscontroller Ihrer Website verwenden, um die Währung für den Benutzer standardmäßig festzulegen.

```php
if (!isset($_SESSION['currency'])) {
    $_SESSION['currency'] = 'USD';
}
```

Wenn dies nicht getan wird, dann ist die Standardwährung des Benutzers die Währung, die als **Hauptwährung** in der Store-Konfiguration ausgewählt wird.

Wenn der Produktpreis unabhängig von der Währung des Benutzers angezeigt werden muss, verwenden Sie die folgende Funktion:

```php
echo $product->priceTo('EUR');
```

Die Methode `priceTo('XXX')` zeigt den Produktpreis, der in die gewählte Währung umgewandelt wird, in Form eines Strings an, der nach der Konfiguration sCommerce formatiert ist.

Wenn Sie nur eine unformatierte Nummer mit dem Preis in der gewählten Währung erhalten möchten, dann verwenden Sie die `priceToNumber('XXX')`-Methode.

## Wechselkurse

Wählen Sie in den Einstellungen die verfügbaren Währungen und die Hauptwährung. Bei mehr als einer aktiven Währung erscheint die Registerkarte Währungen. Für die Richtung A → B gilt ein eigener Faktor, beispielsweise 50.55 oder 0.012345. Tragen Sie den Gegenkurs separat ein. Die Kurse werden nicht automatisch abgerufen. sCommerce speichert sie in `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Für fehlende Paare gilt 1. Ein expliziter Nullwert garantiert keine Umrechnung im Verhältnis 1:1. Die Anzahl angezeigter Nachkommastellen des Preises ist unabhängig von der Kursgenauigkeit.


## Währungsauswahl im Shop

Aktivieren Sie die Währungen in Commerce-Einstellungen und konfigurieren Sie die Umrechnungskurse für die Paare, die Sie verwenden. Eine abwesende Rate ist auf `1` voreingestellt. `getCurrencies()` gibt das Währungsverzeichnis zurück; der Switcher muss die Liste von shop-`basic.available_currencies` verwenden.

Fügen Sie diese Route POST zu Ihrer von seinem Dienstleister geladenen Projektroute hinzu. `/shop/currency` ist eine Projektroute; sCommerce registriert sie nicht. Die `web` Middleware bietet den Schutz von CSRF. Speichern Sie die Auswahl in `$_SESSION`. sCommerce liest diesen Wert.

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

Fügen Sie den Schalter zu Ihrer Blade-Vorlage hinzu:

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

    <button type="submit">Change currency</button>
</form>
```

Die Route validiert den ausgewählten Code gegen die aktivierten Währungen des Shops, speichert ihn für die aktuelle Sitzung und leitet ihn zurück. sCommerce liest zuerst die Sitzung, dann das `currency`-Cookie und verwendet ansonsten `basic.main_currency`. Dieses Beispiel erstellt kein dauerhaftes Cookie.

Weiterleitung beibehalten: `currentCurrency()` speichert die Währung für die aktuelle Anforderung. Die folgende Anfrage zeigt die Preise an und berechnet die Warenkorbsummen in der gewählten Währung neu. Für eine AJAX-Implementierung laden Sie die Seite nach einem erfolgreichen Schreiben neu, anstatt Preise in der gleichen Anfrage zu rendern. Platzieren Sie Währungswechsel vor dem Checkout; es ändert nicht die Währung einer bestehenden Bestellung.
