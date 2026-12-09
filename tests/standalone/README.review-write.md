# Manager review writes

Run the isolated checks on **PHP 8.4, 8.5 and 8.6**, with SQLite, mbstring and
compatible CMS dependencies. Repeat the PHP commands below with each runtime;
report dependency deprecations separately and do not suppress them to claim a pass:

```sh
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-review-write.php
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-review.php
node tests/standalone/scommerce-review.mjs
```

The focused test executes the actual `ReviewActionController`, `ReviewWriter`,
`sReview` events and `module/sCommerceModule.php`. Its database is prefixed
SQLite `:memory:`. The config file belongs to an owned temporary directory and
is removed on exit. It never bootstraps a CMS or accesses a site database.

Coverage includes system/unknown fields and a future schema column; rating,
publication, text and relation validation; valid Unicode and long messages;
server-generated identity/timestamps; safe photo removal; body-only data;
direct/module authorization and CSRF; replayed saves; vote changes on publication,
rating, product moves and deletion; parent cycles/product/locale mismatch; and
rollback after a model veto, a saved listener failure or either aggregate update.
Nested transaction tests verify cache timing and discarded rollback callbacks.

The existing review/schema/Blade check now calls the actual writer instead of
extracting the removed schema-driven assignment block. Initial-rating tests
retain model/default coverage; the actual last-vote removal runs in the writer test.

## Real row-lock concurrency (explicit opt-in)

Use only a new disposable container with the exact fixture database and credentials
below. The test creates prefixed tables and cannot be run against an existing site.
Bind the randomly allocated port to loopback. No bank transport is involved.

```sh
docker run --name scommerce-b17-fixture --rm -d \
  --tmpfs /var/lib/mysql:rw,size=256m \
  -e MARIADB_ROOT_PASSWORD=b17-isolated-fixture \
  -e MARIADB_DATABASE=scommerce_b17_fixture \
  -p 127.0.0.1::3306 mariadb:10.11
docker port scommerce-b17-fixture 3306
docker exec scommerce-b17-fixture healthcheck.sh --connect --innodb_initialized
# Replace PORT below with the loopback port printed above.
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php \
SCOMMERCE_REVIEW_MYSQL_PORT=PORT php tests/standalone/scommerce-review-concurrency.php
docker stop scommerce-b17-fixture
```

This requires pcntl and pdo_mysql. Both workers reach real `FOR UPDATE` while
the parent owns the target rows; measured query durations verify the overlap.
Cases include identical saves, two different review edits, cross-product moves,
conflicting stale moves, concurrent reparenting and save versus deletion. Forked
children cannot remove the parent's temporary fixture directory.

These checks do not verify a live CMS router, ModuleAccess, project template
overrides or production. Cache deferral uses the standard database transaction
manager; minimal custom bootstraps without it retain the model's immediate cache
invalidation fallback. They do not provide the same cache-timing guarantee.
