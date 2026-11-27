<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class BaseLocalEcoSuma
{
    public function verificar(): void
    {
        $config = config('database.connections.mysql');
        $puerto = filter_var($config['port'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        if (! app()->environment('local') || config('database.default') !== 'mysql'
            || ($config['host'] ?? null) !== '127.0.0.1' || $puerto === false
            || ($config['database'] ?? null) !== 'ecosuma_laravel' || ! empty($config['url'])
            || ! empty($config['unix_socket']) || ! empty($config['read']) || ! empty($config['write'])) {
            throw new RuntimeException('Se requiere MySQL local en 127.0.0.1 y la base dedicada ecosuma_laravel.');
        }

        $conexion = DB::selectOne('SELECT DATABASE() AS base_actual, @@port AS puerto');
        if ($conexion?->base_actual !== 'ecosuma_laravel' || (int) $conexion->puerto !== $puerto) {
            throw new RuntimeException('La conexión efectiva no coincide con la base local dedicada.');
        }
    }
}
