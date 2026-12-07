<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Ktor\Catalogo;
use App\Services\Ktor\KtorClient;
use App\Services\Ktor\KtorException;
use App\Services\Ktor\PresentacionPanel;
use App\Services\Ktor\SesionWeb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

final class FormularioKtorController extends Controller
{
    private const ADMIN = ['centros', 'talleres', 'campanas', 'beneficios', 'personal', 'materiales'];
    private const ACOPIO = ['mi-centro', 'ciudadanos'];
    private const EDITABLES = ['talleres', 'campanas', 'beneficios', 'personal'];

    public function __construct(private readonly KtorClient $ktor) {}

    public function editar(Request $request, string $tipo, ?int $id = null): Response|RedirectResponse
    {
        abort_unless(config('services.ktor.operacion'), 404);
        $sesion = SesionWeb::actual($request);
        if ($sesion === null) {
            return redirect()->route('login');
        }
        abort_unless(in_array($tipo, $sesion->esAdministrador() ? self::ADMIN : self::ACOPIO, true), 403);
        abort_if($id !== null && ($id <= 0 || ! in_array($tipo, self::EDITABLES, true)), 404);

        $modulo = $tipo === 'mi-centro' ? 'centros' : $tipo;
        $cancelar = route('ktor.panel', $modulo);
        try {
            $centros = ($tipo === 'personal' || ($tipo === 'campanas' && $id !== null)) ? collect($this->ktor->web('GET', '/api/web/admin/centros-acopio',
                $sesion->token, collection: true))->filter(fn ($c) => ($c->activo ?? null) === true)->pluck('nombre', 'id')->all() : [];
            $registro = $this->registro($sesion, $tipo, $id);
            $centrosCampana = $tipo === 'campanas' && $id !== null
                ? $this->ktor->web('GET', "/api/web/admin/campanas/{$id}/centros", $sesion->token, collection: true)
                : null;
            $puntosMapa = in_array($tipo, ['mi-centro', 'centros'], true)
                ? collect(app(Catalogo::class)->centros())->filter(fn ($centro) => $centro->latitud !== null && $centro->longitud !== null)
                    ->map(fn ($centro) => ['nombre' => $centro->nombre, 'direccion' => $centro->direccion,
                        'latitud' => $centro->latitud, 'longitud' => $centro->longitud])->values()->all()
                : null;
        } catch (KtorException $fallo) {
            if ($fallo->status === 401) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login');
            }

            return redirect($cancelar)->with('errorOperacion', $fallo->getMessage());
        }

        [$titulo, $campos, $grupos] = $this->campos($tipo, $id, $centros);
        $metodo = $id !== null || $tipo === 'mi-centro' ? 'PUT' : 'POST';
        $accion = match ($tipo) {
            'centros' => route('ktor.centros.crear'),
            'mi-centro' => route('ktor.centro.editar'),
            'ciudadanos' => route('ktor.ciudadanos.registrar'),
            'materiales' => route('ktor.materiales.crear'),
            'personal' => $id === null ? route('ktor.personal.crear') : route('ktor.personal.centro', $id),
            'beneficios' => $id === null ? route('ktor.beneficios.crear') : route('ktor.beneficios.editar', $id),
            default => $id === null ? route('ktor.programas.crear', $tipo) : route('ktor.programas.editar', [$tipo, $id]),
        };
        $ocultos = match ($tipo) {
            'talleres', 'campanas' => $id === null
                ? ['claveIdempotencia' => Str::isUuid((string) old('claveIdempotencia')) ? old('claveIdempotencia') : (string) Str::uuid()]
                : ['revisionEsperada' => $registro['revision']],
            default => [],
        };
        $opcionesBeneficio = $tipo === 'beneficios' && $id !== null ? $registro : null;
        $nombreModulo = [
            'centros' => 'centros de acopio', 'ciudadanos' => 'ciudadanos', 'personal' => 'personal de acopio',
            'beneficios' => 'beneficios', 'talleres' => 'talleres', 'campanas' => 'campañas', 'materiales' => 'materiales y EcoPuntos',
        ][$modulo];

        $registro = (object) ($registro + ['latitud' => null, 'longitud' => null]);

