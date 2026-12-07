<nav class="eco-centro-pestanas eco-acciones" aria-label="Centros de acopio">
    <a class="eco-button-secondary" @if(request('pestana') !== 'otros') aria-current="page" @endif href="{{ route('ktor.panel', 'centros') }}">Mi centro</a>
    <a class="eco-button-secondary" @if(request('pestana') === 'otros') aria-current="page" @endif href="{{ route('ktor.panel', ['seccion'=>'centros','pestana'=>'otros']) }}">Otros centros</a>
</nav>
@if(request('pestana') !== 'otros')
    @if($miCentro)
        <article class="eco-card eco-centro-ficha">
            <div class="eco-centro-cabecera">
                @include('catalogo.ilustracion', ['figura' => 'centro'])
                <div><h3>{{ $miCentro['nombre'] }}</h3></div>
                <a class="eco-button" href="{{ route('ktor.formularios.nuevo', 'mi-centro') }}">Editar información</a>
            </div>
            <dl class="eco-centro-datos">
                <div><dt>Dirección</dt><dd>{{ $miCentro['direccion'] ?? '—' }}</dd></div>
                <div><dt>Teléfono</dt><dd>{{ ($miCentro['telefono'] ?? '') ?: 'Sin registrar' }}</dd></div>
                <div><dt>Horario</dt><dd>{{ ($miCentro['horario'] ?? '') ?: 'Sin registrar' }}</dd></div>
            </dl>
            @if(is_numeric($miCentro['latitud'] ?? null) && is_numeric($miCentro['longitud'] ?? null))
                @include('catalogo.centros.mapa', ['puntos' => [$miCentro + ['url' => route('centros.show', $miCentro['id'])]],
                    'tituloMapa' => 'Ubicación de mi centro', 'geolocalizar' => false])
            @endif
        </article>
    @endif
@else
    <div class="eco-lista-materiales">
        @forelse($filas as $centro)
            <article class="eco-card">
                @include('catalogo.ilustracion', ['figura' => 'centro'])
                <h3>{{ $centro->nombre }}</h3><p>{{ $centro->direccion }}</p>
                @if(!empty($centro->horario))<p>{{ $centro->horario }}</p>@endif
                <a class="eco-text-link" href="{{ route('centros.show', $centro->id) }}">Ubicación y materiales aceptados</a>
            </article>
        @empty
            @unless($error)<p>No encontramos centros con estos criterios.</p>@endunless
        @endforelse
    </div>
@endif
