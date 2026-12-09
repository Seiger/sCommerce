# Attribute search regression checks

```sh
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-attribute-search.php
PACKAGE_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/runtime/search-safety-test.php
```

Run runtime checks and lint on PHP 8.4, 8.5 and 8.6 with mbstring and SQLite.
Keep warnings/deprecations visible; report dependency failures separately. A
diagnostic functional run does not establish a clean strict compatibility pass.

The attribute-only matrix executes actual `sAttribute::lang()->search()` and full
manager `get=attributes` dispatch with synthetic read-only manager identity and
inert CMS theme rendering. Fixtures use SQLite `:memory:` and an owned temporary
config directory. No site bootstrap or site database is used.

Checks cover empty, `evo_` and `shop-` prefixes; current/base/explicit and quoted
locale selection; exact four-field scores and bindings; any-word filtering;
repeated words; pagination; position/category sorting; publication boundaries;
apostrophes, email symbols, Unicode, markup, punctuation, long/short/empty input;
and unchanged rows after all queries. MySQL grammar compilation additionally
checks quoted correlated columns and bound scoring values; it does not execute
queries on a MySQL server.

Attribute search has no phrase bonus or product search modes. Only normalized
words longer than two Unicode characters remain. Each matching word contributes
one point per translated field (`pagetitle`, `longtitle`, `introtext`, `content`),
including repeated words. `%` and `_` keep LIKE wildcard semantics inside retained
words. The definition alias is excluded. An absent search adds no points; a
present value with no retained words adds zero points without filtering.

Manager dispatch uses its existing secondary sort/pagination and includes
unpublished attributes. The model's explicit `active()` scope excludes them.
Search values and locale remain bound; correlated translation columns use query
grammar quoting. Case/accent behavior depends on the database collation.

This matrix is independent of product search acceptance. The broader runtime
search-safety test covers product/review/attribute scopes. Neither test proves
browser routing, CMS theme rendering, production behavior or server performance.
