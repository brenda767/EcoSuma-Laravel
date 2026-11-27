<form class="eco-form eco-filtros" method="get" action="{{ route('demo.panel', $seccion) }}" aria-label="Filtrar entregas">
    <label>Buscar material, centro o folio<input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" maxlength="80"></label>
    <label>Estado
        <select name="estado">
            <option value="">Todos</option>
            @foreach(['Pendiente', 'Validado', 'Rechazado'] as $estado)
                <option @selected(($filtros['estado'] ?? null) === $estado)>{{ $estado }}</option>
            @endforeach
        </select>
    </label>
    <button class="eco-button" type="submit">Filtrar</button>
    @if(! empty(array_filter($filtros)))
        <a class="eco-text-link" href="{{ route('demo.panel', $seccion) }}">Limpiar</a>
    @endif
</form>
