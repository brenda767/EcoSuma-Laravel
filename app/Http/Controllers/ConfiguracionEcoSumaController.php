<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CorreoDeCuenta;
use App\Services\Ktor\PreferenciasPanel;
use App\Services\Ktor\SesionWeb;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ConfiguracionEcoSumaController extends Controller
{
    public const OPCIONES = [
        'tema' => ['claro'=>'Claro','oscuro'=>'Oscuro','auto'=>'Automático'],
        'letra' => ['normal'=>'Predeterminada','pequena'=>'Pequeña','grande'=>'Grande','extra'=>'Extra grande'],
        'acento' => ['natural'=>'Verde natural','bosque'=>'Verde bosque','azul'=>'Azul suave','lavanda'=>'Lavanda','terracota'=>'Terracota'],
        'densidad' => ['normal'=>'Normal','compacta'=>'Compacta','amplia'=>'Amplia'],
        'lateral' => ['expandido'=>'Expandido','contraido'=>'Contraído'],
        'contraste' => ['normal'=>'Normal','alto'=>'Elevado'],
        'enfoque' => ['normal'=>'Predeterminado','reforzado'=>'Reforzado'],
        'movimiento' => ['normal'=>'Activado','reducido'=>'Reducido','no'=>'Desactivado'],
        'sonido' => ['no'=>'Silencioso','si'=>'Con sonido'],
        'avisos' => ['todos'=>'Todos','operativos'=>'Solo destacados operativos'],
        'reacciones' => ['si'=>'Activadas','no'=>'Desactivadas'],
        'presentacion' => ['normal'=>'Normal','compacta'=>'Compacta'],
    ];

    public function editar(Request $request, string $pestana = 'cuenta')
    {
        if ($request->routeIs('ktor.configuracion.*')) {
            $sesion = $this->sesionKtor($request);
            if ($sesion === null) {
                return redirect()->route('login');
            }

            return response()->view('perfil.configuracion', [
                'pestana' => $pestana, 'cuenta' => PreferenciasPanel::cuenta($request, $sesion), 'opciones' => self::OPCIONES,
                'sesionKtor' => $sesion,
            ], 200, ['Cache-Control' => 'private, no-store']);
        }

        return view('perfil.configuracion', ['pestana'=>$pestana, 'cuenta'=>$request->user(), 'opciones'=>self::OPCIONES]);
    }

    public function guardarKtor(Request $request, string $pestana)
    {
        $sesion = $this->sesionKtor($request);
        if ($sesion === null) {
            return redirect()->route('login');
        }
        $claves = match ($pestana) {
            'apariencia' => ['tema', 'letra', 'acento', 'densidad', 'lateral'],
            'accesibilidad' => ['contraste', 'movimiento', 'letra', 'enfoque'],
            'notificaciones' => ['sonido', 'avisos', 'reacciones', 'presentacion'],
        };
        $permitidas = array_intersect_key(self::OPCIONES, array_flip($claves));
        $reglas = array_map(fn ($valores) => ['sometimes', Rule::in(array_keys($valores))], $permitidas);
        $datos = $request->validate($reglas + ['restablecer' => ['sometimes', 'boolean']]);
        $valores = PreferenciasPanel::leer($request, $sesion);
        $valores['apariencia'] = ($datos['restablecer'] ?? false)
            ? array_diff_key($valores['apariencia'], $permitidas)
            : array_intersect_key($datos, $permitidas) + $valores['apariencia'];
        PreferenciasPanel::guardar($request, $sesion, $valores);

        return redirect()->route('ktor.configuracion.editar', $pestana)->with('mensaje', 'Tus cambios se guardaron correctamente.');
    }

    private function sesionKtor(Request $request): ?SesionWeb
    {
        abort_unless(config('services.ktor.operacion'), 404);

        return SesionWeb::actual($request);
    }

    public function guardar(Request $request, string $pestana, CorreoDeCuenta $correo)
    {
        $usuario = $request->user();
        if ($pestana === 'cuenta') {
            if (is_string($request->input('email'))) {
                $request->merge(['email'=>mb_strtolower($request->input('email'))]);
            }
            $datos = $request->validate(['name'=>['required','string','max:100'],
                'email'=>['required','email','max:254',Rule::unique('users')->ignore($usuario->id)]]);
            $datos['email'] = mb_strtolower($datos['email']);
            [$cuenta, $anterior] = DB::transaction(function () use ($usuario, $datos): array {
                $cuenta = User::query()->lockForUpdate()->findOrFail($usuario->id);
                $anterior = $cuenta->email;
                if ($datos['email'] !== $anterior) {
                    Password::deleteToken($cuenta);
                    $datos['email_verified_at'] = null;
                }
                $cuenta->forceFill($datos)->save();

                return [$cuenta, $anterior];
            });
            if ($cuenta->wasChanged('email')) {
                $correo->correoCambiado($cuenta, $anterior);
            }
        } elseif ($pestana === 'seguridad') {
            $datos = $request->validate(['current_password'=>['required','current_password'], 'password'=>['required','string','min:12','max:72','confirmed','different:current_password',
                function ($campo, $valor, $fallo): void { if (strlen($valor) > 72) $fallo('Usa una contraseña de hasta 72 bytes.'); }]]);
            $cuenta = DB::transaction(function () use ($usuario, $datos): User {
                $cuenta = User::query()->lockForUpdate()->findOrFail($usuario->id);
                if (strlen($datos['current_password']) > 72 || ! Hash::check($datos['current_password'], $cuenta->password)) {
                    throw ValidationException::withMessages(['current_password' => 'La contraseña actual no es válida.']);
                }
                $cuenta->forceFill(['password' => $datos['password'], 'remember_token' => Str::random(60)])->save();
                Password::deleteToken($cuenta);

                return $cuenta;
            });
            $request->session()->regenerate();
            $correo->claveCambiada($cuenta);
        } else {
            $claves = match ($pestana) {
                'apariencia'=>['tema','letra','acento','densidad','lateral'],
                'accesibilidad'=>['contraste','movimiento','letra','enfoque'],
                'notificaciones'=>['sonido','avisos','reacciones','presentacion'],
            };
            $permitidas = array_intersect_key(self::OPCIONES, array_flip($claves));
            $reglas = array_map(fn ($valores) => ['sometimes',Rule::in(array_keys($valores))], $permitidas);
            $datos = $request->validate($reglas + ['restablecer'=>['sometimes','boolean']]);
            $previas = $usuario->preferencias ?? [];
            $preferencias = ($datos['restablecer'] ?? false)
                ? array_diff_key($previas, $permitidas)
                : array_intersect_key($datos, $permitidas) + $previas;
            $usuario->forceFill(['preferencias'=>$preferencias ?: null])->save();
        }

        return redirect()->route('configuracion.editar', $pestana)->with('mensaje', 'Tus cambios se guardaron correctamente.');
    }
}
