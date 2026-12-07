<?php

namespace App\Http\Controllers;

use App\Auth\RolEcoSuma;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class SesionController extends Controller
{
    public function mostrar(Request $request): Response|RedirectResponse
    {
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

    public function iniciar(Request $request): RedirectResponse
    {
        $datos = $request->validate(['email' => ['required', 'email', 'max:254'], 'password' => ['required', 'string', 'max:256']]);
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
