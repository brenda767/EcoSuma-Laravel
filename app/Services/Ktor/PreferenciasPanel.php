<?php

declare(strict_types=1);

namespace App\Services\Ktor;

use App\Http\Controllers\ConfiguracionEcoSumaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

final class PreferenciasPanel
{
    private const CLAVE = 'ecosuma_preferencias_web';

    public static function cuenta(Request $request, SesionWeb $sesion): object
    {
        $valores = self::leer($request, $sesion);

        return (object) [
            'name' => $sesion->nombre, 'email' => $sesion->correo, 'rol' => $sesion->rol, 'centro' => null,
            'preferencias' => $valores['apariencia'], 'ecopersonaje' => $valores['personaje'],
        ];
    }

    public static function leer(Request $request, SesionWeb $sesion): array
    {
        $guardado = $sesion->id === null
            ? $request->session()->get(self::CLAVE, [])
            : json_decode((string) $request->cookie(self::CLAVE.$sesion->id), true);

        $apariencia = [];
        foreach (ConfiguracionEcoSumaController::OPCIONES as $clave => $opciones) {
            $valor = $guardado['apariencia'][$clave] ?? null;
            if (is_string($valor) && isset($opciones[$valor])) {
                $apariencia[$clave] = $valor;
            }
        }

        return ['apariencia' => $apariencia + ['tema' => 'auto'], 'personaje' => (array) ($guardado['personaje'] ?? [])];
    }

    public static function guardar(Request $request, SesionWeb $sesion, array $valores): void
    {
        if ($sesion->id === null) {
            $request->session()->put(self::CLAVE, $valores);
            return;
        }

        Cookie::queue(self::CLAVE.$sesion->id, json_encode($valores, JSON_THROW_ON_ERROR), 60 * 24 * 365,
            secure: $request->isSecure(), sameSite: 'lax');
    }
}