        return response()->view('gestion.formulario', compact('titulo', 'campos', 'grupos', 'registro', 'accion',
            'metodo', 'ocultos', 'cancelar', 'nombreModulo', 'puntosMapa', 'opcionesBeneficio', 'id', 'centrosCampana', 'centros'), 200,
            ['Cache-Control' => 'private, no-store']);
    }

    private function registro(SesionWeb $sesion, string $tipo, ?int $id): array
    {
        if ($tipo === 'mi-centro') {
            return $this->ktor->web('GET', '/api/web/acopio/mi-centro', $sesion->token);
        }
        if ($id === null) {
            return [];
        }
        if ($tipo === 'personal') {
            $lista = $this->ktor->web('GET', '/api/web/admin/personal-acopio', $sesion->token,
                query: ['id' => $id], collection: true);
            foreach ($lista as $persona) {
                if (($persona->id ?? null) === $id) {
                    return (array) $persona;
                }
            }

            throw new KtorException(404, 'El personal de acopio ya no está disponible.');
        }
        $registro = $this->ktor->web('GET', "/api/web/admin/{$tipo}/{$id}", $sesion->token);
        if ($tipo === 'beneficios') {
            return $registro;
        }

        $programa = $registro['datos'] ?? null;
        if (! ($programa instanceof \stdClass) || ! is_int($registro['revision'] ?? null) || $registro['revision'] < 1) {
            throw new KtorException(502, 'EcoSuma devolvió los datos del programa en un formato inesperado.');
        }
        $campos = (array) $programa;
        foreach (['fechaInicio', 'fechaFin'] as $campo) {
            $campos[$campo] = PresentacionPanel::fecha($campos[$campo] ?? null, 'Y-m-d\TH:i');
        }

        return ['revision' => $registro['revision']] + $campos;
    }

    private function campos(string $tipo, ?int $id, array $centros): array
    {
        if (in_array($tipo, ['centros', 'mi-centro'], true)) {
            return [$tipo === 'centros' ? 'Registrar centro de acopio' : 'Editar información del centro', [
                'nombre' => $this->campo('Nombre del centro', requerido: true), 'direccion' => $this->campo('Dirección', requerido: true),
                'horario' => $this->campo('Horario'), 'telefono' => $this->campo('Teléfono', 'tel'),
                'latitud' => $this->campo('Latitud', 'number'), 'longitud' => $this->campo('Longitud', 'number'),
            ], ['Datos del centro' => ['nombre', 'direccion', 'horario', 'telefono']]];
        }

        if (in_array($tipo, ['ciudadanos', 'personal'], true)) {
            $nombres = [
                'nombre' => $this->campo('Nombre', requerido: true), 'apellido' => $this->campo('Apellido', requerido: true),
                'correo' => $this->campo('Correo electrónico', 'email', requerido: true),
                'password' => $this->campo('Contraseña', 'password', requerido: true),
            ];
            $seleccion = ['idCentro' => $this->campo('Centro de acopio', opciones: ['' => 'Selecciona un centro'] + $centros, requerido: true)];
            $campos = $tipo === 'ciudadanos' ? $nombres : ($id === null ? $nombres + $seleccion : $seleccion);

            return [match ($tipo) {
                'ciudadanos' => 'Registrar ciudadano',
                default => $id === null ? 'Registrar personal de acopio' : 'Asignar centro de acopio',
            }, $campos, ['Datos de la cuenta' => array_keys($campos)]];
        }

        if ($tipo === 'materiales') {
            $campos = [
                'nombre' => $this->campo('Nombre del material', requerido: true),
                'descripcion' => $this->campo('Descripción', 'textarea'),
                'unidadMedida' => $this->campo('Unidad de medida', requerido: true),
                'puntosPorUnidad' => $this->campo('EcoPuntos por unidad', 'number', requerido: true),
            ];

            return ['Crear nuevo material', $campos, ['Información del material' => array_keys($campos)]];
        }

        if ($tipo === 'beneficios') {
            $campos = [
                'nombre' => $this->campo('Nombre del beneficio', requerido: true),
                'descripcion' => $this->campo('Descripción', 'textarea'),
                'puntosRequeridos' => $this->campo('EcoPuntos requeridos', 'number', requerido: true),
            ] + ($id === null
                ? ['stockInicial' => $this->campo('Existencias iniciales', 'number', requerido: true)]
                : ['motivo' => $this->campo('Motivo de la modificación', 'textarea', requerido: true)]);

            return [$id === null ? 'Crear beneficio' : 'Editar beneficio', $campos, ['Información del beneficio' => array_keys($campos)]];
        }

        $campos = [
            'titulo' => $this->campo('Título', requerido: true),
            'descripcion' => $this->campo('Descripción', 'textarea', requerido: true),
            'ubicacion' => $this->campo('Ubicación'),
            'imagenUrl' => $this->campo('URL HTTPS de imagen', 'url'),
            'fechaInicio' => $this->campo('Inicio, hora de Ciudad de México', 'datetime-local'),
            'fechaFin' => $this->campo('Término, hora de Ciudad de México', 'datetime-local'),
        ];
        $detalle = $tipo === 'talleres' ? [
            'modalidad' => $this->campo('Modalidad', opciones: ['' => 'Seleccionar', 'PRESENCIAL' => 'Presencial', 'VIRTUAL' => 'Virtual']),
            'capacidadInformativa' => $this->campo('Capacidad informativa', 'number'),
            'urlInscripcion' => $this->campo('Enlace de inscripción de Google Forms', 'url'),
        ] : [
            'objetivoAmbiental' => $this->campo('Objetivo ambiental', 'textarea', requerido: true),
            'condicionesParticipacion' => $this->campo('Condiciones de participación', 'textarea'),
        ];

        return [($id === null ? 'Crear ' : 'Editar ').($tipo === 'talleres' ? 'taller' : 'campaña'), $campos + $detalle, [
            'Información' => ['titulo', 'descripcion', 'ubicacion', 'imagenUrl'],
            'Programación' => ['fechaInicio', 'fechaFin'],
            'Participación' => array_keys($detalle),
        ]];
    }

    private function campo(string $name, string $type = 'text', ?array $opciones = null, bool $requerido = false): array
    {
        return compact('name', 'type') + ($requerido ? ['rules' => ['required']] : [])
            + ($opciones === null ? [] : ['options' => $opciones]);
    }
}
