<?php

namespace App\Http\Controllers;

use App\Services\Ktor\PreferenciasPanel;
use App\Services\Ktor\SesionWeb;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class PerfilEcoSumaController extends Controller
{
    private const ANIMALES = ['tortuga' => 'Tortuga', 'mapache' => 'Mapache', 'zorro' => 'Zorro',
        'ajolote' => 'Ajolote', 'conejo' => 'Conejo', 'oso' => 'Oso', 'panda' => 'Panda', 'abeja' => 'Abeja',
        'buho' => 'Búho', 'capibara' => 'Capibara', 'ardilla' => 'Ardilla', 'rana' => 'Rana'];
    private const ACCESORIOS = [
        'Cabeza' => ['sombrero'=>'Sombrero','gorra'=>'Gorra','corona'=>'Corona de flores','casco'=>'Casco'],
        'Rostro' => ['lentes'=>'Lentes','sol'=>'Lentes de sol','proteccion'=>'Gafas de protección'],
        'Ropa y equipo' => ['bufanda'=>'Bufanda','mochila'=>'Mochila','camiseta'=>'Camiseta','guantes'=>'Guantes',
            'chaleco'=>'Chaleco','overol'=>'Overol','capa'=>'Capa','bata'=>'Bata','uniforme'=>'Uniforme ambiental','distintivo'=>'Distintivo ecológico'],
        'Objetos' => ['regadera'=>'Regadera','planta'=>'Planta','flor'=>'Flor','bolsa'=>'Bolsa reutilizable',
            'contenedor'=>'Contenedor','botella'=>'Botella reutilizable','pala'=>'Pala de jardín','libro'=>'Libro'],
    ];
    private const FONDOS = ['bosque'=>'Bosque','arena'=>'Beige','cielo'=>'Azul pastel','lavanda'=>'Lavanda',
        'jardin'=>'Jardín','huerto'=>'Huerto','reciclaje'=>'Centro de reciclaje','paisaje'=>'Paisaje natural','pastel'=>'Verde pastel','rosa'=>'Rosa pastel'];
    private const COLORES = ['natural' => 'Natural', 'calido' => 'Luz cálida', 'frio' => 'Luz fría'];
    private const CONJUNTOS = [
        'jardinero'=>['Jardinero',['sombrero','overol','regadera']],
        'reciclador'=>['Reciclador',['gorra','chaleco','contenedor']],
        'explorador'=>['Explorador',['mochila','sombrero','lentes','botella']],
        'cientifico'=>['Científico',['bata','proteccion','libro']],
        'ecoheroe'=>['EcoHéroe',['capa','sol','contenedor']],
        'naturalista'=>['Naturalista',['corona','bufanda','flor']],
    ];

    public function editar(Request $request)
    {
        $sesion = $this->sesionKtor($request);
        if ($request->routeIs('ktor.personaje.*') && $sesion === null) {
            return redirect()->route('login');
        }
        $usuario = $sesion ? PreferenciasPanel::cuenta($request, $sesion) : $this->personal($request);

        return response()->view('perfil.editar', ['animales' => self::ANIMALES, 'accesorios' => self::ACCESORIOS,
            'fondos' => self::FONDOS, 'colores' => self::COLORES, 'conjuntos'=>self::CONJUNTOS, 'preferencias' => self::paraMostrar($usuario->ecopersonaje ?? []), 'sesionKtor' => $sesion], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function guardar(Request $request)
    {
        $sesion = $this->sesionKtor($request);
        if ($request->routeIs('ktor.personaje.*') && $sesion === null) {
            return redirect()->route('login');
        }
        $usuario = $sesion ? PreferenciasPanel::cuenta($request, $sesion) : $this->personal($request);
        $accesorios = array_merge(...array_values(self::ACCESORIOS));
        if ($request->has('equipamiento')) {
            $request->validate(['equipamiento' => ['array', 'max:4']]);
            $request->merge(['accesorios' => array_values($request->input('equipamiento'))]);
        }
        $datos = $request->validate(['animal' => ['required', Rule::in(array_keys(self::ANIMALES))],
            'accesorios' => ['sometimes', 'array', 'max:4'], 'accesorios.*' => ['nullable', 'string', Rule::in(array_keys($accesorios))],
            'fondo' => ['sometimes', Rule::in(array_keys(self::FONDOS))], 'color' => ['sometimes', Rule::in(array_keys(self::COLORES))],
            'nombre'=>['nullable','string','max:28'], 'conjunto'=>['nullable',Rule::in(array_keys(self::CONJUNTOS))], 'movimientos'=>['sometimes','boolean']]);
        $seleccion = array_values(array_filter($datos['accesorios'] ?? []));
        $datos['accesorios'] = self::paraMostrar(['accesorios' => $seleccion])['accesorios'];
        if (count($seleccion) !== count($datos['accesorios'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['accesorios' => 'Selecciona un accesorio por categoría.']);
        }
        $anterior = $usuario->ecopersonaje ?? [];
        if (isset($anterior['respaldo_anterior'])) {
            $datos['respaldo_anterior'] = $anterior['respaldo_anterior'];
        } elseif (count($anterior['accesorios'] ?? []) > count(self::paraMostrar($anterior)['accesorios'])) {
            $datos['respaldo_anterior'] = $anterior;
        }
        if ($sesion) {
            $preferencias = PreferenciasPanel::leer($request, $sesion);
            $preferencias['personaje'] = $datos;
            PreferenciasPanel::guardar($request, $sesion, $preferencias);
        } else {
            $usuario->forceFill(['ecopersonaje' => $datos])->save();
        }

        return redirect()->route($sesion ? 'ktor.personaje.editar' : 'perfil.editar')->with('mensaje', 'Tu EcoPersonaje está listo para acompañarte.');
    }

    public static function paraMostrar(array $preferencias): array
    {
        $guardados = $preferencias['accesorios'] ?? [];
        $equipados = [];
        foreach (self::ACCESORIOS as $opciones) {
            $coincidencias = array_intersect($guardados, array_keys($opciones));
            if ($coincidencias !== []) {
                $equipados[key($coincidencias)] = reset($coincidencias);
            }
        }
        ksort($equipados);
        $preferencias['accesorios'] = array_values($equipados);

        return $preferencias;
    }

    private function sesionKtor(Request $request): ?SesionWeb
    {
        if (! $request->routeIs('ktor.personaje.*')) {
            return null;
        }
        abort_unless(config('services.ktor.operacion'), 404);

        return SesionWeb::actual($request);
    }

    private function personal(Request $request)
    {
        $usuario = $request->user();
        abort_unless($usuario?->activo && ($usuario->rol->value === 'ADMINISTRADOR'
            || ($usuario->rol->value === 'ACOPIO' && $usuario->centro?->activo)), 403);

        return $usuario;
    }
}
