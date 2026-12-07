<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Ktor\KtorClient;
use App\Services\Ktor\KtorException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use JsonException;

final class RecuperacionKtorController extends Controller
{
    private const FLUJO = 'ecosuma.ktor.recuperacion';
    private const VIGENCIA_SEGUNDOS = 600;

    public function __construct(private readonly KtorClient $ktor) {}

    public function mostrar(Request $request): Response
    {
        $flujo = $this->flujo($request);
        $paso = $flujo === null ? 'solicitar' : (isset($flujo['token']) ? 'restablecer' : 'verificar');

        return response()->view('acceso.recuperar-ktor', [
            'paso' => $paso,
            'correo' => $flujo['correo'] ?? '',
        ], 200, ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function enviar(Request $request): RedirectResponse
    {
        $validacion = Validator::make($request->only('email'), [
            'email' => ['required', 'email', 'max:150'],
        ]);
        if ($validacion->fails()) {
            return $this->volver()->withErrors($validacion);
        }
        $correo = $validacion->validated()['email'];

        try {
            $this->recuperar('forgot-password', ['email' => $correo]);
        } catch (KtorException $fallo) {
            return $this->error($fallo, 'Revisa el correo e inténtalo otra vez.');
        }

        $this->guardar($request, $correo);

        return $this->volver()->with('mensaje', 'Si el correo está registrado y la solicitud es válida, recibirás un código de recuperación.');
    }

    public function verificar(Request $request): RedirectResponse
    {
        abort_unless(config('services.ktor.operacion'), 404);
        $flujo = $this->flujo($request);
        if ($flujo === null || isset($flujo['token'])) {
            return $this->volver();
        }

        $validacion = Validator::make($request->only('codigo'), [
            'codigo' => ['required', 'string', 'regex:/^[0-9]{6}$/D'],
        ], ['codigo.regex' => 'Escribe el código de seis dígitos.']);
        if ($validacion->fails()) {
            return $this->volver()->withErrors($validacion);
        }

        try {
            $respuesta = $this->recuperar('verify-code', [
                'email' => $flujo['correo'],
                'codigo' => $validacion->validated()['codigo'],
            ]);
            $token = $respuesta['resetToken'] ?? null;
            if (! is_string($token) || ! preg_match('/^[A-Za-z0-9_-]{43}$/D', $token)) {
                throw new KtorException(502, 'Respuesta incompatible de recuperación.');
            }
        } catch (KtorException $fallo) {
            return $this->error($fallo, 'El código es incorrecto o ya venció. Revisa el código o solicita otro.');
        }

        $this->guardar($request, $flujo['correo'], $token);

        return $this->volver();
    }

    public function restablecer(Request $request): RedirectResponse
    {
        abort_unless(config('services.ktor.operacion'), 404);
        $flujo = $this->flujo($request);
        if (! isset($flujo['token'])) {
            return $this->volver();
        }

        $validacion = Validator::make($request->only('password', 'password_confirmation'), [
            'password' => ['required', 'string', 'confirmed', function (string $campo, mixed $valor, \Closure $fallar): void {
                if (is_string($valor) && strlen($valor) > 72) {
                    $fallar('La contraseña puede ocupar hasta 72 bytes.');
                }
            }],
        ], ['password.confirmed' => 'Las contraseñas deben coincidir.']);
        if ($validacion->fails()) {
            return $this->volver()->withErrors($validacion);
        }

        try {
            $this->recuperar('reset-password', [
                'resetToken' => $flujo['token'],
                'nuevaPassword' => $validacion->validated()['password'],
                'confirmarPassword' => $request->input('password_confirmation'),
            ]);
        } catch (KtorException $fallo) {
            return $this->error($fallo, 'Revisa los requisitos de la contraseña. Si el código venció, solicita otro.', restableciendo: true);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('mensaje', 'Contraseña actualizada. Ya puedes iniciar sesión.')
            ->header('Cache-Control', 'private, no-store');
    }

    private function recuperar(string $accion, #[\SensitiveParameter] array $datos): array
    {
        $respuesta = $this->ktor->web('POST', "/api/auth/{$accion}", body: $datos);
        if (($respuesta['success'] ?? null) !== true) {
            throw new KtorException(502, 'EcoSuma no confirmó la operación de recuperación.');
        }

        return $respuesta;
    }

    private function guardar(Request $request, string $correo, #[\SensitiveParameter] ?string $token = null): void
    {
        $request->session()->put(self::FLUJO, Crypt::encryptString(json_encode([
            'correo' => $correo,
            'token' => $token,
            'vence' => now()->getTimestamp() + self::VIGENCIA_SEGUNDOS,
        ], JSON_THROW_ON_ERROR)));
    }

    private function flujo(Request $request): ?array
    {
        $cifrado = $request->session()->get(self::FLUJO);
        if (! is_string($cifrado)) {
            return null;
        }

        try {
            $flujo = json_decode(Crypt::decryptString($cifrado), true, 8, JSON_THROW_ON_ERROR);
            if (is_array($flujo) && is_int($flujo['vence'] ?? null) && $flujo['vence'] > now()->getTimestamp()
                && is_string($flujo['correo'] ?? null)) {
                return $flujo;
            }
        } catch (DecryptException|JsonException) {
            // Un flujo ilegible se descarta y se solicita un código nuevo.
        }

        $request->session()->forget(self::FLUJO);

        return null;
    }

    private function error(KtorException $fallo, string $datosInvalidos, bool $restableciendo = false): RedirectResponse
    {
        $mensaje = match ($fallo->status) {
            400, 422 => $datosInvalidos,
            429 => 'Se alcanzó el límite de intentos. Vuelve a intentarlo más tarde.',
            default => $restableciendo
                ? 'EcoSuma no pudo confirmar el cambio. Intenta iniciar sesión antes de solicitar otro código.'
                : 'La recuperación no está disponible temporalmente. Vuelve a intentarlo más tarde.',
        };

        return $this->volver()->withErrors(['recuperacion' => $mensaje]);
    }

    private function volver(): RedirectResponse
    {
        return redirect()->route('password.request')->header('Cache-Control', 'private, no-store');
    }
}
