<form class="eco-card eco-filtros-f8 eco-busqueda" method="get" action="{{ route('ktor.panel', $modo ? ['seccion' => $hub] : ['seccion' => $seccion]) }}" aria-label="Opciones de búsqueda"
    @if(in_array($seccion, ['canjes', 'movimientos'], true)) data-busqueda-titular data-busqueda="{{ route('ktor.ciudadanos.buscar') }}" @endif>
    @if($modo)<input type="hidden" name="tipo" value="{{ $modo }}">@endif
    @if($seccion === 'ciudadanos')
        <label>Nombre o apellidos
            <span class="eco-search-wrap">@include('navegacion.icono',['icono'=>'buscar'])
                <input name="nombre" type="search" minlength="3" maxlength="150" value="{{ $buscar['nombre'] ?? '' }}">
            </span>
        </label>
        <label>O identificador del ciudadano<input name="id" inputmode="numeric" pattern="[0-9]+" value="{{ $buscar['id'] ?? '' }}"></label>
    @elseif(in_array($seccion, ['canjes', 'movimientos'], true))
        <label>Ciudadano
            <input type="search" data-nombre autocomplete="off" aria-controls="eco-ktor-titulares" required
                value="{{ $referencias['personas'][$buscar['idUsuario'] ?? 0] ?? '' }}">
        </label>
        <input type="hidden" name="idUsuario" value="{{ $buscar['idUsuario'] ?? '' }}">
        <div id="eco-ktor-titulares" data-coincidencias aria-live="polite"></div>
        @if(isset($saldo['disponibles']))<p>EcoPuntos disponibles: {{ $saldo['disponibles'] }}</p>@endif
    @else
        <label>Fecha inicial<input type="date" name="fechaInicio" value="{{ $buscar['fechaInicio'] ?? '' }}"></label>
        <label>Fecha final<input type="date" name="fechaFin" value="{{ $buscar['fechaFin'] ?? '' }}"></label>
        @if($seccion === 'reciclaje' && !$acopio)
            <label>Colonia<input name="colonia" type="search" maxlength="150" value="{{ $buscar['colonia'] ?? '' }}"></label>
        @elseif($seccion === 'entregas' && !in_array($modo, ['aceptadas', 'pendientes', 'rechazadas'], true))
            <label>Estado<select name="estado"><option value="">Todos</option>
                @foreach(['PENDIENTE'=>'Pendiente','VALIDADO'=>'Validado','RECHAZADO'=>'Rechazado'] as $valor => $etiqueta)
                    <option value="{{ $valor }}" @selected(($buscar['estado'] ?? '') === $valor)>{{ $etiqueta }}</option>
                @endforeach
            </select></label>
        @endif
    @endif
    <div class="eco-filtros-actions">
        <button type="submit" class="eco-button">@include('navegacion.icono',['icono'=>'buscar']) Consultar</button>
        <a class="eco-button-secondary" href="{{ route('ktor.panel', $modo ? ['seccion' => $hub, 'tipo' => $modo] : ['seccion' => $seccion]) }}">@include('navegacion.icono',['icono'=>'reiniciar']) Restablecer búsqueda</a>
        @if($seccion === 'reciclaje' && !$error)
            <button type="submit" class="eco-button-secondary" formaction="{{ route('ktor.reciclaje.pdf') }}">@include('navegacion.icono',['icono'=>'descargar']) Descargar reporte PDF</button>
        @endif
    </div>
</form>
