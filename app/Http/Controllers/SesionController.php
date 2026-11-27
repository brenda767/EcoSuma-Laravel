<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class SesionController extends Controller
{
    public function mostrar(): Response
    {
        return $this->pantalla(200);
    }

    public function iniciar(Request $request): RedirectResponse
    {
        $datos = $request->validate(['email' => ['required', 'email', 'max:254'], 'password' => ['required', 'string', 'max:256']]);
        $datos['email'] = mb_strtolower($datos['email']);
        if (strlen($datos['password']) > 72 || ! Auth::attempt($datos + ['activo' => true])) {
            throw ValidationException::withMessages(['email' => 'El correo o la contraseña no son válidos.']);
        }
        $request->session()->regenerate(true);

        return redirect()->route('panel.'.strtolower($request->user()->rol->value));
    }

    public function mostrarRegistro(): Response
    {
        return response()->view('acceso.registro', [], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function registrar(Request $request): RedirectResponse
    {
        $request->merge(['email' => is_string($request->input('email')) ? mb_strtolower($request->input('email')) : null]);
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:100'], 'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed', function ($campo, $valor, $fallo) {
                if (is_string($valor) && strlen($valor) > 72) {
                    $fallo('La contraseña excede el tamaño permitido.');
                }
            }],
        ]);

        try {
            $usuario = User::query()->create($datos);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Este correo ya está registrado.']);
        }
        Auth::login($usuario);
        $request->session()->regenerate(true);

        return redirect()->route('panel.ciudadano')->with('mensaje', 'Tu cuenta ciudadana está lista.');
    }

    public function cerrar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function pantalla(int $estado): Response
    {
        return response()->view('acceso.login', [], $estado, ['Cache-Control' => 'private, no-store']);
    }
}
