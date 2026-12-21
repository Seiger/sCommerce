<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Restore empty text defaults omitted by non-strict MySQL on older installs.
 *
 * A fresh install uses expression defaults in the initial migration. Existing
 * installations need this separate step because that migration already ran.
 *
 * @since 1.5.0
 */
return new class extends Migration
{
    /**
     * Repair missing defaults without changing data, types or custom defaults.
     *
     * Nullable columns retain their intentional NULL default. SQLite and
     * PostgreSQL accept the old defaults and do not need this repair.
     *
     * @return void
     * @since 1.5.0
     */
    public function up(): void
    {
        $connection = DB::connection();
        if (!in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $grammar = $connection->getQueryGrammar();
        foreach ([
            's_attribute_translates' => ['introtext', 'content'],
            's_attribute_values' => ['base'],
            's_product_translates' => ['introtext', 'content'],
            's_reviews' => ['message'],
        ] as $table => $names) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            $columns = array_column(Schema::getColumns($table), null, 'name');
            foreach ($names as $name) {
                $column = $columns[$name] ?? null;
                if ($column === null || $column['nullable'] || $column['default'] !== null || $column['generation'] !== null
                    || !in_array(strtolower($column['type_name']), ['tinytext', 'text', 'mediumtext', 'longtext'], true)) {
                    continue;
                }
                // MODIFY retains expression defaults for every TEXT column on MySQL.
                // Repeat the existing type, collation and comment unchanged.
                $connection->unprepared('ALTER TABLE ' . $grammar->wrapTable($table)
                    . ' MODIFY COLUMN ' . $grammar->wrap($name) . ' ' . $column['type_name']
                    . ($column['collation'] ? ' COLLATE ' . $grammar->wrap($column['collation']) : '')
                    . " NOT NULL DEFAULT ('') COMMENT " . $connection->getPdo()->quote($column['comment'] ?? ''));
            }
        }
    }

    /**
     * Keep usable defaults on rollback rather than restoring the broken schema.
     *
     * @return void
     * @since 1.5.0
     */
    public function down(): void
    {
        // Defaults and merchant data remain valid for the previous package code.
    }
};
