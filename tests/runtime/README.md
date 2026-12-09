# Runtime regression checks

Complete payment keys in Orders filters and browser-independent navigation checks:
[../standalone/README.order-payment-filter.md](../standalone/README.order-payment-filter.md).

Standard/quick order placement translations and legacy replay messages:
[../standalone/README.order-messages.md](../standalone/README.order-messages.md).

Automatic payment/delivery discovery without broad vendor autoload:
[../standalone/README.method-discovery.md](../standalone/README.method-discovery.md).

Payments manager discovery/list diagnostics and actual Blade:
[../standalone/README.payment-manager-diagnostics.md](../standalone/README.payment-manager-diagnostics.md).

Local module/country language includes and manager session/cache fixtures:
[../standalone/README.language-files.md](../standalone/README.language-files.md).

Run each `*-test.php` with `PACKAGE_AUTOLOAD` pointing at an installed Evolution CMS 3.6.x `core/vendor/autoload.php`. The test bootstrap loads this package from the checkout ahead of any consumer classmap. Fixtures use isolated SQLite databases and temporary files; no site database is used. The CI matrix executes PHP 8.4, 8.5 and 8.6; the 8.6 job is currently non-blocking. A dependency deprecation failure is not a clean compatibility pass.

Product-only score/binding, prefix, manager-dispatch and storefront regressions: [../standalone/README.product-search.md](../standalone/README.product-search.md).

Attribute-only score/binding, translation-prefix and manager regressions: [../standalone/README.attribute-search.md](../standalone/README.attribute-search.md).

CSV language selection, header parsing and bound alias/SEO ordering: [../standalone/README.csv-languages.md](../standalone/README.csv-languages.md).

Checkout replay/HTTP/race fixtures and migration/client contract: [../standalone/README.checkout-submissions.md](../standalone/README.checkout-submissions.md).

Delivery trust boundary/setter/final-submit/Blade checks: [../standalone/README.delivery-input.md](../standalone/README.delivery-input.md).
