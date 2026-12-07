<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class CabecerasEcoSuma
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);
        $respuesta->headers->set('X-Content-Type-Options', 'nosniff');
        if (! $respuesta->headers->has('Referrer-Policy')) {
            $respuesta->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        if ($request->user() || ! $request->routeIs('inicio', 'materiales.index', 'materiales.show', 'centros.index', 'centros.show', 'actividades')) {
            $respuesta->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $respuesta;
    }
}
