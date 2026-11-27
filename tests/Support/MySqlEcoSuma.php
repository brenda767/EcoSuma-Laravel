<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class MySqlEcoSuma
{
    public static function conectar(): void
    {
        $puerto = filter_var(getenv('ECOSUMA_TEST_MYSQL_PORT'), FILTER_VALIDATE_INT);
        $clave = getenv('ECOSUMA_TEST_MYSQL_PASSWORD');
        $ruta = getenv('ECOSUMA_TEST_MYSQL_DATADIR') ?: '';
        $directorio = $ruta !== '' ? realpath($ruta) : false;
        if (! app()->environment('testing') || $puerto === false || $puerto < 1024 || $puerto > 65535
            || $directorio === false || ! is_dir($directorio) || ! is_string($clave) || $clave === '') {
            throw new RuntimeException('Configura un MySQL aislado para las pruebas de integración.');
        }

        config([
            'database.default' => 'mysql',
            'database.connections.mysql' => [
                'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => $puerto,
                'database' => 'ecosuma_laravel_test', 'username' => 'ecosuma_test', 'password' => $clave,
                'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'strict' => true,
            ],
        ]);
        DB::purge('mysql');
        $identidad = DB::selectOne('SELECT DATABASE() AS base_actual, @@port AS puerto, @@datadir AS directorio');
        $rutaEfectiva = realpath($identidad->directorio);
        if ($identidad->base_actual !== 'ecosuma_laravel_test' || (int) $identidad->puerto !== $puerto
            || $rutaEfectiva === false || strcasecmp($rutaEfectiva, $directorio) !== 0) {
            throw new RuntimeException('La identidad de la base de pruebas no coincide.');
        }
    }
}
