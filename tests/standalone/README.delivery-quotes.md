# Checkout delivery quote checks

```sh
export SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php
php tests/standalone/scommerce-delivery-quotes.php
php tests/standalone/scommerce-delivery-input.php
php tests/standalone/scommerce-delivery-input-http.php
php tests/standalone/scommerce-storefront-hardening.php
```

Run on PHP 8.4, 8.5 and 8.6 with mbstring/SQLite; retain E_ALL and visible
deprecations. Dependency failures are separate from package failures and do not
establish a clean compatibility pass.

The quote fixture compares list/single previews with final persisted delivery and
order totals. It covers source/target currency and fallback, built-in Courier,
rounding, zero/negative/NaN/infinite source and conversion results, metadata setting
conflicts, Unicode/address changes, incomplete/invalid address, candidate-method
isolation, legacy quote/shipment fields, failed carriers, non-shipping carts,
metadata-only manager lookups, facade access and stale currency/cart refresh.
Previews must leave the session and selected checkout data unchanged.

Carriers, payments and mail are local doubles; ORM, setter, checkout and currency
selection paths are real. Existing HTTP, fulfilment, print and export suites cover
their actual boundaries. No site DB/bootstrap or live carrier HTTP is used.
`getDeliveries()`/`getDelivery()` are facade methods; this change adds no HTTP route.
Third-party providers and project view overrides require their own validation.
