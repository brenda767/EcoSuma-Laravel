<?php

namespace App\Http\Middleware;

use App\Auth\RolEcoSuma;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class RequiereRolEcoSuma
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (config('services.ktor.operacion')) {
            return redirect()->route('login')->header('Cache-Control', 'private, no-store');
        }

        $identidad = $request->user();

        if (! $identidad instanceof User) {
            return redirect()->route('login');
        }

        abort_unless($identidad->activo && ! $identidad->password_pending && in_array($identidad->rol->value, $roles, true), 403);
        abort_if($identidad->rol === RolEcoSuma::Acopio && ! $identidad->centro?->activo, 403);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
