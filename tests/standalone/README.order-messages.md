# Order placement message translations

```sh
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-order-messages.php
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-order-messages-checkout.php
```

Run runtime checks and lint on PHP 8.4, 8.5 and 8.6 with warnings/deprecations
enabled. Keep strict dependency failures separate from diagnostic passes.

Both standard and quick checkout retain `sCommerce::order.success`, supplied by
`lang/{en,uk,ru,de,fr,pl}/order.php`. The new ru text equals Ukrainian. The message
confirms order placement and makes no claim that payment has completed.

The shared resolver first uses the current translator and its configured fallback,
including ordinary namespace and full-key JSON project overrides. If no usable
string is found, it asks the translator for English, then uses bundled English if
overrides are empty, non-string or a raw key. Locale/fallback configuration is never
mutated. Namespace overrides use `vendor/sCommerce/<locale>/order.php` beneath the
active application translation root; the original key remains compatible.

The translation suite uses the real FileLoader and isolates the resolver from
models, covering all six locales, configured/absent fallback, project/JSON
overrides and malformed values. The checkout suite executes real standard and
quick order methods against SQLite `:memory:` with recording payment and email
adapters. It verifies orders, payment calls, redirects and fake notifications;
validation and declined/false/throwing payment responses keep their own messages.

Completed receipts saved before the fix may contain the raw success key. Both
public checkout paths translate that exact key only for a successful response,
without rewriting the receipt or repeating payment/mail/order work. Existing
human-readable messages and failure snapshots retain their stored values.

All project translation files are created in owned temporary directories and
removed at shutdown. No CMS/site bootstrap, site database/configuration change,
real payment or SMTP request occurs. These tests do not certify browser or
production deployment. No migration or new dependency is required.

Related regressions: `scommerce-checkout-validation.php`,
`scommerce-checkout-submissions.php`, `scommerce-checkout-submissions-http.php`.
