# Configured payment instances and external refund checks

```sh
export SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php
php tests/standalone/scommerce-mixed-refunds.php
php tests/standalone/scommerce-payment-ledger.php
php tests/standalone/scommerce-payment-collection-policy.php
php tests/standalone/scommerce-offline-settlement.php
```

Run on PHP 8.4, 8.5 and 8.6 with mbstring/SQLite. Retain strict E_ALL and visible
dependency diagnostics; a diagnostic pass is not a clean strict compatibility pass.

The fixture includes the real payment-action baseline, then exercises two accounts
of one provider, immutable key/id bindings, mixed card/offline funds, legacy ambiguity
and reconciliation, account-specific partial capture in actual Blade, method switches,
uncertain retries and recovery, deleted/recreated keys, global net caps, delegated
local reservations, completed delegated replay without another store/call, unsupported
delegates and native offline instance limits.

External PHP recording checks cover both permissions, actual CMS actor, required
reason/refund id, retry-key conflicts, webhook-before/after deduplication, pending
confirmation, amount caps, rollback when the audit save is canceled, and exclusion
from provider reconciliation. Migration up/down/idempotency and locale labels are
checked. There is intentionally no external-refund manager button or HTTP action.

All storage is isolated SQLite, providers are local doubles, and native controller,
service, ledger, ORM, Blade and migration code are used. No site DB/config, live
provider/payment/dashboard, MySQL concurrent workers or project override is exercised.
Third-party adapters must implement the documented tuple/reservation/replay contract;
the fixture cannot certify unmodified third-party pipelines.
