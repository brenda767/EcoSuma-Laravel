<section class="eco-card eco-personas">
    <h2>{{ $acopio ? 'Ciudadanos registrados' : 'Personas registradas' }}</h2>
    <p>Consulta el directorio por nombre, apellidos o código ECO.</p>
    <form method="get" action="{{ route($rutaPanel,'usuarios') }}" class="eco-formulario-grid" data-personas>
        <label>Nombre, apellidos o código ECO<input name="persona" type="search" maxlength="100" value="{{ $filtros['persona'] ?? '' }}" placeholder="Ej. López o ECO-00012"></label>
        <label>Resultados por página<select name="por_pagina">
            @foreach([25, 50, 100] as $cantidad)
                <option value="{{ $cantidad }}" @selected(($filtros['por_pagina'] ?? 50) == $cantidad)>{{ $cantidad }}</option>
            @endforeach
        </select></label>
        <div class="eco-acciones"><button class="eco-button">Buscar</button><a class="eco-button-secondary" href="{{ route($rutaPanel,'usuarios') }}">Limpiar búsqueda</a></div>
    </form>
    <div data-personas-resultados aria-live="polite">@include('paneles.listado-personas')</div>
</section>
