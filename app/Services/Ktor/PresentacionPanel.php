<?php

declare(strict_types=1);

namespace App\Services\Ktor;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;

final class PresentacionPanel
{
    public static function fecha(mixed $valor, string $formato = 'd/m/Y H:i'): ?string
    {
        if (! is_string($valor) || ! preg_match('/^\d{4}-\d{2}-\d{2}(?:T|$)/D', $valor)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($valor, 'America/Mexico_City')->setTimezone('America/Mexico_City')->format($formato);
        } catch (InvalidFormatException) {
            return null;
        }
    }

    public static function persona(object $fila): ?string
    {
        $nombre = trim((string) ($fila->nombre ?? '').' '.(string) ($fila->apellido ?? ''));

        return $nombre !== '' ? $nombre : null;
    }
}
