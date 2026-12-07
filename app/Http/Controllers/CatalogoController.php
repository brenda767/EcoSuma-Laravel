<?php

namespace App\Http\Controllers;

use App\Auth\RolEcoSuma;
use App\Models\Campana;
use App\Models\Taller;
use App\Services\CatalogoPublico;
use App\Services\CatalogoLocal;
use App\Services\Ktor\KtorException;
use App\Services\Ktor\SesionWeb;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

final class CatalogoController extends Controller
{
    public function __construct(private readonly CatalogoPublico $catalogo) {}

    public function materiales(): Response
    {
        return $this->mostrar('materiales.index', fn () => $this->fichasMateriales($this->catalogo->materiales()), 'materiales');
    }

    public function inicio(Request $request): Response|RedirectResponse
    {
        $operacionKtor = config('services.ktor.operacion');
        if ($operacionKtor && SesionWeb::actual($request) !== null) {
            return redirect()->route('ktor.panel')->header('Cache-Control', 'private, no-store');
        }
        $usuario = $operacionKtor ? null : $request->user();
        if ($usuario?->activo && ! $usuario->password_pending) {
            if ($usuario->rol === RolEcoSuma::Administrador) {
                return redirect()->route('panel.administrador')->header('Cache-Control', 'private, no-store');
            }
            if ($usuario->rol === RolEcoSuma::Acopio && $usuario->centro?->activo) {
                return redirect()->route('panel.acopio')->header('Cache-Control', 'private, no-store');
            }
        }

        return $this->mostrar('inicio', function () use ($operacionKtor): array {
            $centros = $this->catalogo->centros();

            $materiales = $this->catalogo instanceof CatalogoLocal
                ? $this->catalogo->materiales(4) : array_slice($this->catalogo->materiales(), 0, 4);

            return $this->fichasMateriales($materiales) + [
                'centros' => array_slice($centros, 0, 3),
                'puntosPortada' => $this->puntosCentros($centros),
                'soloMovil' => $operacionKtor,
            ] + ($operacionKtor ? [] : [
                'programasSinteticos' => $this->programasSinteticos(),
                'talleres' => Taller::query()->publico()->orderBy('fecha')->limit(3)->get(),
                'campanas' => Campana::query()->vigente()->with(['materiales','centros'])->orderByDesc('desde')->limit(3)->get(),
            ]);
        }, 'inicio');
    }

    private function fichasMateriales(array $materiales): array
    {
        return [
            'materiales' => $materiales,
            'centrosPorMaterial' => $this->catalogo instanceof CatalogoLocal ? $this->catalogo->centrosPorMaterial($materiales) : null,
        ];
    }

    private function programasSinteticos(): array
    {
        $programas = ['talleres' => [], 'campanas' => []];
        $lotes = \Illuminate\Support\Facades\DB::table('ecosuma_lotes_sinteticos')
            ->get(['resumen->talleres as talleres', 'resumen->campanas as campanas']);
        foreach ($lotes as $lote) {
            foreach ($programas as $tipo => $ids) {
                $programas[$tipo] = array_merge($ids, array_map('intval', (array) json_decode($lote->{$tipo} ?? '', true)));
            }
        }

        return $programas;
    }

    private function puntosCentros(array $centros): array
    {
        return collect($centros)->filter(fn ($centro) => $centro->latitud !== null && $centro->longitud !== null
            && abs($centro->latitud) <= 90 && abs($centro->longitud) <= 180)->map(fn ($centro) => [
                'latitud' => $centro->latitud, 'longitud' => $centro->longitud, 'nombre' => $centro->nombre,
                'direccion' => $centro->direccion, 'horario' => $centro->horario, 'url' => route('centros.show', $centro->id),
            ])->values()->all();
    }

    public function programas(Request $request, string $tipo): Response
    {
        abort_unless(in_array($tipo, ['talleres', 'campanas'], true), 404);
        if (config('services.ktor.operacion')) {
            return response()->view('catalogo.programas', ['tipo' => $tipo, 'seccion' => $tipo, 'soloMovil' => true]);
        }

        $filtros = $request->validate(['por_pagina' => ['nullable', 'integer', 'in:25,50,100']]);

        return $this->mostrar('programas', fn () => [
            'tipo' => $tipo,
            'programasSinteticos' => $this->programasSinteticos(),
            'programas' => ($tipo === 'talleres' ? Taller::query()->publico()->orderBy('fecha')
                : Campana::query()->vigente()->with(['materiales','centros'])->orderByDesc('desde'))->paginate((int) ($filtros['por_pagina'] ?? 50))->withQueryString(),
        ], $tipo);
    }

    public function imagenMaterial(\App\Models\Material $material)
    {
        $archivo = $material->imagen;
        $disco = \Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($material->activo && is_string($archivo) && str_starts_with($archivo, 'ecosuma-materiales/')
            && $disco->exists($archivo), 404);

        return $disco->response($archivo, headers: ['X-Content-Type-Options' => 'nosniff']);
    }

    public function material(string $id): Response
    {
        return $this->mostrar('materiales.show', function () use ($id): array {
            $material = $this->catalogo->material($id);

            return [
                'material' => $material,
                'centrosPorMaterial' => [$material->id => $this->catalogo->centrosReceptores($material)],
            ];
        }, 'materiales');
    }

    public function centros(): Response
    {
        return $this->mostrar('centros.index', fn () => ['centros' => $this->catalogo->centros(), 'cercanos' => false], 'centros');
    }

    public function cercanos(Request $request): Response
    {
        $validator = Validator::make($request->query(), [
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'latitud.*' => 'Ingresa una latitud entre −90 y 90.',
            'longitud.*' => 'Ingresa una longitud entre −180 y 180.',
        ]);

        if ($validator->fails()) {
            return response()->view('catalogo.centros.index', [
                'centros' => [],
                'cercanos' => true,
                'coordenadas' => $request->query(),
                'erroresCoordenadas' => $validator->errors(),
                'seccion' => 'centros',
            ], 422);
        }

        $coordenadas = $validator->validated();

        return $this->mostrar('centros.index', fn () => [
            'centros' => $this->catalogo->cercanos((float) $coordenadas['latitud'], (float) $coordenadas['longitud']),
            'cercanos' => true,
            'coordenadas' => $coordenadas,
        ], 'centros');
    }

    public function centro(string $id): Response
    {
        return $this->mostrar('centros.show', fn () => [
            'centro' => $this->catalogo->centro($id),
            'aceptados' => $this->catalogo->aceptados($id),
        ], 'centros');
    }

    private function mostrar(string $vista, callable $consultar, string $seccion): Response
    {
        try {
            return response()->view("catalogo.{$vista}", $consultar() + compact('seccion'));
        } catch (ModelNotFoundException) {
            return response()->view('catalogo.error', [
                'mensaje' => 'Este elemento ya no está disponible en el catálogo.', 'estado' => 404, 'seccion' => $seccion,
            ], 404);
        } catch (QueryException) {
            return response()->view('catalogo.error', [
                'mensaje' => 'Esta sección no está disponible por el momento. Intenta de nuevo.',
                'estado' => 503, 'seccion' => $seccion,
            ], 503);
        } catch (KtorException $error) {
            return response()->view('catalogo.error', [
                'mensaje' => $error->getMessage(),
                'estado' => $error->status,
                'seccion' => $seccion,
            ], $error->status);
        }
    }
}
