# Payments manager diagnostics

```sh
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-payment-manager-diagnostics.php
```

Run runtime checks and lint on PHP 8.4, 8.5 and 8.6, keeping warnings and
deprecations visible. A dependency-blocked strict run is not a compatibility pass;
report any separate diagnostic run explicitly.

The fixture executes the real manager module's `paymentsDiscover` and `payments`
branches, using in-memory SQLite, a private Composer classmap and the real
`paymentsTab.blade.php`. Only the CMS-dependent outer layout is replaced. The
real VarDumper handler hook produces buffered HTML-like output so the test detects
`dump()` calls even when a CLI dumper would otherwise write to a separate stream.

Autoload RuntimeException/Error/ParseError, provider constructor failures and
metadata failures must leave the response free of dumps and exception messages.
Healthy candidates before/after failures register, repeated discovery does not
duplicate them, and healthy configured instances still render. Existing POST,
permission, CSRF and namespace-exclusion checks remain in effect. Missing/empty
saved class names are skipped without conversion warnings. No saved method is
deleted or changed by listing; pagination still counts stored records.

Diagnostics use warning-level records in the existing `scommerce` log channel:
fixed message `sCommerce payment method was skipped`, with only `stage`
(`discovery`, `registration`, `listing`), `method_class` and `exception_type`.
Malformed class metadata becomes `[unavailable]`; anonymous exception types do
not carry source paths. Messages, exception objects/traces, credentials, settings
and request data are omitted. Channel selection and log-write failures must not
stop other methods. Tests capture the exact log records without writing site logs.

All classmap, autoload and compiled-view files live in one owned temporary
directory, removed at shutdown. The CMS is not bootstrapped and providers make no
HTTP calls. The test does not certify live CMS routing or logging infrastructure.
Static declaration filtering of the Composer classmap is covered by
[README.method-discovery.md](README.method-discovery.md). Provider code is not
sandboxed by this exception-handling policy.

Related regressions: `scommerce-manager-access.php` and `scommerce-payment-view.php`.
