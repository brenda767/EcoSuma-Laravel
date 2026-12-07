<?php

namespace App\Services;

use App\Models\Beneficio;
use App\Models\Campana;
use App\Models\Canje;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\MovimientoEcoPuntos;
use App\Models\Reciclaje;
use App\Models\Taller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class ResumenEcoSuma
{
    public function obtener(?int $centro, array $fechas = []): array
    {
        $administracion = $centro === null;
        $centro = $centro ?? ($fechas['centro_id'] ?? null);
        $entregas = Reciclaje::query()->when($centro !== null, fn (Builder $q) => $q->where('reciclajes.centro_id', $centro));
        $this->periodo($entregas, $fechas);
        $validadas = (clone $entregas)->where('estado', 'Validado');
        $canjes = Canje::query()->when($centro !== null, fn (Builder $q) => $q->where('centro_id', $centro));
        $abonos = MovimientoEcoPuntos::query()->where('puntos', '>', 0);
        $debitos = MovimientoEcoPuntos::query()->where('puntos', '<', 0);
        foreach ([$canjes, $abonos, $debitos] as $consulta) {
            $this->periodo($consulta, $fechas);
        }
        if ($centro !== null) {
            $abonos->whereHas('reciclaje', fn (Builder $q) => $q->where('centro_id', $centro));
            $debitos->whereHas('canje', fn (Builder $q) => $q->where('centro_id', $centro));
        }

        $indicadores = [
            'Entregas registradas' => (clone $entregas)->count(),
            'EcoPuntos acreditados' => (int) (clone $abonos)->sum('puntos'),
            'EcoPuntos canjeados' => -(int) $debitos->sum('puntos'),
            'Canjes registrados' => $canjes->count(),
            'Entregas pendientes' => (clone $entregas)->where('estado', 'Pendiente')->count(),
            'Entregas confirmadas' => (clone $entregas)->where('estado', 'Validado')->count(),
            'Entregas rechazadas' => (clone $entregas)->where('estado', 'Rechazado')->count(),
            'Kilogramos validados' => (clone $validadas)->where('unidad', 'kg')->sum('gramos') / 1000,
            'Piezas validadas' => (int) (clone $validadas)->where('unidad', 'pieza')->sum('piezas'),
        ];
        $graficas = [];
        $seriesAdicionales = [];
        if ($administracion) {
            $ciudadanos = $this->periodo(User::query()->where('rol', 'CIUDADANO'), $fechas);
            if ($centro !== null) {
                $ciudadanos->whereHas('reciclajes', fn (Builder $q) => $this->periodo($q->where('centro_id', $centro), $fechas));
            }
            $indicadores = [
                'Ciudadanos registrados' => (clone $ciudadanos)->count(),
                'Centros registrados' => CentroAcopio::query()->count(),
                'Centros activos' => CentroAcopio::query()->where('activo', true)->count(),
                'Materiales registrados' => Material::query()->count(),
                'Beneficios disponibles' => Beneficio::query()->disponible()->count(),
                'Talleres disponibles' => Taller::query()->publico()->where('fecha', '>=', today()->toDateString())->count(),
                'Campañas activas' => Campana::query()->vigente()->count(),
            ] + $indicadores;
            $graficas['Ciudadanos registrados por mes'] = $this->porMes(clone $ciudadanos, 'COUNT(*)', $fechas);
            $graficas['Participación ciudadana por colonia'] = (clone $entregas)->join('users', 'users.id', '=', 'reciclajes.usuario_id')
                ->selectRaw('users.colonia, COUNT(DISTINCT users.id) AS total')
                ->groupBy('users.colonia')->orderByDesc('total')->orderBy('users.colonia')->limit(12)->get()
                ->mapWithKeys(fn ($r) => [$r->colonia ?? 'Sin colonia registrada' => (int) $r->total])->all();
            $graficas['Cantidad reciclada por mes'] = $this->porMes((clone $validadas)->where('unidad', 'kg'), 'SUM(gramos)', $fechas);
            $graficas['Cantidad reciclada por mes'] = array_map(fn ($valor) => $valor / 1000, $graficas['Cantidad reciclada por mes']);
            $seriesAdicionales['Cantidad reciclada por mes'] = ['Kilogramos' => $graficas['Cantidad reciclada por mes'],
                'Piezas' => $this->porMes((clone $validadas)->where('unidad', 'pieza'), 'SUM(piezas)', $fechas)];
            $graficas['EcoPuntos otorgados y utilizados'] = ['Otorgados' => $indicadores['EcoPuntos acreditados'], 'Utilizados' => $indicadores['EcoPuntos canjeados']];
            $seriesAdicionales['EcoPuntos otorgados y utilizados'] = [
                'Otorgados'=>$this->porMes(clone $abonos,'SUM(puntos)',$fechas),
                'Utilizados'=>$this->porMes(clone $debitos,'SUM(-puntos)',$fechas),
            ];
            $graficas['Beneficios más canjeados'] = (clone $canjes)->selectRaw('beneficio_id, COUNT(*) AS total')->groupBy('beneficio_id')
                ->with('beneficio')->orderByDesc('total')->orderBy('beneficio_id')->limit(12)->get()
                ->mapWithKeys(fn ($r) => [$r->beneficio->nombre => (int) $r->total])->all();
            $graficas['Reciclajes por centro'] = (clone $entregas)
                ->selectRaw('centro_id, COUNT(*) AS total')->groupBy('centro_id')->with('centro')
                ->orderByDesc('total')->orderBy('centro_id')->limit(12)->get()
                ->mapWithKeys(fn ($fila) => [$fila->centro->nombre => (int) $fila->total])->all();
        } else {
            $indicadores = [
                'Materiales aceptados' => CentroAcopio::query()->findOrFail($centro)->materiales()->where('materiales.activo', true)->count(),
                'Entregas pendientes' => (clone $entregas)->where('estado', 'Pendiente')->count(),
            ] + $indicadores;
        }
        $graficas['Materiales recibidos · entregas validadas'] = (clone $validadas)
            ->selectRaw('material_id, COUNT(*) AS total')->groupBy('material_id')->with('material')
            ->orderByDesc('total')->orderBy('material_id')->limit(12)->get()
            ->mapWithKeys(fn ($fila) => [$fila->material->nombre => (int) $fila->total])->all();
        $graficas['EcoPuntos otorgados por mes'] = $this->porMes($abonos, 'SUM(puntos)', $fechas);
        $graficas['Estados de entregas'] = (clone $entregas)
            ->selectRaw('estado, COUNT(*) AS total')->groupBy('estado')->orderBy('estado')->get()
            ->mapWithKeys(fn ($fila) => [$fila->estado => (int) $fila->total])->all();

        return compact('indicadores', 'graficas', 'seriesAdicionales');
    }

    private function periodo(Builder $query, array $fechas): Builder
    {
        return $query->when(isset($fechas['desde']), fn (Builder $q) => $q->whereDate($q->qualifyColumn('created_at'), '>=', $fechas['desde']))
            ->when(isset($fechas['hasta']), fn (Builder $q) => $q->whereDate($q->qualifyColumn('created_at'), '<=', $fechas['hasta']));
    }

    private function porMes(Builder $query, string $agregado, array $fechas): array
    {
        if (($fechas['periodo'] ?? '') === 'semana' && isset($fechas['desde'])) {
            $datos = $query->selectRaw("DATE(created_at) AS dia, $agregado AS total")->groupByRaw('DATE(created_at)')->pluck('total','dia');
            $dia = \Illuminate\Support\Carbon::parse($fechas['desde']);
            $dias = [];
            for ($i=0; $i<7; $i++, $dia->addDay()) {
                $dias[$dia->format('d/m')] = (int) ($datos[$dia->toDateString()] ?? 0);
            }
            return $dias;
        }
        $numeroMeses = ($fechas['periodo'] ?? null) === 'ano' ? 12 : 6;
        $desde = (isset($fechas['hasta']) ? \Illuminate\Support\Carbon::parse($fechas['hasta']) : now())->startOfMonth()->subMonths($numeroMeses - 1);
        $expresion = 'SUBSTR(created_at, 1, 7)';
        $datos = $query->where('created_at', '>=', $desde)
            ->where('created_at', '<', $desde->copy()->addMonths($numeroMeses))
            ->selectRaw("$expresion AS mes, $agregado AS total")->groupByRaw($expresion)->pluck('total', 'mes');

        $meses = [];
        for ($i = 0; $i < $numeroMeses; $i++) {
            $mes = $desde->copy()->addMonths($i);
            $meses[$mes->locale('es')->translatedFormat('M Y')] = (int) ($datos[$mes->format('Y-m')] ?? 0);
        }

        return $meses;
    }
}
