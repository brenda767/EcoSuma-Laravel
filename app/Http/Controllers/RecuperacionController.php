<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CorreoDeCuenta;
use App\Services\InvitacionesAcopio;
use App\Services\TrazaCorreoCuenta;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class RecuperacionController extends Controller
{
    public function solicitar(Request $request, RecuperacionKtorController $ktor)
    {
        if (config('services.ktor.operacion')) {
            return $ktor->mostrar($request);
        }

        return response()->view('acceso.recuperar', ['token' => null], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function enviar(Request $request, CorreoDeCuenta $correo, RecuperacionKtorController $ktor)
    {
        if (config('services.ktor.operacion')) {
            return $ktor->enviar($request);
        }

        $traza = new TrazaCorreoCuenta('recuperacion');
        $traza->registrar('solicitud_recibida');
        $datos = $request->validate(['email' => ['required', 'email', 'max:254']]);
        if (config('mail.default') !== 'log' || app()->environment('testing')) {
            $datos = $this->personal($datos);
            $resultado = Cache::lock(InvitacionesAcopio::llave($datos['email']), 60)->get(function () use ($datos, $correo, $traza) {
                $broker = Password::broker();
                $usuario = $broker->getUser($datos);
                if (! $usuario) {
                    $registro = User::query()->where('email', $datos['email'])->first();
                    $traza->registrar('cuenta_no_elegible', [
                        'motivo' => match (true) {
                            $registro === null => 'sin_coincidencia',
                            ! $registro->activo => 'inactiva',
                            $registro->rol->value === 'ACOPIO' => 'centro_no_activo',
                            default => 'rol_no_permitido',
                        },
                    ]);
                    return Password::INVALID_USER;
                }
                $traza->registrar('cuenta_elegible', ['rol' => $usuario->rol->value, 'activacion_pendiente' => $usuario->password_pending]);
                return $broker->sendResetLink($datos, function (User $usuario, #[\SensitiveParameter] string $token) use ($correo, $traza): void {
                    $traza->registrar('token_generado');
                    if ($usuario->password_pending) {
                        InvitacionesAcopio::registrarEnvio($usuario, $correo->bienvenida($usuario, $usuario->centro->nombre, $token, $traza));
                    } else {
                        $correo->recuperar($usuario, $token, $traza);
                    }
                });
            });
            if ($resultado === Password::RESET_THROTTLED || $resultado === false) {
                $traza->registrar($resultado === false ? 'solicitud_en_curso' : 'limite_broker');
            }
        } else {
            $traza->registrar('transporte_omitido');
        }

        return back()->with('mensaje', 'Si el correo corresponde a una cuenta de personal activa, recibirás un enlace temporal.');
    }

    public function formulario(Request $request, #[\SensitiveParameter] string $token)
    {
        abort_if(config('services.ktor.operacion'), 404);

        $headers = ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer'];
        $email = $request->query('email');
        $broker = Password::broker();
        $usuario = is_string($email) && strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL)
            ? $broker->getUser($this->personal(['email' => $email])) : null;
        if (! $usuario || strlen($token) > 255 || ! $broker->tokenExists($usuario, $token)) {
            return response()->view('acceso.enlace-invalido', [], 410, $headers);
        }

        return response()->view('acceso.recuperar', [
            'token' => $token, 'email' => $usuario->email,
            'encargado' => $usuario->password_pending ? $usuario->name : null,
            'centro' => $usuario->password_pending ? $usuario->centro?->nombre : null,
        ], 200, $headers);
    }

    public function actualizar(Request $request, CorreoDeCuenta $correo)
    {
        abort_if(config('services.ktor.operacion'), 404);

        $datos = $request->validate([
            'token' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
        ]);
        if (strlen($datos['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'La contraseña excede el tamaño permitido.']);
        }
        $datos = $this->personal($datos);
        $cuenta = null;
        try {
            $resultado = Cache::lock(InvitacionesAcopio::llave($datos['email']), 60)->block(5, function () use ($datos, &$cuenta) {
                return DB::transaction(function () use ($datos, &$cuenta) {
                    return Password::reset($datos, function (User $usuario, string $clave) use (&$cuenta): void {
                        $usuario->forceFill([
                            'password' => $clave, 'remember_token' => Str::random(60), 'password_pending' => false,
                        ])->save();
                        $cuenta = $usuario;
                    });
                });
            });
        } catch (LockTimeoutException) {
            $resultado = Password::INVALID_TOKEN;
        }
        if ($resultado !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'El enlace no es válido, ya fue utilizado o expiró. Solicita otro.']);
        }

        event(new PasswordReset($cuenta));
        $correo->claveCambiada($cuenta);

        $otraSesion = $request->user() && $request->user()->isNot($cuenta);
        return redirect()->route($otraSesion ? 'password.request' : 'login')
            ->with('mensaje', 'Contraseña actualizada. Ya puedes iniciar sesión.');
    }

    private function personal(array $datos): array
    {
        $datos['email'] = mb_strtolower($datos['email']);
        $datos[] = fn (Builder $q) => $q->where('activo', true)->where(fn (Builder $personal) => $personal
            ->where('rol', 'ADMINISTRADOR')
            ->orWhere(fn (Builder $acopio) => $acopio->where('rol', 'ACOPIO')->whereHas('centro', fn (Builder $centro) => $centro->where('activo', true))));

        return $datos;
    }
}
