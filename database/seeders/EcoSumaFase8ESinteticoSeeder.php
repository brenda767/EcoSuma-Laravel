<?php

namespace Database\Seeders;

use App\Models\Beneficio;
use App\Models\Campana;
use App\Models\Canje;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\Reciclaje;
use App\Models\Taller;
use App\Models\User;
use App\Services\BaseLocalEcoSuma;
use App\Services\OperacionesEcoSuma;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;

final class EcoSumaFase8ESinteticoSeeder extends Seeder
{
    private const LOTE = 'ecosuma-8e-v1';
    private const COLONIAS = ['Centro','La Morena','Jardines del Sur','San Nicolás','Jaltepec','Napateco','El Paraíso','Caltengo','Huapalcalco','Santa Ana','San Francisco','Viveros','La Estrella','Las Glorias','Vicente Guerrero'];

    public function run(BaseLocalEcoSuma $base, OperacionesEcoSuma $operaciones): void
    {
        $base->verificar();
        $fin = today();
        $inicio = $fin->copy()->startOfMonth()->subMonths(11);
        $azar = new Randomizer(new Mt19937(8605));
        DB::transaction(function () use ($inicio, $fin, $azar, $operaciones): void {
            if (! DB::table('ecosuma_lotes_sinteticos')->insertOrIgnore(['clave'=>self::LOTE,'created_at'=>now()])) {
                $this->command?->info('El lote sintético 8E ya existe.');
                return;
            }
            $foto = 'sinteticos/eco8e.svg';
            Storage::disk('local')->put($foto, file_get_contents(public_path('ilustraciones/recompensa.svg')));
            [$personal, $materiales, $beneficios, $admin, $personas, $lote] = Carbon::withTestNow($inicio, fn () => $this->catalogos($inicio, $fin, $foto));
            $distribucion = [42,31,48,27,56,32,37,34,49,37,30,27];
            $lote['reciclajes'] = [];
            $lote['canjes'] = [];
            $operacion = 0;
            foreach ($distribucion as $mes=>$cantidad) {
                $fecha = $inicio->copy()->addMonths($mes)->addDays(min(12, $inicio->copy()->addMonths($mes)->diffInDays($fin, true)))->setTime(11, 0);
                $elegibles = array_values(array_filter($personas, fn (User $u) => $u->created_at <= $fecha));
                Carbon::withTestNow($fecha, function () use ($cantidad,$mes,$azar,$operaciones,$elegibles,$personal,$materiales,$admin,$beneficios,&$lote,&$operacion): void {
                    for ($i=0; $i<$cantidad; $i++) {
                        $ciudadano = $elegibles[$azar->getInt(0,count($elegibles)-1)];
                        $agente = $personal[$azar->getInt(0,count($personal)-1)];
                        $opciones = $materiales[$agente->centro_id];
                        $material = $opciones[$azar->getInt(0,count($opciones)-1)];
                        $escenario = $azar->getInt(1,100);
                        $estado = $escenario <= 79 || ($mes < 9 && $escenario <= 94) ? 'Validado' : ($escenario <= 94 ? 'Pendiente' : 'Rechazado');
                        $solicitud = (string) Str::uuid();
                        $cantidadMil = $material->unidad === 'pieza' ? 1000*$azar->getInt(1,4) : 250*$azar->getInt(4,48);
                        $entrega = $operaciones->registrar($agente,$ciudadano->public_id,$material->id,$cantidadMil,$solicitud,$estado === 'Pendiente');
                        $lote['reciclajes'][] = $entrega->id;
                        if ($estado !== 'Pendiente') {
                            $operaciones->resolver($agente,$entrega->id,$estado,$estado === 'Rechazado' ? 'Material mezclado con residuos orgánicos.' : null);
                        }
                        $operacion++;
                    }
                    $recompensas = Beneficio::query()->whereKey($beneficios)->disponible()->orderBy('puntos')->get();
                    foreach (array_slice($azar->shuffleArray($elegibles),0,35) as $ciudadano) {
                        if (count($lote['canjes']) >= min(100,($mes+1)*9)) break;
                        $saldo = $ciudadano->movimientos()->sum('puntos');
                        $disponibles = $recompensas->filter(fn ($b) => $b->stock > 0 && $b->puntos <= $saldo)->values();
                        if ($disponibles->isEmpty()) continue;
                        $opcion = $disponibles[$azar->getInt(0,$disponibles->count()-1)];
                        $clave = (string) Str::uuid();
                        $operaciones->canjear($admin,$ciudadano->public_id,$opcion->id,$clave);
                        $lote['canjes'][] = Canje::query()->where('operador_id',$admin->id)->where('solicitud',$clave)->value('id');
                        $opcion->stock--;
                    }
                });
            }
            DB::table('notifications')->where('created_at','<',$fin->copy()->subWeeks(2))
                ->where(function ($q) use ($lote): void {
                    $q->whereIn('notifiable_id',$lote['personal']);
                })->whereNull('read_at')->update(['read_at'=>$fin]);
            DB::table('ecosuma_lotes_sinteticos')->where('clave',self::LOTE)->update(['resumen'=>json_encode($lote,JSON_THROW_ON_ERROR)]);
            $this->command?->info("Lote creado con $operacion entregas y ".count($lote['canjes']).' canjes.');
        });
    }

