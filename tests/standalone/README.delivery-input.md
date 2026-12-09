# Delivery input boundary checks

```sh
export SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php
php tests/standalone/scommerce-delivery-input.php
php tests/standalone/scommerce-delivery-input-http.php
php tests/standalone/scommerce-delivery-render.php
```

Run relevant checks and PHP lint on 8.4, 8.5 and 8.6 with mbstring/SQLite. The
measured-quantity regression also needs bcmath. Keep E_ALL/deprecations visible;
dependency failures do not establish a clean compatibility pass.

`setOrderData()` validates partial delivery updates against the effective method,
including when the method is omitted in a later address request. Switching methods
clears all previous delivery data before admitting the new address. Invalid updates
retain the current session. A failed provider quote also restores local state.
Full validation runs at final submit after authoritative cart refresh, before
quoting, order persistence or payment. Cart lines/cost/currency cannot be replaced
through the partial setter.

Only explicitly validated scalar/null leaves enter the delivery DTO. Parent `array`
rules do not admit unknown children. Declare address children or scoped wildcards,
for example `delivery.courier.city` or `delivery.custom.contacts.*.name`. Explicit
legacy root address fields remain supported. Inactive registered/built-in method
branches and root-wide `delivery.*` rules cannot admit another method's data.
Literal dotted/asterisk keys cannot alias validation paths.

Quote and shipment fields (`cost`, `currency`, `required`, tracking, shipment IDs,
status, labels, provider state and timestamps) remain server-owned regardless of
extension rules. Common underscore/hyphen/camelCase spellings are excluded as well.
Methods still own address constraints and must derive quotes from trusted server
data; this projection cannot certify arbitrary custom pricing/provider logic.

Pickup accepts both its legacy address string (up to 255 characters) and the shipped
widget's `delivery.pickup.location` index. Submitted indices must identify a current
configured location. Courier field formats and requirements remain those of its
existing rules; broader courier address/date changes are separate work.

The actual manager order Blade template escapes address labels/values and renders
nested legacy values as escaped JSON text. Malformed legacy method shapes are
ignored for the method lookup. The orders list uses a string currency key to avoid
the PHP 8.5 deprecation for old/minimal rows without a currency.

Fixtures use real setters, checkout, ORM, shipment schema and Blade, fake providers,
fake payment/mail and isolated SQLite. They assert server quotes, Unicode, invalid
shape rejection, method changes, protected/wildcard fields, pickup compatibility,
zero shipment rows and escaped manager rendering. The render fixture includes
existing bulk menu checks as setup. No site bootstrap/DB, browser, real carrier,
payment or mail service is used. Project overrides/third-party implementations
and production behavior require their own validation.
