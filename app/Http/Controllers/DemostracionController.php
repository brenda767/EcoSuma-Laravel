<?php

namespace App\Http\Controllers;

use App\Auth\IdentidadEcoSuma;
use App\Auth\RolEcoSuma;
use App\Paneles\DatosPanel;
use App\Paneles\Demo\DatosDemostracion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class DemostracionController extends Controller
{
    private const PERFILES = [
        'ciudadano' => ['id' => 101, 'nombre' => 'Alex Demo', 'rol' => 'CIUDADANO', 'centro_id' => null],
        'acopio' => ['id' => 201, 'nombre' => 'Ari Demo', 'rol' => 'ACOPIO', 'centro_id' => 11],
        'administrador' => ['id' => 401, 'nombre' => 'Noa Demo', 'rol' => 'ADMINISTRADOR', 'centro_id' => null],
    ];

    public function __construct(private readonly DatosPanel $datos) {}

    public function inicio(): View
    {
        return view('demo.inicio');
    }

    public function elegir(Request $request, string $perfil): RedirectResponse
    {
        abort_unless(isset(self::PERFILES[$perfil]), 404);
        $request->session()->regenerate(true);
        $request->session()->put('ecosuma.demo.perfil', $perfil);

        return redirect()->route('demo.panel');
    }

    public function salir(Request $request): RedirectResponse
    {
        $request->session()->forget('ecosuma.demo');
        $request->session()->regenerate(true);

        return redirect()->route('demo.inicio');
    }

    public function panel(Request $request, string $seccion = 'resumen'): View|RedirectResponse
    {
        $actor = $this->actor($request);
        if ($actor === null) {
            return redirect()->route('demo.inicio');
        }

        $menu = ['resumen' => 'Resumen'] + match ($actor->rol) {
            RolEcoSuma::Ciudadano => ['reciclajes' => 'Mis reciclajes', 'ecopuntos' => 'EcoPuntos', 'beneficios' => 'Beneficios', 'canjes' => 'Mis canjes'],
            RolEcoSuma::Acopio => ['reciclajes' => 'Entregas del centro'],
            RolEcoSuma::Administrador => ['usuarios' => 'Usuarios', 'consultas' => 'Consultas', 'reportes' => 'Reportes'],
        };
        abort_unless(isset($menu[$seccion]), 403);

        $filtros = in_array($seccion, ['reciclajes', 'consultas', 'reportes'], true)
            ? $request->validate(['q' => ['nullable', 'string', 'max:80'], 'estado' => ['nullable', Rule::in(['Pendiente', 'Validado', 'Rechazado'])]])
            : [];

        $filas = match ($seccion) {
            'usuarios' => $this->datos->usuarios($actor),
            'ecopuntos' => $this->datos->movimientos($actor),
            'beneficios' => $this->datos->beneficios($actor),
            'canjes' => $this->datos->canjes($actor),
            default => $this->filtrar($this->datos->reciclajes($actor), $filtros),
        };

        $totalKg = array_sum(array_column(array_filter($filas, fn (array $fila): bool => ($fila['estado'] ?? null) === 'Validado'), 'kilos'));
        $saldo = $actor->rol === RolEcoSuma::Ciudadano
            ? array_sum(array_column($this->datos->movimientos($actor), 'puntos'))
            : null;

        return view('demo.panel', compact('actor', 'menu', 'seccion', 'filas', 'filtros', 'totalKg', 'saldo') + [
            'centros' => DatosDemostracion::CENTROS,
            'ciudadanos' => DatosDemostracion::CIUDADANOS,
            'materiales' => array_keys(DatosDemostracion::TASAS),
        ]);
    }

    public function registrar(Request $request): RedirectResponse
    {
        $actor = $this->conRol($request, RolEcoSuma::Acopio);
        $datos = $request->validate([
            'ciudadano' => ['required', 'integer', Rule::in(array_keys(DatosDemostracion::CIUDADANOS))],
            'material' => ['required', 'string', Rule::in(array_keys(DatosDemostracion::TASAS))],
            'kilos' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,1000'],
        ], [], ['kilos' => 'peso', 'ciudadano' => 'ciudadano de demostración']);

        $this->datos->registrarEntrega($actor, (int) $datos['ciudadano'], $datos['material'], (float) $datos['kilos']);

        return redirect()->route('demo.panel', 'reciclajes')->with('demo_mensaje', 'Entrega ficticia registrada.');
    }

    public function resolver(Request $request, int $id): RedirectResponse
    {
        $actor = $this->conRol($request, RolEcoSuma::Acopio);
        $datos = $request->validate(['estado' => ['required', Rule::in(['Validado', 'Rechazado'])]]);
        $this->datos->resolverEntrega($actor, $id, $datos['estado']);

        return redirect()->route('demo.panel', 'reciclajes')->with('demo_mensaje', 'Estado de la entrega ficticia actualizado.');
    }

    public function crearPersonal(Request $request): RedirectResponse
    {
        $actor = $this->conRol($request, RolEcoSuma::Administrador);
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'correo' => ['required', 'string', 'email', 'max:120', 'regex:/\.test$/i'],
            'centro' => ['required', 'integer', Rule::in(array_keys(DatosDemostracion::CENTROS))],
        ], ['correo.regex' => 'Usa un correo ficticio con terminación .test.']);
        $this->datos->crearPersonal($actor, $datos['nombre'], $datos['correo'], (int) $datos['centro']);

        return redirect()->route('demo.panel', 'usuarios')->with('demo_mensaje', 'Personal ficticio agregado a la sesión de demostración.');
    }

    private function actor(Request $request): ?IdentidadEcoSuma
    {
        $perfil = $request->session()->get('ecosuma.demo.perfil');

        return IdentidadEcoSuma::desdeSesion(is_string($perfil) ? (self::PERFILES[$perfil] ?? null) : null);
    }

    private function conRol(Request $request, RolEcoSuma $rol): IdentidadEcoSuma
    {
        $actor = $this->actor($request);
        abort_unless($actor?->rol === $rol, 403);

        return $actor;
    }

    private function filtrar(array $filas, array $filtros): array
    {
        $texto = mb_strtolower($filtros['q'] ?? '');

        return array_values(array_filter($filas, fn (array $fila): bool =>
            (! isset($filtros['estado']) || $fila['estado'] === $filtros['estado'])
            && str_contains(mb_strtolower($fila['material'].' '.$fila['centro'].' '.$fila['id']), $texto)));
    }
}
