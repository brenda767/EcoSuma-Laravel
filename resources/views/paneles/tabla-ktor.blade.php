@php
    $campos = \Illuminate\Support\Arr::except($columnas, ['id','idTaller','idCampana']);
    if (in_array($seccion, ['ciudadanos', 'personal'], true)) {
        $campos = ['nombreCompleto' => 'Nombre'] + \Illuminate\Support\Arr::except($campos, ['nombre', 'apellido']);
        if (!$acopio) $campos['activo'] = 'Estado';
    }
    if ($seccion === 'talleres') $campos = ['titulo'=>'Taller','fechaInicio'=>'Inicio','fechaFin'=>'Término','ubicacion'=>'Ubicación','capacidadInformativa'=>'Capacidad','estado'=>'Estado'];
    if ($seccion === 'campanas') $campos = ['titulo'=>'Campaña','fechaInicio'=>'Desde','fechaFin'=>'Hasta','centros'=>'Centros','estado'=>'Estado'];
    if ($seccion === 'centros' && !$aceptadosPorCentro) $campos['activo'] = 'Estado';
    if ($seccion === 'materiales' && !$acopio) $campos += ['activo' => 'Estado'];

    $registros = collect($filas)->map(fn ($fila) => array_map(fn ($campo) => match ($campo) {
        'nombreCompleto' => \App\Services\Ktor\PresentacionPanel::persona($fila) ?? '—',
        'usuarioId' => $referencias['personas'][$fila->usuarioId ?? 0] ?? 'Nombre no disponible',
        'idCentro' => $referencias['centros'][$fila->idCentro ?? 0] ?? '—',
        'idMaterial' => $referencias['materiales'][$fila->idMaterial ?? 0] ?? ($fila->nombre ?? '—'),
        'centros' => ($referencias['campanas'][$fila->idCampana ?? 0] ?? '') ?: '—',
        'fechaInicio', 'fechaFin', 'fechaMovimiento', 'fechaCanje' => \App\Services\Ktor\PresentacionPanel::fecha($fila->{$campo} ?? null) ?? '—',
        'activo' => isset($fila->activo) ? ($fila->activo ? 'Activo' : 'Inactivo') : '—',
        'estado' => isset($fila->estado) ? ucfirst(mb_strtolower($fila->estado)) : '—',
        default => is_scalar($fila->{$campo} ?? null) ? $fila->{$campo} : '—',
    }, array_keys($campos)));
    $encabezados = array_values($campos);
    $hayAcciones = !$modo && (!$acopio && ($programas || in_array($seccion, ['canjes', 'personal'], true)));
@endphp

@if($registros->isEmpty())
    @include('paneles.tabla', ['registros' => $registros, 'encabezados' => $encabezados])
@elseif(!$hayAcciones)
    @include('paneles.tabla', ['registros' => $registros, 'encabezados' => $encabezados])
@else
    <div class="eco-tabla" role="region" aria-label="{{ $menu[$seccion] }}" tabindex="0">
        <table>
            <thead><tr><th scope="col">N.º</th>@foreach($encabezados as $encabezado)<th scope="col">{{ $encabezado }}</th>@endforeach<th scope="col">Acciones</th></tr></thead>
            <tbody>
                @foreach($registros as $indice => $datos)
                    @php($fila = $filas[$indice])
                    <tr><td>{{ $loop->iteration }}</td>
                        @foreach($datos as $dato) <td>{{ $dato }}</td> @endforeach
                        <td>
                            @if($programas)
                                @php($programaId = $seccion === 'talleres' ? $fila->idTaller : $fila->idCampana)
                                @if(\Illuminate\Support\Facades\Route::has('ktor.formularios.editar'))<a class="eco-text-link" href="{{ route('ktor.formularios.editar', [$seccion, $programaId]) }}">Editar</a>@endif
                                @include('paneles.ktor-admin-acciones')
                            @elseif($seccion === 'canjes')
                                @include('paneles.ktor-admin-acciones')
                            @elseif($seccion === 'personal')
                                @if(\Illuminate\Support\Facades\Route::has('ktor.formularios.editar'))<a class="eco-text-link" href="{{ route('ktor.formularios.editar', [$seccion, $fila->id]) }}">Asignar centro</a>@endif
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
