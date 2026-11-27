<?php

namespace App\Http\Controllers;

use App\Auth\RolEcoSuma;
use App\Models\Beneficio;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\Reciclaje;
use App\Models\User;
use App\Services\OperacionesEcoSuma;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PanelController extends Controller
{
    public function __construct(private readonly OperacionesEcoSuma $operaciones) {}

    public function mostrar(Request $request, string $seccion = 'resumen'): View
    {
        $actor = $request->user();
        [$titulo, $menu] = match ($actor->rol) {
            RolEcoSuma::Ciudadano => ['Panel ciudadano', ['reciclajes' => 'Mis reciclajes', 'ecopuntos' => 'EcoPuntos', 'beneficios' => 'Beneficios', 'canjes' => 'Mis canjes']],
            RolEcoSuma::Acopio => ['Panel de acopio', ['reciclajes' => 'Entregas del centro']],
            RolEcoSuma::Administrador => ['Panel de administración', ['usuarios' => 'Usuarios', 'consultas' => 'Consultas', 'reportes' => 'Reportes']],
        };
        $menu = ['resumen' => 'Resumen'] + $menu;
        abort_unless(isset($menu[$seccion]), 404);

        $reciclajes = match ($actor->rol) {
            RolEcoSuma::Ciudadano => Reciclaje::query()->where('usuario_id', $actor->id),
            RolEcoSuma::Acopio => Reciclaje::query()->where('centro_id', $actor->centro_id),
            RolEcoSuma::Administrador => Reciclaje::query(),
        };
        $filtros = [];
        if (in_array($seccion, ['reciclajes', 'consultas', 'reportes'], true)) {
            $filtros = $request->validate([
                'q' => ['nullable', 'string', 'max:80'],
                'estado' => ['nullable', Rule::in(['Pendiente', 'Validado', 'Rechazado'])],
            ]);
            if (isset($filtros['estado'])) {
                $reciclajes->where('estado', $filtros['estado']);
            }
            if (isset($filtros['q'])) {
                $texto = '%'.$filtros['q'].'%';
                $reciclajes->where(fn ($q) => $q->whereHas('material', fn ($m) => $m->where('nombre', 'like', $texto))
                    ->orWhereHas('centro', fn ($c) => $c->where('nombre', 'like', $texto)));
            }
        }

        $saldo = $actor->rol === RolEcoSuma::Ciudadano ? (int) $actor->movimientos()->sum('puntos') : null;
        $resumen = in_array($seccion, ['resumen', 'reportes'], true) ? [
            'entregas' => (clone $reciclajes)->count(),
            'kilos' => (clone $reciclajes)->where('estado', 'Validado')->sum('gramos') / 1000,
            'pendientes' => (clone $reciclajes)->where('estado', 'Pendiente')->count(),
        ] : [];
        $filas = match ($seccion) {
            'ecopuntos' => $actor->movimientos()->with(['reciclaje.material', 'canje.beneficio'])->latest('id')->paginate(12),
            'canjes' => $actor->canjes()->with('beneficio')->latest('id')->paginate(12),
            'beneficios' => Beneficio::query()->where('activo', true)->orderBy('nombre')->paginate(12),
            'usuarios' => User::query()->with('centro')->orderBy('name')->paginate(12),
            'reportes' => $reciclajes->selectRaw('centro_id, COUNT(*) as total, SUM(CASE WHEN estado = ? THEN gramos ELSE 0 END) AS total_gramos', ['Validado'])
                ->groupBy('centro_id')->with('centro')->orderByDesc('total_gramos')->get(),
            default => $reciclajes->with(['centro', 'material', 'ciudadano'])->latest('id')->paginate(12)->withQueryString(),
        };

        return view('paneles.local', compact('actor', 'titulo', 'menu', 'seccion', 'filas', 'filtros', 'saldo', 'resumen') + [
            'rutaPanel' => 'panel.'.strtolower($actor->rol->value),
            'materiales' => $seccion === 'reciclajes' && $actor->rol === RolEcoSuma::Acopio
                ? Material::query()->where('activo', true)->orderBy('nombre')->get() : [],
            'centros' => $seccion === 'usuarios' ? CentroAcopio::query()->where('activo', true)->orderBy('nombre')->get() : [],
        ]);
    }

    public function registrarEntrega(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'correo' => ['required', 'email', 'max:254'],
            'material' => ['required', 'integer', 'min:1'],
            'kilos' => ['required', 'numeric', 'decimal:0,3', 'between:0.001,1000'],
            'solicitud' => ['required', 'uuid'],
        ]);
        $this->operaciones->registrar($request->user(), mb_strtolower($datos['correo']), (int) $datos['material'],
            (int) round((float) $datos['kilos'] * 1000), $datos['solicitud']);

        return redirect()->route('panel.acopio', 'reciclajes')->with('mensaje', 'Entrega registrada y pendiente de validación.');
    }

    public function resolverEntrega(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['estado' => ['required', Rule::in(['Validado', 'Rechazado'])]]);
        $this->operaciones->resolver($request->user(), $id, $datos['estado']);

        return redirect()->route('panel.acopio', 'reciclajes')->with('mensaje', 'Entrega procesada correctamente.');
    }

    public function canjear(Request $request): RedirectResponse
    {
        $datos = $request->validate(['beneficio' => ['required', 'integer', 'min:1'], 'solicitud' => ['required', 'uuid']]);
        $this->operaciones->canjear($request->user(), (int) $datos['beneficio'], $datos['solicitud']);

        return redirect()->route('panel.ciudadano', 'canjes')->with('mensaje', 'Canje registrado. El saldo y la disponibilidad se actualizaron.');
    }

    public function crearPersonal(Request $request): RedirectResponse
    {
        $request->merge(['email' => is_string($request->input('email')) ? mb_strtolower($request->input('email')) : null]);
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'centro_id' => ['required', 'integer', Rule::exists('centros_acopio', 'id')->where('activo', true)],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed', function ($campo, $valor, $fallo) {
                if (is_string($valor) && strlen($valor) > 72) {
                    $fallo('La contraseña excede el tamaño permitido.');
                }
            }],
        ]);
        try {
            $personal = new User($datos);
            $personal->forceFill(['rol' => RolEcoSuma::Acopio, 'centro_id' => $datos['centro_id']])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Este correo ya está registrado.']);
        }

        return redirect()->route('panel.administrador', 'usuarios')->with('mensaje', 'Cuenta de acopio creada.');
    }
}
