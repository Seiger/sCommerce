# Product search regression checks

```sh
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-product-search.php
PACKAGE_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/runtime/search-safety-test.php
```

Run relevant runtime checks and lint on PHP 8.4, 8.5 and 8.6 with mbstring and
SQLite. Keep warnings/deprecations enabled. Report dependency failures separately;
a diagnostic functional run is not a clean strict compatibility pass.

`scommerce-product-search.php` independently covers product search. It executes
the actual `sProduct::scopeSearch()`, storefront `getProducts()` and full manager
`get=products` dispatch, with a synthetic read-only manager and inert CMS view
rendering. Category UI caches are primed; no CMS/site bootstrap is performed.
All data belongs to SQLite `:memory:` and an owned temporary config directory.

The matrix uses empty, `evo_` and `shop-` prefixes; focused/all_words/blurred and
unknown-mode fallback; exact score weights; repeated words; pagination; bound
phrase/word values; equal SQL structure for different inputs; apostrophes, Unicode,
markup/spacing, SQL punctuation, long words, SKU, translation fallback and explicit
locale selection. Search values never enter score/WHERE SQL syntax. A product
snapshot proves the read path does not alter fixture rows.

Compatibility expectations are explicit: `%` and `_` retain their existing LIKE
wildcard meaning. A present empty/markup-only search adds empty-phrase scoring
without a term filter; an absent search does not add points. Short nonempty words
remain searchable in the model. Storefront APIs exclude unpublished products;
the manager's normal read policy and secondary ID ordering are retained.

The existing runtime search-safety test remains a broader regression for product,
review and attribute scopes. Passing it does not replace dedicated acceptance
coverage for each scope. The product test does not certify project controller
bootstrap, browser routing, cache or production behavior.
