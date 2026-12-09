# Courier address checks

```sh
export SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php
php tests/standalone/scommerce-courier-address.php
php tests/standalone/scommerce-courier-address-http.php
php tests/standalone/scommerce-delivery-quotes.php
php tests/standalone/scommerce-checkout-validation.php
```

Run PHP 8.4, 8.5 and 8.6 with mbstring, SQLite, DOM and the installed Illuminate
dependencies. Keep E_ALL diagnostics visible. Dependency deprecations blocking a
strict run do not count as a clean compatibility pass.

The fixture uses the actual Courier rules, city pricing, checkout setter/final
order writes and package Blade. It covers Unicode, textual/integer house and
apartment identifiers, zero-prefixed postal codes, empty/null optional fields,
alternate-recipient contacts, legacy recipient/profile address values, strict
ISO and accepted legacy local dates/times, invalid shapes, bounds and schedule
values. Rejected input must leave session/order/payment state unchanged.

Rendered inputs are parsed from actual HTML and submitted back to the setter;
their names must match validation rules. Checks cover restoring the selected
receiver and validation error keys matching the actual bracketed input names,
saved/legacy address precedence, explicit clearing, matching city
tariffs, escaped values and malformed stored containers. Every new locale label
must exist, with new ru values equal to Ukrainian.

The HTTP fixture executes the actual JSON/form and suffixed storefront routes,
including CSRF and final persistence. Existing setter validation responses retain
HTTP 200 with `success=false`; this task does not change that response contract.

Everything uses isolated SQLite and fake products, payment/mail and carrier
configuration. No site/bootstrap, real carrier requests or live browser/Alpine
session is involved. Project widget overrides must be updated and checked in
their own checkout.
