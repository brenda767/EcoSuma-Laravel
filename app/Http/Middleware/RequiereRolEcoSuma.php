<?php

namespace App\Http\Middleware;

use App\Auth\IdentidadEcoSuma;
use App\Auth\RolEcoSuma;
use App\Policies\AccesoEcoSumaPolicy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class RequiereRolEcoSuma
{
    public function __construct(private AccesoEcoSumaPolicy $politica) {}

    public function handle(Request $request, Closure $next, string $rol): Response
    {
        $identidad = IdentidadEcoSuma::desdeSesion($request->session()->get(IdentidadEcoSuma::SESSION_KEY));

        if ($identidad === null) {
            return redirect()->route('login');
        }

        abort_unless($this->politica->verPanel($identidad, RolEcoSuma::from($rol)), 403);

        $request->attributes->set(IdentidadEcoSuma::class, $identidad);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
