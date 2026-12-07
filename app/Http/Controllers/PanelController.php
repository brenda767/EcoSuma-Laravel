<?php

namespace App\Http\Controllers;

use App\Auth\RolEcoSuma;
use App\Models\Beneficio;
use App\Models\Campana;
use App\Models\Canje;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\MovimientoEcoPuntos;
use App\Models\Reciclaje;
use App\Models\Taller;
use App\Models\User;
use App\Services\InvitacionesAcopio;
use App\Services\OperacionesEcoSuma;
use App\Services\PdfEcoSuma;
use App\Services\ResumenEcoSuma;
use App\Services\ReporteColoniasEcoSuma;
use App\Services\SerieReporteEcoSuma;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PanelController extends Controller
{
    public function __construct(private readonly OperacionesEcoSuma $operaciones, private readonly ResumenEcoSuma $resumen) {}

    public function exportar(Request $request, string $seccion)
    {
        abort_if($seccion === 'resumen', 404);

        return $this->mostrar($request, $seccion, true);
    }

    public function exportarAcopio(Request $request)
    {
        return $this->mostrar($request, 'consultas-generales', true);
    }

    public function mostrar(Request $request, string $seccion = 'resumen', bool $pdf = false)
    {
        $actor = $request->user();
        $acopio = $actor->rol === RolEcoSuma::Acopio;
        $centro = $acopio ? (int) $actor->centro_id : null;
        $titulo = $acopio ? 'Panel de acopio' : 'Panel de administración';
        $rutaPanel = $acopio ? 'panel.acopio' : 'panel.administrador';
        $menu = ['resumen' => 'Inicio'] + ($acopio ? [
            'reciclajes' => 'Entregas', 'materiales' => 'Materiales aceptados', 'usuarios' => 'Ciudadanos',
            'centros' => 'Centros de acopio', 'catalogo' => 'Valores de EcoPuntos', 'beneficios' => 'Beneficios',
            'reportes' => 'Informe del centro',
            'movimientos' => 'Movimientos de EcoPuntos', 'canjes' => 'Canjes del centro', 'historial' => 'Historial de operaciones',
        ] : [
            'usuarios' => 'Usuarios', 'centros' => 'Centros', 'materiales' => 'Materiales', 'consultas' => 'Entregas',
            'movimientos' => 'EcoPuntos', 'canjes' => 'Canjes', 'reportes' => 'Reportes por colonia',
            'talleres' => 'Talleres', 'campanas' => 'Campañas', 'beneficios' => 'Beneficios',
        ]);
        $opciones = $acopio ? [
            'usuarios' => 'Ciudadanos registrados', 'catalogo' => 'Materiales aceptados', 'entregas' => 'Entregas realizadas',
            'aceptadas' => 'Entregas aceptadas', 'pendientes' => 'Entregas pendientes', 'rechazadas' => 'Entregas rechazadas',
            'movimientos' => 'Movimientos de EcoPuntos', 'beneficios' => 'Beneficios disponibles',
            'canjes' => 'Canjes del centro', 'historial' => 'Historial de operaciones',
        ] : [
            'usuarios' => 'Usuarios registrados', 'reciclados' => 'Materiales reciclados', 'centros' => 'Materiales aceptados por centro',
            'participacion' => 'Participación ciudadana', 'otorgados' => 'EcoPuntos asignados', 'movimientos' => 'Movimientos de EcoPuntos',
            'actividad' => 'Actividad por centro', 'consultas' => 'Entregas de reciclaje', 'beneficios' => 'Beneficios disponibles',
            'canjes' => 'Canjes realizados', 'reportes' => 'Reporte general de reciclaje', 'talleres' => 'Talleres', 'campanas' => 'Campañas ambientales',
        ];
        $hub = $acopio ? 'consultas-generales' : 'reportes-y-consultas';
        $modo = null;
        if (!$pdf && !$request->routeIs('panel.pdf')) {
            $consultasPrevias = $acopio ? ['catalogo'=>'catalogo','beneficios'=>'beneficios']
                : ['consultas'=>'consultas','movimientos'=>'movimientos'];
            if (isset($consultasPrevias[$seccion])) {
                $request->query->set('tipo', $consultasPrevias[$seccion]);
                $seccion = $hub;
            }
        }
        $estadoFijo = null;
        if ($seccion === $hub) {
            $modo = $request->query('tipo', 'usuarios');
            abort_unless(is_string($modo) && isset($opciones[$modo]), 404);
            $seccion = match ($modo) {
                'entregas', 'aceptadas', 'pendientes', 'rechazadas' => 'reciclajes',
                'reciclados', 'actividad' => 'consultas',
                'otorgados' => 'movimientos',
                'participacion' => 'reportes',
                default => $modo,
            };
            $estadoFijo = match ($modo) {
                'reciclados', 'aceptadas' => 'Validado',
                'pendientes' => 'Pendiente',
                'rechazadas' => 'Rechazado',
                'otorgados' => 'Acreditado',
                default => null,
            };
            if ($estadoFijo !== null) {
                $request->query->set('estado', $estadoFijo);
            }
        }
        abort_unless(isset($menu[$seccion]), 404);
        abort_if($acopio && !$modo && in_array($seccion, ['canjes', 'movimientos', 'historial'], true), 404);

        $datos = compact('actor', 'acopio', 'titulo', 'rutaPanel', 'menu', 'seccion', 'hub', 'modo', 'opciones');
        if ($acopio && $seccion === 'centros' && ! $modo) {
            $filas = CentroAcopio::query()->whereKeyNot($centro)->with('materiales')
                ->orderBy('nombre')->orderBy('id')->paginate(24)->appends(['pestana' => 'otros']);

            return view('paneles.centros-acopio', $datos + compact('filas'));
        }
        if ($seccion === 'resumen') {
            $fechas = $request->validate(['desde' => ['nullable', 'date_format:Y-m-d'],
                'hasta' => array_filter(['nullable', 'date_format:Y-m-d', $request->filled('desde') ? 'after_or_equal:desde' : null]),
                'periodo' => ['nullable', Rule::in(['semana','mes','ano','personalizado'])],
                'centro_id' => $acopio ? ['prohibited'] : ['nullable', 'integer', 'exists:centros_acopio,id']]);
            $inicioPeriodo = match ($fechas['periodo'] ?? '') {
                'semana' => today()->subDays(6), 'mes' => today()->startOfMonth(), 'ano' => today()->startOfMonth()->subMonths(11),
                default => null,
            };
            if ($inicioPeriodo) {
                $fechas['desde'] = $inicioPeriodo->toDateString();
                $fechas['hasta'] = today()->toDateString();
            }

            return view('paneles.local', $datos + ['fechas' => $fechas,
                'centrosFiltro' => $acopio ? [] : CentroAcopio::query()->orderBy('nombre')->get(['id','nombre'])]
                + $this->resumen->obtener($centro, $fechas));
        }
        if ($acopio && $seccion === 'materiales') {
            return view('paneles.local', $datos + [
                'materiales' => Material::query()->where('activo', true)
                    ->where(fn ($q) => $q->where('categoria', '!=', 'Electrónicos')->orWhereIn('id',
                        DB::table('centro_materiales')->where('centro_id', $centro)->where('manejo_autorizado', true)->select('material_id')))
                    ->orderBy('nombre')->get(),
                'aceptados' => $actor->centro->materiales()->pluck('materiales.id')->all(),
            ]);
        }

        $estados = match ($seccion) {
            'reciclajes', 'consultas', 'reportes' => ['Pendiente', 'Validado', 'Rechazado'],
            'usuarios', 'centros', 'materiales', 'catalogo' => ['Activo', 'Inactivo'],
            'beneficios' => $acopio ? [] : ['Activo', 'Inactivo'],
            'talleres', 'campanas' => ['Borrador', 'Publicado', 'Inactivo'],
            'movimientos' => ['Acreditado', 'Canjeado'],
            default => [],
        };
        $porCentro = ! $acopio && in_array($seccion, ['usuarios', 'consultas', 'reportes', 'canjes', 'movimientos', 'centros', 'campanas'], true);
        $porMaterial = in_array($seccion, ['reciclajes', 'consultas', 'reportes', 'movimientos', 'centros', 'campanas'], true);
        $porCiudadano = in_array($seccion, ['usuarios', 'reciclajes', 'consultas', 'reportes', 'movimientos', 'canjes'], true);
        $reglas = [
            'q' => ['nullable', 'string', 'max:80'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => array_filter(['nullable', 'date_format:Y-m-d', $request->filled('desde') ? 'after_or_equal:desde' : null]),
            'estado' => ['nullable', Rule::in($estados)],
        ];
        if ($porCentro) {
            $reglas['centro_id'] = ['nullable', 'integer', 'min:1'];
        }
        if ($porMaterial) {
            $reglas['material_id'] = ['nullable', 'integer', 'min:1'];
        }
        $porCategoria = in_array($seccion, ['consultas', 'reciclajes', 'materiales', 'catalogo', 'reportes'], true);
        if ($porCategoria) {
            $reglas['categoria'] = ['nullable', 'string', 'max:120'];
        }
        if ($porCiudadano) {
            $reglas['colonia'] = ['nullable', 'string', 'max:120'];
            $reglas['ciudadano'] = ['nullable', 'string', 'max:254'];
            $reglas['nombre_ciudadano'] = ['nullable', 'string', 'max:100'];
            $reglas['codigo'] = ['nullable', 'regex:/^ECO-[0-9]{6,20}$/iD'];
            if ($seccion === 'usuarios') {
                $reglas['correo_busqueda'] = ['nullable','string','max:254'];
            }
        }
        if ($seccion === 'centros') {
            $reglas['codigo_centro'] = ['nullable', 'regex:/^CA-[0-9]{3,19}$/iD'];
            $reglas['ubicacion'] = ['nullable','string','max:160'];
        }
        if ($seccion === 'canjes') {
            $reglas['orden'] = ['nullable', 'in:folio_desc,folio_asc,fecha_desc,fecha_asc'];
            $reglas['folio'] = ['nullable','string','max:36'];
            $reglas['beneficio'] = ['nullable','string','max:100'];
        }
        if ($seccion === 'beneficios') {
            $reglas['disponibilidad'] = ['nullable',Rule::in(['disponible','agotado','inactivo'])];
            $reglas['min_puntos'] = ['nullable','integer','min:0'];
            $reglas['max_puntos'] = array_filter(['nullable','integer','min:0',$request->filled('min_puntos') ? 'gte:min_puntos' : null]);
        }
        $reglas['periodo'] = ['nullable',Rule::in(['todos','hoy','semana','mes','mes-anterior','ano','personalizado'])];
        $listado = $seccion === 'usuarios' && !$modo;
        if ($listado) {
            $reglas['persona'] = ['nullable','string','max:100'];
        }
        $reglas['por_pagina'] = ['nullable', 'integer', Rule::in([25, 50, 100])];
        $filtros = $request->validate($reglas);
        $porPagina = (int) ($filtros['por_pagina'] ?? 50);
        $hoy = today('America/Mexico_City');
        $periodo = match ($filtros['periodo'] ?? '') {
            'hoy' => [$hoy,$hoy], 'semana' => [$hoy->copy()->subDays(6),$hoy],
            'mes' => [$hoy->copy()->startOfMonth(),$hoy],
            'mes-anterior' => [$hoy->copy()->subMonthNoOverflow()->startOfMonth(),$hoy->copy()->subMonthNoOverflow()->endOfMonth()],
            'ano' => [$hoy->copy()->startOfYear(),$hoy], default => null,
        };
        if ($periodo) {
            [$filtros['desde'],$filtros['hasta']] = array_map(fn ($fecha) => $fecha->toDateString(), $periodo);
        } elseif (($filtros['periodo'] ?? '') === 'todos') {
            unset($filtros['desde'],$filtros['hasta']);
        }
        if ($estadoFijo !== null) {
            $estados = [];
        }
        if ($seccion === 'historial') {
            $filas = $this->filtrarDias(DB::table('ecosuma_eventos')->where('datos->centro_id', $centro), $filtros)
                ->when($filtros['q'] ?? null, fn ($q, $texto) => $q->where('tipo', 'like', '%'.$texto.'%'))
                ->orderByDesc('created_at')->orderBy('clave');
            if ($pdf) {
                return app(PdfEcoSuma::class)->descargar($seccion, $opciones[$modo], $filas->get(), $filtros, $modo, $actor->centro);
            }
            $filas = $filas->paginate($porPagina)->withQueryString();

            return view('paneles.local', $datos + compact('estados', 'porCentro', 'porMaterial', 'porCiudadano', 'porCategoria', 'filtros', 'filas')
                + ['totalesConsulta' => ['Operaciones' => $filas->total()]]);
        }
        $query = $this->consulta($seccion, $centro, $filtros, $acopio);
        if ($seccion === 'centros' && filled($filtros['codigo_centro'] ?? null)) {
            $query->whereKey((int) substr($filtros['codigo_centro'], 3));
        }
        if ($listado && filled($filtros['persona'] ?? null)) {
            $patron = $this->patron($filtros['persona']);
            $query->where(fn (Builder $q) => $q->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$patron])
                ->orWhereRaw("LOWER(codigo_ciudadano) LIKE ? ESCAPE '!'", [$patron]));
        }
        if ($acopio && !$modo && $seccion === 'reciclajes') {
            $query->where('estado', 'Pendiente');
        }
        if ($acopio && $modo === 'catalogo') {
            $query->whereIn('id', $actor->centro->materiales()->select('materiales.id'));
        }
        if ($modo === 'usuarios') {
            $query->where('rol', 'CIUDADANO');
        }
        if ($acopio && $seccion === 'centros') {
            $query->whereKeyNot($centro);
        }
        $agrupadas = null;
        if ($seccion === 'reportes') {
            $criteriosCiudadano = ['colonia','ciudadano','nombre_ciudadano','codigo','desde','hasta'];
            $poblacion = $acopio || array_filter(Arr::only($filtros, ['centro_id','material_id','categoria','estado','q']))
                ? null : $this->consulta('usuarios', null, Arr::only($filtros, $criteriosCiudadano), true);
            $canjes = array_filter(Arr::only($filtros, ['material_id','categoria','estado','q'])) ? null
                : $this->consulta('canjes', $centro, Arr::only($filtros, [...$criteriosCiudadano,'centro_id']), $acopio);
            $agrupadas = app(ReporteColoniasEcoSuma::class)->agrupar($query, $poblacion, $canjes);
        } elseif ($seccion === 'canjes') {
            $orden = $filtros['orden'] ?? 'folio_desc';
            $direccion = str_ends_with($orden, '_asc') ? 'asc' : 'desc';
            if (str_starts_with($orden, 'fecha_')) {
                $query->orderBy('created_at', $direccion);
            }
            $query->orderBy('id', $direccion);
        } else {
            $query->latest('id');
        }
        if ($pdf) {
            return app(PdfEcoSuma::class)->descargar($seccion, $modo ? $opciones[$modo] : $menu[$seccion], $agrupadas ?? $query->get(), $filtros, $modo, $acopio ? $actor->centro : null);
        }
        $datosConsulta = $modo || $seccion === 'reportes' ? ($agrupadas ?? (clone $query)->get()) : null;
        $totalesConsulta = $datosConsulta ? SerieReporteEcoSuma::totales($seccion, $datosConsulta) : [];
        $resumenCiudadanos = $modo === 'usuarios' ? SerieReporteEcoSuma::ciudadanosPorColonia($datosConsulta) : null;
        $serieConsulta = !$acopio && $seccion !== 'reportes' && $datosConsulta ? SerieReporteEcoSuma::obtener($seccion, $datosConsulta, $modo) : [];
        $pagina = LengthAwarePaginator::resolveCurrentPage();
        $seleccionAnterior = $request->old('ciudadano_id');
        $filas = ($agrupadas ? new LengthAwarePaginator($agrupadas->forPage($pagina, $porPagina), $agrupadas->count(), $porPagina, $pagina, [
            'path' => $request->url(),
        ]) : $query->paginate($porPagina))->withQueryString();
        if ($listado && $request->header('X-EcoSuma-Listado') === '1') {
            return response()->view('paneles.listado-personas', compact('filas'))->header('Cache-Control','private, no-store');
        }

        return view('paneles.local', $datos + compact('estados', 'porCentro', 'porMaterial', 'porCiudadano', 'porCategoria', 'filtros', 'filas', 'serieConsulta', 'totalesConsulta', 'resumenCiudadanos') + [
            'categorias' => $porCategoria ? Material::query()->distinct()->orderBy('categoria')->pluck('categoria')->filter() : [],
            'colonias' => $porCiudadano ? User::query()->where('rol', 'CIUDADANO')->whereNotNull('colonia')->distinct()->orderBy('colonia')->pluck('colonia') : [],
            'centrosFiltro' => $porCentro ? CentroAcopio::query()->orderBy('nombre')->get(['id', 'nombre']) : [],
            'materialesFiltro' => $porMaterial ? $this->materialesDelFiltro($centro) : [],
            'materiales' => $acopio && $seccion === 'reciclajes'
                ? $actor->centro->materiales()->where('materiales.activo', true)->orderBy('nombre')->get()->filter(fn (Material $m) => $m->tasa() !== null)
                : [],
            'ciudadanoAnterior' => $acopio && $seccion === 'reciclajes' && is_scalar($seleccionAnterior) && ctype_digit((string) $seleccionAnterior)
                ? User::query()->where('rol', 'CIUDADANO')->where('activo', true)->find($seleccionAnterior, ['id','name','codigo_ciudadano','colonia']) : null,
            'centros' => $seccion === 'usuarios' ? CentroAcopio::query()->where('activo', true)->orderBy('nombre')->get() : [],
            'beneficios' => ! $acopio && $seccion === 'canjes' ? Beneficio::query()->orderBy('nombre')->get() : [],
        ]);
    }

    private function materialesDelFiltro(?int $centro): iterable
    {
        return Material::query()->when($centro !== null, fn (Builder $query) => $query->where(
            fn (Builder $materiales) => $materiales
                ->whereIn('id', fn ($aceptados) => $aceptados->select('material_id')->from('centro_materiales')
                    ->where('centro_id', $centro)->where('aceptado', true))
                ->orWhereIn('id', fn ($historico) => $historico->select('material_id')->from('reciclajes')->where('centro_id', $centro)),
        ))->orderBy('nombre')->get(['id', 'nombre']);
    }

    private function consulta(string $seccion, ?int $centro, array $filtros, bool $acopio): Builder
    {
        $query = match ($seccion) {
            'usuarios' => User::query()->with('centro')->when($acopio, fn (Builder $q) => $q->where('rol', 'CIUDADANO')),
            'centros' => CentroAcopio::query()->with('materiales'),
            'materiales', 'catalogo' => Material::query()->when($acopio, fn (Builder $q) => $q->where('activo', true)),
            'talleres' => Taller::query(),
            'campanas' => Campana::query()->with(['materiales', 'centros']),
            'beneficios' => Beneficio::query()->when($acopio, fn (Builder $q) => $q->disponible()),
            'canjes' => Canje::query()->with(['beneficio', 'ciudadano', 'centro', 'operador']),
            'movimientos' => MovimientoEcoPuntos::query()->with(['reciclaje.material', 'reciclaje.centro', 'canje.beneficio', 'canje.centro', 'ciudadano']),
            default => Reciclaje::query()->with(['centro', 'material', 'ciudadano']),
        };
        $centro = in_array($seccion, ['centros', 'materiales', 'catalogo', 'beneficios', 'usuarios', 'campanas'], true)
            ? ($filtros['centro_id'] ?? null) : ($centro ?? $filtros['centro_id'] ?? null);
        if ($centro !== null) {
            if ($seccion === 'movimientos') {
                $query->where(fn (Builder $q) => $q->whereHas('reciclaje', fn (Builder $r) => $r->where('centro_id', $centro))
                    ->orWhereHas('canje', fn (Builder $c) => $c->where('centro_id', $centro)));
            } elseif ($seccion === 'centros') {
                $query->whereKey($centro);
            } elseif ($seccion === 'campanas') {
                $query->whereHas('centros', fn (Builder $q) => $q->whereKey($centro));
            } else {
                $query->where('centro_id', $centro);
            }
        }
        if (isset($filtros['material_id'])) {
            $id = $filtros['material_id'];
            if ($seccion === 'movimientos') {
                $query->whereHas('reciclaje', fn (Builder $q) => $q->where('material_id', $id));
            } elseif (in_array($seccion, ['centros', 'campanas'], true)) {
                $query->whereHas('materiales', fn (Builder $q) => $q->whereKey($id));
            } else {
                $query->where('material_id', $id);
            }
        }
        if (isset($filtros['categoria'])) {
            $categoria = $filtros['categoria'];
            if (in_array($seccion, ['materiales', 'catalogo'], true)) {
                $query->where('categoria', $categoria);
            } else {
                $query->whereHas('material', fn (Builder $q) => $q->where('categoria', $categoria));
            }
        }
        if (isset($filtros['estado'])) {
            $estado = $filtros['estado'];
            match ($seccion) {
                'usuarios', 'centros', 'materiales', 'catalogo', 'beneficios' => $query->where('activo', $estado === 'Activo'),
                'movimientos' => $query->where('puntos', $estado === 'Acreditado' ? '>' : '<', 0),
                default => $query->where('estado', $estado),
            };
        }
        if (isset($filtros['q'])) {
            $texto = $this->patron($filtros['q']);
            match ($seccion) {
                'usuarios' => $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$texto]),
                'centros', 'materiales', 'catalogo', 'beneficios', 'talleres', 'campanas' => $query->whereRaw("LOWER(nombre) LIKE ? ESCAPE '!'", [$texto]),
                'movimientos', 'canjes' => $query->whereHas('ciudadano', fn (Builder $q) => $q->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$texto])),
                default => $query->whereHas('material', fn (Builder $m) => $m->whereRaw("LOWER(nombre) LIKE ? ESCAPE '!'", [$texto])),
            };
        }
        if (array_filter(Arr::only($filtros, ['colonia','ciudadano','nombre_ciudadano','codigo','correo_busqueda']))) {
            $coincidencia = function (Builder $q) use ($filtros): void {
                $q->where('rol', 'CIUDADANO');
                if (isset($filtros['colonia'])) {
                    $filtros['colonia'] === '__sin_colonia' ? $q->whereNull('colonia') : $q->where('colonia', $filtros['colonia']);
                }
                if (isset($filtros['ciudadano'])) {
                    $id = mb_strtolower($filtros['ciudadano']);
                    $q->where(fn (Builder $u) => $u->where('public_id', $id)->orWhere('email', $id)
                        ->orWhere('codigo_ciudadano', strtoupper($id)));
                }
                if (isset($filtros['nombre_ciudadano'])) $q->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$this->patron($filtros['nombre_ciudadano'])]);
                if (isset($filtros['codigo'])) $q->where('codigo_ciudadano', strtoupper($filtros['codigo']));
                if (isset($filtros['correo_busqueda'])) $q->whereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$this->patron($filtros['correo_busqueda'])]);
            };
            $seccion === 'usuarios' ? $query->where($coincidencia) : $query->whereHas('ciudadano', $coincidencia);
        }
        if (isset($filtros['ubicacion'])) {
            $ubicacion = $this->patron($filtros['ubicacion']);
            $query->where(fn (Builder $q) => $q->whereRaw("LOWER(direccion) LIKE ? ESCAPE '!'", [$ubicacion])->orWhereRaw("LOWER(colonia) LIKE ? ESCAPE '!'", [$ubicacion]));
        }
        if (isset($filtros['folio'])) {
            $folio = trim($filtros['folio']);
            $id = preg_match('/^CAN-([0-9]{1,19})$/iD', $folio, $partes) ? (int) $partes[1] : null;
            $query->where(fn (Builder $q) => $q->whereRaw("LOWER(folio) LIKE ? ESCAPE '!'", [$this->patron($folio)])
                ->when($id, fn (Builder $q) => $q->orWhere('id', $id)));
        }
        if (isset($filtros['beneficio'])) $query->whereHas('beneficio', fn (Builder $q) => $q->whereRaw("LOWER(nombre) LIKE ? ESCAPE '!'", [$this->patron($filtros['beneficio'])]));
        if (isset($filtros['min_puntos'])) $query->where('puntos','>=',$filtros['min_puntos']);
        if (isset($filtros['max_puntos'])) $query->where('puntos','<=',$filtros['max_puntos']);
        match ($filtros['disponibilidad'] ?? null) {
            'disponible' => $query->disponible(),
            'agotado' => $query->where('stock',0),
            'inactivo' => $query->where('activo',false),
            default => null,
        };

        if ($seccion === 'campanas') {
            return $query->when(isset($filtros['desde']), fn (Builder $q) => $q->whereDate('hasta','>=',$filtros['desde']))
                ->when(isset($filtros['hasta']), fn (Builder $q) => $q->whereDate('desde','<=',$filtros['hasta']));
        }
        if ($seccion === 'talleres') {
            return $query->when(isset($filtros['desde']), fn (Builder $q) => $q->whereDate('fecha','>=',$filtros['desde']))
                ->when(isset($filtros['hasta']), fn (Builder $q) => $q->whereDate('fecha','<=',$filtros['hasta']));
        }
        return $this->filtrarDias($query, $filtros);
    }

    private function filtrarDias(Builder|\Illuminate\Database\Query\Builder $query, array $filtros): Builder|\Illuminate\Database\Query\Builder
    {
        $dia = fn ($fecha) => \Illuminate\Support\Carbon::parse($fecha, 'America/Mexico_City')->startOfDay();
        return $query->when(isset($filtros['desde']), fn ($q) => $q->where('created_at','>=',$dia($filtros['desde'])->utc()))
            ->when(isset($filtros['hasta']), fn ($q) => $q->where('created_at','<',$dia($filtros['hasta'])->addDay()->utc()));
    }

    private function patron(string $valor): string
    {
        return '%'.str_replace(['!','%','_'], ['!!','!%','!_'], mb_strtolower(trim(preg_replace('/\s+/u',' ',$valor)))).'%';
    }

    public function registrarEntrega(Request $request): RedirectResponse
    {
        if ($request->has('lineas') || $request->has('ciudadano_id')) {
            $datos = $request->validate([
                'ciudadano_id' => ['required', 'integer', 'min:1'],
                'solicitud' => ['required', 'uuid'], 'estado' => ['required', Rule::in(['Validado', 'Pendiente', 'Rechazado'])],
                'motivo' => ['nullable', 'string', 'max:300', 'exclude_unless:estado,Rechazado'],
                'lineas' => ['required', 'list', 'min:1', 'max:20'],
                'lineas.*' => ['required', 'array:material,cantidad'],
                'lineas.*.material' => ['required', 'integer', 'distinct', 'min:1'],
                'lineas.*.cantidad' => ['required', 'numeric', 'decimal:0,3', 'between:0.001,1000'],
            ]);
            $this->operaciones->registrarLote($request->user(), $datos);

            return redirect()->route('panel.acopio', 'reciclajes')->with('mensaje', 'Entrega registrada.');
        }
        $datos = $request->validate([
            'correo' => ['required', 'string', 'max:254'], 'material' => ['required', 'integer', 'min:1'],
            'cantidad' => ['required', 'numeric', 'decimal:0,3', 'between:0.001,1000'], 'solicitud' => ['required', 'uuid'],
        ]);
        $this->operaciones->registrar($request->user(), mb_strtolower($datos['correo']), (int) $datos['material'],
            (int) round((float) $datos['cantidad'] * 1000), $datos['solicitud']);

        return redirect()->route('panel.acopio', 'reciclajes')->with('mensaje', 'Entrega registrada.');
    }

    public function resolverEntrega(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['estado' => ['required', Rule::in(['Validado', 'Rechazado'])], 'motivo' => ['required_if:estado,Rechazado', 'nullable', 'string', 'max:300']]);
        $this->operaciones->resolver($request->user(), $id, $datos['estado'], $datos['motivo'] ?? null);

        return redirect()->route('panel.acopio', 'reciclajes')->with('mensaje', 'Entrega procesada correctamente.');
    }

    public function canjear(Request $request): RedirectResponse
    {
        $datos = $request->validate(['ciudadano' => ['required', 'uuid'],
            'beneficio' => ['required', 'integer', 'min:1'], 'solicitud' => ['required', 'uuid']]);
        $this->operaciones->canjear($request->user(), mb_strtolower($datos['ciudadano']), (int) $datos['beneficio'], $datos['solicitud']);

        return redirect()->route('panel.administrador', 'canjes')->with('mensaje', 'Canje registrado y descontado del saldo del ciudadano.');
    }

    public function detalleCanje(Request $request, Canje $canje)
    {
        $acopio = $request->user()->rol === RolEcoSuma::Acopio;
        abort_if($acopio && (int) $canje->centro_id !== (int) $request->user()->centro_id, 404);
        $canje->load(['ciudadano', 'beneficio', 'centro', 'operador']);
        $regreso = $acopio ? route('panel.acopio', ['seccion'=>'consultas-generales', 'tipo'=>'canjes'])
            : route('panel.administrador', 'canjes');

        return view('paneles.canje-detalle', compact('canje', 'regreso'));
    }

    public function actualizarMateriales(Request $request): RedirectResponse
    {
        $datos = $request->validate(['materiales' => ['sometimes', 'array'], 'materiales.*' => [
            'integer', 'distinct', Rule::exists('materiales', 'id')->where('activo', true),
        ]]);
        $this->operaciones->actualizarMateriales($request->user(), $datos['materiales'] ?? []);

        return redirect()->route('panel.acopio', 'materiales')->with('mensaje', 'Materiales aceptados actualizados.');
    }

    public function nuevoPersonal(): RedirectResponse
    {
        return redirect()->route('gestion.centros.nuevo');
    }

    public function crearPersonal(Request $request, InvitacionesAcopio $invitaciones): RedirectResponse
    {
        $request->merge(['email' => is_string($request->input('email')) ? mb_strtolower($request->input('email')) : null]);
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'centro_id' => ['required', 'integer', Rule::exists('centros_acopio', 'id')->where('activo', true)],
        ]);
        try {
            $centro = CentroAcopio::query()->where('activo', true)->findOrFail($datos['centro_id']);
            $personal = $invitaciones->crear($datos['name'], $datos['email'], $centro);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Este correo ya está registrado.']);
        }

        return redirect()->route('panel.administrador', $request->routeIs('gestion.centros.personal.crear') ? 'centros' : 'usuarios')
            ->with('mensaje', 'Cuenta de acopio creada. '.$invitaciones->enviar($personal));
    }
}
