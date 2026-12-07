<?php

namespace App\Http\Controllers;

use App\Events\OperacionEcoSuma;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\User;
use App\Services\Ciudadanos;
use App\Services\InvitacionesAcopio;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class GestionEcoSumaController extends Controller
{
    private const CENTRO = [
        'nombre' => ['name' => 'Nombre', 'rules' => ['required', 'string', 'max:160']],
        'direccion' => ['name' => 'Dirección', 'rules' => ['required', 'string', 'max:240']],
        'colonia' => ['name' => 'Colonia', 'rules' => ['required', 'string', 'max:120']],
        'horario' => ['name' => 'Horario', 'rules' => ['required', 'string', 'max:160']],
        'telefono' => ['name' => 'Teléfono', 'rules' => ['required', 'string', 'max:35']],
        'latitud' => ['name' => 'Latitud', 'type' => 'number', 'rules' => ['required', 'numeric', 'between:-90,90']],
        'longitud' => ['name' => 'Longitud', 'type' => 'number', 'rules' => ['required', 'numeric', 'between:-180,180']],
    ];

    public function nuevoCentro()
    {
        $camposCentro = $this->camposCentroAdministrador();
        $camposEncargado = $this->camposEncargado();

        return view('gestion.formulario', [
            'titulo' => 'Registrar centro de acopio y encargado', 'accion' => route('gestion.centros.crear'),
            'descripcion' => 'La persona encargada recibirá un enlace para establecer su contraseña.',
            'campos' => $camposCentro + $camposEncargado, 'registro' => null, 'textoGuardar' => 'Registrar centro y encargado',
            'puntosMapa' => $this->puntosMapa(),
            'grupos' => [
                'Información del centro' => array_keys($camposCentro),
                'Información del encargado' => array_keys($camposEncargado),
            ],
        ]);
    }

    public function crearCentro(Request $request, InvitacionesAcopio $invitaciones)
    {
        $this->prepararCoordenadas($request);
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower($request->input('email'))]);
        }
        $campos = $this->camposCentroAdministrador() + $this->camposEncargado();
        $datos = $request->validate(array_map(fn ($campo) => $campo['rules'], $campos), [
            'nombre.unique' => 'Ya existe un centro con ese nombre.',
            'email.unique' => 'Este correo ya está registrado.',
            'latitud.required_with' => 'Completa la latitud si indicas la longitud.',
            'longitud.required_with' => 'Completa la longitud si indicas la latitud.',
        ], array_map(fn ($campo) => mb_strtolower($campo['name']), $campos));
        try {
            [$centro, $cuenta] = DB::transaction(function () use ($datos, $invitaciones): array {
                $centro = new CentroAcopio;
                $this->guardarCentro($centro, array_intersect_key($datos, self::CENTRO) + ['responsable' => $datos['responsable']]);
                $cuenta = $invitaciones->crear($datos['nombre_cuenta'] ?? $datos['responsable'], $datos['email'], $centro);

                return [$centro, $cuenta];
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Este correo ya está registrado.']);
        }
        OperacionEcoSuma::dispatch('centro:creado:'.$centro->id, 'centro.creado', 'Se registró un centro de acopio.', '/panel/administrador/centros', 'ADMINISTRADOR', $centro->id);

        return redirect()->route('panel.administrador', 'centros')->with('mensaje', 'Centro y encargado registrados. '.$invitaciones->enviar($cuenta));
    }

    public function reenviarInvitacion(CentroAcopio $centro, string $cuenta, InvitacionesAcopio $invitaciones)
    {
        abort_unless($centro->activo, 404);
        $personal = User::query()->where('rol', 'ACOPIO')->where('centro_id', $centro->id)
            ->where('public_id', $cuenta)->where('activo', true)->where('password_pending', true)->firstOrFail();

        return redirect()->route('gestion.centros.responsable', $centro)->with('mensaje', $invitaciones->enviar($personal));
    }

    private function prepararCoordenadas(Request $request): void
    {
        if (! $request->has('coordenadas')) {
            return;
        }
        $texto = $request->input('coordenadas');
        if ($texto === null || $texto === '') {
            $request->merge(['latitud' => null, 'longitud' => null]);

            return;
        }
        if (! is_string($texto) || strlen($texto) > 80
            || ! preg_match('/^\s*([+-]?\d+(?:\.\d+)?)\s*,\s*([+-]?\d+(?:\.\d+)?)\s*$/D', $texto, $partes)
            || abs((float) $partes[1]) > 90 || abs((float) $partes[2]) > 180) {
            throw ValidationException::withMessages(['coordenadas' => 'Escribe latitud y longitud válidas separadas por una coma.']);
        }
        $request->merge(['latitud' => $partes[1], 'longitud' => $partes[2]]);
    }

    private function puntosMapa(): array
    {
        return CentroAcopio::query()->where('activo', true)->whereBetween('latitud', [-90, 90])
            ->whereBetween('longitud', [-180, 180])->get(['nombre', 'direccion', 'colonia', 'latitud', 'longitud'])->toArray();
    }

    private function camposCentroAdministrador(?CentroAcopio $centro = null): array
    {
        $campos = self::CENTRO;
        $campos['nombre']['name'] = 'Nombre del centro de acopio';
        $campos['nombre']['rules'][] = Rule::unique('centros_acopio', 'nombre')->ignore($centro?->id);
        $campos['horario']['name'] = 'Horario de atención';
        $campos['telefono']['type'] = 'tel';
        $campos['latitud']['rules'] = ['nullable', 'required_with:longitud', 'numeric', 'between:-90,90'];
        $campos['longitud']['rules'] = ['nullable', 'required_with:latitud', 'numeric', 'between:-180,180'];
        $campos['latitud']['ayuda'] = 'Opcional. Indica ambas coordenadas para mostrar el centro en la búsqueda por cercanía.';

        return $campos;
    }

    private function camposEncargado(): array
    {
        return [
            'responsable' => ['name' => 'Nombre del encargado del centro', 'rules' => ['required', 'string', 'max:100']],
            'nombre_cuenta' => ['name' => 'Nombre de la cuenta de acceso (opcional)', 'rules' => ['nullable', 'string', 'max:100'], 'ayuda' => 'Si lo dejas vacío, la cuenta se crea con el nombre del encargado. Puedes editar el encargado del centro por separado.'],
            'email' => ['name' => 'Correo electrónico de la persona encargada', 'type' => 'email', 'rules' => ['required', 'email', 'max:254', 'unique:users,email']],
        ];
    }

    public function responsable(CentroAcopio $centro)
    {
        $encargados = User::query()->where('rol', 'ACOPIO')->where('centro_id', $centro->id)
            ->orderBy('name')->orderBy('id')->get();

        return $this->formulario('Editar '.$centro->nombre, route('gestion.centros.responsable.guardar', $centro),
            $this->camposCentroAdministrador($centro) + $this->campoResponsable(), $centro)
            ->with(['encargados' => $encargados, 'puntosMapa' => $this->puntosMapa()]);
    }

    public function guardarResponsable(Request $request, CentroAcopio $centro)
    {
        $campos = $this->campoResponsable();
        if ($request->has('nombre')) {
            $this->prepararCoordenadas($request);
            $campos += $this->camposCentroAdministrador($centro);
        }
        $this->guardarCentro($centro, $request->validate(array_map(fn ($campo) => $campo['rules'], $campos)));

        return redirect()->route('panel.administrador', 'centros')->with('mensaje', 'Responsable actualizado.');
    }

    public function miCentro(Request $request)
    {
        return $this->formulario('Editar mi centro', route('gestion.mi-centro.guardar'), self::CENTRO + $this->campoResponsable(), $request->user()->centro)
            ->with('puntosMapa', $this->puntosMapa());
    }

    public function guardarMiCentro(Request $request)
    {
        $centro = $request->user()->centro;
        $this->prepararCoordenadas($request);
        $this->guardarCentro($centro, $request->validate(array_map(fn ($campo) => $campo['rules'], self::CENTRO + $this->campoResponsable(false))));
        if ($centro->wasChanged()) {
            OperacionEcoSuma::dispatch('centro:actualizado:'.Str::uuid(), 'centro.actualizado', 'Se actualizaron los datos de un centro.', '/panel/administrador/centros', 'ADMINISTRADOR', $centro->id);
        }

        return redirect()->route('panel.acopio', 'centros')->with('mensaje', 'Datos del centro guardados.');
    }

    public function nuevoCiudadano()
    {
        return $this->formulario('Registrar ciudadano', route('gestion.ciudadanos.crear'), [
            'name' => ['name' => 'Nombre', 'rules' => ['required']],
            'email' => ['name' => 'Correo', 'type' => 'email', 'rules' => ['required']],
            'colonia' => ['name' => 'Colonia', 'rules' => ['required']],
        ]);
    }

    public function crearCiudadano(Request $request)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:100'], 'email' => ['required', 'email', 'max:254'],
            'colonia' => ['required', 'string', 'max:120'],
        ]);
        try {
            $ciudadano = new User(['name' => $datos['name'], 'email' => mb_strtolower($datos['email']), 'password' => Str::password(32)]);
            $ciudadano->forceFill(['rol' => 'CIUDADANO', 'colonia' => $datos['colonia']])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Ya existe una cuenta con ese correo.']);
        }

        OperacionEcoSuma::dispatch('ciudadano:'.$ciudadano->id, 'ciudadano.registrado', 'Se registró un ciudadano.', '/panel/administrador/reportes-y-consultas?tipo=usuarios', 'ADMINISTRADOR');
        return redirect()->route('ciudadanos.index')->with('mensaje', 'Ciudadano registrado. Identificador: '.$ciudadano->codigo_ciudadano);
    }

    public function buscarCiudadanos(Request $request)
    {
        $datos = $request->validate(['nombre' => ['required', 'string', 'min:2', 'max:100']]);
        $nombre = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $datos['nombre']);
        $filas = User::query()->where('rol', 'CIUDADANO')->where('activo', true)
            ->where(fn ($q) => $q->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", ['%'.mb_strtolower($nombre).'%'])
                ->orWhereRaw("LOWER(codigo_ciudadano) LIKE ? ESCAPE '!'", ['%'.mb_strtolower($nombre).'%']))
            ->orderBy('name')->orderBy('id')->limit(12)
            ->get(['id', 'name', 'codigo_ciudadano', 'colonia']);

        return response()->json($filas)->header('Cache-Control', 'no-store');
    }

    public function nuevoMaterial()
    {
        return $this->formulario('Crear nuevo material', route('gestion.materiales.crear'), $this->camposMaterial());
    }

    public function crearMaterial(Request $request)
    {
        $datos = $request->validate(array_map(fn ($campo) => $campo['rules'], $this->camposMaterial()));
        $centro = $request->user()->centro;
        abort_unless($centro?->activo, 403);
        $clave = Material::normalizarNombre($datos['nombre']);
        $duplicado = $clave === '' || Material::query()->pluck('nombre')
            ->contains(fn ($nombre) => Material::normalizarNombre($nombre) === $clave);
        if ($duplicado) {
            throw \Illuminate\Validation\ValidationException::withMessages(['nombre' => 'Ya existe un material equivalente.']);
        }

        $datos['imagen'] = $request->file('imagen')?->store('ecosuma-materiales', 'local');
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($datos, $centro, $clave): void {
                $material = Material::create($datos + [
                    'nombre_normalizado' => $clave, 'puntos_pendientes' => true, 'puntos_por_kg' => 0,
                ]);
                $centro->materiales()->attach($material, ['aceptado' => $material->categoria !== 'Electrónicos']);
                OperacionEcoSuma::dispatch('material:pendiente:'.$material->id, 'material.puntaje-pendiente',
                    'El material '.$material->nombre.' está pendiente de asignación de EcoPuntos.',
                    '/gestion/materiales/'.$material->id.'/tasa', 'ADMINISTRADOR', $centro->id);
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $exception) {
            if (is_string($datos['imagen'])) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($datos['imagen']);
            }
            throw \Illuminate\Validation\ValidationException::withMessages(['nombre' => 'Ya existe un material equivalente.']);
        }

        return redirect()->route('panel.acopio', 'materiales')->with('mensaje', 'Material registrado. Queda pendiente de asignación de EcoPuntos.');
    }

    private function camposMaterial(): array
    {
        return [
            'nombre' => ['name'=>'Nombre','type'=>'text','rules'=>['required','string','max:120']],
            'categoria' => ['name'=>'Categoría','type'=>'select','options'=>array_combine(
                ['Plásticos','Papel y cartón','Metales','Vidrio','Electrónicos','Textiles','Orgánicos','Otros'],
                ['Plásticos','Papel y cartón','Metales','Vidrio','Electrónicos','Textiles','Orgánicos','Otros']
            ),'rules'=>['required','in:Plásticos,Papel y cartón,Metales,Vidrio,Electrónicos,Textiles,Orgánicos,Otros']],
            'descripcion' => ['name'=>'Descripción','type'=>'textarea','rules'=>['required','string','max:1200']],
            'unidad' => ['name'=>'Unidad de medida','type'=>'select','options'=>['kg'=>'Kilogramos','pieza'=>'Piezas'],'rules'=>['required','in:kg,pieza']],
            'imagen' => ['name'=>'Imagen opcional','type'=>'file','rules'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:2048']],
        ];
    }

    public function tasa(Material $material)
    {
        return view('gestion.formulario', [
            'titulo'=>'Editar EcoPuntos · '.$material->nombre,
            'accion'=>route('gestion.materiales.tasa.guardar',$material),
            'campos'=>['tasa'=>['name'=>'Nuevo puntaje por '.$material->unidad,'type'=>'number','rules'=>['required']]],
            'registro'=>['tasa'=>$material->tasa()],
            'descripcion'=>'Puntaje actual: '.($material->tasa() ?? 'Sin configurar').' EcoPuntos por '.$material->unidad.'. Se conserva el historial de entregas.',
            'cancelar'=>route('panel.administrador','materiales'),
        ]);
    }

    public function guardarTasa(Request $request, Material $material)
    {
        $datos = $request->validate(['tasa' => ['required', 'integer', 'between:0,1000000']]);
        $material->update([$material->unidad === 'pieza' ? 'puntos_por_pieza' : 'puntos_por_kg' => $datos['tasa'], 'puntos_pendientes' => false]);
        if ($material->wasChanged()) {
            CentroAcopio::query()->where('activo', true)->whereHas('materiales', fn ($q) => $q->whereKey($material))
                ->each(function (CentroAcopio $centro) use ($material): void {
                    OperacionEcoSuma::dispatch('ecopuntos:actualizado:'.$material->id.':'.$centro->id.':'.Str::uuid(),
                        'ecopuntos.actualizado', 'Se actualizaron los EcoPuntos por unidad de '.$material->nombre.'.',
                        '/panel/acopio/materiales', 'ACOPIO', $centro->id);
                });
        }

        return redirect()->route('panel.administrador', 'materiales')->with('mensaje', 'EcoPuntos actualizados para futuras entregas.');
    }

    public function buscarCiudadanosCanje(Request $request)
    {
        $datos = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $texto = mb_strtolower(trim($datos['q']));
        $terminos = preg_split('/\\s+/u', $texto, -1, PREG_SPLIT_NO_EMPTY);
        $consulta = User::query()->where('rol', 'CIUDADANO');
        foreach ($terminos as $termino) {
            $patron = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $termino).'%';
            $consulta->where(fn ($q) => $q->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$patron])
                ->orWhereRaw("LOWER(codigo_ciudadano) LIKE ? ESCAPE '!'", [$patron])
                ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$patron]));
        }
        $filas = $consulta->select(['id','public_id','name','codigo_ciudadano','activo'])
            ->withSum('movimientos', 'puntos')->orderBy('name')->orderBy('id')->limit(12)->get();

        return response()->json($filas->map(fn (User $u) => [
            'id' => $u->public_id, 'nombre' => $u->name, 'codigo' => $u->codigo_ciudadano,
            'saldo' => (int) $u->movimientos_sum_puntos, 'activo' => $u->activo,
        ]))->header('Cache-Control', 'private, no-store');
    }

    public function saldo(Request $request)
    {
        $datos = $request->validate(['ciudadano' => ['required', 'string', 'max:254']]);
        $ciudadano = Ciudadanos::activos($datos['ciudadano'])->first();

        return redirect()->route('panel.administrador', ['seccion' => 'canjes', 'ciudadano' => $datos['ciudadano']])
            ->with('mensaje', $ciudadano ? $ciudadano->name.' · Saldo: '.$ciudadano->movimientos()->sum('puntos').' EcoPuntos.' : 'No se encontró un ciudadano activo.');
    }

    private function campoResponsable(bool $obligatorio = true): array
    {
        return ['responsable' => ['name' => 'Nombre del encargado del centro', 'rules' => [$obligatorio ? 'required' : 'sometimes', 'nullable', 'string', 'max:120']]];
    }

    private function guardarCentro(CentroAcopio $centro, array $datos): void
    {
        try {
            $centro->fill($datos)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nombre' => 'Ese nombre ya identifica otro centro.']);
        }
    }

    private function formulario(string $titulo, string $accion, array $campos, mixed $registro = null)
    {
        return view('gestion.formulario', compact('titulo', 'accion', 'campos', 'registro'));
    }
}
