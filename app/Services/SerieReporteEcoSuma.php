<?php

namespace App\Services;

use Illuminate\Support\Collection;

final class SerieReporteEcoSuma
{
    public static function totales(string $seccion, Collection $filas): array
    {
        $totales = ['Registros' => $filas->count()];
        if (in_array($seccion, ['consultas', 'reciclajes'], true)) {
            $validadas = $filas->where('estado', 'Validado');
            return $totales + [
                'Kilogramos validados' => $validadas->where('unidad', 'kg')->sum('gramos') / 1000,
                'Piezas validadas' => $validadas->where('unidad', 'pieza')->sum('piezas'),
                'EcoPuntos otorgados' => $validadas->sum('puntos'),
            ];
        }

        return $totales + match ($seccion) {
            'reportes' => ['Entregas' => $filas->sum('total'), 'Kilogramos validados' => $filas->sum('total_gramos') / 1000,
                'Piezas validadas' => $filas->sum('total_piezas'), 'EcoPuntos otorgados' => $filas->sum('otorgados'),
                'EcoPuntos utilizados' => $filas->sum('utilizados'), 'Canjes' => $filas->sum('canjes')],
            'movimientos' => ['EcoPuntos otorgados' => $filas->where('puntos', '>', 0)->sum('puntos'),
                'EcoPuntos utilizados' => -$filas->where('puntos', '<', 0)->sum('puntos')],
            'canjes' => ['EcoPuntos utilizados' => $filas->sum('puntos')],
            'beneficios' => ['Existencias' => $filas->sum('stock')],
            'talleres' => ['Cupo total' => $filas->sum('cupo')],
            default => [],
        };
    }

    public static function ciudadanosPorColonia(Collection $filas): Collection
    {
        return $filas->countBy(fn ($fila) => $fila->colonia ?? 'Sin colonia registrada')
            ->sortKeys()
            ->map(fn (int $total, string $colonia) => ['colonia' => $colonia, 'total' => $total])->values();
    }

    public static function puntosDeLinea(array $serie): array
    {
        $puntos = [];
        $escala = max(1, max($serie));
        foreach (array_values($serie) as $i => $valor) {
            $puntos[] = [12 + 336 * $i / max(1, count($serie) - 1), 106 - 94 * $valor / $escala];
        }

        return $puntos;
    }

    public static function obtener(string $seccion, Collection $filas, ?string $modo = null): array
    {
        $serie = match ($modo ?? $seccion) {
            'reciclados' => $filas->countBy(fn ($fila) => $fila->material->nombre)->all(),
            'actividad' => $filas->countBy(fn ($fila) => $fila->centro->nombre)->all(),
            'centros' => $filas->mapWithKeys(fn ($fila) => [$fila->nombre => $fila->materiales->count()])->all(),
            'participacion' => $filas->mapWithKeys(fn ($fila) => [$fila->colonia ?? 'Sin colonia registrada' => (int) $fila->participantes])->all(),
            'otorgados' => $filas->groupBy(fn ($fila) => $fila->created_at->copy()->timezone('America/Mexico_City')->format('Y-m'))
                ->sortKeys()->take(-10)->mapWithKeys(fn (Collection $grupo, string $mes) => [substr($mes, 5).'/'.substr($mes, 0, 4) => $grupo->sum('puntos')])->all(),
            'reportes' => $filas->mapWithKeys(fn ($fila) => [$fila->colonia ?? 'Sin colonia registrada' => (int) $fila->participantes])->all(),
            'consultas', 'reciclajes', 'talleres', 'campanas' => $filas->countBy('estado')->all(),
            'usuarios' => $filas->countBy(fn ($fila) => $fila->colonia ?? 'Sin colonia registrada')->all(),
            'beneficios', 'materiales', 'catalogo' => $filas->countBy(fn ($fila) => $fila->activo ? 'Activo' : 'Inactivo')->all(),
            'canjes' => $filas->countBy(fn ($fila) => $fila->beneficio?->nombre ?? 'Sin beneficio')->all(),
            'movimientos' => $filas->groupBy(fn ($fila) => $fila->puntos > 0 ? 'Otorgados' : 'Utilizados')
                ->map(fn (Collection $movimientos) => abs($movimientos->sum('puntos')))->all(),
        };
        if (($modo ?? $seccion) === 'otorgados') {
            return count($serie) > 1 ? $serie : [];
        }
        $positivos = array_filter($serie, fn ($valor) => $valor > 0);
        if (count(array_unique($positivos)) < 2) {
            return [];
        }
        arsort($positivos);

        return array_slice($positivos, 0, 10, true);
    }
}
