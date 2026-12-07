<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Ktor\KtorClient;
use App\Services\Ktor\KtorException;
use App\Services\Ktor\SesionWeb;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AdministracionKtorController extends Controller
{
    public function __construct(private readonly KtorClient $ktor) {}

    public function crearMaterial(Request $request): RedirectResponse
    {
        if (($sesion = $this->administrador($request)) === null) {
            return redirect()->route('login');
        }
        $datos = $request->validate([
            'nombre' => ['required', 'string'], 'descripcion' => ['nullable', 'string'],
            'unidadMedida' => ['required', 'string'],
            'puntosPorUnidad' => ['required', 'string', 'max:128', 'regex:/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2}0*)?$/D'],
        ]);
        $cuerpo = sprintf('{"nombre":%s,"descripcion":%s,"unidadMedida":%s,"puntosPorUnidad":%s}',
            json_encode($datos['nombre'], JSON_THROW_ON_ERROR), json_encode($datos['descripcion'] ?? null, JSON_THROW_ON_ERROR),
            json_encode($datos['unidadMedida'], JSON_THROW_ON_ERROR), $datos['puntosPorUnidad']);

        return $this->enviar($request, $sesion, 'materiales', 'POST', 'materiales', $cuerpo, 201, 'Material registrado.');
    }

    public function crearBeneficio(Request $request): RedirectResponse
    {
        $sesion = $this->administrador($request);
        if ($sesion === null) {
            return redirect()->route('login');
        }
        $datos = $request->validate([
            'nombre' => ['required', 'string'], 'descripcion' => ['nullable', 'string'],
            'puntosRequeridos' => ['required', 'string', 'max:128', 'regex:/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2}0*)?$/D', 'not_regex:/^0(?:\.0+)?$/D'],
            'stockInicial' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);
        $cuerpo = sprintf('{"nombre":%s,"descripcion":%s,"puntosRequeridos":%s,"stockInicial":%d}',
            json_encode($datos['nombre'], JSON_THROW_ON_ERROR), json_encode($datos['descripcion'] ?? null, JSON_THROW_ON_ERROR),
            $datos['puntosRequeridos'], $datos['stockInicial']);

        return $this->enviar($request, $sesion, 'beneficios', 'POST', 'beneficios', $cuerpo, 201, 'Beneficio creado.');
    }

    public function editarBeneficio(Request $request, int $id): RedirectResponse
    {
        if (($sesion = $this->administrador($request)) === null) {
            return redirect()->route('login');
        }
        abort_unless($id > 0, 404);
        $datos = $request->validate([
            'nombre' => ['required', 'string'], 'descripcion' => ['nullable', 'string'],
            'puntosRequeridos' => ['required', 'string', 'max:128', 'regex:/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2}0*)?$/D', 'not_regex:/^0(?:\.0+)?$/D'],
            'motivo' => ['required', 'string'],
        ]);
        $cuerpo = sprintf('{"nombre":%s,"descripcion":%s,"puntosRequeridos":%s,"motivo":%s}',
            json_encode($datos['nombre'], JSON_THROW_ON_ERROR), json_encode($datos['descripcion'] ?? null, JSON_THROW_ON_ERROR),
            $datos['puntosRequeridos'], json_encode($datos['motivo'], JSON_THROW_ON_ERROR));

        return $this->enviar($request, $sesion, 'beneficios', 'PUT', "beneficios/{$id}", $cuerpo, 200, 'Beneficio actualizado.');
    }

    public function estadoBeneficio(Request $request, int $id, string $accion): RedirectResponse
    {
        if (($sesion = $this->administrador($request)) === null) {
            return redirect()->route('login');
        }
        abort_unless($id > 0 && in_array($accion, ['stock', 'desactivar', 'reactivar'], true), 404);
        $cuerpo = $request->validate(['motivo' => ['required', 'string']]);
        if ($accion === 'stock') {
            $datos = $request->validate(['variacion' => ['required', 'integer', 'not_in:0', 'between:-2147483648,2147483647']]);
            $cuerpo['variacion'] = (int) $datos['variacion'];
        }

        return $this->enviar($request, $sesion, 'beneficios', 'PUT', "beneficios/{$id}/{$accion}", $cuerpo, 200, 'Beneficio actualizado.');
    }

    public function crearPersonal(Request $request): RedirectResponse
    {
        if (($sesion = $this->administrador($request)) === null) {
            return redirect()->route('login');
        }
        $datos = $request->validate([
            'nombre' => ['required', 'string'], 'apellido' => ['required', 'string'],
            'correo' => ['required', 'email', 'max:254'], 'password' => ['required', 'string'],
            'idCentro' => ['required', 'integer', 'min:1'],
        ]);
        $datos['idCentro'] = (int) $datos['idCentro'];

        return $this->enviar($request, $sesion, 'personal', 'POST', 'personal-acopio', $datos, 201, 'Personal de acopio registrado.');
    }

    public function asignarCentro(Request $request, int $id): RedirectResponse
    {
        if (($sesion = $this->administrador($request)) === null) {
            return redirect()->route('login');
        }
        abort_unless($id > 0, 404);
        $datos = $request->validate(['idCentro' => ['required', 'integer', 'min:1']]);

        return $this->enviar($request, $sesion, 'personal', 'PUT', "personal-acopio/{$id}/centro",
            ['idCentro' => (int) $datos['idCentro']], 200, 'Centro actualizado.');
    }

    public function editarPrograma(Request $request, string $tipo, int $id): RedirectResponse
    {
        if (($sesion = $this->administrador($request)) === null) {
            return redirect()->route('login');
        }
        abort_unless($id > 0, 404);
        $datos = $this->datosPrograma($request, $tipo);
        $revision = (int) $request->validate(['revisionEsperada' => ['required', 'integer', 'min:1']])['revisionEsperada'];

        if ($tipo === 'campanas') {
            try {
                $actual = $this->ktor->web('GET', "/api/web/admin/campanas/{$id}", $sesion->token);
                if (($actual['revision'] ?? null) !== $revision || ! is_bool($actual['datos']->admiteDonaciones ?? null)) {
                    return redirect()->route('ktor.panel', $tipo)->with('errorOperacion', 'La campaña cambió. Revisa su versión actual antes de guardar.');
                }
                $datos['admiteDonaciones'] = $actual['datos']->admiteDonaciones;
            } catch (KtorException $fallo) {
                return $this->fallo($request, $fallo, ['seccion' => $tipo]);
            }
        }

        return $this->enviar($request, $sesion, $tipo, 'PUT', "{$tipo}/{$id}",
            ['revisionEsperada' => $revision, 'datos' => $datos], 200, 'Programa actualizado.');
    }

    public function centroCampana(Request $request, int $id, string $accion): RedirectResponse
    {
        if (($sesion = $this->administrador($request)) === null) {
            return redirect()->route('login');
        }
        abort_unless($id > 0 && in_array($accion, ['asignar', 'desactivar'], true), 404);
        $datos = $request->validate([
            'idCentro' => ['required', 'integer', 'min:1'],
            'revisionEsperada' => ['required', 'integer', 'min:1'],
        ]);
        $centro = (int) $datos['idCentro'];

        return $this->enviar($request, $sesion, 'campanas', 'PUT', "campanas/{$id}/centros/{$centro}/{$accion}",
            ['revisionEsperada' => (int) $datos['revisionEsperada']], 200, 'Centros de la campaña actualizados.');
    }

    public function resolverCanje(Request $request, int $id, string $accion): RedirectResponse
    {
        $sesion = $this->administrador($request);
        if ($sesion === null) {
            return redirect()->route('login');
        }
        abort_unless($id > 0 && in_array($accion, ['confirmar', 'cancelar'], true), 404);
        $datos = $request->validate([
            'idUsuario' => ['required', 'integer', 'min:1'],
        ]);
        if ($accion === 'cancelar') {
            $datos += $request->validate(['motivo' => ['required', 'string']]);
        }
        $cuerpo = $accion === 'cancelar' ? ['motivo' => $datos['motivo']] : null;

        return $this->enviar($request, $sesion, 'canjes', 'PUT', "canjes/{$id}/{$accion}", $cuerpo, 200,
            $accion === 'cancelar' ? 'Canje cancelado.' : 'Canje confirmado.', ['idUsuario' => $datos['idUsuario']]);
    }

    public function crearPrograma(Request $request, string $tipo): RedirectResponse
    {
        $sesion = $this->administrador($request);
        if ($sesion === null) {
            return redirect()->route('login');
        }
        $datos = $this->datosPrograma($request, $tipo);
        $clave = $request->validate(['claveIdempotencia' => ['required', 'uuid']])['claveIdempotencia'];
        $cuerpo = ['claveIdempotencia' => $clave, 'datos' => $datos];

        return $this->enviar($request, $sesion, $tipo, 'POST', $tipo, $cuerpo, [200, 201], 'Borrador guardado.',
            recuperable: $request->only([...array_keys($datos), 'claveIdempotencia']));
    }

    public function actualizarPrograma(Request $request, string $tipo, int $id, string $accion): RedirectResponse
    {
        $sesion = $this->administrador($request);
        if ($sesion === null) {
            return redirect()->route('login');
        }
        abort_unless($id > 0 && in_array($tipo, ['talleres', 'campanas'], true) && in_array($accion, ['publicar', 'cancelar'], true), 404);
        $cuerpo = ['revisionEsperada' => (int) $request->validate([
            'revisionEsperada' => ['required', 'integer', 'min:1'],
        ])['revisionEsperada']];
        if ($accion === 'cancelar') {
            $cuerpo['motivo'] = $request->validate(['motivo' => ['required', 'string']])['motivo'];
        }

        return $this->enviar($request, $sesion, $tipo, 'PUT', "{$tipo}/{$id}/{$accion}", $cuerpo, 200,
            $accion === 'publicar' ? 'Programa publicado.' : 'Programa cancelado.');
    }

    private function datosPrograma(Request $request, string $tipo): array
    {
        abort_unless(in_array($tipo, ['talleres', 'campanas'], true), 404);
        $reglas = [
            'titulo' => ['required', 'string', 'max:150'], 'descripcion' => ['required', 'string'],
            'ubicacion' => ['nullable', 'string', 'max:300'], 'imagenUrl' => ['nullable', 'url:https'],
            'fechaInicio' => ['nullable', 'date_format:Y-m-d\TH:i'], 'fechaFin' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ];
        $reglas += $tipo === 'talleres' ? [
            'modalidad' => ['nullable', Rule::in(['PRESENCIAL', 'VIRTUAL'])],
            'capacidadInformativa' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
            'urlInscripcion' => ['nullable', 'regex:~^https://(?:forms[.]gle/[^\s\p{Cc}/]+|docs[.]google[.]com/forms/[^\s\p{Cc}]+)$~iuD'],
        ] : [
            'objetivoAmbiental' => ['required', 'string'], 'condicionesParticipacion' => ['nullable', 'string'],
        ];

        $datos = $request->validate($reglas);
        foreach (['fechaInicio', 'fechaFin'] as $campo) {
            if (isset($datos[$campo])) {
                $datos[$campo] = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $datos[$campo], 'America/Mexico_City')->toIso8601String();
            }
        }
        if (isset($datos['capacidadInformativa'])) {
            $datos['capacidadInformativa'] = (int) $datos['capacidadInformativa'];
        }

        return $datos;
    }

    private function administrador(Request $request): ?SesionWeb
    {
        abort_unless(config('services.ktor.operacion'), 404);
        $sesion = SesionWeb::actual($request);
        abort_if($sesion !== null && ! $sesion->esAdministrador(), 403);

        return $sesion;
    }

    private function enviar(Request $request, SesionWeb $sesion, string $seccion, string $metodo, string $ruta,
        array|string|null $cuerpo, int|array $esperado, string $mensaje, array $consulta = [], array $recuperable = []): RedirectResponse
    {
        $destino = ['seccion' => $seccion] + $consulta;
        try {
            $respuesta = $this->ktor->web($metodo, "/api/web/admin/{$ruta}", $sesion->token, $cuerpo, expected: $esperado);
            if (in_array($seccion, ['talleres', 'campanas'], true)
                && (! (($respuesta['programa'] ?? null) instanceof \stdClass) || ! is_bool($respuesta['aplicado'] ?? null))) {
                throw new KtorException(502, 'EcoSuma no confirmó el programa.');
            }
        } catch (KtorException $fallo) {
            $redirect = $this->fallo($request, $fallo, $destino);
            if ($fallo->status === 401) {
                return $redirect;
            }

            return $recuperable === [] ? $redirect : $redirect->withInput($recuperable);
        }

        return redirect()->route('ktor.panel', $destino)->with('mensaje', $mensaje);
    }

    private function fallo(Request $request, KtorException $fallo, array $destino): RedirectResponse
    {
        if ($fallo->status === 401) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('mensaje', 'La sesión terminó. Inicia sesión para continuar.');
        }

        return redirect()->route('ktor.panel', $destino)->with('errorOperacion', $fallo->status >= 500
            ? 'EcoSuma no confirmó el resultado. Consulta el registro antes de volver a enviar la operación.'
            : $fallo->getMessage());
    }
}
