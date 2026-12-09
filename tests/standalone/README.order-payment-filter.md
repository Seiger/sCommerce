# Complete payment keys in Orders filters

```sh
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-payment-filter-keys.php
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-order-payment-filter.php
node tests/standalone/scommerce-order-payment-filter.mjs
```

Run PHP runtime checks and lint on PHP 8.4, 8.5 and 8.6 with warnings and
deprecations enabled. Run the JavaScript navigation fixture separately; it has no
PHP-version dependency. Dependency-blocked strict runs are not compatibility passes.

Payment `key` comes from `getIdentifier()` (name plus the configured identifier for
BasePaymentMethod). `getPayments()` and `getPayment()` reserve it alongside the
other system metadata; ordinary provider settings remain flattened and available.
The Orders module keeps options by `key`, and the actual Blade checkbox value and
checked state use that same key. Stored order keys and their format are unchanged.

New navigation sends `payment_method[]=...` values so commas, case, quotes,
Unicode and identifier whitespace stay opaque. Changing/resetting a menu removes
both scalar and bracketed/indexed forms and resets pagination, retaining unrelated
filters. Legacy scalar keys and comma-separated built-in URLs such as
`payment_method=cash,bank_invoice` remain supported. A base provider name never
expands to every configured instance. Invalid non-string array entries are ignored.

The metadata suite uses the actual checkout APIs with inert providers and no
models. The manager suite executes the real Orders module, real BasePaymentMethod
instances and real Orders Blade over SQLite `:memory:` with empty, `evo_` and
`shop-` prefixes. It covers exact instance matching, distinct entries/titles,
checked values, legacy URLs, multiple keys, status/payment-state/delivery/date and
search combinations, live/test isolation, soft deletion, pagination and read-only
DB snapshots. SQL-looking keys are literal bound values. The MySQL grammar is
compiled to confirm equivalent JSON extraction/bindings; no MySQL server is used.

Payment filtering uses native Laravel JSON selector grammar. SQLite identity
`JSON_UNQUOTE` and a small `CONCAT_WS` compatibility function serve only unchanged
legacy delivery/search expressions. Fixtures use PHP 8.4+'s `Pdo\Sqlite` driver
and `createFunction()`, avoiding the deprecated PDO SQLite method names.

The Node fixture runs the actual navigation block extracted from Orders Blade
against a minimal DOM boundary. All configuration/view caches live in one owned
temporary directory and are removed on shutdown. No CMS/site bootstrap, site DB,
credentials/configuration write, payment transport, browser or network is used.
No migration or new dependency is required.

Relevant regressions: `scommerce-manager-access.php`, `scommerce-bulk-menu.php`
and `scommerce-fulfilment.php`.
