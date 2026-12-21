<?php

// Actual initial table definitions, executed in isolated in-memory SQLite.
require __DIR__ . '/bootstrap.php';

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;

$app = new Container();
Container::setInstance($app);
Facade::setFacadeApplication($app);
$db = new Capsule($app);
$db->addConnection(['driver'=>'sqlite', 'database'=>':memory:', 'prefix'=>'sc_']);
$db->setAsGlobal();
$app->instance('db', $db->getDatabaseManager());
$app->instance('db.schema', $db->schema());
$source = file_get_contents(dirname(__DIR__, 2) . '/database/migrations/2023_12_27_190234_ecommerce_structure_tables.php');
$checks = 0;
foreach ([
    's_attribute_translates' => ['attribute'=>1],
    's_attribute_values' => ['attribute'=>1, 'alias'=>'fixture', 'code'=>'fixture'],
    's_product_translates' => ['product'=>1],
    's_reviews' => ['product'=>1, 'name'=>'Fixture'],
] as $table=>$row) {
    $start = strpos($source, "\$this->createTableIfMissing('$table', ");
    if ($start === false) throw new RuntimeException('Missing definition: ' . $table);
    $end = strpos($source, "\n        });", $start) + strlen("\n        });");
    $definition = str_replace('$this->createTableIfMissing', '\\Illuminate\\Support\\Facades\\Schema::create', substr($source, $start, $end-$start));
    $definition = str_replace(['Blueprint $table', 'new Expression'], ['\\Illuminate\\Database\\Schema\\Blueprint $table', 'new \\Illuminate\\Database\\Query\\Expression'], $definition);
    eval($definition);
    $db->table($table)->insert($row);
    $saved = (array) $db->table($table)->first();
    // Compile the same definition with MySQL's real grammar, without a server.
    // SQLite also accepts the broken literal default, so test the emitted SQL.
    $mysql = new Illuminate\Database\MySqlConnection($db->getConnection()->getPdo(), ':memory:', 'sc_', ['version'=>'8.4.13']);
    Schema::swap($mysql->getSchemaBuilder());
    $queries = $mysql->pretend(static fn () => eval($definition));
    Schema::swap($db->schema());
    $sql = implode("\n", array_column($queries, 'query'));
    foreach (match ($table) {
        's_attribute_values'=>['base'],
        's_reviews'=>['message'],
        default=>['introtext','content'],
    } as $column) {
        if ($saved[$column] !== '') throw new RuntimeException("Missing empty default: $table.$column");
        ++$checks;
        if (!preg_match("/`$column` (?:tinytext|mediumtext|longtext) not null default \\(''\\)/i", $sql)) {
            throw new RuntimeException("MySQL TEXT default must be an expression: $table.$column");
        }
        ++$checks;
    }
}
$before = $db->getConnection()->select("SELECT sql FROM sqlite_master ORDER BY name");
$repair = require dirname(__DIR__, 2) . '/database/migrations/2026_12_21_000000_restore_mysql_text_defaults.php';
$repair->up();
$repair->down();
if ($before != $db->getConnection()->select("SELECT sql FROM sqlite_master ORDER BY name")) {
    throw new RuntimeException('MySQL repair changed SQLite schema');
}
echo 'PASS ' . ($checks+1) . " text-default regression checks\n";