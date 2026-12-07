<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Ktor\KtorClient;
use App\Services\Ktor\KtorException;
use App\Services\Ktor\SesionWeb;
use App\Services\PdfEcoSuma;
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

    private const ADMIN = [
        'entregas' => self::ENTREGAS,
        'reciclaje' => self::RECICLAJE,
        'centros' => self::CENTROS,
        'materiales' => ['materiales', 'Materiales', ['id' => 'ID', 'nombre' => 'Nombre', 'unidadMedida' => 'Unidad', 'puntosPorUnidad' => 'EcoPuntos']],
        'ciudadanos' => self::CIUDADANOS,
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
        return $this->panel($request, 'reciclaje', pdf: true);
    }

    public function panel(Request $request, string $seccion = 'entregas', bool $pdf = false): Response|RedirectResponse
    {
        $sesion = $this->sesion($request);
        if ($sesion === null) {
            return $this->acceso();
        }

        $admin = $sesion->esAdministrador();
        $menu = $admin ? self::ADMIN : self::ACOPIO;
        abort_unless(isset($menu[$seccion]), 403);
        [$ruta, $titulo, $columnas] = $menu[$seccion];
        $prefijo = $admin ? '/api/web/admin/' : '/api/web/acopio/';
        $filas = [];
        $materiales = [];
        $error = null;
        $estado = 200;
        $siguiente = null;
        $saldo = null;
        $miCentro = null;
        $programas = in_array($seccion, ['talleres', 'campanas'], true);
        $buscar = $request->validate(match ($seccion) {
            'ciudadanos' => [
                'id' => ['nullable', 'integer', 'min:1', 'prohibits:nombre'],
                'nombre' => ['nullable', 'string', 'min:3', 'max:150', 'prohibits:id'],
            ],
            'entregas' => ['antesDeId' => ['nullable', 'integer', 'min:1']],
            'reciclaje' => [
                'fechaInicio' => ['nullable', 'required_with:fechaFin', 'date_format:Y-m-d'],
                'fechaFin' => ['nullable', 'required_with:fechaInicio', 'date_format:Y-m-d', 'after_or_equal:fechaInicio'],
            ],
            'canjes' => ['idUsuario' => ['nullable', 'integer', 'min:1'],
                'antesDeFecha' => ['nullable', 'required_with:antesDeId', 'date'],
                'antesDeId' => ['nullable', 'required_with:antesDeFecha', 'integer', 'min:1']],
            default => [],
        });
        $consulta = array_filter($buscar, static fn ($valor) => $valor !== null && $valor !== '');
        if (in_array($seccion, ['entregas', 'canjes'], true)) {
            $consulta['limite'] = 25;
        }

        if ($seccion === 'reciclaje') {
            $consulta['dimension'] = $admin ? 'COLONIA' : 'TOTAL';
            if ($admin) {
                $columnas = ['etiquetaColonia' => 'Colonia'] + $columnas;
                $titulo = 'Estadísticas de reciclaje por colonia';
            }
        }

        try {
            $sinBusqueda = ($seccion === 'ciudadanos' && ! $admin && empty($consulta['nombre']) && empty($consulta['id']))
                || ($seccion === 'canjes' && empty($consulta['idUsuario']));
            if ($seccion === 'mi-centro') {
                $miCentro = $this->ktor->web('GET', $prefijo.$ruta, $sesion->token);
            } elseif (! $sinBusqueda) {
                $filas = $this->ktor->web('GET', $prefijo.$ruta, $sesion->token, query: $consulta, collection: true);
            }
            if ($programas) {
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
                $ultimo = $filas === [] ? null : end($filas);
                if (count($filas) === 25 && is_int($ultimo->id ?? null) && $ultimo->id > 0
                    && is_string($ultimo->fechaCanje ?? null)
                    && [($consulta['antesDeFecha'] ?? null), (int) ($consulta['antesDeId'] ?? 0)] !== [$ultimo->fechaCanje, $ultimo->id]) {
                    $siguiente = ['idUsuario' => $consulta['idUsuario'], 'antesDeFecha' => $ultimo->fechaCanje, 'antesDeId' => $ultimo->id];
                }
            }
            if ($seccion === 'entregas') {
                $ultimo = $filas === [] ? null : end($filas);
                $siguiente = count($filas) === 25 && is_int($ultimo->id ?? null)
                    && $ultimo->id > 0 && (! isset($consulta['antesDeId']) || $ultimo->id < (int) $consulta['antesDeId'])
                    ? ['antesDeId' => $ultimo->id] : null;
                if (! $admin) {
                    $materiales = $this->ktor->web('GET', $prefijo.'mi-centro/materiales', $sesion->token, collection: true);
                }
            }
        } catch (KtorException $fallo) {
            if ($fallo->status === 401) {
                return $this->expirar($request);
            }
            $error = $fallo->getMessage();
            $estado = $fallo->status;
        }

        if ($pdf && $error === null) {
            return app(PdfEcoSuma::class)->reporteKtor($titulo, $filas, $columnas, $buscar);
        }

        return response()->view('paneles.ktor', compact(
            'sesion', 'seccion', 'menu', 'titulo', 'columnas', 'filas', 'materiales', 'buscar', 'siguiente', 'error', 'saldo', 'programas', 'miCentro',
        ), $estado, ['Cache-Control' => 'private, no-store']);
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
