<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class SesionController extends Controller
{
    public function mostrar(): Response
    {
        return $this->pantalla(200);
    }

    public function iniciar(): Response
    {
        return $this->pantalla(503);
    }

    public function cerrar(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function pantalla(int $estado): Response
    {
        return response()->view('acceso.login', [], $estado, ['Cache-Control' => 'private, no-store']);
    }
}
