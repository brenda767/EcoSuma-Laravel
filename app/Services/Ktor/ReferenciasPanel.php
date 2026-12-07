<?php

declare(strict_types=1);

namespace App\Services\Ktor;

final readonly class ReferenciasPanel
{
    public function __construct(private KtorClient $ktor) {}

    public function resolver(SesionWeb $sesion, array $filas, string $seccion, ?int $idCiudadano = null): array
    {
        $base = '/api/web/'.($sesion->esAdministrador() ? 'admin' : 'acopio').'/';
        $consultas = [];
        if ($filas !== [] && in_array($seccion, ['entregas', 'personal'], true)) {
            $consultas['centros'] = [$base.'centros-acopio', []];
        }
        if ($filas !== [] && $seccion === 'entregas') {
            $consultas['materiales'] = [$sesion->esAdministrador() ? $base.'materiales' : '/api/materiales', []];
            foreach ($filas as $fila) {
                if (is_int($fila->idCiudadano ?? null) && $fila->idCiudadano > 0) {
                    $consultas['ciudadano-'.$fila->idCiudadano] = [$base.'ciudadanos', ['id' => $fila->idCiudadano]];
                }
            }
        }
        if (in_array($seccion, ['canjes', 'movimientos'], true) && $idCiudadano !== null && $idCiudadano > 0) {
            $consultas['ciudadano-'.$idCiudadano] = [$base.'ciudadanos', ['id' => $idCiudadano]];
        }
        if ($seccion === 'campanas') {
            foreach ($filas as $fila) {
                if (is_int($fila->idCampana ?? null) && $fila->idCampana > 0) {
                    $consultas['campana-'.$fila->idCampana] = [$base."campanas/{$fila->idCampana}/centros", []];
                }
            }
        }

        $respuesta = $this->ktor->listasWeb($consultas, $sesion->token);
        $datos = $respuesta['listas'] ?? [];
        $personas = [];
        $campanas = [];
        foreach ($datos as $clave => $lista) {
            if (str_starts_with($clave, 'ciudadano-')) {
                $id = (int) substr($clave, 10);
                foreach ($lista as $registro) {
                    if (($registro->id ?? null) === $id && ($nombre = PresentacionPanel::persona($registro)) !== null) {
                        $personas[$id] = $nombre;
                    }
                }
            } elseif (str_starts_with($clave, 'campana-')) {
                $campanas[(int) substr($clave, 8)] = collect($lista)->filter(
                    fn ($centro) => ($centro->participacionActiva ?? null) === true && is_string($centro->nombre ?? null),
                )->pluck('nombre')->implode(', ');
            }
        }

        return [
            'centros' => collect($datos['centros'] ?? [])->pluck('nombre', 'id')->all(),
            'materiales' => collect($datos['materiales'] ?? [])->pluck('nombre', 'id')->all(),
            'personas' => $personas, 'campanas' => $campanas, 'incompletas' => ($respuesta['incompletas'] ?? true),
        ];
    }
}
