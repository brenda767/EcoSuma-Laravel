<?php

namespace App\Http\Controllers;

use App\Events\OperacionEcoSuma;
use App\Models\Beneficio;
use App\Models\Campana;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\Taller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ProgramaEcoSumaController extends Controller
{
    public const GALERIA = [
        'reciclaje'=>'Reciclaje', 'vegetal'=>'Composta', 'jardineria'=>'Jardinería', 'taller'=>'Taller ambiental',
        'campana'=>'Campaña de limpieza', 'reforestacion'=>'Reforestación', 'recompensa'=>'Beneficios ecológicos', 'material'=>'Materiales reciclables',
    ];

    public const TIPOS = ['talleres' => Taller::class, 'campanas' => Campana::class, 'beneficios' => Beneficio::class];

    public function editar(string $tipo, ?int $id = null)
    {
        $registro = $this->registro($tipo, $id);
        $campos = $this->campos($tipo);
        $valores = $registro->attributesToArray();
        if ($registro instanceof Campana) {
            $valores['materiales'] = $registro->materiales()->pluck('materiales.id')->all();
            $valores['centros'] = $registro->centros()->pluck('centros_acopio.id')->all();
        }
        $titulo = ($id === null ? 'Crear ' : 'Editar ').match ($tipo) {
            'talleres' => 'taller', 'campanas' => 'campaña', 'beneficios' => 'beneficio',
        };

        $grupos = match ($tipo) {
            'talleres'=>['Información general'=>['nombre','descripcion','imagen'],'Programación'=>['fecha','horario','ubicacion','cupo'],'Inscripción'=>['formulario'],'Publicación'=>['estado']],
            'campanas'=>['Información de la campaña'=>['nombre','descripcion','imagen'],'Vigencia'=>['desde','hasta'],'Materiales involucrados'=>['materiales'],'Centros participantes'=>['centros'],'Publicación'=>['estado']],
            'beneficios'=>['Información del beneficio'=>['nombre','descripcion','imagen'],'Disponibilidad'=>['desde','hasta','stock'],'Canje'=>['puntos','activo']],
        };
        $imagen = $id && $registro->imagen ? route('programas.imagen', [$tipo,$id]) : null;
        $cancelar = route('panel.administrador',$tipo);

        return view('gestion.formulario', ['registro' => $valores, 'accion' => route('programas.guardar', [$tipo, $id])]
            + compact('campos', 'titulo','grupos','imagen','cancelar') + ['galeria' => self::GALERIA]);
    }

    public function guardar(Request $request, string $tipo, ?int $id = null)
    {
        $registro = $this->registro($tipo, $id);
        $reglas = array_map(fn ($campo) => $campo['rules'], $this->campos($tipo));
        $reglas['imagen_galeria'] = ['nullable', Rule::in(array_keys(self::GALERIA))];
        $reglas['retirar_imagen'] = ['nullable','boolean'];
        if ($tipo === 'campanas') {
            $reglas['materiales.*'] = ['integer', 'distinct', 'exists:materiales,id'];
            $reglas['centros.*'] = ['integer', 'distinct', 'exists:centros_acopio,id'];
        }
        $datos = $request->validate($reglas);
        if ($tipo === 'talleres' && ($datos['estado'] === 'Publicado' || filled($datos['formulario'] ?? null))
            && ! $this->formularioGoogle($datos['formulario'] ?? null)) {
            throw ValidationException::withMessages(['formulario' => 'Usa un enlace HTTPS de Google Forms. Sin enlace, guarda el taller como borrador.']);
        }
        $materiales = $datos['materiales'] ?? [];
        $centros = $datos['centros'] ?? [];
        $retirarImagen = $datos['retirar_imagen'] ?? false;
        $galeria = $datos['imagen_galeria'] ?? null;
        unset($datos['materiales'], $datos['centros'], $datos['retirar_imagen'], $datos['imagen_galeria']);
        if ($request->hasFile('imagen')) {
            $datos['imagen'] = $request->file('imagen')->store('ecosuma-programas', 'local');
            abort_unless(is_string($datos['imagen']), 503, 'No se pudo guardar la imagen.');
        } elseif ($galeria !== null) {
            $datos['imagen'] = 'galeria:'.$galeria;
        } elseif ($retirarImagen) {
            $datos['imagen'] = null;
        } else {
            unset($datos['imagen']);
        }
        DB::transaction(function () use ($registro, $datos, $materiales, $centros): void {
            $registro->fill($datos)->save();
            if ($registro instanceof Campana) {
                $registro->materiales()->sync($materiales);
                $registro->centros()->sync($centros);
            }
            $aviso = match (true) {
                $registro instanceof Beneficio && $registro->vigente() && $registro->stock > 0 => ['beneficio', 'Hay un beneficio disponible.'],
                $registro instanceof Campana && $registro->estado === 'Publicado' => ['campana', 'Hay una campaña ambiental publicada.'],
                $registro instanceof Taller && $registro->estado === 'Publicado' => ['taller', 'Hay un taller ambiental publicado.'],
                default => null,
            };
            if ($aviso) {
                [$tipoAviso, $mensaje] = $aviso;
                $destino = match ($tipoAviso) {
                    'taller' => '/actividades/talleres',
                    'campana' => '/actividades/campanas',
                    default => '/panel/acopio/beneficios',
                };
                OperacionEcoSuma::dispatch($tipoAviso.':publicado:'.$registro->id, $tipoAviso.'.disponible', $mensaje, $destino, 'ACOPIO', null,
                    ['programa_id' => $registro->id]);
            }
        });

        return redirect()->route('panel.administrador', $tipo)->with('mensaje', 'Cambios guardados.');
    }

    public function imagen(Request $request, string $tipo, int $id)
    {
        $registro = $this->registro($tipo, $id);
        $staff = in_array($request->user()?->rol?->value, ['ADMINISTRADOR', 'ACOPIO'], true) && $request->user()?->activo;
        $publico = match ($tipo) {
            'talleres' => Taller::query()->publico()->whereKey($id)->exists(),
            'campanas' => Campana::query()->vigente()->whereKey($id)->exists(),
            default => false,
        };
        abort_unless(($publico || ($staff && ($tipo === 'beneficios' ? $registro->vigente() || $request->user()->rol->value === 'ADMINISTRADOR' : $request->user()->rol->value === 'ADMINISTRADOR')))
            && $registro->imagen, 404);
        if (str_starts_with($registro->imagen, 'galeria:')) {
            $clave = substr($registro->imagen, 8);
            abort_unless(isset(self::GALERIA[$clave]), 404);

            return redirect(asset('ilustraciones/'.$clave.'.svg'));
        }
        abort_unless(Storage::disk('local')->exists($registro->imagen), 404);

        return Storage::disk('local')->response($registro->imagen, headers: ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-cache']);
    }

    private function registro(string $tipo, ?int $id): Model
    {
        $modelo = self::TIPOS[$tipo] ?? abort(404);

        return $id === null ? new $modelo : $modelo::query()->findOrFail($id);
    }

    private function formularioGoogle(?string $url): bool
    {
        if (! $url || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $parte = parse_url($url);
        if (($parte['scheme'] ?? '') !== 'https' || isset($parte['user']) || isset($parte['pass']) || isset($parte['port'])) {
            return false;
        }

        return match (strtolower($parte['host'] ?? '')) {
            'forms.gle' => preg_match('~^/[a-zA-Z0-9]+/?$~D', $parte['path'] ?? '') === 1,
            'docs.google.com' => preg_match('~^/forms/(?:u/[0-9]+/)?d/(?:e/)?[a-zA-Z0-9_-]+/viewform/?$~D', $parte['path'] ?? '') === 1,
            default => false,
        };
    }

    private function campos(string $tipo): array
    {
        $comunes = [
            'nombre' => ['name' => 'Nombre', 'rules' => ['required', 'string', 'max:160']],
            'descripcion' => ['name' => 'Descripción', 'type' => 'textarea', 'rules' => ['required', 'string', 'max:4000']],
            'imagen' => ['name' => 'Imagen JPG, PNG o WebP', 'type' => 'file', 'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072']],
        ];
        $estado = ['estado' => ['name' => 'Publicación', 'options' => array_combine(['Borrador', 'Publicado', 'Inactivo'], ['Borrador', 'Publicado', 'Inactivo']),
            'rules' => ['required', Rule::in(['Borrador', 'Publicado', 'Inactivo'])]]];
        $fechas = [
            'desde' => ['name' => 'Inicio', 'type' => 'date', 'rules' => ['required', 'date_format:Y-m-d']],
            'hasta' => ['name' => 'Fin', 'type' => 'date', 'rules' => ['required', 'date_format:Y-m-d', 'after_or_equal:desde']],
        ];

        return $comunes + match ($tipo) {
            'talleres' => [
                'fecha' => ['name' => 'Fecha', 'type' => 'date', 'rules' => ['required', 'date_format:Y-m-d']],
                'horario' => ['name' => 'Horario', 'rules' => ['required', 'string', 'max:120']],
                'ubicacion' => ['name' => 'Ubicación', 'rules' => ['required', 'string', 'max:220']],
                'cupo' => ['name' => 'Cupo', 'type' => 'number', 'rules' => ['required', 'integer', 'between:1,100000']],
                'formulario' => ['name' => 'Enlace de Google Forms', 'type' => 'url', 'rules' => ['nullable', 'url:https', 'max:2048']],
            ] + $estado,
            'campanas' => $fechas + [
                'materiales' => ['name' => 'Materiales involucrados', 'options' => Material::query()->orderBy('nombre')->pluck('nombre', 'id'), 'multiple' => true, 'rules' => ['nullable', 'array']],
                'centros' => ['name' => 'Centros participantes', 'options' => CentroAcopio::query()->orderBy('nombre')->get(['id','nombre'])->mapWithKeys(fn (CentroAcopio $centro) => [$centro->id => $centro->codigo_publico.' · '.$centro->nombre]), 'multiple' => true, 'rules' => ['nullable', 'array']],
            ] + $estado,
            'beneficios' => $fechas + [
                'puntos' => ['name' => 'Costo en EcoPuntos', 'type' => 'number', 'rules' => ['required', 'integer', 'between:1,1000000']],
                'stock' => ['name' => 'Existencias', 'type' => 'number', 'rules' => ['required', 'integer', 'between:0,1000000']],
                'activo' => ['name' => 'Estado', 'options' => [0 => 'Inactivo', 1 => 'Activo'], 'rules' => ['required', 'boolean']],
            ],
        };
    }
}
