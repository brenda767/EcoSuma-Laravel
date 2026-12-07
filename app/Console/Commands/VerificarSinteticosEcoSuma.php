<?php

namespace App\Console\Commands;

use App\Services\BaseLocalEcoSuma;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class VerificarSinteticosEcoSuma extends Command
{
    protected $signature = 'ecosuma:verificar-8e';
    protected $description = 'Verificar los registros del lote sintético y su integridad';

    public function handle(BaseLocalEcoSuma $base): int
    {
        $base->verificar();
        $registro = DB::table('ecosuma_lotes_sinteticos')->where('clave','ecosuma-8e-v1')->value('resumen');
        if (! $registro) {
            $this->error('No existe un lote 8E confirmado.');
            return self::FAILURE;
        }
        $lote = json_decode($registro, true, flags: JSON_THROW_ON_ERROR);
        $entregas = DB::table('reciclajes')->whereIn('reciclajes.id',$lote['reciclajes']);
        $canjes = DB::table('canjes')->whereIn('canjes.id',$lote['canjes']);
        $codigos = DB::table('users')->where('rol','CIUDADANO');
        $estados = (clone $entregas)->selectRaw('estado, COUNT(*) AS total')->groupBy('estado')->pluck('total','estado');
        $meses = (clone $entregas)->selectRaw("DATE_FORMAT(created_at,'%Y-%m') AS mes, COUNT(*) AS total")->groupByRaw("DATE_FORMAT(created_at,'%Y-%m')")->orderBy('mes')->pluck('total','mes');
        $movimientos = DB::table('movimientos_ecopuntos')->where(fn ($q) => $q
            ->whereIn('reciclaje_id',$lote['reciclajes'])->orWhereIn('canje_id',$lote['canjes']));
        $problemas = [
            'Códigos ECO ausentes o repetidos' => (clone $codigos)->count() - (clone $codigos)->distinct()->count('codigo_ciudadano'),
            'Folios ausentes o repetidos' => (clone $canjes)->count() - (clone $canjes)->distinct()->count('folio'),
            'Entregas anteriores a la cuenta o al centro' => (clone $entregas)->join('users','users.id','=','reciclajes.usuario_id')
                ->join('centros_acopio','centros_acopio.id','=','reciclajes.centro_id')
                ->where(fn ($q) => $q->whereColumn('reciclajes.created_at','<','users.created_at')->orWhereColumn('reciclajes.created_at','<','centros_acopio.created_at'))->count(),
            'Puntos distintos de la tasa histórica' => (clone $entregas)->whereRaw("
                puntos <> CASE WHEN estado <> 'Validado' THEN 0 WHEN unidad='pieza' THEN piezas*tasa_por_pieza ELSE FLOOR(gramos*tasa_por_kg/1000) END")->count(),
            'Asientos de entrega ausentes o incongruentes' => (clone $entregas)->leftJoin('movimientos_ecopuntos AS m','m.reciclaje_id','=','reciclajes.id')
                ->whereRaw('reciclajes.puntos <> COALESCE(m.puntos,0) OR (reciclajes.puntos=0 AND m.id IS NOT NULL)')->count(),
            'Débitos de canje ausentes o incongruentes' => (clone $canjes)->leftJoin('movimientos_ecopuntos AS m','m.canje_id','=','canjes.id')
                ->whereRaw('m.id IS NULL OR m.puntos <> -canjes.puntos OR m.usuario_id <> canjes.usuario_id')->count(),
            'Existencias negativas' => DB::table('beneficios')->where('stock','<',0)->count(),
        ];
        $saldos = [];
        $sobregiros = 0;
        foreach ((clone $movimientos)->orderBy('created_at')->orderBy('id')->cursor() as $movimiento) {
            $saldos[$movimiento->usuario_id] = ($saldos[$movimiento->usuario_id] ?? 0) + $movimiento->puntos;
            $sobregiros += (int) ($saldos[$movimiento->usuario_id] < 0);
        }
        $problemas['Sobregiros cronológicos del lote'] = $sobregiros;
        $tablas = ['users','centros_acopio','materiales','centro_materiales','reciclajes','movimientos_ecopuntos','beneficios','canjes','talleres','campanas','notifications','ecosuma_eventos'];
        $this->table(['Tabla','Total local'], array_map(fn ($tabla) => [$tabla,DB::table($tabla)->count()], $tablas));
        $this->table(['Registros del lote','Cantidad'], collect($lote)->map(fn ($ids,$tabla)=>[$tabla,count($ids)])->values()->all());
        $this->table(['Mes de entrega','Cantidad'], $meses->map(fn ($total,$mes)=>[$mes,$total])->values()->all());
        $this->table(['Estado','Cantidad'], $estados->map(fn ($total,$estado)=>[$estado,$total])->values()->all());
        $this->table(['Validación','Incidencias'], collect($problemas)->map(fn ($total,$prueba)=>[$prueba,$total])->values()->all());

        return array_sum($problemas) === 0 ? self::SUCCESS : self::FAILURE;
    }
}
