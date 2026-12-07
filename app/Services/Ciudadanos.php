<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

final class Ciudadanos
{
    public static function activos(string $identificador): Builder
    {
        $identificador = trim($identificador);
        $columna = match (true) {
            preg_match('/^ECO-[0-9]{6,20}$/iD', $identificador) === 1 => 'codigo_ciudadano',
            Str::isUuid($identificador) => 'public_id',
            default => 'email',
        };

        return User::query()->where('rol', 'CIUDADANO')->where('activo', true)
            ->where($columna, $columna === 'codigo_ciudadano' ? strtoupper($identificador) : mb_strtolower($identificador));
    }
}
