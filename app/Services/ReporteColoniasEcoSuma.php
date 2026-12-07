<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class ReporteColoniasEcoSuma
{
    public function agrupar(Builder $entregas, ?Builder $ciudadanos, ?Builder $canjes): Collection
    {
        $colonias = [];
        $fila = static fn (?string $colonia) => (object) [
            'colonia' => $colonia, 'total' => 0, 'registrados' => 0, 'participantes' => 0,
            'aceptadas' => 0, 'pendientes' => 0, 'rechazadas' => 0, 'total_gramos' => 0, 'total_piezas' => 0,
            'otorgados' => 0, 'utilizados' => 0, 'canjes' => 0, 'materiales' => '', 'personas' => [], 'catalogo' => [], 'fecha_inicio' => null, 'fecha_fin' => null,
        ];
        if ($ciudadanos) {
            foreach ($ciudadanos->selectRaw('colonia, COUNT(*) AS total, MIN(created_at) AS desde, MAX(created_at) AS hasta')->groupBy('colonia')->get() as $persona) {
                $registro = $colonias[$persona->colonia ?? ''] ??= $fila($persona->colonia);
                $registro->registrados = (int) $persona->total;
                $this->ampliarRango($registro, $persona->desde);
                $this->ampliarRango($registro, $persona->hasta);
            }
        }
        foreach ($entregas->lazyById() as $entrega) {
            $colonia = $entrega->ciudadano->colonia;
            $registro = $colonias[$colonia ?? ''] ??= $fila($colonia);
            $this->ampliarRango($registro, $entrega->getRawOriginal('created_at'));
            $registro->total++;
            $registro->personas[$entrega->usuario_id] = true;
            match ($entrega->estado) {
                'Validado' => $registro->aceptadas++,
                'Pendiente' => $registro->pendientes++,
                'Rechazado' => $registro->rechazadas++,
                default => null,
            };
            if ($entrega->estado === 'Validado') {
                $registro->total_gramos += $entrega->unidad === 'kg' ? $entrega->gramos : 0;
                $registro->total_piezas += $entrega->unidad === 'pieza' ? $entrega->piezas : 0;
                $registro->otorgados += $entrega->puntos;
                $registro->catalogo[$entrega->material->nombre] = true;
            }
        }
        if ($canjes) {
            foreach ($canjes->lazyById() as $canje) {
                $colonia = $canje->ciudadano->colonia;
                $registro = $colonias[$colonia ?? ''] ??= $fila($colonia);
                $this->ampliarRango($registro, $canje->getRawOriginal('created_at'));
                $registro->canjes++;
                $registro->utilizados += $canje->puntos;
            }
        }
        ksort($colonias, SORT_NATURAL | SORT_FLAG_CASE);

        return collect(array_values($colonias))->map(function (object $registro): object {
            $registro->participantes = count($registro->personas);
            $registro->materiales_lista = array_keys($registro->catalogo);
            $registro->materiales = implode(', ', $registro->materiales_lista);
            unset($registro->personas, $registro->catalogo);

            return $registro;
        });
    }

    private function ampliarRango(object $registro, ?string $fecha): void
    {
        if ($fecha === null) {
            return;
        }
        $registro->fecha_inicio = min($fecha, $registro->fecha_inicio ?? $fecha);
        $registro->fecha_fin = max($fecha, $registro->fecha_fin ?? $fecha);
    }
}
