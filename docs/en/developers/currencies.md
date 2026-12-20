---
id: currencies
title: Currencies
sidebar_position: 8
---

Select the currencies your store accepts in Settings and configure their exchange rates.

## Available currencies

Call `sCommerce::getCurrencies()` in your controller to retrieve the full ISO 4217 currency directory.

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

Each entry includes the following details.

- Currency name
- Alphabetic code
- Numeric code
- Currency symbol
- Number of decimal places
- Countries where the currency is used

## Product price and currency

The currency you select in the Price field applies to all prices for that product.

If the store supports multiple currencies, store one of the currencies enabled under **Admin Panel → Modules → Commerce → Settings** in the user’s session. Your site’s base controller can set the default.

```php
if (!isset($_SESSION['currency'])) {
    $_SESSION['currency'] = 'USD';
}
```

If you do not set a default for the user, sCommerce falls back to the store’s **Main currency**.

To display a product price in a specific currency regardless of the customer’s choice, pass the currency code to the method below.

```php
echo $product->priceTo('EUR');
```

`priceTo('XXX')` converts the price to the requested currency and returns a string formatted according to the sCommerce settings. For an unformatted number, use `priceToNumber('XXX')`.

## Exchange rates

Choose the available currencies and main currency in Settings. The Currencies tab appears when more than one currency is enabled. Each direction has its own conversion rate. For example, A → B can use a multiplier of 50.55 or 0.012345. Set the reverse rate separately. sCommerce does not fetch rates automatically. Values are stored in `core/custom/config/seiger/settings/sCommerceCurrencies.php`. A missing pair defaults to 1. Entering zero explicitly does not guarantee a 1:1 conversion. Set the number of decimal places for displayed prices independently of the precision of the exchange rate.

## Storefront currency switcher

Enable the currencies in Commerce settings and configure the conversion rates for the pairs you use. Missing rates default to `1`. The `getCurrencies()` method returns the entire directory. Use the store’s `basic.available_currencies` list for the switcher.

Add this POST route to your project’s route file loaded by its service provider. `/shop/currency` is a project route; sCommerce does not register it. The `web` middleware provides the form’s CSRF protection. Store the choice in `$_SESSION`, which sCommerce reads:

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

Add the switcher to your Blade template:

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

The route validates the selected code against the shop’s enabled currencies, stores it for the current session and redirects back. sCommerce reads the session first, then the `currency` cookie, and otherwise uses `basic.main_currency`. This example does not create a persistent cookie.

Keep the redirect because `currentCurrency()` caches the currency for the current request. The following request displays prices and recalculates cart totals in the selected currency. For an AJAX implementation, reload the page after a successful write instead of rendering prices in the same request. Offer the switcher before checkout. It cannot change the currency of an existing order.

## Currency of a saved order

The storefront switcher affects the current session. Managers can change the currency of a paid order in [order details](../user-guide.md). `OrderCurrency::options()` includes the current currency and those in `basic.available_currencies`. Converting UAH to USD requires a finite, positive `UAH_USD` rate. Neither the reverse pair nor a default rate of 1 can substitute for a missing rate.

In `details[payment]`, send the original `source_currency`, the target `currency` and the preview `rate`. The server checks the current rate. If the original currency or rate has changed, reload the order after a 409 response. An unavailable currency or missing rate returns 422.

`OrderCurrency::convert()` converts stored prices, shipping, discounts, taxes, totals and scheduled installments. It rounds unit prices to five decimal places and the order total to two. It removes `payment_link` and `payment_url` from `payment_info`. This does not revoke the link at the provider. See the [payment ledger](./payments/index.md) for how earlier payments count.
