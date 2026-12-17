# Isolated sCommerce regression checks

Orders filtering by complete payment-instance keys, real Blade and navigation:
[README.order-payment-filter.md](README.order-payment-filter.md).

Order placement translations, project/fallback behavior and legacy success replays:
[README.order-messages.md](README.order-messages.md).

Automatic payment/delivery discovery through static declaration ancestry:
[README.method-discovery.md](README.method-discovery.md).

Payments manager discovery/list error isolation, redacted diagnostics and actual Blade:
[README.payment-manager-diagnostics.md](README.payment-manager-diagnostics.md).

Local module/country language includes, session/cache fallback and path confinement:
[README.language-files.md](README.language-files.md).

The not-found listener checks need only PHP, without CMS dependencies. Run each
scenario in a separate process because Manager/API mode constants are immutable:

```sh
for scenario in missing manager api product language empty unknown forwarded error-page unauthorized-page; do
    php tests/standalone/scommerce-not-found-request.php "$scenario" || exit 1
done
```

Run from the package root with SQLite, mbstring and the dependencies of a compatible
Evolution CMS installation. The CMS is not bootstrapped; database checks use in-memory SQLite.

For each change, run the relevant runtime tests and PHP lint on **PHP 8.4, 8.5
and 8.6**. Missing local binaries/extensions require a prepared isolated runtime
or an explicit blocked result; lint alone does not confirm runtime compatibility.
Keep warnings/deprecations enabled and distinguish package failures from dependency
failures. Tests requiring an explicit database fixture, such as `*-concurrency.php`,
run separately with their documented opt-in environment and disposable database.

```sh
export SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php
php tests/standalone/scommerce-bulk-status.php
php tests/standalone/scommerce-bulk-menu.php
php tests/standalone/scommerce-manager-menu.php
php tests/standalone/scommerce-bulk-export.php
php tests/standalone/scommerce-new-order.php
php tests/standalone/scommerce-notify-email.php
php tests/standalone/scommerce-email-template-settings.php
php tests/standalone/scommerce-review.php
php tests/standalone/scommerce-review-migration.php
php tests/standalone/scommerce-physical-attributes.php
php tests/standalone/scommerce-physical-select-migration.php
php tests/standalone/scommerce-repeat.php
php tests/standalone/scommerce-order-events.php
php tests/standalone/scommerce-credentials-column.php
php tests/standalone/scommerce-payment-ledger.php
php tests/standalone/scommerce-webhook-dispatch.php
php tests/standalone/scommerce-payment-actions.php
php tests/standalone/scommerce-payment-schedule.php
php tests/standalone/scommerce-offline-settlement.php
php tests/standalone/scommerce-line-identity.php
php tests/standalone/scommerce-fulfilment.php
php tests/standalone/scommerce-checkout-context.php
php tests/standalone/scommerce-order-taxes.php
php tests/standalone/scommerce-vat-display.php
php tests/standalone/scommerce-container-deposit.php
php tests/standalone/scommerce-shipments.php
php tests/standalone/scommerce-stock.php
php tests/standalone/scommerce-product-link.php
php tests/standalone/scommerce-measured-quantities.php
php tests/standalone/scommerce-actual-quantities.php
php tests/standalone/scommerce-line-parts.php
php tests/standalone/scommerce-currency-settings.php
php tests/standalone/scommerce-config-files.php
php tests/standalone/scommerce-storefront-csrf.php
php tests/standalone/scommerce-storefront-locale.php
php tests/standalone/scommerce-csv-uploads.php
node tests/standalone/scommerce-bulk-status.mjs
node tests/standalone/scommerce-bulk-export.mjs
node tests/standalone/scommerce-review.mjs
node tests/standalone/scommerce-repeat.mjs
node tests/standalone/scommerce-payment-actions.mjs
node tests/standalone/scommerce-measured-quantities.mjs
node tests/standalone/scommerce-currency-settings.mjs
node tests/standalone/scommerce-storefront-csrf.mjs
```

