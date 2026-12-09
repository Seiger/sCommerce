# Method discovery without broad vendor autoload

```sh
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-method-discovery.php
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-method-discovery-manager.php
```

Run runtime checks and lint on PHP 8.4, 8.5 and 8.6 with warnings/deprecations
enabled. Keep strict dependency failures separate from diagnostic results.

Automatic discovery still uses the installed optimized Composer classmap and the
existing excluded namespace prefixes. `MethodDeclarationReader` tokenizes source
without `include`, `require`, `eval`, `TOKEN_PARSE` or attribute instantiation.
`MethodDiscovery` follows class/interface ancestry, resolving class imports,
aliases, grouped/mixed imports, bracketed namespaces and namespace-relative names.
Class bodies, trait uses and string/comment contents do not define ancestry.
Only related named classes reach the existing runtime interface/abstract checks.

Already-loaded aliases use Reflection without autoload. An unmapped PSR ancestor
can be located through a registered Composer loader's `findFile()` without loading
it. Missing/un-tokenizable source and cyclic/overlong inheritance graphs are
skipped; the scanner never falls back to autoloading an unknown class. Source
metadata is kept only for one invocation, so later discovery sees file changes.

The declaration suite uses an autoload tripwire, absent SDKs, invalid syntax,
attributes, conditional declarations and imported ancestry. The manager suite
reuses B24's real module/Payments Blade fixture, then adds automatic indirect
third-party payment/delivery methods, 100 unrelated vendor classes, missing SDKs,
two configured instances and the actual Deliveries Blade. It proves unrelated
files never execute, failed candidates do not persist and saved configurations
are retained. It does not replace interface validation or sandbox provider code.

Simple source declarations remain automatically discoverable; no new class
registry/configuration is required. Unloaded aliases created only through
`class_alias`, `eval` or computed runtime declarations have no resolvable static
ancestry and are not guessed. Already-loaded aliases are supported. Classes must
still appear in Composer's discovery map, as before; the usual deployment must
make newly shipped helper classes autoloadable on authoritative classmaps.

All classmap, source and compiled-view fixtures live in owned temporary
directories; database fixtures use SQLite `:memory:`. No site database, package
installation, Composer autoload rebuild, AWS/Dropbox installation or provider HTTP
request is performed. Real optimized-map measurements belong in the local task
report and distinguish candidate `class_exists()` calls from dependency loads.

Related regressions: `scommerce-payment-manager-diagnostics.php`,
`scommerce-manager-access.php` and `scommerce-payment-view.php`.
