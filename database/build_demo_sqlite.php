<?php

/**
 * Genera database/demo.sqlite a partir de otra conexión (por defecto MySQL local).
 *
 * Uso (dentro del contenedor, para tener pdo_sqlite):
 *   docker compose exec -T laravel.test php database/build_demo_sqlite.php mysql
 *
 * El resultado es una copia de solo lectura para la demo: el esquema se crea
 * con las migraciones y después se copian las filas de la conexión indicada.
 */

$base = dirname(__DIR__);

require $base . '/vendor/autoload.php';

$app = require $base . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$target = $base . '/database/demo.sqlite';

if (file_exists($target)) {
    unlink($target);
}
touch($target);

config(['database.default' => 'sqlite']);
config(['database.connections.sqlite.database' => $target]);
config(['database.connections.sqlite.foreign_key_constraints' => false]);
DB::purge('sqlite');

echo "Creando esquema en {$target}...\n";
try {
    $code = Artisan::call('migrate:fresh', ['--force' => true]);
    echo Artisan::output();
    echo "migrate:fresh exit={$code}\n";
} catch (Throwable $e) {
    echo 'ERROR: ' . get_class($e) . ': ' . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}

$sourceName = $argv[1] ?? 'mysql';
$source = DB::connection($sourceName);
$dest = DB::connection('sqlite');
$dest->statement('PRAGMA foreign_keys = OFF');

$tables = array_map(
    fn ($row) => array_values((array) $row)[0],
    $source->select('SHOW TABLES')
);

foreach ($tables as $table) {
    if ($table === 'migrations') {
        continue;
    }

    if (! Schema::connection('sqlite')->hasTable($table)) {
        echo "OMITIDA {$table} (no existe en SQLite)\n";
        continue;
    }

    $destCols = Schema::connection('sqlite')->getColumnListing($table);
    $sourceCols = Schema::connection($sourceName)->getColumnListing($table);
    $cols = array_values(array_intersect($destCols, $sourceCols));

    if (empty($cols)) {
        echo "OMITIDA {$table} (sin columnas en común)\n";
        continue;
    }

    $count = 0;
    $source->table($table)->select($cols)->orderBy($cols[0])->chunk(
        500,
        function ($rows) use ($dest, $table, $cols, &$count) {
            $data = array_map(
                fn ($row) => array_intersect_key((array) $row, array_flip($cols)),
                $rows->all()
            );
            foreach (array_chunk($data, 100) as $chunk) {
                $dest->table($table)->insert($chunk);
            }
            $count += count($data);
        }
    );

    echo str_pad($table, 24) . " {$count} filas\n";
}

$dest->statement('PRAGMA foreign_keys = ON');
$dest->statement('PRAGMA journal_mode = WAL');
$dest->statement('PRAGMA wal_checkpoint(TRUNCATE)');

echo 'SQLite listo: ' . $target . ' ('
    . number_format(filesize($target) / 1024 / 1024, 2) . " MB)\n";