    private function catalogos(Carbon $inicio, Carbon $fin, string $foto): array
    {
        $hash = Hash::make(Str::password(48));
        $centros = [];
        $porCentro = [];
        $personal = [];
        $lote = ['materiales'=>[],'centros'=>[],'personal'=>[],'ciudadanos'=>[],'beneficios'=>[],'talleres'=>[],'campanas'=>[]];
        $catalogo = collect(['PET'=>15,'Cartón'=>8,'Papel'=>10,'Aluminio'=>30,'Vidrio'=>5,'Plástico HDPE'=>18,
            'Acero'=>20,'Cobre'=>40,'Tetrapak'=>12,'Periódico'=>7,'Tapitas de plástico'=>15,'Electrónicos pequeños'=>35])
            ->map(function (int $tasa, string $nombre) use (&$lote): Material {
                $pieza = $nombre === 'Electrónicos pequeños';
                $material = Material::firstOrCreate(['nombre'=>$nombre], ['categoria'=>$pieza ? 'Electrónicos' : 'Reciclables',
                    'unidad'=>$pieza ? 'pieza':'kg','puntos_por_kg'=>$pieza ? 0:$tasa,'puntos_por_pieza'=>$pieza ? $tasa:null]);
                if ($material->wasRecentlyCreated) $lote['materiales'][] = $material->id;
                return $material;
            })->filter(fn (Material $m) => $m->activo && $m->tasa() !== null)->values();
        $sedes = ['EcoCentro Tulancingo','Punto Verde La Morena','Centro Ambiental San Nicolás','Recicla Jardines','EcoPunto Napateco','Centro de Recuperación Ambiental Jaltepec','Recicla El Paraíso','Estación Verde Tulancingo'];
        $cantidadCentros = max(1,8-CentroAcopio::query()->count());
        $cantidadPersonal = max($cantidadCentros,12-User::where('rol','ACOPIO')->count());
        for ($i=0; $i<$cantidadCentros; $i++) {
            $nombreSede = CentroAcopio::where('nombre',$sedes[$i])->exists() ? $sedes[$i].' Comunitario' : $sedes[$i];
            $centro = CentroAcopio::create(['nombre'=>$nombreSede,'direccion'=>'Andador Circular '.(100+$i),'colonia'=>self::COLONIAS[$i],
                'horario'=>'Lunes a sábado, 08:00–16:00','latitud'=>20.073+$i*.005,'longitud'=>-98.370+$i*.003,
                'telefono'=>'000000'.str_pad((string)$i,4,'0',STR_PAD_LEFT),'responsable'=>'Equipo de atención']);
            $centros[] = $centro;
            $lote['centros'][] = $centro->id;
            $opciones = $catalogo->filter(fn ($m,$j) => ($i+$j)%4 !== 0)->values();
            $centro->materiales()->attach($opciones->pluck('id')->all(), ['aceptado'=>true]);
            $porCentro[$centro->id] = $opciones->all();
        }
        for ($i=0; $i<$cantidadPersonal; $i++) {
            $agente = $this->usuario('Mariana '.['Ríos','Soto','Mendoza','García','Flores','Vega','Nava','Cruz','Cortés','Lara','Ortiz','Silva'][$i],
                "personal.$i", $hash,['rol'=>'ACOPIO','centro_id'=>$centros[$i%count($centros)]->id]);
            $personal[] = $agente;
            $lote['personal'][] = $agente->id;
        }
        $admin = $this->usuario('Gabriela Contreras','administracion',$hash,['rol'=>'ADMINISTRADOR']);
        $lote['administradores'] = [$admin->id];
        $personas = [];
        $nombres = ['María','José','Ana','Luis','Valeria','Diego','Lucía','Jorge','Laura','Daniel','Sofía','Carlos','Andrea','Elena','Mateo'];
        $apellidos = ['López','Pérez','Mendoza','García','Hernández','Martínez','Ramírez','Romero','Aguilar','Ortega'];
        for ($i=0;$i<150;$i++) {
            $nombre = $nombres[$i%15].' '.$apellidos[intdiv($i,15)].' '.$apellidos[($i+3)%10];
            $persona = $this->usuario($i===1 ? 'María López García' : $nombre,"ciudadano.$i",$hash,[
                'colonia'=>self::COLONIAS[($i*7)%15], 'created_at'=>$inicio->copy()->addMonths(intdiv($i,15)%12),
            ]);
            $personas[] = $persona;
            $lote['ciudadanos'][] = $persona->id;
        }
        foreach (['Botella reutilizable','Bolsa ecológica','Planta aromática','Kit de semillas','Libreta reciclada','Kit de jardinería','Maceta biodegradable',
            'Termo reutilizable','Cepillo de bambú','Contenedor de composta','Lápiz ecológico','Cuaderno reciclado','Cubiertos reutilizables','Regadera',
            'Guantes de jardinería','Organizador reciclado','Kit de huerto urbano','Bolsa para residuos','Vaso reutilizable','Kit ambiental'] as $i=>$nombre) {
            $nombre = Beneficio::where('nombre',$nombre)->exists() ? $nombre.' comunitario' : $nombre;
            $lote['beneficios'][] = Beneficio::create(['nombre'=>$nombre,'descripcion'=>'Recompensa del catálogo ambiental para reutilizar y reducir residuos.',
                'puntos'=>8+$i*3,'stock'=>[18,10,4,0,2][$i%5],'activo'=>true,'imagen'=>$foto,'desde'=>$inicio->toDateString(),'hasta'=>$fin->copy()->addMonths(2)->toDateString()])->id;
        }
        foreach (['Composta doméstica','Huertos urbanos','Separación de residuos','Reciclaje creativo','Reutilización de PET','Macetas recicladas',
            'Cuidado del agua','Consumo responsable','Jardinería sustentable','Economía circular','Reducción de residuos','Educación ambiental'] as $i=>$nombre) {
            $lote['talleres'][] = Taller::firstOrCreate(['nombre'=>$nombre], ['descripcion'=>'Actividad comunitaria de aprendizaje ambiental.',
                'fecha'=>$fin->copy()->addDays(($i-4)*9)->toDateString(),'horario'=>'10:00 a 12:00','ubicacion'=>$centros[$i%count($centros)]->nombre,
                'cupo'=>14+$i,'estado'=>$i<4?'Inactivo':'Borrador','imagen'=>$foto])->id;
        }
        foreach (['Tulancingo más limpio','Recicla y transforma','Menos plástico, más vida','Una botella, una oportunidad','Guardianes del planeta',
            'Semana del reciclaje','Residuos electrónicos','Tapitas que suman','Comunidad verde','Cada acción suma'] as $i=>$nombre) {
            $campana = Campana::firstOrCreate(['nombre'=>$nombre], ['descripcion'=>'Participación comunitaria para reducir residuos en Tulancingo.',
                'desde'=>$fin->copy()->addDays(($i-6)*12)->toDateString(),'hasta'=>$fin->copy()->addDays(($i-6)*12+30)->toDateString(),
                'estado'=>'Publicado','imagen'=>$foto]);
            if ($campana->wasRecentlyCreated) {
                $centro = $centros[$i%count($centros)];
                $campana->centros()->attach($centro);
                $campana->materiales()->attach($porCentro[$centro->id][$i%count($porCentro[$centro->id])]->id);
                $lote['campanas'][] = $campana->id;
            }
        }
        return [$personal,$porCentro,$lote['beneficios'],$admin,$personas,$lote];
    }

    private function usuario(string $nombre, string $prefijo, string $hash, array $atributos): User
    {
        $usuario = new User(['name'=>$nombre,'email'=>"eco8e.$prefijo@example.test",'password'=>$hash]);
        $usuario->forceFill($atributos)->save();
        return $usuario;
    }
}
