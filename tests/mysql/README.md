# Strict MySQL installation and v1.4.3 upgrade regression

`install-upgrade.php` runs real Evolution CMS, sTask and sCommerce migrations on
MySQL 8.4. It uses only disposable databases inside a dedicated Docker network;
it never loads site configuration. Mount all source directories read-only.

Prepare an Evolution CMS 3.6.x checkout with its Composer dependencies installed
under `core/vendor`. Export the unmodified package baseline with
`git archive v1.4.3 | tar -x -C /path/to/baseline`.

Run from a POSIX shell, replacing the three source paths below:

```sh
docker network create --internal scommerce-release-test-net
docker run -d --name scommerce-release-mysql \
  --network scommerce-release-test-net --tmpfs /var/lib/mysql:rw,size=1g \
  -e MYSQL_ROOT_PASSWORD=scommerce-release-fixture -e MYSQL_ROOT_HOST=% \
  mysql:8.4 --sql-mode=STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION
# Wait for mysqladmin ping to succeed before running the PHP fixture.
docker exec -e MYSQL_PWD=scommerce-release-fixture scommerce-release-mysql mysqladmin -uroot ping

docker run --rm --network scommerce-release-test-net \
  -v /path/to/evolution/core:/core:ro \
  -v /path/to/baseline:/baseline:ro \
  -v /path/to/sCommerce:/package:ro -w /package \
  -e SCOMMERCE_RELEASE_MYSQL_HOST=scommerce-release-mysql \
  -e SCOMMERCE_RELEASE_MYSQL_PASSWORD=scommerce-release-fixture \
  your-php-test-image php /package/tests/mysql/install-upgrade.php

docker rm -f scommerce-release-mysql
docker network rm scommerce-release-test-net
```

The PHP image needs PHP 8.4+, pdo_mysql, mbstring and bcmath, plus the extensions
required by the installed CMS dependencies. The password above is a disposable
fixture value. No database port is published. Removing the MySQL container removes
its tmpfs databases.

The four scenarios cover fresh installation and upgrade, each with plain and
prefixed tables. Fresh installation uses strict mode from the start. The historical
v1.4.3 database is prepared in non-strict mode because its six TEXT defaults cannot
be installed on strict MySQL. Strict mode is enabled **before** current upgrade
migrations and stays enabled for all verification writes.

Assertions cover all six omitted-field empty defaults, preservation of existing
rows and column metadata, repeated migrations, custom defaults, nullable columns,
missing tables and non-destructive rollback. Existing order totals and DECIMAL
boundary checks also run against the real server.

The ordinary CI suite also runs `tests/standalone/scommerce-text-defaults.php`:
it checks MySQL's compiled expression-default SQL, executes the actual four table
definitions on prefixed in-memory SQLite and
checks that the MySQL-only repair leaves SQLite untouched.