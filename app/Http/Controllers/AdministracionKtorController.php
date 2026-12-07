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
            if ($fallo->status === 401) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('mensaje', 'La sesión terminó. Inicia sesión para continuar.');
            }
            $redirect = redirect()->route('ktor.panel', $destino)->with('errorOperacion', $fallo->status >= 500
                ? 'EcoSuma no confirmó el resultado. Consulta el registro antes de volver a enviar la operación.'
                : $fallo->getMessage());

            return $recuperable === [] ? $redirect : $redirect->withInput($recuperable);
        }

        return redirect()->route('ktor.panel', $destino)->with('mensaje', $mensaje);
    }
}
