<?php

namespace App\Http\Controllers;

use App\Auth\IdentidadEcoSuma;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class PanelController extends Controller
{
    public function ciudadano(Request $request): View
    {
        return $this->mostrar($request, 'ciudadano');
    }

    public function acopio(Request $request): View
    {
        return $this->mostrar($request, 'acopio');
    }

    public function administrador(Request $request): View
    {
        return $this->mostrar($request, 'administrador');
    }

    private function mostrar(Request $request, string $panel): View
    {
        return view("paneles.{$panel}", ['identidad' => $request->attributes->get(IdentidadEcoSuma::class)]);
    }
}
