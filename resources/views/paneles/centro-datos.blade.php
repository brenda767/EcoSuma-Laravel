<div class="eco-centro-cabecera">
    @include('catalogo.ilustracion', ['figura' => 'centro'])
    <div>
        <h3>{{ $sede->nombre }}</h3>
        <p>{{ $sede->codigo_publico }} · {{ $sede->activo ? 'Activo' : 'Inactivo' }}</p>
    </div>
    @if($editar ?? false)<a class="eco-button" href="{{ route('gestion.mi-centro') }}">Editar información</a>@endif
</div>
<dl class="eco-centro-datos">
    <div><dt>Dirección</dt><dd>{{ $sede->direccion ?: 'Dirección no registrada' }}</dd></div>
    <div><dt>Colonia</dt><dd>{{ $sede->colonia ?: 'Sin registrar' }}</dd></div>
    <div><dt>Teléfono</dt><dd>{{ $sede->telefono ?: 'Sin registrar' }}</dd></div>
    <div><dt>Horario</dt><dd>{{ $sede->horario ?: 'Sin registrar' }}</dd></div>
    @if($editar ?? false)
        <div><dt>Nombre del encargado del centro</dt><dd>{{ $sede->responsable ?: 'Sin registrar' }}</dd></div>
    @elseif($sede->latitud !== null && $sede->longitud !== null && abs($sede->latitud) <= 90 && abs($sede->longitud) <= 180)
        <div><dt>Ubicación</dt><dd><a class="eco-text-link" href="https://www.openstreetmap.org/?mlat={{ $sede->latitud }}&amp;mlon={{ $sede->longitud }}#map=16/{{ $sede->latitud }}/{{ $sede->longitud }}">Ver en el mapa</a></dd></div>
    @endif
</dl>
<div>
    <h4>Materiales aceptados</h4>
    <ul class="eco-centro-etiquetas" aria-label="Materiales aceptados">
        @forelse($sede->materiales as $material)<li>{{ $material->nombre }}</li>
        @empty<li>Sin materiales registrados</li>
        @endforelse
    </ul>
</div>
