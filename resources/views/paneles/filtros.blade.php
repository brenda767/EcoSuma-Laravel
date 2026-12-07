<form class="eco-card eco-filtros-f8 eco-busqueda" method="get" action="{{ route($rutaPanel, ['seccion'=>$modo ? $hub : $seccion]) }}" aria-label="Opciones de búsqueda">
    @if($modo)
        @php($iconosConsulta = ['usuarios'=>'♙', 'participacion'=>'♙', 'centros'=>'⌖', 'actividad'=>'⌖', 'beneficios'=>'✦', 'canjes'=>'⇄', 'movimientos'=>'↕', 'otorgados'=>'+', 'talleres'=>'▤', 'campanas'=>'⚑'])
        <label>¿Qué deseas consultar?<select name="tipo" data-cambiar-consulta>
            @foreach($opciones as $codigo => $nombre)<option value="{{ $codigo }}" data-icono="{{ $iconosConsulta[$codigo] ?? '▦' }}" @selected($modo === $codigo)>{{ $nombre }}</option>@endforeach
        </select></label>
    @endif
    @if($acopio && $seccion === 'centros')<input type="hidden" name="pestana" value="otros">@endif
    @if($seccion === 'centros')<label>Nombre del centro<input type="search" name="q" maxlength="80" value="{{ $filtros['q'] ?? '' }}"></label>@endif
    @if($seccion !== 'beneficios')
        <label>Período<select name="periodo" data-periodo>
            @foreach(['todos'=>'Todos los registros','hoy'=>'Hoy','semana'=>'Últimos 7 días','mes'=>'Este mes','mes-anterior'=>'Mes anterior','ano'=>'Este año','personalizado'=>'Personalizado'] as $valor=>$texto)
                <option value="{{ $valor }}" @selected(($filtros['periodo'] ?? (!empty($filtros['desde']) || !empty($filtros['hasta']) ? 'personalizado' : 'todos')) === $valor)>{{ $texto }}</option>
            @endforeach
        </select></label>
        <label data-fecha-personalizada>Fecha inicial<input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}"></label>
        <label data-fecha-personalizada>Fecha final<input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}"></label>
    @endif
    @if($seccion === 'centros')<label>Dirección o colonia<input name="ubicacion" value="{{ $filtros['ubicacion'] ?? '' }}"></label>@endif
    @if($seccion === 'beneficios')
        @unless($acopio)<label>Disponibilidad<select name="disponibilidad"><option value="">Todas</option>
            @foreach(['disponible'=>'Disponible','agotado'=>'Agotado','inactivo'=>'Inactivo'] as $k=>$v)
                <option value="{{ $k }}" @selected(($filtros['disponibilidad'] ?? '')===$k)>{{ $v }}</option>
            @endforeach
        </select></label>@endunless
    @endif
    @if($seccion === 'canjes')
        <label>Ordenar historial<select name="orden">
            @foreach(['folio_desc'=>'Folio descendente','folio_asc'=>'Folio ascendente','fecha_desc'=>'Más recientes','fecha_asc'=>'Más antiguos'] as $valor => $etiqueta)
                <option value="{{ $valor }}" @selected(($filtros['orden'] ?? 'folio_desc') === $valor)>{{ $etiqueta }}</option>
            @endforeach
        </select></label>
        <label>Folio<input name="folio" maxlength="36" value="{{ $filtros['folio'] ?? '' }}" placeholder="CAN-0001"></label>
        <label>Beneficio<input name="beneficio" maxlength="100" value="{{ $filtros['beneficio'] ?? '' }}"></label>
    @endif
    @if($seccion === 'centros')
        <label>Código de centro<input name="codigo_centro" value="{{ $filtros['codigo_centro'] ?? '' }}" placeholder="CA-001"></label>
    @endif
    @if($porCentro)
        <label>Centro<select name="centro_id"><option value="">Todos</option>
            @foreach($centrosFiltro as $centro)<option value="{{ $centro->id }}" @selected(($filtros['centro_id'] ?? null) == $centro->id)>{{ $centro->codigo_publico }} · {{ $centro->nombre }}</option>@endforeach
        </select></label>
    @endif
    @if($porCategoria)
        <label>Categoría<select name="categoria"><option value="">Todas</option>
            @foreach($categorias as $categoria)<option value="{{ $categoria }}" @selected(($filtros['categoria'] ?? '') === $categoria)>{{ \App\Support\PresentacionEcoSuma::texto($categoria) }}</option>@endforeach
        </select></label>
    @endif
    @if($porMaterial)
        <label>Material<select name="material_id"><option value="">Todos</option>
            @foreach($materialesFiltro as $material)<option value="{{ $material->id }}" @selected(($filtros['material_id'] ?? null) == $material->id)>{{ $material->nombre }}</option>@endforeach
        </select></label>
    @endif
    @if($estados)
        <label>{{ $seccion === 'movimientos' ? 'Tipo de movimiento' : 'Estado' }}<select name="estado"><option value="">Todos</option>
            @foreach($estados as $estado)<option @selected(($filtros['estado'] ?? '') === $estado)>{{ $estado }}</option>@endforeach
        </select></label>
    @endif
    @if($porCiudadano && $modo !== 'reciclados')
        <label>Colonia<select name="colonia"><option value="">Todas</option>
            <option value="__sin_colonia" @selected(($filtros['colonia'] ?? '') === '__sin_colonia')>Sin colonia registrada</option>
            @foreach($colonias as $colonia)<option @selected(($filtros['colonia'] ?? '') === $colonia)>{{ $colonia }}</option>@endforeach
        </select></label>
    @endif
    <div class="eco-filtros-actions">
        <button type="submit" class="eco-button">@include('navegacion.icono',['icono'=>'buscar']) Consultar</button>
        <a class="eco-button-secondary" href="{{ route($rutaPanel, $modo ? ['seccion'=>$hub,'tipo'=>$modo] : ['seccion'=>$seccion] + ($acopio && $seccion === 'centros' ? ['pestana'=>'otros'] : [])) }}">@include('navegacion.icono',['icono'=>'reiniciar']) Restablecer búsqueda</a>
        @if(!$acopio || $modo)<button type="submit" class="eco-button-secondary" formaction="{{ $acopio ? route('panel.acopio.pdf') : route('panel.pdf', ['seccion' => $modo ? $hub : $seccion]) }}">@include('navegacion.icono',['icono'=>'descargar']) Descargar reporte PDF</button>@endif
    </div>
</form>
