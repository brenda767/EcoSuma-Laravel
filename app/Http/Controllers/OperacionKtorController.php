<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Ktor\KtorClient;
use App\Services\Ktor\KtorException;
use App\Services\Ktor\PreferenciasPanel;
use App\Services\Ktor\PresentacionPanel;
use App\Services\Ktor\ReferenciasPanel;
use App\Services\Ktor\TableroWeb;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\Ktor\SesionWeb;
use App\Services\PdfEcoSuma;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class OperacionKtorController extends Controller
{
    private const ENTREGAS = ['entregas', 'Entregas', [
        'id' => 'Entrega', 'idCiudadano' => 'Ciudadano', 'idCentro' => 'Centro', 'idMaterial' => 'Material',
        'cantidad' => 'Cantidad', 'puntosObtenidos' => 'EcoPuntos', 'estado' => 'Estado',
        'fechaRegistro' => 'Fecha de registro', 'motivoRechazo' => 'Motivo',
    ]];

    private const CENTROS = ['centros-acopio', 'Centros de acopio', [
        'id' => 'ID', 'nombre' => 'Nombre', 'direccion' => 'Dirección', 'horario' => 'Horario',
    ]];

    private const CIUDADANOS = ['ciudadanos', 'Ciudadanos', [
        'id' => 'ID', 'nombre' => 'Nombre', 'apellido' => 'Apellido',
    ]];

    private const BENEFICIOS = ['beneficios', 'Beneficios', [
        'id' => 'ID', 'nombre' => 'Nombre', 'descripcion' => 'Descripción', 'puntosRequeridos' => 'EcoPuntos', 'stock' => 'Stock',
    ]];

    private const RECICLAJE = ['estadisticas/reciclaje', 'Estadísticas de reciclaje', [
        'total' => 'Entregas', 'pendientes' => 'Pendientes', 'validadas' => 'Validadas', 'rechazadas' => 'Rechazadas',
        'participantes' => 'Participantes', 'kg' => 'Kilogramos', 'piezas' => 'Piezas',
    ]];

    private const CONSULTAS_ADMIN = [
        'usuarios' => ['ciudadanos', 'Usuarios registrados'], 'consultas' => ['entregas', 'Entregas de reciclaje'],
        'centros' => ['centros', 'Materiales aceptados por centro'], 'reciclados' => ['reciclaje', 'Materiales reciclados'],
        'participacion' => ['reciclaje', 'Participación ciudadana'], 'otorgados' => ['movimientos', 'EcoPuntos asignados'],
        'actividad' => ['reciclaje', 'Actividad por centro'],
        'movimientos' => ['movimientos', 'Movimientos de EcoPuntos'], 'beneficios' => ['beneficios', 'Beneficios disponibles'],
        'canjes' => ['canjes', 'Canjes realizados'], 'reportes' => ['reciclaje', 'Reporte general de reciclaje'],
        'talleres' => ['talleres', 'Talleres'], 'campanas' => ['campanas', 'Campañas ambientales'],
    ];

    private const CONSULTAS_ACOPIO = [
        'usuarios' => ['ciudadanos', 'Ciudadanos registrados'], 'catalogo' => ['materiales', 'Materiales aceptados'],
        'entregas' => ['entregas', 'Entregas realizadas'], 'aceptadas' => ['entregas', 'Entregas aceptadas'],
        'pendientes' => ['entregas', 'Entregas pendientes'], 'rechazadas' => ['entregas', 'Entregas rechazadas'],
        'beneficios' => ['beneficios', 'Beneficios disponibles'], 'reportes' => ['reciclaje', 'Informe del centro'],
        'movimientos' => [null, 'Movimientos de EcoPuntos'], 'canjes' => [null, 'Canjes del centro'],
        'historial' => [null, 'Historial de operaciones'],
    ];

    private const ADMIN = [
        'entregas' => self::ENTREGAS,
        'reciclaje' => self::RECICLAJE,
        'centros' => self::CENTROS,
        'materiales' => ['materiales', 'Materiales', ['id' => 'ID', 'nombre' => 'Nombre', 'unidadMedida' => 'Unidad', 'puntosPorUnidad' => 'EcoPuntos']],
        'ciudadanos' => self::CIUDADANOS,
        'movimientos' => ['canjes/movimientos', 'Movimientos de EcoPuntos', ['tipo' => 'Movimiento', 'puntos' => 'EcoPuntos', 'fechaMovimiento' => 'Fecha']],
        'personal' => ['personal-acopio', 'Personal de acopio', ['id' => 'ID', 'nombre' => 'Nombre', 'apellido' => 'Apellido', 'idCentro' => 'Centro']],
        'beneficios' => self::BENEFICIOS,
        'canjes' => ['canjes', 'Canjes', ['id' => 'ID', 'beneficio' => 'Beneficio', 'usuarioId' => 'Ciudadano', 'puntosUtilizados' => 'EcoPuntos', 'estado' => 'Estado']],
        'talleres' => ['talleres', 'Talleres', ['idTaller' => 'ID', 'titulo' => 'Título', 'fechaInicio' => 'Inicio', 'fechaFin' => 'Término', 'estado' => 'Estado']],
        'campanas' => ['campanas', 'Campañas', ['idCampana' => 'ID', 'titulo' => 'Título', 'fechaInicio' => 'Inicio', 'fechaFin' => 'Término', 'estado' => 'Estado']],
    ];

    private const ACOPIO = [
        'entregas' => self::ENTREGAS,
        'reciclaje' => self::RECICLAJE,
        'ciudadanos' => self::CIUDADANOS,
        'centros' => self::CENTROS,
        'mi-centro' => ['mi-centro', 'Mi centro de acopio', self::CENTROS[2]],
        'materiales' => ['mi-centro/materiales', 'Materiales de mi centro', ['idMaterial' => 'ID', 'nombre' => 'Nombre', 'puntosPorUnidad' => 'EcoPuntos']],
        'beneficios' => self::BENEFICIOS,
    ];

    public function __construct(private readonly KtorClient $ktor) {}

    public function reporte(Request $request): Response|RedirectResponse
    {
        if (in_array($request->query('tipo'), ['actividad', 'reciclados', 'participacion', 'reportes'], true)) {
            $sesion = $this->sesion($request);
            if ($sesion === null) {
                return $this->acceso();
            }
            return $this->panel($request, $sesion->esAdministrador() ? 'reportes-y-consultas' : 'consultas-generales', pdf: true);
        }

        return $this->panel($request, 'reciclaje', pdf: true);
    }

    public function panel(Request $request, string $seccion = 'resumen', bool $pdf = false): Response|RedirectResponse
    {
        $sesion = $this->sesion($request);
        if ($sesion === null) {
            return $this->acceso();
        }

        $admin = $sesion->esAdministrador();
        if ($seccion === 'resumen') {
            return $this->resumen($request, $sesion);
        }
        if ($seccion === 'notificaciones') {
            return response()->view('notificaciones.index', [
                'sinContrato' => 'Ktor ofrece el historial de notificaciones a las cuentas de ciudadanos. El historial del personal aún no está disponible en Ktor.',
            ], 200, ['Cache-Control' => 'private, no-store']);
        }

        $modulos = $admin ? self::ADMIN : self::ACOPIO;
        $hub = $admin ? 'reportes-y-consultas' : 'consultas-generales';
        $opciones = $admin ? self::CONSULTAS_ADMIN : self::CONSULTAS_ACOPIO;
        $modo = null;
        if ($seccion === $hub) {
            $modo = $request->query('tipo', 'usuarios');
            abort_unless(is_string($modo) && isset($opciones[$modo]), 404);
            $seccion = $opciones[$modo][0];
            if ($seccion === null) {
                return response()->view('paneles.local', array_replace($this->panelPrivado($request, $sesion, $hub), [
                    'modo' => $modo, 'hub' => $hub, 'opciones' => array_column($opciones, 1),
                    'opcionesConsulta' => array_map(fn ($opcion) => $opcion[1], $opciones),
                    'sinContrato' => 'Esta consulta todavía no está disponible para acopio en Ktor.',
                ]), 200, ['Cache-Control' => 'private, no-store']);
            }
        }
        abort_unless(isset($modulos[$seccion]), 403);
        [$ruta, $titulo, $columnas] = $modulos[$seccion];
        $prefijo = $admin ? '/api/web/admin/' : '/api/web/acopio/';
        $filas = [];
        $materiales = [];
        $error = null;
        $estado = 200;
        $siguiente = null;
        $saldo = null;
        $miCentro = null;
        $catalogo = [];
        $centrosReporte = [];
        $aceptadosPorCentro = $admin && $modo === 'centros';
        if ($aceptadosPorCentro) {
            $ruta = 'estadisticas/materiales-centro';
            $columnas = ['idCentro' => 'Centro', 'material' => 'Material', 'unidadCatalogo' => 'Unidad'];
        }
        $referencias = ['personas' => [], 'centros' => [], 'materiales' => [], 'campanas' => [], 'incompletas' => false];
        $programas = in_array($seccion, ['talleres', 'campanas'], true);
        $buscar = $request->validate(match ($seccion) {
            'ciudadanos' => [
                'id' => ['nullable', 'integer', 'min:1', 'prohibits:nombre'],
                'nombre' => ['nullable', 'string', 'min:3', 'max:150', 'prohibits:id'],
                'despuesDeId' => ['nullable', 'integer', 'min:1'],
            ],
            'entregas' => ['antesDeId' => ['nullable', 'integer', 'min:1'],
                'estado' => ['nullable', Rule::in(['PENDIENTE', 'VALIDADO', 'RECHAZADO'])],
                'idCiudadano' => ['nullable', 'integer', 'min:1'],
                'fechaInicio' => ['nullable', 'required_with:fechaFin', 'date_format:Y-m-d'],
                'fechaFin' => ['nullable', 'required_with:fechaInicio', 'date_format:Y-m-d', 'after_or_equal:fechaInicio']],
            'reciclaje' => [
                'fechaInicio' => ['nullable', 'required_with:fechaFin', 'date_format:Y-m-d'],
                'fechaFin' => ['nullable', 'required_with:fechaInicio', 'date_format:Y-m-d', 'after_or_equal:fechaInicio'],
                'colonia' => $admin ? ['nullable', 'string', 'max:150'] : ['prohibited'],
            ],
            'centros' => $aceptadosPorCentro ? ['idCentro' => ['nullable', 'integer', 'min:1']] : [],
            'beneficios' => ['despuesDeId' => ['nullable', 'integer', 'min:1']],
            'talleres', 'campanas' => [
                'antesDeActualizacion' => ['nullable', 'required_with:antesDeId', 'date'],
                'antesDeId' => ['nullable', 'required_with:antesDeActualizacion', 'integer', 'min:1'],
            ],
            'canjes', 'movimientos' => ['idUsuario' => ['nullable', 'integer', 'min:1'],
                'antesDeFecha' => ['nullable', 'required_with:antesDeId', 'date'],
                'antesDeId' => ['nullable', 'required_with:antesDeFecha', 'integer', 'min:1']],
            default => [],
        });
        $consulta = array_filter($buscar, static fn ($valor) => $valor !== null && $valor !== '');
        if (in_array($seccion, ['entregas', 'canjes', 'movimientos', 'ciudadanos'], true)) {
            $consulta['limite'] = 25;
        }

        if ($seccion === 'entregas' && isset($consulta['fechaInicio'], $consulta['fechaFin'])) {
            $consulta['desde'] = CarbonImmutable::parse($consulta['fechaInicio'], 'America/Mexico_City')->toIso8601String();
            $consulta['hasta'] = CarbonImmutable::parse($consulta['fechaFin'], 'America/Mexico_City')->addDay()->toIso8601String();
            unset($consulta['fechaInicio'], $consulta['fechaFin']);
        }
        $estadoConsulta = match ($modo) {
            'aceptadas' => 'VALIDADO', 'pendientes' => 'PENDIENTE', 'rechazadas' => 'RECHAZADO', default => null,
        };
        if ($estadoConsulta !== null) {
            $consulta['estado'] = $estadoConsulta;
        }
        if ($seccion === 'reciclaje') {
            $consulta['dimension'] = $admin ? match ($modo) {
                'actividad' => 'CENTRO', 'reciclados' => 'MATERIAL', default => 'COLONIA',
            } : 'TOTAL';
            if (isset($consulta['colonia'])) {
                $consulta['filtroColonia'] = 'EXACTA';
            }
            if ($admin) {
                $columnas = match ($consulta['dimension']) {
                    'CENTRO' => ['idCentro' => 'Centro'],
                    'MATERIAL' => ['material' => 'Material'],
                    default => ['etiquetaColonia' => 'Colonia'],
                } + $columnas;
                $titulo = match ($consulta['dimension']) {
                    'CENTRO' => 'Estadísticas de reciclaje por centro',
                    'MATERIAL' => 'Estadísticas por material reciclado',
                    default => 'Estadísticas de reciclaje por colonia',
                };
            }
        }

        try {
            $sinBusqueda = ($seccion === 'ciudadanos' && ! $admin && empty($consulta['nombre']) && empty($consulta['id']))
                || (in_array($seccion, ['canjes', 'movimientos'], true) && empty($consulta['idUsuario']))
                || ($aceptadosPorCentro && ! isset($consulta['idCentro']));
            if ($seccion === 'mi-centro') {
                $miCentro = $this->ktor->web('GET', $prefijo.$ruta, $sesion->token);
            } elseif (! $sinBusqueda) {
                $filas = $this->ktor->web('GET', $prefijo.$ruta, $sesion->token, query: $consulta, collection: true);
            }
            if ($programas) {
                $ultimo = $filas === [] ? null : end($filas);
                $idUltimo = $seccion === 'talleres' ? ($ultimo->datos->idTaller ?? null) : ($ultimo->datos->idCampana ?? null);
                $ultimaActualizacion = $ultimo->fechaActualizacion ?? null;
                if (count($filas) === 20 && is_int($idUltimo) && $idUltimo > 0 && is_string($ultimaActualizacion)
                    && [$ultimaActualizacion, $idUltimo] !== [($consulta['antesDeActualizacion'] ?? null), (int) ($consulta['antesDeId'] ?? 0)]) {
                    $siguiente = ['antesDeActualizacion' => $ultimaActualizacion, 'antesDeId' => $idUltimo];
                }
                $filas = array_map(function (\stdClass $fila): object {
                    if (! (($fila->datos ?? null) instanceof \stdClass) || ! is_int($fila->revision ?? null)
                        || ! is_string($fila->estado ?? null)) {
                        throw new KtorException(502, 'EcoSuma devolvió una respuesta de programas incompatible.');
                    }
                    return (object) (['revision' => $fila->revision, 'estado' => $fila->estado] + get_object_vars($fila->datos));
                }, $filas);
            }
            if ($seccion === 'canjes' && ! $sinBusqueda) {
                $saldo = $this->ktor->web('GET', $prefijo.'canjes/saldo', $sesion->token,
                    query: ['idUsuario' => $consulta['idUsuario']]);
            }
            if (in_array($seccion, ['canjes', 'movimientos'], true) && ! $sinBusqueda) {
                $ultimo = $filas === [] ? null : end($filas);
                $idUltimo = $seccion === 'canjes' ? ($ultimo->id ?? null) : ($ultimo->idMovimiento ?? null);
                $fechaUltima = $seccion === 'canjes' ? ($ultimo->fechaCanje ?? null) : ($ultimo->fechaMovimiento ?? null);
                if (count($filas) === 25 && is_int($idUltimo) && $idUltimo > 0 && is_string($fechaUltima)
                    && [$fechaUltima, $idUltimo] !== [($consulta['antesDeFecha'] ?? null), (int) ($consulta['antesDeId'] ?? 0)]) {
                    $siguiente = ['idUsuario' => $consulta['idUsuario'], 'antesDeFecha' => $fechaUltima, 'antesDeId' => $idUltimo];
                }
            }
            if (in_array($seccion, ['ciudadanos', 'beneficios'], true)) {
                $ultimo = $filas === [] ? null : end($filas);
                if (count($filas) === ($seccion === 'beneficios' ? 100 : 25)
                    && is_int($ultimo->id ?? null) && $ultimo->id > (int) ($consulta['despuesDeId'] ?? 0)) {
                    $siguiente = ['despuesDeId' => $ultimo->id];
                }
            }
            if ($seccion === 'entregas') {
                $ultimo = $filas === [] ? null : end($filas);
                $siguiente = count($filas) === 25 && is_int($ultimo->id ?? null)
                    && $ultimo->id > 0 && (! isset($consulta['antesDeId']) || $ultimo->id < (int) $consulta['antesDeId'])
                    ? ['antesDeId' => $ultimo->id] : null;
                if (! $admin) {
                    if ($modo === null) {
                        $materiales = $this->ktor->web('GET', $prefijo.'mi-centro/materiales', $sesion->token, collection: true);
                    }
                }
            }
            if (! $admin && $seccion === 'centros' && $request->query('pestana') !== 'otros') {
                $miCentro = $this->ktor->web('GET', $prefijo.'mi-centro', $sesion->token);
            }
            if (! $admin && $seccion === 'materiales' && $modo === null) {
                $catalogo = $this->ktor->get('/api/materiales', collection: true);
            }
            if ($aceptadosPorCentro) {
                $centrosReporte = $this->ktor->web('GET', $prefijo.'centros-acopio', $sesion->token, collection: true);
                $referencias['centros'] = collect($centrosReporte)->pluck('nombre', 'id')->all();
            } elseif ($seccion === 'reciclaje' && ($consulta['dimension'] ?? null) === 'CENTRO') {
                $centros = $this->ktor->web('GET', $prefijo.'centros-acopio', $sesion->token, collection: true);
                $referencias['centros'] = collect($centros)->pluck('nombre', 'id')->all();
            } else {
                $referencias = app(ReferenciasPanel::class)->resolver($sesion, $filas, $seccion, isset($consulta['idUsuario']) ? (int) $consulta['idUsuario'] : null);
            }
        } catch (KtorException $fallo) {
            if ($fallo->status === 401) {
                return $this->expirar($request);
            }
            $error = $fallo->getMessage();
            $estado = $fallo->status;
        }

        if ($pdf && $error === null) {
            if (($consulta['dimension'] ?? null) === 'CENTRO') {
                $filas = array_map(static fn ($fila) => (object) (['idCentro' => $referencias['centros'][$fila->idCentro ?? 0] ?? 'Nombre no disponible'] + (array) $fila), $filas);
            }

            return app(PdfEcoSuma::class)->reporteKtor($titulo, $filas, $columnas, $buscar, $sesion->nombre, $sesion->rol->value);
        }

        $datos = $this->panelPrivado($request, $sesion, $seccion);
        $datos['modo'] = $modo;
        $datos['hub'] = $hub;
        $datos['opcionesConsulta'] = array_map(fn ($opcion) => $opcion[1], $opciones);
        if ($miCentro !== null) {
            $datos['actor']->centro = (object) $miCentro;
        }

        return response()->view('paneles.local', $datos + compact(
            'sesion', 'columnas', 'filas', 'materiales', 'buscar', 'siguiente', 'error', 'saldo', 'programas', 'miCentro',
            'catalogo', 'referencias', 'centrosReporte', 'aceptadosPorCentro',
        ), $estado, ['Cache-Control' => 'private, no-store']);
    }

    public function buscarCiudadanos(Request $request): JsonResponse
    {
        $sesion = $this->sesion($request);
        if ($sesion === null) {
            return response()->json(['error' => 'Inicia sesión para consultar ciudadanos.'], 401);
        }
        $datos = $request->validate([
            'nombre' => ['nullable', 'required_without:id', 'prohibits:id', 'string', 'min:3', 'max:150'],
            'id' => ['nullable', 'required_without:nombre', 'prohibits:nombre', 'integer', 'min:1'],
        ]);
        $rol = $sesion->esAdministrador() ? 'admin' : 'acopio';
        try {
            $filas = $this->ktor->web('GET', "/api/web/{$rol}/ciudadanos", $sesion->token,
                query: array_filter($datos) + ['limite' => 12], collection: true);
        } catch (KtorException $fallo) {
            if ($fallo->status === 401) {
                $this->expirar($request);
            }

            return response()->json(['error' => $fallo->getMessage()], $fallo->status);
        }

        $personas = [];
        foreach ($filas as $fila) {
            if (is_int($fila->id ?? null) && $fila->id > 0 && ($nombre = PresentacionPanel::persona($fila)) !== null) {
                $personas[] = ['id' => $fila->id, 'name' => $nombre];
            }
        }

        return response()->json($personas)->header('Cache-Control', 'private, no-store');
    }

    private function resumen(Request $request, SesionWeb $sesion): Response|RedirectResponse
    {
        $acopio = ! $sesion->esAdministrador();
        $fechas = $request->validate([
            'periodo' => ['nullable', Rule::in(['semana', 'mes', 'ano', 'personalizado'])],
            'desde' => ['nullable', 'required_with:hasta', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'required_with:desde', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'centro_id' => $acopio ? ['prohibited'] : ['nullable', 'integer', 'min:1'],
        ]);
        $hoy = CarbonImmutable::today('America/Mexico_City');
        $inicio = match ($fechas['periodo'] ?? null) {
            'semana' => $hoy->subDays(6),
            'mes' => $hoy->startOfMonth(),
            'ano' => $hoy->startOfMonth()->subMonths(11),
            default => null,
        };
        if ($inicio !== null) {
            $fechas['desde'] = $inicio->toDateString();
            $fechas['hasta'] = $hoy->toDateString();
        }

        $datos = $this->panelPrivado($request, $sesion, 'resumen');
        $tablero = ['indicadores' => [], 'graficas' => [], 'seriesAdicionales' => [], 'rangoTablero' => []];
        $centrosFiltro = [];
        $error = null;
        $estado = 200;
        try {
            $tablero = app(TableroWeb::class)->obtener($sesion, $fechas);
            if (! $acopio) {
                $centrosFiltro = $this->ktor->web('GET', '/api/web/admin/centros-acopio', $sesion->token, collection: true);
            }
        } catch (KtorException $fallo) {
            if ($fallo->status === 401) {
                return $this->expirar($request);
            }
            $error = $fallo->getMessage();
            $estado = $fallo->status;
        }

        return response()->view('paneles.local', $datos + $tablero + compact('centrosFiltro', 'fechas', 'error'),
            $estado, ['Cache-Control' => 'private, no-store']);
    }

    private function panelPrivado(Request $request, SesionWeb $sesion, string $seccion): array
    {
        $acopio = ! $sesion->esAdministrador();
        $modulos = $acopio ? self::ACOPIO : self::ADMIN;
        $menu = ['resumen' => 'Inicio', 'notificaciones' => 'Notificaciones',
            'consultas-generales' => 'Consultas generales', 'reportes-y-consultas' => 'Reportes y consultas']
            + array_map(static fn ($modulo) => $modulo[1], $modulos);

        $actor = PreferenciasPanel::cuenta($request, $sesion);

        return [
            'sesionOperativa' => $sesion, 'actor' => $actor, 'acopio' => $acopio, 'seccion' => $seccion,
            'titulo' => $acopio ? 'Panel de acopio' : 'Panel de administración',
            'rutaPanel' => 'ktor.panel', 'menu' => $menu, 'modo' => null,
        ];
    }

    public function registrarEntrega(Request $request): RedirectResponse
    {
        if (($sesion = $this->acopio($request)) === null) {
            return $this->acceso();
        }
        $datos = $request->validate([
            'idCiudadano' => ['required', 'integer', 'min:1'],
            'idMaterial' => ['required', 'integer', 'min:1'],
            'cantidad' => ['required', 'string', 'max:128', 'regex:/^(?:0|[1-9][0-9]*)(?:\.[0-9]+)?$/D', 'not_regex:/^0(?:\.0+)?$/D'],
        ]);
        $cuerpo = sprintf('{"idCiudadano":%d,"idMaterial":%d,"cantidad":%s}',
            $datos['idCiudadano'], $datos['idMaterial'], $datos['cantidad']);

        return $this->operar($request, $sesion, 'POST', 'entregas', 'entregas', $cuerpo, 201, 'Entrega registrada.');
    }

    public function resolverEntrega(Request $request, int $id, string $accion): RedirectResponse
    {
        if (($sesion = $this->acopio($request)) === null) {
            return $this->acceso();
        }
        abort_unless($id > 0 && in_array($accion, ['confirmar', 'rechazar'], true), 404);
        $cuerpo = $accion === 'rechazar' ? $request->validate(['motivo' => ['required', 'string', 'max:300']]) : null;

        return $this->operar($request, $sesion, 'PUT', "entregas/{$id}/{$accion}", 'entregas', $cuerpo, 200,
            $accion === 'confirmar' ? 'Entrega confirmada.' : 'Entrega rechazada.');
    }

    public function registrarCiudadano(Request $request): RedirectResponse
    {
        if (($sesion = $this->acopio($request)) === null) {
            return $this->acceso();
        }
        $datos = $request->validate([
            'nombre' => ['required', 'string'], 'apellido' => ['required', 'string'],
            'correo' => ['required', 'email', 'max:254'], 'password' => ['required', 'string'],
        ]);

        return $this->operar($request, $sesion, 'POST', 'ciudadanos', 'ciudadanos', $datos, 201, 'Ciudadano registrado.');
    }

    public function crearCentro(Request $request): RedirectResponse
    {
        $sesion = $this->sesion($request);
        if ($sesion === null) {
            return $this->acceso();
        }
        abort_unless($sesion->esAdministrador(), 403);

        return $this->operar($request, $sesion, 'POST', 'centros-acopio', 'centros',
            $this->datosCentro($request), 201, 'Centro registrado.');
    }

    public function editarMiCentro(Request $request): RedirectResponse
    {
        if (($sesion = $this->acopio($request)) === null) {
            return $this->acceso();
        }

        return $this->operar($request, $sesion, 'PUT', 'mi-centro', 'mi-centro',
            $this->datosCentro($request), 200, 'Centro actualizado.');
    }

    public function agregarMaterial(Request $request): RedirectResponse
    {
        if (($sesion = $this->acopio($request)) === null) {
            return $this->acceso();
        }
        $datos = $request->validate(['idMaterial' => ['required', 'integer', 'min:1']]);

        return $this->operar($request, $sesion, 'POST', 'mi-centro/materiales', 'materiales',
            ['idMaterial' => (int) $datos['idMaterial']], 201, 'Material asociado al centro.');
    }

    public function cambiarMaterial(Request $request, int $id): RedirectResponse
    {
        if (($sesion = $this->acopio($request)) === null) {
            return $this->acceso();
        }
        abort_unless($id > 0, 404);
        $request->validate(['activo' => ['required', 'boolean']]);

        return $this->operar($request, $sesion, 'PUT', "mi-centro/materiales/{$id}", 'materiales',
            ['activo' => $request->boolean('activo')], 204, 'Material actualizado.');
    }

    private function datosCentro(Request $request): array
    {
        if ($request->has('coordenadas')) {
            $coordenadas = $request->input('coordenadas');
            if ($coordenadas === null || $coordenadas === '') {
                $request->merge(['latitud' => null, 'longitud' => null]);
            } elseif (is_string($coordenadas) && strlen($coordenadas) <= 80
                && preg_match('/^\s*([+-]?\d+(?:\.\d+)?)\s*,\s*([+-]?\d+(?:\.\d+)?)\s*$/D', $coordenadas, $partes)) {
                $request->merge(['latitud' => $partes[1], 'longitud' => $partes[2]]);
            } else {
                throw ValidationException::withMessages(['coordenadas' => 'Escribe latitud y longitud válidas separadas por una coma.']);
            }
        }

        $datos = $request->validate([
            'nombre' => ['required', 'string'], 'direccion' => ['required', 'string'],
            'horario' => ['nullable', 'string'], 'telefono' => ['nullable', 'string'],
            'latitud' => ['nullable', 'required_with:longitud', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'required_with:latitud', 'numeric', 'between:-180,180'],
        ]);
        $datos['horario'] ??= '';
        $datos['telefono'] ??= '';
        foreach (['latitud', 'longitud'] as $campo) {
            if (isset($datos[$campo])) {
                $datos[$campo] = (float) $datos[$campo];
            }
        }

        return $datos;
    }

    private function operar(Request $request, SesionWeb $sesion, string $metodo, string $ruta, string $seccion,
        array|string|null $cuerpo, int $estado, string $mensaje): RedirectResponse
    {
        try {
            $rol = $sesion->esAdministrador() ? 'admin' : 'acopio';
            $this->ktor->web($metodo, "/api/web/{$rol}/{$ruta}", $sesion->token, $cuerpo, expected: $estado);
        } catch (KtorException $fallo) {
            if ($fallo->status === 401) {
                return $this->expirar($request);
            }

            return redirect()->route('ktor.panel', $seccion)->with('errorOperacion',
                $fallo->status >= 500
                    ? 'EcoSuma no confirmó el resultado. Consulta el registro antes de volver a enviar la operación.'
                    : $fallo->getMessage());
        }

        return redirect()->route('ktor.panel', $seccion)->with('mensaje', $mensaje);
    }

    private function sesion(Request $request): ?SesionWeb
    {
        abort_unless(config('services.ktor.operacion'), 404);

        return SesionWeb::actual($request);
    }

    private function acopio(Request $request): ?SesionWeb
    {
        $sesion = $this->sesion($request);
        abort_if($sesion?->esAdministrador() === true, 403);

        return $sesion;
    }

    private function expirar(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->acceso()->with('mensaje', 'La sesión terminó. Inicia sesión para continuar.');
    }

    private function acceso(): RedirectResponse
    {
        return redirect()->route('login')->header('Cache-Control', 'private, no-store');
    }
}
