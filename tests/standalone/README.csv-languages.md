# CSV language query checks

```sh
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-csv-languages.php
# Also verify the optional-package fixture adapters:
SCOMMERCE_CSV_OPTIONAL_FIXTURES=1 SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-csv-languages.php
```

Run runtime checks and lint on PHP 8.4, 8.5 and 8.6. The language suite needs
mbstring and SQLite. The related measured-quantity regression also needs bcmath
for its large-number vectors. Keep warnings/deprecations visible and distinguish
dependency failures from a clean strict pass.

The suite invokes actual `ImportExportCSV` methods and real Eloquent/SQLite
queries across empty, `evo_` and `shop-` prefixes. Separate config, header and SQL
fixtures cover base/uk/en, quoted/SQL-like/path-like strings, array settings,
localized header labels and indexed keys. SQL structure is compared across locale
values and ordering bindings are checked separately from results.

Alias probes run `processProductRow()` with real translation queries and alias
validation. Product retrieval supplies a fixture model with inert category data;
its real saving event captures the alias and stops before product persistence.
SEO fixtures execute actual read/write methods, including base/default fallback,
legacy-row reuse, explicit targets, resource/type/domain isolation and absent-table
handling. No CMS bootstrap, site database, site config write or queue is used.

Installed optional sSeo/sLang classes are used when available. Otherwise a minimal
Eloquent SEO model and an sLang availability marker keep every CSV code path under
test; they do not certify behavior of those optional packages. Set
`SCOMMERCE_CSV_OPTIONAL_FIXTURES=1` to exercise these adapters explicitly.

Expected priorities: English before configured locale for an existing alias
source; base before configured locale for SEO export; imported default-language
SEO maps to base and can reuse a legacy default-locale row. All locale values stay
bound in both filtering and CASE ordering. Existing normalizers and indexed-header
parsers define their input behavior; SQL binding does not validate locale syntax.

Relevant regressions: `scommerce-csv-uploads.php`, `scommerce-measured-quantities.php`
and `scommerce-config-files.php`. Browser/production behavior and MySQL server
execution are outside this isolated SQLite suite.
