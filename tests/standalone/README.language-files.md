# Local language-file checks

```sh
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-language-files.php
```

Run runtime checks and lint on PHP 8.4, 8.5 and 8.6 with warnings and deprecations
enabled. The fixture invokes the real service provider's module registration and
the real Google Merchant Feed country loader; worker construction and CMS boot
are bypassed. Installed sTask dependencies must be available to load the feed class.

Personal manager language comes from `mgrUsrConfigSet.manager_language` in the
session. If it is absent (including null), module registration reads the global
language from a quoted assignment in the generated cache. Compact Evolution
cache assignments and spaced single/double-quoted fixtures are covered. The
cache is read as text, never executed. An invalid personal value uses English
instead of consulting the global cache. No locale setting is rewritten.

Cases include all six bundled locales, regional identifiers, absent language
files, arrays/objects/scalars, traversal with both separators, absolute/UNC/URL
values, whitespace, encoded paths, NUL and excessive length. Owned PHP sentinels
outside the allowed directories must never execute. Symlinks inside the directory
work; symlinks escaping it use English. Missing English returns null from the
resolver: module registration raises an explicit installation error, while the
optional country list returns an empty array.

Temporary files and symlinks live under one owned system-temp directory and are
removed on shutdown. No site cache, configuration, database, worker or external
service is changed. These checks cover local PHP includes made by this package;
they do not replace validation of the CMS translator's application locale.
Settings Blade templates continue to use the CMS translator and its project
overrides; there is no separate personal-settings PHP include in this checkout.

Related regressions: `scommerce-config-files.php` and `scommerce-csv-languages.php`.
Dependency diagnostics in a related regression are not a strict compatibility pass.
