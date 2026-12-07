<?php

namespace App\Http\Controllers;

use App\Auth\RolEcoSuma;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class CiudadanosController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'], 'por_pagina' => ['nullable', 'integer', 'in:25,50,100'],
            'directorio' => ['nullable', 'in:personas'], 'orden' => ['nullable', 'in:codigo,nombre,fecha'],
        ]);
        $admin = $request->user()->rol === RolEcoSuma::Administrador;
        $personas = $admin && ($filtros['directorio'] ?? null) === 'personas';
        $base = User::query()->where('rol', RolEcoSuma::Ciudadano->value);
        $total = (clone $base)->count();
        $activos = $base->where('activo', true)->count();
        $consulta = User::query()->whereIn('rol', $personas
            ? [RolEcoSuma::Ciudadano->value, RolEcoSuma::Administrador->value, RolEcoSuma::Acopio->value]
            : [RolEcoSuma::Ciudadano->value]);
        $texto = trim($filtros['q'] ?? '');
        if ($texto !== '') {
            $patron = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($texto)).'%';
            $consulta->where(fn (Builder $q) => $q->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$patron])
                ->orWhereRaw("LOWER(codigo_ciudadano) LIKE ? ESCAPE '!'", [$patron]));
        }
        if ($request->header('X-EcoSuma-Sugerencias') === '1') {
            $resultados = mb_strlen($texto) < 2 ? [] : $consulta->orderBy('name')->limit(10)
                ->get(['name', 'codigo_ciudadano', 'colonia'])->map(fn (User $cuenta) => [
                    'valor' => $cuenta->codigo_ciudadano ?? $cuenta->name,
                    'etiqueta' => implode(' · ', array_filter([$cuenta->name, $cuenta->codigo_ciudadano, $cuenta->colonia])),
                ]);

            return response()->json($resultados)->header('Cache-Control', 'private, no-store');
        }
        $campos = ['id', 'public_id', 'codigo_ciudadano', 'name', 'colonia', 'activo', 'created_at', 'rol'];
        if ($admin) {
            $campos[] = 'email';
        }
        $orden = $filtros['orden'] ?? 'codigo';
        match ($orden) {
            'nombre' => $consulta->orderBy('name'),
            'fecha' => $consulta->latest('created_at'),
            default => $consulta->orderByRaw('CASE WHEN codigo_ciudadano IS NULL THEN 1 ELSE 0 END')
                ->orderByRaw('LENGTH(codigo_ciudadano)')->orderBy('codigo_ciudadano'),
        };
        $ciudadanos = $consulta->orderBy('id')->paginate((int) ($filtros['por_pagina'] ?? 50), $campos)->withQueryString();

        return view('ciudadanos.index', compact('ciudadanos', 'total', 'activos', 'admin', 'texto', 'personas', 'orden'));
    }

    public function detalle(Request $request, string $ciudadano)
    {
        $admin = $request->user()->rol === RolEcoSuma::Administrador;
        $cuenta = User::query()->where('rol', RolEcoSuma::Ciudadano->value)->where('public_id', $ciudadano)->firstOrFail();
        $saldo = $admin ? $cuenta->movimientos()->sum('puntos') : null;
        $historial = $admin ? $cuenta->movimientos()->with('canje')->latest()->orderByDesc('id')->paginate(50) : null;

        $entregas = $admin ? $cuenta->reciclajes()->with('material')->latest()->orderByDesc('id')->limit(5)->get() : null;
        $canjes = $admin ? $cuenta->canjes()->with('beneficio')->latest()->orderByDesc('id')->limit(5)->get() : null;

        return view('ciudadanos.detalle', compact('cuenta', 'saldo', 'historial', 'admin', 'entregas', 'canjes'));
    }
}
