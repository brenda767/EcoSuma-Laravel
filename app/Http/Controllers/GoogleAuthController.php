<?php

namespace App\Http\Controllers;

use App\Auth\RolEcoSuma;
use App\Models\User;
use App\Services\CorreoDeCuenta;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Throwable;

final class GoogleAuthController extends Controller
{
    private const FLUJO = 'ecosuma.google.flujo';

    public function __construct(private readonly CorreoDeCuenta $correo) {}

    public static function disponible(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    public function redirigir(Request $request): RedirectResponse
    {
        abort_if(config('services.ktor.operacion'), 404);

        if ($request->user()) {
            return redirect()->route('configuracion.editar', 'seguridad');
        }

        return $this->iniciar($request, null);
    }

    public function vincular(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => $this->reglasClave()]);

        return $this->iniciar($request, (int) $request->user()->id);
    }

    public function desvincular(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'current_password' => $this->reglasClave(),
            'confirmar' => ['accepted'],
        ]);
        $desvinculada = DB::transaction(function () use ($datos, $request): ?User {
            $cuenta = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            abort_unless(is_string($cuenta->getAuthPassword())
                && Hash::check($datos['current_password'], $cuenta->getAuthPassword()), 403);
            if ($cuenta->google_subject === null) {
                return null;
            }
            $cuenta->forceFill(['google_subject' => null])->save();

            return $cuenta;
        });
        if ($desvinculada) {
            $this->correo->google($desvinculada, false);
        }

        return redirect()->route('configuracion.editar', 'seguridad')->with('mensaje', 'Cuenta de Google desvinculada.');
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_if(config('services.ktor.operacion'), 404);

        $flujo = $request->session()->get(self::FLUJO);
        $vincular = is_array($flujo) && $flujo['usuario'] !== null;
        $estado = $request->query('state');
        $esperado = $request->session()->get('state');
        if (! is_array($flujo) || $flujo['vence'] < time() || ! is_string($estado)
            || ! is_string($esperado) || ! hash_equals($esperado, $estado)) {
            return $this->error($vincular, 'La sesión de Google expiró o no es válida. Inicia el proceso de nuevo.');
        }
        $request->session()->forget(self::FLUJO);
        if (! self::disponible() || $request->query('error') !== null) {
            $request->session()->forget(['state', 'code_verifier']);

            return $this->error($vincular, ! self::disponible() ? 'Google todavía no está configurado.'
                : ($request->query('error') === 'access_denied' ? 'Se canceló el acceso con Google.' : 'Google no pudo autorizar la solicitud.'));
        }
        if (($vincular && (int) $request->user()?->id !== $flujo['usuario']) || (! $vincular && $request->user())) {
            $request->session()->forget(['state', 'code_verifier']);

            return $this->error($vincular, 'La sesión cambió. Inicia el proceso de nuevo.');
        }
        try {
            $google = Socialite::driver('google')->enablePKCE()->user();
        } catch (InvalidStateException) {
            return $this->error($vincular, 'La sesión de Google expiró. Inicia el proceso de nuevo.');
        } catch (Throwable) {
            return $this->error($vincular, 'No se pudo establecer comunicación con Google.');
        } finally {
            $request->session()->forget(['state', 'code_verifier']);
        }

        $correo = $google->getEmail();
        $sujeto = $google->getId();
        $verificado = $google->user['email_verified'] ?? $google->user['verified_email'] ?? false;
        if ($verificado !== true || ! is_string($correo) || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return $this->error($vincular, 'Google no confirmó el correo electrónico.');
        }
        if (! is_string($sujeto) || $sujeto === '' || strlen($sujeto) > 255) {
            return $this->error($vincular, 'Google no devolvió una identidad válida.');
        }

        return $vincular ? $this->guardarVinculo($request, $sujeto, $correo)
            : $this->iniciarSesion($request, $sujeto, $correo);
    }

    private function iniciar(Request $request, ?int $usuario): RedirectResponse
    {
        if (! self::disponible()) {
            return $this->error($usuario !== null, 'Google todavía no está configurado.');
        }

        try {
            $respuesta = Socialite::driver('google')->enablePKCE()->setScopes(['openid', 'email'])->redirect();
            $request->session()->put(self::FLUJO, ['usuario' => $usuario, 'vence' => time() + 300]);

            return $respuesta->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
        } catch (Throwable) {
            return $this->error($usuario !== null, 'No se pudo iniciar el acceso con Google.');
        }
    }

    private function guardarVinculo(Request $request, string $sujeto, string $correo): RedirectResponse
    {
        try {
            $resultado = DB::transaction(function () use ($request, $sujeto, $correo): User|string|null {
                $cuenta = User::query()->lockForUpdate()->findOrFail($request->user()->id);
                if ($error = $this->impedimento($cuenta)) {
                    return $error;
                }
                if (strcasecmp($cuenta->email, $correo) !== 0) {
                    return 'El correo verificado de Google debe coincidir con el de tu cuenta EcoSuma.';
                }
                if ($cuenta->google_subject !== null && $cuenta->google_subject !== $sujeto) {
                    return 'Desvincula la cuenta actual antes de asociar otra cuenta de Google.';
                }
                if ($cuenta->google_subject === $sujeto) {
                    return null;
                }
                $cuenta->forceFill(['google_subject' => $sujeto])->save();

                return $cuenta;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $resultado = 'Esa identidad de Google ya está vinculada a otra cuenta.';
        }

        if ($resultado instanceof User) {
            $this->correo->google($resultado, true);
        }

        return is_string($resultado) ? $this->error(true, $resultado)
            : redirect()->route('configuracion.editar', 'seguridad')->with('mensaje', 'Cuenta de Google vinculada.');
    }

    private function iniciarSesion(Request $request, string $sujeto, string $correo): RedirectResponse
    {
        $cuenta = User::query()->where('google_subject', $sujeto)->first();
        if (! $cuenta) {
            $existe = User::query()->where('email', mb_strtolower($correo))->exists();

            return $this->error(false, $existe ? 'Vincula Google desde Seguridad tras ingresar con tu contraseña.'
                : 'Esta cuenta de Google no está autorizada en EcoSuma.');
        }
        if ($error = $this->impedimento($cuenta)) {
            return $this->error(false, $error);
        }
        if (strcasecmp($cuenta->email, $correo) !== 0) {
            return $this->error(false, 'El correo verificado de Google no coincide con la cuenta vinculada.');
        }

        Auth::login($cuenta);
        $request->session()->regenerate(true);

        return redirect()->route('panel.'.strtolower($cuenta->rol->value))->header('Referrer-Policy', 'no-referrer');
    }

    private function reglasClave(): array
    {
        return ['bail', 'required', 'string', function ($campo, $valor, $fallo): void {
            if (strlen($valor) > 72) {
                $fallo('La contraseña debe tener hasta 72 bytes.');
            }
        }, 'current_password'];
    }

    private function impedimento(User $cuenta): ?string
    {
        return match (true) {
            $cuenta->password_pending => 'Establece tu contraseña antes de ingresar.',
            ! $cuenta->activo => 'La cuenta de EcoSuma está inactiva.',
            $cuenta->rol === RolEcoSuma::Acopio && ! $cuenta->centro?->activo => 'La cuenta de acopio requiere un centro autorizado y activo.',
            ! in_array($cuenta->rol, [RolEcoSuma::Administrador, RolEcoSuma::Acopio], true) => 'Esta cuenta no está autorizada para ingresar a la web.',
            default => null,
        };
    }

    private function error(bool $vincular, string $mensaje): RedirectResponse
    {
        return ($vincular ? redirect()->route('configuracion.editar', 'seguridad') : redirect()->route('login'))
            ->withErrors(['google' => $mensaje])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }
}
