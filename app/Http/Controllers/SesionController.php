<?php

namespace App\Http\Controllers;

use App\Auth\RolEcoSuma;
use App\Models\User;
use App\Services\Ktor\KtorClient;
use App\Services\Ktor\KtorException;
use App\Services\Ktor\SesionWeb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class SesionController extends Controller
{
    public function mostrar(Request $request): Response|RedirectResponse
    {
        if (config('services.ktor.operacion')) {
            return SesionWeb::actual($request) !== null
                ? redirect()->route('ktor.panel')->header('Cache-Control', 'private, no-store')
                : response()->view('acceso.login', [], 200, ['Cache-Control' => 'private, no-store']);
        }

        if ($usuario = $request->user()) {
            if ($usuario->activo && ! $usuario->password_pending && ($usuario->rol === RolEcoSuma::Administrador
                || ($usuario->rol === RolEcoSuma::Acopio && $usuario->centro?->activo))) {
                return redirect()->route('panel.'.strtolower($usuario->rol->value));
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->view('acceso.login', [], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function iniciar(Request $request, KtorClient $ktor): RedirectResponse
    {
        $operacionKtor = config('services.ktor.operacion');
        $correoMaximo = $operacionKtor ? 150 : 254;
        $datos = $request->validate(['email' => ['required', 'email', "max:{$correoMaximo}"], 'password' => ['required', 'string', 'max:256']]);
        if ($operacionKtor) {
            try {
                $sesionRemota = $ktor->login($datos);
                Auth::logout();
                SesionWeb::registrar($request, $sesionRemota);
            } catch (KtorException $fallo) {
                throw ValidationException::withMessages(['email' => $fallo->getMessage()]);
            }

            return redirect()->route('ktor.panel')->header('Cache-Control', 'private, no-store');
        }

        $datos['email'] = mb_strtolower($datos['email']);
        if (strlen($datos['password']) > 72 || ! Auth::attemptWhen(
            $datos + ['activo' => true],
            fn (User $usuario): bool => ! $usuario->password_pending && ($usuario->rol === RolEcoSuma::Administrador
                || ($usuario->rol === RolEcoSuma::Acopio && (bool) $usuario->centro?->activo)),
        )) {
            throw ValidationException::withMessages(['email' => 'El correo o la contraseña no son válidos.']);
        }
        $request->session()->regenerate(true);

        return redirect()->route('panel.'.strtolower($request->user()->rol->value));
    }

    public function cerrar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

}
