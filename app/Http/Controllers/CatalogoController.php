<?php

namespace App\Http\Controllers;

use App\Services\CatalogoPublico;
use App\Services\Ktor\KtorException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

final class CatalogoController extends Controller
{
    public function __construct(private readonly CatalogoPublico $catalogo) {}

    public function materiales(): Response
    {
        return $this->mostrar('materiales.index', fn () => ['materiales' => $this->catalogo->materiales()], 'materiales');
    }

    public function material(string $id): Response
    {
        return $this->mostrar('materiales.show', fn () => ['material' => $this->catalogo->material($id)], 'materiales');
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
        return $this->mostrar('centros.show', fn () => ['centro' => $this->catalogo->centro($id)], 'centros');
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
                'mensaje' => 'El catálogo local no está disponible. Comprueba la configuración de MySQL.',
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