`scommerce-payment-ledger.php` also runs against a disposable MySQL/MariaDB or PostgreSQL database when
`SCOMMERCE_TEST_DB_DRIVER` (`mysql` or `pgsql`) and `SCOMMERCE_TEST_DB_HOST`, `_PORT`, `_DATABASE`,
`_USERNAME`, `_PASSWORD` are set; it drops and recreates its tables there.

Package classes, Blade templates and translations are loaded from this checkout,
not the installed consumer copy. These checks do not replace browser QA.
The new-order checks cover draft initialization and rendering, not order creation.

`scommerce-csv-uploads.php` loads the sibling sTask checkout (`STASK_TEST_SOURCE`
can specify its `src` directory). It checks real regular/chunked/task uploads,
stask permission, owner isolation, primary/legacy root selection, receipt-bound
CSV admission and sessionless worker parsing with temporary files and SQLite.
It also runs claimed tasks through the sTask executor in process, checks rejection
before queueing or writing products, and reads exported CSV back to verify quoting,
Unicode, newlines and BOM settings. No background process or site is started.

`scommerce-storefront-csrf.php` registers the actual routes on an isolated Illuminate
router with synthetic Evo sessions and replaces only domain handlers with side-effect
spies. It checks all browser actions and friendly URL variants, valid body/header
tokens, malformed/missing/rotated tokens, unchanged session state on refusal, and
the separate callback route boundary. No real session store or database is opened.
The `.mjs` companion executes the shipped cart, wishlist and shared request scripts
with fake browser/fetch objects to check token transport and HTTP refusal handling.
For the actual core `StartSession` + `SessionProxy` integration, run each scenario
in a separate process (the proxy initializes once per HTTP request). This loads
only core helper files, using an array session store and a fresh native temp folder:

```sh
for scenario in valid missing rotated; do
    php tests/standalone/scommerce-storefront-csrf.php --session "$scenario" || exit 1
done
```

The session scenarios require the core's `mbstring` extension. The valid scenario
also compiles/renders the three shipped Blade views with the real core token helper.

`scommerce-config-files.php` writes only to a fresh native temporary directory.
It checks both manager settings writers, PHP-literal round trips, rejected values,
failed/partial writes, file permissions and concurrent readers/writers. Its child
processes use the same temporary fixture; no CMS or site configuration is loaded.

`scommerce-measured-quantities.php` compares the piece cart and order JSON with
`fixtures/piece-cart-master.json`, captured from `master` by `fixtures/piece-cart-capture.php`; the
measured-quantity vectors in `fixtures/measured-quantities.json` are shared by the PHP and JS checks.

Physical attribute checks run the actual fresh installation and additive upgrade migration,
verify positive legacy values are consumed and zeroed atomically on save, and exercise decimal attribute, copy and delivery flows.

```bash
php tests/standalone/scommerce-checkout-validation.php
```


Manager authorization and explicit POST UI checks: [README.manager-access.md](README.manager-access.md). Authorized manager fixtures need the corresponding action grants; an `exec_module`-only actor is read-only for the new mutations.


Manager review allowlist, atomic vote updates and opt-in row-lock tests: [README.review-write.md](README.review-write.md).

Product search relevance/bindings and actual manager dispatch: [README.product-search.md](README.product-search.md).

Attribute search bindings, translation prefixes and manager dispatch: [README.attribute-search.md](README.attribute-search.md).

CSV locale bindings, alias/SEO priority, config and header fixtures: [README.csv-languages.md](README.csv-languages.md).

Opt-in checkout replay keys, HTTP and multi-process race tests: [README.checkout-submissions.md](README.checkout-submissions.md).

Delivery input projection, method changes, pickup compatibility and escaped manager rendering: [README.delivery-input.md](README.delivery-input.md).
