@switch($seccion)
    @case('historial')
        @php($etiquetas = ['entrega.registrada'=>'Entrega registrada', 'entrega.pendiente'=>'Entrega pendiente', 'entrega.validado'=>'Entrega aceptada',
            'entrega.rechazado'=>'Entrega rechazada', 'entrega.recordatorio'=>'Recordatorio de pendientes', 'centro.actualizado'=>'Datos del centro actualizados',
            'material.aceptado'=>'Material agregado', 'canje.realizado'=>'Canje realizado'])
        @include('paneles.tabla', ['encabezados' => ['Operación', 'Fecha y hora'], 'registros' => $filas->map(fn ($r) => [
            $etiquetas[$r->tipo] ?? $r->tipo, \Illuminate\Support\Carbon::parse($r->created_at, 'UTC')->timezone('America/Mexico_City')->format('d/m/Y H:i'),
        ])])
        @break
    @case('usuarios')
        @include('paneles.tabla', ['encabezados' => ['Identificador público', 'Nombre', 'Correo', 'Colonia', 'Rol', 'Centro'], 'registros' => $filas->map(fn ($u) => [
            $u->codigo_ciudadano ?? '—', $u->name, $u->email, $u->colonia ?? 'Sin colonia registrada', $u->rol->value, $u->centro?->nombre ?? '—',
        ])])
        @break
    @case('reciclajes')
    @case('consultas')
        @include('paneles.reciclajes')
        @break
    @case('centros')
        @if($acopio && !$modo)
        <div class="eco-lista-materiales">
            @forelse($filas as $sede)
                <article class="eco-card">
                    @include('catalogo.ilustracion',['figura'=>'centro'])
                    <h3>{{ $sede->nombre }}</h3><p>{{ $sede->codigo_publico }}</p><p>{{ $sede->activo ? 'Activo' : 'Inactivo' }}</p>
                    <p>{{ $sede->direccion }} {{ $sede->colonia }}</p><p>{{ $sede->horario ?: 'Horario sin registrar' }}</p>
                    <p>{{ $sede->telefono ?: 'Teléfono sin registrar' }}</p>
                    <p><strong>Materiales aceptados</strong> {{ $sede->materiales->pluck('nombre')->implode(', ') ?: 'Sin materiales' }}</p>
                </article>
            @empty <p>No encontramos centros con estos criterios.</p> @endforelse
        </div>
        @else
        @include('paneles.tabla', ['encabezados' => ['Centro', 'Dirección', 'Colonia', 'Horario', 'Responsable', 'Materiales aceptados', 'Estado'], 'registros' => $filas->map(fn ($c) => [
            $c->codigo_publico." · ".$c->nombre, $c->direccion, $c->colonia ?? '—', $c->horario ?: '—', $c->responsable ?? '—', $c->materiales->pluck('nombre')->implode(', ') ?: '—', $c->activo ? 'Activo' : 'Inactivo',
        ]), 'acciones' => $modo ? null : $filas->map(fn ($c) => $acopio ? [route('centros.show', $c), 'Ficha pública'] : [route('gestion.centros.responsable', $c), 'Ver o editar centro'])])
        @endif
        @break
    @case('materiales')
    @case('catalogo')
        @if(!$acopio && !$modo)
        <div class="eco-tabla eco-tabla-catalogo" tabindex="0" role="region" aria-label="Catálogo de materiales">
            <table><thead><tr><th scope="col">Material</th><th scope="col">Categoría</th><th scope="col">Unidad</th><th scope="col">EcoPuntos/unidad</th><th scope="col">Estado</th><th scope="col">Acción</th></tr></thead>
            <tbody>@foreach($filas as $material)<tr>
                <th scope="row"><div class="eco-ficha-centro">@include('catalogo.figura-material'){{ $material->nombre }}</div></th>
                <td>{{ $material->categoria }}</td><td>{{ $material->unidad }}</td><td><span class="eco-estado" data-activo="{{ (int) ($material->tasa() !== null) }}">{{ $material->tasa() ?? 'Pendiente de configurar' }}</span></td>
                <td>{{ $material->activo ? 'Activo' : 'Inactivo' }}</td>
                <td><a class="eco-button-secondary eco-action" href="{{ route('gestion.materiales.tasa',$material) }}">@include('navegacion.icono',['icono'=>'editar']) Editar EcoPuntos</a></td>
            </tr>@endforeach</tbody></table>
        </div>
        @else
        @include('paneles.tabla', ['encabezados' => ['Material', 'Categoría', 'Unidad', 'EcoPuntos por unidad', 'Estado'], 'registros' => $filas->map(fn ($m) => [
            $m->nombre, \App\Support\PresentacionEcoSuma::texto($m->categoria), $m->unidad, $m->tasa() ?? '—', $m->activo ? 'Activo' : 'Inactivo',
        ]), 'acciones' => $filas->map(fn ($m) => $acopio ? [route('materiales.show', $m), 'Consultar ficha'] : [route('gestion.materiales.tasa', $m), 'Editar EcoPuntos'])])
        @endif
        @break
    @case('beneficios')
    @case('talleres')
    @case('campanas')
        @if($seccion==='beneficios' && !$modo && !$acopio)
        <div class="eco-lista-materiales">
            @forelse($filas as $beneficio)
            <article class="eco-card">
                @if($beneficio->imagen)<img class="eco-mini-programa" src="{{ route('programas.imagen',['beneficios',$beneficio->id]) }}" loading="lazy" alt="">@else @include('catalogo.ilustracion',['figura'=>'recompensa']) @endif
                <h3>{{ $beneficio->nombre }}</h3>
                <p><strong>{{ $beneficio->puntos }} EcoPuntos</strong> · {{ $beneficio->stock }} disponibles</p>
                <p>{{ $beneficio->desde ?? 'Sin inicio' }} a {{ $beneficio->hasta ?? 'Sin fecha final' }} · {{ $beneficio->activo ? 'Activo' : 'Inactivo' }}</p>
                <a class="eco-button-secondary" href="{{ route('programas.editar',['beneficios',$beneficio->id]) }}">Editar beneficio</a>
            </article>
            @empty <p>Aún no hay beneficios.</p> @endforelse
        </div>
        @else
        @php($titulosPrograma = ['beneficios' => ['Beneficio', 'EcoPuntos', 'Existencias', 'Vigencia', 'Estado'], 'talleres' => ['Taller', 'Fecha', 'Horario', 'Ubicación', 'Cupo', 'Estado'], 'campanas' => ['Campaña', 'Desde', 'Hasta', 'Materiales', 'Centros', 'Estado']])
        @include('paneles.tabla', ['encabezados' => $titulosPrograma[$seccion], 'registros' => $filas->map(fn ($r) => match ($seccion) {
            'beneficios' => [$r->nombre, $r->puntos, $r->stock, ($r->desde ?? 'Sin inicio').' · '.($r->hasta ?? 'Sin cierre'), $r->activo ? 'Activo' : 'Inactivo'],
            'talleres' => [$r->nombre, $r->fecha, $r->horario, $r->ubicacion, $r->cupo, $r->estado],
            'campanas' => [$r->nombre, $r->desde, $r->hasta, $r->materiales->pluck('nombre')->implode(', '), $r->centros->pluck('nombre')->implode(', '), $r->estado],
        }), 'acciones' => ($acopio || $modo) ? null : $filas->map(fn ($r) => [route('programas.editar', [$seccion, $r->id]), 'Editar'])])
        @endif
        @break
    @case('movimientos')
        @include('paneles.tabla', ['encabezados' => ['Ciudadano', 'Concepto', 'Centro', 'EcoPuntos', 'Fecha'], 'registros' => $filas->map(fn ($m) => [
            $m->ciudadano->name.' · '.$m->ciudadano->codigo_ciudadano,
            $m->reciclaje ? 'Entrega · '.$m->reciclaje->material->nombre : ($m->canje ? $m->canje->folio_publico.' · '.$m->canje->beneficio->nombre : 'Movimiento'),
            $m->reciclaje?->centro->nombre ?? $m->canje?->centro?->nombre ?? 'Sin centro histórico',
            $m->puntos > 0 ? '+'.$m->puntos : $m->puntos, $m->created_at->copy()->timezone('America/Mexico_City')->format('d/m/Y H:i'),
        ])])
        @break
    @case('canjes')
        @include('paneles.tabla-canjes')
        @break
    @case('reportes')
        @include('paneles.tabla', ['encabezados' => ['Colonia del ciudadano', 'Registrados', 'Participantes', 'Entregas', 'Aceptadas', 'Pendientes',
            'Rechazadas', 'Kilogramos validados', 'Piezas validadas', 'Materiales', 'EcoPuntos otorgados', 'EcoPuntos utilizados', 'Canjes'], 'registros' => $filas->map(fn ($r) => [
            $r->colonia ?? 'Sin colonia registrada', $r->registrados, $r->participantes, $r->total, $r->aceptadas, $r->pendientes, $r->rechazadas,
            number_format($r->total_gramos / 1000, 3), $r->total_piezas, $r->materiales ?: '—', $r->otorgados, $r->utilizados, $r->canjes,
        ])])
        @break
@endswitch
